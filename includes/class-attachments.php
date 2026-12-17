<?php
/**
 * Ticket-Anhänge.
 *
 * Anhänge sind normale WordPress-Attachments, liegen aber in einem eigenen,
 * per .htaccess gesperrten Unterordner und werden ausschließlich über
 * ?riict_servicedesk_file=ID ausgeliefert. Dabei wird bei jedem Abruf geprüft, ob der
 * aktuelle Benutzer das zugehörige Ticket überhaupt sehen darf.
 *
 * Wichtig für nginx-Setups: .htaccess wirkt dort nicht. Die Dateinamen werden
 * deshalb zusätzlich randomisiert; die passende nginx-Regel steht in der
 * readme.txt.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Attachments {

	const META_TICKET  = '_riict_servicedesk_ticket_id';
	const META_COMMENT = '_riict_servicedesk_comment_id';
	const META_FLAG    = '_riict_servicedesk_is_ticket_attachment';

	const SUBDIR = 'riict-servicedesk-attachments';

	/**
	 * Merker, damit der upload_dir-Filter nur während unserer Uploads greift.
	 *
	 * @var bool
	 */
	private static $redirecting = false;

	public function __construct() {
		add_action( 'init', array( __CLASS__, 'maybe_serve_file' ), 20 );
		add_action( 'before_delete_post', array( __CLASS__, 'delete_ticket_attachments' ) );
		add_action( 'delete_comment', array( __CLASS__, 'delete_comment_attachments' ) );

		// Anhänge aus öffentlichen Attachment-Ansichten heraushalten.
		add_action( 'template_redirect', array( __CLASS__, 'guard_attachment_page' ) );
	}

	/* =========================================================
	   KONFIGURATION
	   ========================================================= */

	/**
	 * Sind Anhänge aktiviert?
	 *
	 * @return bool
	 */
	public static function enabled() {
		return '1' === (string) riict_servicedesk_get_option( 'attachments' );
	}

	/**
	 * Erlaubte Dateiendungen.
	 *
	 * @return string[]
	 */
	public static function allowed_extensions() {
		$raw = (string) riict_servicedesk_get_option( 'allowed_types' );

		$list = array_filter(
			array_map(
				static function ( $ext ) {
					return strtolower( preg_replace( '/[^a-z0-9]/i', '', $ext ) );
				},
				explode( ',', $raw )
			)
		);

		if ( ! $list ) {
			$list = array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'txt', 'csv', 'zip' );
		}

		/**
		 * Erlaubte Endungen für Ticket-Anhänge.
		 *
		 * @param string[] $list
		 */
		return array_values( array_unique( apply_filters( 'riict_servicedesk_allowed_attachment_extensions', $list ) ) );
	}

	/**
	 * Zulässige MIME-Types (Endung => MIME), abgeleitet aus WordPress.
	 *
	 * @return array<string, string>
	 */
	public static function allowed_mimes() {
		$all     = wp_get_mime_types();
		$allowed = array();

		foreach ( self::allowed_extensions() as $ext ) {
			foreach ( $all as $pattern => $mime ) {
				if ( in_array( $ext, explode( '|', $pattern ), true ) ) {
					$allowed[ $pattern ] = $mime;
					break;
				}
			}
		}

		return $allowed;
	}

	/**
	 * Maximale Dateigröße in Bytes.
	 *
	 * @return int
	 */
	public static function max_size() {
		$mb = max( 1, (int) riict_servicedesk_get_option( 'max_upload_size' ) );

		return min( $mb * MB_IN_BYTES, (int) wp_max_upload_size() );
	}

	/**
	 * Maximale Anzahl Dateien pro Upload.
	 *
	 * @return int
	 */
	public static function max_files() {
		return max( 1, min( 20, (int) riict_servicedesk_get_option( 'max_files' ) ) );
	}

	/**
	 * accept-Attribut fürs Datei-Feld.
	 *
	 * @return string
	 */
	public static function accept_attribute() {
		return '.' . implode( ',.', self::allowed_extensions() );
	}

	/* =========================================================
	   VERZEICHNIS
	   ========================================================= */

	/**
	 * Basisverzeichnis der Anhänge.
	 *
	 * @return array{path:string,url:string}
	 */
	public static function base_dir() {
		$uploads = wp_get_upload_dir();

		return array(
			'path' => trailingslashit( $uploads['basedir'] ) . self::SUBDIR,
			'url'  => trailingslashit( $uploads['baseurl'] ) . self::SUBDIR,
		);
	}

	/**
	 * Legt das Verzeichnis an und sperrt es gegen Direktzugriff.
	 */
	public static function protect_directory() {
		$base = self::base_dir();
		$path = $base['path'];

		if ( ! wp_mkdir_p( $path ) ) {
			return;
		}

		$htaccess = trailingslashit( $path ) . '.htaccess';

		if ( ! file_exists( $htaccess ) ) {
			$rules = "# RIICT Servicedesk: no direct access.\n"
				. "# Attachments are served through ?riict_servicedesk_file=ID only, after an access check.\n"
				. "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n"
				. "<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n";

			file_put_contents( $htaccess, $rules ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}

		$index = trailingslashit( $path ) . 'index.php';

		if ( ! file_exists( $index ) ) {
			file_put_contents( $index, "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	}

	/**
	 * Leitet Uploads in den geschützten Ordner um.
	 *
	 * @param array $dirs Upload-Verzeichnisse.
	 * @return array
	 */
	public static function filter_upload_dir( $dirs ) {
		if ( ! self::$redirecting ) {
			return $dirs;
		}

		$dirs['subdir'] = '/' . self::SUBDIR;
		$dirs['path']   = $dirs['basedir'] . $dirs['subdir'];
		$dirs['url']    = $dirs['baseurl'] . $dirs['subdir'];

		return $dirs;
	}

	/**
	 * Vergibt einen nicht erratbaren Dateinamen.
	 *
	 * @param array $file $_FILES-Eintrag.
	 * @return array
	 */
	public static function filter_filename( $file ) {
		if ( ! self::$redirecting || empty( $file['name'] ) ) {
			return $file;
		}

		$info = pathinfo( $file['name'] );
		$ext  = isset( $info['extension'] ) ? strtolower( $info['extension'] ) : '';
		$name = sanitize_file_name( isset( $info['filename'] ) ? $info['filename'] : 'datei' );
		$name = substr( $name, 0, 60 );

		$file['name'] = $name . '-' . wp_generate_password( 12, false, false ) . ( $ext ? '.' . $ext : '' );

		return $file;
	}

	/* =========================================================
	   UPLOAD
	   ========================================================= */

	/**
	 * Verarbeitet ein hochgeladenes Datei-Feld.
	 *
	 * @param string $field      Name des Feldes in $_FILES.
	 * @param int    $ticket_id  Ticket-ID.
	 * @param int    $comment_id Optional: zugehöriger Verlaufseintrag.
	 * @param bool   $trusted    Rechteprüfung überspringen (nur direkt nach dem
	 *                           Anlegen eines Tickets durch denselben Request).
	 * @return array{ids:int[],errors:string[]}
	 */
	public static function handle_upload( $field, $ticket_id, $comment_id = 0, $trusted = false ) {
		// phpcs:disable WordPress.Security.NonceVerification -- Wird nur aus Handlern aufgerufen, die den Nonce zuvor geprüft haben.
		$result = array(
			'ids'    => array(),
			'errors' => array(),
		);

		if ( ! self::enabled() || empty( $_FILES[ $field ] ) ) {
			return $result;
		}

		$ticket_id = absint( $ticket_id );

		if ( ! $ticket_id || ( ! $trusted && ! riict_servicedesk_can_view_ticket( $ticket_id ) ) ) {
			$result['errors'][] = __( 'You are not allowed to access this ticket.', 'riict-servicedesk' );
			return $result;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$files = self::normalize_files( $_FILES[ $field ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

		if ( count( $files ) > self::max_files() ) {
			$files              = array_slice( $files, 0, self::max_files() );
			$result['errors'][] = sprintf(
				/* translators: %d: count */
				__( 'At most %d files per record are accepted.', 'riict-servicedesk' ),
				self::max_files()
			);
		}

		self::protect_directory();

		foreach ( $files as $file ) {
			if ( UPLOAD_ERR_NO_FILE === (int) $file['error'] ) {
				continue;
			}

			$check = self::validate( $file );

			if ( is_wp_error( $check ) ) {
				$result['errors'][] = $check->get_error_message();
				continue;
			}

			$id = self::store( $file, $ticket_id, $comment_id, true );

			if ( is_wp_error( $id ) ) {
				$result['errors'][] = $id->get_error_message();
				continue;
			}

			$result['ids'][] = $id;
		}

		return $result;
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/**
	 * Bringt $_FILES auf eine einheitliche Liste.
	 *
	 * @param array $entry $_FILES-Eintrag (einzeln oder als Array).
	 * @return array[]
	 */
	private static function normalize_files( $entry ) {
		if ( ! isset( $entry['name'] ) ) {
			return array();
		}

		if ( ! is_array( $entry['name'] ) ) {
			return array( $entry );
		}

		$files = array();
		$count = count( $entry['name'] );

		for ( $i = 0; $i < $count; $i++ ) {
			$files[] = array(
				'name'     => $entry['name'][ $i ],
				'type'     => $entry['type'][ $i ],
				'tmp_name' => $entry['tmp_name'][ $i ],
				'error'    => $entry['error'][ $i ],
				'size'     => $entry['size'][ $i ],
			);
		}

		return $files;
	}

	/**
	 * Prüft eine einzelne Datei.
	 *
	 * @param array $file Datei.
	 * @return true|WP_Error
	 */
	private static function validate( $file, $from_upload = true ) {
		$name = isset( $file['name'] ) ? $file['name'] : '';

		if ( $from_upload && UPLOAD_ERR_OK !== (int) $file['error'] ) {
			return new WP_Error(
				'riict_servicedesk_upload_error',
				sprintf(
					/* translators: %s: file name */
					__( '"%s" could not be uploaded.', 'riict-servicedesk' ),
					$name
				)
			);
		}

		if ( $from_upload && ! is_uploaded_file( $file['tmp_name'] ) ) {
			return new WP_Error( 'riict_servicedesk_not_uploaded', __( 'Invalid upload.', 'riict-servicedesk' ) );
		}

		if ( (int) $file['size'] > self::max_size() ) {
			return new WP_Error(
				'riict_servicedesk_too_large',
				sprintf(
					/* translators: 1: file name, 2: maximum size */
					__( '"%1$s" is too large (at most %2$s).', 'riict-servicedesk' ),
					$name,
					size_format( self::max_size() )
				)
			);
		}

		// Endung UND tatsächlicher Inhalt müssen zur Whitelist passen.
		$check = wp_check_filetype_and_ext( $file['tmp_name'], $name, self::allowed_mimes() );

		if ( empty( $check['ext'] ) || empty( $check['type'] ) ) {
			return new WP_Error(
				'riict_servicedesk_bad_type',
				sprintf(
					/* translators: 1: file name, 2: allowed extensions */
					__( '"%1$s" has a file type that is not allowed. Allowed are: %2$s', 'riict-servicedesk' ),
					$name,
					implode( ', ', self::allowed_extensions() )
				)
			);
		}

		if ( ! in_array( strtolower( $check['ext'] ), self::allowed_extensions(), true ) ) {
			return new WP_Error( 'riict_servicedesk_bad_ext', __( 'File extension not allowed.', 'riict-servicedesk' ) );
		}

		return true;
	}

	/**
	 * Speichert eine geprüfte Datei als Attachment.
	 *
	 * @param array $file       Datei.
	 * @param int   $ticket_id  Ticket-ID.
	 * @param int   $comment_id Verlaufseintrag.
	 * @return int|WP_Error
	 */
	private static function store( $file, $ticket_id, $comment_id, $from_upload = true ) {
		self::$redirecting = true;

		add_filter( 'upload_dir', array( __CLASS__, 'filter_upload_dir' ) );

		$handler   = $from_upload ? 'wp_handle_upload' : 'wp_handle_sideload';
		$prefilter = $handler . '_prefilter';
		add_filter( $prefilter, array( __CLASS__, 'filter_filename' ) );

		$original = $file['name'];

		$moved = $handler(
			$file,
			array(
				'test_form' => false,
				'mimes'     => self::allowed_mimes(),
			)
		);

		remove_filter( $prefilter, array( __CLASS__, 'filter_filename' ) );

		if ( ! is_array( $moved ) || isset( $moved['error'] ) ) {
			remove_filter( 'upload_dir', array( __CLASS__, 'filter_upload_dir' ) );
			self::$redirecting = false;

			return new WP_Error( 'riict_servicedesk_move_failed', isset( $moved['error'] ) ? $moved['error'] : __( 'Upload failed.', 'riict-servicedesk' ) );
		}

		$attachment_id = wp_insert_attachment(
			array(
				'post_mime_type' => $moved['type'],
				'post_title'     => sanitize_text_field( wp_basename( $original ) ),
				'post_content'   => '',
				'post_status'    => 'inherit',
				'post_parent'    => $ticket_id,
				'post_author'    => get_current_user_id(),
			),
			$moved['file'],
			$ticket_id,
			true
		);

		if ( is_wp_error( $attachment_id ) ) {
			remove_filter( 'upload_dir', array( __CLASS__, 'filter_upload_dir' ) );
			self::$redirecting = false;
			@unlink( $moved['file'] ); // phpcs:ignore

			return $attachment_id;
		}

		wp_update_attachment_metadata(
			$attachment_id,
			wp_generate_attachment_metadata( $attachment_id, $moved['file'] )
		);

		remove_filter( 'upload_dir', array( __CLASS__, 'filter_upload_dir' ) );
		self::$redirecting = false;

		update_post_meta( $attachment_id, self::META_FLAG, '1' );
		update_post_meta( $attachment_id, self::META_TICKET, $ticket_id );
		update_post_meta( $attachment_id, self::META_COMMENT, absint( $comment_id ) );

		/**
		 * Nach dem Speichern eines Anhangs.
		 *
		 * @param int $attachment_id Attachment-ID.
		 * @param int $ticket_id     Ticket-ID.
		 */
		do_action( 'riict_servicedesk_attachment_added', $attachment_id, $ticket_id );

		return (int) $attachment_id;
	}

	/**
	 * Speichert eine Datei aus dem Speicher – z. B. einen Mail-Anhang.
	 *
	 * @param string $filename   Dateiname.
	 * @param string $bytes      Dateiinhalt.
	 * @param int    $ticket_id  Ticket-ID.
	 * @param int    $comment_id Verlaufseintrag.
	 * @return int|WP_Error
	 */
	public static function store_raw( $filename, $bytes, $ticket_id, $comment_id = 0 ) {
		if ( ! self::enabled() || '' === (string) $bytes ) {
			return new WP_Error( 'riict_servicedesk_disabled', __( 'Attachments are disabled.', 'riict-servicedesk' ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		self::protect_directory();

		$tmp = wp_tempnam( sanitize_file_name( $filename ) );

		if ( ! $tmp ) {
			return new WP_Error( 'riict_servicedesk_tmp', __( 'The temporary file could not be created.', 'riict-servicedesk' ) );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions
		file_put_contents( $tmp, $bytes );

		$file = array(
			'name'     => sanitize_file_name( $filename ),
			'type'     => '',
			'tmp_name' => $tmp,
			'error'    => 0,
			'size'     => filesize( $tmp ),
		);

		$check = self::validate( $file, false );

		if ( is_wp_error( $check ) ) {
			@unlink( $tmp ); // phpcs:ignore
			return $check;
		}

		$result = self::store( $file, $ticket_id, $comment_id, false );

		if ( file_exists( $tmp ) ) {
			@unlink( $tmp ); // phpcs:ignore
		}

		return $result;
	}

	/* =========================================================
	   ABFRAGE
	   ========================================================= */

	/**
	 * Anhänge eines Tickets bzw. eines Verlaufseintrags.
	 *
	 * @param int      $ticket_id  Ticket-ID.
	 * @param int|null $comment_id null = alle, 0 = nur Ticket-Ebene, >0 = Eintrag.
	 * @return WP_Post[]
	 */
	public static function get_attachments( $ticket_id, $comment_id = null ) {
		$args = array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 50,
			'orderby'        => 'date',
			'order'          => 'ASC',
			'no_found_rows'  => true,
			'meta_query'     => array(
				array(
					'key'   => self::META_TICKET,
					'value' => absint( $ticket_id ),
				),
			),
		);

		if ( null !== $comment_id ) {
			$args['meta_query'][] = array(
				'key'   => self::META_COMMENT,
				'value' => absint( $comment_id ),
			);
		}

		$posts = get_posts( $args );

		return is_array( $posts ) ? $posts : array();
	}

	/**
	 * Prüft, ob der Anhang an einer internen Notiz hängt.
	 *
	 * @param int $attachment_id Attachment-ID.
	 * @return bool
	 */
	private static function is_internal_attachment( $attachment_id ) {
		$comment_id = (int) get_post_meta( $attachment_id, self::META_COMMENT, true );

		if ( ! $comment_id ) {
			return false;
		}

		$comment = get_comment( $comment_id );

		return $comment instanceof WP_Comment && RIICT_Servicedesk_Comments::TYPE_NOTE === $comment->comment_type;
	}

	/**
	 * Darf der aktuelle Besucher diesen Anhang sehen?
	 *
	 * @param WP_Post $attachment Attachment.
	 * @return bool
	 */
	public static function can_view_attachment( $attachment ) {
		if ( ! $attachment instanceof WP_Post || 'attachment' !== $attachment->post_type ) {
			return false;
		}

		$ticket_id = (int) get_post_meta( $attachment->ID, self::META_TICKET, true );

		if ( ! $ticket_id || ! riict_servicedesk_can_view_ticket( $ticket_id ) ) {
			return false;
		}

		if ( self::is_internal_attachment( $attachment->ID ) && ! riict_servicedesk_can_view_internal() ) {
			return false;
		}

		return true;
	}

	/**
	 * Geschützte Download-URL.
	 *
	 * @param int $attachment_id Attachment-ID.
	 * @return string
	 */
	public static function get_url( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		$url           = add_query_arg( 'riict_servicedesk_file', $attachment_id, home_url( '/' ) );

		$url = add_query_arg(
			'riict_servicedesk_file_nonce',
			wp_create_nonce( 'riict_servicedesk_file_' . $attachment_id ),
			$url
		);

		// Gastzugang mitnehmen, sonst schlägt die Prüfung beim Abruf fehl.
		$ticket_id = (int) get_post_meta( $attachment_id, self::META_TICKET, true );
		$token     = $ticket_id ? RIICT_Servicedesk_Security::current_guest_token( $ticket_id ) : '';

		if ( $token ) {
			$url = add_query_arg( 'riict_servicedesk_token', $token, $url );
		}

		return $url;
	}

	/**
	 * Darf der aktuelle Benutzer den Anhang löschen?
	 *
	 * @param WP_Post $attachment Attachment.
	 * @return bool
	 */
	public static function can_delete( $attachment ) {
		if ( ! $attachment instanceof WP_Post ) {
			return false;
		}

		$ticket_id = (int) get_post_meta( $attachment->ID, self::META_TICKET, true );

		if ( ! $ticket_id || riict_servicedesk_is_locked_status( riict_servicedesk_get_status_slug( $ticket_id ) ) ) {
			return false;
		}

		if ( ! is_user_logged_in() ) {
			return false;
		}

		if ( riict_servicedesk_is_agent() ) {
			return true;
		}

		return (int) $attachment->post_author === get_current_user_id()
			&& riict_servicedesk_can_view_ticket( $ticket_id );
	}

	/* =========================================================
	   AUSLIEFERUNG
	   ========================================================= */

	/**
	 * Liefert eine Datei aus, wenn ?riict_servicedesk_file=ID aufgerufen wird.
	 */
	public static function maybe_serve_file() {
		// phpcs:disable WordPress.Security.NonceVerification -- Die Nonce wird direkt nach der ID-Prüfung verifiziert; zusätzlich prüft can_view_attachment() Ticket und interne Notizen bei jedem Abruf.
		if ( empty( $_GET['riict_servicedesk_file'] ) ) {
			return;
		}

		$attachment_id = absint( $_GET['riict_servicedesk_file'] );
		$attachment    = $attachment_id ? get_post( $attachment_id ) : null;

		if ( ! $attachment || 'attachment' !== $attachment->post_type ) {
			self::deny( 404 );
		}

		$nonce = isset( $_GET['riict_servicedesk_file_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['riict_servicedesk_file_nonce'] ) ) : '';

		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'riict_servicedesk_file_' . $attachment_id ) ) {
			self::deny( 403, false );
		}

		$ticket_id = (int) get_post_meta( $attachment_id, self::META_TICKET, true );

		if ( ! $ticket_id ) {
			self::deny( 404 );
		}

		if ( ! self::can_view_attachment( $attachment ) ) {
			self::deny( 403 );
		}

		$path = get_attached_file( $attachment_id );

		if ( ! $path || ! file_exists( $path ) ) {
			self::deny( 404 );
		}

		$mime   = get_post_mime_type( $attachment_id );
		$mime   = $mime ? $mime : 'application/octet-stream';
		$inline = 0 === strpos( $mime, 'image/' ) || 'application/pdf' === $mime;

		nocache_headers();
		header( 'Content-Type: ' . $mime );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Security-Policy: default-src \'none\'; img-src \'self\'; style-src \'unsafe-inline\'' );
		header(
			sprintf(
				'Content-Disposition: %s; filename="%s"',
				$inline ? 'inline' : 'attachment',
				str_replace( '"', '', $attachment->post_title )
			)
		);

		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
		// phpcs:enable WordPress.Security.NonceVerification
	}

	/**
	 * Bricht mit Statuscode ab.
	 *
	 * @param int  $code           HTTP-Status.
	 * @param bool $redirect_guest Gäste ohne Rechte zum Login leiten.
	 */
	private static function deny( $code, $redirect_guest = true ) {
		if ( $redirect_guest && 403 === $code && ! is_user_logged_in() ) {
			auth_redirect();
			exit;
		}

		wp_die(
			403 === $code
				? esc_html__( 'You are not allowed to open this file.', 'riict-servicedesk' )
				: esc_html__( 'File not found.', 'riict-servicedesk' ),
			esc_html__( 'Attachment', 'riict-servicedesk' ),
			array( 'response' => (int) $code )
		);
	}

	/**
	 * Verhindert den Aufruf der Attachment-Seite (?attachment_id=…).
	 */
	public static function guard_attachment_page() {
		if ( ! is_attachment() ) {
			return;
		}

		$id = get_queried_object_id();

		if ( '1' !== (string) get_post_meta( $id, self::META_FLAG, true ) ) {
			return;
		}

		$ticket_id = (int) get_post_meta( $id, self::META_TICKET, true );

		if ( $ticket_id && self::can_view_attachment( get_post( $id ) ) ) {
			wp_safe_redirect( get_permalink( $ticket_id ) );
			exit;
		}

		self::deny( 403 );
	}

	/* =========================================================
	   LÖSCHEN
	   ========================================================= */

	/**
	 * Löscht einen Anhang inkl. Datei.
	 *
	 * @param int $attachment_id Attachment-ID.
	 * @return bool
	 */
	public static function delete( $attachment_id ) {
		$attachment = get_post( $attachment_id );

		if ( ! $attachment || 'attachment' !== $attachment->post_type ) {
			return false;
		}

		if ( '1' !== (string) get_post_meta( $attachment->ID, self::META_FLAG, true ) ) {
			return false;
		}

		return (bool) wp_delete_attachment( $attachment->ID, true );
	}

	/**
	 * Räumt Anhänge auf, wenn ein Ticket gelöscht wird.
	 *
	 * @param int $post_id Post-ID.
	 */
	public static function delete_ticket_attachments( $post_id ) {
		if ( 'post' !== get_post_type( $post_id ) ) {
			return;
		}

		foreach ( self::get_attachments( $post_id ) as $attachment ) {
			wp_delete_attachment( $attachment->ID, true );
		}
	}

	/**
	 * Räumt Anhänge auf, wenn ein Verlaufseintrag gelöscht wird.
	 *
	 * @param int $comment_id Kommentar-ID.
	 */
	public static function delete_comment_attachments( $comment_id ) {
		$attachments = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 50,
				'no_found_rows'  => true,
				'meta_query'     => array(
					array(
						'key'   => self::META_COMMENT,
						'value' => absint( $comment_id ),
					),
				),
			)
		);

		foreach ( (array) $attachments as $attachment ) {
			if ( '1' === (string) get_post_meta( $attachment->ID, self::META_FLAG, true ) ) {
				wp_delete_attachment( $attachment->ID, true );
			}
		}
	}

	/* =========================================================
	   AUSGABE
	   ========================================================= */

	/**
	 * Rendert eine Anhangsliste.
	 *
	 * @param WP_Post[] $attachments Anhänge.
	 * @param bool      $allow_delete Löschen anbieten?
	 */
	public static function render_list( $attachments, $allow_delete = false ) {
		if ( ! $attachments ) {
			return;
		}
		?>
		<ul class="riict-servicedesk-attachments">
			<?php foreach ( $attachments as $attachment ) : ?>
				<?php
				$path = get_attached_file( $attachment->ID );
				$size = ( $path && file_exists( $path ) ) ? size_format( filesize( $path ) ) : '';
				$mime = get_post_mime_type( $attachment->ID );
				$icon = 0 === strpos( (string) $mime, 'image/' ) ? 'dashicons-format-image' : 'dashicons-media-default';
				?>
				<li class="riict-servicedesk-attachment">
					<a href="<?php echo esc_url( self::get_url( $attachment->ID ) ); ?>" target="_blank" rel="noopener">
						<span class="dashicons <?php echo esc_attr( $icon ); ?>"></span>
						<span class="riict-servicedesk-attachment-name"><?php echo esc_html( $attachment->post_title ); ?></span>
						<?php if ( $size ) : ?>
							<span class="riict-servicedesk-attachment-size"><?php echo esc_html( $size ); ?></span>
						<?php endif; ?>
					</a>

					<?php if ( $allow_delete && self::can_delete( $attachment ) ) : ?>
						<button type="submit" name="riict_servicedesk_delete_attachment" value="<?php echo (int) $attachment->ID; ?>"
						        class="riict-servicedesk-attachment-del"
						        title="<?php esc_attr_e( 'Remove attachment', 'riict-servicedesk' ); ?>">
							<span class="dashicons dashicons-no-alt"></span>
						</button>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	}

	/**
	 * Rendert das Upload-Feld.
	 *
	 * @param string $field Feldname.
	 * @param string $label Beschriftung.
	 */
	public static function render_field( $field, $label = '' ) {
		if ( ! self::enabled() ) {
			return;
		}

		$label = $label ? $label : __( 'Attachments', 'riict-servicedesk' );
		?>
		<div class="riict-servicedesk-form-row riict-servicedesk-upload-row">
			<label for="<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $label ); ?></label>
			<input type="file"
			       name="<?php echo esc_attr( $field ); ?>[]"
			       id="<?php echo esc_attr( $field ); ?>"
			       multiple
			       accept="<?php echo esc_attr( self::accept_attribute() ); ?>"
			       data-riict-servicedesk-max-size="<?php echo (int) self::max_size(); ?>"
			       data-riict-servicedesk-max-files="<?php echo (int) self::max_files(); ?>">
			<span class="riict-servicedesk-hint">
				<?php
				printf(
					/* translators: 1: count, 2: maximum size, 3: allowed extensions */
					esc_html__( 'Up to %1$d files, each at most %2$s. Allowed: %3$s', 'riict-servicedesk' ),
					(int) self::max_files(),
					esc_html( size_format( self::max_size() ) ),
					esc_html( implode( ', ', self::allowed_extensions() ) )
				);
				?>
			</span>
		</div>
		<?php
	}
}
