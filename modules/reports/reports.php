<?php
$pageTitle = 'Reporting Suite';
include dirname(__DIR__, 2) . '/admin/_header.php';
?>
<style>
    .report-card { border-radius: 12px; border: 1px solid var(--border); background: var(--surface); transition: transform 0.2s, box-shadow 0.2s; height: 100%; display: flex; flex-direction: column; overflow: hidden; }
    .report-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-lg); border-color: var(--primary); }
    .report-header { padding: 14px 18px; font-weight: 700; display: flex; align-items: center; gap: 10px; font-size: 14px; }
    .report-list { list-style: none; padding: 0; margin: 0; flex: 1; }
    .report-link { display: flex; align-items: center; gap: 10px; padding: 12px 18px; color: var(--text); text-decoration: none; font-size: 13px; border-bottom: 1px solid var(--border); transition: all 0.2s; }
    .report-link:last-child { border-bottom: none; }
    .report-link:hover { background: var(--primary-light); color: var(--primary); padding-left: 24px; }
    .report-link i { width: 16px; text-align: center; color: var(--muted); font-size: 14px; }
    .report-link:hover i { color: var(--primary); }
    
    .suite-stat { border-radius: 16px; padding: 25px; position: relative; overflow: hidden; border: 1px solid var(--border); background: var(--surface); }
    .suite-stat .icon { position: absolute; right: -5px; bottom: -5px; font-size: 4.5rem; opacity: 0.1; transform: rotate(-15deg); color: var(--primary); }
    .suite-stat .value { font-size: 28px; font-weight: 800; margin: 8px 0; color: var(--text); }
    .suite-stat .label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: var(--muted); font-weight: 700; }

    .header-sales { background: rgba(111, 66, 193, 0.1); color: var(--primary); }
    .header-cust  { background: rgba(232, 62, 140, 0.1); color: var(--accent); }
    .header-gst   { background: var(--surface2); color: var(--text); }
</style>

<div id="suite-view">
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:20px;margin-bottom:30px">
        <div class="suite-stat">
            <div class="label">Today's Revenue</div>
            <div class="value" id="s-rev">₹0</div>
            <i class="fas fa-coins icon"></i>
        </div>
        <div class="suite-stat">
            <div class="label">Today's Invoices</div>
            <div class="value" id="s-bills">0</div>
            <i class="fas fa-file-invoice icon"></i>
        </div>
        <div class="suite-stat">
            <div class="label">Stock Value (Cost)</div>
            <div class="value" id="s-stock">₹0</div>
            <i class="fas fa-warehouse icon"></i>
        </div>
        <div class="suite-stat">
            <div class="label">Reorder Alerts</div>
            <div class="value" id="s-alerts" style="color:var(--red)">0</div>
            <i class="fas fa-exclamation-triangle icon"></i>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:24px">
        <!-- Sales -->
        <div class="report-card">
            <div class="report-header header-sales"><i class="fas fa-chart-line"></i> Sales Analytics</div>
            <ul class="report-list">
                <a href="javascript:void(0)" onclick="openReport('daily')" class="report-link"><i class="fas fa-calendar-day"></i> Daily Bill Summary</a>
                <a href="javascript:void(0)" onclick="openReport('payment_mode')" class="report-link"><i class="fas fa-credit-card"></i> Payment Mode Report</a>
                <a href="javascript:void(0)" onclick="openReport('monthly_summary')" class="report-link"><i class="fas fa-calendar-alt"></i> Monthly Revenue Trend</a>
                <a href="javascript:void(0)" onclick="openReport('hourly')" class="report-link"><i class="fas fa-clock"></i> Hourly Sales Performance</a>
                <a href="javascript:void(0)" onclick="openReport('wallet_balance')" class="report-link"><i class="fas fa-wallet"></i> Package Wallet Balance Report</a>
            </ul>
        </div>

        <!-- Customer -->
        <div class="report-card">
            <div class="report-header header-cust"><i class="fas fa-user-friends"></i> Customer & Marketing</div>
            <ul class="report-list">
                <a href="javascript:void(0)" onclick="openReport('birthdays')" class="report-link"><i class="fas fa-birthday-cake"></i> Birthday & Anniversary List</a>
                <a href="javascript:void(0)" onclick="openReport('reminders')" class="report-link"><i class="fas fa-bell"></i> Service Reminders (Due)</a>
                <a href="javascript:void(0)" onclick="location.href='customers.php'" class="report-link"><i class="fas fa-list-ul"></i> Customer Master List</a>
            </ul>
        </div>

        <!-- Operations -->
        <div class="report-card">
            <div class="report-header header-gst" style="background:rgba(20, 184, 166, 0.1); color:var(--teal)"><i class="fas fa-concierge-bell"></i> Operational Audit</div>
            <ul class="report-list">
                <a href="javascript:void(0)" onclick="openReport('bookings')" class="report-link"><i class="fas fa-book"></i> Detailed Booking Audit</a>
                <a href="javascript:void(0)" onclick="openReport('late_checkins')" class="report-link"><i class="fas fa-clock"></i> Late Check-in & Response Audit</a>
                <?php if ($activeGstScheme !== 'composition'): ?>
                <a href="javascript:void(0)" onclick="openReport('hsn_report')" class="report-link"><i class="fas fa-barcode"></i> HSN-wise Sales Detailed</a>
                <a href="javascript:void(0)" onclick="openReport('gst')" class="report-link"><i class="fas fa-file-invoice-dollar"></i> GSTR-1 Tax Summary</a>
                <a href="javascript:void(0)" onclick="openReport('tax_register')" class="report-link"><i class="fas fa-table-list"></i> Tax Register (Day-wise)</a>
                <?php else: ?>
                <a href="javascript:void(0)" onclick="location.href='composition_gst_report.php'" class="report-link"><i class="fas fa-receipt"></i> Composition GST Report</a>
                <?php endif; ?>
                <a href="javascript:void(0)" onclick="location.href='stock_dashboard.php'" class="report-link"><i class="fas fa-boxes"></i> Inventory Analytics</a>
            </ul>
        </div>

        <!-- System -->
        <div class="report-card">
            <div class="report-header" style="background:rgba(71, 85, 105, 0.1); color:#475569"><i class="fas fa-shield-halved"></i> Administrative Audit</div>
            <ul class="report-list">
                <a href="javascript:void(0)" onclick="openReport('system_audit')" class="report-link"><i class="fas fa-list-check"></i> System Activity Logs</a>
            </ul>
        </div>
    </div>
