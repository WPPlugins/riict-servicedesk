=== RIICT Servicedesk ===
Contributors: riict
Tags: helpdesk, ticket, support, servicedesk, itil, change management
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 4.2.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Servicedesk auf Basis normaler WordPress-Beiträge – Störungen, Service Requests und Changes mit Workflow, Genehmigungen, Servicekatalog, Change-Kalender und Mail-Eingang.

== Description ==

Servicedesk verwandelt normale WordPress-Beiträge in ein vollständiges
Servicedesk-System. Störungen, Service Requests und Changes teilen sich einen
Unterbau, unterscheiden sich aber in Status, Workflow und Zusatzfeldern. Es wird
weder eine eigene Tabelle noch ein eigener Post-Type angelegt; die Vorgänge
bleiben gewöhnliche Beiträge und überstehen eine Deinstallation.

= Drei Vorgangsarten, ein System =

* **Störung** — etwas ist kaputt und muss wiederhergestellt werden
* **Service Request** — etwas wird angefordert, meist über den Servicekatalog
* **Change** — eine geplante Änderung mit Risiko, Zeitfenster und Rollback-Plan

Mit der optionalen Problemverwaltung lassen sich mehrere Störungen unter einer
bekannten Ursache bündeln, mit sichtbarem Workaround und behebendem Change.

Funktionen:

* Status, Priorität und Kategorie als Taxonomien, Workflows je Vorgangsart serverseitig erzwungen
* Servicekatalog mit frei definierbaren Formularfeldern je Eintrag
* Genehmigungen je Kategorie oder Katalogeintrag, Begründung bei Ablehnung, Protokoll und Vertretung
* Change Management mit Änderungsart, Risikomatrix, Zeitfenster, betroffenen Systemen sowie Umsetzungs-, Test- und Rollback-Plan
* Change-Kalender mit Erkennung von Überschneidungen und Freeze-Perioden
* Verlauf, sichtbare Antworten und interne Notizen direkt am Vorgang
* Dateianhänge in einem geschützten Verzeichnis mit berechtigungsgeprüfter Auslieferung
* E-Mail-Eingang über IMAP: neue Vorgänge und Antworten direkt aus einem Postfach
* E-Mail-Benachrichtigungen bei Erstellung, Statuswechsel, Zuweisung, Genehmigung und Antwort
* Fälligkeiten je Priorität und tägliche Sammelmail für überfällige Vorgänge
* Eigene Rollen (Kunde, Agent, Manager) statt Redakteursrechte
* Vorgänge aus Blog, Feed, Suche, Archiven, REST-API, Sitemap und oEmbed ausgeschlossen
* Vollständige Verwaltung im Frontend – ohne Zugriff auf wp-admin
* Signierte Gastlinks, Honeypot und Drosselung
* REST-Schnittstelle für Zabbix, Checkmk und ähnliche Systeme
* Deutsch und Englisch enthalten, weitere Sprachen ohne Codeänderung

= Shortcodes =

Ein Shortcode pro Seite. Das Plugin legt die Seiten auf Wunsch selbst an und
kennzeichnet sie in der Seitenliste.

* `[riict_servicedesk_ticket_form type="incident"]` — Vorgang melden
* `[riict_servicedesk_ticket_list show_filters="true"]` — Liste mit Filtern
* `[riict_servicedesk_ticket_single]` — Detailansicht (meist nicht nötig)
* `[riict_servicedesk_catalog]` — Servicekatalog
* `[riict_servicedesk_change_form]` — Change erfassen
* `[riict_servicedesk_change_calendar]` — Change-Kalender
* `[riict_servicedesk_approvals]` — Meine Genehmigungen
* `[riict_servicedesk_admin]` — Verwaltung im Frontend
* `[riict_servicedesk_docs]` — Anleitung auf einer Seite anzeigen

Die vollständige Attributreferenz liegt in `docs/SHORTCODES.md`, die deutsche
in `docs/KONFIGURATION.de.md`, und im Backend unter *RIICT Servicedesk →
Dokumentation*.

= Auswertung =

Die Auswertung ist ein Dashboard: Kennzahlen mit Vergleich zum vorherigen
Zeitraum, ein Diagramm Eingang gegen gelöst, die Rückstandsaufteilung nach
Fälligkeit, Verteilungen nach Art, Status, Kategorie und Priorität sowie eine
Tabelle mit Median und Mittelwert der Lösungsdauer. Zeiträume: 30 Tage,
90 Tage, 12 Monate und gesamt. Der CSV-Export enthält eine Zeile je Vorgang,
semikolonsepariert und mit Byte Order Mark für Excel.

Die Ansichten nutzen auf Servicedesk-Seiten die verfügbare Breite bis 1824px und
passen sich kleineren Bildschirmen an. Andere Seiten des Themes bleiben
unverändert.

= Dark Mode =

Alle Servicedesk-Ansichten unterstützen ein dunkles Farbschema. Standardmäßig
folgt es der Systemeinstellung; ein kleiner Umschalter unten rechts wechselt
zwischen *System*, *Hell* und *Dunkel* und merkt sich die Wahl lokal. Ein
Benutzerkonto ist dafür nicht nötig. Der Rest der Website behält die Farben des
Themes. Betreiber können die Funktion über den Filter
`riict_servicedesk_dark_mode` abschalten.

= Dokumentation =

Das Plugin enthält eine Kurzanleitung für Administratoren
(`docs/KURZANLEITUNG.de.md`), einen Schnellstart für normale Anwender
(`docs/QUICKSTART-ANWENDER.de.md`), eine vollständige Bedienungsanleitung
(`docs/BEDIENUNG.de.md`), ein Konfigurationshandbuch mit allen Einstellungen,
Hooks und Shortcodes (`docs/KONFIGURATION.de.md`), eine ausführliche
Installationsanleitung (`docs/INSTALLATION.de.md`) sowie eine Produktbeschreibung
mit kopierbereiten Kurztexten (`docs/BESCHREIBUNG.de.md`).

