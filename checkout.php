<?php
include("dataconnection.php");
include("functions.php");

need_login();

if (isset($_GET["use_voucher"]))
{
	$picked_code = strtoupper(trim($_GET["use_voucher"]));
	if (preg_match("/^[A-Z0-9_]{3,40}$/", $picked_code))
		$_SESSION["picked_voucher"] = $picked_code;
}

$sql = "SELECT cart_items.*, products.name, products.price, products.image, products.stock_quantity, products.expiry_date, products.is_active, products.is_deleted
        FROM cart_items JOIN products ON products.id = cart_items.product_id
        WHERE cart_items.customer_id = $customer_id AND cart_items.is_selected = 1 ORDER BY cart_items.id";
$result = mysqli_query($con, $sql);

$items = array();
$subtotal = 0;
$item_count = 0;
while ($row = mysqli_fetch_assoc($result))
{
	$items[] = $row;
	$subtotal += $row["price"] * $row["qty"];
	$item_count += $row["qty"];
}
$subtotal = round($subtotal, 2);

if (count($items) == 0)
{
	if (isset($_GET["use_voucher"]) && isset($_SESSION["picked_voucher"]))
		toast("Voucher " . $_SESSION["picked_voucher"] . " saved! Add items to your cart to use it.");
	header("Location: cart.php");
	exit();
}

foreach ($items as $item)
{
	if ($item["is_active"] == 0 || $item["is_deleted"] == 1 || $item["stock_quantity"] <= 0 || $item["qty"] > $item["stock_quantity"] || is_expired($item))
	{
		toast("Some items in your cart are out of stock. Please update your cart first.");
		header("Location: cart.php");
		exit();
	}
}

$me_row = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM customers WHERE id = $customer_id"));

if (!isset($_POST["shipping"]))
{
	mysqli_query($con, "DELETE FROM orders WHERE customer_id = $customer_id AND status = 'Pending Payment'");

	$pending_shipping = 6.90;
	if ($subtotal >= 80)
		$pending_shipping = 0;
	$pending_total = round($subtotal + $pending_shipping, 2);

	$code = new_order_code($con);
	$sql = "INSERT INTO orders (order_code, customer_name, customer_id, payment_method, total, shipping, item_count, status) VALUES (?, ?, ?, '', ?, ?, ?, 'Pending Payment')";
	$stmt = mysqli_prepare($con, $sql);
	mysqli_stmt_bind_param($stmt, "ssiddi", $code, $me_row["name"], $customer_id, $pending_total, $pending_shipping, $item_count);
	mysqli_stmt_execute($stmt);
	$pending_id = mysqli_insert_id($con);
	mysqli_stmt_close($stmt);

	foreach ($items as $item)
	{
		$stmt = mysqli_prepare($con, "INSERT INTO order_items (order_id, product_id, product_name, price, qty) VALUES (?, ?, ?, ?, ?)");
		mysqli_stmt_bind_param($stmt, "iisdi", $pending_id, $item["product_id"], $item["name"], $item["price"], $item["qty"]);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
	}
}

$shipping_method = isset($_POST["shipping"]) ? $_POST["shipping"] : "delivery";
if ($shipping_method != "pickup")
	$shipping_method = "delivery";

$banks = array("Maybank2u", "CIMB Clicks", "Public Bank (PBe)", "RHB Now", "Hong Leong Connect", "AmOnline", "Bank Islam");
$fpx_bank = isset($_POST["fpx_bank"]) ? $_POST["fpx_bank"] : "";

$payment_methods = array("Online Banking (FPX)", "Credit / Debit Card", "TNG eWallet", "GrabPay", "Wallet Balance");
$payment = isset($_POST["payment"]) ? $_POST["payment"] : "Online Banking (FPX)";
if (!in_array($payment, $payment_methods))
	$payment = "Online Banking (FPX)";
$is_fpx = $payment == "Online Banking (FPX)";

