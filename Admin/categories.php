<?php
include("check.php");

if (isset($_POST["addbtn"]))
{
	$label = ucfirst(trim($_POST["label"]));
	$parent_id = (int)$_POST["parent_id"];
	$key = strtolower(str_replace(" ", "_", $label));
	$key = preg_replace("/[^a-z0-9_]/", "", $key);

	if ($label == "" || strlen($label) > 60)
	{
		admin_message("Please enter a category name (max 60 characters).");
	}
	else if ($key == "")
	{
		admin_message("Please use letters or numbers in the category name.");
	}
	else
	{
		if ($parent_id > 0)
			$sql = "SELECT id FROM categories WHERE (label = ? OR category_key = ?) AND parent_id = $parent_id";
		else
			$sql = "SELECT id FROM categories WHERE (label = ? OR category_key = ?) AND parent_id IS NULL";
		$stmt = mysqli_prepare($con, $sql);
		mysqli_stmt_bind_param($stmt, "ss", $label, $key);
		mysqli_stmt_execute($stmt);
		$exists = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
		mysqli_stmt_close($stmt);

		if ($exists)
		{
			admin_message("That category already exists there.");
		}
		else
		{
			if ($parent_id > 0)
			{
				$stmt = mysqli_prepare($con, "INSERT INTO categories (category_key, label, parent_id) VALUES (?, ?, ?)");
				mysqli_stmt_bind_param($stmt, "ssi", $key, $label, $parent_id);
			}
			else
			{
				$stmt = mysqli_prepare($con, "INSERT INTO categories (category_key, label) VALUES (?, ?)");
				mysqli_stmt_bind_param($stmt, "ss", $key, $label);
			}
			mysqli_stmt_execute($stmt);
			mysqli_stmt_close($stmt);
			log_admin($con, "Add category", $label);
			admin_message("Category added.");
		}
	}
	header("Location: categories.php");
	exit();
}

if (isset($_POST["renamebtn"]))
{
	$id = (int)$_POST["id"];
	$label = ucfirst(trim($_POST["label"]));
	if ($label == "" || strlen($label) > 60)
	{
		admin_message("Please enter a name (max 60 characters).");
	}
	else if (!preg_match("/[A-Za-z0-9]/", $label))
	{
		admin_message("Please use letters or numbers in the category name.");
	}
	else
	{
		$old = mysqli_fetch_assoc(mysqli_query($con, "SELECT label, parent_id FROM categories WHERE id = $id"));
		if (!$old)
		{
			admin_message("Category not found.");
			header("Location: categories.php");
			exit();
		}

		if ($old["parent_id"] == null)
			$sql = "SELECT id FROM categories WHERE label = ? AND id <> ? AND parent_id IS NULL";
		else
			$sql = "SELECT id FROM categories WHERE label = ? AND id <> ? AND parent_id = " . $old["parent_id"];
		$stmt = mysqli_prepare($con, $sql);
		mysqli_stmt_bind_param($stmt, "si", $label, $id);
		mysqli_stmt_execute($stmt);
		$exists = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
		mysqli_stmt_close($stmt);

		if ($exists)
		{
			admin_message("Another category there already has that name.");
		}
		else
		{
			$stmt = mysqli_prepare($con, "UPDATE categories SET label = ? WHERE id = ?");
			mysqli_stmt_bind_param($stmt, "si", $label, $id);
			mysqli_stmt_execute($stmt);
			mysqli_stmt_close($stmt);
			log_admin($con, "Rename category", $old["label"] . " renamed to " . $label);
			admin_message("Category renamed.");
		}
	}
	header("Location: categories.php");
	exit();
}

