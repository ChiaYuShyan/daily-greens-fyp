<?php
include("check.php");

if (isset($_GET["toggle"]))
{
	$id = (int)$_GET["toggle"];
	$p = mysqli_fetch_assoc(mysqli_query($con, "SELECT name, is_active FROM products WHERE id = $id AND is_deleted = 0"));
	if ($p)
	{
		mysqli_query($con, "UPDATE products SET is_active = 1 - is_active WHERE id = $id");
		if ($p["is_active"] == 0)
		{
			send_stock_alerts($con, $id);
			log_admin($con, "List product", $p["name"]);
		}
		else
		{
			log_admin($con, "Unlist product", $p["name"]);
		}
	}
	go_back("products.php");
}

if (isset($_GET["delete"]))
{
	$id = (int)$_GET["delete"];
	$p = mysqli_fetch_assoc(mysqli_query($con, "SELECT name FROM products WHERE id = $id AND is_deleted = 0"));
	if ($p)
	{
		mysqli_query($con, "UPDATE products SET is_deleted = 1 WHERE id = $id");
		mysqli_query($con, "DELETE FROM cart_items WHERE product_id = $id");
		log_admin($con, "Delete product", $p["name"]);
		admin_message($p["name"] . " deleted.");
	}
	go_back("products.php");
}

$search = isset($_GET["search"]) ? trim($_GET["search"]) : "";
$cat = isset($_GET["cat"]) ? $_GET["cat"] : "";
$stock = isset($_GET["stock"]) ? $_GET["stock"] : "";
$sort = isset($_GET["sort"]) ? $_GET["sort"] : "";

$order_by = "id";
if ($sort == "name")
	$order_by = "name";
else if ($sort == "price_low")
	$order_by = "price";
else if ($sort == "price_high")
	$order_by = "price DESC";
else if ($sort == "stock_low")
	$order_by = "stock_quantity";
else if ($sort == "stock_high")
	$order_by = "stock_quantity DESC";
else if ($sort == "sold")
	$order_by = "purchase_count DESC";
$page = isset($_GET["page"]) ? (int)$_GET["page"] : 1;
if ($page < 1)
	$page = 1;

$where = "is_deleted = 0";
if ($stock == "low")
	$where .= " AND stock_quantity < 10";
if ($stock == "out")
	$where .= " AND stock_quantity = 0";
if ($stock == "unlisted")
	$where .= " AND is_active = 0";
if ($stock == "expiring")
{
	$in_30_days = date("Y-m-d", strtotime("+30 days"));
	$where .= " AND is_active = 1 AND stock_quantity > 0 AND expiry_date IS NOT NULL AND expiry_date <= '$in_30_days'";
}

$categories = mysqli_query($con, "SELECT * FROM categories WHERE parent_id IS NULL ORDER BY id");
$cat_list = array();
while ($c = mysqli_fetch_assoc($categories))
{
	$cat_list[$c["category_key"]] = $c["label"];
	if ($cat == $c["category_key"])
		$where .= " AND category = '" . $c["category_key"] . "'";
}

$like = "%" . $search . "%";

$stmt = mysqli_prepare($con, "SELECT COUNT(*) AS n FROM products WHERE $where AND name LIKE ?");
mysqli_stmt_bind_param($stmt, "s", $like);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
$total = $row["n"];
$pages = ceil($total / 20);
$offset = ($page - 1) * 20;

$stmt = mysqli_prepare($con, "SELECT * FROM products WHERE $where AND name LIKE ? ORDER BY $order_by LIMIT 20 OFFSET $offset");
mysqli_stmt_bind_param($stmt, "s", $like);
mysqli_stmt_execute($stmt);
$products = mysqli_stmt_get_result($stmt);

$page_title = "Products";
$admin_page = "products";
include("header.php");
?>

<div class="admin-topbar">
	<div>
		<h1>Products</h1>
		<p>Every product in the shop. Unlisted products are hidden from shoppers.</p>
	</div>
	<a class="btn" href="product_form.php">+ Add Product</a>
</div>