$card_name = isset($_POST["card_name"]) ? trim($_POST["card_name"]) : "";
$card_number = isset($_POST["card_number"]) ? str_replace(" ", "", $_POST["card_number"]) : "";
$card_expiry = isset($_POST["card_expiry"]) ? trim($_POST["card_expiry"]) : "";
$card_cvv = isset($_POST["card_cvv"]) ? trim($_POST["card_cvv"]) : "";
$is_card = $payment == "Credit / Debit Card";

$addresses = array();
$address_result = mysqli_query($con, "SELECT * FROM customer_addresses WHERE customer_id = $customer_id ORDER BY is_default DESC, id");
while ($a = mysqli_fetch_assoc($address_result))
{
	$addresses[] = $a;
}
$address_id = isset($_POST["address_id"]) ? (int)$_POST["address_id"] : 0;
if ($address_id == 0 && count($addresses) > 0)
	$address_id = $addresses[0]["id"];
$address = null;
foreach ($addresses as $a)
{
	if ($a["id"] == $address_id)
		$address = $a;
}

$voucher_code = isset($_POST["voucher_code"]) ? $_POST["voucher_code"] : "";
if (!isset($_POST["shipping"]) && isset($_SESSION["picked_voucher"]))
{
	$voucher_code = $_SESSION["picked_voucher"];
	unset($_SESSION["picked_voucher"]);
}
if (isset($_POST["voucher_other"]) && trim($_POST["voucher_other"]) != "")
	$voucher_code = strtoupper(trim($_POST["voucher_other"]));

$voucher_message = "";
$discount = 0;
$voucher_id = 0;
if ($voucher_code != "")
{
	$check = check_voucher($con, $voucher_code, $customer_id, $subtotal);
	$voucher_message = $check["message"];
	if ($check["ok"])
	{
		$discount = $check["discount"];
		$voucher_id = $check["id"];
	}
}

$shipping_fee = 6.90;
if ($shipping_method == "pickup" || $subtotal >= 80)
	$shipping_fee = 0;

$total = round($subtotal - $discount + $shipping_fee, 2);
$balance = wallet_balance($con, $customer_id);

