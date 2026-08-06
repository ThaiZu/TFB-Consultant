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

{"decision":"NEEDS_FIXES","summary":"Audyt wykazał jedno blokujące znalezisko: aktywny widok nadal lokalnie decyduje, czy użytkownik może wykonać walidację recenzji, zamiast pozostawić tę decyzję API. Pozostałe sprawdzone testy i lintowanie przeszły poprawnie.","findings":[{"id":"AUD-12-001","severity":"MEDIUM","file":"src/app/Views/checklist/shop_tasks.twig","line":26,"description":"Widoczność akcji walidacji jest nadal uzależniona od lokalnego warunku JWT `current_user.app in ['OWNER', 'ADMIN']`. To pozostawia lokalną walidację właściciela i może całkowicie odciąć uprawnionego użytkownika od endpointu API, gdy token nie zawiera claimu `app` albo używa innej wartości roli.","evidence":"Middleware zapisuje `app` wyłącznie z opcjonalnego claimu JWT (`(string)($claims['app'] ?? '')`) w src/app/Http/Middleware/AuthMiddleware.php:38, a widok renderuje przycisk tylko dla dwóch lokalnie zakodowanych wartości w src/app/Views/checklist/shop_tasks.twig:26. Trasa i kontroler nie mają własnego wymagania uprawnienia; docelowa autoryzacja powinna być rozstrzygana przez API.","reproduction":"Zaloguj użytkownika z poprawnym tokenem i uprawnieniem API do walidacji, ale bez claimu `app` (lub z wartością inną niż OWNER/ADMIN). Otwórz `/checklists/shops/{shopId}/tasks?from=2026-07-01&to=2026-07-01` dla zadania z `review_id` i pustym `admin_validated_at`. Renderowany HTML nie zawiera przycisku `.review-validate`, więc aktywny ekran nie wywoła `POST /checklists/shops/{shopId}/reviews/{reviewId}/validate`.","expected_behavior":"Panel nie powinien lokalnie ustalać prawa do walidacji na podstawie własnej listy ról. Powinien opierać widoczność na jawnej fladze uprawnienia dostarczonej przez kontrakt API albo pozwolić API autorytatywnie obsłużyć próbę walidacji i zwrócić 403.","recommendation":"Usuń lokalny warunek oparty na `current_user.app` albo zastąp go polem capability zwracanym przez endpoint T9/API. Dodaj test widoku i ścieżki kontrolera dla tokenu bez `app`, potwierdzający brak lokalnego blokowania oraz obsługę odpowiedzi API 403."}],"tests":[{"command":"php tests/run.php","status":"PASS","details":"ClaimServiceTest, ClaimRepositoryTest, ClaimControllerIntegrationTest, ChecklistIntegrationTest, MonthlyPnlIntegrationTest, ShopListPnlIntegrationTest i ApiClientCacheTest: PASS."},{"command":"git diff --check a2393efabb203a94793dd5788d74d348ddee14d6","status":"PASS","details":"Brak błędów whitespace w diffie."},{"command":"php -l dla zmodyfikowanych i nieśledzonych plików PHP","status":"PASS","details":"Wszystkie sprawdzone pliki PHP nie zawierają błędów składni."},{"command":"PHP-DI: instancjonowanie DashboardController","status":"PASS","details":"Kontener poprawnie utworzył DashboardController. Środowisko tylko do odczytu zgłosiło ostrzeżenie o niemożności zapisu sesji, bez wpływu na wynik instancjonowania."}],"residual_risks":["Endpointy zewnętrznego API nie były wywoływane przeciw produkcji; ich rzeczywista dostępność i kontrakt pozostają poza możliwym do bezpiecznego zweryfikowania zakresem audytu."]}

# Informacje wykonawcze

Repozytorium: `/home/szymon/projects/apps/tfbuddy/consultant-task-12`

Commit bazowy: `a2393efabb203a94793dd5788d74d348ddee14d6`

To jest iteracja naprawcza numer 3 z maksymalnie 3.

Napraw wszystkie potwierdzone znaleziska CRITICAL, HIGH i MEDIUM.
Po poprawkach uruchom polecenia z pliku:

/home/szymon/projects/apps/tfbuddy/codex-supervisor/tasks/tests-consultant-task-12.sh

Nie twórz commita. Nie uruchamiaj subagentów. Pozostaw zmiany w worktree.
