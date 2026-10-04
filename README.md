<div align="center">

<img src="public/images/balxim_logo_horizontal.png" alt="balXim Logo" width="620">

<br>

# balXim — Enterprise ISP Billing & Bandwidth Management System

<p align="center">
  <strong>Next-Generation ISP Operations, Real-Time MikroTik RouterOS Orchestration, FTTH Infrastructure Monitoring, Zone Reseller Hierarchy & Full Double-Entry Accounting Platform.</strong>
</p>

<p align="center">
  <a href="https://github.com/atikfaisalemon/balXim/stargazers"><img src="https://img.shields.io/github/stars/atikfaisalemon/balXim?style=for-the-badge&logo=github&color=3b82f6" alt="GitHub Stars"></a>
  <a href="https://github.com/atikfaisalemon/balXim/network/members"><img src="https://img.shields.io/github/forks/atikfaisalemon/balXim?style=for-the-badge&logo=github&color=6366f1" alt="GitHub Forks"></a>
  <a href="https://github.com/atikfaisalemon/balXim/blob/main/LICENSE"><img src="https://img.shields.io/badge/License-MIT-10b981?style=for-the-badge" alt="License"></a>
  <a href="https://php.net"><img src="https://img.shields.io/badge/PHP-8.4-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.4"></a>
  <a href="https://laravel.com"><img src="https://img.shields.io/badge/Laravel-12%2F13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel"></a>
  <a href="https://filamentphp.com"><img src="https://img.shields.io/badge/Filament-v3.2-FDAE4B?style=for-the-badge&logo=filament&logoColor=black" alt="Filament v3"></a>
  <a href="https://mikrotik.com"><img src="https://img.shields.io/badge/MikroTik-RouterOS_API-008080?style=for-the-badge" alt="MikroTik RouterOS API"></a>
</p>

<p align="center">
  <a href="#-key-features">Key Features</a> •
  <a href="#-system-architecture">Architecture</a> •
  <a href="#-tech-stack">Tech Stack</a> •
  <a href="#-quick-start--installation">Quick Start</a> •
  <a href="#-mikrotik-configuration">MikroTik Setup</a> •
  <a href="#-cli-commands--scheduler">Automation</a> •
  <a href="#-contributing">Contributing</a> •
  <a href="#-license">License</a>
</p>

</div>

---

## 📌 Overview

**balXim** is an all-in-one, enterprise-grade ISP Billing and Network Operations Management platform tailored for Internet Service Providers (ISPs), Cable Operators, and FTTH Broadband Networks. 

Engineered with modern **Laravel 12+** and **Filament v3**, balXim bridges the gap between hardware network routing and commercial business administration. It integrates natively with **MikroTik RouterOS** for zero-latency subscriber provisioning, provides full **Multi-POP & Zone Reseller** hierarchies with wallet overdraft protection, tracks **FTTH OLT/ONU optical metrics**, and houses a rock-solid **double-entry financial accounting** engine with automated daybooks and ledger auditing.

---

## ⚡ Key Features

### 📡 1. MikroTik RouterOS Orchestration
* **Bidirectional Live Sync**: Real-time synchronization of PPPoE secrets, active sessions, and static IP queues directly from RouterOS.
* **Instant Connectivity Telemetry**: High-precision online/offline status detection with live badges in the management dashboard.
* **Automated Expiry Actions**: Automatic cut-off, address-list quarantine, or bandwidth throttling upon billing expiration or grace period depletion.
* **Instant Reconnect**: Immediate unblocking and queue reactivation upon bill collection or online payment receipt.
* **Unauthorized Client Quarantine**: Detects rogue or unmapped connections in real time with quick-adoption workflows.

### 🏢 2. Multi-POP & Zone Reseller Hierarchy
* **Point of Presence (POP) Partitioning**: Granular segregation of network hubs, routers, and subscriber clusters.
* **Zone / Sub-Reseller Ecosystem**: Dedicated reseller wallets, credit limits, overdraft controls, and per-zone custom package rate cards.
* **Operator Masquerade**: Secure, auditable one-click login impersonation allowing administrators to troubleshoot reseller perspectives instantly.
* **Area & Distribution Box Mapping**: Physical fiber distribution box mapping and subscriber terminal port allocation.

### 🌐 3. FTTH & Optical Infrastructure Monitoring
* **OLT & ONU Management**: Centralized registry of Optical Line Terminals (OLT) and Optical Network Units (ONU).
* **Optical Power Threshold Rules**: Visual monitoring of Rx/Tx optical power (dBm) with automated warnings for degrading fiber signals.
* **Topological Switch Tree**: Visual structural tree of upstream switches and downstream distribution points.
* **Interactive FTTH Network Diagram**: Interactive topological diagram visualizer for rapid network fault tracing.

