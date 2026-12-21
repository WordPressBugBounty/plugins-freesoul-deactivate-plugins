<?php
/**
 * Bootstrap file of FDP.

 * @package Freesoul Deactivate Plugins
 */

defined( 'ABSPATH' ) || exit;
defined( 'EOS_DP_PLUGIN_DIR' ) || exit;

if ( isset( $_REQUEST['eos_dp_preview'] ) || is_admin() || wp_doing_ajax() ) {
    define( 'EOS_DP_PRO_TESTING_UNIQUE_ID', eos_dp_pro_testing_uniqueid() );
}

if ( isset( $_GET['fdp_console'] ) && 'true' === sanitize_text_field( wp_unslash( $_GET['fdp_console'] ) ) ) {
    require_once EOS_DP_PLUGIN_DIR . '/inc/class-fdp-php-to-console.php';

}

if( is_admin() || defined( 'WP_CLI' ) ){
    require EOS_DP_PLUGIN_DIR . '/inc/fdp-main.php';
}

if ( is_admin() ) {
	// Filter translation files.
	require_once EOS_DP_PLUGIN_DIR . '/admin/eos-dp-helper.php';
	require_once EOS_DP_PLUGIN_DIR . '/admin/fdp-admin-base.php';
	if ( wp_doing_ajax() && isset( $_REQUEST['action'] ) && false !== strpos( sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ), 'eos_dp' ) ) {
		require EOS_DP_PLUGIN_DIR . '/admin/eos-dp-ajax.php'; // file including the code for ajax requests.
	} else {
		require EOS_DP_PLUGIN_DIR . '/admin/fdp-admin.php'; // file including the code for admin.
	}
}

/**
 * It returns a password to use for page loading testing.
 *
 * @since 1.9.0
 *
 */
function eos_dp_pro_testing_uniqueid() {
	$pass = get_site_transient( 'eos_dp_pro_unique_id' );
	if ( $pass ) {
		return $pass;
	}
	if ( is_admin() ) {
		// random_bytes: this runs before pluggable.php; wp_rand() is not available yet.
		$pass = bin2hex( random_bytes( 16 ) );
		set_site_transient( 'eos_dp_pro_unique_id', $pass, 60 * 60 * 24 );
	}
	return $pass;
}

if ( isset( $_REQUEST['eos_dp_preview'] ) || isset( $_REQUEST['eos_dp_debug'] ) ) {
	add_action( 'after_setup_theme', 'eos_dp_after_theme_setup_on_preview' );
}

/**
 * Actions and filters if page preview.
 *
 * @since 1.9.0
 *
 */
function eos_dp_after_theme_setup_on_preview() {
	// Remove redirections on checkout page.
	add_filter( 'woocommerce_checkout_redirect_empty_cart', '__return_false' );
	add_filter( 'woocommerce_checkout_update_order_review_expired', '__return_false' );
}

add_action( 'plugins_loaded', 'eos_dp_prevent_missing_functions_errors' );

/**
 * Prevent errors due to missing functions when other plugins don't check properly the existence of other plugins.
 *
 * @since 1.9.0
 *
 */
function eos_dp_prevent_missing_functions_errors() {
	if ( 
		( ! is_admin() || ( wp_doing_ajax() && isset( $_REQUEST['action'] ) && false !== strpos( sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ), 'fdp_woo_ajax_' ) ) )
		&& function_exists( 'fdp_is_plugin_globally_active' ) 
		&& fdp_is_plugin_globally_active( 'woocommerce/woocommerce.php' ) 
) {
		require_once EOS_DP_PLUGIN_DIR . '/inc/fdp-woocommerce.php';
	}
}