= Anleitungen auf Seiten =

`[riict_servicedesk_docs doc="quickstart"]` zeigt eine Anleitung direkt aus der
Markdown-Datei im Plugin-Ordner an. Die Seite speichert nur den Shortcode, nicht
den Text – ein Plugin-Update aktualisiert deshalb automatisch alle Seiten mit
Anleitungen. Verfügbar sind `quickstart` (Einrichtung), `anwender`
(Anwender-Schnellstart), `beschreibung` (Produktbeschreibung), `bedienung`,
`konfiguration`, `installation`, `shortcodes`, `uebersetzung`, `wordpress` und
`all`. Kurzformen wie `[riict_servicedesk_anwender]`,
`[riict_servicedesk_beschreibung]` und `[riict_servicedesk_quickstart]` gehen
ebenfalls. Mit `access="all|login|agent|manage"` lässt sich der Zugang
einschränken.

= Integration: Frontend Page Builder =

Ist das Plugin **Frontend Page Builder** aktiv, nutzt Servicedesk dessen
Drag-&-Drop-Editor automatisch für Beschreibungen und Antworten. Fehlt das
Plugin, fällt Servicedesk auf `wp_editor()` beziehungsweise ein einfaches
Textfeld zurück – es besteht keine harte Abhängigkeit.

Abschaltbar unter *RIICT Servicedesk → Einstellungen → Allgemein*.

== Installation ==

1. `riict-servicedesk-4.2.9.zip` in *Plugins → Installieren → Plugin hochladen*
   hochladen und aktivieren. Danach einmal *Einstellungen → Permalinks* öffnen
   und speichern.
2. Der Einrichtung in vier Schritten folgen: Umfang, Seiten, E-Mail, Prüfliste.
   Sie legt je Ansicht eine Seite an; vorhandene Seiten mit passendem Shortcode
   werden erkannt und nicht überschrieben.
3. Unter *Benachrichtigungen* dieselbe Absenderadresse wie das Eingangspostfach
   eintragen und Genehmiger je Kategorie oder Katalogeintrag festlegen.
4. Für den Mail-Eingang ist die PHP-Erweiterung `imap` nötig. Auf Seiten mit
   wenigen Besuchern einen Systemcron einrichten.
5. Zur Kontrolle *RIICT Servicedesk → Auswertung* öffnen.

Die Kurzanleitung liegt in `docs/KURZANLEITUNG.de.md`, die ausführliche
Einrichtung in `docs/INSTALLATION.de.md`.

= Wie sicher sind die Anhänge? =

Anhänge landen nicht im normalen Upload-Ordner, sondern in
`wp-content/uploads/riict-servicedesk-attachments/`. Dieses Verzeichnis wird bei der
Aktivierung mit einer `.htaccess` gegen Direktzugriff gesperrt; ausgeliefert
wird ausschließlich über `?riict_servicedesk_file=ID`, wobei bei jedem Abruf geprüft wird, ob
der Benutzer das zugehörige Ticket sehen darf. Dateinamen werden zusätzlich um
eine Zufallskomponente ergänzt.

**nginx:** Dort wirkt keine `.htaccess`. Ergänze in deiner Server-Konfiguration:

`location ^~ /wp-content/uploads/riict-servicedesk-attachments/ { deny all; return 403; }`

Hochgeladene Dateien werden doppelt geprüft: Endung gegen eine Whitelist und
zusätzlich der tatsächliche Dateiinhalt über `wp_check_filetype_and_ext()`.
Ausführbare Formate (php, js, svg, html) gehören nicht in die Whitelist.

= Brauchen Agenten weiterhin die Rolle Redakteur? =

Nein. Ab Version 2.2 gibt es die Rollen *Servicedesk-Kunde*, *Servicedesk-Agent*
und *Servicedesk-Manager*. Die Meta-Capabilities `edit_post`, `read_post` und
`delete_post` werden für Tickets über `map_meta_cap` auf die Plugin-Rechte
abgebildet – ein Agent kann Tickets bearbeiten, ohne Zugriff auf Beiträge,
Seiten oder die Mediathek zu haben. Administratoren und Redakteure behalten ihre
bisherigen Rechte, bestehende Installationen laufen unverändert weiter.

Eine Übersicht aller Rechte steht unter *Servicedesk → Einstellungen → Rollen*.

= Wie funktioniert der Gastzugang? =

Legt ein Gast ein Ticket an, erhält er einen Link mit einem signierten Token
(HMAC aus Ticket-ID und E-Mail-Adresse, gebunden an die WordPress-Salts). Damit
kann er sein Ticket einsehen, antworten und Dateien anhängen – aber nichts
bearbeiten und keine internen Notizen sehen. Es wird nichts gespeichert; ein
Wechsel der Salts entwertet alle ausgegebenen Links auf einen Schlag.

= Wie binde ich das an unser LDAP an? =

Das Plugin bringt keine eigene LDAP-Anbindung mit – es setzt auf den Konten auf,
die dein LDAP-Plugin in WordPress anlegt. Zwei Stellschrauben gibt es unter
*Benutzer & LDAP*:

* **Rolle für neu angelegte Benutzer** – greift bei jeder Neuanlage, also auch
  bei der ersten Anmeldung über das Verzeichnis. Setzt ein LDAP-Plugin selbst
  eine Rolle, hat diese Vorrang.
* **Absender per E-Mail-Adresse zuordnen** – eingehende Mails werden dem Konto
  mit derselben Adresse zugeschrieben. Damit erscheint das Verzeichniskonto als
  Melder, ohne dass ein zweites Konto entsteht.

Reicht die Adresse nicht aus (etwa bei Alias-Adressen im Verzeichnis), lässt
sich die Suche über den Filter `riict_servicedesk_find_user_by_email` erweitern.

Bei LDAP-Betrieb empfiehlt sich unter *Mail-Eingang* für "Unbekannte Absender"
die Einstellung **Als Gast-Ticket anlegen** oder **Verwerfen**. Das Plugin
legt grundsätzlich keine WordPress-Konten an und meldet nie einen Benutzer an;
Konten entstehen ausschließlich über dein Verzeichnis- oder Mitgliedschafts-Plugin.

