<?php
include("dataconnection.php");
include("functions.php");

$goals = array(
	"family" => "Balanced Weekly Family Pack (All Categories)",
	"fresh_salad" => "Weight Loss & Fresh Salad (Fresh Produce First)",
	"immunity" => "Immunity & Wellness Boost (Supplements & Fresh)",
	"breakfast" => "Healthy Breakfast & Snacks (Snacks & Pantry)"
);

$budget_text = "60";
if (isset($_POST["budget"]))
	$budget_text = trim($_POST["budget"]);
else if (isset($_GET["budget"]))
	$budget_text = trim($_GET["budget"]);

$goal = "family";
if (isset($_POST["goal"]))
	$goal = $_POST["goal"];
else if (isset($_GET["goal"]))
	$goal = $_GET["goal"];
if (!isset($goals[$goal]))
	$goal = "family";

$error = "";
$picked = array();
$picked_total = 0;

if (isset($_POST["addallbtn"]))
{
	if ($customer_id == 0)
	{
		toast("Please log in to add the basket to your cart");
		header("Location: login.php?back=" . urlencode("planner.php?budget=" . urlencode($budget_text) . "&goal=" . urlencode($goal)));
		exit();
	}

	$ids = array();
	if (isset($_POST["product_ids"]))
		$ids = $_POST["product_ids"];
	$added = 0;
	foreach ($ids as $raw_id)
	{
		$pid = (int)$raw_id;
		$product = mysqli_fetch_assoc(mysqli_query($con, "SELECT id, stock_quantity, expiry_date FROM products WHERE id = $pid AND is_deleted = 0 AND is_active = 1"));
		if (!$product || $product["stock_quantity"] <= 0 || is_expired($product))
			continue;

		$row = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM cart_items WHERE customer_id = $customer_id AND product_id = $pid"));
		if ($row)
		{
			$qty = $row["qty"] + 1;
			if ($qty > $product["stock_quantity"])
				$qty = $product["stock_quantity"];
			mysqli_query($con, "UPDATE cart_items SET qty = $qty, is_selected = 1 WHERE id = " . $row["id"]);
		}
		else
		{
			mysqli_query($con, "INSERT INTO cart_items (customer_id, product_id, qty, is_selected) VALUES ($customer_id, $pid, 1, 1)");
		}
		$added++;
	}

	if ($added > 0)
		toast($added . " item(s) from your Smart Basket added to cart");
	header("Location: cart.php");
	exit();
}

$cat_labels = category_labels($con, true);
$today_str = date("Y-m-d");

$budget = round((float)$budget_text, 2);
if (!money_ok($budget_text) || $budget < 15 || $budget > 500)
{
	$error = "Please enter a budget between RM 15 and RM 500.";
}
else
{
	$sql = product_sql() . " AND products.stock_quantity > 0 AND (products.expiry_date IS NULL OR products.expiry_date >= '$today_str') GROUP BY products.id ORDER BY products.purchase_count DESC, products.price ASC";
	$result = mysqli_query($con, $sql);
	$preferred = array();
	$others = array();
	while ($p = mysqli_fetch_assoc($result))
	{
		if ($goal == "fresh_salad" && $p["category"] == "fresh")
			$preferred[] = $p;
		else if ($goal == "immunity" && ($p["category"] == "supplement" || $p["category"] == "fresh"))
			$preferred[] = $p;
		else if ($goal == "breakfast" && ($p["category"] == "snacks" || $p["category"] == "pantry"))
			$preferred[] = $p;
		else
			$others[] = $p;
	}
	$all = array();
	foreach ($preferred as $p)
	{
		$all[] = $p;
	}
	foreach ($others as $p)
	{
		$all[] = $p;
	}

	$used_ids = array();
	if ($goal == "family")
	{
		foreach (array("fresh", "pantry", "snacks", "supplement") as $cat_key)
		{
			foreach ($all as $p)
			{
				if ($p["category"] == $cat_key && !in_array($p["id"], $used_ids) && ($picked_total + $p["price"]) <= $budget)
				{
					$picked[] = $p;
					$used_ids[] = $p["id"];
					$picked_total = round($picked_total + $p["price"], 2);
					break;
				}
			}
		}
	}

	foreach ($all as $p)
	{
		if (count($picked) >= 8)
			break;
		if (in_array($p["id"], $used_ids))
			continue;
		if (($picked_total + $p["price"]) <= $budget)
		{
			$picked[] = $p;
			$used_ids[] = $p["id"];
			$picked_total = round($picked_total + $p["price"], 2);
		}
	}
}

