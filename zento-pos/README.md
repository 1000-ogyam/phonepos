# Zento POS

Point of sale and inventory for multi-branch phone shops. Staff sell phones by IMEI, accessories by quantity, supply dealers on credit, move stock between branches, and reconcile the cash drawer and mobile-money float.

Built with Laravel, Blade, Tailwind CSS, Alpine.js, Chart.js, and MySQL. Currency is GHS. Timezone is Africa/Accra.

## Requirements

- PHP 8.3+ with the extensions shipped in XAMPP (openssl, pdo_mysql, mbstring, tokenizer, xml, ctype, json, fileinfo, gd, zip)
- Composer
- Node.js 20+ and npm
- XAMPP Apache and MySQL

PHP on this machine lives at `C:\xampp\php\php.exe` and is not on the PATH until you add it. Composer can be the `composer.phar` next to this project, or a global install.

## XAMPP setup

1. Start **Apache** and **MySQL** from the XAMPP control panel.
2. Place this project at `C:\xampp\htdocs\pos\zento-pos` so the site is served from the `public` folder.
3. Create the database. In phpMyAdmin, or from a terminal:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS zento_pos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

The default XAMPP MySQL account is `root` with an empty password. If yours is different, change `DB_USERNAME` and `DB_PASSWORD` in `.env`.

4. Configure the environment:

```bat
cd C:\xampp\htdocs\pos\zento-pos
copy .env.example .env
```

`.env.example` already sets:

- `APP_URL=http://localhost/pos`
- `ASSET_URL` to the same URL, so CSS and images load from that address
- `APP_BASE_PATH=` (empty)
- `APP_TIMEZONE=Africa/Accra`
- `DB_DATABASE=zento_pos`
- `DB_USERNAME=root`
- `DB_PASSWORD=` (empty)

`APP_BASE_PATH` is an optional extra route prefix. Leave it empty. The public address is the folder that contains `index.php` (`C:\xampp\htdocs\pos` locally), not `zento-pos/public`. Named routes pick up `APP_URL`. Do not hardcode URLs in views. Never set `APP_BASE_PATH` to a folder path: Laravel already uses that name for the project directory when the value is a real folder.

5. Install dependencies and build the frontend. From `C:\xampp\htdocs\pos\zento-pos`:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\pos\composer.phar install
C:\xampp\php\php.exe artisan key:generate
npm install
npm run build
C:\xampp\php\php.exe artisan migrate --seed
C:\xampp\php\php.exe artisan storage:link
```

`npm run build` writes the CSS and JavaScript into `public/build`. You do not need `npm run dev` for day-to-day use on XAMPP.

6. Open [http://localhost/pos/](http://localhost/pos/). That address is the sign-in page. The old `/zento-pos/public` path redirects here.

If the stylesheet 404s, confirm `APP_URL` and `ASSET_URL` match the address in the browser, then run `npm run build` again.

## Hostinger

The live site is [https://pos26.shop/](https://pos26.shop/). The domain document root is the folder that contains `index.php`, `.htaccess`, and `zento-pos` side by side, not `zento-pos/public`.

On the server, `zento-pos/.env` is not in git. Create it from `.env.example` and set:

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://pos26.shop`
- `ASSET_URL=https://pos26.shop`
- `APP_BASE_PATH=` (empty)
- `SESSION_SECURE_COOKIE=true`
- `DB_HOST=127.0.0.1`
- `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` from the Hostinger database for this domain

Leave the local `.env` on `http://localhost/pos`. Then, from `zento-pos` on the server, run `composer install --no-dev`, `php artisan key:generate`, `php artisan migrate --force`, and `php artisan storage:link`. The compiled CSS and JavaScript are in `public/build`.

## Default logins

Password for every seeded account is `password`.

| Role | Email | Branch |
| --- | --- | --- |
| Owner | owner@zentopos.test | All branches, via the switcher |
| Manager | manager@zentopos.test | Accra Main |
| Cashier | cashier@zentopos.test | Accra Main |
| Cashier | kumasi@zentopos.test | Kumasi Central |

Public registration is off. The owner (and a manager, for cashiers only) creates staff from the Staff page.

## What the demo data includes

Two branches, phones with IMEIs, accessories with quantities, a week of sales, a dealer holding a phone on credit, expenses, momo service sales, today's cash and momo opening floats, one pending transfer, and one transfer in transit.

## Roles

- **Owner** sees every branch, manages settings, branches, and all staff.
- **Manager** works in one branch: stock, dealers, expenses, reports, and cashiers for that branch.
- **Supervisor** works in one branch: stock, dealers, expenses, reports, cash, and momo. Staff and settings stay with the owner and the manager.
- **Accountant** works in one branch: receipts, purchases, expenses, cash, momo, reports, and profit. Selling, stock changes, staff, and settings stay with the other roles.
- **Cashier** sells from the till and opens My Sales for the receipts they recorded. Inventory, purchases, prices, settings, and reports stay with the owner, manager, supervisor, and accountant.

## Assumptions

- Composer installed **Laravel 13**, the current stable release. The original brief named Laravel 11, which is outside its security window. The app follows the same MVC, Breeze, Blade, and Vite shape.
- The product catalog is shared. Stock, sales, expenses, customers, and dealers are stored per branch. The top-bar switcher is how an owner changes scope. "All branches" is read-only for selling and stock-in; pick a branch before those actions.
- Tax, when enabled in settings, is added on top of the discounted subtotal.
- Dealer balance is the value of phones still with the dealer minus payments received. A zero or credit balance shows **Paid up**.
- Customer outstanding balance is the sum of their sale totals minus every payment recorded against them. A cashier can take a partial cash amount only when a customer is selected.
- IMEIs are 15 digits and unique. Selling a phone marks that unit sold. A returned handset is not sellable until someone puts it back in stock.
- Transfers: **pending** holds the request, **in transit** deducts the source, **received** adds the destination.
- Suppliers are created from the stock-in form. There is no separate supplier menu.
- AI Insights are rule-based (slow stock, best sellers, expense spikes, low stock, overdue dealers). `InsightProvider` is the seam for a later language-model implementation. No external API is called.
- Backup downloads a JSON file of business data. Passwords are not included. It does not shell out to `mysqldump`.
- Password-reset mail uses the log driver until SMTP is configured.
- Staff are deactivated, not deleted, so sales history keeps its user.

## Left out of the MVP

Online store, SMS, WhatsApp, a real payment gateway, and offline or PWA mode. Those can sit on top of the sale, customer, and payment models later.
