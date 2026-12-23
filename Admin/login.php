<?php
include("../dataconnection.php");

$error = "";

if (isset($_POST["loginbtn"]))
{
	$username = trim($_POST["username"]);
	$password = $_POST["password"];
	$captcha = isset($_POST["captcha"]) ? trim($_POST["captcha"]) : "";

	$sql = "SELECT * FROM admins WHERE username = ?";
	$stmt = mysqli_prepare($con, $sql);
	mysqli_stmt_bind_param($stmt, "s", $username);
	mysqli_stmt_execute($stmt);
	$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
	mysqli_stmt_close($stmt);

	if (!isset($_SESSION["admin_captcha_answer"]) || $captcha != $_SESSION["admin_captcha_answer"])
	{
		$error = "The answer to the math question is wrong.";
	}
	else if ($username == "" || $password == "")
	{
		$error = "Enter your username and password.";
	}
	else if ($row && password_verify($password, $row["password_hash"]))
	{
		session_regenerate_id(true);
		$_SESSION["admin_username"] = $row["username"];
		header("Location: dashboard.php");
		exit();
	}
	else
	{
		$error = "Wrong username or password.";
	}
}

$number1 = rand(1, 9);
$number2 = rand(1, 9);
$_SESSION["admin_captcha_answer"] = $number1 + $number2;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=1280">
<title>Admin Login | Daily Greens</title>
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
		<h1>Admin Login</h1>
		<p class="subtitle">Daily Greens staff only.</p>
		<?php if (isset($_GET["reset"])) { ?><p class="success-banner">Your password has been changed. Please log in.</p><?php } ?>
		<?php if ($error != "") { ?><p class="error-banner"><?php echo $error; ?></p><?php } ?>
		<form method="post">
			<div class="field"><label for="username">Username</label><input type="text" name="username" id="username" placeholder="Your admin username" value="<?php if (isset($_POST["username"])) echo htmlspecialchars($_POST["username"]); ?>"></div>
			<div class="field">
				<label for="password">Password</label>
				<div class="password-box">
					<input type="password" name="password" id="password" placeholder="Your password">
					<button type="button" class="password-eye" onclick="showPassword('password')">👁</button>
				</div>
			</div>
			<div class="field"><label for="captcha">What is <?php echo $number1; ?> + <?php echo $number2; ?>?</label><input type="text" name="captcha" id="captcha" maxlength="2" placeholder="Your answer"></div>
			<button type="submit" name="loginbtn" class="btn btn-block">Log In</button>
		</form>
		<p class="form-note"><a href="forgot.php">Forgot Password?</a></p>
		<p class="form-note"><a href="../index.php">&larr; Back to the shop</a></p>
	</div>
</div>

<script src="../account.js"></script>
</body>
</html>
