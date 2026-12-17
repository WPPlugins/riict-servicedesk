<?php
/**
 * Leere Kommentarvorlage für Vorgänge.
 *
 * Auf einem Supportvorgang haben die WordPress-Kommentare nichts zu suchen;
 * die Unterhaltung läuft über die Antworten des Plugins. Manche Themes rufen
 * comments_template() allerdings ohne jede Prüfung auf und geben dann wenigstens
 * "Kommentare sind geschlossen" aus. Diese Datei tritt an deren Stelle und gibt
 * nichts aus — siehe RIICT_Servicedesk_Comments::empty_comments_template().
 *
 * @package RIICT_Servicedesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
