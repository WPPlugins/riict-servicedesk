<?php
/**
 * Deinstallation.
 *
 * Bewusst konservativ: Tickets sind normale Beiträge und bleiben erhalten,
 * ebenso Taxonomie-Terms und Verlaufseinträge. Entfernt werden nur die
 * Plugin-Einstellungen und der geplante Cron-Job.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Entfernt alle Spuren des Plugins.
 *
 * Die Logik steckt in einer Funktion, damit im globalen Namensraum keine
 * Variablen entstehen.
 */
function riict_servicedesk_uninstall_cleanup() {
	$options = array(
		'riict_servicedesk_admin_page_id',
		'riict_servicedesk_agent_capability',
		'riict_servicedesk_allow_guest_tickets',
		'riict_servicedesk_allow_replies',
		'riict_servicedesk_allowed_types',
		'riict_servicedesk_api_author',
		'riict_servicedesk_pages',
		'riict_servicedesk_setup_done',
		'riict_servicedesk_api_category',
		'riict_servicedesk_api_enabled',
		'riict_servicedesk_api_keys',
		'riict_servicedesk_approval_reminder',
		'riict_servicedesk_attachments',
		'riict_servicedesk_auto_archive_days',
		'riict_servicedesk_auto_close_days',
		'riict_servicedesk_auto_role',
		'riict_servicedesk_brand_name',
		'riict_servicedesk_catalog_page_id',
		'riict_servicedesk_changes_enabled',
		'riict_servicedesk_customer_scope',
		'riict_servicedesk_default_approver',
		'riict_servicedesk_default_priority',
		'riict_servicedesk_default_status',
		'riict_servicedesk_freeze_periods',
		'riict_servicedesk_from_email',
		'riict_servicedesk_from_name',
		'riict_servicedesk_guest_links',
		'riict_servicedesk_hide_from_blog',
		'riict_servicedesk_honeypot',
		'riict_servicedesk_lock_customers',
		'riict_servicedesk_mail_action',
		'riict_servicedesk_mail_category',
		'riict_servicedesk_mail_enabled',
		'riict_servicedesk_mail_encryption',
		'riict_servicedesk_mail_folder',
		'riict_servicedesk_mail_host',
		'riict_servicedesk_mail_interval',
		'riict_servicedesk_mail_log',
		'riict_servicedesk_mail_max_per_run',
		'riict_servicedesk_mail_move_folder',
		'riict_servicedesk_mail_novalidate',
		'riict_servicedesk_mail_password',
		'riict_servicedesk_mail_port',
		'riict_servicedesk_mail_strip_quotes',
		'riict_servicedesk_mail_unknown',
		'riict_servicedesk_mail_user',
		'riict_servicedesk_match_by_email',
		'riict_servicedesk_max_files',
		'riict_servicedesk_max_upload_size',
		'riict_servicedesk_migrated_40',
		'riict_servicedesk_migrated_41',
		'riict_servicedesk_notifications',
		'riict_servicedesk_notify_email',
		'riict_servicedesk_post_columns',
		'riict_servicedesk_post_metabox',
		'riict_servicedesk_problems_enabled',
		'riict_servicedesk_protect_rest',
		'riict_servicedesk_rate_limit',
		'riict_servicedesk_requests_enabled',
		'riict_servicedesk_sla_digest',
		'riict_servicedesk_sla_targets',
		'riict_servicedesk_use_builder',
		'riict_servicedesk_version',
	);

	foreach ( $options as $option ) {
		delete_option( $option );

		if ( is_multisite() ) {
			delete_site_option( $option );
		}
	}

	$roles_file = plugin_dir_path( __FILE__ ) . 'includes/class-roles.php';

	if ( file_exists( $roles_file ) ) {
		require_once $roles_file;

		if ( class_exists( 'RIICT_Servicedesk_Roles' ) ) {
			RIICT_Servicedesk_Roles::uninstall();
		}
	}

	wp_clear_scheduled_hook( 'riict_servicedesk_auto_archive_cron' );
	wp_clear_scheduled_hook( 'riict_servicedesk_mail_fetch_cron' );
	wp_clear_scheduled_hook( 'riict_servicedesk_sla_digest_cron' );
}

riict_servicedesk_uninstall_cleanup();
