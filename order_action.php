<?php
include("dataconnection.php");
include("functions.php");

need_login();

if (isset($_GET["cancel"]))
{
	$order_id = (int)$_GET["cancel"];
	$order = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM orders WHERE id = $order_id AND customer_id = $customer_id"));
	if ($order && $order["status"] == "Preparing")
		toast(cancel_order($con, $order_id));
	else
		toast("Only an order that is still being prepared can be cancelled.");
	go_back("orders.php");
}

if (isset($_GET["receive"]))
{
	$order_id = (int)$_GET["receive"];
	mysqli_query($con, "UPDATE orders SET status = 'Completed', received_at = NOW() WHERE id = $order_id AND customer_id = $customer_id AND status = 'Delivered'");
	toast("Thank you! You can now rate the items.");
	go_back("orders.php");
}

if (isset($_GET["again"]) || isset($_GET["pay"]))
{
	if (isset($_GET["again"]))
		$order_id = (int)$_GET["again"];
	else
		$order_id = (int)$_GET["pay"];

	$order = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM orders WHERE id = $order_id AND customer_id = $customer_id"));
	if (!$order)
	{
		header("Location: orders.php");
		exit();
	}

	if (isset($_GET["pay"]))
		mysqli_query($con, "UPDATE cart_items SET is_selected = 0 WHERE customer_id = $customer_id");

	$added = 0;
	$today = date("Y-m-d");
	$items = mysqli_query($con, "SELECT order_items.*, products.stock_quantity FROM order_items JOIN products ON products.id = order_items.product_id
	                             WHERE order_items.order_id = $order_id AND order_items.refunded = 0
	                             AND products.is_active = 1 AND products.is_deleted = 0 AND products.stock_quantity > 0
	                             AND (products.expiry_date IS NULL OR products.expiry_date >= '$today')");
	while ($item = mysqli_fetch_assoc($items))
	{
		$product_id = $item["product_id"];
		$qty = $item["qty"];
		$check = mysqli_query($con, "SELECT id FROM cart_items WHERE customer_id = $customer_id AND product_id = $product_id");
		if (mysqli_num_rows($check) > 0 && isset($_GET["pay"]))
			mysqli_query($con, "UPDATE cart_items SET qty = $qty, is_selected = 1 WHERE customer_id = $customer_id AND product_id = $product_id");
		else if (mysqli_num_rows($check) > 0)
			mysqli_query($con, "UPDATE cart_items SET qty = qty + $qty, is_selected = 1 WHERE customer_id = $customer_id AND product_id = $product_id");
		else
			mysqli_query($con, "INSERT INTO cart_items (customer_id, product_id, qty) VALUES ($customer_id, $product_id, $qty)");

		$stock = $item["stock_quantity"];
		mysqli_query($con, "UPDATE cart_items SET qty = $stock WHERE customer_id = $customer_id AND product_id = $product_id AND qty > $stock");
		$added++;
	}

	if ($added == 0)
	{
		toast("Sorry, these items are not on sale right now.");
		go_back("orders.php");
	}

	if (isset($_GET["pay"]))
	{
		header("Location: checkout.php");
	}
	else
	{
		toast($added . " item(s) added to your cart");
		header("Location: cart.php");
	}
	exit();
}

header("Location: orders.php");
exit();
?>
