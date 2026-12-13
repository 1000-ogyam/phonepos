# MVP Prompt: Zento POS for Phone Shops

## 1. Role and Goal
You are a senior Laravel engineer. Build a working **MVP** of **Zento POS**, a multi-branch point-of-sale and inventory system for phone shops in Ghana. It must be simple, fast, clean, and easy to extend. Favor convention over cleverness, and don't over-engineer.

## 2. Tech Stack
- **Backend:** PHP 8.2+, Laravel 11 (latest stable)
- **Database:** MySQL (local via XAMPP)
- **Frontend:** Blade templates, Tailwind CSS (via Vite), Alpine.js for light interactivity
- **Extras (only where they fit):** Chart.js for dashboard charts, Laravel Breeze (Blade stack) for authentication, DataTables-style server-side pagination and search using Laravel's built-in pagination, and barryvdh/laravel-dompdf for receipts and report exports
- **Local environment:** XAMPP (Apache + MySQL), with the project running from a subfolder such as `http://localhost/zento-pos/public`

## 3. Architecture Rules
- Strict **MVC**: Controllers, Models, Views. Keep controllers thin. Use Form Request classes for validation, and add a Service class only where logic is shared (e.g. stock movement, sale checkout).
- **Single base path:** define one `APP_BASE_PATH` value in `.env`, read through config. All routes live in one group in `routes/web.php` under that prefix, so the app can move between a subfolder, a subdomain, or production by changing one value. Use named routes everywhere and no hardcoded URLs in views.
- **Layouts:** one master app layout (`layouts/app.blade.php`) with reusable partials for the sidebar, topbar, branch switcher, flash messages, and footer. Add a separate guest layout for login. Build reusable Blade components for buttons, cards, tables, modals, form inputs, badges, and pagination.
- **Standard Laravel conventions:** resource controllers, route model binding, Eloquent relationships, migrations, seeders, factories, and policies or middleware for roles.
- Use database transactions for anything that touches money or stock.

## 4. Roles and Branches
- **Roles:** Owner, Manager, Cashier (permissions by middleware or policy).
- **Multi-branch:** a branch switcher in the topbar scopes all data (stock, sales, expenses, and so on) to the selected branch. The Owner can view all branches.
- Display currency is **GHS** and timezone is **Africa/Accra**.

## 5. The 18 Sidebar Features (in this order)
1. **Dashboard:** today's sales, profit, expenses, low-stock count, pending dealer balances, a 7-day sales chart, and recent activity.
2. **POS:** a fast checkout screen with product search or barcode/IMEI scan, a cart, quantity and discount, a customer picker (optional), payment methods (Cash, Momo, Card, Split), and a printable receipt. Selling a phone must capture and mark the specific IMEI as sold.
3. **Products:** CRUD for products with category, brand, model, cost price, selling price, SKU/barcode, reorder level, and image. Support both IMEI-tracked items (phones) and quantity-tracked items (accessories).
4. **Inventory:** stock levels per branch, stock in (purchases/restock), adjustments with reasons, low-stock alerts, and IMEI-level unit listing with status (in stock, sold, with dealer, transferred, returned).
5. **Customers:** CRUD, purchase history, and outstanding balance.
6. **Expenses:** record expenses by category (rent, transport, salary, data, and so on) with date, amount, and note, plus filters and totals.
7. **Staff:** manage users, roles, and branch assignment, with activate/deactivate.
8. **Reports:** sales, inventory, expenses, and profit reports with date-range filters and export to PDF and CSV.
9. **Transfers:** move stock (including specific IMEIs) between branches with a status flow: pending, in transit, received. Both branches' stock updates correctly.
10. **Weekly Report:** an auto-compiled weekly summary of sales, expenses, profit, top products, and top staff, with week navigation and print/PDF.
11. **Profit Summary:** gross profit, expenses, and net profit by day, week, or month, per branch, with a simple chart.
12. **Momo & Cash:** track the cash drawer and mobile money float separately, with opening balance, deposits, withdrawals, and closing balance reconciliation. This is a daily float and cash management ledger.
13. **AI Insights:** for the MVP, **rule-based smart insights** with no external API required. Examples: slow-moving stock, best-selling models, unusual expense spikes, low stock about to run out, and dealers with overdue balances. Structure the code behind an `InsightService` interface so an LLM provider can be plugged in later.
14. **Momo Sales:** record mobile money service transactions (deposit/withdrawal/transfer) with amount, fee/commission earned, customer phone number, network (MTN, Telecel, AT), and daily totals.
15. **IMEI Lookup:** search any IMEI to see the full lifecycle: purchased from, branch, current status, sold to whom and when, dealer assignment, transfers, and returns.
16. **Dealers:** manage dealers (name, shop, location, phone). Support **supplying phones to dealers** (on credit/consignment), **returns**, **payments received**, and a live balance owed. The list shows phones kept, value kept, paid, and balance, with a "Paid up" badge and an Open detail view per dealer. Dealer supply must reserve the IMEIs and reduce available stock.
17. **Activity:** an audit log of who did what and when (sales, stock changes, price edits, deletions, logins), filterable by user, branch, and date.
18. **Settings:** business profile (name, logo, address, receipt footer), branch management, tax and currency options, receipt format, payment methods, and a basic backup/export option.

