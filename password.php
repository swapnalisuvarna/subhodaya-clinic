<?php

require_once 'config.php';

$db = getDB();

$db->prepare("UPDATE users SET password=? WHERE phone='9999999999'")

   ->execute([password_hash('receptionist', PASSWORD_BCRYPT)]);

$db->prepare("UPDATE users SET password=? WHERE phone='8888888888'")

   ->execute([password_hash('dentist', PASSWORD_BCRYPT)]);

echo "Done! Passwords updated.";

?>