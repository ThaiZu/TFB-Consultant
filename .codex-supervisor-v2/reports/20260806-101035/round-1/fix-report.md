Naprawiono wszystkie potwierdzone HIGH/MEDIUM.

- T9 checklist range, T11, walidacja recenzji i pola autora/walidacji są aktywne.
- Reklamacje `shop_id=all` wykonują wyłącznie batch request i rozróżniają błąd od pustych danych.
- T5b ma aktywną trasę `/dashboard/pnl`; lista sklepów prowadzi do niej bez per-shop P&L fan-outu.
- `ApiClient` obsługuje ETag, `If-None-Match`, 304, `Cache-Control`, `no-store` i izolację cache po użytkowniku/języku.
- Testy integracyjne checklist, claims, P&L i cache dodano do `tests/run.php`.
- Raport końcowy jest dostępny w [consultant-panel-final-integration.md](/home/szymon/projects/apps/tfbuddy/consultant-task-12/docs/consultant-panel-final-integration.md).

Weryfikacja przeszła:

```text
bash /home/szymon/projects/apps/tfbuddy/codex-supervisor-v2/tasks/tests-consultant-task-12.sh
```

Wszystkie 7 zestawów testów oraz lint PHP zakończyły się powodzeniem. Nie utworzono commita ani nie wykonano requestów produkcyjnych.