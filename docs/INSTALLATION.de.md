# RIICT Servicedesk 4.2 — Installation und Einrichtung

Anleitung für die Erstinstallation bei einem Kunden. Rechne mit 30 bis 45 Minuten,
davon entfällt der größte Teil auf den Mail-Eingang.

---

## 1. Voraussetzungen prüfen

Vor der Installation abklären — nachträglich ist das lästig.

| Anforderung | Mindestens | Prüfen über |
|---|---|---|
| WordPress | 6.0 | Dashboard → Aktualisierungen |
| PHP | 7.4 (empfohlen 8.1+) | Werkzeuge → Website-Zustand → Bericht |
| PHP-Erweiterung `imap` | nötig für Mail-Eingang | siehe unten |
| PHP-Erweiterung `openssl` | für verschlüsselte Zugangsdaten | fast immer vorhanden |
| `mbstring` | für Umlaute in Mails | fast immer vorhanden |
| Cron | zuverlässig laufend | siehe Abschnitt 8 |

**IMAP prüfen** — im Dashboard unter *Werkzeuge → Website-Zustand → Bericht →
Server* nach „imap" suchen, oder per SSH:

```bash
php -m | grep -i imap
```

Fehlt die Erweiterung, muss sie der Hoster aktivieren. Ohne sie läuft alles außer
dem Mail-Eingang. Das Plugin blendet die Funktion dann sauber aus und weist in
der Diagnose darauf hin.

**Ein eigenes Postfach anlegen**, zum Beispiel `support@kundendomain.de`. Kein
persönliches Postfach und kein Sammelkonto, das auch von Menschen gelesen wird —
das Plugin markiert verarbeitete Mails als gelesen oder verschiebt sie.

---

## 2. Plugin installieren

1. `riict-servicedesk-4.2.0.zip` unter *Plugins → Installieren → Plugin
   hochladen* hochladen und aktivieren.
2. Danach einmal *Einstellungen → Permalinks* öffnen und speichern. Das schreibt
   die Rewrite-Regeln neu.

Bei der Aktivierung passiert automatisch:

- Taxonomien und Standardeinträge (6 Status, 4 Prioritäten, 4 Kategorien)
- die drei Rollen *Servicedesk-Kunde*, *-Agent* und *-Manager*
- das geschützte Verzeichnis `wp-content/uploads/riict-servicedesk-attachments/`
- der tägliche Cron für die Auto-Archivierung

Optional: Wenn der Kunde den Drag-&-Drop-Editor nutzen soll, jetzt auch das
Plugin **Frontend Page Builder** installieren. Ohne es fällt der Servicedesk auf
den klassischen Editor beziehungsweise ein einfaches Textfeld zurück.

**Sprache.** Die Oberfläche folgt der Sprache der Website unter *Einstellungen →
Allgemein*; hat ein Benutzer im eigenen Profil eine andere Sprache eingestellt,
gilt diese. Deutsch liegt bei und wird ohne weiteres Zutun geladen. Steht die
Website auf eine Sprache, für die keine Datei vorhanden ist, erscheint Englisch.
Wie eine weitere Sprache entsteht, steht in `docs/UEBERSETZUNG.de.md`.

---

## 3. Seiten anlegen

**Der kurze Weg: das Plugin macht es.** Nach der Aktivierung öffnet sich die
Einrichtung von selbst — vier Schritte, und Schritt 2 legt die Seiten an. Wer
sie weggeklickt hat, findet sie wieder unter *RIICT Servicedesk → Einrichtung*
oder in der Dokumentation unter *Erste Schritte*.

Angelegt wird je Ansicht eine Seite, veröffentlicht, mit dem Shortcode als
Inhalt:

| Seite | Inhalt | Für wen |
|---|---|---|
| Störung melden | `[riict_servicedesk_ticket_form type="incident"]` | öffentlich |
| Servicekatalog | `[riict_servicedesk_catalog]` | öffentlich |
| Meine Vorgänge | `[riict_servicedesk_ticket_list show_filters="true"]` | öffentlich |
| Meine Genehmigungen | `[riict_servicedesk_approvals]` | nur Genehmiger |
| Change erfassen | `[riict_servicedesk_change_form]` | intern |
| Change-Kalender | `[riict_servicedesk_change_calendar]` | intern |
| Servicedesk-Verwaltung | `[riict_servicedesk_admin]` | nicht verlinken |