= Wie richte ich den Mail-Eingang ein? =

Voraussetzung ist die PHP-Erweiterung `imap`. Lege ein eigenes Postfach an
(z. B. support@…), trage es unter *Mail-Eingang* ein und setze dieselbe Adresse
unter *Benachrichtigungen → Absenderadresse*. Ausgehende Mails bekommen dann
eine Referenz wie `[#SD-42]` im Betreff; Antworten darauf landen automatisch am
richtigen Ticket. Fehlt die Referenz, wird über `In-Reply-To` gesucht – erst
danach entsteht ein neues Ticket.

Der Abruf läuft über Cron. Auf Seiten mit wenig Zugriffen bitte einen Systemcron
einrichten und `DISABLE_WP_CRON` setzen, sonst wird unregelmäßig abgeholt. Der
Status steht in der Frontend-Verwaltung unter *Diagnose*.

= Können Kunden alles selbst konfigurieren? =

Ja. Lege eine Seite mit `[riict_servicedesk_admin]` an und gib sie Benutzern mit der Rolle
*Servicedesk-Manager*. Dort lassen sich alle Einstellungen, Status, Prioritäten,
Kategorien und Benutzerrollen verwalten sowie der Mail-Eingang testen – ohne
Zugriff auf wp-admin. Backend und Frontend rendern aus demselben Schema, es kann
also nichts auseinanderlaufen.

= Wie hängen Störung, Service Request und Change zusammen? =

Alle drei sind Vorgänge auf demselben Unterbau und unterscheiden sich über die
Taxonomie `riict_servicedesk_record_type`. Dadurch gelten Sichtbarkeitsprüfung, Rollen,
Anhänge, Konversation, REST-Schutz und Mail-Eingang unverändert für alle Arten;
unterschiedlich sind nur Statusset, Workflow und Zusatzfelder.

Die Referenz eines Vorgangs richtet sich nach der Art: `INC-42`, `REQ-43`,
`CHG-44`. Vorgänge aus Versionen vor 3.1 tragen keinen Typ und gelten als
Störung; die alte Referenz `SD-42` wird beim Mail-Eingang weiterhin erkannt.

= Wo wähle ich die Vorgangsart? =

Im Erfassungsformular `[riict_servicedesk_ticket_form]` steht eine Auswahl, sofern mehr als
eine Art zur Verfügung steht. Angeboten werden nur aktivierte Arten, und
Changes nur Benutzern mit dem Recht `riict_servicedesk_create_changes`. Gäste können
ausschließlich Störungen melden.

Mit `[riict_servicedesk_ticket_form type="incident"]` lässt sich das Formular auf eine Art
festlegen — nützlich, um getrennte Seiten für Störungsmeldung und
Change-Erfassung anzubieten.

Für Service Requests bleibt der Servicekatalog der bessere Weg, weil er
geführte Formulare mit eigenen Feldern bietet. Das freie Formular ist der
Ausweg für Anforderungen, für die es keinen Katalogeintrag gibt.

= Wie funktionieren Genehmigungen? =

Der Genehmiger wird pro Kategorie hinterlegt (*Verwaltung → Genehmiger*);
Katalogeinträge können einen eigenen Genehmiger mitbringen, der Vorrang hat.
Greift beides nicht, springt der Standardgenehmiger aus den Einstellungen ein.

Beim Einreichen wird der ermittelte Genehmiger am Vorgang festgeschrieben – eine
spätere Umkonfiguration verschiebt laufende Genehmigungen also nicht. Ablehnen
erfordert eine Begründung, beide Entscheidungen landen im Verlauf. Benutzer mit
dem Recht `riict_servicedesk_approve` (Rolle *Servicedesk-Manager*) können als Vertretung
entscheiden.

Der Genehmigungsschritt lässt sich nicht über die Statusauswahl umgehen: Solange
eine Entscheidung aussteht, sind "Genehmigt", "Abgelehnt", "Geplant" und
"In Umsetzung" gesperrt.

= Was leistet das Change Management? =

Jeder Change hat eine Änderungsart (Standard, Normal, Notfall), eine Bewertung
aus Risiko und Auswirkung, ein geplantes Zeitfenster, betroffene Systeme sowie
Umsetzungs-, Test- und Rollback-Plan.

* **Standard-Changes** gelten als vorab genehmigt und überspringen die Genehmigung.
* **Ohne Zeitfenster** lässt sich ein Change weder planen noch umsetzen.
* **Überschneidungen** mit anderen Changes werden am Vorgang angezeigt, gemeinsame
  Systeme zuerst.
* **Freeze-Perioden** sperren Genehmigung, Planung und Umsetzung. Notfall-Changes
  sind davon ausgenommen.

Der Change-Kalender (`[riict_servicedesk_change_calendar]`) zeigt den Monat als Raster, farblich
nach Bewertung, mit schraffierten Freeze-Tagen.

= Warum tauchte früher Servicedesk-Zubehör unter "Beiträge" auf? =

Weil Vorgänge technisch WordPress-Beiträge sind, hingen die Taxonomien Status,
Priorität und Kategorie bis Version 3.1 im Menü unter *Beiträge*. Ab 3.2 sind
sie dort verschwunden und stehen im eigenen Menü unter *Stammdaten*.

Auch die Ticketspalten in der Beitragsliste und die Box "Vorgangsdaten" im
Beitragseditor sind standardmäßig aus. Beides lässt sich unter *Darstellung*
wieder einschalten, falls du Vorgänge bewusst zwischen deinen Beiträgen
verwalten willst.

Die Box "Vorgangsdaten" erscheint weiterhin an Beiträgen, die bereits Vorgänge
sind — sonst käme man an Bearbeiter, Fälligkeit und interne Notizen im Backend
nicht heran.

= Kann ich das Plugin unter eigenem Namen anbieten? =

