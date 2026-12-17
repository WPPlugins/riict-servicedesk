/**
 * Servicedesk Frontend
 *
 * Hinweis zum Page Builder: Der Editor legt ein verstecktes <textarea> mit dem
 * Namen "riict_servicedesk_content" an und synchronisiert es beim Absenden des Formulars
 * in der Capture-Phase — also bevor dieser Handler läuft. Deshalb wird der Wert
 * hier über den NAMEN gelesen und nicht über eine feste ID.
 *
 * Anhänge werden per FormData übertragen, damit $_FILES serverseitig ankommt.
 */
(function ($) {
	'use strict';

	var i18n = ( window.riict_servicedesk_ajax && window.riict_servicedesk_ajax.i18n ) ? window.riict_servicedesk_ajax.i18n : {};

	function t( key, fallback ) {
		return i18n[ key ] || fallback;
	}

	function esc( text ) {
		return $( '<div>' ).text( text == null ? '' : text ).html();
	}

	function formatBytes( bytes ) {
		if ( bytes >= 1048576 ) {
			return Math.round( bytes / 1048576 ) + ' MB';
		}

		return Math.round( bytes / 1024 ) + ' KB';
	}

	/**
	 * Prüft ein Datei-Feld gegen die data-Attribute aus render_field().
	 *
	 * @param {HTMLInputElement} input Datei-Feld.
	 * @return {string} Fehlermeldung oder leerer String.
	 */
	function validateFiles( input ) {
		if ( ! input || ! input.files || ! input.files.length ) {
			return '';
		}

		var maxSize  = parseInt( input.getAttribute( 'data-riict-servicedesk-max-size' ), 10 ) || 0;
		var maxFiles = parseInt( input.getAttribute( 'data-riict-servicedesk-max-files' ), 10 ) || 0;

		if ( maxFiles && input.files.length > maxFiles ) {
			return t( 'tooManyFiles', 'At most %d files are allowed.' ).replace( '%d', maxFiles );
		}

		for ( var i = 0; i < input.files.length; i++ ) {
			if ( maxSize && input.files[ i ].size > maxSize ) {
				return t( 'fileTooLarge', 'The file "%s" is too large (at most %m).' )
					.replace( '%s', input.files[ i ].name )
					.replace( '%m', formatBytes( maxSize ) );
			}
		}

		return '';
	}

	// Direkte Rückmeldung an jedem Datei-Feld, auch außerhalb des AJAX-Formulars.
	$( document ).on( 'change', 'input[type="file"][data-riict-servicedesk-max-size]', function () {
		var $row  = $( this ).closest( '.riict-servicedesk-upload-row' );
		var error = validateFiles( this );
		var $hint = $row.find( '.riict-servicedesk-upload-error' );

		if ( ! $hint.length ) {
			$hint = $( '<span class="riict-servicedesk-upload-error"></span>' ).appendTo( $row );
		}

		if ( error ) {
			$hint.text( error ).show();
			this.value = '';
		} else {
			$hint.hide();
		}
	} );

	/**
	 * Blendet die Zusatzfelder der gewählten Vorgangsart ein.
	 *
	 * Felder anderer Arten werden nicht nur versteckt, sondern über das
	 * disabled-Attribut auch vom Absenden ausgenommen – sonst landeten etwa
	 * Change-Angaben an einer Störung.
	 */
	function applyType( $form ) {
		var $select = $form.find( '[data-riict-servicedesk-type-select]' );
		var type    = $select.length ? $select.val() : $form.find( '[name="riict_servicedesk_type"]' ).val();

		$form.find( '[data-riict-servicedesk-for]' ).each( function () {
			var $block = $( this );
			var active = ( $block.data( 'riict-servicedesk-for' ) === type );

			$block.toggle( active );
			$block.find( 'input, select, textarea' ).prop( 'disabled', ! active );
		} );

		var $hint   = $form.find( '[data-riict-servicedesk-type-hint]' );
		var $option = $select.find( 'option:selected' );

		if ( $hint.length && $option.length ) {
			$hint.text( $option.data( 'riict-servicedesk-hint' ) || '' );
		}
	}

	$( function () {
		var $form = $( '#riict-servicedesk-ticket-form' );

		if ( ! $form.length || ! window.riict_servicedesk_ajax ) {
			return;
		}

		applyType( $form );

		$form.on( 'change', '[data-riict-servicedesk-type-select]', function () {
			applyType( $form );
		} );

		var $message   = $form.find( '.riict-servicedesk-form-message' );
		var $submitBtn = $form.find( 'button[type="submit"]' );
		var submitText = $submitBtn.text();

		function showMessage( html, type ) {
			$message
				.removeClass( 'success error' )
				.addClass( type )
				.html( html )
				.fadeIn();
		}

		function fieldValue( name ) {
			var $field = $form.find( '[name="' + name + '"]' );

			return $field.length ? $.trim( $field.val() || '' ) : '';
		}

		function hasText( html ) {
			if ( ! html ) {
				return false;
			}

			// Builder-Inhalte gelten als befüllt, sobald ein Element vorhanden ist.
			if ( html.indexOf( 'fpb-widget' ) !== -1 ) {
				return true;
			}

			return $.trim( $( '<div>' ).html( html ).text() ) !== '';
		}

		$form.on( 'submit', function ( e ) {
			e.preventDefault();

			var title   = fieldValue( 'riict_servicedesk_title' );
			var content = fieldValue( 'riict_servicedesk_content' );

			if ( ! title || ! hasText( content ) ) {
				showMessage( esc( t( 'required', 'Please fill in every required field.' ) ), 'error' );
				return;
			}

			var fileInput = $form.find( 'input[type="file"][data-riict-servicedesk-max-size]' ).get( 0 );
			var fileError = validateFiles( fileInput );

			if ( fileError ) {
				showMessage( esc( fileError ), 'error' );
				return;
			}

			/*
			 * FormData aus dem Formular selbst aufbauen – nicht Feld für Feld.
			 * So reisen alle Felder mit, auch die Honeypot-Felder des
			 * Spam-Schutzes und künftige Zusatzfelder. Genau hier lag der
			 * Fehler, der das Anlegen seit Version 2.2 verhindert hat.
			 */
			var data = new FormData( $form.get( 0 ) );

			data.set( 'action', 'riict_servicedesk_create_ticket' );
			data.set( 'nonce', window.riict_servicedesk_ajax.nonce );

			// Der Page Builder synchronisiert sein verstecktes Feld erst beim
			// Absenden; den geprüften Wert deshalb ausdrücklich nachtragen.
			data.set( 'riict_servicedesk_content', content );

			// Das Dateifeld heißt im Formular riict_servicedesk_attachments[]; FormData hat es
			// bereits übernommen, leere Einträge müssen aber raus.
			if ( ! fileInput || ! fileInput.files || ! fileInput.files.length ) {
				data.delete( 'riict_servicedesk_attachments[]' );
			}

			$submitBtn.prop( 'disabled', true ).text( t( 'sending', 'Sending …' ) );

			$.ajax( {
				url:         window.riict_servicedesk_ajax.ajax_url,
				type:        'POST',
				data:        data,
				processData: false,
				contentType: false
			} ).done( function ( response ) {
				if ( response && response.success ) {
					var html = esc( response.data.message );

					if ( response.data.warnings && response.data.warnings.length ) {
						html += '<ul class="riict-servicedesk-alert-list">';
						$.each( response.data.warnings, function ( idx, warning ) {
							html += '<li>' + esc( warning ) + '</li>';
						} );
						html += '</ul>';
					}

					showMessage( html, 'success' );

					if ( response.data.riict_servicedesk_ticket_url ) {
						window.setTimeout( function () {
							window.location.href = response.data.riict_servicedesk_ticket_url;
						}, 2000 );
					} else {
						$form[ 0 ].reset();
					}

					return;
				}

				var msg = t( 'generic', 'Something went wrong.' );

				if ( response && response.data ) {
					msg = ( typeof response.data === 'string' ) ? response.data : ( response.data.message || msg );
				}

				showMessage( esc( msg ), 'error' );
			} ).fail( function () {
				showMessage( esc( t( 'connection', 'Connection error. Please try again.' ) ), 'error' );
			} ).always( function () {
				$submitBtn.prop( 'disabled', false ).text( submitText || t( 'submit', 'Create ticket' ) );
			} );
		} );
	} );
})( jQuery );

