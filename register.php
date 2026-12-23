<?php
include("dataconnection.php");
include("functions.php");

$error = "";

if (isset($_POST["newsletterbtn"]))
{
	if ($_POST["newsletterbtn"] == "Yes, subscribe me" && isset($_SESSION["new_email"]))
	{
		$sql = "INSERT IGNORE INTO newsletter_subscribers (email) VALUES (?)";
		$stmt = mysqli_prepare($con, $sql);
		mysqli_stmt_bind_param($stmt, "s", $_SESSION["new_email"]);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
	}
	unset($_SESSION["new_email"]);
	header("Location: login.php?registered=1");
	exit();
}

if (isset($_POST["registerbtn"]))
{
	$name = trim($_POST["name"]);
	$username = trim($_POST["username"]);
	$email = trim($_POST["email"]);
	$phone = isset($_POST["phone"]) ? trim($_POST["phone"]) : "";
	$birthday = isset($_POST["birthday"]) ? trim($_POST["birthday"]) : "";
	$secret_question = isset($_POST["secret_question"]) ? trim($_POST["secret_question"]) : "";
	$secret_answer = isset($_POST["secret_answer"]) ? trim($_POST["secret_answer"]) : "";
	$password = $_POST["password"];
	$password2 = $_POST["password2"];

	if ($name == "" || $username == "" || $email == "" || $phone == "" || $secret_question == "" || $secret_answer == "" || $password == "")
		$error = "Please fill in all required fields (including phone number and security question).";
	else if (strlen($name) > 150)
		$error = "Name max 150 characters.";
	else if (!name_ok($name))
		$error = "Name can only have letters, spaces and . ' / -";
	else if (!preg_match("/^[A-Za-z0-9_]{3,20}$/", $username))
		$error = "Username must be 3-20 letters, numbers or underscores.";
	else if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL))
		$error = "Please enter a valid email address.";
	else if (!phone_ok($phone))
		$error = "Please enter a valid Malaysian phone number, e.g. 012-345 6789.";
	else if ($birthday != "" && !birthday_ok($birthday))
		$error = "Please enter a valid birthday date.";
	else if (!in_array($secret_question, secret_questions()) || strlen($secret_answer) < 2 || strlen($secret_answer) > 100)
		$error = "Please choose a security question and enter an answer (2-100 characters).";
	else if (!password_ok($password))
		$error = "Password must be at least 8 characters and include an uppercase letter, a lowercase letter, a number and a symbol.";
	else if ($password != $password2)
		$error = "The two passwords are not the same.";
	else
	{
		$sql = "SELECT * FROM customers WHERE email = ? OR username = ?";
		$stmt = mysqli_prepare($con, $sql);
		mysqli_stmt_bind_param($stmt, "ss", $email, $username);
		mysqli_stmt_execute($stmt);
		$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
		mysqli_stmt_close($stmt);

		if ($row && strtolower($row["email"]) == strtolower($email))
			$error = "This email is already registered. Try logging in instead.";
		else if ($row)
			$error = "That username is already taken. Pick another.";
	}

	if ($error == "")
	{
		$hash = password_hash($password, PASSWORD_DEFAULT);
		$secret_hash = password_hash(strtolower($secret_answer), PASSWORD_DEFAULT);
		$bday_save = null;
		if ($birthday != "")
			$bday_save = $birthday;
		$sql = "INSERT INTO customers (name, username, email, phone, birthday, secret_question, secret_answer_hash, password_hash, notif_seen_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
		$stmt = mysqli_prepare($con, $sql);
		mysqli_stmt_bind_param($stmt, "ssssssss", $name, $username, $email, $phone, $bday_save, $secret_question, $secret_hash, $hash);
		mysqli_stmt_execute($stmt);
		$new_id = mysqli_insert_id($con);
		mysqli_stmt_close($stmt);

		$code = "WELCOME" . $new_id;
		mysqli_query($con, "INSERT INTO vouchers (code, description, discount_percent, max_discount, customer_id, usage_limit)
		                    VALUES ('$code', '15% off your first order (up to RM20)', 15, 20, $new_id, 1)");

		$bday_voucher = check_birthday_voucher($con, $new_id);

		$_SESSION["new_email"] = $email;
		$registered = true;
	}
}

$title = "Create Account";
include("header.php");
?>

