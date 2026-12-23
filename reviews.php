<?php
include("dataconnection.php");
include("functions.php");

$error = "";

if (isset($_POST["savebtn"]))
{
	need_login();
	$rating = isset($_POST["rating"]) ? (int)$_POST["rating"] : 0;
	$text = trim($_POST["review_text"]);

	if ($rating < 1 || $rating > 5 || $text == "")
		$error = "Please pick a rating (1-5) and write a short review.";
	else if (strlen($text) > 2000)
		$error = "Review max 2000 characters.";
	else
	{
		$me_row = mysqli_fetch_assoc(mysqli_query($con, "SELECT name FROM customers WHERE id = $customer_id"));
		$sql = "INSERT INTO reviews (name, customer_id, rating, review_text) VALUES (?, ?, ?, ?)";
		$stmt = mysqli_prepare($con, $sql);
		mysqli_stmt_bind_param($stmt, "siis", $me_row["name"], $customer_id, $rating, $text);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
		toast("Thanks! Your review has been posted.");
		header("Location: reviews.php");
		exit();
	}
}

if (isset($_POST["updatebtn"]))
{
	need_login();
	$review_id = (int)$_POST["review_id"];
	$rating = (int)$_POST["rating"];
	$text = trim($_POST["review_text"]);
	if ($rating >= 1 && $rating <= 5 && $text != "" && strlen($text) <= 2000)
	{
		$sql = "UPDATE reviews SET rating = ?, review_text = ? WHERE id = ? AND customer_id = ?";
		$stmt = mysqli_prepare($con, $sql);
		mysqli_stmt_bind_param($stmt, "isii", $rating, $text, $review_id, $customer_id);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
		toast("Review updated.");
	}
	else
	{
		toast("Please pick a rating (1-5) and write a short review.");
	}
	header("Location: reviews.php");
	exit();
}

if (isset($_GET["delete"]))
{
	need_login();
	$review_id = (int)$_GET["delete"];
	mysqli_query($con, "DELETE FROM reviews WHERE id = $review_id AND customer_id = $customer_id");
	toast("Review deleted.");
	header("Location: reviews.php");
	exit();
}

$edit_id = isset($_GET["edit"]) ? (int)$_GET["edit"] : 0;
$filter = isset($_GET["stars"]) ? (int)$_GET["stars"] : 0;

$star_count = array(1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0);
$counts = mysqli_query($con, "SELECT rating, COUNT(*) AS total FROM reviews WHERE is_hidden = 0 GROUP BY rating");
$total_reviews = 0;
$sum = 0;
while ($c = mysqli_fetch_assoc($counts))
{
	$star_count[$c["rating"]] = $c["total"];
	$total_reviews += $c["total"];
	$sum += $c["rating"] * $c["total"];
}
$average = 0;
if ($total_reviews > 0)
	$average = $sum / $total_reviews;

$sql = "SELECT reviews.*, products.name AS product_name FROM reviews LEFT JOIN products ON products.id = reviews.product_id WHERE reviews.is_hidden = 0";
if ($filter > 0)
	$sql .= " AND reviews.rating = $filter";
$sql .= " ORDER BY reviews.id DESC";
$reviews = mysqli_query($con, $sql);

$title = "Reviews";
include("header.php");
?>

<div class="page-banner">
	<h1>Customer Reviews</h1>
	<p>What our shoppers are saying about Daily Greens.</p>
</div>

