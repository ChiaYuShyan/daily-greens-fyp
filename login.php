<?php
include("dataconnection.php");
include("functions.php");

$back = "index.php";
if (isset($_GET["back"]) && preg_match("/^[a-z_]+\.php(\?|$)/", $_GET["back"]))
	$back = $_GET["back"];

$error = "";

if (isset($_POST["loginbtn"]))
{
	$identifier = trim($_POST["identifier"]);
	$password = $_POST["password"];
	$captcha = isset($_POST["captcha"]) ? trim($_POST["captcha"]) : "";

	if (!isset($_SESSION["captcha_answer"]) || $captcha != $_SESSION["captcha_answer"])
	{
		$error = "The answer to the math question is wrong.";
	}
	else if ($identifier == "" || $password == "")
	{
		$error = "Enter your email or username and your password.";
	}
	else
	{
		$sql = "SELECT * FROM customers WHERE email = ? OR username = ?";
		$stmt = mysqli_prepare($con, $sql);
		mysqli_stmt_bind_param($stmt, "ss", $identifier, $identifier);
		mysqli_stmt_execute($stmt);
		$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
		mysqli_stmt_close($stmt);

		if ($row && password_verify($password, $row["password_hash"]))
		{
			if ($row["is_active"] == 0)
			{
				$error = "Your account has been deactivated. Please contact Daily Greens support.";
			}
			else
			{
				session_regenerate_id(true);
				$_SESSION["customer_id"] = $row["id"];
				$bday_code = check_birthday_voucher($con, $row["id"]);
				if ($bday_code != "")
					toast("Happy Birthday! Your 20% voucher (" . $bday_code . ") is ready in My Vouchers.");
				header("Location: " . $back);
				exit();
			}
		}
		else
		{
			$error = "Incorrect email/username or password.";
		}
	}
}

$number1 = rand(1, 9);
$number2 = rand(1, 9);
$_SESSION["captcha_answer"] = $number1 + $number2;

$title = "Login";
include("header.php");
?>

<div class="form-wrap">
	<h1>Welcome Back</h1>
	<p class="subtitle">Log in to your Daily Greens account.</p>

	<?php if (isset($_GET["registered"])) { ?><div class="success-banner">🎉 Registration successful! Please log in below.</div><?php } ?>
	<?php if (isset($_GET["reset"])) { ?><div class="success-banner">Password reset. Please log in with your new password.</div><?php } ?>
	<?php if ($error != "") { ?><p class="error-banner"><?php echo $error; ?></p><?php } ?>

	<form method="post">
		<div class="field">
			<label for="identifier">Email or Username</label>
			<input type="text" name="identifier" id="identifier" placeholder="you@example.com or your username" value="<?php if (isset($_POST["identifier"])) echo htmlspecialchars($_POST["identifier"]); ?>">
		</div>
		<div class="field">
			<label for="password">Password</label>
			<div class="password-box">
				<input type="password" name="password" id="password" placeholder="Your password">
				<button type="button" class="password-eye" onclick="showPassword('password')">👁</button>
			</div>
		</div>
		<div class="field">
			<label for="captcha">What is <?php echo $number1; ?> + <?php echo $number2; ?>?</label>
			<input type="text" name="captcha" id="captcha" maxlength="2" placeholder="Your answer">
		</div>
		<button type="submit" name="loginbtn" class="btn btn-block">Log In</button>
	</form>
	<p class="form-note"><a href="forgot.php">Forgot Password?</a></p>
	<p class="form-note">New here? <a href="register.php">Create Account</a></p>
</div>

<?php include("footer.php"); ?>
