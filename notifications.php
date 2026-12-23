<?php
include("dataconnection.php");
include("functions.php");

need_login();

$row = mysqli_fetch_assoc(mysqli_query($con, "SELECT notif_seen_at FROM customers WHERE id = $customer_id"));
$last_seen = $row["notif_seen_at"];
if ($last_seen == null)
	$last_seen = "2000-01-01";
mysqli_query($con, "UPDATE customers SET notif_seen_at = NOW() WHERE id = $customer_id");

$list = mysqli_query($con, "SELECT * FROM notifications WHERE customer_id = $customer_id OR customer_id IS NULL ORDER BY id DESC LIMIT 40");

$title = "Notifications";
include("header.php");
?>

<div class="page-banner">
	<h1>Notifications</h1>
	<p>Order updates, refunds, replies and news from Daily Greens.</p>
</div>

<div class="notif-page">
	<?php if (mysqli_num_rows($list) == 0) { ?>
		<p class="wallet-note">No notifications yet.</p>
	<?php } ?>
	<?php while ($n = mysqli_fetch_assoc($list)) { ?>
		<div class="notif-item<?php if ($n["created_at"] > $last_seen) echo " is-new"; ?>">
			<div class="notif-title">
				<?php echo htmlspecialchars($n["title"]); ?>
				<?php if ($n["created_at"] > $last_seen) echo "<span class='notif-new'>New</span>"; ?>
			</div>
			<div class="notif-body"><?php echo htmlspecialchars($n["body"]); ?></div>
			<div class="notif-time"><?php echo date("j M Y, g:i a", strtotime($n["created_at"])); ?></div>
		</div>
	<?php } ?>
</div>

<?php include("footer.php"); ?>
