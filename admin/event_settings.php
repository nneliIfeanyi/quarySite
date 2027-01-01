<?php
require_once '../includes/admin_auth.php';
requireAdminLogin();

header('Location: events.php');
exit();
