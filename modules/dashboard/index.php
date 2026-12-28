<?php $pageTitle = 'Executive Overview'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div class="page-header">
    <div>
        <h1 class="page-title-text">Executive Overview</h1>
        <p class="page-subtitle">Welcome back, <?= htmlspecialchars($fullName) ?>. Here is your salon's performance at a glance.</p>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap">
        <button class="btn btn-outline btn-sm" onclick="loadDash()"><i class="fas fa-arrows-rotate"></i> Refresh</button>
        <button class="btn btn-outline btn-sm" onclick="location.href='bookings.php'"><i class="fas fa-calendar-plus"></i> Book Appointment</button>
        <button class="btn btn-primary btn-sm" onclick="location.href='billing.php'"><i class="fas fa-cash-register"></i> Open POS & Bill</button>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-icon si-primary"><i class="fas fa-coins"></i></div>
        <div>
            <div class="stat-label">Today's Revenue</div>
            <div class="stat-value" id="rev-val">₹0</div>
            <div style="font-size:11px; color:var(--muted); margin-top:2px" id="rev-change">Loading...</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon si-gold"><i class="fas fa-calendar-check"></i></div>
        <div>
            <div class="stat-label">Appointments</div>
            <div class="stat-value" id="bk-val">0</div>
            <div style="font-size:11px; color:var(--muted); margin-top:2px" id="bk-change">Loading...</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon si-primary" style="background:rgba(197, 160, 89, 0.2)"><i class="fas fa-wallet"></i></div>
        <div>
            <div class="stat-label">Est. Revenue</div>
            <div class="stat-value" id="est-rev-val">₹0</div>
            <div style="font-size:11px; color:var(--muted); margin-top:2px" id="est-rev-change">Today's potential</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon si-green"><i class="fas fa-user-check"></i></div>
        <div>
            <div class="stat-label">Staff On Duty</div>
            <div class="stat-value" id="att-val">0/0</div>
            <div style="font-size:11px; color:var(--muted); margin-top:2px" id="att-change">Active now</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon si-primary" style="background:rgba(20, 184, 166, 0.1); color:var(--teal)"><i class="fas fa-spa"></i></div>
        <div>
            <div class="stat-label">Service Rev.</div>
            <div class="stat-value" id="svc-rev-val">₹0</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon si-gold" style="background:rgba(245, 158, 11, 0.1); color:#f59e0b"><i class="fas fa-shopping-bag"></i></div>
        <div>
            <div class="stat-label">Product Rev.</div>
            <div class="stat-value" id="prod-rev-val">₹0</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon si-green" style="background:rgba(139, 92, 246, 0.1); color:#8b5cf6"><i class="fas fa-crown"></i></div>
        <div>
            <div class="stat-label">Package Sales</div>
            <div class="stat-value" id="pkg-sales-val">₹0</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon si-red"><i class="fas fa-boxes-stacked"></i></div>
        <div>
            <div class="stat-label">Stock Alerts</div>
            <div class="stat-value" id="st-val">0</div>
            <div style="font-size:11px; color:var(--muted); margin-top:2px" id="st-change">Low stock items</div>
        </div>
    </div>
</div>

<?php if ($activeGstScheme === 'composition'): ?>
<div class="stat-grid" style="margin-bottom:32px">
    <div class="stat-card">
        <div class="stat-icon si-primary"><i class="fas fa-receipt"></i></div>
        <div>
            <div class="stat-label">CGST Payable (Today)</div>
            <div class="stat-value" id="comp-cgst-val">₹0</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon si-primary"><i class="fas fa-receipt"></i></div>
        <div>
            <div class="stat-label">SGST Payable (Today)</div>
            <div class="stat-value" id="comp-sgst-val">₹0</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon si-gold"><i class="fas fa-file-invoice-dollar"></i></div>
        <div>
            <div class="stat-label">Total GST Payable (Today)</div>
            <div class="stat-value" id="comp-total-val">₹0</div>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
.dash-charts-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 22px; margin-bottom: 24px; }
@media (max-width: 1024px) { .dash-charts-grid { grid-template-columns: 1fr; } }
</style>

