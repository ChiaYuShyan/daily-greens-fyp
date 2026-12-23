<?php
include("dataconnection.php");
include("functions.php");

if (isset($_POST["addbtn"]) || isset($_POST["buynowbtn"]))
{
	if ($customer_id == 0)
	{
		toast("Please log in to add items to your cart");
		header("Location: login.php?back=" . urlencode("product.php?id=" . (int)$_POST["product_id"]));
		exit();
	}

	$product_id = (int)$_POST["product_id"];
	$qty = (int)$_POST["qty"];
	if ($qty < 1)
		$qty = 1;

	$product = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM products WHERE id = $product_id AND is_deleted = 0 AND is_active = 1"));
	if (!$product || $product["stock_quantity"] <= 0)
	{
		toast("Sorry, this product is out of stock");
		go_back("shop.php");
	}
	if (is_expired($product))
	{
		toast("Sorry, this product is out of stock");
		go_back("shop.php");
	}

	$result = mysqli_query($con, "SELECT * FROM cart_items WHERE customer_id = $customer_id AND product_id = $product_id");
	$row = mysqli_fetch_assoc($result);
	if ($row)
	{
		if (isset($_POST["addbtn"]))
			$qty = $row["qty"] + $qty;
		if ($qty > $product["stock_quantity"])
			$qty = $product["stock_quantity"];
		mysqli_query($con, "UPDATE cart_items SET qty = $qty, is_selected = 1 WHERE id = " . $row["id"]);
	}
	else
	{
		if ($qty > $product["stock_quantity"])
			$qty = $product["stock_quantity"];
		mysqli_query($con, "INSERT INTO cart_items (customer_id, product_id, qty) VALUES ($customer_id, $product_id, $qty)");
	}

	if (isset($_POST["buynowbtn"]))
	{
		mysqli_query($con, "UPDATE cart_items SET is_selected = 0 WHERE customer_id = $customer_id AND product_id <> $product_id");
		header("Location: checkout.php");
		exit();
	}

	toast("Added " . $product["name"] . " to cart");
	go_back("cart.php");
}

need_login();