$title = "Smart Budget Basket";
$active_cat = "planner";
include("header.php");
?>

<div class="page-banner">
	<h1>Smart Budget Basket</h1>
	<p>Enter your budget and health goal &ndash; we automatically pick an organic grocery basket for you.</p>
</div>

<section class="account-page planner-page">
	<div class="account-card">
		<?php if ($error != "") { ?><p class="error-banner"><?php echo $error; ?></p><?php } ?>
		<form method="post" class="field-row planner-form-row">
			<div class="field planner-budget-field">
				<label for="budget">Your Budget (RM 15 - RM 500)</label>
				<input type="number" name="budget" id="budget" min="15" max="500" step="1" value="<?php echo htmlspecialchars($budget_text); ?>">
			</div>
			<div class="field planner-goal-field">
				<label for="goal">Health Goal</label>
				<select name="goal" id="goal">
					<?php foreach ($goals as $key => $label) { ?>
						<option value="<?php echo $key; ?>" <?php if ($goal == $key) echo "selected"; ?>><?php echo htmlspecialchars($label); ?></option>
					<?php } ?>
				</select>
			</div>
			<div class="field">
				<button type="submit" name="buildbtn" class="btn">Build My Basket</button>
			</div>
		</form>
	</div>

	<?php if ($error == "" && count($picked) > 0) {
		$budget_pct = 0;
		if ($budget > 0)
			$budget_pct = round($picked_total / $budget * 100);
		if ($budget_pct > 100)
			$budget_pct = 100;
	?>
		<div class="account-card">
			<div class="planner-result-head">
				<div>
					<h2 class="planner-title">Recommended Basket (<?php echo count($picked); ?> items)</h2>
					<p class="wallet-note planner-subtitle">
						Goal: <strong><?php echo htmlspecialchars($goals[$goal]); ?></strong> &middot;
						Total: <strong><?php echo money($picked_total); ?></strong> / <?php echo money($budget); ?>
						(Saved <?php echo money($budget - $picked_total); ?> under budget)
					</p>
				</div>
				<form method="post">
					<input type="hidden" name="budget" value="<?php echo htmlspecialchars($budget_text); ?>">
					<input type="hidden" name="goal" value="<?php echo htmlspecialchars($goal); ?>">
					<?php foreach ($picked as $item) { ?>
						<input type="hidden" name="product_ids[]" value="<?php echo $item["id"]; ?>">
					<?php } ?>
					<button type="submit" name="addallbtn" class="btn">Add All <?php echo count($picked); ?> Items to Cart</button>
				</form>
			</div>

			<div class="free-ship planner-budget-bar">
				<div class="free-ship-text">Budget used: <strong><?php echo $budget_pct; ?>%</strong> (<?php echo money($picked_total); ?> of <?php echo money($budget); ?>)</div>
				<div class="free-ship-bar"><span style="width:<?php echo $budget_pct; ?>%"></span></div>
			</div>

			<table class="cart-table">
				<tr><th>Product</th><th>Category</th><th>Pack Size</th><th>Stock</th><th>Price</th></tr>
				<?php foreach ($picked as $item) {
					$cat_name = ucfirst($item["category"]);
					if (isset($cat_labels[$item["category"]]))
						$cat_name = $cat_labels[$item["category"]];
				?>
					<tr>
						<td>
							<div class="cart-item-name">
								<span class="thumb"><img src="<?php echo htmlspecialchars($item["image"]); ?>" alt=""></span>
								<span class="cart-item-detail">
									<a href="product.php?id=<?php echo $item["id"]; ?>"><?php echo htmlspecialchars($item["name"]); ?></a>
									<span class="cart-item-sub"><?php echo htmlspecialchars(substr($item["description"], 0, 80)); ?>...</span>
								</span>
							</div>
						</td>
						<td class="nowrap-cell"><?php echo htmlspecialchars($cat_name); ?></td>
						<td><?php if (pack_line($item) != "") echo pack_line($item); else echo "-"; ?></td>
						<td class="nowrap-cell"><?php echo $item["stock_quantity"]; ?> available</td>
						<td class="nowrap-cell"><strong><?php echo money($item["price"]); ?></strong></td>
					</tr>
				<?php } ?>
			</table>
		</div>
	<?php } else if ($error == "") { ?>
		<div class="account-card">
			<p class="wallet-note">No in-stock products fit this budget. Try increasing your budget.</p>
		</div>
	<?php } ?>
</section>

<?php include("footer.php"); ?>
