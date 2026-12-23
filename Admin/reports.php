<?php
include("check.php");

$period = isset($_GET["period"]) ? $_GET["period"] : "day";
if ($period == "month")
{
	$format = "%Y-%m";
	$rows_to_show = 12;
	$period_name = "Month";
}
else if ($period == "week")
{
	$format = "%x-W%v";
	$rows_to_show = 12;
	$period_name = "Week";
}
else
{
	$period = "day";
	$format = "%Y-%m-%d";
	$rows_to_show = 30;
	$period_name = "Day";
}

$real = "orders.status <> 'Cancelled' AND orders.status <> 'Pending Payment'";

$report = array();
$result = mysqli_query($con, "SELECT DATE_FORMAT(created_at, '$format') AS period, COUNT(*) AS orders, SUM(item_count) AS items, SUM(total) AS revenue
                              FROM orders WHERE $real GROUP BY period ORDER BY period DESC LIMIT $rows_to_show");
while ($row = mysqli_fetch_assoc($result))
{
	$row["cost"] = 0;
	$report[$row["period"]] = $row;
}

$result = mysqli_query($con, "SELECT DATE_FORMAT(orders.created_at, '$format') AS period, SUM(products.cost_price * order_items.qty) AS cost
                              FROM order_items JOIN orders ON orders.id = order_items.order_id
                              JOIN products ON products.id = order_items.product_id
                              WHERE order_items.refunded = 0 AND $real GROUP BY period");
while ($row = mysqli_fetch_assoc($result))
{
	if (isset($report[$row["period"]]))
		$report[$row["period"]]["cost"] = $row["cost"];
}

$total_orders = 0;
$total_revenue = 0;
$total_net = 0;
$biggest = 0;
foreach ($report as $r)
{
	$total_orders += $r["orders"];
	$total_revenue += $r["revenue"];
	$total_net += $r["revenue"] - $r["cost"];
	if ($r["revenue"] > $biggest)
		$biggest = $r["revenue"];
}
if ($biggest == 0)
	$biggest = 1;

if (isset($_GET["csv"]))
{
	header("Content-Type: text/csv");
	header("Content-Disposition: attachment; filename=daily_greens_report_" . $period . ".csv");
	echo $period_name . ",Orders,Items Sold,Revenue (RM),Net Income (RM),Margin (%)\n";
	foreach ($report as $key => $r)
	{
		$net = $r["revenue"] - $r["cost"];
		$margin = ($r["revenue"] > 0) ? number_format($net / $r["revenue"] * 100, 1, ".", "") : "0.0";
		echo $key . "," . $r["orders"] . "," . $r["items"] . "," . number_format($r["revenue"], 2, ".", "") . "," . number_format($net, 2, ".", "") . "," . $margin . "\n";
	}
	exit();
}

$best = mysqli_query($con, "SELECT order_items.product_name, SUM(order_items.qty) AS qty, SUM(order_items.price * order_items.qty) AS sales
                            FROM order_items JOIN orders ON orders.id = order_items.order_id
                            WHERE order_items.refunded = 0 AND $real
                            GROUP BY order_items.product_name ORDER BY qty DESC, order_items.product_name LIMIT 10");

$cat_labels = category_labels($con, true);
$by_cat = mysqli_query($con, "SELECT products.category, SUM(order_items.qty) AS qty, SUM(order_items.price * order_items.qty) AS sales, SUM(products.cost_price * order_items.qty) AS cost
                              FROM order_items
                              JOIN orders ON orders.id = order_items.order_id
                              JOIN products ON products.id = order_items.product_id
                              WHERE order_items.refunded = 0 AND $real
                              GROUP BY products.category ORDER BY sales DESC");

$new_customers = mysqli_query($con, "SELECT DATE_FORMAT(created_at, '$format') AS period, COUNT(*) AS n FROM customers GROUP BY period ORDER BY period DESC LIMIT $rows_to_show");

$page_title = "Reports";
$admin_page = "reports";
include("header.php");
?>

<div class="admin-topbar">
	<div>
		<h1>Reports</h1>
		<p>Sales by <?php echo strtolower($period_name); ?>. Cancelled and unpaid orders are not counted.</p>
	</div>
</div>

<div class="admin-card">
	<div class="report-controls">
		<a class="chip<?php if ($period == "day") echo " active"; ?>" href="reports.php?period=day">Day</a>
		<a class="chip<?php if ($period == "week") echo " active"; ?>" href="reports.php?period=week">Week</a>
		<a class="chip<?php if ($period == "month") echo " active"; ?>" href="reports.php?period=month">Month</a>
		<a class="btn btn-outline btn-sm" href="reports.php?period=<?php echo $period; ?>&csv=1">Export CSV</a>
		<button type="button" class="btn btn-outline btn-sm" onclick="window.print()">Print / Save as PDF</button>
	</div>

	<div class="admin-stat-grid report-summary">
		<div class="admin-stat-card"><div class="stat-label">Orders</div><div class="stat-value"><?php echo $total_orders; ?></div></div>
		<div class="admin-stat-card"><div class="stat-label">Revenue (RM)</div><div class="stat-value"><?php echo number_format($total_revenue, 2); ?></div></div>
		<div class="admin-stat-card"><div class="stat-label">Net Income (RM)</div><div class="stat-value"><?php echo number_format($total_net, 2); ?></div></div>
	</div>
</div>

<div class="admin-card">
	<h2>Revenue by <?php echo $period_name; ?></h2>
	<?php if (count($report) == 0) { ?>
		<p class="admin-empty">No sales yet.</p>
	<?php } else { ?>
		<div class="bar-chart">
			<?php
			$keys = array_reverse(array_keys($report));
			foreach ($keys as $key)
			{
			?>
				<div class="bar-col" title="<?php echo $key . ": RM " . number_format($report[$key]["revenue"], 2); ?>">
					<div class="bar" style="height:<?php echo round($report[$key]["revenue"] / $biggest * 100); ?>%"></div>
					<span class="bar-label"><?php if ($period == "day") echo substr($key, 8); else echo substr($key, 5); ?></span>
				</div>
			<?php
			}
			?>
		</div>

		<table class="admin-table">
			<tr><th><?php echo $period_name; ?></th><th class="report-num">Orders</th><th class="report-num">Items Sold</th><th class="report-num">Revenue (RM)</th><th class="report-num">Net Income (RM)</th><th class="report-num">Margin (%)</th></tr>
			<?php foreach ($report as $key => $r) {
				$net = $r["revenue"] - $r["cost"];
				$margin_text = ($r["revenue"] > 0) ? number_format($net / $r["revenue"] * 100, 1) . "%" : "-";
			?>
				<tr>
					<td><?php echo $key; ?></td>
					<td class="report-num"><?php echo $r["orders"]; ?></td>
					<td class="report-num"><?php echo $r["items"]; ?></td>
					<td class="report-num"><?php echo number_format($r["revenue"], 2); ?></td>
					<td class="report-num"><?php echo number_format($net, 2); ?></td>
					<td class="report-num"><?php echo $margin_text; ?></td>
				</tr>
			<?php } ?>
		</table>
	<?php } ?>
</div>

<div class="admin-card">
	<h2>Sales by Category</h2>
	<table class="admin-table">
		<tr><th>Category</th><th class="report-num">Items Sold</th><th class="report-num">Sales (RM)</th><th class="report-num">Net Income (RM)</th><th class="report-num">Margin (%)</th></tr>
		<?php while ($bc = mysqli_fetch_assoc($by_cat)) {
			$bc_net = $bc["sales"] - $bc["cost"];
			$bc_margin = ($bc["sales"] > 0) ? number_format($bc_net / $bc["sales"] * 100, 1) . "%" : "-";
			$bc_label = isset($cat_labels[$bc["category"]]) ? $cat_labels[$bc["category"]] : ucfirst($bc["category"]);
		?>
			<tr>
				<td><?php echo htmlspecialchars($bc_label); ?></td>
				<td class="report-num"><?php echo $bc["qty"]; ?></td>
				<td class="report-num"><?php echo number_format($bc["sales"], 2); ?></td>
				<td class="report-num"><?php echo number_format($bc_net, 2); ?></td>
				<td class="report-num"><?php echo $bc_margin; ?></td>
			</tr>
		<?php } ?>
	</table>
</div>

<div class="admin-card-pair">
	<div class="admin-card">
		<h2>Best Sellers</h2>
		<table class="admin-table">
			<tr><th>#</th><th>Product</th><th class="report-num">Sold</th><th class="report-num">Sales (RM)</th></tr>
			<?php
			$rank = 1;
			while ($b = mysqli_fetch_assoc($best))
			{
				echo "<tr><td>" . $rank . "</td><td>" . htmlspecialchars($b["product_name"]) . "</td><td class='report-num'>" . $b["qty"] . "</td><td class='report-num'>" . number_format($b["sales"], 2) . "</td></tr>";
				$rank++;
			}
			?>
		</table>
	</div>
	<div class="admin-card">
		<h2>New Customers by <?php echo $period_name; ?></h2>
		<table class="admin-table">
			<tr><th><?php echo $period_name; ?></th><th class="report-num">New customers</th></tr>
			<?php while ($n = mysqli_fetch_assoc($new_customers)) { ?>
				<tr><td><?php echo $n["period"]; ?></td><td class="report-num"><?php echo $n["n"]; ?></td></tr>
			<?php } ?>
		</table>
	</div>
</div>

<?php include("footer.php"); ?>
