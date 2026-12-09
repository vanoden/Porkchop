<?php
	namespace GoogleAPI;

	/** @class GoogleAPI\Places
	 * Provides an interface to the Google Places API for searching places based on text queries.
	 */
	class Places Extends \BaseClass {
		public string $street_number = '';
		public string $route = '';
		public string $locality = '';
		public string $administrative_area_level_1 = '';
		public string $administrative_area_level_1_short = '';
		public string $administrative_area_level_2 = '';
		public string $administrative_area_level_2_short = '';
		public string $country = '';
		public string $country_short = '';
		public string $postal_code = '';
		public string $postal_code_suffix = '';
		public string $formatted_address = '';

		/**
		 * Geocode a location and store the address parts.
		 * @param string $location Address or place text
		 * @return bool True when Google returns an address
		 */
		public function get($location): bool {
			$this->clearError();
			$this->clearAddress();

			$location = trim((string) $location);
			if ($location === '') {
				$this->error("Location is required");
				return false;
			}

			$result = $this->geocode($location);
			if (!is_array($result)) return false;
			if (($result['status'] ?? '') !== 'OK' || empty($result['results'][0]) || !is_array($result['results'][0])) {
				$message = trim((string) ($result['error_message'] ?? ''));
				app_log("Google geocode status ".($result['status'] ?? '').($message !== '' ? ": ".$message : ''), 'error', __FILE__, __LINE__);
				if (($result['status'] ?? '') === 'ZERO_RESULTS' || $message === '') {
					$this->error("Location was not found");
				}
				else {
					$this->error("Location could not be verified");
				}
				return false;
			}

			$place = $result['results'][0];
			$this->formatted_address = trim((string) ($place['formatted_address'] ?? ''));
			if (!empty($place['address_components']) && is_array($place['address_components'])) {
				$this->applyComponents($place['address_components']);
			}
			if ($this->formatted_address === '') $this->formatted_address = $this->composedAddress();
			if ($this->formatted_address === '') {
				$this->error("Location was not found");
				return false;
			}
			return true;
		}

		/**
		 * Call the Google Geocoding API for a location string.
		 * @param string $location Address or place text
		 * @return array|false Decoded response, or false when the call fails
		 */
		public function geocode($location) {
			$location = trim((string) $location);
			$apiKey = $this->apiKey();
			if ($location === '' || $apiKey === '') {
				$this->error("Location could not be verified");
				return false;
			}

			$url = 'https://maps.googleapis.com/maps/api/geocode/json?address='.rawurlencode($location).'&key='.rawurlencode($apiKey);
			$ch = curl_init($url);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_TIMEOUT, 10);
			$response = curl_exec($ch);
			$curlError = curl_error($ch);
			curl_close($ch);

			if ($response === false || $curlError !== '') {
				$this->error("Location could not be verified");
				app_log("Google geocode request failed: ".$curlError, 'error', __FILE__, __LINE__);
				return false;
			}

			$decoded = json_decode($response, true);
			if (!is_array($decoded)) {
				$this->error("Location could not be verified");
				return false;
			}
			return $decoded;
		}

		private function apiKey(): string {
			$google = $GLOBALS['_config']->google ?? null;
			if (!is_object($google)) return '';
			if (isset($google->places->api_key) && $google->places->api_key !== '') {
				return (string) $google->places->api_key;
			}
			if (isset($google->maps_api)) {
				$maps = $google->maps_api;
				if (is_array($maps) && !empty($maps['key'])) return (string) $maps['key'];
				if (is_object($maps) && !empty($maps->key)) return (string) $maps->key;
			}
			return '';
		}

		private function clearAddress(): void {
			$this->street_number = '';
			$this->route = '';
			$this->locality = '';
			$this->administrative_area_level_1 = '';
			$this->administrative_area_level_1_short = '';
			$this->administrative_area_level_2 = '';
			$this->administrative_area_level_2_short = '';
			$this->country = '';
			$this->country_short = '';
			$this->postal_code = '';
			$this->postal_code_suffix = '';
			$this->formatted_address = '';
		}

		private function applyComponents(array $components): void {
			$longNames = array(
				'street_number' => 'street_number',
				'route' => 'route',
				'locality' => 'locality',
				'administrative_area_level_1' => 'administrative_area_level_1',
				'administrative_area_level_2' => 'administrative_area_level_2',
				'country' => 'country',
				'postal_code' => 'postal_code',
				'postal_code_suffix' => 'postal_code_suffix',
			);
			$shortNames = array(
				'administrative_area_level_1' => 'administrative_area_level_1_short',
				'administrative_area_level_2' => 'administrative_area_level_2_short',
				'country' => 'country_short',
			);
			foreach ($components as $component) {
				if (!is_array($component)) continue;
				$types = $component['types'] ?? array();
				if (!is_array($types)) continue;
				foreach ($types as $type) {
					if (isset($longNames[$type])) $this->{$longNames[$type]} = trim((string) ($component['long_name'] ?? ''));
					if (isset($shortNames[$type])) $this->{$shortNames[$type]} = trim((string) ($component['short_name'] ?? ''));
				}
			}
		}

		private function composedAddress(): string {
			$street = trim($this->street_number.' '.$this->route);
			$region = trim($this->administrative_area_level_1_short.' '.$this->postal_code);
			$parts = array();
			if ($street !== '') $parts[] = $street;
			if ($this->locality !== '') $parts[] = $this->locality;
			if ($region !== '') $parts[] = $region;
			if ($this->country_short !== '') $parts[] = $this->country_short;
			return implode(', ', $parts);
		}

		/** @method getPlace
		 * Retrieves place information based on the provided address.  Parses JSON response
		 * and returns an array of place information.
		 * @param string $address The address or text query to search for.
		 * @return array The decoded JSON response from the Google Places API.
		 */
		public function getPlace($address) {
			$apiKey = $GLOBALS['_config']->google->places->api_key;
			$url = 'https://googleapis.com';

			// Define the request payload
			$data = [
				'textQuery' => $address
			];

			// Define required headers including the FieldMask
			$headers = [
				'Content-Type: application/json',
				'X-Goog-Api-Key: ' . $apiKey,
				'X-Goog-FieldMask: places.id,places.displayName,places.formattedAddress'
			];

			$ch = curl_init($url);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_POST, true);
			curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
			curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

			$response = curl_exec($ch);

			if (curl_errno($ch)) {
				echo 'Error: ' . curl_error($ch);
			} else {
				$result = json_decode($response, true);
				// Return an empty array if the response is not valid JSON
				if (!is_array($result)) {
					$this->error("Invalid JSON response from Google Places API");
					$result = [];
				}
				// Return an empty array if the 'places' key is not present in the response
				if (!isset($result['places'])) {
					$this->error("No 'places' key in response from Google Places API");
					$result = [];
				}
				// Return only the 'places' array if it exists
				if (isset($result['places'])) {
					$result = $result['places'];
				}
				return $result;
			}
			curl_close($ch);
			return [];
		}
	}