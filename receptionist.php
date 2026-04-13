<?php
require_once 'config.php';
requireRole('receptionist');

$db   = getDB();
$user = currentUser();
$today = date('Y-m-d');

// ── ACTIONS ─────────────────────────────────────────────────
$action = $_POST['action'] ?? '';

if ($action === 'mark_arrived') {
    $id = (int)($_POST['appt_id'] ?? 0);
    $db->prepare("UPDATE appointments SET status='arrived' WHERE id=?")->execute([$id]);
}
if ($action === 'cancel') {
    $id = (int)($_POST['appt_id'] ?? 0);
    $db->prepare("UPDATE appointments SET status='cancelled' WHERE id=?")->execute([$id]);
}
if ($action === 'move_up') {
    $id  = (int)($_POST['appt_id'] ?? 0);
    $pos = (int)($_POST['queue_pos'] ?? 0);
    if ($pos > 1) {
        // Swap with the row that has pos-1
        $above = $db->prepare("SELECT id FROM appointments WHERE appt_date=? AND queue_position=? LIMIT 1");
        $above->execute([$today, $pos - 1]);
        $aboveRow = $above->fetch();
        if ($aboveRow) {
            $db->prepare("UPDATE appointments SET queue_position=? WHERE id=?")->execute([$pos,     $aboveRow['id']]);
            $db->prepare("UPDATE appointments SET queue_position=? WHERE id=?")->execute([$pos - 1, $id]);
        }
    }
}
if ($action === 'move_down') {
    $id  = (int)($_POST['appt_id'] ?? 0);
    $pos = (int)($_POST['queue_pos'] ?? 0);
    $below = $db->prepare("SELECT id FROM appointments WHERE appt_date=? AND queue_position=? LIMIT 1");
    $below->execute([$today, $pos + 1]);
    $belowRow = $below->fetch();
    if ($belowRow) {
        $db->prepare("UPDATE appointments SET queue_position=? WHERE id=?")->execute([$pos,     $belowRow['id']]);
        $db->prepare("UPDATE appointments SET queue_position=? WHERE id=?")->execute([$pos + 1, $id]);
    }
}

