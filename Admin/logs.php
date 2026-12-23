<?php
include("check.php");

$search = isset($_GET["search"]) ? trim($_GET["search"]) : "";
$page = isset($_GET["page"]) ? (int)$_GET["page"] : 1;
if ($page < 1)
	$page = 1;
$like = "%" . $search . "%";

$stmt = mysqli_prepare($con, "SELECT COUNT(*) AS n FROM admin_logs WHERE admin_username LIKE ? OR action LIKE ? OR details LIKE ?");
mysqli_stmt_bind_param($stmt, "sss", $like, $like, $like);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
$total = $row["n"];
$pages = ceil($total / 20);
$offset = ($page - 1) * 20;

$stmt = mysqli_prepare($con, "SELECT * FROM admin_logs WHERE admin_username LIKE ? OR action LIKE ? OR details LIKE ? ORDER BY id DESC LIMIT 20 OFFSET $offset");
mysqli_stmt_bind_param($stmt, "sss", $like, $like, $like);
mysqli_stmt_execute($stmt);
$logs = mysqli_stmt_get_result($stmt);

$page_title = "Activity Log";
$admin_page = "logs";
include("header.php");
?>

<div class="admin-topbar">
	<div>
		<h1>Activity Log</h1>
		<p>Every change made in the Admin panel, newest first.</p>
	</div>
</div>

<div class="admin-card">
	<form method="get" class="field-row admin-filter-row">
		<div class="field" style="flex:2;"><label>Search</label><input type="text" name="search" placeholder="Admin, action or details" value="<?php echo htmlspecialchars($search); ?>"></div>
		<div class="field"><button type="submit" class="btn btn-sm">Search</button> <a class="btn btn-outline btn-sm" href="logs.php">Clear</a></div>
	</form>

	<table class="admin-table admin-table-compact">
		<tr><th>Date</th><th>Admin</th><th>Action</th><th>Details</th></tr>
		<?php while ($l = mysqli_fetch_assoc($logs)) { ?>
			<tr>
				<td><?php echo date("j M Y, g:i a", strtotime($l["created_at"])); ?></td>
				<td><?php echo htmlspecialchars($l["admin_username"]); ?></td>
				<td><?php echo htmlspecialchars($l["action"]); ?></td>
				<td class="admin-cell-wrap"><?php echo htmlspecialchars($l["details"]); ?></td>
			</tr>
		<?php } ?>
	</table>
	<?php if ($total == 0) echo "<p class='admin-empty'>Nothing found.</p>"; ?>

	<?php if ($pages > 1) { ?>
		<div class="admin-pager-bar">
			<span>Page <?php echo $page; ?> of <?php echo $pages; ?> (<?php echo $total; ?> records)</span>
			<span>
				<?php if ($page > 1) { ?><a class="btn btn-outline btn-sm" href="logs.php?search=<?php echo urlencode($search); ?>&page=<?php echo $page - 1; ?>">Previous</a><?php } ?>
				<?php if ($page < $pages) { ?><a class="btn btn-outline btn-sm" href="logs.php?search=<?php echo urlencode($search); ?>&page=<?php echo $page + 1; ?>">Next</a><?php } ?>
			</span>
		</div>
	<?php } ?>
</div>

<?php include("footer.php"); ?>
