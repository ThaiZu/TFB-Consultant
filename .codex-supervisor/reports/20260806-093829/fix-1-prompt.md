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

{"decision":"NEEDS_FIXES","summary":"Audyt zakończony. Aktywne trasy, T9, T5b, ETag/cache/304 i walidacja recenzji są podłączone oraz testy przechodzą, ale obsługa błędu transportowego dla reklamacji zbiorczych maskuje awarię jako pustą listę.","findings":[{"id":"T12-CLAIM-001","severity":"MEDIUM","file":"src/app/Repositories/Claim/ClaimRepository.php","line":29,"description":"Błąd transportowy/HTTP batch endpointu reklamacji jest tracony. Ekran `shop_id=all` pokazuje wtedy komunikat „Brak reklamacji dla wybranych filtrów”, identyczny jak dla poprawnej pustej odpowiedzi.","evidence":"`getClaimsForShops()` dla `success=false` zwraca bezwarunkowo `['shops' => []]`. `ClaimService::getClaimsForAllShops()` zamienia to na pustą tablicę, a `ClaimController::index()` nie dostaje ani nie przekazuje błędu do widoku. Istniejący test transport failure sprawdza wyłącznie pustą listę.","reproduction":"Otworzyć `/claims?shop_id=all` przy niedostępnym API lub odpowiedzi HTTP 5xx dla `GET /consultant/shops/material-complaints?status=NEW`. Zostanie wykonany jeden request batch, lecz UI wyświetli stan pusty zamiast błędu.","expected_behavior":"Prawidłowo pusta odpowiedź i nieudane pobranie powinny być rozróżnialne; awaria powinna trafić do danych widoku i komunikatu błędu, przy zachowaniu jednego requestu batch.","recommendation":"Zachować `error`/`code` z `ApiClient` w repozytorium i serwisie, dodać go do `$this->errors` w `ClaimController`, wyrenderować alert w `claim/index.twig` oraz rozszerzyć test kontrolera o asercję komunikatu błędu."}],"tests":[{"command":"php tests/run.php","status":"PASS","details":"Uruchomiono wszystkie wykryte zestawy: ClaimServiceTest, ClaimRepositoryTest, ClaimControllerIntegrationTest, ChecklistIntegrationTest, MonthlyPnlIntegrationTest, ApiClientCacheTest."},{"command":"find tests -type f -name '*.php' -print","status":"PASS","details":"Wykryto 8 plików PHP testów/bootstrapu/runnera; wszystkie zestawy testowe są wpisane do tests/run.php."},{"command":"for file in $(git diff --name-only -- '*.php'); do php -l \"$file\" || exit 1; done","status":"PASS","details":"Brak błędów składni w zmienionych plikach PHP."},{"command":"git diff --check","status":"PASS","details":"Brak błędów whitespace."},{"command":"php -r '... FastRoute dispatch ...'","status":"PASS","details":"Potwierdzono aktywne mapowanie tras dashboard/pnl, checklist range, walidacji recenzji i reklamacji."}],"residual_risks":["Diff zawiera oczekiwane pliki zadania oraz raport; nie wykryto zmian .env ani sekretów."]}

# Informacje wykonawcze

Repozytorium: `/home/szymon/projects/apps/tfbuddy/consultant-task-12`

Commit bazowy: `a2393efabb203a94793dd5788d74d348ddee14d6`

To jest iteracja naprawcza numer 1 z maksymalnie 3.

Napraw wszystkie potwierdzone znaleziska CRITICAL, HIGH i MEDIUM.
Po poprawkach uruchom polecenia z pliku:

/home/szymon/projects/apps/tfbuddy/codex-supervisor/tasks/tests-consultant-task-12.sh

Nie twórz commita. Nie uruchamiaj subagentów. Pozostaw zmiany w worktree.