</div>

<div id="report-view" style="display:none">
    <div style="margin-bottom:20px;display:flex;align-items:center;gap:15px" class="no-print">
        <button class="btn btn-outline" onclick="backToSuite()"><i class="fas fa-arrow-left"></i> Back</button>
        <h2 id="report-title" style="margin:0;font-size:22px; font-family:'Playfair Display',serif; color:var(--primary)">Report Detail</h2>
        <div style="flex:1"></div>
        <div style="display:flex;gap:8px;align-items:center">
          <input class="form-control" type="date" id="r-from" style="width:140px;padding:6px 10px">
          <input class="form-control" type="date" id="r-to"   style="width:140px;padding:6px 10px">
          <button class="btn btn-primary" onclick="loadReport()"><i class="fas fa-sync"></i></button>
          <div style="display:flex; border:1px solid var(--border); border-radius:8px; overflow:hidden">
            <button class="btn btn-outline" onclick="exportExcel(false)" style="border:none; border-right:1px solid var(--border); border-radius:0; padding:6px 12px">Excel (Masked)</button>
            <button class="btn btn-outline" onclick="exportExcel(true)" style="border:none; border-radius:0; padding:6px 12px"><i class="fas fa-lock"></i> Full 🔒</button>
          </div>
          <button class="btn btn-outline" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
        </div>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table id="report-table">
                <thead><tr id="r-thead"></tr></thead>
                <tbody id="r-tbody"></tbody>
            </table>
        </div>
    </div>
</div>

<script>
let currentType = '';
let isPinVerified = false;
let verifiedPin = '';
let walletView = 'summary';
const today = new Date().toISOString().split('T')[0];
document.getElementById('r-from').value = today;
document.getElementById('r-to').value   = today;

async function initSuite() {
    const d = await apiCall('/api/reports/index.php?type=suite_stats');
    if (d.success) {
        document.getElementById('s-rev').textContent = money(d.today_sales);
        document.getElementById('s-bills').textContent = d.today_bills;
        document.getElementById('s-stock').textContent = money(d.stock_value);
        document.getElementById('s-alerts').textContent = d.reorder_alerts;
    }
}

function openReport(type) {
    currentType = type;
    walletView = 'summary';
    document.getElementById('suite-view').style.display = 'none';
    document.getElementById('report-view').style.display = 'block';
    loadReport();
}

function backToSuite() {
    document.getElementById('suite-view').style.display = 'block';
    document.getElementById('report-view').style.display = 'none';
    initSuite();
}

