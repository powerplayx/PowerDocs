# PowerDocs

PowerDocs is a multi-company document manager built with **PHP 8.2** and **MariaDB**. It handles the whole document trail — create polished **quotations**, convert them to **invoices**, record full or partial payments, and automatically issue linked **receipts**. Accounts are protected by a 6-digit email verification code and become active only after that code is confirmed.

The app is running locally at **http://localhost/powerdocs/**.

**Demo login:** `demo@powerdocs.local` / `PowerDocs!2026` — this signup account is the **Company Registered** owner of **Demo Company**, **Northwind Studio** and **Northwind Labs**. A fresh demo login opens **Demo Company**, which contains examples of every document type and a team covering every company role.

**Current version:** **0.42** (build 2) — version rule `0.4 + build / 100`.

![PowerDocs dashboard — Demo Company](docs/screenshots/dashboard.png)

## Highlights

- **Email-verified signup** — 6-digit code, stored only as an HMAC hash, 10-minute expiry, five attempts per code, 60-second resend cooldown. Unverified accounts cannot sign in or open the workspace. The signup email becomes the **Company Registered** account and owns the first company created on verification.
- **Role-based company teams** — the Company Registered account can add any email-verified PowerDocs user as an **Administrator**, **Officer** or **Read-only user**, and remove them later. The UI and every write route enforce the role.
- **Platform Administrator overview** — a system-level, read-only role that can see every company's documents in one place, with company/type/search filters, printable detail previews, and no ability to change company data.
- **True multi-company workspaces** — one login can own or join multiple companies. Each company has its own customers, documents, numbering sequences, currency, branding and team. A company switcher in the top bar changes the active workspace in one click.
- **Connected documents** — quotations convert into invoices with copied line items; payments against invoices automatically issue numbered receipts and update the invoice balance. Overdue status is derived from the due date and outstanding balance.
- **Document editor** — dynamic line items, per-line tax rates, fixed discount, live totals preview, and server-side recalculation of every amount before saving.
- **Customers** — searchable directory with contact, billing and tax details, document counts and outstanding balances. Customers with documents cannot be deleted accidentally.
- **Company branding** — logo upload, legal name, address, tax ID, currency, document prefixes, default tax and due days, payment details and a document footer.
- **Share and print** — create a public read-only link with a 48-character random token, regenerate or revoke it at any time, or print / save any document as PDF.
- **Dashboard** — outstanding balance, overdue amount, receipts this month, open quotation value, six-month invoicing chart, invoices awaiting payment and recent documents.
- **English & Thai, light & dark** — a compact **EN / TH** switch and sun/moon theme toggle on every page, persisted in first-party cookies. Thai covers the interface, validation and flash messages, dates with the Buddhist year, and the verification email. Printable and shared documents always use the light paper layout.
- **Security basics** — PDO prepared statements, tenant-scoped queries, CSRF tokens on every POST form, `password_hash()` / `password_verify()`, login throttling, escaped output, session hardening, security headers and a Content Security Policy.

## Screenshots

| Demo Company dashboard | Read-only user dashboard |
| --- | --- |
| ![Demo Company dashboard](docs/screenshots/dashboard.png) | ![Read-only user dashboard](docs/screenshots/readonly-dashboard.png) |

| Platform Administrator — all company documents | Platform Administrator — read-only document preview |
| --- | --- |
| ![All company documents](docs/screenshots/admin-all-documents.png) | ![Read-only admin document preview](docs/screenshots/admin-document.png) |

| Team roles in Company settings | Document editor | Payment dialog |
| --- | --- | --- |
| ![Team access with role accounts](docs/screenshots/company-team.png) | ![New invoice form](docs/screenshots/document-form.png) | ![Record payment dialog](docs/screenshots/payment-dialog.png) |

| Thai — dark dashboard | Thai — light landing page |
| --- | --- |
| ![Thai dark dashboard](docs/screenshots/dashboard-th-dark.png) | ![Thai light landing page](docs/screenshots/landing-th-light.png) |

