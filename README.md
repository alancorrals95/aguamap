# AguaMap

**Billing and collections for a municipal water utility: clients, contracts,
metered charges, payments across multiple cash registers, and the reports a
collections office actually runs on.**

[English](README.md) · [Español](README.es.md)

[![CI](https://github.com/alancorrals95/aguamap/actions/workflows/ci.yml/badge.svg)](https://github.com/alancorrals95/aguamap/actions/workflows/ci.yml)
![php](https://img.shields.io/badge/PHP-8.0%2B-777BB4?logo=php&logoColor=white)
![mysql](https://img.shields.io/badge/MySQL-10.3%2B-4479A1?logo=mysql&logoColor=white)
![license](https://img.shields.io/badge/license-MIT-blue)

---

## What it does

A small water utility bills recurring service against contracts, collects across
several windows, and has to answer two questions every single day: *who owes us
money*, and *does the till balance*.

| Module | Covers |
|---|---|
| **Clients** | Full CRUD with search; a client may hold several contracts |
| **Contracts** | One per service point — house, business, industrial |
| **Billing** | Automatic generation of recurring charges |
| **Payments** | Quick Pay counter interface, multiple cash registers |
| **Users** | Admin, supervisor and collections roles |
| **Reports** | Debtors, till close, payment history, monthly/annual income |

Roles matter here: a collections clerk should be able to take money and not to
rewrite a contract.

## Screenshots

| | |
|---|---|
| ![Quick Pay](docs/img/quick-pay.png) | ![Debtors](docs/img/debtors.png) |
| **Counter view.** A cashier signed in to register 2 sees the biggest debtors with their grouped balance and one button to collect. | **Overdue accounts.** Sortable, searchable, printable to PDF — the list the collections team works from every morning. |
| ![Dashboard](docs/img/dashboard.png) | ![Cash cut](docs/img/cash-cut.png) |
| **Dashboard.** Income this month and today, active contracts, outstanding balance, and payment methods at a glance. | **Till close.** Totals by payment method and by cashier for a given day, with the overdue report underneath. |

![Clients](docs/img/clients.png)

**Client roster.** One client can hold several contracts. Status is derived from
their charges, so "Atrasado" is computed rather than stored and can never drift.

> Screenshots are generated from this repository's own `schema.sql` +
> `demo_data.sql`, so every name, address and phone number is invented.

## Security

Built as a system that handles other people's money, so the security work is in the
application rather than bolted on:

| Control | Implementation |
|---|---|
| Password storage | `password_hash()` with PHP's default algorithm (bcrypt) |
| CSRF | Per-session token on every state-changing form |
| Brute force | Rate limiting on authentication |
| Session hijacking | Session fingerprinting |
| Response headers | CSP, `X-Frame-Options`, and related |
| Direct file access | `.htaccess` rules at the server level |
| Injection | Prepared statements throughout — 97 of them, no string-built SQL |

Details and the disclosure process in [SECURITY.md](SECURITY.md).

**`config/config.php` holds database credentials and is gitignored.** The installer
generates it; [`config/config.example.php`](config/config.example.php) shows what it
produces.

## Install

Requires PHP ≥ 8.0 with `pdo`, `pdo_mysql`, `mbstring`, `session` and `filter`,
MySQL/MariaDB ≥ 10.3, and Apache with `mod_rewrite`.

```bash
git clone https://github.com/alancorrals95/aguamap.git
```

1. Create an empty database and a dedicated MySQL user — **not** `root`.
2. Make `config/` and `logs/` writable by the web server.
3. Open `install.php` in a browser and follow the wizard.
4. **Delete `install.php` and `install_process.php` when it finishes.**
5. Change the default credentials, and put the site behind HTTPS.

Step 4 is not optional. An installer left in place on a live site lets anyone
reconfigure the database connection.

### Demo data

`database/demo_data.sql` loads 15 fictional clients with contracts, charges and
payments in varied states — up to date, chronically late, three months overdue — so
the reports have something meaningful to show. All names, addresses and phone
numbers are invented.

## Layout

```
install.php            web installer (delete after use)
index.php              front controller
config/                generated configuration (gitignored)
includes/              shared code: db, auth, helpers
modules/               one folder per module
  auth/ clients/ contracts/ billing/ payments/ users/ reports/ settings/
database/              schema.sql, seed.sql, demo_data.sql
assets/                CSS, JS, images
docs/                  additional documentation
```

Plain PHP with PDO — no framework. For an application this size, deployed to shared
hosting by people who are not developers, "upload the folder and open install.php"
is worth more than a dependency manager.

## License

MIT — see [LICENSE](LICENSE).
