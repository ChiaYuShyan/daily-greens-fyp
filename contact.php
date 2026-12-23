<?php
include("dataconnection.php");
include("functions.php");

$error = "";

if (isset($_POST["sendbtn"]))
{
	need_login();
	$message = trim($_POST["message"]);

	if ($message == "")
		$error = "Please write a message.";
	else if (strlen($message) > 2000)
		$error = "Message max 2000 characters.";
	else
	{
		$me_row = mysqli_fetch_assoc(mysqli_query($con, "SELECT name, email FROM customers WHERE id = $customer_id"));
		$stmt = mysqli_prepare($con, "INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)");
		mysqli_stmt_bind_param($stmt, "sss", $me_row["name"], $me_row["email"], $message);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
		toast("Thanks! Your message has been sent - we'll get back to you soon.");
		header("Location: contact.php");
		exit();
	}
}

$title = "Contact Us";
include("header.php");
?>

<div class="page-banner">
	<h1>Contact Us</h1>
	<p>We'd love to hear from you — reach out whichever way is easiest for you.</p>
</div>

<section class="info-section">
	<div class="contact-methods">
		<a class="contact-method-card" href="tel:+60167288144">
			<span class="contact-method-icon">📞</span>
			<h3>Call Us</h3>
			<p>016-728 8144</p>
		</a>
		<a class="contact-method-card" href="mailto:hello@dailygreens.my">
			<span class="contact-method-icon">✉</span>
			<h3>Email Us</h3>
			<p>hello@dailygreens.my</p>
		</a>
		<a class="contact-method-card" href="#map">
			<span class="contact-method-icon">📍</span>
			<h3>Visit Us</h3>
			<p>Ixora, Bukit Beruang, Melaka</p>
		</a>
	</div>

	<div class="info-grid">
		<div class="info-card" id="map">
			<h2>Find Us</h2>
			<iframe class="map-frame" src="https://maps.google.com/maps?q=Ixora+Bukit+Beruang+Melaka+Malaysia&z=15&output=embed" title="Daily Greens location map"></iframe>
			<p class="contact-hours-line">🕐 Open Mon–Sat, 9am–6pm</p>
		</div>
		<div class="info-card contact-form">
			<h2>Send a Message</h2>
			<?php if ($customer_id == 0) { ?>
				<p class="review-login-note">Please <a href="login.php?back=contact.php">log in</a> to send us a message.</p>
			<?php } else { ?>
				<?php if ($error != "") { ?><p class="error-banner"><?php echo $error; ?></p><?php } ?>
				<form method="post">
					<div class="field"><label>Name</label><input type="text" value="<?php echo htmlspecialchars($me["name"]); ?>" readonly></div>
					<div class="field"><label>Email</label><input type="email" value="<?php echo htmlspecialchars($me["email"]); ?>" readonly></div>
					<div class="field"><label for="message">Message</label><textarea name="message" id="message" placeholder="How can we help?" maxlength="2000"></textarea></div>
					<button type="submit" name="sendbtn" class="btn btn-block">Send Message</button>
				</form>
				<p class="field-hint">Our reply shows in My Account > <a href="support.php">Customer Support</a>.</p>
			<?php } ?>
		</div>
	</div>
</section>

<?php include("footer.php"); ?>
