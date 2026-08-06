Naprawiono `T12-PNL-001` → FIXED.

- Usunięto aktywny per-sklepowy loader `/consultant/shops/{shopId}/pnl` z listy sklepów.
- Przycisk P&L prowadzi teraz do wspólnego ekranu miesięcznego korzystającego z T5b; lista wykonuje 0 requestów P&L, a ekran docelowy 1 request zbiorczy.
- Dodano test regresyjny aktywnego szablonu: [ShopListPnlIntegrationTest.php](/home/szymon/projects/apps/tfbuddy/consultant-task-12/tests/Unit/Pnl/ShopListPnlIntegrationTest.php).
- Zaktualizowano [raport integracji](/home/szymon/projects/apps/tfbuddy/consultant-task-12/docs/consultant-panel-final-integration.md).

Zmienione także: [list.twig](/home/szymon/projects/apps/tfbuddy/consultant-task-12/src/app/Views/shop/list.twig) oraz [tests/run.php](/home/szymon/projects/apps/tfbuddy/consultant-task-12/tests/run.php).

Weryfikacja zakończona powodzeniem:

```text
bash /home/szymon/projects/apps/tfbuddy/codex-supervisor/tasks/tests-consultant-task-12.sh
```

Wszystkie testy i kontrola składni PHP przeszły. Nie utworzono commita ani nie wykonano push.