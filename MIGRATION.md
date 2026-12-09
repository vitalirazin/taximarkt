# Umstellung der Live-Seite

Ziel: Die bestehende Seite (GeneratePress + Elementor + Classified Listing + weitere Plugins) wird auf das Taximarkt-Theme mit MU-Plugin umgestellt. **Anzeigen, Bilder, Kategorien, Orte und Benutzerkonten bleiben unverändert in der Datenbank.** Es wird nichts konvertiert oder gelöscht.

> Erst auf einer Staging-Kopie testen, dann live. Jeder Schritt lässt sich rückgängig machen, solange die alten Plugins nur **deaktiviert** und nicht gelöscht sind.

## 1. Sicherung

- Vollständige Sicherung von Datenbank und `wp-content/` (z. B. im Hosting-Panel oder mit LiteSpeed/Server-Backup)
- Sicherung herunterladen und aufbewahren

## 2. Staging anlegen

- Kopie der Seite auf einer Subdomain (z. B. `staging.taximarkt-deutschland.de`), passwortgeschützt
- In der Staging-Kopie unter Einstellungen → Lesen „Suchmaschinen davon abhalten …“ aktivieren
- E-Mail-Versand auf Staging möglichst abschalten oder umleiten (sonst bekommen echte Mitglieder Mails vom Ablauf-Cron)

## 3. Code einspielen

Aus diesem Repository kopieren:

- `wp-content/mu-plugins/taximarkt-core.php` und den Ordner `wp-content/mu-plugins/taximarkt-core/`
- den Ordner `wp-content/themes/taximarkt/`

Das MU-Plugin ist sofort aktiv. Solange Classified Listing noch läuft, registriert das MU-Plugin den Post-Typ **nicht** selbst (Übergangsschutz).

## 4. Datenprüfung (noch mit Classified Listing)

Backend → Werkzeuge → **Taximarkt Datenprüfung**:

- Kommen die erwarteten Meta-Keys vor (`price`, `price_type`, `_views`, `expiry_date`, `phone`)?
- Sind alle Kategorien einem Bereich zugeordnet? Neue/umbenannte Slugs in `tm_areas()` (`compat.php`) ergänzen.
- Weicht ein Key ab, im Repository in `tm_meta_key()` anpassen, committen und erneut einspielen.

## 5. Plugins umstellen

Unter Plugins **deaktivieren (nicht löschen)**:

- Classified Listing (und Classified Listing Pro/Store, falls vorhanden)
- Elementor (und Elementor Pro)
- Limit Login Attempts Reloaded (die Login-Sperre ist jetzt eingebaut: 5 Versuche je 15 Minuten)
- alle übrigen Plugins außer **Koko Analytics**, **TranslatePress** und **WP Fastest Cache** (GTranslate und Loco Translate werden neben TranslatePress nicht gebraucht – vorher prüfen, welches Übersetzungs-Plugin tatsächlich aktiv ist)
- vorher in **WPCode** (Insert Headers and Footers) nachsehen, ob dort Code steckt (z. B. AdSense, Search-Console-Bestätigung), und ihn ins Theme oder in den Customizer übernehmen
- Das MCP-Adapter-Plugin entfernen, wenn es nicht mehr gebraucht wird (Sicherheitsrisiko, wenn offen)

## 6. Theme aktivieren

- Design → Themes → **Taximarkt** aktivieren (GeneratePress bleibt installiert als Rückfall)
- Einstellungen → Permalinks → einmal **Speichern** (Rewrite-Regeln neu schreiben)
- Einstellungen → Lesen: Startseite = statische Seite (die bisherige Startseite), Beitragsseite = News-Seite

## 7. Seiten prüfen und anlegen

Diese Seiten müssen mit genau diesem Slug existieren (vorhandene werden weiterverwendet):

