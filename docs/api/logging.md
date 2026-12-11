# Logging und Request-ID

Stand: 11.12.2026 · gilt für API, Tempo Mobile, Tempo Office und nginx

Ziel: Meldet jemand einen Fehler, finden wir **mit einer einzigen ID** alles, was zu diesem Aufruf gehört: die Zeile im
nginx-Log, alle Log-Einträge der API (auch die Ausnahme mit Stacktrace), die Änderungen im Änderungsprotokoll und die
Datenbank-Sitzung. Das ist die Grundlage für Telemetrie; eine spätere Anbindung an OpenTelemetry baut darauf auf
(siehe unten).

## 1. Die Request-ID

| Regel | Umsetzung |
|---|---|
| Header `X-Request-Id`, eine ID je HTTP-Aufruf | Mobile und Office erzeugen sie je Aufruf (UUID v4, `src/api/requestId.ts`) |
| Erlaubt: 8–128 Zeichen `A–Z a–z 0–9 . _ : -` | Alles andere (fehlt, zu lang, Zeilenumbruch, Leerzeichen) wird **verworfen und ersetzt**, nie abgeschnitten. So kann niemand Log-Zeilen einschleusen. |
| Ohne gültige ID vom Client erzeugt nginx eine (`$request_id`, 32 Hex-Zeichen) | `docker/nginx/conf/nginx.conf` (`map … $tempo_request_id`), an PHP als `X-Request-Id` |
| Ohne nginx (Apache bei Mittwald, Tests) erzeugt die API eine UUID v7 (zeitlich sortierbar) | `App\System\Infrastructure\Observability\RequestId` |
| Die API gibt die ID **in jeder Antwort** zurück | Antwort-Header `X-Request-Id` (auch per CORS lesbar) |
| Jede Fehlerantwort (`application/problem+json`) enthält `requestId` | `RequestIdListener`, für alle Quellen: Anmeldung, API Platform (400, 404, 422, 500), Security |

Wiederholt die PWA einen Aufruf (Warteschlange, offline), bekommt jeder Versuch eine **neue** Request-ID. Was fachlich
derselbe Vorgang ist, verbindet die Client-UUID des Ereignisses (`docs/pwa/offline.md`), nicht die Request-ID.

## 2. Wo die ID überall steht

```mermaid
flowchart LR
  C[Mobile / Office<br/>X-Request-Id] --> N[nginx<br/>access.log rid=…]
  N --> A[API<br/>Monolog extra.request_id]
  A --> D[(PostgreSQL<br/>app.request_id,<br/>application_name)]
  D --> P[audit.entry.request_id]
  A --> R[Antwort<br/>Header + requestId]
```

| Ort | Feld | Beispiel für die Suche |
|---|---|---|
| nginx `log/access.log` | `rid=… rt=…` (Dauer in s) | `grep 'rid=01938f3e' log/access.log` |
| API-Log (dev `api/var/log/dev.log`, prod `api/var/log/prod-*.log` und `request-*.log` als JSON) | `extra.request_id`, dazu `extra.channel`, `extra.person_id` | `grep 01938f3e api/var/log/dev.log` |
| Änderungsprotokoll | `audit.entry.request_id` | `SELECT * FROM audit.entry WHERE request_id = '…'` |
| laufende DB-Sitzung | `application_name = 'tempo <id>'` | `SELECT application_name, query FROM pg_stat_activity` |
| Browser-Konsole | `[api] POST /api/… failed {requestId, status}` | Screenshot der Konsole genügt |
| Office-Oberfläche | „Fehler-ID: …“ bei Serverfehlern und unerwarteten Antworten | Nutzer gibt die ID an die IT |

Die Handy-App zeigt die ID noch nicht an (Serverfehler gelten dort als „offline, später nachsenden“); sie steht in der
Konsole. Eine Anzeige unter „Mehr → Hilfe“ kommt mit `tempo-hm8.1`.

## 3. Was geloggt wird

**Ein Eintrag je API-Aufruf** im Kanal `request` (`RequestLogListener`):

```json
{"message":"HTTP POST /api/office/auth/login 200","channel":"request","level_name":"INFO",
 "context":{"method":"POST","path":"/api/office/auth/login","route":"_api_/office/auth/login_post","status":200,"duration_ms":387},
 "extra":{"request_id":"login-req-0001","channel":"office","person_id":"1fde9d98-…"}}
```

Stufen: `INFO` bei 2xx/3xx, `NOTICE` bei 4xx (fachliche Ablehnung, falsche Eingabe), `ERROR` bei 5xx.

**Jeder andere Eintrag** (Anwendung, Security, Doctrine, Ausnahmen) bekommt dieselben `extra`-Felder über
`LogContextProcessor`. Unbehandelte Ausnahmen loggt Symfony als `request.CRITICAL` mit Stacktrace; über
`extra.request_id` gehören sie zum Aufruf.

| Umgebung | Ziel | Format | Was |
|---|---|---|---|
| dev | `api/var/log/dev.log` | Zeile mit `context` und `extra` | alles ab `DEBUG` (auch SQL mit Parametern, nur lokal) |
| test | `api/var/log/test.log` | Zeile | nur bei Fehlern (fingers crossed) |
| prod | `api/var/log/prod-JJJJ-MM-TT.log` und `request-JJJJ-MM-TT.log`, täglich neu, 14 Tage | JSON je Zeile | Kanal `request` immer ab `INFO`; alles andere gepuffert (50 Einträge) und **nur ausgegeben, wenn ein `ERROR` auftritt**: Dann steht der Weg zum Fehler mit im Log |

