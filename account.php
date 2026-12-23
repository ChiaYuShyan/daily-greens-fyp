<?php
include("dataconnection.php");
include("functions.php");

need_login();

$error = "";
$me_row = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM customers WHERE id = $customer_id"));

if (isset($_POST["photobtn"]))
{
	$path = upload_photo($_FILES["avatar"], "avatars");
	if ($path == "")
		$error = "Please choose an image file.";
	else if ($path == "error")
		$error = "The photo must be a JPG, PNG or WEBP under 5MB.";
	else
	{
		if ($me_row["avatar_path"] != "" && file_exists($me_row["avatar_path"]))
			unlink($me_row["avatar_path"]);
		$stmt = mysqli_prepare($con, "UPDATE customers SET avatar_path = ? WHERE id = ?");
		mysqli_stmt_bind_param($stmt, "si", $path, $customer_id);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
		toast("Photo updated");
		header("Location: account.php");
		exit();
	}
}

if (isset($_POST["namebtn"]))
{
	$name = trim($_POST["name"]);
	$phone = $me_row["phone"];
	if (isset($_POST["phone"]))
		$phone = trim($_POST["phone"]);
	$birthday = "";
	if (isset($_POST["birthday"]))
		$birthday = trim($_POST["birthday"]);
	else if ($me_row["birthday"] != null)
		$birthday = $me_row["birthday"];

	if ($name == "" || strlen($name) > 150)
	{
		$error = "Please enter a name (max 150 characters).";
	}
	else if (!name_ok($name))
	{
		$error = "Name can only have letters, spaces and . ' / -";
	}
	else if (isset($_POST["phone"]) && !phone_ok($phone))
	{
		$error = "Please enter a valid Malaysian phone number, e.g. 012-345 6789.";
	}
	else if ($birthday != "" && !birthday_ok($birthday))
	{
		$error = "Please enter a valid birthday date.";
	}
	else
	{
		$bday_save = null;
		if ($birthday != "")
			$bday_save = $birthday;
		$stmt = mysqli_prepare($con, "UPDATE customers SET name = ?, phone = ?, birthday = ? WHERE id = ?");
		mysqli_stmt_bind_param($stmt, "sssi", $name, $phone, $bday_save, $customer_id);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);

		$bday_code = check_birthday_voucher($con, $customer_id);
		if ($bday_code != "")
			toast("Profile saved! Happy Birthday - voucher " . $bday_code . " added to My Vouchers.");
		else
			toast("Profile saved");
		header("Location: account.php");
		exit();
	}
}

if (isset($_POST["passwordbtn"]))
{
	$current = $_POST["current_password"];
	$new = $_POST["new_password"];

	if (!password_verify($current, $me_row["password_hash"]))
		$error = "Your current password is incorrect.";
	else if (!password_ok($new))
		$error = "Password must be at least 8 characters and include an uppercase letter, a lowercase letter, a number and a symbol.";
	else if ($new != $_POST["new_password2"])
		$error = "The two new passwords are not the same.";
	else
	{
		$hash = password_hash($new, PASSWORD_DEFAULT);
		$stmt = mysqli_prepare($con, "UPDATE customers SET password_hash = ? WHERE id = ?");
		mysqli_stmt_bind_param($stmt, "si", $hash, $customer_id);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
		notify($con, $customer_id, "Password changed", "Your account password was just changed from your account page. If this wasn't you, contact us right away.");
		toast("Password updated");
		header("Location: account.php");
		exit();
	}
}

if (isset($_POST["secretbtn"]))
{
	$sq = "";
	if (isset($_POST["secret_question"]))
		$sq = trim($_POST["secret_question"]);
	$sa = "";
	if (isset($_POST["secret_answer"]))
		$sa = trim($_POST["secret_answer"]);
	$cur_pw = "";
	if (isset($_POST["current_password_secret"]))
		$cur_pw = $_POST["current_password_secret"];

	if (!password_verify($cur_pw, $me_row["password_hash"]))
		$error = "Your current password is incorrect. Please enter it to update your security question.";
	else if (!in_array($sq, secret_questions()) || strlen($sa) < 2 || strlen($sa) > 100)
		$error = "Please choose a security question and enter an answer (2-100 characters).";
	else
	{
		$sa_hash = password_hash(strtolower($sa), PASSWORD_DEFAULT);
		$stmt = mysqli_prepare($con, "UPDATE customers SET secret_question = ?, secret_answer_hash = ? WHERE id = ?");
		mysqli_stmt_bind_param($stmt, "ssi", $sq, $sa_hash, $customer_id);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
		toast("Security question updated");
		header("Location: account.php");
		exit();
	}
}

