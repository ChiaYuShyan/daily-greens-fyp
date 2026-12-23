<?php
include("dataconnection.php");
include("functions.php");

need_login();

$me_row = mysqli_fetch_assoc(mysqli_query($con, "SELECT email FROM customers WHERE id = $customer_id"));

$stmt = mysqli_prepare($con, "SELECT * FROM contact_messages WHERE email = ? ORDER BY id DESC");
mysqli_stmt_bind_param($stmt, "s", $me_row["email"]);
mysqli_stmt_execute($stmt);
$messages = mysqli_stmt_get_result($stmt);

$title = "Customer Support";
include("header.php");
$account_tab = "support";
include("account_menu.php");
?>

<div class="account-card">
	<h2>Customer Support</h2>
	<p>Message us on WhatsApp and we will get back to you as soon as we can.</p>
	<a class="btn btn-block" href="https://wa.me/60167288144" target="_blank">Chat with us on WhatsApp</a>
	<p class="wallet-note">Or email <strong>hello@dailygreens.my</strong>, or <a href="contact.php">send us a message</a> - replies within one business day.</p>
</div>

<div class="account-card">
	<h2>My Messages</h2>
	<?php if (mysqli_num_rows($messages) == 0) { ?>
		<p class="wallet-note">No messages yet. Questions sent from the <a href="contact.php">Contact Us</a> page show up here with our reply.</p>
	<?php } ?>
	<?php while ($m = mysqli_fetch_assoc($messages)) { ?>
		<div class="my-message">
			<div class="my-message-question"><strong>You</strong> (<?php echo date("j M Y", strtotime($m["created_at"])); ?>): <?php echo htmlspecialchars($m["message"]); ?></div>
			<?php if ($m["reply"] != "") { ?>
				<div class="my-message-reply"><strong>Daily Greens</strong> (<?php echo date("j M Y", strtotime($m["replied_at"])); ?>): <?php echo htmlspecialchars($m["reply"]); ?></div>
			<?php } else { ?>
				<div class="my-message-waiting">Waiting for our reply</div>
			<?php } ?>
		</div>
	<?php } ?>
</div>

</div></div></section>

<?php include("footer.php"); ?>