<section class="review-section">
	<?php if ($total_reviews > 0) { ?>
		<div class="review-summary">
			<div class="review-summary-score">
				<span class="review-summary-number"><?php echo number_format($average, 1); ?></span>
				<span class="review-summary-stars"><?php echo stars_html($average); ?></span>
				<span class="review-summary-count">out of 5 · <?php echo $total_reviews; ?> reviews</span>
			</div>
			<div class="review-summary-bars">
				<?php for ($s = 5; $s >= 1; $s--) { ?>
					<div class="review-summary-bar-row">
						<span class="review-summary-bar-label"><?php echo $s; ?> ★</span>
						<span class="review-summary-bar"><span class="review-summary-bar-fill" style="width:<?php echo round($star_count[$s] / $total_reviews * 100); ?>%;"></span></span>
						<span class="review-summary-bar-count"><?php echo $star_count[$s]; ?></span>
					</div>
				<?php } ?>
			</div>
		</div>
		<div class="filter-row review-filter-row">
			<a class="chip<?php if ($filter == 0) echo " active"; ?>" href="reviews.php">All (<?php echo $total_reviews; ?>)</a>
			<?php for ($s = 5; $s >= 1; $s--) { ?>
				<a class="chip<?php if ($filter == $s) echo " active"; ?>" href="reviews.php?stars=<?php echo $s; ?>"><?php echo $s; ?> ★ (<?php echo $star_count[$s]; ?>)</a>
			<?php } ?>
		</div>
	<?php } ?>

	<div class="review-layout">
		<div class="review-list-col">
			<?php if (mysqli_num_rows($reviews) == 0) { ?>
				<p class="review-list-empty">No reviews yet - be the first to tell us what you think.</p>
			<?php } ?>
			<?php while ($r = mysqli_fetch_assoc($reviews)) { ?>
				<div class="review-card">
					<?php if ($edit_id == $r["id"] && $r["customer_id"] == $customer_id) { ?>
						<form method="post">
							<input type="hidden" name="review_id" value="<?php echo $r["id"]; ?>">
							<select name="rating">
								<?php for ($s = 5; $s >= 1; $s--) { ?>
									<option value="<?php echo $s; ?>" <?php if ($r["rating"] == $s) echo "selected"; ?>><?php echo star_text($s); ?></option>
								<?php } ?>
							</select>
							<textarea name="review_text" rows="3" maxlength="2000"><?php echo htmlspecialchars($r["review_text"]); ?></textarea>
							<div class="review-own-actions">
								<button type="submit" name="updatebtn" class="btn btn-sm">Save</button>
								<a class="btn btn-outline btn-sm" href="reviews.php">Cancel</a>
							</div>
						</form>
					<?php } else { ?>
						<div class="stars"><?php echo star_text($r["rating"]); ?></div>
						<span class="name"><?php echo htmlspecialchars($r["name"]); ?></span>
						<span class="date"><?php echo date("j M Y", strtotime($r["created_at"])); ?></span>
						<?php if ($r["product_name"] != "") { ?>
							<div class="review-product">About <a href="product.php?id=<?php echo $r["product_id"]; ?>"><?php echo htmlspecialchars($r["product_name"]); ?></a></div>
						<?php } else { ?>
							<div class="review-product">About the shop</div>
						<?php } ?>
						<p><?php echo htmlspecialchars($r["review_text"]); ?></p>
						<?php if ($r["photo_path"] != "") { ?>
							<a href="<?php echo $r["photo_path"]; ?>" target="_blank"><img class="review-photo" src="<?php echo $r["photo_path"]; ?>" alt="Review photo"></a>
						<?php } ?>
						<?php if ($customer_id > 0 && $r["customer_id"] == $customer_id) { ?>
							<div class="review-own-actions">
								<a class="btn btn-outline btn-sm" href="reviews.php?edit=<?php echo $r["id"]; ?>">Edit</a>
								<a class="btn btn-danger btn-sm" href="reviews.php?delete=<?php echo $r["id"]; ?>" onclick="return confirm('Delete your review?')">Delete</a>
							</div>
						<?php } ?>
					<?php } ?>
				</div>
			<?php } ?>
		</div>

		<div class="review-form-col">
			<div class="info-card">
				<h2>Leave a Review</h2>
				<?php if ($customer_id == 0) { ?>
					<p class="review-login-note">Please <a href="login.php?back=reviews.php">log in</a> to leave a review.</p>
				<?php } else { ?>
					<?php if ($error != "") { ?><p class="error-banner"><?php echo $error; ?></p><?php } ?>
					<form method="post">
						<div class="field">
							<label>Rating</label>
							<div class="star-pick">
								<?php for ($s = 5; $s >= 1; $s--) { ?>
									<label><input type="radio" name="rating" value="<?php echo $s; ?>" <?php if (isset($_POST["savebtn"]) && isset($_POST["rating"]) && $_POST["rating"] == $s) echo "checked"; ?>> <?php echo star_text($s); ?></label>
								<?php } ?>
							</div>
						</div>
						<div class="field">
							<label for="review_text">Your Review of the Shop</label>
							<textarea name="review_text" id="review_text" placeholder="Tell us what you think..." maxlength="2000"><?php if (isset($_POST["savebtn"])) echo htmlspecialchars($_POST["review_text"]); ?></textarea>
						</div>
						<button type="submit" name="savebtn" class="btn btn-block">Submit Review</button>
					</form>
					<p class="field-hint">To review a product you bought, press Rate in <a href="orders.php?tab=rate">My Orders</a>.</p>
				<?php } ?>
			</div>
		</div>
	</div>
</section>

<?php include("footer.php"); ?>
