<?php
include("dataconnection.php");
include("functions.php");

$hero_picks = array(
	array("img" => "Index_image/item_folder/Pantry/Oils/Avocado_Oil.jpg", "label" => "Avocado Oil", "price" => 34.90, "url" => "shop.php?cat=pantry", "tall" => true),
	array("img" => "Index_image/item_folder/Pantry/Sugar_and_Sweeteners/Honey.jpg", "label" => "Raw Honey", "price" => 24.90, "url" => "shop.php?cat=pantry", "tall" => false),
	array("img" => "Index_image/item_folder/Snacks_and_Beverages/Beverages/Kombucha.jpg", "label" => "Kombucha", "price" => 10.90, "url" => "shop.php?cat=snacks", "tall" => false)
);
for ($i = 0; $i < count($hero_picks); $i++)
{
	$stmt = mysqli_prepare($con, "SELECT id, price FROM products WHERE image = ? AND is_deleted = 0 AND is_active = 1 LIMIT 1");
	mysqli_stmt_bind_param($stmt, "s", $hero_picks[$i]["img"]);
	mysqli_stmt_execute($stmt);
	$hrow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
	mysqli_stmt_close($stmt);
	if ($hrow)
	{
		$hero_picks[$i]["price"] = $hrow["price"];
		$hero_picks[$i]["url"] = "product.php?id=" . (int)$hrow["id"];
	}
}

$title = "Home";
include("header.php");
?>

<div class="hero-zone">
<section class="hero-carousel">
	<div class="hero-slides">
		<div class="hero-slide is-active">
			<div class="hero-editorial">
				<svg class="hero-watermark" viewBox="0 0 260 260" fill="none" aria-hidden="true">
					<circle cx="130" cy="130" r="118" stroke="currentColor" stroke-width="1.3"/>
					<circle cx="130" cy="130" r="88" stroke="currentColor" stroke-width="1"/>
					<path d="M130 40c38 30 50 76 12 128-34-30-50-76-12-128z" stroke="currentColor" stroke-width="1.5"/>
					<path d="M130 62v108" stroke="currentColor" stroke-width="1.2"/>
				</svg>
				<div class="hero-copy">
					<span class="hero-eyebrow">Melaka &middot; Organic Atelier</span>
					<h1>Nature&rsquo;s Finest,<br><em>Curated in Gold.</em></h1>
					<p>Carefully sourced organic produce, cold-pressed pantry oils, raw honey, and daily wellness essentials &mdash; harvested and packed fresh every morning for your table.</p>
					<div class="hero-ctas">
						<a href="shop.php" class="btn-emerald">Explore Collection &rarr;</a>
						<a href="planner.php" class="btn-outline-gold">Try Budget Basket</a>
					</div>
					<a href="<?php if ($customer_id == 0) echo "register.php"; else echo "vouchers.php"; ?>" class="hero-offer-pill">
						<span>First Order Perk</span>
						<strong>15% OFF</strong>
						<span>&middot; Up to RM 20 off</span>
					</a>
				</div>
				<div class="hero-gallery">
					<?php foreach ($hero_picks as $hp) { ?>
						<a class="hero-photo-frame<?php if ($hp["tall"]) echo " tall"; ?>" href="<?php echo htmlspecialchars($hp["url"]); ?>">
							<img src="<?php echo htmlspecialchars($hp["img"]); ?>" alt="<?php echo htmlspecialchars($hp["label"]); ?>">
							<div class="hero-photo-cap"><span><?php echo htmlspecialchars($hp["label"]); ?></span><b><?php echo money($hp["price"]); ?></b></div>
						</a>
					<?php } ?>
				</div>
			</div>
		</div>
		<a class="hero-slide" href="register.php"><img src="Index_image/main/main1.jpg" alt="New here? Enjoy 15% off your first order"></a>
		<a class="hero-slide" href="about.php"><img src="Index_image/main/main2.jpg" alt="Why choose Daily Greens"></a>
		<a class="hero-slide" href="shop.php"><img src="Index_image/main/main3.jpg" alt="Healthy living starts here - shop now"></a>
		<a class="hero-slide" href="shop.php?cat=fresh"><img src="Index_image/main/main4.jpg" alt="From our farm to your table"></a>
		<div class="hero-pager">
			<button type="button" class="hero-pager-arrow" onclick="showSlide(slideNumber - 1)" title="Previous slide" aria-label="Previous slide">&lsaquo;</button>
			<div class="hero-dots">
				<button type="button" class="hero-dot is-active" onclick="showSlide(0)" aria-label="Slide 1"></button>
				<button type="button" class="hero-dot" onclick="showSlide(1)" aria-label="Slide 2"></button>
				<button type="button" class="hero-dot" onclick="showSlide(2)" aria-label="Slide 3"></button>
				<button type="button" class="hero-dot" onclick="showSlide(3)" aria-label="Slide 4"></button>
				<button type="button" class="hero-dot" onclick="showSlide(4)" aria-label="Slide 5"></button>
			</div>
			<button type="button" class="hero-pager-arrow" onclick="showSlide(slideNumber + 1)" title="Next slide" aria-label="Next slide">&rsaquo;</button>
		</div>
	</div>