async function loadReport() {
  const from = document.getElementById('r-from').value;
  const to   = document.getElementById('r-to').value;
  let url = '';
  
  if (currentType === 'wallet_balance') {
      url = `/api/reports/wallet_balance.php?from=${from}&to=${to}&pin=${verifiedPin}&view=${walletView}`;
  } else {
      url = `/api/reports/index.php?type=${currentType}&from=${from}&to=${to}&pin=${verifiedPin}`;
  }

  const d = await apiCall(url);
  if (!d.success) return toast(d.error || 'Failed to load data', 'error');

  if (currentType === 'daily') renderDaily(d);
  else if (currentType === 'payment_mode') renderPaymentMode(d);
  else if (currentType === 'gst') renderGST(d);
  else if (currentType === 'reminders') renderReminders(d);
  else if (currentType === 'birthdays') renderBirthdays(d);
  else if (currentType === 'hourly') renderHourly(d);
  else if (currentType === 'bookings') renderBookings(d);
  else if (currentType === 'late_checkins') renderLateCheckins(d);
  else if (currentType === 'wallet_balance') renderWalletBalance(d);
  else if (currentType === 'system_audit') renderSystemAudit(d);
  else if (currentType === 'monthly_summary') renderMonthly(d);
  else if (currentType === 'hsn_report') renderHSN(d);
  else if (currentType === 'tax_register') renderTaxRegister(d);
}

function renderTaxRegister(d) {
    const rows = d.rows || [];
    const rates = d.rates || [];
    document.getElementById('report-title').textContent = 'Tax Register (Day-wise)';

    let thead = '<th>Date</th><th>Total Sales</th>';
    rates.forEach(rate => {
        thead += rate == 0 ? `<th>GST 0%</th>` : `<th>Taxable ${rate}%</th><th>Tax Amount ${rate}%</th>`;
    });
    thead += '<th>Basic Cost</th>';
    document.getElementById('r-thead').innerHTML = thead;

    const colCount = 2 + rates.reduce((n, r) => n + (r == 0 ? 1 : 2), 0) + 1;

    if (!rows.length) {
        document.getElementById('r-tbody').innerHTML = `<tr><td colspan="${colCount}" style="text-align:center; padding:30px">No bills found for this period</td></tr>`;
        return;
    }

    const totals = { total_sales: 0, basic_cost: 0, slabs: {} };
    rates.forEach(r => totals.slabs[r] = { taxable: 0, tax_amt: 0 });

    let html = rows.map(r => {
        totals.total_sales += r.total_sales;
        totals.basic_cost += r.basic_cost;
        let cells = `<td>${new Date(r.bill_date).toLocaleDateString('en-GB', {day:'2-digit', month:'short', year:'numeric'})}</td>`;
        cells += `<td style="font-weight:700">${money(r.total_sales)}</td>`;
        rates.forEach(rate => {
            const s = r.slabs[rate] || { taxable: 0, tax_amt: 0 };
            totals.slabs[rate].taxable += s.taxable;
            totals.slabs[rate].tax_amt += s.tax_amt;
            cells += rate == 0
                ? `<td>${money(s.taxable)}</td>`
                : `<td>${money(s.taxable)}</td><td>${money(s.tax_amt)}</td>`;
        });
        cells += `<td style="color:var(--primary); font-weight:700">${money(r.basic_cost)}</td>`;
        return `<tr>${cells}</tr>`;
    }).join('');

    let totalCells = `<td>GRAND TOTAL (${rows.length} Days)</td><td style="font-size:15px">${money(totals.total_sales)}</td>`;
    rates.forEach(rate => {
        const s = totals.slabs[rate];
        totalCells += rate == 0
            ? `<td>${money(s.taxable)}</td>`
            : `<td>${money(s.taxable)}</td><td>${money(s.tax_amt)}</td>`;
    });
    totalCells += `<td style="font-size:16px">${money(totals.basic_cost)}</td>`;
    html += `<tr style="background:var(--primary); color:#fff; font-weight:800">${totalCells}</tr>`;

    document.getElementById('r-tbody').innerHTML = html;
}

function renderSystemAudit(d) {
    const rows = d.data || [];
    document.getElementById('report-title').textContent = 'System Activity Logs';
    document.getElementById('r-thead').innerHTML = '<th>Date & Time</th><th>Performed By</th><th>Action</th><th>Notes / Details</th>';
    document.getElementById('r-tbody').innerHTML = rows.map(r => `
        <tr>
            <td>${new Date(r.CREATED_AT).toLocaleString()}</td>
            <td><strong>${r.user_name || 'System'}</strong></td>
            <td><span class="badge bg-purple">${r.ACTION.toUpperCase().replace(/_/g, ' ')}</span></td>
            <td style="color:var(--muted)">${r.notes || '—'}</td>
        </tr>`).join('') || '<tr><td colspan="4" style="text-align:center; padding:30px">No activity recorded for this period</td></tr>';
}

