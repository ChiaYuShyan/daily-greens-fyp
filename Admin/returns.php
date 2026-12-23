<?php
include("check.php");

if (isset($_POST["approvebtn"]) || isset($_POST["rejectbtn"]))
{
	$id = (int)$_POST["id"];
	$note = trim($_POST["note"]);
	$req = mysqli_fetch_assoc(mysqli_query($con, "SELECT return_requests.*, order_items.product_name, order_items.qty, order_items.refunded, orders.order_code, orders.status AS order_status
	                                              FROM return_requests JOIN order_items ON order_items.id = return_requests.order_item_id
	                                              JOIN orders ON orders.id = return_requests.order_id WHERE return_requests.id = $id"));
	if (!$req)
	{
		admin_message("Return request not found.");
		header("Location: returns.php");
		exit();
	}
	$name = $req["product_name"] . " (order #" . $req["order_code"] . ")";

	if ($req["status"] != "Pending")
	{
		admin_message("This request has already been decided.");
	}
	else if (isset($_POST["approvebtn"]))
	{
		if ($req["refunded"] == 1 || ($req["order_status"] != "Delivered" && $req["order_status"] != "Completed"))
		{
			admin_message("This return can't be approved any more.");
		}
		else
		{
			$refund = remove_item($con, $req["order_item_id"]);
			$stmt = mysqli_prepare($con, "UPDATE return_requests SET status = 'Approved', admin_note = ?, refund_amount = ?, decided_at = NOW() WHERE id = ?");
			mysqli_stmt_bind_param($stmt, "sdi", $note, $refund, $id);
			mysqli_stmt_execute($stmt);
			mysqli_stmt_close($stmt);

			if ($refund > 0)
				wallet_add($con, $req["customer_id"], $refund, "Refund", "Order #" . $req["order_code"] . ": return of " . $req["product_name"]);

			$body = "Your return for " . $req["product_name"] . " x" . $req["qty"] . " (order #" . $req["order_code"] . ") was approved. " . money($refund) . " has been refunded to your wallet.";
			if ($note != "")
				$body .= " Note: " . $note;
			notify($con, $req["customer_id"], "Return approved", $body);
			log_admin($con, "Approve return", $name . ": " . money($refund) . " refunded");
			admin_message("Approved - " . money($refund) . " refunded to the customer's wallet.");
		}
	}
	else
	{
		if ($note == "")
		{
			admin_message("Please write why the return is rejected - the customer will see it.");
		}
		else
		{
			$stmt = mysqli_prepare($con, "UPDATE return_requests SET status = 'Rejected', admin_note = ?, decided_at = NOW() WHERE id = ?");
			mysqli_stmt_bind_param($stmt, "si", $note, $id);
			mysqli_stmt_execute($stmt);
			mysqli_stmt_close($stmt);
			notify($con, $req["customer_id"], "Return not accepted", "Your return for " . $req["product_name"] . " (order #" . $req["order_code"] . ") was not accepted: " . $note);
			log_admin($con, "Reject return", $name . ": " . $note);
			admin_message("Rejected - the customer has been told why.");
		}
	}
	header("Location: returns.php");
	exit();
}

$requests = mysqli_query($con, "SELECT return_requests.*, order_items.product_name, order_items.qty, order_items.price, orders.order_code, customers.name AS customer_name
                                FROM return_requests JOIN order_items ON order_items.id = return_requests.order_item_id
                                JOIN orders ON orders.id = return_requests.order_id
                                JOIN customers ON customers.id = return_requests.customer_id
                                ORDER BY (return_requests.status = 'Pending') DESC, return_requests.id DESC");

$page_title = "Returns";
$admin_page = "returns";
include("header.php");
?>

<div class="admin-topbar">
	<div>
		<h1>Returns</h1>
		<p>Refund requests sent within 24 hours of delivery. Approved refunds go to the customer's wallet.</p>
	</div>
</div>

<div class="admin-card">
	<table class="admin-table" id="returnsTable">
		<tr><th>Date</th><th>Customer</th><th class="returns-col-item">Item</th><th>Reason</th><th>Photo</th><th>Status</th><th>Decision</th></tr>
		<?php while ($r = mysqli_fetch_assoc($requests)) { ?>
			<tr>
				<td><?php echo date("j M Y", strtotime($r["created_at"])); ?></td>
				<td><?php echo htmlspecialchars($r["customer_name"]); ?></td>
				<td><?php echo htmlspecialchars($r["product_name"]); ?> ×<?php echo $r["qty"]; ?><div class="admin-cell-sub">Order #<?php echo $r["order_code"]; ?> · RM <?php echo number_format($r["price"] * $r["qty"], 2); ?></div></td>
				<td>
					<?php echo htmlspecialchars($r["reason"]); ?>
					<?php if ($r["admin_note"] != "") echo "<p class='admin-quote'>Our note: " . htmlspecialchars($r["admin_note"]) . "</p>"; ?>
				</td>
				<td><?php if ($r["photo_path"] != "") { ?><a href="../<?php echo $r["photo_path"]; ?>" target="_blank"><img class="thumb" src="../<?php echo $r["photo_path"]; ?>" alt=""></a><?php } else echo "-"; ?></td>
				<td>
					<span class="status-pill <?php if ($r["status"] == "Approved") echo "completed"; else if ($r["status"] == "Rejected") echo "cancelled"; else echo "pending-payment"; ?>"><?php echo $r["status"]; ?></span>
					<?php if ($r["status"] == "Approved") echo "<div class='admin-cell-sub'>RM " . number_format($r["refund_amount"], 2) . " refunded</div>"; ?>
				</td>
				<td>
					<?php if ($r["status"] == "Pending") { ?>
						<form method="post" class="admin-actions admin-actions-stack">
							<input type="hidden" name="id" value="<?php echo $r["id"]; ?>">
							<input type="text" name="note" placeholder="Note to the customer (needed to reject)" maxlength="500">
							<button type="submit" name="approvebtn" class="btn btn-sm" onclick="return confirm('Approve and refund this item?')">Approve</button>
							<button type="submit" name="rejectbtn" class="btn btn-danger btn-sm" onclick="return checkReason(this.form)">Reject</button>
						</form>
					<?php } else { echo "-"; } ?>
				</td>
			</tr>
		<?php } ?>
	</table>
	<?php if (mysqli_num_rows($requests) == 0) echo "<p class='admin-empty'>No return requests yet.</p>"; ?>
</div>

<?php include("footer.php"); ?>
