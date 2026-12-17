# Übersetzungen

Der Quelltext des Plugins ist englisch. Deutsch liegt als fertige Übersetzung
bei; jede weitere Sprache lässt sich ohne Eingriff in den Code ergänzen.

Dieses Verfahren ist der WordPress-Standard (GNU gettext). Es hat drei Vorteile
gegenüber deutschem Quelltext: die Oberfläche folgt der Sprache der Website
beziehungsweise des angemeldeten Benutzers, eine neue Sprache braucht keine
Codeänderung, und das Plugin erfüllt damit die Voraussetzung für eine
Veröffentlichung auf wordpress.org.

---

## Was mitgeliefert wird

```
languages/
  riict-servicedesk.pot            Vorlage: alle Texte, ohne Übersetzung
```

Übersetzungen werden über **translate.wordpress.org** bereitgestellt und von
WordPress wie jede andere Übersetzung ausgeliefert. Die `.pot`-Vorlage liegt
weiter bei, damit communities und Eigenübersetzungen darauf aufbauen können.
Die deutsche Anleitung besteht zusätzlich aus reinen Markdown-Dateien in
`docs/` und ist daher unabhängig von `.mo`-Dateien.

Im Entwicklungsrepository liegen außerdem die Skripte `bin/makepot.php`,
`bin/po2mo.php` und `bin/i18n-status.php`. Sie brauchen nur PHP von der
Kommandozeile, werden aber bewusst **nicht** mit dem WordPress.org-Paket
ausgeliefert: Entwicklungswerkzeuge gehören nicht in eine Installation.

---

## Welche Sprache WordPress anzeigt

WordPress wählt die Sprachdatei anhand des Gebietsschemas (Locale) und findet
sie von Version 4.6 an selbständig. Maßgeblich ist:

1. die Sprache im Benutzerprofil, falls dort eine eigene eingestellt ist,
2. sonst die Sprache der Website unter *Einstellungen → Allgemein*.

Gesucht wird in dieser Reihenfolge:

1. `wp-content/languages/plugins/riict-servicedesk-<locale>.mo`
2. `wp-content/plugins/riict-servicedesk/languages/riict-servicedesk-<locale>.mo`

Der erste Ort gewinnt. Dort gelegte Dateien überleben eine Aktualisierung des
Plugins — eine Übersetzung, die ein Kunde selbst anpasst, gehört deshalb dorthin
und nicht in den Plugin-Ordner.

Findet WordPress keine passende Datei, erscheint der englische Quelltext. Das
ist der Grund, weshalb nie etwas leer bleibt.

---

## Eine neue Sprache anlegen

Beispiel Französisch (`fr_FR`). Der Dateiname muss aus dem Textdomain
`riict-servicedesk`, einem Bindestrich und dem Locale bestehen — jede Abweichung
führt dazu, dass WordPress die Datei nicht findet.

```bash
cd wp-content/plugins/riict-servicedesk

# 1. Vorlage kopieren
cp languages/riict-servicedesk.pot languages/riict-servicedesk-fr_FR.po

# 2. Kopf der neuen Datei anpassen (siehe unten), dann übersetzen

# 3. Kompilieren
php bin/po2mo.php languages/riict-servicedesk-fr_FR.po

# 4. Prüfen
php bin/i18n-status.php fr_FR
```

Im Kopf der `.po`-Datei sind zwei Zeilen wichtig:

```
"Language: fr_FR\n"
"Plural-Forms: nplurals=2; plural=(n > 1);\n"
```

