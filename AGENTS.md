# AGENTS.md

Canonical engineering guide for **Tura Servis** — read this before writing code. It
describes the architecture, the hard rules, and the day-to-day commands. Humans
and AI agents both work from this file; `CLAUDE.md` simply imports it.

## Stack

- **Backend:** Laravel 13 · PHP 8.4+ · Pest 4 (tests on SQLite `:memory:`).
- **Frontend:** React 19 · TypeScript (strict) · Inertia.js v3 · Tailwind v4 · shadcn/ui · Vite.
- **Auth:** Laravel Fortify (login, registration, email verification, password reset, 2FA/TOTP).
- **Typed routes:** Laravel **Wayfinder** generates route/action helpers into `resources/js/{routes,actions}`. Never hardcode URLs — regenerate after any route change.
- **Packages of note:** `spatie/laravel-permission`, `spatie/laravel-activitylog`, `yadahan/laravel-authentication-log`.

Every PHP file starts with `declare(strict_types=1);`. Every model uses `HasUuids`. `CarbonImmutable` everywhere.

## Commands

```bash
composer dev              # Laravel serve + queue listener + Vite, concurrently
composer setup            # First-time install (env, key, migrate, npm, build)

composer lint             # Pint (fix)
composer lint:check       # Pint (check only)
composer test             # config:clear + pint check + pest
php artisan test --filter=TestName

npm run lint              # ESLint --fix
npm run lint:check        # ESLint check
npm run format            # Prettier write
npm run format:check      # Prettier check
npm run types:check       # tsc --noEmit
npm run build             # Vite production build

composer ci:check         # lint:check + format:check + types:check + test (CI parity)

php artisan wayfinder:generate --with-form --no-interaction   # after any route change
```

Feature tests touching the DB use `RefreshDatabase`. Cache/session are `array`, queue is `sync` in tests.

## Architecture

### Dual area: Panel (admin) vs App (member)

Code is mirrored under `Panel/*` (admin) and `App/*` (member):

- `routes/panel.php` — prefix `/panel`, middleware `auth, verified, user_type:admin, active_user, write_access, route_permission`.
- `routes/app.php` — prefix `/app`, middleware `auth, verified, user_type:member, active_user, write_access, bind_account`.
- `/dashboard` redirects by `user_type`; suppliers / inactive users are logged out.

The split is mirrored in `app/Http/Controllers/{Panel,App}/*`, `Requests/{Panel,App}/*`, `Resources/{Panel,App}/*`, `Events/{Panel,App,Auth}/*`, `Listeners/{Panel,App,Auth}/*`, `Services/{Panel,App}/*`, `resources/js/pages/{panel,app}/*`, and layouts `panel/` vs `app/`.

### Inertia shared props

`HandleInertiaRequests::share()` exposes exactly these app-wide props:

- **`auth`** — the single auth contract, discriminated by `auth.type: 'app' | 'panel'`. In React **never** read `usePage().props.auth` directly: use `useAppAuth()` in app-area code and `usePanelAuth()` in panel-area code. Never mix `AppUser` and `PanelUser`. Never add a second auth prop. Types in [resources/js/types/auth.ts](resources/js/types/auth.ts).
- **`branding`** — app identity (see [Branding](#branding)). Read via `useBranding()`.
- **`flash`** — toast/flash payloads (see [Toasts & flash](#toasts--flash)).
- **`navigation`** — the sidebar menu tree, built per-request from `MenuRegistry` for the user's area, permission-filtered and `order`-sorted (see [Module system](#module-system-extensibility)).
- **`name`**, **`sidebarOpen`**.

### Account ownership & scoping

`Account` is the central owner of member data. Members (`user_type:member`) and member-scoped records hang off `account_id`; admins have `account_id = null` and are cross-account.

Member-scoped models `use App\Concerns\BelongsToAccount`, which adds the `account()` relation **plus** a conditional global scope and a `creating` hook. The `BindCurrentAccount` middleware (alias `bind_account`, applied **only** in the member `app` group) binds the authenticated user's Account; while bound, every `BelongsToAccount` query auto-filters by `account_id` and new records get `account_id` auto-filled. Outside that context (panel/admin, seeders, jobs) nothing is bound → no scope, so admins stay cross-account.

**`account_id` is NEVER taken from request input** — derive it from the bound account or set it via the relation (`$account->things()->create([...])`).

### Event-driven side effects (hard rule)

Controllers stay thin; services hold business rules. Any side effect (activity log, notification, email) MUST flow through an `event() → listener` chain — never directly from a controller/service. Listener **auto-discovery** is used (no `EventServiceProvider $listen` array). Roughly ~80 events, ~119 listeners, ~22 notifications, 12 mailables, 1 job, 0 policies.

### Notification / email standard

A `Send{X}` listener stays thin and calls `$notifiable->notify(new {X}Notification(...))` (building any URL/token first). The `{X}Notification implements ShouldQueue`, declares `via = ['mail','database']` (or a subset), returns the Mailable from `toMail()`, and writes the in-app row via `toArray()`. The Notification is the single orchestration point for both in-app and (queued) mail — do **not** dispatch a Job from a listener for routine mail. Reach for a Job only when the mail needs an independent lifecycle (custom queue/retry/batch); the only Job today is `Auth/DetectNewDeviceLogin`. Mail views live in `resources/views/mail/`.

### Authorization

Spatie laravel-permission, **UI-driven** (no permission config file, no Artisan sync). Three pieces work together:

- **`Gate::before` for Super Admin** ([AppServiceProvider](app/Providers/AppServiceProvider.php)) — any user with the `Super Admin` role passes every `can()` check. Super Admin is **not** assigned individual permissions and is **never offered in role selects** (assigned only via seeder/console).
- **"Sahip" role (business owner)** ([OwnerRole](app/Support/Permissions/OwnerRole.php)) — the shop owner is **not** Super Admin: the role carries every `panel.*` permission as a real permission row, so the Ekip module can later narrow roles without changing the model. `php artisan turaservis:permissions` creates missing permissions (panel routes + module registry) and grants them all to Sahip; it runs from the seeder and `turaservis:install`, and must run after core updates. Never branch on role names in code.
- **`EnsureRoutePermission` middleware** (`route_permission`, panel group only) — convention: **route name = permission name**. Every named panel route is auto-protected by `$user->can($routeName)`. New panel routes are accessible only by Super Admin until the permission is curated. Exemptions: `panel.dashboard` and any `panel.profile.*` route (personal areas — profile/security/sessions/notifications are not permission-gated and are excluded from permission discovery).
- **The core is single-user.** There is no user, role (Görevler) or permission (Yetkiler) screen in the core: the setup wizard creates the owner (Sahip) and that user does everything. Those screens, their API routes (`api.settings.users|roles|permissions.*`) and MCP tools come with the **Ekip** module (`bsinternet/turaservis-ekip`, same route / permission names), together with `UserService` / `RoleService` and the user / role events, listeners and mails. The core keeps the models, `OwnerRole`, `UserHierarchy`, `PermissionService` (permission discovery for `turaservis:permissions` / install, plus the permission events) and the tables, so the same permission model works unchanged when Ekip is installed. `permissions` carries two UI-metadata columns: `group` and `label` (nullable; null → "Diğer" + the permission name). The `RolePermissionSeeder` seeds only the two system roles (`Super Admin`, `Admin`).

**Super Admin hardening:** Super Admin is never offered or editable from the role screens (Ekip enforces it: the role 404s, nothing can be named or renamed "Super Admin", system roles keep their names) — otherwise renaming a role would grant `Gate::before`. Completing a system update (`panel.system.update`) and changing the backup e-mail settings are **Super Admin only**, even if a role carries the permission.

**Security helpers:** [ThrottleAccountSecurity](app/Http/Middleware/ThrottleAccountSecurity.php) (web group) limits Fortify's unthrottled account-security endpoints (password confirm, 2FA enable/confirm/disable/recovery codes) to 6/min per user+IP; login is also capped at 30/hour per account. Changing the e-mail (requires the current password) sends `EmailChangedNotification` to the **old** address. Any URL the server will request on a user's behalf (integration URL fields, a module's webhook) must pass [PublicUrl](app/Support/Security/PublicUrl.php): validate with `App\Rules\PublicUrlRule` (already on `IntegrationFieldType::Url`), and send with `Http::withOptions(PublicUrl::requestOptions($url))` (null → don't send; pins the checked IP against DNS rebinding). The check is off in `local`/`testing` unless `TURASERVIS_PUBLIC_URL_CHECK` says otherwise. `TRUSTED_PROXIES` accepts IP/CIDR, `*`, or `cloudflare` ([TrustedProxies](app/Support/Security/TrustedProxies.php)). The `Link` preload header is capped at 20 assets (LiteSpeed rejects headers over 4 KB), and Vite keeps React in one chunk (two copies blank the page). On shared hosting a `public_html` folder next to the app (or one level up) is used as the public path.

Spatie's own `role` / `permission` / `role_or_permission` route-middleware aliases are registered (package default) but **unused** — this app gates by the `route_permission` convention, not per-route annotations. Introduce Policies only when route-level checks no longer fit (none today).

### Module system (extensibility)

Tura Servis is a core + modules product, so it ships a **module system** that lets composer packages add panel/app **menu, routes, permissions, screens and mail** without editing core. The mechanism is **Hook + Registry**, and it builds on Laravel's own primitives (package auto-discovery, provider lifecycle, typed registries) so dependency management, versioning, and namespace isolation come from the framework.

**Guiding principle:** `module.json` *declares* what to do (data); the artisan commands enforce *how* and the *safety*; real logic stays in typed PHP when needed (never inside strings/JSON).

#### Hook + Registry

- **Hooks** ([app/Support/Hooks/HookManager.php](app/Support/Hooks/HookManager.php), global `hooks()` helper) — the core fires named extension points; modules attach callbacks. `hooks()->do('panel.routes.register')` fires **inside** the panel middleware group, so module routes inherit the full stack (`route_permission`, etc.) and the `panel.` name prefix — they never hardcode the middleware. API: `action`/`do` for side effects, `filter`/`apply` for value transforms — hook arguments bind to the callback's parameters **in order** (for a filter the first is the value being transformed, e.g. `fn (array $blockers, ServiceRecord $record, string $to) => ...`); any further parameters are resolved from the container. Register callbacks in a provider's **`register()`** (before the core fires them); if a module depends on another module's registry contribution, write from `booted()` instead so ordering is moot.
- **Registries** ([MenuRegistry](app/Support/Registry/MenuRegistry.php), [PermissionRegistry](app/Support/Registry/PermissionRegistry.php)) — typed builders modules write into from the `{area}.menu.register` / `{area}.permissions.register` hooks. The **core's own menu** is registered the same way ([ModuleServiceProvider](app/Providers/ModuleServiceProvider.php)). The menu is permission-aware (`MenuRegistry` filters by `$user->can()`), `order`-sorted, rebuilt per request, and shared as the `navigation` Inertia prop. The sidebar ([components/{panel,app}/app-sidebar.tsx](resources/js/components/panel/app-sidebar.tsx)) renders it data-driven; PHP sends a **string icon key** resolved to a Lucide component via [navigation-icons.ts](resources/js/lib/navigation-icons.ts).

> In short: **hook = "when / where to contribute", registry = "what to add, typed".** The backbone is the registries' typed API, not arbitrary string logic; the hook only fires the contribution at the right moment.

#### Module = composer package

A module is an ordinary composer package, loaded by Laravel **auto-discovery** (`extra.laravel.providers` in its `composer.json`). There is **no PHP build step** — routes, controllers and registry contributions work the moment the package is required. **Build is front-end only** (Vite), after publishing.

```bash
composer require bsinternet/turaservis-ekip # backend works immediately (auto-discovery)
php artisan turaservis:install ekip                # reads module.json: publish + migrate + seed permissions
npm run build                      # compile the published front-end (or npm run dev)

php artisan turaservis:uninstall ekip              # reverse — BEFORE composer remove; --purge-data drops tables
composer remove bsinternet/turaservis-ekip
```

**Lifecycle order matters:** `turaservis:uninstall` must run **before** `composer remove`, because it reads what to reverse from `module.json`; remove the package first and the manifest is gone. Local development can skip publishing by developing modules in sibling folders (`../turaservis-*`), symlinked into `vendor/` by the path repository already in the root `composer.json`. Discovery scans only `vendor/bsinternet/turaservis-*/module.json` (config `turaservis.module_discovery_paths`).

Laravel registers package (module) providers **before** `bootstrap/providers.php`, so `HookManager` and every registry carry `#[Singleton]` instead of being bound in `ModuleServiceProvider` (a later `singleton()` would drop the module's hooks) — keep it that way for any new registry. Vite runs with `resolve.preserveSymlinks` so a symlinked module resolves `node_modules` from the project root; `InertiaPage::entry()` therefore returns the `vendor/…` path. The module's `require` line in the core `composer.json` / `composer.lock` is local only — **never commit it** (the core ships without modules).

**Module tests** live in the package's `tests/` folder and run **inside the host** on the core's `Tests\TestCase` + `RefreshDatabase` (bound in `tests/Pest.php` via the `../vendor/bsinternet/turaservis-*/tests` glob; phpunit suite `Modules`). Run them with `php artisan test --testsuite=Modules` (or a path); `composer test` includes them whenever a module is installed. The core CI has no modules, so the glob is empty and stays green. Module tests are plain Pest files: the package's `autoload-dev` is not loaded by the host, so keep helpers as functions in the test files (or in `src/`). The "with Ekip" case is tested without the Ekip module: create a second user and a narrow role in the test.

#### `module.json` manifest

Lives at the module root: identity + dependency gate + publish map + lifecycle flags. [ModuleManifest](app/Support/Modules/ModuleManifest.php) / [ModuleDiscovery](app/Support/Modules/ModuleDiscovery.php) are **read-only metadata** (for the install commands + a future Modules screen) — provider boot is left to Laravel.

```jsonc
{
  "key": "ekip",
  "name": "Ekip",
  "provider": "Bsinternet\\Turaservis\\Ekip\\EkipServiceProvider",
  "areas": ["panel", "app"],
  "requires": { "php": "^8.4", "laravel": "^13.0", "turaservis": "^1.0" }, // soft gate + UI; real deps live in composer.json
  "publish": [                                                          // source (pkg-relative) → target (project-relative)
    { "from": "resources/js/pages/panel", "to": "resources/js/pages/panel/ekip" },
    { "from": "resources/views/mail",     "to": "resources/views/vendor/ekip" }
  ],
  "migrate": true,            // run install migrations
  "permissions": "remove",    // uninstall behavior: "remove" | "keep"
  "purge_data": false,        // uninstall default: keep data unless --purge-data
  "enabled": true
}
```

The `publish` map is reversed on uninstall (DRY); a module that needs different behavior may declare separate `install` / `uninstall` blocks.

#### Routes, menu, permissions

- **Routes** — the core fires `hooks()->do('{area}.routes.register')` *inside* the middleware group; a module registers its routes there and inherits the stack + name prefix. Per the `route_permission` convention (route name = permission name) a module's panel routes are Super-Admin-only until their matching permission is curated.
- **Permissions** — modules register permissions in `PermissionRegistry` with a `source` (the module key, e.g. `$permissions->addMany('panel', [...], source: 'ekip')`). They surface in **"Rotalardan Keşfet"** on `composer require` (no install needed); `turaservis:install` also seeds them by `forSource('ekip')` **without assigning to any role** (role distribution stays an admin decision; Super Admin passes via `Gate::before`).
- **Menu** — same `MenuRegistry` as core; the `navigation` prop is **in addition** to the `auth` / `branding` / `flash` contract — never alter those.
- **API routes / MCP tools** — `hooks()->do('api.routes.register')` fires at the end of `routes/api.php` (inherits the API stack and `api.` prefix; route `api.{x}` needs permission `panel.{x}`); add matching MCP tools via the `mcp.tools` filter (`App\Mcp\ApiTool`). See [REST API & MCP](#rest-api--mcp-api-first).
- **Public routes** — `hooks()->do('web.routes.register')` fires at the end of `routes/web.php` (only the `web` middleware; the module adds `signed` / `throttle` itself), e.g. approving a quote from the tracking page.

#### Screen extension points (core never names a module)

| Where | Backend | Front end |
|---|---|---|
| Service record **page tab** (separate page) | `ExtensionRegistry::tab('service', key, title, route, icon, order, count)` — permission = route name; module page renders via `ServiceRecordPage::render()` | wrap the page in `ServiceRecordShell` |
| Detail **data** for service / customer / equipment / tracking page / member service detail | `ExtensionRegistry::detail(target, key, fn ($model, $request))` → `extensions.{key}` prop | read from the slot props |
| Customer card **tab** (in-page) | `detail('customer', …)` for data | `registerTab('customer', { key, title, icon, component })` |
| Cards / sections | `detail(…)` | `<Slot>`: `service.show.main`, `service.show.aside`, `service.actions` (flow buttons in the record header; the core has no free "change status" menu), `equipment.show`, `tracking.sections`, `app.service.show` |
| List **column / filter / scope / row action** (service, customer, equipment) | `column()` (optional `prefetch: fn (Collection $models) => $models->loadMissing(…)`, called once per page so values need no per-row query), `filter()` (query param `x_{key}`), `query()`, `action()`. A `query()` scope is not list-only: the `record_scope` middleware hides out-of-scope records from their own pages, and the dashboard and global search apply it too (`applyScope()`) | rendered by `components/panel/list-extensions`; custom cell via slot `{target}.cell.{key}` |
| Form fields: intake, service item, delivery | Intake data for the slot: `service.intake.values` filter (`array, ?User` → page prop `intakeExtensions`, slot `context`; API `service/options` → `extensions`). `service.intake.rules`, `service.item.rules`, `service.deliver.rules` filters on `extensions.{module}.*`; validated input arrives in `ServiceRecordCreatedEvent` / `ServiceItemAdded|UpdatedEvent` / `ServiceDeliveredEvent` (`$event->input['extensions']`). Editing an item opens with the module's values from the `service.item.form.values` filter (`array, ServiceItem`; charges page prop `itemExtensions[itemId]`). `ServiceItemRemovedEvent->item` is the removed item's attribute snapshot (`id`, `type`, `quantity`…), so a module finds its own link by `$event->item['id']` | `FormExtensionSlot` slots `service.intake.fields`, `service.intake.equipment` (new-device form), `service.item.fields`, `service.deliver.fields`. Slots receive the form's core values as `fields` and may fill them with `setField` (e.g. pick from a price list, suggest a model) |
| Status step form (e.g. checklist before "ready") | `service.transition.fields` filter (`bool, record, to`) marks the step as needing a form; `service.transition.rules` validates `extensions.*`; input arrives in `ServiceStatusChangedEvent->input` | slot `service.transition.fields` (context `{ record, to }`), opened by the core step button |
| Customer / equipment form fields | `customer.rules`, `equipment.rules` filters; initial values from `customer.form.values` / `equipment.form.values` (`array, ?model`); input arrives in `MemberCreated|UpdatedEvent` / `EquipmentCreated|UpdatedEvent` (`->input`) | slots `customer.form.fields`, `equipment.form.fields` |
| Inner (section) menus — **all** of them, no hard-coded lists: Tanımlamalar, Sistem Araçları, Genel Ayarlar, Servis Tanımları, Cihazlar (= the `equipment` menu group), Kullanıcılar (Ekip), Profil (panel/app), Hesabım | `MenuRegistry::child(area, parentKey, item)` (same key replaces), `update(area, key, attrs)`, `remove(area, key)`, `removeChild(area, parentKey, key)` — by key at any depth, no group name, registration order irrelevant (no hook priority needed). Item flags: `'collapsible' => false` (a section: one sidebar link, children only in the inner menu), `'sidebar' => false` (never in the sidebar; only feeds an inner menu, e.g. Profil, "Kullanıcı Ekle"), `'mobile' => 'tab' | 'primary'` (phone bottom bar: up to 3–4 tabs plus one raised main action; core: Başlangıç, Servisler, Müşteriler + Servis Kabul) | `useSectionItems(menuKey)` (an item key or a menu group key); `InnerSidebarLayout menuKey`; the sidebar hides `sidebar === false` items and empty groups |
| System items | `ServiceChargeService::addItem(..., system: true)` adds an item outside the work phase (e.g. a service fee at intake), `removeItem(..., system: true)` removes one past the item lock (e.g. a rejected quote clears the work); closed records still refuse. A module mails the customer via `ServiceCustomerNotifier::recipient($record)` (the customer's member user, or null) | — |
| Status flow | `service.statuses.register` (`add(code, name, color, order, source, manual: false)` keeps a status out of the manual status list: the module enters it itself via `ServiceRecordService::changeStatus()`, guarding entry and exit with `service.transition.blockers`), `service.transition.blockers`, `service.closing.blockers`, `service.item.blockers`, `service.diagnosis.blockers`, `service.totals.calculated`. Core rules: an accepted ("Kabul edildi") record only moves to İşlemde; items change only while work is in progress (not in Kabul edildi / Hazır); delivery only from Hazır; payments only in Hazır or after delivery (Ödemeler tab shows then), and the delivery sheet asks for the outstanding balance (payment, or an explicit "pay later"). Arıza tespiti (`service_diagnoses`, versioned: every save is a new `revision`) is entered only while the record is in work (not in Kabul edildi / Hazır / closed; a module may lock it via `service.diagnosis.blockers`, e.g. Teklif while an approval is pending); the intake (complaint, faults, accessories, note) is editable only in Kabul edildi; finding + work show on the delivery receipt, tracking page, member area and customer mails, the internal note never does; the `require_diagnosis` setting (default off) blocks Hazır without one | — |
| Item notes / free items | `service.items.annotations` filter (`array, ServiceRecord` → `[itemId => ['label' => 'Garanti kapsamında', 'free' => bool]]`, [ItemAnnotations](app/Support/Service/ItemAnnotations.php)): the note shows under the item on the charges page, receipt, tracking page, member area and customer mail; a free item is written as 0 to the customer. The core never changes the amount itself — the module writes what the customer pays to `payable_amount` from `service.totals.calculated`; the gap shows as a "Ücretsiz kalemler" row (`deduction`) and "Toplam" is the payable amount | `record.items[].note` / `.free`, `record.deduction` |
| Receipt / tracking text sections | `service.receipt.sections`, `service.tracking.sections` (`title`, `rows`, `text`; optional `image` = embedded PNG / JPEG data URI, e.g. a signature — anything else is dropped) | — |
| Section landing pages (Genel Ayarlar, Servis Tanımları, Tanımlamalar, Sistem Araçları) | a `child()` page becomes a card automatically (`icon` + `description` on the menu item); its status line comes from the `panel.settings.general.summaries` / `panel.settings.service.summaries` / `panel.definitions.summaries` / `panel.tools.summaries` filters (`[menu key => ['text' => …, 'warning' => bool]]`, [OverviewController](app/Http/Controllers/Panel/OverviewController.php)). Every page of a section requires its `….overview` permission (PermissionRequirements) | `SectionOverview` (`components/panel/section-overview`) |
| Custom fields (Servis Tanımları → Özel Alanlar) | core entities `customer` / `equipment` / `service`; a module adds its own entity on `custom-fields.entities.register` (`CustomFieldRegistry::add('part', 'Parça', byCategory: true)`) and uses `CustomFields::rules()` / `attributes()` / `save()` / `values()` / `display()` / `formFields()` ([CustomFields](app/Support/CustomFields/CustomFields.php)). Values live in `custom_field_values` (entity + subject id); a category field applies to that category and its children; `show_to_customer` fields go to the receipt / tracking page as the "Ek bilgiler" section; anonymizing a customer forgets their values | `CustomFieldInputs` / `CustomFieldList` (`components/panel/custom-fields`) |
| Service definitions (Servis Tanımları: Servis Ayarları, Tanımlı Arızalar, Özel Alanlar, Servis Durumları; custom intermediate statuses between İşlemde and Hazır) | a module's service-flow definition pages (warranty types, quote terms…) go into this section via `child('panel', 'panel.settings.service', …)` | slot `settings.service.sections` on Servis Ayarları (a module section with its own form, under the core form); its data comes from the `settings.service.values` filter (`array, ?User` → slot prop `extensions.{module}`) |
| Dashboard / onboarding | `panel.dashboard.stats`, `panel.onboarding.steps` | slot `panel.dashboard.widgets`, `top-bar.actions` |
| Sample data | `database.seed.sample` action fires after the core sample records (`SampleDataSeeder`: dev seed, wizard "Örnek verileri yükle"); a module adds its own demo data on top, guarding that its tables exist (the wizard seeds before a module is installed). Same data for an existing site: `php artisan db:seed --class=…` with the module's seeder | — |
| Global search (Ctrl+K) | `SearchRegistry::add(key, title, permission, fn ($term, $limit) => [[title, subtitle, badge, url]])` on `panel.search.register`; each source is filtered by its permission | top-bar search dialog |
| Page `<head>` | `layout.head` filter (string HTML, appended after the app styles; e.g. the demo profile colour theme overriding the CSS tokens) | — |
| External services | `IntegrationRegistry` (`integrations.register`); read with `Integrations::active()` / `config()` / `activeIn()` | Genel Ayarlar → Entegrasyonlar (generic form from the declared fields) |
| KVKK erasure | listen to `MemberAnonymizedEvent` and delete the module's personal data for `$event->account` | — |
| Module-to-module (generic, the core never fires these) | `equipment.warranty.evidence` filter (`?array $evidence, Equipment $equipment` → `status` in_warranty / expired / unknown, `source` sales_receipt / warranty_certificate / manufacturer / customer_statement, `ends_on`, `document_no`, `note`): a warranty-declaring module (Teklif ve Garanti) asks it when the intake declaration is empty; a module that knows the sale (Ürün Takibi) answers. Keep the first non-null answer (`$evidence ?? …`) | — |
| Module ↔ module by name | Modules **may** recognize each other (Ekip included) to work better together — merge a receipt section instead of repeating it, notify the assigned technician, add a module's permissions to a role template. Guard every use: package class exists **and** `app()->getProviders(Provider::class) !== []` (a disabled module's provider is not loaded) **and** that module's `Installed::ready()`; keep the check in one small class per peer (e.g. `Urun\Support\TeklifGaranti`, `TeklifGaranti\Support\Ekip`) and fall back silently when it is false. Test the joint case with a skip when the peer is absent. The **core** still never names a module | — |

**Data rule:** a module **never adds columns to core tables** (`service_records`, `service_items`, `equipment`, `accounts`, …). It keeps its own tables keyed by `service_record_id` / `service_item_id` / `equipment_id` / `account_id` and reacts to core events. If a module needs an extension point the core lacks, add a **generic** one to the core first.

#### Install / uninstall safety

- **install** verifies `requires`, runs **conflict detection** (a route/permission name colliding with an existing record warns), copies the `publish` map (`--force` to overwrite), migrates if `migrate: true`, seeds permissions, then prints the `npm run build` reminder.
- **uninstall** is a **safe default**: it deletes only publish targets that are **unmodified** (byte-identical to source) and reports edited ones instead of clobbering them; it does **not** touch tables/data unless `--purge-data` (migration rollback + the module's settings rows). Permissions follow `module.json`'s `"permissions"` flag (`remove` → confirm + report affected roles, then delete; `keep` → leave them). **Path safety:** both `from` (inside the package root) and `to` (inside the project root) are validated — `../` escapes are rejected.
- **PHP `Installer` escape hatch** — for logic `module.json` can't express (data migration, external cleanup) a module may ship an optional class with `installed()` / `uninstalling()`; the command calls it if present.

#### Front-end consistency

Modules carry no design system of their own: they import the core's components via the **`@` alias** (`@/components/ui/*`, layouts, hooks) and ship pages as `.tsx`, compiled by the host's Vite/TS/alias. Published pages land in the host's `pages/**` scan path, so `Inertia::render('panel/ekip/index')` resolves with no extra config.

#### Deferred by design

The admin **"Modules"** screen (runtime enable/disable) and **user sidebar ordering** (drag-and-drop) are intentionally not built yet; `module.json` and the order-aware registry are ready data sources for them. When adding a *core* panel feature, prefer registering its menu entry in `ModuleServiceProvider` (so it stays permission-gated and consistent).

### REST API & MCP (API-first)

Every panel operation is also exposed as a REST API (`routes/api.php`, prefix `/api/v1`, name prefix `api.`) and as MCP tools (`routes/ai.php`, `/mcp`, `App\Mcp\Servers\TuraServisServer`). Full reference: [docs/api.md](docs/api.md); the public reference is generated into [api.turaservis.com](https://api.turaservis.com) (repo `bs-internet/turaservis-api`, `tools/generate.php`) — regenerate it when an API route or MCP tool changes.

- **Auth:** Sanctum personal access tokens only (Bearer; `config/sanctum.php` has no session guard). Tokens are created by panel users in **Profil → API Anahtarları** (`ApiTokensController`, abilities `read` / `read`+`write`, optional expiry); only `user_type:admin` users with a login-capable status may use them. Model: `App\Models\PersonalAccessToken` (UUID).
- **Authorization = panel permissions.** `AuthorizeApiRequest` maps the API route name `api.{x}` to the panel permission `panel.{x}` (`App\Support\Api\ApiPermission`), so API route names mirror panel route names exactly (panel `create` form pages become `GET …/options` named `….create`). `me`, `dashboard`, `search`, `profile.*` are exempt. Writing methods need the `write` ability. It also puts the token user on the `web` guard (Spatie reads the default guard). `record_scope` and `write_access` apply as in the panel.
- **Controllers** live in `app/Http/Controllers/Api/*`, extend `ApiController` (`data()` / `done()` / `paginated()`), and reuse the panel's services, FormRequests and Resources — no business logic in API controllers. Guard exceptions render JSON 422 for API requests (`RendersAsWarning`). Amounts are kuruş.
- **Not in the API on purpose:** system update, module enable/disable, backup settings, own e-mail / password / sessions / 2FA, token creation.
- **MCP = API.** Each tool is an `App\Mcp\ApiTool` bound to an API route name; `ApiDispatcher` makes an internal request to that route with the same Bearer key, so validation, rules, permissions and events are identical. `ToolCatalog` lists every API route except the four file endpoints (`EXCLUDED_ROUTES`); a test fails if an API route has no tool. Tools are listed only when the user has the permission (and writing tools only for `write` keys).
- **New panel feature → add its API route (same name, `api.` prefix) and an `ApiTool`.** Modules use `hooks()->do('api.routes.register')` for routes and the `mcp.tools` filter for tools.
- `.env`: `TURASERVIS_API_ENABLED` (false → `/api/v1` and `/mcp` 404), `TURASERVIS_API_RATE_LIMIT` (per key per minute, default 120).

### Branding

[App\Support\Branding](app/Support/Branding.php) is the **single source** for app identity:

- `name()` / `slogan()` → `settings` table, falling back to `config('app.name')`.
- `logo()` / `logoDark()` / `favicon()` → uploaded image URL from `settings`, falling back to the public defaults `public/turaservis.png`, `public/turaservis-beyaz.png`, `public/turaservis-ikon.png`; `toArray()` also carries `version` (`AppSupportTuraservis::VERSION`).
- `toArray()` is shared on every Inertia request as the `branding` prop (consumed via `useBranding()`).

Usage: Blade root `<title>` + favicon link; the sidebar [BrandHeader](resources/js/components/brand-header.tsx) (favicon + app name); the auth layout (logo, light/dark); the mail header (logo). **Favicon is used only in the sidebar; everywhere else uses the normal logo.** Custom values are managed from **Genel Ayarlar** (`panel/settings/general`) via the [ImageUpload](resources/js/components/image-upload.tsx) component, whose `fallbackUrl` previews the branding default when nothing is uploaded.

### Shared model concerns (`app/Concerns/`)

- `HasStatus` — `Active`/`Passive` scopes + `isActive()` for models using the `Status` enum.
- `HasSortOrder` — `ordered()` scope + auto `sort_order` integer cast.
- `BelongsToAccount` — Account relation + conditional global scope + creating hook (see above).
- `HasMedia` — polymorphic `media()` relation, `mediaIn()` / `firstMediaIn()`, and a `mediaAccountCode()` hook routing per-owner storage.
- `LogsActivity` — thin helper used in `Log*` / `Send*` listeners to DRY `spatie/laravel-activitylog` writes.

### Media system

`app/Models/Media.php`, `app/Services/Support/MediaService.php`, `app/Concerns/HasMedia.php`. Polymorphic `media` table with `disk`, `path`, `original_name`, `mime_type`, `size`, `collection`, `sort_order`, and a free-form `custom_properties` JSON column. `MediaService::attach/detach/reorder` (transactional, auto sort_order). `Media::url()` for public files, `Media::temporaryUrl(?DateTimeInterface)` for signed private access (default 5 min). Folder layout: member-owned → `public/{account.code}` and `private/{account.code}`; admin/global → `public/media` and `private/media`. The `private` disk (`storage/app/private`, served only through signed URLs at `/files`) holds service photos (`ServiceRecord::PHOTOS` collection, `ServicePhotoService`). Uploaded photos pass through [ImageOptimizer](app/Services/Support/ImageOptimizer.php) first: longest edge 2000 px, JPEG, EXIF orientation applied, EXIF (location) stripped; small, upright photos and anything GD can't read are stored untouched. `php artisan turaservis:optimize-images [--dry-run]` shrinks existing JPEGs in place.

### Settings & activity log

- **Settings** — `Setting` model (cached via `Setting::allCached()`), groups `general` / `branding` / `defaults`. Managed by `SettingsService` and the Genel Ayarlar screen.
- **Backups** — `turaservis:backup` (daily 03:30) dumps the DB to `storage/app/private/backups`, optionally copies it off-server (`TURASERVIS_BACKUP_DISK`), and fires `DatabaseBackedUpEvent`; `SendDatabaseBackupMail` mails it as an AES-256 zip to the addresses in **Genel Ayarlar › Yedekleme** ([BackupMail](app/Support/System/BackupMail.php); `.env` `TURASERVIS_BACKUP_MAIL_TO` / `_PASSWORD` as fallback). No password → nothing is mailed. The zip password is stored encrypted and never sent to the screen; only Super Admin can change these settings. `DatabaseBackupNotification` is deliberately **not** queued (its attachment is a temp file deleted right after sending).
- **Activity log** — `spatie/laravel-activitylog`. [ActivitySubjectLabels](app/Support/ActivitySubjectLabels.php) maps subject classes to Turkish labels; a module model names itself with `public const ACTIVITY_LABEL = 'Parça';`. The activity screen (`panel/tools/activity`) localizes event names to Turkish and filters by **causer user type** (Yönetici/Üye) via `whereHasMorph`. Logins are tracked by `yadahan/laravel-authentication-log`.

## Frontend conventions

- TS strict; alias `@/* → ./resources/js/*`. React Compiler is enabled.
- **shadcn/ui primitives** in `resources/js/components/ui/` are generated — **do not hand-edit** (excluded from ESLint/Prettier). The one deliberate exception is the global `cursor-pointer` baked into [button.tsx](resources/js/components/ui/button.tsx).
- Use Inertia's `useForm` + Wayfinder action/route functions for endpoints. Tailwind v4 (no `tailwind.config.js`); entry `resources/css/app.css`. Dark mode via `next-themes`.

### TypeScript types

- **Shared, duplicated, or backend-reflecting types → `resources/js/types/`** (barrel: `@/types`). Page `Props` / `PageProps` and trivial one-off view-models stay **inline** in the page.
- Reuse `Option<TValue>` (`types/option.ts`) for `{ value, label }` shapes — don't redefine per page.
- Domain types live with their domain: `definitions.ts` (Currency/Tax/Country/City/District/Language + their `*Option` `Pick<>` views), `permission.ts`, `role.ts`, `session.ts`, `user-status.ts`, etc.

### Shared components & hooks

- [DataPagination](resources/js/components/data-pagination.tsx) — renders any Laravel paginator (reads `meta.*` or top-level `total/from/to/links`). Backend pairs it with `PaginatedResource::make($paginator, ResourceClass, $request)`.
- [ConfirmDelete](resources/js/components/confirm-delete.tsx) — AlertDialog-based delete confirmation (props: `action`, `title`, `description`, `confirmLabel`, `confirmIcon`). Every destructive action confirms first.
- [BrandHeader](resources/js/components/brand-header.tsx), [ImageUpload](resources/js/components/image-upload.tsx), [media-gallery](resources/js/components/media-gallery.tsx) (kept ready, not currently mounted).
- Hooks: `useAppAuth` / `usePanelAuth`, `useBranding`, `usePermissions`, `useActiveNavHref` (longest-prefix match for inner-sidebar active state), `useFlashToast`, `useCurrentUrl`.
- **Shell (panel + app share it, `components/shell/*`):** blue sidebar (`AppSidebar`, `NavMain`) shows sub-menus as a flyout **dropdown** when collapsed to icon mode (no resize rail); on phones it is a drawer opened from the bottom bar's "Menü". `MobileTabBar` (phones only) is built from the registry's `mobile` flag. `TopBar` is the single top bar for both areas.
- **Visual language (mobile first):** colors come from the logo — Tura blue `#0658F6` is the sidebar background (active item: white background, blue text) and `--primary`; content sits on a white background with bordered cards and navy text; font **Onest** (latin + latin-ext). No decorative stripes under headings. Tabs (`LinkTabs`, status tabs, bottom bar) mark the active item with a straight 2px blue line; inner section menus are underline tabs on phones and a left-ruled vertical list on desktop. The sidebar is kept compact (36px items) so it rarely scrolls. Lists render as cards below `md` and as a table above; touch targets are ≥44px on coarse pointers (global CSS). Don't restyle by editing `components/ui/*`; change tokens in `app.css` or the shared wrappers.
- **Page skeleton (theme language — every panel screen uses the same parts, from [components/panel/page.tsx](resources/js/components/panel/page.tsx)):**
  - `Page` — title, description, header actions. Inside a section layout (inner menu: Ayarlar, Tanımlamalar, Cihazlar, Profil…) use `Page inset`. Never hand-build a header or use the old `Heading` component in panel pages.
  - `Section` — every content block is a bordered card with a white header (title, optional description / actions); `flush` for tables and lists. No ad-hoc `rounded-xl border` wrappers or left-column "label + description" grids.
  - Forms: `FormField` (label, hint, error) inside `Section`s, `SelectInput` / `SearchSelect` for selects, and `FormActions` at the bottom (Vazgeç + Kaydet, right-aligned). Small records are added/edited in `FormSheet` (side panel; delete goes at the bottom via `DeleteSection`), never in an inline form or a raw `Sheet`.
  - Lists: `ListFilters` (search + selects + Ara / Temizle), `TableCard` around the `Table`, `EmptyState` when empty, `DataPagination` below. Rows open the record on click; row icons only for edit (Pencil).
  - Definition lists (country, city, district, currency, language, tax) are config on top of [DefinitionList / DefinitionDeletedList](resources/js/components/panel/definition-list.tsx) — add a new definition type the same way.
  - Status / state colors come only from tokens and `StatusPill`; no decorative gradients, colored icon tiles or one-off hues.
- **Buttons:** if a group of buttons uses icons, all of them do — keep icon usage consistent (submit→Save, filter→Search, cancel→X, delete→Trash2, etc.).

### Intentional scaffolding (ready, not all wired up)

Tura Servis is built on a starter kit, so a number of components/hooks/helpers are present and complete but **not currently imported anywhere** — they exist so a consumer can reach for them immediately. **This is deliberate; do not treat it as dead code or delete it during cleanup.** Known unused-but-ready pieces:

- **shadcn/ui primitives** (`components/ui/*`) — the **full set** is installed; only a subset is mounted today. Keep them all.
- **Permission hooks** — [use-permissions.ts](resources/js/hooks/use-permissions.ts) exports `useCan` / `useHasRole` / `useIsSuperAdmin` for gating UI; ready even where not yet called.
- **Enum view-helpers** — `*_LABEL` / `*_OPTIONS` / `*_VALUES` in [types/status.ts](resources/js/types/status.ts), [types/user-status.ts](resources/js/types/user-status.ts), [types/user-type.ts](resources/js/types/user-type.ts) for building selects/badges off the PHP enums.
- **Alternative layouts** — `auth/auth-card-layout`, `auth/auth-split-layout`, `app/app-header-layout`, `panel/app-header-layout` are unused variants; the active choices are `auth-simple-layout` and `app-sidebar-layout` (app + panel). Swap one in via the wrapper in `layouts/{auth,app,panel}-layout.tsx`.
- **[media-gallery](resources/js/components/media-gallery.tsx)** — kept ready, not currently mounted (see above).

### Toasts & flash

Controllers flash `->with('toast', ['type' => 'success|info|warning|error', 'message' => __('...')])`. [use-flash-toast](resources/js/hooks/use-flash-toast.ts) renders it through **sonner** (top-center, `richColors`). Domain guards surface user-facing warnings by throwing a renderable exception — e.g. [DefinitionGuardException](app/Exceptions/DefinitionGuardException.php) returns a `warning` toast instead of a generic 422.

## Data & definitions

- **Migrations:** since 1.0.0 every schema change is a **new** migration (add/modify); a released migration file is never edited — live installs only run new files on `turaservis:update`.
- Enums in `app/Enums/`: `Status`, `UserStatus`, `UserType`. PHP 8.4 model attributes: `#[Fillable([...])]`, `#[Hidden([...])]`, `#[Scope]`.
- **Teslim Öncesi Kontrol** (Servis Tanımları; `fault_definitions` with `kind = check`, next to Tanımlı Arızalar / Hasarlar, same screen and category scoping): when a record moves to Hazır, every item that applies to it ([DeliveryChecks](app/Support/Service/DeliveryChecks.php): uncategorized items + the equipment's category and its parent) must be ticked (`checks`, optional `check_note`; `ChangeServiceStatusRequest`). `ServiceTransitions::options()` returns them as `transitions[code=ready].checks` and sets `fields`. Each pass is stored in `service_checks` (item names, note, user); moving back to İşlemde and to Hazır again adds a new row. No items → nothing is asked. A module's own transition fields still come through `service.transition.fields`.
- **Kargo** (Tanımlamalar → Kargo Firmaları, `carriers`: ad + `tracking_url` şablonu, `{code}` = takip no; kargo ücreti yok): kabulde "Kargoyla geldi" (`service_records.arrived_by_cargo`, isteğe bağlı firma + takip no; getiren künyesi boşalır), teslimde "Kargoyla gönder" (`deliveries.method = cargo`, firma + takip no zorunlu, alıcı boşsa müşterinin adı). Firma adı dondurulur; takip bağlantısı firmanın güncel şablonundan üretilir ve teslim bildirimine (e-posta + uygulama içi "kargoya verildi"), fişe, takip sayfasına ve üye alanına gider. Kurallar ve dönüşüm tek yerde: [Cargo](app/Support/Service/Cargo.php).
- **Raporlar** (`panel/reports`: Özet, Kasa, Alacaklar; sidebar section `panel.reports`, every page needs `panel.reports.overview`): all numbers come from [Reports](app/Support/Reports/Reports.php) (panel and `/api/v1/reports*` share it), every query goes through the record scope (`ExtensionRegistry::applyScope('service', …)`), amounts are kuruş. Period = [ReportPeriod](app/Support/Reports/ReportPeriod.php) (`period` preset or `custom` + `from` / `to`, end day inclusive). Ciro = what the customer pays (`payable()`, free items deducted) for records delivered in the period, net = minus the free items' subtotal; tahsilat = payments in the period; alacak = `coalesce(payable_amount, total) - paid_total` of non-cancelled records. No invoicing / accounting.
- **Fiyat listesi** (`price_items`, Servis Tanımları → Fiyat Listesi): the single source of part and labor prices (kuruş, KDV hariç). Picking one in the item form copies type / name / price / KDV into the item and stores the link as `service_items.price_item_id`; the item keeps its copy, so later price changes never touch past items. Items may still be typed by hand. A module never keeps its own sale price: it links its record to a price item (e.g. a depo part) and reads `fields.price_item_id` in the `service.item.fields` slot. Over the API, `price_item_id` alone fills the missing item fields.
- **Tanımlamalar** (`panel/tools/definitions`): countries/cities/districts, currencies, languages, taxes. Records are created **passive by default**; status is toggled from the table via a dedicated `/status` endpoint (its own activity event), not from the create/edit form. Currency carries `thousands_separator` + `decimal_separator`; Tax carries `sort_order`. Default selections (country/currency/tax/language/timezone) are guarded by `DefinitionGuard` (a default cannot be deactivated/deleted, and a record with children cannot be deleted).

## Localization & strictness

- Turkish (`tr`) is primary, English (`en`) parallel — keep both in `lang/` synchronized.
- `Model::preventLazyLoading(! production)` catches N+1 in dev/test. `DB::prohibitDestructiveCommands(production)`.

## Rules worth re-stating

- Run `php artisan wayfinder:generate` after adding/modifying routes.
- New email/notification → `ShouldQueue` Notification whose `toMail()` returns a Mailable, triggered from a `Send{X}` listener via `notify()`. Don't wrap routine mail in a Job.
- Member-scoped data: `use BelongsToAccount`; never accept `account_id` from input; create via the Account relation.
- Authorization: every panel route is auto-protected by `route_permission` (route name = permission name); Super Admin bypasses via `Gate::before`; new permissions are created by `turaservis:permissions` (granted to Sahip) and distributed to roles from the Ekip module's Görevler screen. Profile routes are exempt.
- Side effects only via `event() → listener` (auto-discovery); don't register listeners manually.
- Shared/duplicated TS types → `@/types`; page `Props` stay inline.
- Don't hand-edit `components/ui/*` (generated).
- Unused-but-ready scaffolding is deliberate (full shadcn set, permission hooks, enum helpers, alternative layouts, `media-gallery`) — don't delete it as "dead code". See [Intentional scaffolding](#intentional-scaffolding-ready-not-all-wired-up).
- Extensibility goes through the **module system** (Hook + Registry): contribute menu/permissions from a provider via the `{area}.menu.register` / `{area}.permissions.register` hooks and routes via `{area}.routes.register`; never hardcode the sidebar or hand-edit the `navigation` prop. Screens are extended through `ExtensionRegistry` + front-end slots, external services through `IntegrationRegistry`. Modules never add columns to core tables. See [Module system](#module-system-extensibility).
