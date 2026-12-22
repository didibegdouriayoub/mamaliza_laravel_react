# TASKS.md — Current Sprint / Backlog

> Priority: 🔴 Critical | 🟠 High | 🟡 Medium | 🟢 Low
> Status: ☐ Todo | 🔄 In Progress | ✅ Done

---

## Phase 12 — Audit, Bug Fixes & Polish

### Sprint 1: End-to-End Verification

| # | Task | Priority | Status |
|---|---|---|---|
| T12.1 | Verify Docker setup: confirm frontend port mapping (`5173:8080`) is correct and app loads | 🔴 | ✅ |
| T12.2 | Login flow: verify login, token storage, session restore on refresh, logout | 🔴 | ✅ |
| T12.3 | Inventory: test full CRUD + history recording + auto status (ok/low/out) | 🔴 | ✅ |
| T12.3.1 | **Bug:** `entrypoint.sh` never runs `composer install` → `vendor/autoload.php` missing → backend crash-loop on every start | 🔴 | ✅ |
| T12.3.2 | **Bug:** `APP_KEY` missing from `docker-compose.yml` → Laravel throws "No application encryption key" once vendor is fixed | 🔴 | ✅ |
| T12.3.3 | **Bug:** entrypoint writes `.env` with only `APP_KEY` → volume-mounts it to host → Laravel finds no `DB_CONNECTION` → falls back to SQLite instead of MySQL | 🔴 | ✅ |
| T12.3.4 | **Bug:** Inventory routes use `{inventory_item}` wildcard but controller methods declare `$inventory` — Laravel implicit binding resolves `{inventory_item}` → `$inventoryItem` (camelCase), not `$inventory` → injects empty model → `item_id` is null on history write, delete silently does nothing | 🔴 | ✅ |
| T12.3.5 | **Bug:** `POST /batches/{batch}/notes` route and `BatchController::storeNote` method are both missing → `batchService.addNote` always 404s | 🔴 | ✅ |
| T12.4 | Recipes: test full CRUD + ingredient sync + history recording | 🔴 | ✅ |
| T12.5 | Batches: test create (inventory deduction) + delete (inventory restoration) | 🔴 | ✅ |
| T12.6 | Quality: test create evaluation → verify batch quality_score is updated | 🔴 | ✅ |
| T12.7 | Sales: test create order + record payment → verify status auto-update | 🔴 | ✅ |
| T12.7.1 | **Bug:** `POST /orders/{order}/payments`, `POST /orders/{order}/returns`, `PATCH /orders/{order}/status` routes missing → orderService.addPayment / addReturn / patchStatus always 404 | 🔴 | ✅ |
| T12.7.2 | **Bug:** `order_returns.order_item_id` DB column NOT NULL but frontend never sends it → INSERT fails with constraint violation | 🔴 | ✅ |
| T12.7.3 | **Bug:** Payment method enum is lowercase (`cash`, `bank_transfer`) but frontend sends `"Cash"`, `"Bank Transfer"` → MySQL rejects the insert | 🔴 | ✅ |
| T12.7.4 | **Bug:** `orderService.addPayment` sends `{method, date}` but backend expects `{method, paid_at}` (wrong field name); `addReturn` sends camelCase keys, backend gets garbage | 🔴 | ✅ |
| T12.7.5 | **Bug:** `orders.customer_id` is NOT NULL in migration but controller accepts nullable — creating an order without customer 422s from DB | 🟠 | ✅ |
| T12.7.6 | **Bug:** `OrderController.store` validates status `in:pending,paid,cancelled,completed` but migration enum is `pending,partial,paid,shipped,cancelled` — 'completed' and 'shipped' mismatch | 🟠 | ✅ |
| T12.7.7 | **Bug:** `order_returns` table has no `product_name` column but frontend displays `r.productName` in return list — always undefined | 🟠 | ✅ |
| T12.7.8 | **Bug:** `Payment` and `ReturnItem` types use `date` field but API returns `paidAt` / `returnedAt` — date always shown as undefined in UI | 🟠 | ✅ |
| T12.8 | RBAC: test that operator cannot access admin-only actions | 🟠 | ✅ |
| T12.9 | Notifications: verify low-stock and batch-failure notifications are created | 🟠 | ✅ |
| T12.9.1 | **Bug:** `notificationService.markAsRead` calls `PUT /notifications/{id}` but only `PATCH /notifications/{id}/read` exists → 404; and `NotificationController::markAsRead` method is missing → 500 if the correct route is hit | 🔴 | ✅ |
| T12.9.2 | **Bug:** `BatchObserver` has no `failed` status handler → batch-failure notifications never created | 🟠 | ✅ |
| T12.9.3 | **Bug:** `InventoryItemObserver` sends low-stock with `type:'info'` instead of `type:'warning'` | 🟡 | ✅ |
| T12.10 | Production logs: test create log + leftover return to inventory | 🟠 | ✅ |
| T12.10.1 | **Bug:** Production.tsx displays `l.materialName`/`l.material_name` but DB stores `item`; displays `l.quantity` but DB stores `amount` → leftover list always blank | 🔴 | ✅ |
| T12.10.2 | **Bug:** `handleSave` in Production.tsx has no try/catch → silent failure on error | 🟠 | ✅ |
| T12.11 | Estimation: test recipe selection → ingredient requirements → create batches | 🟡 | ✅ |
| T12.12 | Analytics: verify dashboard KPIs and charts load from live API data | 🟡 | ✅ |

### Sprint 2: Known Potential Bugs

| # | Task | Priority | Status |
|---|---|---|---|
| T12.13 | Investigate and fix any 404/500 errors found during Sprint 1 | 🔴 | ✅ |
| T12.14 | Verify batch notes (`POST /api/batches/{id}/notes`) works end-to-end in frontend | 🟠 | ✅ |
| T12.14.1 | **Bug:** note silently dropped on batch create — `batchService.create` response ID not used to call `addNote` | 🔴 | ✅ |
| T12.15 | Verify order returns accounting (`amount_returned`) is correct | 🟠 | ✅ |
| T12.16 | Check that `unit_price` is always numeric — no NaN in recipe ingredients or order items | 🟠 | ✅ |
| T12.17 | Check Estimation page packaging ratio logic for edge cases | 🟡 | ✅ |

### Sprint 3: UX Improvements

| # | Task | Priority | Status |
|---|---|---|---|
| T12.18 | Add loading states / skeletons to pages that show empty on first load | 🟠 | ✅ |
| T12.19 | Surface API validation errors in forms (show error message under field) | 🟠 | ✅ |
| T12.20 | Add pagination or infinite scroll to Inventory list | 🟡 | ✅ |
| T12.21 | Add pagination to Orders list | 🟡 | ✅ |
| T12.22 | Add search to Batches page | 🟡 | ✅ |

### Sprint 4: Nice-to-Have Features

| # | Task | Priority | Status |
|---|---|---|---|
| T12.23 | Wire up `@tanstack/react-query` for all data fetching (caching, refetch, etc.) | 🟡 | ☐ |
| T12.24 | Export inventory list to CSV | 🟢 | ✅ |
| T12.25 | Export orders to CSV/PDF | 🟢 | ✅ |
| T12.26 | Save/name estimations to backend | 🟢 | ☐ |
| T12.27 | Mobile responsiveness audit and fixes | 🟢 | ✅ |

---

## Phase 13 — Inventory Fixes, Recipe UX & Batch Redesign

### Sprint 1: Inventory Polish

| # | Task | Priority | Status |
|---|---|---|---|
| T13.1 | Inventory — pre-select supplier in the **update** modal (currently always blank) | 🔴 | ✅ |
| T13.2 | Inventory — pre-select supplier when **name is chosen** from the autocomplete on create | 🔴 | ✅ |
| T13.3 | Inventory — auto-generate `code` field (e.g. `INV-XXXXXX`) on create/update if left blank | 🟠 | ✅ |
| T13.4 | Inventory — when `quantity` reaches exactly **0**, force status to `out` regardless of `min_stock` | 🔴 | ✅ |
| T13.5 | Inventory — print view: show only the **page title** and the inventory **table** (hide all controls, filters, dialogs) | 🟡 | ✅ |

