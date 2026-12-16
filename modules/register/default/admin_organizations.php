<script src="/js/sort.js"></script>
<script>
	var sortFields = ['code', 'name', 'status', 'members', 'devices'];
	var defaultSortField = 'name';
	var formName = 'orgSearch';
</script>
<script src="/js/sortHelper.js"></script>
<script type="text/javascript">
	function resetPaginationAndSearch() {
		document.getElementById('pagination_start_id').value = '0';
	}
	function sortOrganizations(field) {
		var fieldElem = document.getElementById('sort_field');
		var dirElem = document.getElementById('sort_direction');
		if (!fieldElem || !dirElem) return false;
		if (fieldElem.value === field) {
			dirElem.value = dirElem.value === 'asc' ? 'desc' : 'asc';
		}
		else {
			fieldElem.value = field;
			dirElem.value = 'desc';
		}
		resetPaginationAndSearch();
		document.getElementById('orgSearch').submit();
		return false;
	}
	function updateReport() {
		resetPaginationAndSearch();
		document.getElementById('orgSearch').submit();
		return false;
	}
</script>

<?= $page->showAdminPageInfo(); ?>

<form id="orgSearch" method="get" class="monitor-admin-list register-admin-organizations">
	<input type="hidden" id="pagination_start_id" name="pagination_start_id" value="<?=htmlspecialchars((string)$pagination->startId(), ENT_QUOTES, 'UTF-8')?>">
	<input type="hidden" id="sort_field" name="sort_field" value="<?=htmlspecialchars($sortField, ENT_QUOTES, 'UTF-8')?>">
	<input type="hidden" id="sort_direction" name="sort_direction" value="<?=htmlspecialchars($sortDirection, ENT_QUOTES, 'UTF-8')?>">

	<div class="filter-bar">
		<div class="filter-bar__controls">
			<div class="form-field filter-bar__search">
				<label for="searchOrganizationInput">Organization</label>
				<input type="text" id="searchOrganizationInput" name="name" placeholder="organization name" value="<?=htmlspecialchars($_REQUEST['name'] ?? '', ENT_QUOTES, 'UTF-8')?>"/>
			</div>
			<div class="form-field">
				<label for="searchedTag">Tag</label>
				<select name="searchedTag" id="searchedTag">
					<option value="">All Tags</option>
<?php	foreach ($organizationTags as $tag) { ?>
					<option value="<?=htmlspecialchars($tag, ENT_QUOTES, 'UTF-8')?>"<?php if (($tag ?? '') == ($_REQUEST['searchedTag'] ?? '')) print " selected"; ?>><?=htmlspecialchars($tag)?></option>
<?php	} ?>
				</select>
			</div>
			<div class="form-field form-field--narrow">
				<label for="pagination_size">Per page</label>
				<select id="pagination_size" name="<?=htmlspecialchars($pagination->sizeElemName, ENT_QUOTES, 'UTF-8')?>" onchange="updateReport()">
<?php	foreach ($pageSizeOptions as $pageSizeOption) { ?>
					<option value="<?=$pageSizeOption?>"<?=$pagination->size() === $pageSizeOption ? ' selected' : ''?>><?=$pageSizeOption?></option>
<?php	} ?>
				</select>
			</div>
		</div>
		<div class="form-field form-field--checks register-admin-organizations-filter-checks">
			<span class="form-field__group-label">Status</span>
			<div class="form-field__check-options">
			<label class="check-field">
				<input type="checkbox" name="hidden" value="1" <?php if (!empty($_REQUEST['hidden'])) print "checked"; ?>>
				Hidden
			</label>
			<label class="check-field">
				<input type="checkbox" name="expired" value="1" <?php if (!empty($_REQUEST['expired'])) print "checked"; ?>>
				Expired
			</label>
			<label class="check-field">
				<input type="checkbox" name="deleted" value="1" <?php if (!empty($_REQUEST['deleted'])) print "checked"; ?>>
				Deleted
			</label>
			</div>
		</div>
		<div class="button-group filter-bar__actions">
			<button type="submit" id="searchOrganizationButton" name="btn_search" value="Search" onclick="resetPaginationAndSearch()">Search</button>
			<a class="button btn-secondary" href="<?=PATH?>/_register/admin_organization">Add Organization</a>
		</div>
	</div>

	<h2>Organizations [<?=$total_organizations?>]</h2>
	<table class="responsive-table responsive-table--banded">
		<thead>
			<tr>
				<th scope="col" class="col-w-15 sortableHeader" id="code-sortable-column" onclick="sortOrganizations('code')">ID</th>
				<th scope="col" class="col-w-30 sortableHeader" id="name-sortable-column" onclick="sortOrganizations('name')">Name</th>
				<th scope="col" class="col-w-10 sortableHeader" id="status-sortable-column" onclick="sortOrganizations('status')">Status</th>
				<th scope="col" class="col-w-10 sortableHeader" id="members-sortable-column" onclick="sortOrganizations('members')">Members</th>
				<th scope="col" class="col-w-10 sortableHeader" id="devices-sortable-column" onclick="sortOrganizations('devices')">Devices</th>
			</tr>
		</thead>
		<tbody>
<?php	if (is_array($organizations) && count($organizations)) {
		foreach ($organizations as $organization) { ?>
			<tr>
				<td data-label="ID"><a href="<?=PATH."/_register/admin_organization?organization_id=".$organization->id?>"><?=htmlspecialchars($organization->code)?></a></td>
				<td data-label="Name"><?=htmlspecialchars($organization->name)?></td>
				<td data-label="Status"><?=htmlspecialchars($organization->status)?></td>
				<td data-label="Members"><?=htmlspecialchars((string)$organization->activeHumans())?></td>
				<td data-label="Devices"><a href="<?=PATH."/_register/inventory_report?organization_id=".$organization->id?>"><?=htmlspecialchars((string)$organization->activeDevices())?></a></td>
			</tr>
<?php	}
	} else { ?>
			<tr>
				<td colspan="5">No organizations found</td>
			</tr>
<?php } ?>
		</tbody>
	</table>

	<?=$pagination->renderBar()?>
</form>
