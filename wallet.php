<?php
include("dataconnection.php");
include("functions.php");

need_login();

$banks = array("Maybank2u", "CIMB Clicks", "Public Bank (PBe)", "RHB Now", "Hong Leong Connect", "AmOnline", "Bank Islam");
$method = "Online Banking (FPX)";
if (isset($_POST["method"]) && $_POST["method"] == "Credit / Debit Card")
	$method = "Credit / Debit Card";

$bank = "";
if (isset($_POST["bank"]))
	$bank = $_POST["bank"];
$amount_text = "";
if (isset($_POST["amount"]))
	$amount_text = trim($_POST["amount"]);
$card_name = "";
if (isset($_POST["card_name"]))
	$card_name = trim($_POST["card_name"]);
$card_number = "";
if (isset($_POST["card_number"]))
	$card_number = str_replace(" ", "", $_POST["card_number"]);
$card_expiry = "";
if (isset($_POST["card_expiry"]))
	$card_expiry = trim($_POST["card_expiry"]);
$card_cvv = "";
if (isset($_POST["card_cvv"]))
	$card_cvv = trim($_POST["card_cvv"]);

$error = "";
$confirm_bank = false;
$confirm_amount = 0;

if (isset($_POST["confirmbankbtn"]))
{
	$amount = round((float)$amount_text, 2);
	if (!money_ok($amount_text) || $amount < 1 || $amount > 1000)
		$error = "Enter an amount between RM 1 and RM 1000.";
	else if (!in_array($bank, $banks))
		$error = "Please choose a bank for FPX top-up.";
	else
	{
		wallet_add($con, $customer_id, $amount, "Top up", "Top-up via " . $bank . " (FPX)");
		toast(money($amount) . " added to your wallet via " . $bank);
		header("Location: wallet.php");
		exit();
	}
}

if (isset($_POST["topupbtn"]))
{
	$amount = round((float)$amount_text, 2);
	if (!money_ok($amount_text) || $amount < 1 || $amount > 1000)
	{
		$error = "Enter an amount between RM 1 and RM 1000.";
	}
	else if ($method == "Online Banking (FPX)")
	{
		if (!in_array($bank, $banks))
			$error = "Please choose a bank for FPX top-up.";
		else
		{
			$confirm_bank = true;
			$confirm_amount = $amount;
		}
	}
	else
	{
		if (!name_ok($card_name))
			$error = "Please enter the name on your card (letters only).";
		else if (!preg_match("/^[0-9]{16}$/", $card_number))
			$error = "The card number must be 16 numbers.";
		else if (!preg_match("/^(0[1-9]|1[0-2])\/[0-9]{2}$/", $card_expiry))
			$error = "The expiry date must look like 08/28 (month/year).";
		else if (substr($card_expiry, 3, 2) . substr($card_expiry, 0, 2) < date("ym"))
			$error = "This card has expired.";
		else if (!preg_match("/^[0-9]{3}$/", $card_cvv))
			$error = "The CVV must be 3 numbers.";
		else
		{
			$last4 = substr($card_number, -4);
			wallet_add($con, $customer_id, $amount, "Top up", "Top-up via Credit / Debit Card (**** " . $last4 . ")");
			toast(money($amount) . " added to your wallet");
			header("Location: wallet.php");
			exit();
		}
	}
}

$balance = wallet_balance($con, $customer_id);
$total_topup = 0;
$total_spent = 0;
$total_refund = 0;
$all_tx = mysqli_query($con, "SELECT type, amount FROM wallet_transactions WHERE customer_id = $customer_id");
while ($tx = mysqli_fetch_assoc($all_tx))
{
	if ($tx["type"] == "Top up")
		$total_topup += $tx["amount"];
	else if ($tx["type"] == "Payment")
	{
		if ($tx["amount"] < 0)
			$total_spent += -$tx["amount"];
		else
			$total_spent += $tx["amount"];
	}
	else if ($tx["type"] == "Refund")
		$total_refund += $tx["amount"];
}
$filter_type = "all";
if (isset($_GET["type"]))
	$filter_type = $_GET["type"];
