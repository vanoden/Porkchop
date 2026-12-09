<?php
	/** @class Calendar
	 * @brief Object representing a Calendar with events and users
	 */
	namespace Calendar;

	use IntlGregorianCalendar;

	class Calendar Extends \BaseModel {
		public string $code = "";					// Unique code for the calendar
		public string $name = "";					// Name of the calendar
		public string $description = "";			// Description of the calendar
		public int $owner_id = 0;					// User ID of the owner of the calendar
		public int $timestamp_created = 0;			// Timestamp of when the calendar was created
		public bool $public = false;				// Whether the calendar is public or private
		protected IntlGregorianCalendar $_timezone;	// Timezone of the calendar

		/** @method public __construct($id = null)
		 * Constructor for the Calendar class
		 * @param int|null $id - Optional ID of the calendar to load
		 */
		public function __construct($id = null) {
			$this->_tableName = 'calendar_calendars';
			$this->_metaTableName = 'calendar_metadata';
			$this->_tableMetaFKColumn = 'calendar_id';
			$this->_addFields(['code','name','description','owner_id','timestamp_created','public']);
			parent::__construct($id);
		}

		/** @method public add($parameters = [])
		 * Add a new Calendar to the database
		 * @param array $parameters - Optional parameters for the new calendar
		 * @return bool - True on success, false on failure
		 */
		public function add($parameters = []): bool {
			$this->timestamp_created = time();
			if (empty($parameters['code'])) {
				$porkchop = new \Porkchop();
				$parameters['code'] = $porkchop->biguuid();
			}
			return parent::add($parameters);
		}

		/** @method public owner()
		 * Get the User object for the owner of this Calendar
		 * @return \Register\Person - Owner User object
		 */
		public function owner(): \Register\Person {
			$user = new \Register\Person($this->owner_id);
			return $user;
		}

		/** @method public users(): array
		 * Get an array of User objects who have access to this Calendar
		 * @return array - Array of User objects
		 */
		public function users(): array {
			$calendarUserList = new \Calendar\UserList();
			return $calendarUserList->usersForCalendar($this->id);
		}

		/** @method function addFollower(user)
		 * Add a User to this Calendar
		 * @param \Register\Person user - User object to add
		 * @return bool - True on success, false on failure
		 */
		public function addFollower(\Register\Person $user): bool {
			$calendarUserList = new \Calendar\UserList();
			return $calendarUserList->add($this->id, $user->id);
		}

		/** @method public upcomingEvents(): array
		 * Get an array of upcoming Event objects for this Calendar
		 * @return array - Array of Event objects
		 */
		public function upcomingEvents(): array {
			$eventList = new \Calendar\EventList();

			$parameters = [
				"calendar_id" => $this->id,
				"timestamp_start" => time()
			];
			$controls = [
				'limit' => 20,
				'sort' => 'timestamp_start',
				'order' => 'asc'
			];
			return $eventList->findAdvanced($parameters,[],$controls);
		}

		/** @method public addEvent(\Calendar\Event $event): bool
		 * Add an Event to this Calendar
		 * @param \Calendar\Event $event - Event object to add
		 * @return bool - True on success, false on failure
		 */
		public function addEvent(\Calendar\Event $event): ?int {
			$event->calendar_id($this->id);
			$event->add($event->toArray());
			if ($event->error()) {
				print_r($event->error());
				$this->error($event->error());
				return null;
			}
			return $event->id;
		}
	}