$error = "";
if (isset($_POST["placebtn"]))
{
	if ($shipping_method == "delivery" && !$address)
		$error = "Please add a delivery address first (or choose Self Pick-up).";
	else if ($voucher_code != "" && $voucher_id == 0)
		$error = $voucher_message;
	else if ($is_fpx && !in_array($fpx_bank, $banks))
		$error = "Please choose your bank for FPX payment.";
	else if ($is_card && !name_ok($card_name))
		$error = "Please enter the name on your card (letters only).";
	else if ($is_card && !preg_match("/^[0-9]{16}$/", $card_number))
		$error = "The card number must be 16 numbers.";
	else if ($is_card && !preg_match("/^(0[1-9]|1[0-2])\/[0-9]{2}$/", $card_expiry))
		$error = "The expiry date must look like 08/28 (month/year).";
	else if ($is_card && substr($card_expiry, 3, 2) . substr($card_expiry, 0, 2) < date("ym"))
		$error = "This card has expired.";
	else if ($is_card && !preg_match("/^[0-9]{3}$/", $card_cvv))
		$error = "The CVV must be 3 numbers.";
	else if ($payment == "Wallet Balance" && $balance < $total)
		$error = "Your wallet balance (" . money($balance) . ") is not enough for this order (" . money($total) . "). Top up or choose another payment method.";
	else
	{
		foreach ($items as $item)
		{
			if ($item["is_active"] == 0 || $item["is_deleted"] == 1)
				$error = htmlspecialchars($item["name"]) . " is no longer on sale. Please remove it from your cart.";
			else if (is_expired($item))
				$error = htmlspecialchars($item["name"]) . " is currently out of stock. Please remove it from your cart.";
			else if ($item["qty"] > $item["stock_quantity"])
				$error = "Only " . $item["stock_quantity"] . " " . htmlspecialchars($item["name"]) . " left in stock. Please change the quantity in your cart.";
		}
	}

	if ($error == "")
	{
		$order_code = new_order_code($con);
		$payment_to_save = $payment;
		if ($is_fpx)
			$payment_to_save = "FPX (" . $fpx_bank . ")";

		if ($payment == "Wallet Balance")
		{
			if (!wallet_add($con, $customer_id, -$total, "Payment", "Order #" . $order_code))
			{
				$error = "Your wallet balance is not enough for this order. Please top up or choose another payment method.";
			}
		}
	}

	if ($error == "")
	{
		$name = $me_row["name"];
		$addr = "";
		$city = "";
		$postcode = "";
		$phone = "";
		if ($shipping_method == "delivery")
		{
			$name = $address["full_name"];
			$addr = $address["address"];
			$city = $address["city"];
			$postcode = $address["postcode"];
			$phone = $address["phone"];
		}
		$code_to_save = null;
		if ($voucher_id > 0)
			$code_to_save = $voucher_code;

		$sql = "INSERT INTO orders (order_code, customer_name, customer_id, voucher_code, payment_method, shipping_method, address, city, postcode, phone, total, shipping, discount, item_count, status)
		        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Preparing')";
		$stmt = mysqli_prepare($con, $sql);
		mysqli_stmt_bind_param($stmt, "ssisssssssdddi", $order_code, $name, $customer_id, $code_to_save, $payment_to_save, $shipping_method, $addr, $city, $postcode, $phone, $total, $shipping_fee, $discount, $item_count);
		mysqli_stmt_execute($stmt);
		$order_id = mysqli_insert_id($con);
		mysqli_stmt_close($stmt);

		foreach ($items as $item)
		{
			$stmt = mysqli_prepare($con, "INSERT INTO order_items (order_id, product_id, product_name, price, qty) VALUES (?, ?, ?, ?, ?)");
			mysqli_stmt_bind_param($stmt, "iisdi", $order_id, $item["product_id"], $item["name"], $item["price"], $item["qty"]);
			mysqli_stmt_execute($stmt);
			mysqli_stmt_close($stmt);

			$qty = (int)$item["qty"];
			$product_id = (int)$item["product_id"];
			mysqli_query($con, "UPDATE products SET stock_quantity = stock_quantity - $qty, purchase_count = purchase_count + $qty WHERE id = $product_id AND stock_quantity >= $qty");
			if (mysqli_affected_rows($con) == 0)
				mysqli_query($con, "UPDATE products SET stock_quantity = 0, purchase_count = purchase_count + $qty WHERE id = $product_id");
			mysqli_query($con, "DELETE FROM cart_items WHERE id = " . (int)$item["id"]);
		}

		if ($voucher_id > 0)
			mysqli_query($con, "UPDATE vouchers SET times_used = times_used + 1 WHERE id = $voucher_id");

		$earned_points = (int)floor($total);
		if ($earned_points > 0)
			mysqli_query($con, "UPDATE customers SET points = points + $earned_points WHERE id = $customer_id");

		mysqli_query($con, "DELETE FROM orders WHERE customer_id = $customer_id AND status = 'Pending Payment'");

		$pts_msg = "";
		if ($earned_points > 0)
			$pts_msg = " You earned " . $earned_points . " loyalty points!";
		notify($con, $customer_id, "Order placed", "Thank you! Your order #" . $order_code . " (" . money($total) . ", " . payment_label($payment_to_save, $shipping_method) . ") has been placed." . $pts_msg . " We'll let you know when it's on its way.");

		header("Location: order_success.php?id=" . $order_id);
		exit();
	}
}

$title = "Checkout";
include("header.php");
?>

<div class="page-banner">
	<h1>Checkout</h1>
	<p>Choose delivery, a voucher and how you want to pay.</p>
</div>

