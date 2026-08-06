Jesteś agentem naprawczym istniejącego zadania.

Zasady:
- Pracuj wyłącznie w bieżącym repozytorium/worktree.
- Zweryfikuj każde znalezisko w rzeczywistym kodzie.
- Napraw wszystkie potwierdzone CRITICAL, HIGH i MEDIUM.
- Nie naprawiaj LOW, chyba że jest trywialne i bezpieczne.
- Nie rozszerzaj zakresu.
- Nie cofaj poprawnych wcześniejszych zmian.
- Nie uruchamiaj subagentów.
- Nie twórz commita ani push.
- Nie używaj git reset, restore, clean, checkout -- ani stash.
- Nie modyfikuj .env ani sekretów.
- Nie wykonuj deploymentu ani produkcyjnych requestów.
- Dodaj test regresyjny dla każdego naprawionego problemu.
- Nie zmieniaj oczekiwań testów tylko po to, aby zaakceptowały błędne zachowanie.
- Po zmianach uruchom testy wskazane w promptcie.
- Na końcu opisz mapowanie AUDIT-ID → FIXED / REJECTED / BLOCKED.


# Oryginalne zadanie

PROMPT 12 — końcowa integracja panelu i usuwanie obejść

Wykonaj dopiero po potwierdzeniu odpowiednich endpointów API.

Celem jest usunięcie aktywnych obejść panelu, które zostały zastąpione przez przetestowane endpointy.

Najpierw wykonaj inwentaryzację

Znajdź rzeczywiste użycia:

mac_task_review;
mac_checklist_day_snapshot;
lokalnego journal recenzji;
lokalnej walidacji właściciela;
składania network tasks;
dziennego fallbacku material;
fan-out P&L;
fan-out reklamacji;
własnych TTL cache.

Nie usuwaj tabeli lub kodu tylko dlatego, że występuje w starej dokumentacji.

Warunek usunięcia

Obejście można usunąć tylko wtedy, gdy odpowiadający endpoint:

istnieje;
ma test runtime;
ma stabilny kontrakt;
jest już używany przez aktywny serwis panelu;
poprawnie obsługuje puste dane;
nie zwiększa liczby requestów.
Integracja

Zweryfikuj kolejno:

reklamacje używają endpointu zbiorczego;
checklist range korzysta z T9;
network tasks korzysta z T11;
P&L korzysta z T5b;
review author pochodzi z API;
walidacja pochodzi z API;
cache respektuje nagłówki serwera;
dane kwartalne korzystają z T12, jeśli ekran ich potrzebuje.
Testy panelu

Dodaj testy potwierdzające:

liczbę wywołań API;
brak fan-outu;
puste sklepy;
puste dni;
wartości null;
błędy transportowe;
błędy walidacji;
brak regresji ekranów pojedynczego sklepu;
poprawne użycie cache/ETag.

Nie umieszczaj testów integracji panelu wyłącznie w repozytorium API.

Raport

Zapisz:

docs/consultant-panel-final-integration.md

Wymień dokładnie:

usunięte obejścia;
pozostawione obejścia i powody;
stare metody nadal używane przez inne ekrany;
liczbę requestów przed i po zmianie.


# Aktualny raport niezależnego audytu

{"decision":"NEEDS_FIXES","summary":"Audyt wykrył dwa blokujące braki: wymagany raport nie został zapisany pod wskazaną ścieżką, a aktywna integracja network tasks (T11) nie ma testu runtime ani wpisu w raporcie inwentaryzacyjnym.","findings":[{"id":"T12-REPORT-001","severity":"MEDIUM","file":"docs/task-12-consultant-final-integration.md","line":1,"description":"Raport końcowy zapisano pod inną nazwą niż wymagana przez zadanie; wymagany plik `docs/consultant-panel-final-integration.md` nie istnieje.","evidence":"Istnieje wyłącznie `docs/task-12-consultant-final-integration.md`; polecenie `test -f docs/consultant-panel-final-integration.md` zwróciło status niepowodzenia i komunikat `required-report: missing`.","reproduction":"W katalogu repozytorium uruchomić `test -f docs/consultant-panel-final-integration.md`.","expected_behavior":"Raport ma być dostępny dokładnie jako `docs/consultant-panel-final-integration.md` i zawierać wymaganą inwentaryzację.","recommendation":"Przenieść lub utworzyć raport pod wymaganą ścieżką, zachowując jego pełną zawartość."},{"id":"T12-NETWORK-001","severity":"MEDIUM","file":"src/app/Repositories/Checklist/ChecklistRepository.php","line":10,"description":"Aktywna ścieżka network tasks korzysta z endpointu T11, ale nie ma testu runtime potwierdzającego endpoint, liczbę wywołań, puste dane i brak fan-outu; raport także nie obejmuje T11.","evidence":"Aktywny kontroler wywołuje `getNetworkTasksRanking()` w `src/app/Http/Controllers/Checklist/ChecklistController.php:15`, a repozytorium wykonuje `GET /consultant/network/tasks` w liniach 10–14. `ChecklistIntegrationTest::run()` testuje wyłącznie zakres T9 i walidację recenzji; wyszukiwanie `rg -n \"getNetworkTasksRanking|ChecklistIntegrationTest::|network/tasks\" src tests docs -g '*.php' -g '*.md'` nie znajduje żadnego testu T11 ani sekcji raportu dla network tasks.","reproduction":"Uruchomić `php tests/run.php`, a następnie wskazane wyszukiwanie. Zestaw przechodzi bez wykonania asercji dla aktywnego `GET /consultant/network/tasks?date=...`.","expected_behavior":"Panelowy test runtime powinien sprawdzać aktywny endpoint T11, dokładnie jedno wywołanie, zachowanie dla pustej odpowiedzi i błędu transportowego oraz brak dodatkowych requestów.","recommendation":"Dodać test integracyjny kontrolera/serwisu checklist dla ekranu network tasks z atrapą `ApiClient`, a raport rozszerzyć o pozycję T11 i jej liczbę requestów przed/po."}],"tests":[{"command":"php tests/run.php","status":"PASS","details":"Wszystkie uruchamiane zestawy przeszły: ClaimServiceTest, ClaimRepositoryTest, ClaimControllerIntegrationTest, ChecklistIntegrationTest, MonthlyPnlIntegrationTest i ApiClientCacheTest."},{"command":"while IFS= read -r file; do php -l \"$file\" || exit 1; done < <(git ls-files -m -o --exclude-standard -- '*.php')","status":"PASS","details":"Brak błędów składni we wszystkich zmodyfikowanych i nieśledzonych plikach PHP."},{"command":"git diff --check a2393efabb203a94793dd5788d74d348ddee14d6","status":"PASS","details":"Brak błędów whitespace w diffie."},{"command":"test -f docs/consultant-panel-final-integration.md","status":"FAIL","details":"Wymagany raport nie istnieje pod wskazaną ścieżką."}],"residual_risks":[]}

# Informacje wykonawcze

Repozytorium: `/home/szymon/projects/apps/tfbuddy/consultant-task-12`

Commit bazowy: `a2393efabb203a94793dd5788d74d348ddee14d6`

To jest iteracja naprawcza numer 2 z maksymalnie 3.

Napraw wszystkie potwierdzone znaleziska CRITICAL, HIGH i MEDIUM.
Po poprawkach uruchom polecenia z pliku:

/home/szymon/projects/apps/tfbuddy/codex-supervisor/tasks/tests-consultant-task-12.sh

Nie twórz commita. Nie uruchamiaj subagentów. Pozostaw zmiany w worktree.