</section>

<section class="trust-strip-wrap">
	<div class="trust-strip">
		<div class="trust-strip-item">
			<span class="trust-strip-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"></path><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"></path></svg></span>
			<div><strong>100% Organic Certified</strong><span>Sourced from trusted local farms</span></div>
		</div>
		<div class="trust-strip-item">
			<span class="trust-strip-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7h11v9H3z"></path><path d="M14 10h4l3 3v3h-7z"></path><circle cx="7" cy="18" r="2"></circle><circle cx="17" cy="18" r="2"></circle></svg></span>
			<div><strong>Fresh Melaka Delivery</strong><span>Packed fresh every morning</span></div>
		</div>
		<div class="trust-strip-item">
			<span class="trust-strip-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="8" width="18" height="4" rx="1"></rect><path d="M12 8v13"></path><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"></path><path d="M7.5 8a2.5 2.5 0 0 1 0-5C10 3 12 8 12 8s2-5 4.5-5a2.5 2.5 0 0 1 0 5"></path></svg></span>
			<div><strong>Free Delivery RM80+</strong><span>Or free self pick-up in store</span></div>
		</div>
		<div class="trust-strip-item">
			<span class="trust-strip-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg></span>
			<div><strong>Instant Wallet Refund</strong><span>Cancel or return with ease</span></div>
		</div>
	</div>
</section>
</div>

<section class="home-vouchers">
	<div class="section-head">
		<span class="section-eyebrow">Save on your next order</span>
		<div class="section-head-bar"><h2>Vouchers for You</h2></div>
	</div>
	<div class="home-voucher-row">
		<?php if ($customer_id == 0) { ?>
			<a class="home-voucher home-voucher-signup" href="register.php">
				<span class="home-voucher-amount">15% OFF</span>
				<span class="home-voucher-rules">Your first order · up to RM 20 off</span>
				<span class="home-voucher-foot"><span class="home-voucher-cta">Create an account to get it →</span></span>
			</a>
		<?php } ?>
		<?php
		$today = date("Y-m-d");
		$sql = "SELECT * FROM vouchers
		        WHERE is_active = 1 AND times_used < usage_limit
		        AND (starts_at IS NULL OR starts_at <= '$today') AND (ends_at IS NULL OR ends_at >= '$today')
		        AND (customer_id IS NULL OR customer_id = $customer_id)
		        ORDER BY customer_id DESC, discount_percent DESC";
		$vouchers = mysqli_query($con, $sql);
		while ($v = mysqli_fetch_assoc($vouchers))
		{
			if ($v["customer_id"] == null && $customer_id > 0 && voucher_used_by($con, $v["code"], $customer_id))
				continue;

			$rules = "";
			if ($v["max_discount"] > 0)
				$rules = "up to " . money($v["max_discount"]) . " off · ";
			if ($v["min_spend"] > 0)
				$rules .= "min. spend " . money($v["min_spend"]);
			else
				$rules .= "No minimum spend";
		?>
			<div class="home-voucher">
				<span class="home-voucher-amount"><?php echo $v["discount_percent"] + 0; ?>% OFF</span>
				<span class="home-voucher-rules"><?php echo $rules; ?></span>
				<span class="home-voucher-date"><?php if ($v["ends_at"] != null) echo "Until " . date("j M Y", strtotime($v["ends_at"])); else echo "No end date"; ?></span>
				<span class="home-voucher-foot"><span class="home-voucher-code"><?php echo $v["code"]; ?></span><button type="button" class="home-voucher-copy" onclick="copyVoucherCode('<?php echo htmlspecialchars($v["code"], ENT_QUOTES); ?>', this)">Copy</button></span>
			</div>
		<?php
		}
		?>
	</div>
</section>