Seiten zu abgeschalteten Vorgangsarten werden nicht angelegt — ohne Changes
gibt es kein Change-Formular.

**Was dabei nicht passiert:** Bestehendes wird nicht angefasst. Trägt eine
Seite den passenden Shortcode schon, wird sie erkannt und übernommen, nicht
ersetzt oder doppelt angelegt. Ist der Wunsch-Slug besetzt, zählt das Plugin
hoch (`servicekatalog-2`) statt eine fremde Seite zu überschreiben.

**Zusammenfassen empfohlen.** In Schritt 2 steht ein Häkchen *Die neuen Seiten
unter einer übergeordneten Seite zusammenfassen*. Das hält sie in der
Seitenliste beieinander und gibt den Adressen einen gemeinsamen Pfad — sinnvoll
überall, wo auf der Website auch anderes läuft.

**Wiedererkennbar bleiben sie ohnehin.** Jede angelegte Seite trägt ein
Kennzeichen. In *Seiten* steht hinter dem Titel „RIICT Servicedesk" samt
Zielgruppe, in der Zeile darunter der enthaltene Shortcode, und oberhalb der
Liste gibt es einen eigenen Filter, der nur diese Seiten zeigt. Das Kennzeichen
hängt am Metafeld, nicht am Titel — es übersteht also, dass jemand die Seite
umbenennt.

### Von Hand, wenn es sein muss

Eine Seite anlegen, den Shortcode allein in den Inhalt, veröffentlichen. Mehr
braucht es nicht; das Plugin kommt ohne eigene Vorlagen aus und übernimmt das
Aussehen des Themes. Die vollständige Referenz mit allen Attributen steht unter
*RIICT Servicedesk → Dokumentation → Shortcodes*.

### Verlinken

Das erledigt keine Automatik, und das ist Absicht: Welche Seiten ins Menü
gehören, hängt davon ab, wer sie sehen soll.

- **Ins Hauptmenü:** Störung melden, Servicekatalog, Meine Vorgänge.
- **Auch ins Menü, sie bleibt leer, wenn nichts aussteht:** Meine
  Genehmigungen.
- **Nur intern bekanntgeben:** Change erfassen, Change-Kalender.
- **Nirgends verlinken:** Servicedesk-Verwaltung. Die Seite prüft die
  Berechtigung selbst, ein Link darauf verwirrt Kunden aber nur. Die Adresse
  den Kundenadministratoren direkt mitteilen.

---

## 4. Grundkonfiguration

Entweder im Backend unter *RIICT Servicedesk → Einstellungen* oder auf der
Verwaltungsseite im Frontend — beide schreiben in dieselben Optionen.

Das Backend-Menü ist dreigeteilt: oben die Arbeitsansichten (Alle Vorgänge,
Neuer Vorgang, Archiv, Change-Kalender, Genehmigungen), darunter die
Stammdaten (Status, Prioritäten, Kategorien) und zuletzt die Konfiguration
(Einstellungen, Dokumentation mit den Laschen Rollen & Rechte und Shortcodes).

### Darstellung

- **Anzeigename**: wie das Plugin im Backend-Menü und auf den
  Verwaltungsseiten heißen soll. Voreingestellt „RIICT Servicedesk" — hier
  trägst du bei Bedarf den Namen des Kunden ein.
- **Ticketspalten in der Beitragsliste**: aus lassen. Dann ist unter
  *Beiträge* von diesem Plugin nichts zu sehen.
- **Ticket-Felder bei allen Beiträgen**: aus lassen. Die Box „Vorgangsdaten"
  erscheint dann nur an Beiträgen, die bereits Vorgänge sind.

### Allgemein
- **Startstatus**: Neu
- **Standard-Priorität**: Normal
- **Konversation erlauben**: an
- **Gast-Tickets**: bei LDAP-Betrieb meist **aus** (siehe Abschnitt 5)

### Zugriff & Schutz

Diese vier bleiben eingeschaltet, sofern es keinen konkreten Grund dagegen gibt:

