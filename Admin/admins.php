<?php
include("check.php");

$error = "";
$stmt = mysqli_prepare($con, "SELECT * FROM admins WHERE username = ?");
mysqli_stmt_bind_param($stmt, "s", $admin_username);
mysqli_stmt_execute($stmt);
$me = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if ($me["is_super"] == 0)
{
	if (isset($_POST["addbtn"]) || isset($_GET["delete"]))
	{
		admin_message("Only the Superadmin can add or delete admins.");
		header("Location: admins.php");
		exit();
	}
}

if (isset($_POST["passwordbtn"]))
{
	if (!password_verify($_POST["current_password"], $me["password_hash"]))
		$error = "Your current password is wrong.";
	else if (!password_ok($_POST["new_password"]))
		$error = "The new password must be at least 8 characters and include an uppercase letter, a lowercase letter, a number and a symbol.";
	else if ($_POST["new_password"] != $_POST["new_password2"])
		$error = "The two new passwords are not the same.";
	else
	{
		$hash = password_hash($_POST["new_password"], PASSWORD_DEFAULT);
		$stmt = mysqli_prepare($con, "UPDATE admins SET password_hash = ? WHERE id = ?");
		mysqli_stmt_bind_param($stmt, "si", $hash, $me["id"]);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
		log_admin($con, "Change password", "Admin " . $admin_username . " changed their password");
		admin_message("Your password has been changed.");
		header("Location: admins.php");
		exit();
	}
}

if (isset($_POST["addbtn"]))
{
	$username = trim($_POST["username"]);
	$email = trim($_POST["email"]);
	$password = $_POST["password"];

	$stmt = mysqli_prepare($con, "SELECT id FROM admins WHERE username = ?");
	mysqli_stmt_bind_param($stmt, "s", $username);
	mysqli_stmt_execute($stmt);
	$taken = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
	mysqli_stmt_close($stmt);

	$stmt = mysqli_prepare($con, "SELECT id FROM admins WHERE email = ?");
	mysqli_stmt_bind_param($stmt, "s", $email);
	mysqli_stmt_execute($stmt);
	$email_taken = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
	mysqli_stmt_close($stmt);

	if (!password_verify($_POST["my_password"], $me["password_hash"]))
		$error = "Your own password is wrong.";
	else if (!preg_match("/^[A-Za-z0-9_]{3,50}$/", $username))
		$error = "Username must be 3-50 letters, numbers or underscores.";
	else if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL))
		$error = "Please enter a valid email address.";
	else if ($email_taken)
		$error = "That email is already used by another admin.";
	else if ($taken)
		$error = "That username is already taken.";
	else if (!password_ok($password))
		$error = "Password must be at least 8 characters and include an uppercase letter, a lowercase letter, a number and a symbol.";
	else
	{
		$hash = password_hash($password, PASSWORD_DEFAULT);
		$stmt = mysqli_prepare($con, "INSERT INTO admins (username, email, password_hash) VALUES (?, ?, ?)");
		mysqli_stmt_bind_param($stmt, "sss", $username, $email, $hash);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
		log_admin($con, "Add admin", "New admin account: " . $username);
		admin_message("Admin " . $username . " added.");
		header("Location: admins.php");
		exit();
	}
}

if (isset($_GET["delete"]))
{
	$id = (int)$_GET["delete"];
	$a = mysqli_fetch_assoc(mysqli_query($con, "SELECT username FROM admins WHERE id = $id"));
	if ($id == $me["id"])
	{
		admin_message("You can't delete your own account.");
	}
	else if ($a)
	{
		mysqli_query($con, "DELETE FROM admins WHERE id = $id");
		log_admin($con, "Delete admin", "Admin account: " . $a["username"]);
		admin_message("Admin " . $a["username"] . " deleted.");
	}
	header("Location: admins.php");
	exit();
}

$admins = mysqli_query($con, "SELECT * FROM admins ORDER BY id");

$page_title = "Admins";
$admin_page = "admins";
include("header.php");
?>

<div class="admin-topbar">
	<div>
		<h1>Admins</h1>
		<?php if ($me["is_super"] == 1) { ?>
			<p>The staff accounts that can log in to this panel.</p>
		<?php } else { ?>
			<p>Only the Superadmin can add or delete admins. You can change your own password here.</p>
		<?php } ?>
	</div>
</div>

<?php if ($error != "") { ?><p class="error-banner"><?php echo $error; ?></p><?php } ?>

<?php if ($me["is_super"] == 1) { ?>
<div class="admin-card">
	<h2>Admin Accounts</h2>
	<table class="admin-table">
		<tr><th>Username</th><th>Email</th><th>Role</th><th>Created</th><th class="admin-actions-cell"></th></tr>
		<?php while ($a = mysqli_fetch_assoc($admins)) { ?>
			<tr>
				<td><?php echo htmlspecialchars($a["username"]); ?><?php if ($a["id"] == $me["id"]) echo " (you)"; ?></td>
				<td><?php echo htmlspecialchars($a["email"]); ?></td>
				<td><?php if ($a["is_super"] == 1) echo "Superadmin"; else echo "Admin"; ?></td>
				<td><?php echo date("j M Y", strtotime($a["created_at"])); ?></td>
				<td class="admin-actions-cell"><?php if ($a["id"] != $me["id"]) { ?><a class="btn btn-danger btn-sm" href="admins.php?delete=<?php echo $a["id"]; ?>" onclick="return confirm('Delete this admin account?')">Delete</a><?php } ?></td>
			</tr>
		<?php } ?>
	</table>
</div>
<?php } ?>

<div class="admin-card-pair">
	<div class="admin-card">
		<h2>Change My Password</h2>
		<form method="post">
			<div class="field"><label>Current Password</label><input type="password" name="current_password"></div>
			<div class="field"><label>New Password</label><input type="password" name="new_password"></div>
			<div class="field"><label>Confirm New Password</label><input type="password" name="new_password2"></div>
			<p class="field-hint">At least 8 characters, with an uppercase letter, a lowercase letter, a number and a symbol.</p>
			<button type="submit" name="passwordbtn" class="btn">Change Password</button>
		</form>
	</div>
	<?php if ($me["is_super"] == 1) { ?>
	<div class="admin-card">
		<h2>Add an Admin</h2>
		<form method="post">
			<div class="field"><label>New Admin Username</label><input type="text" name="username" maxlength="50"></div>
			<div class="field"><label>New Admin Email (for Forgot Password)</label><input type="email" name="email" maxlength="150"></div>
			<div class="field"><label>New Admin Password</label><input type="password" name="password"></div>
			<div class="field"><label>Your Current Password (to confirm)</label><input type="password" name="my_password"></div>
			<button type="submit" name="addbtn" class="btn">Add Admin</button>
		</form>
	</div>
	<?php } ?>
</div>

<?php include("footer.php"); ?>