// ── ADD WALK-IN ──────────────────────────────────────────────
if ($action === 'add_walkin') {
    $name  = trim($_POST['wk_name']  ?? '');
    $phone = trim($_POST['wk_phone'] ?? '');
    $issue = trim($_POST['wk_issue'] ?? '');

    if ($name && $phone) {
        // Find or create patient user
        $pu = $db->prepare("SELECT id FROM users WHERE phone=? LIMIT 1");
        $pu->execute([$phone]);
        $prow = $pu->fetch();
        if (!$prow) {
            $db->prepare("INSERT INTO users (full_name,phone,password,role) VALUES (?,?,?,'patient')")
               ->execute([$name, $phone, password_hash($phone, PASSWORD_BCRYPT)]);
            $patientId = (int)$db->lastInsertId();
        } else {
            $patientId = $prow['id'];
        }

        $token = generateToken('WK');
        $pos   = $db->query("SELECT COUNT(*)+1 AS p FROM appointments WHERE appt_date='$today'")->fetch()['p'];
        $slot  = date('h:i A');

        $db->prepare("
            INSERT INTO appointments
              (token_number,patient_id,patient_name,patient_phone,appt_date,time_slot,issue,appt_type,status,queue_position)
            VALUES (?,?,?,?,?,?,?,'walk-in','arrived',?)
        ")->execute([$token, $patientId, $name, $phone, $today, $slot, $issue, $pos]);

        setFlash('success', "Walk-in added. Token: $token");
    }
    header("Location: receptionist.php"); exit;
}

if ($action) { header("Location: receptionist.php"); exit; }

// ── FETCH DATA ───────────────────────────────────────────────
$queue = $db->prepare("
    SELECT * FROM appointments
    WHERE appt_date=? AND status NOT IN ('completed','cancelled')
    ORDER BY queue_position ASC, time_slot ASC
");
$queue->execute([$today]);
$queueRows = $queue->fetchAll();

$stats = $db->prepare("
    SELECT
      COUNT(*) AS total,
      SUM(status='waiting')  AS waiting,
      SUM(status='arrived')  AS arrived
    FROM appointments WHERE appt_date=?
");
$stats->execute([$today]);
$st = $stats->fetch();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Receptionist Dashboard – Subhodaya Clinic</title>
  <?php include 'partials/head.php'; ?>
  <style>
    .modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.35); z-index:200; align-items:center; justify-content:center; }
    .modal-overlay.open { display:flex; }
    .modal-box { background:white; border-radius:20px; padding:36px; max-width:440px; width:100%; box-shadow:0 16px 60px rgba(0,0,0,0.2); }
    .modal-box h2 { font-size:1.2rem; font-weight:700; margin-bottom:20px; }
    .modal-box .form-group { margin-bottom:14px; }
    .modal-box label { font-size:0.88rem; font-weight:600; display:block; margin-bottom:5px; }
    .modal-box input, .modal-box textarea { width:100%; border:1.5px solid #d1d9f0; border-radius:8px; padding:10px 14px;
      font-family:'DM Sans',sans-serif; font-size:0.92rem; outline:none; background:#f8faff; }
    .modal-box input:focus, .modal-box textarea:focus { border-color:var(--accent); background:white; }
    .modal-btns { display:flex; gap:10px; margin-top:20px; }
    .modal-btns button { flex:1; }
    .token-link { color:var(--accent); font-weight:700; text-decoration:none; font-size:0.92rem; }
  </style>
</head>
<body>
<div class="dash-wrap">

  <!-- NAV -->
  <nav class="dash-nav">
    <div>
      <div class="dash-nav-title">Receptionist Dashboard</div>
      <div class="dash-nav-sub">Welcome, <?= htmlspecialchars($user['full_name']) ?></div>
    </div>
    <div class="dash-nav-right">
      <a href="index.php" class="btn btn-outline btn-sm">Home</a>
      <a href="logout.php" class="btn btn-sm" style="background:#f1f5f9;color:var(--text-mid);">⎋ Logout</a>
    </div>
  </nav>

  <div class="dash-body">

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <!-- STATS -->
    <div class="stat-row">
      <div class="stat-card">
        <div><div class="stat-label">Today's Appointments</div><div class="stat-value blue"><?= $st['total'] ?></div></div>
        <div class="stat-icon">📅</div>
      </div>
      <div class="stat-card">
        <div><div class="stat-label">Waiting</div><div class="stat-value orange"><?= $st['waiting'] ?></div></div>
        <div class="stat-icon">⏳</div>
      </div>
      <div class="stat-card">
        <div><div class="stat-label">Arrived</div><div class="stat-value green"><?= $st['arrived'] ?></div></div>
        <div class="stat-icon">✅</div>
      </div>
    </div>

    <!-- ADD WALK-IN -->
    <button class="btn btn-primary" style="width:auto;margin-bottom:24px;" onclick="document.getElementById('walkinModal').classList.add('open')">
      👤 Add Walk-in Patient
    </button>

    <!-- PATIENT QUEUE TABLE -->
    <div class="table-card">
      <h2>Patient Queue Management — <?= date('d M Y') ?></h2>
      <table>
        <thead>
          <tr>
            <th>Token</th><th>Name</th><th>Phone</th><th>Type</th><th>Time</th><th>Status</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($queueRows)): ?>
            <tr><td colspan="7" style="text-align:center;color:var(--text-light);padding:32px;">No appointments today.</td></tr>
          <?php else: ?>
          <?php foreach ($queueRows as $r): ?>
          <tr>
            <td><a class="token-link" href="token-status.php?q=<?= urlencode($r['token_number']) ?>"><?= htmlspecialchars($r['token_number']) ?></a></td>
            <td><?= htmlspecialchars($r['patient_name']) ?></td>
            <td><?= htmlspecialchars($r['patient_phone']) ?></td>
            <td><span class="badge badge-<?= $r['appt_type'] === 'walk-in' ? 'walkin' : 'online' ?>"><?= $r['appt_type'] ?></span></td>
            <td><?= htmlspecialchars($r['time_slot']) ?></td>
            <td><span class="badge badge-<?= $r['status'] ?>"><?= $r['status'] ?></span></td>
            <td>
              <?php if ($r['status'] === 'waiting'): ?>
              <!-- Mark Arrived -->
              <form method="POST" style="display:inline">
                <input type="hidden" name="action"  value="mark_arrived"/>
                <input type="hidden" name="appt_id" value="<?= $r['id'] ?>"/>
                <button type="submit" class="action-btn" title="Mark Arrived">✅</button>
              </form>
              <?php endif; ?>
              <!-- Move Up -->
              <form method="POST" style="display:inline">
                <input type="hidden" name="action"    value="move_up"/>
                <input type="hidden" name="appt_id"   value="<?= $r['id'] ?>"/>
                <input type="hidden" name="queue_pos"  value="<?= $r['queue_position'] ?>"/>
                <button type="submit" class="action-btn" title="Move Up">⬆️</button>
              </form>
              <!-- Move Down -->
              <form method="POST" style="display:inline">
                <input type="hidden" name="action"    value="move_down"/>
                <input type="hidden" name="appt_id"   value="<?= $r['id'] ?>"/>
                <input type="hidden" name="queue_pos"  value="<?= $r['queue_position'] ?>"/>
                <button type="submit" class="action-btn" title="Move Down">⬇️</button>
              </form>
              <!-- Cancel -->
              <form method="POST" style="display:inline" onsubmit="return confirm('Cancel this appointment?')">
                <input type="hidden" name="action"  value="cancel"/>
                <input type="hidden" name="appt_id" value="<?= $r['id'] ?>"/>
                <button type="submit" class="action-btn" title="Cancel">❌</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  </div><!-- dash-body -->
</div><!-- dash-wrap -->

<!-- WALK-IN MODAL -->
<div class="modal-overlay" id="walkinModal">
  <div class="modal-box">
    <h2>👤 Add Walk-in Patient</h2>
    <form method="POST">
      <input type="hidden" name="action" value="add_walkin"/>
      <div class="form-group">
        <label>Patient Name *</label>
        <input type="text" name="wk_name" placeholder="Full name" required/>
      </div>
      <div class="form-group">
        <label>Phone Number *</label>
        <input type="tel" name="wk_phone" placeholder="10-digit phone" required maxlength="15"/>
      </div>
      <div class="form-group">
        <label>Issue / Complaint (Optional)</label>
        <textarea name="wk_issue" placeholder="Describe the dental issue..."></textarea>
      </div>
      <div class="modal-btns">
        <button type="button" class="btn btn-outline" onclick="document.getElementById('walkinModal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-primary">Add Patient</button>
      </div>
    </form>
  </div>
</div>

<script>
// Close modal on overlay click
document.getElementById('walkinModal').addEventListener('click', function(e) {
  if (e.target === this) this.classList.remove('open');
});

// Auto-refresh every 30 seconds
setTimeout(() => location.reload(), 30000);
</script>
</body>
</html>
