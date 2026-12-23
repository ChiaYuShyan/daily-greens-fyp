<?php

$account_links = array(
	"profile" => array("account.php", "Profile", '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle>'),
	"orders" => array("orders.php", "My Orders", '<path d="M5 7h14l1 12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2L5 7z"></path><path d="M5 7l2-3h10l2 3"></path>'),
	"wallet" => array("wallet.php", "My Wallet", '<path d="M20 7H5a2 2 0 0 1 0-4h13v4"></path><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1V8a1 1 0 0 0-1-1H5"></path><path d="M16 14h2"></path>'),
	"rewards" => array("rewards.php", "My Rewards", '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>'),
	"vouchers" => array("vouchers.php", "My Vouchers", '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><circle cx="7" cy="7" r="1.2"></circle>'),
	"addresses" => array("addresses.php", "Addresses", '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle>'),
	"support" => array("support.php", "Customer Support", '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>')
);
?>
<section class="account-page">
	<div class="account-hub">
		<nav class="account-hub-nav" aria-label="Account menu">
			<div class="sidebar-eyebrow">Member Lounge</div>
			<?php
			foreach ($account_links as $key => $link)
			{
				$class = "account-hub-link";
				if ($key == $account_tab)
					$class .= " active";
				echo "<a class='$class' href='" . $link[0] . "'>";
				echo '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $link[2] . '</svg>';
				echo "<span>" . $link[1] . "</span></a>";
			}
			?>
			<a class="account-hub-link account-hub-logout" href="logout.php">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
				<span>Log Out</span>
			</a>
		</nav>
		<div class="account-hub-content">
