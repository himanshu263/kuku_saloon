<div align="center">

# 🌿 KUKU Saloon ERP

**Modern Multi-Outlet Salon, Barber & Spa Management Platform**

*PHP 8+ · MySQL / MariaDB · Unified POS & GST Billing · Standalone Face & PIN Attendance Kiosk · Modular Business Modes*

</div>

---

## ✨ Key Highlights

- **Single Unified POS (`POS & Billing`)**: Switch seamlessly between **Classic Billing** and visual **Category POS** with split payments (Cash / UPI / Card / Package), hold & resume bills, and Thermal / A5 GST printing.
- **Modular On/Off System (`Modules & Modes`)**: One-click presets (**Barber / Solo Salon Only**, **Salon + Staff**, **Salon + Spa + Packages**, **Full Enterprise ERP**) plus individual module switches.
- **Role-Based Access & Custom Permissions**: Clean roles (**Super Admin**, **Branch Manager**, **Cashier / Front Desk**, **Staff / Barber**) with optional per-user module checkboxes.
- **Standalone Attendance Kiosk**: Dedicated reception/tablet flow (`attendance_kiosk.php`) supporting **128-D Face Recognition** (`face-api.js`) and **Employee ID + Password** clock-in/out.
- **Modern Champagne Gold & Obsidian UI**: Light & Dark mode, `@view-transition` smooth page navigation, `⌘K` / `Ctrl+K` quick module finder, and persistent sidebar sections.
- **Production Hardened**: Prepared statements, bcrypt passwords, brute-force lockouts, Owner Security PIN verification, audit logging, and `.htaccess` directory protection.

---

## 🚪 Portals & Entry Points

| Portal | URL | Purpose |
| :--- | :--- | :--- |
| **Admin / Owner ERP** | `http://localhost/saloon/login.php` | Full management dashboard & POS |
| **Standalone Attendance Kiosk** | `http://localhost/saloon/attendance_kiosk.php` | Front-desk staff check-in / check-out |
| **Staff Mobile Portal** | `http://localhost/saloon/staff/login.php` | Staff schedule, sales & commissions |
| **Customer Support Ticket** | `http://localhost/saloon/ticket.php` | Public customer ticket submission |
| **Customer Feedback** | `http://localhost/saloon/feedback.php` | Public service & staff rating form |

---

## 🧩 Complete Module Directory

### Core & Floor Operations
| Module | File | Description |
| :--- | :--- | :--- |
| **Dashboard** | `admin/index.php` | Live KPIs, revenue trend, service mix, upcoming appointments & recent bills |
| **POS & Billing** | `admin/billing.php` | Unified Classic & Category POS, GST calculation, split payments, hold/resume bills |
| **Bookings** | `admin/bookings.php` | Walk-in, phone, WhatsApp & online appointment scheduling |
| **Booking View Only** | `admin/booking_only.php` | Clean read-only appointment schedule board |
| **Chairs / Stations** | `admin/salon_stations.php` | Live barber chairs, wash & makeup station occupancy |
| **Spa Rooms** | `admin/rooms.php` | Treatment & wellness room status (`free`, `occupied`, `cleaning`, `maintenance`) |
| **Services** | `admin/services.php` | Service catalog with duration, pricing, HSN codes & GST rates |

### Customers, Packages & Care
| Module | File | Description |
| :--- | :--- | :--- |
| **Customers** | `admin/customers.php` | Client profiles, visit history, loyalty points & preferences |
| **Packages** | `admin/packages.php` | Prepaid wallets, service series & VIP memberships |
| **Vouchers** | `admin/vouchers.php` | Discount codes & gift vouchers |
| **Support Tickets** | `admin/tickets.php` | Manage customer support requests & replies |

### Staff, Roster & Attendance
| Module | File | Description |
| :--- | :--- | :--- |
| **Employees** | `admin/employees.php` | Staff master profiles, commission rules & face descriptor registration |
| **Attendance** | `admin/attendance.php` | Daily HR attendance dashboard, manual override & CSV export |
| **Attendance Kiosk** | `attendance_kiosk.php` | Standalone staff clock-in/out kiosk (Face Scan + ID/Password) |
| **Staff Roster** | `admin/staff_roster.php` | Weekly duty & off-day scheduling |
| **Shift Management** | `admin/shifts.php` | Morning / evening shift timings |
| **Leave Requests** | `admin/leave_requests.php` | Approve or reject staff leave applications |

### Inventory, Purchases & Expenses
| Module | File | Description |
| :--- | :--- | :--- |
| **Inventory** | `admin/stock.php` | In-salon & retail product stock with low-stock alerts |
| **Inventory Masters** | `admin/inventory_masters.php` | Brands, categories & HSN tax rates |
| **Purchases** | `admin/purchases.php` | Vendor purchase orders (`PO-...`) & payment settlement |
| **Suppliers** | `admin/suppliers.php` | Vendor directory & GST details |
| **Expense Manager** | `admin/expenses.php` | Daily branch expenses by category & payment mode |

