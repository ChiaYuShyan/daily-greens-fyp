<?php
include("dataconnection.php");
include("functions.php");

$title = "About Us";
include("header.php");
?>

<div class="page-banner">
	<h1>About Us</h1>
	<p>The story behind Daily Greens.</p>
</div>

<div class="about-hero-gallery">
	<figure>
		<img src="Index_image/About_us/Storefront_Front.jpg" alt="Daily Greens storefront">
		<figcaption>Our storefront</figcaption>
	</figure>
	<figure>
		<img src="Index_image/About_us/Store_Interior.jpg" alt="Inside the Daily Greens store">
		<figcaption>Inside the shop</figcaption>
	</figure>
</div>

<section class="info-section about-section">
	<div class="about-cards">
		<div class="info-card">
			<span class="about-icon">🌱</span>
			<h2>Our Story</h2>
			<p>Daily Greens started as a small neighbourhood stall with one simple idea: organic groceries shouldn't be complicated or overpriced. Today we work directly with local farms to bring fresh, honest produce straight to your door.</p>
		</div>
		<div class="info-card">
			<span class="about-icon">🎯</span>
			<h2>Our Mission</h2>
			<p>We make it easy for busy households to eat well — 100% organic, ethically sourced, and delivered to your door or ready for pick-up at our Melaka store.</p>
		</div>
		<div class="info-card">
			<span class="about-icon">💚</span>
			<h2>Our Values</h2>
			<p>Certified organic ingredients, eco-friendly packaging, fair prices for farmers, and honest labeling on every single product we sell.</p>
		</div>
		<div class="info-card">
			<span class="about-icon">🏪</span>
			<h2>Visit Our Store</h2>
			<p>Come say hello in person — fresh produce restocked every morning, and our two shop cats are almost always around the counter.</p>
		</div>
	</div>
</section>

<section class="team-section">
	<h2>Meet the Team</h2>
	<p class="team-intro">The people behind Daily Greens.</p>
	<div class="team-grid">
		<div class="team-card">
			<div class="team-avatar"><img src="Index_image/About_us/team/chia_yu_shyan.jpg" alt="Chia Yu Shyan"></div>
			<h3>Chia Yu Shyan</h3>
			<p class="team-role">Founder &amp; Store Manager</p>
			<p class="team-bio">Started Daily Greens to make organic groceries simple and fairly priced. Looks after the shop, our partner farms and every customer who walks in.</p>
		</div>
		<div class="team-card">
			<div class="team-avatar"><img src="Index_image/About_us/team/ting_wei_han.jpg" alt="Ting Wei Han"></div>
			<h3>Ting Wei Han</h3>
			<p class="team-role">Head of Sourcing</p>
			<p class="team-bio">Works directly with local farms around Melaka, picks the freshest produce each morning and checks that everything we stock is truly organic.</p>
		</div>
		<div class="team-card">
			<div class="team-avatar"><img src="Index_image/About_us/team/yong_lei_hong.jpg" alt="Yong Lei Hong"></div>
			<h3>Yong Lei Hong</h3>
			<p class="team-role">Operations &amp; Delivery Lead</p>
			<p class="team-bio">Runs packing and delivery, making sure every order leaves the store on time and reaches your door fresh.</p>
		</div>
	</div>
</section>

<?php include("footer.php"); ?>
