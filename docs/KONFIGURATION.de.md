# RIICT Servicedesk — Konfigurationshandbuch

Stand: Plugin-Version 4.2.9

Dieses Handbuch beschreibt alle Einstellungen, Rechte, Schnittstellen und
Shortcodes. Für den Einstieg genügt `KURZANLEITUNG.de.md`, für das Tagesgeschäft
`BEDIENUNG.de.md`.

Alle Einstellungen liegen unter **RIICT Servicedesk → Einstellungen**. Backend
und Frontend-Verwaltung schreiben in dieselben WordPress-Optionen; es gibt
keinen getrennten Stand. Die Optionen tragen das Präfix `riict_servicedesk_`.

---

## 1. Einstellungen im Überblick

| Abschnitt | Inhalt |
|---|---|
| Allgemein | Startstatus, Standardpriorität, Konversation, Gäste, Editor |
| Darstellung | Anzeigename, Spalten und Metabox in der Beitragsliste, Breite |
| Zugriff & Schutz | Sichtbarkeit, Blog/Feed/Suche, REST, wp-admin, Spam |
| Benutzer & LDAP | Rolle für neue Benutzer, Agentenbegriff, Mail-Zuordnung |
| Vorgangsarten | Störung/Request/Change/Problem, Genehmiger |
| Automatik | Gelöst → Geschlossen → Archiviert |
| Fälligkeiten | Lösungsziel je Priorität, Tagesmail |
| Schnittstelle | Monitoring-API, Schlüssel, Melder, Kategorie |
| Benachrichtigungen | E-Mails an/aus, Gruppenadresse, Absender |
| Anhänge | Größen, Anzahl, erlaubte Endungen |
| Mail-Eingang | IMAP, Abruf, Verhalten bei unbekannten Absendern |

---

## 2. Allgemein

| Feld | Standard | Bedeutung |
|---|---|---|
| Startstatus | Neu | Status eines neuen Vorgangs |
| Standard-Priorität | Normal | Vorauswahl im Formular |
| Konversation erlauben | an | Antworten und interne Notizen am Vorgang |
| Gast-Tickets erlauben | aus | Nicht angemeldete dürfen Störungen melden |
| Frontend Page Builder als Editor | aus | Nur wirksam, wenn das Plugin aktiv ist |

Bei LDAP/SSO bleibt Gastzugang in der Regel aus. Antworten per Mail werden über
die Absenderadresse zugeordnet, nicht über ein neues Konto.

---

## 3. Darstellung

| Feld | Standard | Empfehlung |
|---|---|---|
| Anzeigename | RIICT Servicedesk | Kundennamen eintragen |
| Ticketspalten in der Beitragsliste | aus | aus lassen |
| Ticket-Felder bei allen Beiträgen | aus | aus lassen |

Der Anzeigename erscheint im Backend-Menü, in der Frontend-Verwaltung und als
Absendername, solange dort nichts Eigenes eingetragen ist. Codeseitig ändert
ihn der Filter `riict_servicedesk_brand_name`.

### Layout

Die Ansichten nutzen bis zu **1824px** Breite (1920px abzüglich 5 % Rand). Der
Wert liegt in der CSS-Variable `--riict-servicedesk-layout-max` in
`assets/css/servicedesk.css` und kann dort überschrieben werden.

Servicedesk-Seiten erhalten die Body-Klassen:

* `riict-servicedesk-page`
* `riict-servicedesk-view-<shortcode>`, zum Beispiel
  `riict-servicedesk-view-riict_servicedesk_ticket_list`

Nur auf diesen Seiten wird der Inhaltsbereich des Themes verbreitert. Andere
Seiten bleiben unverändert.

### Dark Mode

Alle Ansichten des Plugins können dunkel dargestellt werden. Der Zustand liegt
am `<html>`-Element in `data-riict-servicedesk-theme` (`dark` oder `light`).
Drei Einstellungen sind möglich:

