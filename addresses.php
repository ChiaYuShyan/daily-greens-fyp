<?php
include("dataconnection.php");
include("functions.php");

need_login();

$back = "addresses.php";
$this_page = "addresses.php";
$back_part = "";
if (isset($_GET["back"]) && $_GET["back"] == "checkout")
{
	$back = "checkout.php";
	$this_page = "addresses.php?back=checkout";
	$back_part = "&back=checkout";
}

if (isset($_GET["delete"]))
{
	$address_id = (int)$_GET["delete"];
	$row = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM customer_addresses WHERE id = $address_id AND customer_id = $customer_id"));
	if ($row)
	{
		mysqli_query($con, "DELETE FROM customer_addresses WHERE id = $address_id");
		if ($row["is_default"] == 1)
			mysqli_query($con, "UPDATE customer_addresses SET is_default = 1 WHERE customer_id = $customer_id ORDER BY id LIMIT 1");
		toast("Address deleted");
	}
	header("Location: " . $this_page);
	exit();
}

if (isset($_GET["default"]))
{
	$address_id = (int)$_GET["default"];
	mysqli_query($con, "UPDATE customer_addresses SET is_default = 0 WHERE customer_id = $customer_id");
	mysqli_query($con, "UPDATE customer_addresses SET is_default = 1 WHERE id = $address_id AND customer_id = $customer_id");
	header("Location: " . $this_page);
	exit();
}

$error = "";
if (isset($_POST["savebtn"]))
{
	$edit_id = (int)$_POST["edit_id"];
	$full_name = trim($_POST["full_name"]);
	$phone = trim($_POST["phone"]);
	$address = trim($_POST["address"]);
	$city = trim($_POST["city"]);
	$postcode = trim($_POST["postcode"]);
	$phone_digits = str_replace(array(" ", "-"), "", $phone);

	$total = mysqli_num_rows(mysqli_query($con, "SELECT id FROM customer_addresses WHERE customer_id = $customer_id"));

	if ($full_name == "" || $phone == "" || $address == "" || $city == "" || $postcode == "")
		$error = "Please fill in every field.";
	else if (!name_ok($full_name))
		$error = "Name can only have letters, spaces and . ' / -";
	else if (strlen($address) < 5)
		$error = "Please enter your full address.";
	else if (!name_ok($city))
		$error = "City can only have letters, spaces and . ' / -";
	else if (!preg_match("/^(\+?60|0)[0-9]{8,10}$/", $phone_digits))
		$error = "Please enter a valid Malaysian phone number, e.g. 012-345 6789.";
	else if (!preg_match("/^[0-9]{5}$/", $postcode))
		$error = "Please enter a 5-digit postcode.";
	else if ($postcode < 75000 || $postcode > 78999)
		$error = "Sorry, we only deliver within Melaka (postcodes 75000-78999). Choose Self Pick-up at checkout, or use a Melaka address.";
	else if (strlen($full_name) > 120 || strlen($address) > 255 || strlen($city) > 100)
		$error = "Please keep the name under 120, the address under 255 and the city under 100 characters.";
	else if ($edit_id == 0 && $total >= 3)
		$error = "You can save up to 3 addresses. Delete one to add another.";

	if ($error == "")
	{
		if ($edit_id > 0)
		{
			$sql = "UPDATE customer_addresses SET full_name = ?, phone = ?, address = ?, city = ?, postcode = ? WHERE id = ? AND customer_id = ?";
			$stmt = mysqli_prepare($con, $sql);
			mysqli_stmt_bind_param($stmt, "sssssii", $full_name, $phone, $address, $city, $postcode, $edit_id, $customer_id);
		}
		else
		{
			$is_default = 0;
			if ($total == 0)
				$is_default = 1;
			$sql = "INSERT INTO customer_addresses (customer_id, full_name, phone, address, city, postcode, is_default) VALUES (?, ?, ?, ?, ?, ?, ?)";
			$stmt = mysqli_prepare($con, $sql);
			mysqli_stmt_bind_param($stmt, "isssssi", $customer_id, $full_name, $phone, $address, $city, $postcode, $is_default);
		}
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);

		toast("Address saved");
		header("Location: " . $back);
		exit();
	}
}

