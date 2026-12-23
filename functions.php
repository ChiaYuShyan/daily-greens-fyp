<?php

function money($amount)
{
	return "RM " . number_format($amount, 2);
}

function stars_html($average)
{
	$width = round($average / 5 * 100);
	return "<span class='stars-average'>☆☆☆☆☆<span class='stars-average-fill' style='width:" . $width . "%'>★★★★★</span></span>";
}

function is_expired($p)
{
	return isset($p["expiry_date"]) && $p["expiry_date"] != null && $p["expiry_date"] != "" && $p["expiry_date"] < date("Y-m-d");
}

function expiry_badge_html($p)
{
	if (!isset($p["expiry_date"]) || $p["expiry_date"] == null || $p["expiry_date"] == "")
		return "";

	$days = (int)floor((strtotime($p["expiry_date"]) - strtotime(date("Y-m-d"))) / 86400);
	$date_text = date("j M Y", strtotime($p["expiry_date"]));
	if ($days < 0)
		return "";
	if ($days == 0)
		return " <span class='stock-tag stock-expiring'>Best before: Today</span>";
	if ($days <= 14)
		return " <span class='stock-tag stock-expiring'>Best before: " . $date_text . " (" . $days . " days left)</span>";
	return " <span class='stock-tag stock-fresh-date'>Best before: " . $date_text . "</span>";
}

function category_labels($con, $only_top = false)
{
	$labels = array();
	if (!$only_top)
	{
		$res_sub = mysqli_query($con, "SELECT category_key, label FROM categories WHERE parent_id IS NOT NULL ORDER BY id ASC");
		if ($res_sub)
		{
			while ($row = mysqli_fetch_assoc($res_sub))
			{
				$labels[$row["category_key"]] = $row["label"];
			}
		}
	}
	$res_top = mysqli_query($con, "SELECT category_key, label FROM categories WHERE parent_id IS NULL ORDER BY id ASC");
	if ($res_top)
	{
		while ($row = mysqli_fetch_assoc($res_top))
		{
			$labels[$row["category_key"]] = $row["label"];
		}
	}
	return $labels;
}

function star_text($rating)
{
	$text = "";
	for ($i = 1; $i <= 5; $i++)
	{
		if ($i <= $rating)
			$text .= "★";
		else
			$text .= "☆";
	}
	return $text;
}

function pack_line($p)
{
	$size = $p["pack_size"] + 0;
	$unit = $p["pack_unit"];
	$price = $p["price"];

	if ($size <= 0 || $unit == "")
		return "";

	if ($unit == "pcs" && $size == 1)
		return "1 pc";

	$text = $size . " " . $unit;
	if ($unit == "g")
		$text .= " · RM " . number_format($price / $size * 100, 2) . " / 100g";
	else if ($unit == "ml")
		$text .= " · RM " . number_format($price / $size * 100, 2) . " / 100ml";
	else if ($unit == "kg")
		$text .= " · RM " . number_format($price / $size, 2) . " / kg";
	else if ($unit == "L")
		$text .= " · RM " . number_format($price / $size, 2) . " / L";
	else if ($unit == "pcs")
		$text .= " · RM " . number_format($price / $size, 2) . " / pc";

	return $text;
}

function price_html($p)
{
	$html = money($p["price"]);
	if ($p["old_price"] > $p["price"])
	{
		$percent = round((1 - $p["price"] / $p["old_price"]) * 100);
		$html .= "<span class='old-price'>" . money($p["old_price"]) . "</span>";
		$html .= "<span class='discount-badge'>-" . $percent . "%</span>";
	}
	return $html;
}

function video_of($image)
{
	$video = str_replace(".jpg", ".mp4", $image);
	if ($video != $image && file_exists(__DIR__ . "/" . $video))
		return $video;
	return "";
}

function product_sql()
{
	return "SELECT products.*, AVG(reviews.rating) AS avg_rating, COUNT(reviews.id) AS review_count
	        FROM products
	        LEFT JOIN reviews ON reviews.product_id = products.id AND reviews.is_hidden = 0
	        WHERE products.is_deleted = 0 AND products.is_active = 1";
}

