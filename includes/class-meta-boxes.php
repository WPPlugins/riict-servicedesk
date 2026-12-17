<?php
/**
 * Meta-Boxen im Beitragseditor.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Meta_Boxes {

	const META_ASSIGNED  = '_riict_servicedesk_assigned_to';
	const META_DUE_DATE  = '_riict_servicedesk_due_date';
	const META_INTERNAL  = '_riict_servicedesk_internal_notes';
	const META_IS_TICKET = '_riict_servicedesk_is_ticket';

	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ), 10, 2 );
		add_action( 'save_post_post', array( $this, 'save_meta' ), 10, 2 );
		add_action( 'init', array( $this, 'register_meta' ) );
	}

	/**
	 * Meta-Felder registrieren (u. a. damit REST sie nicht ungeschützt ausliefert).
	 */
	public function register_meta() {
		$fields = array(
			self::META_IS_TICKET => 'string',
			self::META_DUE_DATE  => 'string',
			self::META_ASSIGNED  => 'integer',
		);

		foreach ( $fields as $key => $type ) {
			register_post_meta(
				'post',
				$key,
				array(
					'type'          => $type,
					'single'        => true,
					'show_in_rest'  => false,
					'auth_callback' => function ( $allowed, $meta_key, $post_id ) {
						return current_user_can( 'edit_post', $post_id );
					},
				)
			);
		}

		// Interne Notizen sind sensibel – niemals über REST.
		register_post_meta(
			'post',
			self::META_INTERNAL,
			array(
				'type'          => 'string',
				'single'        => true,
				'show_in_rest'  => false,
				'auth_callback' => '__return_false',
			)
		);
	}

	public function add_meta_boxes( $post_type, $post = null ) {
		if ( 'post' !== $post_type ) {
			return;
		}

		/*
		 * Standardmäßig erscheint die Box nur an Beiträgen, die bereits
		 * Vorgänge sind. Damit bleibt der normale Beitragseditor frei von
		 * Servicedesk-Feldern. Wer Beiträge nachträglich in Vorgänge
		 * umwandeln will, schaltet die Option "Ticket-Felder bei allen
		 * Beiträgen anbieten" ein.
		 */
		if ( ! riict_servicedesk_show_metabox_everywhere() ) {
			$is_ticket = $post instanceof WP_Post && riict_servicedesk_is_ticket( $post->ID );

			if ( ! $is_ticket ) {
				return;
			}
		}

		add_meta_box(
			'riict_servicedesk_ticket_data',
			sprintf(
				/* translators: %s: the plugin display name */
				__( '%s: record data', 'riict-servicedesk' ),
				riict_servicedesk_brand_name()
			),
			array( $this, 'render_ticket_data_box' ),
			'post',
			'side',
			'high',
			array( '__block_editor_compatible_meta_box' => true )
		);
	}

	public function render_ticket_data_box( $post ) {
		wp_nonce_field( 'riict_servicedesk_save_meta', 'riict_servicedesk_meta_nonce' );

		$assigned_to = get_post_meta( $post->ID, self::META_ASSIGNED, true );
		$due_date    = get_post_meta( $post->ID, self::META_DUE_DATE, true );
		$internal    = get_post_meta( $post->ID, self::META_INTERNAL, true );
		$is_ticket   = get_post_meta( $post->ID, self::META_IS_TICKET, true );

		$users = RIICT_Servicedesk_Admin::get_agent_users();
		?>
		<p>
			<label for="riict_servicedesk_is_ticket">
				<input type="checkbox" name="riict_servicedesk_is_ticket" id="riict_servicedesk_is_ticket" value="1" <?php checked( $is_ticket, '1' ); ?>>
				<?php esc_html_e( 'This post is a ticket', 'riict-servicedesk' ); ?>
			</label>
		</p>

		<p>
			<label for="riict_servicedesk_assigned_to"><?php esc_html_e( 'Assigned to:', 'riict-servicedesk' ); ?></label><br>
			<select name="riict_servicedesk_assigned_to" id="riict_servicedesk_assigned_to" style="width: 100%;">
				<option value="0"><?php esc_html_e( '-- Unassigned --', 'riict-servicedesk' ); ?></option>
				<?php foreach ( $users as $user ) : ?>
					<option value="<?php echo esc_attr( $user->ID ); ?>" <?php selected( (int) $assigned_to, (int) $user->ID ); ?>>
						<?php echo esc_html( $user->display_name ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</p>

		<p>
			<label for="riict_servicedesk_due_date"><?php esc_html_e( 'Due date:', 'riict-servicedesk' ); ?></label><br>
			<input type="date" name="riict_servicedesk_due_date" id="riict_servicedesk_due_date" value="<?php echo esc_attr( $due_date ); ?>" style="width: 100%;">
		</p>

		<p>
			<label for="riict_servicedesk_internal_notes"><?php esc_html_e( 'Internal notes:', 'riict-servicedesk' ); ?></label><br>
			<textarea name="riict_servicedesk_internal_notes" id="riict_servicedesk_internal_notes" rows="4" style="width: 100%;"><?php echo esc_textarea( $internal ); ?></textarea>
			<span class="description"><?php esc_html_e( 'Visible to agents only.', 'riict-servicedesk' ); ?></span>
		</p>
		<?php
	}

	/**
	 * Meta speichern.
	 *
	 * @param int     $post_id Post-ID.
	 * @param WP_Post $post    Post-Objekt.
	 */
	public function save_meta( $post_id, $post ) {
		if ( ! isset( $_POST['riict_servicedesk_meta_nonce'] ) ) {
			return; // Quick Edit, REST, Autosave etc. – nichts zu tun.
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['riict_servicedesk_meta_nonce'] ) ), 'riict_servicedesk_save_meta' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Revisionen nicht mitschreiben.
		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$was_ticket = '1' === (string) get_post_meta( $post_id, self::META_IS_TICKET, true );
		$is_ticket  = isset( $_POST['riict_servicedesk_is_ticket'] ) ? '1' : '';

		update_post_meta( $post_id, self::META_IS_TICKET, $is_ticket );

		// Frisch zum Ticket erklärt und noch kein Status? Startstatus setzen.
		if ( '1' === $is_ticket && ! $was_ticket && ! riict_servicedesk_get_status_slug( $post_id ) ) {
			RIICT_Servicedesk_Taxonomies::set_term( $post_id, riict_servicedesk_get_option( 'default_status' ), 'riict_servicedesk_status' );
		}

		$old_assigned = (int) get_post_meta( $post_id, self::META_ASSIGNED, true );

		if ( isset( $_POST['riict_servicedesk_assigned_to'] ) ) {
			$assigned = absint( $_POST['riict_servicedesk_assigned_to'] );
			update_post_meta( $post_id, self::META_ASSIGNED, $assigned );

			if ( $assigned && $assigned !== $old_assigned ) {
				do_action( 'riict_servicedesk_ticket_assigned', $post_id, $assigned, $old_assigned );
			}
		}

		if ( isset( $_POST['riict_servicedesk_due_date'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Die Bereinigung übernimmt riict_servicedesk_sanitize_date().
			update_post_meta( $post_id, self::META_DUE_DATE, riict_servicedesk_sanitize_date( wp_unslash( $_POST['riict_servicedesk_due_date'] ) ) );
		}

		if ( isset( $_POST['riict_servicedesk_internal_notes'] ) ) {
			update_post_meta( $post_id, self::META_INTERNAL, sanitize_textarea_field( wp_unslash( $_POST['riict_servicedesk_internal_notes'] ) ) );
		}
	}
}
