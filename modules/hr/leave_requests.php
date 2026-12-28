<?php
$pageTitle = 'Leave Requests';
include dirname(__DIR__, 2) . '/admin/_header.php';
?>

<div class="page-header" style="background:var(--surface); padding:24px; border-radius:20px; border:1px solid var(--border); box-shadow:var(--shadow-sm); margin-bottom:30px">
    <div>
        <h1 class="page-title-text" style="font-size:28px">Leave Requests</h1>
        <p class="page-subtitle">Review and approve staff leave applications.</p>
    </div>
    <div style="display:flex; gap:12px">
        <button class="btn btn-outline" onclick="loadLeaves()"><i class="fas fa-sync"></i> Refresh</button>
        <button class="btn btn-primary" onclick="openLeaveModal()"><i class="fas fa-plus"></i> New Request</button>
    </div>
</div>

<!-- Stats Row -->
<div style="display:grid; grid-template-columns:repeat(4,1fr); gap:20px; margin-bottom:28px" id="leave-stats">
    <div class="stat-card" id="stat-pending">
        <div class="stat-label">Pending</div>
        <div class="stat-value" style="color:var(--amber)">—</div>
    </div>
    <div class="stat-card" id="stat-approved">
        <div class="stat-label">Approved</div>
        <div class="stat-value" style="color:var(--green)">—</div>
    </div>
    <div class="stat-card" id="stat-rejected">
        <div class="stat-label">Rejected</div>
        <div class="stat-value" style="color:var(--red)">—</div>
    </div>
    <div class="stat-card" id="stat-total">
        <div class="stat-label">Total This Month</div>
        <div class="stat-value">—</div>
    </div>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom:20px">
    <div style="padding:16px 20px; display:flex; flex-wrap:wrap; gap:14px; align-items:center">
        <div style="display:flex; align-items:center; gap:8px">
            <label style="font-size:12px; color:var(--muted); font-weight:600; text-transform:uppercase">Status</label>
            <select class="form-control form-control-sm" id="filter-status" onchange="loadLeaves()" style="width:140px">
                <option value="">All</option>
                <option value="pending" selected>Pending</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
            </select>
        </div>
        <div style="display:flex; align-items:center; gap:8px">
            <label style="font-size:12px; color:var(--muted); font-weight:600; text-transform:uppercase">From</label>
            <input type="date" class="form-control form-control-sm" id="filter-from" onchange="loadLeaves()" style="width:150px">
        </div>
        <div style="display:flex; align-items:center; gap:8px">
            <label style="font-size:12px; color:var(--muted); font-weight:600; text-transform:uppercase">To</label>
            <input type="date" class="form-control form-control-sm" id="filter-to" onchange="loadLeaves()" style="width:150px">
        </div>
        <button class="btn btn-outline btn-sm" onclick="clearFilters()"><i class="fas fa-times"></i> Clear</button>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Leave Type</th>
                    <th>From</th>
                    <th>To</th>
                    <th>Days</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Approved By</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="leave-tbody">
                <tr><td colspan="9" style="text-align:center; padding:40px; color:var(--muted)">Loading...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<div id="modal-overlay" class="modal-overlay" onclick="if(event.target===this) closeModal()">
    <div class="modal-box" style="max-width:520px">
        <div class="modal-header">
            <h3 id="modal-title">New Leave Request</h3>
            <button class="modal-close" onclick="closeModal()"><i class="fas fa-times"></i></button>
        </div>
        <div id="modal-body"></div>
    </div>
</div>