| Thai — light dashboard | Thai — dark invoice |
| --- | --- |
| ![Thai light dashboard](docs/screenshots/dashboard-th-light.png) | ![Thai dark invoice](docs/screenshots/invoice-detail-th-dark.png) |

More captures, including the landing page, signup, verification, Demo Company documents, an overdue invoice, print view, mobile dashboard (English and Thai dark) and a shared receipt that stays light, are in [`docs/screenshots`](docs/screenshots).

## Current local setup

| Item | Value |
| --- | --- |
| App folder | `C:\Works\PowerDocs` |
| Public URL | http://localhost/powerdocs/ |
| Database server | MariaDB 10.11.20 at `127.0.0.1:3306` (XAMPP) |
| Database name | `local_powerdocs` |
| Database user | `powerdocs` (password stored in the git-ignored `.env`) |
| PHP | 8.2.37 (`C:\xampp\php\php.exe`) |
| Web server | XAMPP Apache 2.4 on port 80 |

The existing XAMPP site at http://localhost/ is unchanged. PowerDocs is mounted with a scoped alias:

```apache
# C:\xampp\apache\conf\extra\powerdocs.conf
Alias /powerdocs "C:/Works/PowerDocs/public"

<Directory "C:/Works/PowerDocs/public">
    Options FollowSymLinks
    AllowOverride All
    Require local
</Directory>
```

`httpd.conf` includes that file. A backup of the original `httpd.conf` is kept at `storage/backups/xampp-httpd.conf.before-powerdocs.bak`. Apache was restarted after the alias and code changes were applied.

### Starting it again

- **Apache:** start **Apache** (and **MySQL**) from the XAMPP Control Panel. If Apache is not installed as a service, `httpd.exe -k restart` does not work — use the XAMPP Control Panel or start `C:\xampp\apache\bin\httpd.exe -d C:/xampp/apache`.
- **Built-in PHP server (alternative, port 8080):** double-click [`serve.bat`](serve.bat), or run:

  ```powershell
  C:\xampp\php\php.exe -S 127.0.0.1:8080 -t C:\Works\PowerDocs\public C:\Works\PowerDocs\public\router.php
  ```

  Then open http://127.0.0.1:8080/.

The app detects its base path automatically, so it works at the Apache alias, at the document root of a virtual host, or on the PHP development server.

## Roles and permissions

There are four **company-level** roles and one **system-level** role.

| Role | How it is assigned | Documents & customers | Payments, conversions, share links | Company settings & logo | Manage team | See all company documents |
| --- | --- | --- | --- | --- | --- | --- |
| **Company Registered** | Signup email/account that creates or owns the company | Create, edit, share, convert, delete where allowed | Yes | Yes | **Yes — only this role** | Yes |
| **Administrator** | Invited by the Company Registered account | Create, edit, share, convert, delete where allowed | Yes | Yes | No | Yes |
| **Officer** | Invited by the Company Registered account | Create, edit, share, convert, delete where allowed | Yes | No (settings are view-only) | No | Yes |
| **Read-only user** | Invited by the Company Registered account | **View only** — cannot create, edit or delete | No | No (settings are view-only) | No | Yes |
| **Platform Administrator** | System flag `users.is_admin = 1` (database/seed only) | Cross-company read-only document browser and print | No | No | No | All companies |

Key points:

- **The signup email is the Company Registered account.** After verifying its code, it creates the company, owns it, and can build the team from **Company settings → Team access**.
- **Only the Company Registered account can add or remove team members.** It can assign the roles **Administrator**, **Officer** and **Read-only user** to any existing, email-verified PowerDocs account.
- **Administrators see all company documents** and can manage documents, customers, settings and branding. Administrator is a company role, not a system-wide role.
- **Officers** perform day-to-day work: quotations, invoices, receipts, customers, payments and sharing. They cannot change company settings or manage the team.
- **Read-only users** can open the dashboard, every company document, customers, company settings (view-only) and print previews. All create/edit/delete/payment/share/settings/team routes return `403` for them, and write buttons are hidden in the interface.
- **Platform Administrators** are different from company Administrators. They see every company's documents at `/admin/documents`, can filter by company, type or search, can open a read-only detail page and print/PDF, but cannot edit, pay, share or delete. They do not need a company membership. The demo account `admin@powerdocs.local` has this flag.

