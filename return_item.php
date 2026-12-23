<?php
include("dataconnection.php");
include("functions.php");

need_login();

$item_id = isset($_GET["item"]) ? (int)$_GET["item"] : 0;

$item = mysqli_fetch_assoc(mysqli_query($con, "SELECT order_items.*, orders.order_code, orders.status, orders.customer_id,
                                               (COALESCE(orders.delivered_at, orders.received_at) >= NOW() - INTERVAL 24 HOUR) AS in_time
                                               FROM order_items JOIN orders ON orders.id = order_items.order_id
                                               WHERE order_items.id = $item_id"));

$problem = "";
if (!$item || $item["customer_id"] != $customer_id)
	$problem = "That item is not in one of your orders.";
else if (($item["status"] != "Delivered" && $item["status"] != "Completed") || $item["in_time"] != 1)
	$problem = "Returns can only be asked for within 24 hours of delivery.";
else if ($item["refunded"] == 1)
	$problem = "This item has already been refunded.";
else
{
	$check = mysqli_query($con, "SELECT id FROM return_requests WHERE order_item_id = $item_id");
	if (mysqli_num_rows($check) > 0)
		$problem = "You have already asked for a return on this item.";
}

if ($problem != "")
{
	toast($problem);
	header("Location: orders.php");
	exit();
}

$error = "";
if (isset($_POST["sendbtn"]))
{
	$reason = trim($_POST["reason"]);
	if ($reason == "")
		$error = "Please tell us what was wrong with the item.";
	else if (strlen($reason) > 500)
		$error = "Please keep the reason under 500 characters.";
	else
	{
		$photo = upload_photo($_FILES["photo"], "return_photos");
		if ($photo == "error")
			$error = "The photo must be a JPG, PNG or WEBP under 5MB.";
	}

	if ($error == "")
	{
		$order_id = $item["order_id"];
		$sql = "INSERT INTO return_requests (order_id, order_item_id, customer_id, reason, photo_path) VALUES (?, ?, ?, ?, ?)";
		$stmt = mysqli_prepare($con, $sql);
		mysqli_stmt_bind_param($stmt, "iiiss", $order_id, $item_id, $customer_id, $reason, $photo);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);

		toast("Return request sent. We'll let you know once it's checked.");
		header("Location: orders.php");
		exit();
	}
}

$title = "Return / Refund";
include("header.php");
?>

<div class="form-wrap">
	<h1>Return / Refund</h1>
	<p class="subtitle"><?php echo htmlspecialchars($item["product_name"]); ?> ×<?php echo $item["qty"]; ?> · Order #<?php echo $item["order_code"]; ?></p>

	<?php if ($error != "") { ?><p class="error-banner"><?php echo $error; ?></p><?php } ?>

	<form method="post" enctype="multipart/form-data">
		<div class="field">
			<label for="reason">What was wrong with it?</label>
			<textarea name="reason" id="reason" rows="3" maxlength="500" placeholder="e.g. not fresh, damaged"><?php if (isset($_POST["reason"])) echo htmlspecialchars($_POST["reason"]); ?></textarea>
		</div>
		<div class="field">
			<label for="photo">Add a photo (optional)</label>
			<input type="file" name="photo" id="photo" accept="image/*">
		</div>
		<button type="submit" name="sendbtn" class="btn btn-block">Send Request</button>
	</form>
	<p class="form-note">Approved refunds go to your Daily Greens wallet. <a href="orders.php">Back to My Orders</a></p>
</div>

<?php include("footer.php"); ?>
