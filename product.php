<?php
include("dataconnection.php");
include("functions.php");

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

$result = mysqli_query($con, product_sql() . " AND products.id = $id GROUP BY products.id");
$p = mysqli_fetch_assoc($result);

if (!$p)
{
	header("Location: shop.php");
	exit();
}

if (isset($_POST["alertbtn"]))
{
	need_login();
	$check = mysqli_query($con, "SELECT id FROM stock_alerts WHERE customer_id = $customer_id AND product_id = $id");
	if (mysqli_num_rows($check) == 0)
	{
		mysqli_query($con, "INSERT INTO stock_alerts (customer_id, product_id) VALUES ($customer_id, $id)");
	}
	toast("We'll tell you when it is back in stock");
	header("Location: product.php?id=$id");
	exit();
}

$has_alert = false;
if ($customer_id > 0)
{
	$check = mysqli_query($con, "SELECT id FROM stock_alerts WHERE customer_id = $customer_id AND product_id = $id");
	$has_alert = mysqli_num_rows($check) > 0;
}

$cat_key = $p["category"];
$category = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM categories WHERE category_key = '$cat_key' AND parent_id IS NULL"));
$sub_label = "";
if ($category && $p["subcategory"] != "")
{
	$parent = $category["id"];
	$sub_key = $p["subcategory"];
	$sub = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM categories WHERE category_key = '$sub_key' AND parent_id = $parent"));
	if ($sub)
		$sub_label = $sub["label"];
}

$video = video_of($p["image"]);
$expired = is_expired($p);
$in_compare = isset($_SESSION["compare"]) && in_array($id, $_SESSION["compare"]);

if (!isset($_SESSION["recent"]))
	$_SESSION["recent"] = array();
$new_recent = array($id);
foreach ($_SESSION["recent"] as $rid)
{
	if ($rid != $id && count($new_recent) < 5)
		$new_recent[] = (int)$rid;
}
$_SESSION["recent"] = $new_recent;

$title = $p["name"];
$active_cat = $p["category"];
include("header.php");
?>

<nav class="breadcrumb">
	<a href="index.php">Home</a><span class="sep">/</span>
	<?php if ($category) { ?><a href="shop.php?cat=<?php echo $category["category_key"]; ?>"><?php echo htmlspecialchars($category["label"]); ?></a><span class="sep">/</span><?php } ?>
	<?php if ($sub_label != "") { ?><a href="shop.php?cat=<?php echo $category["category_key"]; ?>&sub=<?php echo htmlspecialchars($p["subcategory"]); ?>"><?php echo htmlspecialchars($sub_label); ?></a><span class="sep">/</span><?php } ?>
	<span class="current"><?php echo htmlspecialchars($p["name"]); ?></span>
</nav>

