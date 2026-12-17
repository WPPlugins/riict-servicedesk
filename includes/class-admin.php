<?php
/**
 * Admin: Beitragsliste, Servicedesk-Menü, Ticket-Seiten.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Admin {

	/** Slug der Hauptseite im Backend-Menü. */
	const MENU_SLUG = 'riict-servicedesk';

	/**
	 * Die von add_menu_page()/add_submenu_page() zurückgegebenen Hook-Suffixe.
	 *
	 * Sie lassen sich nicht vorhersagen: WordPress bildet den Namen einer
	 * Unterseite aus dem Titel des Hauptmenüs, und der ist bei diesem Plugin
	 * frei benennbar. Deshalb wird gesammelt, was die Registrierung
	 * tatsächlich geliefert hat, statt Bildschirmnamen zu erraten.
	 *
	 * @var string[]
	 */
	private static $screens = array();

	/**
	 * Gehört dieser Admin-Bildschirm dem Plugin?
	 *
	 * @param string $hook Hook-Suffix der aktuellen Seite.
	 * @return bool
	 */
	public static function is_plugin_screen( $hook ) {
		return in_array( $hook, self::$screens, true );
	}

	public function __construct() {
		// Die Beitragsliste wird nur angefasst, wenn das ausdrücklich gewünscht
		// ist – standardmäßig bleibt "Beiträge" frei von Servicedesk-Elementen.
		if ( riict_servicedesk_show_in_posts_list() ) {
			add_filter( 'manage_post_posts_columns', array( $this, 'add_columns' ) );
			add_action( 'manage_post_posts_custom_column', array( $this, 'render_columns' ), 10, 2 );
			add_action( 'restrict_manage_posts', array( $this, 'add_status_filter' ) );
			add_action( 'pre_get_posts', array( $this, 'filter_by_status' ) );
		}

		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_filter( 'parent_file', array( $this, 'highlight_menu' ) );
		add_action( 'admin_post_riict_servicedesk_change_status', array( $this, 'handle_status_change' ) );
	}

	/**
	 * Benutzer, die als Bearbeiter infrage kommen.
	 *
	 * @return WP_User[]
	 */
	public static function get_agent_users() {
		$users = get_users(
			array(
				'capability' => 'riict_servicedesk_edit_tickets',
				'fields'     => array( 'ID', 'display_name' ),
				'number'     => 200,
				'orderby'    => 'display_name',
			)
		);

		return is_array( $users ) ? $users : array();
	}

	/* =========================================================
	   BEITRAGSLISTE
	   ========================================================= */

	public function add_columns( $columns ) {
		$new = array();

		foreach ( $columns as $key => $value ) {
			$new[ $key ] = $value;

			if ( 'title' === $key ) {
				$new['riict_servicedesk_ticket']   = __( 'Ticket', 'riict-servicedesk' );
				$new['riict_servicedesk_type']     = __( 'Type', 'riict-servicedesk' );
				$new['riict_servicedesk_status']   = __( 'Status', 'riict-servicedesk' );
				$new['riict_servicedesk_priority'] = __( 'Priority', 'riict-servicedesk' );
				$new['riict_servicedesk_assigned'] = __( 'Assigned', 'riict-servicedesk' );
			}
		}

		return $new;
	}

	public function render_columns( $column, $post_id ) {
		switch ( $column ) {
			case 'riict_servicedesk_ticket':
				if ( riict_servicedesk_is_ticket( $post_id ) ) {
					echo '<span class="riict-servicedesk-badge riict-servicedesk-badge-ticket">' . esc_html__( 'Ticket', 'riict-servicedesk' ) . '</span>';
				} else {
					echo '<span class="riict-servicedesk-badge riict-servicedesk-badge-post">' . esc_html__( 'Post', 'riict-servicedesk' ) . '</span>';
				}
				break;

			case 'riict_servicedesk_type':
				if ( riict_servicedesk_is_ticket( $post_id ) ) {
					RIICT_Servicedesk_Record_Types::badge( RIICT_Servicedesk_Record_Types::get_type( $post_id ) );
				} else {
					echo '&mdash;';
				}
				break;

			case 'riict_servicedesk_status':
				self::term_badge( $post_id, 'riict_servicedesk_status', 'riict-servicedesk-status' );
				break;

			case 'riict_servicedesk_priority':
				self::term_badge( $post_id, 'riict_servicedesk_priority', 'riict-servicedesk-priority' );
				break;

			case 'riict_servicedesk_assigned':
				$assigned = (int) get_post_meta( $post_id, RIICT_Servicedesk_Meta_Boxes::META_ASSIGNED, true );
				$user     = $assigned ? get_user_by( 'id', $assigned ) : false;
				echo $user ? esc_html( $user->display_name ) : '&mdash;';
				break;
		}
	}

	/**
	 * Gibt einen farbigen Term-Badge aus.
	 *
	 * @param int    $post_id  Post-ID.
	 * @param string $taxonomy Taxonomie.
	 * @param string $base     CSS-Basisklasse.
	 */
	public static function term_badge( $post_id, $taxonomy, $base ) {
		$terms = get_the_terms( $post_id, $taxonomy );

		if ( ! $terms || is_wp_error( $terms ) ) {
			echo '&mdash;';
			return;
		}

		$term = reset( $terms );

		printf(
			'<span class="%1$s %1$s-%2$s">%3$s</span>',
			esc_attr( $base ),
			esc_attr( $term->slug ),
			esc_html( $term->name )
		);
	}

	public function add_status_filter( $post_type ) {
		// phpcs:disable WordPress.Security.NonceVerification -- Nur der gewählte Filterwert für die Anzeige des Auswahlfeldes.
		if ( 'post' !== $post_type ) {
			return;
		}

		$statuses = RIICT_Servicedesk_Taxonomies::get_terms_safe( 'riict_servicedesk_status' );

		if ( ! $statuses ) {
			return;
		}

		$selected = isset( $_GET['riict_servicedesk_ticket_status'] ) ? sanitize_key( wp_unslash( $_GET['riict_servicedesk_ticket_status'] ) ) : '';
		?>
		<select name="riict_servicedesk_ticket_status" id="riict_servicedesk_ticket_status">
			<option value=""><?php esc_html_e( 'All tickets/posts', 'riict-servicedesk' ); ?></option>
			<option value="only_tickets" <?php selected( $selected, 'only_tickets' ); ?>><?php esc_html_e( 'Tickets only', 'riict-servicedesk' ); ?></option>
			<option value="no_tickets" <?php selected( $selected, 'no_tickets' ); ?>><?php esc_html_e( 'Posts only', 'riict-servicedesk' ); ?></option>
			<?php foreach ( $statuses as $status ) : ?>
				<option value="<?php echo esc_attr( $status->slug ); ?>" <?php selected( $selected, $status->slug ); ?>>
					<?php echo esc_html( $status->name ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
		// phpcs:enable WordPress.Security.NonceVerification
	}

	public function filter_by_status( $query ) {
		// phpcs:disable WordPress.Security.NonceVerification -- Nur lesender Filter der Beitragsliste.
		global $pagenow;

		if ( ! is_admin() || 'edit.php' !== $pagenow || ! $query->is_main_query() ) {
			return;
		}

		if ( 'post' !== $query->get( 'post_type' ) && '' !== $query->get( 'post_type' ) ) {
			return;
		}

		$status = isset( $_GET['riict_servicedesk_ticket_status'] ) ? sanitize_key( wp_unslash( $_GET['riict_servicedesk_ticket_status'] ) ) : '';

		if ( ! $status ) {
			return;
		}

		$tax_query = $query->get( 'tax_query' );
		if ( ! is_array( $tax_query ) ) {
			$tax_query = array();
		}

		if ( 'only_tickets' === $status ) {
			$tax_query[] = array(
				'taxonomy' => 'riict_servicedesk_status',
				'operator' => 'EXISTS',
			);
		} elseif ( 'no_tickets' === $status ) {
			$tax_query[] = array(
				'taxonomy' => 'riict_servicedesk_status',
				'operator' => 'NOT EXISTS',
			);
		} elseif ( RIICT_Servicedesk_Taxonomies::term_slug_exists( $status, 'riict_servicedesk_status' ) ) {
			$tax_query[] = array(
				'taxonomy' => 'riict_servicedesk_status',
				'field'    => 'slug',
				'terms'    => $status,
			);
		} else {
			return;
		}

		$query->set( 'tax_query', $tax_query );
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/* =========================================================
	   MENÜ
	   ========================================================= */

	public function register_menu() {
		$brand = riict_servicedesk_brand_name();

		self::$screens[] = add_menu_page(
			$brand,
			$brand,
			'riict_servicedesk_view_tickets',
			self::MENU_SLUG,
			array( $this, 'render_tickets_page' ),
			'dashicons-tickets-alt',
			null
		);

		self::$screens[] = add_submenu_page(
			self::MENU_SLUG,
			__( 'All records', 'riict-servicedesk' ),
			__( 'All records', 'riict-servicedesk' ),
			'riict_servicedesk_view_tickets',
			self::MENU_SLUG,
			array( $this, 'render_tickets_page' )
		);

		self::$screens[] = add_submenu_page(
			self::MENU_SLUG,
			__( 'New record', 'riict-servicedesk' ),
			__( 'New record', 'riict-servicedesk' ),
			'riict_servicedesk_view_tickets',
			'riict-servicedesk-new',
			array( $this, 'render_new_ticket_page' )
		);

		self::$screens[] = add_submenu_page(
			self::MENU_SLUG,
			__( 'Archive', 'riict-servicedesk' ),
			__( 'Archive', 'riict-servicedesk' ),
			'riict_servicedesk_view_tickets',
			'riict-servicedesk-archive',
			array( $this, 'render_archive_page' )
		);

		if ( '1' === (string) riict_servicedesk_get_option( 'changes_enabled' ) ) {
			self::$screens[] = add_submenu_page(
				self::MENU_SLUG,
				__( 'Change calendar', 'riict-servicedesk' ),
				__( 'Change calendar', 'riict-servicedesk' ),
				'riict_servicedesk_view_tickets',
				'riict-servicedesk-calendar',
				array( $this, 'render_calendar_page' )
			);
		}

		self::$screens[] = add_submenu_page(
			self::MENU_SLUG,
			__( 'My approvals', 'riict-servicedesk' ),
			__( 'Approvals', 'riict-servicedesk' ),
			'riict_servicedesk_view_tickets',
			'riict-servicedesk-approvals',
			array( $this, 'render_approvals_page' )
		);

		/* ---------- Stammdaten: die Taxonomien, früher unter Beiträge ---------- */

		$taxonomies = array(
			'riict_servicedesk_status'   => __( 'Status', 'riict-servicedesk' ),
			'riict_servicedesk_priority' => __( 'Priorities', 'riict-servicedesk' ),
			'riict_servicedesk_category' => __( 'Categories', 'riict-servicedesk' ),
		);

		foreach ( $taxonomies as $taxonomy => $label ) {
			self::$screens[] = add_submenu_page(
				self::MENU_SLUG,
				$label,
				$label,
				'riict_servicedesk_manage_settings',
				'edit-tags.php?taxonomy=' . $taxonomy . '&post_type=post',
				'',
				null
			);
		}

		self::$screens[] = add_submenu_page(
			self::MENU_SLUG,
			__( 'Reporting', 'riict-servicedesk' ),
			__( 'Reporting', 'riict-servicedesk' ),
			'riict_servicedesk_view_tickets',
			'riict-servicedesk-reports',
			array( 'RIICT_Servicedesk_Reports', 'render_page' )
		);

		/* ---------- Konfiguration ---------- */

		self::$screens[] = add_submenu_page(
			self::MENU_SLUG,
			__( 'Settings', 'riict-servicedesk' ),
			__( 'Settings', 'riict-servicedesk' ),
			'riict_servicedesk_manage_settings',
			'riict-servicedesk-settings',
			array( 'RIICT_Servicedesk_Settings', 'render_page' )
		);

		/*
		 * Rollen und Rechte stehen jetzt als Lasche in der Dokumentation. Die
		 * eigene Seite bleibt erreichbar, erscheint aber nicht mehr im Menü –
		 * sonst stünde dasselbe zweimal darin. add_submenu_page() mit null als
		 * Elternseite registriert sie, ohne sie anzuzeigen.
		 */
		self::$screens[] = add_submenu_page(
			null,
			__( 'Roles & permissions', 'riict-servicedesk' ),
			'',
			'riict_servicedesk_manage_settings',
			'riict-servicedesk-roles',
			array( 'RIICT_Servicedesk_Settings', 'render_roles_page' )
		);

		self::$screens[] = add_submenu_page(
			self::MENU_SLUG,
			__( 'Documentation', 'riict-servicedesk' ),
			__( 'Documentation', 'riict-servicedesk' ),
			'riict_servicedesk_view_tickets',
			'riict-servicedesk-docs',
			array( 'RIICT_Servicedesk_Docs', 'render_page' )
		);

		/*
		 * Das Einrichtungssetup: als erster Eintrag, solange es offen ist, und
		 * danach nur noch über die Dokumentation erreichbar. So steht es dem
		 * Alltag nicht dauerhaft im Weg.
		 */
		self::$screens[] = add_submenu_page(
			RIICT_Servicedesk_Setup::is_done() ? null : self::MENU_SLUG,
			__( 'Setup', 'riict-servicedesk' ),
			RIICT_Servicedesk_Setup::is_done() ? '' : __( 'Setup', 'riict-servicedesk' ),
			'riict_servicedesk_manage_settings',
			RIICT_Servicedesk_Setup::SLUG,
			array( 'RIICT_Servicedesk_Setup', 'render_page' )
		);
	}

	/**
	 * Hebt das Servicedesk-Menü hervor, wenn eine seiner Taxonomien
	 * bearbeitet wird.
	 *
	 * Ohne diesen Eingriff bliebe das Menü zugeklappt und "Beiträge" wäre
	 * markiert, weil die Terms technisch an post hängen.
	 *
	 * @param string $parent_file Aktuelle Elternseite.
	 * @return string
	 */
	public function highlight_menu( $parent_file ) {
		global $submenu_file, $current_screen;

		if ( ! $current_screen instanceof WP_Screen ) {
			return $parent_file;
		}

		$ours = array( 'riict_servicedesk_status', 'riict_servicedesk_priority', 'riict_servicedesk_category', RIICT_Servicedesk_Record_Types::TAXONOMY );

		if ( 'edit-tags' === $current_screen->base && in_array( $current_screen->taxonomy, $ours, true ) ) {
			$submenu_file = 'edit-tags.php?taxonomy=' . $current_screen->taxonomy . '&post_type=post'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride

			return 'servicedesk';
		}

		return $parent_file;
	}

	/**
	 * Seite: Change-Kalender im Backend.
	 */
	public function render_calendar_page() {
		// phpcs:disable WordPress.Security.NonceVerification -- Nur der anzuzeigende Monat aus der URL.
		if ( ! current_user_can( 'riict_servicedesk_view_tickets' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'riict-servicedesk' ) );
		}

		$month = isset( $_GET['riict_servicedesk_month'] ) ? sanitize_text_field( wp_unslash( $_GET['riict_servicedesk_month'] ) ) : '';

		if ( ! preg_match( '/^\d{4}-\d{2}$/', $month ) ) {
			$month = wp_date( 'Y-m' );
		}

		$grid = RIICT_Servicedesk_Calendar::build_month( $month );
		?>
		<div class="wrap riict-servicedesk-admin">
			<h1><?php esc_html_e( 'Change calendar', 'riict-servicedesk' ); ?></h1>
			<?php include RIICT_SERVICEDESK_DIR . 'templates/change-calendar.php'; ?>
		</div>
		<?php
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/**
	 * Seite: offene Genehmigungen im Backend.
	 */
	public function render_approvals_page() {
		if ( ! current_user_can( 'riict_servicedesk_view_tickets' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'riict-servicedesk' ) );
		}

		$ids = RIICT_Servicedesk_Approvals::get_pending_for();
		?>
		<div class="wrap riict-servicedesk-admin">
			<h1><?php esc_html_e( 'My approvals', 'riict-servicedesk' ); ?></h1>
			<?php include RIICT_SERVICEDESK_DIR . 'templates/approvals.php'; ?>
		</div>
		<?php
	}

	/* =========================================================
	   SEITE: ALLE TICKETS
	   ========================================================= */

	public function render_tickets_page() {
		// phpcs:disable WordPress.Security.NonceVerification -- Nur lesende Filter aus der URL.
		if ( ! current_user_can( 'riict_servicedesk_view_tickets' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'riict-servicedesk' ) );
		}

		$status_filter   = isset( $_GET['riict_servicedesk_filter_status'] ) ? sanitize_key( wp_unslash( $_GET['riict_servicedesk_filter_status'] ) ) : '';
		$priority_filter = isset( $_GET['riict_servicedesk_filter_priority'] ) ? sanitize_key( wp_unslash( $_GET['riict_servicedesk_filter_priority'] ) ) : '';
		$type_filter     = isset( $_GET['riict_servicedesk_filter_type'] ) ? sanitize_key( wp_unslash( $_GET['riict_servicedesk_filter_type'] ) ) : '';
		$mine            = ! empty( $_GET['riict_servicedesk_filter_mine'] );
		$paged           = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;

		$tax_query = array(
			'relation' => 'AND',
			array(
				'taxonomy' => 'riict_servicedesk_status',
				'operator' => 'EXISTS',
			),
		);

		if ( $status_filter && RIICT_Servicedesk_Taxonomies::term_slug_exists( $status_filter, 'riict_servicedesk_status' ) ) {
			$tax_query[] = array(
				'taxonomy' => 'riict_servicedesk_status',
				'field'    => 'slug',
				'terms'    => array( $status_filter ),
			);
		}

		if ( $priority_filter && RIICT_Servicedesk_Taxonomies::term_slug_exists( $priority_filter, 'riict_servicedesk_priority' ) ) {
			$tax_query[] = array(
				'taxonomy' => 'riict_servicedesk_priority',
				'field'    => 'slug',
				'terms'    => array( $priority_filter ),
			);
		}

		if ( $type_filter && RIICT_Servicedesk_Record_Types::exists( $type_filter ) ) {
			$tax_query[] = array(
				'taxonomy' => RIICT_Servicedesk_Record_Types::TAXONOMY,
				'field'    => 'slug',
				'terms'    => array( $type_filter ),
			);
		}

		$args = array(
			'post_type'      => 'post',
			'post_status'    => 'any',
			'posts_per_page' => 20,
			'paged'          => $paged,
			'tax_query'      => $tax_query,
		);

		if ( $mine ) {
			$args['meta_query'] = array(
				array(
					'key'   => RIICT_Servicedesk_Meta_Boxes::META_ASSIGNED,
					'value' => get_current_user_id(),
				),
			);
		}

		// Wer keine fremden Beiträge bearbeiten darf, sieht nur eigene Tickets.
		if ( ! riict_servicedesk_is_agent() ) {
			$ids              = RIICT_Servicedesk_Frontend::get_own_ticket_ids( get_current_user_id() );
			$args['post__in'] = $ids ? $ids : array( 0 );
		}

		$query = new WP_Query( $args );

		$all_statuses   = RIICT_Servicedesk_Taxonomies::get_terms_safe( 'riict_servicedesk_status' );
		$all_priorities = RIICT_Servicedesk_Taxonomies::get_terms_safe( 'riict_servicedesk_priority' );
		$base_url       = admin_url( 'admin.php?page=servicedesk' );
		?>
		<div class="wrap riict-servicedesk-admin">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<?php $this->render_admin_notice(); ?>

			<form method="get" class="riict-servicedesk-admin-filter">
				<input type="hidden" name="page" value="servicedesk">

				<select name="riict_servicedesk_filter_type">
					<option value=""><?php esc_html_e( 'All types', 'riict-servicedesk' ); ?></option>
					<?php foreach ( RIICT_Servicedesk_Record_Types::options() as $sd_slug => $sd_label ) : ?>
						<option value="<?php echo esc_attr( $sd_slug ); ?>" <?php selected( $type_filter, $sd_slug ); ?>>
							<?php echo esc_html( $sd_label ); ?>
						</option>
					<?php endforeach; ?>
				</select>

				<select name="riict_servicedesk_filter_status">
					<option value=""><?php esc_html_e( 'All statuses', 'riict-servicedesk' ); ?></option>
					<?php foreach ( $all_statuses as $st ) : ?>
						<option value="<?php echo esc_attr( $st->slug ); ?>" <?php selected( $status_filter, $st->slug ); ?>>
							<?php echo esc_html( $st->name ); ?>
						</option>
					<?php endforeach; ?>
				</select>

				<select name="riict_servicedesk_filter_priority">
					<option value=""><?php esc_html_e( 'All priorities', 'riict-servicedesk' ); ?></option>
					<?php foreach ( $all_priorities as $pr ) : ?>
						<option value="<?php echo esc_attr( $pr->slug ); ?>" <?php selected( $priority_filter, $pr->slug ); ?>>
							<?php echo esc_html( $pr->name ); ?>
						</option>
					<?php endforeach; ?>
				</select>

				<label>
					<input type="checkbox" name="riict_servicedesk_filter_mine" value="1" <?php checked( $mine ); ?>>
					<?php esc_html_e( 'Mine only', 'riict-servicedesk' ); ?>
				</label>

				<?php submit_button( __( 'Filter', 'riict-servicedesk' ), 'secondary', '', false ); ?>

				<?php if ( $status_filter || $priority_filter || $type_filter || $mine ) : ?>
					<a href="<?php echo esc_url( $base_url ); ?>" class="button">
						<?php esc_html_e( 'Reset', 'riict-servicedesk' ); ?>
					</a>
				<?php endif; ?>
			</form>

			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th style="width:100px;"><?php esc_html_e( 'Reference', 'riict-servicedesk' ); ?></th>
						<th style="width:120px;"><?php esc_html_e( 'Type', 'riict-servicedesk' ); ?></th>
						<th><?php esc_html_e( 'Title', 'riict-servicedesk' ); ?></th>
						<th style="width:130px;"><?php esc_html_e( 'Author', 'riict-servicedesk' ); ?></th>
						<th style="width:150px;"><?php esc_html_e( 'Status', 'riict-servicedesk' ); ?></th>
						<th style="width:110px;"><?php esc_html_e( 'Priority', 'riict-servicedesk' ); ?></th>
						<th style="width:130px;"><?php esc_html_e( 'Assignee', 'riict-servicedesk' ); ?></th>
						<th style="width:110px;"><?php esc_html_e( 'Date', 'riict-servicedesk' ); ?></th>
						<th style="width:230px;"><?php esc_html_e( 'Actions', 'riict-servicedesk' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( $query->have_posts() ) : ?>
					<?php
					while ( $query->have_posts() ) :
						$query->the_post();
						$ticket_id   = get_the_ID();
						$status_slug = riict_servicedesk_get_status_slug( $ticket_id );
						$assigned    = (int) get_post_meta( $ticket_id, RIICT_Servicedesk_Meta_Boxes::META_ASSIGNED, true );
						$next        = RIICT_Servicedesk_Workflow::get_next_statuses_for( $ticket_id );
						?>
						<tr>
							<td><code><?php echo esc_html( RIICT_Servicedesk_Record_Types::reference( $ticket_id ) ); ?></code></td>
							<td><?php RIICT_Servicedesk_Record_Types::badge( RIICT_Servicedesk_Record_Types::get_type( $ticket_id ) ); ?></td>
							<td>
								<a href="<?php echo esc_url( (string) get_edit_post_link( $ticket_id ) ); ?>">
									<strong><?php echo esc_html( get_the_title() ); ?></strong>
								</a>
							</td>
							<td><?php echo esc_html( get_the_author() ? get_the_author() : __( 'Guest', 'riict-servicedesk' ) ); ?></td>
							<td><?php self::term_badge( $ticket_id, 'riict_servicedesk_status', 'riict-servicedesk-status' ); ?></td>
							<td><?php self::term_badge( $ticket_id, 'riict_servicedesk_priority', 'riict-servicedesk-priority' ); ?></td>
							<td>
								<?php
								$user = $assigned ? get_user_by( 'id', $assigned ) : false;
								echo $user ? esc_html( $user->display_name ) : '&mdash;';
								?>
							</td>
							<td><?php echo esc_html( get_the_date() ); ?></td>
							<td>
								<?php if ( $next && current_user_can( 'edit_post', $ticket_id ) ) : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="riict-servicedesk-inline-form">
										<?php wp_nonce_field( 'riict_servicedesk_change_status_' . $ticket_id, 'riict_servicedesk_status_nonce' ); ?>
										<input type="hidden" name="action" value="riict_servicedesk_change_status">
										<input type="hidden" name="riict_servicedesk_ticket_id" value="<?php echo (int) $ticket_id; ?>">
										<input type="hidden" name="riict_servicedesk_redirect" value="<?php echo esc_attr( $base_url ); ?>">
										<select name="riict_servicedesk_new_status">
											<?php foreach ( $next as $slug ) : ?>
												<option value="<?php echo esc_attr( $slug ); ?>">
													<?php echo esc_html( RIICT_Servicedesk_Taxonomies::term_name( $slug, 'riict_servicedesk_status' ) ); ?>
												</option>
											<?php endforeach; ?>
										</select>
										<button type="submit" class="button button-small"><?php esc_html_e( 'Apply', 'riict-servicedesk' ); ?></button>
									</form>
								<?php else : ?>
									<span class="description"><?php esc_html_e( 'No action', 'riict-servicedesk' ); ?></span>
								<?php endif; ?>
								<a href="<?php echo esc_url( (string) get_permalink( $ticket_id ) ); ?>" target="_blank" rel="noopener">
									<?php esc_html_e( 'View', 'riict-servicedesk' ); ?>
								</a>
							</td>
						</tr>
					<?php endwhile; ?>
				<?php else : ?>
					<tr>
						<td colspan="9">
							<?php
							if ( $status_filter || $priority_filter || $type_filter || $mine ) {
								esc_html_e( 'No tickets match these filters.', 'riict-servicedesk' );
							} else {
								esc_html_e( 'No tickets found.', 'riict-servicedesk' );
							}
							?>
						</td>
					</tr>
				<?php endif; ?>
				</tbody>
			</table>

			<?php
			$this->render_pagination( $query, $base_url, $paged, array(
				'riict_servicedesk_filter_status'   => $status_filter,
				'riict_servicedesk_filter_priority' => $priority_filter,
				'riict_servicedesk_filter_type'     => $type_filter,
				'riict_servicedesk_filter_mine'     => $mine ? '1' : '',
			) );
			wp_reset_postdata();
			?>
		</div>
		<?php
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/**
	 * Pagination für die Admin-Listen.
	 *
	 * @param WP_Query $query Abfrage.
	 * @param string   $base  Basis-URL.
	 * @param int      $paged Aktuelle Seite.
	 * @param array    $args  Zusätzliche Query-Args.
	 */
	private function render_pagination( $query, $base, $paged, $args = array() ) {
		if ( $query->max_num_pages < 2 ) {
			return;
		}

		$base = add_query_arg( array_filter( $args ), $base );

		echo '<div class="tablenav"><div class="tablenav-pages">';
		echo wp_kses_post(
			(string) paginate_links(
				array(
					'base'      => add_query_arg( 'paged', '%#%', $base ),
					'format'    => '',
					'prev_text' => __( '&laquo;', 'riict-servicedesk' ),
					'next_text' => __( '&raquo;', 'riict-servicedesk' ),
					'total'     => $query->max_num_pages,
					'current'   => $paged,
				)
			)
		);
		echo '</div></div>';
	}

	/**
	 * Hinweisbox nach einer Aktion.
	 */
	private function render_admin_notice() {
		// phpcs:disable WordPress.Security.NonceVerification -- Zeigt nur die Rückmeldung einer bereits abgeschlossenen Aktion an.
		$updated = isset( $_GET['riict_servicedesk_updated'] ) ? sanitize_key( wp_unslash( $_GET['riict_servicedesk_updated'] ) ) : '';
		$error   = isset( $_GET['riict_servicedesk_error'] ) ? sanitize_key( wp_unslash( $_GET['riict_servicedesk_error'] ) ) : '';

		if ( 'status' === $updated ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Status updated.', 'riict-servicedesk' ) . '</p></div>';
		} elseif ( $error ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( RIICT_Servicedesk_Settings::error_message( $error ) ) . '</p></div>';
		}
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/* =========================================================
	   SEITE: NEUES TICKET
	   ========================================================= */

	public function render_new_ticket_page() {
		if ( ! current_user_can( 'riict_servicedesk_view_tickets' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'riict-servicedesk' ) );
		}

		$saved   = false;
		$message = '';

		if ( isset( $_POST['riict_servicedesk_admin_create_ticket'] ) && check_admin_referer( 'riict_servicedesk_admin_create_ticket', 'riict_servicedesk_admin_nonce' ) ) {
			$result = $this->create_ticket_from_post();

			if ( is_wp_error( $result ) ) {
				$message = $result->get_error_message();
			} else {
				$saved   = true;
				$message = sprintf(
					/* translators: %d: ticket ID */
					__( 'Ticket #%d created.', 'riict-servicedesk' ),
					$result
				);
			}
		}

		$statuses   = RIICT_Servicedesk_Taxonomies::get_terms_safe( 'riict_servicedesk_status' );
		$priorities = RIICT_Servicedesk_Taxonomies::get_terms_safe( 'riict_servicedesk_priority' );
		$categories = RIICT_Servicedesk_Taxonomies::get_terms_safe( 'riict_servicedesk_category' );
		$users      = self::get_agent_users();
		?>
		<div class="wrap riict-servicedesk-admin">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<?php if ( $message ) : ?>
				<div class="notice <?php echo $saved ? 'notice-success' : 'notice-error'; ?> is-dismissible">
					<p><?php echo esc_html( $message ); ?></p>
				</div>
			<?php endif; ?>

			<form method="post">
				<?php wp_nonce_field( 'riict_servicedesk_admin_create_ticket', 'riict_servicedesk_admin_nonce' ); ?>

				<table class="form-table">
					<tr>
						<th><label for="riict_servicedesk_title"><?php esc_html_e( 'Title', 'riict-servicedesk' ); ?> *</label></th>
						<td><input type="text" name="riict_servicedesk_title" id="riict_servicedesk_title" class="regular-text" required></td>
					</tr>
					<tr>
						<th><label for="riict_servicedesk_status"><?php esc_html_e( 'Status', 'riict-servicedesk' ); ?></label></th>
						<td>
							<select name="riict_servicedesk_status" id="riict_servicedesk_status">
								<?php foreach ( $statuses as $st ) : ?>
									<option value="<?php echo esc_attr( $st->slug ); ?>" <?php selected( $st->slug, riict_servicedesk_get_option( 'default_status' ) ); ?>>
										<?php echo esc_html( $st->name ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th><label for="riict_servicedesk_priority"><?php esc_html_e( 'Priority', 'riict-servicedesk' ); ?></label></th>
						<td>
							<select name="riict_servicedesk_priority" id="riict_servicedesk_priority">
								<?php foreach ( $priorities as $pr ) : ?>
									<option value="<?php echo esc_attr( $pr->slug ); ?>" <?php selected( $pr->slug, riict_servicedesk_get_option( 'default_priority' ) ); ?>>
										<?php echo esc_html( $pr->name ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th><label for="riict_servicedesk_category"><?php esc_html_e( 'Category', 'riict-servicedesk' ); ?></label></th>
						<td>
							<select name="riict_servicedesk_category" id="riict_servicedesk_category">
								<option value=""><?php esc_html_e( '-- None --', 'riict-servicedesk' ); ?></option>
								<?php foreach ( $categories as $cat ) : ?>
									<option value="<?php echo esc_attr( $cat->slug ); ?>"><?php echo esc_html( $cat->name ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th><label for="riict_servicedesk_assigned"><?php esc_html_e( 'Assigned to', 'riict-servicedesk' ); ?></label></th>
						<td>
							<select name="riict_servicedesk_assigned" id="riict_servicedesk_assigned">
								<option value="0"><?php esc_html_e( '-- Unassigned --', 'riict-servicedesk' ); ?></option>
								<?php foreach ( $users as $user ) : ?>
									<option value="<?php echo esc_attr( $user->ID ); ?>"><?php echo esc_html( $user->display_name ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th><label><?php esc_html_e( 'Description', 'riict-servicedesk' ); ?> *</label></th>
						<td>
							<?php
							riict_servicedesk_editor(
								'',
								'riict_servicedesk_admin_ticket_content',
								array(
									'textarea_name' => 'riict_servicedesk_content',
									'context'       => 'admin',
									'height'        => '460px',
								)
							);
							?>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Create ticket', 'riict-servicedesk' ), 'primary', 'riict_servicedesk_admin_create_ticket' ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Legt ein Ticket aus den POST-Daten an.
	 *
	 * @return int|WP_Error Ticket-ID oder Fehler.
	 */
	private function create_ticket_from_post() {
		// phpcs:disable WordPress.Security.NonceVerification -- Wird nur aus render_new_ticket_page() aufgerufen, die zuvor check_admin_referer() ausführt.
		$title   = isset( $_POST['riict_servicedesk_title'] ) ? sanitize_text_field( wp_unslash( $_POST['riict_servicedesk_title'] ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Die Bereinigung übernimmt riict_servicedesk_sanitize_content() in derselben Zeile.
		$content = isset( $_POST['riict_servicedesk_content'] ) ? riict_servicedesk_sanitize_content( wp_unslash( $_POST['riict_servicedesk_content'] ) ) : '';

		if ( '' === $title ) {
			return new WP_Error( 'riict_servicedesk_no_title', __( 'Please enter a title.', 'riict-servicedesk' ) );
		}

		$status   = isset( $_POST['riict_servicedesk_status'] ) ? sanitize_key( wp_unslash( $_POST['riict_servicedesk_status'] ) ) : '';
		$priority = isset( $_POST['riict_servicedesk_priority'] ) ? sanitize_key( wp_unslash( $_POST['riict_servicedesk_priority'] ) ) : '';
		$category = isset( $_POST['riict_servicedesk_category'] ) ? sanitize_key( wp_unslash( $_POST['riict_servicedesk_category'] ) ) : '';
		$assigned = isset( $_POST['riict_servicedesk_assigned'] ) ? absint( $_POST['riict_servicedesk_assigned'] ) : 0;

		if ( ! RIICT_Servicedesk_Taxonomies::term_slug_exists( $status, 'riict_servicedesk_status' ) ) {
			$status = riict_servicedesk_get_option( 'default_status' );
		}
		if ( ! RIICT_Servicedesk_Taxonomies::term_slug_exists( $priority, 'riict_servicedesk_priority' ) ) {
			$priority = riict_servicedesk_get_option( 'default_priority' );
		}

		$post_id = wp_insert_post(
			array(
				'post_title'   => $title,
				'post_content' => $content,
				'post_status'  => 'publish',
				'post_type'    => 'post',
				'post_author'  => get_current_user_id(),
				// Keine WordPress-Kommentare auf Vorgängen; die Unterhaltung
				// läuft über die Antworten des Plugins.
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		update_post_meta( $post_id, RIICT_Servicedesk_Meta_Boxes::META_IS_TICKET, '1' );

		RIICT_Servicedesk_Taxonomies::set_term( $post_id, $status, 'riict_servicedesk_status' );
		RIICT_Servicedesk_Taxonomies::set_term( $post_id, $priority, 'riict_servicedesk_priority' );

		if ( $category && RIICT_Servicedesk_Taxonomies::term_slug_exists( $category, 'riict_servicedesk_category' ) ) {
			RIICT_Servicedesk_Taxonomies::set_term( $post_id, $category, 'riict_servicedesk_category' );
		}

		if ( $assigned && user_can( $assigned, 'edit_posts' ) ) {
			update_post_meta( $post_id, RIICT_Servicedesk_Meta_Boxes::META_ASSIGNED, $assigned );
			do_action( 'riict_servicedesk_ticket_assigned', $post_id, $assigned, 0 );
		}

		do_action( 'riict_servicedesk_ticket_created', $post_id );

		return (int) $post_id;
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/* =========================================================
	   SEITE: ARCHIV
	   ========================================================= */

	public function render_archive_page() {
		// phpcs:disable WordPress.Security.NonceVerification -- Nur die Seitenzahl aus der URL.
		if ( ! current_user_can( 'riict_servicedesk_view_tickets' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'riict-servicedesk' ) );
		}

		$paged    = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$base_url = admin_url( 'admin.php?page=servicedesk-archive' );

		$args = array(
			'post_type'      => 'post',
			'post_status'    => 'any',
			'posts_per_page' => 20,
			'paged'          => $paged,
			'tax_query'      => array(
				array(
					'taxonomy' => 'riict_servicedesk_status',
					'field'    => 'slug',
					'terms'    => 'archiviert',
				),
			),
		);

		if ( ! riict_servicedesk_is_agent() ) {
			$ids              = RIICT_Servicedesk_Frontend::get_own_ticket_ids( get_current_user_id() );
			$args['post__in'] = $ids ? $ids : array( 0 );
		}

		$query = new WP_Query( $args );
		?>
		<div class="wrap riict-servicedesk-admin">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th style="width:70px;"><?php esc_html_e( 'ID', 'riict-servicedesk' ); ?></th>
						<th><?php esc_html_e( 'Title', 'riict-servicedesk' ); ?></th>
						<th style="width:130px;"><?php esc_html_e( 'Author', 'riict-servicedesk' ); ?></th>
						<th style="width:110px;"><?php esc_html_e( 'Priority', 'riict-servicedesk' ); ?></th>
						<th style="width:130px;"><?php esc_html_e( 'Category', 'riict-servicedesk' ); ?></th>
						<th style="width:130px;"><?php esc_html_e( 'Assignee', 'riict-servicedesk' ); ?></th>
						<th style="width:110px;"><?php esc_html_e( 'Date', 'riict-servicedesk' ); ?></th>
						<th style="width:100px;"><?php esc_html_e( 'Actions', 'riict-servicedesk' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( $query->have_posts() ) : ?>
					<?php
					while ( $query->have_posts() ) :
						$query->the_post();
						$ticket_id = get_the_ID();
						$assigned  = (int) get_post_meta( $ticket_id, RIICT_Servicedesk_Meta_Boxes::META_ASSIGNED, true );
						?>
						<tr>
							<td>#<?php echo (int) $ticket_id; ?></td>
							<td><strong><?php echo esc_html( get_the_title() ); ?></strong></td>
							<td><?php echo esc_html( get_the_author() ? get_the_author() : __( 'Guest', 'riict-servicedesk' ) ); ?></td>
							<td><?php self::term_badge( $ticket_id, 'riict_servicedesk_priority', 'riict-servicedesk-priority' ); ?></td>
							<td><?php self::term_badge( $ticket_id, 'riict_servicedesk_category', 'riict-servicedesk-tag' ); ?></td>
							<td>
								<?php
								$user = $assigned ? get_user_by( 'id', $assigned ) : false;
								echo $user ? esc_html( $user->display_name ) : '&mdash;';
								?>
							</td>
							<td><?php echo esc_html( get_the_date() ); ?></td>
							<td>
								<a href="<?php echo esc_url( (string) get_permalink( $ticket_id ) ); ?>" target="_blank" rel="noopener">
									<?php esc_html_e( 'View', 'riict-servicedesk' ); ?>
								</a>
							</td>
						</tr>
					<?php endwhile; ?>
				<?php else : ?>
					<tr><td colspan="8"><?php esc_html_e( 'There are no archived tickets.', 'riict-servicedesk' ); ?></td></tr>
				<?php endif; ?>
				</tbody>
			</table>

			<?php
			$this->render_pagination( $query, $base_url, $paged );
			wp_reset_postdata();
			?>
		</div>
		<?php
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/* =========================================================
	   STATUSWECHSEL (admin-post.php)
	   ========================================================= */

	public function handle_status_change() {
		$ticket_id = isset( $_POST['riict_servicedesk_ticket_id'] ) ? absint( $_POST['riict_servicedesk_ticket_id'] ) : 0;

		check_admin_referer( 'riict_servicedesk_change_status_' . $ticket_id, 'riict_servicedesk_status_nonce' );

		$redirect = isset( $_POST['riict_servicedesk_redirect'] )
			? esc_url_raw( wp_unslash( $_POST['riict_servicedesk_redirect'] ) )
			: admin_url( 'admin.php?page=servicedesk' );

		// Rechteprüfung pro Ticket – nicht nur global "edit_posts".
		if ( ! $ticket_id || ! current_user_can( 'edit_post', $ticket_id ) ) {
			wp_safe_redirect( add_query_arg( 'riict_servicedesk_error', 'denied', $redirect ) );
			exit;
		}

		$new_status = isset( $_POST['riict_servicedesk_new_status'] ) ? sanitize_key( wp_unslash( $_POST['riict_servicedesk_new_status'] ) ) : '';

		$result = RIICT_Servicedesk_Workflow::change_status( $ticket_id, $new_status );

		$arg = is_wp_error( $result )
			? array( 'riict_servicedesk_error' => 'transition' )
			: array( 'riict_servicedesk_updated' => 'status' );

		wp_safe_redirect( add_query_arg( $arg, $redirect ) );
		exit;
	}
}
