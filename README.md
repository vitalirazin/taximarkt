# Taximarkt Deutschland

Code für [taximarkt-deutschland.de](https://taximarkt-deutschland.de/): Kleinanzeigen-Marktplatz für die Taxibranche mit Fahrzeugen, Betriebsanteilen, Jobs, Dienstleistern, Teilen, Branchen-News und Automatisierungs-Rechnern.

Die Seite läuft auf WordPress (IONOS Webhosting, Apache) und braucht nur noch diese Plugins:

| Plugin | Zweck |
|---|---|
| **Koko Analytics** | Besucherstatistik ohne Cookies |
| **GTranslate** oder **TranslatePress** | Mehrsprachigkeit (der Umschalter des aktiven Plugins erscheint im Header) |
| **WP Fastest Cache** | Seiten-Cache (LiteSpeed Cache cacht auf Apache keine Seiten) |

Das Theme zeigt den TranslatePress-Sprachumschalter im Header, Canonical- und Open-Graph-URLs zeigen auf die jeweilige Sprachversion (`tm_lang_url()` in `seo.php`).

Alles andere (Kleinanzeigen, Konten, Postfach, Merkliste, Suchaufträge, Firmenprofile, Bewertungen, Formulare, Newsletter-Anmeldung, SEO, Sicherheit) erledigen ein MU-Plugin und ein Theme aus diesem Repository.

## Aufbau

```
wp-content/
├── mu-plugins/
│   ├── taximarkt-core.php          Loader (wird von WordPress automatisch geladen)
│   └── taximarkt-core/inc/
│       ├── compat.php              Datenmodell, kompatibel zu „Classified Listing“ (Post-Typ, Taxonomien, Meta-Keys)
│       ├── helpers.php             Datenzugriff, URLs, Hinweise, Spam-Schutz
│       ├── query.php               Suche, Filter, Sortierung, Top-Anzeigen zuerst
│       ├── accounts.php            Anmelden, Registrieren, Passwort, Profil, Konto löschen, Merkliste, Login-Sperre
│       ├── listings.php            Anzeige aufgeben/bearbeiten/verlängern/beenden/löschen, Bilder, Ablauf
│       ├── messages.php            Postfach (eigene Tabelle wp_tm_messages), Anfragen von Gästen per E-Mail
│       ├── firmen.php              Firmenprofile /firma/<name>/ und Bewertungen
│       ├── forms.php               Kontakt, Werbung, Beratung, Anzeige melden, Newsletter (Double-Opt-in)
│       ├── searches.php            Suchaufträge mit täglicher E-Mail
│       ├── rest.php                /wp-json/tm/v1/ (Aufrufe, Telefonnummer, Merkliste)
│       ├── seo.php                 Titel, Beschreibung, Canonical, Open Graph, JSON-LD, noindex, Sitemap, robots.txt, 410
│       ├── performance.php         Ballast entfernen, Bildgrößen, WebP, LiteSpeed-Regeln
│       ├── security.php            XML-RPC aus, Benutzer-Aufzählung verhindern, Security-Header
│       └── admin.php               Metaboxen, Freigabe/Ablehnung, Spalten, Newsletter-CSV, Datenprüfung
└── themes/taximarkt/
    ├── assets/css/app.css          gesamtes Design (eine Datei)
    ├── assets/js/app.js            gesamtes JavaScript (eine Datei, ohne jQuery, defer)
    ├── inc/                        Template-Bausteine, Customizer, Shortcodes
    ├── template-parts/             Konto-Bereiche, Kontaktformular, Beitragsliste
    └── *.php                       Templates
```

**Business-Logik gehört ins MU-Plugin, Darstellung ins Theme.** So bleiben Daten und Funktionen bei einem Theme-Wechsel erhalten.

## Daten

Die bestehenden Anzeigen und Konten werden **ohne Migration** weiterverwendet:

- Post-Typ `rtcl_listing`, Taxonomien `rtcl_category` und `rtcl_location`, Status `rtcl-expired`: wie bei Classified Listing
- Meta-Keys von Classified Listing (`price`, `price_type`, `_views`, `expiry_date`, `phone`, `_rtcl_phone` …) werden gelesen und geschrieben
- neue Felder haben das Präfix `_tm_`
- die Zuordnung steht zentral in `tm_meta_key()` in `compat.php` und lässt sich über den Filter `tm_meta_keys` anpassen
- URLs bleiben gleich: `/rtcl_listing/<anzeige>/`, `/alle-anzeigen/`, `/listing-category/<kategorie>/`, `/listing-location/<ort>/`, `/mein-konto/`

Unter **Werkzeuge → Taximarkt Datenprüfung** zeigt das Backend, welche Meta-Keys in der Datenbank tatsächlich vorkommen und welche Kategorien keinem Bereich zugeordnet sind.

## Inhalte pflegen

- **Startseite, Werbeflächen, Kontaktdaten, Preise:** Design → Customizer → Taximarkt
- **Rechner und Bausteine** in Seiten per Shortcode-Block:
  - `[tm_rechner typ="schicht"]` (auch `ust`, `mindestlohn`, `erechnung`)
  - `[tm_check]` – Automatisierungs-Check
  - `[tm_beratung]` – Beratungsanfrage mit Preisschätzung
  - `[tm_kontakt]` – Kontaktformular
  - `[tm_faq frage="…"]Antwort[/tm_faq]`
  - `[tm_anzeigen kategorie="taxi-verkaufen" anzahl="4"]`
- **Anfragen** (Kontakt, Werbung, Beratung, Meldungen): Backend → Anfragen
- **Newsletter-Abonnenten:** Backend → Newsletter (Liste) bzw. Anfragen → Newsletter exportieren (CSV) (für den Versand per Mail-Programm oder Dienst)
- **Anzeigen freigeben/ablehnen:** Backend → Anzeigen; Ablehnungsgrund geht per E-Mail an den Anbieter

## Entwicklung

- PHP ≥ 7.4, WordPress ≥ 6.4
- Jeder Push prüft alle PHP-Dateien mit `php -l` (GitHub Actions, `.github/workflows/php-lint.yml`)
- Präfix für Funktionen, Optionen und Meta: `tm_`
- Gäste-Formulare haben **keine Nonce** (Seiten kommen aus dem LiteSpeed-Cache); Schutz über Honeypot, Mindestzeit und Rate-Limit (`tm_guest_form_ok()`)
- Formulare von angemeldeten Mitgliedern prüfen eine Nonce (`tm_nonce_field()` / `tm_check_nonce()`)

Die Umstellung der Live-Seite beschreibt [MIGRATION.md](MIGRATION.md).
