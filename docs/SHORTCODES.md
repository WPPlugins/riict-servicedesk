# RIICT Servicedesk — Shortcode-Referenz

Stand: Plugin-Version 4.2.9

Die vollständige deutsche Referenz mit allen Einstellungen und Shortcodes
steht in `KONFIGURATION.de.md`.

Diese Referenz steht auch im Backend unter *RIICT Servicedesk → Dokumentation →
Shortcodes* und in der Frontend-Verwaltung unter *Shortcodes*. Dort kannst du sie
jederzeit als Markdown exportieren — mit dem bei dir eingestellten
Anzeigenamen und dem aktuellen Stand der Status.

---

## Grundsätzliches

Das Plugin bringt keine eigenen Seitenvorlagen mit. Jeder Shortcode wird in
eine normale WordPress-Seite gesetzt und übernimmt das Aussehen des Themes.
Setze pro Seite genau einen Shortcode in den Inhalt — mehr braucht es nicht.

Alle Shortcodes prüfen die Berechtigung selbst. Wer nicht darf, bekommt einen
Hinweis statt der Oberfläche; ein Shortcode für eine abgeschaltete Vorgangsart
gibt gar nichts aus. Du kannst Seiten also gefahrlos verlinken — sinnvoll ist
es trotzdem nicht überall, siehe die Spalte „Menü" unten.

### Die Seiten

Seit Version 4.2 legt das Plugin seine Seiten selbst an — die Einrichtung unter
*RIICT Servicedesk → Einrichtung* erledigt das in Schritt 2, und in der
Dokumentation unter *Erste Schritte* steht jederzeit, welche fehlen, mit einer
Schaltfläche zum Nachlegen.

Jede angelegte Seite trägt das Metafeld `_riict_servicedesk_page` mit ihrem
Schlüssel. Daran erkennt das Plugin sie wieder, auch wenn Titel oder Adresse
sich ändern, und daran hängt die Kennzeichnung in der Seitenliste von
WordPress: hinter dem Titel steht der Name des Servicedesks samt Zielgruppe,
oberhalb der Liste gibt es einen Filter, der nur diese Seiten zeigt.

Eine Seite, die den passenden Shortcode schon enthält, wird erkannt und
übernommen — nicht überschrieben und nicht doppelt angelegt.

### Empfohlener Seitenaufbau

| Seite | Inhalt | Menü | Bemerkung |
|---|---|---|---|
| Störung melden | `[riict_servicedesk_ticket_form type="incident"]` | Öffentlich | Der schnellste Weg für Anwender mit einem Problem |
| Servicekatalog | `[riict_servicedesk_catalog]` | Öffentlich | Für alles, was angefordert statt gemeldet wird |
| Meine Vorgänge | `[riict_servicedesk_ticket_list show_filters="true"]` | Öffentlich | Jeder sieht nur, was ihn betrifft |
| Meine Genehmigungen | `[riict_servicedesk_approvals]` | Nur für Genehmiger | Leer, wenn nichts aussteht |
| Change erfassen | `[riict_servicedesk_change_form]` | Intern | Nur für das IT-Team |
| Change-Kalender | `[riict_servicedesk_change_calendar]` | Intern | Überschneidungen und Freeze-Perioden auf einen Blick |
| Servicedesk-Verwaltung | `[riict_servicedesk_admin]` | **Nicht verlinken** | URL den Kundenadministratoren direkt mitteilen |

Eine Detailseite mit `[riict_servicedesk_ticket_single]` brauchst du in der Regel **nicht**:
Ruft ein Berechtigter die normale URL eines Vorgangs auf, zeigt das Plugin die
vollständige Ansicht automatisch.

---

## `[riict_servicedesk_ticket_form]` — Vorgang erfassen

Formular zum Melden einer Störung, zum Stellen einer Anforderung oder zum
Erfassen eines Changes. Zeigt eine Auswahl der Vorgangsart, sofern mehr als
eine zur Verfügung steht.

**Für wen:** alle angemeldeten Benutzer; Gäste nur, wenn Gast-Tickets erlaubt sind
**Platzierung:** eigene Seite, im Hauptmenü verlinkt

| Attribut | Werte | Standard | Wirkung |
|---|---|---|---|
| `type` | `incident` \| `request` \| `change` | leer (Auswahl wird angezeigt) | Legt das Formular auf eine Vorgangsart fest und blendet die Auswahl aus |

```
[riict_servicedesk_ticket_form]
[riict_servicedesk_ticket_form type="incident"]
[riict_servicedesk_ticket_form type="change"]
```

* `[riict_servicedesk_ticket_form]` — Formular mit Auswahl der Vorgangsart
* `[riict_servicedesk_ticket_form type="incident"]` — nur Störungsmeldung, für die öffentliche Supportseite
* `[riict_servicedesk_ticket_form type="change"]` — nur Change-Erfassung, inklusive Risiko und Zeitfenster

