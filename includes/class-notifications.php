<?php
/**
 * E-Mail-Benachrichtigungen.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Notifications {

	public function __construct() {
		add_action( 'riict_servicedesk_ticket_created', array( $this, 'on_created' ), 10, 1 );
		add_action( 'riict_servicedesk_status_changed', array( $this, 'on_status_changed' ), 10, 3 );
		add_action( 'riict_servicedesk_ticket_assigned', array( $this, 'on_assigned' ), 10, 3 );
		add_action( 'riict_servicedesk_ticket_reply', array( $this, 'on_reply' ), 10, 3 );
		add_action( 'riict_servicedesk_approval_requested', array( $this, 'on_approval_requested' ), 10, 2 );
		add_action( 'riict_servicedesk_approval_decided', array( $this, 'on_approval_decided' ), 10, 3 );
	}

	/**
	 * Sind Benachrichtigungen aktiv?
	 *
	 * @return bool
	 */
	private static function enabled() {
		return '1' === (string) riict_servicedesk_get_option( 'notifications' );
	}

	/**
	 * Empfänger für "alle Agenten".
	 *
	 * @return string[]
	 */
	private static function agent_emails() {
		$emails = array();

		$extra = riict_servicedesk_get_option( 'notify_email' );
		if ( $extra && is_email( $extra ) ) {
			$emails[] = $extra;
		}

		if ( ! $emails ) {
			$users = get_users(
				array(
					'capability' => riict_servicedesk_get_option( 'agent_capability' ),
					'fields'     => array( 'user_email' ),
					'number'     => 50,
				)
			);

			foreach ( $users as $user ) {
				if ( is_email( $user->user_email ) ) {
					$emails[] = $user->user_email;
				}
			}
		}

		return array_unique( $emails );
	}

	/**
	 * Verschickt eine Mail.
	 *
	 * @param string|array $to      Empfänger.
	 * @param string       $subject Betreff.
	 * @param string       $body    Text (Plaintext).
	 */
	private static function send( $to, $subject, $body, $reference = '' ) {
		$to = array_filter( (array) $to, 'is_email' );

		if ( ! $to ) {
			return;
		}

		$subject = sprintf( '[%s] %s', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $subject );

		// Referenz anhängen, damit Antworten dem Ticket zugeordnet werden.
		if ( $reference && false === strpos( $subject, $reference ) ) {
			$subject .= ' ' . $reference;
		}

		/**
		 * Mail vor dem Versand filtern.
		 *
		 * @param array $mail to/subject/message.
		 */
		$mail = apply_filters(
			'riict_servicedesk_notification_mail',
			array(
				'to'      => $to,
				'subject' => $subject,
				'message' => $body,
			)
		);

		wp_mail( $mail['to'], $mail['subject'], $mail['message'] );
	}

	/**
	 * Schickt eine Mitteilung an alle Agenten.
	 *
	 * Für Läufe außerhalb der Vorgangsereignisse, etwa die tägliche
	 * Sammelmail über überfällige Vorgänge.
	 *
	 * @param string $subject Betreff.
	 * @param string $body    Text.
	 */
	public static function notify_agents( $subject, $body ) {
		if ( ! self::enabled() ) {
			return;
		}

		self::send( self::agent_emails(), $subject, $body );
	}

	/**
	 * Standard-Fußzeile mit Link.
	 *
	 * @param int $ticket_id Ticket-ID.
	 * @return string
	 */
	private function footer( $ticket_id, $for_guest = false ) {
		return "\n\n" . sprintf(
			/* translators: %s: URL */
			__( 'View ticket: %s', 'riict-servicedesk' ),
			riict_servicedesk_ticket_url( $ticket_id, $for_guest )
		) . "\n";
	}

	/**
	 * Gast-Adresse eines Tickets.
	 *
	 * @param int $ticket_id Ticket-ID.
	 * @return string
	 */
	private function guest_email( $ticket_id ) {
		$email = get_post_meta( $ticket_id, '_riict_servicedesk_guest_email', true );

		return is_email( $email ) ? $email : '';
	}

	/**
	 * Schickt dem Gast eine Mail mit signiertem Zugangslink.
	 *
	 * @param int    $ticket_id Ticket-ID.
	 * @param string $subject   Betreff.
	 * @param string $body      Text ohne Fußzeile.
	 */
	private function notify_guest( $ticket_id, $subject, $body ) {
		$email = $this->guest_email( $ticket_id );

		if ( ! $email || '1' !== (string) riict_servicedesk_get_option( 'guest_links' ) ) {
			return;
		}

		self::send( $email, $subject, $body . $this->footer( $ticket_id, true ), riict_servicedesk_mail_reference( $ticket_id ) );
	}

	/**
	 * Neues Ticket.
	 *
	 * @param int $ticket_id Ticket-ID.
	 */
	public function on_created( $ticket_id ) {
		if ( ! self::enabled() ) {
			return;
		}

		$ticket = get_post( $ticket_id );
		if ( ! $ticket ) {
			return;
		}

		$subject = sprintf(
			/* translators: 1: ticket ID, 2: title */
			__( 'New ticket #%1$d: %2$s', 'riict-servicedesk' ),
			$ticket_id,
			$ticket->post_title
		);

		$body = wp_strip_all_tags( $ticket->post_content ) . $this->footer( $ticket_id );

		self::send( self::agent_emails(), $subject, $body, riict_servicedesk_mail_reference( $ticket_id ) );

		$confirm_subject = sprintf(
			/* translators: 1: ticket ID, 2: title */
			__( 'Your ticket #%1$d has been created: %2$s', 'riict-servicedesk' ),
			$ticket_id,
			$ticket->post_title
		);

		$confirm_body = __( 'Thank you for your request. We will get back to you as soon as we can.', 'riict-servicedesk' );

		// Eingangsbestätigung an den angemeldeten Melder.
		$author = get_userdata( $ticket->post_author );
		if ( $author && is_email( $author->user_email ) ) {
			self::send( $author->user_email, $confirm_subject, $confirm_body . $this->footer( $ticket_id ), riict_servicedesk_mail_reference( $ticket_id ) );
		}

		// Gast: gleiche Mail, aber mit persönlichem Zugangslink.
		$this->notify_guest(
			$ticket_id,
			$confirm_subject,
			$confirm_body . "\n\n" . __( 'The link below lets you follow the progress and reply at any time. Please do not pass it on.', 'riict-servicedesk' )
		);
	}

	/**
	 * Statuswechsel.
	 *
	 * @param int    $ticket_id  Ticket-ID.
	 * @param string $new_status Neuer Status.
	 * @param string $old_status Alter Status.
	 */
	public function on_status_changed( $ticket_id, $new_status, $old_status ) {
		if ( ! self::enabled() || ! riict_servicedesk_is_ticket( $ticket_id ) ) {
			return;
		}

		$ticket = get_post( $ticket_id );
		if ( ! $ticket ) {
			return;
		}

		$subject = sprintf(
			/* translators: 1: ticket ID, 2: status name */
			__( 'Ticket #%1$d is now: %2$s', 'riict-servicedesk' ),
			$ticket_id,
			RIICT_Servicedesk_Taxonomies::term_name( $new_status, 'riict_servicedesk_status' )
		);

		$body = sprintf(
			/* translators: 1: title, 2: old status, 3: new status */
			__( 'Ticket "%1$s" was moved from "%2$s" to "%3$s".', 'riict-servicedesk' ),
			$ticket->post_title,
			$old_status ? RIICT_Servicedesk_Taxonomies::term_name( $old_status, 'riict_servicedesk_status' ) : '–',
			RIICT_Servicedesk_Taxonomies::term_name( $new_status, 'riict_servicedesk_status' )
		) . $this->footer( $ticket_id );

		self::send( $this->stakeholder_emails( $ticket ), $subject, $body, riict_servicedesk_mail_reference( $ticket_id ) );

		$this->notify_guest(
			$ticket_id,
			$subject,
			sprintf(
				/* translators: 1: title, 2: new status */
				__( 'Your ticket "%1$s" now has the status "%2$s".', 'riict-servicedesk' ),
				$ticket->post_title,
				RIICT_Servicedesk_Taxonomies::term_name( $new_status, 'riict_servicedesk_status' )
			)
		);
	}

	/**
	 * Zuweisung.
	 *
	 * @param int $ticket_id Ticket-ID.
	 * @param int $new_user  Neuer Bearbeiter.
	 * @param int $old_user  Vorheriger Bearbeiter.
	 */
	public function on_assigned( $ticket_id, $new_user, $old_user ) {
		if ( ! self::enabled() ) {
			return;
		}

		$user   = get_userdata( $new_user );
		$ticket = get_post( $ticket_id );

		if ( ! $user || ! $ticket || ! is_email( $user->user_email ) ) {
			return;
		}

		self::send(
			$user->user_email,
			sprintf(
				/* translators: 1: ticket ID, 2: title */
				__( 'Ticket #%1$d has been assigned to you: %2$s', 'riict-servicedesk' ),
				$ticket_id,
				$ticket->post_title
			),
			wp_strip_all_tags( $ticket->post_content ) . $this->footer( $ticket_id ),
			riict_servicedesk_mail_reference( $ticket_id )
		);
	}

	/**
	 * Neue Antwort.
	 *
	 * @param int  $ticket_id  Ticket-ID.
	 * @param int  $comment_id Kommentar-ID.
	 * @param bool $internal   Interne Notiz?
	 */
	public function on_reply( $ticket_id, $comment_id, $internal ) {
		if ( ! self::enabled() || $internal ) {
			return; // Interne Notizen lösen keine Kundenmail aus.
		}

		$ticket  = get_post( $ticket_id );
		$comment = get_comment( $comment_id );

		if ( ! $ticket || ! $comment ) {
			return;
		}

		$subject = sprintf(
			/* translators: 1: ticket ID, 2: title */
			__( 'New reply on ticket #%1$d: %2$s', 'riict-servicedesk' ),
			$ticket_id,
			$ticket->post_title
		);

		$body = sprintf(
			/* translators: %s: name */
			__( 'New reply from %s:', 'riict-servicedesk' ),
			$comment->comment_author
		) . "\n\n" . wp_strip_all_tags( $comment->comment_content ) . $this->footer( $ticket_id );

		$recipients = $this->stakeholder_emails( $ticket );

		// Den Verfasser selbst nicht benachrichtigen.
		$author = get_userdata( (int) $comment->user_id );
		if ( $author ) {
			$recipients = array_diff( $recipients, array( $author->user_email ) );
		}

		self::send( $recipients, $subject, $body, riict_servicedesk_mail_reference( $ticket_id ) );

		if ( (int) $comment->user_id ) {
			$this->notify_guest(
				$ticket_id,
				$subject,
				sprintf(
					/* translators: %s: name */
					__( 'New reply from %s:', 'riict-servicedesk' ),
					$comment->comment_author
				) . "\n\n" . wp_strip_all_tags( $comment->comment_content )
			);
		}
	}

	/**
	 * Eine Genehmigung wurde angefordert.
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 * @param int $approver  Benutzer-ID des Genehmigers.
	 */
	public function on_approval_requested( $ticket_id, $approver ) {
		if ( ! self::enabled() || '1' !== (string) riict_servicedesk_get_option( 'approval_reminder' ) ) {
			return;
		}

		$ticket = get_post( $ticket_id );

		if ( ! $ticket ) {
			return;
		}

		$subject = sprintf(
			/* translators: 1: reference, 2: title */
			__( 'Approval required: %1$s – %2$s', 'riict-servicedesk' ),
			RIICT_Servicedesk_Record_Types::reference( $ticket_id ),
			$ticket->post_title
		);

		$body = __( 'A record is waiting for your decision.', 'riict-servicedesk' )
			. "\n\n" . wp_strip_all_tags( $ticket->post_content )
			. $this->footer( $ticket_id );

		// Ist kein Genehmiger hinterlegt, gehen alle Berechtigten in Kenntnis.
		if ( $approver ) {
			$user = get_userdata( $approver );

			if ( $user && is_email( $user->user_email ) ) {
				self::send( $user->user_email, $subject, $body, riict_servicedesk_mail_reference( $ticket_id ) );
			}

			return;
		}

		$emails = array();

		foreach ( get_users( array( 'capability' => 'riict_servicedesk_approve', 'number' => 20 ) ) as $user ) {
			if ( is_email( $user->user_email ) ) {
				$emails[] = $user->user_email;
			}
		}

		self::send( $emails, $subject, $body, riict_servicedesk_mail_reference( $ticket_id ) );
	}

	/**
	 * Über eine Genehmigungsentscheidung informieren.
	 *
	 * @param int    $ticket_id Vorgangs-ID.
	 * @param string $state     approved|rejected.
	 * @param string $comment   Begründung.
	 */
	public function on_approval_decided( $ticket_id, $state, $comment ) {
		if ( ! self::enabled() ) {
			return;
		}

		$ticket = get_post( $ticket_id );

		if ( ! $ticket ) {
			return;
		}

		$approved = ( RIICT_Servicedesk_Approvals::STATE_APPROVED === $state );

		$subject = sprintf(
			$approved
				/* translators: 1: reference, 2: title */
				? __( 'Approved: %1$s – %2$s', 'riict-servicedesk' )
				/* translators: 1: reference, 2: title */
				: __( 'Rejected: %1$s – %2$s', 'riict-servicedesk' ),
			RIICT_Servicedesk_Record_Types::reference( $ticket_id ),
			$ticket->post_title
		);

		$body = $approved
			? __( 'Your record has been approved and will now be implemented.', 'riict-servicedesk' )
			: __( 'Your record has been rejected.', 'riict-servicedesk' );

		if ( '' !== trim( (string) $comment ) ) {
			$body .= "\n\n" . __( 'Reason:', 'riict-servicedesk' ) . "\n" . $comment;
		}

		self::send(
			$this->stakeholder_emails( $ticket ),
			$subject,
			$body . $this->footer( $ticket_id ),
			riict_servicedesk_mail_reference( $ticket_id )
		);

		$this->notify_guest( $ticket_id, $subject, $body );
	}

	/**
	 * Melder + Bearbeiter eines Tickets.
	 *
	 * @param WP_Post $ticket Ticket.
	 * @return string[]
	 */
	private function stakeholder_emails( $ticket ) {
		$emails = array();

		$author = get_userdata( $ticket->post_author );
		if ( $author && is_email( $author->user_email ) ) {
			$emails[] = $author->user_email;
		}

		$assigned = (int) get_post_meta( $ticket->ID, RIICT_Servicedesk_Meta_Boxes::META_ASSIGNED, true );
		if ( $assigned ) {
			$agent = get_userdata( $assigned );
			if ( $agent && is_email( $agent->user_email ) ) {
				$emails[] = $agent->user_email;
			}
		}

		// Gäste bekommen eine eigene Mail mit signiertem Zugangslink.
		return array_unique( $emails );
	}
}
