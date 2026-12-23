<?php
include("check.php");

if (isset($_POST["replybtn"]))
{
	$id = (int)$_POST["id"];
	$reply = trim($_POST["reply"]);
	if ($reply == "" || strlen($reply) > 450)
	{
		admin_message("Write a reply first (max 450 characters).");
	}
	else
	{
		$m = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM contact_messages WHERE id = $id"));
		if (!$m)
		{
			admin_message("Message not found.");
			header("Location: messages.php");
			exit();
		}
		$stmt = mysqli_prepare($con, "UPDATE contact_messages SET reply = ?, replied_at = NOW() WHERE id = ?");
		mysqli_stmt_bind_param($stmt, "si", $reply, $id);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);

		$stmt = mysqli_prepare($con, "SELECT id FROM customers WHERE email = ?");
		mysqli_stmt_bind_param($stmt, "s", $m["email"]);
		mysqli_stmt_execute($stmt);
		$customer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
		mysqli_stmt_close($stmt);

		if ($customer)
		{
			notify($con, $customer["id"], "Reply to your message", $reply);
			admin_message("Reply sent to the customer's notifications.");
		}
		else
		{
			admin_message("Reply saved, but no account uses that email any more.");
		}
		log_admin($con, "Reply to message", "To " . $m["name"] . " (" . $m["email"] . ")");
	}
	header("Location: messages.php");
	exit();
}

if (isset($_GET["delete"]))
{
	$id = (int)$_GET["delete"];
	$m = mysqli_fetch_assoc(mysqli_query($con, "SELECT name, email FROM contact_messages WHERE id = $id"));
	if ($m)
	{
		mysqli_query($con, "DELETE FROM contact_messages WHERE id = $id");
		log_admin($con, "Delete message", "From " . $m["name"] . " (" . $m["email"] . ")");
		admin_message("Message deleted.");
	}
	header("Location: messages.php");
	exit();
}

$messages = mysqli_query($con, "SELECT * FROM contact_messages ORDER BY (reply = '') DESC, id DESC");

$page_title = "Messages";
$admin_page = "messages";
include("header.php");
?>

<div class="admin-topbar">
	<div>
		<h1>Messages</h1>
		<p>Messages sent from the Contact Us page. Messages without a reply are on top.</p>
	</div>
</div>

<div class="admin-card">
	<?php if (mysqli_num_rows($messages) == 0) echo "<p class='admin-empty'>No messages yet.</p>"; ?>
	<?php while ($m = mysqli_fetch_assoc($messages)) { ?>
		<div class="admin-message">
			<div class="admin-sub-line">
				<strong><?php echo htmlspecialchars($m["name"]); ?></strong> · <span class="admin-email"><?php echo htmlspecialchars($m["email"]); ?></span> · <?php echo date("j M Y, g:i a", strtotime($m["created_at"])); ?>
				<a class="btn btn-danger btn-sm" href="messages.php?delete=<?php echo $m["id"]; ?>" onclick="return confirm('Delete this message?')">Delete</a>
			</div>
			<p class="admin-quote"><?php echo htmlspecialchars($m["message"]); ?></p>
			<?php if ($m["reply"] != "") { ?>
				<p><strong>Your reply</strong> (<?php echo date("j M Y", strtotime($m["replied_at"])); ?>): <?php echo htmlspecialchars($m["reply"]); ?></p>
			<?php } else { ?>
				<form method="post" class="admin-reply-form">
					<input type="hidden" name="id" value="<?php echo $m["id"]; ?>">
					<textarea name="reply" rows="2" maxlength="450" placeholder="Write a reply..."></textarea>
					<button type="submit" name="replybtn" class="btn btn-sm">Send Reply</button>
				</form>
			<?php } ?>
		</div>
	<?php } ?>
</div>

<?php include("footer.php"); ?>
