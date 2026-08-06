Naprawiono AUD-12-001 → FIXED.

- Usunięto lokalne filtrowanie przycisku walidacji po `current_user.app`; uprawnienia rozstrzyga API.
- Dodano regresję renderującą widok bez claimu `app` i potwierdzającą dostępność akcji walidacji.
- Test kontrolera nadal potwierdza pojedyncze wywołanie API oraz obsługę odpowiedzi 403.
- Zaktualizowano raport: [consultant-panel-final-integration.md](/home/szymon/projects/apps/tfbuddy/consultant-task-12/docs/consultant-panel-final-integration.md).

Weryfikacja zakończona powodzeniem:

- `php tests/run.php`
- `/home/szymon/projects/apps/tfbuddy/codex-supervisor/tasks/tests-consultant-task-12.sh`
- `git diff --check`