**Zu beachten**

* Changes erscheinen in der Auswahl nur bei Benutzern mit dem Recht `riict_servicedesk_create_changes`.
* Bei Auswahl „Change" erscheinen Änderungsart, Risiko, Auswirkung, Zeitfenster
  sowie Umsetzungs- und Rollback-Plan direkt im Formular. Testplan und
  erwartete Ausfallzeit sind dort nicht enthalten — die trägst du später am
  Vorgang nach oder nutzt gleich `[riict_servicedesk_change_form]`.
* Für Service Requests ist der Servicekatalog der bessere Weg, weil er geführte
  Formulare mit eigenen Feldern bietet. Das freie Formular ist der Ausweg für
  Anforderungen ohne passenden Katalogeintrag.
* Gäste können ausschließlich Störungen melden und müssen eine E-Mail-Adresse
  angeben. Sie erhalten einen signierten Zugangslink.

---

## `[riict_servicedesk_ticket_list]` — Vorgangsliste

Tabelle der Vorgänge mit Referenz, Art, Titel, Status, Priorität, Datum und
Aktionen. Die Zeile ist klickbar, „Bearbeiten" springt direkt in die
Schnellbearbeitung.

**Für wen:** angemeldete Benutzer; Nicht-Agenten sehen nur eigene und ihnen zugewiesene Vorgänge
**Platzierung:** eigene Seite, meist „Meine Vorgänge"

| Attribut | Werte | Standard | Wirkung |
|---|---|---|---|
| `posts_per_page` | Zahl 1–100 | `10` | Einträge pro Seite |
| `type` | `incident` \| `request` \| `change` | leer (alle) | Kommagetrennt möglich. Gesetzt, entfällt der Typfilter |
| `status` | Status-Slugs, kommagetrennt | leer (alle) | Feste Statusauswahl, überschreibt den Filter des Besuchers |
| `priority` | Prioritäts-Slug | leer (alle) | Feste Prioritätsauswahl |
| `scope` | `auto` \| `own` \| `all` | `auto` | Sichtbarkeitsbereich, siehe unten |
| `show_filters` | `true` \| `false` | `false` | Blendet Filter für Art, Status und Priorität ein |
| `detail_page_id` | Seiten-ID | `0` | Verlinkt auf eine Seite mit `[riict_servicedesk_ticket_single]` statt auf den Permalink |

```
[riict_servicedesk_ticket_list show_filters="true"]
[riict_servicedesk_ticket_list status="neu,in-bearbeitung,warten"]
[riict_servicedesk_ticket_list type="change" show_filters="true"]
[riict_servicedesk_ticket_list scope="own" posts_per_page="25"]
```

* `[riict_servicedesk_ticket_list show_filters="true"]` — vollständige Liste mit Filtern
* `[riict_servicedesk_ticket_list status="neu,in-bearbeitung,warten"]` — nur offene Vorgänge
* `[riict_servicedesk_ticket_list type="change" show_filters="true"]` — Change-Übersicht
* `[riict_servicedesk_ticket_list scope="own" posts_per_page="25"]` — nur eigene Vorgänge, 25 pro Seite

**`scope` im Detail**

| Wert | Wirkung |
|---|---|
| `auto` | Agenten sehen alle Vorgänge, alle anderen nur eigene und zugewiesene |
| `own` | Nur eigene und zugewiesene — auch für Agenten, etwa für ein persönliches Dashboard |
| `all` | Alle Vorgänge, soweit die Einstellung „Sichtbarkeit für Nicht-Agenten" es zulässt |

**Zu beachten**

* „Bearbeiten" erscheint nur, wenn der Vorgang offen ist und der Benutzer ihn
  bearbeiten darf.
* Gesetzte Attribute haben Vorrang vor den Filtern des Besuchers. Eine Liste mit
  `status="..."` ist also fest.

---

## `[riict_servicedesk_ticket_single]` — Vorgangsdetail

Vollständige Ansicht eines Vorgangs: Beschreibung, Katalogfelder, Change-Daten,
Genehmigung, Statuswechsel, Schnellbearbeitung, Anhänge und Konversation.

**Für wen:** Melder, Bearbeiter, Agenten und Gäste mit Zugangslink
**Platzierung:** meist nicht nötig

| Attribut | Werte | Standard | Wirkung |
|---|---|---|---|
| `id` | Vorgangs-ID | aktueller Beitrag oder `?riict_servicedesk_ticket_id=` | Zeigt einen festen Vorgang an |

```
[riict_servicedesk_ticket_single]
[riict_servicedesk_ticket_single id="42"]
```

**Zu beachten**

