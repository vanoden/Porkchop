<div class="product-groups">
	<?php foreach ($groups as $group): ?>
		<div class="product-group">
			<h2><?php echo htmlspecialchars($group->title, ENT_QUOTES, 'UTF-8'); ?></h2>
		</div>
	<?php endforeach; ?>
</div>