| Slug | Template | Hinweis |
|---|---|---|
| `mein-konto` | Konto | bestehende Seite von Classified Listing |
| `anzeige-aufgeben` | Anzeigenformular | bestehende Seite; ggf. Slug prüfen |
| `kategorien` | Kategorie-Übersicht | anlegen, Inhalt leer |
| `dienstleister` | Verzeichnis | anlegen, Einleitung optional |
| `werben` | Mediadaten | **neu anlegen** |
| `kontakt` | Kontakt | **neu anlegen** |
| `automatisierung` | Übersicht | Unterseiten mit `[tm_rechner …]` anlegen |
| `hilfe`, `impressum`, `datenschutzerklaerung`, `nutzungsbedingungen`, `bildnachweis` | Standardseite | Inhalt prüfen |

**Elementor-Seiten:** Nach dem Deaktivieren zeigen sie ihren gespeicherten Text ohne Layout. Impressum, Datenschutz und Nutzungsbedingungen im Block-Editor öffnen, prüfen und neu speichern. Die Startseite wird komplett vom Theme gebaut.

## 8. Customizer

Design → Customizer → **Taximarkt**:

- Startseite: Überschrift, Text, Bild (am besten 900 × 1000 px, WebP), Social-Media-Bild
- Werbeflächen: gebuchte Banner mit Bild, Link und Alternativtext; „Alle Werbeflächen ausblenden“, solange nichts gebucht ist
- Kontaktdaten: E-Mail, Telefon, Firma, Anschrift
- Preise: Top-Anzeige, Premium, Bannerformate (leer = „auf Anfrage“)
- Menüs: „Footer Service“ und „Footer Rechtliches“ (optional; ohne Menü erscheinen Standard-Links)

## 9. Cache (WP Fastest Cache)

Der Server ist Apache – LiteSpeed Cache würde dort keine Seiten cachen. WP Fastest Cache bleibt:

- Cache-System **an**, „Für angemeldete Benutzer nicht cachen“ **an**
- Ausnahmen (Exclude) → Seiten: `mein-konto`, `anzeige-aufgeben` (das Theme sendet zusätzlich no-cache)
- Minify HTML/CSS **an**, „Combine JS“ **aus** (nur eine JS-Datei, mit `defer`)
- Nach der Umstellung: **Cache löschen**

## 9a. TranslatePress

- Einstellungen → TranslatePress: Sprachen prüfen; Sprachumschalter erscheint automatisch im Header (Shortcode `[language-switcher]`)
- Nach dem Theme-Wechsel die wichtigsten Seiten im Übersetzungs-Editor prüfen: Texte des neuen Themes sind neue Zeichenketten und müssen einmal übersetzt werden (automatische Übersetzung, falls eingerichtet)

## 10. Tests

- [ ] Anmelden mit einem bestehenden Konto, Passwort zurücksetzen
- [ ] Neues Konto registrieren
- [ ] Anzeige aufgeben mit Bildern, im Backend freigeben, E-Mail kommt an
- [ ] Bestehende Anzeige bearbeiten, verlängern, beenden, löschen
- [ ] Suche, Filter (Kategorie, Ort, Preis, Antrieb), Sortierung, Seitenzahlen
- [ ] Merkliste, Suchauftrag speichern
- [ ] Nachricht an Anbieter als Mitglied (Postfach) und als Gast (E-Mail)
- [ ] Firmenprofil anlegen, freigeben, bewerten
- [ ] Kontakt-, Werbe-, Beratungsformular, Anzeige melden, Newsletter mit Bestätigungsmail
- [ ] Alte URLs: Anzeige, Kategorie, Ort, News-Artikel öffnen ohne 404
- [ ] Abgelaufene Anzeige liefert 410
- [ ] PageSpeed Insights (mobil) und Google Rich Results Test für eine Anzeige

## 11. Live schalten

Schritte 1, 3 und 5–9 auf der Live-Seite wiederholen. Danach in der Google Search Console die Sitemap `/wp-sitemap.xml` einreichen.

## Rückweg

Theme auf GeneratePress zurückstellen, die deaktivierten Plugins wieder aktivieren und den Ordner `mu-plugins/taximarkt-core*` entfernen. Die Daten sind unverändert; nur neue Felder (`_tm_*`, Tabelle `wp_tm_messages`) bleiben ungenutzt zurück.