<style>
.stat-card { background:var(--surface); border:1px solid var(--border); border-radius:16px; padding:20px 24px; }
.stat-label { font-size:11px; color:var(--muted); text-transform:uppercase; letter-spacing:1px; margin-bottom:6px; }
.stat-value { font-size:32px; font-weight:800; }
.leave-type-badge { padding:3px 10px; border-radius:20px; font-size:11px; font-weight:700; text-transform:uppercase; }
.lt-casual  { background:rgba(59,130,246,0.12);  color:#3b82f6; }
.lt-sick    { background:rgba(239,68,68,0.12);   color:#ef4444; }
.lt-earned  { background:rgba(16,185,129,0.12);  color:#10b981; }
.lt-unpaid  { background:rgba(107,114,128,0.12); color:#6b7280; }
</style>

<script>
let allEmployees = [];

async function init() {
    const d = await apiCall('/api/employees/index.php');
    allEmployees = d.employees || [];
    setDefaultDates();
    loadLeaves();
}

function setDefaultDates() {
    const now = new Date();
    const y = now.getFullYear(), m = String(now.getMonth() + 1).padStart(2,'0');
    document.getElementById('filter-from').value = `${y}-${m}-01`;
    document.getElementById('filter-to').value   = `${y}-${m}-${new Date(y, now.getMonth()+1, 0).getDate()}`;
}

function clearFilters() {
    document.getElementById('filter-status').value = '';
    document.getElementById('filter-from').value   = '';
    document.getElementById('filter-to').value     = '';
    loadLeaves();
}

async function loadLeaves() {
    const status = document.getElementById('filter-status').value;
    const from   = document.getElementById('filter-from').value;
    const to     = document.getElementById('filter-to').value;

    let url = '/api/leave_requests/index.php?';
    if (status) url += `status=${status}&`;
    if (from)   url += `from=${from}&`;
    if (to)     url += `to=${to}&`;

    const d = await apiCall(url);
    const tbody = document.getElementById('leave-tbody');

    if (!d.success) {
        tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;padding:40px;color:var(--red)">Failed to load</td></tr>';
        return;
    }

    const leaves = d.leave_requests || [];

    // Update stats
    const pending  = leaves.filter(l => l.STATUS === 'pending').length;
    const approved = leaves.filter(l => l.STATUS === 'approved').length;
    const rejected = leaves.filter(l => l.STATUS === 'rejected').length;
    document.querySelector('#stat-pending .stat-value').textContent  = pending;
    document.querySelector('#stat-approved .stat-value').textContent = approved;
    document.querySelector('#stat-rejected .stat-value').textContent = rejected;
    document.querySelector('#stat-total .stat-value').textContent    = leaves.length;

    if (!leaves.length) {
        tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;padding:40px;color:var(--muted)">No leave requests found.</td></tr>';
        return;
    }

    tbody.innerHTML = leaves.map(l => {
        const typeClass = `lt-${l.LEAVE_TYPE}`;
        const statusBadges = {
            pending:  '<span class="badge bg-amber">Pending</span>',
            approved: '<span class="badge bg-green">Approved</span>',
            rejected: '<span class="badge bg-red">Rejected</span>',
        };
        const actions = l.STATUS === 'pending' ? `
            <div style="display:flex; gap:6px">
                <button class="btn btn-sm" style="background:var(--green);color:#fff;border:none" onclick="approveLeave(${l.LEAVE_ID})">
                    <i class="fas fa-check"></i> Approve
                </button>
                <button class="btn btn-sm" style="background:var(--red);color:#fff;border:none" onclick="rejectLeave(${l.LEAVE_ID})">
                    <i class="fas fa-times"></i> Reject
                </button>
            </div>` : `
            <button class="btn btn-outline btn-sm" style="color:var(--red);border-color:var(--red)" onclick="deleteLeave(${l.LEAVE_ID})">
                <i class="fas fa-trash"></i>
            </button>`;

        return `
            <tr>
                <td>
                    <div style="display:flex;flex-direction:column">
                        <strong>${escHtml(l.EMP_NAME)}</strong>
                        <span style="font-size:11px;color:var(--muted)">${escHtml(l.EMP_CODE)} · ${escHtml(l.EMP_ROLE)}</span>
                    </div>
                </td>
                <td><span class="leave-type-badge ${typeClass}">${l.LEAVE_TYPE}</span></td>
                <td>${fmtDate(l.FROM_DATE)}</td>
                <td>${fmtDate(l.TO_DATE)}</td>
                <td><strong>${l.TOTAL_DAYS}</strong></td>
                <td style="max-width:180px; white-space:normal; font-size:12px; color:var(--muted)">${escHtml(l.REASON || '—')}</td>
                <td>${statusBadges[l.STATUS] || l.STATUS}</td>
                <td style="font-size:12px;color:var(--muted)">${l.APPROVED_BY_NAME ? escHtml(l.APPROVED_BY_NAME) : '—'}</td>
                <td>${actions}</td>
            </tr>
        `;
    }).join('');
}

function fmtDate(d) {
    if (!d) return '—';
    const dt = new Date(d);
    return dt.toLocaleDateString('en-IN', { day:'2-digit', month:'short', year:'numeric' });
}

function escHtml(s) {
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function openLeaveModal() {
    document.getElementById('modal-title').textContent = 'New Leave Request';
    const empOptions = allEmployees.map(e =>
        `<option value="${escHtml(e.EMP_CODE)}">${escHtml(e.EMP_NAME)} (${escHtml(e.EMP_CODE)})</option>`
    ).join('');

    document.getElementById('modal-body').innerHTML = `
        <form onsubmit="submitLeave(event)" style="padding:20px;display:flex;flex-direction:column;gap:16px">
            <div class="form-group">
                <label class="form-label">Employee *</label>
                <select class="form-control" id="f-emp" required>
                    <option value="">— Select Employee —</option>
                    ${empOptions}
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Leave Type *</label>
                <select class="form-control" id="f-type" required>
                    <option value="casual">Casual Leave</option>
                    <option value="sick">Sick Leave</option>
                    <option value="earned">Earned Leave</option>
                    <option value="unpaid">Unpaid Leave</option>
                </select>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px">
                <div class="form-group">
                    <label class="form-label">From Date *</label>
                    <input type="date" class="form-control" id="f-from" required>
                </div>
                <div class="form-group">
                    <label class="form-label">To Date *</label>
                    <input type="date" class="form-control" id="f-to" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Reason</label>
                <textarea class="form-control" id="f-reason" rows="3" placeholder="Optional reason..."></textarea>
            </div>
            <div style="display:flex;gap:12px;justify-content:flex-end;padding-top:8px">
                <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Submit</button>
            </div>
        </form>
    `;
    document.getElementById('modal-overlay').classList.add('open');
}

async function submitLeave(e) {
    e.preventDefault();
    const res = await apiCall('/api/leave_requests/index.php', 'POST', {
        emp_code:   document.getElementById('f-emp').value,
        leave_type: document.getElementById('f-type').value,
        from_date:  document.getElementById('f-from').value,
        to_date:    document.getElementById('f-to').value,
        reason:     document.getElementById('f-reason').value.trim(),
    });

    if (res.success) {
        toast(`Leave request submitted (${res.total_days} day${res.total_days > 1 ? 's' : ''})`, 'success');
        closeModal();
        loadLeaves();
    } else {
        toast(res.error || 'Submission failed', 'error');
    }
}

async function approveLeave(id) {
    if (!confirm('Approve this leave request?')) return;
    const res = await apiCall('/api/leave_requests/index.php', 'PATCH', { leave_id: id, action: 'approve' });
    if (res.success) { toast('Leave approved — roster updated', 'success'); loadLeaves(); }
    else toast(res.error || 'Failed', 'error');
}

async function rejectLeave(id) {
    if (!confirm('Reject this leave request?')) return;
    const res = await apiCall('/api/leave_requests/index.php', 'PATCH', { leave_id: id, action: 'reject' });
    if (res.success) { toast('Leave rejected', 'success'); loadLeaves(); }
    else toast(res.error || 'Failed', 'error');
}

async function deleteLeave(id) {
    if (!confirm('Delete this leave request? If approved, roster entries will also be removed.')) return;
    const res = await apiCall('/api/leave_requests/index.php', 'DELETE', { leave_id: id });
    if (res.success) { toast('Deleted', 'success'); loadLeaves(); }
    else toast(res.error || 'Failed', 'error');
}

document.addEventListener('DOMContentLoaded', init);
</script>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