<section class="categories">
	<div class="categories-inner">
		<div class="section-head">
			<span class="section-eyebrow">Browse the aisles</span>
			<div class="section-head-bar">
				<h2>Shop by Category</h2>
				<a href="shop.php" class="section-viewall">Shop all →</a>
			</div>
		</div>
		<div class="category-grid scroll-row">
			<a href="shop.php?best=1" class="category-card"><span class="category-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"></path></svg></span>Best Sellers</a>
			<a href="shop.php" class="category-card"><span class="category-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M5 8h14l-1.2 12H6.2z"></path><path d="M9 8V6a3 3 0 0 1 6 0v2"></path></svg></span>Shop All</a>
			<?php
			$cats = mysqli_query($con, "SELECT * FROM categories WHERE parent_id IS NULL ORDER BY id");
			while ($cat = mysqli_fetch_assoc($cats))
			{
				$key = $cat["category_key"];
				$pic = mysqli_fetch_assoc(mysqli_query($con, "SELECT image FROM products WHERE category = '$key' AND is_deleted = 0 AND is_active = 1 ORDER BY purchase_count DESC LIMIT 1"));
			?>
				<a href="shop.php?cat=<?php echo $key; ?>" class="category-card">
					<span class="category-icon"><?php if ($pic) { ?><img src="<?php echo $pic["image"]; ?>" alt=""><?php } ?></span>
					<?php echo htmlspecialchars($cat["label"]); ?>
				</a>
			<?php
			}
			?>
		</div>
	</div>
</section>

<?php
if ($customer_id > 0)
{
	$sql = product_sql() . " AND products.id IN (SELECT order_items.product_id FROM order_items JOIN orders ON orders.id = order_items.order_id
	                                             WHERE orders.customer_id = $customer_id AND orders.status <> 'Cancelled' AND orders.status <> 'Pending Payment')
	        GROUP BY products.id LIMIT 8";
	$again = mysqli_query($con, $sql);
	if (mysqli_num_rows($again) > 0)
	{
?>
		<section class="product-section best-sellers">
			<div class="section-head">
				<span class="section-eyebrow">From your past orders</span>
				<div class="section-head-bar">
					<h2>Buy It Again</h2>
					<a href="orders.php" class="section-viewall">My orders →</a>
				</div>
			</div>
			<div class="best-sellers-scroll">
				<?php while ($p = mysqli_fetch_assoc($again)) { product_card($p); } ?>
			</div>
		</section>
<?php
	}
}
?>

<section class="product-section best-sellers">
	<div class="section-head">
		<span class="section-eyebrow">Lower prices this week</span>
		<div class="section-head-bar">
			<h2>This Week's Deals</h2>
			<a href="shop.php?deals=1" class="section-viewall">View all →</a>
		</div>
	</div>
	<div class="best-sellers-scroll">
		<?php
		$deals = mysqli_query($con, product_sql() . " AND products.old_price > products.price GROUP BY products.id ORDER BY (products.price / products.old_price) LIMIT 8");
		while ($p = mysqli_fetch_assoc($deals))
		{
			product_card($p);
		}
		?>
	</div>
</section>

<div class="band-alt-wrap">
<section class="product-section best-sellers">
	<div class="section-head">
		<span class="section-eyebrow">Popular right now</span>
		<div class="section-head-bar">
			<h2>Best Sellers</h2>
			<a href="shop.php?best=1" class="section-viewall">View all →</a>
		</div>
	</div>
	<div class="best-sellers-scroll">
		<?php
		$best = mysqli_query($con, product_sql() . " AND products.purchase_count > 0 GROUP BY products.id ORDER BY products.purchase_count DESC, products.name LIMIT 6");
		$rank = 1;
		while ($p = mysqli_fetch_assoc($best))
		{
			product_card($p, "#" . $rank . " Best Seller");
			$rank++;
		}
		?>
	</div>
</section>
</div>

<section class="collection-banner">
	<div class="collection-cta">
		<svg class="collection-cta-watermark" viewBox="0 0 260 260" fill="none" aria-hidden="true">
			<circle cx="150" cy="130" r="112" stroke="#F5DFAC" stroke-width="1.5"/>
			<circle cx="150" cy="130" r="82" stroke="#F5DFAC" stroke-width="1.2"/>
			<path d="M150 56c32 24 44 62 12 104-28-24-44-62-12-104z" stroke="#F5DFAC" stroke-width="1.5"/>
			<path d="M150 72v88" stroke="#F5DFAC" stroke-width="1.2"/>
		</svg>
		<div class="collection-cta-copy">
			<span class="collection-cta-eyebrow">Wholesome Daily Essentials</span>
			<h2>Explore Our Organic Collection</h2>
			<p>Fresh local produce, pantry staples &amp; wellness picks &mdash; or let Smart Budget Basket plan your week.</p>
		</div>
		<div class="collection-cta-actions">
			<a href="shop.php" class="btn-cta-gold">Shop All &rarr;</a>
			<a href="planner.php" class="btn-cta-ghost">Try Budget Basket</a>
		</div>
	</div>
</section>

<?php include("footer.php"); ?>
