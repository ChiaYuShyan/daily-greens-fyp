<?php
include("check.php");

$error = "";

if (isset($_POST["sendbtn"]))
{
	$to = (int)$_POST["customer_id"];
	$title = trim($_POST["title"]);
	$body = trim($_POST["body"]);

	if ($title == "" || $body == "")
		$error = "A title and a message are both required.";
	else if (strlen($title) > 120 || strlen($body) > 500)
		$error = "Title max 120 characters, message max 500.";
	else
	{
		if ($to > 0)
		{
			$c = mysqli_fetch_assoc(mysqli_query($con, "SELECT name, email FROM customers WHERE id = $to"));
			if (!$c)
			{
				$error = "Customer not found.";
			}
			else
			{
				notify($con, $to, $title, $body);
				$sent_to = $c["name"] . " (" . $c["email"] . ")";
			}
		}
		else
		{
			$stmt = mysqli_prepare($con, "INSERT INTO notifications (customer_id, title, body) VALUES (NULL, ?, ?)");
			mysqli_stmt_bind_param($stmt, "ss", $title, $body);
			mysqli_stmt_execute($stmt);
			mysqli_stmt_close($stmt);
			$sent_to = "all customers";
		}

		if ($error == "")
		{
			log_admin($con, "Send notification", $title . " - to " . $sent_to);
			admin_message("Notification sent to " . $sent_to . ".");
			header("Location: notifications.php");
			exit();
		}
	}
}

if (isset($_POST["bannerbtn"]))
{
	$message = trim($_POST["message"]);
	if ($message == "" || strlen($message) > 200)
	{
		$error = "Enter a banner message (max 200 characters).";
	}
	else
	{
		$stmt = mysqli_prepare($con, "UPDATE site_banner SET message = ?, is_active = 1 WHERE id = 1");
		mysqli_stmt_bind_param($stmt, "s", $message);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
		log_admin($con, "Push banner", $message);
		admin_message("Banner is now showing on the shop.");
		header("Location: notifications.php");
		exit();
	}
}
if (isset($_POST["cancelbannerbtn"]))
{
	mysqli_query($con, "UPDATE site_banner SET is_active = 0 WHERE id = 1");
	log_admin($con, "Cancel banner", "Homepage banner turned off");
	admin_message("Banner turned off.");
	header("Location: notifications.php");
	exit();
}

$banner = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM site_banner WHERE id = 1"));
$customers = mysqli_query($con, "SELECT id, name, email FROM customers ORDER BY name");

$page = isset($_GET["page"]) ? (int)$_GET["page"] : 1;
if ($page < 1)
	$page = 1;
$row = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) AS n FROM notifications"));
$pages = ceil($row["n"] / 20);
$offset = ($page - 1) * 20;
$sent = mysqli_query($con, "SELECT notifications.*, customers.email FROM notifications LEFT JOIN customers ON customers.id = notifications.customer_id
                            ORDER BY notifications.id DESC LIMIT 20 OFFSET $offset");

$page_title = "Notifications";
$admin_page = "notifications";
include("header.php");
?>

<div class="admin-topbar">
	<div>
		<h1>Notifications</h1>
		<p>Send a message to customers' notification bell, or put a banner on the top of the shop.</p>
	</div>
</div>

<?php if ($error != "") { ?><p class="error-banner"><?php echo $error; ?></p><?php } ?>

<div class="admin-card-pair">
	<div class="admin-card">
		<h2>Send a Notification</h2>
		<form method="post">
			<div class="field">
				<label>Send to</label>
				<select name="customer_id">
					<option value="0">All customers</option>
					<?php while ($c = mysqli_fetch_assoc($customers)) { ?>
						<option value="<?php echo $c["id"]; ?>"><?php echo htmlspecialchars($c["name"] . " (" . $c["email"] . ")"); ?></option>
					<?php } ?>
				</select>
			</div>
			<div class="field"><label>Title</label><input type="text" name="title" maxlength="120"></div>
			<div class="field"><label>Message</label><textarea name="body" maxlength="500"></textarea></div>
			<button type="submit" name="sendbtn" class="btn">Send</button>
		</form>
	</div>

	<div class="admin-card">
		<h2>Shop Banner</h2>
		<p class="admin-banner-status">
			<?php
			if ($banner["is_active"] == 1)
				echo "Showing now: <strong>" . htmlspecialchars($banner["message"]) . "</strong>";
			else
				echo "No banner is showing.";
			?>
		</p>
		<form method="post">
			<div class="field"><label>Banner message</label><input type="text" name="message" maxlength="200" value="<?php echo htmlspecialchars($banner["message"]); ?>"></div>
			<div class="admin-form-buttons">
				<button type="submit" name="bannerbtn" class="btn">Push Banner</button>
				<?php if ($banner["is_active"] == 1) { ?><button type="submit" name="cancelbannerbtn" class="btn btn-outline">Turn Off</button><?php } ?>
			</div>
		</form>
	</div>
</div>

<div class="admin-card">
	<h2>Sent Notifications</h2>
	<table class="admin-table admin-table-compact">
		<tr><th>Date</th><th>To</th><th>Title</th><th>Message</th></tr>
		<?php while ($n = mysqli_fetch_assoc($sent)) { ?>
			<tr>
				<td><?php echo date("j M Y, g:i a", strtotime($n["created_at"])); ?></td>
				<td class="admin-email"><?php if ($n["customer_id"] == null) echo "All customers"; else echo htmlspecialchars($n["email"]); ?></td>
				<td><?php echo htmlspecialchars($n["title"]); ?></td>
				<td class="admin-cell-wrap"><?php echo htmlspecialchars($n["body"]); ?></td>
			</tr>
		<?php } ?>
	</table>
	<?php if ($pages > 1) { ?>
		<div class="admin-pager-bar">
			<span>Page <?php echo $page; ?> of <?php echo $pages; ?></span>
			<span>
				<?php if ($page > 1) { ?><a class="btn btn-outline btn-sm" href="notifications.php?page=<?php echo $page - 1; ?>">Previous</a><?php } ?>
				<?php if ($page < $pages) { ?><a class="btn btn-outline btn-sm" href="notifications.php?page=<?php echo $page + 1; ?>">Next</a><?php } ?>
			</span>
		</div>
	<?php } ?>
</div>

<?php include("footer.php"); ?>
