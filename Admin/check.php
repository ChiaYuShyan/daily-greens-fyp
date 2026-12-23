<?php
include("../dataconnection.php");
include("../functions.php");

if (!isset($_SESSION["admin_username"]))
{
	header("Location: login.php");
	exit();
}
$admin_username = $_SESSION["admin_username"];

$stmt = mysqli_prepare($con, "SELECT id FROM admins WHERE username = ?");
mysqli_stmt_bind_param($stmt, "s", $admin_username);
mysqli_stmt_execute($stmt);
$found = mysqli_num_rows(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
if ($found == 0)
{
	unset($_SESSION["admin_username"]);
	header("Location: login.php");
	exit();
}

function log_admin($con, $action, $details)
{
	global $admin_username;
	$details = substr($details, 0, 500);
	$sql = "INSERT INTO admin_logs (admin_username, action, details) VALUES (?, ?, ?)";
	$stmt = mysqli_prepare($con, $sql);
	mysqli_stmt_bind_param($stmt, "sss", $admin_username, $action, $details);
	mysqli_stmt_execute($stmt);
	mysqli_stmt_close($stmt);
}

function admin_message($text)
{
	$_SESSION["admin_message"] = $text;
}
?>