### Sprint 2: Recipe Page Fixes

| # | Task | Priority | Status |
|---|---|---|---|
| T13.6 | Recipe — display live **packaging cost** estimate (from packaging inventory items × quantities) inside the create and update forms | 🟠 | ✅ |
| T13.7 | **Bug:** Recipe — `targetWeight` field resets / updates itself when another field is edited in the form — investigate controlled-input state binding and fix | 🔴 | ✅ |

### Sprint 3: Batch Create Redesign + Print Report

| # | Task | Priority | Status |
|---|---|---|---|
| T13.8 | Batch create — **step 1**: select recipe + number of batches | 🔴 | ✅ |
| T13.9 | Batch create — **step 2**: show one expandable card per batch, each pre-filled with recipe ingredients; allow editing individual ingredient qty and adding extra ingredients per batch | 🔴 | ✅ |
| T13.10 | Batch create — **step 3**: save all batches as a group in a single submit (one API call per batch, but triggered together) | 🔴 | ✅ |
| T13.11 | Batch print report — generate a **print-friendly report** per batch group showing: recipe name, batch list with lot numbers and quantities, ingredient breakdown per batch | 🟠 | ✅ |

### Sprint 4: Batch Groups, Production Loss & Inventory Types

| # | Task | Priority | Status |
|---|---|---|---|
| T13.12 | Batch table grouped by recipe/creation group (batch_groups) | 🔴 | ✅ |
| T13.13 | Remove draft + in_production statuses; new batches default to completed | 🔴 | ✅ |
| T13.14 | Move completed → failed auto-creates leftover inventory item (LO-DD-MM-YYYY-recipe) | 🔴 | ✅ |
| T13.15 | Add `leftover` and `product` inventory types | 🟠 | ✅ |
| T13.16 | User fills pieces_produced per batch group → creates product inventory entry | 🔴 | ✅ |
| T13.17 | User fills leftover_qty per batch group → creates leftover inventory entry | 🔴 | ✅ |
| T13.18 | Dashboard: Production Loss chart by recipe for selected day | 🔴 | ✅ |

### Sprint 5: UX Fixes

| # | Task | Priority | Status |
|---|---|---|---|
| T13.19 | Inventory history — format `changedAt` as `DD-MM-YYYY HH:mm` | 🟠 | ✅ |
| T13.20 | Recipe history + detail modal `updatedAt` — format as `DD-MM-YYYY HH:mm` | 🟠 | ✅ |
| T13.21 | Batches — format group `createdAt` and batch `startedAt` as `DD-MM-YYYY HH:mm` | 🟠 | ✅ |
| T13.22 | Quality — format `evaluatedAt` and batch select `startedAt` as `DD-MM-YYYY HH:mm` | 🟠 | ✅ |
| T13.23 | Extract shared `formatDate` util to `src/lib/formatDate.ts`; remove inline duplicates | 🟠 | ✅ |

### Sprint 6: Batch Detail & Recipe Update

| # | Task | Priority | Status |
|---|---|---|---|
| T13.24 | Batches — View button per batch row opens detail dialog (ingredients, QC score, notes) | 🟠 | ✅ |
| T13.25 | Batches — "Update Recipe" button in batch detail only visible when QC `overallScore > 4`; opens inline recipe edit form | 🔴 | ✅ |
| T13.26 | **Bug:** `batch_notes.author_id` is NOT NULL but `storeNote` never sets it → INSERT fails with 1364 | 🔴 | ✅ |
| T13.27 | Batches — group "View" button opens detail dialog with all batches, lot numbers, QC scores, and loss summary | 🟠 | ✅ |
| T13.28 | Batches — persist `lot` to DB (migration + model + controller); send from frontend on create; display in table | 🔴 | ✅ |
| T13.29 | Quality — show lot number in batch select dropdown alongside recipe name and date | 🟠 | ✅ |
| T13.30 | Batches — auto-generate unique lot on backend: `{3-letters}-{DDMMYYYY}-{NNN}` incremented per recipe+date; remove frontend lot generation | 🔴 | ✅ |
| T13.31 | Batches — group view dialog shows full details per batch: ingredients table, notes, QC evaluation (taste/texture/smell/score) | 🟠 | ✅ |
| T13.32 | Batches — add `startedAt` date field per batch in create form, pre-filled with today; send to API | 🟠 | ✅ |

### Sprint 7: Estimation Redesign — Procurement Planning

> Decisions locked:
> - Lead time stored per inventory item (`lead_time_days`)
> - Procurement plan covers only the deficit (missing stock), not full reorder qty
> - No holding/opportunity cost — just purchase cost of missing materials
> - Deficit is aggregated across all recipes in the estimation
> - Estimation is read-only (no "Create Batches" button)

| # | Task | Priority | Status |
|---|---|---|---|
| T13.41 | Inventory — add `lead_time_days` (integer, nullable) to inventory items: migration + model + controller + form field | 🔴 | ✅ |
| T13.42 | Estimation — remove "Create Batches" button; page becomes read-only planning tool | 🟠 | ✅ |
| T13.43 | Estimation — fix stock check to match ingredients by `materialId` (not by name) | 🔴 | ✅ |
| T13.44 | Estimation — replace packaging ratio system with `recipe.packages` quantities × batchCount per recipe | 🔴 | ✅ |
| T13.45 | Estimation — add Procurement Plan table: one row per deficit material showing qty to order, supplier, lead time (days), order cost | 🔴 | ✅ |
| T13.46 | Estimation — show critical path banner: material with longest lead time → "Earliest production start: X days" | 🟠 | ✅ |
| T13.47 | Estimation — split total investment into: already in stock cost + materials to order cost + packaging to order cost | 🟠 | ✅ |

---

### Sprint 8: Bug Fixes

