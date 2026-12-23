<?php
include("dataconnection.php");

unset($_SESSION["customer_id"]);
unset($_SESSION["compare"]);
unset($_SESSION["recent"]);
unset($_SESSION["picked_voucher"]);

header("Location: index.php");
exit();
?>