if (isset($_GET["plus"]))
{
	$item_id = (int)$_GET["plus"];
	mysqli_query($con, "UPDATE cart_items JOIN products ON products.id = cart_items.product_id
	                    SET cart_items.qty = cart_items.qty + 1
	                    WHERE cart_items.id = $item_id AND cart_items.customer_id = $customer_id AND cart_items.qty < products.stock_quantity");
	header("Location: cart.php");
	exit();
}
if (isset($_GET["minus"]))
{
	$item_id = (int)$_GET["minus"];
	mysqli_query($con, "UPDATE cart_items SET qty = qty - 1 WHERE id = $item_id AND customer_id = $customer_id AND qty > 1");
	header("Location: cart.php");
	exit();
}
if (isset($_GET["remove"]))
{
	$item_id = (int)$_GET["remove"];
	mysqli_query($con, "DELETE FROM cart_items WHERE id = $item_id AND customer_id = $customer_id");
	header("Location: cart.php");
	exit();
}
if (isset($_GET["fix"]))
{
	$item_id = (int)$_GET["fix"];
	$row = mysqli_fetch_assoc(mysqli_query($con, "SELECT cart_items.id, products.stock_quantity FROM cart_items
	                                              JOIN products ON products.id = cart_items.product_id
	                                              WHERE cart_items.id = $item_id AND cart_items.customer_id = $customer_id"));
	if ($row)
	{
		if ($row["stock_quantity"] <= 0)
			mysqli_query($con, "DELETE FROM cart_items WHERE id = $item_id AND customer_id = $customer_id");
		else
			mysqli_query($con, "UPDATE cart_items SET qty = " . (int)$row["stock_quantity"] . " WHERE id = $item_id AND customer_id = $customer_id");
	}
	header("Location: cart.php");
	exit();
}
if (isset($_GET["tick"]))
{
	$item_id = (int)$_GET["tick"];
	mysqli_query($con, "UPDATE cart_items SET is_selected = 1 - is_selected WHERE id = $item_id AND customer_id = $customer_id");
	header("Location: cart.php");
	exit();
}
if (isset($_GET["tickall"]))
{
	$value = ($_GET["tickall"] == "1") ? 1 : 0;
	mysqli_query($con, "UPDATE cart_items SET is_selected = $value WHERE customer_id = $customer_id");
	header("Location: cart.php");
	exit();
}

$sql = "SELECT cart_items.*, products.name, products.price, products.image, products.stock_quantity, products.expiry_date, products.pack_size, products.pack_unit, products.is_active, products.is_deleted
        FROM cart_items JOIN products ON products.id = cart_items.product_id
        WHERE cart_items.customer_id = $customer_id ORDER BY cart_items.id";
$result = mysqli_query($con, $sql);
$cart_rows = array();
$stock_problem = false;
while ($r = mysqli_fetch_assoc($result))
{
	$r["expired"] = is_expired($r);
	$r["unavailable"] = ($r["is_active"] == 0 || $r["is_deleted"] == 1 || $r["stock_quantity"] <= 0);
	$r["over_stock"] = (!$r["unavailable"] && $r["qty"] > $r["stock_quantity"]);
	if ($r["is_selected"] == 1 && ($r["unavailable"] || $r["over_stock"] || $r["expired"]))
		$stock_problem = true;
	$cart_rows[] = $r;
}

$title = "Cart";
include("header.php");
?>

<div class="page-banner">
	<h1>Your Cart</h1>
	<p>Tick the items you want to pay for now.</p>
</div>

<?php if (count($cart_rows) == 0) { ?>

	<div class="cart-empty-msg">Your cart is empty. <a href="shop.php">Start shopping</a></div>

<?php } else { ?>

	<?php if ($stock_problem) { ?>
		<p class="error-banner cart-error-banner">Some selected items in your cart are out of stock or exceed the available stock. Please update or remove them before checking out.</p>
	<?php } ?>

	<div class="cart-layout">
		<div class="cart-section">
			<table class="cart-table">
				<tr>
					<th class="cart-select-col"></th>
					<th>Item</th>
					<th>Price</th>
					<th>Quantity</th>
					<th>Subtotal</th>
					<th></th>
				</tr>
				<?php
				$subtotal = 0;
				$selected_count = 0;
				$all_ticked = true;
				foreach ($cart_rows as $item)
				{
					$line_total = $item["price"] * $item["qty"];
					if ($item["is_selected"] == 1)
					{
						$subtotal += $line_total;
						$selected_count += $item["qty"];
					}
					else
					{
						$all_ticked = false;
					}
				?>
					<tr>
						<td class="cart-select-col">
							<input type="checkbox" <?php if ($item["is_selected"] == 1) echo "checked"; ?> onclick="location='cart.php?tick=<?php echo $item["id"]; ?>'">
						</td>
						<td>
							<div class="cart-item-name">
								<span class="thumb"><img src="<?php echo $item["image"]; ?>" alt=""></span>
								<span class="cart-item-detail">
									<a href="product.php?id=<?php echo $item["product_id"]; ?>"><?php echo htmlspecialchars($item["name"]); ?></a>
									<?php if ($item["expired"] || $item["unavailable"]) { ?>
										<span class="cart-item-sub cart-item-error">Out of stock - please remove this item</span>
									<?php } else if ($item["over_stock"]) { ?>
										<span class="cart-item-sub cart-item-error">Only <?php echo $item["stock_quantity"]; ?> left in stock - <a href="cart.php?fix=<?php echo $item["id"]; ?>">Set to <?php echo $item["stock_quantity"]; ?></a></span>
									<?php } else if ($item["qty"] == $item["stock_quantity"]) { ?>
										<span class="cart-item-sub">Only <?php echo $item["stock_quantity"]; ?> in stock</span>
									<?php } ?>
								</span>
							</div>
						</td>
						<td><?php echo money($item["price"]); ?></td>
						<td>
							<div class="cart-stepper">
								<a class="cart-step-btn" href="cart.php?minus=<?php echo $item["id"]; ?>">−</a>
								<span class="cart-step-qty"><?php echo $item["qty"]; ?></span>
								<a class="cart-step-btn" href="cart.php?plus=<?php echo $item["id"]; ?>">+</a>
							</div>
						</td>
						<td><?php echo money($line_total); ?></td>
						<td><a href="cart.php?remove=<?php echo $item["id"]; ?>" onclick="return confirm('Remove this item from your cart?')">Remove</a></td>
					</tr>
				<?php
				}
				?>
			</table>
			<p class="cart-select-hint">
				<?php if ($all_ticked) { ?>
					<a href="cart.php?tickall=0">Untick all</a>
				<?php } else { ?>
					<a href="cart.php?tickall=1">Tick all</a>
				<?php } ?>
			</p>
		</div>

		<div class="cart-summary">
			<div class="summary-box">
				<h3>Order Summary</h3>
				<?php
				$shipping = 6.90;
				if ($subtotal >= 80 || $subtotal == 0)
					$shipping = 0;
				$percent = round($subtotal / 80 * 100);
				if ($percent > 100)
					$percent = 100;
				?>
				<div class="free-ship<?php if ($subtotal >= 80) echo " free-ship-done"; ?>">
					<div class="free-ship-text">
						<?php
						if ($subtotal >= 80)
							echo "You get free delivery!";
						else
							echo "Add " . money(80 - $subtotal) . " more for free delivery";
						?>
					</div>
					<div class="free-ship-bar"><span style="width:<?php echo $percent; ?>%"></span></div>
				</div>
				<div class="row"><span>Items (<?php echo $selected_count; ?>)</span><span><?php echo money($subtotal); ?></span></div>
				<div class="row"><span>Delivery</span><span><?php if ($shipping == 0) echo "Free"; else echo money($shipping); ?></span></div>
				<div class="row total"><span>Total</span><span><?php echo money($subtotal + $shipping); ?></span></div>
				<?php if ($stock_problem) { ?>
					<button class="btn btn-block" type="button" disabled>Fix stock issues to check out</button>
				<?php } else if ($selected_count > 0) { ?>
					<a class="btn btn-block" href="checkout.php">Checkout</a>
				<?php } else { ?>
					<button class="btn btn-block" type="button" disabled>Tick an item to check out</button>
				<?php } ?>
			</div>
		</div>
	</div>

<?php } ?>

<?php include("footer.php"); ?>
