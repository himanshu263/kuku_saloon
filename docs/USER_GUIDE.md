# KUKU Saloon ERP — User Guide

Welcome to **KUKU Saloon ERP**, a multi-outlet salon & spa management platform covering appointments, POS & GST billing, staff attendance, inventory, packages, and analytics.

---

## 1. Portals & Login

| Portal | URL | Who Uses It |
| :--- | :--- | :--- |
| **Admin / Owner ERP** | `http://localhost/saloon/login.php` | Owner & Branch Managers |
| **Standalone Attendance Kiosk** | `http://localhost/saloon/attendance_kiosk.php` | Front-desk tablet / all staff |
| **Staff Mobile Portal** | `http://localhost/saloon/staff/login.php` | Stylists, Therapists, Beauticians |
| **Public Customer Ticket** | `http://localhost/saloon/ticket.php` | Customers submitting support requests |
| **Public Feedback Form** | `http://localhost/saloon/feedback.php` | Customers rating completed services |

### Default Local Credentials (`saloon` DB)
All local accounts use password **`Admin@123`**:
- **Owner (All Outlets):** `owner` (Security PIN: `1234`)
- **Main Studio Manager:** `admin_main`
- **West Lounge Manager:** `admin_west`
- **Staff Codes:** `EMP001` – `EMP006`

---

## 2. Navigation & Shortcuts
- **Quick Search (`⌘K` / `Ctrl+K`)**: Focuses the left sidebar search box. Type any module name (e.g. `billing`, `gst`, `stock`) and press **`Enter`** to jump directly to it. Press **`Esc`** to clear.
- **Quick-Access Strip**: Located right under the search bar for 1-click access to **New Bill**, **Bookings**, **Salon POS**, and **Attendance Kiosk**.
- **Collapsible Sections**: Click any section header (`Management`, `Spa Operations`, `Salon Operations`, `Roster & HR`, `Analytics`, `Settings`) to collapse/expand it. Your preference is saved automatically.
- **Outlet Switcher**: Owners can switch between `KUKU Saloon - Main Studio` and `KUKU Saloon - West Lounge` from the top bar.
- **Dark / Light Mode**: Toggle from the bottom of the left sidebar.

---

## 3. Daily Operations Workflow

### A. Appointments & Floor Management
1. **Bookings (`admin/bookings.php`)**: Create walk-in, phone, WhatsApp, or online bookings, assign stylists/therapists, rooms, or chairs, and track status (`confirmed` → `checked_in` → `ongoing` → `completed`).
2. **Rooms & Chairs (`admin/rooms.php`, `admin/salon_stations.php`)**: Monitor live occupancy (`free`, `occupied`, `cleaning`, `maintenance`).

### B. Billing & POS
1. **Unified Billing & POS (`admin/billing.php`)** & **Salon POS (`admin/salon_pos.php`)**:
   - Search services or retail products, apply package wallets or vouchers, and split payments across **Cash, UPI, Card, or Package**.
   - Hold bills and resume them later without losing items.
   - Print **Thermal** (`admin/print_thermal.php`) or **A5** (`admin/print_a5.php`) GST invoices, or share public invoice links (`invoice.php`).
   - Sensitive edits (canceling invoices, editing items/paymodes, rate changes) require the **4-digit Owner Security PIN** (`1234`).

### C. Standalone Attendance Kiosk
1. Open **`http://localhost/saloon/attendance_kiosk.php`** on a reception tablet or desktop.
2. Select the branch (`Main Studio` or `West Lounge`).
3. Staff can clock **In** or **Out** using either:
   - **ID & Password** (`EMP001` + password), or
   - **Face Scan** (camera-based 128-D face recognition).
4. HR/Owners can review daily logs, late arrivals, and export CSVs in **Attendance (`admin/attendance.php`)**.

### D. Inventory, Purchases & Expenses
- **Inventory (`admin/stock.php`)**: Track retail and in-salon stock levels. Low-stock items trigger bell notifications in the top bar.
- **Purchases & Suppliers (`admin/purchases.php`, `admin/suppliers.php`)**: Record vendor POs and settle supplier balances.
- **Expenses (`admin/expenses.php`)**: Log daily studio expenses by category and payment mode.

### E. Reports & GST Compliance
- **Reports Suite (`admin/reports.php`)**, **Detailed Sales (`admin/sales_reports.php`)**, **Tax Breakup (`admin/tax_breakup_report.php`)**, **HSN Summary (`admin/hsn_report.php`)**, and **Composition GST (`admin/composition_gst_report.php`)**.
- **Employee Sales (`admin/employee_reports.php`)**, **Customer Ledger (`admin/customer_ledger.php`)**, **Audit Log (`admin/audit_log.php`)**.

---

## 4. Security Best Practices
- Change default `Admin@123` passwords and the Owner Security PIN (`1234`) before deploying to production.
- Keep `.htaccess` enabled on Apache so `config/`, `sql/`, `.git/`, and `.sql` files are blocked from direct browser access.