Ja. Unter *Darstellung → Anzeigename* trägst du ein, wie das Plugin im
Backend-Menü und auf den Verwaltungsseiten heißen soll. Voreingestellt ist
"RIICT Servicedesk". Der Filter `riict_servicedesk_brand_name` erlaubt dasselbe im Code.

== Frequently Asked Questions ==

= Tauchen Tickets in meinem Blog auf? =

Nein, sofern die Einstellung „Blog schützen" aktiv ist (Standard). Tickets
werden dann aus Blogliste, Feed, Suche sowie Kategorie-, Schlagwort-, Datums-
und Autorenarchiven entfernt. Über die Permalink-URL bleiben sie für
Berechtigte erreichbar.

= Wer darf welche Tickets sehen? =

Agenten (standardmäßig alle mit der Berechtigung `edit_others_posts`, also
Redakteure und höher) sehen alle Tickets. Alle anderen sehen nur eigene und
ihnen zugewiesene Tickets. Der Zugriff wird sowohl beim Shortcode als auch
beim direkten Aufruf der Ticket-URL geprüft.

= Was passiert bei einem Update von Version 1.x? =

Bestehende Tickets, Terms und Verlaufseinträge bleiben erhalten. Beim ersten
Aufruf des Adminbereichs werden die Kommentarzähler aller Tickets neu berechnet,
weil Version 1 die Verlaufseinträge fälschlich mitgezählt hat.

== Changelog ==

= 4.2.9 =
* Behoben: Rollenwechsel setzen zusätzlich die Berechtigung `promote_user` für das Zielkonto voraus
* Behoben: Dateidownloads verlangen jetzt eine gültige Nonce; Anfragen ohne Nonce werden abgewiesen

= 4.2.8 =
* Behoben: Anhänge aus eingehender Mail erhalten jetzt zufällige Dateinamen, sodass das geschützte Verzeichnis nicht umgangen werden kann
* Behoben: Jede Verwaltungsaktion im Frontend prüft die passende Berechtigung; Taxonomien werden vor dem Löschen von Terms geprüft
* Behoben: Rollenwechsel setzen die WordPress-Berechtigung zur Benutzerbearbeitung voraus und erlauben nur Servicedesk-Rollen
* Behoben: Ticketlisten blenden unveröffentlichte Einträge aus und prüfen den Zugriff je Vorgang
* Behoben: Dateidownloads beachten auch die Sichtbarkeit interner Notizen
* Behoben: gerenderte Ticketinhalte werden erst bei der Ausgabe escapt

= 4.2.7 =
* Behoben: Die Kurzbeschreibung im Plugin-Kopf ist wieder ein vollständiger Satz
* Behoben: Das frühe Dark-Mode-Script wird über wp_add_inline_script() eingebunden statt ein <script>-Tag an wp_head auszugeben
* Behoben: Öffentliche Registrierungen erhalten keine privilegierte Servicedesk-Rolle; Verwalter können keine Administratorenrolle vergeben
* Behoben: Die Monitoring-Schnittstelle darf nur auf Störungen antworten und sie auflösen
* Behoben: Verschachtelte Markdown-Listen in der Dokumentation werden wieder mit dem richtigen Tag geschlossen; die Doku-Ausgabe erzeugt keine Array-to-string-Warnung mehr
* Behoben: weitere Plugin-Check-Hinweise zu SQL-Platzhaltern, Nonce-Kommentaren und Readme-Längen
* Behoben: die Option zur Kontenanlage aus eingehender Mail entfernt; unbekannte Absender werden nur als Gastticket angelegt oder verworfen
* Geändert: Das Admin-Menü hat keine feste Position mehr; Übersetzungen kommen von translate.wordpress.org, Entwicklungsskripte liegen nicht mehr im Paket

= 4.2.6 =
* Neu: Dark Mode für alle Servicedesk-Ansichten. Standardmäßig folgt er der Systemeinstellung; ein Umschalter wechselt zwischen System, Hell und Dunkel und speichert die Wahl lokal
* Neu: Der Filter riict_servicedesk_dark_mode schaltet die Funktion ab; ein eigenes Stylesheet lässt den Rest der Website unverändert

= 4.2.5 =
* Neu: Produktbeschreibung mit kopierbereiten Kurztexten (docs/BESCHREIBUNG.de.md) und ein Schnellstart für normale Anwender (docs/QUICKSTART-ANWENDER.de.md)
* Neu: Beide lassen sich mit [riict_servicedesk_docs doc="beschreibung"] und [riict_servicedesk_docs doc="anwender"] auf Seiten anzeigen, alternativ mit [riict_servicedesk_beschreibung] und [riict_servicedesk_anwender]

= 4.2.4 =
* Neu: Die Anleitungen lassen sich mit [riict_servicedesk_docs] und Kurzformen wie [riict_servicedesk_quickstart] auf WordPress-Seiten anzeigen. Das Markdown wird bei jedem Seitenaufruf aus dem Plugin-Ordner gelesen; ein Update aktualisiert die Seiten automatisch
* Neu: Optionaler Zugangsschutz für Anleitungsseiten (all, login, agent, manage), eine eigene CSS-Klasse und der Filter riict_servicedesk_doc_files für eigene Dokumente

= 4.2.3 =
* Neu: Die Auswertung ist jetzt ein echtes Dashboard – Kennzahlkacheln mit Zeitraumvergleich, ein Diagramm Eingang gegen gelöst, eine Aufteilung des Rückstands nach Fälligkeit, Verteilungen nach Art, Status, Kategorie und Priorität sowie eine Tabelle mit Median und Mittelwert der Lösungsdauer
* Neu: Über den Diagrammen steht eine kurze Erkenntnis in Klartext; alle bisherigen Zahlen und der CSV-Export bleiben erhalten
* Neu: Vollständige deutsche Dokumentation in docs/ – Kurzanleitung, Bedienungsanleitung und Konfigurationshandbuch mit allen Einstellungen, Hooks und Shortcodes – sowie eine ausführliche WordPress.org-Beschreibung

