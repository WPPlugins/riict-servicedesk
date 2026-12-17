<?php
/**
 * Genehmigungen für Service Requests und Changes.
 *
 * Der Genehmiger wird pro Kategorie hinterlegt; Katalogeinträge können einen
 * eigenen Genehmiger mitbringen, der Vorrang hat. Beim Einreichen wird der
 * ermittelte Genehmiger am Vorgang festgeschrieben, damit eine spätere
 * Umkonfiguration laufende Genehmigungen nicht verschiebt.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Approvals {

	const META_APPROVER = '_riict_servicedesk_approver';
	const META_STATE    = '_riict_servicedesk_approval_state';
	const META_BY       = '_riict_servicedesk_approval_by';
	const META_DATE     = '_riict_servicedesk_approval_date';
	const META_COMMENT  = '_riict_servicedesk_approval_comment';

	/** Term-Meta an der Kategorie. */
	const TERM_APPROVER = '_riict_servicedesk_approver';

	const STATE_PENDING  = 'pending';
	const STATE_APPROVED = 'approved';
	const STATE_REJECTED = 'rejected';

	public function __construct() {
		add_shortcode( 'riict_servicedesk_approvals', array( $this, 'render_list' ) );
		add_action( 'template_redirect', array( $this, 'process' ), 6 );

		// Genehmigungspflichtige Vorgänge dürfen den Genehmigungsschritt
		// nicht per Statusauswahl überspringen.
		add_filter( 'riict_servicedesk_next_statuses', array( __CLASS__, 'restrict_statuses' ), 10, 4 );
		add_filter( 'riict_servicedesk_pre_change_status', array( __CLASS__, 'guard_status' ), 10, 5 );

		// Wird der Status von Hand auf "Genehmigung ausstehend" gesetzt, wird
		// die Genehmigung automatisch angefordert.
		add_action( 'riict_servicedesk_status_changed', array( __CLASS__, 'on_status_changed' ), 10, 3 );
	}

	/**
	 * Reagiert auf Statuswechsel.
	 *
	 * @param int    $ticket_id  Vorgangs-ID.
	 * @param string $new_status Neuer Status.
	 * @param string $old_status Alter Status.
	 */
	public static function on_status_changed( $ticket_id, $new_status, $old_status ) {
		if ( 'genehmigung' !== $new_status ) {
			return;
		}

		// request() setzt den Zustand vor dem Statuswechsel – dann ist hier
		// nichts mehr zu tun.
		if ( self::STATE_PENDING === self::get_state( $ticket_id ) ) {
			return;
		}

		self::mark_pending( $ticket_id );
	}

	/**
	 * Schreibt den Genehmigungszustand und protokolliert ihn.
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 * @return int Benutzer-ID des Genehmigers.
	 */
	private static function mark_pending( $ticket_id ) {
		$approver = self::resolve_approver( $ticket_id );

		update_post_meta( $ticket_id, self::META_APPROVER, $approver );
		update_post_meta( $ticket_id, self::META_STATE, self::STATE_PENDING );
		delete_post_meta( $ticket_id, self::META_BY );
		delete_post_meta( $ticket_id, self::META_DATE );
		delete_post_meta( $ticket_id, self::META_COMMENT );

		RIICT_Servicedesk_Comments::add_entry(
			$ticket_id,
			sprintf(
				/* translators: %s: approver name */
				__( 'Approval requested from %s.', 'riict-servicedesk' ),
				$approver ? self::user_name( $approver ) : __( 'unassigned', 'riict-servicedesk' )
			),
			RIICT_Servicedesk_Comments::TYPE_HISTORY
		);

		/**
		 * Nach dem Anfordern einer Genehmigung.
		 *
		 * @param int $ticket_id Vorgangs-ID.
		 * @param int $approver  Benutzer-ID des Genehmigers.
		 */
		do_action( 'riict_servicedesk_approval_requested', $ticket_id, $approver );

		return $approver;
	}

	/* =========================================================
	   GENEHMIGER ERMITTELN
	   ========================================================= */

	/**
	 * Genehmiger einer Kategorie.
	 *
	 * @param int $term_id Term-ID.
	 * @return int Benutzer-ID oder 0.
	 */
	public static function get_category_approver( $term_id ) {
		return absint( get_term_meta( absint( $term_id ), self::TERM_APPROVER, true ) );
	}

	/**
	 * Setzt den Genehmiger einer Kategorie.
	 *
	 * @param int $term_id Term-ID.
	 * @param int $user_id Benutzer-ID (0 entfernt die Zuordnung).
	 */
	public static function set_category_approver( $term_id, $user_id ) {
		$term_id = absint( $term_id );
		$user_id = absint( $user_id );

		if ( $user_id ) {
			update_term_meta( $term_id, self::TERM_APPROVER, $user_id );
		} else {
			delete_term_meta( $term_id, self::TERM_APPROVER );
		}
	}

	/**
	 * Ermittelt den zuständigen Genehmiger für einen Vorgang.
	 *
	 * Reihenfolge: Katalogeintrag, Kategorie, Standardgenehmiger aus den
	 * Einstellungen.
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 * @return int Benutzer-ID oder 0.
	 */
	public static function resolve_approver( $ticket_id ) {
		$ticket_id = absint( $ticket_id );

		// 1. Katalogeintrag.
		$item_id = (int) get_post_meta( $ticket_id, RIICT_Servicedesk_Catalog::META_ITEM, true );

		if ( $item_id ) {
			$approver = RIICT_Servicedesk_Catalog::get_approver( $item_id );

			if ( $approver ) {
				return $approver;
			}
		}

		// 2. Kategorie.
		$terms = get_the_terms( $ticket_id, 'riict_servicedesk_category' );

		if ( $terms && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$approver = self::get_category_approver( $term->term_id );

				if ( $approver ) {
					return $approver;
				}
			}
		}

		// 3. Standardgenehmiger.
		$default = absint( riict_servicedesk_get_option( 'default_approver' ) );

		/**
		 * Zuständigen Genehmiger überschreiben.
		 *
		 * @param int $approver  Benutzer-ID.
		 * @param int $ticket_id Vorgangs-ID.
		 */
		return absint( apply_filters( 'riict_servicedesk_resolve_approver', $default, $ticket_id ) );
	}

	/**
	 * Am Vorgang festgeschriebener Genehmiger.
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 * @return int
	 */
	public static function get_approver( $ticket_id ) {
		return absint( get_post_meta( absint( $ticket_id ), self::META_APPROVER, true ) );
	}

	/**
	 * Darf der aktuelle Benutzer diesen Vorgang genehmigen?
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 * @return bool
	 */
	public static function can_approve( $ticket_id ) {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		$user_id = get_current_user_id();

		// Der festgeschriebene Genehmiger darf immer.
		if ( self::get_approver( $ticket_id ) === $user_id ) {
			return true;
		}

		// Ein Genehmigungsrecht wirkt als Vertretung.
		return current_user_can( 'riict_servicedesk_approve' );
	}

	/* =========================================================
	   ZUSTAND
	   ========================================================= */

	/**
	 * Braucht der Vorgang überhaupt eine Genehmigung?
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 * @return bool
	 */
	public static function is_required( $ticket_id ) {
		$type   = RIICT_Servicedesk_Record_Types::get_type( $ticket_id );
		$config = RIICT_Servicedesk_Record_Types::get( $type );

		$required = ! empty( $config['needs_approval'] );

		// Katalogeinträge entscheiden ausdrücklich – ihre Einstellung gilt,
		// auch wenn kein Genehmiger zugeordnet ist (dann entscheiden Manager).
		$item_id = (int) get_post_meta( $ticket_id, RIICT_Servicedesk_Catalog::META_ITEM, true );

		if ( $item_id ) {
			$required = RIICT_Servicedesk_Catalog::needs_approval( $item_id );

			/** This filter is documented below. */
			return (bool) apply_filters( 'riict_servicedesk_approval_required', $required, $ticket_id, $type );
		}

		/*
		 * Ohne Katalogeintrag ist die Genehmigungspflicht nur dann sinnvoll,
		 * wenn überhaupt ein Genehmiger ermittelbar ist. Sonst bliebe jeder
		 * Vorgang in "Genehmigung ausstehend" hängen, obwohl niemand
		 * eingerichtet wurde.
		 */
		if ( $required && ! self::resolve_approver( $ticket_id ) ) {
			$required = false;
		}

		/**
		 * Genehmigungspflicht überschreiben.
		 *
		 * @param bool $required  Pflicht?
		 * @param int  $ticket_id Vorgangs-ID.
		 * @param string $type    Vorgangstyp.
		 */
		return (bool) apply_filters( 'riict_servicedesk_approval_required', $required, $ticket_id, $type );
	}

	/**
	 * Aktueller Genehmigungszustand.
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 * @return string pending|approved|rejected|'' (nicht angefordert)
	 */
	public static function get_state( $ticket_id ) {
		return (string) get_post_meta( absint( $ticket_id ), self::META_STATE, true );
	}

	/**
	 * Genehmigungsdaten für die Anzeige.
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 * @return array{state:string,approver:int,by:int,date:string,comment:string}
	 */
	public static function get_details( $ticket_id ) {
		$ticket_id = absint( $ticket_id );

		return array(
			'state'    => self::get_state( $ticket_id ),
			'approver' => self::get_approver( $ticket_id ),
			'by'       => absint( get_post_meta( $ticket_id, self::META_BY, true ) ),
			'date'     => (string) get_post_meta( $ticket_id, self::META_DATE, true ),
			'comment'  => (string) get_post_meta( $ticket_id, self::META_COMMENT, true ),
		);
	}

	/* =========================================================
	   AKTIONEN
	   ========================================================= */

	/**
	 * Fordert eine Genehmigung an und setzt den Vorgang auf "Genehmigung
	 * ausstehend".
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 * @return true|WP_Error
	 */
	public static function request( $ticket_id ) {
		$ticket_id = absint( $ticket_id );

		if ( ! $ticket_id ) {
			return new WP_Error( 'riict_servicedesk_no_ticket', __( 'Invalid record.', 'riict-servicedesk' ) );
		}

		// Zuerst den Zustand setzen, dann den Status wechseln – so erkennt der
		// Hook on_status_changed(), dass die Anforderung bereits erfasst ist.
		self::mark_pending( $ticket_id );

		$result = RIICT_Servicedesk_Workflow::change_status( $ticket_id, 'genehmigung' );

		if ( is_wp_error( $result ) ) {
			delete_post_meta( $ticket_id, self::META_STATE );

			return $result;
		}

		return true;
	}

	/**
	 * Genehmigt einen Vorgang.
	 *
	 * @param int    $ticket_id Vorgangs-ID.
	 * @param string $comment   Begründung.
	 * @return true|WP_Error
	 */
	public static function approve( $ticket_id, $comment = '' ) {
		return self::decide( $ticket_id, self::STATE_APPROVED, $comment );
	}

	/**
	 * Lehnt einen Vorgang ab.
	 *
	 * @param int    $ticket_id Vorgangs-ID.
	 * @param string $comment   Begründung.
	 * @return true|WP_Error
	 */
	public static function reject( $ticket_id, $comment = '' ) {
		return self::decide( $ticket_id, self::STATE_REJECTED, $comment );
	}

	/**
	 * Gemeinsame Entscheidungslogik.
	 *
	 * @param int    $ticket_id Vorgangs-ID.
	 * @param string $state     Zielzustand.
	 * @param string $comment   Begründung.
	 * @return true|WP_Error
	 */
	private static function decide( $ticket_id, $state, $comment ) {
		$ticket_id = absint( $ticket_id );

		if ( ! $ticket_id || ! riict_servicedesk_is_ticket( $ticket_id ) ) {
			return new WP_Error( 'riict_servicedesk_no_ticket', __( 'Invalid record.', 'riict-servicedesk' ) );
		}

		if ( ! self::can_approve( $ticket_id ) ) {
			return new WP_Error( 'riict_servicedesk_denied', __( 'You are not listed as an approver for this record.', 'riict-servicedesk' ) );
		}

		if ( self::STATE_PENDING !== self::get_state( $ticket_id ) ) {
			return new WP_Error( 'riict_servicedesk_not_pending', __( 'There is no approval pending for this record.', 'riict-servicedesk' ) );
		}

		$rejected = self::STATE_REJECTED === $state;
		$comment  = sanitize_textarea_field( $comment );

		if ( $rejected && '' === trim( $comment ) ) {
			return new WP_Error( 'riict_servicedesk_need_reason', __( 'Please give a reason when rejecting.', 'riict-servicedesk' ) );
		}

		// Erst den Status wechseln – scheitert das (z. B. wegen einer
		// Freeze-Periode), bleibt der Genehmigungszustand unverändert.
		$result = RIICT_Servicedesk_Workflow::change_status( $ticket_id, $rejected ? 'abgelehnt' : 'genehmigt' );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		update_post_meta( $ticket_id, self::META_STATE, $state );
		update_post_meta( $ticket_id, self::META_BY, get_current_user_id() );
		update_post_meta( $ticket_id, self::META_DATE, current_time( 'mysql' ) );
		update_post_meta( $ticket_id, self::META_COMMENT, $comment );

		$who = self::user_name( get_current_user_id() );

		$text = $rejected
			/* translators: %s: name */
			? sprintf( __( 'Rejected by %s.', 'riict-servicedesk' ), $who )
			/* translators: %s: name */
			: sprintf( __( 'Approved by %s.', 'riict-servicedesk' ), $who );

		if ( '' !== trim( $comment ) ) {
			$text .= "\n" . $comment;
		}

		RIICT_Servicedesk_Comments::add_entry( $ticket_id, $text, RIICT_Servicedesk_Comments::TYPE_HISTORY );

		/**
		 * Nach einer Genehmigungsentscheidung.
		 *
		 * @param int    $ticket_id Vorgangs-ID.
		 * @param string $state     approved|rejected.
		 * @param string $comment   Begründung.
		 */
		do_action( 'riict_servicedesk_approval_decided', $ticket_id, $state, $comment );

		return true;
	}

	/**
	 * Anzeigename eines Benutzers.
	 *
	 * @param int $user_id Benutzer-ID.
	 * @return string
	 */
	private static function user_name( $user_id ) {
		$user = get_userdata( absint( $user_id ) );

		return $user ? $user->display_name : __( 'System', 'riict-servicedesk' );
	}

	/* =========================================================
	   WORKFLOW-ABSICHERUNG
	   ========================================================= */

	/**
	 * Entfernt Status, die die Genehmigung überspringen würden.
	 *
	 * @param string[] $next      Folgestatus.
	 * @param int      $ticket_id Vorgangs-ID.
	 * @param string   $status    Aktueller Status.
	 * @param string   $type      Vorgangstyp.
	 * @return string[]
	 */
	public static function restrict_statuses( $next, $ticket_id, $status, $type ) {
		if ( ! self::is_required( $ticket_id ) ) {
			// Ohne Genehmigungspflicht ist der Genehmigungsschritt überflüssig.
			return array_values( array_diff( $next, array( 'genehmigung' ) ) );
		}

		if ( self::STATE_APPROVED === self::get_state( $ticket_id ) ) {
			return $next;
		}

		// Solange nicht genehmigt: keine Umsetzung, keine Planung.
		$blocked = array( 'in-umsetzung', 'geplant' );

		// Genehmigen und Ablehnen laufen ausschließlich über die
		// Genehmigungsaktion – sonst entstünde eine Entscheidung ohne
		// Genehmiger, ohne Begründung und ohne Protokoll.
		if ( self::STATE_PENDING === self::get_state( $ticket_id ) ) {
			$blocked[] = 'genehmigt';
			$blocked[] = 'abgelehnt';
		}

		return array_values( array_diff( $next, $blocked ) );
	}

	/**
	 * Verhindert das Umgehen der Genehmigung beim direkten Statuswechsel.
	 *
	 * @param true|WP_Error $allowed    Bisheriges Ergebnis.
	 * @param int           $ticket_id  Vorgangs-ID.
	 * @param string        $new_status Zielstatus.
	 * @param string        $current    Aktueller Status.
	 * @param string        $type       Vorgangstyp.
	 * @return true|WP_Error
	 */
	public static function guard_status( $allowed, $ticket_id, $new_status, $current, $type ) {
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		if ( ! in_array( $new_status, array( 'in-umsetzung', 'geplant' ), true ) ) {
			return $allowed;
		}

		if ( ! self::is_required( $ticket_id ) ) {
			return $allowed;
		}

		if ( self::STATE_APPROVED === self::get_state( $ticket_id ) ) {
			return $allowed;
		}

		return new WP_Error(
			'riict_servicedesk_needs_approval',
			__( 'This record has to be approved first.', 'riict-servicedesk' )
		);
	}

	/* =========================================================
	   ABFRAGE
	   ========================================================= */

	/**
	 * Offene Genehmigungen eines Benutzers.
	 *
	 * @param int $user_id Benutzer-ID. 0 = aktueller Benutzer.
	 * @param int $limit   Maximale Anzahl.
	 * @return int[] Vorgangs-IDs.
	 */
	public static function get_pending_for( $user_id = 0, $limit = 50 ) {
		$user_id = $user_id ? absint( $user_id ) : get_current_user_id();

		if ( ! $user_id ) {
			return array();
		}

		$meta_query = array(
			array(
				'key'   => self::META_STATE,
				'value' => self::STATE_PENDING,
			),
		);

		// Wer ein allgemeines Genehmigungsrecht hat, sieht alle offenen.
		if ( ! user_can( $user_id, 'riict_servicedesk_approve' ) ) {
			$meta_query[] = array(
				'key'   => self::META_APPROVER,
				'value' => $user_id,
			);
		}

		$ids = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'any',
				'posts_per_page' => max( 1, min( 200, (int) $limit ) ),
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'orderby'        => 'date',
				'order'          => 'ASC',
				'meta_query'     => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);

		return is_array( $ids ) ? array_map( 'intval', $ids ) : array();
	}

	/**
	 * Anzahl offener Genehmigungen des aktuellen Benutzers.
	 *
	 * @return int
	 */
	public static function count_pending() {
		return count( self::get_pending_for() );
	}

	/* =========================================================
	   FORMULARE
	   ========================================================= */

	/**
	 * Verarbeitet Genehmigen und Ablehnen.
	 */
	public function process() {
		if ( empty( $_POST['riict_servicedesk_approval_action'] ) || empty( $_POST['riict_servicedesk_ticket_id'] ) ) {
			return;
		}

		$ticket_id = absint( $_POST['riict_servicedesk_ticket_id'] );
		$action    = sanitize_key( wp_unslash( $_POST['riict_servicedesk_approval_action'] ) );

		$nonce = isset( $_POST['riict_servicedesk_approval_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['riict_servicedesk_approval_nonce'] ) ) : '';

		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'riict_servicedesk_approval_' . $ticket_id ) ) {
			self::redirect( $ticket_id, 'riict_servicedesk_error', 'nonce' );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Wird in decide() durch sanitize_textarea_field() bereinigt.
		$comment = isset( $_POST['riict_servicedesk_approval_comment'] ) ? wp_unslash( $_POST['riict_servicedesk_approval_comment'] ) : '';

		$result = ( 'reject' === $action )
			? self::reject( $ticket_id, $comment )
			: self::approve( $ticket_id, $comment );

		if ( is_wp_error( $result ) ) {
			set_transient(
				'riict_servicedesk_approval_msg_' . get_current_user_id(),
				array( 'error', $result->get_error_message() ),
				MINUTE_IN_SECONDS
			);

			self::redirect( $ticket_id, 'riict_servicedesk_error', 'approval' );
		}

		self::redirect( $ticket_id, 'riict_servicedesk_updated', 'reject' === $action ? 'rejected' : 'approved' );
	}

	/**
	 * Weiterleitung nach einer Entscheidung.
	 *
	 * @param int    $ticket_id Vorgangs-ID.
	 * @param string $key       Parametername.
	 * @param string $value     Wert.
	 */
	private static function redirect( $ticket_id, $key, $value ) {
		$url = wp_get_referer();
		$url = $url ? $url : (string) get_permalink( $ticket_id );
		$url = $url ? $url : home_url( '/' );
		$url = remove_query_arg( array( 'riict_servicedesk_updated', 'riict_servicedesk_error' ), $url );

		wp_safe_redirect( add_query_arg( $key, $value, $url ) . '#riict-servicedesk-ticket' );
		exit;
	}

	/**
	 * Gemerkte Fehlermeldung abholen.
	 *
	 * @return string
	 */
	public static function pull_message() {
		$key = 'riict_servicedesk_approval_msg_' . get_current_user_id();
		$msg = get_transient( $key );

		if ( ! is_array( $msg ) || 2 !== count( $msg ) ) {
			return '';
		}

		delete_transient( $key );

		return (string) $msg[1];
	}

	/**
	 * Genehmigungsblock in der Vorgangsansicht.
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 */
	public static function render_box( $ticket_id ) {
		$details = self::get_details( $ticket_id );

		if ( ! $details['state'] ) {
			return;
		}

		$pending = self::STATE_PENDING === $details['state'];
		$may     = $pending && self::can_approve( $ticket_id );
		?>
		<div class="riict-servicedesk-approval riict-servicedesk-approval-<?php echo esc_attr( $details['state'] ); ?>">
			<h3>
				<span class="dashicons dashicons-yes-alt"></span>
				<?php esc_html_e( 'Approval', 'riict-servicedesk' ); ?>
			</h3>

			<ul class="riict-servicedesk-approval-meta">
				<li>
					<strong><?php esc_html_e( 'Responsible:', 'riict-servicedesk' ); ?></strong>
					<?php echo esc_html( $details['approver'] ? self::user_name( $details['approver'] ) : __( 'unassigned', 'riict-servicedesk' ) ); ?>
				</li>

				<?php if ( ! $pending && $details['date'] ) : ?>
					<li>
						<strong>
							<?php
							echo self::STATE_APPROVED === $details['state']
								? esc_html__( 'Approved on:', 'riict-servicedesk' )
								: esc_html__( 'Rejected on:', 'riict-servicedesk' );
							?>
						</strong>
						<?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' H:i', strtotime( $details['date'] ) ) ); ?>
						<?php if ( $details['by'] ) : ?>
							(<?php echo esc_html( self::user_name( $details['by'] ) ); ?>)
						<?php endif; ?>
					</li>
				<?php endif; ?>

				<?php if ( $details['comment'] ) : ?>
					<li>
						<strong><?php esc_html_e( 'Reason:', 'riict-servicedesk' ); ?></strong>
						<?php echo esc_html( $details['comment'] ); ?>
					</li>
				<?php endif; ?>
			</ul>

			<?php if ( $may ) : ?>
				<form method="post" action="" class="riict-servicedesk-approval-form">
					<?php wp_nonce_field( 'riict_servicedesk_approval_' . $ticket_id, 'riict_servicedesk_approval_nonce' ); ?>
					<input type="hidden" name="riict_servicedesk_ticket_id" value="<?php echo (int) $ticket_id; ?>">

					<div class="riict-servicedesk-form-row">
						<label for="riict_servicedesk_approval_comment_<?php echo (int) $ticket_id; ?>">
							<?php esc_html_e( 'Reason', 'riict-servicedesk' ); ?>
							<span class="riict-servicedesk-hint"><?php esc_html_e( 'Required when rejecting.', 'riict-servicedesk' ); ?></span>
						</label>
						<textarea name="riict_servicedesk_approval_comment"
						          id="riict_servicedesk_approval_comment_<?php echo (int) $ticket_id; ?>"
						          rows="3"></textarea>
					</div>

					<div class="riict-servicedesk-approval-buttons">
						<button type="submit" name="riict_servicedesk_approval_action" value="approve" class="riict-servicedesk-btn-primary">
							<?php esc_html_e( 'Approve', 'riict-servicedesk' ); ?>
						</button>
						<button type="submit" name="riict_servicedesk_approval_action" value="reject" class="riict-servicedesk-btn-danger">
							<?php esc_html_e( 'Reject', 'riict-servicedesk' ); ?>
						</button>
					</div>
				</form>
			<?php elseif ( $pending ) : ?>
				<p class="riict-servicedesk-hint"><?php esc_html_e( 'This record is waiting for a decision.', 'riict-servicedesk' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * [riict_servicedesk_approvals] – offene Genehmigungen des angemeldeten Benutzers.
	 *
	 * @param array $atts Attribute.
	 * @return string
	 */
	public function render_list( $atts ) {
		if ( ! is_user_logged_in() ) {
			return '<p class="riict-servicedesk-notice">' . esc_html__( 'Please log in.', 'riict-servicedesk' ) . '</p>';
		}

		$ids = self::get_pending_for();

		ob_start();
		include RIICT_SERVICEDESK_DIR . 'templates/approvals.php';

		return ob_get_clean();
	}
}
