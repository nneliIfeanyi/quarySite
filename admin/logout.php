<?php
require_once '../includes/admin_auth.php';
startAdminSession();
clearAdminSession();
header('Location: index.php');
exit();
?>
