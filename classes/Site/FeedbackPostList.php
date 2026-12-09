<?php
	/** @class FeedbackPostList
	 * Class for searching and retrieving feedback posts
	 */
	namespace Site;

	class FeedbackPostList Extends \BaseListClass {
		public function __construct() {
			$this->_modelName = '\Site\FeedbackPost';
		}

		public function findAdvanced($parameters, $advanced, $controls): array {
			$this->clearError();
			$this->resetCount();

			// Initialize Database Service
			$database = new \Database\Service();

			// Dereference Working Class
			$workingClass = new $this->_modelName;

			// Build Query
			$find_objects_query = "
				SELECT	*
				FROM	feedback_posts
				WHERE	1 = 1
			";

			if (!empty($parameters['user_id'])) {
				$find_objects_query .= " AND user_id = ?";
				$database->AddParam(intval($parameters['user_id']));
			}
			if (!empty($parameters['date_posted_after'])) {
				$find_objects_query .= " AND date_posted >= ?";
				$database->AddParam($parameters['date_posted_after']);
			}
			if (!empty($parameters['date_posted_before'])) {
				$find_objects_query .= " AND date_posted <= ?";
				$database->AddParam($parameters['date_posted_before']);
			}
			if (!empty($parameters['searchString'])) {
				$find_objects_query .= " AND message LIKE ?";
				$database->AddParam('%' . $parameters['searchString'] . '%');
			}
			$rs = $database->Execute($find_objects_query);
			if (! $rs) {
				$this->SQLError($database->ErrorMsg());
				return array();
			}

			// Build Results
			$objects = array();
			while (list($id) = $rs->FetchRow()) {
				$object = new $this->_modelName($id);
				array_push($objects,$object);
				$this->incrementCount();
			}
			return $objects;
		}
	}