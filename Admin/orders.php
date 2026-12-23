<?php
include("check.php");

mysqli_query($con, "UPDATE orders SET status = 'Cancelled' WHERE status = 'Pending Payment' AND created_at < NOW() - INTERVAL 24 HOUR");

if (isset($_POST["statusbtn"]))
{
	$id = (int)$_POST["id"];
	$new = $_POST["status"];
	$order = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM orders WHERE id = $id"));
	if (!$order)
	{
		admin_message("Order not found.");
		go_back("orders.php");
	}
	$steps = array("Preparing", "Out for Delivery", "Delivered");
	$code = $order["order_code"];
	$pickup = $order["shipping_method"] == "pickup";

	if ($new == "Cancelled")
	{
		$message = cancel_order($con, $id);
		log_admin($con, "Cancel order", "Order #" . $code . ": " . $message);
		admin_message($message);
	}
	else if (!in_array($new, $steps) || !in_array($order["status"], $steps) || array_search($new, $steps) <= array_search($order["status"], $steps))
	{
		admin_message("An order can only move forward (Preparing -> Out for Delivery -> Delivered).");
	}
	else
	{
		mysqli_query($con, "UPDATE orders SET status = '$new' WHERE id = $id");
		if ($new == "Delivered")
			mysqli_query($con, "UPDATE orders SET delivered_at = NOW() WHERE id = $id");

		log_admin($con, "Order status", "Order #" . $code . ": " . status_label($order["status"], $order["shipping_method"]) . " -> " . status_label($new, $order["shipping_method"]));

		$customer = $order["customer_id"];
		if ($customer != null)
		{
			if ($new == "Out for Delivery" && $pickup)
				notify($con, $customer, "Ready for pick-up", "Your order #" . $code . " is ready. Collect it at Daily Greens, Ixora, Bukit Beruang, 75450 Melaka (Mon-Sat, 9am-6pm).");
			else if ($new == "Out for Delivery")
				notify($con, $customer, "Order on the way", "Your order #" . $code . " is out for delivery.");
			else if ($new == "Delivered" && $pickup)
				notify($con, $customer, "Order picked up", "You picked up order #" . $code . ". Click Receive Order in My Orders to confirm.");
			else
				notify($con, $customer, "Order delivered", "Your order #" . $code . " has been delivered. Click Receive Order in My Orders once you have it.");
		}
		admin_message("Order #" . $code . " is now " . status_label($new, $order["shipping_method"]) . ".");
	}
	go_back("orders.php");
}

$search = isset($_GET["search"]) ? trim($_GET["search"]) : "";
$date = isset($_GET["date"]) ? $_GET["date"] : "";
$status = isset($_GET["status"]) ? $_GET["status"] : "all";
$customer = isset($_GET["customer"]) ? (int)$_GET["customer"] : 0;
$sort = isset($_GET["sort"]) ? $_GET["sort"] : "";

$order_by = "id DESC";
if ($sort == "oldest")
	$order_by = "id";
else if ($sort == "total_high")
	$order_by = "total DESC";
else if ($sort == "total_low")
	$order_by = "total";
$page = isset($_GET["page"]) ? (int)$_GET["page"] : 1;
if ($page < 1)
	$page = 1;

$statuses = array("Pending Payment", "Preparing", "Out for Delivery", "Delivered", "Completed", "Cancelled");

$where = "1 = 1";
if (in_array($status, $statuses))
	$where .= " AND orders.status = '$status'";
if ($customer > 0)
	$where .= " AND orders.customer_id = $customer";

$like = "%" . $search . "%";
$where .= " AND (orders.order_code LIKE ? OR orders.customer_name LIKE ? OR orders.id IN (SELECT order_id FROM order_items WHERE product_name LIKE ?))";
$date_filter = "%";
if ($date != "")
	$date_filter = $date . "%";
$where .= " AND orders.created_at LIKE ?";

if (isset($_GET["csv"]))
{
	$stmt = mysqli_prepare($con, "SELECT * FROM orders WHERE $where ORDER BY $order_by");
	mysqli_stmt_bind_param($stmt, "ssss", $like, $like, $like, $date_filter);
	mysqli_stmt_execute($stmt);
	$csv_res = mysqli_stmt_get_result($stmt);
	header("Content-Type: text/csv");
	header("Content-Disposition: attachment; filename=daily_greens_orders.csv");
	echo "Order Code,Date,Customer,Shipping Method,Address,Payment Method,Total (RM),Status\n";
	while ($co = mysqli_fetch_assoc($csv_res))
	{
		$addr_text = ($co["shipping_method"] == "pickup") ? "Self Pick-up" : trim($co["address"] . ", " . $co["postcode"] . " " . $co["city"], ", ");
		echo '"' . str_replace('"', '""', $co["order_code"]) . '","'
			. date("Y-m-d H:i", strtotime($co["created_at"])) . '","'
			. str_replace('"', '""', $co["customer_name"]) . '","'
			. str_replace('"', '""', $co["shipping_method"]) . '","'
			. str_replace('"', '""', $addr_text) . '","'
			. str_replace('"', '""', $co["payment_method"]) . '",'
			. number_format($co["total"], 2, ".", "") . ',"'
			. str_replace('"', '""', status_label($co["status"], $co["shipping_method"])) . "\"\n";
	}
	mysqli_stmt_close($stmt);
	exit();
}

