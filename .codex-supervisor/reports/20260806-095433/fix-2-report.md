Naprawiono regresję pojedynczego sklepu w P&L.

- Link z listy sklepów przekazuje teraz `shop_id`.
- Kontroler pobiera nadal dokładnie jeden batch T5b i lokalnie filtruje wynik do wybranego sklepu.
- Dodano regresyjny test potwierdzający URL, brak dodatkowego requestu i renderowanie tylko wskazanego sklepu.
- Zaktualizowano raport integracji: [consultant-panel-final-integration.md](/home/szymon/projects/apps/tfbuddy/consultant-task-12/docs/consultant-panel-final-integration.md).

Testy: `bash /home/szymon/projects/apps/tfbuddy/codex-supervisor/tasks/tests-consultant-task-12.sh` — PASS.  
`git diff --check` — PASS.

Mapowanie audytu:

- `T12-PNL-SINGLE-SHOP-REGRESSION` → **FIXED**.