= 4.2.2 =
* Änderung: Die Ansichten im Frontend nutzen jetzt die verfügbare Inhaltsbreite bis 1824px und passen sich kleineren Bildschirmen an, statt bei 700–1000px abzubrechen; der Inhaltsbereich des Themes wird nur auf Servicedesk-Seiten breiter gemacht
* Neu: Body-Klasse riict-servicedesk-page und eine weitere Klasse je Shortcode, damit Themes und eigenes CSS die Ansichten gezielt ansprechen können

= 4.2.1 =
* Behoben: Der Titel eines Vorgangs stand auf seiner Seite zweimal untereinander – das Theme gibt den Beitragstitel über dem Inhalt aus, das Template hat ihn erneut ausgegeben. Jetzt erscheint er nur dort, wo ihn sonst niemand ausgibt, nämlich beim Shortcode [riict_servicedesk_ticket_single] auf einer eigenen Seite
* Änderung: Die WordPress-Kommentare sind auf Vorgängen abgeschaltet. Vorgänge sind normale Beiträge, deshalb hat das Theme unter jedem Vorgang sein Kommentarformular angeboten; ein Kommentar dort läuft am Melder, an den Benachrichtigungen und an der Trennung zwischen internen Notizen und sichtbaren Antworten vorbei. Die Unterhaltung gehört in die Antworten des Plugins
* Neu: Filter riict_servicedesk_show_single_title und riict_servicedesk_suppress_post_comments für das seltene Theme, das das Gegenteil braucht

= 4.2.0 =
* Neu: Das Plugin legt seine Seiten selbst an – je Ansicht eine, veröffentlicht mit dem Shortcode als Inhalt; eine Seite, die den passenden Shortcode schon trägt, wird erkannt und nicht angefasst
* Neu: Diese Seiten sind in der Seitenliste von WordPress gekennzeichnet und lassen sich dort über einen eigenen Link oberhalb der Liste herausfiltern – getrennt von allem anderen, was auf der Website läuft
* Neu: Eine Einrichtung in vier Schritten für neue Installationen – Umfang, Seiten, E-Mail und eine Abschlussliste mit dem, was noch optional ist; jederzeit erneut aufrufbar und nie Pflicht
* Neu: Die Dokumentation im Backend ist jetzt eine Seite mit Laschen – Erste Schritte, Shortcodes, Status, Rollen, Fälligkeiten & Auswertung, Probleme, Schnittstelle und Diagnose
* Änderung: Die Backend-Seite "Shortcodes & Seiten" heißt jetzt "Dokumentation"; "Rollen & Rechte" ist dort eine Lasche statt eines eigenen Menüeintrags, die alte Adresse funktioniert weiter
* Änderung: Die Abschnitte der Einstellungen haben Anker, ein Link kann also direkt auf die Fälligkeiten, das Postfach oder die Schnittstelle zeigen
* Neu: Filter riict_servicedesk_pages und riict_servicedesk_doc_tabs

= 4.1.0 =
* Neu: REST-Schnittstelle für Überwachungssysteme – Zabbix, Checkmk und Verwandte eröffnen Störungen selbst, hängen daran an und lösen sie wieder, angemeldet mit einem API-Schlüssel; wiederholte Ereignisse mit derselben external_id landen als Notiz am offenen Vorgang statt als zweiter Vorgang
* Neu: Auswertung – Eingang, Lösungen und der daraus folgende Rückstand, offene und überfällige Vorgänge, Verteilung nach Vorgangsart, Status, Kategorie und Priorität, Median und Mittelwert der Lösungszeit, CSV-Export; im Backend und als Reiter in der Verwaltung im Frontend
* Neu: Fälligkeiten – Lösungsziel in Stunden je Priorität, automatisch beim Anlegen und beim Prioritätswechsel, überfällige Vorgänge in der Liste gekennzeichnet, wahlweise eine tägliche Mail je Bearbeiter
* Neu: Problemverwaltung – mehrere Störungen unter einer gemeinsamen Ursache bündeln, mit Ursache, Workaround und behebendem Change; der Workaround wird für die Melder sichtbar, sobald das Problem ein bekannter Fehler ist; eine Schaltfläche löst alle verknüpften Vorgänge mit einer Begründung
* Neu: Filter riict_servicedesk_sla_targets und riict_servicedesk_sla_due für alle, die Geschäftszeiten oder eine angehaltene Uhr brauchen
* Behoben: Einstellungen wurden unter dem alten Präfix sd_ gelesen und geschrieben, während die Übernahme aus 4.0 sie auf das neue Präfix verschoben hat – eine aus 3.x aktualisierte Installation fiel damit auf die Standardwerte zurück. Unter dem alten Präfix abgelegte Einstellungen werden beim Update automatisch zurückgeholt
* Behoben: Eine negative Zahl in einem Zahlenfeld wurde in ihren positiven Gegenwert verwandelt statt auf null gesetzt