$stmt = mysqli_prepare($con, "SELECT id FROM newsletter_subscribers WHERE email = ?");
mysqli_stmt_bind_param($stmt, "s", $me_row["email"]);
mysqli_stmt_execute($stmt);
$subscribed = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
mysqli_stmt_close($stmt);

if (isset($_POST["newsletterbtn"]))
{
	if ($subscribed)
	{
		$stmt = mysqli_prepare($con, "DELETE FROM newsletter_subscribers WHERE email = ?");
		toast("Unsubscribed from the newsletter");
	}
	else
	{
		$stmt = mysqli_prepare($con, "INSERT INTO newsletter_subscribers (email) VALUES (?)");
		toast("Subscribed to the newsletter");
	}
	mysqli_stmt_bind_param($stmt, "s", $me_row["email"]);
	mysqli_stmt_execute($stmt);
	mysqli_stmt_close($stmt);
	header("Location: account.php");
	exit();
}

check_birthday_voucher($con, $customer_id);

$stat_orders_row = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) AS n FROM orders WHERE customer_id = $customer_id AND status <> 'Pending Payment'"));
$stat_orders = (int)$stat_orders_row["n"];
$stat_wallet = wallet_balance($con, $customer_id);
$stat_points = (int)$me_row["points"];
$today_str = date("Y-m-d");
$stat_vouchers = 0;
$sv_res = mysqli_query($con, "SELECT * FROM vouchers WHERE is_active = 1 AND times_used < usage_limit AND (starts_at IS NULL OR starts_at <= '$today_str') AND (ends_at IS NULL OR ends_at >= '$today_str') AND (customer_id IS NULL OR customer_id = $customer_id)");
while ($sv = mysqli_fetch_assoc($sv_res))
{
	if ($sv["customer_id"] == null && voucher_used_by($con, $sv["code"], $customer_id))
		continue;
	$stat_vouchers++;
}
$tier_name = member_tier($stat_points);
$tier_class = "tier-green";
$tier_target = 100;
$next_tier = "Silver";
if ($stat_points >= 300)
{
	$tier_class = "tier-gold";
	$tier_target = 300;
	$next_tier = "Max Tier";
}
else if ($stat_points >= 100)
{
	$tier_class = "tier-silver";
	$tier_target = 300;
	$next_tier = "Gold";
}
$tier_pct = round($stat_points / $tier_target * 100);
if ($tier_pct > 100)
	$tier_pct = 100;
$tier_left = $tier_target - $stat_points;
if ($tier_left < 0)
	$tier_left = 0;
$member_year = date("Y");
if ($me_row["created_at"] != "")
	$member_year = date("Y", strtotime($me_row["created_at"]));
$padded_id = (string)$me_row["id"];
while (strlen($padded_id) < 4)
{
	$padded_id = "0" . $padded_id;
}
$member_code = "DG · " . $member_year . " · " . $padded_id;
if ($next_tier == "Max Tier")
	$tier_progress_label = $tier_name . " · Max Tier Unlocked";
else
	$tier_progress_label = $tier_name . " → " . $next_tier . " Member";

$title = "My Account";
include("header.php");
$account_tab = "profile";
include("account_menu.php");
?>

<?php if ($error != "") { ?><p class="error-banner"><?php echo $error; ?></p><?php } ?>

