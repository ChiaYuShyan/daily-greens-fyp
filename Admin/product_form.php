<?php
include("check.php");

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
$error = "";

$p = array("name" => "", "category" => "", "subcategory" => "", "price" => "", "old_price" => "", "cost_price" => "",
           "stock_quantity" => "", "pack_size" => "", "pack_unit" => "", "expiry_date" => "", "description" => "", "facts" => "", "image" => "");
if ($id > 0)
{
	$p = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM products WHERE id = $id AND is_deleted = 0"));
	if (!$p)
	{
		header("Location: products.php");
		exit();
	}
}

if (isset($_POST["savebtn"]))
{
	$name = trim($_POST["name"]);
	$parts = explode("|", $_POST["category"]);
	$category = $parts[0];
	$subcategory = "";
	if (count($parts) == 2)
		$subcategory = $parts[1];
	$price = (float)$_POST["price"];
	$old_price = (float)$_POST["old_price"];
	$cost_price = (float)$_POST["cost_price"];
	$stock = (int)$_POST["stock_quantity"];
	$pack_size = (float)$_POST["pack_size"];
	$pack_unit = $_POST["pack_unit"];
	$expiry_date = isset($_POST["expiry_date"]) ? trim($_POST["expiry_date"]) : "";
	$description = trim($_POST["description"]);
	$facts = trim($_POST["facts"]);

	if ($old_price <= $price)
		$old_price = 0;
	if ($stock < 0)
		$stock = 0;
	if ($cost_price < 0)
		$cost_price = 0;
	if ($pack_size <= 0)
		$pack_unit = "";

	$stmt = mysqli_prepare($con, "SELECT id FROM products WHERE name = ? AND id <> ? AND is_deleted = 0");
	mysqli_stmt_bind_param($stmt, "si", $name, $id);
	mysqli_stmt_execute($stmt);
	$same_name = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
	mysqli_stmt_close($stmt);

	if ($name == "" || strlen($name) > 150)
		$error = "Please fill in a name (max 150 characters).";
	else if (!money_ok($_POST["price"]) || $price <= 0 || $price > 99999)
		$error = "The price must be a number from RM 0.01 to RM 99999, e.g. 12.50.";
	else if ($_POST["old_price"] != "" && (!money_ok($_POST["old_price"]) || $old_price > 99999))
		$error = "The old price must be a number up to RM 99999, or empty.";
	else if (!money_ok($_POST["cost_price"]) || $cost_price > 99999)
		$error = "The cost price must be a number up to RM 99999, e.g. 7.50.";
	else if (!whole_ok($_POST["stock_quantity"]) || $stock > 100000)
		$error = "The stock must be a whole number from 0 to 100000.";
	else if ($_POST["pack_size"] != "" && (!money_ok($_POST["pack_size"]) || $pack_size > 99999))
		$error = "The pack size must be a number, or empty.";
	else if ($pack_size > 0 && $_POST["pack_unit"] == "")
		$error = "Please choose a unit for the pack size.";
	else if ($category == "")
		$error = "Please choose a category.";
	else if ($expiry_date != "" && (!preg_match("/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/", $expiry_date) || !checkdate((int)substr($expiry_date, 5, 2), (int)substr($expiry_date, 8, 2), (int)substr($expiry_date, 0, 4))))
		$error = "Please choose a valid expiry date from the calendar.";
	else if (strlen($description) > 1000 || strlen($facts) > 500)
		$error = "Please keep the description under 1000 and the facts under 500 characters.";
	else if ($same_name)
		$error = "A product named \"" . htmlspecialchars($name) . "\" already exists.";
	else
	{
		$image = upload_photo($_FILES["image"], "product_photos");
		if ($image == "error")
			$error = "The photo must be a JPG, PNG or WEBP under 5MB.";
		else if ($id == 0 && $image == "")
			$error = "Please choose a photo for the new product.";
	}

	if ($error == "")
	{
		$stmt = mysqli_prepare($con, "UPDATE products SET name = CONCAT(name, ' (deleted #', id, ')') WHERE name = ? AND is_deleted = 1");
		mysqli_stmt_bind_param($stmt, "s", $name);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);

		$exp_save = null;
		if ($expiry_date != "")
			$exp_save = $expiry_date;

		if ($id > 0)
		{
			if ($image == "")
				$image = $p["image"];
			$sql = "UPDATE products SET name = ?, category = ?, subcategory = ?, price = ?, old_price = ?, cost_price = ?, stock_quantity = ?,
			        pack_size = ?, pack_unit = ?, expiry_date = ?, description = ?, facts = ?, image = ? WHERE id = ?";
			$stmt = mysqli_prepare($con, $sql);
			mysqli_stmt_bind_param($stmt, "sssdddidsssssi", $name, $category, $subcategory, $price, $old_price, $cost_price, $stock, $pack_size, $pack_unit, $exp_save, $description, $facts, $image, $id);
			mysqli_stmt_execute($stmt);
			mysqli_stmt_close($stmt);

			send_stock_alerts($con, $id);
			log_admin($con, "Edit product", $name . ": RM " . number_format($price, 2) . ", stock " . $stock);
			admin_message($name . " saved.");
		}
		else
		{
			$sql = "INSERT INTO products (name, category, subcategory, price, old_price, cost_price, stock_quantity, pack_size, pack_unit, expiry_date, description, facts, image)
			        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
			$stmt = mysqli_prepare($con, $sql);
			mysqli_stmt_bind_param($stmt, "sssdddidsssss", $name, $category, $subcategory, $price, $old_price, $cost_price, $stock, $pack_size, $pack_unit, $exp_save, $description, $facts, $image);
			mysqli_stmt_execute($stmt);
			mysqli_stmt_close($stmt);

			log_admin($con, "Add product", $name . ": RM " . number_format($price, 2) . ", stock " . $stock);
			admin_message($name . " added.");
		}
		header("Location: products.php");
		exit();
	}

	$p = $_POST;
	$p["category"] = $category;
	$p["subcategory"] = $subcategory;
	$p["image"] = "";
}