if ( isset( $_GET['fdp_mcp'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['fdp_mcp'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preview marker is gated later by the testing unique id.
	add_action( 'wp_footer', 'eos_dp_mcp_preview_marker', 0 );
}
if (
	( isset( $_GET['fdp_mcp'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['fdp_mcp'] ) ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preview marker is gated later by the testing unique id.
	|| ( is_admin() && isset( $_REQUEST['eos_dp_preview'] ) && isset( $_REQUEST['eos_dp_pro_id'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preview marker is gated later by the testing unique id.
) {
	// Late, so a fatal error anywhere in the screen still omits the marker.
	add_action( 'admin_footer', 'eos_dp_mcp_preview_marker', 999999 );
}
/**
 * Mark a same-site preview so FDP can tell the temporary plugin list was applied.
 *
 * Printed in wp_footer on public previews and in admin_footer on backend previews.
 * A fatal error before the footer leaves this marker out, and that preview is discarded.
 *
 * @since 2.8.8
 */
function eos_dp_mcp_preview_marker() {
	if ( ! defined( 'EOS_DP_PRO_TESTING_UNIQUE_ID' ) || ! isset( $_GET['eos_dp_pro_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preview marker is gated by the testing unique id.
		return;
	}
	$given = sanitize_text_field( wp_unslash( $_GET['eos_dp_pro_id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preview marker is gated by the testing unique id.
	if ( ! hash_equals( md5( EOS_DP_PRO_TESTING_UNIQUE_ID ), $given ) ) {
		return;
	}
	echo '<!--fdp-mcp-->';
}

if ( isset( $_REQUEST['fdp-autosuggestion'] ) && 'on' === $_REQUEST['fdp-autosuggestion'] ) {
	if( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	add_filter( 'show_admin_bar', '__return_false' );
	add_filter(
		'body_class',
		/**
		 * Add body class when the page requsted for the auto-suggestion.
		 *
		 * @since 1.9.0
		 *
		 */		
		function() {
			$classes[] = 'fdp-autosuggestion-class-start';
			if ( isset( $_SERVER['REQUEST_URI'] ) ) {
				$classes[] = esc_attr( str_replace( '/', '-', strtok( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), '?' ) ) );
			}
			$classes[] = 'fdp-autosuggestion-class-end';
			return $classes;
		}
	);
}

/**
 * Actions triggered after plugin activation or after a new site of a multisite installation is created.
 *
 * @since 1.9.0
 *
 */
function eos_dp_initialize_plugin( $networkwide ) {
	if ( is_multisite() && $networkwide ) {
		// translators: %1$s, %2$s, %3$s are HTML tags.
		wp_die( sprintf( esc_html__( "Freesoul Deactivate Plugins cannot be activated network-wide; it must be activated on each individual site. %1\$s%2\$s%3\$s", 'freesoul-deactivate-plugins' ), '<div><a class="button" href="' . esc_url( admin_url( 'network/plugins.php' ) ) . '">', esc_html__( 'Back to plugins', 'freesoul-deactivate-plugins' ), '</a></div>' ) );
	}
	require EOS_DP_PLUGIN_DIR . '/plugin-activation.php';
}
register_activation_hook( FDP_PLUGIN_FILE, 'eos_dp_initialize_plugin' );

/**
 * Actions triggered after plugin deaactivation.
 *
 * @since 1.9.0
 *
 */
function eos_dp_deactivate_plugin() {
	if ( ! is_multisite() && file_exists( WPMU_PLUGIN_DIR . '/eos-deactivate-plugins.php' ) ) {
		wp_delete_file( WPMU_PLUGIN_DIR . '/eos-deactivate-plugins.php' );
	}
	if( function_exists( 'eos_dp_update_fdp_cache' ) ) {
		eos_dp_update_fdp_cache( 'nav', '', true );
	}
}
register_deactivation_hook( FDP_PLUGIN_FILE, 'eos_dp_deactivate_plugin' );

add_action( 'upgrader_process_complete', 'eos_dp_after_upgrade', 10, 2 );

/**
 * Update mu-plugin after upgrade and update plugins slugs/names.
 *
 * @since 1.0.0
 *
 */
function eos_dp_after_upgrade( $upgrader_object, $options ) {
	$update_mu = false;
	if ( isset( $options['plugins'] ) && is_array( $options['plugins'] ) && ! empty( $options['plugins'] ) && isset( $options['action'] ) && 'update' === $options['action'] && isset( $options['type'] ) && 'plugin' === $options['type'] ) {
		foreach ( $options['plugins'] as $plugin ) {
			if ( EOS_DP_PLUGIN_BASE_NAME === $plugin ) {
				 $update_mu = true;
				 break;
			}
		}
	} elseif ( isset( $upgrader_object->new_plugin_data ) ) {
		$new_plugin_data = $upgrader_object->new_plugin_data;
		if ( isset( $new_plugin_data['TextDomain'] ) && 'freesoul-deactivate-plugins' === $new_plugin_data['TextDomain'] ) {
			$update_mu = true;
		}
	}
	if ( $update_mu ) {
		/**
		 * Update mu-plugin after upgrade.
		 *
		 * @since 1.0.0
		 *
		 */
		if ( eos_dp_install_mu_plugin( true, true ) ) {
			eos_dp_update_option( 'eos_dp_version', EOS_DP_VERSION );
		}
		delete_transient( 'eos_dp_changelog_version' );
	}
	if ( function_exists( 'eos_dp_update_fdp_admin_menu' ) && function_exists( 'eos_dp_user_headers' ) ) {
		eos_dp_update_fdp_admin_menu(
			eos_dp_user_headers(
				array(
					'timeout'   => 5,
					'sslverify' => false,
				),
				true
			)
		);
	}
	/**
	 * Update plugins slugs/names.
	 *
	 * @since 2.0.0
	 *
	 */
	eos_dp_update_plugins_slugs_names();
}

/**
 * Update associative array plugin slugs/names.
 *
 * @since 2.0.0
 *
 */
function eos_dp_update_plugins_slugs_names(){
	$active_plugins = isset( $GLOBALS['fdp_all_plugins'] ) && $GLOBALS['fdp_all_plugins'] && is_array( $GLOBALS['fdp_all_plugins'] ) ? array_map( 'sanitize_text_field',$GLOBALS['fdp_all_plugins'] ) : eos_dp_get_option( 'active_plugins' ); // @codingStandardsIgnoreLine. We sanitize with array_map.
	if( $active_plugins && !empty( $active_plugins ) && is_array( $active_plugins ) ){
		$plugin_slug_names = eos_dp_get_option( 'fdp_plugin_slug_names' );
		if( !$plugin_slug_names ){
			$plugin_slug_names = array();
		}
		foreach( $active_plugins as $plugin ){
			$plugin_slug_names[sanitize_text_field( $plugin )] = eos_dp_get_plugin_info( sanitize_text_field( $plugin ) );
		}
		if( !empty( $plugin_slug_names ) ){
			eos_dp_update_option( 'fdp_plugin_slug_names',$plugin_slug_names );
		}
	}
}

/**
 * Return the installed FDP mu-plugin file path.
 *
 * @since 2.6.8
 *
 */
function eos_dp_get_mu_plugin_path() {
	return trailingslashit( WPMU_PLUGIN_DIR ) . 'eos-deactivate-plugins.php';
}

/**
 * Return the bundled FDP mu-plugin source path.
 *
 * @since 2.6.8
 *
 */
function eos_dp_get_mu_plugin_source_path() {
	return EOS_DP_PLUGIN_DIR . '/mu-plugins/eos-deactivate-plugins.php';
}

/**
 * Read EOS_DP_MU_VERSION from a mu-plugin file.
 *
 * @param string $file File path.
 * @since 2.6.8
 *
 */
function eos_dp_get_mu_plugin_version_from_file( $file ) {
	if ( ! file_exists( $file ) ) {
		return false;
	}
	$file_data = file_get_contents( $file, false, null, 0, 8192 );
	if ( false === $file_data || '' === $file_data ) {
		return false;
	}
	if ( preg_match( "/define\s*\(\s*['\"]EOS_DP_MU_VERSION['\"]\s*,\s*['\"]([^'\"]+)['\"]/", $file_data, $match ) ) {
		return sanitize_text_field( $match[1] );
	}
	return false;
}

/**
 * Return true if the installed mu-plugin matches the current plugin version.
 *
 * @since 2.6.8
 *
 */
function eos_dp_mu_plugin_is_current() {
	$installed_version = eos_dp_get_mu_plugin_version_from_file( eos_dp_get_mu_plugin_path() );
	if ( ! $installed_version ) {
		return false;
	}
	return version_compare( $installed_version, EOS_DP_VERSION, '>=' );
}

/**
 * Initialize WP_Filesystem for direct writes when available.
 *
 * @since 2.6.8
 *
 */
function eos_dp_get_wp_filesystem() {
	if ( ! function_exists( 'get_filesystem_method' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	if ( ! function_exists( 'get_filesystem_method' ) || 'direct' !== get_filesystem_method() ) {
		return false;
	}
	$creds = request_filesystem_credentials( admin_url(), '', false, false, array() );
	if ( ! WP_Filesystem( $creds ) ) {
		return false;
	}
	global $wp_filesystem;
	if ( empty( $wp_filesystem ) ) {
		WP_Filesystem();
	}
	return $wp_filesystem;
}

/**
 * Check if a path is writable via WP_Filesystem when available.
 *
 * @param string $path Path to check.
 * @since 2.8.1
 *
 */
function eos_dp_is_writable( $path ) {
	$wp_filesystem = eos_dp_get_wp_filesystem();
	if ( $wp_filesystem ) {
		return $wp_filesystem->is_writable( $path );
	}
	if ( function_exists( 'wp_is_writable' ) ) {
		return wp_is_writable( $path );
	}
	return false;
}

/**
 * Return true when the mu-plugin destination directory is writable.
 *
 * @param string $dest_dir Destination directory.
 * @since 2.6.8
 *
 */
function eos_dp_mu_plugin_dir_is_writable( $dest_dir ) {
	if ( ! is_dir( $dest_dir ) ) {
		return false;
	}
	return eos_dp_is_writable( $dest_dir );
}

/**
 * Install or update the FDP mu-plugin using an atomic write when possible.
 *
 * @param bool $update_info Whether to store activation notices on success.
 * @param bool $force       Whether to retry even after a previous write failure.
 * @since 2.6.8
 *
 */
function eos_dp_install_mu_plugin( $update_info = false, $force = false ) {
	$source      = eos_dp_get_mu_plugin_source_path();
	$destination = eos_dp_get_mu_plugin_path();
	$dest_dir    = WPMU_PLUGIN_DIR;

	if ( ! $force && eos_dp_get_option( 'fdp_mu_install_aborted' ) ) {
		return false;
	}

	if ( $force ) {
		eos_dp_update_option( 'fdp_mu_install_aborted', false );
	}

	if ( ! file_exists( $source ) ) {
		if ( $update_info ) {
			set_transient( 'freesoul-dp-notice-fail', true, DAY_IN_SECONDS );
		}
		eos_dp_update_option( 'fdp_mu_install_aborted', true );
		return false;
	}

	if ( ! is_dir( $dest_dir ) ) {
		wp_mkdir_p( $dest_dir );
	}

	$installed     = false;
	$dir_writable  = eos_dp_mu_plugin_dir_is_writable( $dest_dir );
	$file_writable = ! file_exists( $destination ) || eos_dp_is_writable( $destination );
	$wp_filesystem = eos_dp_get_wp_filesystem();
	$contents      = false;
	$chmod         = defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644;

	if ( $wp_filesystem ) {
		$contents = $wp_filesystem->get_contents( $source );
	}

	if ( false === $contents || '' === $contents ) {
		if ( $update_info ) {
			set_transient( 'freesoul-dp-notice-fail', true, DAY_IN_SECONDS );
		}
		eos_dp_update_option( 'fdp_mu_install_aborted', true );
		return false;
	}

	if ( ! $wp_filesystem || ( ! $dir_writable && ! $file_writable ) ) {
		if ( $update_info ) {
			set_transient( 'freesoul-dp-notice-fail', true, DAY_IN_SECONDS );
		}
		eos_dp_update_option( 'fdp_mu_install_aborted', true );
		return false;
	}

	// Prefer atomic write in the same directory when it is writable.
	if ( $dir_writable ) {
		$temp_file = trailingslashit( $dest_dir ) . 'eos-deactivate-plugins.php.fdp-install-' . wp_generate_password( 8, false );
		if ( $wp_filesystem->put_contents( $temp_file, $contents, $chmod ) ) {
			$installed = $wp_filesystem->move( $temp_file, $destination, true );
		}
		if ( ! $installed && $wp_filesystem->exists( $temp_file ) ) {
			$wp_filesystem->delete( $temp_file );
		}
	}

	// Fallback: overwrite the destination file when the directory is not writable for temp files.
	if ( ! $installed && $file_writable ) {
		$installed = (bool) $wp_filesystem->put_contents( $destination, $contents, $chmod );
	}

	if ( ! $installed ) {
		if ( $update_info ) {
			set_transient( 'freesoul-dp-notice-fail', true, DAY_IN_SECONDS );
		}
		eos_dp_update_option( 'fdp_mu_install_aborted', true );
		return false;
	}

	eos_dp_update_option( 'fdp_mu_install_aborted', false );
	delete_transient( 'fdp_mu_install_cooldown' );
	delete_transient( 'freesoul-dp-notice-fail' );

	if ( $update_info ) {
		set_transient( 'freesoul-dp-notice-succ', true, 5 );
		eos_dp_update_option(
			'eos_dp_activation_info',
			array(
				'time'    => time(),
				'version' => EOS_DP_VERSION,
				'no',
			)
		);
	}

	return true;
}

/**
 * Helper funciton to write files.
 *
 * @since 1.9.0
 *
 */
function eos_dp_write_file( $source, $destination_dir, $destination, $update_info = false ) {
	$writeAccess = false;
	if( ! function_exists( 'get_filesystem_method' ) ) return;
	$access_type = get_filesystem_method();
	if ( $access_type === 'direct' ) {
		/* you can safely run request_filesystem_credentials() without any issues and don't need to worry about passing in a URL */
		$creds = request_filesystem_credentials( admin_url(), '', false, false, array() );
		/* initialize the API */
		if ( ! WP_Filesystem( $creds ) ) {
			/* any problems and we exit */
			return false;
		}
		global $wp_filesystem;
		$writeAccess = true;
		if ( empty( $wp_filesystem ) ) {
			require_once ABSPATH . '/wp-admin/includes/file.php';
			WP_Filesystem();
		}
		if ( ! $wp_filesystem->is_dir( $destination_dir ) ) {
			/* directory didn't exist, so let's create it */
			$wp_filesystem->mkdir( $destination_dir );
		}

		$copied = @$wp_filesystem->copy( $source, $destination );
		if ( ! $copied ) {
			// translators: %s: destination path.
			echo wp_kses_post( sprintf( esc_html__( 'Failed to create %s', 'freesoul-deactivate-plugins' ), $destination ) );
		} else {
			if ( $update_info ) {
				set_transient( 'freesoul-dp-notice-succ', true, 5 );
				update_option(
					'eos_dp_activation_info',
					array(
						'time'    => time(),
						'version' => EOS_DP_VERSION,
						'no',
					)
				);
			}
		}
	} else {
		if ( $update_info ) {
			set_transient( 'freesoul-dp-notice-fail', true, 5 ); /* don't have direct write access. Prompt user with our notice */
		}
	}
}

/**
 * Get plugin name by plugin slug.
 *
 * @since 2.0.0
 *
 */
function eos_dp_get_plugin_info( $plugin,$regex = 'Plugin Name' ) {
	if( ! file_exists( WP_PLUGIN_DIR . '/' . sanitize_text_field( $plugin ) ) ) {
		return false;
	}
	$kilobytes = 'Plugin Name' === $regex ? 2 : 5;
	// Pull only the first 4 KB of the file in.
	$file_data = file_get_contents( WP_PLUGIN_DIR . '/' . sanitize_text_field( $plugin ), false, null, 0, $kilobytes * KB_IN_BYTES );
	if ( false === $file_data || empty( $file_data ) ) {
		return false;
	}
	// Make sure we catch CR-only line endings.
	$file_data = str_replace( "\r", "\n", $file_data );
	do_action( 'fdp_get_plugin_info', $file_data, $plugin );
	if ( preg_match( '/^(?:[ \t]*<\?php)?[ \t\/*#@]*' . preg_quote( $regex, '/' ) . ':(.*)$/mi', $file_data, $match ) && $match[1] ) {
		return sanitize_text_field( trim( preg_replace( '/\s*(?:\*\/|\?>).*/', '', $match[1] ) ) );
	}
	return 'Plugin Name' === $regex ? str_replace( '-',' ',dirname( sanitize_text_field( $plugin ) ) ) : false;
}

if( !function_exists( 'eos_dp_update_option' ) ) {
	/**
	 * Update options in case of single or multisite installation.
	 *
	 * @since 1.9.0
	 *
	 */
	function eos_dp_update_option( $option, $newvalue ) {
		if ( ! is_multisite() ) {
			$autoload = in_array(
				$option,
				apply_filters(
					'fdp_autoloaded_options',
					array(
						'eos_dp_archives',
						'eos_dp_desktop',
						'eos_dp_mobile',
						'eos_dp_one_place',
						'eos_dp_browser',
						'eos_dp_frontend_everywhere',
						'eos_dp_by_url',
						'eos_post_types_plugins',
						'eos_dp_opts',
						'eos_dp_pro_main',
						'fdp_addons',
						'active_plugins',
						'eos_dp_by_plugin',
						'eos_dp_plugin_conflicts',
						'eos_dp_firing_order',
					)
				)
			);
			return update_option( $option, $newvalue, $autoload );
		} else {
			return update_blog_option( get_current_blog_id(), $option, $newvalue );
		}
	}
}

add_action( 'activated_plugin', 'eos_dp_external_plugin_activation', 10 );

/**
 * Run when a new plugin is activated.
 *
 * @since 1.9.0
 *
 */
function eos_dp_external_plugin_activation( $plugin ) {
	eos_dp_update_option( 'eos_dp_new_plugin_activated', 'activated' );
	if ( function_exists( 'eos_dp_update_fdp_admin_menu' ) && function_exists( 'eos_dp_user_headers' ) ) {
		eos_dp_update_fdp_admin_menu(
			eos_dp_user_headers(
				array(
					'timeout'   => 5,
					'sslverify' => false,
				),
				true
			)
		);
	}
	if( function_exists( 'eos_dp_check_if_fdp_addon' ) ) {
		eos_dp_check_if_fdp_addon( $plugin );
	}
	if( function_exists( 'eos_dp_update_plugins_slugs_names' ) ) {
		eos_dp_update_plugins_slugs_names();
	}
	if( function_exists( 'eos_dp_update_fdp_cache' ) ) {
		eos_dp_update_fdp_cache( 'nav', '', true );
	}
}

/**
 * Check if the activated plugin is an FDP add-on.
 *
 * @since 1.9.0
 *
 */
function eos_dp_check_if_fdp_addon( $plugin ) {
	$fdp_json =  WP_PLUGIN_DIR . '/' . dirname( sanitize_text_field( $plugin ) ) . '/fdp.json';
	if( file_exists( $fdp_json ) ) {
		$fdp_addons = eos_dp_get_option( 'fdp_addons', array() );
		$fdp_addons[] = sanitize_text_field( $plugin );
		eos_dp_update_option( 'fdp_addons', array_unique( $fdp_addons ) );
	}
}