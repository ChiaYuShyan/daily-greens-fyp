<?php
include("check.php");

if (isset($_GET["hide"]))
{
	$id = (int)$_GET["hide"];
	$r = mysqli_fetch_assoc(mysqli_query($con, "SELECT name, is_hidden FROM reviews WHERE id = $id"));
	if ($r)
	{
		mysqli_query($con, "UPDATE reviews SET is_hidden = 1 - is_hidden WHERE id = $id");
		if ($r["is_hidden"] == 0)
			log_admin($con, "Hide review", "Review by " . $r["name"]);
		else
			log_admin($con, "Show review", "Review by " . $r["name"]);
	}
	go_back("reviews.php");
}

if (isset($_GET["delete"]))
{
	$id = (int)$_GET["delete"];
	$r = mysqli_fetch_assoc(mysqli_query($con, "SELECT name FROM reviews WHERE id = $id"));
	if ($r)
	{
		mysqli_query($con, "DELETE FROM reviews WHERE id = $id");
		log_admin($con, "Delete review", "Review by " . $r["name"]);
		admin_message("Review deleted.");
	}
	go_back("reviews.php");
}

$show = isset($_GET["show"]) ? $_GET["show"] : "all";
$where = "1 = 1";
if ($show == "visible")
	$where = "reviews.is_hidden = 0";
if ($show == "hidden")
	$where = "reviews.is_hidden = 1";

$page = isset($_GET["page"]) ? (int)$_GET["page"] : 1;
if ($page < 1)
	$page = 1;
$row = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) AS n FROM reviews WHERE $where"));
$total = $row["n"];
$pages = ceil($total / 20);
$offset = ($page - 1) * 20;

$reviews = mysqli_query($con, "SELECT reviews.*, products.name AS product_name FROM reviews LEFT JOIN products ON products.id = reviews.product_id
                               WHERE $where ORDER BY reviews.id DESC LIMIT 20 OFFSET $offset");

$page_title = "Reviews";
$admin_page = "reviews";
include("header.php");
?>

<div class="admin-topbar">
	<div>
		<h1>Reviews</h1>
		<p>Hide a review to take it off the shop without deleting it.</p>
	</div>
</div>

<div class="admin-card">
	<div class="filter-row" style="justify-content:flex-start; margin:0 0 18px;">
		<a class="chip<?php if ($show == "all") echo " active"; ?>" href="reviews.php">All</a>
		<a class="chip<?php if ($show == "visible") echo " active"; ?>" href="reviews.php?show=visible">Visible</a>
		<a class="chip<?php if ($show == "hidden") echo " active"; ?>" href="reviews.php?show=hidden">Hidden</a>
	</div>

	<table class="admin-table admin-table-compact">
		<tr><th>Date</th><th>Customer</th><th>About</th><th>Rating</th><th>Review</th><th>Status</th><th class="admin-actions-cell">Actions</th></tr>
		<?php while ($r = mysqli_fetch_assoc($reviews)) { ?>
			<tr <?php if ($r["is_hidden"] == 1) echo "class='admin-row-unlisted'"; ?>>
				<td><?php echo date("j M Y", strtotime($r["created_at"])); ?></td>
				<td><?php echo htmlspecialchars($r["name"]); ?></td>
				<td><?php if ($r["product_name"] != "") echo htmlspecialchars($r["product_name"]); else echo "The shop"; ?></td>
				<td class="admin-review-stars"><?php echo star_text($r["rating"]); ?></td>
				<td class="admin-cell-wrap">
					<?php echo htmlspecialchars($r["review_text"]); ?>
					<?php if ($r["photo_path"] != "") { ?><br><a href="../<?php echo $r["photo_path"]; ?>" target="_blank">See photo</a><?php } ?>
				</td>
				<td><?php if ($r["is_hidden"] == 1) echo "Hidden"; else echo "Visible"; ?></td>
				<td class="admin-actions-cell">
					<div class="admin-actions">
						<a class="btn btn-outline btn-sm" href="reviews.php?hide=<?php echo $r["id"]; ?>"><?php if ($r["is_hidden"] == 1) echo "Show"; else echo "Hide"; ?></a>
						<a class="btn btn-danger btn-sm" href="reviews.php?delete=<?php echo $r["id"]; ?>" onclick="return confirm('Delete this review?')">Delete</a>
					</div>
				</td>
			</tr>
		<?php } ?>
	</table>
	<?php if ($total == 0) echo "<p class='admin-empty'>No reviews here.</p>"; ?>

	<?php if ($pages > 1) { ?>
		<div class="admin-pager-bar">
			<span>Page <?php echo $page; ?> of <?php echo $pages; ?> (<?php echo $total; ?> reviews)</span>
			<span>
				<?php if ($page > 1) { ?><a class="btn btn-outline btn-sm" href="reviews.php?show=<?php echo $show; ?>&page=<?php echo $page - 1; ?>">Previous</a><?php } ?>
				<?php if ($page < $pages) { ?><a class="btn btn-outline btn-sm" href="reviews.php?show=<?php echo $show; ?>&page=<?php echo $page + 1; ?>">Next</a><?php } ?>
			</span>
		</div>
	<?php } ?>
</div>

<?php include("footer.php"); ?>