function product_card($p, $badge = "")
{
	global $favorite_ids;

	$expired = is_expired($p);
	$out_of_stock = $p["stock_quantity"] <= 0;
	$unavailable = $out_of_stock || $expired;
	$has_video = video_of($p["image"]) != "";
	?>
	<div class="product-card<?php if ($unavailable) echo " out-of-stock"; ?>">
		<?php if ($badge != "") { ?><span class="badge"><?php echo $badge; ?></span><?php } ?>
		<a class="product-link" href="product.php?id=<?php echo $p["id"]; ?>">
			<div class="product-thumb">
				<img src="<?php echo htmlspecialchars($p["image"]); ?>" alt="<?php echo htmlspecialchars($p["name"]); ?>">
				<?php if ($unavailable) { ?><span class="stock-badge">Out of Stock</span><?php } ?>
				<?php if ($has_video) { ?><span class="video-badge">&#9654; Video</span><?php } ?>
			</div>
			<div class="product-info">
				<h3><?php echo htmlspecialchars($p["name"]); ?></h3>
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
			</div>
		</a>
		<a class="fav-star<?php if (in_array($p["id"], $favorite_ids)) echo " active"; ?>" href="favorites.php?toggle=<?php echo $p["id"]; ?>" title="Favorite">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="M12 2.8 14.8 9 21.6 9.8 16.6 14.3 18 21 12 17.5 6 21 7.4 14.3 2.4 9.8 9.2 9Z"></path></svg>
		</a>
		<form class="cart-control" method="post" action="cart.php">
			<input type="hidden" name="product_id" value="<?php echo $p["id"]; ?>">
			<input type="hidden" name="qty" value="1">
			<?php if ($unavailable) { ?>
				<button class="add-btn" type="button" disabled>Out of Stock</button>
			<?php } else { ?>
				<button class="add-btn" type="submit" name="addbtn" onclick="keepPlace()">Add to Cart</button>
			<?php } ?>
		</form>
	</div>
	<?php
}

function status_label($status, $shipping_method)
{
	if ($shipping_method == "pickup" && $status == "Out for Delivery")
		return "Ready for Pick-up";
	if ($shipping_method == "pickup" && $status == "Delivered")
		return "Picked Up";
	return $status;
}

function payment_label($payment_method, $shipping_method)
{
	return $payment_method;
}

function order_tracker($status, $shipping_method)
{
	if ($status == "Pending Payment")
		return "<div class='order-tracker-badge pending'>Awaiting payment</div>";
	if ($status == "Cancelled")
		return "<div class='order-tracker-badge cancelled'>Cancelled</div>";

	$steps = array("Preparing", "Out for Delivery", "Delivered");
	$current = array_search($status, $steps);
	if ($status == "Completed")
		$current = 3;
	$fill = $current;
	if ($fill > 2)
		$fill = 2;

	$html = "<div class='order-tracker'><span class='tracker-line'><span class='tracker-line-fill' style='width:" . ($fill * 50) . "%'></span></span>";
	for ($i = 0; $i < 3; $i++)
	{
		$class = "";
		if ($i < $current)
			$class = "done";
		else if ($i == $current)
			$class = "current";
		$html .= "<div class='tracker-step $class'><span class='tracker-dot'></span><span class='tracker-label'>" . status_label($steps[$i], $shipping_method) . "</span></div>";
	}
	$html .= "</div>";
	return $html;
}

function new_order_code($con)
{
	do
	{
		$code = "DG-" . rand(100000, 999999);
		$check = mysqli_query($con, "SELECT id FROM orders WHERE order_code = '$code'");
	}
	while (mysqli_num_rows($check) > 0);
	return $code;
}

function notify($con, $customer_id, $title, $body)
{
	$sql = "INSERT INTO notifications (customer_id, title, body) VALUES (?, ?, ?)";
	$stmt = mysqli_prepare($con, $sql);
	mysqli_stmt_bind_param($stmt, "iss", $customer_id, $title, $body);
	mysqli_stmt_execute($stmt);
	mysqli_stmt_close($stmt);
}

function wallet_add($con, $customer_id, $amount, $type, $note)
{
	$customer_id = (int)$customer_id;
	$amount = round((float)$amount, 2);

	$result = mysqli_query($con, "SELECT * FROM wallet WHERE customer_id = $customer_id");
	if (mysqli_num_rows($result) == 0)
	{
		mysqli_query($con, "INSERT INTO wallet (customer_id, balance) VALUES ($customer_id, 0)");
	}

	if ($amount < 0)
	{
		$need = -$amount;
		mysqli_query($con, "UPDATE wallet SET balance = balance + $amount WHERE customer_id = $customer_id AND balance >= $need");
		if (mysqli_affected_rows($con) == 0)
			return false;
	}
	else
	{
		mysqli_query($con, "UPDATE wallet SET balance = balance + $amount WHERE customer_id = $customer_id");
	}

	$sql = "INSERT INTO wallet_transactions (customer_id, amount, type, note) VALUES (?, ?, ?, ?)";
	$stmt = mysqli_prepare($con, $sql);
	mysqli_stmt_bind_param($stmt, "idss", $customer_id, $amount, $type, $note);
	mysqli_stmt_execute($stmt);
	mysqli_stmt_close($stmt);
	return true;
}

function wallet_balance($con, $customer_id)
{
	$result = mysqli_query($con, "SELECT balance FROM wallet WHERE customer_id = $customer_id");
	$row = mysqli_fetch_assoc($result);
	if ($row)
		return $row["balance"];
	return 0;
}

function send_stock_alerts($con, $product_id)
{
	$result = mysqli_query($con, "SELECT * FROM products WHERE id = $product_id");
	$product = mysqli_fetch_assoc($result);
	if ($product["stock_quantity"] <= 0 || $product["is_active"] == 0 || $product["is_deleted"] == 1)
		return;

	$alerts = mysqli_query($con, "SELECT customer_id FROM stock_alerts WHERE product_id = $product_id");
	while ($row = mysqli_fetch_assoc($alerts))
	{
		notify($con, $row["customer_id"], "Back in stock", $product["name"] . " is back in stock. Get it before it sells out again!");
	}
	mysqli_query($con, "DELETE FROM stock_alerts WHERE product_id = $product_id");
}

function check_voucher($con, $code, $customer_id, $subtotal)
{
	$answer = array("ok" => false, "message" => "", "discount" => 0, "id" => 0);

	$sql = "SELECT * FROM vouchers WHERE code = ?";
	$stmt = mysqli_prepare($con, $sql);
	mysqli_stmt_bind_param($stmt, "s", $code);
	mysqli_stmt_execute($stmt);
	$v = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
	mysqli_stmt_close($stmt);

	$today = date("Y-m-d");

	if (!$v)
		$answer["message"] = "This voucher code doesn't exist.";
	else if ($v["is_active"] == 0)
		$answer["message"] = "This voucher is no longer active.";
	else if ($v["starts_at"] != null && $v["starts_at"] > $today)
		$answer["message"] = "This voucher can only be used from " . $v["starts_at"] . ".";
	else if ($v["ends_at"] != null && $v["ends_at"] < $today)
		$answer["message"] = "This voucher expired on " . $v["ends_at"] . ".";
	else if ($v["times_used"] >= $v["usage_limit"])
		$answer["message"] = "This voucher has already been used up.";
	else if ($v["customer_id"] != null && $v["customer_id"] != $customer_id)
		$answer["message"] = "This voucher belongs to a different account.";
	else if ($v["customer_id"] == null && voucher_used_by($con, $code, $customer_id))
		$answer["message"] = "You have already used this voucher.";
	else if ($subtotal < $v["min_spend"])
		$answer["message"] = "Spend at least " . money($v["min_spend"]) . " to use this voucher (you have " . money($subtotal) . ").";
	else
	{
		$discount = round($subtotal * $v["discount_percent"] / 100, 2);
		if ($v["max_discount"] > 0 && $discount > $v["max_discount"])
			$discount = $v["max_discount"];

		$answer["ok"] = true;
		$answer["message"] = "Voucher applied.";
		$answer["discount"] = $discount;
		$answer["id"] = $v["id"];
	}
	return $answer;
}

function voucher_used_by($con, $code, $customer_id)
{
	$sql = "SELECT id FROM orders WHERE customer_id = ? AND voucher_code = ? AND status <> 'Cancelled'";
	$stmt = mysqli_prepare($con, $sql);
	mysqli_stmt_bind_param($stmt, "is", $customer_id, $code);
	mysqli_stmt_execute($stmt);
	$count = mysqli_num_rows(mysqli_stmt_get_result($stmt));
	mysqli_stmt_close($stmt);
	return $count > 0;
}

function cancel_order($con, $order_id)
{
	$order_id = (int)$order_id;
	$result = mysqli_query($con, "SELECT * FROM orders WHERE id = $order_id");
	$order = mysqli_fetch_assoc($result);

	if (!$order)
		return "That order was not found.";
	if ($order["status"] == "Cancelled" || $order["status"] == "Delivered" || $order["status"] == "Completed")
		return "This order can no longer be cancelled.";

	mysqli_query($con, "UPDATE orders SET status = 'Cancelled' WHERE id = $order_id");

	if ($order["status"] == "Pending Payment")
		return "Order cancelled.";

	$items = mysqli_query($con, "SELECT * FROM order_items WHERE order_id = $order_id AND refunded = 0 AND product_id IS NOT NULL");
	while ($item = mysqli_fetch_assoc($items))
	{
		$qty = $item["qty"];
		$product_id = $item["product_id"];
		mysqli_query($con, "UPDATE products SET stock_quantity = stock_quantity + $qty, purchase_count = purchase_count - $qty WHERE id = $product_id");
		send_stock_alerts($con, $product_id);
	}

	if ($order["voucher_code"] != "")
	{
		$sql = "UPDATE vouchers SET times_used = times_used - 1 WHERE code = ? AND times_used > 0";
		$stmt = mysqli_prepare($con, $sql);
		mysqli_stmt_bind_param($stmt, "s", $order["voucher_code"]);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_close($stmt);
	}

	$message = "Your order #" . $order["order_code"] . " has been cancelled.";

	if ($order["customer_id"] != null && $order["total"] > 0)
	{
		wallet_add($con, $order["customer_id"], $order["total"], "Refund", "Order #" . $order["order_code"] . " cancelled");
		$message .= " " . money($order["total"]) . " has been refunded to your wallet.";
	}

	$pts_back = (int)floor($order["total"]);
	if ($order["customer_id"] != null && $pts_back > 0)
	{
		$cid = (int)$order["customer_id"];
		mysqli_query($con, "UPDATE customers SET points = points - $pts_back WHERE id = $cid");
		mysqli_query($con, "UPDATE customers SET points = 0 WHERE id = $cid AND points < 0");
	}

	if ($order["customer_id"] != null)
		notify($con, $order["customer_id"], "Order cancelled", $message);

	return $message;
}

function remove_item($con, $item_id)
{
	$item_id = (int)$item_id;
	$item = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM order_items WHERE id = $item_id"));
	if (!$item)
		return 0;
	$order_id = (int)$item["order_id"];
	$order = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM orders WHERE id = $order_id"));

	$rest = mysqli_fetch_assoc(mysqli_query($con, "SELECT SUM(price * qty) AS subtotal, SUM(qty) AS qty FROM order_items WHERE order_id = $order_id AND refunded = 0 AND id <> $item_id"));
	$new_subtotal = round($rest["subtotal"] + 0, 2);
	$old_subtotal = round($new_subtotal + $item["price"] * $item["qty"], 2);
	$qty_left = $rest["qty"] + 0;

	$new_shipping = $order["shipping"];
	$new_discount = 0;
	if ($qty_left == 0)
	{
		$new_shipping = 0;
		$new_discount = 0;
		$new_total = 0;
		$refund = round($order["total"], 2);
	}
	else
	{
		if ($old_subtotal > 0)
			$new_discount = round($order["discount"] * $new_subtotal / $old_subtotal, 2);

		$new_total = round($new_subtotal - $new_discount + $new_shipping, 2);
		$refund = round($order["total"] - $new_total, 2);
	}

	mysqli_query($con, "UPDATE order_items SET refunded = 1 WHERE id = $item_id");
	mysqli_query($con, "UPDATE orders SET total = $new_total, shipping = $new_shipping, discount = $new_discount, item_count = $qty_left WHERE id = $order_id");

	if ($item["product_id"] != null)
	{
		$qty = (int)$item["qty"];
		$product_id = (int)$item["product_id"];
		mysqli_query($con, "UPDATE products SET purchase_count = purchase_count - $qty WHERE id = $product_id");
		mysqli_query($con, "UPDATE products SET purchase_count = 0 WHERE id = $product_id AND purchase_count < 0");
	}

	if ($refund > 0 && $order["customer_id"] != null)
	{
		$pts_back = (int)floor($refund);
		if ($pts_back > 0)
		{
			$cid = (int)$order["customer_id"];
			mysqli_query($con, "UPDATE customers SET points = points - $pts_back WHERE id = $cid");
			mysqli_query($con, "UPDATE customers SET points = 0 WHERE id = $cid AND points < 0");
		}
	}

	return $refund;
}

function upload_photo($file, $folder)
{
	if (!isset($file) || $file["error"] != 0)
		return "";

	$extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
	if (($extension != "jpg" && $extension != "jpeg" && $extension != "png" && $extension != "webp") || $file["size"] > 5 * 1024 * 1024)
		return "error";

	if (!@getimagesize($file["tmp_name"]))
		return "error";

	if (!is_dir(__DIR__ . "/Index_image/" . $folder))
		mkdir(__DIR__ . "/Index_image/" . $folder);

	$path = "Index_image/" . $folder . "/" . $folder . "_" . time() . "_" . rand(1000, 9999) . "." . $extension;
	if (!move_uploaded_file($file["tmp_name"], __DIR__ . "/" . $path))
		return "error";
	return $path;
}

function password_ok($password)
{
	return strlen($password) >= 8
		&& preg_match("/[A-Z]/", $password)
		&& preg_match("/[a-z]/", $password)
		&& preg_match("/[0-9]/", $password)
		&& preg_match("/[^A-Za-z0-9]/", $password);
}

function name_ok($name)
{
	return preg_match("/^[A-Za-z][A-Za-z .'\/-]*$/", $name);
}

function money_ok($value)
{
	return preg_match("/^[0-9]+(\.[0-9]{1,2})?$/", $value);
}

function whole_ok($value)
{
	return preg_match("/^[0-9]+$/", $value);
}

function phone_ok($phone)
{
	$digits = str_replace(array(" ", "-"), "", trim($phone));
	return preg_match("/^(\+?60|0)[0-9]{8,10}$/", $digits);
}

function birthday_ok($date)
{
	if (!preg_match("/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/", $date))
		return false;
	$parts = explode("-", $date);
	if (!checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0]))
		return false;
	if ($date < "1900-01-01" || $date > date("Y-m-d"))
		return false;
	return true;
}