$allowed_types = array("Top up", "Payment", "Refund");
if (in_array($filter_type, $allowed_types))
{
	$stmt = mysqli_prepare($con, "SELECT * FROM wallet_transactions WHERE customer_id = ? AND type = ? ORDER BY id DESC");
	mysqli_stmt_bind_param($stmt, "is", $customer_id, $filter_type);
	mysqli_stmt_execute($stmt);
	$history = mysqli_stmt_get_result($stmt);
}
else
{
	$filter_type = "all";
	$history = mysqli_query($con, "SELECT * FROM wallet_transactions WHERE customer_id = $customer_id ORDER BY id DESC");
}

$title = "My Wallet";
include("header.php");
$account_tab = "wallet";
include("account_menu.php");
?>

<div class="account-card">
	<div class="wallet-head">
		<div>
			<h2>My Wallet</h2>
			<p class="wallet-sub">Use your wallet for one-click checkout. Order refunds return here automatically.</p>
		</div>
		<span class="wallet-status-pill"><span class="wallet-status-dot"></span>Instant Refund Active</span>
	</div>

	<div class="wallet-hero">
		<svg class="wallet-hero-watermark" viewBox="0 0 240 240" fill="none" aria-hidden="true">
			<circle cx="130" cy="120" r="100" stroke="currentColor" stroke-width="1.4"/>
			<circle cx="130" cy="120" r="72" stroke="currentColor" stroke-width="1.1"/>
			<path d="M130 52c28 22 38 56 10 92-26-22-38-56-10-92z" stroke="currentColor" stroke-width="1.4"/>
			<path d="M130 68v76" stroke="currentColor" stroke-width="1.1"/>
		</svg>
		<div class="wallet-hero-info">
			<span class="wallet-hero-label">Available Balance</span>
			<div class="wallet-hero-amount"><?php echo money($balance); ?></div>
			<div class="wallet-hero-meta">Ready for delivery &amp; self pick-up orders</div>
		</div>
		<div class="wallet-hero-actions">
			<a href="#topupSection" class="btn wallet-hero-cta">Top Up Now &darr;</a>
		</div>
	</div>

	<div class="wallet-stats-row">
		<div class="wallet-stat-card">
			<span class="wallet-stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><polyline points="19 12 12 19 5 12"></polyline></svg></span>
			<div><span class="wallet-stat-label">Total Topped Up</span><div class="wallet-stat-val"><?php echo money($total_topup); ?></div></div>
		</div>
		<div class="wallet-stat-card">
			<span class="wallet-stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8h12l-1.1 10.1a2 2 0 0 1-2 1.9H9.1a2 2 0 0 1-2-1.9L6 8Z"></path><path d="M9 8V6a3 3 0 0 1 6 0v2"></path></svg></span>
			<div><span class="wallet-stat-label">Total Spent</span><div class="wallet-stat-val"><?php echo money($total_spent); ?></div></div>
		</div>
		<div class="wallet-stat-card">
			<span class="wallet-stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 14 4 9 9 4"></polyline><path d="M20 20v-7a4 4 0 0 0-4-4H4"></path></svg></span>
			<div><span class="wallet-stat-label">Total Refunded</span><div class="wallet-stat-val"><?php echo money($total_refund); ?></div></div>
		</div>
	</div>
</div>

