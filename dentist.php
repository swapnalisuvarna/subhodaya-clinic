<?php
require_once 'config.php';
requireRole('dentist');

$db   = getDB();
$user = currentUser();
$today = date('Y-m-d');

// ── CALL NEXT: mark next waiting/arrived patient as in-consultation ──
if ($_POST['action'] ?? '' === 'call_next') {
    $next = $db->prepare("
        SELECT id FROM appointments
        WHERE appt_date=? AND status IN ('waiting','arrived')
        ORDER BY queue_position ASC LIMIT 1
    ");
    $next->execute([$today]);
    $row = $next->fetch();
    if ($row) {
        $db->prepare("UPDATE appointments SET status='in-consultation' WHERE id=?")->execute([$row['id']]);
        header("Location: consultation.php?id=" . $row['id']); exit;
    }
    header("Location: dentist.php"); exit;
}

// ── FETCH ────────────────────────────────────────────────────
$queue = $db->prepare("
    SELECT * FROM appointments
    WHERE appt_date=? AND status IN ('waiting','arrived','in-consultation')
    ORDER BY queue_position ASC
");
$queue->execute([$today]);
$queueRows = $queue->fetchAll();

$completed = $db->prepare("
    SELECT a.*, c.treatment_cost FROM appointments a
    LEFT JOIN consultations c ON c.appointment_id = a.id
    WHERE a.appt_date=? AND a.status='completed'
    ORDER BY c.completed_at DESC
");
$completed->execute([$today]);
$completedRows = $completed->fetchAll();

$stats = $db->prepare("
    SELECT
      SUM(status IN ('waiting','arrived','in-consultation')) AS in_queue,
      SUM(status='completed') AS done,
      COUNT(*) AS total
    FROM appointments WHERE appt_date=?
");
$stats->execute([$today]);
$st = $stats->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Dentist Dashboard – Subhodaya Clinic</title>
  <?php include 'partials/head.php'; ?>
</head>
<body>
<div class="dash-wrap">

  <nav class="dash-nav">
    <div>
      <div class="dash-nav-title">Dentist Dashboard</div>
      <div class="dash-nav-sub">Welcome, <?= htmlspecialchars($user['full_name']) ?></div>
    </div>
    <div class="dash-nav-right">
      <a href="index.php" class="btn btn-outline btn-sm">Home</a>
      <a href="logout.php" class="btn btn-sm" style="background:#f1f5f9;color:var(--text-mid);">⎋ Logout</a>
    </div>
  </nav>

  <div class="dash-body">

    <!-- STATS -->
    <div class="stat-row">
      <div class="stat-card">
        <div><div class="stat-label">In Queue</div><div class="stat-value blue"><?= $st['in_queue'] ?? 0 ?></div></div>
        <div class="stat-icon">⏳</div>
      </div>
      <div class="stat-card">
        <div><div class="stat-label">Completed Today</div><div class="stat-value green"><?= $st['done'] ?? 0 ?></div></div>
        <div class="stat-icon">👥</div>
      </div>
      <div class="stat-card">
        <div><div class="stat-label">Total Patients</div><div class="stat-value purple"><?= $st['total'] ?? 0 ?></div></div>
        <div class="stat-icon">👤</div>
      </div>
    </div>

    <!-- CALL NEXT -->
    <form method="POST" style="margin-bottom:24px;">
      <input type="hidden" name="action" value="call_next"/>
      <button type="submit" class="btn btn-primary" style="width:auto;">
        🔔 Call Next Patient
      </button>
    </form>

    <!-- PATIENT QUEUE -->
    <div class="table-card">
      <h2>Patient Queue — <?= date('d M Y') ?></h2>
      <table>
        <thead>
          <tr><th>Token</th><th>Name</th><th>Type</th><th>Issue</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if (empty($queueRows)): ?>
            <tr><td colspan="6" style="text-align:center;color:var(--text-light);padding:32px;">No patients in queue.</td></tr>
          <?php else: ?>
          <?php foreach ($queueRows as $r): ?>
          <tr>
            <td style="font-weight:700;color:var(--accent);"><?= htmlspecialchars($r['token_number']) ?></td>
            <td><?= htmlspecialchars($r['patient_name']) ?></td>
            <td><span class="badge badge-<?= $r['appt_type'] === 'walk-in' ? 'walkin' : 'online' ?>"><?= $r['appt_type'] ?></span></td>
            <td style="max-width:180px;color:var(--text-light);"><?= htmlspecialchars(substr($r['issue'] ?? '—', 0, 60)) ?></td>
            <td><span class="badge badge-<?= str_replace('-','', $r['status']) ?>"><?= $r['status'] ?></span></td>
            <td>
              <?php if ($r['status'] === 'in-consultation'): ?>
                <a href="consultation.php?id=<?= $r['id'] ?>" class="btn btn-primary btn-sm">Resume Consultation</a>
              <?php elseif (in_array($r['status'], ['waiting','arrived'])): ?>
                <a href="consultation.php?id=<?= $r['id'] ?>" class="btn btn-sm" style="background:var(--blue-light);color:var(--accent);">Start Consultation</a>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- COMPLETED TODAY -->
    <div class="table-card">
      <h2>Completed Today</h2>
      <table>
        <thead>
          <tr><th>Token</th><th>Name</th><th>Time</th><th>Cost (₹)</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php if (empty($completedRows)): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--text-light);padding:24px;">No completed consultations yet.</td></tr>
          <?php else: ?>
          <?php foreach ($completedRows as $r): ?>
          <tr>
            <td style="font-weight:700;color:var(--green);"><?= htmlspecialchars($r['token_number']) ?></td>
            <td><?= htmlspecialchars($r['patient_name']) ?></td>
            <td><?= htmlspecialchars($r['time_slot']) ?></td>
            <td><?= $r['treatment_cost'] ? '₹' . number_format($r['treatment_cost'], 2) : '—' ?></td>
            <td><span class="badge badge-completed">completed</span></td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>

<script>
// Auto-refresh every 30 seconds
setTimeout(() => location.reload(), 30000);
</script>
</body>
</html>
