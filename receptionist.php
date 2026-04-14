<?php
require_once 'config.php';
requireRole('receptionist');

$db    = getDB();
$user  = currentUser();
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

// ── FETCH: Active Queue ───────────────────────────────────────
$queue = $db->prepare("
    SELECT * FROM appointments
    WHERE appt_date=? AND status NOT IN ('completed','cancelled')
    ORDER BY queue_position ASC, time_slot ASC
");
$queue->execute([$today]);
$queueRows = $queue->fetchAll();

// ── FETCH: Treated / Completed patients with prescriptions ────
$treated = $db->prepare("
    SELECT
        a.id, a.token_number, a.patient_name, a.patient_phone,
        a.time_slot, a.appt_type, a.status,
        c.symptoms, c.diagnosis, c.medicines, c.notes,
        c.treatment_cost, c.completed_at,
        u.full_name AS dentist_name
    FROM appointments a
    LEFT JOIN consultations c ON c.appointment_id = a.id
    LEFT JOIN users u         ON u.id = c.dentist_id
    WHERE a.appt_date = ? AND a.status = 'completed'
    ORDER BY c.completed_at DESC
");
$treated->execute([$today]);
$treatedRows = $treated->fetchAll();

// ── STATS ─────────────────────────────────────────────────────
$stats = $db->prepare("
    SELECT
      COUNT(*)                        AS total,
      SUM(status='waiting')           AS waiting,
      SUM(status='arrived')           AS arrived,
      SUM(status='completed')         AS completed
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
    /* ── MODAL ── */
    .modal-overlay {
      display:none; position:fixed; inset:0;
      background:rgba(0,0,0,0.40); z-index:200;
      align-items:center; justify-content:center;
      padding:16px;
    }
    .modal-overlay.open { display:flex; }

    .modal-box {
      background:white; border-radius:20px; padding:36px;
      max-width:460px; width:100%;
      box-shadow:0 20px 60px rgba(0,0,0,0.22);
      max-height:90vh; overflow-y:auto;
    }
    .modal-box h2 { font-size:1.2rem; font-weight:700; margin-bottom:20px; }
    .modal-box .form-group { margin-bottom:14px; }
    .modal-box label { font-size:0.88rem; font-weight:600; display:block; margin-bottom:5px; }
    .modal-box input, .modal-box textarea {
      width:100%; border:1.5px solid #d1d9f0; border-radius:8px;
      padding:10px 14px; font-family:'DM Sans',sans-serif; font-size:0.92rem;
      outline:none; background:#f8faff;
    }
    .modal-box input:focus, .modal-box textarea:focus { border-color:var(--accent); background:white; }
    .modal-btns { display:flex; gap:10px; margin-top:20px; }
    .modal-btns button, .modal-btns a { flex:1; }

    /* ── PRESCRIPTION MODAL (wider) ── */
    .rx-modal-box {
      background:white; border-radius:20px; padding:0;
      max-width:620px; width:100%;
      box-shadow:0 20px 60px rgba(0,0,0,0.22);
      max-height:90vh; overflow:hidden;
      display:flex; flex-direction:column;
    }
    .rx-modal-header {
      background:linear-gradient(135deg,var(--accent),var(--blue-dark));
      color:white; padding:24px 28px;
      display:flex; justify-content:space-between; align-items:flex-start;
    }
    .rx-modal-header h2 { font-size:1.25rem; font-weight:700; margin-bottom:4px; }
    .rx-modal-header .rx-sub { font-size:0.85rem; opacity:0.8; }
    .rx-close {
      background:rgba(255,255,255,0.2); border:none; color:white;
      width:32px; height:32px; border-radius:50%; cursor:pointer;
      font-size:1rem; display:flex; align-items:center; justify-content:center;
      flex-shrink:0; transition:background 0.2s;
    }
    .rx-close:hover { background:rgba(255,255,255,0.35); }

    .rx-modal-body { padding:24px 28px; overflow-y:auto; flex:1; }

    /* Patient info strip */
    .rx-patient-strip {
      display:grid; grid-template-columns:1fr 1fr;
      gap:12px; background:#f0f4ff;
      border-radius:12px; padding:16px 20px; margin-bottom:20px;
    }
    .rx-patient-strip .item .key { font-size:0.75rem; color:var(--text-light); margin-bottom:2px; }
    .rx-patient-strip .item .val { font-weight:600; font-size:0.92rem; }

    /* Token badge */
    .rx-token {
      display:inline-block; background:var(--blue-light);
      color:var(--accent); border-radius:8px;
      padding:4px 12px; font-size:0.85rem; font-weight:700;
      letter-spacing:1px; margin-bottom:16px;
    }

    /* Prescription sections */
    .rx-section { margin-bottom:18px; }
    .rx-section-label {
      font-size:0.78rem; font-weight:700; text-transform:uppercase;
      letter-spacing:0.8px; color:var(--text-light); margin-bottom:6px;
    }
    .rx-section-content {
      background:#f8faff; border:1px solid var(--blue-light);
      border-radius:10px; padding:12px 16px;
      font-size:0.92rem; color:var(--text-dark); line-height:1.6;
      white-space:pre-wrap;
    }
    .rx-section-content.empty { color:var(--text-light); font-style:italic; }

    /* Cost badge */
    .rx-cost {
      display:inline-block;
      background:#f0fdf4; color:#15803d;
      border:1px solid #bbf7d0;
      border-radius:10px; padding:8px 20px;
      font-size:1.1rem; font-weight:700;
    }

    /* New badge for unread prescriptions */
    .new-badge {
      display:inline-block; background:#ef4444; color:white;
      border-radius:20px; padding:2px 8px;
      font-size:0.7rem; font-weight:700; margin-left:6px;
      animation:pulse-new 1.5s infinite;
    }
    @keyframes pulse-new { 0%,100%{opacity:1;} 50%{opacity:0.5;} }

    /* Print styles */
    @media print {
      .modal-overlay * { -webkit-print-color-adjust:exact; }
      .rx-close, .rx-print-btn, .modal-btns { display:none !important; }
    }

    .token-link { color:var(--accent); font-weight:700; text-decoration:none; }

    /* Tabs */
    .tab-bar {
      display:flex; gap:0; margin-bottom:24px;
      border-bottom:2px solid var(--blue-light);
    }
    .tab-btn {
      padding:10px 24px; border:none; background:none;
      font-family:'DM Sans',sans-serif; font-size:0.95rem; font-weight:600;
      color:var(--text-light); cursor:pointer; border-bottom:3px solid transparent;
      margin-bottom:-2px; transition:color 0.2s, border-color 0.2s;
      display:flex; align-items:center; gap:6px;
    }
    .tab-btn.active { color:var(--accent); border-bottom-color:var(--accent); }
    .tab-content { display:none; }
    .tab-content.active { display:block; }
  </style>
</head>
<body>
<div class="dash-wrap">

  <!-- NAV -->
  <nav class="dash-nav">
    <div>
      <div class="dash-nav-title">Receptionist Dashboard</div>
      <div class="dash-nav-sub">Welcome, <?= htmlspecialchars($user['full_name']) ?> · <?= date('d M Y') ?></div>
    </div>
    <div class="dash-nav-right">
      <a href="index.php"  class="btn btn-outline btn-sm">🏠 Home</a>
      <a href="logout.php" class="btn btn-sm" style="background:#f1f5f9;color:var(--text-mid);">⎋ Logout</a>
    </div>
  </nav>

  <div class="dash-body">

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <!-- STATS (4 cards) -->
    <div class="stat-row" style="grid-template-columns:repeat(4,1fr);">
      <div class="stat-card">
        <div><div class="stat-label">Today's Total</div><div class="stat-value blue"><?= $st['total'] ?></div></div>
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
      <div class="stat-card">
        <div><div class="stat-label">Treated Today</div><div class="stat-value purple"><?= $st['completed'] ?></div></div>
        <div class="stat-icon">🩺</div>
      </div>
    </div>

    <!-- ADD WALK-IN BTN -->
    <button class="btn btn-primary" style="width:auto;margin-bottom:24px;"
            onclick="document.getElementById('walkinModal').classList.add('open')">
      👤 Add Walk-in Patient
    </button>

    <!-- TABS -->
    <div class="tab-bar">
      <button class="tab-btn active" onclick="switchTab('queue', this)">
        🗂️ Patient Queue
        <?php if (count($queueRows) > 0): ?>
          <span class="new-badge"><?= count($queueRows) ?></span>
        <?php endif; ?>
      </button>
      <button class="tab-btn" onclick="switchTab('treated', this)">
        🩺 Treated Patients & Prescriptions
        <?php if ($st['completed'] > 0): ?>
          <span class="new-badge"><?= $st['completed'] ?></span>
        <?php endif; ?>
      </button>
    </div>

    <!-- ── TAB 1: QUEUE ── -->
    <div id="tab-queue" class="tab-content active">
      <div class="table-card">
        <h2>Patient Queue Management</h2>
        <table>
          <thead>
            <tr>
              <th>Token</th><th>Name</th><th>Phone</th>
              <th>Type</th><th>Time</th><th>Status</th><th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($queueRows)): ?>
              <tr><td colspan="7" style="text-align:center;color:var(--text-light);padding:40px;">
                No active patients in queue.
              </td></tr>
            <?php else: ?>
            <?php foreach ($queueRows as $r): ?>
            <tr>
              <td>
                <a class="token-link" href="token-status.php?q=<?= urlencode($r['token_number']) ?>">
                  <?= htmlspecialchars($r['token_number']) ?>
                </a>
              </td>
              <td><?= htmlspecialchars($r['patient_name']) ?></td>
              <td><?= htmlspecialchars($r['patient_phone']) ?></td>
              <td>
                <span class="badge badge-<?= $r['appt_type'] === 'walk-in' ? 'walkin' : 'online' ?>">
                  <?= $r['appt_type'] ?>
                </span>
              </td>
              <td><?= htmlspecialchars($r['time_slot']) ?></td>
              <td><span class="badge badge-<?= str_replace('-','', $r['status']) ?>"><?= $r['status'] ?></span></td>
              <td style="white-space:nowrap;">
                <?php if ($r['status'] === 'waiting'): ?>
                <form method="POST" style="display:inline">
                  <input type="hidden" name="action"  value="mark_arrived"/>
                  <input type="hidden" name="appt_id" value="<?= $r['id'] ?>"/>
                  <button type="submit" class="action-btn" title="Mark Arrived">✅</button>
                </form>
                <?php endif; ?>
                <form method="POST" style="display:inline">
                  <input type="hidden" name="action"   value="move_up"/>
                  <input type="hidden" name="appt_id"  value="<?= $r['id'] ?>"/>
                  <input type="hidden" name="queue_pos" value="<?= $r['queue_position'] ?>"/>
                  <button type="submit" class="action-btn" title="Move Up">⬆️</button>
                </form>
                <form method="POST" style="display:inline">
                  <input type="hidden" name="action"   value="move_down"/>
                  <input type="hidden" name="appt_id"  value="<?= $r['id'] ?>"/>
                  <input type="hidden" name="queue_pos" value="<?= $r['queue_position'] ?>"/>
                  <button type="submit" class="action-btn" title="Move Down">⬇️</button>
                </form>
                <form method="POST" style="display:inline"
                      onsubmit="return confirm('Cancel this appointment?')">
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
    </div>

    <!-- ── TAB 2: TREATED PATIENTS ── -->
    <div id="tab-treated" class="tab-content">
      <div class="table-card">
        <h2>Treated Patients — <?= date('d M Y') ?></h2>
        <table>
          <thead>
            <tr>
              <th>Token</th><th>Name</th><th>Phone</th>
              <th>Type</th><th>Time</th><th>Treated By</th>
              <th>Cost (₹)</th><th>Prescription</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($treatedRows)): ?>
              <tr><td colspan="8" style="text-align:center;color:var(--text-light);padding:40px;">
                No treated patients yet today.
              </td></tr>
            <?php else: ?>
            <?php foreach ($treatedRows as $r): ?>
            <tr>
              <td style="font-weight:700;color:var(--green);"><?= htmlspecialchars($r['token_number']) ?></td>
              <td><?= htmlspecialchars($r['patient_name']) ?></td>
              <td><?= htmlspecialchars($r['patient_phone']) ?></td>
              <td>
                <span class="badge badge-<?= $r['appt_type'] === 'walk-in' ? 'walkin' : 'online' ?>">
                  <?= $r['appt_type'] ?>
                </span>
              </td>
              <td><?= htmlspecialchars($r['time_slot']) ?></td>
              <td>
                <?php if ($r['dentist_name']): ?>
                  <span style="font-weight:600;">Dr. <?= htmlspecialchars($r['dentist_name']) ?></span>
                <?php else: ?>
                  <span style="color:var(--text-light);">—</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($r['treatment_cost']): ?>
                  <strong style="color:var(--green);">₹<?= number_format($r['treatment_cost'], 2) ?></strong>
                <?php else: ?>
                  <span style="color:var(--text-light);">—</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($r['diagnosis'] || $r['medicines'] || $r['symptoms']): ?>
                  <button class="btn btn-primary btn-sm"
                          onclick="openRx(<?= htmlspecialchars(json_encode($r), ENT_QUOTES) ?>)">
                    📋 View Rx
                  </button>
                <?php else: ?>
                  <span style="color:var(--text-light);font-size:0.85rem;">Not filled</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Summary box -->
      <?php if (!empty($treatedRows)): ?>
      <?php
        $totalRevenue = array_sum(array_column($treatedRows, 'treatment_cost'));
      ?>
      <div class="stat-card" style="max-width:320px;">
        <div>
          <div class="stat-label">Today's Total Revenue</div>
          <div class="stat-value green">₹<?= number_format($totalRevenue, 2) ?></div>
        </div>
        <div class="stat-icon">💰</div>
      </div>
      <?php endif; ?>
    </div>

  </div><!-- dash-body -->
</div><!-- dash-wrap -->

<!-- ── WALK-IN MODAL ── -->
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
        <textarea name="wk_issue" rows="3" placeholder="Describe the dental issue..."></textarea>
      </div>
      <div class="modal-btns">
        <button type="button" class="btn btn-outline"
                onclick="document.getElementById('walkinModal').classList.remove('open')">
          Cancel
        </button>
        <button type="submit" class="btn btn-primary">Add Patient</button>
      </div>
    </form>
  </div>
</div>

<!-- ── PRESCRIPTION / RX MODAL ── -->
<div class="modal-overlay" id="rxModal">
  <div class="rx-modal-box">

    <div class="rx-modal-header">
      <div>
        <h2>📋 Prescription & Consultation</h2>
        <div class="rx-sub" id="rx-meta">—</div>
      </div>
      <button class="rx-close" onclick="closeRx()">✕</button>
    </div>

    <div class="rx-modal-body" id="rx-body">
      <!-- Filled by JS -->
    </div>

  </div>
</div>

<script>
// ── TABS ──────────────────────────────────────────────────────
function switchTab(name, btn) {
  document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
  document.getElementById('tab-' + name).classList.add('active');
  btn.classList.add('active');
}

// ── WALK-IN MODAL ─────────────────────────────────────────────
document.getElementById('walkinModal').addEventListener('click', function(e) {
  if (e.target === this) this.classList.remove('open');
});

// ── PRESCRIPTION MODAL ────────────────────────────────────────
function openRx(data) {
  // Header meta
  document.getElementById('rx-meta').textContent =
    'Patient: ' + data.patient_name + ' · Token: ' + data.token_number +
    (data.completed_at ? ' · Treated: ' + data.completed_at : '');

  // Body
  const cost = data.treatment_cost
    ? '₹' + parseFloat(data.treatment_cost).toFixed(2)
    : 'Not specified';

  const dentist = data.dentist_name ? 'Dr. ' + data.dentist_name : 'Not recorded';

  function rxSection(label, content, icon) {
    const isEmpty = !content || content.trim() === '';
    return `
      <div class="rx-section">
        <div class="rx-section-label">${icon} ${label}</div>
        <div class="rx-section-content ${isEmpty ? 'empty' : ''}">
          ${isEmpty ? 'Not filled' : escHtml(content)}
        </div>
      </div>`;
  }

  document.getElementById('rx-body').innerHTML = `
    <!-- Token + Patient Info -->
    <div class="rx-token">🎫 ${escHtml(data.token_number)}</div>

    <div class="rx-patient-strip">
      <div class="item"><div class="key">Patient Name</div><div class="val">${escHtml(data.patient_name)}</div></div>
      <div class="item"><div class="key">Phone</div><div class="val">${escHtml(data.patient_phone)}</div></div>
      <div class="item"><div class="key">Time Slot</div><div class="val">${escHtml(data.time_slot)}</div></div>
      <div class="item"><div class="key">Treated By</div><div class="val">${escHtml(dentist)}</div></div>
    </div>

    ${rxSection('Symptoms / Chief Complaint', data.symptoms, '🩺')}
    ${rxSection('Diagnosis', data.diagnosis, '🔬')}
    ${rxSection('Medicines / Prescription', data.medicines, '💊')}
    ${rxSection('Additional Notes', data.notes, '📝')}

    <!-- Cost -->
    <div class="rx-section">
      <div class="rx-section-label">💰 Treatment Cost</div>
      <div class="rx-cost">${cost}</div>
    </div>

    <!-- Print / Close -->
    <div style="display:flex;gap:10px;margin-top:24px;">
      <button class="btn btn-primary rx-print-btn" style="flex:1;" onclick="printRx()">
        🖨️ Print Prescription
      </button>
      <button class="btn btn-outline" style="flex:1;" onclick="closeRx()">Close</button>
    </div>
  `;

  document.getElementById('rxModal').classList.add('open');
}

function closeRx() {
  document.getElementById('rxModal').classList.remove('open');
}

// Close rx modal on overlay click
document.getElementById('rxModal').addEventListener('click', function(e) {
  if (e.target === this) closeRx();
});

function printRx() {
  const body    = document.getElementById('rx-body').innerHTML;
  const meta    = document.getElementById('rx-meta').textContent;
  const win     = window.open('', '_blank');
  win.document.write(`
    <html><head>
      <title>Prescription – Subhodaya Clinic</title>
      <style>
        body { font-family: 'DM Sans', Arial, sans-serif; padding: 32px; color: #111; }
        h1   { font-size: 1.4rem; margin-bottom: 4px; }
        .sub { color: #6b7280; font-size: 0.88rem; margin-bottom: 24px; }
        .label { font-size: 0.75rem; font-weight: 700; text-transform: uppercase;
                 letter-spacing: 0.8px; color: #6b7280; margin-bottom: 4px; }
        .box  { background: #f8faff; border: 1px solid #d1d9f0; border-radius: 8px;
                padding: 12px 16px; margin-bottom: 16px; font-size: 0.9rem; white-space: pre-wrap; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 20px; }
        .grid .item .key { font-size: 0.75rem; color: #6b7280; }
        .grid .item .val { font-weight: 600; }
        .cost { font-size: 1.1rem; font-weight: 700; color: #15803d; }
        .footer { margin-top: 40px; border-top: 1px solid #e5e7eb; padding-top: 16px;
                  font-size: 0.8rem; color: #6b7280; text-align: center; }
      </style>
    </head><body>
      <h1>😊 Subhodaya Clinic — Prescription</h1>
      <div class="sub">${meta}</div>
      <div id="content"></div>
      <div class="footer">Subhodaya Clinic · Your Smile, Our Priority · +91 98765 43210</div>
    </body></html>
  `);
  // Copy inner content
  win.document.getElementById('content').innerHTML =
    document.getElementById('rx-body').innerHTML;
  win.document.close();
  setTimeout(() => { win.print(); win.close(); }, 500);
}

function escHtml(str) {
  if (!str) return '';
  return String(str)
    .replace(/&/g,'&amp;').replace(/</g,'&lt;')
    .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ── AUTO-REFRESH every 30s ─────────────────────────────────────
setTimeout(() => location.reload(), 30000);

// ── Switch to Treated tab if URL has #treated ──────────────────
if (location.hash === '#treated') {
  switchTab('treated', document.querySelectorAll('.tab-btn')[1]);
}
</script>
</body>
</html>