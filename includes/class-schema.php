<?php
/**
 * Zentrales Einstellungs-Schema.
 *
 * Backend und Frontend-Verwaltung rendern beide aus diesem Schema, damit sie
 * nicht auseinanderlaufen. Neue Optionen müssen nur hier ergänzt werden.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Schema {

	/**
	 * Alle Abschnitte mit ihren Feldern.
	 *
	 * @return array
	 */
	public static function sections() {
		$sections = array(

			'general' => array(
				'label'  => __( 'General', 'riict-servicedesk' ),
				'fields' => array(
					'default_status'      => array(
						'type'    => 'select',
						'label'   => __( 'Initial status', 'riict-servicedesk' ),
						'options' => array( __CLASS__, 'status_options' ),
					),
					'default_priority'    => array(
						'type'    => 'select',
						'label'   => __( 'Default priority', 'riict-servicedesk' ),
						'options' => array( __CLASS__, 'priority_options' ),
					),
					'allow_replies'       => array(
						'type'  => 'bool',
						'label' => __( 'Allow conversation', 'riict-servicedesk' ),
						'help'  => __( 'Replies and internal notes right on the ticket.', 'riict-servicedesk' ),
					),
					'allow_guest_tickets' => array(
						'type'  => 'bool',
						'label' => __( 'Allow guest tickets', 'riict-servicedesk' ),
						'help'  => __( 'Visitors who are not logged in may create tickets and give an email address for it.', 'riict-servicedesk' ),
					),
					'use_builder'         => array(
						'type'     => 'bool',
						'label'    => __( 'Use Frontend Page Builder as the editor', 'riict-servicedesk' ),
						'help'     => __( 'Only takes effect while the "Frontend Page Builder" plugin is active.', 'riict-servicedesk' ),
						'disabled' => array( __CLASS__, 'builder_missing' ),
					),
				),
			),

			'brand' => array(
				'label'  => __( 'Appearance', 'riict-servicedesk' ),
				'fields' => array(
					'brand_name'   => array(
						'type'        => 'text',
						'label'       => __( 'Display name', 'riict-servicedesk' ),
						'placeholder' => 'RIICT Servicedesk',
						'help'        => __( 'Appears in the back-end menu, on the administration pages and as the sender name, as long as nothing of your own is entered there.', 'riict-servicedesk' ),
					),
					'post_columns' => array(
						'type'  => 'bool',
						'label' => __( 'Show ticket columns in the post list', 'riict-servicedesk' ),
						'help'  => __( 'Off: nothing of this plugin is visible under Posts. On: the post list gains columns for type, status, priority and assignee as well as a ticket filter.', 'riict-servicedesk' ),
					),
					'post_metabox' => array(
						'type'  => 'bool',
						'label' => __( 'Offer ticket fields on every post', 'riict-servicedesk' ),
						'help'  => __( 'Off: the "Ticket data" box only appears on posts that already are records. On: on ordinary posts as well, so they can be turned into records.', 'riict-servicedesk' ),
					),
				),
			),

			'access' => array(
				'label'  => __( 'Access & protection', 'riict-servicedesk' ),
				'fields' => array(
					'customer_scope' => array(
						'type'    => 'select',
						'label'   => __( 'Visibility for non-agents', 'riict-servicedesk' ),
						'options' => array(
							'own' => __( 'Own and assigned tickets only', 'riict-servicedesk' ),
							'all' => __( 'Every ticket (for internal teams only)', 'riict-servicedesk' ),
						),
					),
					'hide_from_blog' => array(
						'type'  => 'bool',
						'label' => __( 'Hide tickets from the blog, the feed, search and the archives', 'riict-servicedesk' ),
					),
					'protect_rest'   => array(
						'type'  => 'bool',
						'label' => __( 'Protect the REST API, the sitemap and oEmbed', 'riict-servicedesk' ),
						'help'  => __( 'Without this option /wp-json/wp/v2/posts hands ticket content to anybody.', 'riict-servicedesk' ),
					),
					'lock_customers' => array(
						'type'  => 'bool',
						'label' => __( 'Keep customers out of wp-admin', 'riict-servicedesk' ),
					),
					'guest_links'    => array(
						'type'  => 'bool',
						'label' => __( 'Signed access links for guests', 'riict-servicedesk' ),
					),
					'honeypot'       => array(
						'type'  => 'bool',
						'label' => __( 'Spam protection in the form', 'riict-servicedesk' ),
					),
					'rate_limit'     => array(
						'type'  => 'number',
						'label' => __( 'Records per hour and user', 'riict-servicedesk' ),
						'min'   => 0,
						'max'   => 100,
						'help'  => __( '0 switches the throttle off. Agents are exempt.', 'riict-servicedesk' ),
					),
				),
			),

			'users' => array(
				'label'  => __( 'Users & LDAP', 'riict-servicedesk' ),
				'fields' => array(
					'auto_role'        => array(
						'type'    => 'select',
						'label'   => __( 'Role for newly created users', 'riict-servicedesk' ),
						'options' => array( __CLASS__, 'auto_role_options' ),
						'help'    => __( 'Applies to every new account, so to the first login through LDAP or SSO as well. Existing roles are never overwritten.', 'riict-servicedesk' ),
					),
					'agent_capability' => array(
						'type'    => 'select',
						'label'   => __( 'Who counts as an agent?', 'riict-servicedesk' ),
						'options' => array(
							'riict_servicedesk_view_tickets'    => __( 'Servicedesk agent and above (recommended)', 'riict-servicedesk' ),
							'edit_others_posts'  => __( 'Editor and above (the behaviour before version 2.2)', 'riict-servicedesk' ),
							'manage_options'     => __( 'Administrators only', 'riict-servicedesk' ),
						),
					),
					'match_by_email'   => array(
						'type'  => 'bool',
						'label' => __( 'Match the sender\'s email address to a user', 'riict-servicedesk' ),
						'help'  => __( 'Attributes inbound mail to the user account with the same address – that way LDAP users end up as the reporter on the ticket automatically.', 'riict-servicedesk' ),
					),
				),
			),

			'records' => array(
				'label'  => __( 'Record types', 'riict-servicedesk' ),
				'fields' => array(
					'requests_enabled'  => array(
						'type'  => 'bool',
						'label' => __( 'Enable service requests', 'riict-servicedesk' ),
						'help'  => __( 'Shows the service catalogue and the statuses that belong to it.', 'riict-servicedesk' ),
					),
					'changes_enabled'   => array(
						'type'  => 'bool',
						'label' => __( 'Enable change management', 'riict-servicedesk' ),
						'help'  => __( 'Shows the change form, the change calendar and the freeze periods.', 'riict-servicedesk' ),
					),
					'problems_enabled'  => array(
						'type'  => 'bool',
						'label' => __( 'Enable problem management', 'riict-servicedesk' ),
						'help'  => __( 'Lets the team collect several incidents under one common cause, publish a workaround and resolve them together. Only agents can create a problem.', 'riict-servicedesk' ),
					),
					'default_approver'  => array(
						'type'    => 'select',
						'label'   => __( 'Default approver', 'riict-servicedesk' ),
						'options' => array( __CLASS__, 'user_options' ),
						'help'    => __( 'Applies when neither the catalogue item nor the category names an approver.', 'riict-servicedesk' ),
					),
					'approval_reminder' => array(
						'type'  => 'bool',
						'label' => __( 'Notify approvers by email', 'riict-servicedesk' ),
					),
				),
			),

			'automation' => array(
				'label'  => __( 'Automation', 'riict-servicedesk' ),
				'fields' => array(
					'auto_close_days'   => array(
						'type'  => 'number',
						'label' => __( 'Resolved → Closed after (days)', 'riict-servicedesk' ),
						'min'   => 1,
						'max'   => 365,
					),
					'auto_archive_days' => array(
						'type'  => 'number',
						'label' => __( 'Closed → Archived after (days)', 'riict-servicedesk' ),
						'min'   => 1,
						'max'   => 365,
					),
				),
			),

			'sla' => array(
				'label'  => __( 'Due dates', 'riict-servicedesk' ),
				'fields' => array(
					'sla_targets' => array(
						'type'  => 'sla_targets',
						'label' => __( 'Resolution target per priority', 'riict-servicedesk' ),
						'help'  => __( 'Hours from the moment a record arrives. 0 means no target — the record then never counts as overdue. Plain calendar time: no business hours, no pause while waiting for the customer.', 'riict-servicedesk' ),
					),
					'sla_digest'  => array(
						'type'  => 'bool',
						'label' => __( 'Daily email about overdue records', 'riict-servicedesk' ),
						'help'  => __( 'One message per assignee listing their overdue records, not one message per record. Records without an assignee go to the group address.', 'riict-servicedesk' ),
					),
				),
			),

			'api' => array(
				'label'  => __( 'Interface for monitoring systems', 'riict-servicedesk' ),
				'fields' => array(
					'api_enabled'  => array(
						'type'  => 'bool',
						'label' => __( 'Enable the interface', 'riict-servicedesk' ),
						'help'  => __( 'Lets Zabbix, Checkmk and the like open an incident, append to it and resolve it again. Without a key nothing gets through, even when this is on.', 'riict-servicedesk' ),
					),
					'api_keys'     => array(
						'type'  => 'api_keys',
						'label' => __( 'Keys', 'riict-servicedesk' ),
					),
					'api_author'   => array(
						'type'    => 'select',
						'label'   => __( 'Reporter for records from monitoring', 'riict-servicedesk' ),
						'options' => array( __CLASS__, 'user_options' ),
						'help'    => __( 'Applies when the monitoring system sends no email address. Without one the record has no reporter and only agents see it.', 'riict-servicedesk' ),
					),
					'api_category' => array(
						'type'    => 'select',
						'label'   => __( 'Category for records from monitoring', 'riict-servicedesk' ),
						'options' => array( __CLASS__, 'category_options' ),
					),
				),
			),

			'notifications' => array(
				'label'  => __( 'Notifications', 'riict-servicedesk' ),
				'fields' => array(
					'notifications' => array(
						'type'  => 'bool',
						'label' => __( 'Send emails', 'riict-servicedesk' ),
						'help'  => __( 'On a new ticket, a status change, an assignment and a reply.', 'riict-servicedesk' ),
					),
					'notify_email'  => array(
						'type'  => 'email',
						'label' => __( 'Group address', 'riict-servicedesk' ),
						'help'  => __( 'Leave empty to notify every agent.', 'riict-servicedesk' ),
					),
					'from_name'     => array(
						'type'  => 'text',
						'label' => __( 'Sender name', 'riict-servicedesk' ),
						'help'  => __( 'Leave empty for the WordPress default.', 'riict-servicedesk' ),
					),
					'from_email'    => array(
						'type'  => 'email',
						'label' => __( 'Sender address', 'riict-servicedesk' ),
						'help'  => __( 'Should match the mailbox used for inbound mail so that replies arrive.', 'riict-servicedesk' ),
					),
				),
			),

			'attachments' => array(
				'label'  => __( 'Attachments', 'riict-servicedesk' ),
				'fields' => array(
					'attachments'     => array(
						'type'  => 'bool',
						'label' => __( 'Allow file attachments', 'riict-servicedesk' ),
					),
					'max_upload_size' => array(
						'type'  => 'number',
						'label' => __( 'Maximum file size (MB)', 'riict-servicedesk' ),
						'min'   => 1,
						'max'   => 512,
						'help'  => array( __CLASS__, 'upload_limit_help' ),
					),
					'max_files'       => array(
						'type'  => 'number',
						'label' => __( 'Files per record', 'riict-servicedesk' ),
						'min'   => 1,
						'max'   => 20,
					),
					'allowed_types'   => array(
						'type'  => 'text',
						'label' => __( 'Allowed extensions', 'riict-servicedesk' ),
						'help'  => __( 'Separated by commas. Never include executable formats (php, js, svg, html).', 'riict-servicedesk' ),
					),
				),
			),

			'mail' => array(
				'label'  => __( 'Inbound mail', 'riict-servicedesk' ),
				'fields' => array(
					'mail_enabled'     => array(
						'type'     => 'bool',
						'label'    => __( 'Accept tickets by email', 'riict-servicedesk' ),
						'help'     => array( __CLASS__, 'imap_help' ),
						'disabled' => array( __CLASS__, 'imap_missing' ),
					),
					'mail_host'        => array(
						'type'        => 'text',
						'label'       => __( 'Server', 'riict-servicedesk' ),
						'placeholder' => 'imap.example.com',
					),
					'mail_port'        => array(
						'type'  => 'number',
						'label' => __( 'Port', 'riict-servicedesk' ),
						'min'   => 1,
						'max'   => 65535,
					),
					'mail_encryption'  => array(
						'type'    => 'select',
						'label'   => __( 'Encryption', 'riict-servicedesk' ),
						'options' => array(
							'ssl'  => __( 'SSL/TLS (port 993)', 'riict-servicedesk' ),
							'tls'  => __( 'STARTTLS (port 143)', 'riict-servicedesk' ),
							'none' => __( 'None (not recommended)', 'riict-servicedesk' ),
						),
					),
					'mail_novalidate'  => array(
						'type'  => 'bool',
						'label' => __( 'Do not verify the certificate', 'riict-servicedesk' ),
						'help'  => __( 'For internal servers with a self-signed certificate only.', 'riict-servicedesk' ),
					),
					'mail_user'        => array(
						'type'  => 'text',
						'label' => __( 'User name', 'riict-servicedesk' ),
					),
					'mail_password'    => array(
						'type'  => 'password',
						'label' => __( 'Password', 'riict-servicedesk' ),
						'help'  => __( 'Stored encrypted. Because it is needed in clear text, the encryption is reversible – use a dedicated mailbox with a password of its own.', 'riict-servicedesk' ),
					),
					'mail_folder'      => array(
						'type'  => 'text',
						'label' => __( 'Folder', 'riict-servicedesk' ),
						'help'  => __( 'Usually INBOX.', 'riict-servicedesk' ),
					),
					'mail_action'      => array(
						'type'    => 'select',
						'label'   => __( 'After processing', 'riict-servicedesk' ),
						'options' => array(
							'read'   => __( 'Mark as read', 'riict-servicedesk' ),
							'move'   => __( 'Move to a folder', 'riict-servicedesk' ),
							'delete' => __( 'Delete', 'riict-servicedesk' ),
						),
					),
					'mail_move_folder' => array(
						'type'  => 'text',
						'label' => __( 'Target folder when moving', 'riict-servicedesk' ),
					),
					'mail_interval'    => array(
						'type'    => 'select',
						'label'   => __( 'Fetch interval', 'riict-servicedesk' ),
						'options' => array(
							'riict_servicedesk_5min'  => __( 'Every 5 minutes', 'riict-servicedesk' ),
							'riict_servicedesk_15min' => __( 'Every 15 minutes', 'riict-servicedesk' ),
							'hourly'   => __( 'Hourly', 'riict-servicedesk' ),
						),
						'help'    => __( 'Requires a cron that runs reliably – on a site with few visits please set up a system cron.', 'riict-servicedesk' ),
					),
					'mail_max_per_run' => array(
						'type'  => 'number',
						'label' => __( 'Mails per run', 'riict-servicedesk' ),
						'min'   => 1,
						'max'   => 200,
					),
					'mail_unknown'     => array(
						'type'    => 'select',
						'label'   => __( 'Unknown senders', 'riict-servicedesk' ),
						'options' => array(
							'guest'  => __( 'Create as a guest ticket', 'riict-servicedesk' ),
							'reject' => __( 'Discard', 'riict-servicedesk' ),
						),
						'help'    => __( 'The plugin never creates WordPress accounts. With LDAP in place "Discard" or "As a guest" keeps the directory as the only source of accounts.', 'riict-servicedesk' ),
					),
					'mail_category'    => array(
						'type'    => 'select',
						'label'   => __( 'Category for mail tickets', 'riict-servicedesk' ),
						'options' => array( __CLASS__, 'category_options' ),
					),
					'mail_strip_quotes' => array(
						'type'  => 'bool',
						'label' => __( 'Strip the quoted history from replies', 'riict-servicedesk' ),
					),
				),
			),
		);

		/**
		 * Einstellungs-Schema filtern.
		 *
		 * @param array $sections Abschnitte.
		 */
		return apply_filters( 'riict_servicedesk_settings_schema', $sections );
	}

	/**
	 * Flache Liste aller Felder: Schlüssel => Definition.
	 *
	 * @return array
	 */
	public static function fields() {
		$fields = array();

		foreach ( self::sections() as $section ) {
			foreach ( $section['fields'] as $key => $field ) {
				$fields[ $key ] = $field;
			}
		}

		return $fields;
	}

	/* =========================================================
	   DYNAMISCHE OPTIONEN & HINWEISE
	   ========================================================= */

	public static function status_options() {
		return self::term_options( 'riict_servicedesk_status' );
	}

	public static function priority_options() {
		return self::term_options( 'riict_servicedesk_priority' );
	}

	public static function category_options() {
		return array( '' => __( '-- None --', 'riict-servicedesk' ) ) + self::term_options( 'riict_servicedesk_category' );
	}

	private static function term_options( $taxonomy ) {
		$options = array();

		foreach ( RIICT_Servicedesk_Taxonomies::get_terms_safe( $taxonomy ) as $term ) {
			$options[ $term->slug ] = $term->name;
		}

		return $options;
	}

	public static function user_options() {
		$options = array( '' => __( '-- Nobody --', 'riict-servicedesk' ) );

		foreach ( RIICT_Servicedesk_Users::list_users( '', 200 ) as $user ) {
			$options[ (string) $user->ID ] = $user->display_name;
		}

		return $options;
	}

	public static function auto_role_options() {
		$options = array( '' => __( '-- WordPress default --', 'riict-servicedesk' ) );

		foreach ( wp_roles()->get_names() as $slug => $name ) {
			$options[ $slug ] = translate_user_role( $name );
		}

		return $options;
	}

	public static function builder_missing() {
		return ! function_exists( 'fpb_editor' );
	}

	public static function imap_missing() {
		return ! function_exists( 'imap_open' );
	}

	public static function imap_help() {
		if ( self::imap_missing() ) {
			return __( 'The PHP extension "imap" is not installed on this server. Please ask your host to enable it.', 'riict-servicedesk' );
		}

		return __( 'Polls a mailbox at regular intervals. Replies to notifications end up on the right ticket, new mails become new tickets.', 'riict-servicedesk' );
	}

	public static function upload_limit_help() {
		return sprintf(
			/* translators: %s: the server limit */
			__( 'The server limit is currently %s and cannot be exceeded here.', 'riict-servicedesk' ),
			size_format( wp_max_upload_size() )
		);
	}

	/* =========================================================
	   SONDERFELDER
	   ========================================================= */

	/**
	 * Feldtypen, die sich nicht als einfaches Eingabefeld darstellen lassen.
	 *
	 * Beide Oberflächen – Backend und Frontend – geben sie an diese Klasse ab,
	 * damit die Darstellung nicht zweimal gepflegt werden muss.
	 *
	 * @return string[]
	 */
	public static function widget_types() {
		return array( 'sla_targets', 'api_keys' );
	}

	/**
	 * Ist dieser Feldtyp ein Sonderfeld?
	 *
	 * @param string $type Typ.
	 * @return bool
	 */
	public static function is_widget( $type ) {
		return in_array( $type, self::widget_types(), true );
	}

	/**
	 * Gibt ein Sonderfeld aus.
	 *
	 * @param string $type Typ.
	 */
	public static function render_widget( $type ) {
		if ( 'sla_targets' === $type ) {
			self::render_sla_targets();

			return;
		}

		if ( 'api_keys' === $type ) {
			RIICT_Servicedesk_Api::render_key_manager();
		}
	}

	/**
	 * Eine Stundenangabe je Priorität.
	 */
	private static function render_sla_targets() {
		$targets = RIICT_Servicedesk_Sla::targets();
		?>
		<div class="riict-servicedesk-target-grid">
			<?php foreach ( RIICT_Servicedesk_Taxonomies::term_options( 'riict_servicedesk_priority' ) as $slug => $label ) : ?>
				<?php $id = 'riict-servicedesk-target-' . $slug; ?>
				<div class="riict-servicedesk-target-row">
					<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
					<input type="number"
					       name="sla_targets[<?php echo esc_attr( $slug ); ?>]"
					       id="<?php echo esc_attr( $id ); ?>"
					       value="<?php echo esc_attr( isset( $targets[ $slug ] ) ? $targets[ $slug ] : 0 ); ?>"
					       min="0"
					       max="8760"
					       class="riict-servicedesk-input-small">
					<span class="riict-servicedesk-muted"><?php esc_html_e( 'hours', 'riict-servicedesk' ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/* =========================================================
	   SPEICHERN
	   ========================================================= */

	/**
	 * Speichert alle Felder eines Abschnitts oder des gesamten Schemas.
	 *
	 * @param array       $input   Rohdaten (in der Regel $_POST).
	 * @param string|null $section Nur diesen Abschnitt speichern.
	 * @return string[] Liste der geänderten Schlüssel.
	 */
	public static function save( $input, $section = null ) {
		$sections = self::sections();
		$changed  = array();

		$targets = ( $section && isset( $sections[ $section ] ) )
			? array( $section => $sections[ $section ] )
			: $sections;

		foreach ( $targets as $data ) {
			foreach ( $data['fields'] as $key => $field ) {
				$old = riict_servicedesk_get_option( $key );
				$new = self::sanitize_field( $key, $field, $input );

				if ( null === $new ) {
					continue;
				}

				update_option( RIICT_SERVICEDESK_OPTION_PREFIX . $key, $new );

				// Nicht in Zeichenketten vergleichen: Felder wie die
				// Lösungsziele sind Arrays.
				if ( wp_json_encode( $old ) !== wp_json_encode( $new ) ) {
					$changed[] = $key;
				}
			}
		}

		// Schlüssel der Schnittstelle: anlegen und entfernen laufen über
		// eigene Felder desselben Formulars.
		if ( RIICT_Servicedesk_Api::handle_form( $input ) ) {
			$changed[] = 'api_keys';
		}

		/**
		 * Nach dem Speichern von Einstellungen.
		 *
		 * @param string[] $changed Geänderte Schlüssel.
		 */
		do_action( 'riict_servicedesk_settings_saved', $changed );

		return $changed;
	}

	/**
	 * Bereinigt einen einzelnen Wert.
	 *
	 * @param string $key   Feldschlüssel.
	 * @param array  $field Definition.
	 * @param array  $input Rohdaten.
	 * @return mixed|null null = nicht speichern.
	 */
	private static function sanitize_field( $key, $field, $input ) {
		$type = isset( $field['type'] ) ? $field['type'] : 'text';
		$raw  = isset( $input[ $key ] ) ? wp_unslash( $input[ $key ] ) : null;

		switch ( $type ) {
			case 'bool':
				return $raw ? '1' : '0';

			case 'sla_targets':
				if ( null === $raw ) {
					return null; // Abschnitt nicht abgeschickt – nichts leeren.
				}

				$targets = array();

				foreach ( (array) $raw as $slug => $hours ) {
					$slug = sanitize_key( (string) $slug );

					if ( '' === $slug ) {
						continue;
					}

					// Nicht absint(): das macht aus -5 eine 5 statt einer 0.
					$targets[ $slug ] = max( 0, min( 8760, (int) $hours ) );
				}

				return $targets;

			case 'api_keys':
				// Schlüssel entstehen und verschwinden über eigene Felder,
				// nicht über das Formularfeld selbst – siehe handle_form().
				return null;

			case 'number':
				$value = absint( $raw );
				$min   = isset( $field['min'] ) ? (int) $field['min'] : 0;
				$max   = isset( $field['max'] ) ? (int) $field['max'] : PHP_INT_MAX;

				return max( $min, min( $max, $value ) );

			case 'email':
				$value = sanitize_email( (string) $raw );

				return is_email( $value ) ? $value : '';

			case 'password':
				// Leeres Feld bedeutet "unverändert lassen".
				if ( null === $raw || '' === $raw ) {
					return null;
				}

				return RIICT_Servicedesk_Security::encrypt( (string) $raw );

			case 'select':
				$value   = sanitize_text_field( (string) $raw );
				$options = self::resolve( $field, 'options' );

				return array_key_exists( $value, (array) $options ) ? $value : null;

			case 'text':
			default:
				if ( 'allowed_types' === $key ) {
					$list = array_filter(
						array_map(
							static function ( $ext ) {
								return strtolower( preg_replace( '/[^a-z0-9]/i', '', $ext ) );
							},
							explode( ',', (string) $raw )
						)
					);

					return implode( ',', array_unique( $list ) );
				}

				return sanitize_text_field( (string) $raw );
		}
	}

	/**
	 * Löst Callbacks in Felddefinitionen auf.
	 *
	 * @param array  $field Definition.
	 * @param string $key   Schlüssel.
	 * @return mixed
	 */
	public static function resolve( $field, $key ) {
		if ( ! isset( $field[ $key ] ) ) {
			return '';
		}

		$value = $field[ $key ];

		return is_callable( $value ) ? call_user_func( $value ) : $value;
	}
}
