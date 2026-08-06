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
