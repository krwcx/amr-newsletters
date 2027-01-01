<?php
/**
 * Subscribers CSV storage.
 *
 * Subscribers are stored in:
 *   wp-content/uploads/amr-newsletters/subscribers.csv
 *
 * @package    Amr_Newsletters
 * @subpackage Amr_Newsletters/includes
 */

/**
 * File-based (CSV) subscriber storage with basic locking.
 */
class Amr_Newsletters_Storage {

	/**
	 * Uploads sub-directory name.
	 */
	const DIRNAME = 'amr-newsletters';

	/**
	 * CSV file name.
	 */
	const FILENAME = 'subscribers.csv';

	/**
	 * Column order of the CSV file.
	 *
	 * @var array
	 */
	const COLUMNS = array( 'id', 'email', 'name', 'status', 'token', 'created_at', 'confirmed_at', 'ip' );

	/**
	 * Absolute path to the storage directory (no trailing slash).
	 *
	 * @return string
	 */
	public static function dir() {
		$uploads = wp_upload_dir();

		return trailingslashit( $uploads['basedir'] ) . self::DIRNAME;
	}

	/**
	 * Public URL of the storage directory (no trailing slash).
	 *
	 * @return string
	 */
	public static function url() {
		$uploads = wp_upload_dir();

		return trailingslashit( $uploads['baseurl'] ) . self::DIRNAME;
	}

	/**
	 * Absolute path to the CSV file.
	 *
	 * @return string
	 */
	public static function file() {
		return self::dir() . '/' . self::FILENAME;
	}

