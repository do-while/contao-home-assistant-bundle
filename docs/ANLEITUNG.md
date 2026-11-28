# Contao Home Assistant Bundle: Anleitung

[Übersicht](../README.md) · [English manual](MANUAL.md)

## Installation

Suche im Contao Manager nach `do-while/contao-home-assistant-bundle` oder verwende Composer:

```bash
composer require do-while/contao-home-assistant-bundle
```

Aktualisiere danach die Datenbank, im Contao Manager oder auf der Kommandozeile:

```bash
vendor/bin/contao-console contao:migrate
```

## Konfiguration

### 1. Token festlegen

Erzeuge ein langes, zufälliges Token, zum Beispiel mit:

```bash
openssl rand -hex 32
```

Trage es in die Datei `.env.local` im Hauptverzeichnis deiner Contao-Installation ein:

```
HOME_ASSISTANT_TOKEN=dein-token
```

Ein Token braucht mindestens 32 Zeichen. Solange kein solches Token gesetzt ist, ist die Schnittstelle abgeschaltet.

### 2. Mitgliedergruppen, Newsletter-Verteiler und Formulare freigeben

Bearbeite im Contao-Backend eine Mitgliedergruppe, einen Newsletter-Verteiler oder ein Formular, setze im Abschnitt *Home Assistant* das Häkchen **Für Home Assistant freigeben** und speichere. Ohne diesen Schritt ist nichts freigegeben.

Bei einem Newsletter-Verteiler werden die aktiven Abonnenten gezählt, also diejenigen, an die Contao den Newsletter versendet.

Bei einem Formular wird ab der Freigabe jede erfolgreich verarbeitete Einsendung gezählt. Vom Inhalt wird nichts gespeichert oder übertragen. Das Backend zeigt die Zähler in den Einstellungen des Formulars an. Sie gehören nicht zu den Versionen eines Formulars, und ein kopiertes Formular beginnt bei null.

### 3. Systemstatus (optional)

Öffne im Contao-Backend die Einstellungen und wähle im Abschnitt *Home Assistant* unter **Systemstatus bereitstellen** die Bereiche aus, die du freigeben möchtest. Ohne Auswahl ist nichts freigegeben.

| Bereich | Inhalt |
|---|---|
| Versionen | Versionen von PHP (wie vom Webserver verwendet), Datenbank und Contao |
| Contao | Zeitpunkt des letzten Cron-Laufs, ob bei mindestens einem Startpunkt der Website der Wartungsmodus aktiv ist, und Anzahl der nicht freigegebenen Kommentare (nur mit der Kommentar-Erweiterung) |
| Datenbank | Größe der Datenbank dieser Installation, offene und maximale Verbindungen, laufende Abfragen (einschließlich der Abfrage dieses Aufrufs) |
| Server | Durchschnittliche Auslastung der letzten 1, 5 und 15 Minuten, unter Windows nicht verfügbar |

Verbindungen, laufende Abfragen und Auslastung beschreiben den gesamten Server, was beim Shared Hosting auch andere Kunden einschließt.

Jeder Wert wird einzeln gelesen. Ein nicht verfügbarer Wert, etwa weil dein Hoster das Auslesen nicht erlaubt, wird weggelassen; ein Bereich ganz ohne Werte entfällt. Dafür entsteht kein Protokolleintrag, weil sonst bei jeder Abfrage einer hinzukäme.

Gemeldet wird hier der Wartungsmodus der Startpunkte. Solange der Wartungsmodus der gesamten Installation (Contao Manager) aktiv ist, antwortet die Schnittstelle mit `503`.

Wie aktuell der letzte Cron-Lauf ist, hängt von deiner Cron-Einrichtung ab. Mit einem Cronjob, der jede Minute auf der Kommandozeile läuft, ist er höchstens wenige Minuten alt. Wird der Cron nur durch Seitenaufrufe ausgelöst, kann er eine Stunde oder älter sein.

### 4. Nur bei kopierten Installationen

Home Assistant unterscheidet Websites anhand einer zufälligen Kennung, die das Bundle bei der ersten Abfrage erzeugt und in der Datenbank speichert. Ist eine Installation samt Datenbank die Kopie einer anderen, etwa eine Test- und eine Live-Website, haben beide dieselbe Kennung, und nur eine lässt sich hinzufügen. Setze in diesem Fall in der `.env.local` der Kopie eine abweichende:

```
HOME_ASSISTANT_INSTANCE_ID=meine-testwebsite
```

Trage sie ein, bevor du die Website in Home Assistant hinzufügst. Änderst du die Kennung einer bereits hinzugefügten Website, entferne sie dort und füge sie neu hinzu.

## Eigene Zähler

Weitere Werte deiner Installation lassen sich ohne Programmierung zählen. Lege sie in der Datei `config/config.yaml` im Hauptverzeichnis deiner Contao-Installation fest:

