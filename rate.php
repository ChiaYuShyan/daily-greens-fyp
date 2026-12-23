<?php
include("dataconnection.php");
include("functions.php");

need_login();

$order_id = isset($_GET["order"]) ? (int)$_GET["order"] : 0;
$product_id = isset($_GET["product"]) ? (int)$_GET["product"] : 0;

$item = mysqli_fetch_assoc(mysqli_query($con, "SELECT order_items.*, orders.order_code FROM order_items JOIN orders ON orders.id = order_items.order_id
                                               WHERE order_items.order_id = $order_id AND order_items.product_id = $product_id AND order_items.refunded = 0
                                               AND orders.customer_id = $customer_id AND orders.status = 'Completed'"));
if (!$item)
{
	toast("You can only review products from orders you have received.");
	header("Location: orders.php");
	exit();
}

$check = mysqli_query($con, "SELECT id FROM reviews WHERE order_id = $order_id AND product_id = $product_id");
if (mysqli_num_rows($check) > 0)
{
	toast("You have already reviewed this product for that order.");
	header("Location: orders.php");
	exit();
}

$error = "";
if (isset($_POST["savebtn"]))
{
	$rating = isset($_POST["rating"]) ? (int)$_POST["rating"] : 0;
	$text = trim($_POST["review_text"]);

	if ($rating < 1 || $rating > 5 || $text == "")
		$error = "Please pick a rating (1-5) and write a short review.";
	else if (strlen($text) > 2000)
		$error = "Review max 2000 characters.";
	else
	{
		$photo = upload_photo($_FILES["photo"], "review_photos");
		if ($photo == "error")
			$error = "The photo must be a JPG, PNG or WEBP under 5MB.";
	}

	if ($error == "")
	{
		$me_row = mysqli_fetch_assoc(mysqli_query($con, "SELECT name FROM customers WHERE id = $customer_id"));
		$sql = "INSERT INTO reviews (name, customer_id, rating, review_text, product_id, order_id, photo_path) VALUES (?, ?, ?, ?, ?, ?, ?)";
		$stmt = mysqli_prepare($con, $sql);
		mysqli_stmt_bind_param($stmt, "siisiis", $me_row["name"], $customer_id, $rating, $text, $product_id, $order_id, $photo);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);

		toast("Thank you for your review!");
		header("Location: orders.php");
		exit();
	}
}

$title = "Rate " . $item["product_name"];
include("header.php");
?>

<div class="form-wrap">
	<h1>Rate This Item</h1>
	<p class="subtitle"><?php echo htmlspecialchars($item["product_name"]); ?> · Order #<?php echo $item["order_code"]; ?></p>

	<?php if ($error != "") { ?><p class="error-banner"><?php echo $error; ?></p><?php } ?>

	<form method="post" enctype="multipart/form-data">
		<div class="field">
			<label>Rating</label>
			<div class="star-pick">
				<?php for ($s = 5; $s >= 1; $s--) { ?>
					<label><input type="radio" name="rating" value="<?php echo $s; ?>" <?php if (isset($_POST["rating"]) && $_POST["rating"] == $s) echo "checked"; ?>> <?php echo star_text($s); ?></label>
				<?php } ?>
			</div>
		</div>
		<div class="field">
			<label for="review_text">Your Review</label>
			<textarea name="review_text" id="review_text" rows="4" maxlength="2000" placeholder="How was it?"><?php if (isset($_POST["review_text"])) echo htmlspecialchars($_POST["review_text"]); ?></textarea>
		</div>
		<div class="field">
			<label for="photo">Add a photo (optional)</label>
			<input type="file" name="photo" id="photo" accept="image/*">
		</div>
		<button type="submit" name="savebtn" class="btn btn-block">Send Review</button>
	</form>
	<p class="form-note"><a href="orders.php">Back to My Orders</a></p>
</div>

<?php include("footer.php"); ?>
