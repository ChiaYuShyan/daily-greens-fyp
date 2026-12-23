<?php
include("check.php");

if (isset($_GET["toggle"]))
{
	$id = (int)$_GET["toggle"];
	$row = mysqli_fetch_assoc(mysqli_query($con, "SELECT name, email, is_active FROM customers WHERE id = $id"));
	if ($row)
	{
		$new_active = 1 - $row["is_active"];
		mysqli_query($con, "UPDATE customers SET is_active = $new_active WHERE id = $id");
		if ($new_active == 0)
		{
			log_admin($con, "Deactivate customer", $row["name"] . " (" . $row["email"] . ")");
			admin_message($row["name"] . " has been deactivated and can no longer log in.");
		}
		else
		{
			log_admin($con, "Activate customer", $row["name"] . " (" . $row["email"] . ")");
			admin_message($row["name"] . " has been activated.");
		}
	}
	go_back("customers.php");
}

if (isset($_GET["unsubscribe"]))
{
	$id = (int)$_GET["unsubscribe"];
	$row = mysqli_fetch_assoc(mysqli_query($con, "SELECT email FROM newsletter_subscribers WHERE id = $id"));
	if ($row)
	{
		mysqli_query($con, "DELETE FROM newsletter_subscribers WHERE id = $id");
		log_admin($con, "Remove subscriber", $row["email"]);
		admin_message($row["email"] . " removed from the newsletter.");
	}
	header("Location: customers.php#newsletter");
	exit();
}

$search = isset($_GET["search"]) ? trim($_GET["search"]) : "";
$sort = isset($_GET["sort"]) ? $_GET["sort"] : "";

$order_by = "customers.id DESC";
if ($sort == "oldest")
	$order_by = "customers.id";
else if ($sort == "name")
	$order_by = "customers.name";
else if ($sort == "orders")
	$order_by = "order_count DESC";
else if ($sort == "spent")
	$order_by = "spent DESC";
$page = isset($_GET["page"]) ? (int)$_GET["page"] : 1;
if ($page < 1)
	$page = 1;
$like = "%" . $search . "%";

$stmt = mysqli_prepare($con, "SELECT COUNT(*) AS n FROM customers WHERE name LIKE ? OR email LIKE ? OR username LIKE ?");
mysqli_stmt_bind_param($stmt, "sss", $like, $like, $like);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
$total = $row["n"];
$pages = ceil($total / 20);
$offset = ($page - 1) * 20;

$sql = "SELECT customers.*, COUNT(orders.id) AS order_count, SUM(orders.total) AS spent
        FROM customers LEFT JOIN orders ON orders.customer_id = customers.id AND orders.status <> 'Cancelled' AND orders.status <> 'Pending Payment'
        WHERE customers.name LIKE ? OR customers.email LIKE ? OR customers.username LIKE ?
        GROUP BY customers.id ORDER BY $order_by LIMIT 20 OFFSET $offset";
$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "sss", $like, $like, $like);
mysqli_stmt_execute($stmt);
$customers = mysqli_stmt_get_result($stmt);

$subscribers = mysqli_query($con, "SELECT * FROM newsletter_subscribers ORDER BY id DESC");

$page_title = "Customers";
$admin_page = "customers";
include("header.php");
?>

<div class="admin-topbar">
	<div>
		<h1>Customers</h1>
		<p>Every registered customer, newest first.</p>
	</div>
</div>