function renderLateCheckins(d) {
    const rows = d.data || [];
    document.getElementById('report-title').textContent = 'Late Check-in & Response Audit';
    document.getElementById('r-thead').innerHTML = '<th>Booking ID</th><th>Customer</th><th>Scheduled</th><th>Actual Check-in</th><th>Delay</th><th>Receptionist Action</th>';
    document.getElementById('r-tbody').innerHTML = rows.map(r => {
        const delayClass = r.delay_mins > 15 ? 'color:var(--red); font-weight:800' : 'color:var(--gold); font-weight:700';
        const actionLabel = (r.LATE_ACTION || 'none').replace(/_/g, ' ').toUpperCase();
        return `
            <tr>
                <td><strong>${r.BOOKING_REF}</strong></td>
                <td>${r.FULL_NAME}</td>
                <td>${r.START_TIME.slice(0,5)}</td>
                <td>${new Date(r.CHECK_IN_TIME).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'})}</td>
                <td><span style="${delayClass}">${r.delay_mins} mins late</span></td>
                <td><span class="badge ${r.LATE_ACTION === 'none' ? 'badge-secondary' : 'badge-primary'}">${actionLabel}</span></td>
            </tr>`;
    }).join('') || '<tr><td colspan="6" style="text-align:center; padding:30px">No late check-ins found for this period</td></tr>';
}

function renderWalletBalance(d) {
    const rows = d.data || [];

    // Add Security Toggle + Summary/Details tabs
    const secureBtn = !isPinVerified
        ? `<button class="btn btn-primary btn-sm" onclick="askPin()"><i class="fas fa-lock"></i> Show Full Numbers</button>`
        : `<button class="btn btn-outline btn-sm" onclick="isPinVerified=false; verifiedPin=''; loadReport()"><i class="fas fa-eye-slash"></i> Mask Numbers</button>`;

    document.getElementById('report-title').innerHTML = `Package Wallet Balance Report
        <span style="margin-left:20px; display:inline-flex; border:1px solid var(--border); border-radius:8px; overflow:hidden; vertical-align:middle">
            <button class="btn btn-sm" style="border:none; border-radius:0; padding:6px 14px; ${walletView === 'summary' ? 'background:var(--primary); color:#fff' : 'background:transparent'}" onclick="walletView='summary'; loadReport()">Summary</button>
            <button class="btn btn-sm" style="border:none; border-radius:0; padding:6px 14px; ${walletView === 'details' ? 'background:var(--primary); color:#fff' : 'background:transparent'}" onclick="walletView='details'; loadReport()">Details</button>
        </span>
        <span style="margin-left:12px">${secureBtn}</span>`;

    if (walletView === 'details') {
        document.getElementById('r-thead').innerHTML = '<th>Date</th><th>Customer</th><th>Phone Number</th><th>Package</th><th>Invoice #</th><th>Amount Used</th><th>Balance Now</th>';
        document.getElementById('r-tbody').innerHTML = rows.map(r => `
            <tr style="${r.IS_CANCELLED == 1 ? 'opacity:0.5' : ''}">
                <td>${new Date(r.txn_date).toLocaleString('en-IN', {day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit'})}</td>
                <td><strong>${r.FULL_NAME}</strong></td>
                <td><code style="font-family:monospace; font-size:14px; letter-spacing:1px">${r.MOBILE}</code></td>
                <td>${r.package_name}</td>
                <td style="color:var(--primary); font-weight:700">${r.INVOICE_NUMBER || '—'}${r.IS_CANCELLED == 1 ? ' <span class="badge bg-red" style="font-size:9px">CANCELLED</span>' : ''}</td>
                <td style="font-weight:700; color:var(--red)">-${money(r.used_amount)}</td>
                <td style="color:var(--muted)">${money(r.balance_now)}</td>
            </tr>`).join('') || '<tr><td colspan="7" style="text-align:center; padding:30px">No wallet usage found for this period</td></tr>';

        if (rows.length) {
            document.getElementById('r-tbody').innerHTML += `
                <tr style="background:var(--surface2); font-weight:800">
                    <td colspan="5" style="text-align:right">TOTAL USED (${d.total_count} Transactions)</td>
                    <td style="color:var(--red); font-size:16px">-${money(d.total_used)}</td>
                    <td></td>
                </tr>`;
        }
        return;
    }

    document.getElementById('r-thead').innerHTML = '<th>Code</th><th>Customer Name</th><th>Phone Number</th><th>Package</th><th>Buy Date</th><th>Total Package</th><th>Payment</th><th>Balance Wallet</th><th>Last Activity</th>';
    document.getElementById('r-tbody').innerHTML = rows.map(r => `
        <tr>
            <td style="color:var(--muted)">${r.CUST_CODE}</td>
            <td><strong>${r.FULL_NAME}</strong></td>
            <td><code style="font-family:monospace; font-size:14px; letter-spacing:1px">${r.MOBILE}</code></td>
            <td>${r.package_name}</td>
            <td>${new Date(r.buy_date).toLocaleDateString('en-IN', {day:'2-digit', month:'short', year:'numeric'})}</td>
            <td>${money(r.total_package)}</td>
            <td>${money(r.payment)}</td>
            <td style="font-weight:700; color:var(--primary)">${money(r.balance)}</td>
            <td>${r.last_txn ? new Date(r.last_txn).toLocaleDateString() : '—'}</td>
        </tr>`).join('') || '<tr><td colspan="9" style="text-align:center; padding:30px">No active wallets found</td></tr>';

    // Summary Row
    if (rows.length) {
        document.getElementById('r-tbody').innerHTML += `
            <tr style="background:var(--surface2); font-weight:800">
                <td colspan="7" style="text-align:right">TOTAL (${d.total_count} Customers)</td>
                <td style="color:var(--primary); font-size:16px">${money(d.total_balance)}</td>
                <td></td>
            </tr>`;
    }
}

