<?php
$pageTitle = 'Shift Management';
include dirname(__DIR__, 2) . '/admin/_header.php';
?>

<div class="page-header" style="background:var(--surface); padding:24px; border-radius:20px; border:1px solid var(--border); box-shadow:var(--shadow-sm); margin-bottom:30px">
    <div>
        <h1 class="page-title-text" style="font-size:28px">Shift Management</h1>
        <p class="page-subtitle">Create and manage employee work shifts.</p>
    </div>
    <button class="btn btn-primary" onclick="openShiftModal()"><i class="fas fa-plus"></i> New Shift</button>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-clock" style="color:var(--primary); margin-right:8px"></i> All Shifts</span>
    </div>
    <div class="table-wrap">
        <table class="data-table" id="shifts-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Shift Name</th>
                    <th>Start Time</th>
                    <th>End Time</th>
                    <th>Duration</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="shifts-tbody">
                <tr><td colspan="7" style="text-align:center; padding:40px; color:var(--muted)">Loading shifts...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Shift Modal -->
<div id="modal-overlay" class="modal-overlay" onclick="if(event.target===this) closeModal()">
    <div class="modal-box" style="max-width:480px">
        <div class="modal-header">
            <h3 id="modal-title">New Shift</h3>
            <button class="modal-close" onclick="closeModal()"><i class="fas fa-times"></i></button>
        </div>
        <div id="modal-body"></div>
    </div>
</div>

<script>
let editingId = null;

async function loadShifts() {
    const d = await apiCall('/api/shifts/index.php');
    const tbody = document.getElementById('shifts-tbody');

    if (!d.success || !d.shifts.length) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:40px; color:var(--muted)">No shifts found. Create one to get started.</td></tr>';
        return;
    }

    tbody.innerHTML = d.shifts.map((s, i) => {
        const dur = calcDuration(s.START_TIME, s.END_TIME);
        const activeTag = s.IS_ACTIVE == 1
            ? '<span class="badge bg-green">Active</span>'
            : '<span class="badge bg-red">Inactive</span>';
        return `
            <tr>
                <td>${i + 1}</td>
                <td><strong>${escHtml(s.SHIFT_NAME)}</strong></td>
                <td><i class="fas fa-sun" style="color:var(--amber); margin-right:5px"></i>${fmtTime(s.START_TIME)}</td>
                <td><i class="fas fa-moon" style="color:var(--primary); margin-right:5px"></i>${fmtTime(s.END_TIME)}</td>
                <td>${dur}</td>
                <td>${activeTag}</td>
                <td>
                    <div style="display:flex; gap:8px">
                        <button class="btn btn-outline btn-sm" onclick="editShift(${s.SHIFT_ID})"><i class="fas fa-edit"></i></button>
                        <button class="btn btn-outline btn-sm" style="color:var(--red); border-color:var(--red)" onclick="toggleActive(${s.SHIFT_ID}, ${s.IS_ACTIVE})">
                            <i class="fas fa-${s.IS_ACTIVE == 1 ? 'ban' : 'check'}"></i>
                        </button>
                        <button class="btn btn-outline btn-sm" style="color:var(--red); border-color:var(--red)" onclick="deleteShift(${s.SHIFT_ID}, '${escHtml(s.SHIFT_NAME)}')">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

function calcDuration(start, end) {
    const [sh, sm] = start.split(':').map(Number);
    const [eh, em] = end.split(':').map(Number);
    let mins = (eh * 60 + em) - (sh * 60 + sm);
    if (mins < 0) mins += 24 * 60;
    const h = Math.floor(mins / 60), m = mins % 60;
    return `${h}h ${m > 0 ? m + 'm' : ''}`.trim();
}

function fmtTime(t) {
    if (!t) return '—';
    const [h, m] = t.split(':').map(Number);
    const ampm = h >= 12 ? 'PM' : 'AM';
    const h12 = h % 12 || 12;
    return `${h12}:${String(m).padStart(2,'0')} ${ampm}`;
}

function escHtml(s) {
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function openShiftModal(data = null) {
    editingId = data ? data.SHIFT_ID : null;
    document.getElementById('modal-title').textContent = data ? 'Edit Shift' : 'New Shift';

    const v = {
        name:  data ? data.SHIFT_NAME  : '',
        start: data ? data.START_TIME.slice(0,5) : '',
        end:   data ? data.END_TIME.slice(0,5)   : '',
    };

    document.getElementById('modal-body').innerHTML = `
        <form onsubmit="saveShift(event)" style="padding:20px; display:flex; flex-direction:column; gap:18px">
            <div class="form-group">
                <label class="form-label">Shift Name *</label>
                <input class="form-control" id="f-name" placeholder="e.g. Morning Shift" value="${escHtml(v.name)}" required>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px">
                <div class="form-group">
                    <label class="form-label">Start Time *</label>
                    <input class="form-control" id="f-start" type="time" value="${v.start}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">End Time *</label>
                    <input class="form-control" id="f-end" type="time" value="${v.end}" required>
                </div>
            </div>
            <div style="display:flex; gap:12px; justify-content:flex-end; padding-top:8px">
                <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Shift</button>
            </div>
        </form>
    `;

    document.getElementById('modal-overlay').classList.add('open');
}

async function editShift(id) {
    const d = await apiCall(`/api/shifts/index.php?shift_id=${id}`);
    if (d.success) openShiftModal(d.shift);
}

async function saveShift(e) {
    e.preventDefault();
    const payload = {
        shift_name: document.getElementById('f-name').value.trim(),
        start_time: document.getElementById('f-start').value,
        end_time:   document.getElementById('f-end').value,
    };

    let res;
    if (editingId) {
        res = await apiCall('/api/shifts/index.php', 'PATCH', { shift_id: editingId, ...payload });
    } else {
        res = await apiCall('/api/shifts/index.php', 'POST', payload);
    }

    if (res.success) {
        toast(editingId ? 'Shift updated' : 'Shift created', 'success');
        closeModal();
        loadShifts();
    } else {
        toast(res.error || 'Save failed', 'error');
    }
}

async function toggleActive(id, current) {
    const res = await apiCall('/api/shifts/index.php', 'PATCH', { shift_id: id, is_active: current == 1 ? 0 : 1 });
    if (res.success) { toast('Shift status updated', 'success'); loadShifts(); }
    else toast(res.error || 'Update failed', 'error');
}

async function deleteShift(id, name) {
    if (!confirm(`Delete shift "${name}"? This cannot be undone.`)) return;
    const res = await apiCall('/api/shifts/index.php', 'DELETE', { shift_id: id });
    if (res.success) { toast('Shift deleted', 'success'); loadShifts(); }
    else toast(res.error || 'Delete failed', 'error');
}

document.addEventListener('DOMContentLoaded', loadShifts);
</script>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