<div class="admin-card">
	<form method="get" class="field-row admin-filter-row">
		<div class="field"><label>Search</label><input type="text" name="search" placeholder="Product name" value="<?php echo htmlspecialchars($search); ?>"></div>
		<div class="field">
			<label>Category</label>
			<select name="cat">
				<option value="">All categories</option>
				<?php foreach ($cat_list as $key => $label) { ?>
					<option value="<?php echo $key; ?>" <?php if ($cat == $key) echo "selected"; ?>><?php echo htmlspecialchars($label); ?></option>
				<?php } ?>
			</select>
		</div>
		<div class="field">
			<label>Show</label>
			<select name="stock">
				<option value="">All products</option>
				<option value="low" <?php if ($stock == "low") echo "selected"; ?>>Low stock (under 10)</option>
				<option value="out" <?php if ($stock == "out") echo "selected"; ?>>Out of stock</option>
				<option value="unlisted" <?php if ($stock == "unlisted") echo "selected"; ?>>Unlisted</option>
				<option value="expiring" <?php if ($stock == "expiring") echo "selected"; ?>>Expiring soon (30 days)</option>
			</select>
		</div>
		<div class="field">
			<label>Sort by</label>
			<select name="sort">
				<option value="">Oldest first</option>
				<option value="name" <?php if ($sort == "name") echo "selected"; ?>>Name (A-Z)</option>
				<option value="price_low" <?php if ($sort == "price_low") echo "selected"; ?>>Price: Low to High</option>
				<option value="price_high" <?php if ($sort == "price_high") echo "selected"; ?>>Price: High to Low</option>
				<option value="stock_low" <?php if ($sort == "stock_low") echo "selected"; ?>>Stock: Low to High</option>
				<option value="stock_high" <?php if ($sort == "stock_high") echo "selected"; ?>>Stock: High to Low</option>
				<option value="sold" <?php if ($sort == "sold") echo "selected"; ?>>Most Sold</option>
			</select>
		</div>
		<div class="field"><button type="submit" class="btn btn-sm">Search</button> <a class="btn btn-outline btn-sm" href="products.php">Clear</a></div>
	</form>

	<table class="admin-table admin-table-compact">
		<tr><th></th><th>Name</th><th>Category</th><th>Price</th><th>Cost</th><th>Stock</th><th>Sold</th><th>Status</th><th class="admin-actions-cell">Actions</th></tr>
		<?php while ($p = mysqli_fetch_assoc($products)) { ?>
			<tr <?php if ($p["is_active"] == 0) echo "class='admin-row-unlisted'"; ?>>
				<td><?php if ($p["image"] != "") { ?><img class="thumb" src="../<?php echo $p["image"]; ?>" alt=""><?php } ?></td>
				<td><a class="admin-product-link" href="../product.php?id=<?php echo $p["id"]; ?>" target="_blank"><?php echo htmlspecialchars($p["name"]); ?></a></td>
				<td><?php echo htmlspecialchars($p["category"]); ?><div class="admin-cell-sub"><?php echo htmlspecialchars($p["subcategory"]); ?></div></td>
				<td class="admin-money">
					RM <?php echo number_format($p["price"], 2); ?>
					<?php if ($p["old_price"] > $p["price"]) { ?><div class="admin-sale-line">was RM <?php echo number_format($p["old_price"], 2); ?></div><?php } ?>
				</td>
				<td>RM <?php echo number_format($p["cost_price"], 2); ?></td>
				<td><?php echo $p["stock_quantity"]; ?></td>
				<td><?php echo $p["purchase_count"]; ?></td>
				<td><?php if ($p["is_active"] == 1) echo "Listed"; else echo "Unlisted"; ?></td>
				<td class="admin-actions-cell">
					<div class="admin-actions">
						<a class="btn btn-sm" href="product_form.php?id=<?php echo $p["id"]; ?>">Edit</a>
						<a class="btn btn-outline btn-sm" href="products.php?toggle=<?php echo $p["id"]; ?>"><?php if ($p["is_active"] == 1) echo "Unlist"; else echo "List"; ?></a>
						<a class="btn btn-danger btn-sm" href="products.php?delete=<?php echo $p["id"]; ?>" onclick="return confirm('Delete this product?')">Delete</a>
					</div>
				</td>
			</tr>
		<?php } ?>
	</table>
	<?php if ($total == 0) echo "<p class='admin-empty'>No products found.</p>"; ?>

	<?php if ($pages > 1) { ?>
		<div class="admin-pager-bar">
			<span>Page <?php echo $page; ?> of <?php echo $pages; ?> (<?php echo $total; ?> products)</span>
			<span>
				<?php if ($page > 1) { ?><a class="btn btn-outline btn-sm" href="products.php?search=<?php echo urlencode($search); ?>&cat=<?php echo urlencode($cat); ?>&stock=<?php echo urlencode($stock); ?>&sort=<?php echo urlencode($sort); ?>&page=<?php echo $page - 1; ?>">Previous</a><?php } ?>
				<?php if ($page < $pages) { ?><a class="btn btn-outline btn-sm" href="products.php?search=<?php echo urlencode($search); ?>&cat=<?php echo urlencode($cat); ?>&stock=<?php echo urlencode($stock); ?>&sort=<?php echo urlencode($sort); ?>&page=<?php echo $page + 1; ?>">Next</a><?php } ?>
			</span>
		</div>
	<?php } ?>
</div>

<?php include("footer.php"); ?>
