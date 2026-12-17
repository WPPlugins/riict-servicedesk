# RIICT Servicedesk — Bedienungsanleitung

Stand: Plugin-Version 4.2.9

Diese Anleitung beschreibt das Tagesgeschäft: melden, bearbeiten, genehmigen,
antworten, auswerten. Die Einrichtung steht in `INSTALLATION.de.md`, alle
Schalter und Shortcodes in `KONFIGURATION.de.md`.

---

## 1. Für wen ist was da?

| Oberfläche | Zweck | Zugang |
|---|---|---|
| **Frontend: Störung melden / Servicekatalog** | Vorgänge anlegen | Kunden, Gäste wenn erlaubt |
| **Frontend: Meine Vorgänge** | eigene Vorgänge verfolgen und beantworten | angemeldete Benutzer |
| **Frontend: Meine Genehmigungen** | anstehende Entscheidungen | Genehmiger, Manager |
| **Frontend: Servicedesk-Verwaltung** | komplette Administration ohne wp-admin | Manager |
| **Backend: RIICT Servicedesk** | Arbeitsansichten und Konfiguration | Agenten und Manager |
| **Backend: Auswertung** | Dashboard und CSV-Export | Agenten und Manager |

Kunden betreten wp-admin nie. Alle für sie relevanten Seiten liegen im Frontend.

---

## 2. Rollen und Rechte im Alltag

| Rolle | Darf | Darf nicht |
|---|---|---|
| **Servicedesk-Kunde** | Vorgänge anlegen, eigene und ihm zugewiesene sehen, antworten, anhängen | interne Notizen sehen, Status beliebig setzen, alle Vorgänge sehen, Einstellungen ändern |
| **Servicedesk-Agent** | zusätzlich alle Vorgänge sehen, bearbeiten, zuweisen, interne Notizen, Changes erfassen, Probleme anlegen | Einstellungen, Katalog, Genehmigungen, Löschen |
| **Servicedesk-Manager** | zusätzlich genehmigen, Katalog pflegen, löschen, Einstellungen und Rollen verwalten, Mail testen, Diagnose | — |

Administratoren besitzen alle Rechte, Redakteure erhalten die Agentenrechte.
Genehmigen darf außerdem jeder, der als Genehmiger für eine Kategorie oder
einen Katalogeintrag hinterlegt ist — auch ohne Managerrolle.

---

## 3. Vorgang melden

### 3.1 Über das Formular

Die Seite **Störung melden** enthält in der Regel
`[riict_servicedesk_ticket_form type="incident"]`.

