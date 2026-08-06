Naprawiono oba potwierdzone problemy średnie.

- AUD-001 → FIXED: błędne odpowiedzi logowania zachowują teraz zdekodowane body API, więc `MEMBERSHIP_INACTIVE` i `ACCOUNT_DISABLED` docierają do `LoginRepository` oraz widoku.
- AUD-002 → FIXED: `DELETE` nie wysyła już JSON body ani nagłówka `Content-Type`; dotyczy usuwania notatek i komentarzy.

Dodano testy regresyjne w [ApiClientCacheTest.php](/home/szymon/projects/apps/tfbuddy/consultant-task-12/tests/Unit/Http/ApiClientCacheTest.php).

Weryfikacja przeszła:

- `php tests/run.php`
- `/home/szymon/projects/apps/tfbuddy/codex-supervisor/tasks/tests-consultant-task-12.sh`
- `git diff --check a2393efabb203a94793dd5788d74d348ddee14d6`

Nie utworzono commitu ani nie zmieniano sekretów.