A company member's role can be changed by removing and re-adding them with the new role from **Team access**.

### Granting the Platform Administrator role

There is no public signup for the system-wide role. It is granted in the database:

```sql
UPDATE local_powerdocs.users SET is_admin = 1 WHERE email = 'person@example.com';
```

Set it back to `0` to remove the role. The demo seed creates `admin@powerdocs.local` with `is_admin = 1`.

## Demo workspace

The database contains a ready-to-explore demo created by `database/seed_demo.php`. **All demo accounts use the password `PowerDocs!2026`.**

| Login | Name | Role / access |
| --- | --- | --- |
| `demo@powerdocs.local` | Alex Morgan | **Company Registered** — owns Demo Company, Northwind Studio and Northwind Labs |
| `administrator@powerdocs.local` | Morgan Reyes | **Administrator** of Demo Company |
| `officer@powerdocs.local` | Jordan Patel | **Officer** of Demo Company |
| `readonly@powerdocs.local` | Taylor Kim | **Read-only user** of Demo Company |
| `admin@powerdocs.local` | Avery Systems | **Platform Administrator** — all company documents, read-only |

### Demo Company (USD) — the requested showcase workspace

Demo Company is the first company created by the seed, so a fresh `demo@powerdocs.local` login opens it. It has one **Example Customer** and **7 example documents covering every document type**:

- **Quotations (3)**
  - `QUO-YYYY-MM-001` — *Monthly consulting retainer*, **Accepted**, converted into the first invoice below.
  - `QUO-YYYY-MM-002` — *Discovery workshop + Homepage design*, **Sent** and awaiting a decision (includes a $50 discount and 10% tax).
  - `QUO-YYYY-MM-003` — *Social media retainer*, **Draft** and still editable.
- **Invoices (2)**
  - `INV-YYYY-MM-001` — *Monthly consulting retainer*, **Paid** in full; its payment automatically issued `REC-YYYY-MM-001`.
  - `INV-YYYY-MM-002` — *Annual support plan*, **Sent** and deliberately overdue (unpaid), showing the Overdue state and outstanding balance.
- **Receipts (2)**
  - `REC-YYYY-MM-001` — **Issued** automatically from the paid invoice, with bank-transfer details.
  - `REC-YYYY-MM-002` — **Issued** manual receipt for a $600 project deposit paid by credit card.

The team for Demo Company contains one account for each company role, so the permission differences can be tried immediately.

### Other demo companies

- **Northwind Studio** (USD) — 4 customers and 14 documents (3 quotations, 6 invoices, 5 receipts) with partial payments, overdue invoices, a converted quotation, an issued receipt chain and a manual receipt.
- **Northwind Labs** (EUR) — a second/third workspace with its own `LAB-Q-…` quotation prefix, one customer and one draft quotation, demonstrating multi-company isolation and currency separation.

