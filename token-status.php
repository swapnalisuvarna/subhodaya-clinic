<?php
require_once 'config.php';

$query  = trim($_GET['q'] ?? $_POST['q'] ?? '');
$result = null;
$error  = '';

if ($query) {
    $db   = getDB();
    // Search by token number OR phone number
    $stmt = $db->prepare("
        SELECT a.*, u.full_name
        FROM appointments a
        JOIN users u ON u.id = a.patient_id
        WHERE a.token_number = ? OR a.patient_phone = ?
        ORDER BY a.appt_date DESC, a.time_slot ASC
        LIMIT 1
    ");
    $stmt->execute([$query, $query]);
    $result = $stmt->fetch();

    if (!$result) $error = 'No appointment found for that token or phone number.';
}

$statusBadge = [
  'waiting'        => '⏳ Waiting',
  'arrived'        => '✅ Arrived',
  'in-consultation' => '🩺 In Consultation',
  'completed'      => '✔️ Completed',
  'cancelled'      => '❌ Cancelled',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Token Status – Subhodaya Clinic</title>
  <?php include 'partials/head.php'; ?>
  <style>
    .ts-wrap { min-height:100vh; display:flex; align-items:flex-start; justify-content:center; padding:60px 16px;
      background:linear-gradient(160deg,#dce8ff 0%,#eaf0ff 60%,#f5f8ff 100%); }
    .ts-card { background:white; border-radius:24px; padding:40px 44px; max-width:700px; width:100%;
      box-shadow:0 12px 48px rgba(30,50,150,0.13); }
    .ts-header { display:flex; align-items:center; gap:12px; margin-bottom:28px; }
    .ts-header span { font-size:2rem; }
    .ts-header h1 { font-family:'Playfair Display',serif; font-size:2rem; font-weight:800; }

    .search-row { display:flex; gap:12px; margin-bottom:24px; }
    .search-row input { flex:1; border:1.5px solid #d1d9f0; border-radius:10px; padding:12px 18px;
      font-family:'DM Sans',sans-serif; font-size:0.97rem; outline:none; background:#f8faff; }
    .search-row input:focus { border-color:var(--accent); background:white; }
    .search-row button { padding:12px 28px; background:var(--accent); color:white; border:none;
      border-radius:10px; font-family:'DM Sans',sans-serif; font-weight:600; font-size:0.97rem; cursor:pointer; }
    .search-row button:hover { background:var(--blue-dark); }

    /* Result card */
    .result-box { background:#f0f4ff; border:1.5px solid var(--blue-light); border-radius:16px; padding:28px; margin-bottom:20px; }
    .result-token { text-align:center; margin-bottom:20px; }
    .result-token .label { font-size:0.82rem; color:var(--text-light); margin-bottom:6px; }
    .result-token .token { font-family:'Playfair Display',serif; font-size:2.4rem; font-weight:800; color:var(--accent); letter-spacing:2px; }

    .result-grid { display:grid; grid-template-columns:1fr 1fr; gap:0; }
    .result-row { display:contents; }
    .result-grid .key { padding:10px 0; color:var(--text-mid); font-size:0.9rem; border-bottom:1px solid #e0e8f9; }
    .result-grid .val { padding:10px 0; color:var(--text-dark); font-weight:600; font-size:0.9rem; text-align:right; border-bottom:1px solid #e0e8f9; }

    .queue-box { background:#fffbeb; border:1px solid #fde68a; border-radius:12px; padding:18px 20px; }
    .queue-box h3 { font-size:0.95rem; font-weight:700; margin-bottom:10px; color:#92400e; }
    .queue-box p  { font-size:0.88rem; color:#78350f; margin-bottom:4px; }
  </style>
</head>
<body>
<div class="ts-wrap">
  <div class="ts-card">
    <div class="ts-header">
      <span>😊</span>
      <h1>Token Status</h1>
    </div>

    <form method="GET">
      <div class="search-row">
        <input type="text" name="q" placeholder="e.g., TK123456 or 9876543210"
               value="<?= htmlspecialchars($query) ?>"/>
        <button type="submit">🔍 Search</button>
      </div>
    </form>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($result): ?>
      <div class="result-box">
        <div class="result-token">
          <div class="label">Your Token Number</div>
          <div>🎫 <span class="token"><?= htmlspecialchars($result['token_number']) ?></span></div>
        </div>

        <div class="result-grid">
          <span class="key">Status:</span>
          <span class="val"><?= $statusBadge[$result['status']] ?? $result['status'] ?></span>

          <span class="key">Patient Name:</span>
          <span class="val"><?= htmlspecialchars($result['patient_name']) ?></span>

          <span class="key">Date:</span>
          <span class="val"><?= htmlspecialchars($result['appt_date']) ?></span>

          <span class="key">Time Slot:</span>
          <span class="val"><?= htmlspecialchars($result['time_slot']) ?></span>

          <span class="key">Type:</span>
          <span class="val"><?= ucfirst($result['appt_type']) ?></span>
        </div>
      </div>

      <?php if (in_array($result['status'], ['waiting','arrived'])): ?>
      <div class="queue-box">
        <h3>⏰ Queue Information</h3>
        <p>Currently serving: <strong><?= htmlspecialchars($result['token_number']) ?></strong></p>
        <p>Your position in queue: <strong>#<?= $result['queue_position'] ?? '—' ?></strong></p>
        <p>Please arrive 10 minutes before your time slot.</p>
      </div>
      <?php endif; ?>
    <?php endif; ?>

    <a class="back-link" href="index.php">← Back to Home</a>
  </div>
</div>
</body>
</html>
