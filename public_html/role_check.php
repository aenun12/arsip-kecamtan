
<?php
session_start();
if (!isset($_SESSION['seksi_id'])) {
     header("Location: index.php"); exit;
}

$role = (int)$_SESSION['seksi_id'];

function only($allowed) {
     global $role;
     if (!in_array($role, $allowed, true)) {
     header("Location: no_access.php"); exit;
}
}