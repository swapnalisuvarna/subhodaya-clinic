<?php
require_once 'config.php';

// Guest → redirect to login-required gate
if (!isLoggedIn()) { header("Location: login-required.php"); exit; }

// Only patients can book
$user = currentUser();
if ($user['role'] !== 'patient') { header("Location: index.php"); exit; }

$error  = '';
$slots  = ['09:00 AM','10:00 AM','11:00 AM','12:00 PM','02:00 PM','03:00 PM','04:00 PM','05:00 PM','06:00 PM','07:00 PM'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date  = $_POST['appt_date'] ?? '';
    $slot  = $_POST['time_slot'] ?? '';
    $issue = trim($_POST['issue'] ?? '');

    if (!$date || !$slot) {
        $error = 'Please select a date and a time slot.';
    } elseif (strtotime($date) < strtotime('today')) {
        $error = 'Please select a future date.';
    } elseif (!in_array($slot, $slots)) {
        $error = 'Invalid time slot selected.';
    } else {
        $db    = getDB();
        $token = generateToken('TK');

        // Ensure unique token
        while (true) {
            $chk = $db->prepare("SELECT id FROM appointments WHERE token_number=?");
            $chk->execute([$token]);
            if (!$chk->fetch()) break;
            $token = generateToken('TK');
        }

        // Get next queue position for this date+slot
        $pos = $db->prepare("SELECT COUNT(*)+1 AS pos FROM appointments WHERE appt_date=? AND time_slot=?");
        $pos->execute([$date, $slot]);
        $position = $pos->fetch()['pos'];

        $ins = $db->prepare("
            INSERT INTO appointments
              (token_number, patient_id, patient_name, patient_phone, appt_date, time_slot, issue, appt_type, status, queue_position)
            VALUES (?,?,?,?,?,?,?,'online','waiting',?)
        ");
        $ins->execute([$token, $user['id'], $user['full_name'], $user['phone'], $date, $slot, $issue, $position]);

        // Store token in session for confirmation page
        $_SESSION['last_token'] = $token;
        header("Location: booking-confirmed.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Book Appointment – Subhodaya Clinic</title>
  <?php include 'partials/head.php'; ?>
  <style>
    .appt-wrap { min-height:100vh; display:flex; align-items:center; justify-content:center; padding:32px 16px;
      background:linear-gradient(160deg,#dce8ff 0%,#eaf0ff 60%,#f5f8ff 100%); }
    .appt-card { background:white; border-radius:24px; padding:40px 44px 36px; width:100%; max-width:680px; box-shadow:0 12px 48px rgba(30,50,150,0.13); }
    .appt-header { display:flex; align-items:center; gap:12px; justify-content:center; margin-bottom:28px; }
    .appt-header span { font-size:1.8rem; }
    .appt-header h1 { font-family:'Playfair Display',serif; font-size:1.8rem; font-weight:800; }

    /* Time slots grid */
    .slots-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; margin-top:8px; }
    .slot-btn {
      padding:12px 8px;
      border:1.5px solid #d1d9f0;
      border-radius:10px;
      background:#f8faff;
      font-family:'DM Sans',sans-serif;
      font-size:0.92rem;
      font-weight:600;
      color:var(--text-dark);
      cursor:pointer;
      transition:all 0.18s;
      text-align:center;
    }
    .slot-btn:hover  { border-color:var(--accent); background:var(--blue-light); color:var(--accent); }
    .slot-btn.active { border-color:var(--accent); background:var(--accent); color:white; }

    /* Patient info box */
    .patient-box {
      background:#f8faff;
      border:1px solid var(--blue-light);
      border-radius:12px;
      padding:16px 20px;
      font-size:0.92rem;
      color:var(--text-mid);
      margin-bottom:20px;
    }
    .patient-box p { margin-bottom:4px; }
    .patient-box strong { color:var(--text-dark); }

    @media(max-width:500px) { .appt-card{padding:24px 16px;} .slots-grid{grid-template-columns:repeat(2,1fr);} }
  </style>
</head>
<body>
<div class="appt-wrap">
  <div class="appt-card">
    <div class="appt-header">
      <span>😊</span>
      <h1>Book Appointment</h1>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" id="apptForm">
      <!-- Hidden time slot value -->
      <input type="hidden" name="time_slot" id="selected_slot" value="<?= htmlspecialchars($_POST['time_slot'] ?? '') ?>"/>

      <div class="form-group">
        <label>📅 Select Date</label>
        <input type="date" name="appt_date" id="appt_date"
               min="<?= date('Y-m-d') ?>"
               value="<?= htmlspecialchars($_POST['appt_date'] ?? '') ?>" required/>
      </div>

      <div class="form-group">
        <label>🕐 Select Time Slot</label>
        <div class="slots-grid" id="slotsGrid">
          <?php foreach ($slots as $s): ?>
            <button type="button" class="slot-btn <?= (($_POST['time_slot'] ?? '') === $s) ? 'active' : '' ?>"
                    onclick="selectSlot(this, '<?= $s ?>')"><?= $s ?></button>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="form-group">
        <label>Describe Your Issue (Optional)</label>
        <textarea name="issue" placeholder="Tell us about your dental concern..."><?= htmlspecialchars($_POST['issue'] ?? '') ?></textarea>
      </div>

      <div class="patient-box">
        <p><strong>Patient Name:</strong> <?= htmlspecialchars($user['full_name']) ?></p>
        <p><strong>Phone:</strong> <?= htmlspecialchars($user['phone']) ?></p>
      </div>

      <button type="submit" class="btn btn-primary">Confirm Booking</button>
    </form>

    <a class="back-link" href="index.php">← Back to Home</a>
  </div>
</div>

<script>
function selectSlot(btn, val) {
  document.querySelectorAll('.slot-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  document.getElementById('selected_slot').value = val;
}

// Validate slot selected before submit
document.getElementById('apptForm').addEventListener('submit', function(e) {
  if (!document.getElementById('selected_slot').value) {
    e.preventDefault();
    alert('Please select a time slot.');
  }
});
</script>
</body>
</html>
