## In einem Satz

RIICT Servicedesk macht aus einer normalen WordPress-Website ein vollständiges
Service Desk: Mitarbeitende melden Störungen und bestellen Leistungen, das IT-
Team arbeitet sie mit Workflow, Genehmigungen und Fälligkeiten ab – ohne eigene
Datenbanktabellen und ohne dass Kunden wp-admin sehen.

---

## Für wen ist das Plugin?

| Zielgruppe | Was sie bekommt |
|---|---|
| **Mitarbeitende / Kunden** | Eine einfache Seite zum Melden, eine Übersicht über die eigenen Vorgänge und Antworten per E-Mail |
| **IT-Support / Agenten** | Alle Vorgänge an einem Ort, Zuweisung, interne Notizen, Schnellbearbeitung und Change-Kalender |
| **IT-Leitung / Manager** | Genehmigungen, Servicekatalog, Rollen, Auswertung und die komplette Verwaltung auch im Frontend |
| **WordPress-Betreiber** | Ein Plugin, das auf normalen Beiträgen aufbaut und den Look des bestehenden Themes übernimmt |

---

## Was das Plugin kann

### Drei Vorgangsarten, ein System

* **Störung** – etwas ist kaputt und muss schnell wieder laufen.
* **Service Request** – etwas wird angefordert, meist über den Servicekatalog.
* **Change** – eine geplante Änderung mit Risiko, Zeitfenster, Test- und Rollback-Plan.

Jede Art hat ihren eigenen Status und Workflow. Die Übergänge werden
serverseitig erzwungen: Oberfläche und Schnittstelle können einen unzulässigen
Schritt nicht „durchschmuggeln".

Optional bündelt die **Problemverwaltung** mehrere Störungen unter einer bekannten
Ursache – mit Workaround für die Melder und dem Change, der das Problem löst.

### Servicekatalog statt Freitext

Der Katalog führt zu geführten Formularen. Jeder Eintrag bestimmt selbst, welche
Felder abgefragt werden: Text, Zahl, Auswahl, Ja/Nein, Datum, Datei und weitere.
Kategorie, Priorität und Genehmiger können am Eintrag hängen. So entsteht ein
bestellbarer Leistungskatalog statt eines leeren Formulars.

### Genehmigungen mit Protokoll

Genehmiger kommen aus dem Katalogeintrag, der Kategorie oder einer
Standardeinstellung. Eine Ablehnung verlangt eine Begründung; jede Entscheidung
landet im Verlauf. Manager können als Vertretung entscheiden. Die Liste *Meine
Genehmigungen* zeigt nur, was wirklich offen ist.

### Change Management mit Kalender

Risikomatrix, betroffene Systeme, geplantes Zeitfenster, Umsetzungs-, Test- und
Rollback-Plan gehören zum Change dazu. Der Monatskalender zeigt freigegebene
Fenster, markiert Freeze-Perioden und weist auf Überschneidungen derselben
Systeme hin.

### Konversation, Anhänge und Verlauf

Antworten sind für den Melder sichtbar und gehen per E-Mail raus. Interne Notizen
bleiben im Team. Anhänge liegen in einem geschützten Verzeichnis und werden nur
nach Berechtigungsprüfung ausgeliefert. Jede Statusänderung, Zuweisung und
Entscheidung wird mit Person und Zeit protokolliert.

### Fälligkeiten und Auswertung

Je Priorität gibt es ein Lösungsziel in Stunden. Daraus entsteht automatisch das
Fälligkeitsdatum; überfällige Vorgänge werden markiert und optional als
Sammelmail pro Bearbeiter gemeldet.

Die Auswertung ist ein Dashboard: Kennzahlen mit Vergleich zum vorherigen
Zeitraum, Eingang gegen gelöst, Rückstand nach Fälligkeit, Verteilungen nach Art,
Status, Kategorie und Priorität sowie Median und Mittelwert der Lösungsdauer.
Der CSV-Export ist Excel-freundlich.

### E-Mail und Schnittstelle

Ein eigenes Postfach wird per IMAP abgeholt. Neue Mails werden zu Vorgängen,
Antworten auf Benachrichtigungen landen über die Referenz im Betreff wieder am
richtigen Ticket. Für Zabbix, Checkmk und ähnliche Systeme gibt es eine
REST-Schnittstelle mit API-Schlüsseln; wiederholte Ereignisse mit derselben
`external_id` erzeugen keinen zweiten Vorgang.