- **Tickets aus Blog, Feed, Suche und Archiven ausblenden**
- **REST-API, Sitemap und oEmbed schützen** — ohne das liefert
  `/wp-json/wp/v2/posts` Ticketinhalte an jeden aus
- **Kunden aus wp-admin aussperren**
- **Spam-Schutz im Formular**

*Sichtbarkeit für Nicht-Agenten* steht auf „Nur eigene und zugewiesene Tickets".
Auf „Alle Tickets" nur umstellen, wenn der Servicedesk rein intern läuft und
wirklich jeder alles sehen soll.

### Benachrichtigungen

Hier die Absenderadresse setzen — **dieselbe Adresse wie das Eingangspostfach**:

- **Absendername**: z. B. „Support Musterfirma"
- **Absenderadresse**: `support@kundendomain.de`

Das ist keine Kosmetik: Antwortet ein Kunde auf eine Benachrichtigung, geht die
Antwort an diese Adresse. Steht dort die WordPress-Standardadresse
(`wordpress@domain.de`), landen Antworten im Nichts.

> **SPF/DKIM nicht vergessen.** WordPress verschickt per `wp_mail()` über die
> PHP-Mailfunktion des Servers. Mit einer Absenderadresse aus der Kundendomäne
> landen die Mails ohne passende SPF-/DKIM-Einträge schnell im Spam. In der
> Praxis am saubersten: ein SMTP-Plugin, das über denselben Mailserver
> versendet, auf dem auch das Postfach liegt.

### Anhänge

Voreinstellung ist meist passend: 8 MB, 5 Dateien, gängige Dokument- und
Bildformate. In die Endungsliste gehören **niemals** `php`, `js`, `svg`, `html`
oder `htm`.

### Automatik

- Gelöst → Geschlossen nach **7** Tagen
- Geschlossen → Archiviert nach **14** Tagen

---

## 5. Rollen und LDAP-Anbindung

### Rollenmodell

| Rolle | Darf |
|---|---|
| **Servicedesk-Kunde** | Vorgänge anlegen, eigene sehen und beantworten |
| **Servicedesk-Agent** | zusätzlich alle Vorgänge sehen, bearbeiten, zuweisen, interne Notizen, Changes erfassen |
| **Servicedesk-Manager** | zusätzlich genehmigen, Katalog pflegen, löschen und die Verwaltung nutzen |

Genehmigen darf außerdem jeder, der für eine Kategorie oder einen
Katalogeintrag als Genehmiger hinterlegt ist — dafür braucht es keine
besondere Rolle. Das Recht `riict_servicedesk_approve` des Managers ist die Vertretung.

Administratoren erhalten automatisch alle Rechte, Redakteure die Agentenrechte.
Eine vollständige Übersicht steht im Backend unter *Einstellungen → Rollen*.

### Anbindung an das Verzeichnis

Das Plugin bringt bewusst keine eigene LDAP-Anbindung mit — es setzt auf den
Konten auf, die dein LDAP-Plugin in WordPress anlegt. Unter *Benutzer & LDAP*
sind zwei Einstellungen relevant:

**Rolle für neu angelegte Benutzer** → `Servicedesk-Kunde`

Greift bei jeder Neuanlage, also auch bei der ersten Anmeldung über das
Verzeichnis. Setzt das LDAP-Plugin selbst eine Rolle, hat diese Vorrang — es
wird nie etwas überschrieben.

**Absender per E-Mail-Adresse zuordnen** → an

Eingehende Mails werden dem Konto mit derselben Adresse zugeschrieben. Damit
erscheint das Verzeichniskonto als Melder, ohne dass ein zweites Konto entsteht.

Reicht die Adresse nicht aus, etwa weil das Verzeichnis Alias-Adressen führt,
lässt sich die Suche über einen Filter erweitern:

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

### Agenten benennen

Nach der ersten LDAP-Anmeldung erscheinen die Benutzer in der Verwaltung unter
*Benutzer*. Dort die Supportmitarbeiter auf *Servicedesk-Agent* und ein bis zwei
Verantwortliche auf *Servicedesk-Manager* setzen.

Bei reinem LDAP-Betrieb sollten **Gast-Tickets aus** bleiben und *Unbekannte
Absender* auf „Als Gast-Ticket anlegen" oder „Verwerfen" stehen — so entstehen
keine WordPress-Konten neben dem Verzeichnis.