```yaml
contao_home_assistant:
    counters:
        female_members:                 # eindeutiger Schlüssel
            label: weibliche Mitglieder # Name in Home Assistant
            table: tl_member            # Datenbanktabelle
            column: gender              # Spalte der Tabelle
            value: female               # zu zählender Wert
        members_with_login:
            label: Mitglieder mit Login
            table: tl_member
            column: login               # ohne value: jeder Datensatz, bei dem die Spalte gesetzt ist
```

Baue nach jeder Änderung den Anwendungs-Cache neu auf.

| Option | Pflicht | Bedeutung |
|---|---|---|
| `label` | ja | Name des Zählers |
| `table` | ja | Datenbanktabelle |
| `column` | ja | Spalte dieser Tabelle |
| `value` | nein | Zählt Datensätze, die genau diesen Wert haben oder ihn in einer Mehrfachauswahl enthalten. Groß- und Kleinschreibung wird unterschieden. Ohne `value` werden die Datensätze gezählt, bei denen die Spalte weder leer noch `0` ist. |
| `separator` | nein | Für Spalten, die mehrere Werte als Text enthalten, zum Beispiel `','`. Von Contao gespeicherte Listen und JSON-Listen werden auch ohne diese Angabe erkannt. |
| `active_only` | nein | Voreinstellung `true` |

Mit `active_only` werden nur aktive Datensätze gezählt, abhängig davon, welche dieser Spalten die Tabelle besitzt: `disable` (nicht gesetzt), `published` (gesetzt), `start` und `stop` (aktuelle Zeit innerhalb des Zeitraums, als Unix-Zeitstempel). Setze die Option auf `false`, um alle Datensätze zu zählen, oder wenn deine Tabelle diese Spaltennamen anders verwendet.

Ein Zähler, dessen Tabelle oder Spalte es nicht gibt, wird ohne Protokolleintrag weggelassen. Prüfe die Schreibweise, wenn ein Zähler fehlt. Übertragen werden nur Bezeichnung und Anzahl. Bedenke, dass eine sehr kleine Zahl etwas über einzelne Personen verraten kann.

## Werte von Home Assistant empfangen

Der Empfang ist abgeschaltet, bis du in der `.env.local` ein zweites Token festlegst. Es braucht mindestens 32 Zeichen und muss sich von `HOME_ASSISTANT_TOKEN` unterscheiden. Erzeuge es wie das erste.

```
HOME_ASSISTANT_WRITE_TOKEN=ein-anderes-langes-zufaelliges-token-mit-mindestens-32-zeichen
```

Aktualisiere danach die Datenbank. Die empfangenen Werte stehen im Backend-Modul **Home Assistant** im Bereich *System*, wo sie angesehen und gelöscht werden können.

```
POST /_homeassistant/states
Authorization: Bearer <Schreib-Token>
Content-Type: application/json
```

```
{
    "valid_for": 900,
    "states": [
        {
            "entity_id": "sensor.example_solar_power",
            "name": "Solarleistung",
            "state": "512.4",
            "unit": "W",
            "device_class": "power",
            "changed": "2026-11-28T10:15:00+01:00"
        }
    ]
}
```

- Pflicht sind nur `entity_id` und `state`. Angenommen werden ausschließlich Entitäten der Arten `sensor` und `binary_sensor`. Auch eine solche Entität kann personenbezogene Daten enthalten, etwa einen Standort. Prüfe deshalb die Auswahl in Home Assistant, bevor du sie anzeigst.
- `valid_for` ist die Zeit in Sekunden, nach der ein Wert als veraltet gilt, von 60 bis 604800, Voreinstellung 900.
- Eine Anfrage darf bis zu 200 Einträge und 256 KB umfassen, gespeichert werden höchstens 500 Entitäten.
- Mit der optionalen Liste `selection` aus Entitäts-IDs werden alle gespeicherten Entitäten gelöscht, die nicht in dieser Liste stehen, bei einer leeren Liste alle. Die Antwort nennt deren Anzahl dann in `removed`. Das setzt voraus, dass nur ein Home Assistant an die Website sendet.
- Texte werden beim Speichern maskiert, sie können also weder HTML noch Insert-Tags in deine Website einschleusen.

Die Antwort nennt, wie viele Einträge gespeichert und welche abgelehnt wurden. Ein ungültiger Eintrag wird mit seiner Position in der Anfrage benannt, beginnend mit `#0`; ein Eintrag, der wegen der erreichten Obergrenze keinen Platz findet, mit seiner Entitäts-ID.

```
{ "accepted": 1, "rejected": [] }
```

