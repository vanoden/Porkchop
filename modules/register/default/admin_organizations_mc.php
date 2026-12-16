<?php
	/** @view /_register/admin_organizations
	 * This Administrative view lists all organizations associated with a
	 * provide set of filters.
	 * A. Caravello 11/12/2002
	 */
	$porkchop = new \Porkchop();
	$page = $porkchop->site()->page();
	$page->requirePrivilege('manage customers');

	# Configure Pagination
    $pagination = new \Site\Page\Pagination();
    $pagination->forwardParameters(array('hidden','deleted','expired','name','searchedTag','sort_field','sort_direction'));
	$pageSizeOptions = array(10, 25, 50, 100);
	$pageSize = (int) $pagination->size();
	if (!in_array($pageSize, $pageSizeOptions, true)) $pageSize = 25;
	$pagination->size($pageSize);

	$sortColumns = array('code', 'name', 'status', 'members', 'devices');
	$sortField = $_REQUEST['sort_field'] ?? 'name';
	if (!in_array($sortField, $sortColumns, true)) {
		$page->addError('Invalid sort field');
		$sortField = 'name';
	}
	$sortDirection = strtolower((string) ($_REQUEST['sort_direction'] ?? 'asc'));
	if (!in_array($sortDirection, array('asc', 'desc'), true)) {
		$page->addError('Invalid sort direction');
		$sortDirection = 'asc';
	}

	// Security - Only Register Module Operators or Managers can see other customers
	$organizationlist = new \Register\OrganizationList();
	$organization = new \Register\Organization();

	// Initialize Parameter Array
	$find_parameters = array();
	$controls = array(
		'sort' => $sortField,
		'order' => $sortDirection,
	);
	if (isset($_REQUEST['name'])) {
		$find_parameters['name'] = $_REQUEST['name'];
		$controls['like'] = array('name');
	}

	// Initialize status array based on checkboxes
	$find_parameters['status'] = array();
	
	// If no filters are selected, show only NEW and ACTIVE by default
	if (empty($_REQUEST['deleted']) && empty($_REQUEST['expired']) && empty($_REQUEST['hidden'])) {
		$find_parameters['status'] = array('NEW', 'ACTIVE');
	} else {
		// Only add the statuses that are checked
		if (isset($_REQUEST['deleted']) && $_REQUEST['deleted'] == 1) array_push($find_parameters['status'], 'DELETED');
		if (isset($_REQUEST['expired']) && $_REQUEST['expired'] == 1) array_push($find_parameters['status'], 'EXPIRED');
		if (isset($_REQUEST['hidden']) && $_REQUEST['hidden'] == 1) array_push($find_parameters['status'], 'HIDDEN');
	}
	
	if (!empty($_REQUEST['searchedTag'])) $find_parameters['searchedTag'] = $_REQUEST['searchedTag'];

	// Get Count before Pagination
	$organizationlist->find($find_parameters,['ids' => true]);
	$total_organizations = $organizationlist->count($find_parameters);
	if ($organizationlist->error()) $page->addError($organizationlist->error());

	// Add Pagination to Query
	$controls["limit"] = $pagination->size();
	$controls["offset"] = $pagination->startId();

	// Get Records
	$organizations = $organizationlist->find($find_parameters,$controls);
	if ($organizationlist->error()) $page->addError("Error finding organizations: ".$organizationlist->error());

    // get tags for organization filter dropdown
    $organizationTags = $organizationlist->getDistinctTags();
	if ($organizationlist->error()) $page->addError($organizationlist->error());
	if (!is_array($organizationTags)) $organizationTags = array();

	$page->title("Organizations");
	$page->setAdminMenuSection("Customer");  // Keep Customer section open
	$page->instructions = "Fill in the search field.  Use * for a wildcard.  Or click an organization code to see details.";
    $page->addBreadcrumb("Customer");
    $page->addBreadcrumb("Organizations","/_register/admin_organizations");
    $pagination->count($total_organizations);