$stmt = mysqli_prepare($con, "SELECT COUNT(*) AS n FROM orders WHERE $where");
mysqli_stmt_bind_param($stmt, "ssss", $like, $like, $like, $date_filter);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
$total = $row["n"];
$pages = ceil($total / 20);
$offset = ($page - 1) * 20;

$stmt = mysqli_prepare($con, "SELECT * FROM orders WHERE $where ORDER BY $order_by LIMIT 20 OFFSET $offset");
mysqli_stmt_bind_param($stmt, "ssss", $like, $like, $like, $date_filter);
mysqli_stmt_execute($stmt);
$orders = mysqli_stmt_get_result($stmt);

$count = array("all" => 0);
foreach ($statuses as $s)
{
	$count[$s] = 0;
}
$count_sql = "SELECT status, COUNT(*) AS n FROM orders";
if ($customer > 0)
	$count_sql .= " WHERE customer_id = $customer";
$counts = mysqli_query($con, $count_sql . " GROUP BY status");
while ($c = mysqli_fetch_assoc($counts))
{
	$count[$c["status"]] = $c["n"];
	$count["all"] += $c["n"];
}

$page_title = "Orders";
$admin_page = "orders";
include("header.php");
?>

<div class="admin-topbar">
	<div>
		<h1>Orders</h1>
		<p>Every order placed at checkout, newest first.</p>
	</div>
	<a class="btn btn-outline btn-sm" href="orders.php?status=<?php echo urlencode($status); ?>&search=<?php echo urlencode($search); ?>&date=<?php echo urlencode($date); ?>&customer=<?php echo $customer; ?>&sort=<?php echo urlencode($sort); ?>&csv=1">Export CSV</a>
</div>