* Ruft ein Berechtigter die normale URL eines Vorgangs auf, zeigt das Plugin
  diese Ansicht automatisch. Eine eigene Detailseite brauchst du nur, wenn die
  Liste nicht auf die Permalinks verlinken soll — dann `detail_page_id` in der
  Liste setzen.
* Unberechtigte werden zum Login geschickt oder erhalten 403, auch beim direkten
  Aufruf der URL.

---

## `[riict_servicedesk_catalog]` — Servicekatalog

Kachelübersicht der Katalogeinträge, nach Gruppen sortiert. Ein Klick öffnet das
geführte Formular des Eintrags mit seinen eigenen Feldern.

**Für wen:** angemeldete Benutzer mit dem Recht `riict_servicedesk_create_tickets`
**Platzierung:** eigene Seite, im Hauptmenü verlinkt

| Attribut | Werte | Standard | Wirkung |
|---|---|---|---|
| `columns` | `1` \| `2` \| `3` \| `4` | `3` | Spalten der Kachelübersicht |
| `group` | Gruppenname | leer (alle) | Zeigt nur eine Gruppe |

```
[riict_servicedesk_catalog]
[riict_servicedesk_catalog columns="2"]
[riict_servicedesk_catalog group="Arbeitsplatz"]
```

**Zu beachten**

* Erscheint nur, wenn Service Requests in den Einstellungen aktiviert sind.
* Einträge pflegst du unter *Servicekatalog* in der Frontend-Verwaltung. Jeder
  Eintrag bestimmt Kategorie, Priorität, Genehmiger und seine eigenen Felder.
* Mit `group` lassen sich Einstiegsseiten je Themenbereich bauen, etwa eine
  Seite „Arbeitsplatz" und eine „Zugänge".

---

## `[riict_servicedesk_change_form]` — Change erfassen

Ausführliches Change-Formular mit Änderungsart, Risiko, Auswirkung, Zeitfenster,
betroffenen Systemen sowie Umsetzungs-, Test- und Rollback-Plan.

**Für wen:** Benutzer mit dem Recht `riict_servicedesk_create_changes` (Agent und höher)
**Platzierung:** interne Seite, nicht im öffentlichen Menü

Keine Attribute.

```
[riict_servicedesk_change_form]
```

**Zu beachten**

* Erscheint nur, wenn Change Management aktiviert ist.
* Der Vorgang startet im Status „Entwurf" und durchläuft danach Bewertung und
  Genehmigung.
* Kürzer geht es mit `[riict_servicedesk_ticket_form type="change"]`; dort fehlen Testplan und
  erwartete Ausfallzeit.
* Trage bei den betroffenen Systemen einheitliche Namen ein — die Erkennung von
  Überschneidungen vergleicht diese Zeichenketten.

---

## `[riict_servicedesk_change_calendar]` — Change-Kalender

Monatsraster der geplanten Zeitfenster, eingefärbt nach Bewertung, mit
schraffierten Freeze-Tagen. Darunter eine Liste aller Changes des Monats.

**Für wen:** angemeldete Benutzer
**Platzierung:** interne Seite

| Attribut | Werte | Standard | Wirkung |
|---|---|---|---|
| `month` | `JJJJ-MM` | laufender Monat | Startmonat; Blättern geht immer |

```
[riict_servicedesk_change_calendar]
[riict_servicedesk_change_calendar month="2026-12"]
```

**Zu beachten**

* Erscheint nur, wenn Change Management aktiviert ist.
* Dieselbe Ansicht gibt es im Backend unter *Change-Kalender*.
* Angezeigt werden nur Changes mit vollständigem Zeitfenster.

---

## `[riict_servicedesk_approvals]` — Meine Genehmigungen

Liste der Vorgänge, die auf eine Entscheidung des angemeldeten Benutzers warten.
„Prüfen" führt zum Vorgang mit dem Genehmigungsblock.

**Für wen:** hinterlegte Genehmiger; Manager sehen alle offenen Genehmigungen
**Platzierung:** interne Seite

Keine Attribute.

```
[riict_servicedesk_approvals]
```

**Zu beachten**

* Genehmigt und abgelehnt wird am Vorgang selbst, nicht in dieser Liste. Eine
  Ablehnung verlangt eine Begründung.
* Dieselbe Liste gibt es im Backend unter *Genehmigungen*.
* Die Seite kann dauerhaft verlinkt bleiben — sie ist leer, wenn nichts aussteht.

---

## `[riict_servicedesk_admin]` — Verwaltung im Frontend

Vollständige Konfiguration ohne Zugriff auf wp-admin: alle Einstellungen, Status
und Kategorien, Servicekatalog, Genehmiger, Freeze-Perioden, Benutzerrollen,
diese Shortcode-Referenz und eine Diagnose.

**Für wen:** Benutzer mit dem Recht `riict_servicedesk_manage_settings` (Rolle Servicedesk-Manager)
**Platzierung:** interne Seite, ausdrücklich **nicht** im Menü verlinken

