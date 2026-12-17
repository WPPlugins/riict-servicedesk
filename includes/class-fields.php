<?php
/**
 * Feld-Engine für Katalogeinträge.
 *
 * Katalogeinträge definieren eigene Felder; diese Klasse rendert sie, prüft
 * die Eingaben und bereitet die Werte für die Anzeige auf.
 *
 * Gespeichert wird zweifach: einmal als Momentaufnahme aus Definition und
 * Werten am Vorgang (damit eine spätere Änderung des Katalogeintrags alte
 * Vorgänge nicht unleserlich macht) und einmal als Einzelfeld-Meta, damit
 * später nach Werten gefiltert werden kann.
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RIICT_Servicedesk_Fields {

	/** Momentaufnahme: [ [key, label, type, value, display], … ] */
	const META_SNAPSHOT = '_riict_servicedesk_field_snapshot';

	/** Präfix der Einzelfeld-Meta. */
	const META_PREFIX = '_riict_servicedesk_f_';

	/**
	 * Verfügbare Feldtypen.
	 *
	 * @return array<string, string>
	 */
	public static function types() {
		return array(
			'text'     => __( 'Single-line text', 'riict-servicedesk' ),
			'textarea' => __( 'Multi-line text', 'riict-servicedesk' ),
			'select'   => __( 'Dropdown', 'riict-servicedesk' ),
			'radio'    => __( 'Single choice', 'riict-servicedesk' ),
			'checkbox' => __( 'Yes/No', 'riict-servicedesk' ),
			'number'   => __( 'Number', 'riict-servicedesk' ),
			'date'     => __( 'Date', 'riict-servicedesk' ),
			'email'    => __( 'Email address', 'riict-servicedesk' ),
			'user'     => __( 'User', 'riict-servicedesk' ),
		);
	}

	/**
	 * Braucht der Typ eine Optionsliste?
	 *
	 * @param string $type Feldtyp.
	 * @return bool
	 */
	public static function has_options( $type ) {
		return in_array( $type, array( 'select', 'radio' ), true );
	}

	/* =========================================================
	   DEFINITION
	   ========================================================= */

	/**
	 * Bereinigt eine Felddefinition aus dem Formular.
	 *
	 * Erwartet parallele Arrays (label[], type[], required[], options[], help[]).
	 *
	 * @param array $input Rohdaten.
	 * @return array Bereinigte Definitionen.
	 */
	public static function sanitize_definition( $input ) {
		$labels   = isset( $input['field_label'] ) ? (array) $input['field_label'] : array();
		$types    = isset( $input['field_type'] ) ? (array) $input['field_type'] : array();
		$required = isset( $input['field_required'] ) ? (array) $input['field_required'] : array();
		$options  = isset( $input['field_options'] ) ? (array) $input['field_options'] : array();
		$helps    = isset( $input['field_help'] ) ? (array) $input['field_help'] : array();

		$valid_types = array_keys( self::types() );
		$fields      = array();
		$used_keys   = array();

		foreach ( $labels as $index => $label ) {
			$label = sanitize_text_field( wp_unslash( $label ) );

			if ( '' === trim( $label ) ) {
				continue;
			}

			$type = isset( $types[ $index ] ) ? sanitize_key( wp_unslash( $types[ $index ] ) ) : 'text';
			$type = in_array( $type, $valid_types, true ) ? $type : 'text';

			// Schlüssel aus dem Label ableiten und eindeutig halten.
			$key = sanitize_key( remove_accents( $label ) );
			$key = $key ? $key : 'feld';
			$key = substr( $key, 0, 32 );

			$base    = $key;
			$counter = 1;

			while ( in_array( $key, $used_keys, true ) ) {
				$key = $base . '_' . ( ++$counter );
			}

			$used_keys[] = $key;

			$field = array(
				'key'      => $key,
				'label'    => $label,
				'type'     => $type,
				'required' => ! empty( $required[ $index ] ),
				'help'     => isset( $helps[ $index ] ) ? sanitize_text_field( wp_unslash( $helps[ $index ] ) ) : '',
				'options'  => array(),
			);

			if ( self::has_options( $type ) && isset( $options[ $index ] ) ) {
				$raw = sanitize_textarea_field( wp_unslash( $options[ $index ] ) );

				$field['options'] = array_values(
					array_filter(
						array_map( 'trim', preg_split( '/\r\n|\r|\n/', $raw ) )
					)
				);
			}

			$fields[] = $field;
		}

		return $fields;
	}

	/* =========================================================
	   FORMULAR
	   ========================================================= */

	/**
	 * Rendert alle Felder eines Katalogeintrags.
	 *
	 * @param array $fields Definitionen.
	 * @param array $values Vorbelegung (key => value).
	 */
	public static function render_form( $fields, $values = array() ) {
		foreach ( (array) $fields as $field ) {
			self::render_field( $field, isset( $values[ $field['key'] ] ) ? $values[ $field['key'] ] : '' );
		}
	}

	/**
	 * Rendert ein einzelnes Feld.
	 *
	 * @param array $field Definition.
	 * @param mixed $value Vorbelegung.
	 */
	public static function render_field( $field, $value = '' ) {
		$key      = $field['key'];
		$name     = 'riict_servicedesk_field[' . $key . ']';
		$id       = 'riict-servicedesk-field-' . $key;
		$required = ! empty( $field['required'] );
		$type     = $field['type'];
		?>
		<div class="riict-servicedesk-form-row riict-servicedesk-custom-field riict-servicedesk-custom-field-<?php echo esc_attr( $type ); ?>">
			<?php if ( 'checkbox' !== $type ) : ?>
				<label for="<?php echo esc_attr( $id ); ?>">
					<?php echo esc_html( $field['label'] ); ?>
					<?php if ( $required ) : ?>
						<span class="riict-servicedesk-required">*</span>
					<?php endif; ?>
				</label>
			<?php endif; ?>

			<?php
			switch ( $type ) {
				case 'textarea':
					printf(
						'<textarea name="%1$s" id="%2$s" rows="4"%3$s>%4$s</textarea>',
						esc_attr( $name ),
						esc_attr( $id ),
						$required ? ' required' : '',
						esc_textarea( (string) $value )
					);
					break;

				case 'select':
					printf( '<select name="%1$s" id="%2$s"%3$s>', esc_attr( $name ), esc_attr( $id ), $required ? ' required' : '' );
					echo '<option value="">' . esc_html__( '-- Please choose --', 'riict-servicedesk' ) . '</option>';

					foreach ( (array) $field['options'] as $option ) {
						printf(
							'<option value="%1$s"%2$s>%3$s</option>',
							esc_attr( $option ),
							selected( (string) $value, (string) $option, false ),
							esc_html( $option )
						);
					}

					echo '</select>';
					break;

				case 'radio':
					echo '<div class="riict-servicedesk-radio-group">';

					foreach ( (array) $field['options'] as $index => $option ) {
						printf(
							'<label class="riict-servicedesk-checkbox"><input type="radio" name="%1$s" value="%2$s"%3$s%4$s> %5$s</label>',
							esc_attr( $name ),
							esc_attr( $option ),
							checked( (string) $value, (string) $option, false ),
							( $required && 0 === $index ) ? ' required' : '',
							esc_html( $option )
						);
					}

					echo '</div>';
					break;

				case 'checkbox':
					printf(
						'<label class="riict-servicedesk-checkbox" for="%2$s"><input type="checkbox" name="%1$s" id="%2$s" value="1"%3$s%4$s> %5$s%6$s</label>',
						esc_attr( $name ),
						esc_attr( $id ),
						checked( (string) $value, '1', false ),
						$required ? ' required' : '',
						esc_html( $field['label'] ),
						$required ? ' <span class="riict-servicedesk-required">*</span>' : ''
					);
					break;

				case 'user':
					printf( '<select name="%1$s" id="%2$s"%3$s>', esc_attr( $name ), esc_attr( $id ), $required ? ' required' : '' );
					echo '<option value="">' . esc_html__( '-- Please choose --', 'riict-servicedesk' ) . '</option>';

					foreach ( RIICT_Servicedesk_Users::list_users( '', 200 ) as $user ) {
						printf(
							'<option value="%1$d"%2$s>%3$s</option>',
							(int) $user->ID,
							selected( (string) $value, (string) $user->ID, false ),
							esc_html( $user->display_name )
						);
					}

					echo '</select>';
					break;

				case 'number':
				case 'date':
				case 'email':
				case 'text':
				default:
					$input_type = in_array( $type, array( 'number', 'date', 'email' ), true ) ? $type : 'text';

					printf(
						'<input type="%1$s" name="%2$s" id="%3$s" value="%4$s"%5$s>',
						esc_attr( $input_type ),
						esc_attr( $name ),
						esc_attr( $id ),
						esc_attr( (string) $value ),
						$required ? ' required' : ''
					);
					break;
			}
			?>

			<?php if ( ! empty( $field['help'] ) ) : ?>
				<span class="riict-servicedesk-hint"><?php echo esc_html( $field['help'] ); ?></span>
			<?php endif; ?>
		</div>
		<?php
	}

	/* =========================================================
	   PRÜFUNG UND SPEICHERUNG
	   ========================================================= */

	/**
	 * Prüft und bereinigt die eingegebenen Werte.
	 *
	 * @param array $fields Definitionen.
	 * @param array $input  Rohwerte (key => value).
	 * @return array|WP_Error Bereinigte Werte oder Fehler.
	 */
	public static function validate( $fields, $input ) {
		$clean  = array();
		$errors = array();

		foreach ( (array) $fields as $field ) {
			$key   = $field['key'];
			$raw   = isset( $input[ $key ] ) ? wp_unslash( $input[ $key ] ) : '';
			$value = '';

			switch ( $field['type'] ) {
				case 'textarea':
					$value = sanitize_textarea_field( $raw );
					break;

				case 'checkbox':
					$value = $raw ? '1' : '';
					break;

				case 'number':
					$value = ( '' === $raw ) ? '' : (string) floatval( $raw );
					break;

				case 'date':
					$value = riict_servicedesk_sanitize_date( $raw );

					if ( '' !== trim( (string) $raw ) && '' === $value ) {
						$errors[] = sprintf(
							/* translators: %s: field name */
							__( '"%s" does not contain a valid date.', 'riict-servicedesk' ),
							$field['label']
						);
					}
					break;

				case 'email':
					$value = sanitize_email( $raw );

					if ( '' !== trim( (string) $raw ) && ! is_email( $value ) ) {
						$errors[] = sprintf(
							/* translators: %s: field name */
							__( '"%s" does not contain a valid email address.', 'riict-servicedesk' ),
							$field['label']
						);
					}
					break;

				case 'user':
					$value = absint( $raw ) ? (string) absint( $raw ) : '';

					if ( $value && ! get_userdata( (int) $value ) ) {
						$value = '';
					}
					break;

				case 'select':
				case 'radio':
					$value = sanitize_text_field( $raw );

					// Nur Werte aus der Optionsliste zulassen.
					if ( '' !== $value && ! in_array( $value, (array) $field['options'], true ) ) {
						$value = '';
					}
					break;

				case 'text':
				default:
					$value = sanitize_text_field( $raw );
					break;
			}

			if ( ! empty( $field['required'] ) && '' === (string) $value ) {
				$errors[] = sprintf(
					/* translators: %s: field name */
					__( 'The field "%s" is required.', 'riict-servicedesk' ),
					$field['label']
				);
			}

			$clean[ $key ] = $value;
		}

		if ( $errors ) {
			return new WP_Error( 'riict_servicedesk_field_validation', implode( ' ', $errors ), $errors );
		}

		return $clean;
	}

	/**
	 * Schreibt Werte und Momentaufnahme an den Vorgang.
	 *
	 * @param int   $ticket_id Vorgangs-ID.
	 * @param array $fields    Definitionen.
	 * @param array $values    Geprüfte Werte.
	 */
	public static function save( $ticket_id, $fields, $values ) {
		$ticket_id = absint( $ticket_id );
		$snapshot  = array();

		foreach ( (array) $fields as $field ) {
			$key   = $field['key'];
			$value = isset( $values[ $key ] ) ? $values[ $key ] : '';

			update_post_meta( $ticket_id, self::META_PREFIX . $key, $value );

			$snapshot[] = array(
				'key'     => $key,
				'label'   => $field['label'],
				'type'    => $field['type'],
				'value'   => $value,
				'display' => self::format_value( $field, $value ),
			);
		}

		update_post_meta( $ticket_id, self::META_SNAPSHOT, $snapshot );
	}

	/**
	 * Formatiert einen Wert für die Anzeige.
	 *
	 * @param array $field Definition.
	 * @param mixed $value Wert.
	 * @return string
	 */
	public static function format_value( $field, $value ) {
		if ( '' === (string) $value ) {
			return '—';
		}

		switch ( $field['type'] ) {
			case 'checkbox':
				return __( 'Yes', 'riict-servicedesk' );

			case 'date':
				return date_i18n( get_option( 'date_format' ), strtotime( (string) $value ) );

			case 'user':
				$user = get_userdata( (int) $value );

				return $user ? $user->display_name : '—';

			default:
				return (string) $value;
		}
	}

	/**
	 * Momentaufnahme eines Vorgangs.
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 * @return array
	 */
	public static function get_snapshot( $ticket_id ) {
		$snapshot = get_post_meta( absint( $ticket_id ), self::META_SNAPSHOT, true );

		return is_array( $snapshot ) ? $snapshot : array();
	}

	/**
	 * Gibt die ausgefüllten Felder eines Vorgangs aus.
	 *
	 * @param int $ticket_id Vorgangs-ID.
	 */
	public static function render_snapshot( $ticket_id ) {
		$snapshot = self::get_snapshot( $ticket_id );

		if ( ! $snapshot ) {
			return;
		}
		?>
		<div class="riict-servicedesk-field-values">
			<h3><?php esc_html_e( 'Details of the request', 'riict-servicedesk' ); ?></h3>
			<dl>
				<?php foreach ( $snapshot as $entry ) : ?>
					<dt><?php echo esc_html( $entry['label'] ); ?></dt>
					<dd>
						<?php
						if ( 'textarea' === $entry['type'] ) {
							echo nl2br( esc_html( (string) $entry['display'] ) );
						} else {
							echo esc_html( (string) $entry['display'] );
						}
						?>
					</dd>
				<?php endforeach; ?>
			</dl>
		</div>
		<?php
	}

	/**
	 * Momentaufnahme als Text – für E-Mails und den Vorgangsinhalt.
	 *
	 * @param array $fields Definitionen.
	 * @param array $values Werte.
	 * @return string
	 */
	public static function to_text( $fields, $values ) {
		$lines = array();

		foreach ( (array) $fields as $field ) {
			$value = isset( $values[ $field['key'] ] ) ? $values[ $field['key'] ] : '';

			$lines[] = $field['label'] . ': ' . self::format_value( $field, $value );
		}

		return implode( "\n", $lines );
	}
}
