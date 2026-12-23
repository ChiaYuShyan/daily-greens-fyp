<?php
include("dataconnection.php");
include("functions.php");

need_login();

mysqli_query($con, "UPDATE orders SET status = 'Cancelled' WHERE status = 'Pending Payment' AND created_at < NOW() - INTERVAL 24 HOUR");

$tab = isset($_GET["tab"]) ? $_GET["tab"] : "all";

$orders = array();
$count = array("all" => 0, "pay" => 0, "ship" => 0, "receive" => 0, "rate" => 0);

$result = mysqli_query($con, "SELECT *, (COALESCE(delivered_at, received_at) >= NOW() - INTERVAL 24 HOUR) AS can_return
                              FROM orders WHERE customer_id = $customer_id ORDER BY id DESC");
while ($order = mysqli_fetch_assoc($result))
{
	$order_id = $order["id"];
	$order["items"] = array();
	$order["need_rating"] = false;

	$items = mysqli_query($con, "SELECT order_items.*, products.image, return_requests.status AS return_status, return_requests.admin_note, return_requests.refund_amount
	                             FROM order_items
	                             LEFT JOIN products ON products.id = order_items.product_id
	                             LEFT JOIN return_requests ON return_requests.order_item_id = order_items.id
	                             WHERE order_items.order_id = $order_id");
	while ($item = mysqli_fetch_assoc($items))
	{
		$item["reviewed"] = false;
		if ($item["product_id"] != null)
		{
			$product_id = $item["product_id"];
			$check = mysqli_query($con, "SELECT id FROM reviews WHERE order_id = $order_id AND product_id = $product_id");
			$item["reviewed"] = mysqli_num_rows($check) > 0;
		}
		if ($order["status"] == "Completed" && $item["refunded"] == 0 && $item["product_id"] != null && !$item["reviewed"])
			$order["need_rating"] = true;

		$order["items"][] = $item;
	}

	$order["tab"] = "";
	if ($order["status"] == "Pending Payment")
		$order["tab"] = "pay";
	else if ($order["status"] == "Preparing")
		$order["tab"] = "ship";
	else if ($order["status"] == "Out for Delivery" || $order["status"] == "Delivered")
		$order["tab"] = "receive";
	else if ($order["need_rating"])
		$order["tab"] = "rate";

	$count["all"]++;
	if ($order["tab"] != "")
		$count[$order["tab"]]++;

	$orders[] = $order;
}

$title = "My Orders";
include("header.php");
$account_tab = "orders";
include("account_menu.php");
?>

<div class="account-card">
	<h2>My Orders</h2>

	<div class="filter-row order-tabs">
		<?php
		$tabs = array("all" => "All", "pay" => "To Pay", "ship" => "To Ship", "receive" => "To Receive", "rate" => "To Rate");
		foreach ($tabs as $key => $label)
		{
			$class = "chip";
			if ($key == $tab)
				$class = "chip active";
			echo "<a class='$class' href='orders.php?tab=$key'>$label (" . $count[$key] . ")</a>";
		}
		?>
	</div>

	<?php
	$shown = 0;
	foreach ($orders as $order)
	{
		if ($tab != "all" && $order["tab"] != $tab)
			continue;
		$shown++;
	?>
		<div class="order-card">
			<div class="order-card-head">
				<span class="order-code">Order #<?php echo $order["order_code"]; ?></span>
				<span class="order-date"><?php echo date("j M Y", strtotime($order["created_at"])); ?></span>
			</div>

			<?php echo order_tracker($order["status"], $order["shipping_method"]); ?>

			<ul class="order-items">
				<?php foreach ($order["items"] as $item) { ?>
					<li <?php if ($item["refunded"] == 1) echo "class='order-item-refunded'"; ?>>
						<?php if ($item["image"] != "") { ?><img class="order-item-thumb" src="<?php echo $item["image"]; ?>" alt=""><?php } else { ?><span class="order-item-thumb"></span><?php } ?>
						<span>
							<?php
							if ($item["refunded"] == 1)
								echo "<s>" . htmlspecialchars($item["product_name"]) . " × " . $item["qty"] . "</s>";
							else
								echo htmlspecialchars($item["product_name"]) . " × " . $item["qty"];

							if ($item["refunded"] == 1 && $item["return_status"] == "Approved")
								echo " - returned, " . money($item["refund_amount"]) . " refunded to your wallet";
							else if ($item["refunded"] == 1)
								echo " - out of stock, refunded";
							else if ($item["return_status"] == "Pending")
								echo " <span class='order-return-tag'>Return requested - waiting for the store</span>";
							else if ($item["return_status"] == "Rejected")
								echo " <span class='order-return-tag is-rejected'>Return not accepted: " . htmlspecialchars($item["admin_note"]) . "</span>";
							else if (($order["status"] == "Delivered" || $order["status"] == "Completed") && $order["can_return"] == 1)
								echo " <a class='link-btn' href='return_item.php?item=" . $item["id"] . "'>Return / Refund</a>";

							if ($order["status"] == "Completed" && $item["refunded"] == 0 && $item["product_id"] != null)
							{
								if ($item["reviewed"])
									echo " <span class='order-rated'>✓ Rated</span>";
								else
									echo " <a class='btn btn-sm' href='rate.php?order=" . $order["id"] . "&product=" . $item["product_id"] . "'>Rate</a>";
							}
							?>
						</span>
					</li>
				<?php } ?>
			</ul>

			<div class="order-card-foot">
				<div class="order-total">Total: <?php echo money($order["total"]); ?></div>
				<div class="order-card-buttons">
					<a class="btn btn-outline btn-sm" href="order_detail.php?id=<?php echo $order["id"]; ?>">View Details</a>
					<?php if ($order["status"] == "Preparing") { ?>
						<a class="btn btn-danger btn-sm" href="order_action.php?cancel=<?php echo $order["id"]; ?>" onclick="return confirm('Cancel this order?')">Cancel Order</a>
					<?php } ?>
					<?php if ($order["status"] != "Pending Payment") { ?>
						<a class="<?php if ($order["status"] == "Delivered") echo "btn btn-outline btn-sm"; else echo "btn btn-sm"; ?>" href="order_action.php?again=<?php echo $order["id"]; ?>">Buy Again</a>
					<?php } ?>
					<?php if ($order["status"] == "Pending Payment") { ?>
						<a class="btn btn-sm" href="order_action.php?pay=<?php echo $order["id"]; ?>">Continue to Payment</a>
					<?php } ?>
					<?php if ($order["status"] == "Delivered") { ?>
						<a class="btn btn-sm" href="order_action.php?receive=<?php echo $order["id"]; ?>">Receive Order</a>
					<?php } ?>
				</div>
			</div>
			<?php if ($order["received_at"] != null) { ?>
				<p class="order-received-note">Received on <?php echo date("j M Y", strtotime($order["received_at"])); ?></p>
			<?php } ?>
		</div>
	<?php
	}

	if ($shown == 0)
		echo "<p class='wallet-note'>No orders here yet. <a href='shop.php'>Start shopping</a></p>";
	?>
</div>

</div></div></section>

<?php include("footer.php"); ?>