<div class="account-card" id="topupSection">
	<div class="wallet-head" style="margin-bottom:16px;">
		<div>
			<h2>Top Up Wallet</h2>
			<p class="wallet-sub">Add between RM 1 and RM 1,000. Simulated demo payment &mdash; no real money is taken.</p>
		</div>
	</div>

	<?php if ($error != "") { ?><p class="error-banner"><?php echo htmlspecialchars($error); ?></p><?php } ?>

	<?php if ($confirm_bank) { ?>

		<form method="post" class="wallet-fpx-confirm">
			<div class="wallet-fpx-head">
				<span class="wallet-method-icon" style="background:#113B2D;color:#FFFFFF;border-color:#113B2D;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18"></path><path d="M5 21V10"></path><path d="M19 21V10"></path><path d="M9 21V10"></path><path d="M15 21V10"></path><path d="M2 10l10-7 10 7"></path></svg></span>
				<div>
					<h3><?php echo htmlspecialchars($bank); ?> &ndash; Simulated FPX Payment</h3>
					<p>Confirm your demo bank authorization. No real money is taken.</p>
				</div>
			</div>
			<div class="wallet-fpx-summary">
				<div class="wallet-fpx-row"><span>Payment Method</span><strong>Online Banking (FPX)</strong></div>
				<div class="wallet-fpx-row"><span>Selected Bank</span><strong><?php echo htmlspecialchars($bank); ?></strong></div>
				<div class="wallet-fpx-row"><span>Processing Fee</span><strong>RM 0.00</strong></div>
				<div class="wallet-fpx-row"><span>Top-Up Amount</span><strong style="font-size:16px;"><?php echo money($confirm_amount); ?></strong></div>
			</div>
			<input type="hidden" name="amount" value="<?php echo htmlspecialchars($amount_text); ?>">
			<input type="hidden" name="method" value="Online Banking (FPX)">
			<input type="hidden" name="bank" value="<?php echo htmlspecialchars($bank); ?>">
			<div class="wallet-fpx-actions">
				<button type="submit" name="confirmbankbtn" class="btn">Confirm &amp; Pay <?php echo money($confirm_amount); ?></button>
				<a href="wallet.php" class="btn btn-outline">Cancel</a>
			</div>
		</form>

	<?php } else {
		$preset_amounts = array(20, 50, 100, 200);
		$numeric_amount = 0;
		if (money_ok($amount_text))
			$numeric_amount = (float)$amount_text;
		$popular_banks = array("Maybank2u", "CIMB Clicks", "Public Bank (PBe)");
	?>

		<form method="post">
			<span class="wallet-section-label">1. Select Amount</span>
			<div class="wallet-preset-grid">
				<?php foreach ($preset_amounts as $pa) { ?>
					<button type="button" class="wallet-preset-btn<?php if ($numeric_amount == $pa) echo " is-active"; ?>" onclick="setWalletAmount(<?php echo $pa; ?>)">RM <?php echo $pa; ?></button>
				<?php } ?>
			</div>

			<div class="wallet-amount-input-wrap">
				<span class="wallet-amount-prefix">RM</span>
				<input type="number" name="amount" id="amount" min="1" max="1000" step="0.01" placeholder="e.g. 50" value="<?php echo htmlspecialchars($amount_text); ?>" oninput="syncWalletPreset()">
				<span class="wallet-amount-hint">Min RM 1 &middot; Max RM 1,000</span>
			</div>

			<span class="wallet-section-label">2. Payment Method</span>
			<div class="wallet-method-grid">
				<label class="wallet-method-card<?php if ($method == "Online Banking (FPX)") echo " is-selected"; ?>" id="methodFpxCard">
					<input type="radio" name="method" value="Online Banking (FPX)" <?php if ($method == "Online Banking (FPX)") echo "checked"; ?> onchange="showWalletPayBox(this.value)">
					<span class="wallet-method-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18"></path><path d="M5 21V10"></path><path d="M19 21V10"></path><path d="M9 21V10"></path><path d="M15 21V10"></path><path d="M2 10l10-7 10 7"></path></svg></span>
					<span class="wallet-method-text">
						<strong>Online Banking (FPX)</strong>
						<span>Maybank2u, CIMB, Public Bank &amp; more</span>
					</span>
					<span class="wallet-method-radio"></span>
				</label>

				<label class="wallet-method-card<?php if ($method == "Credit / Debit Card") echo " is-selected"; ?>" id="methodCardCard">
					<input type="radio" name="method" value="Credit / Debit Card" <?php if ($method == "Credit / Debit Card") echo "checked"; ?> onchange="showWalletPayBox(this.value)">
					<span class="wallet-method-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg></span>
					<span class="wallet-method-text">
						<strong>Credit / Debit Card</strong>
						<span>Visa / Mastercard &middot; Never saved</span>
					</span>
					<span class="wallet-method-radio"></span>
				</label>
			</div>

			<div id="wallet-bank-box" class="wallet-detail-panel" <?php if ($method == "Credit / Debit Card") echo "style='display:none'"; ?>>
				<span class="wallet-section-label" style="font-size:12px;">Quick Select Popular Bank</span>
				<div class="wallet-bank-chips">
					<?php foreach ($popular_banks as $pb) { ?>
						<button type="button" class="wallet-bank-chip<?php if ($bank == $pb) echo " is-active"; ?>" onclick="setWalletBank('<?php echo htmlspecialchars($pb, ENT_QUOTES); ?>')"><?php echo htmlspecialchars($pb); ?></button>
					<?php } ?>
				</div>
				<div class="field">
					<label for="bank">Choose Your Bank</label>
					<select name="bank" id="bank" onchange="syncWalletBankChips()">
						<option value="">-- Select a bank --</option>
						<?php foreach ($banks as $b) { ?>
							<option value="<?php echo htmlspecialchars($b); ?>" <?php if ($bank == $b) echo "selected"; ?>><?php echo htmlspecialchars($b); ?></option>
						<?php } ?>
					</select>
				</div>
			</div>

			<div id="wallet-card-box" class="wallet-detail-panel" <?php if ($method != "Credit / Debit Card") echo "style='display:none'"; ?>>
				<div class="field"><label for="card_name">Name on Card</label><input type="text" name="card_name" id="card_name" maxlength="100" placeholder="e.g. Aisyah Rahman" value="<?php echo htmlspecialchars($card_name); ?>"></div>
				<div class="field"><label for="card_number">Card Number (16 numbers)</label><input type="text" name="card_number" id="card_number" maxlength="19" placeholder="1234 5678 9012 3456" value="<?php echo htmlspecialchars($card_number); ?>"></div>
				<div class="field-row">
					<div class="field"><label for="card_expiry">Expiry (MM/YY)</label><input type="text" name="card_expiry" id="card_expiry" maxlength="5" placeholder="08/28" value="<?php echo htmlspecialchars($card_expiry); ?>"></div>
					<div class="field"><label for="card_cvv">CVV</label><input type="password" name="card_cvv" id="card_cvv" maxlength="3" placeholder="123"></div>
				</div>
			</div>

			<div class="wallet-action-row">
				<button type="submit" name="topupbtn" class="btn" id="walletTopupBtn">Continue to Top Up<?php if ($numeric_amount >= 1) echo " " . money($numeric_amount); ?> &rarr;</button>
				<span class="wallet-security-note">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
					Demo payment only &middot; Refunds return to this wallet
				</span>
			</div>
		</form>

	<?php } ?>