Keine Attribute.

```
[riict_servicedesk_admin]
```

**Zu beachten**

* Backend und Frontend schreiben in dieselben Einstellungen — sie können nicht
  auseinanderlaufen.
* Die Seite prüft die Berechtigung selbst; ein Link darauf verwirrt Kunden aber
  nur. Gib die URL den Kundenadministratoren direkt.

---

## Schnittstelle für Überwachungssysteme

Gedacht für Zabbix, Checkmk, Nagios und Verwandte: Das Überwachungssystem
eröffnet selbst eine Störung, hängt Folgemeldungen an denselben Vorgang und
löst ihn bei Entwarnung wieder.

Einschalten unter *RIICT Servicedesk → Einstellungen → Schnittstelle für
Überwachungssysteme*. Dort entsteht auch der Schlüssel; sein Klartext ist genau
einmal zu sehen, gespeichert wird nur der Hash. Ein Schlüssel je angebundenem
System, dann lässt sich einer zurückziehen, ohne die anderen stillzulegen.

Angemeldet wird mit der Kopfzeile `X-RIICT-Key`.

| Methode | Pfad | Zweck |
|---|---|---|
| `GET` | `/wp-json/riict-servicedesk/v1/ping` | Schlüssel prüfen |
| `POST` | `/wp-json/riict-servicedesk/v1/incidents` | Störung anlegen |
| `GET` | `/wp-json/riict-servicedesk/v1/incidents` | offene Störungen auflisten |
| `POST` | `/wp-json/riict-servicedesk/v1/incidents/reply` | Nachtrag anhängen |
| `POST` | `/wp-json/riict-servicedesk/v1/incidents/resolve` | Entwarnung |

### Felder beim Anlegen

| Feld | Pflicht | Bedeutung |
|---|---|---|
| `title` | ja | Betreff des Vorgangs |
| `description` | nein | Meldungstext |
| `external_id` | nein | **Der wichtigste.** Siehe unten. |
| `host` | nein | Betroffenes System; wird dem Text vorangestellt |
| `priority` | nein | Prioritäts-Slug; sonst der Standard |
| `category` | nein | Kategorie-Slug; sonst der in den Einstellungen hinterlegte |
| `reporter` | nein | Mailadresse; passt sie zu einem Konto, wird dieses zum Melder |

### external_id — der Kniff, ohne den die Anbindung in Arbeit umkippt

`external_id` ist die Ereigniskennung des Überwachungssystems. Kommt zu einer
bereits offenen Störung dieselbe Kennung erneut, entsteht **kein zweiter
Vorgang**, sondern eine interne Notiz am ersten. Ein Dienst, der im Minutentakt
flattert, erzeugt damit einen Vorgang und nicht vierhundert.

Geschlossene, archivierte und gelöste Vorgänge zählen dabei nicht mit: Tritt
dieselbe Störung Wochen später erneut auf, ist das ein neuer Vorgang.

`reply` und `resolve` finden den Vorgang wahlweise über `id` oder über
`external_id` — das Überwachungssystem muss sich die Vorgangsnummer also nicht
merken.

### Beispiel

```bash
curl -X POST https://kunde.ch/wp-json/riict-servicedesk/v1/incidents \
  -H "X-RIICT-Key: DEIN_SCHLUESSEL" \
  -H "Content-Type: application/json" \
  -d '{
        "title": "Fileserver antwortet nicht",
        "description": "ICMP-Prüfung seit 3 Minuten ohne Antwort.",
        "external_id": "zbx-event-88431",
        "host": "fs01.kunde.local",
        "priority": "kritisch"
      }'
```

Antwort beim ersten Mal `201` mit `"created": true`, bei jeder Wiederholung
`200` mit `"created": false` und derselben `id`.

### Zabbix einrichten

In Zabbix unter *Alerts → Scripts* (bzw. *Administration → Media types* für
einen Webhook) genügt ein Skript vom Typ *Webhook* mit diesen Parametern:

| Parameter | Wert |
|---|---|
| `url` | `https://kunde.ch/wp-json/riict-servicedesk/v1/incidents` |
| `key` | der erzeugte Schlüssel |
| `title` | `{EVENT.NAME}` |
| `description` | `{EVENT.OPDATA}` |
| `external_id` | `{EVENT.ID}` |
| `host` | `{HOST.NAME}` |
| `priority` | `{EVENT.SEVERITY}` — sofern die Namen zu euren Prioritäts-Slugs passen |

Und als Skriptkörper:

