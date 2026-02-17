<?php
session_set_cookie_params(0, '/');
session_name('VANTA_SESSION');
session_start();
session_destroy();
header('Location: login.php');
exit;
?>