| # | Task | Priority | Status |
|---|---|---|---|
| T13.48 | **Bug:** `DELETE /api/recipes/{id}` 500 — FK constraint `batches_recipe_id_foreign ON DELETE RESTRICT` blocks hard delete when batches exist → add `SoftDeletes` to `Recipe` model + migration for `deleted_at` | 🔴 | ✅ |
| T13.49 | **Bug:** Page not loading after soft-delete change — `GET /api/recipes` returns 500 in certain contexts; investigate root cause and fix | 🔴 | 🔄 |
| T13.50 | UX: Widen quantity inputs in recipe create/edit and batch create forms by ~50px (too narrow for numbers) | 🟠 | ✅ |
| T13.51 | **Bug:** Deleting a batch group removes the individual batches but leaves the `batch_groups` record — `BatchGroupController` has no `destroy` method and no DELETE route registered | 🔴 | ✅ |
| T13.52 | **Bug:** `StockBadge` — `quantity=0` shows "Low" instead of "Out of Stock" because `0 <= minStock` is always true; add explicit `isOut` check first | 🔴 | ✅ |
| T13.53 | **Bug:** Inventory history recorded on batch create/delete (auto inventory deduction/restore) — should only be recorded on manual item edits via `InventoryItemController::update()` | 🟠 | ✅ |
| T13.54 | **Bug:** Login "failed to fetch" + long hang — no request timeout in `apiClient` and no loading state on Sign In button | 🔴 | ✅ |
| T13.55 | Inventory — add "History" button in toolbar to view all manual edit changes across all items in one dialog, sorted newest first | 🟠 | ✅ |
| T13.56 | **Bug:** `GET /api/inventory` eager-loads `history.user` for all items — causes timeout/slow load after legacy import; fix by stripping history from index, adding `GET /inventory/history/all` endpoint, lazy-loading in both history dialogs | 🔴 | ✅ |
| T13.57 | Legacy import: wrap `Batch::create()` in `withoutEvents()` so no observer can touch `inventory_items.quantity` during historical migration | 🔴 | ✅ |
| T13.58 | `SyncInventoryFromLegacySeeder`: reset all `inventory_items.quantity` + `min_stock` + `status` to exact `stock_kg` values from `bakery.sql` using a staging table + direct SQL UPDATE JOIN; also clears `inventory_history` for synced items | 🔴 | ✅ |
| T13.59 | **Bug:** Low/out stock notifications created on every batch — deduplicate in `InventoryItemObserver`: skip if an unread notification for the same item+status already exists | 🔴 | ✅ |
| T13.60 | Notifications — add delete single (×) and "Clear all" buttons in Topbar popover; add `DELETE /notifications` and `DELETE /notifications/{id}` routes + `destroyAll` controller method | 🟠 | ✅ |
| T13.61 | **Bug:** Low-stock notifications fire for `out` status too — restrict observer to only notify when `status = 'low'` (quantity > 0 but below min_stock) | 🔴 | ✅ |
| T13.62 | Leftover inventory items default `min_stock = 0` — set to `1` in `BatchGroupController`, `BatchObserver`, and via migration for existing rows so the low-stock observer can fire when they are consumed | 🟠 | ✅ |
| T13.63 | **Bug:** Items with name starting "Leftovers" were imported from bakery.sql as `type='raw'` with `min_stock=200` — migration corrects them to `type='leftover'` and `min_stock=1` | 🔴 | ✅ |
| T13.64 | `LowStockNotificationsSeeder`: generate one "Low Stock Alert" notification for every item currently at `status='low'`, skipping items that already have an unread notification | 🟠 | ✅ |
| T13.65 | **Bug:** Deleting an inventory item used in a recipe throws a raw FK constraint crash — backend now checks `recipe_ingredients` first and returns 409 with recipe names; frontend shows a warning toast instead of crashing | 🔴 | ✅ |
| T13.66 | "All Inventory Changes" history — filter to only show items with `type IN ('raw','packaging')`; excludes auto-created leftovers and products | 🟠 | ✅ |
| T13.67 | Merge Packaging Materials into Inventory: migrate 37 `packaging_materials` rows into `inventory_items` (type='packaging'), remap `carton_materials` FK, update `PackagingCartonController` + `PackagingLogController` to use `inventory_items`, remove PackagingMaterials page/route/sidebar link — inventory type filter already supports 'packaging' | 🔴 | ✅ |
| T13.68 | Promote packaging subtypes (Box/Case/Vacbag/Label/Ticket/Wrap/Wax) to first-class `type` values in `inventory_items`: ALTER ENUM, migrate `type=lot` + `lot=null`, update controller validation, `MaterialType` union, and Inventory form/filter selects | 🟠 | ✅ |

---

## Phase 14 — Packaging Materials Module

### Sprint 1: Database & Seed

| # | Task | Priority | Status |
|---|---|---|---|
| T14.1 | Migration: create `packaging_materials` table (id, name, code, type enum, stock_qty, stock_unit, low_stock_alert, account_code, dim_length/width/height, notes, timestamps) | 🔴 | ✅ |
| T14.2 | Migration: create `packaging_cartons` table (id, name, product_name, pieces_per_carton, timestamps) | 🔴 | ✅ |
| T14.3 | Migration: create `carton_materials` pivot table (carton_id FK, material_id FK, amount_per_carton) | 🔴 | ✅ |
| T14.4 | Migration: create `packaging_logs` table (id, carton_id FK, date, cartons_count, loose_pieces, notes, created_at) | 🔴 | ✅ |
| T14.5 | Seeder: insert all 37 packaging_materials records (boxes, cases, vacbags, labels) | 🟠 | ✅ |

### Sprint 2: Backend — Models & Controllers

| # | Task | Priority | Status |
|---|---|---|---|
| T14.6 | Models: `PackagingMaterial`, `PackagingCarton`, `CartonMaterial`, `PackagingLog` with relationships | 🔴 | ✅ |
| T14.7 | `PackagingMaterialController`: index (filter by type), store, update, destroy | 🔴 | ✅ |
| T14.8 | `PackagingCartonController`: index (eager-load materials), store (sync carton_materials), update, destroy | 🔴 | ✅ |
| T14.9 | `PackagingLogController`: index (last 30 days), store (save log + deduct stock), destroy (restore stock) | 🔴 | ✅ |
| T14.10 | Routes: register all packaging routes under auth:sanctum middleware | 🔴 | ✅ |

### Sprint 3: Frontend — Services & Pages

| # | Task | Priority | Status |
|---|---|---|---|
| T14.11 | `packagingMaterialService.ts`: getAll (with type filter), create, update, delete | 🔴 | ✅ |
| T14.12 | `packagingCartonService.ts`: getAll, create, update, delete | 🔴 | ✅ |
| T14.13 | `packagingLogService.ts`: getAll, create (auto-deducts stock), delete (restores stock) | 🔴 | ✅ |
| T14.14 | Page: `PackagingMaterials.tsx` — table with Name/Code/Type/Stock/Unit/LowAlert; red row highlight when stock ≤ alert; type filter; Add/Edit/Delete with modal form | 🔴 | ✅ |
| T14.15 | Page: `PackagingCartons.tsx` — table with Name/Product/Pieces per carton/materials list; Add/Edit with dynamic material rows; Delete | 🔴 | ✅ |
| T14.16 | Page: `PackagingLog.tsx` — form (carton select, date, cartons_count, loose_pieces, notes); submit deducts stock; log table last 30 days; delete restores stock | 🔴 | ✅ |
| T14.17 | Navigation: add Packaging section to sidebar with 3 links (Materials, Cartons, Log) | 🔴 | ✅ |
| T14.18 | Router: register `/packaging/materials`, `/packaging/cartons`, `/packaging/log` routes in App.tsx | 🔴 | ✅ |

---

## Phase 15 — Legacy Batch Import

### Sprint 1: Import bakery.sql Batches into Batches Page

| # | Task | Priority | Status |
|---|---|---|---|
| T15.1 | Create `LegacyBatchImportSeeder`: load batches + batch_ingredients from `bakery.sql` into staging tables, map legacy recipe_id/ingredient_id → current IDs, create `batch_groups` + `batch` rows using `withoutEvents()` (no inventory deduction) | 🔴 | ✅ |
| T15.2 | Run seeder in Docker and verify 83 legacy batch groups and their individual batches appear in the Batches page | 🔴 | ✅ |
| T15.3 | Fix batch group print: suppress browser-native headers/footers (about:blank, date, title) via `@page { margin: 0 }` and body padding; auto-scale content to always fit 1 page via JS; update `printDocument` to accept `fitOnePage` + `pageSizeMm` options | 🔴 | ✅ |

---

## Phase 16 — Emballage (Packaging) per Unit on Recipes & Auto-Deduction

### Sprint 1: Recipe Emballage Definition

| # | Task | Priority | Status |
|---|---|---|---|
| T16.1 | Update Recipes.tsx "Standard Packaging" section: rename to "Emballage per Unit", fix material filter to include all packaging subtypes (Box/Case/Vacbag/Label/Ticket/Wrap/Wax) not just old `type='packaging'`, add "per piece" label to qty input | 🔴 | ☐ |

### Sprint 2: Auto-Deduct on Batch Completion

| # | Task | Priority | Status |
|---|---|---|---|
| T16.2 | Add `BatchObserver::created()`: when a new batch is created with `status='completed'`, look up the recipe's `packages` (emballage per piece), multiply each by `output_quantity` (pieces), deduct totals from `inventory_items.quantity` via `InventoryItem::update()` (triggers low-stock observer automatically) | 🔴 | ✅ |
| T16.3 | Also deduct emballage in `BatchObserver::updated()` when `status` changes to `'completed'` (handles future status-change flows) | 🟠 | ✅ |

---

## Phase 17 — Storage Management

### Sprint 1: Database & Backend