---

## 6. Mail-Eingang einrichten

Unter *Mail-Eingang*:

| Feld | Typischer Wert |
|---|---|
| Tickets per E-Mail annehmen | an |
| Server | `imap.kundendomain.de` |
| Port | `993` |
| Verschlüsselung | SSL/TLS |
| Zertifikat nicht prüfen | aus (nur bei selbstsigniertem Zertifikat an) |
| Benutzername | `support@kundendomain.de` |
| Passwort | Postfachkennwort |
| Ordner | `INBOX` |
| Nach der Verarbeitung | Als gelesen markieren |
| Abrufintervall | Alle 15 Minuten |
| Mails pro Durchlauf | 25 |
| Unbekannte Absender | Als Gast-Ticket anlegen |
| Zitierten Verlauf entfernen | an |

Für STARTTLS statt SSL den Port auf `143` setzen.

Speichern, dann **Verbindung testen**. Bei Erfolg einmal **Jetzt abrufen** — das
zeigt direkt, ob die Verarbeitung durchläuft.

### Wie die Zuordnung funktioniert

Ausgehende Benachrichtigungen tragen eine Referenz wie `[#SD-42]` im Betreff.
Antwortet ein Kunde darauf, landet der Text als Antwort am richtigen Ticket.
Fehlt die Referenz, sucht das Plugin über `In-Reply-To` und `References`. Erst
danach entsteht ein neues Ticket.

Antwortet jemand auf ein geschlossenes Ticket, wird es wieder auf „Neu" gesetzt.

Autoresponder, Bounces und Newsletter werden erkannt und übersprungen, ebenso
Mails von der eigenen Absenderadresse — damit kann keine Schleife entstehen.

### Sicherheitshinweis zum Passwort

Das Passwort wird AES-256-verschlüsselt in der Datenbank abgelegt, der Schlüssel
stammt aus den WordPress-Salts. Da es im Klartext gebraucht wird, ist die
Verschlüsselung zwangsläufig umkehrbar: Wer `wp-config.php` lesen kann, kommt
auch an das Passwort. Deshalb ein eigenes Postfach mit eigenem Kennwort
verwenden, nicht das Hauptkonto des Kunden.

---

## 6a. Service Requests und Changes einrichten

Beides ist ab Werk aktiv und lässt sich unter *Vorgangsarten* einzeln
abschalten.

### Genehmiger hinterlegen

In der Verwaltung unter *Genehmiger* je Kategorie eine Person eintragen. Ohne
Eintrag greift der Standardgenehmiger aus den Einstellungen; ist auch der leer,
gehen Genehmigungsanfragen an alle Manager.

Der Genehmiger wird beim Einreichen am Vorgang festgeschrieben. Eine spätere
Änderung wirkt also nur auf neue Vorgänge — laufende Genehmigungen bleiben, wo
sie sind.

### Servicekatalog aufbauen

Unter *Servicekatalog* Einträge anlegen. Pro Eintrag:

* **Gruppe** — gleiche Namen erscheinen im Katalog zusammen
* **Kategorie und Priorität** — werden auf den Vorgang übernommen
* **Genehmiger** — leer lassen, um den der Kategorie zu verwenden
* **Genehmigungspflichtig** — steuert, ob der Vorgang zur Entscheidung geht
* **Symbol** — Name eines Dashicons, etwa `dashicons-laptop`
* **Formularfelder** — beliebig viele, neun Typen zur Auswahl

Ein Feld ohne Bezeichnung wird beim Speichern verworfen. Die ausgefüllten Werte
landen als Momentaufnahme am Vorgang — eine spätere Änderung des Katalogeintrags
macht alte Vorgänge also nicht unleserlich.

Als Einstieg reichen drei bis fünf Einträge für die häufigsten Anforderungen.
Alles weitere kommt aus der Praxis.

### Changes

Der Workflow ist: Entwurf → Bewertung → Genehmigung → Genehmigt → Geplant →
In Umsetzung → Review → Abgeschlossen. Aus der Umsetzung führt zusätzlich ein
Weg nach *Zurückgerollt*.

