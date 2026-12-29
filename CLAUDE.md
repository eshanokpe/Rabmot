# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

Rabmot is a Nigerian vehicle-papers / licensing service (vehicle licence renewal, new registration, change of ownership, dealer plate numbers, new/renewed/international driver's licences, other permits). Customers, agents and admin staff each have their own portal. Production: https://rabmot.rabmotlicensing.com

Stack: Laravel 9 (PHP 8.x; the local machine may need `alias php='/usr/local/opt/php@8.2/bin/php'`), MySQL, Blade + Livewire 2 for the public site, React 18 "islands" mounted into Blade pages, Vite 4, Tailwind 4 / Bootstrap 5 / Sass.

## Commands

```bash
composer install && npm install
php artisan migrate
php artisan serve              # backend
npm run dev                    # Vite dev server (React + CSS)
npm run build                  # production assets

php artisan test                                   # all tests
php artisan test --filter=RbacGateTest             # one test class
php artisan test --filter=test_gate_matrix_matches_admin_permissions_config
vendor/bin/phpunit tests/Feature/Admin/ReportsTest.php

vendor/bin/pint                # code style (Laravel Pint)
php artisan schedule:work      # run the scheduler locally
```

When views/routes/Livewire components seem stale:
```bash
php artisan livewire:discover && php artisan optimize:clear && composer dump-autoload -o
```

**Tests hit the real database.** `phpunit.xml` does not override `DB_*`, so feature tests run against the MySQL database configured in `.env`, isolated only by `DatabaseTransactions` (not `RefreshDatabase`). Never switch a test to `RefreshDatabase`, and new DB-touching tests must use `DatabaseTransactions`. `tests/TestCase.php` provides `actingAsAdmin()` / `actingAsAgent()` helpers.

## Architecture

### Three portals, three guards
`config/auth.php` defines guards `web` (`App\Models\User`), `admin` (`Admin`) and `agent` (`Agent`). `routes/web.php` `require`s `routes/admin.php` (prefix `/admin`, middleware `auth.admin`), `routes/agent.php` (prefix `/agent`, `auth.agent`) and `routes/user.php` (customer area under `/home`, `auth`). Public marketing/product pages, the pricing AJAX endpoints and the Paystack payment routes (callback, webhook) are in `web.php` itself. Controllers are split the same way: `app/Http/Controllers/{Admin,Agent,User}`, with views in `resources/views/{admin,agent,user,frontend}`.

### Admin RBAC
Admin roles: `super_admin`, `finance_admin`, `operations_admin`, `support_admin`. `config/admin_permissions.php` maps each area (orders, agents, commissions, withdrawals, messaging, pricing, …) to the roles that may `manage` or `view` it; `AuthServiceProvider` turns that into `manage-{area}` / `view-{area}` gates (manage implies view). Routes are protected with `->middleware('admin.can:view-orders')` etc.; `super.admin` guards staff management. To change who can do what, edit the config. `tests/Feature/Admin/RbacGateTest.php` checks the gate matrix against it.

### Services ("process types")
Each service has its own model/table and, usually, a matching `*Price` model (e.g. `VehicleRegistration` + `VehicleRegistrationPrice`, `NewDriverLicense` + `NewDriverLicensePrice`), priced per `State`/vehicle category. Customers and agents first register vehicles (`AddVehicleRenewal`/`AddVehicleRegistration`/`AddVehicleOwnership`, with logic in the matching `app/Services/AddVehicle*Service.php`), then apply for the service. `app/Support/ProcessTypeRecords.php` is the registry of service key → label, model, which fields a super admin may edit, and which uploaded files exist; the admin Process Type pages (`AdminProcessTypeController`) are driven by it. When adding a field or a service, update this registry.

### Cart → Order → payment
Applications go into a cart (`hardevine/shoppingcart`, `Cart::` facade), checkout creates an `Order`, and payment goes through Paystack (`PaymentController::initiatePayment` → Paystack → `handleGatewayCallback`; agents use `Agent\PaymentController`). The charged amount comes from the server (`checkout_amount` in the session, set by the checkout controllers, or the homepage form's `Order`), never the posted total. `App\Services\Payments\PaymentConfirmation` verifies every payment with Paystack's verify API (status, exact amount, currency), and `OrderFulfilment` records it once under a row lock: marks the `Order` paid, updates the service rows' payment status, writes `ProcessHistory` entries (the status timeline admins update) and, for agents, the 7% rebate and referral commission. The signed webhook (`/payment/paystack/webhook`, `PaystackWebhookController`) runs the same confirmation, so orders are recorded even if the payer never returns. Keys: `PAYSTACK_PUBLIC_KEY` / `PAYSTACK_SECRET_KEY` (`config/paystack.php`). Payments before the switch have `payment_models.gateway = 'seerbit'`. Agents have a parallel flow under `App\Http\Controllers\Agent` plus wallet, referral and commission logic (`AgentCommissionTier`, `AgentReferralCommissionService`, `AgentCommissionAuditLogger`, withdrawals).

### Customer wallet credit
Customers earn credit from referrals (`User::addToWallet`) and can only spend it on orders, never withdraw it. `App\Services\Payments\CustomerWallet` is the only place that works out the balance (the sum of the customer's `wallets` rows with `userType = 'user'`) or takes credit. `payment_models.amount` is the money received and `wallet_amount` the credit used on top. The debit is a negative `wallets` row written inside `OrderFulfilment`, once per order; if the credit was already spent elsewhere, the gap goes in `wallet_shortfall`. An order fully covered by credit skips Paystack (`gateway = 'wallet'`). Agent rows in `wallets` are bank withdrawals; agents' earnings are in `wallet_payments`.

### Frontend
`resources/js/app.jsx` is the single Vite entry; it imports every React component, and each component calls `ReactDOM.createRoot(document.getElementById('<id>'))` itself. A component only renders on Blade pages that contain its mount element. Customer components are in `resources/js/components/process`, agent components in `components/agent/process`. These forms call the pricing endpoints in `web.php` (`/get-state/...`, `/get-...-price`) via axios. Public homepage sections are Livewire 2 components in `app/Http/Livewire` (views in `resources/views/livewire`). The admin UI is Blade extending `admin.layouts.app`.

### Notifications and scheduled jobs
`app/Console/Kernel.php` schedules `SendVehicleExpiryNotifications` (daily 08:00, using `DocumentExpiryService`) and `DispatchScheduledBroadcasts` (every minute, using `BroadcastDispatchService`), which sends admin broadcasts by email/SMS/WhatsApp. SMS/WhatsApp go through Termii (`app/Services/TermiiSmsSender.php`, `TERMII_*` env vars). Phone numbers are normalised with `app/Support/PhoneNumber.php`; `app/Support/NigerianLgas.php` feeds the state-filtered LGA dropdowns.

## Conventions

- Admin list pages show an S/N column; keep it when adding lists.
- `payment_status` on the service tables is only ever `'paid'` or `'pending'` (normalised by migration `2026_12_09_000000_normalize_payment_status_on_service_tables`); `orders.status` is `'paid'` once paid. Don't reintroduce `'unpaid'`, `'0'`, etc.
