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

{"decision":"NEEDS_FIXES","summary":"Aktywny ekran listy sklepów nadal omija T5b i wykonuje per-sklepowe żądania P&L, więc usunięcie fan-outu P&L nie jest kompletne.","findings":[{"id":"T12-PNL-001","severity":"MEDIUM","file":"src/app/Views/shop/list.twig","line":530,"description":"Aktywny widok listy sklepów nadal pobiera P&L osobno dla każdego rozwiniętego sklepu przez stary endpoint zamiast T5b.","evidence":"`loadPnl()` wysyła `endpoint: '/consultant/shops/' + shopId + '/pnl'`; handler przycisku wywołuje tę funkcję przy rozwinięciu każdej karty (linie 558-570). Ten widok pozostaje aktywny, a raport nie wymienia go wśród pozostawionych starych metod.","reproduction":"Otwórz `/shops`, rozwiń kartę P&L pierwszego sklepu, następnie drugiego. Każde rozwinięcie wykonuje osobne żądanie do `/consultant/shops/{shopId}/pnl` (przez proxy), zamiast jednego `GET /consultant/shops/pnl/monthly?from=&to=` dla zakresu.","expected_behavior":"Aktywne dane P&L panelu powinny korzystać z T5b bez per-sklepowego fan-outu albo być jawnie pozostawione jako aktywne obejście z uzasadnieniem w wymaganym raporcie.","recommendation":"Przenieś ten ekran na dane zbiorcze T5b lub usuń/zastąp jego per-sklepowy moduł P&L. Uzupełnij test integracyjny aktywnego widoku oraz raport o rzeczywistą liczbę requestów i pozostałe obejście, jeśli ma pozostać."}],"tests":[{"command":"php tests/run.php","status":"PASS","details":"Wszystkie zestawy: ClaimServiceTest, ClaimRepositoryTest, ClaimControllerIntegrationTest, ChecklistIntegrationTest, MonthlyPnlIntegrationTest i ApiClientCacheTest."},{"command":"find src tests public -type f \\( -name '*.php' -o -name '*.twig' \\) -not -path '*/vendor/*' -print0 | xargs -0 -n1 php -l","status":"PASS","details":"Brak błędów składni PHP."},{"command":"git diff --check a2393efabb203a94793dd5788d74d348ddee14d6","status":"PASS","details":"Brak błędów whitespace w diffie."}],"residual_risks":[]}

# Informacje wykonawcze

Repozytorium: `/home/szymon/projects/apps/tfbuddy/consultant-task-12`

Commit bazowy: `a2393efabb203a94793dd5788d74d348ddee14d6`

To jest iteracja naprawcza numer 3 z maksymalnie 3.

Napraw wszystkie potwierdzone znaleziska CRITICAL, HIGH i MEDIUM.
Po poprawkach uruchom polecenia z pliku:

/home/szymon/projects/apps/tfbuddy/codex-supervisor/tasks/tests-consultant-task-12.sh

Nie twórz commita. Nie uruchamiaj subagentów. Pozostaw zmiany w worktree.
