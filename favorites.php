<?php
include("dataconnection.php");
include("functions.php");

need_login();

if (isset($_GET["toggle"]))
{
	$product_id = (int)$_GET["toggle"];
	$check = mysqli_query($con, "SELECT id FROM favorites WHERE customer_id = $customer_id AND product_id = $product_id");
	if (mysqli_num_rows($check) > 0)
	{
		mysqli_query($con, "DELETE FROM favorites WHERE customer_id = $customer_id AND product_id = $product_id");
		toast("Removed from favorites");
	}
	else
	{
		$exists = mysqli_query($con, "SELECT id FROM products WHERE id = $product_id AND is_deleted = 0 AND is_active = 1");
		if (mysqli_num_rows($exists) > 0)
		{
			mysqli_query($con, "INSERT INTO favorites (customer_id, product_id) VALUES ($customer_id, $product_id)");
			toast("Added to favorites");
		}
		else
		{
			toast("That product was not found.");
		}
	}
	go_back("favorites.php");
}

if (isset($_POST["addallbtn"]))
{
	$favs = mysqli_query($con, "SELECT products.id FROM favorites JOIN products ON products.id = favorites.product_id
	                            WHERE favorites.customer_id = $customer_id AND products.stock_quantity > 0 AND products.is_active = 1 AND products.is_deleted = 0");
	$added = 0;
	while ($f = mysqli_fetch_assoc($favs))
	{
		$product_id = $f["id"];
		$check = mysqli_query($con, "SELECT id FROM cart_items WHERE customer_id = $customer_id AND product_id = $product_id");
		if (mysqli_num_rows($check) == 0)
		{
			mysqli_query($con, "INSERT INTO cart_items (customer_id, product_id, qty) VALUES ($customer_id, $product_id, 1)");
			$added++;
		}
	}
	toast($added . " item(s) added to your cart");
	header("Location: cart.php");
	exit();
}

$result = mysqli_query($con, product_sql() . " AND products.id IN (SELECT product_id FROM favorites WHERE customer_id = $customer_id) GROUP BY products.id ORDER BY products.name");

$title = "Favorites";
include("header.php");
?>

<div class="page-banner">
	<h1>My Favorites</h1>
	<p>The products you starred.</p>
</div>

<section class="product-section">
	<?php if (mysqli_num_rows($result) == 0) { ?>
		<div class="empty-state"><h3>No favorites yet</h3><p>Press the star on any product to save it here. <a href="shop.php">Shop now</a></p></div>
	<?php } else { ?>
		<form method="post" class="favorites-bar">
			<span><?php echo mysqli_num_rows($result); ?> favorite(s)</span>
			<button type="submit" name="addallbtn" class="btn btn-sm">Add All to Cart</button>
		</form>
		<div class="product-grid">
			<?php while ($p = mysqli_fetch_assoc($result)) { product_card($p); } ?>
		</div>
	<?php } ?>
</section>

<?php include("footer.php"); ?>
