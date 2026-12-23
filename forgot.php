<?php
include("dataconnection.php");
include("functions.php");

$error = "";
$info = "";

if (isset($_POST["restartbtn"]))
{
	unset($_SESSION["reset_email"]);
	unset($_SESSION["reset_pending_email"]);
	unset($_SESSION["reset_question"]);
	unset($_SESSION["secret_tries"]);
}

function issue_reset_code($con, $email)
{
	$code = rand(100000, 999999);

	$stmt = mysqli_prepare($con, "DELETE FROM password_reset_codes WHERE email = ?");
	mysqli_stmt_bind_param($stmt, "s", $email);
	mysqli_stmt_execute($stmt);
	mysqli_stmt_close($stmt);

	$stmt = mysqli_prepare($con, "INSERT INTO password_reset_codes (email, code, expires_at) VALUES (?, ?, NOW() + INTERVAL 15 MINUTE)");
	mysqli_stmt_bind_param($stmt, "ss", $email, $code);
	mysqli_stmt_execute($stmt);
	mysqli_stmt_close($stmt);

	$_SESSION["reset_email"] = $email;
	unset($_SESSION["reset_pending_email"]);
	unset($_SESSION["reset_question"]);
	return "Demo: your verification code is " . $code . " (valid for 15 minutes).";
}

if (isset($_POST["sendbtn"]))
{
	$email = trim($_POST["email"]);

	$sql = "SELECT id, is_active, secret_question, secret_answer_hash FROM customers WHERE email = ?";
	$stmt = mysqli_prepare($con, $sql);
	mysqli_stmt_bind_param($stmt, "s", $email);
	mysqli_stmt_execute($stmt);
	$cust = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
	mysqli_stmt_close($stmt);

	if (!filter_var($email, FILTER_VALIDATE_EMAIL))
	{
		$error = "Please enter a valid email address.";
	}
	else if (!$cust)
	{
		$error = "No account uses that email.";
	}
	else if ($cust["is_active"] == 0)
	{
		$error = "Your account has been deactivated. Please contact Daily Greens support.";
	}
	else if ($cust["secret_question"] != "" && $cust["secret_answer_hash"] != "")
	{
		$_SESSION["reset_pending_email"] = $email;
		$_SESSION["reset_question"] = $cust["secret_question"];
		$_SESSION["secret_tries"] = 0;
	}
	else
	{
		$info = issue_reset_code($con, $email);
	}
}

if (isset($_POST["verifysecretbtn"]) && isset($_SESSION["reset_pending_email"]))
{
	$email = $_SESSION["reset_pending_email"];
	$answer = strtolower(trim($_POST["secret_answer"]));

	$stmt = mysqli_prepare($con, "SELECT secret_answer_hash FROM customers WHERE email = ?");
	mysqli_stmt_bind_param($stmt, "s", $email);
	mysqli_stmt_execute($stmt);
	$cust = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
	mysqli_stmt_close($stmt);

	if ($answer == "")
	{
		$error = "Please enter your answer to the security question.";
	}
	else if (!$cust || !password_verify($answer, $cust["secret_answer_hash"]))
	{
		$tries = isset($_SESSION["secret_tries"]) ? $_SESSION["secret_tries"] + 1 : 1;
		$_SESSION["secret_tries"] = $tries;
		if ($tries >= 5)
		{
			unset($_SESSION["reset_pending_email"]);
			unset($_SESSION["reset_question"]);
			unset($_SESSION["secret_tries"]);
			$error = "Too many wrong security answers. Please start again.";
		}
		else
		{
			$left = 5 - $tries;
			$error = "That security answer is incorrect. " . $left . " tries left.";
		}
	}
	else
	{
		unset($_SESSION["secret_tries"]);
		$info = issue_reset_code($con, $email);
	}
}