= 4.0.0 =
* Änderung: Jeder Bezeichner trägt das Präfix riict_servicedesk_ bzw. riict-servicedesk- / RIICT_Servicedesk_ – Klassen, Funktionen, Konstanten, Hooks, Optionsnamen, Metafelder, Rechte, Rollen, Shortcodes, Formularfelder, CSS-Klassen, data-Attribute, Nonces, AJAX-Aktionen, Taxonomien, geplante Aufgaben und der Menü-Slug im Backend
* Änderung: Plugin-Ordner und Hauptdatei heißen riict-servicedesk/riict-servicedesk.php, das Textdomain riict-servicedesk
* Änderung: Die Quelltexte sind englisch; Deutsch liegt als Übersetzung in languages/riict-servicedesk-de_DE.mo bei und wird automatisch geladen
* Änderung: Die Oberfläche folgt der Sprache der Website bzw. des angemeldeten Benutzers
* Änderung: Die Shortcodes heißen jetzt [riict_servicedesk_ticket_form] usw. – Seiten mit den alten Namen müssen angepasst werden
* Änderung: Die CSS-Klassen heißen jetzt riict-servicedesk-* – ein Child-Theme mit eigenem CSS muss angepasst werden
* Neu: includes/class-migrate.php übernimmt einen Bestand aus 3.x beim Aktivieren – Optionen, Metafelder, Kommentartypen, Post-Type des Katalogs, Taxonomien, Rollen, Rechte, geplante Aufgaben und das verschlüsselte Postfach-Kennwort
* Neu: Alle 19 Filter und 10 Aktionen reagieren weiterhin auf ihre alten sd_-Namen, mit Hinweis im Debug-Log
* Neu: languages/riict-servicedesk.pot als Vorlage für weitere Sprachen
* Neu: bin/makepot.php, bin/po2mo.php und bin/i18n-status.php – Vorlage erzeugen, .mo kompilieren, Vollständigkeit prüfen; nur PHP nötig, kein WP-CLI und kein gettext
* Neu: docs/UEBERSETZUNG.de.md mit der Anleitung für weitere Sprachen
* Behoben: Das Häkchen "Dieser Beitrag ist ein Ticket" im Beitragseditor wurde nie gespeichert – Feldname und ausgelesener Name waren auseinandergelaufen
* Behoben: Stylesheet und Skript des Backends wurden auf den eigenen Plugin-Seiten nicht geladen; die Bildschirmnamen waren fest verdrahtet, WordPress bildet sie aber aus dem frei benennbaren Menütitel
* Behoben: Die Deinstallationsroutine hat die Option für den Anzeigenamen übersehen
* Hinweis: Kommentartypen (riict_sd_*) und der Post-Type des Katalogs (riict_sd_catalog) behalten ein kürzeres Präfix, weil comment_type und post_type in WordPress varchar(20) sind

= 3.3.0 =
* Behoben: Fehlende translators-Kommentare an zwei Texten mit Platzhaltern
* Behoben: Ungeprüfter Zugriff auf einen POST-Index beim Entfernen eines Anhangs
* Änderung: load_plugin_textdomain() entfernt – WordPress lädt Übersetzungen seit 4.6 selbst
* Änderung: Die Deinstallationsroutine legt keine globalen Variablen mehr an
* Änderung: Die Handbücher liegen in docs/
* Änderung: Getestet bis WordPress 7.1

= 3.2.0 =
* Änderung: Das Backend-Menü heißt jetzt "RIICT Servicedesk" und ist unter Darstellung frei benennbar
* Änderung: Status, Prioritäten und Kategorien erscheinen nicht mehr unter "Beiträge", sondern als Stammdaten im eigenen Menü
* Änderung: Ticketspalten und Statusfilter in der Beitragsliste sind standardmäßig aus und unter Darstellung einschaltbar
* Änderung: Die Box "Vorgangsdaten" erscheint nur noch an Beiträgen, die bereits Vorgänge sind; für alle Beiträge optional zuschaltbar
* Änderung: Die Taxonomien verlangen für die Termverwaltung riict_servicedesk_manage_settings statt manage_categories – Redakteure können Status und Kategorien damit nicht mehr ändern
* Änderung: Die Einstellungsseite kommt ohne Reiter; Rollen und Shortcodes sind eigene Unterseiten
* Neu: Backend-Seite "Shortcodes & Seiten" mit vollständiger Referenz aller acht Shortcodes samt Attributen, Beispielen, Berechtigungen und empfohlenem Seitenaufbau
* Neu: Dieselbe Referenz in der Frontend-Verwaltung unter Shortcodes
* Neu: Export der Referenz als Markdown, mit dem eingestellten Anzeigenamen
* Neu: Übersicht der Status-Slugs je Vorgangsart und der Filter für Entwickler
* Neu: Change-Kalender und Genehmigungen auch als Backend-Seiten
* Neu: Mitgelieferte Datei docs/SHORTCODES.md

= 3.1.2 =
* Neu: Spalte "Aktionen" in der Vorgangsliste mit "Öffnen" und, für Berechtigte, "Bearbeiten"
* Neu: Der Bearbeiten-Link springt direkt in die aufgeklappte Schnellbearbeitung
* Neu: Die ganze Tabellenzeile ist klickbar; Klicks auf Links und Formularelemente behalten ihre Wirkung, markierter Text löst keinen Sprung aus
* Neu: Schnellbearbeitung und Change-Bearbeitung sind als Bedienelement erkennbar – mit Symbol, drehendem Pfeil und Kurzbeschreibung
* Neu: Nach einem fehlgeschlagenen Speichern bleibt die Schnellbearbeitung offen, nach einem erfolgreichen schließt sie

= 3.1.1 =
* Fix: Das Erfassungsformular konnte keine Vorgänge anlegen – das JavaScript sendete die Felder des Spam-Schutzes nicht mit, der Server lehnte mit "Das Formular ist abgelaufen" ab (betraf alle Versionen ab 2.2.0)
* Fix: Der Spam-Schutz verwarf Formulare mit einem Zeitstempel älter als 24 Stunden. Lieferte ein Seiten-Cache eine gespeicherte Seite aus, waren Antworten dauerhaft nicht mehr möglich. Das Höchstalter ist entfallen; der Zeitstempel weist nur noch unrealistisch schnelle Einsendungen ab
* Fix: Ein fehlender oder unlesbarer Zeitstempel bricht nicht mehr ab – der Nonce bleibt der maßgebliche Schutz
* Fix: Die Schnellbearbeitung prüfte Statusübergänge immer gegen den Workflow einer Störung; Requests und Changes ließen sich dadurch nicht bearbeiten
* Fix: Service Requests ohne konfigurierten Genehmiger landeten in "Genehmigung ausstehend", obwohl niemand entscheiden konnte
* Neu: Auswahl der Vorgangsart im Erfassungsformular, beschränkt auf aktivierte und für den Benutzer erlaubte Arten
* Neu: Bei Auswahl "Change" erscheinen Änderungsart, Risiko, Auswirkung, Zeitfenster sowie Umsetzungs- und Rollback-Plan direkt im Formular
* Neu: Shortcode-Attribut type für [riict_servicedesk_ticket_form], um das Formular auf eine Art festzulegen
* Neu: Hinweis auf den Servicekatalog, wenn eine Seite mit [riict_servicedesk_catalog] existiert