```javascript
var p = JSON.parse(value),
    recovery = p.event_value === '0',
    url = p.url + (recovery ? '/resolve' : ''),
    req = new HttpRequest();

req.addHeader('Content-Type: application/json');
req.addHeader('X-RIICT-Key: ' + p.key);

var body = recovery
    ? { external_id: p.external_id, message: p.description }
    : { title: p.title, description: p.description, external_id: p.external_id,
        host: p.host, priority: p.priority };

var answer = req.post(url, JSON.stringify(body));

if (req.getStatus() >= 300) {
    throw 'Servicedesk antwortete mit ' + req.getStatus() + ': ' + answer;
}

return answer;
```

`{EVENT.VALUE}` als Parameter `event_value` mitgeben: `1` ist das Problem,
`0` die Entwarnung. Damit deckt ein einziger Webhook beide Richtungen ab.

Vor dem ersten Einsatz lohnt ein Griff zu `/ping`:

```bash
curl -H "X-RIICT-Key: DEIN_SCHLUESSEL" \
     https://kunde.ch/wp-json/riict-servicedesk/v1/ping
```

### Was die Schnittstelle absichtlich nicht kann

Sie legt ausschließlich **Störungen** an, keine Requests und keine Changes. Sie
ändert keine Einstellungen, liest keine Benutzerdaten und gibt keine internen
Notizen heraus. Ein entwendeter Schlüssel kann also Vorgänge erzeugen und
schließen — mehr nicht. Die Drosselung liegt bei 120 Anfragen je Stunde.

---

## Fälligkeiten

Unter *Einstellungen → Fälligkeiten* steht je Priorität ein Lösungsziel in
Stunden. Aus ihm und dem Eingangszeitpunkt entsteht beim Anlegen automatisch
das Fälligkeitsdatum; wechselt später die Priorität, wird es nachgezogen. Ein
von Hand eingetragenes Datum bleibt davon unberührt. `0` bedeutet kein Ziel —
der Vorgang gilt dann nie als überfällig.

Das ist bewusst **reine Kalenderzeit**: keine Geschäftszeiten, keine Feiertage,
keine angehaltene Uhr, während auf den Kunden gewartet wird. Wer das braucht,
hängt sich an den Filter `riict_servicedesk_sla_due` und rechnet selbst.

Überfällige Vorgänge sind in der Liste farbig gekennzeichnet. Ist die tägliche
Mail eingeschaltet, bekommt jeder Bearbeiter einmal pro Tag **eine** Nachricht
mit seinen überfälligen Vorgängen — nicht eine je Vorgang.

---

## Auswertung

*RIICT Servicedesk → Auswertung*, und derselbe Inhalt als Reiter in der
Verwaltung im Frontend. Wählbar sind 30 Tage, 90 Tage, 12 Monate und der
gesamte Zeitraum.

Gezeigt werden: Eingang, Lösungen und der daraus folgende Rückstand; die
aktuelle Zahl offener und überfälliger Vorgänge; die Verteilung nach
Vorgangsart, Status, Kategorie und Priorität; sowie Median und Mittelwert der
Zeit bis zur Lösung.

Der Median steht bewusst vor dem Mittelwert: Ein einzelner Vorgang, der
monatelang liegen blieb, zieht den Mittelwert weit vom Alltag weg.

Darunter liegt der CSV-Export — eine Zeile je Vorgang, mit Semikolon getrennt
und mit Byte Order Mark, damit Excel die Umlaute richtig liest.

---

## Probleme

Mehrere Störungen mit derselben Ursache lassen sich unter einem Problem
bündeln. Einschalten unter *Einstellungen → Vorgangsarten → Problemverwaltung
aktivieren*; anlegen kann ein Problem nur, wer Agent ist.

Am Problem stehen Ursache, Workaround und der behebende Change. Am Incident
wählt der Bearbeiter unter *Gehört zu* das passende Problem. Ein Problem lässt
sich nicht an ein anderes Problem hängen — eine Kette, die niemand mehr
überblickt, wäre schlimmer als gar keine Verknüpfung.

Der **Workaround ist für die Melder sichtbar**, sobald das Problem im Status
*Bekannter Fehler* steht. Vorher sieht ihn nur das Team. Das ist der Grund für
diesen Status: Die Ursache ist bekannt, es gibt eine Umgehung, die endgültige
Behebung steht aus.

Am Problem liegt die Schaltfläche *Verknüpfte Vorgänge lösen*. Sie verlangt
einen Text, der jedem Melder als Antwort zugeht — ein stillschweigend
geschlossener Vorgang ist nur ärgerlich —, und setzt dann alle verknüpften
Vorgänge auf Gelöst beziehungsweise Erledigt. Vorgänge, deren Workflow den
Schritt nicht zulässt, werden übersprungen und bleiben stehen.

Wird ein Problem gelöst, während noch Vorgänge daran offen sind, vermerkt das
der Verlauf des Problems.

---

## Status-Slugs je Vorgangsart

Diese Slugs trägst du im Attribut `status` ein. Welche Übergänge zwischen ihnen
erlaubt sind, bestimmt der Workflow der jeweiligen Vorgangsart.