`Language` muss dem Locale im Dateinamen entsprechen. Die passenden
`Plural-Forms` für ein Gebietsschema stehen in der
[gettext-Dokumentation](https://www.gnu.org/software/gettext/manual/html_node/Plural-forms.html);
für Deutsch, Englisch, Niederländisch und Italienisch ist es
`nplurals=2; plural=(n != 1);`, für Französisch `nplurals=2; plural=(n > 1);`.

### Übersetzen in einem Programm statt im Texteditor

Eine `.po`-Datei ist reiner Text und lässt sich in jedem Editor bearbeiten.
Komfortabler sind:

* **Poedit** (Windows, macOS, Linux) — öffnet die `.po`-Datei, schreibt die
  `.mo`-Datei beim Speichern selbst; dann ist `bin/po2mo.php` nicht nötig.
* **Loco Translate** (WordPress-Plugin) — übersetzt im Backend, ohne
  Dateizugriff. Beim Speicherort bitte *Custom* oder *Languages folder* wählen,
  damit die Übersetzung eine Plugin-Aktualisierung überlebt.
* **GlotPress / translate.wordpress.org** — relevant erst bei einer
  Veröffentlichung auf wordpress.org; dann entstehen die Sprachdateien dort und
  der Ordner `languages/` wird nicht mehr mitgeliefert.

---

## Eine Datei bearbeiten

Jeder Eintrag sieht so aus:

```po
#. translators: 1: ticket ID, 2: title
#: includes/class-notifications.php:161
msgid "New ticket #%1$d: %2$s"
msgstr "Neues Ticket #%1$d: %2$s"
```

* `#.` ist der Hinweis an die Übersetzer. Er erklärt, wofür die Platzhalter
  stehen, und wird von `bin/makepot.php` aus dem Quelltext übernommen.
* `#:` nennt die Stelle im Quelltext — hilfreich, um den Zusammenhang zu sehen.
* `msgid` ist das englische Original. **Diese Zeile bleibt unverändert**; sie ist
  der Schlüssel, über den WordPress die Übersetzung findet.
* `msgstr` ist die Übersetzung. Leer bedeutet: nicht übersetzt, es erscheint das
  englische Original.

Vier Regeln:

1. **Platzhalter unverändert übernehmen.** `%s`, `%d`, `%1$s`, `%2$d` und das
   plugin-eigene `%m` müssen in Anzahl und Nummerierung erhalten bleiben. Die
   Reihenfolge darf sich ändern, solange die Nummern mitgehen:
   `"%2$s wurde von %1$s geändert"` ist zulässig. Fehlt ein Platzhalter, erscheint
   an seiner Stelle nichts; einer zu viel führt zu einer PHP-Warnung.
   `bin/i18n-status.php` meldet solche Abweichungen.
2. **Anführungszeichen im Text verdoppeln:** `\"` statt `"`.
3. **Kein Zeilenumbruch mitten im Text.** Lange Texte werden so umbrochen:
   ```po
   msgstr ""
   "Erster Teil, "
   "zweiter Teil."
   ```
4. **Shortcode-Namen, Hook-Namen, Rechte und Dateinamen nicht übersetzen.**
   `[riict_servicedesk_ticket_form]`, `riict_servicedesk_status_transitions`,
   `riict_servicedesk_create_tickets` und `INBOX` sind Bezeichner, keine Oberflächentexte.

Ein Eintrag, der mit `#, fuzzy` markiert ist, gilt als unsicher und wird
bewusst **nicht** in die `.mo`-Datei übernommen — die Markierung ist nach dem
Prüfen der Übersetzung zu entfernen.

---

## Nach einer Änderung am Quelltext

Kommen Texte im Code hinzu oder ändern sich, muss die Vorlage neu entstehen und
jede Sprache nachgezogen werden:

Im Entwicklungsrepository:

```bash
RIICT_SERVICEDESK_POT=/pfad/ausserhalb/riict-servicedesk.pot php bin/makepot.php
php bin/i18n-status.php      # zeigt je Sprache, was fehlt
```

`makepot.php` schreibt standardmäßig in das temporäre Verzeichnis des Systems,
nie in den Plugin-Ordner.

Die Ausgabe von `i18n-status.php` nennt:

* **fehlen** — der Eintrag steht in der Vorlage, aber nicht in der `.po`-Datei;
  Block aus der `.pot`-Datei übernehmen und übersetzen,
* **leer** — `msgstr ""`, noch nicht übersetzt,
* **fuzzy** — als unsicher markiert, kommt nicht in die `.mo`-Datei,
* **Platzhalter weichen ab** — `%s`/`%d` stimmen nicht mit dem Original überein,
* **nicht mehr im Quelltext** — der englische Text hat sich geändert; die alte
  Übersetzung ist die Vorlage für die neue Fassung und kann danach weg,
* **.mo ist älter als die .po** — `php bin/po2mo.php …` fehlt noch.

Das Skript endet mit Rückgabewert 1, sobald etwas offen ist, und lässt sich
daher in eine Veröffentlichungsprüfung einbauen.

Wer GNU gettext zur Verfügung hat, kann statt der Handarbeit das übliche
Werkzeug nehmen; das Ergebnis ist dasselbe:

```bash
msgmerge --update --backup=none languages/riict-servicedesk-de_DE.po \
                                languages/riict-servicedesk.pot
msgfmt -o languages/riict-servicedesk-de_DE.mo \
          languages/riict-servicedesk-de_DE.po
```

---

## Texte in JavaScript

Zwei Dateien zeigen eigene Meldungen: `assets/js/servicedesk.js` prüft Uploads
und Pflichtfelder im Browser. Diese Texte reisen über `wp_localize_script()` aus
PHP mit und stehen deshalb ebenfalls in der `.po`-Datei — sie brauchen keine
eigene Behandlung. Die englischen Zeichenketten im JavaScript selbst sind nur
der Notfallwert, falls das Skript ohne seine Daten geladen wird.

---

## Was nicht übersetzt wird und warum

**Status, Prioritäten und Kategorien.** Sie sind WordPress-Begriffe
(Taxonomie-Terms) in der Datenbank, keine Programmtexte. Bei der Aktivierung
legt das Plugin sie in der Sprache an, die zu diesem Zeitpunkt eingestellt ist.
Umbenennen lassen sie sich jederzeit in der Verwaltung unter *Status &
Kategorien* — der Slug bleibt dabei unverändert, Workflow und Shortcodes laufen
also weiter. Die sechs vom Workflow benötigten Status lassen sich umbenennen,
aber nicht löschen.

**Die Inhalte der Kunden** — Vorgänge, Antworten, Katalogeinträge und ihre
Felder. Was ein Kunde eingibt, steht in seiner Sprache in der Datenbank.

**Die Kommentare im Quelltext und die Handbücher** in `docs/`. Sie sind
deutsch, weil sie sich an die Betreuer der Installation richten, nicht an die
Anwender. Die Oberfläche ist davon unberührt.

**Die Bezeichner.** Optionsnamen (`riict_servicedesk_mail_host`), Metafelder
(`_riict_servicedesk_source`), Rechte (`riict_servicedesk_create_tickets`),
Shortcodes (`[riict_servicedesk_ticket_form]`) und CSS-Klassen
(`riict-servicedesk-table`) sind technische Namen. Sie bleiben in jeder Sprache
gleich — sonst bräche jede bestehende Seite.

Diese Namen kommen in einigen Oberflächentexten vor, etwa „Angemeldete Benutzer
mit dem Recht riict_servicedesk_create_tickets". In solchen Texten bleibt der
Name unverändert stehen, auch wenn der Satz drumherum übersetzt wird.