function check_birthday_voucher($con, $customer_id)
{
	$row = mysqli_fetch_assoc(mysqli_query($con, "SELECT birthday FROM customers WHERE id = $customer_id"));
	if (!$row || $row["birthday"] == null || $row["birthday"] == "")
		return "";

	if (date("m-d", strtotime($row["birthday"])) != date("m-d"))
		return "";

	$code = "BDAY" . date("Y") . "_" . $customer_id;
	$check = mysqli_query($con, "SELECT id FROM vouchers WHERE code = '$code'");
	if (mysqli_num_rows($check) > 0)
		return "";

	$today = date("Y-m-d");
	$end = date("Y-m-d", strtotime("+7 days"));
	mysqli_query($con, "INSERT INTO vouchers (code, description, discount_percent, max_discount, min_spend, customer_id, usage_limit, starts_at, ends_at)
	                    VALUES ('$code', 'Happy Birthday! 20% off your order (up to RM30)', 20, 30, 0, $customer_id, 1, '$today', '$end')");
	notify($con, $customer_id, "Happy Birthday! Here is your gift", "Happy Birthday! Enjoy 20% off (up to RM30) with your personal voucher code " . $code . ", valid for 7 days.");
	return $code;
}

function member_tier($points)
{
	if ($points >= 300)
		return "Gold Member";
	if ($points >= 100)
		return "Silver Member";
	return "Green Member";
}

function secret_questions()
{
	return array(
		"What is your favourite fruit?",
		"What is the name of your first school?",
		"What city were you born in?",
		"What is your pet's name?"
	);
}

function need_login()
{
	global $customer_id;
	if ($customer_id == 0)
	{
		header("Location: login.php?back=" . urlencode(basename($_SERVER["REQUEST_URI"])));
		exit();
	}
}

function toast($message)
{
	$_SESSION["toast"] = $message;
}

function go_back($default)
{
	if (isset($_SERVER["HTTP_REFERER"]) && strpos($_SERVER["HTTP_REFERER"], "login.php") === false)
		header("Location: " . $_SERVER["HTTP_REFERER"]);
	else
		header("Location: " . $default);
	exit();
}
?>
