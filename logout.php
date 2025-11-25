<?php
session_start();
session_destroy();
header('Location: /PEWD/room-reservation/login.php');
exit();
?>