| Status | Bedeutung |
|---|---|
| `200` | Anfrage verarbeitet |
| `400` | Keine gültige Anfrage |
| `401` | Token fehlt oder ist falsch |
| `404` mit `not_configured` | Kein Schreib-Token mit mindestens 32 Zeichen, oder es gleicht dem Lese-Token |
| `413` | Anfrage zu groß |

### Werte auf der Website anzeigen

| Insert-Tag | Ausgabe |
|---|---|
| `{{ha::sensor.example_solar_power}}` | Wert und Einheit, zum Beispiel `512,4 W` |
| `{{ha::sensor.example_solar_power::value}}` | Wert ohne Einheit |
| `{{ha::sensor.example_solar_power::raw}}` | Wert wie empfangen, ohne Markup und Formatierung, zum Beispiel `512.4`, bei einem Binärsensor `on` |
| `{{ha::sensor.example_solar_power::unit}}` | Einheit |
| `{{ha::sensor.example_solar_power::name}}` | Anzeigename |

Die ersten beiden Tags hüllen ihre Ausgabe in ein `span`, sodass du das Aussehen per CSS bestimmst; Rohwert, Einheit und Name sind reiner Text. `::raw` zeigt nicht an, ob ein Wert veraltet ist, und bleibt leer, wenn es keinen Wert gibt. Zahlen mit Einheit erhalten das Dezimalzeichen der Seitensprache und behalten ihre Nachkommastellen. Tausendertrenner werden nie eingefügt: Aus `1004.5` wird auf einer deutschen Seite `1004,5`.

```html
<span class="ha-value ha-sensor ha-device-class-power" data-entity="sensor.example_solar_power">512,4&nbsp;W</span>
```

| Klasse | Bedeutung |
|---|---|
| `ha-value` | jeder Wert |
| `ha-sensor`, `ha-binary-sensor` | Art der Entität |
| `ha-device-class-…` | Geräteklasse, falls bekannt |
| `ha-state-on`, `ha-state-off` | Zustand eines Binärsensors, angezeigt als *ein* oder *aus* in der Seitensprache |
| `ha-stale` | Der Wert ist veraltet |
| `ha-unavailable` | Home Assistant hat keinen Wert, das `span` ist leer |
| `ha-missing` | Für diese Entität wurde nichts empfangen, das `span` ist leer |

Die Tags, die ein `span` erzeugen, binden außerdem ein kleines Stylesheet ein: Veraltete Werte werden durchgestrichen, und wo es keinen Wert gibt, erscheint *n/a*. Jede Regel deines eigenen Themes hat Vorrang, zum Beispiel:

```css
.ha-stale { text-decoration: none; opacity: 0.5; }
.ha-unavailable::after, .ha-missing::after { content: "–"; }
.ha-missing::after { content: none; }
```

> **Verwende diese Insert-Tags nur im normalen Text.** Namen, Einheiten und Zustände stammen aus Home Assistant. Sie sind für HTML-Text maskiert, was an anderen Stellen nicht schützt. Setze die Tags nicht in `<script>` oder `<style>`, nicht in `href`, `src` oder Ereignis-Attribute wie `onclick` und auch in kein anderes Attribut. Ein Name wie `javascript:…` würde zum Beispiel als Ziel eines Links funktionieren. Wenn du `::raw` weiterverarbeitest, verwende es nur bei Entitäten, die Zahlen oder `on` und `off` liefern.

### Werte auf der geöffneten Seite aktualisieren

| Insert-Tag | Ausgabe |
|---|---|
| `{{ha::sensor.example_solar_power::live}}` | Wert und Einheit, automatisch aktualisiert |
| `{{ha::sensor.example_solar_power::value::live}}` | Wert ohne Einheit, automatisch aktualisiert |

Das Tag bindet ein kleines Skript ein, das alle 30 Sekunden neue Werte abfragt, solange die Seite sichtbar ist. Home Assistant sendet Änderungen höchstens einmal pro Minute, eine Seite folgt einem Sensor also mit bis zu etwa anderthalb Minuten Verzögerung.

Die Browser der Besucher nutzen dafür die öffentliche Adresse `/_homeassistant/live/…` ohne Token. Sie beantwortet nur Anfragen mit einer Signatur, die ein `::live`-Tag erzeugt hat. Abrufbar sind so nur Werte, die du auf diese Weise auf eine Seite gesetzt hast. Bedenke, dass jemand, der eine solche Seite gesehen hat, auch eine geschützte, diese Werte weiterhin abrufen kann.

Skript und Stylesheet werden mit den öffentlichen Dateien des Bundles installiert (`assets:install`, das erledigen Composer und der Contao Manager automatisch). Wenn du eine Content Security Policy verwendest, muss sie Skripte, Stylesheets und Anfragen der eigenen Website erlauben.

Der Seitencache folgt den Werten: Eine Seite wird neu aufgebaut, wenn sich ein angezeigter Wert ändert, spätestens aber, wenn er veraltet. Ein Browser kann trotzdem seine eigene Kopie anzeigen, bis er die Seite neu lädt.

