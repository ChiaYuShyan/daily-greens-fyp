<?php
include("../dataconnection.php");

unset($_SESSION["admin_username"]);

header("Location: login.php");
exit();
?>