$tops = mysqli_query($con, "SELECT * FROM categories WHERE parent_id IS NULL ORDER BY id");

$page_title = "Product";
$admin_page = "products";
include("header.php");
?>

<div class="admin-topbar">
	<div>
		<h1><?php if ($id > 0) echo "Edit Product"; else echo "Add Product"; ?></h1>
		<p><a href="products.php">&larr; Back to Products</a></p>
	</div>
</div>

<div class="admin-card">
	<?php if ($error != "") { ?><p class="error-banner"><?php echo $error; ?></p><?php } ?>

	<form method="post" enctype="multipart/form-data">
		<div class="field-row">
			<div class="field"><label>Name</label><input type="text" name="name" maxlength="150" value="<?php echo htmlspecialchars($p["name"]); ?>"></div>
			<div class="field">
				<label>Category</label>
				<select name="category">
					<option value="">Choose...</option>
					<?php
					while ($top = mysqli_fetch_assoc($tops))
					{
						echo "<optgroup label='" . htmlspecialchars($top["label"]) . "'>";
						$value = $top["category_key"];
						$selected = "";
						if ($p["category"] == $value && $p["subcategory"] == "")
							$selected = "selected";
						echo "<option value='$value' $selected>" . htmlspecialchars($top["label"]) . " (no subcategory)</option>";

						$parent = $top["id"];
						$subs = mysqli_query($con, "SELECT * FROM categories WHERE parent_id = $parent ORDER BY id");
						while ($sub = mysqli_fetch_assoc($subs))
						{
							$value = $top["category_key"] . "|" . $sub["category_key"];
							$selected = "";
							if ($p["category"] == $top["category_key"] && $p["subcategory"] == $sub["category_key"])
								$selected = "selected";
							echo "<option value='$value' $selected>" . htmlspecialchars($top["label"]) . " / " . htmlspecialchars($sub["label"]) . "</option>";
						}
						echo "</optgroup>";
					}
					?>
				</select>
			</div>
		</div>

		<div class="field-row">
			<div class="field"><label>Price (RM)</label><input type="number" name="price" step="0.01" min="0" value="<?php echo htmlspecialchars($p["price"]); ?>"></div>
			<div class="field"><label>Old Price Before Sale (RM, optional)</label><input type="number" name="old_price" step="0.01" min="0" value="<?php if ($p["old_price"] > 0) echo htmlspecialchars($p["old_price"]); ?>"></div>
			<div class="field"><label>Cost Price (RM)</label><input type="number" name="cost_price" step="0.01" min="0" value="<?php echo htmlspecialchars($p["cost_price"]); ?>"></div>
			<div class="field"><label>Stock</label><input type="number" name="stock_quantity" min="0" value="<?php echo htmlspecialchars($p["stock_quantity"]); ?>"></div>
		</div>

		<div class="field-row">
			<div class="field"><label>Pack Size (optional)</label><input type="number" name="pack_size" step="0.01" min="0" value="<?php if ($p["pack_size"] > 0) echo htmlspecialchars((string)($p["pack_size"] + 0)); ?>"></div>
			<div class="field">
				<label>Unit</label>
				<select name="pack_unit">
					<?php
					$units = array("", "g", "kg", "ml", "L", "pcs");
					foreach ($units as $u)
					{
						$selected = "";
						if ($p["pack_unit"] == $u)
							$selected = "selected";
						echo "<option value='$u' $selected>" . ($u == "" ? "-" : $u) . "</option>";
					}
					?>
				</select>
			</div>
			<div class="field">
				<label>Best Before / Expiry Date (optional)</label>
				<input type="date" name="expiry_date" value="<?php if ($p["expiry_date"] != null) echo htmlspecialchars($p["expiry_date"]); ?>">
			</div>
			<div class="field">
				<label>Photo<?php if ($id > 0) echo " (leave empty to keep the old one)"; ?></label>
				<input type="file" name="image" accept="image/*">
			</div>
		</div>
		<?php if ($p["image"] != "") { ?><p class="admin-photo-preview"><img class="thumb" src="../<?php echo $p["image"]; ?>" alt="" style="width:80px;"></p><?php } ?>

		<div class="field"><label>Description</label><textarea name="description" maxlength="1000"><?php echo htmlspecialchars($p["description"]); ?></textarea></div>
		<div class="field">
			<label>Facts (one per line, e.g. "Origin: Imported")</label>
			<textarea name="facts" maxlength="500"><?php echo htmlspecialchars($p["facts"]); ?></textarea>
		</div>

		<div class="admin-form-buttons">
			<button type="submit" name="savebtn" class="btn">Save Product</button>
			<a class="btn btn-outline" href="products.php">Cancel</a>
		</div>
	</form>
</div>

<?php include("footer.php"); ?>
