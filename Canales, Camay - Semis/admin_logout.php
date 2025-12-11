<?php
require_once 'config.php';
require_once 'classes/User.php';

$user = new User();
$user->logoutAdmin();

header('Location: admin_login.php');
exit;
?>