### 💳 4. Billing, Invoicing & Due Collection
* **Recurring Billing Engine**: Automated monthly invoice generation supporting prepaid, postpaid, and custom anniversary cycles.
* **Grace Period Policies**: Configurable grace periods preventing immediate disruption for critical subscribers.
* **Printable Invoices & Receipts**: Branded customer invoices and thermal mini-printer receipts with QR verification.
* **Legacy maXim Parity & Matrix Filters**: Full backward compatibility with legacy maXim billing routes (`/mainPage.jsp`) and customer matrix filters.
* **CSV Export Subsystem**: High-volume, streaming CSV exports for subscribers, zone balances, and financial records.

### 📊 5. Double-Entry Accounting & Daybook
* **Chart of Accounts**: Comprehensive account heads categorized into Assets, Liabilities, Equity, Revenue, and Expenses.
* **Automated Daybook**: Daily chronological ledger accounting for real-time cash flow verification.
* **Multi-Channel Cash & Bank Management**: Bank account mapping, cheque clearance workflows, and reconciliation logs.
* **Voucher Workflows**: Debit vouchers, Credit vouchers, and Journal vouchers with strict balance verification.
* **Financial Reporting**: Income Statements, MIS summary reports, and aging customer due reports.

### 🎫 6. Helpdesk, Ticketing & Task Management
* **Departmental Support Tickets**: Categorized support ticketing with priority flags, SLA tracking, and resolution timestamps.
* **Internal Staff Comments**: Private technician-only notes alongside subscriber-visible progress updates.
* **Field Task Dispatch**: Task scheduling for fiber repair technicians and on-site installations.

### 📲 7. SMS Gateway & Automated Alerts
* **Multi-Provider SMS Hub**: Native integration with SMS gateways and custom HTTP APIs.
* **Event-Driven Dispatch**: Automated SMS triggers for invoice delivery, payment receipts, upcoming expiry warnings, and welcome credentials.
* **Template Customizer**: Dynamic template placeholders (`{customer_name}`, `{package}`, `{due_amount}`, `{expiry_date}`).

### 👥 8. Customer Self-Care Portal
* **Public Subscriber Portal (`/portal`)**: Allows customers to view subscription details, expiration dates, outstanding balances, and download receipts without administrative intervention.
* **Support Request Submission**: Direct ticket creation directly from the subscriber portal.

---

## 🏛️ System Architecture

```mermaid
flowchart TD
    subgraph ClientLayer [Client & Administrative Interfaces]
        A1[Customer Self-Care Portal /portal]
        A2[Filament Admin Panel /admin]
        A3[Zone Reseller Portal]
    end

    subgraph CoreApplication [balXim Core Platform]
        B1[Authentication & Role Guard]
        B2[Subscriber Lifecycle Controller]
        B3[Billing & Invoice Engine]
        B4[Double-Entry Accounting Engine]
        B5[FTTH & Optical Monitor]
        B6[SMS Gateway Hub]
    end

    subgraph NetworkLayer [Network Infrastructure & Integrations]
        C1[(MikroTik RouterOS API)]
        C2[(FTTH OLT / ONU Traps)]
        C3[(Payment Gateways / Bank API)]
        C4[(SMS Gateway Provider)]
    end

    subgraph StorageLayer [Persistence Layer]
        D1[(MySQL / MariaDB)]
        D2[(Cache & Queue Workers)]
    end

    A1 & A2 & A3 --> B1
    B1 --> B2 & B3 & B4 & B5 & B6
    B2 <--> C1
    B5 <--> C2
    B3 <--> C3
    B6 <--> C4
    B2 & B3 & B4 & B5 --> D1
    B2 & B3 --> D2
```

---

## 🛠️ Tech Stack