**Warum Dateien statt stderr:** Auf Mittwald läuft Apache mit PHP-FPM, den wir nicht konfigurieren können. stderr landet
dort in einem Log, das wir nicht lesen. `var/` bleibt beim Deploy erhalten (`rsync --exclude /var/`), die Dateien sind
per SSH erreichbar. Auf der späteren On-Prem-VM (`tempo-hm8.3`) kann der Betrieb sie einsammeln.

**Apache ohne eigene Konfiguration:** Das Konzept hängt nicht an nginx. Apache reicht `X-Request-Id` des Clients an PHP
durch; fehlt sie, erzeugt die API eine. Nur die Zeile im Access-Log von Apache trägt keine ID (das Log-Format lässt sich
dort nicht ändern). Den Platz des Access-Logs nimmt dann `request-*.log` ein: ein Eintrag je Aufruf mit Methode, Pfad,
Status, Dauer und ID.

In prod ist `kernel.debug` aus, Doctrine loggt dort keine SQL-Befehle und keine Parameter.

## 4. Was nie ins Log gehört

Personenbezogene und geheime Daten bleiben draußen (DSGVO, Grundsatz 2 im Datenbankkonzept):

- **nie:** Passwörter, PIN, Einmal-Passwort aus dem Brief, Cookies (`tempo_device`, `tempo_office`), Geräte- und
  Sitzungsschlüssel, Hashes davon, Request- und Response-Bodies, Query-Strings, Standortdaten
- **keine Namen, keine E-Mail-Adressen**, keine Personalnummern in Log-Texten; die Person nur pseudonym als
  `person_id` (UUID)
- **keine IP-Adressen in der API**; nginx führt sie im Access-Log (Betrieb, Missbrauch), Aufbewahrung regelt der Betrieb
- Im Änderungsprotokoll sind Spalten auf `_hash` maskiert (`docs/database/foundation.md`)

Für Entwickler: Kontext als Array übergeben, nie in den Text einbauen (`$logger->info('Access: signed in', ['person' =>
$id])`), damit JSON-Felder entstehen und nichts versehentlich im Text landet.

## 5. Vertrag in der REST-API (OpenAPI)

Steht in `/api/docs` und damit in den generierten Typen von Mobile und Office (`RequestIdOpenApiFactory`):

- jede Operation: optionaler Parameter `X-Request-Id` (Header, Muster wie oben)
- jede Antwort: Header `X-Request-Id`
- jede Fehlerantwort ohne eigenes Schema: `application/problem+json` mit Schema **`Problem`** (`type`, `title`,
  `status`, `detail`, `code`, `requestId`, bei Bedarf `remainingAttempts`, `lockedUntil`)
- die Schemas `Error` und `ConstraintViolation` von API Platform haben zusätzlich `requestId`
- jede Operation dokumentiert `500` (Fehler mit `requestId`, die der Nutzer nennt)

## 6. Fehler suchen (Ablauf)

1. Fehler-ID vom Nutzer (Office) oder aus der Browser-Konsole nehmen.
2. `grep <id> log/access.log`: Kam der Aufruf an, mit welchem Status, wie lange?
3. `grep <id> api/var/log/dev.log` bzw. in prod per SSH `grep '"request_id":"<id>"' tempo-api/var/log/*.log`:
   Ausnahme mit Stacktrace, Person, Kanal.
4. Bei Datenfragen: `SELECT * FROM audit.entry WHERE request_id = '<id>'` (wer hat was geändert, mit Grund).

## 7. Später: Telemetrie mit OpenTelemetry

Nicht gebaut, aber vorbereitet: Die Request-ID entspricht dem Trace eines Aufrufs. Kommt ein Collector (z. B. auf der
On-Prem-VM, `tempo-hm8.3`), übernimmt die API zusätzlich den W3C-Header `traceparent` und schreibt `trace_id` in
`extra`; die JSON-Log-Dateien gehen dann in denselben Collector. Kennzahlen (Antwortzeiten, Fehlerquote) lassen
sich schon heute aus dem Kanal `request` auswerten (`status`, `duration_ms`, `route`).

## Dateien

| Teil | Datei |
|---|---|
| Request-ID, Header, `requestId` in Fehlern | `api/src/System/Infrastructure/Observability/{RequestId,RequestIdHolder,RequestIdListener}.php` |
| Log-Felder, Eintrag je Aufruf | `…/Observability/{LogContextProcessor,RequestLogListener}.php`, `api/config/packages/monolog.yaml` |
| Datenbank | `…/Database/RequestContext.php` (`app.request_id`, `application_name`), Spalte `audit.entry.request_id` |
| OpenAPI | `api/src/System/Infrastructure/OpenApi/RequestIdOpenApiFactory.php` |
| nginx | `docker/nginx/conf/nginx.conf`, `default.conf` |
| Mobile, Office | `{pwa,office}/src/api/requestId.ts`, `src/auth/api.ts`, `pwa/src/api/client.ts` |
| Tests | `api/tests/System/Observability/` |