### Störung (`incident`, Referenz `INC-42`)

| Status | Slug |
|---|---|
| Neu | `neu` |
| In Bearbeitung | `in-bearbeitung` |
| Warten | `warten` |
| Gelöst | `geloest` |
| Geschlossen | `geschlossen` |
| Archiviert | `archiviert` |

Ablauf: Neu → In Bearbeitung / Warten → Gelöst → Geschlossen → Archiviert

### Service Request (`request`, Referenz `REQ-43`)

| Status | Slug |
|---|---|
| Neu | `neu` |
| Genehmigung ausstehend | `genehmigung` |
| Genehmigt | `genehmigt` |
| Abgelehnt | `abgelehnt` |
| In Umsetzung | `in-umsetzung` |
| Warten | `warten` |
| Erledigt | `erledigt` |
| Geschlossen | `geschlossen` |
| Archiviert | `archiviert` |

Ablauf: Neu → Genehmigung → Genehmigt → In Umsetzung → Erledigt → Geschlossen

### Change (`change`, Referenz `CHG-44`)

| Status | Slug |
|---|---|
| Entwurf | `entwurf` |
| Bewertung | `bewertung` |
| Genehmigung ausstehend | `genehmigung` |
| Genehmigt | `genehmigt` |
| Abgelehnt | `abgelehnt` |
| Geplant | `geplant` |
| In Umsetzung | `in-umsetzung` |
| Zurückgerollt | `zurueckgerollt` |
| Review | `review` |
| Abgeschlossen | `abgeschlossen` |
| Archiviert | `archiviert` |

Ablauf: Entwurf → Bewertung → Genehmigung → Genehmigt → Geplant → In Umsetzung
→ Review → Abgeschlossen → Archiviert

Standard-Changes überspringen die Genehmigung und gehen von der Bewertung direkt
auf Geplant. Aus der Umsetzung führt zusätzlich ein Weg nach Zurückgerollt.

---

## Rechte im Überblick

| Recht | Kunde | Agent | Manager |
|---|---|---|---|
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

Genehmigen darf außerdem jeder, der für eine Kategorie oder einen
Katalogeintrag als Genehmiger hinterlegt ist — dafür braucht es keine besondere
Rolle. Das Recht `riict_servicedesk_approve` des Managers ist die Vertretung.

Administratoren erhalten alle Rechte, Redakteure die Agentenrechte.

---

## Filter für Entwickler

| Filter | Zweck |
|---|---|
| `riict_servicedesk_brand_name` | Anzeigename des Plugins |
| `riict_servicedesk_record_types` | Vorgangsarten, ihre Status und Workflows |
| `riict_servicedesk_status_transitions` | Erlaubte Statusübergänge, je Vorgangsart |
| `riict_servicedesk_next_statuses` | Folgestatus eines konkreten Vorgangs einschränken |
| `riict_servicedesk_pre_change_status` | Statuswechsel blockieren (`WP_Error` bricht ab) |
| `riict_servicedesk_creatable_record_types` | Auswählbare Arten im Erfassungsformular |
| `riict_servicedesk_approval_required` | Genehmigungspflicht überschreiben |
| `riict_servicedesk_resolve_approver` | Zuständigen Genehmiger bestimmen |
| `riict_servicedesk_find_user_by_email` | Absender einer Mail einem Konto zuordnen |
| `riict_servicedesk_mail_is_automated` | Eigene Erkennung von Autorespondern |
| `riict_servicedesk_show_single_title` | Ob die Einzelansicht den Titel des Vorgangs selbst ausgibt – auf der Beitragsseite nein, weil ihn das Theme schon zeigt |
| `riict_servicedesk_suppress_post_comments` | Ob die WordPress-Kommentare auf Vorgängen unterdrückt werden |
| `riict_servicedesk_pages` | Die Seiten, die das Plugin anlegen und erkennen kann |
| `riict_servicedesk_doc_tabs` | Die Laschen der Dokumentation im Backend |
| `riict_servicedesk_sla_targets` | Lösungsziele in Stunden je Priorität |
| `riict_servicedesk_sla_due` | Berechnete Fälligkeit – hier hängt sich an, wer Geschäftszeiten oder eine angehaltene Uhr braucht |
| `riict_servicedesk_quote_patterns` | Trenner, an denen zitierter Verlauf aus Antwortmails abgeschnitten wird – für weitere Sprachen |
| `riict_servicedesk_settings_schema` | Einstellungsfelder ergänzen |
| `riict_servicedesk_shortcode_docs` | Diese Referenz erweitern |
| `riict_servicedesk_diagnostics` | Eigene Prüfungen in der Diagnose |
| `riict_servicedesk_allowed_attachment_extensions` | Erlaubte Dateiendungen |
| `riict_servicedesk_locked_statuses` | Status, die einen Vorgang sperren |
| `riict_servicedesk_auto_archive_batch_size` | Vorgänge je Lauf der Auto-Archivierung |
| `riict_servicedesk_customer_redirect_url` | Ziel, wenn ein Kunde aus wp-admin ausgesperrt wird |
| `riict_servicedesk_notification_mail` | Betreff, Text und Empfänger einer Benachrichtigung |
| `riict_servicedesk_enqueue_frontend_assets` | CSS und JS auf einer eigenen Seite erzwingen |