Drei Regeln greifen serverseitig:

* **Standard-Changes** gelten als vorab genehmigt und springen von der Bewertung
  direkt auf *Geplant*.
* **Ohne Zeitfenster** lässt sich kein Change planen oder umsetzen.
* **Während einer Freeze-Periode** ist Genehmigung, Planung und Umsetzung
  gesperrt. Notfall-Changes sind ausgenommen.

Freeze-Perioden trägst du in der Verwaltung unter *Freeze-Perioden* ein, etwa
den Jahresabschluss oder die Inventurwoche.

Trage bei den betroffenen Systemen einheitliche Namen ein — die Erkennung von
Überschneidungen vergleicht diese Zeichenketten. „Fileserver" und „File-Server"
gelten als verschiedene Systeme.

---

## 7. Anhänge absichern

Anhänge liegen in `wp-content/uploads/riict-servicedesk-attachments/` und werden nur über eine
geprüfte URL ausgeliefert. Bei der Aktivierung legt das Plugin dort eine
`.htaccess` an.

**Bei nginx wirkt diese .htaccess nicht.** Dort gehört in die
Server-Konfiguration:

```nginx
location ^~ /wp-content/uploads/riict-servicedesk-attachments/ {
    deny all;
    return 403;
}
```

Danach nginx neu laden. Ohne diese Regel bleiben die Zufallsdateinamen der
einzige Schutz — ausreichend gegen Durchprobieren, aber nicht, wenn jemand eine
URL weitergibt.

Prüfen lässt sich das direkt: eine Anhang-URL aus dem Uploads-Verzeichnis im
Browser öffnen. Sie muss 403 liefern.

---

## 8. Cron einrichten

Das Plugin nutzt zwei geplante Aufgaben:

| Hook | Intervall | Aufgabe |
|---|---|---|
| `riict_servicedesk_auto_archive_cron` | täglich | Gelöst → Geschlossen → Archiviert |
| `riict_servicedesk_mail_fetch_cron` | 5/15/60 Min. | Postfach abrufen |

WP-Cron feuert nur bei Seitenaufrufen. Auf einem Support-Portal mit wenig Traffic
werden Mails dadurch mit Stunden Verzögerung abgeholt — für einen Servicedesk
nicht akzeptabel.

**Empfohlen:** in `wp-config.php` ergänzen (vor der Zeile
`/* That's all, stop editing! */`):

```php
define( 'DISABLE_WP_CRON', true );
```

Und dann einen Systemcron einrichten:

```bash
*/5 * * * * cd /pfad/zur/installation && php wp-cron.php >/dev/null 2>&1
```

Alternativ per WP-CLI, wenn vorhanden:

```bash
*/5 * * * * cd /pfad/zur/installation && wp cron event run --due-now >/dev/null 2>&1
```

Der Status steht in der Frontend-Verwaltung unter *Diagnose* mit dem Zeitpunkt
des nächsten Laufs.

---

## 8a. Vorgänge bearbeiten — wo klicken?

In der Liste `[riict_servicedesk_ticket_list]` führen drei Wege zum Vorgang:

* der **Titel**
* **Öffnen** in der Spalte „Aktionen"
* ein Klick irgendwo in die **Zeile**

Mit **Bearbeiten** landest du direkt in der aufgeklappten Schnellbearbeitung.
Der Link erscheint nur, wenn der Vorgang offen ist und du ihn bearbeiten darfst.

Auf der Vorgangsseite selbst gibt es zwei getrennte Bereiche:

* **Status ändern** — immer sichtbar, bietet nur die laut Workflow erlaubten Ziele
* **Schnellbearbeitung** — aufklappbar, enthält Titel, Beschreibung, Status,
  Priorität, Kategorie sowie (für Agenten) Bearbeiter, Fälligkeit und interne
  Notizen

Bei Changes kommt **Change-Daten bearbeiten** hinzu: Zeitfenster, Risiko,
Auswirkung und die drei Pläne.

---

## 8b. Fälligkeiten, Auswertung, Überwachung, Probleme

Diese vier sind neu in 4.1 und alle optional — wer sie nicht einschaltet, merkt
nichts davon.

