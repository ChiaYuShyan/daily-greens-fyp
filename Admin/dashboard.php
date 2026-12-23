<?php
include("check.php");

$row = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) AS n FROM products WHERE is_deleted = 0"));
$product_count = $row["n"];

$row = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) AS n, SUM(total) AS revenue FROM orders WHERE status <> 'Cancelled' AND status <> 'Pending Payment'"));
$order_count = $row["n"];
$revenue = $row["revenue"] + 0;

$row = mysqli_fetch_assoc(mysqli_query($con, "SELECT SUM(products.cost_price * order_items.qty) AS cost
                                              FROM order_items JOIN orders ON orders.id = order_items.order_id
                                              JOIN products ON products.id = order_items.product_id
                                              WHERE order_items.refunded = 0 AND orders.status <> 'Cancelled' AND orders.status <> 'Pending Payment'"));
$net_income = $revenue - $row["cost"];

$row = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) AS n FROM customers"));
$customer_count = $row["n"];
$row = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) AS n FROM customers WHERE is_active = 1"));
$active_customers = $row["n"];

$low_stock = mysqli_query($con, "SELECT * FROM products WHERE is_deleted = 0 AND stock_quantity < 10 ORDER BY stock_quantity");

$in_30_days = date("Y-m-d", strtotime("+30 days"));
$expiring_soon = mysqli_query($con, "SELECT * FROM products
                                     WHERE is_deleted = 0 AND is_active = 1 AND stock_quantity > 0
                                     AND expiry_date IS NOT NULL AND expiry_date <= '$in_30_days'
                                     ORDER BY expiry_date");

$month_start = date("Y-m-01");
$days_in_month = date("t");
$day_total = array();
for ($d = 1; $d <= $days_in_month; $d++)
{
	$day_total[$d] = 0;
}
$sales = mysqli_query($con, "SELECT DAY(created_at) AS day, SUM(total) AS total, COUNT(*) AS n FROM orders
                             WHERE created_at >= '$month_start' AND status <> 'Cancelled' AND status <> 'Pending Payment'
                             GROUP BY DAY(created_at)");
$month_total = 0;
$month_orders = 0;
$biggest = 0;
while ($s = mysqli_fetch_assoc($sales))
{
	$day_total[$s["day"]] = $s["total"];
	$month_total += $s["total"];
	$month_orders += $s["n"];
	if ($s["total"] > $biggest)
		$biggest = $s["total"];
}

$recent = mysqli_query($con, "SELECT * FROM orders WHERE status <> 'Pending Payment' ORDER BY id DESC LIMIT 5");

$page_title = "Dashboard";
$admin_page = "dashboard";
include("header.php");
?>

<div class="admin-topbar">
	<div>
		<h1>Dashboard</h1>
		<p>Overview of the Daily Greens store.</p>
	</div>
</div>

<div class="admin-stat-grid">
	<a class="admin-stat-card" href="products.php"><div class="stat-label">Products in Catalog</div><div class="stat-value"><?php echo $product_count; ?></div></a>
	<a class="admin-stat-card" href="orders.php"><div class="stat-label">Orders Placed</div><div class="stat-value"><?php echo $order_count; ?></div></a>
	<a class="admin-stat-card" href="reports.php"><div class="stat-label">Total Revenue (RM)</div><div class="stat-value"><?php echo number_format($revenue, 2); ?></div></a>
	<a class="admin-stat-card" href="reports.php"><div class="stat-label">Net Income (RM)</div><div class="stat-value"><?php echo number_format($net_income, 2); ?></div></a>
	<a class="admin-stat-card" href="customers.php"><div class="stat-label">Registered Customers</div><div class="stat-value"><?php echo $customer_count; ?></div><div class="stat-sub"><?php echo $active_customers; ?> active</div></a>
</div>

<?php if (mysqli_num_rows($low_stock) > 0) { ?>
	<div class="admin-card low-stock-alert">
		<h2>&#9888; Low Stock</h2>
		<p><?php echo mysqli_num_rows($low_stock); ?> product(s) below 10 units - restock soon or shoppers will start seeing "Out of stock".</p>
		<ul class="low-stock-list">
			<?php while ($p = mysqli_fetch_assoc($low_stock)) { ?>
				<li><span><?php echo htmlspecialchars($p["name"]); ?></span><span class="low-stock-qty"><?php if ($p["stock_quantity"] == 0) echo "Out of stock"; else echo $p["stock_quantity"] . " left"; ?></span></li>
			<?php } ?>
		</ul>
		<a class="btn btn-outline btn-sm" href="products.php?stock=low">Go to Products</a>
	</div>
<?php } ?>

<?php if (mysqli_num_rows($expiring_soon) > 0) { ?>
	<div class="admin-card low-stock-alert expiring-alert">
		<h2>&#9888; Expiring Soon (Within 30 Days)</h2>
		<p><?php echo mysqli_num_rows($expiring_soon); ?> active product(s) are approaching their best-before date &ndash; consider setting a sale price or clearing stock.</p>
		<ul class="low-stock-list">
			<?php while ($ep = mysqli_fetch_assoc($expiring_soon)) {
				$days_left = round((strtotime($ep["expiry_date"]) - strtotime(date("Y-m-d"))) / 86400);
			?>
				<li>
					<span>
						<?php echo htmlspecialchars($ep["name"]); ?>
						(Best before <?php echo date("j M Y", strtotime($ep["expiry_date"])); ?>)
					</span>
					<span class="low-stock-qty">
						<?php
						if ($days_left < 0)
							echo "<span class='status-pill cancelled'>Expired</span>";
						else if ($days_left == 0)
							echo "Expires today";
						else
							echo $days_left . " day(s) left";
						?>
						&middot; <a href="product_form.php?id=<?php echo $ep["id"]; ?>">Edit / Sale</a>
					</span>
				</li>
			<?php } ?>
		</ul>
		<a class="btn btn-outline btn-sm" href="products.php?stock=expiring">View Expiring Products</a>
	</div>
<?php } ?>

<div class="admin-card">
	<h2>Sales This Month</h2>
	<?php if ($month_total == 0) { ?>
		<p class="admin-empty">No sales recorded in <?php echo date("F Y"); ?> yet.</p>
	<?php } else { ?>
		<p class="sales-chart-caption"><?php echo date("F Y"); ?> &mdash; <strong>RM <?php echo number_format($month_total, 2); ?></strong> across <?php echo $month_orders; ?> order(s)</p>
		<div class="bar-chart">
			<?php for ($d = 1; $d <= $days_in_month; $d++) { ?>
				<div class="bar-col" title="<?php echo $d . " " . date("M") . ": RM " . number_format($day_total[$d], 2); ?>">
					<div class="bar" style="height:<?php echo round($day_total[$d] / $biggest * 100); ?>%"></div>
					<span class="bar-label"><?php if ($d == 1 || $d % 5 == 0) echo $d; ?></span>
				</div>
			<?php } ?>
		</div>
	<?php } ?>
</div>

<div class="admin-card">
	<h2>Recent Orders</h2>
	<table class="admin-table">
		<tr><th>Order ID</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th></tr>
		<?php while ($o = mysqli_fetch_assoc($recent)) { ?>
			<tr>
				<td><a href="order_view.php?id=<?php echo $o["id"]; ?>"><?php echo $o["order_code"]; ?></a></td>
				<td><?php echo htmlspecialchars($o["customer_name"]); ?></td>
				<td><?php echo date("j M Y", strtotime($o["created_at"])); ?></td>
				<td>RM <?php echo number_format($o["total"], 2); ?></td>
				<td><span class="status-pill <?php echo strtolower(str_replace(" ", "-", $o["status"])); ?>"><?php echo status_label($o["status"], $o["shipping_method"]); ?></span></td>
			</tr>
		<?php } ?>
	</table>
</div>

<?php include("footer.php"); ?>