## Aktionen für Entwickler

| Aktion | Zeitpunkt |
|---|---|
| `riict_servicedesk_ticket_created` | Vorgang angelegt |
| `riict_servicedesk_ticket_reply` | Antwort oder interne Notiz gespeichert |
| `riict_servicedesk_ticket_assigned` | Vorgang einem Bearbeiter zugewiesen |
| `riict_servicedesk_status_changed` | Status gewechselt |
| `riict_servicedesk_approval_requested` | Genehmigung angefordert |
| `riict_servicedesk_approval_decided` | Genehmigt oder abgelehnt |
| `riict_servicedesk_attachment_added` | Anhang übernommen |
| `riict_servicedesk_user_role_assigned` | Rolle automatisch zugewiesen |
| `riict_servicedesk_settings_saved` | Einstellungen gespeichert |

---

## Umbenennung in Version 4.0

Bis Version 3.3 trug alles das Präfix `sd_`. Das ist für eine Veröffentlichung
auf wordpress.org zu kurz und zu wenig eindeutig. Mit Version 4.0 heißt es
durchgehend `riict_servicedesk_` beziehungsweise `riict-servicedesk-`:

```
sd_<name>   ->  riict_servicedesk_<name>
sd-<name>   ->  riict-servicedesk-<name>
_sd_<name>  ->  _riict_servicedesk_<name>
SD_<Klasse> ->  RIICT_Servicedesk_<Klasse>
```

Das gilt für Klassen, Funktionen, Konstanten, Hooks, Optionsnamen, Metafelder,
Rechte, Rollen, Shortcodes, Formularfelder, CSS-Klassen, `data`-Attribute,
Nonces, AJAX-Aktionen, Taxonomien, geplante Aufgaben und den Menü-Slug im
Backend.

| Art | vorher | jetzt |
|---|---|---|
| Klasse | `SD_Workflow` | `RIICT_Servicedesk_Workflow` |
| Funktion | `sd_is_agent()` | `riict_servicedesk_is_agent()` |
| Konstante | `SD_VERSION` | `RIICT_SERVICEDESK_VERSION` |
| Filter | `sd_status_transitions` | `riict_servicedesk_status_transitions` |
| Aktion | `sd_ticket_created` | `riict_servicedesk_ticket_created` |
| Option | `sd_mail_host` | `riict_servicedesk_mail_host` |
| Metafeld | `_sd_source` | `_riict_servicedesk_source` |
| Recht | `sd_create_tickets` | `riict_servicedesk_create_tickets` |
| Rolle | `sd_agent` | `riict_servicedesk_agent` |
| Shortcode | `[sd_ticket_form]` | `[riict_servicedesk_ticket_form]` |
| Formularfeld | `ticket_title` | `riict_servicedesk_title` |
| CSS-Klasse | `sd-table` | `riict-servicedesk-table` |
| data-Attribut | `data-sd-max-size` | `data-riict-servicedesk-max-size` |
| Taxonomie | `ticket_status` | `riict_servicedesk_status` |
| Cron-Hook | `sd_auto_archive_cron` | `riict_servicedesk_auto_archive_cron` |
| Cron-Intervall | `sd_15min` | `riict_servicedesk_15min` |
| Menü-Slug | `servicedesk` | `riict-servicedesk` |

### Drei Ausnahmen, und warum

| Bleibt kurz | Wert | Grund |
|---|---|---|
| Kommentartypen | `riict_sd_history`, `riict_sd_reply`, `riict_sd_note` | Die Spalte `comment_type` in `wp_comments` ist `varchar(20)`. `riict_servicedesk_history` hätte 25 Zeichen und würde von MySQL stillschweigend abgeschnitten. |
| Post-Type des Katalogs | `riict_sd_catalog` | Die Spalte `post_type` in `wp_posts` ist `varchar(20)`. |
| PHP-Variablen in den Templates | `$sd_field`, `$sd_row`, … | Lokale Variablen können plugin-übergreifend nicht kollidieren. Das Präfix steht dort nur, weil die Templates aus einer Methode heraus eingebunden werden. |

Mit umbenannt wurden auch die beiden Namen, aus denen `wp_salt()` seine
Schlüssel ableitet: `sd_guest` für die Signatur der Gast-Links und `sd_crypt`
für das Postfach-Kennwort. Beide gehen in einen Hash ein, ein anderer Name
ergibt also einen anderen Schlüssel. Das hat zwei Folgen, siehe unten: das
Kennwort wird bei der Übernahme neu verschlüsselt, bereits versandte Gast-Links
verfallen.

