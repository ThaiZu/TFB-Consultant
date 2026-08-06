# Task 12 — final integration report

## Screen matrix

| Screen | Old endpoint/source | New endpoint | Requests before | Requests after | Removed workaround | Remaining workaround | Legacy method | Confirming test | Risk |
| --- | --- | ---: | ---: | --- | --- | --- | --- | --- | --- |
| T11 network tasks | local composition/per-shop task fan-out | `GET /consultant/network/tasks?date=` | multiple | 1 | local network-task composition and per-shop fan-out | none | none on active network screen | `ChecklistIntegrationTest::networkTasksUseOneT11RequestWithoutFanOut`, `ChecklistIntegrationTest::networkTasksHandleEmptyDataAndTransportFailure` | API is authoritative for the consultant scope and ranking envelope |
| T9 checklist range (single shop) | per-checklist/detail fan-out and fallback after bad range | `GET /consultant/shops/{shopId}/checklists/progress?from=&to=` | multiple; bad range: 1 fallback | valid: 1; invalid: 0 | client-side aggregation and current-day fallback | none | per-detail methods remain for other screens only | `ChecklistIntegrationTest::validRangeControllerUsesOneT9RequestAndView` | API authorisation and range contract remain authoritative |
| T5b monthly P&L (dashboard and shop-list entry point) | dashboard: `GET /consultant/shops` + P&L endpoint; shop list: `GET /consultant/shops/{shopId}/pnl` per expanded card | `GET /consultant/shops/pnl/monthly?from=&to=` | dashboard: 2; shop list: 1 per expanded card | dashboard: 1; shop list: 0, then 1 after opening the shared monthly P&L screen | dashboard shop-scope lookup and active shop-list per-card P&L loader | none | none on active P&L path | `MonthlyPnlIntegrationTest`, `ShopListPnlIntegrationTest` | T5b is monthly; the list now links to its shared monthly screen instead of exposing an incompatible day/week/custom per-shop contract |
| Claims, `all` | `GET /consultant/shops` then batch claims | `GET /consultant/shops/material-complaints?status=&from=&to=` | 2 | 1 | local shop-id/name map used solely for batch request | the selector is intentionally unavailable without a separate shop request | `ClaimService::getClaimsForAllShops()` remains, now batch-backed | `ClaimControllerIntegrationTest` | batch response has IDs but not guaranteed display names |
| Claims, concrete shop | selector lookup + one shop claims endpoint | `GET /consultant/shops`, `GET /shops/{shopId}/material-complaints` | 2 | 2 | none | selector lookup is required for current concrete-shop filter UI | `ClaimService::getClaimsForShop()` remains active | `ClaimControllerIntegrationTest` | legacy per-shop endpoint remains API-owned |
| Reviews and validation | local/partial review state | `POST /consultant/shops/{shopId}/task-reviews`; `POST /consultant/shops/{shopId}/task-reviews/{reviewId}/validate` | validation: 1 | validation: 1 | none | browser reload after successful validation | none | `ChecklistIntegrationTest::reviewValidationController` | UI does not locally gate validation by JWT role; API enforces access |
| Cache ETag / rewalidacja agregatów | every screen load made a full GET; no `If-None-Match`, 304 handling, or store surviving panel-client instances | isolated session-backed GET cache with ETag/304 (`ArrayHttpCacheStore` only in tests) | 1 full GET per load | fresh `max-age`: 0 HTTP; `no-cache`/expired ETag: exactly 1 conditional GET; `no-store`: exactly 1 full GET | instance-only `getCache` cache | session store remains; no `stale-if-error` | old instance `getCache` is removed; no unused cache methods remain | `freshMaxAgeUsesZeroRequests`, `expiredMaxAgeRevalidates`, `noCacheAlwaysRevalidates`, `noStoreDoesNotPersist`, `defaultTtlExpiresAndRevalidates`, `persistentEtagAndReplacement`, `responseWithoutEtagInvalidatesOldEntry` (all in `ApiClientCacheTest`, separate clients) | session data size; short TTL; no cache without ETag; transport failures are not hidden |

T11 uses the active controller → service → repository path and makes exactly one batch request. Both an empty `network`/`shops` envelope and a transport failure pass a safe empty model to the screen; neither case retries nor fans out to per-shop endpoints.

