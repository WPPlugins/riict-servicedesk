<?php
/**
 * Plugin Name:       RIICT Servicedesk
 * Description:       Service desk for WordPress with incidents, service requests and changes, workflows, approvals, a service catalogue, a change calendar, inbound mail, reporting and front-end administration.
 * Version:           4.2.9
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            RIICT
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       riict-servicedesk
 * Domain Path:       /languages
 *
 * Die Quelltexte sind englisch. Übersetzungen werden über
 * translate.wordpress.org bereitgestellt; die Vorlage liegt in
 * languages/riict-servicedesk.pot. Siehe docs/UEBERSETZUNG.de.md.
 *
 * Ein Aufruf von load_plugin_textdomain() ist nicht nötig: WordPress lädt das
 * Textdomain seit Version 4.6 selbständig beim ersten Übersetzungsaufruf –
 * sowohl aus dem Plugin-Ordner als auch aus wp-content/languages/plugins/.
 * Ein zu früher eigener Aufruf würde ab WordPress 6.7 nur eine Warnung
 * erzeugen.
 *
 * @package RIICT_Servicedesk
 */

// Sicherheit: Direkten Zugriff verhindern.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RIICT_SERVICEDESK_VERSION', '4.2.9' );
define( 'RIICT_SERVICEDESK_FILE', __FILE__ );
define( 'RIICT_SERVICEDESK_DIR', plugin_dir_path( __FILE__ ) );
define( 'RIICT_SERVICEDESK_URL', plugin_dir_url( __FILE__ ) );

/*
 * Präfix aller Optionsnamen in wp_options. Steht hier an einer Stelle, weil
 * es sonst gelesen und geschrieben auseinanderlaufen kann – und ein Plugin,
 * das unter einem Namen schreibt und unter einem anderen liest, verliert
 * stillschweigend jede Einstellung.
 */
define( 'RIICT_SERVICEDESK_OPTION_PREFIX', 'riict_servicedesk_' );

/**
 * Autoloader.
 *
 * RIICT_Servicedesk_Meta_Boxes -> includes/class-meta-boxes.php
 * RIICT_Servicedesk_Workflow   -> includes/class-workflow.php
 *
 * @param string $class Angeforderter Klassenname.
 */
function riict_servicedesk_autoloader( $class ) {
	$prefix = 'RIICT_Servicedesk_';

	if ( 0 !== strpos( $class, $prefix ) ) {
		return;
	}

	$name = strtolower( substr( $class, strlen( $prefix ) ) ); // "Meta_Boxes" -> "meta_boxes"
	$name = str_replace( '_', '-', $name );                    // "meta_boxes" -> "meta-boxes"
	$file = RIICT_SERVICEDESK_DIR . 'includes/class-' . $name . '.php';

	if ( file_exists( $file ) ) {
		require_once $file;
	}
}
spl_autoload_register( 'riict_servicedesk_autoloader' );

// Hilfsfunktionen sind auch ohne Klassen nötig (z. B. in Templates).
require_once RIICT_SERVICEDESK_DIR . 'includes/functions.php';

/**
 * Plugin initialisieren.
 */
function riict_servicedesk_init_plugin() {
	RIICT_Servicedesk_Servicedesk::instance();
}
add_action( 'plugins_loaded', 'riict_servicedesk_init_plugin' );

/**
 * Aktivierung: Taxonomien registrieren, Standard-Terms anlegen, Cron planen.
 */
function riict_servicedesk_activate_plugin() {
	require_once RIICT_SERVICEDESK_DIR . 'includes/class-taxonomies.php';
	RIICT_Servicedesk_Taxonomies::register();

	/*
	 * Zuerst einen Bestand aus Version 3.x übernehmen. Danach sehen die
	 * Standardeinträge, Rollen und Zeitpläne unten einen Datenbestand, der
	 * schon die neuen Namen trägt – sonst entstünde alles doppelt.
	 */
	if ( RIICT_Servicedesk_Migrate::is_pending() ) {
		RIICT_Servicedesk_Record_Types::register();
		RIICT_Servicedesk_Migrate::run();
	}

	RIICT_Servicedesk_Migrate::reconcile_option_prefix();

	RIICT_Servicedesk_Taxonomies::install_default_terms();

	require_once RIICT_SERVICEDESK_DIR . 'includes/class-attachments.php';
	RIICT_Servicedesk_Attachments::protect_directory();

	require_once RIICT_SERVICEDESK_DIR . 'includes/class-roles.php';
	RIICT_Servicedesk_Roles::install();

	require_once RIICT_SERVICEDESK_DIR . 'includes/class-record-types.php';
	RIICT_Servicedesk_Record_Types::register();
	RIICT_Servicedesk_Record_Types::install_terms();

	require_once RIICT_SERVICEDESK_DIR . 'includes/class-mail-inbox.php';
	RIICT_Servicedesk_Mail_Inbox::reschedule();

	if ( ! wp_next_scheduled( 'riict_servicedesk_auto_archive_cron' ) ) {
		wp_schedule_event( time(), 'daily', 'riict_servicedesk_auto_archive_cron' );
	}

	update_option( 'riict_servicedesk_version', RIICT_SERVICEDESK_VERSION );

	/*
	 * Merker für das Einrichtungssetup. Nur bei einer echten Neuinstallation:
	 * Wer von einer früheren Version kommt, hat seine Einrichtung schon und
	 * wird nicht auf einen Assistenten umgeleitet.
	 */
	if ( ! RIICT_Servicedesk_Setup::is_done() && ! RIICT_Servicedesk_Migrate::is_pending() ) {
		set_transient( 'riict_servicedesk_just_activated', 1, 60 );
	}

	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'riict_servicedesk_activate_plugin' );

/**
 * Deaktivierung: Cron entfernen, Daten behalten.
 */
function riict_servicedesk_deactivate_plugin() {
	wp_clear_scheduled_hook( 'riict_servicedesk_auto_archive_cron' );
	wp_clear_scheduled_hook( 'riict_servicedesk_mail_fetch_cron' );
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'riict_servicedesk_deactivate_plugin' );

/**
 * Cron: Auto-Archivierung.
 */
function riict_servicedesk_run_auto_archive() {
	if ( class_exists( 'RIICT_Servicedesk_Workflow' ) ) {
		RIICT_Servicedesk_Workflow::run_auto_archive();
	}
}
add_action( 'riict_servicedesk_auto_archive_cron', 'riict_servicedesk_run_auto_archive' );
