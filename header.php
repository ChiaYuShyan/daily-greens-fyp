<?php

if (!isset($active_cat))
	$active_cat = "";

$banner = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM site_banner WHERE id = 1"));

$top_categories = mysqli_query($con, "SELECT * FROM categories WHERE parent_id IS NULL ORDER BY id");

$favorite_ids = array();
$cart_count = 0;
$unread_count = 0;
$me = null;

if ($customer_id > 0)
{
	check_birthday_voucher($con, $customer_id);

	$me = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM customers WHERE id = $customer_id"));

	$fav_result = mysqli_query($con, "SELECT favorites.product_id FROM favorites JOIN products ON products.id = favorites.product_id
	                                  WHERE favorites.customer_id = $customer_id AND products.is_active = 1 AND products.is_deleted = 0");
	while ($fav = mysqli_fetch_assoc($fav_result))
	{
		$favorite_ids[] = $fav["product_id"];
	}

	$row = mysqli_fetch_assoc(mysqli_query($con, "SELECT SUM(qty) AS total FROM cart_items WHERE customer_id = $customer_id"));
	$cart_count = $row["total"] + 0;

	$seen = $me["notif_seen_at"];
	if ($seen == null)
		$seen = "2000-01-01";
	$row = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) AS total FROM notifications WHERE (customer_id = $customer_id OR customer_id IS NULL) AND created_at > '$seen'"));
	$unread_count = $row["total"];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=1280">
<title><?php echo htmlspecialchars($title); ?> | Daily Greens</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,600&family=DM+Serif+Display:ital@0;1&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="account.css">
<link rel="icon" type="image/png" href="Index_image/Icon/Logo.png">
</head>
<body<?php if (!$banner || $banner["is_active"] != 1) echo " class='no-topbar'"; ?>>

<div class="top-fixed">
	<?php if ($banner && $banner["is_active"] == 1) { ?>
		<div class="topbar is-pushed" id="topbar">
			<span class="topbar-message"><?php echo htmlspecialchars($banner["message"]); ?></span>
			<button type="button" class="topbar-close" onclick="closeTopbar()">×</button>
		</div>
	<?php } ?>

	<header>
		<div class="header-left">
			<button class="menu-btn" type="button" onclick="openMenu()"><span></span><span></span><span></span></button>
			<a href="index.php" class="header-logo">
				<span class="logo-ring"><img src="Index_image/Icon/Logo.png" alt="Daily Greens Logo" class="logo-img"></span>
				<span class="logo-wordmark">
					<span class="logo-text">Daily Greens</span>
					<span class="logo-sub">Organic Grocer</span>
				</span>
			</a>
		</div>

		<div class="header-search">
			<form method="get" action="shop.php">
				<input type="text" name="q" placeholder="Search fruit, vegetables, snacks..." value="<?php if (isset($_GET["q"])) echo htmlspecialchars($_GET["q"]); ?>">
				<button type="submit" class="search-submit-btn" title="Search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"></circle><line x1="21" y1="21" x2="16.6" y2="16.6"></line></svg></button>
			</form>
		</div>

		<div class="header-actions">
			<?php if ($customer_id > 0) { ?>
				<a href="notifications.php" class="icon-btn" title="Notifications">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.7 21a2 2 0 0 1-3.4 0"></path></svg>
					<?php if ($unread_count > 0) { ?><span class="cart-badge"><?php echo $unread_count; ?></span><?php } ?>
				</a>
			<?php } ?>
			<a href="favorites.php" class="icon-btn" title="Favorites">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="M12 2.8 14.8 9 21.6 9.8 16.6 14.3 18 21 12 17.5 6 21 7.4 14.3 2.4 9.8 9.2 9Z"></path></svg>
				<?php if (count($favorite_ids) > 0) { ?><span class="cart-badge"><?php echo count($favorite_ids); ?></span><?php } ?>
			</a>
			<?php if ($customer_id > 0 && $me) {
				$name_parts = explode(" ", trim($me["name"]));
				$first_word = $name_parts[0];
			?>
				<a href="account.php" class="icon-btn account-name" title="My Account">
					<?php if ($me["avatar_path"] != "") { ?>
						<img class="header-avatar" src="<?php echo htmlspecialchars($me["avatar_path"]); ?>" alt="">
					<?php } else { ?>
						<span class="header-avatar-init"><?php echo strtoupper(substr($me["name"], 0, 1)); ?></span>
					<?php } ?>
					<span class="account-name-text"><?php echo htmlspecialchars($first_word); ?></span>
				</a>
			<?php } else { ?>
				<a href="account.php" class="icon-btn" title="My Account">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="8" r="4"></circle><path d="M4 20c0-4.4 3.6-7 8-7s8 2.6 8 7"></path></svg>
				</a>
			<?php } ?>
			<a href="orders.php" class="icon-btn" title="My Orders">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h11v9H3z"></path><path d="M14 10h4l3 3v3h-7z"></path><circle cx="7" cy="18" r="1.8"></circle><circle cx="17.5" cy="18" r="1.8"></circle></svg>
			</a>
			<a href="cart.php" class="icon-btn" title="Cart">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8h12l-1.1 10.1a2 2 0 0 1-2 1.9H9.1a2 2 0 0 1-2-1.9L6 8Z"></path><path d="M9 8V6a3 3 0 0 1 6 0v2"></path></svg>
				<?php if ($cart_count > 0) { ?><span class="cart-badge"><?php echo $cart_count; ?></span><?php } ?>
			</a>
		</div>
	</header>

	<nav class="category-bar">
		<?php while ($bar_cat = mysqli_fetch_assoc($top_categories)) { ?>
			<a href="shop.php?cat=<?php echo $bar_cat["category_key"]; ?>" <?php if ($active_cat == $bar_cat["category_key"]) echo "class='active'"; ?>><?php echo htmlspecialchars($bar_cat["label"]); ?></a>
		<?php } ?>
		<a href="shop.php?best=1" <?php if ($active_cat == "best") echo "class='active'"; ?>>Best Sellers</a>
		<a href="shop.php?deals=1" <?php if ($active_cat == "deals") echo "class='active'"; ?>>Deals</a>
		<a href="planner.php" <?php if ($active_cat == "planner") echo "class='active'"; ?>>Budget Basket</a>
		<a href="compare.php" <?php if ($active_cat == "compare") echo "class='active'"; ?>>Compare<?php if (isset($_SESSION["compare"]) && count($_SESSION["compare"]) > 0) echo " (" . count($_SESSION["compare"]) . ")"; ?></a>
		<a href="shop.php" <?php if ($active_cat == "all") echo "class='active'"; ?>>Shop All</a>
	</nav>
</div>

<?php
if (isset($_SESSION["toast"]))
{
	echo "<div class='toast show'>" . htmlspecialchars($_SESSION["toast"]) . "</div>";
	unset($_SESSION["toast"]);
}
?>

<div class="overlay" id="overlay" onclick="closeMenu()"></div>

<nav class="side-nav" id="sideNav">
	<button class="close-btn" type="button" onclick="closeMenu()">×</button>
	<h2>Menu</h2>
	<ul>
		<li><a href="index.php">Home</a></li>
		<li>
			<details>
				<summary>Info</summary>
				<ul class="sub-list">
					<li><a href="about.php">About Us</a></li>
					<li><a href="contact.php">Contact Us</a></li>
					<li><a href="shipping.php">Shipping Policy</a></li>
				</ul>
			</details>
		</li>
		<li>
			<details>
				<summary>Shop</summary>
				<ul class="sub-list">
					<li><a href="shop.php?best=1">Best Sellers</a></li>
					<li><a href="shop.php">Shop All</a></li>
					<?php
					$side_top = mysqli_query($con, "SELECT * FROM categories WHERE parent_id IS NULL ORDER BY id");
					while ($top = mysqli_fetch_assoc($side_top))
					{
					?>
						<li>
							<details>
								<summary><?php echo htmlspecialchars($top["label"]); ?></summary>
								<ul class="sub-list">
									<li><a href="shop.php?cat=<?php echo $top["category_key"]; ?>">All <?php echo htmlspecialchars($top["label"]); ?></a></li>
									<?php
									$parent = $top["id"];
									$subs = mysqli_query($con, "SELECT * FROM categories WHERE parent_id = $parent ORDER BY id");
									while ($side_sub = mysqli_fetch_assoc($subs))
									{
										echo "<li><a href='shop.php?cat=" . $top["category_key"] . "&sub=" . $side_sub["category_key"] . "'>" . htmlspecialchars($side_sub["label"]) . "</a></li>";
									}
									?>
								</ul>
							</details>
						</li>
					<?php
					}
					?>
				</ul>
			</details>
		</li>
		<li><a href="planner.php">Budget Basket</a></li>
		<li><a href="compare.php">Compare Products</a></li>
		<li><a href="favorites.php">Favorites</a></li>
		<li><a href="orders.php">My Orders</a></li>
		<li><a href="reviews.php">Reviews</a></li>
	</ul>
	<div class="side-nav-account">
		<?php if ($customer_id > 0) { ?>
			<p>Hi, <?php echo htmlspecialchars($me["name"]); ?></p>
			<a class="btn btn-sm" href="account.php">My Account</a>
			<a class="btn btn-outline btn-sm" href="logout.php">Log Out</a>
		<?php } else { ?>
			<p>Log in for your orders, wallet and vouchers.</p>
			<a class="btn btn-sm" href="login.php">Log In</a>
			<a class="btn btn-outline btn-sm" href="register.php">Create Account</a>
		<?php } ?>
	</div>
</nav>
