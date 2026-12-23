<?php
include("dataconnection.php");
include("functions.php");

if (!isset($_SESSION["compare"]))
	$_SESSION["compare"] = array();

if (isset($_GET["add"]))
{
	$pid = (int)$_GET["add"];
	$check = mysqli_query($con, "SELECT id, name FROM products WHERE id = $pid AND is_deleted = 0 AND is_active = 1");
	$row = mysqli_fetch_assoc($check);
	if ($row)
	{
		if (in_array($pid, $_SESSION["compare"]))
		{
			toast($row["name"] . " is already in your compare list");
		}
		else if (count($_SESSION["compare"]) >= 3)
		{
			toast("You can compare up to 3 products at once. Remove one first.");
		}
		else
		{
			$_SESSION["compare"][] = $pid;
			toast("Added " . $row["name"] . " to Compare (" . count($_SESSION["compare"]) . "/3)");
		}
	}
	go_back("compare.php");
}

if (isset($_GET["remove"]))
{
	$pid = (int)$_GET["remove"];
	$new_list = array();
	foreach ($_SESSION["compare"] as $id)
	{
		if ($id != $pid)
			$new_list[] = $id;
	}
	$_SESSION["compare"] = $new_list;
	header("Location: compare.php");
	exit();
}

if (isset($_GET["clear"]))
{
	$_SESSION["compare"] = array();
	header("Location: compare.php");
	exit();
}

$cat_labels = category_labels($con, true);
$products = array();
$valid_ids = array();
$lowest_price = -1;
$best_rating = -1;
foreach ($_SESSION["compare"] as $pid)
{
	$pid = (int)$pid;
	$res = mysqli_query($con, product_sql() . " AND products.id = $pid GROUP BY products.id");
	$p = mysqli_fetch_assoc($res);
	if ($p)
	{
		$products[] = $p;
		$valid_ids[] = $pid;
		if ($lowest_price < 0 || $p["price"] < $lowest_price)
			$lowest_price = $p["price"];
		if ($p["review_count"] > 0 && ($best_rating < 0 || $p["avg_rating"] > $best_rating))
			$best_rating = $p["avg_rating"];
	}
}
$_SESSION["compare"] = $valid_ids;

$title = "Compare Products";
$active_cat = "compare";
include("header.php");
?>

<div class="page-banner">
	<h1>Compare Products</h1>
	<p>Compare up to 3 organic products side by side (price, pack size, ratings, expiry &amp; origin).</p>
</div>