1. Titel kurz und konkret formulieren („Drucker EG 2 meldet Papierstau").
2. Beschreibung ausfüllen: was passiert, seit wann, welche Fehlermeldung.
3. Kategorie und Priorität wählen. Die Fälligkeit wird daraus automatisch
   berechnet, wenn für die Priorität ein Ziel hinterlegt ist.
4. Absenden. Die Referenz erscheint in der Bestätigung und in der E-Mail.

Ist mehr als eine Vorgangsart aktiviert und ist `type` nicht festgelegt, wählt
der Melder vor dem Formular zwischen Störung, Request und Change. Gäste dürfen
nur Störungen melden und müssen eine E-Mail-Adresse angeben.

### 3.2 Über den Servicekatalog

Der Katalog führt zu geführten Formularen. Jeder Eintrag bestimmt selbst:

* Kategorie und Priorität
* einen eigenen Genehmiger, falls nötig
* eigene Felder (Text, Zahl, Auswahl, Ja/Nein, Datum, Datei und weitere)

Der Katalog ist der bevorzugte Weg für alles, was *angefordert* wird. Das freie
Formular bleibt für Anforderungen ohne passenden Eintrag.

### 3.3 Per E-Mail

An das eingetragene Postfach gesendete Mails werden zu Vorgängen. Antworten auf
Benachrichtigungen landen über die Referenz im Betreff wieder am selben
Vorgang. Fehlt sie, prüft das Plugin `In-Reply-To` und `References`. Auto-
antworten, Bounces und Newsletter werden übersprungen.

Siehe `KONFIGURATION.de.md`, Abschnitt Mail-Eingang.

### 3.4 Über die Schnittstelle

Zabbix, Checkmk und ähnliche Systeme legen Störungen per REST an. Die Kennung
`external_id` sorgt dafür, dass eine wiederholte Meldung an den bereits offenen
Vorgang gehängt wird statt einen neuen anzulegen. Vollständige Referenz in
`KONFIGURATION.de.md`.

---

## 4. Vorgangsliste

`[riict_servicedesk_ticket_list show_filters="true"]` zeigt eine Tabelle mit
Referenz, Art, Titel, Status, Priorität, Datum und Aktionen.

**Wichtig:** Nicht-Agenten sehen nur eigene und ihnen zugewiesene Vorgänge.
Agenten sehen alle. Das gilt auch beim direkten Aufruf einer Vorgangs-URL.

### Filter

* **Art** — Störung, Service Request, Change
* **Status** — abhängig von der Vorgangsart
* **Priorität** — wie hinterlegt

Feste Filter im Shortcode (`status="..."`, `type="..."`, `priority="..."`) haben
Vorrang und können vom Besucher nicht überschrieben werden. `scope="own"`
beschränkt auch Agenten auf eigene und zugewiesene Vorgänge.

### Aktionen

* Ein Klick auf die Zeile öffnet den Vorgang.
* **Bearbeiten** erscheint nur bei offenen Vorgängen und nur, wenn der
  Bearbeiter ihn ändern darf. Es öffnet die Schnellbearbeitung.
* Überfällige Vorgänge sind farblich markiert.

---

## 5. Vorgangsdetail

Die Detailansicht erscheint automatisch, wenn ein Berechtigter die normale URL
eines Vorgangs aufruft. Eine eigene Seite mit
`[riict_servicedesk_ticket_single]` ist nur nötig, wenn die Liste nicht auf die
Permalinks verlinken soll.

Die Ansicht enthält:

* **Kopf** — Referenz, Art, Titel, Status, Priorität, Melder, Bearbeiter
* **Beschreibung** — mit dem Editor, der im Plugin eingestellt ist
* **Katalogfelder** — nur beim Service Request, je nach Eintrag
* **Change-Daten** — Risiko, Zeitfenster, Systeme, Pläne, nur beim Change
* **Fälligkeit** — Lösungsziel aus der Priorität, überschrieben von einer manuell gesetzten Zeit
* **Genehmigung** — Entscheidung, Begründung und Verlauf, falls erforderlich
* **Problemverknüpfung** — falls Problemverwaltung aktiv ist
* **Schnellbearbeitung** — Status, Priorität, Bearbeiter, Kategorie
* **Anhänge** — hochladen und herunterladen, berechtigungsgeprüft
* **Verlauf** — jede Statusänderung, Zuweisung und Entscheidung mit Zeit und Person
* **Konversation** — sichtbare Antworten und interne Notizen

### Statuswechsel

Welche Status erlaubt sind, hängt von der Vorgangsart ab und wird serverseitig
erzwungen. Das Formular bietet nur gültige Übergänge an; ein direkter Aufruf
eines unzulässigen Übergangs wird abgewiesen. Aktuell sind das:

* **Störung**: Neu → In Bearbeitung → Warten / Gelöst → Geschlossen → Archiviert
* **Service Request**: Neu → In Prüfung → Genehmigt / Abgelehnt → Gelöst → Geschlossen → Archiviert
* **Change**: Entwurf → Bewertung → Genehmigung → Freigegeben / Abgelehnt → Implementiert → Geschlossen → Archiviert

Die genauen Slugs und Übergänge stehen im Backend unter
**RIICT Servicedesk → Dokumentation → Status & Workflow**.

### Interne Notizen

Interne Notizen sehen nur Agenten und Manager. Sie erscheinen nicht in den
E-Mails an den Melder und nicht für Gäste. Sichtbare Antworten gehen hingegen
an den Melder und werden im Verlauf protokolliert.

---

## 6. Genehmigungen

Genehmiger werden an einer von drei Stellen festgelegt:

1. am **Katalogeintrag** — höchste Priorität
2. an der **Kategorie** — gilt für alle Vorgänge der Kategorie
3. als **Standard-Genehmiger** in den Einstellungen — greift, wenn oben nichts steht

Der einmal ermittelte Genehmiger wird beim Einreichen auf den Vorgang
festgeschrieben. Spätere Änderungen an der Konfiguration verschieben keine
laufenden Genehmigungen.

**Ablehnen verlangt eine Begründung.** Der Text geht an den Melder und steht im
Verlauf. Manager dürfen zusätzlich als Vertretung entscheiden — auch dann, wenn
sie nicht als Genehmiger hinterlegt sind.

Die Liste unter **Meine Genehmigungen** zeigt nur offene Fälle. Ist nichts
aussteht, bleibt die Seite leer.

---

## 7. Change Management

Ein Change ist eine geplante Änderung, keine Störung. Das Formular fragt unter
anderem ab:

* Änderungsart und Risiko
* Auswirkung und betroffene Systeme
* geplantes Zeitfenster
* Umsetzungs-, Test- und Rollback-Plan

Der Lebenslauf führt von *Entwurf* über *Bewertung* und *Genehmigung* zur
*Implementierung* und zum Abschluss. Erst freigegebene Changes erscheinen im
Kalender.

### Change-Kalender

Der Kalender zeigt die geplanten Zeitfenster eines Monats, eingefärbt nach
Bewertung, mit schraffierten Freeze-Tagen. Erkennt das Plugin überschneidende
Zeitfenster an denselben Systemen, weist es darauf hin. Systemnamen müssen
dafür einheitlich geschrieben werden.

Freeze-Perioden werden in der Frontend-Verwaltung gepflegt.

---

## 8. Problemverwaltung

Ist **Einstellungen → Vorgangsarten → Problemverwaltung** aktiv, können Agenten
ein Problem anlegen und mehrere Störungen daran hängen. Am Problem stehen
Ursache, Workaround und der behebende Change.

Der Workaround wird für Melder sichtbar, sobald das Problem den Status
*Bekannter Fehler* hat. Vorher bleibt er intern. Über **Verknüpfte Vorgänge
lösen** werden alle offenen Störungen mit einem Text für die Melder gelöst;
Vorgänge, deren Workflow den Schritt nicht zulässt, bleiben stehen.

Ein Problem kann nicht an ein anderes Problem gehängt werden.

---

## 9. Fälligkeiten

Unter **Einstellungen → Fälligkeiten** steht je Priorität ein Lösungsziel in
Stunden. Beim Anlegen wird daraus das Fälligkeitsdatum berechnet; wechselt die
Priorität, wird es nachgezogen. Ein von Hand gesetztes Datum bleibt erhalten.
`0` bedeutet kein Ziel.

Es gilt **reine Kalenderzeit**: keine Geschäftszeiten, keine Feiertage, keine
angehaltene Uhr während der Kundenwarteschleife. Überfällige Vorgänge sind in
der Liste markiert. Ist die tägliche Mail eingeschaltet, erhält jeder Bearbeiter
**eine** Sammelmail mit seinen überfälligen Vorgängen.

---

## 10. Auswertung als Dashboard

**RIICT Servicedesk → Auswertung** und derselbe Inhalt als Reiter in der
Frontend-Verwaltung.

Zeiträume: 30 Tage, 90 Tage, 12 Monate, gesamter Zeitraum.

Das Dashboard zeigt:

* Kennzahlen: Eingang, gelöst, Lösungsquote, offener Rückstand, überfällig,
  Gesamtmedian; bei Eingang und Lösung zusätzlich die Veränderung zum
  vorherigen Zeitraum
* ein Diagramm Eingang gegen gelöst
* die aktuelle Rückstandsaufteilung: pünktlich, überfällig, ohne Datum
* Verteilungen nach Art, Status, Kategorie und Priorität
* eine Tabelle mit Median, Mittelwert und Anzahl gelöster Vorgänge
* eine kurze Erkenntnis in Klartext über den Diagrammen

Der Median ist die verlässlichere Zahl: Ein einzelner monatelang liegender
Vorgang zieht den Mittelwert stark vom Alltag weg.

Der **CSV-Export** rechts neben der Zeitraumwahl liefert eine Zeile je Vorgang,
semikolonsepariert und mit Byte Order Mark für Excel.

---

## 11. Frontend-Verwaltung

`[riict_servicedesk_admin]` bündelt alles, was ein Kundenadministrator braucht,
auf einer Seite — ohne wp-admin:

* alle Einstellungen
* Status, Prioritäten, Kategorien
* Servicekatalog und Genehmiger
* Freeze-Perioden
* Benutzerrollen
* Auswertung
* Monitoring-Schlüssel
* Shortcode-Referenz und Diagnose

Die Seite prüft die Berechtigung selbst. Sie wird bewusst nicht ins Menü
gesetzt; die URL geht nur an Manager.

---

## 12. Anhänge

Anhänge liegen nicht im normalen Upload-Verzeichnis, sondern unter
`wp-content/uploads/riict-servicedesk-attachments/`. Direkter Zugriff ist
gesperrt; ausgeliefert werden sie nur über einen geprüften Link. Dateinamen
erhalten eine Zufallskomponente, Endung *und* Dateiinhalt werden geprüft.

Melder können nur an eigenen Vorgängen anhängen und sehen nur freigegebene
Dateien. Interne Notizen und ihre Anhänge bleiben intern.

---

## 13. Gäste

Sind Gast-Tickets erlaubt, erhält ein Gast nach dem Absenden einen signierten
Zugangslink. Damit kann er seinen Vorgang einsehen, antworten und Dateien
anhängen — aber nichts bearbeiten und keine internen Notizen sehen. Es wird
kein Token gespeichert; ein Wechsel der WordPress-Salts entwertet alle Links.

---

## 14. Wenn etwas nicht wie erwartet ist

| Beobachtung | Erklärung |
|---|---|
| Ich sehe einen Vorgang nicht | Sichtbarkeit prüfen: nur eigene und zugewiesene |
| Bearbeiten fehlt | Vorgang ist geschlossen oder ich darf ihn nicht ändern |
| Keine Antwort per Mail bekommen | Absenderadresse stimmt nicht mit dem Postfach überein |
| Status lässt sich nicht setzen | Workflow erlaubt den Übergang nicht |
| Anhang lässt sich nicht öffnen | Berechtigung fehlt oder Datei wurde gelöscht |
| Dashboard ist leer | Anderen Zeitraum wählen oder Filter prüfen |
| Neue Seite bleibt leer | Shortcode prüfen und Rolle prüfen |

Die **Diagnose** unter *RIICT Servicedesk → Dokumentation → Diagnose* beantwortet
die meisten technischen Fragen ohne Serverzugriff.
