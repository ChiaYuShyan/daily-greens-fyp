<?php
include("dataconnection.php");
include("functions.php");

$cat = isset($_GET["cat"]) ? $_GET["cat"] : "";
$sub = isset($_GET["sub"]) ? $_GET["sub"] : "";
$q = isset($_GET["q"]) ? trim($_GET["q"]) : "";
$deals = isset($_GET["deals"]);
$best = isset($_GET["best"]);
$sort = isset($_GET["sort"]) ? $_GET["sort"] : "featured";
$min = isset($_GET["min"]) && money_ok($_GET["min"]) ? (float)$_GET["min"] : "";
$max = isset($_GET["max"]) && money_ok($_GET["max"]) ? (float)$_GET["max"] : "";
$instock = isset($_GET["instock"]);

if ($min !== "" && $max !== "" && $min > $max)
{
	$temp = $min;
	$min = $max;
	$max = $temp;
}

$category = null;
$subcategory = null;
if ($cat != "")
{
	$stmt = mysqli_prepare($con, "SELECT * FROM categories WHERE category_key = ? AND parent_id IS NULL");
	mysqli_stmt_bind_param($stmt, "s", $cat);
	mysqli_stmt_execute($stmt);
	$category = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
	mysqli_stmt_close($stmt);
}
if ($category && $sub != "")
{
	$stmt = mysqli_prepare($con, "SELECT * FROM categories WHERE category_key = ? AND parent_id = ?");
	mysqli_stmt_bind_param($stmt, "si", $sub, $category["id"]);
	mysqli_stmt_execute($stmt);
	$subcategory = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
	mysqli_stmt_close($stmt);
}

$texts = array(
	"fresh" => "Crisp vegetables and sweet fruit from local farms, packed fresh every morning.",
	"pantry" => "Grains, oils, legumes and natural sweeteners for everyday cooking.",
	"snacks" => "Healthy snacks, oats, plant milks and drinks for any time of day.",
	"supplement" => "Vitamins, protein, digestive and herbal supplements for your daily routine."
);
$heading = "Shop All";
$line = "Browse everything we stock — fresh, pantry, snacks & supplements, all in one place.";
$active_cat = "all";

if ($best)
{
	$heading = "Best Sellers";
	$line = "The products our shoppers buy the most.";
	$active_cat = "best";
}
else if ($deals)
{
	$heading = "Deals";
	$line = "Products on sale this week.";
	$active_cat = "deals";
}
else if ($category)
{
	$heading = $category["label"];
	$line = "Browse our " . htmlspecialchars($category["label"]) . ".";
	if (isset($texts[$category["category_key"]]))
		$line = $texts[$category["category_key"]];
	if ($subcategory)
		$heading = $subcategory["label"];
	$active_cat = $category["category_key"];
}
if ($q != "")
{
	$heading = "Search";
	$line = "Results for \"" . htmlspecialchars($q) . "\"";
	$active_cat = "";
}

$sql = product_sql();
if ($category)
	$sql .= " AND products.category = '" . $category["category_key"] . "'";
if ($subcategory)
	$sql .= " AND products.subcategory = '" . $subcategory["category_key"] . "'";
if ($deals)
	$sql .= " AND products.old_price > products.price";
if ($best)
	$sql .= " AND products.purchase_count > 0";
if ($min !== "")
	$sql .= " AND products.price >= $min";
if ($max !== "")
	$sql .= " AND products.price <= $max";
if ($instock)
	$sql .= " AND products.stock_quantity > 0";
if ($q != "")
	$sql .= " AND products.name LIKE ?";

$sql .= " GROUP BY products.id";

if ($best || $sort == "best")
	$sql .= " ORDER BY products.purchase_count DESC, products.name";
else if ($sort == "price_asc")
	$sql .= " ORDER BY products.price";
else if ($sort == "price_desc")
	$sql .= " ORDER BY products.price DESC";
else if ($sort == "newest")
	$sql .= " ORDER BY products.id DESC";
else if ($sort == "rating")
	$sql .= " ORDER BY avg_rating DESC, review_count DESC";
else
	$sql .= " ORDER BY products.id";