= 3.1.0 =
* Neu: Vorgangsarten Störung, Service Request und Change über die Taxonomie riict_servicedesk_record_type
* Neu: Typabhängige Statussets und Workflows, typabhängige Referenzen (INC/REQ/CHG)
* Neu: Servicekatalog als eigener Beitragstyp mit Gruppen, Symbolen und je Eintrag frei definierbaren Formularfeldern
* Neu: Neun Feldtypen inkl. Auswahllisten, Datum und Benutzerauswahl, mit Prüfung und Momentaufnahme am Vorgang
* Neu: Genehmigungen je Kategorie und Katalogeintrag, mit Begründungspflicht bei Ablehnung, Protokoll und Vertretungsregelung
* Neu: Shortcode [riict_servicedesk_approvals] für offene Genehmigungen
* Neu: Change Management mit Änderungsart, Risikomatrix, Zeitfenster, betroffenen Systemen sowie Umsetzungs-, Test- und Rollback-Plan
* Neu: Change-Kalender [riict_servicedesk_change_calendar] mit Monatsraster und Monatsliste
* Neu: Erkennung überlappender Change-Zeitfenster, gemeinsame Systeme zuerst
* Neu: Freeze-Perioden sperren Genehmigung, Planung und Umsetzung; Notfall-Changes ausgenommen
* Neu: Drei weitere Capabilities (riict_servicedesk_approve, riict_servicedesk_manage_catalog, riict_servicedesk_create_changes)
* Neu: Verwaltung im Frontend um Servicekatalog, Genehmiger und Freeze-Perioden erweitert
* Neu: Gemeinsames Einstellungs-Schema um den Abschnitt "Vorgangsarten" erweitert
* Neu: Typspalte und Typfilter in Ticketliste und Backend-Übersicht
* Änderung: Auto-Archivierung berücksichtigt "Erledigt" und "Abgeschlossen"
* Änderung: get_transitions(), is_transition_allowed() und get_next_statuses() nehmen den Vorgangstyp entgegen; der Filter riict_servicedesk_status_transitions erhält ihn als zweiten Parameter