<section class="account-page compare-page">
	<?php if (count($products) == 0) { ?>
		<div class="account-card compare-empty-card">
			<h2>Your compare list is empty</h2>
			<p class="wallet-note">Open any product page and click <strong>Compare</strong> to add up to 3 items here.</p>
			<a href="shop.php" class="btn">Browse Products</a>
		</div>
	<?php } else { ?>
		<div class="account-card">
			<div class="compare-head">
				<h2 class="compare-title">Comparing <?php echo count($products); ?> of 3 Products</h2>
				<div>
					<?php if (count($products) < 3) { ?><a href="shop.php" class="btn btn-outline btn-sm">+ Add Another Product</a> <?php } ?>
					<a href="compare.php?clear=1" class="btn btn-danger btn-sm">Clear All</a>
				</div>
			</div>

			<table class="cart-table compare-table">
				<tr>
					<th class="compare-feature-col">Feature</th>
					<?php foreach ($products as $p) { ?>
						<th class="compare-center">
							<a href="product.php?id=<?php echo $p["id"]; ?>">
								<img class="compare-thumb" src="<?php echo htmlspecialchars($p["image"]); ?>" alt="">
								<?php echo htmlspecialchars($p["name"]); ?>
							</a>
							<div class="compare-remove-wrap"><a class="compare-remove-link" href="compare.php?remove=<?php echo $p["id"]; ?>">Remove</a></div>
						</th>
					<?php } ?>
				</tr>
				<tr>
					<td><strong>Price</strong></td>
					<?php foreach ($products as $p) { ?>
						<td class="compare-center">
							<strong class="compare-price"><?php echo price_html($p); ?></strong>
							<?php if (count($products) > 1 && $p["price"] == $lowest_price) { ?>
								<div><span class="default-tag">Lowest Price</span></div>
							<?php } ?>
						</td>
					<?php } ?>
				</tr>
				<tr>
					<td><strong>Pack Size / Unit Price</strong></td>
					<?php foreach ($products as $p) { ?>
						<td class="compare-center"><?php if (pack_line($p) != "") echo pack_line($p); else echo "-"; ?></td>
					<?php } ?>
				</tr>
				<tr>
					<td><strong>Category</strong></td>
					<?php foreach ($products as $p) {
						$cat_name = ucfirst($p["category"]);
						if (isset($cat_labels[$p["category"]]))
							$cat_name = $cat_labels[$p["category"]];
						$sub_name = "";
						if ($p["subcategory"] != "")
						{
							$stmt = mysqli_prepare($con, "SELECT label FROM categories WHERE category_key = ? AND parent_id IS NOT NULL LIMIT 1");
							mysqli_stmt_bind_param($stmt, "s", $p["subcategory"]);
							mysqli_stmt_execute($stmt);
							$sub_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
							mysqli_stmt_close($stmt);
							if ($sub_row)
								$sub_name = $sub_row["label"];
							else
								$sub_name = ucfirst(str_replace("_", " ", $p["subcategory"]));
						}
					?>
						<td class="compare-center"><?php echo htmlspecialchars($cat_name); ?><?php if ($sub_name != "") echo " / " . htmlspecialchars($sub_name); ?></td>
					<?php } ?>
				</tr>
				<tr>
					<td><strong>Rating</strong></td>
					<?php foreach ($products as $p) { ?>
						<td class="compare-center">
							<?php if ($p["review_count"] > 0) { ?>
								<?php echo number_format($p["avg_rating"], 1); ?> ★ (<?php echo $p["review_count"]; ?> reviews)
								<?php if (count($products) > 1 && $best_rating >= 0 && $p["avg_rating"] == $best_rating) { ?>
									<div><span class="default-tag compare-rated-tag">Highest Rated</span></div>
								<?php } ?>
							<?php } else { ?>
								No reviews yet
							<?php } ?>
						</td>
					<?php } ?>
				</tr>
				<tr>
					<td><strong>Popularity</strong></td>
					<?php foreach ($products as $p) { ?>
						<td class="compare-center"><?php echo $p["purchase_count"]; ?> bought</td>
					<?php } ?>
				</tr>
				<tr>
					<td><strong>Stock Status</strong></td>
					<?php foreach ($products as $p) { ?>
						<td class="compare-center">
							<?php
							if (is_expired($p) || $p["stock_quantity"] <= 0)
								echo "Out of stock";
							else
								echo "In stock (" . $p["stock_quantity"] . " available)";
							?>
						</td>
					<?php } ?>
				</tr>
				<tr>
					<td><strong>Best Before</strong></td>
					<?php foreach ($products as $p) { ?>
						<td class="compare-center"><?php if (!is_expired($p) && isset($p["expiry_date"]) && $p["expiry_date"] != null) echo date("j M Y", strtotime($p["expiry_date"])); else echo "-"; ?></td>
					<?php } ?>
				</tr>
				<tr>
					<td><strong>Details &amp; Origin</strong></td>
					<?php foreach ($products as $p) {
						$details_text = $p["description"];
						if ($p["facts"] != "")
							$details_text = $p["facts"];
					?>
						<td class="compare-details"><?php echo str_replace(array("\r\n", "\n"), "<br>", htmlspecialchars($details_text)); ?></td>
					<?php } ?>
				</tr>
				<tr>
					<td><strong>Action</strong></td>
					<?php foreach ($products as $p) { ?>
						<td class="compare-center">
							<?php if (!is_expired($p) && $p["stock_quantity"] > 0) { ?>
								<form method="post" action="cart.php">
									<input type="hidden" name="product_id" value="<?php echo $p["id"]; ?>">
									<input type="hidden" name="qty" value="1">
									<button type="submit" name="addbtn" class="btn btn-sm">Add to Cart</button>
								</form>
							<?php } else { ?>
								<button type="button" class="btn btn-sm" disabled>Out of Stock</button>
							<?php } ?>
						</td>
					<?php } ?>
				</tr>
			</table>
		</div>
	<?php } ?>
</section>

<?php include("footer.php"); ?>
