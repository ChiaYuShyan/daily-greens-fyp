<?php
include("check.php");

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
$error = "";

$v = array("code" => "", "description" => "", "discount_percent" => "", "max_discount" => "", "min_spend" => "", "usage_limit" => "100", "starts_at" => "", "ends_at" => "");
if ($id > 0)
{
	$v = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM vouchers WHERE id = $id AND customer_id IS NULL"));
	if (!$v)
	{
		header("Location: vouchers.php");
		exit();
	}
}

if (isset($_POST["savebtn"]))
{
	$code = strtoupper(trim($_POST["code"]));
	if ($id > 0)
		$code = $v["code"];
	$description = trim($_POST["description"]);
	$percent = (float)$_POST["discount_percent"];
	$max = (float)$_POST["max_discount"];
	$min = (float)$_POST["min_spend"];
	$limit = (int)$_POST["usage_limit"];
	$starts = $_POST["starts_at"];
	$ends = $_POST["ends_at"];
	if ($starts == "")
		$starts = null;
	if ($ends == "")
		$ends = null;
	if ($max < 0)
		$max = 0;
	if ($min < 0)
		$min = 0;
	if ($limit < 1)
		$limit = 1;

	$stmt = mysqli_prepare($con, "SELECT id FROM vouchers WHERE code = ? AND id <> ?");
	mysqli_stmt_bind_param($stmt, "si", $code, $id);
	mysqli_stmt_execute($stmt);
	$taken = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
	mysqli_stmt_close($stmt);

	if (!preg_match("/^[A-Z0-9]{3,20}$/", $code))
		$error = "A voucher code is 3-20 letters and numbers (no spaces or symbols).";
	else if ($id == 0 && preg_match("/^WELCOME[0-9]+$/", $code))
		$error = "Codes like WELCOME12 are kept for new customers' welcome vouchers. Please pick another code.";
	else if ($taken)
		$error = "That voucher code already exists.";
	else if ($description == "" || strlen($description) > 255)
		$error = "Please enter a description (max 255 characters).";
	else if (!money_ok($_POST["discount_percent"]) || $percent <= 0 || $percent > 100)
		$error = "Enter a discount percent between 1 and 100.";
	else if (!money_ok($_POST["max_discount"]) || !money_ok($_POST["min_spend"]))
		$error = "Max discount and min. spend must be numbers, e.g. 20 or 12.50.";
	else if (!whole_ok($_POST["usage_limit"]) || $limit < 1)
		$error = "Can be used must be a whole number, 1 or more.";
	else if (($starts != null && !preg_match("/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/", $starts)) || ($ends != null && !preg_match("/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/", $ends)))
		$error = "Please choose the dates from the calendar.";
	else if ($starts != null && $ends != null && $ends < $starts)
		$error = "The end date can't be before the start date.";
	else
	{
		if ($id > 0)
		{
			$sql = "UPDATE vouchers SET description = ?, discount_percent = ?, max_discount = ?, min_spend = ?, usage_limit = ?, starts_at = ?, ends_at = ? WHERE id = ?";
			$stmt = mysqli_prepare($con, $sql);
			mysqli_stmt_bind_param($stmt, "sdddissi", $description, $percent, $max, $min, $limit, $starts, $ends, $id);
			log_admin($con, "Edit voucher", $code . ": " . $percent . "% off, " . $limit . " uses");
		}
		else
		{
			$sql = "INSERT INTO vouchers (code, description, discount_percent, max_discount, min_spend, usage_limit, starts_at, ends_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
			$stmt = mysqli_prepare($con, $sql);
			mysqli_stmt_bind_param($stmt, "ssdddiss", $code, $description, $percent, $max, $min, $limit, $starts, $ends);
			log_admin($con, "Add voucher", $code . ": " . $percent . "% off");
		}
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
		admin_message($code . " saved.");
		header("Location: vouchers.php");
		exit();
	}

	$v = $_POST;
	$v["code"] = $code;
}

$page_title = "Voucher";
$admin_page = "vouchers";
include("header.php");
?>

<div class="admin-topbar">
	<div>
		<h1><?php if ($id > 0) echo "Edit Voucher " . $v["code"]; else echo "Add Voucher"; ?></h1>
		<p><a href="vouchers.php">&larr; Back to Vouchers</a></p>
	</div>
</div>

<div class="admin-card">
	<?php if ($error != "") { ?><p class="error-banner"><?php echo $error; ?></p><?php } ?>
	<form method="post">
		<div class="field-row">
			<div class="field"><label>Code (3-20 letters and numbers)</label><input type="text" name="code" maxlength="20" value="<?php echo htmlspecialchars($v["code"]); ?>" <?php if ($id > 0) echo "readonly"; ?>></div>
			<div class="field" style="flex:2;"><label>Description</label><input type="text" name="description" maxlength="255" value="<?php echo htmlspecialchars($v["description"]); ?>"></div>
		</div>
		<div class="field-row">
			<div class="field"><label>Discount (%)</label><input type="number" name="discount_percent" min="1" max="100" step="0.01" value="<?php echo htmlspecialchars($v["discount_percent"]); ?>"></div>
			<div class="field"><label>Max Discount (RM, 0 = no limit)</label><input type="number" name="max_discount" min="0" step="0.01" value="<?php echo htmlspecialchars($v["max_discount"]); ?>"></div>
			<div class="field"><label>Min. Spend (RM)</label><input type="number" name="min_spend" min="0" step="0.01" value="<?php echo htmlspecialchars($v["min_spend"]); ?>"></div>
			<div class="field"><label>Usage Limit (times)</label><input type="number" name="usage_limit" min="1" value="<?php echo htmlspecialchars($v["usage_limit"]); ?>"></div>
		</div>
		<div class="field-row">
			<div class="field"><label>Start Date (optional)</label><input type="date" name="starts_at" value="<?php if ($v["starts_at"] != null) echo htmlspecialchars($v["starts_at"]); ?>"></div>
			<div class="field"><label>End Date (optional)</label><input type="date" name="ends_at" value="<?php if ($v["ends_at"] != null) echo htmlspecialchars($v["ends_at"]); ?>"></div>
		</div>
		<div class="admin-form-buttons">
			<button type="submit" name="savebtn" class="btn">Save Voucher</button>
			<a class="btn btn-outline" href="vouchers.php">Cancel</a>
		</div>
	</form>
</div>

<?php include("footer.php"); ?>