| Wahl | Bedeutung |
|---|---|
| `System` (Standard) | folgt der Betriebssystemeinstellung, auch live bei einem Wechsel |
| `Hell` | immer hell, unabhängig vom System |
| `Dunkel` | immer dunkel |

Der Umschalter unten rechts wechselt in dieser Reihenfolge. Die Wahl wird im
`localStorage` unter `riict-servicedesk-theme` gespeichert; dafür ist kein
Benutzerkonto nötig. Sie gilt nur im jeweiligen Browser.

Der Dark-Mode betrifft ausschließlich die Servicedesk-Ansichten. Der Rest der
Website behält die Farben des Themes. Ein eigenes Theme kann die Farben über die
CSS-Variablen `--riict-servicedesk-*` überschreiben; die Dunkelwerte stehen in
`assets/css/servicedesk-dark.css`.

Wer die Funktion ganz ausschalten will (etwa weil das Theme selbst einen
Dark-Mode steuert), hängt folgenden Filter ein:

```php
add_filter( 'riict_servicedesk_dark_mode', '__return_false' );
```

Dann werden weder das Stylesheet noch der Umschalter geladen.

---

## 4. Zugriff & Schutz

| Feld | Standard | Warum |
|---|---|---|
| Sichtbarkeit für Nicht-Agenten | Nur eigene und zugewiesene | Grundregel der Rechtetrennung |
| Aus Blog, Feed, Suche und Archiven ausblenden | an | Sonst stehen Tickets öffentlich im Blog |
| REST-API, Sitemap und oEmbed schützen | an | Sonst liefert `/wp-json/wp/v2/posts` Ticketinhalte |
| Kunden aus wp-admin aussperren | an | Kunden arbeiten nur im Frontend |
| Signierte Gastlinks | an | Zugang für Gäste ohne Konto |
| Spam-Schutz im Formular | an | Honeypot |
| Datensätze pro Stunde und Benutzer | 10 | `0` schaltet die Drosselung aus, Agenten sind frei |

„Alle Tickets" nur für rein interne Teams einstellen.

---

## 5. Benutzer & LDAP

| Feld | Bedeutung |
|---|---|
| Rolle für neu angelegte Benutzer | Greift bei jeder Neuanlage, auch beim ersten LDAP-Login. Bestehende Rollen werden nie überschrieben. |
| Wer gilt als Agent? | *Servicedesk-Agent und höher* (empfohlen), *Redakteur und höher* (altes Verhalten) oder *nur Administratoren* |
| Absender per E-Mail-Adresse zuordnen | Eingehende Mails werden dem Konto mit derselben Adresse zugeschrieben |

Das Plugin bringt **keinen eigenen LDAP-Connector** mit. Es nutzt die Konten,
die ein LDAP-/SSO-Plugin in WordPress anlegt. Für Alias-Adressen lässt sich die
Suche erweitern:

```php
add_filter( 'riict_servicedesk_find_user_by_email', function ( $user_id, $email ) {
    if ( $user_id ) {
        return $user_id;
    }

    $found = get_users( array(
        'meta_key'   => 'ldap_mail_alias',
        'meta_value' => $email,
        'number'     => 1,
        'fields'     => 'ID',
    ) );

    return $found ? (int) $found[0] : 0;
}, 10, 2 );
```

Bei Verzeichnisbetrieb unter *Mail-Eingang → Unbekannte Absender* auf
**Verwerfen** oder **Als Gast-Ticket anlegen** stellen, damit keine WordPress-
Konten neben dem Verzeichnis entstehen.

---

## 6. Rollen und Capabilities

Die drei Rollen und ihre Rechte:

| Capability | Kunde | Agent | Manager |
|---|:---:|:---:|:---:|
| `riict_servicedesk_create_tickets` | ✓ | ✓ | ✓ |
| `riict_servicedesk_view_tickets` | — | ✓ | ✓ |
| `riict_servicedesk_edit_tickets` | — | ✓ | ✓ |
| `riict_servicedesk_assign_tickets` | — | ✓ | ✓ |
| `riict_servicedesk_view_internal` | — | ✓ | ✓ |
| `riict_servicedesk_create_changes` | — | ✓ | ✓ |
| `riict_servicedesk_approve` | — | — | ✓ |
| `riict_servicedesk_manage_catalog` | — | — | ✓ |
| `riict_servicedesk_delete_tickets` | — | — | ✓ |
| `riict_servicedesk_manage_settings` | — | — | ✓ |

