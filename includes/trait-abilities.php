<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Arcos_Static_Sites_Abilities {

	public static function register_abilities_category() {
		$settings = self::get_settings();
		if ( empty( $settings['enable_mcp_abilities'] ) || ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}
		wp_register_ability_category( 'arcos-static-sites', [
			'label'       => 'Arcos Static Sites',
			'description' => 'Generate static exports, inspect archives and logs, restore releases, and manage Private CMS Mode.',
		] );
	}

	public static function register_abilities() {
		$settings = self::get_settings();
		if ( empty( $settings['enable_mcp_abilities'] ) || ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		$can_manage = function() {
			return current_user_can( 'manage_options' );
		};

		wp_register_ability( 'arcos-static-sites/get-status', [
			'label'               => 'Get Static Site Status',
			'description'         => 'Returns plugin version, sanitized settings, manifest stats, and Server & PHP Readiness checks.',
			'category'            => 'arcos-static-sites',
			'permission_callback' => $can_manage,
			'input_schema'        => [
				'type'       => 'object',
				'properties' => (object) [],
			],
			'output_schema'       => [
				'type' => 'object',
			],
			'meta'                => [
				'mcp'         => [ 'public' => true ],
				'annotations' => [
					'readonly'    => true,
					'destructive' => false,
					'idempotent'  => true,
				],
			],
			'execute_callback'    => function() {
				$s = self::get_settings();
				unset( $s['ftp_pass'], $s['github_token'] );
				$manifest = self::get_manifest();
				return [
					'version'          => self::VERSION,
					'settings'         => $s,
					'manifest'         => [
						'last_export'    => $manifest['last_export'] ?? null,
						'tracked_pages'  => count( $manifest['pages'] ?? [] ),
						'tracked_assets' => count( $manifest['assets'] ?? [] ),
					],
					'readiness_checks' => self::get_environment_checks(),
				];
			},
		] );

		wp_register_ability( 'arcos-static-sites/list-archives', [
			'label'               => 'List Static Archives',
			'description'         => 'Lists generated static .zip archives with release labels, file sizes, and timestamps.',
			'category'            => 'arcos-static-sites',
			'permission_callback' => $can_manage,
			'input_schema'        => [
				'type'       => 'object',
				'properties' => (object) [],
			],
			'output_schema'       => [
				'type' => 'object',
			],
			'meta'                => [
				'mcp'         => [ 'public' => true ],
				'annotations' => [
					'readonly'    => true,
					'destructive' => false,
					'idempotent'  => true,
				],
			],
			'execute_callback'    => function() {
				$storage_dir = self::get_base_storage_dir();
				$zips        = glob( $storage_dir . '/*.zip' ) ?: [];
				rsort( $zips );
				$releases = get_option( self::RELEASES_KEY, [] );
				if ( ! is_array( $releases ) ) {
					$releases = [];
				}
				$items = [];
				foreach ( $zips as $zp ) {
					$fn   = basename( $zp );
					$meta = $releases[ $fn ] ?? [];
					$items[] = [
						'filename' => $fn,
						'label'    => is_array( $meta ) ? (string) ( $meta['label'] ?? '' ) : '',
						'mode'     => is_array( $meta ) ? (string) ( $meta['mode'] ?? '' ) : '',
						'size'     => size_format( filesize( $zp ), 2 ),
						'created'  => gmdate( 'Y-m-d H:i:s', filemtime( $zp ) ),
					];
				}
				return [ 'archives' => $items ];
			},
		] );

		wp_register_ability( 'arcos-static-sites/list-logs', [
			'label'               => 'List or Read Export Logs',
			'description'         => 'Lists recent export logs, or returns the full text content of a specific log_id.',
			'category'            => 'arcos-static-sites',
			'permission_callback' => $can_manage,
			'input_schema'        => [
				'type'       => 'object',
				'properties' => [
					'log_id' => [
						'type'        => 'string',
						'description' => 'Optional log ID to read full log content.',
					],
				],
			],
			'output_schema'       => [
				'type' => 'object',
			],
			'meta'                => [
				'mcp'         => [ 'public' => true ],
				'annotations' => [
					'readonly'    => true,
					'destructive' => false,
					'idempotent'  => true,
				],
			],
			'execute_callback'    => function( $input ) {
				$log_id = isset( $input['log_id'] ) ? sanitize_file_name( (string) $input['log_id'] ) : '';
				if ( '' !== $log_id ) {
					$file = self::get_logs_dir() . '/export-' . $log_id . '.log';
					if ( ! file_exists( $file ) ) {
						return new WP_Error( 'log_not_found', 'Log file not found: ' . $log_id );
					}
					return [
						'log_id'  => $log_id,
						'content' => (string) file_get_contents( $file ),
					];
				}
				return [ 'logs' => self::get_export_logs() ];
			},
		] );

		wp_register_ability( 'arcos-static-sites/run-export', [
			'label'               => 'Run Static Export',
			'description'         => 'Generates a static export (full, incremental, or selected) and delivers it via zip, push, both, ftp, or zip_ftp.',
			'category'            => 'arcos-static-sites',
			'permission_callback' => $can_manage,
			'input_schema'        => [
				'type'       => 'object',
				'properties' => [
					'mode'          => [
						'type'        => 'string',
						'enum'        => [ 'full', 'incremental', 'selected' ],
						'description' => 'Export mode (defaults to incremental if baseline exists, else full).',
					],
					'delivery'      => [
						'type'        => 'string',
						'enum'        => [ 'zip', 'push', 'both', 'ftp', 'zip_ftp' ],
						'description' => 'Delivery destination (defaults to saved setting).',
					],
					'release_label' => [
						'type'        => 'string',
						'description' => 'Optional release label for rollback identification.',
					],
					'selected_ids'  => [
						'type'        => 'array',
						'items'       => [ 'type' => 'integer' ],
						'description' => 'Post/Page IDs when mode is selected.',
					],
				],
			],
			'output_schema'       => [
				'type' => 'object',
			],
			'meta'                => [
				'mcp'         => [ 'public' => true ],
				'annotations' => [
					'readonly'    => false,
					'destructive' => false,
					'idempotent'  => false,
				],
			],
			'execute_callback'    => function( $input ) {
				return self::run_export_programmatic( is_array( $input ) ? $input : [] );
			},
		] );

		wp_register_ability( 'arcos-static-sites/restore-archive', [
			'label'               => 'Restore Archive to Folder',
			'description'         => 'Extracts a saved .zip archive into the configured Target Live Server Directory.',
			'category'            => 'arcos-static-sites',
			'permission_callback' => $can_manage,
			'input_schema'        => [
				'type'       => 'object',
				'required'   => [ 'filename' ],
				'properties' => [
					'filename'   => [
						'type'        => 'string',
						'description' => 'Archive filename (e.g. arcos-static-site-20261129-120000.zip).',
					],
					'target_dir' => [
						'type'        => 'string',
						'description' => 'Optional target directory (defaults to saved target_dir setting).',
					],
				],
			],
			'output_schema'       => [
				'type' => 'object',
			],
			'meta'                => [
				'mcp'         => [ 'public' => true ],
				'annotations' => [
					'readonly'    => false,
					'destructive' => true,
					'idempotent'  => true,
				],
			],
			'execute_callback'    => function( $input ) {
				$settings   = self::get_settings();
				$file       = isset( $input['filename'] ) ? sanitize_file_name( (string) $input['filename'] ) : '';
				$target_dir = ! empty( $input['target_dir'] ) ? sanitize_text_field( (string) $input['target_dir'] ) : (string) $settings['target_dir'];
				return self::restore_zip_to_dir( $file, $target_dir );
			},
		] );

		wp_register_ability( 'arcos-static-sites/toggle-private-cms', [
			'label'               => 'Toggle Private CMS Mode',
			'description'         => 'Enables or disables Private CMS Mode (redirects logged-out frontend visitors to wp-login.php).',
			'category'            => 'arcos-static-sites',
			'permission_callback' => $can_manage,
			'input_schema'        => [
				'type'       => 'object',
				'required'   => [ 'enabled' ],
				'properties' => [
					'enabled' => [
						'type'        => 'boolean',
						'description' => 'True to lock frontend, false to unlock.',
					],
				],
			],
			'output_schema'       => [
				'type' => 'object',
			],
			'meta'                => [
				'mcp'         => [ 'public' => true ],
				'annotations' => [
					'readonly'    => false,
					'destructive' => false,
					'idempotent'  => true,
				],
			],
			'execute_callback'    => function( $input ) {
				$enabled                      = ! empty( $input['enabled'] );
				$settings                     = self::get_settings();
				$settings['private_cms_mode'] = $enabled ? 1 : 0;
				update_option( self::OPT_KEY, $settings );
				return [
					'private_cms_mode' => (bool) $settings['private_cms_mode'],
				];
			},
		] );
	}
}
