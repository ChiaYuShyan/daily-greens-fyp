<?php
include("dataconnection.php");
include("functions.php");

need_login();

$rewards = array(
	"r100" => array(100, 10, 5, "10% OFF (up to RM 5)"),
	"r200" => array(200, 15, 15, "15% OFF (up to RM 15)"),
	"r300" => array(300, 25, 30, "25% OFF (up to RM 30)")
);

$me_row = mysqli_fetch_assoc(mysqli_query($con, "SELECT points FROM customers WHERE id = $customer_id"));
$points = (int)$me_row["points"];
$error = "";

if (isset($_POST["redeembtn"]))
{
	$choice = "";
	if (isset($_POST["reward"]))
		$choice = $_POST["reward"];
	if (!isset($rewards[$choice]))
	{
		$error = "Please choose a valid reward.";
	}
	else if ($points < $rewards[$choice][0])
	{
		$error = "You need at least " . $rewards[$choice][0] . " points for this reward (you have " . $points . " points).";
	}
	else
	{
		$cost = $rewards[$choice][0];
		$pct = $rewards[$choice][1];
		$max = $rewards[$choice][2];
		$label = $rewards[$choice][3];

		do
		{
			$code = "PTS" . $customer_id . "_" . rand(100, 999);
			$check = mysqli_query($con, "SELECT id FROM vouchers WHERE code = '$code'");
		}
		while (mysqli_num_rows($check) > 0);

		$today = date("Y-m-d");
		$end = date("Y-m-d", strtotime("+30 days"));
		$desc = "Loyalty Reward: " . $label;

		mysqli_query($con, "UPDATE customers SET points = points - $cost WHERE id = $customer_id AND points >= $cost");
		if (mysqli_affected_rows($con) == 0)
		{
			$error = "You do not have enough points for this reward.";
		}
		else
		{
			$stmt = mysqli_prepare($con, "INSERT INTO vouchers (code, description, discount_percent, max_discount, min_spend, customer_id, usage_limit, starts_at, ends_at) VALUES (?, ?, ?, ?, 0, ?, 1, ?, ?)");
			mysqli_stmt_bind_param($stmt, "ssddiss", $code, $desc, $pct, $max, $customer_id, $today, $end);
			mysqli_stmt_execute($stmt);
			mysqli_stmt_close($stmt);

			notify($con, $customer_id, "Reward voucher redeemed", "You redeemed " . $cost . " points for voucher " . $code . " (" . $label . ", valid for 30 days).");
			toast("Redeemed! Voucher " . $code . " is ready in My Vouchers");
			header("Location: rewards.php");
			exit();
		}
	}
}

$tier = member_tier($points);
$tier_class = "tier-green";
if ($points >= 300)
	$tier_class = "tier-gold";
else if ($points >= 100)
	$tier_class = "tier-silver";
$next_goal = 100;
$next_name = "Silver Member";
if ($points >= 300)
{
	$next_goal = 300;
	$next_name = "Top Tier Reached!";
}
else if ($points >= 100)
{
	$next_goal = 300;
	$next_name = "Gold Member";
}
$percent = round($points / $next_goal * 100);
if ($percent > 100)
	$percent = 100;

$my_rewards = mysqli_query($con, "SELECT * FROM vouchers WHERE customer_id = $customer_id AND code LIKE 'PTS%' ORDER BY id DESC");

$title = "My Rewards";
include("header.php");
$account_tab = "rewards";
include("account_menu.php");
?>

<div class="account-card">
	<div class="rewards-card-head">
		<div>
			<h2>My Loyalty Points</h2>
			<p class="rewards-sub">Earn <strong>1 point for every RM 1</strong> spent on orders. Redeem points for personal vouchers!</p>
		</div>
		<span class="rewards-tier-pill <?php echo $tier_class; ?>">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
			<span><?php echo htmlspecialchars($tier); ?></span>
		</span>
	</div>

	<div class="rewards-hero-band">
		<div class="rewards-hero-points">
			<span class="rewards-hero-label">Available Points</span>
			<div class="rewards-hero-num"><?php echo $points; ?> pts</div>
		</div>
		<div class="rewards-hero-progress">
			<div class="rewards-progress-top">
				<span>
					<?php
					if ($points >= 300)
						echo "You are a Gold Member! Enjoy redeeming any reward below.";
					else
						echo ($next_goal - $points) . " more points to reach " . $next_name;
					?>
				</span>
				<strong><?php echo $points; ?> / <?php echo $next_goal; ?> pts</strong>
			</div>
			<div class="rewards-progress-track"><i style="width:<?php echo $percent; ?>%;"></i></div>
			<div class="rewards-milestones">
				<span class="is-reached">Green (0 pts)</span>
				<span class="<?php if ($points >= 100) echo 'is-reached'; ?>">Silver (100 pts)</span>
				<span class="<?php if ($points >= 300) echo 'is-reached'; ?>">Gold (300 pts)</span>
			</div>
		</div>
	</div>

	<div class="rewards-tiers-grid">
		<div class="rewards-tier-item<?php if ($points < 100) echo ' is-current'; ?>">
			<div class="rewards-tier-top">
				<strong>Green Member</strong>
				<?php if ($points < 100) { ?><span class="rewards-current-tag">Current</span><?php } ?>
			</div>
			<span class="rewards-tier-range">0 – 99 pts</span>
			<p>Earn 1 point for every RM 1 spent on orders</p>
		</div>
		<div class="rewards-tier-item<?php if ($points >= 100 && $points < 300) echo ' is-current'; ?>">
			<div class="rewards-tier-top">
				<strong>Silver Member</strong>
				<?php if ($points >= 100 && $points < 300) { ?><span class="rewards-current-tag">Current</span><?php } ?>
			</div>
			<span class="rewards-tier-range">100 – 299 pts</span>
			<p>Redeem 10% &amp; 15% OFF personal vouchers</p>
		</div>
		<div class="rewards-tier-item<?php if ($points >= 300) echo ' is-current'; ?>">
			<div class="rewards-tier-top">
				<strong>Gold Member</strong>
				<?php if ($points >= 300) { ?><span class="rewards-current-tag">Current</span><?php } ?>
			</div>
			<span class="rewards-tier-range">300+ pts</span>
			<p>Unlock top 25% OFF (up to RM 30) voucher</p>
		</div>
	</div>

	<?php if ($error != "") { ?><p class="error-banner"><?php echo $error; ?></p><?php } ?>
