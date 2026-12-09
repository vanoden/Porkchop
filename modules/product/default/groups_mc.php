<?php
	/** @view /_product/groups
	 * Public view: render the product groups HTML for optional version id (database id of product_versions).
	 * URL: /_product/groups/{product_code} or /_product/groups/{product_code}/{published_version_id}
	 */
	$site = new \Site();
	$page = $site->page();

	$parameters = [
		'parent_id' => 0
	];

	if (!empty($_REQUEST['parent_code'])) {
		$parent = new \Product\Item();
		if (!$parent->get($_REQUEST['parent_code'])) $this->error("Parent product '".$_REQUEST['parent_code']."' not found");
		if (! $parent->id) $this->error("Parent product '".$_REQUEST['parent_code']."' not found");
		$parameters['parent_id'] = $parent->id;
	}

	// Get Groups in current selected group
	$groupList = new \Product\GroupList();
	$groups = $groupList->find($parameters);