| Domain | Technology / Library | Description |
| :--- | :--- | :--- |
| **Framework** | [Laravel 12+](https://laravel.com) | Core enterprise PHP application framework |
| **Language** | [PHP 8.4](https://php.net) | Modern PHP runtime with strict typing & constructor promotion |
| **Admin Panel** | [Filament v3.2](https://filamentphp.com) | Reactive TALL stack admin panel (Tailwind, Alpine, Livewire, Laravel) |
| **Network API** | [RouterOS API PHP](https://github.com/EvilFreelancer/routeros-api-php) | Low-level socket communication with MikroTik RouterOS |
| **Styling** | [Tailwind CSS v3](https://tailwindcss.com) | Utility-first responsive CSS framework |
| **Interactivity** | [Livewire v3](https://livewire.laravel.com) & [Alpine.js](https://alpinejs.dev) | Modern reactive frontend without heavy SPA overhead |
| **Database** | [MySQL 8.0+](https://mysql.com) / [MariaDB](https://mariadb.org) | Relational database with full transaction support |
| **Code Style** | [Laravel Pint](https://laravel.com/docs/pint) | Automated PSR-12 code formatter |
| **Testing** | [PHPUnit 12](https://phpunit.de) | 190+ automated unit & feature tests with high assertion density |

---

## 🚀 Quick Start & Installation

### Prerequisites
* **PHP >= 8.3** (PHP 8.4 recommended) with extensions: `pdo`, `mbstring`, `openssl`, `bcmath`, `curl`, `xml`, `intl`, `sockets`
* **Composer 2.x**
* **Node.js >= 18.x** and **npm**
* **MySQL >= 8.0** or **MariaDB >= 10.6**
* **MikroTik RouterOS** (v6.x or v7.x with API service enabled)

---

### Step-by-Step Setup

#### 1. Clone Repository
```bash
git clone https://github.com/atikfaisalemon/balXim.git
cd balXim
```

#### 2. Install Dependencies
```bash
composer install
npm install
```

#### 3. Configure Environment
```bash
cp .env.example .env
php artisan key:generate
```

Configure your database connection in `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=balxim_isp
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password
```

#### 4. Run Migrations & Seeders
```bash
php artisan migrate --seed
```

#### 5. Build Assets
```bash
npm run build
```

#### 6. Create Super Admin User
Create your administrative account to access the Filament admin dashboard:
```bash
php artisan make:filament-user
```
Follow the interactive prompts to set your Name, Email, and Password.

#### 7. Start Local Development Server
```bash
php artisan serve
```
Visit `http://localhost:8000/admin` to access the balXim admin panel, or `http://localhost:8000/portal` for the customer portal.

---

## 🔌 MikroTik Configuration

To connect balXim with your MikroTik routers:

1. **Enable API Service on RouterOS**:
   Open Winbox or RouterOS Terminal and run:
   ```routeros
   /ip service enable api
   /ip service set api port=8728
   ```
   *(For SSL/TLS encrypted connection, enable `api-ssl` on port `8729`)*

2. **Create a Dedicated API User in RouterOS**:
   ```routeros
   /user group add name=balxim policy=api,read,write,test
   /user add name=balxim_api group=balxim password=YourSecurePassword123!
   ```

3. **Register Router in balXim Admin**:
   * Navigate to **Admin Panel > Network > Routers > Add Router**.
   * Enter the Router IP, API Port (`8728`), API Username, and Password.
   * Click **Test Connection** to verify socket connectivity.

---

## ⏱️ Automation & Background Scheduler

balXim relies on background scheduled workers to synchronize router sessions and automate subscription lifecycles.

### Add System Cron Job
Add the standard Laravel scheduler entry to your server's crontab (`crontab -e`):
```cron
* * * * * cd /path/to/balXim && php artisan schedule:run >> /dev/null 2>&1
```

### Dedicated Artisan Commands

| Command | Schedule | Description |
| :--- | :--- | :--- |
| `php artisan mikrotik:sync-online-status` | Every 5 minutes | Polls MikroTik API for active subscriber sessions and updates online badges |
| `php artisan subscribers:check-expiration` | Daily at 00:05 | Evaluates subscriber billing expiry dates, applies grace periods or triggers auto-disconnection |
| `php artisan invoices:generate-monthly` | Monthly | Automatically issues new recurring monthly invoices for active subscribers |

---

## 🧪 Testing Suite

balXim comes with comprehensive unit and feature test coverage ensuring high reliability across billing and accounting:

```bash
# Run all automated tests
php artisan test --compact

# Run code style formatting via Laravel Pint
vendor/bin/pint
```

---

## 📁 Project Structure

```plaintext
balXim/
├── app/
│   ├── Console/Commands/        # Background automation (MikroTik sync, Expiry, Invoicing)
│   ├── Filament/
│   │   ├── Pages/               # Specialized views (Daybook, Due Reports, Online Users, etc.)
│   │   ├── Resources/           # CRUD interfaces (Subscribers, Routers, Accounting, Zones)
│   │   └── Widgets/             # Real-time dashboard KPI widgets
│   ├── Http/Controllers/        # Customer portal, Receipt print, and CSV streaming exports
│   ├── Models/                  # Eloquent models & business relationship logic
│   └── Services/                # RouterOS API service wrappers & accounting ledger managers
├── database/
│   ├── migrations/              # Database schema migrations
│   └── seeders/                 # Default accounts, packages & administrative seeders
├── public/
│   └── images/                  # Project logos & branded assets
├── resources/
│   └── views/                   # Customer portal, printable invoice & receipt templates
├── routes/
│   ├── web.php                  # Web routes & legacy maXim URL compatibility handlers
│   └── console.php              # Scheduled tasks definition
└── tests/                       # PHPUnit unit & feature test suite
```

---

## 🤝 Contributing

We welcome contributions from network engineers, Laravel developers, and the open-source community!

1. Fork the Project
2. Create your Feature Branch (`git checkout -b feature/AmazingFeature`)
3. Commit your Changes (`git commit -m 'feat: add AmazingFeature'`)
4. Verify tests pass (`php artisan test --compact`)
5. Push to the Branch (`git push origin feature/AmazingFeature`)
6. Open a Pull Request

For detailed guidelines, check out [CONTRIBUTING.md](CONTRIBUTING.md).

---

## 🔒 Security

For security vulnerabilities and responsible disclosures, please review [SECURITY.md](SECURITY.md) or email **atikfaisalemon@gmail.com**.

---

## 📜 License

Distributed under the **MIT License**. See [LICENSE](LICENSE) for more details.

---

<div align="center">
  <sub>Built with ❤️ by <a href="https://github.com/atikfaisalemon">Atik Faisal Emon</a> for modern Internet Service Providers worldwide.</sub>
</div>