async function askPin() {
    const pin = prompt("Enter 4-Digit Owner Security PIN:");
    if (!pin) return;
    
    const d = await apiCall('/api/settings/verify_pin.php', 'POST', { pin });
    if (d.success) {
        isPinVerified = true;
        verifiedPin = pin;
        toast('Security Verified. Showing full data.', 'success');
        loadReport();
    } else {
        toast(d.error || 'Invalid PIN', 'error');
    }
}

function renderHSN(d) {
    const rows = d.data || [];
    document.getElementById('report-title').textContent = 'HSN-wise Sales Detailed';
    document.getElementById('r-thead').innerHTML = '<th>HSN Code</th><th>Item Name</th><th style="text-align:center">Qty</th><th style="text-align:right">Taxable Amt</th><th style="text-align:right">CGST</th><th style="text-align:right">SGST</th><th style="text-align:right">Total Value</th><th>GST %</th>';
    document.getElementById('r-tbody').innerHTML = rows.map(r => `
        <tr>
            <td><code style="background:var(--surface2); padding:2px 6px; border-radius:4px">${r.HSN_CODE || '—'}</code></td>
            <td><strong>${r.SERVICE_NAME}</strong></td>
            <td style="text-align:center">${r.total_qty}</td>
            <td style="text-align:right; font-weight:700">${money(r.total_taxable)}</td>
            <td style="text-align:right">${money(r.total_cgst)}</td>
            <td style="text-align:right">${money(r.total_sgst)}</td>
            <td style="text-align:right; font-weight:800; color:var(--primary)">${money(r.total_final)}</td>
            <td>${r.GST_RATE}%</td>
        </tr>`).join('') || '<tr><td colspan="8" style="text-align:center; padding:30px">No HSN data found for this period</td></tr>';
}

function renderDaily(d) {
  const txns = d.transactions || [];
  document.getElementById('report-title').textContent = 'Daily Bill Summary';
  document.getElementById('r-thead').innerHTML = '<th>Invoice #</th><th>Bill Date</th><th>Time</th><th>Customer</th><th>Amount</th><th>Mode</th><th>Outlet</th>';

  if (!txns.length) {
    document.getElementById('r-tbody').innerHTML = '<tr><td colspan="7" style="text-align:center; padding:30px">No bills found for this period</td></tr>';
    return;
  }

  // Rows arrive pre-sorted by outlet, so consecutive rows can be grouped
  // into per-branch sections with their own subtotal, plus a grand total.
  let html = '';
  let grandTotal = 0, grandCount = 0;
  let branchTotal = 0, branchCount = 0;
  let currentOutlet = null;

  const flushBranch = (name) => {
    if (currentOutlet === null) return;
    html += `
      <tr style="background:var(--surface2); font-weight:800">
          <td colspan="4" style="text-align:right">${name} TOTAL (${branchCount} Bills)</td>
          <td style="color:var(--primary)">₹${branchTotal.toFixed(2)}</td>
          <td colspan="2"></td>
      </tr>`;
  };

  txns.forEach(t => {
    if (t.OUTLET_NAME !== currentOutlet) {
      flushBranch(currentOutlet);
      currentOutlet = t.OUTLET_NAME;
      branchTotal = 0;
      branchCount = 0;
      html += `<tr><td colspan="7" style="background:var(--primary-light); color:var(--primary); font-weight:800; padding:8px 12px"><i class="fas fa-map-marker-alt"></i> ${t.OUTLET_NAME}</td></tr>`;
    }

    const cancelled = Number(t.IS_CANCELLED) === 1;
    const amount = parseFloat(t.GRAND_TOTAL);
    if (!cancelled) {
      branchTotal += amount;
      branchCount++;
      grandTotal += amount;
      grandCount++;
    }

    html += `
      <tr style="${cancelled ? 'opacity:0.5' : ''}">
          <td style="font-weight:700">${t.INVOICE_NUMBER}${cancelled ? ' <span class="badge bg-red" style="font-size:9px">CANCELLED</span>' : ''}</td>
          <td>${new Date(t.CREATED_AT).toLocaleDateString('en-GB')}</td>
          <td>${new Date(t.CREATED_AT).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</td>
          <td>${t.FULL_NAME}<br><small>${t.MOBILE}</small></td>
          <td style="font-weight:700">₹${amount.toFixed(2)}</td>
          <td>${statusBadge(t.PAYMENT_MODE)}</td>
          <td>${t.OUTLET_NAME}</td>
      </tr>`;
  });
  flushBranch(currentOutlet);

  html += `
    <tr style="background:var(--primary); color:#fff; font-weight:800">
        <td colspan="4" style="text-align:right">GRAND TOTAL (${grandCount} Bills)</td>
        <td style="font-size:16px">₹${grandTotal.toFixed(2)}</td>
        <td colspan="2"></td>
    </tr>`;

  document.getElementById('r-tbody').innerHTML = html;
}