The demo data totals 5 users, 3 companies, 22 documents and 6 customers (including Demo Company's single example customer). Rebuild everything at any time:

```powershell
C:\xampp\php\php.exe C:\Works\PowerDocs\database\seed_demo.php --reset
```

`--reset` removes and recreates only the reserved demo accounts and their companies, then restores their logos, documents and team roles. The demo accounts are a local convenience. Do not keep them on a production deployment.

## Email verification

The local `.env` uses the `log` mail driver. In that mode:

1. Signup creates an unverified user and stores an HMAC hash of a random 6-digit code, an expiry and an attempt counter.
2. The verification email is written as a complete `.eml` file under `storage/mail/`.
3. Because `APP_ENV=local` and `MAIL_DRIVER=log`, the verification page also shows a **Local development preview** with the code and a “Use this code” button. This shortcut is deliberately disabled in any other environment or with the `smtp` driver.
4. Entering the right code marks the email verified, clears the code, creates the user's first company workspace (the user becomes its **Company Registered** account) and signs the user in. Wrong codes are counted; expired codes and exceeding five attempts require a new code.
5. Resending is throttled to once every 60 seconds. Codes are valid for 10 minutes.

### Sending real verification emails

Set these in `.env` and make sure the sender domain is allowed by your provider:

```dotenv
MAIL_DRIVER=smtp
MAIL_FROM_ADDRESS=no-reply@yourdomain.com
MAIL_FROM_NAME="PowerDocs"
SMTP_HOST=smtp.yourprovider.com
SMTP_PORT=587
SMTP_ENCRYPTION=tls
SMTP_USERNAME=your-smtp-username
SMTP_PASSWORD=your-smtp-password
SMTP_VERIFY_PEER=true
SMTP_TIMEOUT=15
```

Supported encryption values: `tls` (STARTTLS, typically port 587), `ssl` (implicit TLS, typically port 465) and `none`. When a username is configured, the built-in SMTP client authenticates with `AUTH LOGIN` and sends a multipart text + HTML message. It has been exercised against a local SMTP test server, covering EHLO, AUTH LOGIN, MAIL FROM, RCPT TO, DATA and QUIT. SMTP delivery itself still depends on your provider's credentials and DNS setup.

The verification code TTL, attempt limit and resend cooldown live in [`app/config.php`](app/config.php) under `auth`.

## Using PowerDocs

1. **Sign up** at http://localhost/powerdocs/signup with your name, work email, company name and a password (8+ characters with a letter and a number).
2. **Verify** the 6-digit code on the next page. Your first company is created at that moment and your signup email is its **Company Registered** account.
3. **Add a customer** from the sidebar or the “New customer” link in a document form.
4. **Create a quotation** with line items, tax, discount and optional terms. Save it as a draft or send it by changing its status to `Sent`.
5. **Convert to invoice** from the quotation page once the customer accepts. Customer details and all line items are copied into a new invoice with a fresh invoice number.
6. **Mark the invoice as sent** by editing it (or leave it as a draft until ready). Then use **Record payment**:
   - The amount can be less than, or equal to, the outstanding balance.
   - A receipt is issued immediately with its own `REC-…` number, payment method, reference and note, and is linked back to the invoice.
   - The invoice becomes `Partially paid` or `Paid` automatically; an unpaid sent invoice past its due date is displayed as `Overdue`.
   - Invoices with payments, receipts created from payments, and converted quotations cannot be edited or deleted, keeping the audit trail intact.
7. **Print / PDF** opens a clean print view. Use the browser's print dialog and “Save as PDF”.
8. **Share** creates a read-only public link under `/share/{token}`. Copy it from the document page; regenerate or revoke it whenever you need. Read-only users cannot create or revoke share links.
9. **Build the team** in *Company settings → Team access* as the Company Registered account: enter the person's verified PowerDocs email and pick **Administrator**, **Officer** or **Read-only user**.
10. **Switch companies** from the top-bar company menu or create another company with **Add a company**. Each company's numbers start again at `001` for each month and document type, and its data is not visible from other companies.
11. **Platform Administrator:** sign in with a user whose `is_admin` flag is set (demo: `admin@powerdocs.local`) to open **All company documents**, filter by company/type/search, and open or print any document read-only.

New documents use the company's base currency. Changing it later affects new documents and dashboard totals; existing documents keep the currency they were created with.

## Document numbers

Numbers are assigned automatically when a document is created:

```text
PREFIX-YYYY-MM-NNN
```

`PREFIX` comes from the company settings for that document type (`QUO`, `INV`, `REC` by default). `NNN` is the running number for the company, document type and issue month: it is zero-padded to three digits and resets to `001` at the start of every month. For example, `INV-2026-12-001`, `INV-2026-12-002`, then `INV-2027-01-001` in January. Receipts use the payment date to choose their month, while converted invoices use the conversion date. Existing documents always keep the number they were issued with.

When upgrading an existing database, run `database/migrate.php`. It adds the month key, derives monthly counters from the documents already stored, and leaves every stored document number unchanged. Existing local demo data seeded before this change keeps its old yearly numbers; running `database/seed_demo.php --reset` rebuilds the showcase with the new format.

## Language and theme

PowerDocs has **English** and **Thai** interface translations plus **light** and **dark** themes. Use the **EN / TH** switch and the sun/moon button in the workspace top bar (or in the sidebar on screens under 680 px), on the landing page, and on the sign-in, sign-up and verification pages. The current URL is preserved after switching.

| Preference | Cookie | Values | Lifetime |
| --- | --- | --- | --- |
| Language | `powerdocs_lang` | `en` (default), `th` | 1 year |
| Theme | `powerdocs_theme` | `light` (default), `dark` | 1 year |

- The switches POST to `/preferences/language` and `/preferences/theme`, are CSRF-protected, ignore unsupported values, and redirect back to the local page that submitted them.
- Both cookies are first-party, `HttpOnly`, `SameSite=Lax`, and receive the `Secure` flag when the request arrives over HTTPS (directly or through `X-Forwarded-Proto`).
- Locale and theme are applied server-side in the `<html lang>` and `<html data-theme>` attributes, so each page renders in the chosen mode from the first byte.
- Thai translations live in `app/lang/th.php`, keyed by the English source strings passed to `t()`. Missing entries fall back to English. Default UI dates use Thai month abbreviations and the Buddhist year (for example `29 ธ.ค. 2569`).
- Flash messages, validation errors, error pages, page titles, the document paper and the verification email are translated. Company/customer names, document numbers, currency codes and user-entered content are shown as stored.
- Public share pages and the print/PDF view always force the light theme with the same language selection, so customer-facing documents stay white even when dark mode is enabled. The workspace, including the on-screen document preview, keeps the selected dark theme.

## Versioning

The build counter lives in [`version.json`](version.json):

```json
{
    "base": "0.4",
    "build": 1
}
```

The displayed and released version is `base + build / 100`, formatted to two decimals. Build 1 is **0.41**, build 2 is 0.42, build 10 is 0.50 and build 60 is 1.00. `app/config.php` reads the file at runtime and exposes the result through `config('app.version')`, `config('app.build')`, `app_version()` and `app_build()`; the version is shown in the landing footer, auth footer and workspace sidebar.

To bump a release, increment `build` in `version.json`, run both test suites, commit the change, tag `v<version>` and create the matching GitHub release. The initial public release was **v0.41** (build 1); the current release is **v0.42** (build 2).

## Fresh installation / moving to another machine

Requirements: PHP 8.2 with `pdo_mysql`, `openssl`, `curl`, `mbstring` and `fileinfo`; MariaDB 10.4+ (10.11 recommended); Apache with `mod_rewrite` or the PHP built-in server. No Composer or Node dependencies are needed at runtime.

1. **Copy the project** and create the environment file:

   ```powershell
   Copy-Item .env.example .env
   C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
   ```

   Put the generated value in `APP_KEY`. Set `APP_ENV=production` and `APP_DEBUG=false` for production.

2. **Create the database and a dedicated user** (run as a MariaDB administrator):

   ```sql
   CREATE DATABASE IF NOT EXISTS local_powerdocs
       CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER IF NOT EXISTS 'powerdocs'@'localhost' IDENTIFIED BY 'choose-a-strong-password';
   GRANT ALL PRIVILEGES ON local_powerdocs.* TO 'powerdocs'@'localhost';
   FLUSH PRIVILEGES;
   ```

   On Windows, also create `'powerdocs'@'127.0.0.1'` if your MariaDB configuration does not resolve TCP connections to `localhost`. Match `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` in `.env`.

3. **Apply the schema or upgrade an older copy:**

   ```powershell
   C:\xampp\php\php.exe database\migrate.php
   ```

   On an existing database, `migrate.php` adds `users.is_admin` and converts the old `company_members.role` enum (`owner`, `admin`, `member`) to `owner`, `admin`, `officer`, `viewer`, turning existing members into Officers. Fresh installs get the new schema directly.

4. **Optional demo data:**

   ```powershell
   C:\xampp\php\php.exe database\seed_demo.php
   ```

   The seed needs the upgraded schema, so run `migrate.php` first.

5. **Point a web server at `public/`**:
   - Apache: add an `Alias` or `VirtualHost` whose document root is `C:/Works/PowerDocs/public` with `AllowOverride All` so `public/.htaccess` can rewrite requests to `index.php`.
   - Or use `serve.bat` / the `php -S` command above.

6. Make `storage/logs`, `storage/mail` and `public/uploads/logos` writable by the web server user.

7. Open the site, sign up, and verify the email code.

## Project structure

```text
app/
  bootstrap.php          environment, session, autoloader, error handling, security headers
  config.php             app, database, mail and auth settings
  routes.php             all public, workspace and admin routes
  Controllers/           Auth, Dashboard, Company, Customer, Document, Home, Share, Preferences, Admin
  Services/              CompanyService, DocumentService (totals, numbering, conversions, payments)
  Support/               helpers.php (language/theme, role and permission helpers), Mailer.php (log + SMTP)
  lang/th.php            Thai translations keyed by English source strings
  Views/                 layouts, pages, admin views, partials (document paper, preferences), verification email
  Core/                  Database, Router, Controller base
database/
  schema.sql             users (incl. is_admin), companies, members (4 company roles), customers, documents, items, sequences, login attempts
  migrate.php            creates/applies schema and upgrades older PowerDocs databases in place
  seed_demo.php          Demo Company + role accounts + Northwind workspaces; --reset
public/
  index.php              front controller
  router.php             router for the PHP development server
  .htaccess              rewrite rules for Apache
  assets/css/app.css     complete UI stylesheet (responsive, dark theme + print)
  assets/js/app.js       dropdowns, toasts, editor totals, payment dialog, copy, print, translated dynamic labels
  uploads/logos/         uploaded company logos (script execution denied)
docs/screenshots/        UI captures from headless Edge
version.json             build counter (version = 0.4 + build / 100)
tests/smoke.php          end-to-end HTTP, role/permission and monthly numbering test (143 checks)
tests/preferences.php    language/theme cookies, switching, persistence, version and CSRF test (41 checks)
storage/                 logs, mail logs, sessions, httpd.conf backup
```

## Testing

The app includes an end-to-end HTTP test:

```powershell
C:\xampp\php\php.exe C:\Works\PowerDocs\tests\smoke.php http://localhost/powerdocs
```

and a language/theme preference test:

```powershell
C:\xampp\php\php.exe C:\Works\PowerDocs\tests\preferences.php http://localhost/powerdocs
```

The smoke test currently performs **143 checks, 0 failures** and covers:

- Signup, verification email log writing, hashed codes, wrong-code rejection, attempt handling, successful verification and Company Registered first-company creation
- Customer creation, company scoping, settings updates (profile, prefixes, tax rate, due days, bank details, footer), logo upload/removal, and team add/remove for Administrator, Officer and Read-only user
- Quotation creation, automatic monthly numbering (`PREFIX-YYYY-MM-NNN`), month-boundary reset and increment checks, server-side totals, conversion to invoice, linked documents and edit guards
- Partial payment → receipt 1 → partially paid invoice → final payment → receipt 2 → paid invoice; overpayment rejection
- Public link creation, read-only public rendering, revocation and 404 afterwards
- Multi-company creation, tenant isolation (documents and customers return 404 across companies), switching back
- Logout, generic invalid-login error, successful login and dashboard data
- **Read-only user enforcement:** can list/open documents and view settings, but gets `403` on create/edit forms, document creation, payments, share links, settings updates and team management, even with valid CSRF tokens; write actions are hidden
- **Officer enforcement:** can create customers and open document forms, but gets `403` on settings updates, team management and the admin area
- **Platform Administrator:** login lands on *All company documents*; can search/filter across companies; can open and print a read-only document from a company it does not belong to; write routes and share-link creation are blocked; non-admins get `403`

It requires `APP_ENV=local` and `MAIL_DRIVER=log` (so it can read the development code) and removes its throw-away users, companies, uploaded logo files and mail log files.

The preference test uses the seeded demo owner and an existing public share link, so it leaves companies, customers and documents unchanged. Its **41 checks, 0 failures** cover:

- `powerdocs_lang` and `powerdocs_theme` cookies (value, `HttpOnly`, `SameSite=Lax`), persistence across pages, and language/theme switching on auth, landing and workspace screens
- Thai copy rendering, the current version in the landing footer and a Thai+dark dashboard; unsupported language/theme values are ignored without overwriting saved preferences
- Rejection of a preference change without a CSRF token (`419`, translated error page) and that rejected requests leave preferences unchanged
- Workspace theme switching, preferences surviving sign-out, and public share/print pages staying **light** while keeping the Thai language

Last complete run against the Apache alias: **143 smoke checks and 41 preference checks (184 total), 0 failures**, PHP error log empty.

Also verified during development:

- `php -l` on all project PHP files (51 files, no syntax errors)
- JavaScript syntax check with Node 24
- Headless Microsoft Edge run in English/Thai and light/dark across landing, signup, login, Demo Company dashboard, documents, overdue invoice, payment dialog, print view, converted quotation, document editor, customers, company settings/team, mobile dashboard, Platform Administrator list/detail, Shared receipt and Read-only user dashboard; **no console or JavaScript errors and no horizontal page overflow**
- Language/theme checks at 390 px and 1440 px: preference controls visible on mobile, Thai text fits cards/forms/tables, the printable document and public share view stay light under a dark-theme cookie, and the shared receipt renders in Thai with the Buddhist year
- Editor interaction check: adding a row and entering `2 × 100` with 10% tax produced `$200.00 + $20.00 = $220.00`
- Local SMTP sink test of the SMTP client (EHLO, AUTH LOGIN, MAIL FROM, RCPT TO, DATA, QUIT) and MIME message structure

## Security notes and current limits

- All document/customer queries are scoped by the active company ID, and membership is checked before a company can be selected. Cross-company document/customer URLs return 404. Read-only user write attempts return 403 in controllers, not just hidden in the UI.
- Platform Administrator routes require `users.is_admin = 1`; that area and its print view are read-only and expose no edit, payment, share or delete operations. A Platform Administrator with no company membership is redirected from workspace routes back to the admin overview.
- Login is throttled to five failed attempts per email + IP address in a 15-minute window. Verification codes are hashed, expire, and have an attempt limit and resend cooldown. Passwords use PHP's `password_hash()` (bcrypt by default).
- CSRF tokens are required for every POST request. Security headers include CSP, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff` and a referrer policy. Uploaded logos are validated by MIME type and image validity, renamed randomly, and the uploads directory denies script execution.
- For production: use HTTPS (the session cookie's `secure` flag follows HTTPS), set `APP_ENV=production`, `APP_DEBUG=false`, remove the demo accounts, configure SMTP, restrict the `Require local` Apache rule if remote access is needed, and back up both the database and `public/uploads/`.
- Current scope intentionally does not include password reset/change UI, recurring invoices, multi-currency documents within a single company, credit notes, tax jurisdictions, or an audit-log screen. Team roles are changed by removing and re-adding a member; there is no inline role-edit control. Deleting a company workspace and editing payers' payment records are not exposed in the UI.

## Troubleshooting

- **404 at `/powerdocs/`** — confirm Apache was restarted after `powerdocs.conf` was added and `httpd.exe -t` reports `Syntax OK`.
- **Database connection error** — confirm MariaDB is running on `127.0.0.1:3306` and the `.env` credentials match a user with access to `local_powerdocs`. The app writes connection failures to `storage/logs/php-error.log` and shows a generic error page.
- **Role changes missing after updating an older copy** — run `C:\xampp\php\php.exe database\migrate.php` to add `users.is_admin` and the new role enum, then optionally reseed the demo.
- **No email arrives locally** — that is expected with `MAIL_DRIVER=log`. Use the code in the local preview panel or the newest `.eml` file under `storage/mail/`. For real delivery, switch to `MAIL_DRIVER=smtp` and check `storage/logs/php-error.log`.
- **Reset everything demo-related** — run `seed_demo.php --reset`. To start completely fresh, drop and recreate `local_powerdocs`, then run `migrate.php` and optionally `seed_demo.php`.