</div>

<div class="account-card">
	<h2>Redeem Points for Vouchers</h2>
	<p>Personal vouchers are valid for 30 days and usable on any order.</p>
	<div class="rewards-catalog-grid">
		<?php foreach ($rewards as $key => $r) { ?>
			<?php $can_redeem = ($points >= $r[0]); ?>
			<div class="reward-offer-card<?php if ($can_redeem) echo ' is-redeemable'; ?>">
				<div class="reward-offer-top">
					<span class="reward-cost-pill"><?php echo $r[0]; ?> pts</span>
					<span class="reward-valid-tag">30 days</span>
				</div>
				<div class="reward-offer-pct"><?php echo $r[1]; ?>% OFF</div>
				<div class="reward-offer-desc">Up to RM <?php echo $r[2]; ?> off &middot; Any order</div>
				<div class="reward-offer-foot">
					<form method="post">
						<input type="hidden" name="reward" value="<?php echo $key; ?>">
						<?php if ($can_redeem) { ?>
							<button type="submit" name="redeembtn" class="btn reward-redeem-btn" onclick="return confirm('Redeem <?php echo $r[0]; ?> points for this voucher?')">Redeem</button>
						<?php } else { ?>
							<button type="button" class="btn btn-outline reward-redeem-btn btn-need-pts" disabled>Need <?php echo $r[0] - $points; ?> pts</button>
						<?php } ?>
					</form>
				</div>
			</div>
		<?php } ?>
	</div>
</div>

<div class="account-card">
	<h2>Redeemed Reward Vouchers</h2>
	<?php if (mysqli_num_rows($my_rewards) == 0) { ?>
		<div class="rewards-empty">
			<span class="rewards-empty-icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><circle cx="7" cy="7" r="1.2"></circle></svg>
			</span>
			<strong>No redeemed vouchers yet</strong>
			<p>You haven't redeemed any loyalty vouchers yet. Earn points from orders and redeem your first voucher above.</p>
		</div>
	<?php } else { ?>
		<div class="redeemed-list">
			<?php
			$today = date("Y-m-d");
			while ($v = mysqli_fetch_assoc($my_rewards))
			{
				$is_used = ($v["times_used"] >= $v["usage_limit"]);
				$is_expired = (!$is_used && $v["ends_at"] != null && $v["ends_at"] < $today);
				$status_class = "redeemed-status-usable";
				$status_text = "Usable";
				if ($is_used)
				{
					$status_class = "redeemed-status-used";
					$status_text = "Used";
				}
				else if ($is_expired)
				{
					$status_class = "redeemed-status-used";
					$status_text = "Expired";
				}
			?>
				<div class="redeemed-row">
					<div class="redeemed-info">
						<div class="redeemed-title-line">
							<span class="redeemed-code"><?php echo htmlspecialchars($v["code"]); ?></span>
							<span class="redeemed-desc"><?php echo htmlspecialchars($v["description"]); ?></span>
						</div>
						<div class="redeemed-expiry">
							<?php
							if ($v["ends_at"] != null)
								echo "Expires " . date("j M Y", strtotime($v["ends_at"]));
							else
								echo "No expiry date";
							?>
						</div>
					</div>
					<div class="redeemed-actions">
						<span class="redeemed-status <?php echo $status_class; ?>">
							<?php echo $status_text; ?>
						</span>
						<?php if (!$is_used && !$is_expired) { ?>
							<a class="btn btn-outline btn-sm" href="vouchers.php?tab=usable">My Vouchers</a>
						<?php } ?>
					</div>
				</div>
			<?php } ?>
		</div>
	<?php } ?>
</div>

</div></div></section>

<?php include("footer.php"); ?>
