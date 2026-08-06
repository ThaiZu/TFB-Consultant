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

{"decision":"NEEDS_FIXES","summary":"Aktywny widok pojedynczego sklepu utracił kontekst sklepu przy przejściu do P&L: każdy przycisk prowadzi do zbiorczego P&L całego zakresu uprawnień.","findings":[{"id":"T12-PNL-SINGLE-SHOP-REGRESSION","severity":"MEDIUM","file":"src/app/Views/shop/list.twig","line":31,"description":"Przycisk P&L każdej karty sklepu kieruje do identycznego URL `/dashboard/pnl`, bez `shop.id`. Widok docelowy renderuje wszystkie sklepy z odpowiedzi T5b, więc kliknięcie P&L konkretnego sklepu nie pokazuje już danych tego sklepu.","evidence":"`shop/list.twig:31` buduje `href=\"{{ ROOT }}/dashboard/pnl\"` wewnątrz pętli `for shop in shops`. `DashboardController::monthlyPnl()` przekazuje wyłącznie `from` i `to` do `MonthlyPnlService` (src/app/Http/Controllers/Dashboard/DashboardController.php:28-33), a `monthly_pnl.twig:8` iteruje po `data.shops`, bez filtra wybranego sklepu.","reproduction":"Otwórz `/shops` z co najmniej dwoma sklepami i kliknij ikonę P&L przy dowolnym z nich. URL pozostanie `/dashboard/pnl`; odpowiedź T5b z dwoma sklepami zostanie wyrenderowana jako dwie karty, niezależnie od klikniętego sklepu.","expected_behavior":"Migracja na zbiorczy T5b powinna zachować ekran pojedynczego sklepu, np. przekazać identyfikator wybranego sklepu i odfiltrować już pobrany batch lokalnie, bez dodatkowego żądania.","recommendation":"Dodaj kontekst wybranego sklepu do linku i bezpieczne filtrowanie odpowiedzi T5b w kontrolerze/widoku; rozszerz test panelu o kliknięcie/parametr pojedynczego sklepu oraz asercję, że wynik zawiera tylko jego dane."}],"tests":[{"command":"php tests/run.php","status":"PASS","details":"Przeszły: ClaimServiceTest, ClaimRepositoryTest, ClaimControllerIntegrationTest, ChecklistIntegrationTest, MonthlyPnlIntegrationTest, ShopListPnlIntegrationTest i ApiClientCacheTest."},{"command":"git diff --check a2393efabb203a94793dd5788d74d348ddee14d6","status":"PASS","details":"Brak błędów whitespace w pełnym diffie."},{"command":"find src public tests docs -type f \\( -name '*.php' -o -name '*.twig' -o -name '*.md' \\) -print0 | xargs -0 -n 1 php -l","status":"PASS","details":"Brak błędów składni w sprawdzonych plikach, w tym nieśledzonych PHP."},{"command":"git status --short && git ls-files --others --exclude-standard","status":"PASS","details":"Sprawdzono zmodyfikowane i nieśledzone pliki, w tym raport oraz nowe repozytoria, serwisy, testy i cache."}],"residual_risks":["Nie uruchamiano żądań do produkcyjnego API ani testów modyfikujących dane."]}

# Informacje wykonawcze

Repozytorium: `/home/szymon/projects/apps/tfbuddy/consultant-task-12`

Commit bazowy: `a2393efabb203a94793dd5788d74d348ddee14d6`

To jest iteracja naprawcza numer 2 z maksymalnie 3.

Napraw wszystkie potwierdzone znaleziska CRITICAL, HIGH i MEDIUM.
Po poprawkach uruchom polecenia z pliku:

/home/szymon/projects/apps/tfbuddy/codex-supervisor/tasks/tests-consultant-task-12.sh

Nie twórz commita. Nie uruchamiaj subagentów. Pozostaw zmiany w worktree.
