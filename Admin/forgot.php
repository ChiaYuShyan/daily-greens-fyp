<?php
include("../dataconnection.php");
include("../functions.php");

$error = "";
$info = "";

if (isset($_POST["restartbtn"]))
	unset($_SESSION["admin_reset_email"]);

if (isset($_POST["sendbtn"]))
{
	$email = trim($_POST["email"]);

	$stmt = mysqli_prepare($con, "SELECT id FROM admins WHERE email = ?");
	mysqli_stmt_bind_param($stmt, "s", $email);
	mysqli_stmt_execute($stmt);
	$found = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
	mysqli_stmt_close($stmt);

	if (!filter_var($email, FILTER_VALIDATE_EMAIL))
	{
		$error = "Please enter a valid email address.";
	}
	else if (!$found)
	{
		$error = "No admin uses that email.";
	}
	else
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

		$_SESSION["admin_reset_email"] = $email;
		$info = "Demo: your verification code is " . $code . " (valid for 15 minutes).";
	}
}

if (isset($_POST["resetbtn"]) && isset($_SESSION["admin_reset_email"]))
{
	$email = $_SESSION["admin_reset_email"];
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
		$stmt = mysqli_prepare($con, "UPDATE admins SET password_hash = ? WHERE email = ?");
		mysqli_stmt_bind_param($stmt, "ss", $hash, $email);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);

		$stmt = mysqli_prepare($con, "DELETE FROM password_reset_codes WHERE email = ?");
		mysqli_stmt_bind_param($stmt, "s", $email);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);

		$stmt = mysqli_prepare($con, "SELECT username FROM admins WHERE email = ?");
		mysqli_stmt_bind_param($stmt, "s", $email);
		mysqli_stmt_execute($stmt);
		$admin = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
		mysqli_stmt_close($stmt);

		$stmt = mysqli_prepare($con, "INSERT INTO admin_logs (admin_username, action, details) VALUES (?, 'Reset password', 'Used Forgot Password')");
		mysqli_stmt_bind_param($stmt, "s", $admin["username"]);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);

		unset($_SESSION["admin_reset_email"]);
		header("Location: login.php?reset=1");
		exit();
	}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=1280">
<title>Admin Forgot Password | Daily Greens</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../style.css">
<link rel="stylesheet" href="../account.css">
<link rel="stylesheet" href="admin.css">
<link rel="icon" type="image/png" href="../Index_image/Icon/Logo.png">
</head>
<body class="admin-page">

<div class="admin-login-wrap">
	<div class="form-wrap">
		<img class="admin-login-logo" src="../Index_image/Icon/Logo.png" alt="Daily Greens">
		<h1>Forgot Password</h1>
		<p class="subtitle">Enter your admin email to get a verification code.</p>
		<?php if ($error != "") { ?><p class="error-banner"><?php echo $error; ?></p><?php } ?>
		<?php if ($info != "") { ?><p class="success-banner"><?php echo $info; ?></p><?php } ?>

		<?php if (!isset($_SESSION["admin_reset_email"])) { ?>
			<form method="post">
				<div class="field"><label for="email">Email</label><input type="email" name="email" id="email" maxlength="150"></div>
				<button type="submit" name="sendbtn" class="btn btn-block">Send Verification Code</button>
			</form>
		<?php } else { ?>
			<p class="form-note">Code sent to <strong><?php echo htmlspecialchars($_SESSION["admin_reset_email"]); ?></strong></p>
			<form method="post">
				<div class="field"><label for="code">Verification Code</label><input type="text" name="code" id="code" placeholder="6-digit code" maxlength="6" value="<?php if (isset($_POST["code"])) echo htmlspecialchars($_POST["code"]); ?>"></div>
				<div class="field">
					<label for="password">New Password</label>
					<div class="password-box">
						<input type="password" name="password" id="password" oninput="checkPassword(this.value)">
						<button type="button" class="password-eye" onclick="showPassword('password')">&#128065;</button>
					</div>
					<?php include("../password_rules.php"); ?>
				</div>
				<div class="field">
					<label for="password2">Confirm New Password</label>
					<div class="password-box">
						<input type="password" name="password2" id="password2">
						<button type="button" class="password-eye" onclick="showPassword('password2')">&#128065;</button>
					</div>
				</div>
				<button type="submit" name="resetbtn" class="btn btn-block">Reset Password</button>
			</form>
			<form method="post"><button type="submit" name="restartbtn" class="link-btn">Use another email / get a new code</button></form>
		<?php } ?>

		<p class="form-note"><a href="login.php">Back to Log In</a></p>
	</div>
</div>

<script src="../account.js"></script>
</body>
</html>