= 3.0.0 =
* Neu: Mail-Eingang per IMAP – neue Tickets und Antworten direkt aus dem Postfach
* Neu: Zuordnung über Betreff-Referenz [#SD-42], In-Reply-To und References inkl. Dublettenschutz
* Neu: Erkennung von Autorespondern, Bounces und Newslettern; Schutz gegen Mailschleifen
* Neu: Mail-Anhänge werden als Ticket-Anhänge übernommen, zitierter Verlauf wird entfernt
* Neu: Geschlossene Tickets werden durch eine Antwort wieder geöffnet
* Neu: Frontend-Verwaltung [riict_servicedesk_admin] mit allen Einstellungen, Status-/Kategorieverwaltung, Benutzerrollen und Diagnose
* Neu: Gemeinsames Einstellungs-Schema für Backend und Frontend
* Neu: LDAP-/SSO-Anbindung über automatische Rollenzuweisung und Zuordnung per E-Mail-Adresse
* Neu: Konfigurierbarer Absendername und -adresse für ausgehende Mails
* Neu: IMAP-Zugangsdaten werden verschlüsselt gespeichert

= 2.2.0 =
* Sicherheit: Tickets und Anhänge werden aus REST-API, wp-sitemap.xml und oEmbed ausgeschlossen; Einzelabrufe ohne Berechtigung liefern 403
* Neu: Eigene Rollen riict_servicedesk_customer, riict_servicedesk_agent und riict_servicedesk_manager mit sieben Capabilities
* Neu: map_meta_cap bildet edit_post/read_post/delete_post für Tickets auf die Plugin-Rechte ab
* Neu: Kunden ohne Agentenrechte werden aus wp-admin und der Adminleiste ausgesperrt
* Neu: Signierte Gast-Zugangslinks – Gäste können ihr Ticket einsehen, antworten und Dateien anhängen
* Neu: Honeypot mit signierter Mindestausfüllzeit gegen Formular-Bots
* Neu: Drosselung pro Benutzer bzw. gehashter IP (Standard: 5 Vorgänge pro Stunde, Agenten ausgenommen)
* Neu: Rollenübersicht und Sicherheitseinstellungen im Backend

= 2.1.0 =
* Neu: Dateianhänge an Tickets, Schnellbearbeitung und Antworten
* Neu: Geschütztes Upload-Verzeichnis `uploads/riict-servicedesk-attachments/` mit .htaccess-Sperre
* Neu: Auslieferung über `?riict_servicedesk_file=ID` mit Rechteprüfung pro Abruf
* Neu: Whitelist für Dateiendungen plus Inhaltsprüfung, Größen- und Mengenlimit
* Neu: Randomisierte Dateinamen als zusätzlicher Schutz bei nginx
* Neu: Anhänge werden mit Ticket bzw. Verlaufseintrag automatisch gelöscht
* Neu: Einstellungen für Anhänge (an/aus, Größe, Anzahl, erlaubte Endungen)

= 2.0.0 =
* Sicherheit: Statuswechsel im Backend prüft jetzt `edit_post` pro Ticket statt nur global `edit_posts`
* Sicherheit: Ticket-Detailansicht und Ticket-URLs prüfen Sichtbarkeit (Melder, Bearbeiter, Agent)
* Sicherheit: Status-, Prioritäts- und Kategorie-Slugs werden validiert – es können keine Terms mehr per POST angelegt werden
* Sicherheit: Nonces sind an die jeweilige Ticket-ID gebunden
* Fix: Autoloader funktionierte nie (Präfix wurde nach `strtolower()` gesucht)
* Fix: Workflow-Regeln werden jetzt serverseitig erzwungen, auch in der Schnellbearbeitung
* Fix: HTML im Ticket-Inhalt wird beim Bearbeiten nicht mehr entfernt
* Fix: Verlaufseinträge verfälschen den Kommentarzähler nicht mehr
* Fix: Auto-Archivierung erzeugt keine doppelten Verlaufseinträge mehr und arbeitet zeitzonensicher und in Blöcken
* Fix: Priorität wird auch in der Detailansicht farbig dargestellt
* Fix: Dashicons werden im Frontend geladen, Archivseite erhält das Plugin-CSS
* Fix: Array-Query-Parameter führen in der Filterleiste nicht mehr zu einem Fehler
* Fix: Pagination funktioniert auf statischen Startseiten
* Neu: Konversation mit Antworten und internen Notizen
* Neu: E-Mail-Benachrichtigungen
* Neu: Tickets werden aus Blog, Feed, Suche und Archiven ausgeblendet
* Neu: Rechtetrennung Melder / Agent, Shortcode-Attribut `scope`
* Neu: Gast-Tickets und alle weiteren Einstellungen sind tatsächlich wirksam
* Neu: Dateianhänge an Tickets und Antworten inkl. geschütztem Verzeichnis, Typ- und Größenprüfung sowie zugriffskontrollierter Auslieferung
* Neu: Integration des Frontend Page Builders als Inhalts-Editor
* Neu: Übersetzungen werden geladen, `uninstall.php` und `readme.txt` ergänzt

= 1.2.0 =
* Frontend-Filter und Schnellbearbeitung

== Upgrade Notice ==

= 4.2.3 =
Nichts zu tun. Die Auswertung wurde als Dashboard neu aufgebaut; alle Zahlen und der CSV-Export sind weiterhin vorhanden.

= 4.2.2 =
Nichts zu tun. Die Servicedesk-Seiten nehmen nach dem Update die verfügbare Breite ein; falls die alte Breite sichtbar bleibt, Theme- oder Server-Cache leeren.

= 4.2.1 =
Entfernt den doppelten Titel und schaltet die WordPress-Kommentare auf
Vorgängen ab. Beides greift sofort für bestehende Vorgänge, ohne Migration.

= 4.2.0 =
Nichts zu tun. Bei einer Neuinstallation öffnet sich die Einrichtung von selbst
und bietet an, die Seiten anzulegen; eine bestehende Installation bleibt
unberührt und bekommt nur die Kennzeichnung der Seiten und die neuen Laschen in
der Dokumentation. Die Erinnerung an die Einrichtung lässt sich mit einem Klick
ausblenden.

= 4.1.0 =
Bringt die Schnittstelle für Überwachungssysteme, die Auswertung, Fälligkeiten
je Priorität und die Problemverwaltung. Behebt außerdem einen Fehler aus 4.0.0,
durch den eine aktualisierte Installation auf die Standardeinstellungen
zurückfiel; unter 4.0.0 gespeicherte Einstellungen werden beim Update
automatisch zurückgeholt. Vor dem ersten Einsatz von Zabbix die Schnittstelle
in den Einstellungen einschalten und einen Schlüssel anlegen.

= 4.0.0 =
Zuerst die Datenbank sichern – diese Fassung benennt den gesamten Datenbestand
um. Der Plugin-Ordner heißt jetzt riict-servicedesk, WordPress hält das für ein
anderes Plugin. Reihenfolge: sichern, alte Version deaktivieren, neue hochladen
und aktivieren, prüfen, erst dann den alten Ordner servicedesk per FTP
entfernen – nie über den Link "Löschen" in der Plugin-Liste. Beim Aktivieren
wandern Optionen, Metafelder, Kommentartypen, Taxonomien, Rollen, Rechte,
geplante Aufgaben und das Postfach-Kennwort auf die neuen Namen. Vorgänge und
Anhänge bleiben unberührt. Zwei Dinge brauchen Handarbeit: Seiten mit den alten
Shortcodes und ein Child-Theme, das die alten sd--Klassen stylt. Eigener Code an
den alten sd_-Hooks läuft weiter. Die Einzelheiten stehen in
docs/INSTALLATION.de.md, Abschnitt 11.

= 3.2.0 =
Räumt die Trennung zwischen Beiträgen und Servicedesk auf. Status, Prioritäten
und Kategorien findest du nach dem Update im eigenen Menü. Redakteure verlieren
das Recht, diese Stammdaten zu ändern – das liegt jetzt bei der Rolle
Servicedesk-Manager.

= 3.1.2 =
Reine Bedienverbesserung in der Vorgangsliste. Kein Eingriff in Daten oder
Einstellungen.

= 3.1.1 =
Behebt zwei Fehler, die das Anlegen und Beantworten von Vorgängen verhindert
haben. Update dringend empfohlen.

= 3.1.0 =
Erweitert den Servicedesk um Service Requests und Change Management. Bestehende
Tickets bleiben unverändert und gelten als Störung. Nach dem Update einmal die
Verwaltung öffnen: Genehmiger je Kategorie hinterlegen und den Servicekatalog
anlegen.

= 3.0.0 =
Großes Funktionsupdate mit Mail-Eingang und Frontend-Verwaltung. Nach dem Update
bitte Absenderadresse und Mail-Eingang konfigurieren und einmal die Diagnose
aufrufen.

= 2.2.0 =
Schließt eine Lücke: Bis 2.1 lieferte /wp-json/wp/v2/posts Ticketinhalte an
jeden aus. Update dringend empfohlen. Nach dem Update bitte die neuen Rollen
unter Benutzer prüfen und Kunden auf "Servicedesk-Kunde" umstellen.

= 2.1.0 =
Ergänzt Dateianhänge. Bei nginx bitte die Sperre für
`/wp-content/uploads/riict-servicedesk-attachments/` in der Server-Konfiguration nachtragen.

= 2.0.0 =
Enthält mehrere Sicherheitskorrekturen. Update wird dringend empfohlen. Nach dem
Update bitte einmal die Einstellungen prüfen (Servicedesk → Einstellungen).
