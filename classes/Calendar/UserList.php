<?php
	/** @class Calendar\UserList
	 * @brief Object representing a list of Users in the Calendar system
	 * Calendar User List is an extension of the Register PersonList class, with additional properties and methods specific to the Calendar system.
	 */
	namespace Calendar;

	class UserList Extends \Register\PersonList {

		/** @method __construct()
		 * Constructor for the Calendar\UserList class
		 */
		public function __construct() {
			parent::__construct();
		}
	}