## 6. Data Model Guidance
Design normalized MySQL tables and migrations for at least: users, roles, branches, categories, brands, products, product_units (IMEI records), stock_movements, suppliers, purchases, sales, sale_items, payments, customers, expenses, transfers, transfer_items, cash_ledger, momo_transactions, dealers, dealer_supplies, dealer_supply_items, dealer_payments, activity_logs, and settings. Use foreign keys, indexes on search fields (IMEI, SKU, phone), soft deletes where history matters, and `branch_id` scoping on branch-level data. Stock should be derived from or reconciled with `stock_movements` so nothing is silently overwritten.

## 7. UI/UX Requirements
- Clean, modern, minimal admin design: light background, dark navy sidebar (matching the reference dashboard), card-based layout, and generous spacing.
- A collapsible sidebar with the 18 items in the order above, icons, and an active-state highlight. It must be responsive, with the sidebar becoming a drawer on mobile and the POS screen usable on tablets.
- Consistent patterns across all modules: page header with title, subtitle, and primary action button; searchable and paginated tables; modal or dedicated pages for forms; inline validation errors; toast notifications for success and error; and confirmation dialogs for destructive actions.
- Status badges (e.g. "Paid up", "In stock", "Low stock") use consistent colors.
- Accessible contrast, keyboard-friendly forms, and fast page loads.

## 8. Non-Functional Requirements
- Server-side validation on every form, with CSRF protection.
- Authorization checks on every route by role and branch.
- Prevent overselling and duplicate IMEI sales.
- Eager loading to avoid N+1 queries.
- A seeder with demo data: 1 owner, 2 branches, sample products and IMEIs, a few dealers, and sample sales.
- Clear, minimal comments only where logic is non-obvious.

## 9. Build Order
Deliver in phases and pause for my confirmation after each:
1. Project setup, XAMPP config, auth, roles, branches, base-path routing, and master layout with sidebar.
2. Products, Inventory, Customers, Staff.
3. POS and receipts, Sales, IMEI lookup.
4. Dealers, Transfers, Expenses.
5. Momo & Cash, Momo Sales.
6. Dashboard, Reports, Weekly Report, Profit Summary.
7. AI Insights, Activity log, Settings.
8. Polish, seeders, and testing.

## 10. Deliverables
- Full Laravel project structure with migrations, models, controllers, form requests, services, Blade views, and components.
- A **README** with step-by-step XAMPP setup: placing the project, `.env` config including `APP_BASE_PATH`, database creation, `composer install`, `npm install && npm run build`, `php artisan migrate --seed`, and the default login credentials.
- A short list of assumptions you made and anything intentionally left out of the MVP.

## 11. Out of Scope for MVP
Online store, SMS and WhatsApp integration, real payment gateway integration, and offline/PWA mode. Design the code so these can be added later.