if (isset($_POST["resetbtn"]) && isset($_SESSION["reset_email"]))
{
	$email = $_SESSION["reset_email"];
	$code = trim($_POST["code"]);
	$password = $_POST["password"];

	$stmt = mysqli_prepare($con, "SELECT * FROM password_reset_codes WHERE email = ? AND expires_at > NOW() ORDER BY id DESC");
	mysqli_stmt_bind_param($stmt, "s", $email);
	mysqli_stmt_execute($stmt);
	$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
	mysqli_stmt_close($stmt);

	if (!preg_match("/^[0-9]{6}$/", $code))
		$error = "The code must be 6 numbers.";
	else if (!password_ok($password))
		$error = "Password must be at least 8 characters and include an uppercase letter, a lowercase letter, a number and a symbol.";
	else if ($password != $_POST["password2"])
		$error = "The two passwords are not the same.";
	else if (!$row)
		$error = "That code has expired. Request a new one.";
	else if ($row["attempts"] >= 5)
		$error = "Too many wrong tries. Request a new code.";
	else if ($row["code"] != $code)
	{
		mysqli_query($con, "UPDATE password_reset_codes SET attempts = attempts + 1 WHERE id = " . $row["id"]);
		$left = 4 - $row["attempts"];
		if ($left <= 0)
			$error = "Too many wrong tries. Request a new code.";
		else
			$error = "That code is wrong. " . $left . " tries left.";
	}
	else
	{
		$hash = password_hash($password, PASSWORD_DEFAULT);
		$stmt = mysqli_prepare($con, "UPDATE customers SET password_hash = ? WHERE email = ?");
		mysqli_stmt_bind_param($stmt, "ss", $hash, $email);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);

		$stmt = mysqli_prepare($con, "DELETE FROM password_reset_codes WHERE email = ?");
		mysqli_stmt_bind_param($stmt, "s", $email);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);

		$stmt = mysqli_prepare($con, "SELECT id FROM customers WHERE email = ?");
		mysqli_stmt_bind_param($stmt, "s", $email);
		mysqli_stmt_execute($stmt);
		$customer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
		mysqli_stmt_close($stmt);
		notify($con, $customer["id"], "Password changed", "Your account password was reset after security question and code verification. If this wasn't you, contact us right away.");

		unset($_SESSION["reset_email"]);
		header("Location: login.php?reset=1");
		exit();
	}
}

$title = "Forgot Password";
include("header.php");
?>

<div class="form-wrap">
	<h1>Forgot Password</h1>
	<p class="subtitle">Verify your email and security question to reset your password.</p>
	<?php if ($error != "") { ?><p class="error-banner"><?php echo $error; ?></p><?php } ?>
	<?php if ($info != "") { ?><p class="success-banner"><?php echo $info; ?></p><?php } ?>

	<?php if (isset($_SESSION["reset_email"])) { ?>
		<p class="form-note">Code sent to <strong><?php echo htmlspecialchars($_SESSION["reset_email"]); ?></strong></p>
		<form method="post">
			<div class="field"><label for="code">Verification Code</label><input type="text" name="code" id="code" placeholder="6-digit code" maxlength="6" value="<?php if (isset($_POST["code"])) echo htmlspecialchars($_POST["code"]); ?>"></div>
			<div class="field">
				<label for="password">New Password</label>
				<div class="password-box">
					<input type="password" name="password" id="password" placeholder="Create a new password" oninput="checkPassword(this.value)">
					<button type="button" class="password-eye" onclick="showPassword('password')">👁</button>
				</div>
				<?php include("password_rules.php"); ?>
			</div>
			<div class="field">
				<label for="password2">Confirm New Password</label>
				<div class="password-box">
					<input type="password" name="password2" id="password2" placeholder="Re-enter new password">
					<button type="button" class="password-eye" onclick="showPassword('password2')">👁</button>
				</div>
			</div>
			<button type="submit" name="resetbtn" class="btn btn-block">Reset Password</button>
		</form>
		<form method="post"><button type="submit" name="restartbtn" class="link-btn">Use another email / get a new code</button></form>

	<?php } else if (isset($_SESSION["reset_pending_email"])) { ?>
		<p class="form-note">Account: <strong><?php echo htmlspecialchars($_SESSION["reset_pending_email"]); ?></strong></p>
		<form method="post">
			<div class="field">
				<label for="secret_answer"><?php echo htmlspecialchars($_SESSION["reset_question"]); ?></label>
				<input type="text" name="secret_answer" id="secret_answer" placeholder="Your security answer">
			</div>
			<button type="submit" name="verifysecretbtn" class="btn btn-block">Verify Answer</button>
		</form>
		<form method="post"><button type="submit" name="restartbtn" class="link-btn">Use another email</button></form>

	<?php } else { ?>
		<form method="post">
			<div class="field"><label for="email">Email</label><input type="email" name="email" id="email" placeholder="you@example.com"></div>
			<button type="submit" name="sendbtn" class="btn btn-block">Continue</button>
		</form>
	<?php } ?>

	<p class="form-note"><a href="login.php">Back to Log In</a></p>
</div>

<?php include("footer.php"); ?>