## Was als aktiv gilt

Für Gruppen und Mitglieder gilt dieselbe Regel: nicht deaktiviert, und die aktuelle Zeit liegt innerhalb von *Aktivieren am* und *Deaktivieren am*, sofern diese gesetzt sind.

- Gemeldet werden nur Gruppen, die freigegeben **und** aktiv sind.
- Jedes aktive Mitglied einer solchen Gruppe wird gezählt, unabhängig davon, ob es sich anmelden darf.

## Schnittstelle

```
GET /_homeassistant/status
Authorization: Bearer <Token>
```

```json
{
    "api_version": 1,
    "instance_id": "3f9c1a7e5b2d4c8a9e0f1b6d7a3c5e21",
    "contao_version": "5.7.0",
    "member_groups": {
        "3": { "name": "Abonnenten", "active": 42 }
    },
    "newsletters": {
        "1": { "name": "Monatsnachrichten", "subscribers": 120 }
    },
    "forms": {
        "1": { "name": "Kontakt", "submissions": 7, "last_submission": "2026-11-28T09:42:00+01:00" }
    },
    "counters": {
        "female_members": { "name": "weibliche Mitglieder", "count": 23 }
    },
    "system": {
        "versions": { "php": "8.4.0", "database": "10.11.6-MariaDB", "contao": "5.7.0" },
        "contao": { "maintenance": false, "last_cron": "2026-11-28T10:15:00+01:00", "unpublished_comments": 0 },
        "database": { "size_bytes": 12582912, "connections": 3, "max_connections": 151, "running_queries": 1 },
        "server": { "load_1": 0.42, "load_5": 0.35, "load_15": 0.3 }
    }
}
```

| Feld | Bedeutung |
|---|---|
| `api_version` | Version dieser Schnittstelle |
| `instance_id` | Kennung der Installation: `HOME_ASSISTANT_INSTANCE_ID`, falls gesetzt, sonst ein in der Datenbank gespeicherter Zufallswert |
| `contao_version` | Installierte Contao-Version |
| `member_groups` | Freigegebene und aktive Gruppen, mit der Gruppen-ID als Schlüssel |
| `newsletters` | Freigegebene Newsletter-Verteiler, mit der Verteiler-ID als Schlüssel, ohne die Newsletter-Erweiterung leer |
| `forms` | Freigegebene Formulare, mit der Formular-ID als Schlüssel; `last_submission` fehlt, solange nichts eingegangen ist |
| `counters` | Deine eigenen Zähler, mit ihrem Schlüssel |
| `system` | Freigegebene Bereiche des Systemstatus, leer, wenn keiner freigegeben ist |

| Status | Bedeutung |
|---|---|
| `200` | Erfolg |
| `401` | Token fehlt oder ist falsch |
| `404` mit `not_configured` | Kein Token mit mindestens 32 Zeichen gesetzt, die Schnittstelle ist abgeschaltet |

## Sicherheit und Datenschutz

- Übertragen werden die IDs, Namen und Mitgliederzahlen freigegebener Gruppen, dasselbe für freigegebene Newsletter-Verteiler (keine E-Mail-Adressen), die Namen und Zähler freigegebener Formulare (keine Inhalte), die Bezeichnungen und Zahlen deiner eigenen Zähler, die Contao-Version, die Kennung der Installation und die freigegebenen Bereiche des Systemstatus.
- Wer das Token kennt, kann diese Daten lesen. Halte es geheim und ersetze es in der `.env.local`, falls es bekannt geworden sein könnte.
- Ohne HTTPS wird das Token im Klartext übertragen.

## Fehlersuche

Teste die Schnittstelle mit:

```bash
curl -i -H "Authorization: Bearer dein-token" https://www.example.org/_homeassistant/status
```

| Problem | Mögliche Ursache |
|---|---|
| `404` mit einer HTML-Seite | Das Bundle ist nicht installiert, oder der Anwendungs-Cache ist veraltet |
| `404` mit `not_configured` | `HOME_ASSISTANT_TOKEN` fehlt oder ist kürzer als 32 Zeichen, oder der Webserver kann die `.env.local` nicht lesen |
| `401`, obwohl das Token stimmt | Der Webserver reicht den `Authorization`-Header nicht an PHP weiter |
| `member_groups` ist leer | Keine Gruppe ist zugleich freigegeben und aktiv |
| `newsletters` ist leer | Kein Verteiler ist freigegeben, oder die Datenbank wurde nicht aktualisiert |
| `500` mit Hinweis auf `haShare` oder `tl_home_assistant` | Die Datenbank wurde nicht aktualisiert |
| `500` nach einer Aktualisierung des Bundles | Der Anwendungs-Cache ist veraltet |
