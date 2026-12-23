<?php
include("check.php");

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if (isset($_GET["refund"]))
{
	$item_id = (int)$_GET["refund"];
	$item = mysqli_fetch_assoc(mysqli_query($con, "SELECT order_items.*, products.stock_quantity FROM order_items
	                                               LEFT JOIN products ON products.id = order_items.product_id WHERE order_items.id = $item_id"));
	if (!$item)
	{
		header("Location: orders.php");
		exit();
	}
	$order = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM orders WHERE id = " . $item["order_id"]));
	$left = mysqli_num_rows(mysqli_query($con, "SELECT id FROM order_items WHERE order_id = " . $item["order_id"] . " AND refunded = 0"));

	if ($order["status"] != "Preparing")
		admin_message("Items can only be refunded while the order is still being prepared.");
	else if ($item["refunded"] == 1)
		admin_message("This item has already been refunded.");
	else if ($item["stock_quantity"] > 0)
		admin_message("This product still has " . $item["stock_quantity"] . " in stock. If it has really run out, set its stock to 0 in Products first.");
	else if ($left <= 1)
		admin_message("This is the only item left in the order - cancel the whole order instead.");
	else
	{
		$refund = remove_item($con, $item_id);
		$new = mysqli_fetch_assoc(mysqli_query($con, "SELECT total FROM orders WHERE id = " . $order["id"]));
		$body = "Sorry - " . $item["product_name"] . " x" . $item["qty"] . " was out of stock and has been taken off order #" . $order["order_code"] . ".";

		if ($order["customer_id"] != null && $refund > 0)
		{
			wallet_add($con, $order["customer_id"], $refund, "Refund", "Order #" . $order["order_code"] . ": " . $item["product_name"] . " out of stock");
			$body .= " " . money($refund) . " has been refunded to your wallet.";
		}
		if ($order["customer_id"] != null)
			notify($con, $order["customer_id"], "Item out of stock", $body);

		log_admin($con, "Refund item", "Order #" . $order["order_code"] . ": " . $item["product_name"] . " removed, " . money($refund));
		admin_message($item["product_name"] . " removed from the order.");
	}
	header("Location: order_view.php?id=" . $item["order_id"]);
	exit();
}

$order = mysqli_fetch_assoc(mysqli_query($con, "SELECT orders.*, customers.email FROM orders LEFT JOIN customers ON customers.id = orders.customer_id WHERE orders.id = $id"));
if (!$order)
{
	header("Location: orders.php");
	exit();
}
$items = mysqli_query($con, "SELECT order_items.*, products.stock_quantity, products.cost_price FROM order_items
                             LEFT JOIN products ON products.id = order_items.product_id WHERE order_items.order_id = $id");

$page_title = "Order #" . $order["order_code"];
$admin_page = "orders";
include("header.php");
?>

<div class="admin-topbar">
	<div>
		<h1>Order #<?php echo $order["order_code"]; ?> <span class="status-pill <?php echo strtolower(str_replace(" ", "-", $order["status"])); ?>"><?php echo status_label($order["status"], $order["shipping_method"]); ?></span></h1>
		<p><a href="orders.php">&larr; Back to Orders</a></p>
	</div>
</div>

<div class="admin-card-pair">
	<div class="admin-card">
		<h2>Customer</h2>
		<div class="admin-order-info">
			<p><strong><?php echo htmlspecialchars($order["customer_name"]); ?></strong> <?php if ($order["email"] != "") echo "(" . htmlspecialchars($order["email"]) . ")"; ?></p>
			<?php if ($order["shipping_method"] == "pickup") { ?>
				<p>Self Pick-up at the shop</p>
			<?php } else { ?>
				<p><?php echo htmlspecialchars($order["address"]); ?>, <?php echo $order["postcode"]; ?> <?php echo htmlspecialchars($order["city"]); ?></p>
				<p>Phone: <?php echo htmlspecialchars($order["phone"]); ?></p>
			<?php } ?>
			<p>Placed: <?php echo date("j M Y, g:i a", strtotime($order["created_at"])); ?></p>
			<p>Payment: <?php echo payment_label($order["payment_method"], $order["shipping_method"]); ?></p>
			<?php if ($order["delivered_at"] != null) { ?><p>Delivered: <?php echo date("j M Y, g:i a", strtotime($order["delivered_at"])); ?></p><?php } ?>
			<?php if ($order["received_at"] != null) { ?><p>Received by customer: <?php echo date("j M Y, g:i a", strtotime($order["received_at"])); ?></p><?php } ?>
		</div>
	</div>

	<div class="admin-card">
		<h2>Totals</h2>
		<div class="admin-order-totals">
			<?php if ($order["discount"] > 0) { ?><div><span>Voucher (<?php echo $order["voucher_code"]; ?>)</span><span>- RM <?php echo number_format($order["discount"], 2); ?></span></div><?php } ?>
			<div><span>Delivery</span><span>RM <?php echo number_format($order["shipping"], 2); ?></span></div>
			<div class="admin-order-grand"><span>Total</span><span>RM <?php echo number_format($order["total"], 2); ?></span></div>
		</div>
	</div>
</div>

<div class="admin-card">
	<h2>Items</h2>
	<table class="admin-table">
		<tr><th>Product</th><th>Price</th><th>Qty</th><th>Total</th><th>In stock now</th><th class="admin-actions-cell"></th></tr>
		<?php while ($i = mysqli_fetch_assoc($items)) { ?>
			<tr>
				<td><?php if ($i["refunded"] == 1) echo "<s>" . htmlspecialchars($i["product_name"]) . "</s> <span class='admin-refunded-tag'>Refunded</span>"; else echo htmlspecialchars($i["product_name"]); ?></td>
				<td>RM <?php echo number_format($i["price"], 2); ?></td>
				<td><?php echo $i["qty"]; ?></td>
				<td>RM <?php echo number_format($i["price"] * $i["qty"], 2); ?></td>
				<td><?php echo $i["stock_quantity"]; ?></td>
				<td class="admin-actions-cell">
					<?php if ($order["status"] == "Preparing" && $i["refunded"] == 0 && $i["stock_quantity"] !== null && $i["stock_quantity"] <= 0) { ?>
						<div class="admin-actions">
							<span class="admin-refunded-tag">Out of stock</span>
							<a class="btn btn-danger btn-sm" href="order_view.php?refund=<?php echo $i["id"]; ?>" onclick="return confirm('Take this item off the order and refund it?')">Refund Item</a>
						</div>
					<?php } ?>
				</td>
			</tr>
		<?php } ?>
	</table>
</div>

<?php include("footer.php"); ?>
