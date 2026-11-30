<?php
	/** @class Graph\Line
	 * Class for creating line graphs using PHP-GD
	 * @package Graph
	 */
	namespace Graph;

	class Line extends \BaseClass {
		public ?int $height = null;
		public ?int $width = null;
		public ?int $padding_left = 50;
		public ?int $padding_top = 50;
		public ?int $padding_right = 10;
		public ?int $padding_bottom = 50;
		public ?int $border_left = 0;
		public ?int $border_top = 0;
		public ?int $border_right = 0;
		public ?int $border_bottom = 0;
		public ?float $vertical_min = null;
		public ?float $vertical_max = null;
		public ?float $horizontal_min = null;
		public ?float $horizontal_max = null;
		public ?float $vertical_scale = 1;
		public ?float $horizontal_scale = 1;
		public ?int $line_thickness = 2;
		public string $title = "Version 1";
		public ?array $data = null;
		private ?float $force_vertical_min = 0;
		private ?float $force_vertical_max = null;
		private ?float $force_horizontal_min = null;
		private ?float $force_horizontal_max = null;
		private bool $_show_knee = true;
		private int $_knee_size = 6;
		private $_image = null;
		private $_axis_label_x = 'X';
		private $_axis_label_y = 'Y';
		private $_color_background = null;
		private $_color_axis = null;
		private $_color_grid = null;
		private $_color_foreground = null;
		private $_color_label = null;
		public ?string $output_path = null;

		private $_color_matrix = array();
		private $_line_colors = array();

		/** @method __construct(height, width)
		 * Constructor for the Line graph class.
		 * @param height The height of the graph.
		 * @param width The width of the graph.
		 */
		public function __construct($param1, $param2 = null) {
			if (is_array($param1)) {
				$dimensions = $param1;
			} else {
				$dimensions = [
					'width' => $param1,
					'height' => $param2
				];
			}
			$this->height = $dimensions['height'];
			$this->width = $dimensions['width'];

			// Create Image
			$this->_image = imagecreatetruecolor($this->width, $this->height);
			
			// Image Background (gotta do it now!)
			$white = imagecolorallocate($this->_image, 255, 255, 255);
			imagefill($this->_image, 0, 0, $white);

			// Initialize Color Matrix
			$this->_color_matrix = array(
				'white' => imagecolorallocate($this->_image, 255, 255, 255),
				'black' => imagecolorallocate($this->_image, 0, 0, 0),
				'red' => imagecolorallocate($this->_image, 255, 0, 0),
				'green' => imagecolorallocate($this->_image, 0, 255, 0),
				'blue' => imagecolorallocate($this->_image, 0, 0, 255),
				'cyan' => imagecolorallocate($this->_image, 0, 255, 255),
				'magenta' => imagecolorallocate($this->_image, 255, 0, 255),
				'yellow' => imagecolorallocate($this->_image, 255, 255, 0),
				'gray' => imagecolorallocate($this->_image, 128, 128, 128),
				'purple' => imagecolorallocate($this->_image, 128, 0, 128),
				'orange' => imagecolorallocate($this->_image, 255, 165, 0),
				'light_red' => imagecolorallocate($this->_image, 255, 127, 127),
				'light_green' => imagecolorallocate($this->_image, 127, 255, 127),
				'light_blue' => imagecolorallocate($this->_image, 127, 127, 255),
				'light_cyan' => imagecolorallocate($this->_image, 127, 255, 255),
				'light_magenta' => imagecolorallocate($this->_image, 255, 127, 255),
				'light_yellow' => imagecolorallocate($this->_image, 255, 255, 127),
				'light_gray' => imagecolorallocate($this->_image, 211, 211, 211),
				'olive' => imagecolorallocate($this->_image, 128, 128, 0),
				'teal' => imagecolorallocate($this->_image, 0, 128, 128),
				'egg_shell' => imagecolorallocate($this->_image, 240, 234, 214),
				'bright_gray' => imagecolorallocate($this->_image,230, 230, 230),
				'bright_red' => imagecolorallocate($this->_image, 255, 100, 100),
				'bright_green' => imagecolorallocate($this->_image, 100, 255, 100),
				'bright_blue' => imagecolorallocate($this->_image, 100, 100, 255)
			);

			$this->_color_background = $this->_color_matrix['white'];
			$this->_color_axis = $this->_color_matrix['black'];
			$this->_color_grid = $this->_color_matrix['gray'];
			$this->_color_foreground = $this->_color_matrix['egg_shell'];
			$this->_color_label = $this->_color_matrix['black'];

			$this->_line_colors = array(
				$this->_color_matrix['red'],
				$this->_color_matrix['green'],
				$this->_color_matrix['blue'],
				$this->_color_matrix['magenta'],
				$this->_color_matrix['cyan'],
				$this->_color_matrix['orange'],
				$this->_color_matrix['purple'],
				$this->_color_matrix['olive'],
				$this->_color_matrix['teal'],
				$this->_color_matrix['light_red'],
				$this->_color_matrix['light_green'],
				$this->_color_matrix['light_blue'],
				$this->_color_matrix['light_cyan'],
				$this->_color_matrix['light_magenta'],
				$this->_color_matrix['light_gray'],
			);
		}

		/** @method graphHeight()
		 * Returns the height of the graph area (excluding padding and borders).
		 * @return The height of the graph area.
		 */
		public function graphHeight(): int {
			return $this->height - $this->padding_top - $this->padding_bottom - $this->border_top - $this->border_bottom;
		}

		/** @method graphWidth()
		 * Returns the width of the graph area (excluding padding and borders).
		 * @return The width of the graph area.
		 */
		public function graphWidth(): int {
			return $this->width - $this->padding_left - $this->padding_right - $this->border_left - $this->border_right;
		}

		/** @method backgroundColor(color)
		 * Gets/Sets the background color of the graph.
		 * @param color The color to set as the background.
		 * @return color current background color.
		 */
		public function backgroundColor($color = null): mixed {
			if ($color !== null) {
				$this->_color_background = $this->_color_matrix[$color];
			}
			return $this->_color_background;
		}

		/** @method lineThickness(thickness)
		 * Gets/Sets the line thickness for the graph.
		 * @param thickness The thickness of the lines.
		 * @return int current line thickness.
		 */
		public function lineThickness($thickness = null): int {
			if ($thickness !== null) {
				$this->line_thickness = $thickness;
			}
			return $this->line_thickness;
		}

		/** @method output(output_path)
		 * Sets the output path for the rendered graph.
		 * @param output_path The path to output the rendered graph to.
		 */
		public function output($output_path): void {
			$this->output_path = $output_path;
		}

		/** @method addDataSet(data)
		 * Adds a dataset to the graph.
		 * @param data An array of x,y data points to add to the graph.
		 */
		public function addDataSet($data, $color = null): void {
			// How many datasets do we have? If this is the first dataset, initialize the data array. Otherwise, add to it.
			if ($this->data === null) {
				$this->data = array();
				$dataset_count = 0;
			}
			else {
				$dataset_count = count($this->data);
			}

			// Add a dataset for the graph. Data should be an array of x,y data points to plot on the graph.	
			$this->data[$dataset_count] = $data;

			// Loop Through Datasets and Update Vertical and Horizontal Minimums, and Maximums
			foreach ($this->data as $dataset) {
				foreach ($dataset as $x => $y) {
					if ($this->verticalMin() === null || $y < $this->verticalMin()) {
						$this->vertical_min = $y;
					}
					if ($this->verticalMax() === null || $y > $this->verticalMax()) {
						$this->vertical_max = $y;
					}

					if ($this->horizontalMin() === null || $x < $this->horizontalMin()) {
						$this->horizontal_min = $x;
					}
					if ($this->horizontalMax() === null || $x > $this->horizontalMax()) {
						$this->horizontal_max = $x;
					}
				}
			}
		}

		/** @method addPoint(dataset, x, y)
		 * Adds a single point to the specified dataset.
		 * @param dataset The index of the dataset to add the point to.
		 * @param x The x value of the point to add.
		 * @param y The y value of the point to add.
		 */
		public function addPoint($dataset, $x, $y): void {
			if ($this->data === null) {
				$this->data = array();
			}

			if (!isset($this->data[$dataset])) {
				$this->data[$dataset] = array();
			}
			$this->data[$dataset][$x] = $y;

			if ($this->verticalMin() === null || $y < $this->verticalMin()) {
				$this->vertical_min = $y;
			}
			if ($this->verticalMax() === null || $y > $this->verticalMax()) {
				$this->vertical_max = $y;
			}
			if ($this->horizontalMin() === null || $x < $this->horizontalMin()) {
				$this->horizontal_min = $x;
			}
			if ($this->horizontalMax() === null || $x > $this->horizontalMax()) {
				$this->horizontal_max = $x;
			}
		}

		/** @method public showKnee()
		 * Getter/Setter for showing knee point on graph lines
		 * @param bool|null $show Whether to show knee points; null returns the current setting.
		 * @return bool Current setting for showing knee points.
		 */
		public function showKnee(?bool $show = null): bool {
			if ($show !== null) {
				$this->_show_knee = $show;
			}
			return $this->_show_knee;
		}

		/** @method public kneeSize(size)
		 * Getter/Setter for the size of knee points on graph lines.
		 * @param int|null $size The knee point size; null returns the current setting.
		 * @return int Current knee point size.
		 */
		public function kneeSize(?int $size = null): int {
			if ($size !== null) {
				$this->_knee_size = $size;
			}
			return $this->_knee_size;
		}

		/** @method public forceVerticalMin(value)
		 * Forces the minimum vertical value of the graph.
		 * @param value The minimum vertical value to force.
		 */
		public function forceVerticalMin($value): void {
			$this->force_vertical_min = $value;
		}

		/** @method public forceVerticalMax(value)
		 * Forces the maximum vertical value of the graph.
		 * @param value The maximum vertical value to force.
		 */
		public function forceVerticalMax($value): void {
			$this->force_vertical_max = $value;
		}

		/** @method public forceHorizontalMin(value)
		 * Forces the minimum horizontal value of the graph.
		 * @param value The minimum horizontal value to force.
		 */
		public function forceHorizontalMin($value): void {
			$this->force_horizontal_min = $value;
		}

		/** @method public forceHorizontalMax(value)
		 * Forces the maximum horizontal value of the graph.
		 * @param value The maximum horizontal value to force.
		 */
		public function forceHorizontalMax($value): void {
			$this->force_horizontal_max = $value;
		}

		/** @method public verticalMin()
		 * Returns the minimum vertical value of the graph.
		 * @return int|float|null Minimum vertical value of the graph.
		 */
		public function verticalMin(): int|float|null {
			if (isset($this->force_vertical_min)) return $this->force_vertical_min;
			else return $this->vertical_min;
		}

		/** @method public verticalMax()
		 * Returns the maximum vertical value of the graph.
		 * @return int|float|null Maximum vertical value of the graph.
		 */
		public function verticalMax(): int|float|null {
			if (isset($this->force_vertical_max)) return $this->force_vertical_max;
			else return $this->vertical_max;
		}

		/** @method public horizontalMax()
		 * Returns the maximum horizontal value of the graph.
		 * @return int|float|null Maximum horizontal value of the graph.
		 */
		public function horizontalMax(): int|float|null {
			if (isset($this->force_horizontal_max)) return $this->force_horizontal_max;
			else return $this->horizontal_max;
		}

		/** @method public horizontalMin()
		 * Returns the minimum horizontal value of the graph.
		 * @return int|float|null Minimum horizontal value of the graph.
		 */
		public function horizontalMin(): int|float|null {
			if (isset($this->force_horizontal_min)) return $this->force_horizontal_min;
			else return $this->horizontal_min;
		}
	
		/** @method public horizontalRange()
		 * Returns the horizontal range of the graph.
		 * @return int|float horizontal range of the graph.
		 */
		public function horizontalRange(): int|float {
			return $this->horizontalMax() - $this->horizontalMin();
		}

		/** @method public verticalRange()
		 * Returns the vertical range of the graph.
		 * @return int|float vertical range of the graph.
		 */
		public function verticalRange(): int|float {
			return $this->verticalMax() - $this->verticalMin();
		}

		/** @method public axisLabel(direction, value)
		 * Sets the axis label for the specified direction.
		 * @param direction The direction of the axis label ('x' or 'y').
		 * @param value The value of the axis label.
		*/
		public function axisLabel($direction, $value) {
			if (preg_match('/x/i', $direction)) {
				$this->_axis_label_x = $value;
			}
			else if (preg_match('/y/i', $direction)) {
				$this->_axis_label_y = $value;
			}
		}

		/** @method public setPadding(side, value)
		 * Sets the padding for the specified side of the graph.
		 * @param side The side of the graph to set the padding for ('left', 'top', 'right', 'bottom').
		 * @param value The value of the padding to set
		 */
		public function setPadding($side, $value): void {
			if ($side === 'left') {
				$this->padding_left = $value;
			}
			else if ($side === 'top') {
				$this->padding_top = $value;
			}
			else if ($side === 'right') {
				$this->padding_right = $value;
			}
			else if ($side === 'bottom') {
				$this->padding_bottom = $value;
			}
		}

		/** @method public setBorder(side, value)
		 * Sets the border for the specified side of the graph.
		 * @param side The side of the graph to set the border for ('left', 'top', 'right', 'bottom').
		 * @param value The value of the border to set
		 */
		public function setBorder($side, $value): void {
			if ($side === 'left') {
				$this->border_left = $value;
			}
			else if ($side === 'top') {
				$this->border_top = $value;
			}
			else if ($side === 'right') {
				$this->border_right = $value;
			}
			else if ($side === 'bottom') {
				$this->border_bottom = $value;
			}
		}

		/** @method public setColor(type, value)
		 * Sets the color for the specified type.
		 * @param type The type of color to set ('background', 'axis', 'grid', 'foreground', 'label').
		 * @param value The value of the color to set (hex or RGB array).
		 */
		public function setColor($type, $value): void {
			// Is the value listed in the color matrix? If so, use the color from the matrix. Otherwise, assume it's an RGB array and create a new color.
			if (is_string($value) && isset($this->_color_matrix[$value])) {
				$value = $this->_color_matrix[$value];
			}
			else if (is_array($value) && count($value) === 3) {
				$value = imagecolorallocate($this->_image, $value[0], $value[1], $value[2]);
			}

			if ($type === 'background') {
				$this->_color_background = $value;
			}
			else if ($type === 'axis') {
				$this->_color_axis = $value;
			}
			else if ($type === 'grid') {
				$this->_color_grid = $value;
			}
			else if ($type === 'foreground') {
				$this->_color_foreground = $value;
			}
			else if ($type === 'label') {
				$this->_color_label = $value;
			}
		}

		/** @method public build()
		 * Alias for render() method.
		 */
		public function build() {
			return $this->render();
		}

		/** @method public render()
		 * Renders the graph.
		 */
		public function render(): ?string {
			// Vertical and Horizontal Scales
			app_log("Vertical Range: ".$this->verticalRange());
			app_log("Horizontal Range: ".$this->horizontalRange());
			$this->vertical_scale = (float) $this->verticalRange() / (float) $this->graphHeight();
			$this->horizontal_scale = (float) $this->horizontalRange() / (float) $this->graphWidth();

			if (!is_array($this->data) || count($this->data) == 0) {
				$this->error("No data to plot.");
				return false;
			}
			if ($this->vertical_scale == 0) {
				$this->error("Not enough vertical range to plot graph.");
				return false;
			}
			if ($this->horizontal_scale == 0) {
				$this->error("Not enough horizontal range to plot graph.");
				return false;
			}

			// Calculate Grid Spacing aligned to "nice" numbers
			// Use the first digit of the range to determine the spacing
			$vertical_spacing = pow(10, floor(log10((float) $this->verticalRange())));
			$horizontal_spacing = pow(10, floor(log10((float) $this->horizontalRange())));
			while ((int)$this->graphWidth() / $horizontal_spacing < 5) {
				$horizontal_spacing -= 60;
			}

			// Graph area background
			imagefilledrectangle($this->_image, $this->padding_left + $this->border_left, $this->padding_top + $this->border_top, $this->width - $this->padding_right - $this->border_right, $this->height - $this->padding_bottom - $this->border_bottom, $this->_color_foreground);

			// Title
			imagestring($this->_image, 8, $this->width / 2 - (strlen($this->title) * 3), $this->padding_top - 24, $this->title, $this->_color_axis);

			// X and Y Axis
			imageline($this->_image, $this->padding_left + $this->border_left, $this->padding_top + $this->border_top, $this->padding_left + $this->border_left, $this->height - $this->padding_bottom - $this->border_bottom, $this->_color_axis);
			imageline($this->_image, $this->padding_left + $this->border_left, $this->height - $this->padding_bottom - $this->border_bottom, $this->width - $this->padding_right - $this->border_right, $this->height - $this->padding_bottom - $this->border_bottom, $this->_color_axis);

			// X and Y Axis Labels
			imagestring($this->_image, 4, $this->width / 2 - (strlen($this->_axis_label_x) * 3), $this->height - $this->padding_bottom + 25, $this->_axis_label_x, $this->_color_axis);
			imagestringup($this->_image, 4, $this->padding_left - 45, $this->height / 2 + (strlen($this->_axis_label_y) * 3), $this->_axis_label_y, $this->_color_axis);

			// Grid Lines and Labels
			$horizontal_grid_values = $this->gridTimeValues($this->horizontalMin(), $this->horizontalMax());
			$vertical_grid_values = $this->gridValues($this->verticalMin(), $this->verticalMax());
			foreach ($vertical_grid_values as $y) {
				$plot_y = $this->height - $this->padding_bottom - (($y - $this->verticalMin()) / $this->vertical_scale);
				imageline($this->_image, $this->padding_left + $this->border_left, $plot_y, $this->width - $this->padding_right - $this->border_right, $plot_y, $this->_color_grid);
				$label = $this->humanNumber($y);
				imagestring($this->_image, 2, $this->padding_left -25, $plot_y - 7, $label, $this->_color_label);
			}
			foreach ($horizontal_grid_values as $x) {
				$plot_x = $this->padding_left + (($x - $this->horizontalMin()) / $this->horizontal_scale);
				$string = (date('H:i', (int)$x));
				imageline($this->_image, $plot_x, $this->padding_top + $this->border_top, $plot_x, $this->height - $this->padding_bottom - $this->border_bottom, $this->_color_grid);
				$label = $this->humanTime($x);
				imagestring($this->_image, 2, $plot_x - 10, $this->height - $this->padding_bottom + 5, $label, $this->_color_label);
			}

			// Plot Data
			$dataset_index = 0;
			//app_log(print_r($this->data, true));
			// Set Line Thickness
			imagesetthickness($this->_image, $this->line_thickness);
			foreach ($this->data as $dataset) {
				$prev_x = null;
				$prev_y = null;

				app_log("Dataset number " . $dataset_index. " has " . count($dataset) . " data points");
				foreach ($dataset as $x => $y) {
					$plot_x = $this->padding_left + (($x - $this->horizontal_min) / $this->horizontal_scale);
					$plot_y = $this->height - $this->padding_bottom - (($y - $this->vertical_min) / $this->vertical_scale);
					if ($prev_x !== null && $prev_y !== null) {
						// Connecting Line
						app_log("Connecting line from ($prev_x, $prev_y) to ($plot_x, $plot_y)",'trace');
						imageline($this->_image, $prev_x, $prev_y, $plot_x, $plot_y, $this->_line_colors[$dataset_index]);
						// Starting Data Point
						if ($this->showKnee()) {
							imagefilledellipse($this->_image, $prev_x, $prev_y, $this->kneeSize(), $this->kneeSize(), $this->_line_colors[$dataset_index]);
							imagefilledellipse($this->_image, $prev_x, $prev_y, $this->kneeSize() - $this->line_thickness, $this->kneeSize() - $this->line_thickness, $this->_color_background);
						}
						// Ending Data Point
						if ($this->showKnee()) {
							imagefilledellipse($this->_image, $plot_x, $plot_y, $this->kneeSize(), $this->kneeSize(), $this->_line_colors[$dataset_index]);
							//imagefilledellipse($this->_image, $plot_x, $plot_y, $this->kneeSize() - 2, $this->kneeSize() - 2, $this->_color_background);
						}
					}
					$prev_x = $plot_x;
					$prev_y = $plot_y;
				}
				$dataset_index++;
			}

			// Output Image to Specified Path
			imagepng($this->_image, $this->output_path);
			return $this->output_path;
		}

		/** @method private gridValues(min,max)
		 * Take a range of values and return evenly spaced grid values spanning that range.
		 * @param float $min The minimum value of the range.
		 * @param float $max The maximum value of the range.
		 * @param int $count The target number of grid intervals.
		 * @return array Evenly spaced grid values spanning the range.
		 */
		private function gridValues($min, $max, $count = 10) {
			$range = $max - $min;
			if ($range <= 0) {
				return [$min];
			}

			// Choose a step size of 1, 2, 5, or 10 times a power of 10.
			// Calculate the raw step size based on the range and target interval count.
			$raw_step = $range / $count;

			// Normalize the raw step size to choose a readable interval.
			$power = pow(10, floor(log10($raw_step)));

			// Scale the raw step size to a value between 1 and 10.
			$normalized_step = $raw_step / $power;

			// Select the next readable step size from 1, 2, 5, or 10 times the power of 10.
			$step = ($normalized_step <= 1 ? 1 : ($normalized_step <= 2 ? 2 : ($normalized_step <= 5 ? 5 : 10))) * $power;

			// Find the first grid value at or above the minimum.
			$start = ceil($min / $step) * $step;

			// Initialize the grid values array.
			$values = [];

			// If start not equal min, add min to the grid values.
			if ($start != $min) {
				$values[] = $min;
			}
			for ($value = $start; $value <= $max; $value += $step) {
				$values[] = $value;
			}

			return $values;
		}

		/** @method private gridTimeValues(min, max, count = 10)
		 * Take a timestamp range and return evenly spaced grid values spanning that range.
		 * If the range is less than 100 seconds, use 1 second grid intervals
		 * If the range is less than 600 seconds, use 1 minute grid intervals.
		 * If the range is less than 3600 seconds, use 10 minute grid intervals.
		 * If the range is less than 43200 seconds, use 1 hour grid intervals.
		 * If the range is less than 86400 seconds, use 2 hour grid intervals.
		 * @param int $min The minimum timestamp.
		 * @param int $max The maximum timestamp.
		 * @param int $count The target number of grid intervals.
		 * @return array Evenly spaced timestamp grid values spanning the range.
		 */
		private function gridTimeValues($min, $max, $count = 10) {
			$range = $max - $min;
			if ($range <= 0) {
				return [$min];
			}

			if ($range < 100) {
				$step = 1;
			} elseif ($range < 600) {
				$step = 60;
			} elseif ($range < 3600) {
				$step = 600;
			} elseif ($range < 43200) {
				$step = 3600;
			} elseif ($range < 86400) {
				$step = 7200;
			} else {
				$raw_step = $range / $count;
				$power = pow(10, floor(log10($raw_step)));
				$normalized_step = $raw_step / $power;
				$step = ($normalized_step <= 1 ? 1 : ($normalized_step <= 2 ? 2 : ($normalized_step <= 5 ? 5 : 10))) * $power;
			}

			$start = ceil($min / $step) * $step;
			$values = [];
			for ($value = $start; $value <= $max; $value += $step) {
				$values[] = $value;
			}

			return $values;
		}

		/** @method humanNumber(number)
		 * Format a number with a K, M, G, or T suffix.
		 * @param float $number The number to format.
		 * @return string The formatted number.
		 */
		private function humanNumber($number) {
			$abs_number = abs($number);
			$divisor = 1;
			$suffix = '';
			foreach ([1e12 => 'T', 1e9 => 'G', 1e6 => 'M', 1e3 => 'K'] as $threshold => $unit) {
				if ($abs_number >= $threshold) {
					$divisor = $threshold;
					$suffix = $unit;
					break;
				}
			}

			return rtrim(rtrim(number_format($number / $divisor, 2, '.', ''), '0'), '.') . $suffix;
		}

		/** @method humanTime(timestamp)
		 * Format a timestamp as a human-readable date and time.
		 * @param int $timestamp The timestamp to format.
		 * @return string The formatted date and time.
		 * @return string The formatted date and time.
		 */
		private function humanTime($timestamp) {
			$seconds = date('s', $timestamp);
			$minutes = date('i', $timestamp);
			$hours = date('H', $timestamp);
			if ($hours == 0 && $minutes == 0 && $seconds == 0) {
				return date('Y-m-d', $timestamp);
			}
			elseif ($seconds == 0) {
				return date('H:i', $timestamp);
			}
			else {
				return date('H:i:s', $timestamp);
			}
		}
	}