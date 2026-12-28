<?php
require_once dirname(__DIR__, 2) . '/config/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime' => 0, 'path' => APP_BASE, 'secure' => false, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
if (empty($_SESSION['user_id'])) { header('Location: ' . APP_BASE . 'login.php'); exit; }
if (!isSuperAdmin($_SESSION)) { header('Location: ' . APP_BASE . 'admin/index.php'); exit; }

$pageTitle = 'Audit Log';
include dirname(__DIR__, 2) . '/admin/_header.php';
?>

<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <span class="card-title">🕵️ Audit Log — Who Changed What</span>
        <div style="display:flex; gap:10px; flex-wrap:wrap">
            <input type="date" id="al-from" class="form-control" value="<?= date('Y-m-01') ?>">
            <input type="date" id="al-to" class="form-control" value="<?= date('Y-m-d') ?>">
            <select class="form-control" id="al-action"><option value="">All Actions</option></select>
            <select class="form-control" id="al-user"><option value="">All Users</option></select>
            <button class="btn btn-primary" onclick="alLoad()"><i class="fas fa-sync"></i> Filter</button>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Date / Time</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Record</th>
                    <th>Details</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody id="al-tbody"></tbody>
        </table>
    </div>
</div>

<style>
.al-badge { display:inline-block; padding:3px 9px; border-radius:6px; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.3px; }
.al-removed { color:#dc2626; text-decoration:line-through; display:block; font-size:11px; }
.al-added { color:#16a34a; display:block; font-size:11px; }
.al-kept { color:var(--muted); display:block; font-size:11px; }
</style>

<script>
const AL_LABELS = {
    invoice_create:       { label: 'Bill Created',        color: '#3b82f6' },
    invoice_edit_items:   { label: 'Bill Items Edited',   color: '#d97706' },
    invoice_edit_date:    { label: 'Bill Date Edited',    color: '#8b5cf6' },
    invoice_edit_paymode: { label: 'Payment Mode Edited', color: '#0891b2' },
    invoice_cancel:       { label: 'Bill Cancelled',      color: '#dc2626' },
    settings_update:      { label: 'Settings Updated',    color: '#64748b' },
    emp_update:           { label: 'Employee Updated',    color: '#64748b' },
    customer_create:      { label: 'Customer Created',    color: '#3b82f6' },
};

function alActionMeta(action) {
    return AL_LABELS[action] || { label: action.replace(/_/g, ' '), color: '#64748b' };
}

function alParseJson(s) {
    if (!s) return null;
    try { return JSON.parse(s); } catch (e) { return null; }
}

function alRenderDetails(row) {
    const oldD = alParseJson(row.OLD_DATA);
    const newD = alParseJson(row.NEW_DATA);
    if (!oldD && !newD) return '<span style="color:var(--muted)">—</span>';

    if (row.ACTION === 'invoice_edit_items' && oldD && newD) {
        const oldItems = oldD.items || [];
        const newItems = newD.items || [];
        const removed = oldItems.filter(i => !newItems.includes(i));
        const added   = newItems.filter(i => !oldItems.includes(i));
        const kept    = newItems.filter(i => oldItems.includes(i));
        let html = '';
        removed.forEach(i => html += `<span class="al-removed"><i class="fas fa-minus"></i> ${i}</span>`);
        added.forEach(i => html += `<span class="al-added"><i class="fas fa-plus"></i> ${i}</span>`);
        if (!removed.length && !added.length) kept.forEach(i => html += `<span class="al-kept">${i}</span>`);
        if (oldD.grand_total !== undefined && newD.grand_total !== undefined && oldD.grand_total != newD.grand_total) {
            html += `<span style="font-weight:700; font-size:11px; margin-top:4px; display:block">Total: ₹${parseFloat(oldD.grand_total).toFixed(2)} → ₹${parseFloat(newD.grand_total).toFixed(2)}</span>`;
        }
        return html || '<span style="color:var(--muted)">No changes</span>';
    }

    if (row.ACTION === 'invoice_edit_date' && oldD && newD) {
        return `<span class="al-removed">${oldD.invoice_date}</span><span class="al-added">${newD.invoice_date}</span>`;
    }

    // Generic fallback — compact before/after JSON
    const parts = [];
    if (oldD) parts.push(`<div style="font-size:10px"><strong>Before:</strong> ${JSON.stringify(oldD)}</div>`);
    if (newD) parts.push(`<div style="font-size:10px"><strong>After:</strong> ${JSON.stringify(newD)}</div>`);
    return parts.join('') || '<span style="color:var(--muted)">—</span>';
}

async function alLoad() {
    const from = document.getElementById('al-from').value;
    const to = document.getElementById('al-to').value;
    const action = document.getElementById('al-action').value;
    const userId = document.getElementById('al-user').value;
    const d = await apiCall(`/api/reports/audit_log.php?from=${from}&to=${to}&action=${encodeURIComponent(action)}&user_id=${userId}`);
    if (!d.success) return toast(d.error || 'Failed to load audit log', 'error');

    const actionSel = document.getElementById('al-action');
    if (actionSel.options.length <= 1) {
        actionSel.innerHTML = '<option value="">All Actions</option>' + d.actions.map(a => {
            const meta = alActionMeta(a);
            return `<option value="${a}">${meta.label}</option>`;
        }).join('');
        actionSel.value = action;
    }
    const userSel = document.getElementById('al-user');
    if (userSel.options.length <= 1) {
        userSel.innerHTML = '<option value="">All Users</option>' + d.users.map(u =>
            `<option value="${u.USER_ID}">${u.FULL_NAME}</option>`
        ).join('');
        userSel.value = userId;
    }

    if (!d.data.length) {
        document.getElementById('al-tbody').innerHTML = '<tr><td colspan="6" style="text-align:center; padding:30px; color:var(--muted)">No audit entries in this period.</td></tr>';
        return;
    }

    document.getElementById('al-tbody').innerHTML = d.data.map(row => {
        const meta = alActionMeta(row.ACTION);
        const dt = new Date(row.CREATED_AT.replace(' ', 'T'));
        return `
            <tr>
                <td style="white-space:nowrap; font-size:12px">${dt.toLocaleDateString('en-IN', {day:'2-digit', month:'short', year:'numeric'})}<br><span style="color:var(--muted)">${dt.toLocaleTimeString('en-IN', {hour:'2-digit', minute:'2-digit'})}</span></td>
                <td>${row.user_name || row.username || '<span style="color:var(--muted)">System</span>'}</td>
                <td><span class="al-badge" style="background:${meta.color}22; color:${meta.color}">${meta.label}</span></td>
                <td style="font-size:12px; color:var(--muted)">${row.TABLE_NAME || ''}${row.RECORD_ID ? ' #' + row.RECORD_ID : ''}</td>
                <td>${alRenderDetails(row)}</td>
                <td style="font-size:11px; color:var(--muted)">${row.IP_ADDRESS || ''}</td>
            </tr>
        `;
    }).join('');
}

alLoad();
</script>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