</div>

<div class="account-card">
	<div class="wallet-history-head">
		<h2>Transaction History</h2>
		<div class="wallet-history-filters">
			<a class="chip<?php if ($filter_type == "all") echo " active"; ?>" href="wallet.php">All</a>
			<?php foreach ($allowed_types as $t) { ?>
				<a class="chip<?php if ($filter_type == $t) echo " active"; ?>" href="wallet.php?type=<?php echo urlencode($t); ?>"><?php echo $t; ?></a>
			<?php } ?>
		</div>
	</div>
	<?php if (mysqli_num_rows($history) == 0) { ?>
		<div class="wallet-empty">
			<span class="rewards-empty-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 7H5a2 2 0 0 1 0-4h13v4"></path><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1V8a1 1 0 0 0-1-1H5"></path></svg></span>
			<strong>No wallet activity found</strong>
			<p>Your top-ups, order payments, and instant refunds will appear here automatically.</p>
		</div>
	<?php } else { ?>
		<div class="wallet-ledger">
			<?php while ($h = mysqli_fetch_assoc($history)) {
				$tcls = "is-topup";
				$icon_svg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><polyline points="19 12 12 19 5 12"></polyline></svg>';
				if ($h["type"] == "Payment")
				{
					$tcls = "is-payment";
					$icon_svg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="19" x2="12" y2="5"></line><polyline points="5 12 12 5 19 12"></polyline></svg>';
				}
				else if ($h["type"] == "Refund")
				{
					$tcls = "is-refund";
					$icon_svg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 14 4 9 9 4"></polyline><path d="M20 20v-7a4 4 0 0 0-4-4H4"></path></svg>';
				}
			?>
				<div class="ledger-row">
					<span class="ledger-icon <?php echo $tcls; ?>"><?php echo $icon_svg; ?></span>
					<div class="ledger-info">
						<div class="ledger-note"><?php echo htmlspecialchars($h["note"]); ?></div>
						<div class="ledger-date"><?php echo date("j M Y, g:i a", strtotime($h["created_at"])); ?></div>
					</div>
					<span class="ledger-pill <?php echo $tcls; ?>"><?php echo htmlspecialchars($h["type"]); ?></span>
					<div class="ledger-amount <?php if ($h["amount"] > 0) echo "is-in"; else echo "is-out"; ?>"><?php if ($h["amount"] > 0) echo "+ " . money($h["amount"]); else echo "- " . money(-$h["amount"]); ?></div>
				</div>
			<?php } ?>
		</div>
	<?php } ?>
</div>

</div></div></section>

<?php include("footer.php"); ?>