Administratoren erhalten alle, Redakteure die Agentenrechte. Die
Meta-Capabilities `edit_post`, `read_post` und `delete_post` werden für
Vorgänge auf diese Rechte abgebildet.

Die Rechte-Vorschau liegt unter **RIICT Servicedesk → Dokumentation →
Rollen & Rechte** beziehungsweise als alte, weiter erreichbare Seite
`riict-servicedesk-roles`.

---

## 7. Vorgangsarten

| Schalter | Wirkung |
|---|---|
| Service Requests aktivieren | zeigt Katalog und Request-Status |
| Change Management aktivieren | zeigt Change-Formular, Kalender, Freeze-Perioden |
| Problemverwaltung aktivieren | erlaubt, Störungen unter einer Ursache zu bündeln |
| Standard-Genehmiger | greift, wenn Katalog und Kategorie niemanden nennen |
| Genehmiger per E-Mail benachrichtigen | erinnert an offene Entscheidungen |

Die Genehmigung wird beim Einreichen auf dem Vorgang festgeschrieben. Spätere
Änderungen an Katalog oder Kategorie wirken nicht auf laufende Fälle.

---

## 8. Automatik und Fälligkeiten

### Automatik

| Feld | Standard |
|---|---|
| Gelöst → Geschlossen nach | 7 Tagen |
| Geschlossen → Archiviert nach | 14 Tagen |

Läuft als täglicher Cron. Die Stapelgröße ist über
`riict_servicedesk_auto_archive_batch_size` filterbar.

### Fälligkeiten

Je Priorität steht ein Lösungsziel in Stunden (0 = kein Ziel). Daraus entsteht
beim Anlegen das Fälligkeitsdatum. Bei Prioritätswechsel wird es nachgezogen;
ein manuell gesetztes Datum bleibt bestehen.

Es gilt Kalenderzeit ohne Geschäftszeiten, Feiertage oder Pausen. Wer
Geschäftszeiten braucht, nutzt den Filter `riict_servicedesk_sla_due` und
rechnet selbst. Die Ziele sind über `riict_servicedesk_sla_targets` filterbar.

Die tägliche Sammelmail (`sla_digest`) geht je Bearbeiter **einmal** mit allen
seinen überfälligen Vorgängen, nicht einmal je Vorgang. Vorgänge ohne Bearbeiter
gehen an die Gruppenadresse.

---

## 9. Benachrichtigungen

| Feld | Bedeutung |
|---|---|
| E-Mails senden | bei Neuanlage, Statuswechsel, Zuweisung, Antwort |
| Gruppenadresse | leer = alle Agenten werden benachrichtigt |
| Absendername | leer = Anzeigename des Plugins |
| Absenderadresse | **sollte der Adresse des Eingangspostfachs entsprechen** |

Antworten auf Benachrichtigungen tragen die Referenz im Betreff, zum Beispiel
`[#REQ-42]`. darüber wird der Vorgang gefunden. Eine falsche Absenderadresse
ist der häufigste Grund für verlorene Antworten.

Für verlässlichen Versand: SMTP-Plugin verwenden und SPF/DKIM für die Domäne
setzen.

---

## 10. Anhänge

| Feld | Standard / Empfehlung |
|---|---|
| Anhänge erlauben | an |
| Maximale Dateigröße | 8 MB, nie über dem Serverlimit |
| Dateien je Vorgang | 5 |
| Erlaubte Endungen | gängige Dokument- und Bildformate |

**Nie** `php`, `js`, `svg`, `html` oder `htm` erlauben. Die Endungsliste ist
zusätzlich über `riict_servicedesk_allowed_attachment_extensions` filterbar.