**Fälligkeiten.** *Einstellungen → Fälligkeiten*: je Priorität ein Lösungsziel
in Stunden. Daraus entsteht beim Anlegen das Fälligkeitsdatum, überfällige
Vorgänge erscheinen in der Liste farbig. `0` heißt kein Ziel. Reine
Kalenderzeit — keine Geschäftszeiten, keine angehaltene Uhr. Ein brauchbarer
Einstieg für ein Kleinunternehmen: kritisch 4, hoch 24, normal 72, niedrig 0.

Die tägliche Mail darunter schickt jedem Bearbeiter **eine** Nachricht mit
seinen überfälligen Vorgängen. Sie braucht einen laufenden Cron (Abschnitt 8).

**Auswertung.** *RIICT Servicedesk → Auswertung*, und derselbe Inhalt als
Reiter in der Verwaltung im Frontend. Nichts einzurichten.

**Überwachung anbinden.** *Einstellungen → Schnittstelle für
Überwachungssysteme*: einschalten, einen Schlüssel anlegen, Klartext sofort
kopieren — er wird nicht noch einmal angezeigt. Darunter lassen sich ein Melder
und eine Kategorie für Vorgänge aus der Überwachung hinterlegen; ohne Melder
sehen diese Vorgänge nur Agenten.

Prüfen, ob der Schlüssel trägt:

```bash
curl -H "X-RIICT-Key: DEIN_SCHLUESSEL" \
     https://kundendomain.de/wp-json/riict-servicedesk/v1/ping
```

Die Antwort nennt Plugin und Version. Die vollständige Beschreibung samt
Zabbix-Webhook steht in `docs/SHORTCODES.md`.

> Zwei Dinge, die hier gern schiefgehen: Ohne Permalinks funktioniert
> `/wp-json/` nicht — einmal *Einstellungen → Permalinks* speichern. Und manche
> Hoster oder Sicherheits-Plugins entfernen unbekannte Kopfzeilen; kommt
> überall sonst nichts an, ist `X-RIICT-Key` einen Blick wert.

**Probleme.** *Einstellungen → Vorgangsarten → Problemverwaltung aktivieren*.
Danach können Agenten ein Problem anlegen und Störungen darunter bündeln.
Praktischer Ablauf bei einem Ausfall mit vielen Anrufen: ein Problem anlegen,
die eingehenden Störungen unter *Gehört zu* zuordnen, Ursache und Workaround
eintragen, das Problem auf *Bekannter Fehler* setzen — damit sehen alle Melder
den Workaround —, und nach der Behebung am Problem *Verknüpfte Vorgänge lösen*
mit einem erklärenden Text.

---

## 9. Abnahme-Checkliste

Vor der Übergabe einmal durchgehen:

- [ ] Diagnose-Seite zeigt keine Warnungen
- [ ] Als Kunde anmelden → Ticket über das Formular anlegen, Anhang mitgeben
- [ ] Agent erhält die Benachrichtigung, Referenz `[#SD-…]` steht im Betreff
- [ ] Agent ändert den Status → Kunde erhält Benachrichtigung
- [ ] Auf die Benachrichtigung antworten → Antwort erscheint am richtigen Ticket
- [ ] Anhang aus dem Ticket öffnen → lädt
- [ ] Anhang-URL direkt aus dem Uploads-Verzeichnis aufrufen → 403
- [ ] Abgemeldet `/wp-json/wp/v2/posts` aufrufen → kein Ticket enthalten
- [ ] Abgemeldet die Ticket-URL aufrufen → Login oder 403
- [ ] Als Kunde `/wp-admin` aufrufen → Weiterleitung auf die Startseite
- [ ] Blog-Startseite und Suche aufrufen → keine Tickets sichtbar
- [ ] Manager öffnet die Verwaltungsseite → alle Reiter erreichbar
- [ ] In der Liste auf „Bearbeiten" klicken → Schnellbearbeitung ist offen
- [ ] Als Kunde eine fremde Liste ansehen → kein „Bearbeiten"-Link
- [ ] Unter *Beiträge* nachsehen → keine Servicedesk-Spalten, keine Taxonomien im Menü
- [ ] Anzeigename ändern → Menütitel im Backend ändert sich mit
- [ ] Shortcode-Referenz als Markdown herunterladen → Datei trägt den Anzeigenamen
- [ ] Katalogeintrag mit Pflichtfeld anlegen → Feld leer absenden wird abgewiesen
- [ ] Genehmigungspflichtige Anforderung absenden → Genehmiger wird benachrichtigt
- [ ] Als Genehmiger ablehnen ohne Begründung → wird abgewiesen
- [ ] Genehmigen → Vorgang wechselt auf „Genehmigt", Melder wird benachrichtigt
- [ ] Change ohne Zeitfenster auf „Geplant" setzen → wird abgewiesen
- [ ] Zwei Changes mit überlappendem Fenster → Hinweis erscheint am Vorgang
- [ ] Freeze-Periode über das Fenster legen → Genehmigung wird abgewiesen
- [ ] Notfall-Change im selben Fenster → Genehmigung läuft durch