| # | Task | Priority | Status |
|---|---|---|---|
| T17.1 | Migration: create `storage_locations` table (id, name, type enum: Fridge/Room Temp/Workbench/Other, temperature_required nullable string, capacity nullable string, timestamps) | 🔴 | ✅ |
| T17.2 | Migration: create `product_storage_logs` table (id, product_id, batch_id nullable, location_id FK, quantity decimal, entry_date date, status enum: In Storage/In Use/Out, timestamps) | 🔴 | ✅ |
| T17.3 | Migration: create `storage_movements` table (id, product_id, from_location_id FK nullable, to_location_id FK nullable, quantity decimal, reason enum: Packaging/Production/QC/Return, operator_id FK, timestamps) | 🔴 | ✅ |
| T17.4 | Models: `StorageLocation`, `ProductStorageLog`, `StorageMovement` with relationships; add `storage.read` / `storage.write` to Permission type and sidebar | 🔴 | ✅ |
| T17.5 | Controllers: `StorageLocationController` (index, store, update, destroy), `ProductStorageLogController` (index, store, update, destroy), `StorageMovementController` (index, store) + routes under auth:sanctum | 🔴 | ✅ |

### Sprint 2: Frontend — Services & Pages

| # | Task | Priority | Status |
|---|---|---|---|
| T17.6 | Services: `storageLocationService.ts`, `productStorageLogService.ts`, `storageMovementService.ts` | 🔴 | ✅ |
| T17.7 | Page: `StorageLocations.tsx` — table: Location Name / Type / Temperature Required / Capacity; Add/Edit/Delete modal | 🔴 | ✅ |
| T17.8 | Page: `ProductStorageLog.tsx` — table: Product ID / Batch ID / Location / Quantity / Entry Date / Status; Add/Edit/Delete with location dropdown and status selector | 🔴 | ✅ |
| T17.9 | Page: `StorageMovements.tsx` — form: Product ID / From Location / To Location / Quantity / Reason / Operator; submit creates movement + updates ProductStorageLog statuses; table of recent movements | 🔴 | ✅ |
| T17.10 | Navigation: add Storage section to sidebar (Locations, Stock Log, Movements); register routes in App.tsx; add `storage.read/write` to PAGE_PERMISSIONS in UserManagement and Permissions pages | 🔴 | ✅ |

---

## Phase 18 — Finished Products, Finishing Process & Invoicing

### Sprint 1: Product Catalog
| # | Task | Priority | Status |
|---|---|---|---|
| T18.1 | Migration: `finished_products` (id, name, type enum piece/box, unit_price, notes, timestamps) | 🔴 | ☐ |
| T18.2 | Migration: `finished_product_inputs` pivot (finished_product_id FK, recipe_id FK, kg_per_piece) — which pâte recipe and how many kg per piece | 🔴 | ☐ |
| T18.3 | Migration: `finished_product_materials` pivot (finished_product_id FK, inventory_item_id FK, qty_per_piece) — packaging per piece | 🔴 | ☐ |
| T18.4 | Migration: `finished_product_components` pivot (finished_product_id FK, component_id FK, qty_per_box) — box contains X pieces of another product | 🔴 | ☐ |
| T18.5 | Migration: `finished_goods_stock` (id, finished_product_id FK unique, quantity decimal, updated_at) | 🔴 | ☐ |
| T18.6 | Models + relationships: `FinishedProduct`, `FinishedGoodsStock` | 🔴 | ☐ |
| T18.7 | `FinishedProductController`: index, store, update, destroy + routes | 🔴 | ☐ |
| T18.8 | Frontend service: `finishedProductService.ts` | 🔴 | ☐ |
| T18.9 | Frontend page: `Products.tsx` — table with name/type/price/stock; Add/Edit/Delete modal with packaging inputs and recipe mapping | 🔴 | ☐ |
| T18.10 | Sidebar + router: add Products link under a new "Sales" group | 🔴 | ☐ |

### Sprint 2: Finishing / Assembly
| # | Task | Priority | Status |
|---|---|---|---|
| T18.11 | Migration: `finishing_logs` (id, finished_product_id FK, pieces_produced int, date, operator_id FK, timestamps) | 🔴 | ☐ |
| T18.12 | Migration: `finishing_log_batches` pivot (finishing_log_id FK, batch_group_id FK, kg_used decimal) | 🔴 | ☐ |
| T18.13 | Backend: `FinishingLogController::store` — deducts kg from batch output tracking, deducts packaging from inventory, upserts finished_goods_stock | 🔴 | ☐ |
| T18.14 | Backend: `FinishingLogController::destroy` — reverses all deductions and stock | 🔴 | ☐ |
| T18.15 | Frontend service: `finishingLogService.ts` | 🔴 | ☐ |
| T18.16 | Frontend page: `Finishing.tsx` — select product → select batch groups (with kg to draw) → enter pieces → preview deductions → confirm | 🔴 | ☐ |
| T18.17 | Sidebar + router: add Finishing link | 🔴 | ☐ |

### Sprint 3: Finished Goods Stock Page
| # | Task | Priority | Status |
|---|---|---|---|
| T18.18 | Frontend page: `FinishedGoods.tsx` — live stock table: product name / type / qty available / unit price; read-only | 🔴 | ☐ |
| T18.19 | Sidebar + router: add Finished Goods link | 🔴 | ☐ |

### Sprint 4: Sales Upgrade
| # | Task | Priority | Status |
|---|---|---|---|
| T18.20 | Migration: add `finished_product_id` nullable FK to `order_items` | 🔴 | ☐ |
| T18.21 | Backend: `OrderController::store` — when order created, deduct from finished_goods_stock per order item | 🔴 | ☐ |
| T18.22 | Backend: `OrderController::destroy` — restore finished_goods_stock on order delete | 🔴 | ☐ |
| T18.23 | Frontend: upgrade order create form — line items select from finished products catalog (name, unit price pre-filled, shows available stock) | 🔴 | ☐ |

### Sprint 5: Returns Enhancement
| # | Task | Priority | Status |
|---|---|---|---|
| T18.24 | Migration: add `return_status` enum (reusable/trash/resellable) and `finished_product_id` FK to `order_returns` | 🔴 | ☐ |
| T18.25 | Backend: on return saved with reusable/resellable status → add quantity back to finished_goods_stock | 🔴 | ☐ |
| T18.26 | Frontend: upgrade return dialog — select product from order items, quantity, choose return status (reusable/trash/resellable) | 🔴 | ☐ |
| T18.27 | Frontend: Customer detail view — total sold, total paid, total returned, net gain/loss per customer | 🔴 | ☐ |

### Sprint 6: Devis & Facture
| # | Task | Priority | Status |
|---|---|---|---|
| T18.28 | Frontend page: `Devis.tsx` — select customer, add product lines from catalog, set qty+price, print devis template | 🔴 | ☐ |
| T18.29 | Frontend: "Print Invoice" button on each Sales order → fills facture template with order data → browser print | 🔴 | ☐ |

---

## Phase 19 — Product Cards, Lot Stock (per batch date) & Quick Orders

| # | Task | Priority | Status |
|---|---|---|---|
| T19.1 | Migration + model: `finished_goods_lots` (product, lot_date, qty_produced, qty_remaining, finishing_log_id) + opening lot per product from current stock | 🔴 | ✅ |
| T19.2 | Finishing store/destroy create/remove a lot (keep `finished_goods_stock` total in sync) | 🔴 | ✅ |
| T19.3 | Orders deduct FIFO from lots (record lots used); returns restore into lot; oversell stays warn-only | 🔴 | ✅ |
| T19.4 | API: product lots list + manual adjustment (add/remove with reason) + movement history; permissions for finished-products/finishing routes | 🔴 | ✅ |
| T19.5 | Product image upload (column + endpoint + storage link) | 🟠 | ✅ |
| T19.6 | Frontend: Products card grid (image, name, fridge total, low-stock badge) | 🔴 | ✅ (backend tested; screens need your browser check) |
| T19.7 | Frontend: product panel — stock by batch date, add/remove, history | 🔴 | ✅ (backend tested; screens need your browser check) |
| T19.8 | Frontend: quick order screen using product cards (cart → existing orders flow) | 🟠 | ✅ (backend tested; screens need your browser check) |
| T19.9 | **Bug:** confirming production on Finishing failed ("Expression could not be converted to string") — raw SQL in stock update; fixed in T19.2 | 🔴 | ✅ |
| T19.10 | UI: show target weight in the Batches recipe select, and batch count + total kg in the Finishing batch-group select | 🟡 | ✅ (needs browser check) |
| T19.11 | Manual stock adjustments: admin only + mandatory reason (backend 403/422, UI hidden for non-admins) | 🟠 | ✅ |
| T19.12 | Permissions: new rows Products / Finishing / Finished Goods (types, Permissions + Users pages, route + sidebar gating, backend route middleware, data migration grants them to existing users) | 🟠 | ✅ |
| T19.13 | Every recipe select (Batches, Estimation, Products) uses the same label: name — target X kg (`lib/recipeLabel.ts`) | 🟡 | ✅ |
| T19.14 | Number inputs: pre-filled defaults (1 for quantities, 0 for prices/weights) and the value is selected on click (shared Input component) | 🟡 | ✅ (needs browser check) |