<div class="dash-charts-grid">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-chart-area" style="color:var(--primary)"></i> Revenue Trend</span>
        </div>
        <div class="card-body">
            <div style="height:310px"><canvas id="revChart"></canvas></div>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-chart-pie" style="color:var(--primary)"></i> Service Mix</span>
        </div>
        <div class="card-body">
            <div style="height:310px"><canvas id="mixChart"></canvas></div>
        </div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><span class="card-title">Upcoming Today</span></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Time</th><th>Customer</th><th>Service</th><th>Staff</th></tr></thead>
                <tbody id="up-tbody"></tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><span class="card-title">Recent Invoices</span></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Invoice #</th><th>Customer</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody id="inv-tbody"></tbody>
            </table>
        </div>
    </div>
</div>

<script>
async function loadDash() {
    // 1. Core Metrics
    const s = await apiCall('/api/reports/index.php?type=suite_stats');
    if (s.success) {
        animateVal('rev-val', s.today_sales, true);
        document.getElementById('rev-change').textContent = s.today_sales > 0 ? 'Revenue tracked today' : 'No sales recorded yet';
        
        animateVal('svc-rev-val', s.service_rev, true);
        animateVal('prod-rev-val', s.product_rev, true);
        animateVal('pkg-sales-val', s.package_sales, true);

        if (document.getElementById('comp-cgst-val')) {
            animateVal('comp-cgst-val', s.comp_cgst, true);
            animateVal('comp-sgst-val', s.comp_sgst, true);
            animateVal('comp-total-val', s.comp_cgst + s.comp_sgst, true);
        }

        animateVal('bk-val', s.today_appointments);
        document.getElementById('bk-change').textContent = s.today_appointments + ' scheduled today';

        animateVal('est-rev-val', s.est_revenue, true);
        document.getElementById('est-rev-change').textContent = s.est_revenue > 0 ? 'Potential from bookings' : 'No bookings today';

        document.getElementById('att-val').textContent = s.staff_active + '/' + s.staff_total;
        document.getElementById('att-change').textContent = s.staff_active + ' therapists on duty';

        animateVal('st-val', s.reorder_alerts);
        document.getElementById('st-change').textContent = s.reorder_alerts + ' items below minimum level';
    }

    // 2. Schedule & Recent Tx
    const [d, up] = await Promise.all([
        apiCall('/api/reports/index.php?type=daily'),
        apiCall('/api/reports/index.php?type=upcoming_appointments')
    ]);

    if (d.success) {
        document.getElementById('inv-tbody').innerHTML = d.transactions.slice(0, 5).map(t => `
            <tr>
                <td style="font-weight:700">${t.INVOICE_NUMBER}</td>
                <td>${t.FULL_NAME}</td>
                <td style="font-weight:700">₹${parseFloat(t.GRAND_TOTAL).toFixed(2)}</td>
                <td>${statusBadge(t.PAYMENT_STATUS)}</td>
            </tr>
        `).join('');
    }

    if (up.success) {
        const now = new Date();
        document.getElementById('up-tbody').innerHTML = up.upcoming.length ? up.upcoming.map(u => {
            const [h, m] = u.START_TIME.split(':');
            const apptTime = new Date();
            apptTime.setHours(h, m, 0);
            
            const isLate = (now - apptTime > 10 * 60 * 1000) && u.STATUS === 'confirmed';
            let actionHtml = '';
            
            if (isLate) {
                const actions = {
                    none: { icon: 'fa-phone', color: '#ef4444', bg: '#fee2e2', pulse: true },
                    called_confirmed: { icon: 'fa-check-circle', color: '#10b981', bg: '#dcfce7', pulse: false },
                    called_delayed: { icon: 'fa-clock', color: '#f59e0b', bg: '#fef3c7', pulse: false },
                    called_cancelled: { icon: 'fa-times-circle', color: '#ef4444', bg: '#fee2e2', pulse: false },
                    no_response: { icon: 'fa-minus-circle', color: '#6b7280', bg: '#f3f4f6', pulse: false }
                };
                const cur = actions[u.LATE_ACTION || 'none'];
                
                actionHtml = `
                    <div class="late-action-wrap">
                        <a href="tel:${u.MOBILE}" class="late-blink ${cur.pulse ? 'pulse' : ''}" style="background:${cur.bg}; color:${cur.color}" title="Call Customer">
                            <i class="fas ${cur.icon}"></i>
                        </a>
                        <select class="late-select" onchange="updateLateAction(${u.BOOKING_ID}, this.value)">
                            <option value="none" ${u.LATE_ACTION==='none'?'selected':''}>Action...</option>
                            <option value="called_confirmed" ${u.LATE_ACTION==='called_confirmed'?'selected':''}>Coming</option>
                            <option value="called_delayed" ${u.LATE_ACTION==='called_delayed'?'selected':''}>Delayed</option>
                            <option value="called_cancelled" ${u.LATE_ACTION==='called_cancelled'?'selected':''}>Cancelled</option>
                            <option value="no_response" ${u.LATE_ACTION==='no_response'?'selected':''}>No Ans</option>
                        </select>
                    </div>
                `;
            }
            
            return `
                <tr>
                    <td style="font-weight:700; color:var(--primary)">${u.START_TIME.slice(0,5)}</td>
                    <td style="font-weight:600">
                        <div style="display:flex; align-items:center; gap:10px; justify-content:space-between">
                            <span>${u.FULL_NAME}</span>
                            ${actionHtml}
                        </div>
                    </td>
                    <td><span class="badge bg-gold">${u.SERVICE_NAME}</span></td>
                    <td>${u.EMP_NAME || 'Any'}</td>
                </tr>
            `;
        }).join('') : '<tr><td colspan="4" style="text-align:center; color:var(--muted); padding:20px">No upcoming appointments</td></tr>';
    }

    const c = await apiCall('/api/reports/index.php?type=dashboard_charts');
    if (c.success) renderCharts(c);
}

