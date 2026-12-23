<?php
include("dataconnection.php");
include("functions.php");

need_login();

$tab = isset($_GET["tab"]) ? $_GET["tab"] : "all";
$today = date("Y-m-d");

$list = array();
$count = array("all" => 0, "usable" => 0, "used" => 0, "expired" => 0);

$result = mysqli_query($con, "SELECT * FROM vouchers WHERE customer_id IS NULL OR customer_id = $customer_id ORDER BY discount_percent DESC");
while ($v = mysqli_fetch_assoc($result))
{
	if ($v["customer_id"] == null && voucher_used_by($con, $v["code"], $customer_id))
		$v["state"] = "used";
	else if ($v["customer_id"] != null && $v["times_used"] >= $v["usage_limit"])
		$v["state"] = "used";
	else if ($v["ends_at"] != null && $v["ends_at"] < $today)
		$v["state"] = "expired";
	else if ($v["is_active"] == 0 || $v["times_used"] >= $v["usage_limit"])
		continue;
	else if ($v["starts_at"] != null && $v["starts_at"] > $today)
		continue;
	else
		$v["state"] = "usable";

	$count["all"]++;
	$count[$v["state"]]++;
	$list[] = $v;
}

$title = "My Vouchers";
include("header.php");
$account_tab = "vouchers";
include("account_menu.php");
?>

<div class="account-card">
	<h2>My Vouchers</h2>
	<div class="filter-row">
		<?php
		$tabs = array("all" => "All", "usable" => "Usable", "used" => "Used", "expired" => "Expired");
		foreach ($tabs as $key => $label)
		{
			$class = "chip";
			if ($key == $tab)
				$class = "chip active";
			echo "<a class='$class' href='vouchers.php?tab=$key'>$label (" . $count[$key] . ")</a>";
		}
		?>
	</div>

	<div class="voucher-list">
		<?php
		$shown = 0;
		foreach (array("usable", "used", "expired") as $state)
		{
			foreach ($list as $v)
			{
				if ($v["state"] != $state || ($tab != "all" && $tab != $state))
					continue;
				$shown++;
		?>
				<div class="my-voucher<?php if ($state != "usable") echo " my-voucher-faded"; ?>">
					<div class="my-voucher-amount"><?php echo $v["discount_percent"] + 0; ?>% OFF</div>
					<div>
						<div class="voucher-option-code"><?php echo $v["code"]; ?></div>
						<div class="voucher-option-meta"><?php echo htmlspecialchars($v["description"]); ?></div>
						<div class="voucher-option-meta">
							<?php
							if ($v["min_spend"] > 0)
								echo "Min. spend " . money($v["min_spend"]) . " · ";
							if ($v["max_discount"] > 0)
								echo "Up to " . money($v["max_discount"]) . " off · ";
							if ($v["ends_at"] != null)
								echo "Until " . date("j M Y", strtotime($v["ends_at"]));
							else
								echo "No end date";
							?>
						</div>
					</div>
					<?php if ($state == "usable") { ?>
						<a class="btn btn-sm my-voucher-use" href="checkout.php?use_voucher=<?php echo urlencode($v["code"]); ?>">Use Now</a>
					<?php } else { ?>
						<span class="my-voucher-state"><?php echo ucfirst($state); ?></span>
					<?php } ?>
				</div>
		<?php
			}
		}
		if ($shown == 0)
			echo "<p class='wallet-note'>No vouchers here.</p>";
		?>
	</div>
</div>

</div></div></section>

<?php include("footer.php"); ?>
