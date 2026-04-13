<?php
require_once 'config.php';

// Already logged in → redirect to their dashboard
if (isLoggedIn()) {
    $role = $_SESSION['user']['role'];
    if ($role === 'receptionist') header("Location: receptionist.php");
    elseif ($role === 'dentist')  header("Location: dentist.php");
    else                          header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone    = trim($_POST['phone']    ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$phone || !$password) {
        $error = 'Please fill in all fields.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE phone = ? LIMIT 1");
        $stmt->execute([$phone]);
        $user = $stmt->fetch();

        // Support plain-text demo passwords AND hashed passwords
        $valid = $user && (
            password_verify($password, $user['password']) ||
            $password === $user['password']   // only for seeded plain-text during dev
        );

        if ($valid) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user']    = $user;

            if ($user['role'] === 'receptionist') header("Location: receptionist.php");
            elseif ($user['role'] === 'dentist')  header("Location: dentist.php");
            else                                  header("Location: index.php");
            exit;
        } else {
            $error = 'Invalid phone number or password.';
        }
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Login – Subhodaya Clinic</title>
  <?php include 'partials/head.php'; ?>
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card">

    <div class="auth-logo"><span>😊</span></div>
    <h1 class="auth-title">Welcome Back</h1>
    <p class="auth-sub">Login to Subhodaya Clinic</p>

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <div class="form-group">
        <label for="phone">Phone Number</label>
        <input type="tel" id="phone" name="phone" placeholder="Enter your phone number"
               value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required maxlength="15"/>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="Enter your password" required/>
      </div>

      <button type="submit" class="btn btn-primary">→ Login</button>
    </form>

    <p style="text-align:center;margin-top:16px;font-size:0.92rem;color:var(--text-mid);">
      New user? <a href="signup.php" style="color:var(--accent);font-weight:600;">Sign Up</a>
    </p>

    <!---<div class="demo-box">
      <strong>Demo Accounts:</strong>
      Receptionist: 9999999999 / receptionist<br>
      Dentist: 8888888888 / dentist
    </div>-->

    <a class="back-link" href="index.php">← Back to Home</a>
  </div>
</div>
</body>
</html>