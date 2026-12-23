<?php

$row = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) AS n FROM orders WHERE status = 'Preparing'"));
$badge["orders"] = $row["n"];
$row = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) AS n FROM return_requests WHERE status = 'Pending'"));
$badge["returns"] = $row["n"];
$row = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) AS n FROM contact_messages WHERE reply = ''"));
$badge["messages"] = $row["n"];

$menu = array(
	"dashboard" => array("dashboard.php", "Dashboard"),
	"categories" => array("categories.php", "Categories"),
	"products" => array("products.php", "Products"),
	"orders" => array("orders.php", "Orders"),
	"returns" => array("returns.php", "Returns"),
	"reports" => array("reports.php", "Reports"),
	"stock_report" => array("stock_report.php", "Stock Report"),
	"customers" => array("customers.php", "Customers"),
	"vouchers" => array("vouchers.php", "Vouchers"),
	"notifications" => array("notifications.php", "Notifications"),
	"messages" => array("messages.php", "Messages"),
	"reviews" => array("reviews.php", "Reviews"),
	"logs" => array("logs.php", "Activity Log"),
	"admins" => array("admins.php", "Admins")
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=1280">
<title><?php echo htmlspecialchars($page_title); ?> | Daily Greens Admin</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../style.css">
<link rel="stylesheet" href="admin.css">
<link rel="icon" type="image/png" href="../Index_image/Icon/Logo.png">
</head>
<body class="admin-page">

<div class="admin-shell">
	<div id="admin-sidebar">
		<aside class="admin-sidebar">
			<div class="logo-text">Daily Greens</div>
			<div class="admin-tag">Admin Panel · <?php echo htmlspecialchars($admin_username); ?></div>
			<nav class="admin-nav">
				<?php
				foreach ($menu as $key => $item)
				{
					$class = "";
					if ($key == $admin_page)
						$class = "active";
					echo "<a class='$class' href='" . $item[0] . "'><span>" . $item[1] . "</span>";
					if (isset($badge[$key]) && $badge[$key] > 0)
						echo "<span class='admin-nav-badge'>" . $badge[$key] . "</span>";
					echo "</a>";
				}
				?>
			</nav>
			<a href="../index.php" class="admin-view-site">&larr; View Storefront</a>
			<a href="logout.php" class="admin-logout"><span>Log Out</span></a>
		</aside>
	</div>

	<main class="admin-main">
		<?php
		if (isset($_SESSION["admin_message"]))
		{
			echo "<div class='admin-flash'>" . htmlspecialchars($_SESSION["admin_message"]) . "</div>";
			unset($_SESSION["admin_message"]);
		}
		?>