$form = array("id" => 0, "full_name" => "", "phone" => "", "address" => "", "city" => "", "postcode" => "");
if (isset($_GET["edit"]))
{
	$edit_id = (int)$_GET["edit"];
	$row = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM customer_addresses WHERE id = $edit_id AND customer_id = $customer_id"));
	if ($row)
		$form = $row;
}
if (isset($_POST["savebtn"]))
{
	$form = array("id" => $_POST["edit_id"], "full_name" => $_POST["full_name"], "phone" => $_POST["phone"], "address" => $_POST["address"], "city" => $_POST["city"], "postcode" => $_POST["postcode"]);
}

$addresses = mysqli_query($con, "SELECT * FROM customer_addresses WHERE customer_id = $customer_id ORDER BY is_default DESC, id");

$title = "Addresses";
include("header.php");
$account_tab = "addresses";
include("account_menu.php");
?>

<div class="account-card">
	<h2>Delivery Addresses</h2>
	<p class="account-form-hint">Save up to 3. The one marked Default is chosen at checkout. We only deliver within Melaka.</p>

	<?php while ($a = mysqli_fetch_assoc($addresses)) { ?>
		<div class="address-card">
			<div>
				<strong><?php echo htmlspecialchars($a["full_name"]); ?></strong> · <?php echo htmlspecialchars($a["phone"]); ?>
				<?php if ($a["is_default"] == 1) echo "<span class='default-tag'>Default</span>"; ?><br>
				<?php echo htmlspecialchars($a["address"]); ?>, <?php echo $a["postcode"]; ?> <?php echo htmlspecialchars($a["city"]); ?>
			</div>
			<div class="address-actions">
				<a class="btn btn-outline btn-sm" href="addresses.php?edit=<?php echo $a["id"] . $back_part; ?>">Edit</a>
				<?php if ($a["is_default"] == 0) { ?><a class="btn btn-outline btn-sm" href="addresses.php?default=<?php echo $a["id"] . $back_part; ?>">Set Default</a><?php } ?>
				<a class="btn btn-danger btn-sm" href="addresses.php?delete=<?php echo $a["id"] . $back_part; ?>" onclick="return confirm('Delete this address?')">Delete</a>
			</div>
		</div>
	<?php } ?>
</div>

<div class="account-card">
	<h2><?php if ($form["id"] > 0) echo "Edit Address"; else echo "Add an Address"; ?></h2>
	<?php if ($error != "") { ?><p class="error-banner"><?php echo $error; ?></p><?php } ?>
	<form method="post" class="addr-form">
		<input type="hidden" name="edit_id" value="<?php echo $form["id"]; ?>">
		<div class="field-row">
			<div class="field"><label>Full Name</label><input type="text" name="full_name" maxlength="120" value="<?php echo htmlspecialchars($form["full_name"]); ?>"></div>
			<div class="field"><label>Phone</label><input type="text" name="phone" placeholder="012-345 6789" value="<?php echo htmlspecialchars($form["phone"]); ?>"></div>
		</div>
		<div class="field"><label>Address</label><input type="text" name="address" maxlength="255" value="<?php echo htmlspecialchars($form["address"]); ?>"></div>
		<div class="field-row">
			<div class="field"><label>City</label><input type="text" name="city" maxlength="100" value="<?php echo htmlspecialchars($form["city"]); ?>"></div>
			<div class="field"><label>Postcode</label><input type="text" name="postcode" maxlength="5" placeholder="75450" value="<?php echo htmlspecialchars($form["postcode"]); ?>"></div>
		</div>
		<div class="addr-form-actions">
			<button type="submit" name="savebtn" class="btn">Save Address</button>
			<?php if ($form["id"] > 0) { ?><a class="btn btn-outline" href="<?php echo $this_page; ?>">Cancel</a><?php } ?>
			<?php if ($back == "checkout.php") { ?><a class="btn btn-outline" href="checkout.php">Back to Checkout</a><?php } ?>
		</div>
	</form>
</div>

</div></div></section>

<?php include("footer.php"); ?>
