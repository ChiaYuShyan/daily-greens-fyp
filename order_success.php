<?php
include("dataconnection.php");
include("functions.php");

need_login();

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
$order = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM orders WHERE id = $id AND customer_id = $customer_id"));
if (!$order)
{
	header("Location: orders.php");
	exit();
}
$items = mysqli_query($con, "SELECT * FROM order_items WHERE order_id = $id");

$title = "Order Confirmation";
include("header.php");
?>

<div class="page-banner">
	<h1>Order Confirmation</h1>
	<p>Thank you for shopping with Daily Greens!</p>
</div>

<div class="confirm-wrap">
	<div class="stamp">&#10003;</div>
	<h1>Order Placed!</h1>
	<p class="order-id">Order ID: <strong><?php echo $order["order_code"]; ?></strong></p>

	<div class="order-list">
		<?php while ($item = mysqli_fetch_assoc($items)) { ?>
			<div class="line"><span><?php echo htmlspecialchars($item["product_name"]); ?> ×<?php echo $item["qty"]; ?></span><span><?php echo money($item["price"] * $item["qty"]); ?></span></div>
		<?php } ?>
		<?php if ($order["discount"] > 0) { ?><div class="line"><span>Voucher (<?php echo $order["voucher_code"]; ?>)</span><span>- <?php echo money($order["discount"]); ?></span></div><?php } ?>
		<div class="line"><span>Delivery</span><span><?php if ($order["shipping"] == 0) echo "Free"; else echo money($order["shipping"]); ?></span></div>
		<div class="line" style="font-weight:800; border-top:1px solid var(--border-soft); padding-top:10px;"><span>Total</span><span><?php echo money($order["total"]); ?></span></div>

		<div class="ship-to">
			<?php if ($order["shipping_method"] == "pickup") { ?>
				<strong>Pick up at:</strong>
				<div>Daily Greens, Ixora, Bukit Beruang, 75450 Melaka (Mon-Sat, 9am-6pm)</div>
			<?php } else { ?>
				<strong>Shipping to:</strong>
				<div><?php echo htmlspecialchars($order["customer_name"]); ?></div>
				<div><?php echo htmlspecialchars($order["address"]); ?>, <?php echo $order["postcode"]; ?> <?php echo htmlspecialchars($order["city"]); ?></div>
				<div><?php echo htmlspecialchars($order["phone"]); ?></div>
			<?php } ?>
			<strong>Payment:</strong> <?php echo payment_label($order["payment_method"], $order["shipping_method"]); ?>
		</div>
	</div>

	<div class="confirm-actions">
		<a href="order_detail.php?id=<?php echo $id; ?>" class="btn">View My Order</a>
		<a href="shop.php" class="btn btn-outline">Continue Shopping</a>
	</div>
</div>

<?php include("footer.php"); ?>
