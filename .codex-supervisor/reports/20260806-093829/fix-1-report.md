Naprawiono potwierdzone znalezisko.

- `T12-CLAIM-001` → **FIXED**
  - Błąd batch endpointu reklamacji zachowuje teraz `error` i `code`.
  - Serwis przekazuje błąd do kontrolera bez retry/fan-outu.
  - Widok pokazuje alert błędu zamiast zwykłego stanu pustego.
  - Dodano testy repozytorium, kontrolera i renderowania widoku.

Weryfikacja zakończona powodzeniem:

- `php tests/run.php` — PASS
- `/home/szymon/projects/apps/tfbuddy/codex-supervisor/tasks/tests-consultant-task-12.sh` — PASS
- `git diff --check` — PASS

Nie utworzono commita ani nie zmieniano sekretów.