function renderPaymentMode(d) {
    const rows = d.data || [];
    document.getElementById('report-title').textContent = 'Payment Mode Report';
    document.getElementById('r-thead').innerHTML = '<th>Branch</th><th>Payment Mode</th><th>Bills</th><th>Amount</th>';

    if (!rows.length) {
        document.getElementById('r-tbody').innerHTML = '<tr><td colspan="4" style="text-align:center; padding:30px">No bills found for this period</td></tr>';
        return;
    }

    let html = '';
    let grandTotal = 0, grandBills = 0;
    const modeTotals = {}; // across all branches, for the summary at the end
    let branchTotal = 0, branchBills = 0;
    let currentOutlet = null;

    const flushBranch = (name) => {
        if (currentOutlet === null) return;
        html += `
          <tr style="background:var(--surface2); font-weight:800">
              <td colspan="2" style="text-align:right">${name} TOTAL</td>
              <td>${branchBills}</td>
              <td style="color:var(--primary)">₹${branchTotal.toFixed(2)}</td>
          </tr>`;
    };

    rows.forEach(r => {
        if (r.OUTLET_NAME !== currentOutlet) {
            flushBranch(currentOutlet);
            currentOutlet = r.OUTLET_NAME;
            branchTotal = 0;
            branchBills = 0;
            html += `<tr><td colspan="4" style="background:var(--primary-light); color:var(--primary); font-weight:800; padding:8px 12px"><i class="fas fa-map-marker-alt"></i> ${r.OUTLET_NAME}</td></tr>`;
        }

        const amount = parseFloat(r.amount);
        const bills = parseInt(r.bill_count);
        branchTotal += amount; branchBills += bills;
        grandTotal += amount; grandBills += bills;
        modeTotals[r.PAYMENT_MODE] = (modeTotals[r.PAYMENT_MODE] || 0) + amount;

        html += `
          <tr>
              <td></td>
              <td>${statusBadge(r.PAYMENT_MODE)}</td>
              <td>${bills}</td>
              <td style="font-weight:700">₹${amount.toFixed(2)}</td>
          </tr>`;
    });
    flushBranch(currentOutlet);

    // Cross-branch summary by mode, then the overall grand total
    html += `<tr><td colspan="4" style="background:var(--surface2); font-weight:800; padding:8px 12px">Across All Branches</td></tr>`;
    Object.keys(modeTotals).sort((a, b) => modeTotals[b] - modeTotals[a]).forEach(mode => {
        html += `
          <tr>
              <td></td>
              <td>${statusBadge(mode)}</td>
              <td></td>
              <td style="font-weight:700">₹${modeTotals[mode].toFixed(2)}</td>
          </tr>`;
    });
    html += `
      <tr style="background:var(--primary); color:#fff; font-weight:800">
          <td colspan="2" style="text-align:right">GRAND TOTAL</td>
          <td>${grandBills}</td>
          <td style="font-size:16px">₹${grandTotal.toFixed(2)}</td>
      </tr>`;

    document.getElementById('r-tbody').innerHTML = html;
}

function renderGST(d) {
    const rows = d.rows || [];
    document.getElementById('report-title').textContent = 'GST HSN Summary';
    document.getElementById('r-thead').innerHTML = '<th>Outlet</th><th>GST %</th><th>Taxable Amt</th><th>CGST</th><th>SGST</th><th>Total GST</th>';
    document.getElementById('r-tbody').innerHTML = rows.map(r => `
        <tr>
            <td>${r.OUTLET_NAME}</td>
            <td>${r.GST_RATE}%</td>
            <td>${money(r.taxable)}</td>
            <td>${money(r.cgst)}</td>
            <td>${money(r.sgst)}</td>
            <td style="font-weight:700;color:var(--primary)">${money(r.total_gst)}</td>
        </tr>`).join('');
}