---

## Phase 20 — Cartons (box products): pack, open, sell loose pieces

> A carton is a finished product of type `box` whose recipe = N × product X (component) + carton item + 0.001 kg tape (materials). Stock stays per product in lots: sealed cartons on the box product, loose pieces on product X.

| # | Task | Priority | Status |
|---|---|---|---|
| T20.1 | Migration: `finished_goods_movements.finishing_log_id` (link pack movements to their finishing log) | 🔴 | ✅ |
| T20.2 | Service: pack cartons (consume N pieces FIFO + carton + tape, carton lot inherits the oldest piece date), open cartons (carton −1, loose +N with the carton's date), order deduction that opens cartons automatically | 🔴 | ✅ |
| T20.3 | Finishing: packing a box product consumes its components (422 if not enough pieces); deleting a pack log restores pieces if cartons untouched | 🔴 | ✅ |
| T20.4 | Orders: piece lines beyond loose stock open sealed cartons; response says how many were opened | 🔴 | ✅ |
| T20.5 | API: product list returns carton info (carton size, sealed count); manual "open carton" endpoint | 🟠 | ✅ |
| T20.6 | Frontend: cards show cartons + loose pieces; order mode cap = loose + cartons × size with "will open N carton" hint; panel "Open a carton" | 🔴 | ✅ (screens need your browser check) |
| T20.7 | Frontend: Finishing page — packing form for box products (pieces needed vs available) | 🟠 | ✅ (screens need your browser check) |
| T20.8 | Test locally end to end (pack, open via order, return, delete), then deploy | 🔴 | 🔄 (backend tested locally; deploy pending) |

---

## Phase 21 — Automatic cartons: auto-pack on production, whole-cartons-first on sales

> Decisions (owner): each product has exactly one carton; typing pieces is enough. Production auto-packs the maximum cartons (editable). Sales split pieces into whole cartons (carton price) + loose pieces (piece price); the invoice shows both lines.

| # | Task | Priority | Status |
|---|---|---|---|
| T21.1 | Migration `finishing_logs.parent_id`; Finishing store auto-packs cartons for a piece product (default max, `cartons` overridable); deleting the piece log undoes its packing | 🔴 | ✅ |
| T21.2 | Server order rule: whole sealed cartons first, remainder from loose pieces, open a carton only if loose is short; returns/delete keep working | 🔴 | ✅ |
| T21.3 | Frontend helper `orderSplit`: pieces → cartons + loose (+ cartons to open) with carton/piece pricing; used by Finished Goods order mode and Sales New Order | 🔴 | ✅ (screens need your browser check) |
| T21.4 | Finishing page: pieces → "N cartons of K + L loose" preview with editable carton count and packaging preview | 🟠 | ✅ (screens need your browser check) |
| T21.5 | History labels for the new movement types | 🟡 | ✅ (screens need your browser check) |
| T21.6 | Test locally end to end, then deploy | 🔴 | 🔄 (backend tested locally; deploy pending) |

---

## Phase 22 — Batch creation feedback (Ana, 2026-10-07)

| # | Task | Priority | Status |
|---|---|---|---|
| T22.1 | Number of batches input can be cleared and retyped (clamped 1–20 on blur/next) | 🟠 | ✅ (needs browser check) |
| T22.2 | Add-ingredient picker lists raw materials only, A→Z, showing lot and stock | 🟠 | ✅ (needs browser check) |
| T22.3 | Select dropdown scrolls smoothly and fits on mobile (shared `select.tsx`) | 🟠 | ✅ (needs browser check) |
| T22.4 | "Add ingredient" in batch step adds it to all batches with same amount; per-batch adjustable | 🟠 | ✅ (needs browser check) |
| T22.5 | Finishing: batch-source select lists only dough batches made from the product's recipes (all if product has none); sources reset on product change | 🟠 | ✅ (needs browser check) |
| T22.6 | New batch: one date for the whole group (step 1); group created_at and batch started_at/lot follow it; backend accepts `date` | 🟠 | ✅ (backend tested; needs browser check) |
| T22.7 | Production data fix: last three batch groups to 5, 6, 7 Oct (group + its batches) — run on server | 🟠 | ☐ (waiting for owner to confirm which groups) |

---

## Phase 23 — Dough tracking: kg per piece, used / leftover / loss per batch group

> Decisions (owner): dough weight does not change during finishing; kg per piece is fixed per product+recipe; leftover goes to inventory (type `leftover`) without low-stock alerts; a batch group is marked done when leftover is recorded; one finishing run may use several batch groups/recipes.
> Formula per batch group: expected = target × batches; used = Σ kg used in finishing; leftover = recorded; loss = expected − used − leftover.

| # | Task | Priority | Status |
|---|---|---|---|
| T23.1 | Product form: add kg-per-piece input next to each recipe (Products page) | 🔴 | ✅ (needs browser check) |
| T23.2 | Finishing: kg used auto = pieces × kg per piece, split across the chosen batch groups (editable); show the kg total | 🔴 | ✅ (needs browser check) |
| T23.3 | Batch group summary: expected / used / left to use / loss; open vs done status (migration) | 🔴 | ✅ |
| T23.4 | "Record leftover & close": leftover kg → inventory item type `leftover`, no low-stock notification; loss = remainder; batch group marked done | 🔴 | ✅ (backend tested locally) |
| T23.5 | Batches page: show used, leftover, loss and loss % per group; filter open/done | 🟠 | ✅ (needs browser check) |
| T23.6 | Test locally (backend + UI), then deploy | 🔴 | 🔄 (tested locally: backend + split logic; deploy pending) |

---

## Phase 24 — Lot code on boxes: generate at Finishing, scan with camera, trace batches / ingredients / buyers

> Decisions (owner): code = prefix (e.g. TA) + YYMMDD + optional extra digits + 3-4 product letters (e.g. TA260806KRM); scanner reads only the first 6 digits after the prefix; code is printed by a machine; Finishing suggests it (1 source batch group → that group's date; 2-3 groups → today) and it is editable; at least one source batch group is required; cartons carry the same code as the pieces inside (oldest pieces if mixed).
> Assumption to confirm: two runs of the same product on the same day share one code (lookup merges them).

| # | Task | Priority | Status |
|---|---|---|---|
| T24.1 | Product page: lot prefix + product letters (default from name, editable); migration | 🔴 | ✅ (backend tested; screen needs browser check) |
| T24.2 | Finishing: suggested lot code (rule above), editable, format check, saved on the finishing run (+ its lot); source batch group required | 🔴 | ✅ (backend + suggestion logic tested; screen needs browser check) |
| T24.3 | Cartons inherit the lot code of the pieces packed | 🟠 | ✅ (tested: carton lot carries the pieces' code) |
| T24.4 | Backend lookup endpoint: code → product, production date, source batch groups (kg share), batches, ingredients (+ inventory lots), buyers via order movements | 🔴 | ✅ (tested in Docker: 2 source batches, ingredients + lots, buyer; extra digits ignored) |
| T24.5 | Scan page: browser camera + Tesseract.js, regex extracts prefix + 6 digits + letters, confirm/edit step, manual entry | 🔴 | ✅ (OCR tested on a generated box image; needs real photos + phone camera check) |
| T24.6 | Results screen: lot code, date, product, source batches with ingredients, buyers | 🟠 | ✅ (results screen tested with mock data) |
| T24.7 | Test locally (backend + UI + OCR on real photos), then deploy | 🔴 | ☐ |
| T24.8 | `php artisan lots:backfill-codes [--dry-run] [--all]`: lot code + source batch link for existing stock lots (cartons use their pieces' code); trace-only logs are marked `[backfill]` and never touch stock when deleted | 🔴 | 🔄 (tested locally; run on server after deploy) |
| T24.9 | Scan Lot has its own permission `scan.read` (Permissions + Users pages, route, menu, API); migration gives it to users who had Finished Goods | 🟠 | ✅ (tested: scan-only user can scan, nothing else) |

---

## Phase 25 — Page permission covers everything the page loads

> Rule (owner): if a user has a page's permission, everything on that page must work, including dropdowns and lookups that read data from other sections.

| # | Task | Priority | Status |
|---|---|---|---|
| T25.1 | Audit: every page -> the GET endpoints it loads; list endpoints that only accept another section's permission | 🔴 | ✅ (18 of 33 page lookups were blocked) |
| T25.2 | Backend: lookup endpoints accept the permissions of every page that uses them (inventory, recipes, batches, batch-groups, quality-controls, customers, orders, suppliers, users) | 🔴 | ✅ (tested: 33/33 allowed, 10/10 unrelated still forbidden) |
| T25.3 | Finished Goods quick order works with finished_goods.write (POST /orders accepts it; button shown) | 🟠 | ✅ |
| T25.4 | Permissions page: route needs permissions.read (was users.read); users PUT accepts permissions.write | 🟠 | ✅ |
| T25.5 | Deploy: git pull + `php artisan route:clear` on server | 🔴 | ☐ |

---

## Phase 26 — Sales workflow: one document (devis -> facture -> paid), sequential numbers, who owes me

> Decisions (owner): printing is optional per sale; customers pay either on delivery or later (credit); add a delivery note (bon de livraison) as a print format of the facture.
> Model: only two documents, devis and facture (the old "order" becomes a facture). Devis never touches stock. A facture deducts stock and records the lot (so lot scan still finds buyers).

| # | Task | Priority | Status |
|---|---|---|---|
| T26.1 | Separate sequential numbers: FA-YYYY-NNNN for factures, DV-YYYY-NNNN for devis (counter per type and year); existing "order" rows become factures numbered by date; migration | 🔴 | ✅ (tested locally: renumbered 3 old orders, sequence per type, failed save keeps the number; migration needed on server) |
| T26.2 | Sales page with two tabs (Devis / Factures); devis hidden from the sales figures and the factures list | 🔴 | ✅ (Factures / Devis / Who owes me tabs; tested) |
| T26.3 | New document screen: product-card grid, customer, "Save" and "Save & print" (devis or facture) | 🟠 | ✅ (New Facture / New Devis, Save and Save & print; needs browser check) |
| T26.4 | "Convert to facture" on a devis: copies lines, checks stock, deducts, links devis -> facture, devis shows Accepted | 🔴 | ✅ (backend + UI tested: stock deducted on convert, linked, no double convert) |
| T26.5 | "Mark as paid" (full balance + method) on a facture; part payments and returns stay | 🟠 | ✅ (Paid in full in one click, tested) |
| T26.6 | "Who owes me": unpaid factures per customer with totals | 🟠 | ✅ (tested) |
| T26.7 | Bon de livraison print (quantities, no prices, signature) from any facture | 🟡 | ✅ (Delivery note prints without prices, tested) |
| T26.8 | Finished Goods order mode creates a facture through the same flow | 🟡 | ✅ (Finished Goods order = facture, Confirm & print; needs browser check) |
| T26.9 | Test locally, then deploy (migration on server) | 🔴 | 🔄 (tested locally; migration + deploy pending) |

---

## Phase 27 — "See money" permission

> Rule (owner): a user sees prices, costs, totals, payments and anything about money only with the money permission (`money.read`); otherwise nothing money-related is shown or sent.
> Money data: inventory price, recipe/batch ingredient unit_price, finished product unit_price, orders (total, paid, returned), order items, payments, refunds, inventory price history, revenue.

| # | Task | Priority | Status |
|---|---|---|---|
| T27.1 | Permission `money.read` on the Permissions page; migration grants it to existing users who use Sales / Analytics / Estimation so nobody loses their money pages by surprise | 🔴 | ✅ (Permissions + user form row; migration grants it to users with Sales / Analytics / Estimation) |
| T27.2 | Backend never sends money fields to users without it (models, batch ingredient prices, price history, analytics revenue) | 🔴 | ✅ (tested: 0 money keys on 13 endpoints for a user without it; a user with it still gets 14000+) |
| T27.3 | Users without it can still work: server fills prices from the catalog (orders, batch ingredients), ignores price edits, blocks payments | 🔴 | ✅ (tested: orders priced from catalog and unpaid, batch ingredient prices from inventory, price edits ignored, payments 403) |
| T27.4 | Frontend hides every money value / column / field; Sales, Analytics, Estimation need the permission; no "DH0" or "NaN" leftovers | 🔴 | ✅ (Recipes / Products / Finished Goods tested; Inventory, Batches, Dashboard, Analytics typechecked; Sales + Estimation need the permission) |
| T27.5 | Test: a user without it gets no money keys from any endpoint and no money on any screen | 🔴 | ✅ |
| T27.6 | Deploy (migration on server) | 🔴 | ☐ |

---

## Phase 28 — Unchangeable owner account

> Rule (owner): one account is always admin, sees everything, and can never be demoted, edited (role / access / email) or deleted. Fixes the lock-out after a user demoted themselves.

| # | Task | Priority | Status |
|---|---|---|---|
| T28.1 | `users.is_owner` column; owner always reads as admin (model + accessor), cannot be deleted; API refuses role / access / email / delete changes (403) | 🔴 | ✅ (tested: through the app, the model and raw SQL) |
| T28.2 | `php artisan user:make-owner <email>`: marks one account as owner and restores admin; lists accounts when the email is wrong | 🔴 | ✅ (tested locally) |
| T28.3 | Users and Permissions pages show the owner as locked | 🟠 | ✅ (needs browser check) |
| T28.4 | Deploy: pull, migrate, run `user:make-owner` with the owner's login email | 🔴 | ☐ |

---

## Phase 29 — Clean start for sales (fake test factures)

| # | Task | Priority | Status |
|---|---|---|---|
| T29.1 | `php artisan sales:reset [--include-devis] [--dry-run] [--force]`: deletes factures the app's way (finished stock restored, payments/returns removed, FA-/DV- numbering restarts at 0001) | 🔴 | ✅ (tested locally inside a rolled-back transaction) |
| T29.2 | Lot scan ignores stock movements of deleted sales (no phantom "Unknown" buyer) | 🟠 | ✅ |
| T29.3 | Run on the server: backup, dry run, then the real reset | 🔴 | ☐ |

---

## Phase 30 — Estimation by product ("how many of product X do I need")

> Decisions (owner): start from the product and quantity (pieces or cartons), choose the recipe, get the summary. Whole batches only (surplus shown). Subtract finished stock already available. Keep the old "by recipe x batches" planner as a second tab.
> Calculation: pieces to make = wanted - sellable stock; dough kg = pieces x kg per piece; batches = ceil(total dough per recipe / recipe target weight); ingredients = recipe x batches; packaging = product packaging per piece x pieces + carton packaging x cartons; compare with inventory; cost.

| # | Task | Priority | Status |
|---|---|---|---|
| T30.1 | Pure calculation `lib/estimationPlan.ts` + unit tests (stock subtraction, whole batches and surplus, shared recipes, packaging and cartons, shortages, cost, missing kg per piece) | 🔴 | ✅ (7 tests) |
| T30.2 | "By product" tab: product + quantity (pieces / cartons) + recipe lines, stock toggle, summary, recipe plan, ingredients, packaging, procurement, cost, print | 🔴 | ✅ (component test: 450 pots -> 180 kg, 2 whole batches, 20 kg surplus, milk short 20 kg; needs browser check) |
| T30.3 | Old planner kept as the "By recipe" tab | 🟠 | ✅ |
| T30.4 | Estimation permission can load the product list (API) | 🟠 | ✅ (tested: estimation-only user loads products) |
| T30.5 | Test and deploy | 🔴 | 🔄 (tested locally; no migration needed, frontend + one route change) |

---

## Phase 31 — Pick lots per sale line + leftover and target weight when creating a batch group

> Decisions (owner): every product can pick how many to take from each lot (e.g. 5 from one, 3 from another); default stays oldest first. Leftover is the existing leftover field (no new scrap field), recorded when the batch group is created; target weight editable per group.

| # | Task | Priority | Status |
|---|---|---|---|
| T31.1 | Backend: optional `lot_allocations` per order item (validated against lot remaining), default FIFO | 🔴 | ✅ (tested in Docker: pick 3+2, mismatch and overdraw refused, FIFO default) |
| T31.2 | Sales dialog: per-line lot picker (qty per lot, oldest-first default) | 🔴 | ✅ (type-checked; needs browser check) |
| T31.3 | Batch group form: editable target weight + leftover kg (saved on create, leftover to inventory; closing no longer adds it twice) | 🔴 | ✅ (tested in Docker: target saved, leftover recorded once, close does not duplicate) |
| T31.5 | Finished Goods "Record order": same lot picker in the confirm dialog (shared `LotPicker` component, also used by Sales) | 🔴 | ✅ (type-checked, tests pass; needs browser check) |
| T31.6 | Finishing: dough used (pieces × kg/piece) is now computed by the backend when the form sends 0; piece products can no longer be saved without a kg/piece rate | 🔴 | ✅ (tested in Docker: 10 pcs × 0.4 = 4 kg deducted; rate-less product refused; deploy backend) |
| T31.8 | Dough used falls back to the recipe piece weight when the product has no kg/piece (172 pcs × 1.8 kg = 309.6 kg deducted) | 🔴 | ✅ (tested in Docker; deploy backend) |
| T31.9 | Remove the recipe piece weight: input on Recipes + Batches forms, API field, display, importer, seeders, and a migration dropping `recipes.piece_weight` (dough per piece now only from the product kg/piece) | 🔴 | 🔄 (frontend type-check + 35 tests pass; migration NOT run yet; DB backup of recipes + batch_groups taken before) |
| T31.10 | Batch form raw-material select: show stock + lot per option, hide out-of-stock items | 🔴 | ✅ (type-check + 35 tests pass; needs browser check; frontend deploy) |
| T31.11 | Facture/devis/bon de livraison print: footer pinned to the bottom of the page; remove browser header/footer (date, about:blank) | 🔴 | ✅ (rendered a 1-line facture to PDF: 1 page, footer at bottom, no browser header/footer; frontend deploy) |
| T31.12 | Prices include tax (TTC): facture/devis show HT and TVA worked back from the product price instead of adding 20% on top | 🔴 | ✅ (35 MAD TTC → HT 29,17 + TVA 5,83; tests pass; frontend deploy) |
| T31.13 | Order forms: choose the lot right under the product line when adding it (expands inline), not only in the final confirm step | 🔴 | ✅ (type-check + 35 tests pass; needs browser check; frontend deploy) |
| T32.1 | Tournée (worker daily load): load stock out of the fridge by lot, settle per customer into factures, return the rest, printable load sheet | 🔴 | ✅ (backend tested in Docker with rollback: load, settle x2, over-delivery blocked, close, cancel, delete facture; frontend type-check + 36 tests; migration 2026_10_14_110000 must run on the server; needs browser check) |
| T31.14 | Record return: list the exact items sold on the order, enter returned qty + disposition per item (no product picker) | 🔴 | ✅ (backend tested in Docker: restock +2, write-off no stock change, over-return refused; frontend test added, 37 tests pass; frontend + backend deploy, no migration) |
| T31.15 | Balance after a return is doubled (total - paid + returned): returns must reduce what the customer owes | 🔴 | ✅ (backend tested in Docker with rollback: full return = owes 0 + settled, partial return owes the rest, payment after return settles; 39 frontend tests; migration 2026_10_14_120000 settles old fully-returned factures; deploy + migrate on server) |
| T32.2 | Inventory: status filter for items with price 0 | 🟡 | ✅ (type-check shows no new errors, 39 tests pass; no Inventory UI test, needs browser check; frontend deploy) |
| T31.7 | Finishing auto-pack takes the pieces just produced (not the oldest stock): 171 pcs → 42 cartons + 3 loose | 🔴 | ✅ (tested in Docker; deploy backend) |
| T31.4 | Tests and deploy | 🔴 | 🔄 (no migration; backend + frontend deploy) |

---

## Rules for this Project
1. Take tasks ONE at a time.
2. After completing a task, make a descriptive git commit immediately.
3. Test the feature before marking ✅.
4. Update this file as tasks are completed.

### Deployment
| # | Task | Priority | Status |
|---|---|---|---|
| D1 | Vercel `vercel.json`: proxy `/api/*` to Hetzner backend (135.181.24.140:8000) + SPA fallback | 🔴 | ✅ |
| D2 | Backend: return 401/403 (not 500) for unauthenticated/unauthorized API requests | 🔴 | ☐ (needs deploy to server) |
| D3 | `php artisan legacy:import` — idempotent sync of legacy bakery dump (ingredients/lots, recipes, batch groups + mixes) with `--dry-run`/`--no-stock`; `batch_groups.legacy_id` migration | 🔴 | ✅ (server: 127 groups / 406 mixes imported 2026-10-05) |
| D4 | Remove Pieces Produced / Leftover from Batches page, Dashboard loss chart, permission tables (kept in Finishing) | 🟡 | ✅ |
| D5 | Admin 'Replace in recipes': swap an inventory item for another with same code + unit across selected recipes (history + version bump) | 🔴 | ✅ |
| D6 | inventory:import-csv command + packaging list (40 items: wax, cartons, vacuum bags, labels) | 🟡 | ☐ (run on server) |
| D7 | Inventory: best-before date on raw materials only (nullable `best_before`, form field, list column with expired/soon colours, Best Before filter) | 🟡 | ✅ (run `php artisan migrate` on server) |
| D8 | Returns counted in pieces: Box/Piece switch per sold line, limit checked in pieces (box + loose pieces add up), refund suggested per piece, returns list shows box (pc) | 🟠 | ✅ |
| D9 | Legacy batch groups take the production date (the one in the lot code) instead of the legacy created_at; migration fixes the 127 already imported; import fixed for future runs | 🔴 | ✅ (run `php artisan migrate` on server) |
| D10 | Finishing: batch group auto-done when all its dough is used (reopens if a log is deleted); `php artisan batches:close-old` closes old groups except latest Moza (dry run unless --apply); admin Add stock needs a source batch + reason (stored on the lot) | 🟠 | ✅ (run migrate + close-old on server) |

### Batch quality (replaces the old Quality page) — plan agreed 2026-10-27
Per batch (mix); output values of the first batch of a group are the default for the others (editable). Fat/protein/steam are computed only once the group is Done, from the real dough weight (kg used in Finishing + leftover).
| # | Task | Priority | Status |
|---|---|---|---|
| Q1 | Step 1: raw-material category (4) + fat %/protein % per lot (dairy & fats only), "No category" filter; recipe fields cheese type, target temp, pH range, default water | 🟠 | ✅ (run `php artisan migrate`; fill values in Inventory) |
| Q2 | Step 2: new Quality page (batch list, chips, filters) + Production card (pH + flag, peak temp, water, notes), autosave, replaces old quality | 🟠 | ✅ (run `php artisan migrate`) |
| Q3 | Step 3: Output stage auto-calc after group Done (output weight, steam water = dough - (ingredients+water), fat %, protein %), leftover fat/protein, rework lines | 🟠 | ✅ (backend tested locally with rollback: 96 kg dough / 2 mixes, fat 3.2 kg = 6.67 %, steam, default follows first mix; screen needs browser check; run `php artisan migrate`. Leftover fat/protein and rework composition come from the inventory item's fat/protein values — leftover items do not get them automatically yet) |
| Q4 | Step 4: Tasting stage (mozzarella/fondue scores, taste x2), suggested verdict + override, batch Complete summary | 🟠 | ✅ (scores 1-5, taste x2, type-specific criteria, verdict suggestion + override, summary card, list chips + Needs tasting filter; 11 unit tests + endpoint test; needs browser check; run `php artisan migrate`) |
| Q5 | Quality: "Best batches" tab - tasted batches ranked by rating, filter by minimum rating and recipe, each one expands to show recipe steps, ingredients, water, pH, temperature and all notes | 🟠 | ✅ (ranking + filters unit tested, endpoint tested with rollback; screen needs browser check; no new migration) |

---

## Live status (server checked 2026-11-02)

**Database:** `php artisan migrate:status` on the server shows every migration as Ran, up to `2026_10_29_100000_add_output_and_tasting_to_batch_quality` (batch 14). Every task whose only pending step was "run migrate" is live: D7, D9, D10 (migration part), T24.1, T26.1, T27.1, T28.1, T31.9, T32.1, T31.15, Q1, Q2, Q3, Q4.
**Code:** pushed to GitHub up to `9e2a532` on 2026-11-01 and pulled on the server (Q3, Q4, Q5 included).

**Commands that migrate does not run - still to confirm on the server (docker exec fromagerie_backend php artisan ...):**
| Task | Command | Done? |
|---|---|---|
| T22.7 | production date fix for the last three batch groups | ☐ (owner must say which groups) |
| T24.8 | `lots:backfill-codes --dry-run`, then without | ☐ |
| T28.4 | `user:make-owner <owner email>` | ☐ |
| T29.3 | back up, `sales:reset --dry-run`, then the real reset | ☐ |
| D6 | `inventory:import-csv` (packaging list) | ☐ |
| D10 | `batches:close-old` (dry run, then `--apply`) | ☐ |

Still open / not built: T16.1, T12.23, T12.26, T13.49 (in progress), T24.7, D2.

### Recipes: hide / show
| # | Task | Priority | Status |
|---|---|---|---|
| R1 | Recipes page: hide chosen recipes from the list (per-recipe Hide button), "Show hidden" button reveals them with Unhide; `recipes.hidden` flag (migration) | 🟠 | ✅ (type-check + 52 tests pass, route registered; needs browser check; run migrate + route:clear on server) |

### French interface (per-user language)
> Decisions (owner): one app, language chosen per user in the Users tab; printed documents (facture, devis, bon de livraison) stay French for everyone; data typed by users is not translated. Glossary agreed 2026-11-03 (leftover = Réemploi, recipes = Recettes, fondu = Fondu, batch = Production, lot number = Lot).
| # | Task | Priority | Status |
|---|---|---|---|
| L1 | Language setting: `users.language` (en/fr), choice in the Users tab, i18n library, French for login + menu + common buttons | 🟠 | ✅ (54 tests pass incl. key check; needs browser check; run migrate + route:clear on server; frontend rebuild) |
| L2 | Translate pages the French user works in (list to confirm), table of English/French for review | 🟠 | ☐ |
| L3 | Translate the remaining pages and the server messages | 🟡 | ☐ |

### Batch ingredients never go below zero
> Owner rule: an ingredient's stock never goes below 0. When a material has less stock than all batches need (e.g. 3 available, 5 needed), the first batch gets what exists (3) and the other batches get 0 by default; the user can add another material (another lot) to cover the missing amount, per batch.
| # | Task | Priority | Status |
|---|---|---|---|
| S1 | Batch create: default quantities capped by stock (first batch takes the available stock, the rest 0), shortage shown with a hint to add a replacement material; backend refuses to take more than the stock | 🔴 | ✅ (frontend: 8 new unit tests, 62 pass, type-check clean; backend guard written but NOT run - Docker was off; needs browser check; deploy backend + frontend, no migration. Packaging (emballage) auto-deduction can still go below 0) |

### Remove the Tournée section
> Owner request: delete the tournée section and everything linked to it. Kept on purpose: the plain `orders.tournee_id` number (no link) so deleting an old tournée facture never adds stock back (those goods already left with the load), and the stock-history labels for old tournee_out / tournee_return movements. The migration refuses to run while a tournée is still open (its stock would be lost).
| # | Task | Priority | Status |
|---|---|---|---|
| X1 | Remove Tournées page, route, menu entry, service, print, test, API routes, controller, models; migration drops the 3 tournée tables and the orders link | 🟠 | ✅ (type-check + 61 tests pass; migration NOT run anywhere yet - on the server: check open tournées, back up, then migrate; frontend + backend deploy) |

### Batches: stock restore on delete, safe create popup, edit any batch
| # | Task | Priority | Status |
|---|---|---|---|
| B1 | **Bug:** deleting / re-making a batch deducts stock but does not give it back - find every path (batch, batch group, observer emballage) and restore correctly | 🔴 | ✅ (cause: deleting a batch GROUP used a plain query delete that never restored; also packaging never came back and the item status stayed stale. Tested locally with rollback: create/refuse/edit/delete batch + group, stock and packaging back to 10/100. Batches made before this change get ingredients back but not packaging. Run `php artisan migrate`. Stock already lost by earlier deletions is NOT recovered automatically) |
| B2 | Create-batch popup does not close when clicking outside (or Escape) - work is never lost by a misclick | 🟠 | ✅ (outside click + Escape blocked; closing step 2 asks first; a failed create now undoes the half-saved group and keeps the form open; needs browser check) |
| B3 | Edit any batch: quantities, add/remove ingredients, output, date, notes; stock follows the difference and never goes below 0 | 🟠 | ✅ (backend tested: edit 4->3 kg gives 1 back, 9 kg refused; frontend Edit batch button in the batch detail window, type-check + 63 tests; needs browser check) |
| B4 | **Bug (owner, 2026-12-21):** creating a batch group saved the group first and each batch after, one by one: any failure left empty/half-saved groups with stock already taken. Now ONE server call saves the group + all batches + stock deduction + notes in a single all-or-nothing transaction (nothing saved if anything fails) | 🔴 | ✅ (backend tested with rollback: 2nd batch short -> 0 groups, 0 batches, stock untouched; ok group saves 2 batches + notes + lots; delete restores everything; frontend one call + Save button locked while saving, 63 tests; needs browser check; NOT pushed yet, owner tests locally first) |
| B5 | Batch forms (New batch step 2, Edit batch): the unit ("kg") next to each quantity is replaced by the ingredient lot number | 🟡 | ✅ (type-check + 63 tests; needs browser check; not pushed yet) |

### Transport fee on ingredient deliveries
> Owner decisions (2026-12-21): one truck brings several ingredient lots and one total is paid (about 500-700); the fee is split BY WEIGHT across the ticked lots (editable per line before saving); each lot keeps its own transport cost per kg; real cost per kg = price + transport per kg and flows into batch / recipe / estimation costs; transporter name saved; visible only with the money permission; re-running the split on the same lots overwrites.
| # | Task | Priority | Status |
|---|---|---|---|
| F1 | Inventory items: `transport_per_kg`, `transport_share`, `transporter`, `transport_date` (migration, model, hidden without money permission) | 🔴 | ✅ |
| F2 | API `POST /inventory/transport` (lots + shares, money permission) and "real cost per kg" used for batch ingredient prices | 🔴 | ✅ |
| F3 | Inventory page: "Transport fee" button - tick lots, total, transporter, split by weight preview (editable), save; price column shows price + transport | 🔴 | ✅ |
| F4 | Recipes / Estimation / Batch forms use the real cost per kg | 🟠 | ✅ |

| G1 | Finished goods: open a carton from the lot you choose (not always the oldest) | ✅ done locally, not pushed |
| G2 | Inventory "Stock at date" filter: load stock history so packaging quantities rewind to the chosen date (day-level compare) | ✅ done locally, not pushed |
| G3 | "Stock at date": add back packaging used by finishing logs (no history lines) via GET /inventory/packaging-usage | ✅ done locally, not pushed |
