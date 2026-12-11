<?php
	namespace Product;

	class Instance extends \BaseModel {
		public ?string $code = null;
		public string $name = "";
		public ?int $product_id = null;
		public $organization;
		public ?int $organization_id = null;
        public ?string $asset_code = null;
		public string $status = 'ACTIVE';

		/**
		 * Constructor
		 * @param int $id
		 * @param bool $flat
		 */
		public function __construct($id = 0, $flat = false) {
			$this->_tableName = "monitor_assets";
			$this->_tableIDColumn = "asset_id";
			$this->_tableUKColumn = null;
			$this->_metaTableName = "monitor_asset_metadata";
			$this->_tableMetaFKColumn = "asset_id";
			$this->_tableMetaKeyColumn = "key";
			$this->_cacheKeyPrefix = "product.instance";
            $this->_aliasField("asset_code","code");
			$this->_aliasField("asset_name","name");
			$this->_auditEvents = true;
    		    parent::__construct($id, $flat);
		}

		/**
		 * Polymorphic wrapper of the get method allowing
		 * request with or without a specified product id
		 * @param mixed $name
		 * @param mixed $parameters
		 * @return bool
		 */
		public function __call($name,$parameters) {
			if ($name == 'get' && count($parameters) == 2) return $this->getWithProduct($parameters[0],$parameters[1]);
			elseif ($name == 'get') {
				if (empty($parameters[0])) {
					$this->error("Code parameter cannot be null");
					return false;
				}
				return $this->getSimple($parameters[0]);
			}
			elseif ($name == 'setMetadata') {
				if (gettype($parameters[0]) == 'object') return $this->setMetadataObject($parameters[0], $parameters[1]);
				else return $this->setMetadataScalar($parameters[0], $parameters[1]);
			}
			else {
				$this->error("Invalid method '".$name."' called on ".get_class($this)." object");
				return false;
			}
		}

		/**
		 * Add a new product instance
		 * @param array $parameters
		 * @return bool
		 */
		public function add($parameters = []) {
			$this->clearError();

			// Initialize Database Service
			$database = new \Database\Service();

			// Validate input
			if (! $this->validCode($parameters['code'])) {
				$this->error("Invalid code");
				return false;
			}
			$product = new \Product\Item($parameters['product_id']);
			if (! $product->exists()) {
				$this->error("Product not found");
				return false;
			}
			$organization = new \Register\Organization($parameters['organization_id']);
			if (! $organization->exists()) {
				$this->error("Organization not found");
				return false;
			}
			$company = new \Company\Company($GLOBALS['_SESSION_']->company->id);
			if (! $company->exists()) {
				$this->error("Company not found");
				return false;
			}

			// See If Existing Unit Present
			$exists = new \Product\Instance();
			if ($exists->getWithProduct($parameters["code"],$parameters['product_id'])) {
				$this->error("Product with code ".$parameters['code']." already exists");
				return false;
			}

			$status = 'ACTIVE';
			if (!empty($parameters['status'])) {
				if (!$this->validStatus($parameters['status'])) {
					$this->error("Invalid status");
					return false;
				}
				$status = strtoupper($parameters['status']);
			}

			# Prepare Query to Add Device
			$add_object_query = "
				INSERT
				    INTO	 monitor_assets
				    (		asset_code,
						    product_id,
						    organization_id,
							company_id,
							status
				    )
				VALUES
				(	?,?,?,?,?)
			";

			// Add Parameters
			$database->AddParam($parameters['code']);
			$database->AddParam($parameters['product_id']);
			$database->AddParam($parameters['organization_id']);
			$database->AddParam($GLOBALS['_SESSION_']->company->id);
			$database->AddParam($status);

			$database->Execute($add_object_query);

			if ($database->ErrorMsg()) {
				$this->SQLError($database->ErrorMsg());
				return false;
			}
			$this->id = $database->Insert_ID();

			// audit the add event
			$auditLog = new \Site\AuditLog\Event();
			$auditLog->add(array(
				'instance_id' => $this->id,
				'description' => 'Added new '.$this->_objectName(),
				'class_name' => get_class($this),
				'class_method' => 'add'
			));

			# Record Event
			$event = new \Action\Event();
			$event->addEvent(
				"MonitorAsset",
				[	"code"  => $parameters["code"],
					"timestamp" => date("Y-m-d H:i:s"),
					"user"  => $GLOBALS['_SESSION_']->customer->code,
					"description"   => "MonitorAsset Created",
				]
			);
			
			if ($event->error()) app_log("Failed to add change to history: ".$event->error(),'error',__FILE__,__LINE__);
			return $this->update($parameters);
		}

		/**
		 * Get a product instance by code w/o product id
		 * If multiple instances have the same product id, the first
		 * one found will be returned
		 * @param mixed $code 
		 * @return bool 
		 */
		public function getSimple($code) {
		
			$this->clearError();
			$database = new \Database\Service();

			$get_object_query = "
				SELECT	asset_id
				FROM	monitor_assets
				WHERE	asset_code = ?
			";
			$database->AddParam($code);

			$rs = $database->Execute($get_object_query);
			if (! $rs) {
				$this->SQLError($database->ErrorMsg());
				return false;
			}

			list($id) = $rs->FetchRow();
			if (empty($id)) {
				$this->warn("Product Instance not found");
				return false;
			}
			$this->id = $id;
			return $this->details();
		}
		
		/**
		 * Get specific product instance by code and product id
		 * @param string code
		 * @param int product_id
		 * @return bool
		 */
		public function getWithProduct($code,$product_id) {
			$this->clearError();
			$database = new \Database\Service();

			// Validate the Instance Code (Serial Number)
			if (! $this->validCode($code)) {
				$this->error("Invalid code");
				return false;
			}

			// Get the product
			$product = new \Product\Item($product_id);
			if (!$product->exists()) {
				$this->error("Product Not Found");
				return false;
			}

			// Prepare Query
			$get_object_query = "
				SELECT	asset_id
				FROM	monitor_assets
				WHERE	asset_code = ?
				AND		product_id = ?
			";
			// Add Parameters and Execute Query
			$database->AddParam($code);
			$database->AddParam($product->id);

			$rs = $database->Execute($get_object_query);
			if (! $rs) {
				$this->SQLError($database->ErrorMsg());
				return false;
			}

			// Fetch the id from the result set
			list($id) = $rs->FetchRow();
			if (! $id) {
				$this->error("Product Instance '$code' of Product '".$product->code."' not found");
				return false;
			}

			// Store the current id
			$this->id = $id;

			// Call and return the results of the details() method
			return $this->details();
		}

		/**
		 * Update a product instance properties
		 * @param array $parameters
		 * @return bool
		 */
		public function update($parameters = []): bool {
			$this->clearError();
			$this->clearCache();

			// Initialize Database Service
			$database = new \Database\Service();

			if (! is_numeric($this->id)) {
				$this->error("Valid asset id required for update");
				return false;
			}

			# Get Current Details
			if (! $this->id) {
				$this->error("No matching asset to update");
				return false;
			}

			# Update Object Query
			$update_object_query = "
				UPDATE	monitor_assets
				SET		asset_id = asset_id
			";

            foreach ($this->_aliasFields as $alias => $real) {
                if (isset($parameters[$alias])) {
                    $parameters[$real] = $parameters[$alias];
                    unset($parameters[$alias]);
                }
            }

			$updates = [];

			if (isset($parameters['code']) && $this->validCode($parameters['code']) && $parameters['code'] != $this->code) {
				$update_object_query .= ",
						asset_code = ?";
				$database->AddParam($parameters['code']);
				$updates[] = "Code changed to ".$parameters['code'].".";
			}
			if (isset($parameters['asset_name']) && $parameters['asset_name'] != $this->name) {
				$update_object_query .= ",
						asset_name = ?";
				$database->AddParam($parameters['asset_name']);
				$updates[] = "Name changed to ".$parameters['asset_name'].".";
			}
			if (isset($parameters['product_id']) && is_numeric($parameters['product_id']) && $parameters['product_id'] != $this->product_id) {
				$product = new \Product\Item($parameters['product_id']);
				if (! $product->exists()) {
					$this->error("Product not found");
					return false;
				}
				$update_object_query .= ",
						product_id = ?";
				$database->AddParam($parameters['product_id']);
				$updates[] = "Product changed to ".$product->code.".";
			}
			if (!empty($parameters['organization_id']) && is_numeric($parameters['organization_id']) && $parameters['organization_id'] != $this->organization_id) {
				if ($GLOBALS['_SESSION_']->customer->can('manage product instances')) {
					$organization = new \Register\Organization($parameters['organization_id']);
					if (! $organization->exists()) {
						$this->error("Organization not found");
						return false;
					}
					$update_object_query .= ",
						organization_id = ?";
					$database->AddParam($parameters['organization_id']);
					$updates[] = "Organization changed to ".$organization->name.".";
				}
				else {
					$this->error("Insufficient privileges for update");
					return false;
				}
			}
			if (isset($parameters['status']) && $parameters['status'] !== '' && strtoupper((string)$parameters['status']) != $this->status) {
				if (!$this->validStatus($parameters['status'])) {
					$this->error("Invalid status");
					return false;
				}
				$status = strtoupper((string)$parameters['status']);
				$update_object_query .= ",
						status = ?";
				$database->AddParam($status);
				$updates[] = "Status changed to ".$status.".";
			}

			$update_object_query .= "
				WHERE	asset_id = ?
			";
			$database->AddParam($this->id);

			$database->Execute($update_object_query);
			if ($database->ErrorMsg()) {
				$this->SQLError($database->ErrorMsg());
				return false;
			}
			else {
				# Get Some Event Info
				if (isset($parameters['product_id'])) $product = new \Product\Item($parameters['product_id']);
				else $product = new \Product\Item();
				if (isset($parameters['organization_id'])) $organization = new \Register\Organization($parameters['organization_id']);
				else $organization = new \Register\Organization();

				/* Replaced by audit log
				if (isset($GLOBALS['_config']->action)) {
				
					# Record Event
					$event = new \Action\Event();
					$event->addEvent(
						"MonitorAsset",
						[	"code"  => $parameters["code"],
							"timestamp" => date("Y-m-d H:i:s"),
							"user"  => $GLOBALS['_SESSION_']->customer->code,
							"description"   => "MonitorAsset Updated",
							"product"	=> $product->code,
							"organization"	=> $organization->code,
						]
					);
					if ($event->error()) app_log("Failed to add change to history: ".$event->error(),'error',__FILE__,__LINE__);
				}
				*/

                $cache = $this->cache();
                if (isset($cache)) $cache->delete();

				// audit the update event
				//$this->record_audit_event($this->id, implode(" ",$updates), __FUNCTION__);
				$auditLog = new \Site\AuditLog\Event();
				$auditLog->add(array(
					'instance_id' => $this->id,
					'description' => implode(" ",$updates),
					'class_name' => get_class($this),
					'class_method' => 'update'
				));

				return $this->details();
			}
		}

		/**
		 * Special product update function just to change the code of a product
		 * instance.  The regular update method should not allow this as special
		 * privileges and auditing are required.
		 * @param mixed $new_code 
		 * @param mixed $reason 
		 * @return bool 
		 */
		public function changeCode($new_code, $reason): bool {
			$this->clearError();
			$database = new \Database\Service();

			app_log("Changing product code from ".$this->code." to ".$new_code,'notice',__FILE__,__LINE__);

			// Check the users authorization - Should really be done in the interface
			if (! $GLOBALS['_SESSION_']->customer->can('manage products')) {
				$this->error("You do not have permissions for this task.");
				app_log($GLOBALS['_SESSION_']->customer->code." failed to update products because not product manager role",'notice',__FILE__,__LINE__);
				app_log(print_r($GLOBALS['_SESSION_'],true),'debug',__FILE__,__LINE__);
				return false;
			}

			// Validate the new code
			if (! $this->validCode($new_code)) {
				$this->error("Invalid code");
				return false;
			}

			// Bust the existing cache
			$cache_key = "product.instance[".$this->id."]";
			$cache_item = new \Cache\Item($GLOBALS['_CACHE_'],$cache_key);
			$cache_item->delete();

			// Prepare the query
			$update_product_query = "
				UPDATE	monitor_assets
				SET		asset_code = ?
				WHERE	asset_id = ?";

			// Add Parameters and Execute Query
			$database->AddParam($new_code);
			$database->AddParam($this->id);
			$database->Execute($update_product_query);

			// Check for errors
			if ($database->ErrorMsg()) {
				$this->error($database->ErrorMsg());
				return false;
			}
			
			// audit the update event
			app_log("Logging event for product code change",'debug');
			$auditLog = new \Site\AuditLog\Event();
			$auditLog->add(array(
				'instance_id' => $this->id,
				'description' => 'Changed code from '.$this->code.' to '.$new_code,
				'class_name' => get_class($this),
				'class_method' => __FUNCTION__
			));

			return true;
		}

		/**
		 * Move this instance to another organization (organization_id update only).
		 *
		 * @param int $org_id Target organization ID
		 * @param string $reason Reason for the move (logged)
		 * @return bool True on success, false on failure (see error())
		 */
		public function transferToOrganization(int $org_id, string $reason): bool {
			if ($this->update(array('organization_id' => $org_id))) {
				app_log("Transfered ".$this->code." to $org_id",'notice');
				return true;
			}
			return false;
		}

		/**
		 * Get the organization associated with this product instance
		 * @return \Register\Organization
		 */
		public function organization() {
			return new \Register\Organization($this->organization_id);
		}

		public function track() {
			$this->clearError();
		}

		/**
		 * Get the tickets associated with this product instance
		 * @param array $parameters 
		 * @return mixed 
		 */
		public function getTickets($parameters = array()) {
			$ticketList = new \Support\Request\ItemList();
			$parameters['product_code']	= $this->product()->code;
			$parameters['serial_number'] = $this->code;
			return $ticketList->find($parameters);
		}

		/**
		 * Get the last ticket for this product instance
		 * @param array $parameters
		 * @return array
		 */
		public function lastTicket($parameters = array()) {
			$ticketList = new \Support\Request\ItemList();
			$parameters['product_code']	= $this->product()->code;
			$parameters['serial_number'] = $this->code;
			return $ticketList->last($parameters);
		}

		/**
		 * Get the product associated with this instance
		 * @return Item
		 */
		public function product() {
			return new \Product\Item($this->product_id);
		}

		/**
		 * See if string is a valid name
		 * @param mixed $string String to check
		 * @return bool True if valid
		 */
		public function validName($string): bool {
			if (preg_match('/^[\w\-\.\_\s\:\!]+$/', $string))
				return true;
			else
				return false;
		}

		/** @method public validCode(string $code): bool
		 * See if string is a valid code (serial number)
		 */
		public function validCode($string): bool {
			return parent::validCode($string);
		}

		/** @method public validStatus($string): bool
		 * Valid monitor asset / product instance status values
		 */
		public function validStatus($string): bool {
			return in_array(strtoupper((string)$string), array('ACTIVE', 'INACTIVE'), true);
		}

		/** @method public isActive(): bool */
		public function isActive(): bool {
			return strtoupper((string)$this->status) === 'ACTIVE';
		}
	}
