<?php
include("check.php");

if (isset($_GET["toggle"]))
{
	$id = (int)$_GET["toggle"];
	$v = mysqli_fetch_assoc(mysqli_query($con, "SELECT code, is_active FROM vouchers WHERE id = $id"));
	if ($v)
	{
		mysqli_query($con, "UPDATE vouchers SET is_active = 1 - is_active WHERE id = $id");
		if ($v["is_active"] == 0)
			log_admin($con, "Turn on voucher", $v["code"]);
		else
			log_admin($con, "Turn off voucher", $v["code"]);
	}
	go_back("vouchers.php");
}

if (isset($_GET["delete"]))
{
	$id = (int)$_GET["delete"];
	$v = mysqli_fetch_assoc(mysqli_query($con, "SELECT code FROM vouchers WHERE id = $id"));
	if ($v)
	{
		mysqli_query($con, "DELETE FROM vouchers WHERE id = $id");
		log_admin($con, "Delete voucher", $v["code"]);
		admin_message($v["code"] . " deleted.");
	}
	go_back("vouchers.php");
}

$today = date("Y-m-d");
$shop = mysqli_query($con, "SELECT * FROM vouchers WHERE customer_id IS NULL ORDER BY id DESC");

$page = isset($_GET["page"]) ? (int)$_GET["page"] : 1;
if ($page < 1)
	$page = 1;
$row = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) AS n FROM vouchers WHERE customer_id IS NOT NULL"));
$total = $row["n"];
$pages = ceil($total / 20);
$offset = ($page - 1) * 20;
$welcome = mysqli_query($con, "SELECT vouchers.*, customers.name, customers.email FROM vouchers JOIN customers ON customers.id = vouchers.customer_id
                               ORDER BY vouchers.id DESC LIMIT 20 OFFSET $offset");

$page_title = "Vouchers";
$admin_page = "vouchers";
include("header.php");
?>

<div class="admin-topbar">
	<div>
		<h1>Vouchers</h1>
		<p>Shop vouchers anyone can use, and the 15% welcome voucher every new customer gets.</p>
	</div>
	<a class="btn" href="voucher_form.php">+ Add Voucher</a>
</div>

<div class="admin-card">
	<h2>Shop Vouchers</h2>
	<table class="admin-table admin-table-compact">
		<tr><th>Code</th><th>Discount</th><th>Rules</th><th>Dates</th><th>Used</th><th>Status</th><th class="admin-actions-cell">Actions</th></tr>
		<?php while ($v = mysqli_fetch_assoc($shop)) { ?>
			<tr <?php if ($v["is_active"] == 0) echo "class='admin-row-unlisted'"; ?>>
				<td><strong><?php echo htmlspecialchars($v["code"]); ?></strong><div class="admin-cell-sub"><?php echo htmlspecialchars($v["description"]); ?></div></td>
				<td><?php echo $v["discount_percent"] + 0; ?>%<?php if ($v["max_discount"] > 0) echo "<div class='admin-cell-sub'>max RM " . number_format($v["max_discount"], 2) . "</div>"; ?></td>
				<td><?php if ($v["min_spend"] > 0) echo "Min. spend RM " . number_format($v["min_spend"], 2); else echo "No minimum"; ?></td>
				<td>
					<?php
					if ($v["starts_at"] != null)
						echo "From " . $v["starts_at"] . "<br>";
					if ($v["ends_at"] != null)
						echo "Until " . $v["ends_at"];
					if ($v["starts_at"] == null && $v["ends_at"] == null)
						echo "Always";
					?>
				</td>
				<td><?php echo $v["times_used"]; ?> / <?php echo $v["usage_limit"]; ?></td>
				<td>
					<?php
					if ($v["is_active"] == 0)
						echo "Off";
					else if ($v["ends_at"] != null && $v["ends_at"] < $today)
						echo "Expired";
					else if ($v["starts_at"] != null && $v["starts_at"] > $today)
						echo "Not started";
					else if ($v["times_used"] >= $v["usage_limit"])
						echo "Used up";
					else
						echo "Active";
					?>
				</td>
				<td class="admin-actions-cell">
					<div class="admin-actions">
						<a class="btn btn-sm" href="voucher_form.php?id=<?php echo $v["id"]; ?>">Edit</a>
						<a class="btn btn-outline btn-sm" href="vouchers.php?toggle=<?php echo $v["id"]; ?>"><?php if ($v["is_active"] == 1) echo "Turn Off"; else echo "Turn On"; ?></a>
						<a class="btn btn-danger btn-sm" href="vouchers.php?delete=<?php echo $v["id"]; ?>" onclick="return confirm('Delete this voucher?')">Delete</a>
					</div>
				</td>
			</tr>
		<?php } ?>
	</table>
</div>

<div class="admin-card">
	<h2>Personal Vouchers (Welcome, Birthday &amp; Loyalty)</h2>
	<table class="admin-table admin-table-compact">
		<tr><th>Code</th><th>Customer</th><th>Discount</th><th>Used</th><th class="admin-actions-cell">Actions</th></tr>
		<?php while ($v = mysqli_fetch_assoc($welcome)) { ?>
			<tr <?php if ($v["is_active"] == 0) echo "class='admin-row-unlisted'"; ?>>
				<td><strong><?php echo htmlspecialchars($v["code"]); ?></strong></td>
				<td><?php echo htmlspecialchars($v["name"]); ?><div class="admin-cell-sub admin-email"><?php echo htmlspecialchars($v["email"]); ?></div></td>
				<td><?php echo $v["discount_percent"] + 0; ?>% (max RM <?php echo number_format($v["max_discount"], 2); ?>)</td>
				<td><?php if ($v["times_used"] >= $v["usage_limit"]) echo "Used"; else echo "Not used yet"; ?></td>
				<td class="admin-actions-cell">
					<div class="admin-actions">
						<a class="btn btn-outline btn-sm" href="vouchers.php?toggle=<?php echo $v["id"]; ?>"><?php if ($v["is_active"] == 1) echo "Turn Off"; else echo "Turn On"; ?></a>
						<a class="btn btn-danger btn-sm" href="vouchers.php?delete=<?php echo $v["id"]; ?>" onclick="return confirm('Delete this voucher?')">Delete</a>
					</div>
				</td>
			</tr>
		<?php } ?>
	</table>
	<?php if ($pages > 1) { ?>
		<div class="admin-pager-bar">
			<span>Page <?php echo $page; ?> of <?php echo $pages; ?></span>
			<span>
				<?php if ($page > 1) { ?><a class="btn btn-outline btn-sm" href="vouchers.php?page=<?php echo $page - 1; ?>">Previous</a><?php } ?>
				<?php if ($page < $pages) { ?><a class="btn btn-outline btn-sm" href="vouchers.php?page=<?php echo $page + 1; ?>">Next</a><?php } ?>
			</span>
		</div>
	<?php } ?>
</div>

<?php include("footer.php"); ?>