/**
 * Servicedesk – klickbare Zeilen in der Vorgangsliste.
 *
 * Die Zeile führt zum Vorgang. Klicks auf Links, Schaltflächen und
 * Formularelemente behalten ihre eigene Wirkung, und wer Text markiert,
 * wird nicht weggeschickt. Die Titelspalte bleibt ein echter Link, damit
 * die Liste auch per Tastatur bedienbar ist.
 */
(function ($) {
	'use strict';

	$( function () {
		$( document ).on( 'click', 'tr[data-riict-servicedesk-href]', function ( event ) {
			if ( $( event.target ).closest( 'a, button, input, select, textarea, label' ).length ) {
				return;
			}

			var selection = window.getSelection ? String( window.getSelection() ) : '';

			if ( selection.length > 0 ) {
				return;
			}

			var href = $( this ).attr( 'data-riict-servicedesk-href' );

			if ( ! href ) {
				return;
			}

			// Mittelklick und Strg/Cmd-Klick öffnen in einem neuen Tab.
			if ( event.metaKey || event.ctrlKey ) {
				window.open( href, '_blank', 'noopener' );
				return;
			}

			window.location.href = href;
		} );
	} );
})( jQuery );


/**
 * Servicedesk - Dark Mode.
 *
 * Drei Zustände: System (auto), Hell, Dunkel. Die Wahl liegt im localStorage
 * und gilt deshalb auch für Gäste ohne Benutzerkonto. Solange "auto" aktiv
 * ist, folgt das Design dem Betriebssystem auch während der Sitzung.
 */