Dateien liegen unter `wp-content/uploads/riict-servicedesk-attachments/`. Die
`.htaccess` sperrt den Direktzugriff. Auf nginx die Sperre in der
Serverkonfiguration nachziehen:

```nginx
location ^~ /wp-content/uploads/riict-servicedesk-attachments/ { deny all; return 403; }
```

Ausgeliefert wird nur über einen berechtigungsgeprüften Link. Dateinamen
erhalten eine Zufallskomponente; Endung und tatsächlicher Dateityp werden
geprüft.

---

## 11. Mail-Eingang

**Voraussetzung:** PHP-Erweiterung `imap`. Ohne sie ist alles andere nutzbar,
der Mail-Eingang wird aber ausgeblendet und in der Diagnose gemeldet.

| Feld | Bedeutung |
|---|---|
| E-Mails als Tickets annehmen | Hauptschalter |
| Server / Port / Verschlüsselung | z. B. `imap.example.com`, 993, SSL/TLS |
| Zertifikat nicht prüfen | nur für interne Server mit selbstsigniertem Zertifikat |
| Benutzer / Passwort | Passwort verschlüsselt gespeichert, aber entschlüsselbar — eigenes Postfach verwenden |
| Ordner | meist `INBOX` |
| Nach der Verarbeitung | als gelesen markieren, verschieben oder löschen |
| Zielordner | bei „verschieben" |
| Abrufintervall | 5 Minuten, 15 Minuten, stündlich |
| Mails pro Lauf | 1–200 |
| Unbekannte Absender | Gastticket, Benutzer anlegen oder verwerfen |
| Kategorie für Mail-Tickets | feste Kategorie |
| Zitate aus Antworten entfernen | hält die Konversation lesbar |

Der Abruf läuft über WP-Cron. Bei wenig besuchten Seiten einen Systemcron
einrichten und `DISABLE_WP_CRON` setzen, sonst wird unregelmäßig abgeholt.
Der Zustand steht unter **RIICT Servicedesk → Dokumentation → Diagnose**.

Ob eine Mail als Autoantwort gilt, entscheidet
`riict_servicedesk_mail_is_automated`.

---

## 12. Schnittstelle für Überwachungssysteme

Einschalten unter **Einstellungen → Schnittstelle für Überwachungssysteme**.
Dort werden auch Schlüssel angelegt und entzogen. Der Klartext ist genau einmal
sichtbar, gespeichert wird nur der Hash. Ein Schlüssel je System erlaubt
gezielten Entzug.

Authentifizierung: Kopfzeile `X-RIICT-Key`.

| Methode | Pfad | Zweck |
|---|---|---|
| `GET` | `/wp-json/riict-servicedesk/v1/ping` | Schlüssel prüfen |
| `POST` | `/wp-json/riict-servicedesk/v1/incidents` | Störung anlegen |
| `GET` | `/wp-json/riict-servicedesk/v1/incidents` | offene Störungen listen |
| `POST` | `/wp-json/riict-servicedesk/v1/incidents/reply` | Nachtrag |
| `POST` | `/wp-json/riict-servicedesk/v1/incidents/resolve` | Entwarnung |

Felder beim Anlegen: `title` (pflicht), `description`, `external_id`, `host`,
`priority`, `category`, `reporter`.

`external_id` ist die Ereigniskennung des Monitors. Kommt sie zu einem offenen
Vorgang erneut, entsteht ein Nachtrag statt eines zweiten Vorgangs. `reply` und
`resolve` finden den Vorgang über `id` **oder** `external_id`.

Die Schnittstelle legt nur Störungen an, ändert keine Einstellungen, liest
keine Benutzerdaten und gibt keine internen Notizen heraus. Drosselung: 120
Anfragen pro Stunde.

Beispiel:

```bash
curl -X POST https://kunde.ch/wp-json/riict-servicedesk/v1/incidents \
  -H "X-RIICT-Key: DEIN_SCHLUESSEL" \
  -H "Content-Type: application/json" \
  -d '{"title":"Fileserver antwortet nicht","external_id":"zbx-88431","host":"fs01"}'
```