<form method="post" class="checkout-page">
	<div class="checkout-main">

		<?php if ($error != "") { ?><p class="error-banner"><?php echo $error; ?></p><?php } ?>

		<div class="checkout-card">
			<h2>Delivery</h2>
			<label class="radio-line"><input type="radio" name="shipping" value="delivery" <?php if ($shipping_method == "delivery") echo "checked"; ?> onchange="keepPlace(); this.form.submit()"> Home delivery (Melaka only, free from RM80)</label>
			<label class="radio-line"><input type="radio" name="shipping" value="pickup" <?php if ($shipping_method == "pickup") echo "checked"; ?> onchange="keepPlace(); this.form.submit()"> Self Pick-up at our shop (free)</label>

			<?php if ($shipping_method == "delivery") { ?>
				<h3>Deliver to</h3>
				<?php if (count($addresses) == 0) { ?>
					<div class="checkout-no-addr">
						<p>You have no saved delivery address yet.</p>
						<a class="btn btn-sm" href="addresses.php?back=checkout">+ Add Delivery Address</a>
					</div>
				<?php } ?>
				<?php foreach ($addresses as $a) { ?>
					<label class="radio-line address-option">
						<input type="radio" name="address_id" value="<?php echo $a["id"]; ?>" <?php if ($a["id"] == $address_id) echo "checked"; ?>>
						<span>
							<strong><?php echo htmlspecialchars($a["full_name"]); ?></strong> · <?php echo htmlspecialchars($a["phone"]); ?><br>
							<?php echo htmlspecialchars($a["address"]); ?>, <?php echo $a["postcode"]; ?> <?php echo htmlspecialchars($a["city"]); ?>
							<?php if ($a["is_default"] == 1) echo "<span class='default-tag'>Default</span>"; ?>
						</span>
					</label>
				<?php } ?>
				<?php if (count($addresses) > 0) { ?>
					<div class="checkout-addr-actions">
						<a class="checkout-addr-btn" href="addresses.php?back=checkout">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
							<span>+ Add or Manage Addresses</span>
						</a>
					</div>
				<?php } ?>
			<?php } else { ?>
				<p class="pickup-note">Pick up at <strong>Daily Greens, Ixora, Bukit Beruang, 75450 Melaka</strong> (Mon-Sat, 9am-6pm). We will tell you when it is ready.</p>
			<?php } ?>
		</div>

		<div class="checkout-card">
			<h2>Voucher</h2>
			<div class="voucher-list">
				<label class="radio-line"><input type="radio" name="voucher_code" value="" <?php if ($voucher_code == "") echo "checked"; ?> onchange="keepPlace(); this.form.submit()"> No voucher</label>
				<?php
				$today = date("Y-m-d");
				$vouchers = mysqli_query($con, "SELECT * FROM vouchers WHERE is_active = 1 AND times_used < usage_limit
				                                AND (starts_at IS NULL OR starts_at <= '$today') AND (ends_at IS NULL OR ends_at >= '$today')
				                                AND (customer_id IS NULL OR customer_id = $customer_id) ORDER BY customer_id DESC, discount_percent DESC");
				while ($v = mysqli_fetch_assoc($vouchers))
				{
					if ($v["customer_id"] == null && voucher_used_by($con, $v["code"], $customer_id))
						continue;
					$check = check_voucher($con, $v["code"], $customer_id, $subtotal);
				?>
					<label class="radio-line voucher-option<?php if (!$check["ok"]) echo " voucher-disabled"; ?>">
						<input type="radio" name="voucher_code" value="<?php echo $v["code"]; ?>" <?php if ($voucher_code == $v["code"]) echo "checked"; ?> <?php if (!$check["ok"]) echo "disabled"; ?> onchange="keepPlace(); this.form.submit()">
						<span>
							<span class="voucher-option-code"><?php echo $v["code"]; ?></span>
							<span class="voucher-option-meta"><?php echo htmlspecialchars($v["description"]); ?></span>
							<?php if (!$check["ok"]) { ?><span class="voucher-option-why"><?php echo $check["message"]; ?></span><?php } ?>
						</span>
					</label>
				<?php
				}
				?>
			</div>
			<div class="voucher-row">
				<input type="text" name="voucher_other" placeholder="Or type a voucher code" value="">
				<button type="submit" name="updatebtn" class="btn btn-outline" onclick="keepPlace()">Apply</button>
			</div>
			<?php if ($voucher_message != "") { ?>
				<p class="voucher-message<?php if ($voucher_id == 0) echo " voucher-message-error"; ?>"><?php echo htmlspecialchars($voucher_code) . ": " . $voucher_message; ?></p>
			<?php } ?>
		</div>

		<div class="checkout-card">
			<h2>Payment</h2>
			<?php foreach ($payment_methods as $m) { ?>
				<label class="radio-line">
					<input type="radio" name="payment" value="<?php echo $m; ?>" <?php if ($payment == $m) echo "checked"; ?> onchange="showCardBox(this.value)">
					<?php
					echo $m;
					if ($m == "Wallet Balance")
						echo " (you have " . money($balance) . ")";
					?>
				</label>
			<?php } ?>
			<div id="fpx-box" class="checkout-card-box" <?php if (!$is_fpx) echo "style='display:none'"; ?>>
				<div class="field">
					<label for="fpx_bank">Choose Your Bank (FPX)</label>
					<select name="fpx_bank" id="fpx_bank">
						<option value="">-- Select a bank --</option>
						<?php foreach ($banks as $b) { ?>
							<option value="<?php echo htmlspecialchars($b); ?>" <?php if ($fpx_bank == $b) echo "selected"; ?>><?php echo htmlspecialchars($b); ?></option>
						<?php } ?>
					</select>
				</div>
				<p class="form-note">This is a simulated FPX payment &ndash; no real money is taken.</p>
			</div>
			<div id="card-box" class="checkout-card-box" <?php if (!$is_card) echo "style='display:none'"; ?>>
				<div class="field"><label for="card_name">Name on Card</label><input type="text" name="card_name" id="card_name" maxlength="100" value="<?php echo htmlspecialchars($card_name); ?>"></div>
				<div class="field"><label for="card_number">Card Number (16 numbers)</label><input type="text" name="card_number" id="card_number" maxlength="19" placeholder="1234 5678 9012 3456" value="<?php echo htmlspecialchars($card_number); ?>"></div>
				<div class="field-row">
					<div class="field"><label for="card_expiry">Expiry (MM/YY)</label><input type="text" name="card_expiry" id="card_expiry" maxlength="5" placeholder="08/28" value="<?php echo htmlspecialchars($card_expiry); ?>"></div>
					<div class="field"><label for="card_cvv">CVV</label><input type="password" name="card_cvv" id="card_cvv" maxlength="3" placeholder="123"></div>
				</div>
				<p class="form-note">This is a demo. Do not use a real card. The details are checked but not saved.</p>
			</div>
		</div>
	</div>

	<div class="checkout-aside"><div class="checkout-summary-card summary-box">
		<h3>Your Order</h3>
		<?php foreach ($items as $item) { ?>
			<div class="row"><span><?php echo htmlspecialchars($item["name"]); ?> ×<?php echo $item["qty"]; ?></span><span><?php echo money($item["price"] * $item["qty"]); ?></span></div>
		<?php } ?>
		<div class="row"><span>Subtotal</span><span><?php echo money($subtotal); ?></span></div>
		<?php if ($discount > 0) { ?><div class="row"><span>Voucher (<?php echo $voucher_code; ?>)</span><span>- <?php echo money($discount); ?></span></div><?php } ?>
		<div class="row"><span>Delivery</span><span><?php if ($shipping_fee == 0) echo "Free"; else echo money($shipping_fee); ?></span></div>
		<div class="row total"><span>Total</span><span><?php echo money($total); ?></span></div>
		<button type="submit" name="placebtn" class="btn btn-block">Place Order</button>
		<p class="form-note">Payments are simulated - no real money is taken.</p>
	</div></div>
</form>

<?php include("footer.php"); ?>
