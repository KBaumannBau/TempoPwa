# Aufgaben mit Beads (`bd`)

Offene Arbeit für den ganzen Stack (Tempo Mobile `pwa/`, Tempo Office `office/`, API `api/`, Deployment) steht in
**Beads**, einem Issue-Tracker im Repo, gemacht für die Arbeit mit Agents (`bd`, <https://github.com/steveyegge/beads>).
Eingerichtet am 11.12.2026 mit `bd` 1.3.4.

## Was wo steht (kein doppelter Stand)

Die Phasen des Gesamtplans ([`roadmap.md`](roadmap.md)) sind Epics, ihre Arbeitspakete Kinder davon
(`bd list` zeigt den Baum). Die Reihenfolge begründet `roadmap.md`, den Stand führt nur Beads.

| | `docs/porting-status.md` | Beads |
|---|---|---|
| Inhalt | **Inventar**: alle Bildschirme und Ketten aus TempoVibe, Tabellen und Aktionen je Kette | **Arbeit**: was als Nächstes getan wird, wer dran ist, was wovon abhängt |
| Körnung | ein Bildschirm je Zeile | ein Arbeitspaket (oft mehrere Bildschirme oder ein Querschnittsthema wie Deploy, RLS, 2. Faktor) |
| Status | `[ ]` / `[~]` / `[x]` je Bildschirm | `open` / `in_progress` / `blocked` / `closed` |
| Gilt als | Abnahme: „hängt an der API und ist gegen die Demo durchgeklickt“ | Planung und Fortschritt |

Regeln:

1. **Nicht jeden Bildschirm als Issue anlegen.** Die Liste der Bildschirme bleibt in `porting-status.md`. Ein Issue
   entsteht erst, wenn ein Paket angefangen oder geplant wird, und nennt den Abschnitt bzw. die Zeile dort.
2. **Abschließen in einem Zug:** Wer ein Issue schließt, das Bildschirme fertig macht, hakt sie im selben Change in
   `porting-status.md` ab (`[x]`). Dann stimmen beide.
3. **Querschnittsthemen** (Deploy, Datenbank-Grundlage, Fußzeilen, Infrastruktur) stehen nur in Beads.
4. **Entscheidungen** werden als Issue vom Typ `decision` gesammelt; das Ergebnis kommt in ein ADR oder in
   `CLAUDE.md`, dann wird das Issue geschlossen. Die „Klären“-Kästen in `porting-status.md` verweisen auf das Issue.
5. Die Schritte eines ADR (z. B. ADR 0005, Plan) werden als Kinder eines Epics angelegt; das ADR bleibt die
   Begründung, Beads der Stand.

## Labels

`mobile` (PWA, `pwa/`), `office` (`office/`), `api` (`api/`), `infra` (Docker, Mittwald, GitHub Actions).

## Befehle

```bash
bd ready                      # was ohne offene Abhängigkeit angefangen werden kann
bd list                       # alle offenen Issues (Baum mit Epics)
bd show tempo-6tm             # Details
bd create "Titel" -t task -p 2 -l office -d "…" [--parent tempo-6tm] [--deps tempo-xyz]
bd update tempo-6tm.1 --claim # übernehmen (in_progress)
bd close tempo-6tm.1 --reason "…"
bd prime                      # Kurzanleitung für Agents
```

Typen: `epic`, `feature`, `task`, `bug`, `decision`. Priorität `0` (dringend) bis `4`, Standard `2`.

## Speicher, Git und Abgleich

- Die Datenbank ist ein lokales Dolt (`.beads/embeddeddolt/`, ignoriert). Nach jedem Schreibbefehl exportiert `bd`
  den Stand nach **`.beads/issues.jsonl`** (`export.auto: true`). Diese Datei wird mit dem Code committet, so sieht
  man den Stand im Repo und im Diff. Der automatische Export hinkt bei vielen Schreibbefehlen in kurzer Folge
  hinterher; vor dem Commit darum `bd export -o .beads/issues.jsonl` ausführen. Auf einem neuen Rechner: `bd init --from-jsonl` (liest `issues.jsonl`).
- **Kein Dolt-Remote, kein Push durch `bd`** (`no-push: true`). `bd init` hatte `origin` (GitHub) als Dolt-Remote
  eingetragen; das ist wieder entfernt. Die Warnung „no Dolt remote configured“ nach Schreibbefehlen ist darum
  erwartet. Abgleich zwischen Rechnern über einen Dolt-Remote wird erst eingerichtet, wenn er gebraucht wird.
- **Achtung, `bd` committet in Git:** `bd init` und `bd config unset sync.remote` legen selbst Git-Commits an.
  Commits macht in diesem Repo nur der Mensch. Nach solchen Befehlen `git log` prüfen und einen ungewollten Commit
  mit `git reset --mixed HEAD~1` zurücknehmen (die Dateien bleiben erhalten).
- Keine Git-Hooks und keine `AGENTS.md`: eingerichtet mit `--skip-hooks --skip-agents`; die Hinweise für Agents
  stehen in `CLAUDE.md`.
