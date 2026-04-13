<?php
require_once 'config.php';
requireRole('dentist');

$db   = getDB();
$user = currentUser();
$id   = (int)($_GET['id'] ?? 0);

if (!$id) { header("Location: dentist.php"); exit; }

// Fetch appointment
$stmt = $db->prepare("SELECT * FROM appointments WHERE id=? LIMIT 1");
$stmt->execute([$id]);
$appt = $stmt->fetch();

if (!$appt) { header("Location: dentist.php"); exit; }

// Mark as in-consultation if not already
if ($appt['status'] === 'arrived' || $appt['status'] === 'waiting') {
    $db->prepare("UPDATE appointments SET status='in-consultation' WHERE id=?")->execute([$id]);
    $appt['status'] = 'in-consultation';
}

// Fetch existing consultation if any
$cstmt = $db->prepare("SELECT * FROM consultations WHERE appointment_id=? LIMIT 1");
$cstmt->execute([$id]);
$consult = $cstmt->fetch();

$error = '';

// ── SAVE ─────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $symptoms = trim($_POST['symptoms']  ?? '');
    $diagnosis= trim($_POST['diagnosis'] ?? '');
    $medicines= trim($_POST['medicines'] ?? '');
    $notes    = trim($_POST['notes']     ?? '');
    $cost     = trim($_POST['cost']      ?? '');
    $costVal  = $cost !== '' ? (float)$cost : null;

    if ($consult) {
        $db->prepare("
            UPDATE consultations
            SET symptoms=?,diagnosis=?,medicines=?,notes=?,treatment_cost=?
            WHERE appointment_id=?
        ")->execute([$symptoms,$diagnosis,$medicines,$notes,$costVal,$id]);
    } else {
        $db->prepare("
            INSERT INTO consultations (appointment_id,dentist_id,symptoms,diagnosis,medicines,notes,treatment_cost)
            VALUES (?,?,?,?,?,?,?)
        ")->execute([$id,$user['id'],$symptoms,$diagnosis,$medicines,$notes,$costVal]);
    }

    // Mark appointment as completed and send back to reception
    $db->prepare("UPDATE appointments SET status='completed' WHERE id=?")->execute([$id]);
    setFlash('success', "Consultation completed. Token: " . $appt['token_number']);
    header("Location: dentist.php"); exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Consultation – <?= htmlspecialchars($appt['token_number']) ?></title>
  <?php include 'partials/head.php'; ?>
  <style>
    .consult-wrap { max-width:860px; margin:0 auto; padding:32px 24px; }
    .back-btn { display:inline-flex; align-items:center; gap:6px; color:var(--text-mid); text-decoration:none;
      font-size:0.92rem; font-weight:500; margin-bottom:24px; }
    .back-btn:hover { color:var(--accent); }

    .consult-header {
      background:white; border-radius:var(--radius); padding:24px 28px;
      box-shadow:var(--shadow); margin-bottom:20px;
      display:flex; justify-content:space-between; align-items:flex-start;
    }
    .consult-header h1 { font-family:'Playfair Display',serif; font-size:1.6rem; font-weight:800; margin-bottom:4px; }
    .consult-header .doctor { color:var(--text-light); font-size:0.9rem; }
    .consult-header .token-disp { font-family:'Playfair Display',serif; font-size:1.5rem; font-weight:800; color:var(--accent); }

    .info-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:4px; }
    .info-item .key { font-size:0.8rem; color:var(--text-light); margin-bottom:2px; }
    .info-item .val { font-weight:600; font-size:0.95rem; }

    .form-card { background:white; border-radius:var(--radius); padding:28px; box-shadow:var(--shadow); margin-bottom:20px; }

    .voice-btn {
      background:none; border:none; cursor:pointer; font-size:1.2rem;
      position:absolute; bottom:10px; right:10px; opacity:0.5;
      transition:opacity 0.2s;
    }
    .voice-btn:hover, .voice-btn.recording { opacity:1; }
    .voice-btn.recording { color:red; animation:pulse-dot 0.8s infinite; }
    .textarea-wrap { position:relative; }
    .textarea-wrap textarea { padding-right:40px; }
  </style>
</head>
<body style="background:#f8faff;">
<div class="consult-wrap">

  <a href="dentist.php" class="back-btn">← Back to Dashboard</a>

  <!-- Header -->
  <div class="consult-header">
    <div>
      <h1>Consultation</h1>
      <div class="doctor">Dr. <?= htmlspecialchars($user['full_name']) ?></div>
      <div style="margin-top:16px;" class="info-grid">
        <div class="info-item"><div class="key">Patient Name</div><div class="val"><?= htmlspecialchars($appt['patient_name']) ?></div></div>
        <div class="info-item"><div class="key">Phone</div><div class="val"><?= htmlspecialchars($appt['patient_phone']) ?></div></div>
        <div class="info-item"><div class="key">Appointment Type</div><div class="val"><?= ucfirst($appt['appt_type']) ?></div></div>
        <div class="info-item"><div class="key">Time</div><div class="val"><?= htmlspecialchars($appt['time_slot']) ?></div></div>
      </div>
    </div>
    <div style="text-align:right;">
      <div style="font-size:0.8rem;color:var(--text-light);margin-bottom:4px;">Token</div>
      <div class="token-disp"><?= htmlspecialchars($appt['token_number']) ?></div>
    </div>
  </div>

  <!-- Consultation Form -->
  <form method="POST" class="form-card">

    <div class="form-group">
      <label>Symptoms / Chief Complaint</label>
      <div class="textarea-wrap">
        <textarea name="symptoms" id="symptoms" placeholder="Enter patient's symptoms..."><?= htmlspecialchars($consult['symptoms'] ?? $appt['issue'] ?? '') ?></textarea>
        <button type="button" class="voice-btn" onclick="startVoice('symptoms')" title="Voice Input">🎙️</button>
      </div>
    </div>

    <div class="form-group">
      <label>Diagnosis</label>
      <div class="textarea-wrap">
        <textarea name="diagnosis" id="diagnosis" placeholder="Enter diagnosis..."><?= htmlspecialchars($consult['diagnosis'] ?? '') ?></textarea>
        <button type="button" class="voice-btn" onclick="startVoice('diagnosis')" title="Voice Input">🎙️</button>
      </div>
    </div>

    <div class="form-group">
      <label>Medicines / Prescription</label>
      <div class="textarea-wrap">
        <textarea name="medicines" id="medicines" placeholder="List prescribed medicines..."><?= htmlspecialchars($consult['medicines'] ?? '') ?></textarea>
        <button type="button" class="voice-btn" onclick="startVoice('medicines')" title="Voice Input">🎙️</button>
      </div>
    </div>

    <div class="form-group">
      <label>Additional Notes</label>
      <div class="textarea-wrap">
        <textarea name="notes" id="notes" placeholder="Any additional notes or follow-up instructions..."><?= htmlspecialchars($consult['notes'] ?? '') ?></textarea>
        <button type="button" class="voice-btn" onclick="startVoice('notes')" title="Voice Input">🎙️</button>
      </div>
    </div>

    <div class="form-group">
      <label>Treatment Cost (₹)</label>
      <input type="number" name="cost" placeholder="Enter cost in rupees" min="0" step="0.01"
             value="<?= htmlspecialchars($consult['treatment_cost'] ?? '') ?>"/>
    </div>

    <button type="submit" class="btn btn-primary">
      ✈️ Complete &amp; Send to Reception
    </button>
  </form>

</div>

<script>
// Simple Web Speech API voice input
let activeRecognition = null;

function startVoice(fieldId) {
  if (!('webkitSpeechRecognition' in window) && !('SpeechRecognition' in window)) {
    alert('Voice input is not supported in this browser. Try Chrome.');
    return;
  }
  const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
  if (activeRecognition) { activeRecognition.stop(); activeRecognition = null; return; }

  const recognition = new SpeechRecognition();
  recognition.lang = 'en-IN';
  recognition.interimResults = false;
  recognition.continuous = false;

  const btn = document.querySelector(`[onclick="startVoice('${fieldId}')"]`);
  btn.classList.add('recording');

  recognition.onresult = function(event) {
    const transcript = event.results[0][0].transcript;
    const ta = document.getElementById(fieldId);
    ta.value += (ta.value ? ' ' : '') + transcript;
    btn.classList.remove('recording');
    activeRecognition = null;
  };
  recognition.onerror = function() { btn.classList.remove('recording'); activeRecognition = null; };
  recognition.onend   = function() { btn.classList.remove('recording'); activeRecognition = null; };

  activeRecognition = recognition;
  recognition.start();
}
</script>
</body>
</html>
