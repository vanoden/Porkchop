<?php
	/** @class Site::FeedbackPost
	 * Represents a feedback post submitted by a user.
	 * Contains information such as the user's feedback message and metadata.
	 */

	namespace Site;

	class FeedbackPost Extends \BaseModel {
		public int $user_id = 0;
		public string $message = '';
		public \DateTime $date_posted;

		/** @method __construct($id = 0)
		 * Initializes a new instance of the FeedbackPost class.
		 * @param int $id The ID of the feedback post (default is 0).
		*/
		public function __construct($id = 0) {
			$this->_tableName('site_feedback_posts');
			$this->date_posted = new \DateTime();
		}

		/** @method add(params)
		 * Adds a new feedback post to the database.
		 * @param array $params The parameters for the new feedback post.
		 */
		public function add($params = []): bool {
			// Clear Existing Errors
			$this->clearError();

			// Initialize Database Service
			$database = new \Database\Service();

			// Build Query to Add Object to Database
			$add_object_query = "
				INSERT
				INTO	site_feedback_posts
				(		user_id, message, date_posted
				)
				VALUES (?, ?, ?)
			";

			$database->AddParam($this->user_id);
			$database->AddParam($this->message);
			$database->AddParam($this->date_posted->format('Y-m-d H:i:s'));

			// Loop Through Metadata and Add to Database
			foreach ($params['metadata'] ?? [] as $key => $value) {
				$this->addMetadata($key, $value);
			}
			return $this->update($params);
		}

		/** @method validMessage
		 * Validates the feedback message.
		 * @return bool True if the message is valid, false otherwise.
		 */
		public function validMessage() {
			// Make sure no SQL injection by validating the message content
			$this->message = trim($this->message);
			$this->message = htmlspecialchars($this->message, ENT_QUOTES, 'UTF-8');
			$this->message = strip_tags($this->message);

			return !empty($this->message);
		}
	}