---

## 10. Häufige Probleme

**Mails kommen nicht an**
→ Absenderadresse gesetzt? SPF/DKIM für die Domain vorhanden? Ein SMTP-Plugin
einrichten und den Versand darüber testen.

**Antworten landen als neues Ticket statt am bestehenden**
→ Steht die Referenz im Betreff der ausgehenden Mail? Falls der Kunde den
Betreff überschreibt, greift die Erkennung über `In-Reply-To` — das setzt voraus,
dass sein Mailprogramm den Header mitschickt. Fast alle tun das.

**Mail-Abruf läuft nicht**
→ Diagnose öffnen. Steht dort kein nächster Lauf, den Mail-Eingang einmal
speichern — das plant den Cron neu.

**Agent sieht keine fremden Tickets**
→ Rolle prüfen. Unter *Benutzer & LDAP* muss „Wer gilt als Agent?" auf
„Servicedesk-Agent und höher" stehen.

**Kunde kommt nicht mehr ins Profil**
→ Die Backend-Sperre gilt für alle ohne Agentenrechte. Entweder abschalten oder
eine Profilseite im Frontend anbieten.

**„Das Formular ist abgelaufen" beim Anlegen oder Antworten**
→ In Versionen vor 3.1.1 ein Fehler im Spam-Schutz. Auf 3.1.1 aktualisieren.
Tritt es danach weiter auf, prüfe die Drosselung: Standard sind fünf Vorgänge
pro Stunde und Benutzer (*Zugriff & Missbrauchsschutz*). Beim Testen ist die
Grenze schnell erreicht; dann gibt es aber eine eigene Meldung.

**Genehmigung lässt sich nicht über die Statusauswahl setzen**
→ Das ist beabsichtigt. Solange eine Entscheidung aussteht, führen „Genehmigt"
und „Abgelehnt" ausschließlich über den Genehmigungsblock am Vorgang — sonst
entstünde eine Entscheidung ohne Begründung und ohne Protokoll.

**Change lässt sich nicht planen**
→ Entweder fehlt das Zeitfenster, die Genehmigung steht noch aus, oder das
Fenster liegt in einer Freeze-Periode. Die Meldung am Vorgang nennt den Grund.

**Katalogfelder verschwinden beim Speichern**
→ Felder ohne Bezeichnung werden verworfen. Die letzte Zeile im Baukasten ist
immer leer und dient dem Anlegen.

**Status oder Kategorien lassen sich nicht bearbeiten**
→ Seit 3.2 verlangt die Termverwaltung das Recht `riict_servicedesk_manage_settings`. Redakteure
haben es nicht. Rolle auf *Servicedesk-Manager* setzen oder die Stammdaten als
Administrator pflegen.

**Tickets tauchen im Blog auf**
→ „Tickets aus Blog, Feed, Suche und Archiven ausblenden" einschalten.

---

## 11. Update und Deinstallation

**Update ab Version 4.0:** ZIP über *Plugins → Installieren → Plugin hochladen*
einspielen und das Überschreiben bestätigen. Beim ersten Aufruf des Backends
laufen Migrationen automatisch. Danach einmal die Diagnose öffnen.

**Umstieg von Version 3.x auf 4.0 — bitte genau in dieser Reihenfolge.** Mit
Version 4.0 heißt der Plugin-Ordner `riict-servicedesk` statt `servicedesk`.
WordPress hält das für ein anderes Plugin, deshalb ist der Weg über *Plugin
hochladen* hier nicht der richtige:

