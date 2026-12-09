<div class="product-groups">
	<?php foreach ($groups as $group): ?>
		<div class="product-group">
			<h2><?php echo htmlspecialchars($group->name(), ENT_QUOTES, 'UTF-8'); ?></h2>
<?php
	$items = $group->items();
	print "Items: ";
	print_r($items);
?>
		</div>
	<?php endforeach; ?>
</div>