async function updateLateAction(bid, action) {
    const res = await apiCall('/api/bookings/update_late_action.php', 'POST', { booking_id: bid, action: action });
    if (res.success) {
        toast('Status updated', 'success');
        loadDash();
    }
}

function renderCharts(d) {
    const isDark = document.documentElement.classList.contains('dark-mode');
    const chartText = isDark ? '#a0a0a0' : '#717171';
    const gridColor = isDark ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.03)';

    // Trend Chart
    new Chart(document.getElementById('revChart').getContext('2d'), {
        type: 'line',
        data: {
            labels: d.trend.map(t => new Date(t.dt).toLocaleDateString([], {day:'2-digit', month:'short'})),
            datasets: [{
                label: 'Revenue',
                data: d.trend.map(t => t.rev),
                borderColor: '#c5a059',
                backgroundColor: 'rgba(197, 160, 89, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 4,
                pointBackgroundColor: '#c5a059'
            }]
        },
        options: { 
            plugins: { legend: { display: false } },
            maintainAspectRatio: false,
            scales: { 
                y: { 
                    beginAtZero: true, 
                    grid: { color: gridColor },
                    ticks: { color: chartText, font: { family: 'Inter', size: 11 } }
                }, 
                x: { 
                    grid: { display: false },
                    ticks: { color: chartText, font: { family: 'Inter', size: 11 } }
                } 
            }
        }
    });

    // Mix Chart
    new Chart(document.getElementById('mixChart').getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: Object.keys(d.mix).map(k => k.toUpperCase()),
            datasets: [{
                data: Object.values(d.mix),
                backgroundColor: ['#c5a059', '#1a1a1a', '#e8e2d8', '#717171'],
                borderWidth: 2,
                borderColor: isDark ? '#1e1e1e' : '#ffffff'
            }]
        },
        options: { 
            plugins: { 
                legend: { 
                    position: 'bottom',
                    labels: { color: chartText, font: { family: 'Inter', size: 12 }, padding: 20 }
                } 
            },
            maintainAspectRatio: false,
            cutout: '75%'
        }
    });
}

function animateVal(id, val, isMoney=false) {
    const el = document.getElementById(id);
    let start = 0;
    const duration = 1000;
    const step = val / (duration / 16);
    if (val === 0) { el.textContent = isMoney ? '₹0.00' : '0'; return; }
    const timer = setInterval(() => {
        start += step;
        if (start >= val) {
            start = val;
            clearInterval(timer);
        }
        el.textContent = isMoney ? money(start) : Math.round(start);
    }, 16);
}

loadDash();
</script>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
