<?php

namespace PGMB\ApiCache;

use Exception;
use wpdb;

class LocationCacheRepository {
	/**
	 * @var wpdb
	 */
	private $wpdb;
	/**
	 * @var string
	 */
	private $table;
	/**
	 * @var string
	 */
	private $groups_table;

	public function __construct(wpdb $wpdb) {
		$this->wpdb = $wpdb;
		$this->table = $wpdb->prefix.'pgmb_location_cache';
		
		$this->groups_table = $wpdb->prefix.'pgmb_group_cache';
	}

	/**
	 * @param int $group_id
	 *
	 * @return Location[]
	 */
	public function get_locations_by_group_id(int $group_id): array {
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Values are prepared through $this->wpdb; the private table name is built from the WordPress prefix and a fixed suffix.
		$results = $this->wpdb->get_results($this->wpdb->prepare("SELECT * FROM {$this->table} WHERE group_id = %d", $group_id), ARRAY_A);
		return array_map( function ($row) {
			return new Location( $row );
		}, $results);
	}

	public function get_locations_by_group_google_id($google_id, int $limit = 100, int $offset = 0): array {
		/*
		 *
		 *         SELECT l.*
        FROM $locationsTable l
        INNER JOIN $groupsTable g ON l.group_id = g.id
        WHERE g.google_id = %s

		 */
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Values are prepared through $this->wpdb; both private table names use the WordPress prefix and fixed suffixes.
		$results = $this->wpdb->get_results($this->wpdb->prepare("SELECT l.* FROM {$this->table} l INNER JOIN {$this->groups_table} g ON l.group_id = g.id WHERE g.google_id = %s AND l.in_latest_import=1 LIMIT %d OFFSET %d", $google_id, $limit, $offset), ARRAY_A);
		return array_map( function ($row) {
			return new Location( $row );
		}, $results);
	}

	/**
	 * Queries Google locations by their Google ID, returns an array of Location indexed by the Google ID
	 *
	 * @throws Exception
	 * @return Location[]
	 */
	public function get_locations_by_google_ids(array $google_ids): array {
		if(empty($google_ids)){
			return [];
		}

		$placeholders = implode(',', array_fill(0, count($google_ids), '%s'));

		$query = "
        SELECT *
        FROM {$this->table}
        WHERE google_id IN ($placeholders)
    ";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query contains only a private prefix-derived table name and generated %s placeholders; every Google ID is passed to prepare().
		$prepared_query = $this->wpdb->prepare($query, ...$google_ids);
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query was prepared immediately above with one %s placeholder per Google ID.
		$results = $this->wpdb->get_results($prepared_query, ARRAY_A);

		if($results === false){
			/* translators: %1$s is comma separated list of queried locations, %2$s represents the actual MySQL error generated */
			throw new Exception(sprintf(__('Failed to retrieve location data for %1$s: %2$s', 'post-to-google-my-business'), $placeholders, $this->wpdb->last_error)); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception data is escaped at HTML display boundaries; JSON and logs require plain text.
		}

		$locations = [];
		foreach($results as $row){
			$location = new Location($row);
			$locations[$row['google_id']] = $location;
		}
		return $locations;
	}

	/**
	 * @param $google_id
	 *
	 * @return Location
	 * @throws Exception
	 */
	public function get_location_by_google_id($google_id): Location {
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Value is prepared through $this->wpdb; the private table name is built from the WordPress prefix and a fixed suffix.
		$result = $this->wpdb->get_row($this->wpdb->prepare("SELECT * FROM {$this->table} WHERE google_id = %s", $google_id), ARRAY_A);
		if($result === null){
			/* translators: %1$s is comma separated list of queried locations, %2$s represents the actual MySQL error generated */
			throw new Exception(sprintf(__('Failed to retrieve location data for %1$s: %2$s', 'post-to-google-my-business'), $google_id, $this->wpdb->last_error)); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception data is escaped at HTML display boundaries; JSON and logs require plain text.
		}
		return new Location( $result );
	}
}