if ($q != "")
{
	$stmt = mysqli_prepare($con, $sql);
	$like = "%" . $q . "%";
	mysqli_stmt_bind_param($stmt, "s", $like);
	mysqli_stmt_execute($stmt);
	$result = mysqli_stmt_get_result($stmt);
}
else
{
	$result = mysqli_query($con, $sql);
}
$count = mysqli_num_rows($result);

$title = $heading;
include("header.php");
?>

<div class="page-banner">
	<h1><?php echo htmlspecialchars($heading); ?></h1>
	<p><?php echo $line; ?></p>
</div>

<section class="product-section">
	<div class="filter-row">
		<?php if ($category) { ?>
			<a class="chip<?php if (!$subcategory) echo " active"; ?>" href="shop.php?cat=<?php echo $category["category_key"]; ?>">All</a>
			<?php
			$parent = $category["id"];
			$subs = mysqli_query($con, "SELECT * FROM categories WHERE parent_id = $parent ORDER BY id");
			while ($s = mysqli_fetch_assoc($subs))
			{
				$class = "chip";
				if ($subcategory && $subcategory["id"] == $s["id"])
					$class = "chip active";
				echo "<a class='$class' href='shop.php?cat=" . $category["category_key"] . "&sub=" . $s["category_key"] . "'>" . htmlspecialchars($s["label"]) . "</a>";
			}
			?>
		<?php } else if (!$best && !$deals && $q == "") { ?>
			<a class="chip active" href="shop.php">All</a>
			<?php
			$tops = mysqli_query($con, "SELECT * FROM categories WHERE parent_id IS NULL ORDER BY id");
			while ($t = mysqli_fetch_assoc($tops))
			{
				echo "<a class='chip' href='shop.php?cat=" . $t["category_key"] . "'>" . htmlspecialchars($t["label"]) . "</a>";
			}
			?>
		<?php } ?>
	</div>

	<?php if (!$best) { ?>
		<form class="shop-toolbar" method="get" action="shop.php">
			<input type="hidden" name="cat" value="<?php echo htmlspecialchars($cat); ?>">
			<input type="hidden" name="sub" value="<?php echo htmlspecialchars($sub); ?>">
			<input type="hidden" name="q" value="<?php echo htmlspecialchars($q); ?>">
			<?php if ($deals) { ?><input type="hidden" name="deals" value="1"><?php } ?>
			<label class="shop-toolbar-item">Sort by
				<select name="sort" onchange="this.form.submit()">
					<option value="featured">Featured</option>
					<option value="price_asc" <?php if ($sort == "price_asc") echo "selected"; ?>>Price: Low to High</option>
					<option value="price_desc" <?php if ($sort == "price_desc") echo "selected"; ?>>Price: High to Low</option>
					<option value="newest" <?php if ($sort == "newest") echo "selected"; ?>>Newest</option>
					<option value="best" <?php if ($sort == "best") echo "selected"; ?>>Best Selling</option>
					<option value="rating" <?php if ($sort == "rating") echo "selected"; ?>>Top Rated</option>
				</select>
			</label>
			<label class="shop-toolbar-item">Price (RM)
				<input type="number" name="min" min="0" step="1" placeholder="Min" value="<?php echo $min; ?>">
				<span>to</span>
				<input type="number" name="max" min="0" step="1" placeholder="Max" value="<?php echo $max; ?>">
			</label>
			<label class="shop-toolbar-item shop-toolbar-check">
				<input type="checkbox" name="instock" value="1" <?php if ($instock) echo "checked"; ?>> In stock only
			</label>
			<button type="submit" class="btn btn-sm">Apply</button>
			<span class="shop-toolbar-count"><?php echo $count; if ($count == 1) echo " product"; else echo " products"; ?></span>
		</form>
	<?php } ?>

	<div class="product-grid">
		<?php
		if ($count == 0)
		{
			echo "<div class='empty-state'><h3>No products found</h3><p>Try another word or clear the filters. <a href='shop.php'>See all products</a></p></div>";
		}

		$rank = 1;
		while ($p = mysqli_fetch_assoc($result))
		{
			if ($best)
				product_card($p, "#" . $rank . " Best Seller");
			else
				product_card($p);
			$rank++;
		}
		?>
	</div>
</section>

<?php include("footer.php"); ?>
