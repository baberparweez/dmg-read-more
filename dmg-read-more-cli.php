<?php
// Check if WP_CLI is defined and available
if (defined('WP_CLI') && WP_CLI) {
	// Define the DMG_Read_More_Command class
	class DMG_Read_More_Command
	{
		/**
		 * Search for posts containing the Gutenberg block within a date range.
		 *
		 * ## OPTIONS
		 *
		 * [--date-before=<date>]
		 * : Posts published before this date (YYYY-MM-DD).
		 *
		 * [--date-after=<date>]
		 * : Posts published after this date (YYYY-MM-DD).
		 *
		 * [--txt]
		 * : Write matched post IDs to text files containing 500 IDs each.
		 *
		 * ## EXAMPLES
		 *
		 * wp dmg-read-more search
		 * wp dmg-read-more search --date-before=2024-04-09
		 * wp dmg-read-more search --date-after=2024-04-05
		 * wp dmg-read-more search --date-before=2024-04-09 --date-after=2023-08-24
		 */
		public function search($args, $assoc_args)
		{
			global $wpdb;

			$timezone = wp_timezone();
			$now = new \DateTimeImmutable('now', $timezone);

			$date_before_value = \WP_CLI\Utils\get_flag_value($assoc_args, 'date-before');
			$date_after_value = \WP_CLI\Utils\get_flag_value($assoc_args, 'date-after');
			$write_text_files = \WP_CLI\Utils\get_flag_value($assoc_args, 'txt', false);

			$date_before = $this->parse_date_arg($date_before_value, 'date-before', $timezone);
			$date_after = $this->parse_date_arg($date_after_value, 'date-after', $timezone);

			if (!$date_before && !$date_after) {
				$date_before = $now;
				$date_after = $now->modify('-30 days');
			}

			if ($date_before && $date_after && $date_after > $date_before) {
				WP_CLI::error('The --date-after value must be earlier than --date-before.');
			}

			$where = [
				"post_type = 'post'",
				"post_status = 'publish'",
				'post_content LIKE %s',
			];

			$params = [
				'%' . $wpdb->esc_like('<!-- wp:create-block/dmg-read-more') . '%',
			];

			if ($date_after) {
				$where[] = 'post_date >= %s';
				$params[] = $date_after->setTime(0, 0, 0)->format('Y-m-d H:i:s');
			}

			if ($date_before) {
				$where[] = 'post_date <= %s';
				$params[] = $date_before->setTime(23, 59, 59)->format('Y-m-d H:i:s');
			}

			$limit = 500;
			$last_id = 0;
			$total_found = 0;
			$batch_counter = 0;
			$written_files = [];
			$output_directory = null;

			do {
				$loop_where = $where;
				$loop_params = $params;

				$loop_where[] = 'ID > %d';
				$loop_params[] = $last_id;
				$loop_params[] = $limit;

				$sql = sprintf(
					'SELECT ID FROM %s WHERE %s ORDER BY ID ASC LIMIT %%d',
					$wpdb->posts,
					implode(' AND ', $loop_where)
				);

				$prepared = $wpdb->prepare($sql, $loop_params);
				$batch_ids = $wpdb->get_col($prepared);

				if ($wpdb->last_error) {
					WP_CLI::error(sprintf('Database error: %s', $wpdb->last_error));
				}

				if (!empty($batch_ids)) {
					if ($write_text_files) {
						if ($output_directory === null) {
							$output_directory = $this->prepare_output_directory();
						}

						$batch_counter++;
						if ($output_directory) {
							$file_path = trailingslashit($output_directory) . sprintf('post_ids_%d.txt', $batch_counter);
							$written = file_put_contents(
								$file_path,
								implode(PHP_EOL, $batch_ids) . PHP_EOL,
								LOCK_EX
							);

							if ($written === false) {
								WP_CLI::warning(sprintf('Failed to write post IDs to %s.', $file_path));
							} else {
								$written_files[] = $file_path;
							}
						}
					}

					foreach ($batch_ids as $post_id) {
						WP_CLI::log((string) $post_id);
					}

					$total_found += count($batch_ids);
					$last_id = (int) end($batch_ids);
				}
			} while (!empty($batch_ids) && count($batch_ids) === $limit);

			if ($total_found === 0) {
				WP_CLI::log('No posts found containing the dmg-read-more block within the specified date range.');
				return;
			}

			if ($write_text_files && !empty($written_files)) {
				WP_CLI::log('Post IDs written to:');
				foreach ($written_files as $file) {
					WP_CLI::log(sprintf(' - %s', $file));
				}
			}

			WP_CLI::success(sprintf('Found %d post(s).', $total_found));
		}

		private function parse_date_arg($value, $flag, \DateTimeZone $timezone)
		{
			if (empty($value)) {
				return null;
			}

			$date = \DateTimeImmutable::createFromFormat('Y-m-d', $value, $timezone);

			if (!$date || $date->format('Y-m-d') !== $value) {
				WP_CLI::error(sprintf('Invalid %s value. Please use the YYYY-MM-DD format.', $flag));
			}

			return $date;
		}

		private function prepare_output_directory()
		{
			$uploads = wp_upload_dir();

			if (!empty($uploads['error'])) {
				WP_CLI::warning(sprintf('Unable to determine uploads directory: %s', $uploads['error']));
				return null;
			}

			$base_dir = $uploads['basedir'];
			$resolved_base_dir = realpath($base_dir);
			if ($resolved_base_dir !== false) {
				$base_dir = $resolved_base_dir;
			}

			$base_dir = trailingslashit(wp_normalize_path($base_dir)) . 'dmg-read-more';

			if (!wp_mkdir_p($base_dir) && !is_dir($base_dir)) {
				WP_CLI::warning(sprintf('Unable to create base output directory at %s.', $base_dir));
				return null;
			}

			$timestamp = wp_date('Ymd-His');
			$run_dir = trailingslashit($base_dir) . 'post-ids-' . $timestamp;

			if (!wp_mkdir_p($run_dir) && !is_dir($run_dir)) {
				WP_CLI::warning(sprintf('Unable to create run output directory at %s.', $run_dir));
				return null;
			}

			return $run_dir;
		}
	}

	// Register the 'dmg-read-more' command with WP-CLI
	WP_CLI::add_command('dmg-read-more', 'DMG_Read_More_Command');
}