1. **Datenbank sichern.** Nicht optional: Version 4.0 benennt den gesamten
   Datenbestand um und schreibt dabei in `wp_options`, `wp_postmeta`,
   `wp_comments`, `wp_posts`, `wp_term_taxonomy` und `wp_usermeta`. Zusätzlich
   `wp-content/uploads/sd-attachments/` sichern.
2. Die alte Version unter *Plugins* **deaktivieren**.
3. `riict-servicedesk-4.2.0.zip` hochladen und aktivieren. Beim Aktivieren
   läuft die Übernahme: Optionen, Metafelder, Kommentartypen, Taxonomien,
   Rollen, Rechte, geplante Aufgaben und das verschlüsselte Postfach-Kennwort
   wandern auf die neuen Namen. Das passiert einmal und dauert auch bei
   mehreren tausend Vorgängen nur Sekunden, weil es reine UPDATE-Anweisungen
   sind.
4. Prüfen: Vorgangsliste, eine Schnellbearbeitung, *Status & Kategorien*, eine
   Rolle unter *Benutzer*, und die Diagnose unter *Einstellungen*.
5. Erst dann den alten Ordner `wp-content/plugins/servicedesk/` **per FTP oder
   Dateimanager** entfernen.

> **Den Link *Löschen* in der Plugin-Liste bei der alten Version nicht
> verwenden.** Er führt deren Deinstallationsroutine aus. Die sucht noch nach
> den alten Namen, findet sie nach der Übernahme nicht mehr — würde sie aber
> vor der Übernahme laufen, wären Einstellungen und Rollen weg. Der Weg über
> FTP ist in jedem Fall der sichere.

Was der Umstieg **nicht** anfasst:

- **Die Vorgänge selbst.** Sie sind normale Beiträge und bleiben unberührt.
- **Die bereits hochgeladenen Anhänge.** Sie bleiben in
  `uploads/sd-attachments/` liegen und werden weiter ausgeliefert, weil
  WordPress den Pfad je Datei gespeichert hat. Neue Dateien landen in
  `uploads/riict-servicedesk-attachments/`. Beide Ordner sind per `.htaccess`
  gesperrt, der alte kann also bleiben.
- **Die Seiten mit Shortcodes.** Hier ist allerdings Handarbeit nötig: die
  Shortcodes heißen jetzt `[riict_servicedesk_ticket_form]` statt
  `[sd_ticket_form]` und müssen in jeder betroffenen Seite ersetzt werden. Die
  vollständige Liste steht unter *RIICT Servicedesk → Dokumentation →
  Shortcodes* und in `docs/KONFIGURATION.de.md`.
- **Ein Child-Theme mit eigenem CSS.** Die Klassen heißen jetzt
  `riict-servicedesk-*` statt `sd-*`.

Zwei Dinge verfallen:

- **Bereits versandte Gast-Links.** Ihre Signatur hängt an einem Namen, der
  sich geändert hat. Der Gast erhält mit der nächsten Benachrichtigung einen
  gültigen Link.
- **Lesezeichen auf Backend-Seiten**, weil der Menü-Slug jetzt
  `riict-servicedesk` heißt.

Eigener Code, der an den alten Hooks mit dem Präfix `sd_` hängt, läuft weiter:
jeder Hook wird zusätzlich unter seinem alten Namen ausgelöst und mit
`_deprecated_hook()` im Debug-Log vermerkt. Wer dagegen eine Klasse oder
Funktion des Plugins direkt aufruft, muss anpassen — dafür gibt es keine
Brücke. Die vollständige Namensgleichung steht in `docs/SHORTCODES.md`.

**Deinstallation:** Beim Löschen des Plugins werden nur die Einstellungen, die
Rollen und die geplanten Aufgaben entfernt. **Tickets, Verlauf und Anhänge
bleiben erhalten** — Tickets sind normale WordPress-Beiträge und lassen sich
danach ganz normal verwalten. Wer sie ebenfalls entfernen will, muss die
Beiträge manuell löschen.

Vor jedem Update: Datenbank und `wp-content/uploads/riict-servicedesk-attachments/` sichern.
