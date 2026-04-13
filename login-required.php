<?php
require_once 'config.php';
// This page is shown when a guest tries to access book-appointment
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Login Required – Subhodaya Clinic</title>
  <?php include 'partials/head.php'; ?>
  <style>
    .gate-wrap {
      min-height:100vh;
      display:flex;
      align-items:center;
      justify-content:center;
      background:linear-gradient(160deg,#dce8ff 0%,#eaf0ff 60%,#f5f8ff 100%);
    }
    .gate-card {
      background:white;
      border-radius:20px;
      padding:48px 40px;
      text-align:center;
      max-width:400px;
      width:100%;
      box-shadow:0 12px 48px rgba(30,50,150,0.13);
    }
    .gate-icon { font-size:3rem; margin-bottom:16px; }
    .gate-title { font-family:'Playfair Display',serif; font-size:1.7rem; font-weight:800; margin-bottom:10px; }
    .gate-sub { color:var(--text-light); margin-bottom:28px; font-size:0.97rem; }
  </style>
</head>
<body>
<div class="gate-wrap">
  <div class="gate-card">
    <div class="gate-icon">🔒</div>
    <h1 class="gate-title">Login Required</h1>
    <p class="gate-sub">Please login to book an appointment</p>
    <a href="login.php" class="btn btn-primary">Go to Login</a>
    <a class="back-link" href="index.php">← Back to Home</a>
  </div>
</div>
</body>
</html>