<div class="product-detail">
	<div class="detail-media">
		<div class="detail-image">
			<?php if ($video != "") { ?>
				<video class="detail-video" id="detailVideo" src="<?php echo htmlspecialchars($video); ?>" poster="<?php echo htmlspecialchars($p["image"]); ?>" controls muted loop autoplay playsinline></video>
				<img id="detailPhoto" src="<?php echo $p["image"]; ?>" alt="<?php echo htmlspecialchars($p["name"]); ?>" style="display:none;">
			<?php } else { ?>
				<img src="<?php echo $p["image"]; ?>" alt="<?php echo htmlspecialchars($p["name"]); ?>">
			<?php } ?>
			<a class="fav-star<?php if (in_array($id, $favorite_ids)) echo " active"; ?>" href="favorites.php?toggle=<?php echo $id; ?>" title="Favorite">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="M12 2.8 14.8 9 21.6 9.8 16.6 14.3 18 21 12 17.5 6 21 7.4 14.3 2.4 9.8 9.2 9Z"></path></svg>
			</a>
		</div>
		<?php if ($video != "") { ?>
			<div class="detail-thumbs">
				<button type="button" class="detail-thumb active" id="thumbVideo" onclick="showMedia('video')">
					<video src="<?php echo $video; ?>" muted preload="metadata"></video>
					<span class="detail-thumb-play">▶</span>
				</button>
				<button type="button" class="detail-thumb" id="thumbPhoto" onclick="showMedia('photo')">
					<img src="<?php echo $p["image"]; ?>" alt="">
				</button>
			</div>
		<?php } ?>
	</div>

	<div class="detail-info">
		<h1><?php echo htmlspecialchars($p["name"]); ?></h1>
		<?php if (pack_line($p) != "") { ?><div class="pack-line"><?php echo pack_line($p); ?></div><?php } ?>
		<div class="rating-line">
			<?php if ($p["review_count"] > 0) { ?>
				<span class="rating-stars"><?php echo stars_html($p["avg_rating"]); ?></span>
				<span class="rating-value"><?php echo number_format($p["avg_rating"], 1); ?></span>
				<span class="rating-count">(<?php echo $p["review_count"]; ?>)</span>
			<?php } ?>
			<?php if ($p["purchase_count"] > 0) { ?><span class="purchase-count"><?php echo $p["purchase_count"]; ?> bought</span><?php } ?>
		</div>
		<span class="price"><?php echo price_html($p); ?></span>

		<p class="stock-status">
			<?php
			if ($expired || $p["stock_quantity"] <= 0)
				echo "<span class='stock-tag stock-out'>Out of stock</span>";
			else if ($p["stock_quantity"] <= 5)
				echo "<span class='stock-tag stock-low'>Only " . $p["stock_quantity"] . " left</span>";
			else
				echo "<span class='stock-tag stock-in'>In stock (" . $p["stock_quantity"] . " available)</span>";

			if (!$expired && $p["stock_quantity"] > 0)
				echo expiry_badge_html($p);
			?>
		</p>

		<p class="detail-desc"><?php echo htmlspecialchars($p["description"]); ?></p>

		<?php if ($p["facts"] != "") { ?>
			<ul class="detail-facts">
				<?php
				$lines = explode("\n", $p["facts"]);
				foreach ($lines as $fact)
				{
					$parts = explode(":", $fact, 2);
					if (count($parts) == 2)
						echo "<li><strong>" . htmlspecialchars($parts[0]) . ":</strong>" . htmlspecialchars($parts[1]) . "</li>";
					else
						echo "<li>" . htmlspecialchars($fact) . "</li>";
				}
				?>
			</ul>
		<?php } ?>

		<?php if (!$expired && $p["stock_quantity"] > 0) { ?>
			<form class="detail-actions" method="post" action="cart.php">
				<input type="hidden" name="product_id" value="<?php echo $id; ?>">
				<div class="cart-control">
					<div class="detail-qty">
						<button type="button" onclick="changeQty(-1, <?php echo $p["stock_quantity"]; ?>)">−</button>
						<input type="text" class="detail-qty-value" id="qtyBox" name="qty" value="1" size="2" onchange="changeQty(0, <?php echo $p["stock_quantity"]; ?>)">
						<button type="button" onclick="changeQty(1, <?php echo $p["stock_quantity"]; ?>)">+</button>
					</div>
					<button class="add-btn" type="submit" name="addbtn" onclick="keepPlace()">Add to Cart</button>
				</div>
				<button class="btn buy-now-btn" type="submit" name="buynowbtn">Buy Now</button>
			</form>
			<div class="detail-compare-wrap">
				<?php if ($in_compare) { ?>
					<a class="btn btn-sm" href="compare.php">&#10003; In Compare (View)</a>
				<?php } else { ?>
					<a class="btn btn-outline btn-sm" href="compare.php?add=<?php echo $id; ?>">+ Compare Product</a>
				<?php } ?>
			</div>
		<?php } else { ?>
			<div class="detail-actions">
				<button class="add-btn" type="button" disabled>Out of Stock</button>
			</div>
			<div class="detail-compare-wrap">
				<?php if ($in_compare) { ?>
					<a class="btn btn-sm" href="compare.php">&#10003; In Compare (View)</a>
				<?php } else { ?>
					<a class="btn btn-outline btn-sm" href="compare.php?add=<?php echo $id; ?>">+ Compare Product</a>
				<?php } ?>
			</div>
			<div class="stock-alert-box">
				<?php if ($customer_id == 0) { ?>
					Sold out. <a href="login.php?back=product.php?id=<?php echo $id; ?>">Log in</a> to be told when it is back in stock.
				<?php } else if ($has_alert) { ?>
					&#10003; We'll let you know in your notifications when it's back.
				<?php } else { ?>
					<form method="post"><button type="submit" name="alertbtn" class="btn btn-outline">&#128276; Notify me when back in stock</button></form>
				<?php } ?>
			</div>
		<?php } ?>

		<div class="trust-row">
			<span class="trust-item"><span class="ic">🚚</span>Free delivery from RM80</span>
			<span class="trust-item"><span class="ic">🔒</span>Secure checkout</span>
			<span class="trust-item"><span class="ic">↩</span>Easy refund within 24h</span>
		</div>
	</div>