### Bestehende Hooks laufen weiter

Zu jedem neuen Hook wird zusätzlich der alte Name ausgelöst — Filter über
`apply_filters_deprecated()`, Aktionen über `do_action_deprecated()`. Hängt noch
etwas am alten Namen, schreibt WordPress bei aktiviertem `WP_DEBUG` einen
Hinweis ins Fehlerprotokoll. Der alte Name wird nur ausgelöst, wenn überhaupt
jemand daran hängt; ohne Altlasten entsteht kein Aufwand. Die Brücke steckt in
`includes/class-compat.php` und ist dafür gedacht, irgendwann zu entfallen.

Für Klassen, Funktionen und Konstanten gibt es **keine** Brücke. Code, der eine
Klasse oder Funktion des Plugins direkt aufruft, muss angepasst werden.

### Der Datenbestand wird übernommen

`includes/class-migrate.php` zieht eine Installation aus Version 3.x beim
Umstieg automatisch um — einmalig, bei der Aktivierung und zur Sicherheit auch
beim ersten Aufruf des Backends. Umgestellt werden:

- die 51 Optionen, samt der Werte, die selbst Namen enthalten
  (`mail_interval`, `agent_capability`),
- alle Metafelder, einschließlich der Katalogfelder `_sd_f_<schlüssel>`,
- die drei Kommentartypen,
- der Post-Type des Servicekatalogs,
- die vier Taxonomien, inklusive Verwerfen der `_children`-Zwischenspeicher,
- die drei Rollen samt der Benutzer, die sie tragen, die Rechte in allen
  übrigen Rollen und direkt an Benutzer vergebene Rechte,
- das verschlüsselte Postfach-Kennwort, das mit dem alten Schlüssel gelesen und
  mit dem neuen wieder abgelegt wird,
- die geplanten Aufgaben.

**Nicht** angefasst werden die Anhänge, die vor dem Umstieg hochgeladen wurden.
Sie bleiben in `wp-content/uploads/sd-attachments/` liegen und werden weiter
ausgeliefert, weil WordPress den Pfad je Datei gespeichert hat; neue Dateien
landen in `riict-servicedesk-attachments/`. Beide Ordner sind per `.htaccess`
gesperrt, der alte kann also bleiben, wo er ist.

Was sich dabei nicht retten lässt: **bereits versandte Gast-Links**. Ihre
Signatur hängt am alten Namen des Schlüssels und lässt sich nicht nachträglich
in den verschickten Mails ersetzen. Ein Gast, der einen alten Link öffnet,
landet auf der Anmeldung; mit der nächsten Benachrichtigung zu seinem Vorgang
erhält er einen gültigen Link. Wer das vermeiden will, ändert in
`includes/class-security.php` den Namen in `wp_salt()` zurück auf `sd_guest` —
die Signatur ist plugin-intern und kollidiert mit nichts.

---

## `[riict_servicedesk_docs]` — Anleitungen auf Seiten

Zeigt eines der mitgelieferten Handbücher direkt aus dem Plugin-Ordner an. Die
Seite enthält nur den Shortcode, nicht den Text; ein Plugin-Update aktualisiert
die Anzeige automatisch.

| Attribut | Werte | Standard |
|---|---|---|
| `doc` | `quickstart`, `anwender`, `beschreibung`, `bedienung`, `konfiguration`, `installation`, `shortcodes`, `uebersetzung`, `wordpress`, `all` | `quickstart` |
| `access` | `all`, `login`, `agent`, `manage` | `all` |
| `class` | CSS-Klasse(n) | leer |

Beispiele:

```
[riict_servicedesk_docs doc="quickstart"]
[riict_servicedesk_docs doc="anwender"]
[riict_servicedesk_docs doc="beschreibung"]
[riict_servicedesk_docs doc="konfiguration" access="manage"]
```

Kurzformen: `[riict_servicedesk_quickstart]`, `[riict_servicedesk_anwender]`,
`[riict_servicedesk_schnellstart]`, `[riict_servicedesk_beschreibung]`,
`[riict_servicedesk_bedienung]`, `[riict_servicedesk_konfiguration]`,
`[riict_servicedesk_installation]`, `[riict_servicedesk_shortcodes_doc]`,
`[riict_servicedesk_uebersetzung]` und
`[riict_servicedesk_wordpress_beschreibung]`.

`quickstart` richtet sich an Administratoren, `anwender` an Mitarbeitende ohne
Adminrechte.

Die vollständige Beschreibung inklusive eigener Dokumente über den Filter
`riict_servicedesk_doc_files` steht in `KONFIGURATION.de.md`, Abschnitt 13.9.
