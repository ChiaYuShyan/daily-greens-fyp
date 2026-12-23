<?php
include("dataconnection.php");
include("functions.php");

need_login();

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
$order = mysqli_fetch_assoc(mysqli_query($con, "SELECT *, (COALESCE(delivered_at, received_at) >= NOW() - INTERVAL 24 HOUR) AS can_return
                                                FROM orders WHERE id = $id AND customer_id = $customer_id"));
if (!$order)
{
	header("Location: orders.php");
	exit();
}

$items = mysqli_query($con, "SELECT order_items.*, return_requests.status AS return_status, return_requests.admin_note, return_requests.refund_amount
                             FROM order_items LEFT JOIN return_requests ON return_requests.order_item_id = order_items.id
                             WHERE order_items.order_id = $id");

$title = "Order #" . $order["order_code"];
include("header.php");
?>

<div class="page-banner no-print">
	<h1>Order #<?php echo $order["order_code"]; ?></h1>
	<p>Placed on <?php echo date("j M Y, g:i a", strtotime($order["created_at"])); ?></p>
</div>

<div class="receipt">
	<div class="receipt-head">
		<div>
			<div class="receipt-brand-row">
				<img src="Index_image/Icon/Logo.png" alt="Daily Greens" class="receipt-logo">
				<div class="receipt-store">Daily Greens</div>
			</div>
			<div class="receipt-store-address">Organic Grocer &middot; Ixora, Bukit Beruang, 75450 Melaka</div>
			<div class="receipt-store-address">Email: hello@dailygreens.my &middot; Tel: +60 16-728 8144</div>
		</div>
		<div class="receipt-title">
			<h1>Official Receipt</h1>
			<div>Order #<strong><?php echo $order["order_code"]; ?></strong></div>
			<div>Date: <?php echo date("j M Y, g:i a", strtotime($order["created_at"])); ?></div>
			<div class="receipt-badges">
				<span class="status-pill <?php echo strtolower(str_replace(" ", "-", $order["status"])); ?>"><?php echo status_label($order["status"], $order["shipping_method"]); ?></span>
				<?php if ($order["status"] != "Pending Payment" && $order["status"] != "Cancelled") { ?>
					<span class="receipt-paid-stamp">PAID</span>
				<?php } ?>
			</div>
		</div>
	</div>

	<div class="no-print"><?php echo order_tracker($order["status"], $order["shipping_method"]); ?></div>

	<table class="cart-table">
		<tr><th>Item</th><th>Price</th><th>Qty</th><th>Total</th></tr>
		<?php
		$subtotal = 0;
		while ($item = mysqli_fetch_assoc($items))
		{
			$line = $item["price"] * $item["qty"];
			if ($item["refunded"] == 0)
				$subtotal += $line;
		?>
			<tr>
				<td>
					<?php
					if ($item["refunded"] == 1)
						echo "<s>" . htmlspecialchars($item["product_name"]) . "</s>";
					else
						echo htmlspecialchars($item["product_name"]);

					if ($item["refunded"] == 1 && $item["return_status"] == "Approved")
						echo "<br><small>Returned - " . money($item["refund_amount"]) . " refunded to your wallet</small>";
					else if ($item["refunded"] == 1)
						echo "<br><small>Out of stock - refunded</small>";
					else if ($item["return_status"] == "Pending")
						echo "<br><span class='order-return-tag'>Return requested - waiting for the store</span>";
					else if ($item["return_status"] == "Rejected")
						echo "<br><span class='order-return-tag is-rejected'>Return not accepted: " . htmlspecialchars($item["admin_note"]) . "</span>";
					else if (($order["status"] == "Delivered" || $order["status"] == "Completed") && $order["can_return"] == 1)
						echo "<br><a class='link-btn no-print' href='return_item.php?item=" . $item["id"] . "'>Return / Refund</a>";
					?>
				</td>
				<td><?php echo money($item["price"]); ?></td>
				<td><?php echo $item["qty"]; ?></td>
				<td><?php echo money($line); ?></td>
			</tr>
		<?php
		}
		?>
	</table>

	<div class="summary-box receipt-totals">
		<div class="row"><span>Subtotal</span><span><?php echo money($subtotal); ?></span></div>
		<?php if ($order["discount"] > 0) { ?><div class="row"><span>Voucher (<?php echo $order["voucher_code"]; ?>)</span><span>- <?php echo money($order["discount"]); ?></span></div><?php } ?>
		<div class="row"><span>Delivery</span><span><?php if ($order["shipping"] == 0) echo "Free"; else echo money($order["shipping"]); ?></span></div>
		<div class="row total"><span>Total</span><span><?php echo money($order["total"]); ?></span></div>
	</div>

	<div class="ship-to">
		<?php if ($order["shipping_method"] == "pickup") { ?>
			<strong>Self Pick-up at:</strong>
			<div>Daily Greens, Ixora, Bukit Beruang, 75450 Melaka (Mon-Sat, 9am-6pm)</div>
		<?php } else if ($order["status"] != "Pending Payment") { ?>
			<strong>Shipping to:</strong>
			<div><?php echo htmlspecialchars($order["customer_name"]); ?></div>
			<div><?php echo htmlspecialchars($order["address"]); ?>, <?php echo $order["postcode"]; ?> <?php echo htmlspecialchars($order["city"]); ?></div>
			<div><?php echo htmlspecialchars($order["phone"]); ?></div>
		<?php } ?>
		<?php if ($order["payment_method"] != "") { ?>
			<strong>Payment:</strong> <?php echo payment_label($order["payment_method"], $order["shipping_method"]); ?>
		<?php } ?>
	</div>

	<p class="receipt-thanks">Thank you for shopping with Daily Greens! Keep this receipt for your records.</p>

	<div class="confirm-actions no-print">
		<button type="button" class="btn btn-outline" onclick="window.print()">Print / Save Receipt (PDF)</button>
		<?php if ($order["status"] == "Delivered") { ?>
			<a class="btn" href="order_action.php?receive=<?php echo $id; ?>">Receive Order</a>
		<?php } ?>
		<?php if ($order["status"] == "Preparing") { ?>
			<a class="btn btn-danger" href="order_action.php?cancel=<?php echo $id; ?>" onclick="return confirm('Cancel this order?')">Cancel Order</a>
		<?php } ?>
		<?php if ($order["status"] == "Pending Payment") { ?>
			<a class="btn" href="order_action.php?pay=<?php echo $id; ?>">Continue to Payment</a>
		<?php } else { ?>
			<a class="btn btn-outline" href="order_action.php?again=<?php echo $id; ?>">Buy Again</a>
		<?php } ?>
		<a class="btn btn-outline" href="orders.php">Back to My Orders</a>
	</div>
</div>

<?php include("footer.php"); ?>
