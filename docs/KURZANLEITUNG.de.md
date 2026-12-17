# RIICT Servicedesk — Kurzanleitung

Stand: Plugin-Version 4.2.9

Diese Anleitung bringt eine neue Installation in etwa 15 Minuten in Betrieb. Für
die Einzelheiten stehen `BEDIENUNG.de.md`, `KONFIGURATION.de.md` und
`INSTALLATION.de.md` bereit.

---

## 1. Plugin installieren

1. `riict-servicedesk-4.2.9.zip` in **Plugins → Installieren → Plugin hochladen**
   hochladen und aktivieren.
2. Einmal **Einstellungen → Permalinks** öffnen und speichern.
3. Beim ersten Aktivieren erscheint die Einrichtung. Wer sie geschlossen hat,
   findet sie unter **RIICT Servicedesk → Dokumentation → Erste Schritte**.

Bei der Aktivierung entstehen automatisch:

* die drei Rollen *Servicedesk-Kunde*, *-Agent* und *-Manager*
* die Standard-Status, -Prioritäten und -Kategorien
* der geschützte Anhangordner unter `wp-content/uploads/riict-servicedesk-attachments/`
* die geplanten Cron-Jobs für Archivierung und Mail-Abruf

---

## 2. Die vier Schritte der Einrichtung

| Schritt | Was zu tun ist | Empfehlung |
|---|---|---|
| 1. Umfang | Störungen, Service Requests, Changes, Probleme einschalten | Störungen und Requests an, Changes nur wenn gebraucht |
| 2. Seiten | Seiten automatisch anlegen lassen | Häkchen bei „unter einer übergeordneten Seite zusammenfassen" setzen |
| 3. E-Mail | Absender und Postfach eintragen | Absenderadresse = Adresse des Eingangspostfachs |
| 4. Prüfliste | Offene Punkte abarbeiten | Genehmiger, SPF/DKIM und Cron prüfen |

Die angelegten Seiten:

| Seite | Shortcode | Menü |
|---|---|---|
| Störung melden | `[riict_servicedesk_ticket_form type="incident"]` | ja, öffentlich |
| Servicekatalog | `[riict_servicedesk_catalog]` | ja, öffentlich |
| Meine Vorgänge | `[riict_servicedesk_ticket_list show_filters="true"]` | ja, öffentlich |
| Meine Genehmigungen | `[riict_servicedesk_approvals]` | ja, leer wenn nichts ansteht |
| Change erfassen | `[riict_servicedesk_change_form]` | nur intern |
| Change-Kalender | `[riict_servicedesk_change_calendar]` | nur intern |
| Servicedesk-Verwaltung | `[riict_servicedesk_admin]` | **nicht** verlinken |

Die Verwaltungsseite wird nicht ins Menü gesetzt. Ihre URL geht nur an
Kundenadministratoren.

---

## 3. Die vier Einstellungen, die sofort wichtig sind

**RIICT Servicedesk → Einstellungen**

1. **Darstellung → Anzeigename**: Namen des Kunden eintragen.
2. **Benachrichtigungen → Absenderadresse**: muss mit dem Eingangspostfach
   übereinstimmen, sonst gehen Antworten verloren.
3. **Zugriff & Schutz**: alle vier Schutzschalter eingeschaltet lassen.
4. **Vorgangsarten → Standard-Genehmiger** setzen oder Genehmiger je Kategorie
   beziehungsweise Katalogeintrag hinterlegen.

Erst danach Mail-Eingang und Fälligkeiten feinjustieren.

---

## 4. Ersten Vorgang testen

1. Als Kunde anmelden und **Störung melden** öffnen.
2. Titel und Beschreibung eingeben, Priorität wählen, absenden.
3. Referenz notieren (zum Beispiel `[#INC-42]`).
4. Als Agent anmelden, Vorgang öffnen, Bearbeiter zuweisen und Status auf
   *In Bearbeitung* setzen.
5. eine interne Notiz und eine sichtbare Antwort schreiben.
6. Auf *Gelöst* setzen. Die E-Mail geht an den Melder.

Wenn alles ankam, ist die Grundinstallation fertig.

---

## 5. Mail-Eingang in fünf Minuten

**Voraussetzung:** PHP-Erweiterung `imap`. Prüfen unter
*Werkzeuge → Website-Zustand → Bericht → Server*.

1. Ein eigenes Postfach anlegen, zum Beispiel `support@firma.de`.
2. Unter **Einstellungen → Mail-Eingang** Server, Port, Verschlüsselung,
   Benutzer und Passwort eintragen.
3. Als Absenderadresse unter **Benachrichtigungen** exakt dieselbe Adresse
   eintragen.
4. *(Unbekannte Absender)* auf *Als Gast-Ticket anlegen* oder *Verwerfen* setzen,
   wenn ein LDAP/SSO-Verzeichnis im Einsatz ist.
5. Unter **RIICT Servicedesk → Dokumentation → Diagnose** den Abruf testen.

Antworten auf Benachrichtigungen landen über die Referenz im Betreff automatisch
wieder am richtigen Vorgang.

---

## 6. Rollen auf einen Blick

| Rolle | Kann |
|---|---|
| Servicedesk-Kunde | Vorgänge anlegen, eigene sehen und beantworten |
| Servicedesk-Agent | alle Vorgänge sehen, bearbeiten, zuweisen, interne Notizen, Changes |
| Servicedesk-Manager | zusätzlich genehmigen, Katalog pflegen, löschen, Einstellungen ändern |

Administratoren haben alle Rechte, Redakteure die Agentenrechte.

---

## 7. Auswertung öffnen

**RIICT Servicedesk → Auswertung** oder als Reiter in der Frontend-Verwaltung.

Das Dashboard zeigt Eingang, Lösungen, Rückstand, Überfälligkeiten, Verteilungen
und Lösungszeiten. Den Zeitraum oben rechts wählen; der CSV-Export steht rechts
neben der Zeitraumwahl.

---

## 8. Häufige Stolpersteine

| Symptom | Ursache | Lösung |
|---|---|---|
| Vorgänge erscheinen im Blog | Schutz ausgeschaltet | *Tickets aus Blog, Feed, Suche … ausblenden* einschalten |
| Antworten per Mail kommen nicht an | Absenderadresse falsch | Absender = Eingangspostfach |
| Mail wird nicht abgeholt | `imap` fehlt oder Cron läuft nicht | Erweiterung aktivieren, Systemcron einrichten |
| Kunde sieht alle Tickets | Sichtbarkeit auf „Alle" | Auf *Nur eigene und zugewiesene* zurückstellen |
| Neue Seite leer | Shortcode falsch oder Rechte fehlen | Shortcode prüfen, Rolle prüfen |
| Änderungen am CSS wirken nicht | Cache | Theme-/Server-Cache leeren |

---

## 9. Wo geht es weiter?

* `BEDIENUNG.de.md` — Tagesgeschäft für Melder, Agenten und Genehmiger
* `KONFIGURATION.de.md` — alle Einstellungen, Rechte und Shortcodes
* `INSTALLATION.de.md` — ausführliche Erstinstallation inklusive LDAP und Cron
* `UEBERSETZUNG.de.md` — weitere Sprachen anlegen

Alle drei Anleitungen lassen sich auch direkt auf WordPress-Seiten zeigen:

```
[riict_servicedesk_docs doc="quickstart"]
[riict_servicedesk_bedienung]
[riict_servicedesk_konfiguration access="manage"]
```

Der Text kommt aus dem Plugin-Ordner. Nach einem Update ist er automatisch
aktuell — die Seite muss nicht bearbeitet werden.