<div class="admin-card">
	<?php if ($customer > 0) { ?>
		<p class="admin-filter-note">Showing the orders of one customer. <a href="orders.php">Show all orders</a></p>
	<?php } ?>

	<form method="get" class="field-row admin-filter-row">
		<input type="hidden" name="status" value="<?php echo htmlspecialchars($status); ?>">
		<?php if ($customer > 0) { ?><input type="hidden" name="customer" value="<?php echo $customer; ?>"><?php } ?>
		<div class="field" style="flex:2;"><label>Search</label><input type="text" name="search" placeholder="Order ID, product or customer name" value="<?php echo htmlspecialchars($search); ?>"></div>
		<div class="field"><label>Date</label><input type="date" name="date" value="<?php echo htmlspecialchars($date); ?>"></div>
		<div class="field">
			<label>Sort by</label>
			<select name="sort">
				<option value="">Newest first</option>
				<option value="oldest" <?php if ($sort == "oldest") echo "selected"; ?>>Oldest first</option>
				<option value="total_high" <?php if ($sort == "total_high") echo "selected"; ?>>Total: High to Low</option>
				<option value="total_low" <?php if ($sort == "total_low") echo "selected"; ?>>Total: Low to High</option>
			</select>
		</div>
		<div class="field"><button type="submit" class="btn btn-sm">Search</button> <a class="btn btn-outline btn-sm" href="orders.php">Clear</a></div>
	</form>

	<div class="filter-row" style="justify-content:flex-start; margin:0 0 18px; flex-wrap:wrap;">
		<a class="chip<?php if ($status == "all") echo " active"; ?>" href="orders.php?search=<?php echo urlencode($search); ?>&date=<?php echo urlencode($date); ?>&customer=<?php echo $customer; ?>&sort=<?php echo urlencode($sort); ?>">All (<?php echo $count["all"]; ?>)</a>
		<?php foreach ($statuses as $s) { ?>
			<a class="chip<?php if ($status == $s) echo " active"; ?>" href="orders.php?status=<?php echo urlencode($s); ?>&search=<?php echo urlencode($search); ?>&date=<?php echo urlencode($date); ?>&customer=<?php echo $customer; ?>&sort=<?php echo urlencode($sort); ?>"><?php echo $s; ?> (<?php echo $count[$s]; ?>)</a>
		<?php } ?>
	</div>

	<table class="admin-table admin-table-compact">
		<tr><th>Order</th><th>Customer</th><th>Delivery Address</th><th>Items</th><th>Total</th><th>Status</th><th>Set Status</th></tr>
		<?php
		while ($o = mysqli_fetch_assoc($orders))
		{
			$order_id = $o["id"];
			$items = mysqli_query($con, "SELECT * FROM order_items WHERE order_id = $order_id");
		?>
			<tr>
				<td>
					<a href="order_view.php?id=<?php echo $o["id"]; ?>"><?php echo $o["order_code"]; ?></a>
					<div class="admin-cell-sub"><?php echo date("j M Y, g:i a", strtotime($o["created_at"])); ?></div>
					<div class="admin-cell-sub"><a href="order_view.php?id=<?php echo $o["id"]; ?>">View Details</a></div>
				</td>
				<td><?php echo htmlspecialchars($o["customer_name"]); ?></td>
				<td class="admin-order-items">
					<?php if ($o["shipping_method"] == "pickup") { ?>
						<span class="admin-pickup-tag">Self Pick-up at shop</span>
					<?php } else if ($o["status"] == "Pending Payment") { ?>
						<span class="admin-cell-sub admin-cell-wrap">Awaiting checkout (not paid yet)</span>
					<?php } else if ($o["address"] != "") { ?>
						<div><?php echo htmlspecialchars($o["address"]); ?>, <?php echo htmlspecialchars($o["postcode"]); ?> <?php echo htmlspecialchars($o["city"]); ?></div>
						<?php if ($o["phone"] != "") { ?><div class="admin-cell-sub">Phone: <?php echo htmlspecialchars($o["phone"]); ?></div><?php } ?>
					<?php } else { ?>
						<span class="admin-cell-sub">No address yet</span>
					<?php } ?>
				</td>
				<td class="admin-order-items">
					<?php
					while ($i = mysqli_fetch_assoc($items))
					{
						if ($i["refunded"] == 1)
							echo "<div><s>" . htmlspecialchars($i["product_name"]) . " × " . $i["qty"] . "</s> <span class='admin-refunded-tag'>Refunded</span></div>";
						else
							echo "<div>" . htmlspecialchars($i["product_name"]) . " × " . $i["qty"] . "</div>";
					}
					?>
				</td>
				<td class="admin-money">RM <?php echo number_format($o["total"], 2); ?><div class="admin-cell-sub"><?php echo payment_label($o["payment_method"], $o["shipping_method"]); ?></div></td>
				<td><span class="status-pill <?php echo strtolower(str_replace(" ", "-", $o["status"])); ?>"><?php echo status_label($o["status"], $o["shipping_method"]); ?></span></td>
				<td>
					<?php if ($o["status"] == "Preparing" || $o["status"] == "Out for Delivery" || $o["status"] == "Pending Payment") { ?>
						<form method="post" class="admin-actions admin-actions-stack">
							<input type="hidden" name="id" value="<?php echo $o["id"]; ?>">
							<select name="status" class="admin-status-select">
								<?php if ($o["status"] == "Preparing") { ?><option value="Out for Delivery"><?php echo status_label("Out for Delivery", $o["shipping_method"]); ?></option><?php } ?>
								<?php if ($o["status"] != "Pending Payment") { ?><option value="Delivered"><?php echo status_label("Delivered", $o["shipping_method"]); ?></option><?php } ?>
								<option value="Cancelled">Cancel Order</option>
							</select>
							<button type="submit" name="statusbtn" class="btn btn-sm" onclick="return confirm('Change the status of this order?')">Update</button>
						</form>
					<?php } else { echo "-"; } ?>
				</td>
			</tr>
		<?php
		}
		?>
	</table>
	<?php if ($total == 0) echo "<p class='admin-empty'>No orders found.</p>"; ?>

	<?php if ($pages > 1) { ?>
		<div class="admin-pager-bar">
			<span>Page <?php echo $page; ?> of <?php echo $pages; ?> (<?php echo $total; ?> orders)</span>
			<span>
				<?php
				$link = "orders.php?status=" . urlencode($status) . "&search=" . urlencode($search) . "&date=" . urlencode($date) . "&customer=" . $customer . "&sort=" . urlencode($sort) . "&page=";
				if ($page > 1)
					echo "<a class='btn btn-outline btn-sm' href='" . $link . ($page - 1) . "'>Previous</a> ";
				if ($page < $pages)
					echo "<a class='btn btn-outline btn-sm' href='" . $link . ($page + 1) . "'>Next</a>";
				?>
			</span>
		</div>
	<?php } ?>
</div>

<?php include("footer.php"); ?>
