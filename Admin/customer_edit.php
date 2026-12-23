<?php
include("check.php");

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
$c = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM customers WHERE id = $id"));
if (!$c)
{
	header("Location: customers.php");
	exit();
}

$error = "";

if (isset($_POST["savebtn"]))
{
	$name = trim($_POST["name"]);

	if ($name == "" || strlen($name) > 150)
		$error = "Please enter a name (max 150 characters).";
	else if (!name_ok($name))
		$error = "Name can only have letters, spaces and . ' / -";
	else
	{
		$stmt = mysqli_prepare($con, "UPDATE customers SET name = ? WHERE id = ?");
		mysqli_stmt_bind_param($stmt, "si", $name, $id);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);

		log_admin($con, "Edit customer", $name . " (" . $c["email"] . "): name");
		admin_message("Customer saved.");
		header("Location: customers.php");
		exit();
	}
}

if (isset($_POST["togglebtn"]))
{
	$new_active = 1 - $c["is_active"];
	mysqli_query($con, "UPDATE customers SET is_active = $new_active WHERE id = $id");
	if ($new_active == 0)
	{
		log_admin($con, "Deactivate customer", $c["name"] . " (" . $c["email"] . ")");
		admin_message($c["name"] . " has been deactivated and can no longer log in.");
	}
	else
	{
		log_admin($con, "Activate customer", $c["name"] . " (" . $c["email"] . ")");
		admin_message($c["name"] . " has been activated.");
	}
	header("Location: customer_edit.php?id=" . $id);
	exit();
}

if (isset($_POST["removephotobtn"]))
{
	$reason = trim($_POST["reason"]);
	if ($reason == "")
		$reason = "Your profile photo did not meet our community standards and has been removed.";

	if ($c["avatar_path"] != "" && file_exists("../" . $c["avatar_path"]))
		unlink("../" . $c["avatar_path"]);
	mysqli_query($con, "UPDATE customers SET avatar_path = '' WHERE id = $id");
	notify($con, $id, "Profile photo removed", $reason);
	log_admin($con, "Remove avatar", $c["name"] . " (" . $c["email"] . "): " . $reason);
	admin_message("Photo removed and the customer has been told.");
	header("Location: customer_edit.php?id=" . $id);
	exit();
}

$page_title = "Edit Customer";
$admin_page = "customers";
include("header.php");
?>

<div class="admin-topbar">
	<div>
		<h1>Edit Customer</h1>
		<p><a href="customers.php">&larr; Back to Customers</a></p>
	</div>
</div>

<div class="admin-card-pair">
	<div class="admin-card">
		<h2>
			<?php echo htmlspecialchars($c["name"]); ?>
			<?php if ($c["is_active"] == 1) { ?>
				<span class="status-pill delivered">Active</span>
			<?php } else { ?>
				<span class="status-pill cancelled">Deactivated</span>
			<?php } ?>
		</h2>
		<?php if ($error != "") { ?><p class="error-banner"><?php echo $error; ?></p><?php } ?>
		<form method="post">
			<div class="field"><label>Name</label><input type="text" name="name" maxlength="150" value="<?php echo htmlspecialchars($c["name"]); ?>"></div>
			<div class="field"><label>Email (cannot be changed)</label><input type="email" value="<?php echo htmlspecialchars($c["email"]); ?>" disabled></div>
			<?php if ($c["phone"] != "") { ?>
				<div class="field"><label>Phone Number</label><input type="text" value="<?php echo htmlspecialchars($c["phone"]); ?>" disabled></div>
			<?php } ?>
			<?php if ($c["birthday"] != null) { ?>
				<div class="field"><label>Birthday</label><input type="text" value="<?php echo date("j M Y", strtotime($c["birthday"])); ?>" disabled></div>
			<?php } ?>
			<div class="admin-form-buttons">
				<button type="submit" name="savebtn" class="btn">Save Name</button>
				<?php if ($c["is_active"] == 1) { ?>
					<button type="submit" name="togglebtn" class="btn btn-danger" onclick="return confirm('Deactivate this customer? They will not be able to log in, but their orders stay saved.')">Deactivate</button>
				<?php } else { ?>
					<button type="submit" name="togglebtn" class="btn btn-outline" onclick="return confirm('Activate this customer account again?')">Activate</button>
				<?php } ?>
			</div>
		</form>
	</div>

	<div class="admin-card">
		<h2>Profile Photo</h2>
		<?php if ($c["avatar_path"] == "") { ?>
			<p class="admin-empty">This customer has no photo.</p>
		<?php } else { ?>
			<p class="admin-photo-preview"><img src="../<?php echo $c["avatar_path"]; ?>" alt="" style="width:120px; height:120px; object-fit:cover; border-radius:50%;"></p>
			<form method="post">
				<div class="field"><label>Reason (the customer will see it)</label><textarea name="reason" maxlength="500" placeholder="Your profile photo did not meet our community standards and has been removed."></textarea></div>
				<button type="submit" name="removephotobtn" class="btn btn-danger" onclick="return confirm('Remove this photo?')">Remove Photo</button>
			</form>
		<?php } ?>
	</div>
</div>

<?php include("footer.php"); ?>