function renderReminders(d) {
    const rows = d.data || [];
    document.getElementById('report-title').textContent = 'Service Reminders Due';
    document.getElementById('r-thead').innerHTML = '<th>Customer</th><th>Mobile</th><th>Last Service</th><th>Follow-up Date</th><th>Action</th>';
    document.getElementById('r-tbody').innerHTML = rows.length ? rows.map(r => `
        <tr>
            <td><strong>${r.FULL_NAME}</strong></td>
            <td>${r.MOBILE}</td>
            <td>${r.SERVICE_NAME}<br><small>Taken on ${new Date(r.last_visit).toLocaleDateString()}</small></td>
            <td><span class="badge bg-amber">Due on ${new Date(r.reminder_date).toLocaleDateString()}</span></td>
            <td><button class="btn btn-teal btn-sm" onclick="sendNotif('whatsapp', {mobile:'${r.MOBILE}'})"><i class="fab fa-whatsapp"></i> Send</button></td>
        </tr>`).join('') : '<tr><td colspan="5" style="text-align:center; padding:30px">No reminders due for this period</td></tr>';
}

function renderBirthdays(d) {
    const rows = d.data || [];
    document.getElementById('report-title').textContent = 'Birthday & Anniversary List';
    document.getElementById('r-thead').innerHTML = '<th>Customer</th><th>Mobile</th><th>Birth Date</th><th>Total Visits</th><th>Action</th>';
    document.getElementById('r-tbody').innerHTML = rows.length ? rows.map(r => `
        <tr>
            <td><strong>${r.FULL_NAME}</strong></td>
            <td>${r.MOBILE}</td>
            <td>${new Date(r.DATE_OF_BIRTH).toLocaleDateString([], {day:'2-digit', month:'long'})}</td>
            <td style="text-align:center">${r.TOTAL_VISITS}</td>
            <td><button class="btn btn-teal btn-sm" onclick="sendNotif('whatsapp', {mobile:'${r.MOBILE}'})"><i class="fab fa-whatsapp"></i> Wish</button></td>
        </tr>`).join('') : '<tr><td colspan="5" style="text-align:center; padding:30px">No birthdays in this range</td></tr>';
}

function renderHourly(d) {
    const raw = d.data || [];
    document.getElementById('report-title').textContent = 'Hourly Sales Performance Matrix';
    
    // Pivot data
    const matrix = {};
    const hours = new Set();
    raw.forEach(r => {
        if(!matrix[r.d]) matrix[r.d] = {};
        matrix[r.d][r.hr] = { bills: r.bills, amount: r.amount };
        hours.add(parseInt(r.hr));
    });
    
    const sortedHours = Array.from(hours).sort((a,b) => a - b);
    const dates = Object.keys(matrix).sort((a,b) => b.localeCompare(a));
    
    // Build Header
    let head = '<th>Date</th>';
    sortedHours.forEach(h => {
        const displayH = h > 12 ? (h-12) + ' PM' : (h === 12 ? '12 PM' : h + ' AM');
        head += `<th style="text-align:center">${displayH}</th>`;
    });
    head += '<th style="text-align:right">Day Total</th>';
    document.getElementById('r-thead').innerHTML = head;
    
    // Build Body
    document.getElementById('r-tbody').innerHTML = dates.map(dt => {
        const dObj = new Date(dt);
        let rowHtml = `<td><div style="font-weight:700">${dObj.toLocaleDateString([], {day:'2-digit', month:'short'})}</div><div style="font-size:10px; color:var(--muted)">${dObj.toLocaleDateString([], {weekday:'short'})}</div></td>`;
        let dayTotal = 0;
        sortedHours.forEach(h => {
            const cell = matrix[dt][h];
            if(cell) {
                dayTotal += parseFloat(cell.amount);
                rowHtml += `<td style="text-align:center">
                    <div style="font-weight:700; font-size:12px">${money(cell.amount)}</div>
                    <div style="font-size:9px; color:var(--muted)">${cell.bills} bills</div>
                </td>`;
            } else {
                rowHtml += `<td style="text-align:center; color:var(--border); opacity:0.3">—</td>`;
            }
        });
        rowHtml += `<td style="text-align:right; font-weight:800; color:var(--primary); font-size:14px">${money(dayTotal)}</td>`;
        return `<tr>${rowHtml}</tr>`;
    }).join('') || '<tr><td colspan="100%" style="text-align:center; padding:30px">No sales data in this range</td></tr>';
}