---

## 13. Shortcode-Referenz

Jeder Shortcode kommt allein in den Inhalt einer normalen WordPress-Seite. Das
Plugin bringt keine eigenen Seitenvorlagen mit und übernimmt das Theme. Pro
Seite genau einen Shortcode verwenden.

Alle Shortcodes prüfen die Berechtigung selbst. Bei fehlendem Recht erscheint
ein Hinweis; bei abgeschalteter Vorgangsart geben sie nichts aus.

### 13.1 `[riict_servicedesk_ticket_form]`

Formular zum Melden einer Störung, eines Requests oder eines Changes.

| Attribut | Werte | Standard | Bedeutung |
|---|---|---|---|
| `type` | `incident` \| `request` \| `change` | leer | legt die Art fest, sonst Auswahl |

```
[riict_servicedesk_ticket_form]
[riict_servicedesk_ticket_form type="incident"]
[riict_servicedesk_ticket_form type="change"]
```

Gäste dürfen nur Störungen melden. Changes erscheinen nur für Benutzer mit
`riict_servicedesk_create_changes`.

### 13.2 `[riict_servicedesk_ticket_list]`

| Attribut | Werte | Standard | Bedeutung |
|---|---|---|---|
| `posts_per_page` | 1–100 | `10` | Zeilen pro Seite |
| `status` | Slugs, kommagetrennt | leer | fester Statusfilter |
| `priority` | Slug | leer | fester Prioritätsfilter |
| `type` | `incident` \| `request` \| `change`, kommagetrennt | leer | fester Artfilter |
| `scope` | `auto` \| `own` \| `all` | `auto` | Sichtbarkeitsbereich |
| `show_filters` | `true` \| `false` | `false` | Filter oberhalb der Liste |
| `detail_page_id` | Seiten-ID | `0` | Detailseite statt Permalink |

```
[riict_servicedesk_ticket_list show_filters="true"]
[riict_servicedesk_ticket_list status="neu,in-bearbeitung,warten"]
[riict_servicedesk_ticket_list type="change" show_filters="true"]
[riict_servicedesk_ticket_list scope="own" posts_per_page="25"]
```

`auto`: Agenten sehen alle, andere nur eigene und zugewiesene. `own` begrenzt
auch Agenten. `all` unterliegt der Einstellung „Sichtbarkeit für
Nicht-Agenten".

### 13.3 `[riict_servicedesk_ticket_single]`

| Attribut | Werte | Standard | Bedeutung |
|---|---|---|---|
| `id` | Vorgangs-ID | aktueller Beitrag / URL-Parameter | fester Vorgang |

```
[riict_servicedesk_ticket_single]
[riict_servicedesk_ticket_single id="42"]
```

In der Regel nicht nötig: die normale URL eines Vorgangs zeigt die Ansicht
automatisch.

### 13.4 `[riict_servicedesk_catalog]`

| Attribut | Werte | Standard | Bedeutung |
|---|---|---|---|
| `columns` | 1–4 | `3` | Spalten der Kacheln |
| `group` | Gruppenname | leer | nur eine Gruppe |

```
[riict_servicedesk_catalog]
[riict_servicedesk_catalog columns="2"]
[riict_servicedesk_catalog group="Arbeitsplatz"]
```

### 13.5 `[riict_servicedesk_change_form]`

Keine Attribute. Nur bei aktivem Change Management und mit
`riict_servicedesk_create_changes`.

```
[riict_servicedesk_change_form]
```

### 13.6 `[riict_servicedesk_change_calendar]`

| Attribut | Werte | Standard | Bedeutung |
|---|---|---|---|
| `month` | `JJJJ-MM` | laufender Monat | Startmonat |

```
[riict_servicedesk_change_calendar]
[riict_servicedesk_change_calendar month="2026-12"]
```

### 13.7 `[riict_servicedesk_approvals]`