</div>

<section class="product-section related-products">
	<h2>You May Also Like</h2>
	<div class="related-scroll">
		<?php
		$sub_key = $p["subcategory"];
		$related = mysqli_query($con, product_sql() . " AND products.category = '$cat_key' AND products.id <> $id GROUP BY products.id
		                               ORDER BY (products.subcategory = '$sub_key') DESC, products.purchase_count DESC LIMIT 6");
		while ($r = mysqli_fetch_assoc($related))
		{
			product_card($r);
		}
		?>
	</div>
</section>

<section class="product-section product-reviews" id="reviews">
	<h2>Ratings &amp; Reviews</h2>
	<?php
	$star_count = array(1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0);
	$counts = mysqli_query($con, "SELECT rating, COUNT(*) AS total FROM reviews WHERE product_id = $id AND is_hidden = 0 GROUP BY rating");
	while ($c = mysqli_fetch_assoc($counts))
	{
		$star_count[$c["rating"]] = $c["total"];
	}
	$total_reviews = $p["review_count"];

	if ($total_reviews == 0)
	{
		echo "<p class='empty-state'>No reviews yet. Bought this product? Rate it from My Orders.</p>";
	}
	else
	{
		$filter = isset($_GET["stars"]) ? (int)$_GET["stars"] : 0;
	?>
		<div class="review-summary">
			<div class="review-summary-score">
				<span class="review-summary-number"><?php echo number_format($p["avg_rating"], 1); ?></span>
				<span class="review-summary-stars"><?php echo stars_html($p["avg_rating"]); ?></span>
				<span class="review-summary-count">out of 5 · <?php echo $total_reviews; if ($total_reviews == 1) echo " review"; else echo " reviews"; ?></span>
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
			<a class="chip<?php if ($filter == 0) echo " active"; ?>" href="product.php?id=<?php echo $id; ?>#reviews">All (<?php echo $total_reviews; ?>)</a>
			<?php for ($s = 5; $s >= 1; $s--) { ?>
				<a class="chip<?php if ($filter == $s) echo " active"; ?>" href="product.php?id=<?php echo $id; ?>&stars=<?php echo $s; ?>#reviews"><?php echo $s; ?> ★ (<?php echo $star_count[$s]; ?>)</a>
			<?php } ?>
		</div>

		<div class="product-review-list">
			<?php
			$sql = "SELECT * FROM reviews WHERE product_id = $id AND is_hidden = 0";
			if ($filter > 0)
				$sql .= " AND rating = $filter";
			$sql .= " ORDER BY id DESC";
			$reviews = mysqli_query($con, $sql);
			while ($r = mysqli_fetch_assoc($reviews))
			{
			?>
				<div class="review-card">
					<div class="stars"><?php echo star_text($r["rating"]); ?></div>
					<span class="name"><?php echo htmlspecialchars($r["name"]); ?></span>
					<span class="date"><?php echo date("j M Y", strtotime($r["created_at"])); ?></span>
					<p><?php echo htmlspecialchars($r["review_text"]); ?></p>
					<?php if ($r["photo_path"] != "") { ?>
						<a href="<?php echo $r["photo_path"]; ?>" target="_blank"><img class="review-photo" src="<?php echo $r["photo_path"]; ?>" alt="Review photo"></a>
					<?php } ?>
				</div>
			<?php
			}
			?>
		</div>
	<?php
	}
	?>
</section>

<?php
$recent_products = array();
foreach ($_SESSION["recent"] as $rid)
{
	$rid = (int)$rid;
	if ($rid != $id && count($recent_products) < 4)
	{
		$recent_res = mysqli_query($con, product_sql() . " AND products.id = $rid GROUP BY products.id");
		$rp = mysqli_fetch_assoc($recent_res);
		if ($rp)
			$recent_products[] = $rp;
	}
}
if (count($recent_products) > 0)
{
?>
	<section class="product-section related-products">
		<h2>Recently Viewed</h2>
		<div class="related-scroll">
			<?php foreach ($recent_products as $rp) { product_card($rp); } ?>
		</div>
	</section>
<?php
}
?>

<?php include("footer.php"); ?>
