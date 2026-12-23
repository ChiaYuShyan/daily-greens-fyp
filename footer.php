<footer>
	<div class="footer-top">
		<div class="footer-brand">
			<div class="logo-text">Daily Greens</div>
			<p>Organic groceries, sourced with care and delivered fresh around Melaka.</p>
			<div class="footer-payments">
				<h3>We Accept</h3>
				<div class="payment-row">
					<span class="payment-badge" style="--pay-color:#1a3b8f;">VISA</span>
					<span class="payment-badge" style="--pay-color:#eb6440;">Mastercard</span>
					<span class="payment-badge" style="--pay-color:#3f5c39;">FPX</span>
					<span class="payment-badge" style="--pay-color:#0088cc;">TNG eWallet</span>
					<span class="payment-badge" style="--pay-color:#5c2d91;">GrabPay</span>
					<span class="payment-badge" style="--pay-color:#57744c;">Daily Greens Wallet</span>
				</div>
			</div>
		</div>
		<div class="footer-col">
			<h3>Shop</h3>
			<ul>
				<li><a href="shop.php?best=1">Best Sellers</a></li>
				<li><a href="shop.php">Shop All</a></li>
				<?php
				$footer_cats = mysqli_query($con, "SELECT * FROM categories WHERE parent_id IS NULL ORDER BY id");
				while ($cat = mysqli_fetch_assoc($footer_cats))
				{
					echo "<li><a href='shop.php?cat=" . $cat["category_key"] . "'>" . htmlspecialchars($cat["label"]) . "</a></li>";
				}
				?>
			</ul>
		</div>
		<div class="footer-col">
			<h3>Help</h3>
			<ul>
				<li><a href="shipping.php">Shipping Policy</a></li>
				<li><a href="contact.php">Contact Us</a></li>
				<li><a href="reviews.php">Reviews</a></li>
			</ul>
		</div>
		<div class="footer-col">
			<h3>Company</h3>
			<ul>
				<li><a href="about.php">About Us</a></li>
				<li><a href="Admin/login.php">Admin Panel</a></li>
			</ul>
		</div>
	</div>
	<p style="text-align:center;">© 2026 Daily Greens Organic Grocer. All rights reserved.</p>
</footer>

<div class="whatsapp-widget">
	<a class="whatsapp-btn" href="https://wa.me/60167288144" target="_blank" title="Chat with us on WhatsApp">
		<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5c-1.3 0-2.5-.3-3.6-.8L3 21l1.9-5.7A8.5 8.5 0 1 1 21 11.5Z"></path></svg>
	</a>
</div>

<script src="main.js"></script>
<script src="account.js"></script>
</body>
</html>
