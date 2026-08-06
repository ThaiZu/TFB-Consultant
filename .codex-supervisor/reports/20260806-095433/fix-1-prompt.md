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

{"decision":"NEEDS_FIXES","summary":"Wykryto regresje aktywnego klienta HTTP poza zakresem nowych ekranów; testy panelu przechodzą, ale nie pokrywają tych ścieżek.","findings":[{"id":"AUD-001","severity":"MEDIUM","file":"src/core/Http/ApiClient.php","line":96,"description":"Refaktoryzacja loginu usuwa treść odpowiedzi API dla każdego statusu innego niż 2xx. W rezultacie aktywny ekran logowania traci kody błędów, np. MEMBERSHIP_INACTIVE i ACCOUNT_DISABLED, które wcześniej były przekazywane do widoku.","evidence":"login() zwraca tylko $response['data']; writeResponse() ustawia data wyłącznie dla 200/201/204 (linie 128-135). Dla 4xx JSON z error_code trafia do $decoded, ale nie jest zwracany. LoginRepository::login() oczekuje $response['error_code'] (src/app/Repositories/Auth/LoginRepository.php:17-27), a widok rozróżnia te kody (src/app/Views/auth/login.twig:149-171).","reproduction":"Uruchom bez połączenia z produkcją ApiClient z transportem zwracającym status 422 i body {\"error_code\":\"MEMBERSHIP_INACTIVE\"}; $api->login('/consultant/auth/login', []) zwraca NULL. W stanie bazowym metoda dekodowała i zwracała body niezależnie od statusu.","expected_behavior":"Błędy logowania powinny nadal przekazywać body API, w tym error_code, do LoginRepository i widoku.","recommendation":"Zachowaj odrębną obsługę loginu albo zwracaj z writeResponse() zdekodowane body również dla błędów, bez zmiany kontraktu login(). Dodaj test dla 4xx z MEMBERSHIP_INACTIVE i ACCOUNT_DISABLED."},{"id":"AUD-002","severity":"MEDIUM","file":"src/core/Http/ApiClient.php","line":103,"description":"DELETE przestał zachowywać dotychczasowy kontrakt żądania: wysyła JSON-owe body [] i nagłówek Content-Type: application/json. Dotyczy aktywnego usuwania notatek i komentarzy.","evidence":"delete() deleguje do send() (linie 103 i 117-125), a send() zawsze dokleja Content-Type i serializuje domyślne [] do body. Bazowa implementacja delete() wysyłała tylko metodę DELETE oraz getHeaders(), bez body i Content-Type. Aktywne wywołania są w src/app/Repositories/Note/NoteRepository.php:50-53 i 89-92.","reproduction":"Utwórz ApiClient z transportem rejestrującym argumenty i wywołaj delete('/consultant/notes/4'). Obecnie transport otrzymuje metodę DELETE, nagłówek Content-Type: application/json oraz body [] zamiast body null i braku tego nagłówka.","expected_behavior":"Istniejące endpointy DELETE powinny otrzymywać taki sam beztreściowy request jak przed zmianą, chyba że ich kontrakt jawnie wymaga JSON body.","recommendation":"Obsłuż DELETE osobno w send(): nie dodawaj Content-Type ani CURLOPT_POSTFIELDS, gdy metoda nie ma payloadu. Dodaj test kontraktu DELETE dla notatki i komentarza."}],"tests":[{"command":"git diff --check a2393efabb203a94793dd5788d74d348ddee14d6","status":"PASS","details":"Brak błędów whitespace w diffie."},{"command":"php tests/run.php","status":"PASS","details":"ClaimServiceTest, ClaimRepositoryTest, ClaimControllerIntegrationTest, ChecklistIntegrationTest, MonthlyPnlIntegrationTest, ShopListPnlIntegrationTest i ApiClientCacheTest przeszły."},{"command":"find src public tests docs -type f -name '*.php' -print0 | xargs -0 -n1 php -l","status":"PASS","details":"Wszystkie sprawdzone pliki PHP są poprawne składniowo."}],"residual_risks":["Nie ma testów regresji dla błędnych odpowiedzi logowania ani dla beztreściowego kontraktu DELETE.","Nie uruchomiono testów przeciw produkcyjnemu API ani testów modyfikujących dane produkcyjne."]}

# Informacje wykonawcze

Repozytorium: `/home/szymon/projects/apps/tfbuddy/consultant-task-12`

Commit bazowy: `a2393efabb203a94793dd5788d74d348ddee14d6`

To jest iteracja naprawcza numer 1 z maksymalnie 3.

Napraw wszystkie potwierdzone znaleziska CRITICAL, HIGH i MEDIUM.
Po poprawkach uruchom polecenia z pliku:

/home/szymon/projects/apps/tfbuddy/codex-supervisor/tasks/tests-consultant-task-12.sh

Nie twórz commita. Nie uruchamiaj subagentów. Pozostaw zmiany w worktree.
