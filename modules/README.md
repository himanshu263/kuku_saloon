# KUKU Saloon ERP — Modular Folder Structure

Every feature module lives inside its own folder under `modules/` and is routed through the unified auth-guarded entry points in `admin/*.php`:

| Folder | Modules |
| :--- | :--- |
| `modules/dashboard/` | `index.php` |
| `modules/pos/` | `billing.php`, `print_a5.php`, `print_thermal.php` |
| `modules/bookings/` | `bookings.php`, `booking_only.php` |
| `modules/customers/` | `customers.php`, `packages.php`, `packages_sale.php`, `vouchers.php` |
| `modules/services/` | `services.php`, `salon_stations.php`, `rooms.php` |
| `modules/inventory/` | `stock.php`, `inventory_masters.php`, `purchases.php`, `suppliers.php` |
| `modules/hr/` | `employees.php`, `attendance.php`, `staff_roster.php`, `shifts.php`, `leave_requests.php` |
| `modules/finance/` | `expenses.php` |
| `modules/reports/` | `reports.php`, `advanced_reports.php`, `sales_reports.php`, `employee_reports.php`, `tax_breakup_report.php`, `hsn_report.php`, `composition_gst_report.php`, `rate_change_report.php`, `customer_ledger.php`, `stock_dashboard.php`, `package_reports.php`, `feedback_reports.php`, `marketing_dashboard.php` |
| `modules/care/` | `tickets.php` |
| `modules/settings/` | `module_manager.php`, `users.php`, `outlets.php`, `company_settings.php`, `import_data.php`, `settings.php`, `audit_log.php` |

> Direct browser access to `modules/` is blocked by `.htaccess` (`403 Forbidden`). Always open modules through `/saloon/admin/*.php`.