T9 keeps empty `days` from the batch response. A malformed date, invalid format, `from > to`, or overlong range returns empty days and an error without calling the API. Valid single-shop range remains exactly one request; a transport error produces the same safe structure with an error.

T5b sends no `/consultant/shops` request for single-shop or multi-shop scopes. Empty and null API values remain safe for the view. A 403 and a transport error each make one request, render `shops: []`, and expose the user-facing error. The active shop-list P&L control preserves `shop_id` in the shared T5b URL; the controller filters the one authorised batch response locally, so a selected shop is the only card rendered without a per-shop request.

For claims `all`, empty batch data and a transport/API failure each still make only the batch request and pass an empty claims list to the view. The API derives the authorised scope when `shop_ids` is absent. A concrete selected shop retains only its necessary selector request and its one legacy single-shop request.

The active checklist view renders API review fields `review_by_name`, `reviewed_at`, `admin_validated_by_name`, and `admin_validated_at` with fallbacks for absent authors. It shows validated/unvalidated states and validator date/name where provided. It does not use a local JWT-role allowlist to hide an unvalidated review, leaving authorization to the API. The validation controller sends `{ "validated": true|false }` once and returns a user message for 422, 403, 404, or transport failure; successful UI validation reloads the view.

## Cache / ETag

`ApiClient` uses `SessionHttpCacheStore`; the PHP session makes entries shared by new `ApiClient` instances in the same browser session. Test callers use `ArrayHttpCacheStore`. The key is `get:{scope-hash}:{sha256}`. Its hash includes method, canonical path, recursively normalised query, language and non-Authorization headers. Scope is a SHA-256 hash of the access token (or session id), so neither token, JWT, cookie, nor `Authorization` is stored; users, languages and query parameters are isolated.

Only GETs participate. A 200 with ETag stores body, validator, decode flag, creation/expiry and Cache-Control; v1→v2 replaces the whole entry. A fresh entry with body, ETag, no `no-cache`, and `expires_at` in the future returns directly from the isolated store with zero HTTP requests. `no-cache` always revalidates with `If-None-Match`; an expired entry with ETag also revalidates, and 304 returns its stored body and refreshes expiry. An expired entry without an ETag is deleted before an ordinary GET, and no expired body is used after a transport error. A 200 without ETag deletes the old entry, so a following request sends no old `If-None-Match` and a later 304 without an entry is an error, never stale v1. `no-store` deletes and does not write; `max-age=N` sets N-second metadata; no explicit max-age uses the explicit short default of 60 seconds. Successful POST, PATCH, PUT, DELETE and multipart writes invalidate the current scope; mutations do not send validators. Transport and non-304 HTTP failures never serve stale data.

## Legacy methods

| Method | Still used | Where | Removed | Why it remains |
| --- | --- | --- | --- | --- |
| `ShopService::getAllShops()` | Yes | concrete-claim selector and unrelated shop screens | No | concrete filter UI needs list; it is deliberately skipped for `all` |
| `ClaimService::getClaimsForShop()` | Yes | concrete claim selection | No | legacy API endpoint remains the active single-shop contract |
| `ClaimService::getClaimsForAllShops()` | Yes | claims `all` | No | now calls the authorised batch endpoint without shop IDs |
| checklist per-detail methods | Yes | other checklist screens | No | only the range screen is migrated to the batch progress endpoint |

## Workarounds

Removed: local network-task composition and per-shop network-task fan-out; dashboard shop lookup before batch P&L; active shop-list per-card P&L loader (`/consultant/shops/{shopId}/pnl`); claims shop lookup before batch claims; T9 fallback request for invalid range; stale ETag/body after a 200 without ETag.

Remaining: concrete claim selector still loads shops; the claims `all` view can show a numeric shop-id fallback when the batch contract has no display name; successful review validation reloads the page. These are intentional current UI constraints. There is no scheduled removal plan unless the API adds shop display names to the complaint batch envelope and the UI adopts in-place review refresh.

## Tests and residual risk

`ClaimControllerIntegrationTest`, `ChecklistIntegrationTest`, `MonthlyPnlIntegrationTest`, and `ApiClientCacheTest` execute active controller or real `ApiClient` paths and assert request counts, endpoints, empty/error data and validation payloads. Remaining risk is confined to API-side authorisation, endpoint contracts and production session persistence; no production request is made by these tests.
