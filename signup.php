<?php
require_once 'config.php';

if (isLoggedIn()) { header("Location: index.php"); exit; }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['full_name']        ?? '');
    $phone   = trim($_POST['phone']            ?? '');
    $pass    = trim($_POST['password']         ?? '');
    $confirm = trim($_POST['confirm_password'] ?? '');

    if (!$name || !$phone || !$pass || !$confirm) {
        $error = 'All fields are required.';
    } elseif (!preg_match('/^[0-9]{10,15}$/', $phone)) {
        $error = 'Please enter a valid phone number (10–15 digits).';
    } elseif (strlen($pass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($pass !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $db   = getDB();
        $chk  = $db->prepare("SELECT id FROM users WHERE phone = ? LIMIT 1");
        $chk->execute([$phone]);

        if ($chk->fetch()) {
            $error = 'This phone number is already registered. Please login.';
        } else {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $ins  = $db->prepare("INSERT INTO users (full_name, phone, password, role) VALUES (?,?,?,'patient')");
            $ins->execute([$name, $phone, $hash]);

            setFlash('success', 'Account created successfully! Please login.');
            header("Location: login.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Sign Up – Subhodaya Clinic</title>
  <?php include 'partials/head.php'; ?>
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card">

    <div class="auth-logo"><span>😊</span></div>
    <h1 class="auth-title">Create Account</h1>
    <p class="auth-sub">Join Subhodaya Clinic</p>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <div class="form-group">
        <label>Full Name</label>
        <input type="text" name="full_name" placeholder="Enter your full name"
               value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required/>
      </div>
      <div class="form-group">
        <label>Phone Number</label>
        <input type="tel" name="phone" placeholder="Enter your phone number"
               value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required maxlength="15"/>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="Create a password" required/>
      </div>
      <div class="form-group">
        <label>Confirm Password</label>
        <input type="password" name="confirm_password" placeholder="Confirm your password" required/>
      </div>
      <button type="submit" class="btn btn-primary">👤 Create Account</button>
    </form>

    <p style="text-align:center;margin-top:16px;font-size:0.92rem;color:var(--text-mid);">
      Already have an account? <a href="login.php" style="color:var(--accent);font-weight:600;">Login</a>
    </p>

    <a class="back-link" href="index.php">← Back to Home</a>
  </div>
</div>
</body>
</html>