<div class="virtual-member-card">
	<svg class="vcard-watermark" viewBox="0 0 260 260" fill="none" aria-hidden="true">
		<circle cx="150" cy="120" r="112" stroke="#F5DFAC" stroke-width="1.5"/>
		<circle cx="150" cy="120" r="82" stroke="#F5DFAC" stroke-width="1.2"/>
		<path d="M150 48c32 24 44 62 12 104-28-24-44-62-12-104z" stroke="#F5DFAC" stroke-width="1.5"/>
		<path d="M150 64v88" stroke="#F5DFAC" stroke-width="1.2"/>
	</svg>
	<div class="vcard-top">
		<div class="vcard-brand">
			<img src="Index_image/Icon/Logo.png" alt="Daily Greens" class="vcard-logo">
			<div class="vcard-brand-text">
				<span class="vcard-brand-name">Daily Greens</span>
				<span class="vcard-brand-sub">Digital Member Pass</span>
			</div>
		</div>
		<div class="vcard-top-right">
			<div class="vcard-chip" aria-hidden="true">
				<svg viewBox="0 0 36 26" fill="none">
					<path d="M0 9h12M0 17h12M24 9h12M24 17h12M12 0v26M24 0v26" stroke="rgba(96,68,18,0.45)" stroke-width="1"/>
					<rect x="12" y="8" width="12" height="10" rx="2" stroke="rgba(96,68,18,0.45)" stroke-width="1"/>
				</svg>
			</div>
			<span class="vcard-tier-pill <?php echo $tier_class; ?>"><?php echo htmlspecialchars($tier_name); ?></span>
		</div>
	</div>
	<div class="vcard-body">
		<div class="vcard-member">
			<?php if ($me_row["avatar_path"] != "") { ?>
				<img class="vcard-avatar" src="<?php echo htmlspecialchars($me_row["avatar_path"]); ?>" alt="Your profile photo">
			<?php } else { ?>
				<span class="vcard-avatar vcard-avatar-initial"><?php echo strtoupper(substr($me_row["name"], 0, 1)); ?></span>
			<?php } ?>
			<div class="vcard-identity">
				<div class="vcard-name"><?php echo htmlspecialchars($me_row["name"]); ?></div>
				<div class="vcard-email"><?php echo htmlspecialchars($me_row["email"]); ?> · @<?php echo htmlspecialchars($me_row["username"]); ?></div>
			</div>
		</div>
		<div class="vcard-meta">
			<div class="vcard-meta-item">
				<small>Member ID</small>
				<div class="vcard-meta-id"><?php echo $member_code; ?></div>
			</div>
			<div class="vcard-meta-item">
				<small>Member Since</small>
				<div class="vcard-meta-since"><?php echo $member_year; ?></div>
			</div>
		</div>
	</div>
	<div class="vcard-foot">
		<div class="vcard-progress-top">
			<span class="vcard-progress-label"><?php echo htmlspecialchars($tier_progress_label); ?></span>
			<span class="vcard-progress-pts"><?php echo $stat_points; ?> / <?php echo $tier_target; ?> pts</span>
		</div>
		<div class="vcard-progress-track"><i style="width:<?php echo $tier_pct; ?>%;"></i></div>
		<div class="vcard-progress-note"><?php if ($next_tier == "Max Tier") echo "Top tier unlocked &mdash; enjoy full perks"; else echo $tier_left . " points away from " . $next_tier . " Member perks"; ?></div>
	</div>
</div>

<div class="account-stats-grid">
	<a class="account-stat-card" href="orders.php">
		<div class="account-stat-top">
			<span class="account-stat-label">Orders</span>
			<span class="account-stat-icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M5 7h14l1 12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2L5 7z"></path><path d="M5 7l2-3h10l2 3"></path></svg>
			</span>
		</div>
		<span class="account-stat-value"><?php echo $stat_orders; ?></span>
	</a>
	<a class="account-stat-card" href="wallet.php">
		<div class="account-stat-top">
			<span class="account-stat-label">Wallet Balance</span>
			<span class="account-stat-icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7H5a2 2 0 0 1 0-4h13v4"></path><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1V8a1 1 0 0 0-1-1H5"></path><path d="M16 14h2"></path></svg>
			</span>
		</div>
		<span class="account-stat-value"><?php echo money($stat_wallet); ?></span>
	</a>
	<a class="account-stat-card" href="rewards.php">
		<div class="account-stat-top">
			<span class="account-stat-label">Loyalty Points</span>
			<span class="account-stat-icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
			</span>
		</div>
		<span class="account-stat-value"><?php echo $stat_points; ?> pts</span>
	</a>
	<a class="account-stat-card" href="vouchers.php?tab=usable">
		<div class="account-stat-top">
			<span class="account-stat-label">Usable Vouchers</span>
			<span class="account-stat-icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><circle cx="7" cy="7" r="1.2"></circle></svg>
			</span>
		</div>
		<span class="account-stat-value"><?php echo $stat_vouchers; ?></span>
	</a>