### Rechte und Schutz

Eigene Rollen für Kunde, Agent und Manager – statt „alle sind Redakteure".
Melder sehen nur eigene und ihnen zugewiesene Vorgänge. Tickets bleiben aus
Blog, Feed, Suche, Archiven, REST-API, Sitemap und oEmbed draußen. Honeypot,
Drosselung und signierte Gastlinks ergänzen den Schutz.

### Verwaltung ohne wp-admin

Eine Seite mit `[riict_servicedesk_admin]` bündelt alle Einstellungen, Status,
Kategorien, Katalogeinträge, Genehmiger, Freeze-Perioden, Rollen, Auswertung und
Diagnose. Backend und Frontend schreiben in dieselben Optionen – es gibt keinen
auseinanderlaufenden Stand.

---

## Wie es technisch arbeitet

Vorgänge sind **normale WordPress-Beiträge** mit einer Status-Taxonomie. Es gibt
weder eine eigene Tabelle noch einen eigenen Post-Type. Das hat zwei Folgen:

1. Alle Daten bleiben auch nach einer Deinstallation als gewöhnliche Beiträge
   erhalten.
2. Das bestehende Theme, Backups, Suchersetzungen und Exporte funktionieren
   ohne Sonderwege weiter.

Die Ansichten nutzen auf Servicedesk-Seiten die verfügbare Breite bis 1824px und
passen sich kleineren Bildschirmen an. Andere Seiten der Website bleiben
unverändert.

---

## Nutzen auf einen Blick

* Einheitlicher Eingang für Störungen, Wünsche und Changes
* Nachvollziehbare Workflows statt Status-Wildwuchs
* Weniger Rückfragen durch geführte Katalogformulare
* Rechtssichere Trennung zwischen Melder, Agent und Management
* Antworten per E-Mail ohne manuelles Zuordnen
* Management-Zahlen ohne Excel-Auswertung von Hand
* Kein zusätzliches Datenbankschema, kein Lock-in
* Dark Mode für alle Ansichten, mit Systemvorwahl und Umschalter
* Deutsche und englische Oberfläche, weitere Sprachen ohne Codeänderung

---

## Voraussetzungen

| Anforderung | Mindestens |
|---|---|
| WordPress | 6.0 |
| PHP | 7.4 (empfohlen 8.1+) |
| PHP-Erweiterung `imap` | nur für den Mail-Eingang |
| PHP-Erweiterungen `openssl`, `mbstring` | für verschlüsselte Zugangsdaten und Umlaute |

Ohne `imap` funktioniert alles andere; der Mail-Eingang wird ausgeblendet und in
der Diagnose gemeldet.

---

## Kurztexte zum Kopieren

**Deutsch, kurz (für Produktseiten oder Angebote):**

> Servicedesk für WordPress: Störungen, Service Requests und Changes mit
> Workflow, Genehmigungen, Servicekatalog, Change-Kalender, Mail-Eingang und
> Auswertung. Läuft auf normalen Beiträgen – ohne eigene Datenbanktabellen.

**English, short (for WordPress.org or a listing):**

> A complete service desk for WordPress. Incidents, service requests and
> changes with enforced workflows, approvals, a service catalogue, change
> calendar, inbound mail, due dates and a reporting dashboard. Records stay
> regular posts – no custom tables, no lock-in.

**Deutsch, ausführlich:** Der Abschnitt *Was das Plugin kann* oben kann direkt
als Produktbeschreibung übernommen werden. Die vollständige, englische
Fassung für WordPress.org liegt in `readme.txt`.

---

## Anzeige auf einer Seite

Auch diese Beschreibung lässt sich als Shortcode einbinden:

```
[riict_servicedesk_docs doc="beschreibung"]
[riict_servicedesk_beschreibung]
```

Der Text wird aus dieser Datei gelesen. Nach einem Plugin-Update ist er
automatisch aktuell. Für Anwender gibt es zusätzlich
`docs/QUICKSTART-ANWENDER.de.md` beziehungsweise
`[riict_servicedesk_docs doc="anwender"]`.

---

Stand: Plugin-Version 4.2.9
