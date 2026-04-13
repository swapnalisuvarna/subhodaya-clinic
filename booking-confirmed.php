<?php
require_once 'config.php';
requireLogin();

$token = $_SESSION['last_token'] ?? null;
if (!$token) { header("Location: index.php"); exit; }

$db   = getDB();
$stmt = $db->prepare("SELECT * FROM appointments WHERE token_number = ? LIMIT 1");
$stmt->execute([$token]);
$appt = $stmt->fetch();

if (!$appt) { header("Location: index.php"); exit; }

// Clear from session so refreshing doesn't re-show
unset($_SESSION['last_token']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Booking Confirmed – Subhodaya Clinic</title>
  <?php include 'partials/head.php'; ?>
  <style>
    .confirm-wrap { min-height:100vh; display:flex; align-items:center; justify-content:center; padding:32px 16px;
      background:linear-gradient(160deg,#dce8ff 0%,#eaf0ff 60%,#f5f8ff 100%); }
    .confirm-card { background:white; border-radius:24px; padding:44px; max-width:520px; width:100%;
      box-shadow:0 12px 48px rgba(30,50,150,0.13); text-align:center; }
    .check-icon { font-size:3.5rem; color:#16a34a; margin-bottom:16px; }
    .confirm-title { font-family:'Playfair Display',serif; font-size:2rem; font-weight:800; margin-bottom:24px; }

    .token-box {
      background:#f0f4ff;
      border:1.5px solid var(--blue-light);
      border-radius:16px;
      padding:24px;
      margin-bottom:24px;
    }
    .token-label { font-size:0.82rem; color:var(--text-light); margin-bottom:6px; }
    .token-num { font-family:'Playfair Display',serif; font-size:2.6rem; font-weight:800; color:var(--accent); letter-spacing:2px; }
    .token-details { margin-top:16px; text-align:left; }
    .token-details p { font-size:0.92rem; color:var(--text-mid); margin-bottom:6px; }
    .token-details strong { color:var(--text-dark); }

    .warn-box { background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:12px 16px;
      font-size:0.88rem; color:#92400e; margin-bottom:20px; }
  </style>
</head>
<body>
<div class="confirm-wrap">
  <div class="confirm-card">
    <div class="check-icon">✅</div>
    <h1 class="confirm-title">Booking Confirmed!</h1>

    <div class="token-box">
      <div class="token-label">Your Token Number</div>
      <div>🎫 <span class="token-num"><?= htmlspecialchars($appt['token_number']) ?></span></div>
      <div class="token-details">
        <p><strong>Date:</strong> <?= htmlspecialchars($appt['appt_date']) ?></p>
        <p><strong>Time:</strong> <?= htmlspecialchars($appt['time_slot']) ?></p>
        <p><strong>Patient:</strong> <?= htmlspecialchars($appt['patient_name']) ?></p>
      </div>
    </div>

    <div class="warn-box">⚠️ Please arrive 10 minutes early for your appointment</div>

    <a href="token-status.php?q=<?= urlencode($appt['token_number']) ?>" class="btn btn-primary" style="margin-bottom:12px;">
      Check Token Status
    </a>
    <a href="index.php" class="btn btn-outline">Back to Home</a>
  </div>
</div>
</body>
</html>