	/**
	 * Ensure the directory and CSV file exist and are protected.
	 *
	 * @return bool
	 */
	public static function ensure() {
		$dir = self::dir();

		if ( ! wp_mkdir_p( $dir ) ) {
			return false;
		}

		// Deny direct access on Apache. (See readme for nginx.)
		$htaccess = $dir . '/.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			@file_put_contents( // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				$htaccess,
				"Require all denied\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n"
			);
		}

		// Prevent directory listing.
		$index = $dir . '/index.php';
		if ( ! file_exists( $index ) ) {
			@file_put_contents( $index, "<?php // Silence is golden.\n" ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}

		$file = self::file();
		if ( ! file_exists( $file ) ) {
			$fh = @fopen( $file, 'w' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( ! $fh ) {
				return false;
			}
			fputcsv( $fh, self::COLUMNS );
			fclose( $fh );
		}

		return true;
	}

	/**
	 * Run a callback while holding an exclusive lock on the storage.
	 *
	 * @param callable $callback Callback executed while the lock is held.
	 * @return mixed Whatever the callback returns.
	 */
	private static function with_lock( $callback ) {
		self::ensure();

		$lock_file = self::dir() . '/.lock';
		$handle    = @fopen( $lock_file, 'c' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

		if ( $handle ) {
			flock( $handle, LOCK_EX );
		}

		try {
			$result = call_user_func( $callback );
		} finally {
			if ( $handle ) {
				flock( $handle, LOCK_UN );
				fclose( $handle );
			}
		}

		return $result;
	}

	/**
	 * Read all rows from the CSV file.
	 *
	 * @return array
	 */
	private static function read_rows() {
		$file = self::file();
		$rows = array();

		if ( ! file_exists( $file ) ) {
			return $rows;
		}

		$fh = fopen( $file, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $fh ) {
			return $rows;
		}

		// Skip the header row.
		fgetcsv( $fh );

		while ( ( $data = fgetcsv( $fh ) ) !== false ) {
			if ( empty( $data ) || ( 1 === count( $data ) && null === $data[0] ) ) {
				continue;
			}

			$row = array();
			foreach ( self::COLUMNS as $index => $column ) {
				$row[ $column ] = isset( $data[ $index ] ) ? (string) $data[ $index ] : '';
			}
			$rows[] = $row;
		}

		fclose( $fh );

		return $rows;
	}

	/**
	 * Write all rows back to the CSV file.
	 *
	 * @param array $rows Rows to write.
	 * @return bool
	 */
	private static function write_rows( $rows ) {
		$fh = fopen( self::file(), 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $fh ) {
			return false;
		}

		fputcsv( $fh, self::COLUMNS );

		foreach ( $rows as $row ) {
			$line = array();
			foreach ( self::COLUMNS as $column ) {
				$line[] = isset( $row[ $column ] ) ? $row[ $column ] : '';
			}
			fputcsv( $fh, $line );
		}

		fclose( $fh );

		return true;
	}

	/**
	 * All subscribers.
	 *
	 * @return array
	 */
	public static function all() {
		self::ensure();

		return self::read_rows();
	}

	/**
	 * Total number of subscribers.
	 *
	 * @return int
	 */
	public static function count() {
		return count( self::all() );
	}

	/**
	 * Find a subscriber by numeric id.
	 *
	 * @param int $id Subscriber id.
	 * @return array|null
	 */
	public static function find( $id ) {
		$id = (int) $id;

		foreach ( self::all() as $row ) {
			if ( (int) $row['id'] === $id ) {
				return $row;
			}
		}

		return null;
	}

	/**
	 * Find a subscriber by email (case-insensitive).
	 *
	 * @param string $email Email address.
	 * @return array|null
	 */
	public static function find_by_email( $email ) {
		$email = strtolower( trim( (string) $email ) );

		foreach ( self::all() as $row ) {
			if ( strtolower( trim( $row['email'] ) ) === $email ) {
				return $row;
			}
		}

		return null;
	}

	/**
	 * Find a subscriber by confirmation / unsubscribe token.
	 *
	 * @param string $token Token.
	 * @return array|null
	 */
	public static function find_by_token( $token ) {
		$token = trim( (string) $token );

		if ( '' === $token ) {
			return null;
		}

		foreach ( self::all() as $row ) {
			if ( ! empty( $row['token'] ) && hash_equals( $row['token'], $token ) ) {
				return $row;
			}
		}

		return null;
	}

	/**
	 * Option that holds not-yet-confirmed subscribers (kept out of the CSV).
	 */
	const PENDING_OPTION = 'amr_newsletters_pending';

	/**
	 * All pending (unconfirmed) subscriptions, keyed by lowercased email.
	 *
	 * @return array
	 */
	public static function pending_all() {
		$pending = get_option( self::PENDING_OPTION, array() );

		return is_array( $pending ) ? $pending : array();
	}

	/**
	 * Find a pending subscription by email.
	 *
	 * @param string $email Email address.
	 * @return array|null
	 */
	public static function find_pending_by_email( $email ) {
		$email = strtolower( trim( (string) $email ) );

		foreach ( self::pending_all() as $stored_email => $data ) {
			if ( strtolower( trim( (string) $stored_email ) ) === $email ) {
				return array_merge( array( 'email' => $stored_email ), (array) $data );
			}
		}

		return null;
	}

	/**
	 * Find a pending subscription by token.
	 *
	 * @param string $token Token.
	 * @return array|null
	 */
	public static function find_pending_by_token( $token ) {
		$token = trim( (string) $token );

		if ( '' === $token ) {
			return null;
		}

		foreach ( self::pending_all() as $stored_email => $data ) {
			if ( ! empty( $data['token'] ) && hash_equals( (string) $data['token'], $token ) ) {
				return array_merge( array( 'email' => $stored_email ), (array) $data );
			}
		}

		return null;
	}

	/**
	 * Store / replace a pending subscription.
	 *
	 * @param string $email Email address.
	 * @param array  $data  Pending data (name, token, created_at, ip).
	 */
	public static function add_pending( $email, $data ) {
		$pending = self::pending_all();
		$key     = strtolower( trim( (string) $email ) );

		$pending[ $key ] = $data;

		update_option( self::PENDING_OPTION, $pending, false );
	}

	/**
	 * Remove a pending subscription by email.
	 *
	 * @param string $email Email address.
	 */
	public static function remove_pending( $email ) {
		$pending = self::pending_all();
		$email   = strtolower( trim( (string) $email ) );
		$changed = false;

		foreach ( array_keys( $pending ) as $stored_email ) {
			if ( strtolower( trim( (string) $stored_email ) ) === $email ) {
				unset( $pending[ $stored_email ] );
				$changed = true;
			}
		}

		if ( $changed ) {
			update_option( self::PENDING_OPTION, $pending, false );
		}
	}

	/**
	 * Insert a new subscriber.
	 *
	 * @param array $data Subscriber data.
	 * @return array The inserted row (with id).
	 */
	public static function insert( $data ) {
		return self::with_lock(
			static function () use ( $data ) {
				$rows = self::read_rows();
				$max  = 0;

				foreach ( $rows as $row ) {
					$max = max( $max, (int) $row['id'] );
				}

				$record = array_merge( array_fill_keys( self::COLUMNS, '' ), $data );
				$record['id'] = (string) ( $max + 1 );

				$rows[] = $record;
				self::write_rows( $rows );

				return $record;
			}
		);
	}

	/**
	 * Update an existing subscriber.
	 *
	 * @param int   $id   Subscriber id.
	 * @param array $data Fields to update.
	 * @return array|false Updated row, or false when not found.
	 */
	public static function update( $id, $data ) {
		$id = (int) $id;

		return self::with_lock(
			static function () use ( $id, $data ) {
				$rows   = self::read_rows();
				$result = false;

				foreach ( $rows as &$row ) {
					if ( (int) $row['id'] === $id ) {
						$changes      = array_intersect_key( $data, array_flip( self::COLUMNS ) );
						$row          = array_merge( $row, $changes );
						$row['id']    = (string) $id;
						$result       = $row;
						break;
					}
				}
				unset( $row );

				if ( false !== $result ) {
					self::write_rows( $rows );
				}

				return $result;
			}
		);
	}

	/**
	 * Delete a subscriber.
	 *
	 * @param int $id Subscriber id.
	 * @return bool
	 */
	public static function delete( $id ) {
		$id = (int) $id;

		return self::with_lock(
			static function () use ( $id ) {
				$rows    = self::read_rows();
				$kept    = array();
				$deleted = false;

				foreach ( $rows as $row ) {
					if ( (int) $row['id'] === $id ) {
						$deleted = true;
						continue;
					}
					$kept[] = $row;
				}

				if ( $deleted ) {
					self::write_rows( $kept );
				}

				return $deleted;
			}
		);
	}
}