### Analytics, GST & Reports
| Module | File | Description |
| :--- | :--- | :--- |
| **Reports Suite (All)** | `admin/reports.php` | Combined multi-report analytics & CSV export |
| **Insights Dashboard** | `admin/advanced_reports.php` | Executive revenue trends & performance KPIs |
| **Detailed Sales Reports** | `admin/sales_reports.php` | Daily, monthly & payment-mode sales breakdown |
| **Employee Sales Report** | `admin/employee_reports.php` | Staff-wise revenue & commission tracking |
| **Tax Breakup Report** | `admin/tax_breakup_report.php` | CGST / SGST tax breakdown |
| **HSN-wise Summary** | `admin/hsn_report.php` | HSN-grouped sales & tax summary for GST filing |
| **Composition GST Report** | `admin/composition_gst_report.php` | Turnover & tax report for composition scheme outlets |
| **Rate Change Report** | `admin/rate_change_report.php` | Tracks edited invoice item rates (Owner only) |
| **Customer Ledger** | `admin/customer_ledger.php` | Client billing history & pending dues |
| **Stock Analytics** | `admin/stock_dashboard.php` | Inventory valuation & reorder alerts |
| **Package Tracking** | `admin/package_reports.php` | Active wallet balances & expiry tracking |
| **Marketing Hub** | `admin/marketing_dashboard.php` | Birthday, anniversary & follow-up campaigns |
| **Service Feedback** | `admin/feedback_reports.php` | Customer star ratings & comments |

### Super Admin & Settings
| Module | File | Description |
| :--- | :--- | :--- |
| **Modules & Modes** | `admin/module_manager.php` | Business presets & per-module On/Off switches |
| **User & Role Manager** | `admin/users.php` | Roles (`owner`, `outlet_admin`, `cashier`, `employee`) & custom module access |
| **Manage Branches** | `admin/outlets.php` | Multi-branch setup, GST scheme & branch profiles |
| **Salon Profile** | `admin/company_settings.php` | Brand name, logo, GSTIN & invoice headers/footers |
| **Excel Import** | `admin/import_data.php` | Bulk import services & inventory from spreadsheets |
| **System Config** | `admin/settings.php` | Owner Security PIN, tax mode, WhatsApp/Email/Telegram & face threshold |
| **Audit Log** | `admin/audit_log.php` | Immutable log of sensitive edits, PIN checks & exports |

---

## 📁 Project Structure

```text
saloon/
├── admin/                  # Admin & Owner ERP modules (_header.php, _footer.php, 40+ pages)
├── api/                    # JSON REST endpoints (auth, billing, bookings, reports, settings, etc.)
├── assets/
│   ├── admin.css           # Unified Champagne Gold & Obsidian Design System (Light/Dark)
│   ├── images/             # Static UI assets (login-bg.png)
│   └── uploads/            # Uploaded logos & media
├── config/
│   └── database.php        # Environment-aware PDO connection, numbering & security helpers
├── cron/
│   └── daily_marketing.php # Scheduled marketing & reminder job
├── docs/
│   └── USER_GUIDE.md       # Step-by-step operational guide
├── modules/                # Modular ERP pages (hr/attendance.php, pos/, bookings/, etc.)
├── includes/
│   ├── notifications.php   # WhatsApp, Email & Telegram dispatchers
│   └── SpreadsheetReader.php # Excel/CSV parser
├── sql/
│   └── master_schema.sql   # Single master database schema & seed data (66 tables)
├── staff/                  # Mobile-friendly Staff Portal
├── attendance_kiosk.php    # Mobile-friendly Staff Attendance Kiosk (ID / Mobile / Face)
├── feedback.php            # Public customer feedback page
├── index.php               # Root redirect → login.php
├── invoice.php             # Public shareable invoice view
├── login.php               # Main ERP login page
├── ticket.php              # Public support ticket form
├── ticket_view.php         # Customer ticket status page
└── .htaccess               # Security headers, camera policy & internal directory blocks
```

---

## 🚀 Quick Local Setup (XAMPP)

1. **Copy project** to `/Applications/XAMPP/xamppfiles/htdocs/saloon/` (macOS) or `C:\xampp\htdocs\saloon\` (Windows).
2. **Import Master Schema**:
   ```bash
   mysql -u root -e "CREATE DATABASE IF NOT EXISTS saloon CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root saloon < sql/master_schema.sql
   ```
3. **Database Connection** (`config/database.php`):
   - Automatically uses `localhost` / `saloon` / `root` locally, and supports `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` environment variables in production.
4. **Launch**:
   - **ERP Login:** `http://localhost/saloon/login.php`
   - **Attendance Kiosk:** `http://localhost/saloon/attendance_kiosk.php`
   - **Staff Portal:** `http://localhost/saloon/staff/login.php`

---

## 🔑 Default Local Credentials

All seeded local accounts use password **`Admin@123`** *(change before production)*:

| Portal | Username / Code | Role | Scope |
| :--- | :--- | :--- | :--- |
| **Main ERP** | `owner` | Super Admin (`owner`) | All Branches + Modules & Modes (PIN: `1234`) |
| **Main ERP** | `admin_main` | Branch Manager (`outlet_admin`) | KUKU Saloon - Main Studio |
| **Main ERP** | `admin_west` | Branch Manager (`outlet_admin`) | KUKU Saloon - West Lounge |
| **Staff / Kiosk** | `EMP001` – `EMP006` (or mobile) | Staff (`employee`) | Staff Portal & Mobile Attendance Kiosk (`attendance_kiosk.php`) |

---

## ⌨️ Productivity Shortcuts
- **`⌘K` / `Ctrl+K`**: Jump to sidebar module search from anywhere (`Enter` opens the top match, `Esc` clears).
- **Quick-Access Bar**: 1-click buttons under search for **POS & Bill** and **Kiosk**.
- **Full User Guide**: See **[docs/USER_GUIDE.md](docs/USER_GUIDE.md)** for step-by-step workflows.