Keine Attribute. Zeigt offene Genehmigungen des angemeldeten Benutzers;
Manager sehen alle offenen.

```
[riict_servicedesk_approvals]
```

### 13.8 `[riict_servicedesk_admin]`

Keine Attribute. Vollständige Verwaltung im Frontend für Manager. Nicht
verlinken, URL direkt an Kundenadministratoren geben.

```
[riict_servicedesk_admin]
```

### 13.9 `[riict_servicedesk_docs]` — Anleitungen auf Seiten

Zeigt eines der mitgelieferten Handbücher direkt aus dem Plugin-Ordner an. Der
Text wird **nicht** in die Seite kopiert: Die WordPress-Seite enthält nur den
Shortcode, der Inhalt kommt bei jedem Aufruf aus der Markdown-Datei. Nach einem
Plugin-Update ist deshalb automatisch der neue Stand sichtbar — ohne Seiten zu
bearbeiten.

Zwei Einstiege gibt es bewusst nebeneinander: `quickstart` ist die
15-Minuten-Einrichtung für Administratoren, `anwender` der schnelle Einstieg für
Mitarbeitende, die nur eine Störung melden oder einen Status prüfen wollen.
`beschreibung` liefert die Produktbeschreibung für Website und WordPress.org.

| Attribut | Werte | Standard | Bedeutung |
|---|---|---|---|
| `doc` | `quickstart`, `anwender`, `beschreibung`, `bedienung`, `konfiguration`, `installation`, `shortcodes`, `uebersetzung`, `wordpress`, `all` | `quickstart` | welches Dokument angezeigt wird |
| `access` | `all`, `login`, `agent`, `manage` | `all` | optionaler Zugangsschutz |
| `class` | CSS-Klasse(n) | leer | zusätzliche Klasse(n) für das Theme |

```
[riict_servicedesk_docs doc="quickstart"]
[riict_servicedesk_docs doc="anwender"]
[riict_servicedesk_docs doc="beschreibung"]
[riict_servicedesk_docs doc="konfiguration" access="manage"]
[riict_servicedesk_docs doc="all" class="my-help"]
```

`access="login"` zeigt die Anleitung nur Angemeldeten, `agent` nur Agenten und
`manage` nur Managern. Ohne Berechtigung erscheint der übliche Hinweis statt des
Textes. `doc="all"` gibt alle Handbücher hintereinander aus.

Für jedes Handbuch gibt es zusätzlich eine Kurzform:

| Kurzshortcode | Entspricht |
|---|---|
| `[riict_servicedesk_quickstart]` | `doc="quickstart"` |
| `[riict_servicedesk_kurzanleitung]` | `doc="quickstart"` |
| `[riict_servicedesk_anwender]` | `doc="anwender"` |
| `[riict_servicedesk_schnellstart]` | `doc="anwender"` |
| `[riict_servicedesk_beschreibung]` | `doc="beschreibung"` |
| `[riict_servicedesk_bedienung]` | `doc="bedienung"` |
| `[riict_servicedesk_konfiguration]` | `doc="konfiguration"` |
| `[riict_servicedesk_installation]` | `doc="installation"` |
| `[riict_servicedesk_shortcodes_doc]` | `doc="shortcodes"` |
| `[riict_servicedesk_uebersetzung]` | `doc="uebersetzung"` |
| `[riict_servicedesk_wordpress_beschreibung]` | `doc="wordpress"` |

General `[riict_servicedesk_docs]` und Kurzformen können auch `access` und
`class` übernehmen, zum Beispiel
`[riict_servicedesk_bedienung access="agent"]`.

Die Ausgabe wird in die vorhandene CSS-Klasse `.riict-servicedesk-doc`
gesetzt; Farben, Tabellen und Codeblöcke lassen sich dort überschreiben. Wie bei
allen Ansichten wird der Inhaltsbereich nur auf Servicedesk-Seiten verbreitert.

**Wichtig:** Die mitgelieferten Handbücher sind deutsch. Eigene Markdown-Dateien
lassen sich über den Filter `riict_servicedesk_doc_files` ergänzen und dann mit
`doc="mein-schluessel"` ausgeben. Der Dateipfad ist relativ zum Plugin-Ordner.