function renderBookings(d) {
    const rows = d.data || [];
    document.getElementById('report-title').textContent = 'Detailed Booking Audit';
    document.getElementById('r-thead').innerHTML = '<th>Date</th><th>Time</th><th>Customer</th><th>Service</th><th>Staff</th><th>Status</th>';
    document.getElementById('r-tbody').innerHTML = rows.length ? rows.map(r => `
        <tr>
            <td>${new Date(r.BOOKING_DATE).toLocaleDateString()}</td>
            <td>${r.START_TIME.slice(0,5)}</td>
            <td>${r.FULL_NAME}</td>
            <td>${r.SERVICE_NAME}</td>
            <td>${r.therapist || '—'}</td>
            <td>${statusBadge(r.STATUS)}</td>
        </tr>`).join('') : '<tr><td colspan="6" style="text-align:center; padding:30px">No bookings found for this period</td></tr>';
}

function renderMonthly(d) {
    const rows = d.data || [];
    document.getElementById('report-title').textContent = 'Monthly Revenue Trend';
    document.getElementById('r-thead').innerHTML = '<th>Month</th><th>Bill Count</th><th>Revenue</th><th>Discounts</th>';
    document.getElementById('r-tbody').innerHTML = rows.map(r => `
        <tr>
            <td style="font-weight:700">${r.month}</td>
            <td style="text-align:center">${r.bills}</td>
            <td style="font-weight:700; color:var(--primary)">${money(r.revenue)}</td>
            <td style="color:var(--red)">${money(r.discounts)}</td>
        </tr>`).join('');
}

async function fetchLogoDataUri() {
    if (!window.APP_LOGO) return '';
    try {
        const res = await fetch(window.APP_LOGO);
        if (!res.ok) return '';
        const blob = await res.blob();
        return await new Promise(resolve => {
            const reader = new FileReader();
            reader.onloadend = () => resolve(reader.result);
            reader.onerror = () => resolve('');
            reader.readAsDataURL(blob);
        });
    } catch (e) { return ''; }
}

async function exportExcel(full = false) {
    if (full && !isPinVerified) {
        const pin = await confirmPin("Export Full Data");
        if (!pin) return;
        const d = await apiCall('/api/settings/verify_pin.php', 'POST', { pin });
        if (d.success) {
            isPinVerified = true;
            verifiedPin = pin;
            await loadReport(); // Reload to get full numbers
        } else {
            return toast(d.error || 'Invalid PIN', 'error');
        }
    }

    let table = document.getElementById('report-table');
    let rows = Array.from(table.rows);
    const esc = s => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    let body = rows.map(row => '<tr>' + Array.from(row.cells).map(cell => {
        const isHeader = cell.tagName === 'TH';
        const tag = isHeader ? 'th' : 'td';
        const style = isHeader
            ? "background:#8b5cf6;color:#ffffff;font-weight:bold;padding:6px 8px;border:1px solid #ffffff;text-align:left"
            : "padding:5px 8px;border:1px solid #dddddd";
        return `<${tag} style="${style}">${esc(cell.innerText)}</${tag}>`;
    }).join('') + '</tr>').join('');

    const logo = await fetchLogoDataUri();
    const from = document.getElementById('r-from') ? document.getElementById('r-from').value : '';
    const to = document.getElementById('r-to') ? document.getElementById('r-to').value : '';
    const reportTitle = (currentType || 'report').replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
    const brand = `<table style="border-collapse:collapse">
        <tr>${logo ? `<td rowspan="4" style="width:90px;border:none;padding:4px 8px"><img src="${logo}" style="max-width:80px;max-height:80px"></td>` : ''}<td style="border:none;padding:4px 8px;font-size:20px;font-weight:bold;color:#8b5cf6">${esc(window.APP_NAME || (document.querySelector('.sb-logo-name')||{}).textContent || '')}</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:14px;font-weight:bold;color:#333333">${esc(reportTitle)} Report</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:11px;color:#666666">${from && to ? `Period: ${esc(from)} to ${esc(to)}` : ''}</td></tr>
        <tr><td style="border:none;padding:4px 8px;font-size:11px;color:#666666">Generated: ${esc(new Date().toLocaleString())}</td></tr>
        </table><br>`;

    let html = `<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="UTF-8"></head><body>${brand}<table style="border-collapse:collapse">${body}</table></body></html>`;
    let blob = new Blob(['﻿' + html], { type: 'application/vnd.ms-excel;charset=utf-8;' });
    let link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.setAttribute("download", `${window.APP_NAME}_${currentType}_${new Date().toISOString().split('T')[0]}.xls`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    toast('Excel export downloaded', 'success');
}

function sendNotif(type, data) {
    if (type === 'whatsapp') {
        const msg = encodeURIComponent(`Hello from ${window.APP_NAME}! We wish you a very happy birthday! 🎂`);
        window.open(`https://wa.me/91${data.mobile}?text=${msg}`);
    }
}

initSuite();
</script>
<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