(function ($) {
	'use strict';

	var KEY  = 'riict-servicedesk-theme';
	var ATTR = 'data-riict-servicedesk-theme';
	var i18n = ( window.riict_servicedesk_ajax && window.riict_servicedesk_ajax.i18n ) ? window.riict_servicedesk_ajax.i18n : {};

	function t( key, fallback ) {
		return i18n[ key ] || fallback;
	}

	function stored() {
		try {
			return localStorage.getItem( KEY ) || 'auto';
		} catch ( e ) {
			return 'auto';
		}
	}

	function save( value ) {
		try {
			localStorage.setItem( KEY, value );
		} catch ( e ) {}
	}

	function systemDark() {
		return !!( window.matchMedia && window.matchMedia( '(prefers-color-scheme: dark)' ).matches );
	}

	function isDark() {
		var value = stored();
		return value === 'dark' || ( value === 'auto' && systemDark() );
	}

	function label( value ) {
		if ( value === 'light' ) {
			return t( 'themeLight', 'Light' );
		}
		if ( value === 'dark' ) {
			return t( 'themeDark', 'Dark' );
		}
		return t( 'themeSystem', 'System' );
	}

	function apply( $button ) {
		document.documentElement.setAttribute( ATTR, isDark() ? 'dark' : 'light' );

		if ( $button ) {
			var text = t( 'themeLabel', 'Colour scheme' ) + ': ' + label( stored() );
			$button.attr( 'aria-label', text ).attr( 'title', text );
		}
	}

	$( function () {
		var $button = $( '<button type="button" class="riict-servicedesk-theme-toggle"><span class="dashicons dashicons-lightbulb" aria-hidden="true"></span></button>' );

		$button.on( 'click', function () {
			var value = stored();
			save( value === 'auto' ? 'light' : ( value === 'light' ? 'dark' : 'auto' ) );
			apply( $button );
		} );

		$( 'body' ).append( $button );
		apply( $button );

		var query = window.matchMedia ? window.matchMedia( '(prefers-color-scheme: dark)' ) : null;

		if ( query ) {
			var onChange = function () {
				if ( stored() === 'auto' ) {
					apply( $button );
				}
			};

			if ( query.addEventListener ) {
				query.addEventListener( 'change', onChange );
			} else if ( query.addListener ) {
				query.addListener( onChange );
			}
		}
	} );
})( jQuery );