### 13.10 Empfohlener Seitenaufbau

| Seite | Shortcode | Menü |
|---|---|---|
| Störung melden | `[riict_servicedesk_ticket_form type="incident"]` | öffentlich |
| Servicekatalog | `[riict_servicedesk_catalog]` | öffentlich |
| Meine Vorgänge | `[riict_servicedesk_ticket_list show_filters="true"]` | öffentlich |
| Meine Genehmigungen | `[riict_servicedesk_approvals]` | intern, darf leer sein |
| Change erfassen | `[riict_servicedesk_change_form]` | intern |
| Change-Kalender | `[riict_servicedesk_change_calendar]` | intern |
| Verwaltung | `[riict_servicedesk_admin]` | **nicht verlinken** |

Seit Version 4.2 legt das Plugin diese Seiten selbst an. Erkannt werden sie am
Metafeld `_riict_servicedesk_page`; vorhandene Seiten mit passendem Shortcode
werden übernommen und nicht überschrieben. In der Seitenliste erscheint eine
Kennzeichnung, oberhalb der Liste ein eigener Filter.

---

## 14. Status und Workflow

Status, Priorität und Kategorie sind Taxonomien:

* `riict_servicedesk_status`
* `riict_servicedesk_priority`
* `riict_servicedesk_category`
* `riict_servicedesk_record_type`

Die Statusübergänge sind je Vorgangsart definiert und werden **serverseitig**
erzwungen. Die vollständige Matrix steht im Backend unter
**RIICT Servicedesk → Dokumentation → Status & Workflow**. Erweiterbar über
`riict_servicedesk_status_transitions`, `riict_servicedesk_next_statuses` und
`riict_servicedesk_locked_statuses`.

---

## 15. Filter und Aktionen

Alle Hooks tragen das Präfix `riict_servicedesk_`. Alte `sd_`-Namen werden
über `apply_filters_deprecated()` beziehungsweise `do_action_deprecated()`
weiter aufgerufen und im Debug-Log gemeldet.

| Hook | Art | Zweck |
|---|---|---|
| `riict_servicedesk_settings_schema` | Filter | Einstellungsfelder ergänzen |
| `riict_servicedesk_settings_saved` | Action | nach dem Speichern, Liste geänderter Schlüssel |
| `riict_servicedesk_brand_name` | Filter | Anzeigename |
| `riict_servicedesk_dark_mode` | Filter | Dark Mode abschalten |
| `riict_servicedesk_pages` | Filter | automatisch angelegte Seiten |
| `riict_servicedesk_pages_created` | Action | nach dem Anlegen der Seiten |
| `riict_servicedesk_record_types` | Filter | Vorgangsarten |
| `riict_servicedesk_creatable_record_types` | Filter | im Formular angebotene Arten |
| `riict_servicedesk_status_transitions` | Filter | erlaubte Übergänge |
| `riict_servicedesk_next_statuses` | Filter | nächste Status |
| `riict_servicedesk_locked_statuses` | Filter | gesperrte Status |
| `riict_servicedesk_pre_change_status` | Filter | Status vor einem Wechsel |
| `riict_servicedesk_resolve_approver` | Filter | Genehmiger auflösen |
| `riict_servicedesk_approval_required` | Filter | Genehmigung erzwingen |
| `riict_servicedesk_sla_due` | Filter | Fälligkeitsdatum berechnen |
| `riict_servicedesk_sla_targets` | Filter | Ziele je Priorität |
| `riict_servicedesk_find_user_by_email` | Filter | Benutzer aus Mailadresse finden |
| `riict_servicedesk_auto_archive_batch_size` | Filter | Archivierungsstapel |
| `riict_servicedesk_allowed_attachment_extensions` | Filter | erlaubte Endungen |
| `riict_servicedesk_mail_is_automated` | Filter | Autoantwort erkennen |
| `riict_servicedesk_quote_patterns` | Filter | Muster zum Entfernen von Zitaten |
| `riict_servicedesk_customer_redirect_url` | Filter | Ziel nach dem Absenden |
| `riict_servicedesk_show_single_title` | Filter | Titel in der Detailansicht |
| `riict_servicedesk_suppress_post_comments` | Filter | WordPress-Kommentare unterdrücken |
| `riict_servicedesk_doc_tabs` / `riict_servicedesk_doc_tab` | Filter | Dokumentations-Laschen |
| `riict_servicedesk_shortcode_docs` | Filter | Shortcode-Dokumentation im Backend |
| `riict_servicedesk_doc_files` | Filter | Markdown-Dateien für den Shortcode ergänzen |
| `riict_servicedesk_diagnostics` | Filter | Diagnoseprüfungen |
| `riict_servicedesk_enqueue_frontend_assets` | Filter | Asset-Ladung steuern |
| `riict_servicedesk_ticket_created`, `riict_servicedesk_status_changed`, `riict_servicedesk_ticket_assigned`, `riict_servicedesk_ticket_reply`, `riict_servicedesk_user_role_assigned` | Action | Ereignisse im Lebenslauf |
| `riict_servicedesk_approval_requested`, `riict_servicedesk_approval_decided` | Action | Genehmigungsablauf |
| `riict_servicedesk_attachment_added` | Action | Anhang hinzugefügt |

