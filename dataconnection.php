<?php

mysqli_report(MYSQLI_REPORT_OFF);
$con = @mysqli_connect("localhost", "root", "", "daily_greens");

if (!$con)
{
	die("Could not connect to the database. Start MySQL in XAMPP and import sql/daily_greens.sql.");
}

date_default_timezone_set("Asia/Kuala_Lumpur");

session_name("dailygreens");
session_start();

$customer_id = 0;
if (isset($_SESSION["customer_id"]))
{
	$customer_id = (int)$_SESSION["customer_id"];

	$check = mysqli_query($con, "SELECT id FROM customers WHERE id = $customer_id AND is_active = 1");
	if (mysqli_num_rows($check) == 0)
	{
		unset($_SESSION["customer_id"]);
		$customer_id = 0;
	}
}
?>