</div>

<div class="account-card">
	<div class="account-form-grid">
		<form method="post" class="account-form" enctype="multipart/form-data">
			<h3>Change Photo</h3>
			<div class="field"><label for="avatar">Profile Photo</label><input type="file" name="avatar" id="avatar" accept="image/*"></div>
			<button type="submit" name="photobtn" class="btn">Upload Photo</button>
		</form>
		<form method="post" class="account-form">
			<h3>Edit Profile</h3>
			<div class="field"><label for="name">Full Name</label><input type="text" name="name" id="name" maxlength="150" value="<?php echo htmlspecialchars($me_row["name"]); ?>"></div>
			<div class="field"><label for="phone">Phone Number</label><input type="text" name="phone" id="phone" maxlength="30" placeholder="012-345 6789" value="<?php echo htmlspecialchars($me_row["phone"]); ?>"></div>
			<div class="field">
				<label for="birthday">Birthday Date</label>
				<input type="date" name="birthday" id="birthday" max="<?php echo date("Y-m-d"); ?>" value="<?php if ($me_row["birthday"] != null) echo htmlspecialchars($me_row["birthday"]); ?>">
				<span class="field-hint">Get an automatic 20% Birthday Coupon on your birthday!</span>
			</div>
			<button type="submit" name="namebtn" class="btn">Save Profile</button>
		</form>
	</div>
</div>

<div class="account-card">
	<div class="account-form-grid">
		<form method="post" class="account-form">
			<h3>Change Password</h3>
			<div class="field">
				<label for="current_password">Current Password</label>
				<div class="password-box">
					<input type="password" name="current_password" id="current_password">
					<button type="button" class="password-eye" onclick="showPassword('current_password')">👁</button>
				</div>
			</div>
			<div class="field">
				<label for="new_password">New Password</label>
				<div class="password-box">
					<input type="password" name="new_password" id="new_password" oninput="checkPassword(this.value)">
					<button type="button" class="password-eye" onclick="showPassword('new_password')">👁</button>
				</div>
				<?php include("password_rules.php"); ?>
			</div>
			<div class="field">
				<label for="new_password2">Confirm New Password</label>
				<div class="password-box">
					<input type="password" name="new_password2" id="new_password2">
					<button type="button" class="password-eye" onclick="showPassword('new_password2')">👁</button>
				</div>
			</div>
			<button type="submit" name="passwordbtn" class="btn">Update Password</button>
		</form>
		<form method="post" class="account-form">
			<h3>Security Question</h3>
			<p class="account-form-hint">Used to verify your identity if you forget your password.</p>
			<div class="field">
				<label for="secret_question">Question</label>
				<select name="secret_question" id="secret_question">
					<?php foreach (secret_questions() as $q) { ?>
						<option value="<?php echo htmlspecialchars($q); ?>" <?php if ($me_row["secret_question"] == $q) echo "selected"; ?>><?php echo htmlspecialchars($q); ?></option>
					<?php } ?>
				</select>
			</div>
			<div class="field">
				<label for="secret_answer">New Answer</label>
				<input type="text" name="secret_answer" id="secret_answer" placeholder="Type a new answer to update" maxlength="100">
			</div>
			<div class="field">
				<label for="current_password_secret">Current Password (to confirm)</label>
				<div class="password-box">
					<input type="password" name="current_password_secret" id="current_password_secret" placeholder="Enter your current password">
					<button type="button" class="password-eye" onclick="showPassword('current_password_secret')">👁</button>
				</div>
			</div>
			<button type="submit" name="secretbtn" class="btn">Save Security Question</button>
		</form>
	</div>
</div>

<div class="account-card">
	<form method="post" class="account-form">
		<h3>Newsletter</h3>
		<p class="account-form-hint">
			<?php
			if ($subscribed)
				echo "You are subscribed - our deals and recipe ideas go to your email.";
			else
				echo "You are not subscribed. Get our deals and recipe ideas by email.";
			?>
		</p>
		<button type="submit" name="newsletterbtn" class="<?php if ($subscribed) echo "btn btn-outline"; else echo "btn"; ?>"><?php if ($subscribed) echo "Unsubscribe"; else echo "Subscribe"; ?></button>
	</form>
</div>

</div></div></section>

<?php include("footer.php"); ?>