---

## 16. Auswertung

**RIICT Servicedesk → Auswertung** und als Reiter in der Frontend-Verwaltung.

Zeiträume: `30`, `90`, `365`, `all`. Die Kennzahlen werden mit Aggregatabfragen
auf `wp_posts` und den Taxonomietabellen berechnet, nicht mit einer Schleife
über alle Vorgänge. Für die Verläufe werden Tages-, Wochen- oder Monatsbucket
gebildet.

Das Dashboard zeigt unter anderem Lösungsquote, Veränderung zum vorherigen
Zeitraum, Rückstand nach Fälligkeit und den Gesamtmedian. Der CSV-Export liefert
eine Zeile je Vorgang, semikolonsepariert, mit BOM für Excel.

Gestaltet wird es über `assets/css/servicedesk.css`. Ein eigenes Theme kann die
Farben über die CSS-Variablen `--sd-report-*` und die Breite über
`--riict-servicedesk-layout-max` überschreiben.

---

## 17. Mehrsprachigkeit

Englisch und Deutsch liegen bei. Die Oberfläche folgt der Sprache der Website
oder des angemeldeten Benutzers.

Für eine weitere Sprache: `languages/riict-servicedesk.pot` kopieren, übersetzen
und die kompilierte `.mo` nach `wp-content/languages/plugins/` legen. Die
Hilfsskripte in `bin/` erzeugen POT und MO auch ohne WP-CLI oder gettext.
Details in `UEBERSETZUNG.de.md`.

---

## 18. Technische Hinweise

* Vorgänge sind normale Beiträge (`post`) mit Status-Taxonomie — keine eigene
  Tabelle, kein eigener Post-Type. Nach der Deinstallation bleiben sie als
  Beiträge erhalten.
* Assets werden nur geladen, wenn eine Servicedesk-Seite im Einsatz ist.
* Die Layout-Breite wird nur auf Servicedesk-Seiten gesetzt.
* Anhänge, REST, Sitemap, oEmbed, Feed und Suche sind standardmäßig geschützt.
* Cron: tägliche Archivierung, Mail-Abruf je nach Intervall, Fälligkeitsmail,
  Genehmigungserinnerungen.

---

## 19. Weiterführende Dateien

* `KURZANLEITUNG.de.md` — 15-Minuten-Einstieg
* `BEDIENUNG.de.md` — Tagesgeschäft
* `INSTALLATION.de.md` — ausführliche Erstinstallation
* `SHORTCODES.md` — kompakte englischsprachige Shortcode-Referenz im Paket
* `UEBERSETZUNG.de.md` — neue Sprache anlegen
