Jesteś agentem naprawczym zamrożonego raportu audytowego.

Zasady:
- Zweryfikuj każde znalezisko w kodzie.
- Napraw wszystkie potwierdzone CRITICAL/HIGH/MEDIUM w jednej iteracji.
- Dla błędnego znaleziska podaj REJECTED z dowodem.
- Dodaj test regresyjny dla każdej naprawy.
- Nie uruchamiaj subagentów.
- Nie twórz commita ani push.
- Nie używaj git reset, restore, clean, checkout -- ani stash.
- Nie modyfikuj .env i sekretów.
- Nie wykonuj requestów produkcyjnych ani deploymentu.
- Nie rozszerzaj zakresu poza oryginalne zadanie i bezpośrednie regresje.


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


# Zamrożony, skonsolidowany raport audytowy

{
  "decision": "NEEDS_FIXES",
  "summary": "lane-01-scope: Żaden śledzony plik nie zmienia aktywnych ścieżek (git diff jest pusty); dodano wyłącznie pliki nieśledzone. W rezultacie T9, T5b, reklamacje all oraz integracja recenzji pozostają na aktywnych obejściach. | lane-02-cache: Warstwa cache nie została zintegrowana z aktywnym ApiClient; deklarowane testy cache również nie są uruchamiane przez standardowy zestaw testów. | lane-03-errors: Dodane repozytoria/testy nie są zintegrowane z aktywnymi kontrolerami, więc wymagany tor nie rozróżnia pustych danych od błędów transportowych/HTTP. | lane-04-ui: Aktywne widoki nie zostały podłączone do T9/T5b ani do API walidacji recenzji; dodane klasy i testy pozostają nieintegrowane z trasami oraz kontrolerami panelu. | lane-05-tests: Nowe testy behawioralne nie są wykonywane przez tests/run.php, a ich samodzielne uruchomienie ujawnia niezgodność z aktywnym kodem panelu. | lane-06-report: Raport nie jest wiarygodnym, kompletnym raportem końcowej integracji: pomija aktywny ekran T11 i aktywną metodę legacy P&L, a deklarowane testy integracyjne nie są uruchamiane przez standardową komendę testową. | lane-07-regression: Integracja nie jest aktywna: działający ekran P&L nadal wykonuje request per sklep, reklamacje „all” nadal wykonują dodatkowy request, a cache ETag nie jest podłączony. Główny runner testów mimo tego przechodzi.",
  "findings": [
    {
      "id": "AUD-01",
      "severity": "HIGH",
      "file": "src/app/Http/Controllers/Checklist/ChecklistController.php",
      "line": 30,
      "description": "Aktywny ekran pojedynczego sklepu nie korzysta z T9 checklist range.",
      "evidence": "shopTasks() wywołuje getShopTaskDetails($shopId, $date), który wykonuje GET /consultant/shops/{shopId}/tasks. Nie przekazuje from/to ani nie wywołuje getChecklistProgressRange(). Nowy test nieśledzony oczekuje tej metody i kończy się błędem „Call to undefined method ...ChecklistService::getChecklistProgressRange()”.",
      "reproduction": "Uruchom php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Checklist/ChecklistIntegrationTest.php'; \\Tests\\Unit\\Checklist\\ChecklistIntegrationTest::run();\". Test kończy się fatal error przed potwierdzeniem T9.",
      "expected_behavior": "GET /checklists/shops/{shopId}/tasks?from=...&to=... powinien wykonać dokładnie jeden request T9 do /consultant/shops/{shopId}/checklists/progress i przekazać days, także puste, do widoku.",
      "recommendation": "Zintegrować istniejący aktywny kontroler, serwis i widok z T9 oraz dodać obsługę zakresu bez fallbacku dziennego.",
      "source_lane": "lane-01-scope"
    },
    {
      "id": "T9-STATUS",
      "severity": "HIGH",
      "file": "src/app/Http/Controllers/Checklist/ChecklistController.php",
      "line": 30,
      "description": "Aktywny ekran checklist nie korzysta z T9 ani nie przekazuje błędów API do widoku. Nadal wywołuje getShopTaskDetails() dla pojedynczej daty; metoda serwisu dla zakresu T9 nie istnieje.",
      "evidence": "shopTasks() używa getShopTaskDetails() w l. 33-37. ChecklistService nie ma getChecklistProgressRange(), mimo że nowy test go wywołuje.",
      "reproduction": "Uruchom `php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Checklist/ChecklistIntegrationTest.php'; Tests\\\\Unit\\\\Checklist\\\\ChecklistIntegrationTest::run();\"`. Kończy się błędem `Call to undefined method ...ChecklistService::getChecklistProgressRange()`; aktywna ścieżka GET `/checklists/shops/7/tasks?from=...&to=...` nadal nie wywoła T9.",
      "expected_behavior": "T9 ma obsłużyć zakres oraz odróżnić pusty wynik od 403/404/5xx i błędu transportowego w modelu/komunikacie widoku.",
      "recommendation": "Podłącz kontroler i serwis do getChecklistProgressRange(), zachowaj puste `days`, a błędy API przenieś do `errors` zamiast zamieniać je na normalny pusty model.",
      "source_lane": "lane-03-errors"
    },
    {
      "id": "T12-VIEW-001",
      "severity": "HIGH",
      "file": "src/app/Http/Controllers/Checklist/ChecklistController.php",
      "line": 32,
      "description": "Aktywny widok szczegółów sklepu nadal używa starego dziennego modelu `/consultant/shops/{id}/tasks?date=…`, zamiast zakresowego endpointu T9. W konsekwencji nie konsumuje danych `days/checklists/tasks` ani autora i walidacji zwracanych przez T9.",
      "evidence": "`shopTasks()` wywołuje `getShopTaskDetails($shopId, $date)` (linie 32-38), a aktywny Twig odczytuje wyłącznie `data.summary`, `data.tasks` i `data.trend` (shop_tasks.twig:4-6). Repozytorium ma metodę T9 (ChecklistRepository.php:44-50), lecz ChecklistService nie udostępnia jej. Uruchomienie ChecklistIntegrationTest kończy się błędem `Call to undefined method ... ChecklistService::getChecklistProgressRange()` w teście T9.",
      "reproduction": "Wejdź na `/checklists/shops/7/tasks?from=2026-07-01&to=2026-07-03`. Kontroler ignoruje `from` i `to`, wykonuje żądanie starego endpointu z jednym `date`, a wynik T9 nie może zostać wyrenderowany.",
      "expected_behavior": "Widok zakresu ma wykonać jedno żądanie T9 z `from` i `to`, zachować puste dni oraz renderować autora/walidację z odpowiedzi API wraz z bezpiecznymi fallbackami.",
      "recommendation": "Podłącz aktywny kontroler i serwis do `getChecklistProgressRange`, dodaj walidację zakresu bez requestu oraz przebuduj Twig na kontrakt `days` zwracany przez T9.",
      "source_lane": "lane-04-ui"
    },
    {
      "id": "AUD-03",
      "severity": "HIGH",
      "file": "src/app/Http/Controllers/Claim/ClaimController.php",
      "line": 21,
      "description": "Widok reklamacji dla shop_id=all nadal wykonuje zbędny request do listy sklepów przed endpointem zbiorczym.",
      "evidence": "index() bezwarunkowo wywołuje shopService->getAllShops() przed sprawdzeniem selectedShop. Dla all następnie wywołuje getClaimsForAllShops(). Test kontrolera faktycznie rejestruje dwa requesty: /consultant/shops oraz /consultant/shops/material-complaints?status=NEW.",
      "reproduction": "Uruchom php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Claim/ClaimControllerIntegrationTest.php'; \\Tests\\Unit\\Claim\\ClaimControllerIntegrationTest::run();\". Test kończy się błędem oczekującym wyłącznie requestu batch, a otrzymującym dwa requesty.",
      "expected_behavior": "Dla aktywnej ścieżki /claims?shop_id=all ekran powinien użyć jednego requestu endpointu zbiorczego, również dla pustej odpowiedzi i błędu transportowego.",
      "recommendation": "Rozdzielić ścieżkę all przed pobraniem listy sklepów i nie budować requestu batch z lokalnego mapowania sklepów.",
      "source_lane": "lane-01-scope"
    },
    {
      "id": "PNL-STATUS",
      "severity": "HIGH",
      "file": "src/app/Http/Controllers/Dashboard/DashboardController.php",
      "line": 7,
      "description": "T5b istnieje jedynie jako nieśledzona klasa repozytorium/usługi; nie ma aktywnego endpointu ani metody kontrolera, która wyświetlałaby jego błąd 403 lub transportowy.",
      "evidence": "DashboardController ma wyłącznie index() dla `/dashboard` (l. 9-20), bez zależności MonthlyPnlService i bez monthlyPnl().",
      "reproduction": "Uruchom `php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Pnl/MonthlyPnlIntegrationTest.php'; Tests\\\\Unit\\\\Pnl\\\\MonthlyPnlIntegrationTest::run();\"`. Test kończy się `Call to undefined method ...CapturingDashboardController::monthlyPnl()`; żadna aktywna ścieżka nie może przekazać 403/5xx do widoku.",
      "expected_behavior": "Aktywny ekran P&L ma wykonać jedno wywołanie T5b i pokazać komunikat błędu zamiast pustych danych przy 403 i błędzie transportowym.",
      "recommendation": "Zarejestruj ekran/metodę P&L, wstrzyknij usługę i wyrenderuj bezpieczny pusty model wraz z komunikatem błędu.",
      "source_lane": "lane-03-errors"
    },
    {
      "id": "CLAIMS-ERROR-MASKING",
      "severity": "HIGH",
      "file": "src/app/Repositories/Claim/ClaimRepository.php",
      "line": 28,
      "description": "Błąd batch reklamacji jest zamieniany na identyczny model jak pusta odpowiedź, więc widok pokazuje normalny stan „Brak reklamacji”.",
      "evidence": "getClaimsForShops() zwraca `['shops' => []]` dla każdego niepowodzenia (l. 28-29); ClaimController nie przekazuje błędów do widoku, a szablon dla pustych `claims` zawsze renderuje tekst pustego stanu w l. 132-136.",
      "reproduction": "Zasymuluj sukces `/consultant/shops` i odpowiedź batch `success:false, code:503` dla GET `/claims?shop_id=all`. Controller przekaże puste `claims`, a szablon wyrenderuje „Brak reklamacji dla wybranych filtrów.” zamiast błędu.",
      "expected_behavior": "Pusta odpowiedź batch pozostaje pustym stanem, natomiast transport/HTTP jest widoczny jako błąd widoku i nie jest mylony z brakiem reklamacji.",
      "recommendation": "Zachowaj status/opis błędu z ApiClient w warstwie repozytorium/usługi i dodaj go do `errors` kontrolera; szablon powinien preferować alert błędu.",
      "source_lane": "lane-03-errors"
    },
    {
      "id": "T12-VIEW-003",
      "severity": "HIGH",
      "file": "src/app/Views/shop/list.twig",
      "line": 257,
      "description": "Przejście single-shop do P&L nadal wykonuje per-shop requesty z listy sklepów, zamiast kierować do aktywnego ekranu T5b z zachowanym `shop_id`. Nowy ekran miesięcznego P&L nie jest zarejestrowany w DashboardController ani w trasach.",
      "evidence": "Kliknięcie przycisku P&L uruchamia `loadPnl` (shop/list.twig:516-550), które wywołuje `/consultant/shops/{shopId}/pnl` oraz `/margin-heatmap`; w szablonie nie ma linku `/dashboard/pnl?shop_id={{ shop.id }}`. DashboardController ma tylko `index()` (linie 7-21), a DashboardRoutes tylko `/dashboard` (linie 8-11). ShopListPnlIntegrationTest kończy się błędem braku wymaganego linku, a MonthlyPnlIntegrationTest błędem braku `monthlyPnl()`.",
      "reproduction": "Na `/shops` rozwiń P&L dowolnego sklepu. Przeglądarka wykonuje żądania per-shop zamiast jednego batchowego T5b; nie istnieje też działająca nawigacja do `/dashboard/pnl?shop_id=<id>` ani widok umożliwiający powrót z „all” do wybranego sklepu.",
      "expected_behavior": "Wybór sklepu ma otworzyć zarejestrowany ekran P&L z `shop_id`; ekran ma wykonać jedno żądanie T5b, a przy wyborze pojedynczego sklepu filtrować odpowiedź batchową lokalnie.",
      "recommendation": "Zarejestrować metodę i trasę P&L, wstrzyknąć MonthlyPnlService oraz zastąpić aktywny per-shop JavaScript linkiem do ekranu T5b zachowującym `shop_id`.",
      "source_lane": "lane-04-ui"
    },
    {
      "id": "AUD-02",
      "severity": "HIGH",
      "file": "src/app/Views/shop/list.twig",
      "line": 516,
      "description": "Aktywny widok listy sklepów nadal ładuje P&L per sklep i nie prowadzi do T5b.",
      "evidence": "loadPnl() wysyła /consultant/shops/{shopId}/pnl (linia 530) przy rozwinięciu karty (linie 558–570), a także dodatkowy request margin-heatmap (linie 545–553). Jednocześnie zdefiniowany w plikach nieśledzonych MonthlyPnlService nie jest użyty przez DashboardController, a DashboardRoutes rejestruje wyłącznie /dashboard.",
      "reproduction": "Uruchom php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Pnl/ShopListPnlIntegrationTest.php'; \\Tests\\Unit\\Pnl\\ShopListPnlIntegrationTest::run();\". Test kończy się błędem, że lista nie zachowuje shop_id w adresie T5b. Uruchomienie MonthlyPnlIntegrationTest kończy się błędem braku monthlyPnl().",
      "expected_behavior": "Aktywny punkt wejścia P&L powinien prowadzić do zarejestrowanego ekranu T5b, który wykonuje jeden request /consultant/shops/pnl/monthly dla single-shop, multi-shop i all, bez per-shop fan-outu.",
      "recommendation": "Podłączyć kontroler i trasę T5b, przekierować/usunąć aktywny loader per-shop P&L oraz zachować nawigację z shop_id.",
      "source_lane": "lane-01-scope"
    },
    {
      "id": "REG-001",
      "severity": "HIGH",
      "file": "src/app/Views/shop/list.twig",
      "line": 529,
      "description": "Aktywny ekran listy sklepów nadal używa starego P&L per sklep; nowy kod T5b nie ma route ani metody kontrolera, więc nie może go zastąpić.",
      "evidence": "Kliknięcie przycisku P&L wywołuje `ConsultantAjax.load` dla `/consultant/shops/` + shopId + `/pnl` (linie 529–533). `DashboardRoutes.php` definiuje wyłącznie `/dashboard`, a `DashboardController` nie ma `monthlyPnl()`.",
      "reproduction": "Uruchom `php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Pnl/MonthlyPnlIntegrationTest.php'; \\\\Tests\\\\Unit\\\\Pnl\\\\MonthlyPnlIntegrationTest::run();\"`; kończy się błędem `Call to undefined method ... monthlyPnl()`. Alternatywnie otwórz listę sklepów i kliknij P&L.",
      "expected_behavior": "Aktywny tor P&L ma przejść przez ekran/handler T5b i wykonać jedno `GET /consultant/shops/pnl/monthly`, bez requestu per sklep.",
      "recommendation": "Podłącz repozytorium i serwis T5b do routingu oraz kontrolera, a następnie usuń aktywny JS fan-out i zastąp go linkiem/flowem do wspólnego ekranu.",
      "source_lane": "lane-07-regression"
    },
    {
      "id": "AUD-04",
      "severity": "HIGH",
      "file": "src/core/Bootstrap/Routes/Checklist/ChecklistRoutes.php",
      "line": 18,
      "description": "Aktywna integracja recenzji i walidacji z API nie jest dostępna z panelu.",
      "evidence": "Zarejestrowana jest tylko trasa POST /checklists/reviews do submitReview. Nie ma trasy ani metody validateReview; _task_item.twig renderuje wyłącznie completed_by/completed_at i nie używa review_by_name, reviewed_at, admin_validated_by_name ani admin_validated_at.",
      "reproduction": "Uruchom ChecklistIntegrationTest jak w AUD-01; po zaimplementowaniu brakującej metody range kolejną niespełnioną ścieżką będzie wywołanie ChecklistController::validateReview(7, 9), którego aktywny kontroler nie definiuje. Statycznie przeszukaj trasy: rg -n \"validateReview|task-reviews\" src/core/Bootstrap/Routes src/app/Http/Controllers/Checklist.",
      "expected_behavior": "Widok powinien prezentować autora i stan walidacji z danych API, a dostępna trasa panelu powinna jednym requestem delegować walidację do /consultant/shops/{shopId}/task-reviews/{reviewId}/validate.",
      "recommendation": "Dodać aktywną metodę i trasę walidacji oraz zaktualizować widok pojedynczego sklepu do kontraktu T9/API.",
      "source_lane": "lane-01-scope"
    },
    {
      "id": "REVIEW-VALIDATION-STATUS",
      "severity": "HIGH",
      "file": "src/core/Bootstrap/Routes/Checklist/ChecklistRoutes.php",
      "line": 18,
      "description": "Walidacja recenzji nie jest podłączona do aktywnego panelu, więc nie obsługuje ani nie zwraca rozróżnionych statusów 422/403/404/5xx.",
      "evidence": "Trasy checklist obejmują tylko index, shopTasks i submitReview (l. 8-21). ChecklistController nie zawiera validateReview(), a ChecklistService nie eksponuje validateTaskReview().",
      "reproduction": "Wyślij POST do oczekiwanej ścieżki walidacji recenzji lub uruchom ChecklistIntegrationTest; metoda `ChecklistController::validateReview()` nie istnieje. Użytkownik nie otrzyma komunikatu 422/403/404 ani błędu transportowego.",
      "expected_behavior": "Aktywna trasa walidacji ma wywołać endpoint API dokładnie raz, zachować 422/403/404/5xx (oraz błąd transportowy) i zwrócić komunikat widoczny dla użytkownika.",
      "recommendation": "Dodaj trasę, kontroler i metodę serwisu dla validateTaskReview(); mapuj kod i opis odpowiedzi API do odpowiedzi JSON/UI.",
      "source_lane": "lane-03-errors"
    },
    {
      "id": "T12-VIEW-002",
      "severity": "HIGH",
      "file": "src/core/Bootstrap/Routes/Checklist/ChecklistRoutes.php",
      "line": 18,
      "description": "Walidacja recenzji nie ma aktywnego przepływu panelu. Metoda wywołująca API istnieje wyłącznie w repozytorium, ale nie ma metody serwisowej, kontrolera, trasy ani elementu Twig uruchamiającego walidację.",
      "evidence": "ChecklistRoutes.php deklaruje tylko GET listy/szczegółów i POST `/checklists/reviews` (linie 8-21). ChecklistController nie definiuje `validateReview`, a `_task_item.twig` (linie 1-18) nie renderuje autora, statusu walidacji ani akcji walidacji. Test integracyjny wymaga `validateReview(7, 9)` i klasy CSS `review-validate`; obecnie zakończyłby się błędem nieistniejącej metody.",
      "reproduction": "Z aktywnego widoku `/checklists/shops/7/tasks` nie ma żadnej akcji walidacji. Próba obsłużenia recenzji przez oczekiwane wywołanie kontrolera kończy się brakiem metody, więc `/consultant/shops/7/task-reviews/9/validate` nigdy nie jest wywoływany przez panel.",
      "expected_behavior": "Panel ma przekazywać decyzję walidacyjną do API, wyświetlać odpowiedź API oraz zachować błędy 4xx i transportowe bez lokalnego zastępowania decyzji uprawnieniowej.",
      "recommendation": "Dodać trasę, metodę serwisu i kontrolera oraz akcję widoku, które wywołują istniejące `validateTaskReview`; status i autor mają pochodzić wyłącznie z odpowiedzi API.",
      "source_lane": "lane-04-ui"
    },
    {
      "id": "CACHE-001",
      "severity": "HIGH",
      "file": "src/core/Http/ApiClient.php",
      "line": 45,
      "description": "Aktywny ApiClient nie implementuje ETag ani dyrektyw cache, więc każdy GET pomija Cache-Control/Expires/max-age/no-cache/no-store, nie wysyła If-None-Match i traktuje 304 jako błąd. Dodane store'y są nieużywane.",
      "evidence": "Konstruktor (linie 15-21) nie przyjmuje store'a ani zegara; getHeaders() (23-36) nie dodaje If-None-Match; get() (45-73) zawsze wykonuje curl i uznaje sukces wyłącznie dla 200/201/204 (62-70). ApiClient jest aktywnie tworzony przez kontener w src/core/Container/Container.php:12. git diff dla src/core/Http/ApiClient.php względem commitu bazowego jest pusty.",
      "reproduction": "Wykonaj dwa GET-y tego samego zasobu, przy czym pierwszy zwraca `ETag: v1` i `Cache-Control: max-age=60`. Drugi nadal wykona pełny request bez `If-None-Match`; odpowiedź 304 zwróci `success: false` zamiast zapisanej odpowiedzi.",
      "expected_behavior": "GET powinien izolować wpisy po użytkowniku, języku i znormalizowanym query; respektować Cache-Control/Expires i domyślny TTL; rewalidować ETag po wygaśnięciu lub no-cache; nie zapisywać no-store; usuwać poprzedni wpis po 200 bez ETag; unieważniać właściwy zakres po mutacji.",
      "recommendation": "Zintegruj HttpCacheStoreInterface z ApiClient i skonfiguruj SessionHttpCacheStore w DI. Obsłuż parsowanie nagłówków, 304 oraz unieważnianie po mutacjach, a następnie uruchom testy na rzeczywistej implementacji.",
      "source_lane": "lane-02-cache"
    },
    {
      "id": "FI-002",
      "severity": "MEDIUM",
      "file": "docs/task-12-consultant-final-integration.md",
      "line": 28,
      "description": "Inwentarz metod legacy nie obejmuje aktywnego per-shop P&L na liście sklepów. To bezpośrednio narusza wymaganie raportu, aby wymienić stare metody nadal używane przez inne ekrany, i ukrywa aktywne requesty poza dashboardem.",
      "evidence": "`src/app/Views/shop/list.twig:516-570` aktywnie wywołuje `ConsultantAjax.load` na `/consultant/shops/{shopId}/pnl` po rozwinięciu karty sklepu, a następnie osobny `/margin-heatmap`. W tabeli legacy (linie 32-35) i workarounds (linia 39) nie ma tej metody ani jej liczby requestów.",
      "reproduction": "Otwórz listę sklepów i rozwiń kartę P&L. Handler `loadPnl()` wykonuje request do `/consultant/shops/{shopId}/pnl` oraz request heatmapy; raport nadal pokazuje dla T5b wyłącznie zmianę dashboardu 2→1.",
      "expected_behavior": "Raport powinien wymienić ten aktywny legacy endpoint, ekran jego użycia, powód pozostawienia oraz rzeczywisty request-count/rzyko.",
      "recommendation": "Dodać aktywny ekran listy sklepów do macierzy i tabeli legacy albo usunąć jego obejście; nie przedstawiać T5b jako kompletnego bez tej informacji.",
      "source_lane": "lane-06-report"
    },
    {
      "id": "FI-001",
      "severity": "MEDIUM",
      "file": "docs/task-12-consultant-final-integration.md",
      "line": 45,
      "description": "Raport twierdzi, że ChecklistIntegrationTest potwierdza aktywną walidację review, lecz test nie jest uruchamiany, a opisywany endpoint nie ma aktywnej metody kontrolera ani trasy. Brak realnie wykonywanego testu pozwala przejść niezauważenie regresji wymaganej walidacji API.",
      "evidence": "`tests/run.php` rejestruje wyłącznie ClaimServiceTest i ClaimRepositoryTest; `composer test` uruchomił tylko te dwa testy. `ChecklistIntegrationTest::run()` wywołuje `validateReview(7,9)`, lecz `ChecklistController` nie definiuje tej metody, a ChecklistRoutes zawiera jedynie POST /checklists/reviews.",
      "reproduction": "Uruchom `composer test` — wynik zawiera tylko dwa testy Claim. Następnie uruchom ChecklistIntegrationTest::run() z bootstrapem; zakończy się błędem wywołania nieistniejącej metody `ChecklistController::validateReview`. POST do deklarowanego w raporcie endpointu panelu nie ma zarejestrowanej trasy.",
      "expected_behavior": "Raport może wskazywać test jako potwierdzający wyłącznie wtedy, gdy test jest częścią wykonywanego zestawu i sprawdzana ścieżka walidacji jest aktywnie dostępna.",
      "recommendation": "Nie deklarować tej integracji jako potwierdzonej, dopóki ścieżka walidacji nie istnieje i test nie zostanie włączony do standardowego runnera; następnie zaktualizować raport o rzeczywisty wynik.",
      "source_lane": "lane-06-report"
    },
    {
      "id": "REG-002",
      "severity": "MEDIUM",
      "file": "src/app/Http/Controllers/Claim/ClaimController.php",
      "line": 21,
      "description": "Widok reklamacji dla `shop_id=all` zawsze najpierw pobiera sklepy, a potem wykonuje request zbiorczy, więc nie spełnia wymogu pojedynczego requestu bez obejścia.",
      "evidence": "`getAllShops()` jest wykonywane przed rozgałęzieniem dla `all` (linia 21), a następnie linie 34–40 wywołują batch. `ClaimService` przekazuje zbudowane lokalnie identyfikatory do batcha (linia 42).",
      "reproduction": "Uruchom `php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Claim/ClaimControllerIntegrationTest.php'; \\\\Tests\\\\Unit\\\\Claim\\\\ClaimControllerIntegrationTest::run();\"`; test raportuje requesty `['/consultant/shops', '/consultant/shops/material-complaints?status=NEW']` zamiast jednego.",
      "expected_behavior": "Dla `shop_id=all` kontroler powinien wywołać tylko zbiorczy endpoint, bez pobierania listy sklepów.",
      "recommendation": "Przenieś pobieranie listy sklepów wyłącznie do ścieżki konkretnego sklepu i wywołuj batch bez lokalnie złożonych `shop_ids`.",
      "source_lane": "lane-07-regression"
    },
    {
      "id": "REG-003",
      "severity": "MEDIUM",
      "file": "src/core/Http/ApiClient.php",
      "line": 15,
      "description": "Dodane klasy magazynu cache są nieużywane; aktywny `ApiClient` nie obsługuje ETag, `If-None-Match`, odpowiedzi 304 ani nagłówków Cache-Control.",
      "evidence": "Konstruktor `ApiClient` przyjmuje tylko base URL, CookieManager i UserHeaderProvider (linie 15–21), a `get()` ustawia jedynie zwykłe nagłówki (linie 45–73). Nie ma odwołania do `HttpCacheStoreInterface` ani `If-None-Match`.",
      "reproduction": "Uruchom `php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Http/ApiClientCacheTest.php'; \\\\Tests\\\\Unit\\\\Http\\\\ApiClientCacheTest::run();\"`; test kończy się błędem `304 returns v1 body`.",
      "expected_behavior": "GET powinien używać sesyjnego magazynu zgodnie z Cache-Control, rewalidować ETag i bezpiecznie obsługiwać 304.",
      "recommendation": "Zintegruj store i transport/cache logic z aktywnym `ApiClient`, albo nie dodawaj martwych klas; uruchom testy cache na rzeczywistym kliencie.",
      "source_lane": "lane-07-regression"
    },
    {
      "id": "T12-TEST-002",
      "severity": "MEDIUM",
      "file": "tests/Unit/Checklist/ChecklistIntegrationTest.php",
      "line": 11,
      "description": "Test checklisty nie może uruchomić aktywnego kontrolera/usługi: odwołuje się do metod nieistniejących w bieżącym kodzie, a błąd pozostaje ukryty, ponieważ runner go nie uruchamia.",
      "evidence": "Samodzielne uruchomienie ChecklistIntegrationTest kończy się Fatal error: `ChecklistService::getChecklistProgressRange()` undefined. Test oczekuje też `ChecklistController::validateReview()`, podczas gdy aktywny kontroler zawiera tylko index, shopTasks i submitReview.",
      "reproduction": "Uruchom `php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Checklist/ChecklistIntegrationTest.php'; \\Tests\\Unit\\Checklist\\ChecklistIntegrationTest::run();\"`.",
      "expected_behavior": "Testy T9/T11 oraz walidacji powinny przechodzić przez aktualnie dostępne akcje kontrolera i metody serwisu.",
      "recommendation": "Zsynchronizować test z faktycznie zaimplementowanymi ścieżkami integracji, a następnie włączyć go do tests/run.php.",
      "source_lane": "lane-05-tests"
    },
    {
      "id": "T12-TEST-003",
      "severity": "MEDIUM",
      "file": "tests/Unit/Pnl/ShopListPnlIntegrationTest.php",
      "line": 9,
      "description": "Test „braku regresji ekranu pojedynczego sklepu” bada wyłącznie tekst szablonu przez file_get_contents/str_contains; nie uruchamia kontrolera ani renderowania widoku, więc nie wykryje rzeczywistych regresji zachowania ekranu.",
      "evidence": "Test wykonuje tylko asercje obecności/nieobecności stałych fragmentów tekstu. Samodzielne uruchomienie obecnie kończy się błędem pierwszej asercji, a tests/run.php go nie wykonuje.",
      "reproduction": "Uruchom `php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Pnl/ShopListPnlIntegrationTest.php'; \\Tests\\Unit\\Pnl\\ShopListPnlIntegrationTest::run();\"`.",
      "expected_behavior": "Scenariusz pojedynczego sklepu powinien uruchamiać aktywny kontroler i renderowany widok, sprawdzając liczbę rzeczywistych wywołań oraz wynikowy link/stan ekranu.",
      "recommendation": "Zastąpić inspekcję tekstową testem kontrolera i renderowania Twig; sprawdzić przekazanie shop_id oraz brak dodatkowych żądań.",
      "source_lane": "lane-05-tests"
    },
    {
      "id": "PANEL-TESTS-NOT-EXECUTED",
      "severity": "MEDIUM",
      "file": "tests/run.php",
      "line": 3,
      "description": "Nowe testy integracji panelu nie są uruchamiane przez standardowy runner, przez co regresje tego toru przechodzą niezauważone.",
      "evidence": "tests/run.php ładuje wyłącznie dwa wcześniejsze testy reklamacji (l. 3-9). Nie ładuje ChecklistIntegrationTest, MonthlyPnlIntegrationTest, ShopListPnlIntegrationTest, ClaimControllerIntegrationTest ani ApiClientCacheTest.",
      "reproduction": "Uruchom `php tests/run.php`: raportuje PASS, mimo że ręczne uruchomienie ChecklistIntegrationTest i MonthlyPnlIntegrationTest kończy się błędami fatalnymi, a ClaimControllerIntegrationTest wykrywa dodatkowy request `/consultant/shops`.",
      "expected_behavior": "Testy pokrywające błędy transportowe/statusy i aktywne integracje panelu powinny być częścią uruchamianego zestawu testów.",
      "recommendation": "Dodaj nowe testy do runnera/konfiguracji CI po podłączeniu implementacji.",
      "source_lane": "lane-03-errors"
    },
    {
      "id": "REG-004",
      "severity": "MEDIUM",
      "file": "tests/run.php",
      "line": 3,
      "description": "Domyślny runner nie uruchamia żadnego z nowych testów integracyjnych ani cache, przez co opisane regresje przechodzą niezauważone.",
      "evidence": "`tests/run.php` ładuje tylko dwa stare testy reklamacji (linie 3–9). Polecenie `php tests/run.php` kończy się PASS, podczas gdy trzy nowe testy uruchomione osobno kończą się błędem.",
      "reproduction": "Uruchom kolejno `php tests/run.php` oraz indywidualne komendy dla `MonthlyPnlIntegrationTest`, `ShopListPnlIntegrationTest`, `ClaimControllerIntegrationTest` i `ApiClientCacheTest`; tylko główny runner zwraca sukces.",
      "expected_behavior": "Standardowy zestaw testów panelu powinien obejmować nowe testy aktywnych ścieżek, request counts i ETag.",
      "recommendation": "Dodaj nowe klasy testowe do głównego runnera/CI i napraw testowane ścieżki przed włączeniem ich do bramki.",
      "source_lane": "lane-07-regression"
    },
    {
      "id": "CACHE-002",
      "severity": "MEDIUM",
      "file": "tests/run.php",
      "line": 4,
      "description": "Testy cache/ETag nie są częścią standardowego polecenia `composer test`, przez co regresja wymaganego zachowania cache przechodzi niezauważona.",
      "evidence": "tests/run.php ładuje i uruchamia wyłącznie ClaimServiceTest oraz ClaimRepositoryTest (linie 4-11); nie ładuje tests/Unit/Http/ApiClientCacheTest.php. Bezpośrednie uruchomienie ApiClientCacheTest kończy się błędem `304 returns v1 body` na linii 18, potwierdzając brak działającej ścieżki.",
      "reproduction": "Uruchom `composer test` — kończy się PASS bez testu cache. Następnie uruchom `php -r \"require 'vendor/autoload.php'; require 'tests/Unit/Http/ApiClientCacheTest.php'; \\Tests\\Unit\\Http\\ApiClientCacheTest::run();\"` — test kończy się błędem `304 returns v1 body`.",
      "expected_behavior": "Standardowy zestaw testów panelu powinien uruchamiać testy ETag/cache i zakończyć się powodzeniem dopiero po przejściu scenariuszy 304, TTL, no-cache/no-store, 200 bez ETag, mutacji oraz izolacji klucza.",
      "recommendation": "Dodaj ApiClientCacheTest do tests/run.php (lub skonfiguruj równoważny runner) i napraw implementację, aby test wykonywał rzeczywisty ApiClient zamiast nieistniejącej ścieżki zależności.",
      "source_lane": "lane-02-cache"
    },
    {
      "id": "T12-TEST-001",
      "severity": "MEDIUM",
      "file": "tests/run.php",
      "line": 4,
      "description": "Runner ładuje i uruchamia wyłącznie dwa stare zestawy reklamacji. Nie wykonuje nowych testów checklisty, kontrolera reklamacji, P&L ani cache/ETag, więc regresje wymagane w zadaniu przechodzą bez wykrycia.",
      "evidence": "tests/run.php jest identyczny z wersją z commitu bazowego i zawiera tylko require/calls dla ClaimServiceTest oraz ClaimRepositoryTest. php tests/run.php kończy się sukcesem, wypisując wyłącznie te dwa zestawy.",
      "reproduction": "Uruchom `php tests/run.php`; nie pojawiają się ChecklistIntegrationTest, ClaimControllerIntegrationTest, MonthlyPnlIntegrationTest, ShopListPnlIntegrationTest ani ApiClientCacheTest.",
      "expected_behavior": "tests/run.php powinien uruchamiać wszystkie dodane zestawy panelowe i zwracać błąd, gdy którykolwiek z nich nie przejdzie.",
      "recommendation": "Dodać require i wywołania wszystkich zestawów do runnera oraz osobne komunikaty PASS/FAIL.",
      "source_lane": "lane-05-tests"
    },
    {
      "id": "SCOPE-001",
      "severity": "LOW",
      "file": ".codex-supervisor-v2/",
      "line": null,
      "description": "W worktree znajdują się niepowiązane, nieśledzone artefakty nadzoru/audytów.",
      "evidence": "`git status --short` pokazuje `.codex-supervisor/` i `.codex-supervisor-v2/`; katalogi zawierają 84 pliki, w tym pliki JSONL większe niż 1 MB.",
      "reproduction": "Uruchom `git status --short` oraz `find .codex-supervisor .codex-supervisor-v2 -type f | wc -l`.",
      "expected_behavior": "Zmiana powinna zawierać wyłącznie pliki potrzebne do integracji panelu.",
      "recommendation": "Usuń te artefakty z planowanego commita lub dodaj je do lokalnego ignorowania, jeśli są wymagane wyłącznie przez środowisko.",
      "source_lane": "lane-07-regression"
    },
    {
      "id": "FI-003",
      "severity": "LOW",
      "file": "docs/task-12-consultant-final-integration.md",
      "line": 5,
      "description": "Macierz ekranów i sekcja obejść pomijają T11 network tasks, mimo że jest to aktywny tor migracji do endpointu zbiorczego.",
      "evidence": "`ChecklistController::index()` wywołuje `getNetworkTasksRanking`, a `ChecklistRepository::getNetworkTasksRanking()` wykonuje GET `/consultant/network/tasks?date=`. `ChecklistIntegrationTest` zawiera testy jednego requestu, pustych danych i błędu transportowego, ale raport nie zawiera T11 ani nie wymienia usuniętego fan-outu.",
      "reproduction": "Wejdź na GET `/checklists`; kontroler przechodzi przez aktywną ścieżkę T11. Przeszukaj raport po `T11` lub `network/tasks` — nie ma wyniku.",
      "expected_behavior": "Końcowy raport powinien zawierać T11 z endpointem przed/po, request-count, usuniętym fan-outem oraz ryzykiem pustych/błędnych odpowiedzi.",
      "recommendation": "Dodać wiersz T11 i ująć lokalne składanie/fan-out w sekcji usuniętych obejść.",
      "source_lane": "lane-06-report"
    }
  ],
  "tests": [
    {
      "command": "composer test",
      "status": "PASS",
      "details": "Istniejący runner uruchamia tylko ClaimServiceTest i ClaimRepositoryTest; nie ładuje nowych testów integracyjnych."
    },
    {
      "command": "php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Checklist/ChecklistIntegrationTest.php'; \\Tests\\Unit\\Checklist\\ChecklistIntegrationTest::run();\"",
      "status": "FAIL",
      "details": "Brak ChecklistService::getChecklistProgressRange()."
    },
    {
      "command": "php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Claim/ClaimControllerIntegrationTest.php'; \\Tests\\Unit\\Claim\\ClaimControllerIntegrationTest::run();\"",
      "status": "FAIL",
      "details": "Ścieżka all wykonuje dodatkowy GET /consultant/shops."
    },
    {
      "command": "php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Pnl/MonthlyPnlIntegrationTest.php'; \\Tests\\Unit\\Pnl\\MonthlyPnlIntegrationTest::run();\"",
      "status": "FAIL",
      "details": "Brak DashboardController::monthlyPnl()."
    },
    {
      "command": "php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Pnl/ShopListPnlIntegrationTest.php'; \\Tests\\Unit\\Pnl\\ShopListPnlIntegrationTest::run();\"",
      "status": "FAIL",
      "details": "Aktywny widok listy sklepów nie linkuje do ekranu T5b."
    },
    {
      "command": "composer test",
      "status": "PASS",
      "details": "Uruchamia tylko dwa istniejące testy reklamacji; nie obejmuje ApiClientCacheTest."
    },
    {
      "command": "php -r \"require 'vendor/autoload.php'; require 'tests/Unit/Http/ApiClientCacheTest.php'; \\Tests\\Unit\\Http\\ApiClientCacheTest::run();\"",
      "status": "FAIL",
      "details": "Kończy się RuntimeException: `304 returns v1 body`."
    },
    {
      "command": "php tests/run.php",
      "status": "PASS",
      "details": "Uruchamia wyłącznie ClaimServiceTest i ClaimRepositoryTest."
    },
    {
      "command": "php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Checklist/ChecklistIntegrationTest.php'; Tests\\\\Unit\\\\Checklist\\\\ChecklistIntegrationTest::run();\"",
      "status": "FAIL",
      "details": "Brak ChecklistService::getChecklistProgressRange()."
    },
    {
      "command": "php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Pnl/MonthlyPnlIntegrationTest.php'; Tests\\\\Unit\\\\Pnl\\\\MonthlyPnlIntegrationTest::run();\"",
      "status": "FAIL",
      "details": "Brak DashboardController::monthlyPnl()."
    },
    {
      "command": "php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Claim/ClaimControllerIntegrationTest.php'; Tests\\\\Unit\\\\Claim\\\\ClaimControllerIntegrationTest::run();\"",
      "status": "FAIL",
      "details": "Ekran `shop_id=all` wykonuje dodatkowy GET `/consultant/shops`."
    },
    {
      "command": "php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Checklist/ChecklistIntegrationTest.php'; Tests\\Unit\\Checklist\\ChecklistIntegrationTest::run();\"",
      "status": "FAIL",
      "details": "Brak `ChecklistService::getChecklistProgressRange()`."
    },
    {
      "command": "php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Pnl/ShopListPnlIntegrationTest.php'; Tests\\Unit\\Pnl\\ShopListPnlIntegrationTest::run();\"",
      "status": "FAIL",
      "details": "Brak linku zachowującego `shop_id` do ekranu T5b."
    },
    {
      "command": "php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Pnl/MonthlyPnlIntegrationTest.php'; Tests\\Unit\\Pnl\\MonthlyPnlIntegrationTest::run();\"",
      "status": "FAIL",
      "details": "Brak `DashboardController::monthlyPnl()`."
    },
    {
      "command": "composer test",
      "status": "PASS",
      "details": "Uruchamia wyłącznie istniejące testy reklamacji; nie obejmuje dodanych testów Checklist/P&L."
    },
    {
      "command": "php tests/run.php",
      "status": "PASS",
      "details": "Uruchomiono wyłącznie ClaimServiceTest i ClaimRepositoryTest."
    },
    {
      "command": "php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Checklist/ChecklistIntegrationTest.php'; \\Tests\\Unit\\Checklist\\ChecklistIntegrationTest::run();\"",
      "status": "FAIL",
      "details": "Fatal error: brak ChecklistService::getChecklistProgressRange()."
    },
    {
      "command": "Samodzielne uruchomienie ClaimControllerIntegrationTest, MonthlyPnlIntegrationTest, ShopListPnlIntegrationTest i ApiClientCacheTest",
      "status": "FAIL",
      "details": "Każdy zestaw kończy się błędem: odpowiednio niezgodna liczba requestów, brak monthlyPnl(), niespełniona asercja szablonu i niespełniona asercja cache 304."
    },
    {
      "command": "composer test",
      "status": "PASS",
      "details": "Polecenie zakończyło się kodem 0, ale uruchomiło wyłącznie ClaimServiceTest i ClaimRepositoryTest; nie wykonuje deklarowanych w raporcie testów Checklist, P&L, cache ani integracji claims."
    },
    {
      "command": "php tests/run.php",
      "status": "PASS",
      "details": "Uruchamia wyłącznie wcześniejsze testy ClaimService i ClaimRepository."
    },
    {
      "command": "php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Pnl/MonthlyPnlIntegrationTest.php'; \\\\Tests\\\\Unit\\\\Pnl\\\\MonthlyPnlIntegrationTest::run();\"",
      "status": "FAIL",
      "details": "Brak `DashboardController::monthlyPnl()`."
    },
    {
      "command": "php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Pnl/ShopListPnlIntegrationTest.php'; \\\\Tests\\\\Unit\\\\Pnl\\\\ShopListPnlIntegrationTest::run();\"",
      "status": "FAIL",
      "details": "Szablon listy sklepów nie używa oczekiwanego flow T5b."
    },
    {
      "command": "php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Claim/ClaimControllerIntegrationTest.php'; \\\\Tests\\\\Unit\\\\Claim\\\\ClaimControllerIntegrationTest::run();\"",
      "status": "FAIL",
      "details": "Ścieżka `all` wykonuje dwa requesty."
    },
    {
      "command": "php -r \"require 'tests/bootstrap.php'; require 'tests/Unit/Http/ApiClientCacheTest.php'; \\\\Tests\\\\Unit\\\\Http\\\\ApiClientCacheTest::run();\"",
      "status": "FAIL",
      "details": "Aktywny klient nie zwraca cache dla 304."
    }
  ],
  "residual_risks": [],
  "coverage": {
    "routes_in_scope": 0,
    "documented": 0,
    "missing": 23,
    "extra": 0,
    "unresolved": 0
  }
}

Napraw wszystkie potwierdzone CRITICAL, HIGH i MEDIUM z tego raportu w jednej iteracji.
Po zmianach uruchom testy z `/home/szymon/projects/apps/tfbuddy/codex-supervisor-v2/tasks/tests-consultant-task-12.sh`.
Nie rozszerzaj zakresu poza pierwotne zadanie i bezpośrednie regresje.
Nie twórz commita.
