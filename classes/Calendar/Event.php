<?php
	namespace Calendar;

	class Event Extends \BaseModel {
		public string $code = "";					// Unique code for the event
		public string $timestamp_start = "";
		public string $timestamp_end = "";
		public string $timestamp_created = "";
		public bool $all_day = false;
		public string $name = "";
		public string $description = "";
		protected int $calendar_id = 0;
		protected int $location_id = 0;
		protected int $user_created_id = 0;

		public function __construct($id = null) {
			$this->_tableName = 'calendar_events';
			$this->_metaTableName = 'calendar_event_metadata';
			$this->_tableMetaFKColumn = 'event_id';
			$this->_addFields(['code','calendar_id','name','description','location_id','user_created_id','all_day','timestamp_start','timestamp_end','timestamp_created']);

			# Default timestamp_created to now, but allow it to be overridden by parent constructor if $id is provided
			$this->timestamp_created = date('Y-m-d H:i:s');
            parent::__construct($id);
		}

		/** @method public calendar()
		 * Return Calendar Object associated with Event
		 * @return \Calendar\Calendar
		 */
		public function calendar() {
			return new \Calendar\Calendar($this->calendar_id);
		}

		/** @method public calendar_id($calendar_id = null)
		 * Get/Set Calendar ID associated with Event
		 * @param int $calendar_id
		 * @return int
		 */
		public function calendar_id(?int $calendar_id = null): int {
			if ($calendar_id !== null) {
				$this->calendar_id = $calendar_id;
			}
			return $this->calendar_id;
		}

		/** @method public userCreated()
		 * Return User Object Identified as Event Creator
		 * @return \Register\User
		 */
		public function userCreated() {
			return new \Register\Customer($this->user_created_id);
		}

		/** @method public users()
		 * Return array of User Objects Associated with Event
		 * @return array \Register\Customer
		 */
		public function users() {
			$customerList = new \Calendar\Event\UserList();
			$parameters = [
				'event_id'	=> $this->id
			];
			$customers = $customerList->find($parameters);
			return $customers;
		}

		/** @method public addUser(user)
		 * Associate User with Event
		 * @param \Register\Person $user
		 * @return bool
		 */
		public function addUser(int $user_id, ?bool $optional = false): bool{
			if (!$user_id) {
				$this->error("User not found");
				return false;
			}

			$userList = new \Calendar\Event\UserList();
			$userList->add($this->id, $user_id, $optional);
			return true;
		}

		/** @method public location()
		 * Get/Set Location Object associated with Event
		 * @param int $location_id
		 * @return \Register\Location
		 */
		public function location(?int $location_id = null) {
			if ($location_id !== null) {
				$this->location_id = $location_id;
			}
			return new \Register\Location($this->location_id);
		}

		/** @method public all_day($all_day = null)
		 * Get/Set All-Day Status of Event
		 * @param bool $all_day
		 * @return bool
		 */
		public function all_day(?bool $all_day = null): bool {
			if ($all_day !== null) {
				$this->all_day = $all_day;
			}
			return $this->all_day;
		}

		/** @method public datetime_start($datetime_start = null)
		 * Get/Set Event Start Datetime
		 * @param string $datetime_start
		 * @return string
		 */
		public function datetime_start(?string $datetime_start = null): string {
			if ($datetime_start !== null) {
				$this->timestamp_start = date('Y-m-d H:i:s', strtotime($datetime_start));
			}
			return $this->timestamp_start;
		}

		/** @method public datetime_end($datetime_end = null)
		 * Get/Set Event End Datetime
		 * @param string $datetime_end
		 * @return string
		 */
		public function datetime_end(?string $datetime_end = null): string {
			if ($datetime_end !== null) {
				$this->timestamp_end = date('Y-m-d H:i:s', strtotime($datetime_end));
			}
			return $this->timestamp_end;
		}

		/** @method public add($parameters = [])
		 * Add a new Event to the database
		 * @param array $parameters - Optional parameters for the new event
		 * @return bool - True on success, false on failure
		 */
		public function add($parameters = []): bool {
			$this->timestamp_created = time();
			if (empty($parameters['code'])) {
				$porkchop = new \Porkchop();
				$parameters['code'] = $porkchop->biguuid();
			}
			if (isset($parameters['timestamp_created'])) {
				if ($parameters['timestamp_created'] instanceof \DateTime) {
					$parameters['timestamp_created'] = $parameters['timestamp_created']->getTimestamp();
				}
				elseif (is_array($parameters['timestamp_created'])) {
					$parameters['timestamp_created'] = (new \DateTime($parameters['timestamp_created']['date']))->getTimestamp();
				}
			}
			else {
				$parameters['timestamp_created'] = time();
			}
			$parameters['timestamp_created'] = get_mysql_date($parameters['timestamp_created']);
			if ($parameters['timestamp_start'] ?? false) {
				$parameters['timestamp_start'] = get_mysql_date($parameters['timestamp_start']);
			}
			if ($parameters['timestamp_end'] ?? false) {
				$parameters['timestamp_end'] = get_mysql_date($parameters['timestamp_end']);
			}
			$parameters['calendar_id'] = $this->calendar_id;
			return parent::add($parameters);
		}

		/** @method public toArray()
		 * Convert the Event object to an associative array
		 * @return array
		 */
		public function toArray(): array {
			return [
				'id' => $this->id(),
				'calendar_id' => $this->calendar_id,
				'code' => $this->code(),
				'all_day' => $this->all_day,
				'timestamp_start' => $this->timestamp_start,
				'timestamp_end' => $this->timestamp_end,
				'timestamp_created' => $this->timestamp_created,
			];
		}
	}
