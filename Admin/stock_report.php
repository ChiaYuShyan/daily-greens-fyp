<?php
include("check.php");

$products = mysqli_query($con, "SELECT * FROM products WHERE is_deleted = 0 ORDER BY stock_quantity, name");

function stock_status($stock)
{
	if ($stock == 0)
		return "Out of Stock";
	if ($stock < 10)
		return "Low Stock";
	return "In Stock";
}

if (isset($_GET["csv"]))
{
	header("Content-Type: text/csv");
	header("Content-Disposition: attachment; filename=daily_greens_stock_report.csv");
	echo "Product,Category,Stock,Sold,Cost Price (RM),Stock Value (RM),Status\n";
	while ($p = mysqli_fetch_assoc($products))
	{
		echo '"' . str_replace('"', '""', $p["name"]) . '",' . $p["category"] . "," . $p["stock_quantity"] . "," . $p["purchase_count"] . "," . number_format($p["cost_price"], 2, ".", "") . "," . number_format($p["cost_price"] * $p["stock_quantity"], 2, ".", "") . "," . stock_status($p["stock_quantity"]) . "\n";
	}
	exit();
}

$totals = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) AS n, SUM(stock_quantity) AS units, SUM(stock_quantity * cost_price) AS stock_value FROM products WHERE is_deleted = 0"));
$low = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) AS n FROM products WHERE is_deleted = 0 AND stock_quantity > 0 AND stock_quantity < 10"));
$out = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) AS n FROM products WHERE is_deleted = 0 AND stock_quantity = 0"));

$page_title = "Stock Report";
$admin_page = "stock_report";
include("header.php");
?>

<div class="admin-topbar">
	<div>
		<h1>Stock Report</h1>
		<p>Stock of every product, the lowest stock first. Low stock means under 10 units.</p>
	</div>
</div>

<div class="admin-card">
	<div class="report-controls">
		<a class="btn btn-outline btn-sm" href="stock_report.php?csv=1">Export CSV</a>
		<button type="button" class="btn btn-outline btn-sm" onclick="window.print()">Print / Save as PDF</button>
	</div>

	<div class="admin-stat-grid report-summary">
		<div class="admin-stat-card"><div class="stat-label">Products</div><div class="stat-value"><?php echo $totals["n"]; ?></div></div>
		<div class="admin-stat-card"><div class="stat-label">Units in Stock</div><div class="stat-value"><?php echo $totals["units"] + 0; ?></div></div>
		<div class="admin-stat-card"><div class="stat-label">Stock Value (RM)</div><div class="stat-value"><?php echo number_format($totals["stock_value"] + 0, 2); ?></div></div>
		<div class="admin-stat-card"><div class="stat-label">Low Stock</div><div class="stat-value"><?php echo $low["n"]; ?></div></div>
		<div class="admin-stat-card"><div class="stat-label">Out of Stock</div><div class="stat-value"><?php echo $out["n"]; ?></div></div>
	</div>
</div>

<div class="admin-card">
	<h2>All Products</h2>
	<table class="admin-table">
		<tr><th>Product</th><th>Category</th><th class="report-num">Stock</th><th class="report-num">Sold</th><th class="report-num">Cost Price (RM)</th><th class="report-num">Stock Value (RM)</th><th>Status</th></tr>
		<?php while ($p = mysqli_fetch_assoc($products)) { ?>
			<tr>
				<td><?php echo htmlspecialchars($p["name"]); ?></td>
				<td><?php echo htmlspecialchars($p["category"]); ?></td>
				<td class="report-num"><?php echo $p["stock_quantity"]; ?></td>
				<td class="report-num"><?php echo $p["purchase_count"]; ?></td>
				<td class="report-num"><?php echo number_format($p["cost_price"], 2); ?></td>
				<td class="report-num"><?php echo number_format($p["cost_price"] * $p["stock_quantity"], 2); ?></td>
				<td><?php echo stock_status($p["stock_quantity"]); ?></td>
			</tr>
		<?php } ?>
	</table>
</div>

<?php include("footer.php"); ?>