if (isset($_GET["delete"]))
{
	$id = (int)$_GET["delete"];
	$cat = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM categories WHERE id = $id"));
	if (!$cat)
	{
		admin_message("Category not found.");
		header("Location: categories.php");
		exit();
	}
	$key = $cat["category_key"];

	$children = mysqli_num_rows(mysqli_query($con, "SELECT id FROM categories WHERE parent_id = $id"));
	if ($cat["parent_id"] == null)
	{
		$products = mysqli_num_rows(mysqli_query($con, "SELECT id FROM products WHERE category = '$key' AND is_deleted = 0"));
	}
	else
	{
		$parent = mysqli_fetch_assoc(mysqli_query($con, "SELECT category_key FROM categories WHERE id = " . $cat["parent_id"]));
		$parent_key = $parent["category_key"];
		$products = mysqli_num_rows(mysqli_query($con, "SELECT id FROM products WHERE category = '$parent_key' AND subcategory = '$key' AND is_deleted = 0"));
	}

	if ($children > 0)
		admin_message($cat["label"] . " still has subcategories under it - delete those first.");
	else if ($products > 0)
		admin_message($cat["label"] . " still has " . $products . " product(s) in it - move or delete those first.");
	else
	{
		mysqli_query($con, "DELETE FROM categories WHERE id = $id");
		log_admin($con, "Delete category", $cat["label"]);
		admin_message("Category deleted.");
	}
	header("Location: categories.php");
	exit();
}

$tops = mysqli_query($con, "SELECT * FROM categories WHERE parent_id IS NULL ORDER BY id");

$page_title = "Categories";
$admin_page = "categories";
include("header.php");
?>

<div class="admin-topbar">
	<div>
		<h1>Categories</h1>
		<p>Big categories and their subcategories. The number is how many products are in it.</p>
	</div>
</div>

<div class="admin-card">
		<h2>All Categories</h2>
		<?php
		$all_tops = array();
		while ($top = mysqli_fetch_assoc($tops))
		{
			$all_tops[] = $top;
			$key = $top["category_key"];
			$count = mysqli_num_rows(mysqli_query($con, "SELECT id FROM products WHERE category = '$key' AND is_deleted = 0"));
		?>
			<div class="category-tree-node">
				<form method="post" class="category-row">
					<input type="hidden" name="id" value="<?php echo $top["id"]; ?>">
					<input type="text" name="label" value="<?php echo htmlspecialchars($top["label"]); ?>">
					<span class="category-count"><?php echo $count; ?> products</span>
					<button type="submit" name="renamebtn" class="btn btn-outline btn-sm">Rename</button>
					<a class="btn btn-danger btn-sm" href="categories.php?delete=<?php echo $top["id"]; ?>" onclick="return confirm('Delete this category?')">Delete</a>
				</form>
				<div class="category-tree">
					<?php
					$parent = $top["id"];
					$subs = mysqli_query($con, "SELECT * FROM categories WHERE parent_id = $parent ORDER BY id");
					while ($sub = mysqli_fetch_assoc($subs))
					{
						$sub_key = $sub["category_key"];
						$sub_count = mysqli_num_rows(mysqli_query($con, "SELECT id FROM products WHERE category = '$key' AND subcategory = '$sub_key' AND is_deleted = 0"));
					?>
						<form method="post" class="category-row">
							<input type="hidden" name="id" value="<?php echo $sub["id"]; ?>">
							<input type="text" name="label" value="<?php echo htmlspecialchars($sub["label"]); ?>">
							<span class="category-count"><?php echo $sub_count; ?> products</span>
							<button type="submit" name="renamebtn" class="btn btn-outline btn-sm">Rename</button>
							<a class="btn btn-danger btn-sm" href="categories.php?delete=<?php echo $sub["id"]; ?>" onclick="return confirm('Delete this subcategory?')">Delete</a>
						</form>
					<?php
					}
					?>
				</div>
			</div>
		<?php
		}
		?>
</div>

<div class="admin-card">
		<h2>Add a Category</h2>
		<form method="post">
			<div class="field"><label for="label">Name</label><input type="text" name="label" id="label" maxlength="60" placeholder="e.g. Dried Fruit"></div>
			<div class="field">
				<label for="parent_id">Put it under</label>
				<select name="parent_id" id="parent_id">
					<option value="0">(a new big category)</option>
					<?php foreach ($all_tops as $top) { ?>
						<option value="<?php echo $top["id"]; ?>"><?php echo htmlspecialchars($top["label"]); ?></option>
					<?php } ?>
				</select>
			</div>
			<button type="submit" name="addbtn" class="btn">Add Category</button>
		</form>
</div>

<?php include("footer.php"); ?>