<div class="form-wrap">
	<?php if (isset($registered)) { ?>

		<h1>Welcome to Daily Greens!</h1>
		<p class="subtitle">Your account is ready. Your 15% welcome voucher is <strong>WELCOME<?php echo $new_id; ?></strong>.</p>
		<?php if ($bday_voucher != "") { ?>
			<p class="success-banner">Happy Birthday! Your 20% Birthday Coupon <strong><?php echo $bday_voucher; ?></strong> is also ready in My Vouchers.</p>
		<?php } ?>
		<form method="post" class="newsletter-ask">
			<p>Would you like our deals and recipe ideas by email?</p>
			<input type="submit" name="newsletterbtn" class="btn btn-block" value="Yes, subscribe me">
			<input type="submit" name="newsletterbtn" class="btn btn-outline btn-block" value="No thanks">
		</form>

	<?php } else { ?>

		<h1>Create Account</h1>
		<p class="subtitle">Join Daily Greens and get 15% off your first order.</p>
		<?php if ($error != "") { ?><p class="error-banner"><?php echo $error; ?></p><?php } ?>

		<form method="post">
			<div class="field">
				<label for="name">Full Name</label>
				<input type="text" name="name" id="name" placeholder="Your full name" maxlength="150" value="<?php if (isset($_POST["name"])) echo htmlspecialchars($_POST["name"]); ?>">
			</div>
			<div class="field">
				<label for="username">Username</label>
				<input type="text" name="username" id="username" placeholder="e.g. james_lee" maxlength="20" value="<?php if (isset($_POST["username"])) echo htmlspecialchars($_POST["username"]); ?>">
				<span class="field-hint">3-20 letters, numbers or _ (no spaces). You can log in with it.</span>
			</div>
			<div class="field">
				<label for="email">Email</label>
				<input type="email" name="email" id="email" placeholder="you@example.com" value="<?php if (isset($_POST["email"])) echo htmlspecialchars($_POST["email"]); ?>">
			</div>
			<div class="field">
				<label for="phone">Phone Number</label>
				<input type="text" name="phone" id="phone" placeholder="012-345 6789" maxlength="30" value="<?php if (isset($_POST["phone"])) echo htmlspecialchars($_POST["phone"]); ?>">
			</div>
			<div class="field">
				<label for="birthday">Birthday Date (Optional)</label>
				<input type="date" name="birthday" id="birthday" max="<?php echo date("Y-m-d"); ?>" value="<?php if (isset($_POST["birthday"])) echo htmlspecialchars($_POST["birthday"]); ?>">
				<span class="field-hint">Add your birthday to receive an automatic 20% Birthday Coupon every year!</span>
			</div>
			<div class="field">
				<label for="secret_question">Security Question (for Forgot Password)</label>
				<select name="secret_question" id="secret_question">
					<option value="">-- Choose a security question --</option>
					<?php foreach (secret_questions() as $q) { ?>
						<option value="<?php echo htmlspecialchars($q); ?>" <?php if (isset($_POST["secret_question"]) && $_POST["secret_question"] == $q) echo "selected"; ?>><?php echo htmlspecialchars($q); ?></option>
					<?php } ?>
				</select>
			</div>
			<div class="field">
				<label for="secret_answer">Security Answer</label>
				<input type="text" name="secret_answer" id="secret_answer" placeholder="Your answer (case-insensitive)" maxlength="100" value="<?php if (isset($_POST["secret_answer"])) echo htmlspecialchars($_POST["secret_answer"]); ?>">
			</div>
			<div class="field">
				<label for="password">Password</label>
				<div class="password-box">
					<input type="password" name="password" id="password" placeholder="Create a password" oninput="checkPassword(this.value)">
					<button type="button" class="password-eye" onclick="showPassword('password')">👁</button>
				</div>
				<?php include("password_rules.php"); ?>
			</div>
			<div class="field">
				<label for="password2">Confirm Password</label>
				<div class="password-box">
					<input type="password" name="password2" id="password2" placeholder="Re-enter password">
					<button type="button" class="password-eye" onclick="showPassword('password2')">👁</button>
				</div>
			</div>
			<button type="submit" name="registerbtn" class="btn btn-block">Create Account</button>
		</form>
		<p class="form-note">Already have an account? <a href="login.php">Log In</a></p>

	<?php } ?>
</div>

<?php include("footer.php"); ?>
