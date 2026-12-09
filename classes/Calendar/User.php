<?php
	/** @class Calendar\User
	 * @brief Object representing a User in the Calendar system
	 * Calendar User is an extension of the Register Person class, with additional properties and methods specific to the Calendar system.
	 */
	namespace Calendar;

	class User Extends \Register\Person {

		/** @method __construct($id = null)
		 * Constructor for the Calendar\User class
		 * @param int|null $id - Optional ID of the user to load
		 */
		public function __construct($id = null) {
			parent::__construct($id);
		}
	}