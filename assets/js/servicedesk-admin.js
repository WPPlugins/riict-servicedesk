/**
 * Servicedesk Admin – Tabs auf der Einstellungsseite.
 */
(function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var tabs = document.querySelectorAll( '.nav-tab[data-riict-servicedesk-tab]' );

		if ( ! tabs.length ) {
			return;
		}

		function activate( name ) {
			document.querySelectorAll( '.riict-servicedesk-tab-content' ).forEach( function ( el ) {
				el.style.display = 'none';
			} );

			tabs.forEach( function ( el ) {
				el.classList.toggle( 'nav-tab-active', el.getAttribute( 'data-riict-servicedesk-tab' ) === name );
			} );

			var panel = document.getElementById( 'riict-servicedesk-tab-' + name );

			if ( panel ) {
				panel.style.display = 'block';
			}
		}

		tabs.forEach( function ( tab ) {
			tab.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				var name = tab.getAttribute( 'data-riict-servicedesk-tab' );
				activate( name );
				window.history.replaceState( null, '', '#' + name );
			} );
		} );

		if ( window.location.hash ) {
			activate( window.location.hash.replace( '#', '' ) );
		}
	} );
})();

/**
 * Servicedesk – Tabs der Frontend-Verwaltung [riict_servicedesk_admin].
 */
(function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var tabs = document.querySelectorAll( '.riict-servicedesk-admin-tab[data-riict-servicedesk-target]' );

		if ( ! tabs.length ) {
			return;
		}

		var panels = document.querySelectorAll( '.riict-servicedesk-admin-panel' );

		function activate( name ) {
			var found = false;

			panels.forEach( function ( panel ) {
				var match = ( panel.id === 'riict-servicedesk-tab-' + name );
				panel.classList.toggle( 'is-active', match );
				found = found || match;
			} );

			tabs.forEach( function ( tab ) {
				tab.classList.toggle( 'is-active', tab.getAttribute( 'data-riict-servicedesk-target' ) === name );
			} );

			return found;
		}

		tabs.forEach( function ( tab ) {
			tab.addEventListener( 'click', function () {
				var name = tab.getAttribute( 'data-riict-servicedesk-target' );

				if ( activate( name ) ) {
					window.history.replaceState( null, '', '#riict-servicedesk-tab-' + name );
				}
			} );
		} );

		// Nach dem Speichern auf dem richtigen Reiter landen.
		if ( window.location.hash.indexOf( '#riict-servicedesk-tab-' ) === 0 ) {
			activate( window.location.hash.replace( '#riict-servicedesk-tab-', '' ) );
		}
	} );
})();

/**
 * Servicedesk – Feldbaukasten des Servicekatalogs.
 *
 * Alle Eingabefelder einer Zeile tragen denselben Index, damit Bezeichnung,
 * Typ, Pflichtkennzeichen, Hilfetext und Optionen serverseitig zusammenfinden.
 */
(function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var builder = document.querySelector( '[data-riict-servicedesk-field-builder]' );

		if ( ! builder ) {
			return;
		}

		function renumber() {
			var rows = builder.querySelectorAll( '[data-riict-servicedesk-row]' );

			rows.forEach( function ( row, index ) {
				row.querySelectorAll( '[name]' ).forEach( function ( input ) {
					input.name = input.name.replace( /\[\d*\]/, '[' + index + ']' );
				} );
			} );
		}

		function toggleOptions( row ) {
			var select = row.querySelector( '.riict-servicedesk-field-type' );
			var box    = row.querySelector( 'textarea' );

			if ( ! select || ! box ) {
				return;
			}

			var needsOptions = ( 'select' === select.value || 'radio' === select.value );

			box.style.display = needsOptions ? '' : 'none';
		}

		// Optionsfeld nur bei Auswahllisten zeigen.
		builder.querySelectorAll( '[data-riict-servicedesk-row]' ).forEach( toggleOptions );

		builder.addEventListener( 'change', function ( event ) {
			if ( event.target.classList.contains( 'riict-servicedesk-field-type' ) ) {
				toggleOptions( event.target.closest( '[data-riict-servicedesk-row]' ) );
			}
		} );

		// Zeile entfernen.
		builder.addEventListener( 'click', function ( event ) {
			var button = event.target.closest( '[data-riict-servicedesk-remove-field]' );

			if ( ! button ) {
				return;
			}

			var rows = builder.querySelectorAll( '[data-riict-servicedesk-row]' );

			// Die letzte Zeile bleibt als Eingabemöglichkeit stehen.
			if ( rows.length <= 1 ) {
				button.closest( '[data-riict-servicedesk-row]' ).querySelectorAll( 'input[type="text"], textarea' ).forEach( function ( el ) {
					el.value = '';
				} );

				return;
			}

			button.closest( '[data-riict-servicedesk-row]' ).remove();
			renumber();
		} );

		// Zeile hinzufügen.
		var addButton = document.querySelector( '[data-riict-servicedesk-add-field]' );

		if ( addButton ) {
			addButton.addEventListener( 'click', function () {
				var rows = builder.querySelectorAll( '[data-riict-servicedesk-row]' );
				var last = rows[ rows.length - 1 ];

				if ( ! last ) {
					return;
				}

				var clone = last.cloneNode( true );

				clone.querySelectorAll( 'input[type="text"], textarea' ).forEach( function ( el ) {
					el.value = '';
				} );

				clone.querySelectorAll( 'input[type="checkbox"]' ).forEach( function ( el ) {
					el.checked = false;
				} );

				builder.appendChild( clone );
				renumber();
				toggleOptions( clone );

				var first = clone.querySelector( 'input[type="text"]' );

				if ( first ) {
					first.focus();
				}
			} );
		}
	} );
})();
