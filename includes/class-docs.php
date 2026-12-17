<?php
/**
 * Shortcode-Referenz.
 *
 * Eine einzige Quelle für die Beschreibung aller Shortcodes – verwendet von
 * der Backend-Seite "Shortcodes & Seiten" und von der Frontend-Verwaltung.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Docs {

	public function __construct() {
		add_action( 'admin_post_riict_servicedesk_export_docs', array( __CLASS__, 'export' ) );
	}

	/**
	 * Lädt die Referenz als Markdown herunter – zum Weitergeben an Kunden.
	 */
	public static function export() {
		if ( ! current_user_can( 'riict_servicedesk_view_tickets' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'riict-servicedesk' ) );
		}

		check_admin_referer( 'riict_servicedesk_export_docs' );

		$markdown = self::to_markdown();
		$filename = sanitize_file_name( sanitize_title( riict_servicedesk_brand_name() ) . '-shortcodes.md' );

		nocache_headers();
		header( 'Content-Type: text/markdown; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Content-Length: ' . strlen( $markdown ) );

		echo $markdown; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Reiner Text zum Download.
		exit;
	}

	/**
	 * Vollständige Beschreibung aller Shortcodes.
	 *
	 * @return array
	 */
	public static function shortcodes() {
		$docs = array(

			'riict_servicedesk_ticket_form' => array(
				'title'    => __( 'Submit a record', 'riict-servicedesk' ),
				'summary'  => __( 'A form for reporting an incident, raising a request or submitting a change. Shows a record type selector as long as more than one type is available.', 'riict-servicedesk' ),
				'audience' => __( 'Every logged-in user; guests only while guest tickets are allowed', 'riict-servicedesk' ),
				'page'     => __( 'A page of its own, linked in the main menu', 'riict-servicedesk' ),
				'atts'     => array(
					'type' => array(
						'values'  => 'incident | request | change',
						'default' => __( 'empty (the selector is shown)', 'riict-servicedesk' ),
						'desc'    => __( 'Pins the form to one record type and hides the selector. Useful for separate pages.', 'riict-servicedesk' ),
					),
				),
				'examples' => array(
					'[riict_servicedesk_ticket_form]'                 => __( 'A form with a record type selector', 'riict-servicedesk' ),
					'[riict_servicedesk_ticket_form type="incident"]' => __( 'Incident reports only – for the public support page', 'riict-servicedesk' ),
					'[riict_servicedesk_ticket_form type="change"]'   => __( 'Changes only, including risk and window', 'riict-servicedesk' ),
				),
				'notes'    => array(
					__( 'Changes only appear in the selector for users holding the riict_servicedesk_create_changes capability.', 'riict-servicedesk' ),
					__( 'Picking "Change" brings change type, risk, impact, window as well as implementation and rollback plan right into the form.', 'riict-servicedesk' ),
					__( 'For service requests the service catalogue is the better route, because it offers guided forms with fields of their own.', 'riict-servicedesk' ),
				),
			),

			'riict_servicedesk_ticket_list' => array(
				'title'    => __( 'Record list', 'riict-servicedesk' ),
				'summary'  => __( 'A table of the records with reference, type, title, status, priority, date and actions. The row is clickable, "Edit" jumps straight into the quick edit.', 'riict-servicedesk' ),
				'audience' => __( 'Logged-in users; non-agents only see their own records and the ones assigned to them', 'riict-servicedesk' ),
				'page'     => __( 'A page of its own, usually "My records"', 'riict-servicedesk' ),
				'atts'     => array(
					'posts_per_page' => array(
						'values'  => __( 'A number from 1 to 100', 'riict-servicedesk' ),
						'default' => '10',
						'desc'    => __( 'Entries per page.', 'riict-servicedesk' ),
					),
					'type'           => array(
						'values'  => 'incident | request | change',
						'default' => __( 'empty (all)', 'riict-servicedesk' ),
						'desc'    => __( 'Several may be given, separated by commas. Once set, the type filter disappears from the list.', 'riict-servicedesk' ),
					),
					'status'         => array(
						'values'  => __( 'Status slugs, separated by commas', 'riict-servicedesk' ),
						'default' => __( 'empty (all)', 'riict-servicedesk' ),
						'desc'    => __( 'A fixed selection of statuses, overriding the visitor\'s filter.', 'riict-servicedesk' ),
					),
					'priority'       => array(
						'values'  => __( 'Priority slug', 'riict-servicedesk' ),
						'default' => __( 'empty (all)', 'riict-servicedesk' ),
						'desc'    => __( 'A fixed selection of priorities.', 'riict-servicedesk' ),
					),
					'scope'          => array(
						'values'  => 'auto | own | all',
						'default' => 'auto',
						'desc'    => __( 'auto: agents see everything, everyone else only their own. own: only their own, agents included. all: everything the settings permit.', 'riict-servicedesk' ),
					),
					'show_filters'   => array(
						'values'  => 'true | false',
						'default' => 'false',
						'desc'    => __( 'Shows filters for type, status and priority.', 'riict-servicedesk' ),
					),
					'detail_page_id' => array(
						'values'  => __( 'Page ID', 'riict-servicedesk' ),
						'default' => '0',
						'desc'    => __( 'Links to a page holding [riict_servicedesk_ticket_single] instead of the record\'s permalink.', 'riict-servicedesk' ),
					),
				),
				'examples' => array(
					'[riict_servicedesk_ticket_list show_filters="true"]'                => __( 'Full list with filters', 'riict-servicedesk' ),
					'[riict_servicedesk_ticket_list status="neu,in-bearbeitung,warten"]' => __( 'Open records only', 'riict-servicedesk' ),
					'[riict_servicedesk_ticket_list type="change" show_filters="true"]'  => __( 'Change overview', 'riict-servicedesk' ),
					'[riict_servicedesk_ticket_list scope="own" posts_per_page="25"]'    => __( 'Own records only, 25 per page', 'riict-servicedesk' ),
				),
				'notes'    => array(
					__( '"Edit" only appears while the record is open and the user is allowed to edit it.', 'riict-servicedesk' ),
				),
			),

			'riict_servicedesk_ticket_single' => array(
				'title'    => __( 'Record detail', 'riict-servicedesk' ),
				'summary'  => __( 'The full view of a record: description, catalogue fields, change data, approval, status transitions, quick edit, attachments and conversation.', 'riict-servicedesk' ),
				'audience' => __( 'Reporter, assignee, agents and guests holding an access link', 'riict-servicedesk' ),
				'page'     => __( 'Rarely needed – see the note below', 'riict-servicedesk' ),
				'atts'     => array(
					'id' => array(
						'values'  => __( 'Record ID', 'riict-servicedesk' ),
						'default' => __( 'current post or ?riict_servicedesk_ticket_id=', 'riict-servicedesk' ),
						'desc'    => __( 'Shows one fixed record.', 'riict-servicedesk' ),
					),
				),
				'examples' => array(
					'[riict_servicedesk_ticket_single]'       => __( 'The record from the URL or the current post', 'riict-servicedesk' ),
					'[riict_servicedesk_ticket_single id="42"]' => __( 'Record 42, fixed', 'riict-servicedesk' ),
				),
				'notes'    => array(
					__( 'When somebody allowed to see a record opens its normal URL, the plugin shows this view by itself. You only need a detail page of your own if the list should not link to the permalinks.', 'riict-servicedesk' ),
					__( 'Visitors without permission are sent to the login page or get a 403 – even when they open the URL directly.', 'riict-servicedesk' ),
				),
			),

			'riict_servicedesk_catalog' => array(
				'title'    => __( 'Service catalogue', 'riict-servicedesk' ),
				'summary'  => __( 'A tile overview of the catalogue items, grouped. A click opens the item\'s guided form with its own fields.', 'riict-servicedesk' ),
				'audience' => __( 'Logged-in users holding the riict_servicedesk_create_tickets capability', 'riict-servicedesk' ),
				'page'     => __( 'A page of its own, linked in the main menu', 'riict-servicedesk' ),
				'atts'     => array(
					'columns' => array(
						'values'  => '1 | 2 | 3 | 4',
						'default' => '3',
						'desc'    => __( 'Columns of the tile overview.', 'riict-servicedesk' ),
					),
					'group'   => array(
						'values'  => __( 'Group name', 'riict-servicedesk' ),
						'default' => __( 'empty (all)', 'riict-servicedesk' ),
						'desc'    => __( 'Shows a single group – useful for an entry page per subject area.', 'riict-servicedesk' ),
					),
				),
				'examples' => array(
					'[riict_servicedesk_catalog]'                      => __( 'The full catalogue, three columns', 'riict-servicedesk' ),
					'[riict_servicedesk_catalog columns="2"]'           => __( 'Two columns, for narrow layouts', 'riict-servicedesk' ),
					'[riict_servicedesk_catalog group="Arbeitsplatz"]'  => __( 'Only the "Workplace" group', 'riict-servicedesk' ),
				),
				'notes'    => array(
					__( 'Only appears while service requests are enabled in the settings.', 'riict-servicedesk' ),
					__( 'You maintain the items under Service catalogue in the administration.', 'riict-servicedesk' ),
				),
			),

			'riict_servicedesk_change_form' => array(
				'title'    => __( 'Submit a change', 'riict-servicedesk' ),
				'summary'  => __( 'A detailed change form with change type, risk, impact, window, affected systems as well as implementation, test and rollback plan.', 'riict-servicedesk' ),
				'audience' => __( 'Users holding the riict_servicedesk_create_changes capability (agent and above)', 'riict-servicedesk' ),
				'page'     => __( 'An internal page, not in the public menu', 'riict-servicedesk' ),
				'atts'     => array(),
				'examples' => array(
					'[riict_servicedesk_change_form]' => __( 'The full change form', 'riict-servicedesk' ),
				),
				'notes'    => array(
					__( 'Only appears while change management is enabled.', 'riict-servicedesk' ),
					__( 'The record starts in status "Draft" and then passes through assessment and approval.', 'riict-servicedesk' ),
					__( 'A shorter route is [riict_servicedesk_ticket_form type="change"] – it leaves out the test plan and the downtime.', 'riict-servicedesk' ),
				),
			),

			'riict_servicedesk_change_calendar' => array(
				'title'    => __( 'Change calendar', 'riict-servicedesk' ),
				'summary'  => __( 'A monthly grid of the planned windows, coloured by assessment, with freeze days hatched. Below it a list of every change that month.', 'riict-servicedesk' ),
				'audience' => __( 'Logged-in users', 'riict-servicedesk' ),
				'page'     => __( 'An internal page', 'riict-servicedesk' ),
				'atts'     => array(
					'month' => array(
						'values'  => 'JJJJ-MM',
						'default' => __( 'current month', 'riict-servicedesk' ),
						'desc'    => __( 'The month to start on. Paging always works, this only sets the first view.', 'riict-servicedesk' ),
					),
				),
				'examples' => array(
					'[riict_servicedesk_change_calendar]'              => __( 'The current month', 'riict-servicedesk' ),
					'[riict_servicedesk_change_calendar month="2026-12"]' => __( 'Starting on December 2026', 'riict-servicedesk' ),
				),
				'notes'    => array(
					__( 'Only appears while change management is enabled.', 'riict-servicedesk' ),
					__( 'The same view is available in the back end under Change calendar.', 'riict-servicedesk' ),
				),
			),

			'riict_servicedesk_approvals' => array(
				'title'    => __( 'My approvals', 'riict-servicedesk' ),
				'summary'  => __( 'A list of the records waiting for a decision by the logged-in user. From there "Review" leads to the record and its approval box.', 'riict-servicedesk' ),
				'audience' => __( 'The approvers on file; managers see every open approval', 'riict-servicedesk' ),
				'page'     => __( 'An internal page', 'riict-servicedesk' ),
				'atts'     => array(),
				'examples' => array(
					'[riict_servicedesk_approvals]' => __( 'Open approvals', 'riict-servicedesk' ),
				),
				'notes'    => array(
					__( 'Approving and rejecting happens on the record itself, not in this list – a rejection needs a reason.', 'riict-servicedesk' ),
					__( 'The same list is available in the back end under Approvals.', 'riict-servicedesk' ),
				),
			),

			'riict_servicedesk_admin' => array(
				'title'    => __( 'Administration in the front end', 'riict-servicedesk' ),
				'summary'  => __( 'The full configuration without access to wp-admin: every setting, statuses and categories, the service catalogue, approvers, freeze periods, user roles and a diagnosis.', 'riict-servicedesk' ),
				'audience' => __( 'Users holding the riict_servicedesk_manage_settings capability (Servicedesk manager role)', 'riict-servicedesk' ),
				'page'     => __( 'An internal page, deliberately not linked in the menu', 'riict-servicedesk' ),
				'atts'     => array(),
				'examples' => array(
					'[riict_servicedesk_admin]' => __( 'Administration page', 'riict-servicedesk' ),
				),
				'notes'    => array(
					__( 'The back end and the front end write to the same settings – they cannot drift apart.', 'riict-servicedesk' ),
					__( 'The page checks the permission itself, but a link to it only confuses customers.', 'riict-servicedesk' ),
				),
			),

			'riict_servicedesk_docs' => array(
				'title'    => __( 'Documentation pages', 'riict-servicedesk' ),
				'summary'  => __( 'Renders a guide directly from the Markdown files shipped with the plugin. Updating the plugin updates every page that uses this shortcode – no copying of text needed.', 'riict-servicedesk' ),
				'audience' => __( 'Everyone by default; restrict with access="login", "agent" or "manage"', 'riict-servicedesk' ),
				'page'     => __( 'An internal help page, not part of the service desk setup', 'riict-servicedesk' ),
				'atts'     => array(
					'doc'    => array(
						'values'  => 'quickstart | anwender | bedienung | konfiguration | installation | shortcodes | uebersetzung | wordpress | beschreibung | all',
						'default' => 'quickstart',
						'desc'    => __( 'Which guide to show. "all" prints every guide in one page.', 'riict-servicedesk' ),
					),
					'access' => array(
						'values'  => 'all | login | agent | manage',
						'default' => 'all',
						'desc'    => __( 'Optional restriction: logged-in users, agents or managers only.', 'riict-servicedesk' ),
					),
					'class'  => array(
						'values'  => __( 'CSS class', 'riict-servicedesk' ),
						'default' => __( 'empty', 'riict-servicedesk' ),
						'desc'    => __( 'Additional class on the wrapper, for theme-specific styling.', 'riict-servicedesk' ),
					),
				),
				'examples' => array(
					'[riict_servicedesk_docs doc="quickstart"]'          => __( 'The 15-minute quick start', 'riict-servicedesk' ),
					'[riict_servicedesk_docs doc="konfiguration" access="manage"]' => __( 'Configuration manual for managers only', 'riict-servicedesk' ),
					'[riict_servicedesk_docs doc="all" class="my-help"]' => __( 'Every guide on one page', 'riict-servicedesk' ),
				),
				'notes'    => array(
					__( 'Short forms exist as well: [riict_servicedesk_quickstart], [riict_servicedesk_bedienung], [riict_servicedesk_konfiguration], [riict_servicedesk_installation], [riict_servicedesk_shortcodes_doc], [riict_servicedesk_uebersetzung], [riict_servicedesk_wordpress_beschreibung], [riict_servicedesk_beschreibung] and [riict_servicedesk_anwender].', 'riict-servicedesk' ),
					__( 'The text is German. It is read from the plugin folder at every page view, so a plugin update is enough to refresh it.', 'riict-servicedesk' ),
					__( 'Nothing is written to the database and no HTML editor is needed. The page only holds the shortcode.', 'riict-servicedesk' ),
				),
			),
		);

		/**
		 * Shortcode-Dokumentation filtern.
		 *
		 * @param array $docs Beschreibungen.
		 */
		return apply_filters( 'riict_servicedesk_shortcode_docs', $docs );
	}

	/**
	 * Empfohlener Seitenaufbau.
	 *
	 * @return array<int, array{title:string,shortcode:string,menu:string,note:string}>
	 */
	public static function recommended_pages() {
		return array(
			array(
				'title'     => __( 'Report an incident', 'riict-servicedesk' ),
				'shortcode' => '[riict_servicedesk_ticket_form type="incident"]',
				'menu'      => __( 'Public', 'riict-servicedesk' ),
				'note'      => __( 'The quickest route for a user who has a problem.', 'riict-servicedesk' ),
			),
			array(
				'title'     => __( 'Service catalogue', 'riict-servicedesk' ),
				'shortcode' => '[riict_servicedesk_catalog]',
				'menu'      => __( 'Public', 'riict-servicedesk' ),
				'note'      => __( 'For everything that is requested rather than reported.', 'riict-servicedesk' ),
			),
			array(
				'title'     => __( 'My records', 'riict-servicedesk' ),
				'shortcode' => '[riict_servicedesk_ticket_list show_filters="true"]',
				'menu'      => __( 'Public', 'riict-servicedesk' ),
				'note'      => __( 'Everybody only sees what concerns them.', 'riict-servicedesk' ),
			),
			array(
				'title'     => __( 'My approvals', 'riict-servicedesk' ),
				'shortcode' => '[riict_servicedesk_approvals]',
				'menu'      => __( 'Approvers only', 'riict-servicedesk' ),
				'note'      => __( 'Empty while nothing is pending – it can stay linked.', 'riict-servicedesk' ),
			),
			array(
				'title'     => __( 'Submit a change', 'riict-servicedesk' ),
				'shortcode' => '[riict_servicedesk_change_form]',
				'menu'      => __( 'Internal', 'riict-servicedesk' ),
				'note'      => __( 'For the IT team only.', 'riict-servicedesk' ),
			),
			array(
				'title'     => __( 'Change calendar', 'riict-servicedesk' ),
				'shortcode' => '[riict_servicedesk_change_calendar]',
				'menu'      => __( 'Internal', 'riict-servicedesk' ),
				'note'      => __( 'Shows overlaps and freeze periods at a glance.', 'riict-servicedesk' ),
			),
			array(
				'title'     => __( 'Servicedesk administration', 'riict-servicedesk' ),
				'shortcode' => '[riict_servicedesk_admin]',
				'menu'      => __( 'Do not link', 'riict-servicedesk' ),
				'note'      => __( 'Give the URL to the customer administrators directly.', 'riict-servicedesk' ),
			),
		);
	}

	/* =========================================================
	   AUSGABE
	   ========================================================= */

	/**
	 * Backend-Seite "Shortcodes & Seiten".
	 */
	/**
	 * Die Laschen der Dokumentationsseite.
	 *
	 * @return array<string, string> Schlüssel => Titel.
	 */
	public static function tabs() {
		$tabs = array(
			'start'      => __( 'Getting started', 'riict-servicedesk' ),
			'shortcodes' => __( 'Shortcodes', 'riict-servicedesk' ),
			'statuses'   => __( 'Statuses & workflow', 'riict-servicedesk' ),
			'roles'      => __( 'Roles & permissions', 'riict-servicedesk' ),
			'due'        => __( 'Due dates & reporting', 'riict-servicedesk' ),
		);

		if ( '1' === (string) riict_servicedesk_get_option( 'problems_enabled' ) ) {
			$tabs['problems'] = __( 'Problems', 'riict-servicedesk' );
		}

		$tabs['interface'] = __( 'Monitoring interface', 'riict-servicedesk' );
		$tabs['diagnosis'] = __( 'Diagnosis', 'riict-servicedesk' );

		/**
		 * Die Laschen der Dokumentation im Backend.
		 *
		 * @param array<string, string> $tabs Schlüssel => Titel.
		 */
		return apply_filters( 'riict_servicedesk_doc_tabs', $tabs );
	}

	/**
	 * Die Dokumentationsseite im Backend.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'riict_servicedesk_view_tickets' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'riict-servicedesk' ) );
		}

		$tabs    = self::tabs();
		$first   = key( $tabs );
		$created = isset( $_GET['riict_servicedesk_pages_created'] ) ? absint( $_GET['riict_servicedesk_pages_created'] ) : -1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap riict-servicedesk-admin riict-servicedesk-docs">
			<h1><?php esc_html_e( 'Documentation', 'riict-servicedesk' ); ?></h1>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="riict-servicedesk-docs-export">
				<?php wp_nonce_field( 'riict_servicedesk_export_docs' ); ?>
				<input type="hidden" name="action" value="riict_servicedesk_export_docs">
				<button type="submit" class="button">
					<span class="dashicons dashicons-download"></span>
					<?php esc_html_e( 'Download the reference as Markdown', 'riict-servicedesk' ); ?>
				</button>
				<span class="description">
					<?php esc_html_e( 'To hand to customers or to file in your own documentation.', 'riict-servicedesk' ); ?>
				</span>
			</form>

			<nav class="nav-tab-wrapper riict-servicedesk-doc-tabs">
				<?php foreach ( $tabs as $sd_key => $sd_label ) : ?>
					<a href="#<?php echo esc_attr( $sd_key ); ?>"
					   class="nav-tab<?php echo $sd_key === $first ? ' nav-tab-active' : ''; ?>"
					   data-riict-servicedesk-tab="<?php echo esc_attr( $sd_key ); ?>">
						<?php echo esc_html( $sd_label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<?php foreach ( $tabs as $sd_key => $sd_label ) : ?>
				<div class="riict-servicedesk-tab-content"
				     id="riict-servicedesk-tab-<?php echo esc_attr( $sd_key ); ?>"
				     style="<?php echo $sd_key === $first ? '' : 'display:none;'; ?>">
					<?php self::render_tab( $sd_key, $created ); ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Der Inhalt einer Lasche.
	 *
	 * @param string $tab     Schlüssel.
	 * @param int    $created Zahl neu angelegter Seiten, -1 wenn nichts geschah.
	 */
	public static function render_tab( $tab, $created = -1 ) {
		switch ( $tab ) {
			case 'start':
				self::render_start( $created );
				break;

			case 'shortcodes':
				self::render_reference();
				break;

			case 'statuses':
				self::render_status_reference();
				break;

			case 'roles':
				RIICT_Servicedesk_Settings::render_role_docs();
				break;

			case 'due':
				self::render_due_and_reports();
				break;

			case 'problems':
				self::render_problems();
				break;

			case 'interface':
				self::render_interface();
				break;

			case 'diagnosis':
				self::render_diagnosis();
				break;

			default:
				/**
				 * Inhalt einer über den Filter ergänzten Lasche.
				 *
				 * @param string $tab Schlüssel.
				 */
				do_action( 'riict_servicedesk_doc_tab', $tab );
		}
	}

	/* =========================================================
	   ERSTE SCHRITTE
	   ========================================================= */

	/**
	 * Die Seiten des Plugins: welche es gibt, welche fehlen.
	 *
	 * @param int $created Zahl neu angelegter Seiten, -1 wenn nichts geschah.
	 */
	private static function render_start( $created = -1 ) {
		$pages   = RIICT_Servicedesk_Pages::status();
		$missing = RIICT_Servicedesk_Pages::missing();
		?>
		<h2><?php esc_html_e( 'The pages of this service desk', 'riict-servicedesk' ); ?></h2>

		<p class="description" style="max-width:860px;">
			<?php esc_html_e( 'The plugin shows itself through shortcodes and therefore needs one page per view. It needs no templates of its own and adopts the look of your theme.', 'riict-servicedesk' ); ?>
		</p>

		<?php if ( $created > 0 ) : ?>
			<div class="notice notice-success inline">
				<p>
					<?php
					printf(
						esc_html(
							/* translators: %d: number of pages */
							_n( '%d page created.', '%d pages created.', $created, 'riict-servicedesk' )
						),
						(int) $created
					);
					?>
				</p>
			</div>
		<?php endif; ?>

		<table class="widefat striped riict-servicedesk-docs-table">
			<thead>
				<tr>
					<th style="width:20%;"><?php esc_html_e( 'Page', 'riict-servicedesk' ); ?></th>
					<th style="width:28%;"><?php esc_html_e( 'Content', 'riict-servicedesk' ); ?></th>
					<th style="width:12%;"><?php esc_html_e( 'For whom', 'riict-servicedesk' ); ?></th>
					<th style="width:14%;"><?php esc_html_e( 'Status', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Note', 'riict-servicedesk' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $pages as $sd_page ) : ?>
					<tr<?php echo $sd_page['relevant'] ? '' : ' class="riict-servicedesk-row-off"'; ?>>
						<td><strong><?php echo esc_html( $sd_page['title'] ); ?></strong></td>
						<td><code><?php echo esc_html( $sd_page['shortcode'] ); ?></code></td>
						<td><?php echo esc_html( $sd_page['audience'] ); ?></td>
						<td>
							<?php if ( $sd_page['exists'] ) : ?>
								<a href="<?php echo esc_url( $sd_page['url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View', 'riict-servicedesk' ); ?></a>
								<?php if ( $sd_page['edit_url'] ) : ?>
									· <a href="<?php echo esc_url( $sd_page['edit_url'] ); ?>"><?php esc_html_e( 'Edit', 'riict-servicedesk' ); ?></a>
								<?php endif; ?>
							<?php elseif ( ! $sd_page['relevant'] ) : ?>
								<span class="riict-servicedesk-muted"><?php esc_html_e( 'switched off', 'riict-servicedesk' ); ?></span>
							<?php else : ?>
								<span class="riict-servicedesk-setup-warn"><?php esc_html_e( 'missing', 'riict-servicedesk' ); ?></span>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $sd_page['note'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<?php if ( $missing ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:15px;">
				<?php wp_nonce_field( 'riict_servicedesk_create_pages' ); ?>
				<input type="hidden" name="action" value="riict_servicedesk_create_pages">
				<button type="submit" class="button button-primary">
					<?php
					printf(
						esc_html(
							/* translators: %d: number of pages */
							_n( 'Create the %d missing page', 'Create the %d missing pages', count( $missing ), 'riict-servicedesk' )
						),
						count( $missing )
					);
					?>
				</button>
				<span class="description"><?php esc_html_e( 'Published right away, with the shortcode as their content. Nothing existing is touched.', 'riict-servicedesk' ); ?></span>
			</form>
		<?php else : ?>
			<p class="riict-servicedesk-setup-ok" style="margin-top:15px;">
				<span class="dashicons dashicons-yes-alt"></span>
				<?php esc_html_e( 'Every page that the current settings call for exists.', 'riict-servicedesk' ); ?>
			</p>
		<?php endif; ?>

		<p class="description" style="margin-top:15px;max-width:860px;">
			<?php
			printf(
				/* translators: %s: the plugin display name */
				esc_html__( 'These pages are marked in the page list of WordPress and can be filtered there with the "%s" link above the list.', 'riict-servicedesk' ),
				esc_html( riict_servicedesk_brand_name() )
			);
			?>
			<a href="<?php echo esc_url( add_query_arg( array( 'post_type' => 'page', 'riict_servicedesk_only' => '1' ), admin_url( 'edit.php' ) ) ); ?>">
				<?php esc_html_e( 'Show them', 'riict-servicedesk' ); ?>
			</a>
		</p>

		<h2 style="margin-top:30px;"><?php esc_html_e( 'Not linked anywhere yet', 'riict-servicedesk' ); ?></h2>

		<p class="description" style="max-width:860px;">
			<?php esc_html_e( 'A page that exists is not yet a page anybody finds. Put the public ones into your menu — and leave the administration page out of it, deliberately: it checks the permission itself, but a link to it only confuses customers. Hand that address to the customer administrators directly.', 'riict-servicedesk' ); ?>
		</p>

		<p>
			<a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>" class="button"><?php esc_html_e( 'Menus', 'riict-servicedesk' ); ?></a>
			<a href="<?php echo esc_url( RIICT_Servicedesk_Setup::url( 1 ) ); ?>" class="button"><?php esc_html_e( 'Open the setup again', 'riict-servicedesk' ); ?></a>
		</p>
		<?php
	}

	/* =========================================================
	   WEITERE LASCHEN
	   ========================================================= */

	/**
	 * Fälligkeiten und Auswertung.
	 */
	private static function render_due_and_reports() {
		$targets = RIICT_Servicedesk_Sla::targets();
		?>
		<h2><?php esc_html_e( 'Due dates', 'riict-servicedesk' ); ?></h2>

		<p class="description" style="max-width:860px;">
			<?php esc_html_e( 'A resolution target in hours per priority. Out of it and the time a record arrived comes its due date, set automatically and pulled along when the priority changes. A date entered by hand is left alone. 0 means no target — the record then never counts as overdue.', 'riict-servicedesk' ); ?>
		</p>

		<table class="widefat striped" style="max-width:520px;">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Priority', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Target', 'riict-servicedesk' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( RIICT_Servicedesk_Taxonomies::term_options( 'riict_servicedesk_priority' ) as $sd_slug => $sd_label ) : ?>
					<tr>
						<td><?php echo esc_html( $sd_label ); ?></td>
						<td>
							<?php if ( empty( $targets[ $sd_slug ] ) ) : ?>
								<span class="riict-servicedesk-muted"><?php esc_html_e( 'no target', 'riict-servicedesk' ); ?></span>
							<?php else : ?>
								<?php
								printf(
									esc_html(
										/* translators: %d: number of hours */
										_n( '%d hour', '%d hours', (int) $targets[ $sd_slug ], 'riict-servicedesk' )
									),
									(int) $targets[ $sd_slug ]
								);
								?>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<div class="notice notice-info inline" style="max-width:860px;margin-top:18px;">
			<p>
				<strong><?php esc_html_e( 'Plain calendar time.', 'riict-servicedesk' ); ?></strong>
				<?php esc_html_e( 'No business hours, no holidays, no pause while waiting for the customer. That is a deliberate choice: a small team gets more out of a number everybody understands than out of a model nobody maintains. Whoever needs more hooks into the filter riict_servicedesk_sla_due and does the arithmetic there.', 'riict-servicedesk' ); ?>
			</p>
		</div>

		<h2 style="margin-top:30px;"><?php esc_html_e( 'Reporting', 'riict-servicedesk' ); ?></h2>

		<p class="description" style="max-width:860px;">
			<?php esc_html_e( 'Intake, resolutions and the backlog that follows from the two; how many records are open and how many are past their due date; the distribution by record type, status, category and priority; and the time to resolution as a median and a mean.', 'riict-servicedesk' ); ?>
		</p>

		<p class="description" style="max-width:860px;">
			<?php esc_html_e( 'The median comes first on purpose: a single record left lying for months pulls the mean far away from everyday experience. Below the figures sits the CSV export — one row per record, semicolon separated, with a byte order mark so Excel reads the accents correctly.', 'riict-servicedesk' ); ?>
		</p>

		<p>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=riict-servicedesk-reports' ) ); ?>" class="button"><?php esc_html_e( 'Open the reporting', 'riict-servicedesk' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=riict-servicedesk-settings#sla' ) ); ?>" class="button"><?php esc_html_e( 'Set the targets', 'riict-servicedesk' ); ?></a>
		</p>
		<?php
	}

	/**
	 * Problemverwaltung.
	 */
	private static function render_problems() {
		?>
		<h2><?php esc_html_e( 'Collecting incidents under one cause', 'riict-servicedesk' ); ?></h2>

		<p class="description" style="max-width:860px;">
			<?php esc_html_e( 'When one outage produces fourteen calls, fourteen unconnected incidents are fourteen times the work. A problem collects them: it carries the root cause, the workaround and the change that fixes it, and it closes them together.', 'riict-servicedesk' ); ?>
		</p>

		<h3><?php esc_html_e( 'How it goes', 'riict-servicedesk' ); ?></h3>

		<ol class="riict-servicedesk-doc-steps">
			<li><?php esc_html_e( 'Create a problem — only agents can. Give it the cause as far as you know it.', 'riict-servicedesk' ); ?></li>
			<li><?php esc_html_e( 'On each incident, pick that problem under "Belongs to". The problem then lists them all.', 'riict-servicedesk' ); ?></li>
			<li><?php esc_html_e( 'Write the workaround and move the problem to "Known error". That is the moment the workaround becomes visible to the reporters — before it, only the team sees it.', 'riict-servicedesk' ); ?></li>
			<li><?php esc_html_e( 'Once the cause is gone, use "Resolve linked records" on the problem. It asks for a text that goes to every reporter as a reply, then resolves them all.', 'riict-servicedesk' ); ?></li>
		</ol>

		<div class="notice notice-info inline" style="max-width:860px;">
			<p>
				<?php esc_html_e( 'Records whose workflow does not allow the step are skipped and stay as they are — a record somebody already closed is not reopened to close it again. A problem cannot be linked to another problem: a chain nobody can follow would be worse than no link at all.', 'riict-servicedesk' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Die Schnittstelle für Überwachungssysteme.
	 */
	private static function render_interface() {
		$enabled = '1' === (string) riict_servicedesk_get_option( 'api_enabled' );
		$keys    = count( RIICT_Servicedesk_Api::keys() );
		$base    = rest_url( RIICT_Servicedesk_Api::NAMESPACE_V1 );
		?>
		<h2><?php esc_html_e( 'Interface for monitoring systems', 'riict-servicedesk' ); ?></h2>

		<p class="description" style="max-width:860px;">
			<?php esc_html_e( 'Zabbix, Checkmk, Nagios and the like open an incident themselves, append follow-up messages to the same record and resolve it when the condition clears.', 'riict-servicedesk' ); ?>
		</p>

		<p>
			<?php if ( $enabled && $keys ) : ?>
				<span class="riict-servicedesk-setup-ok">
					<span class="dashicons dashicons-yes-alt"></span>
					<?php
					printf(
						esc_html(
							/* translators: %d: number of keys */
							_n( 'Switched on, %d key.', 'Switched on, %d keys.', $keys, 'riict-servicedesk' )
						),
						(int) $keys
					);
					?>
				</span>
			<?php elseif ( $enabled ) : ?>
				<span class="riict-servicedesk-setup-warn"><?php esc_html_e( 'Switched on, but no key exists — nothing gets through.', 'riict-servicedesk' ); ?></span>
			<?php else : ?>
				<span class="riict-servicedesk-muted"><?php esc_html_e( 'Switched off.', 'riict-servicedesk' ); ?></span>
			<?php endif; ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=riict-servicedesk-settings#api' ) ); ?>" class="button button-small"><?php esc_html_e( 'Settings', 'riict-servicedesk' ); ?></a>
		</p>

		<h3><?php esc_html_e( 'Endpoints', 'riict-servicedesk' ); ?></h3>

		<table class="widefat striped" style="max-width:900px;">
			<tbody>
				<tr><td><code>GET</code></td><td><code><?php echo esc_html( $base ); ?>/ping</code></td><td><?php esc_html_e( 'Check a key', 'riict-servicedesk' ); ?></td></tr>
				<tr><td><code>POST</code></td><td><code><?php echo esc_html( $base ); ?>/incidents</code></td><td><?php esc_html_e( 'Open an incident', 'riict-servicedesk' ); ?></td></tr>
				<tr><td><code>GET</code></td><td><code><?php echo esc_html( $base ); ?>/incidents</code></td><td><?php esc_html_e( 'List the open incidents', 'riict-servicedesk' ); ?></td></tr>
				<tr><td><code>POST</code></td><td><code><?php echo esc_html( $base ); ?>/incidents/reply</code></td><td><?php esc_html_e( 'Append a follow-up', 'riict-servicedesk' ); ?></td></tr>
				<tr><td><code>POST</code></td><td><code><?php echo esc_html( $base ); ?>/incidents/resolve</code></td><td><?php esc_html_e( 'Report the condition cleared', 'riict-servicedesk' ); ?></td></tr>
			</tbody>
		</table>

		<p class="description" style="max-width:900px;">
			<?php
			printf(
				/* translators: %s: the name of an HTTP header */
				esc_html__( 'The key travels in the %s header. Fields when opening: title (required), description, external_id, host, priority, category, reporter.', 'riict-servicedesk' ),
				'<code>' . esc_html( RIICT_Servicedesk_Api::HEADER ) . '</code>'
			);
			?>
		</p>

		<h3><?php esc_html_e( 'external_id — the one field that matters most', 'riict-servicedesk' ); ?></h3>

		<p class="description" style="max-width:860px;">
			<?php esc_html_e( 'Send the event id of the monitoring system as external_id. Arrives the same id again while the record is still open, the plugin appends an internal note instead of creating a second record. A service that flaps every minute then produces one record, not four hundred. reply and resolve find the record by external_id too, so the monitoring system never has to remember a record number.', 'riict-servicedesk' ); ?>
		</p>

		<h3><?php esc_html_e( 'Try it', 'riict-servicedesk' ); ?></h3>

		<pre class="riict-servicedesk-doc-code">curl -H "<?php echo esc_html( RIICT_Servicedesk_Api::HEADER ); ?>: YOUR_KEY" \
     <?php echo esc_html( $base ); ?>/ping</pre>

		<p class="description" style="max-width:860px;">
			<?php esc_html_e( 'The full description, including a Zabbix webhook you can paste in, is in docs/SHORTCODES.md next to the plugin.', 'riict-servicedesk' ); ?>
		</p>

		<div class="notice notice-info inline" style="max-width:860px;">
			<p>
				<?php esc_html_e( 'The interface only ever creates incidents — no requests, no changes. It changes no settings, reads no user data and hands out no internal notes. A stolen key can open and close records, and that is all it can do.', 'riict-servicedesk' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Die Diagnose — dieselben Prüfungen wie im Frontend.
	 */
	private static function render_diagnosis() {
		?>
		<h2><?php esc_html_e( 'Diagnosis', 'riict-servicedesk' ); ?></h2>

		<p class="description" style="max-width:860px;">
			<?php esc_html_e( 'The things that fail quietly: a cron that never runs, an attachment directory anybody can read, a sender address nobody can reply to.', 'riict-servicedesk' ); ?>
		</p>

		<ul class="riict-servicedesk-diagnostics">
			<?php foreach ( RIICT_Servicedesk_Frontend_Admin::diagnostics() as $sd_check ) : ?>
				<li class="<?php echo $sd_check['ok'] ? 'is-ok' : 'is-warn'; ?>">
					<span class="dashicons <?php echo $sd_check['ok'] ? 'dashicons-yes-alt' : 'dashicons-warning'; ?>"></span>
					<div>
						<strong><?php echo esc_html( $sd_check['label'] ); ?></strong>
						<span><?php echo esc_html( $sd_check['text'] ); ?></span>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	}

	/**
	 * Der eigentliche Inhalt – auch von der Frontend-Verwaltung genutzt.
	 */
	public static function render_body() {
		self::render_overview();
		self::render_reference();
		self::render_status_reference();
	}

	/**
	 * Empfohlener Seitenaufbau und welche Seiten schon existieren.
	 */
	private static function render_overview() {
		?>
		<h2><?php esc_html_e( 'Recommended page layout', 'riict-servicedesk' ); ?></h2>

		<p class="description" style="max-width:860px;">
			<?php esc_html_e( 'Create one page per shortcode and put the shortcode alone into the content. The plugin needs no further templates and adopts the look of your theme.', 'riict-servicedesk' ); ?>
		</p>

		<table class="widefat striped riict-servicedesk-docs-table">
			<thead>
				<tr>
					<th style="width:22%;"><?php esc_html_e( 'Page', 'riict-servicedesk' ); ?></th>
					<th style="width:30%;"><?php esc_html_e( 'Content', 'riict-servicedesk' ); ?></th>
					<th style="width:15%;"><?php esc_html_e( 'Menu', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Note', 'riict-servicedesk' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( self::recommended_pages() as $page ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $page['title'] ); ?></strong></td>
						<td><code><?php echo esc_html( $page['shortcode'] ); ?></code></td>
						<td><?php echo esc_html( $page['menu'] ); ?></td>
						<td><?php echo esc_html( $page['note'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<?php
		$admin_url   = riict_servicedesk_admin_page_url();
		$catalog_url = riict_servicedesk_catalog_page_url();
		?>

		<?php if ( $admin_url || $catalog_url ) : ?>
			<div class="notice notice-info inline riict-servicedesk-docs-found">
				<p><strong><?php esc_html_e( 'Found on this site:', 'riict-servicedesk' ); ?></strong></p>
				<ul>
					<?php if ( $catalog_url ) : ?>
						<li>
							<?php esc_html_e( 'Service catalogue:', 'riict-servicedesk' ); ?>
							<a href="<?php echo esc_url( $catalog_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $catalog_url ); ?></a>
						</li>
					<?php endif; ?>
					<?php if ( $admin_url ) : ?>
						<li>
							<?php esc_html_e( 'Administration:', 'riict-servicedesk' ); ?>
							<a href="<?php echo esc_url( $admin_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $admin_url ); ?></a>
						</li>
					<?php endif; ?>
				</ul>
			</div>
		<?php endif; ?>
		<?php
	}

	/**
	 * Die ausführliche Referenz je Shortcode.
	 */
	private static function render_reference() {
		?>
		<h2 style="margin-top:36px;"><?php esc_html_e( 'Reference', 'riict-servicedesk' ); ?></h2>

		<?php foreach ( self::shortcodes() as $tag => $doc ) : ?>
			<div class="riict-servicedesk-doc-block">
				<h3>
					<code>[<?php echo esc_html( $tag ); ?>]</code>
					<span class="riict-servicedesk-doc-title"><?php echo esc_html( $doc['title'] ); ?></span>
				</h3>

				<p class="riict-servicedesk-doc-summary"><?php echo esc_html( $doc['summary'] ); ?></p>

				<dl class="riict-servicedesk-doc-meta">
					<dt><?php esc_html_e( 'For whom', 'riict-servicedesk' ); ?></dt>
					<dd><?php echo esc_html( $doc['audience'] ); ?></dd>
					<dt><?php esc_html_e( 'Placement', 'riict-servicedesk' ); ?></dt>
					<dd><?php echo esc_html( $doc['page'] ); ?></dd>
				</dl>

				<?php if ( ! empty( $doc['atts'] ) ) : ?>
					<h4><?php esc_html_e( 'Attributes', 'riict-servicedesk' ); ?></h4>
					<table class="widefat striped riict-servicedesk-docs-table">
						<thead>
							<tr>
								<th style="width:16%;"><?php esc_html_e( 'Attribute', 'riict-servicedesk' ); ?></th>
								<th style="width:22%;"><?php esc_html_e( 'Values', 'riict-servicedesk' ); ?></th>
								<th style="width:18%;"><?php esc_html_e( 'Default', 'riict-servicedesk' ); ?></th>
								<th><?php esc_html_e( 'Effect', 'riict-servicedesk' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $doc['atts'] as $name => $att ) : ?>
								<tr>
									<td><code><?php echo esc_html( $name ); ?></code></td>
									<td><?php echo esc_html( $att['values'] ); ?></td>
									<td><?php echo esc_html( $att['default'] ); ?></td>
									<td><?php echo esc_html( $att['desc'] ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php else : ?>
					<p class="riict-servicedesk-doc-noatts"><em><?php esc_html_e( 'No attributes.', 'riict-servicedesk' ); ?></em></p>
				<?php endif; ?>

				<h4><?php esc_html_e( 'Examples', 'riict-servicedesk' ); ?></h4>
				<ul class="riict-servicedesk-doc-examples">
					<?php foreach ( $doc['examples'] as $code => $desc ) : ?>
						<li>
							<code><?php echo esc_html( $code ); ?></code>
							<span><?php echo esc_html( $desc ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>

				<?php if ( ! empty( $doc['notes'] ) ) : ?>
					<h4><?php esc_html_e( 'Worth knowing', 'riict-servicedesk' ); ?></h4>
					<ul class="riict-servicedesk-doc-notes">
						<?php foreach ( $doc['notes'] as $note ) : ?>
							<li><?php echo esc_html( $note ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
		<?php
	}

	/**
	 * Welche Status zu welcher Vorgangsart gehören – für die status-Attribute.
	 */
	private static function render_status_reference() {
		?>
		<h2 style="margin-top:36px;"><?php esc_html_e( 'Status slugs per record type', 'riict-servicedesk' ); ?></h2>

		<p class="description" style="max-width:860px;">
			<?php esc_html_e( 'These are the slugs you put into the status attribute. Which transitions between them are allowed is decided by the workflow of the respective record type.', 'riict-servicedesk' ); ?>
		</p>

		<table class="widefat striped riict-servicedesk-docs-table">
			<thead>
				<tr>
					<th style="width:18%;"><?php esc_html_e( 'Record type', 'riict-servicedesk' ); ?></th>
					<th style="width:12%;"><?php esc_html_e( 'Reference', 'riict-servicedesk' ); ?></th>
					<th><?php esc_html_e( 'Status (slug)', 'riict-servicedesk' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( RIICT_Servicedesk_Record_Types::all() as $slug => $type ) : ?>
					<tr>
						<td>
							<strong><?php echo esc_html( $type['label'] ); ?></strong><br>
							<code><?php echo esc_html( $slug ); ?></code>
						</td>
						<td><code><?php echo esc_html( $type['prefix'] ); ?>-42</code></td>
						<td>
							<?php
							$list = array();

							foreach ( $type['statuses'] as $status ) {
								$list[] = sprintf(
									'%s <code>%s</code>',
									esc_html( RIICT_Servicedesk_Taxonomies::term_name( $status, 'riict_servicedesk_status' ) ),
									esc_html( $status )
								);
							}

							echo wp_kses_post( implode( ' &middot; ', $list ) );
							?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Dokumentation als Markdown – für Export und Weitergabe an Kunden.
	 *
	 * @return string
	 */
	public static function to_markdown() {
		$lines = array();

		$lines[] = '# ' . sprintf(
			/* translators: %s: the plugin display name */
			__( '%s — shortcode reference', 'riict-servicedesk' ),
			riict_servicedesk_brand_name()
		);
		$lines[] = '';
		$lines[] = sprintf(
			/* translators: %s: version number */
			__( 'Plugin version %s', 'riict-servicedesk' ),
			RIICT_SERVICEDESK_VERSION
		);
		$lines[] = '';

		$lines[] = '## ' . __( 'Recommended page layout', 'riict-servicedesk' );
		$lines[] = '';
		$lines[] = '| ' . __( 'Page', 'riict-servicedesk' ) . ' | ' . __( 'Content', 'riict-servicedesk' ) . ' | ' . __( 'Menu', 'riict-servicedesk' ) . ' |';
		$lines[] = '|---|---|---|';

		foreach ( self::recommended_pages() as $page ) {
			$lines[] = sprintf( '| %s | `%s` | %s |', $page['title'], $page['shortcode'], $page['menu'] );
		}

		$lines[] = '';

		foreach ( self::shortcodes() as $tag => $doc ) {
			$lines[] = '## `[' . $tag . ']` — ' . $doc['title'];
			$lines[] = '';
			$lines[] = $doc['summary'];
			$lines[] = '';
			$lines[] = '**' . __( 'For whom:', 'riict-servicedesk' ) . '** ' . $doc['audience'] . '  ';
			$lines[] = '**' . __( 'Placement:', 'riict-servicedesk' ) . '** ' . $doc['page'];
			$lines[] = '';

			if ( $doc['atts'] ) {
				$lines[] = '| ' . __( 'Attribute', 'riict-servicedesk' ) . ' | ' . __( 'Values', 'riict-servicedesk' ) . ' | ' . __( 'Default', 'riict-servicedesk' ) . ' | ' . __( 'Effect', 'riict-servicedesk' ) . ' |';
				$lines[] = '|---|---|---|---|';

				foreach ( $doc['atts'] as $name => $att ) {
					$lines[] = sprintf( '| `%s` | %s | %s | %s |', $name, $att['values'], $att['default'], $att['desc'] );
				}

				$lines[] = '';
			}

			$lines[] = '```';

			foreach ( $doc['examples'] as $code => $desc ) {
				$lines[] = $code;
			}

			$lines[] = '```';
			$lines[] = '';

			foreach ( $doc['examples'] as $code => $desc ) {
				$lines[] = '* `' . $code . '` — ' . $desc;
			}

			$lines[] = '';

			if ( ! empty( $doc['notes'] ) ) {
				$lines[] = '**' . __( 'Worth knowing', 'riict-servicedesk' ) . '**';
				$lines[] = '';

				foreach ( $doc['notes'] as $note ) {
					$lines[] = '* ' . $note;
				}

				$lines[] = '';
			}
		}

		return implode( "\n", $lines );
	}
}