<div class="admin-card">
	<form method="get" class="field-row admin-filter-row">
		<div class="field" style="flex:2;"><label>Search</label><input type="text" name="search" placeholder="Name, username or email" value="<?php echo htmlspecialchars($search); ?>"></div>
		<div class="field">
			<label>Sort by</label>
			<select name="sort">
				<option value="">Newest first</option>
				<option value="oldest" <?php if ($sort == "oldest") echo "selected"; ?>>Oldest first</option>
				<option value="name" <?php if ($sort == "name") echo "selected"; ?>>Name (A-Z)</option>
				<option value="orders" <?php if ($sort == "orders") echo "selected"; ?>>Most Orders</option>
				<option value="spent" <?php if ($sort == "spent") echo "selected"; ?>>Most Spent</option>
			</select>
		</div>
		<div class="field"><button type="submit" class="btn btn-sm">Search</button> <a class="btn btn-outline btn-sm" href="customers.php">Clear</a></div>
	</form>

	<table class="admin-table admin-table-compact">
		<tr><th></th><th>Name</th><th>Email / Phone</th><th>Status</th><th>Joined</th><th>Orders</th><th>Spent</th><th class="admin-actions-cell">Actions</th></tr>
		<?php while ($c = mysqli_fetch_assoc($customers)) { ?>
			<tr<?php if ($c["is_active"] == 0) echo " class='admin-row-unlisted'"; ?>>
				<td><?php if ($c["avatar_path"] != "") { ?><img class="thumb" src="../<?php echo $c["avatar_path"]; ?>" alt=""><?php } else { ?><span class="admin-empty-thumb"><?php echo strtoupper(substr($c["name"], 0, 1)); ?></span><?php } ?></td>
				<td><?php echo htmlspecialchars($c["name"]); ?><div class="admin-cell-sub">@<?php echo htmlspecialchars($c["username"]); ?></div></td>
				<td class="admin-email"><?php echo htmlspecialchars($c["email"]); ?><?php if ($c["phone"] != "") { ?><div class="admin-cell-sub"><?php echo htmlspecialchars($c["phone"]); ?></div><?php } ?></td>
				<td>
					<?php if ($c["is_active"] == 1) { ?>
						<span class="status-pill delivered">Active</span>
					<?php } else { ?>
						<span class="status-pill cancelled">Deactivated</span>
					<?php } ?>
				</td>
				<td><?php echo date("j M Y", strtotime($c["created_at"])); ?></td>
				<td><?php echo $c["order_count"]; ?></td>
				<td>RM <?php echo number_format($c["spent"] + 0, 2); ?></td>
				<td class="admin-actions-cell">
					<div class="admin-actions">
						<a class="btn btn-outline btn-sm" href="orders.php?customer=<?php echo $c["id"]; ?>">Orders</a>
						<a class="btn btn-sm" href="customer_edit.php?id=<?php echo $c["id"]; ?>">Edit</a>
						<?php if ($c["is_active"] == 1) { ?>
							<a class="btn btn-danger btn-sm" href="customers.php?toggle=<?php echo $c["id"]; ?>" onclick="return confirm('Deactivate this customer? They will not be able to log in, but their orders stay saved.')">Deactivate</a>
						<?php } else { ?>
							<a class="btn btn-outline btn-sm" href="customers.php?toggle=<?php echo $c["id"]; ?>" onclick="return confirm('Activate this customer account again?')">Activate</a>
						<?php } ?>
					</div>
				</td>
			</tr>
		<?php } ?>
	</table>
	<?php if ($total == 0) echo "<p class='admin-empty'>No customers found.</p>"; ?>

	<?php if ($pages > 1) { ?>
		<div class="admin-pager-bar">
			<span>Page <?php echo $page; ?> of <?php echo $pages; ?> (<?php echo $total; ?> customers)</span>
			<span>
				<?php if ($page > 1) { ?><a class="btn btn-outline btn-sm" href="customers.php?search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort); ?>&page=<?php echo $page - 1; ?>">Previous</a><?php } ?>
				<?php if ($page < $pages) { ?><a class="btn btn-outline btn-sm" href="customers.php?search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort); ?>&page=<?php echo $page + 1; ?>">Next</a><?php } ?>
			</span>
		</div>
	<?php } ?>
</div>

<div class="admin-card" id="newsletter">
	<h2>Newsletter Subscribers (<?php echo mysqli_num_rows($subscribers); ?>)</h2>
	<?php
	$emails = array();
	$rows = array();
	while ($s = mysqli_fetch_assoc($subscribers))
	{
		$emails[] = $s["email"];
		$rows[] = $s;
	}
	?>
	<p class="admin-card-hint">All the emails, ready to copy into an email program:</p>
	<textarea class="newsletter-emails" rows="3" readonly><?php echo htmlspecialchars(implode(", ", $emails)); ?></textarea>
	<table class="admin-table admin-table-compact">
		<tr><th>Email</th><th>Since</th><th class="admin-actions-cell"></th></tr>
		<?php foreach ($rows as $s) { ?>
			<tr>
				<td class="admin-email"><?php echo htmlspecialchars($s["email"]); ?></td>
				<td><?php echo date("j M Y", strtotime($s["created_at"])); ?></td>
				<td class="admin-actions-cell"><a class="btn btn-danger btn-sm" href="customers.php?unsubscribe=<?php echo $s["id"]; ?>" onclick="return confirm('Remove this email from the newsletter?')">Remove</a></td>
			</tr>
		<?php } ?>
	</table>
</div>

<?php include("footer.php"); ?>
