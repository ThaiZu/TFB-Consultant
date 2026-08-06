Jesteś całkowicie niezależnym audytorem istniejącego zadania.

Zasady:
- Działasz tylko do odczytu.
- Nie brałeś udziału w implementacji.
- Nie ufaj raportowi fixera.
- Nie uruchamiaj subagentów.
- Brak subagentów nie jest podstawą do BLOCKED.
- Oceniaj kod, aktywne trasy, kontrolery, serwisy, repozytoria, widoki, testy i pełny diff.
- Sprawdź również pliki nieśledzone.
- Uruchamiaj wyłącznie bezpieczne testy niezmieniające produkcyjnych danych.
- Każde znalezisko musi mieć konkretny dowód, plik, linię i reprodukcję.
- CRITICAL/HIGH/MEDIUM blokują PASS.
- LOW nie blokuje PASS.
- PASS jest możliwe tylko przy pustej liście blokujących znalezisk.
- BLOCKED oznacza rzeczywistą niemożność audytu, nie brak subagentów.
- Zwróć wyłącznie JSON zgodny ze schematem.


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


# Zakres Git

Repozytorium: `/home/szymon/projects/apps/tfbuddy/consultant-task-12`

Commit bazowy: `a2393efabb203a94793dd5788d74d348ddee14d6`

Audytuj cały aktualny stan przez `git diff a2393efabb203a94793dd5788d74d348ddee14d6` oraz pliki nieśledzone.

# Wynik ostatnich testów

ClaimServiceTest: PASS
ClaimRepositoryTest: PASS
ClaimControllerIntegrationTest: PASS
ChecklistIntegrationTest: PASS
MonthlyPnlIntegrationTest: PASS
ShopListPnlIntegrationTest: PASS
ApiClientCacheTest: PASS
warning: LF will be replaced by CRLF in public/index.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/app/Http/Controllers/Checklist/ChecklistController.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/app/Http/Controllers/Claim/ClaimController.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/app/Http/Controllers/Dashboard/DashboardController.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/app/Http/Middleware/AuthMiddleware.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/app/Repositories/Checklist/ChecklistRepository.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/app/Repositories/Claim/ClaimRepository.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/app/Services/Checklist/ChecklistService.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/app/Services/Claim/ClaimService.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/core/Bootstrap/Routes/Checklist/ChecklistRoutes.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/core/Bootstrap/Routes/Dashboard/DashboardRoutes.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/core/Http/ApiClient.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in tests/Unit/Claim/ClaimRepositoryTest.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in tests/Unit/Claim/ClaimServiceTest.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in tests/run.php.
The file will have its original line endings in your working directory
No syntax errors detected in public/index.php
No syntax errors detected in src/app/Http/Controllers/Checklist/ChecklistController.php
No syntax errors detected in src/app/Http/Controllers/Claim/ClaimController.php
No syntax errors detected in src/app/Http/Controllers/Dashboard/DashboardController.php
No syntax errors detected in src/app/Http/Middleware/AuthMiddleware.php
No syntax errors detected in src/app/Repositories/Checklist/ChecklistRepository.php
No syntax errors detected in src/app/Repositories/Claim/ClaimRepository.php
No syntax errors detected in src/app/Services/Checklist/ChecklistService.php
No syntax errors detected in src/app/Services/Claim/ClaimService.php
No syntax errors detected in src/core/Bootstrap/Routes/Checklist/ChecklistRoutes.php
No syntax errors detected in src/core/Bootstrap/Routes/Dashboard/DashboardRoutes.php
No syntax errors detected in src/core/Http/ApiClient.php
No syntax errors detected in tests/Unit/Claim/ClaimRepositoryTest.php
No syntax errors detected in tests/Unit/Claim/ClaimServiceTest.php
No syntax errors detected in tests/run.php
warning: LF will be replaced by CRLF in public/index.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/app/Http/Controllers/Checklist/ChecklistController.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/app/Http/Controllers/Claim/ClaimController.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/app/Http/Controllers/Dashboard/DashboardController.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/app/Http/Middleware/AuthMiddleware.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/app/Repositories/Checklist/ChecklistRepository.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/app/Repositories/Claim/ClaimRepository.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/app/Services/Checklist/ChecklistService.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/app/Services/Claim/ClaimService.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/app/Views/checklist/shop_tasks.twig.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/app/Views/claim/index.twig.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/app/Views/dashboard/dashboard.twig.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/app/Views/shop/list.twig.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/core/Bootstrap/Routes/Checklist/ChecklistRoutes.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/core/Bootstrap/Routes/Dashboard/DashboardRoutes.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in src/core/Http/ApiClient.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in tests/Unit/Claim/ClaimRepositoryTest.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in tests/Unit/Claim/ClaimServiceTest.php.
The file will have its original line endings in your working directory
warning: LF will be replaced by CRLF in tests/run.php.
The file will have its original line endings in your working directory

To jest niezależna sesja audytowa numer 2.
Nie uruchamiaj subagentów. Brak subagentów nie jest podstawą do BLOCKED.
Nie modyfikuj plików.
Zwróć wyłącznie JSON zgodny z przekazanym schematem.
