<?php
$pageTitle = 'Staff Roster';
include dirname(__DIR__, 2) . '/admin/_header.php';
$rosterOutlets = $pdo->query("SELECT OUTLET_ID, OUTLET_NAME FROM outlets WHERE IS_ACTIVE=1 ORDER BY OUTLET_NAME")->fetchAll();
?>

<div class="page-header" style="background:var(--surface); padding:24px; border-radius:20px; border:1px solid var(--border); box-shadow:var(--shadow-sm); margin-bottom:30px">
    <div>
        <h1 class="page-title-text" style="font-size:28px">Staff Roster</h1>
        <p class="page-subtitle">Manage weekly off days and therapist availability.</p>
    </div>
    <div style="display:flex; align-items:center; gap:16px">
        <button class="btn btn-outline" onclick="loadRoster()"><i class="fas fa-sync"></i> Refresh</button>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-calendar-alt" style="color:var(--primary); margin-right:8px"></i> Weekly Schedule</span>
        <p style="font-size:12px; color:var(--muted); margin-top:4px">Set each day to Off, a specific branch (for staff who split time across locations), or Default (works wherever they're normally linked). Billing's staff list respects this automatically.</p>
    </div>
    <div class="table-wrap">
        <table class="roster-table">
            <thead>
                <tr>
                    <th style="width:250px">Therapist</th>
                    <th>Mon</th>
                    <th>Tue</th>
                    <th>Wed</th>
                    <th>Thu</th>
                    <th>Fri</th>
                    <th>Sat</th>
                    <th>Sun</th>
                </tr>
            </thead>
            <tbody id="roster-tbody">
                <tr><td colspan="8" style="text-align:center; padding:40px; color:var(--muted)">Loading therapists...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<style>
.roster-table { width: 100%; border-collapse: collapse; }
.roster-table th { background: var(--surface2); padding: 15px; text-align: center; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: var(--muted); border-bottom: 1px solid var(--border); }
.roster-table td { padding: 15px; border-bottom: 1px solid var(--border); text-align: center; }
.roster-name-cell { display: flex; align-items: center; gap: 12px; text-align: left !important; }
.roster-av { width: 36px; height: 36px; border-radius: 10px; background: var(--grad); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 12px; }
.roster-info { display: flex; flex-direction: column; }
.roster-emp-name { font-weight: 700; color: var(--text); font-size: 14px; }
.roster-emp-role { font-size: 10px; color: var(--muted); text-transform: uppercase; }

.day-cell { width: 100%; border-radius: 10px; cursor: pointer; font-weight: 600; }
.day-cell.default { border: 1.5px dashed var(--border); color: var(--muted); background: transparent; }
.day-cell.off { background: rgba(239, 68, 68, 0.1); border: 1.5px solid var(--red); color: var(--red); }
.day-cell:not(.off):not(.default) { background: var(--primary-light); border: 1.5px solid var(--primary); color: var(--primary); }
</style>

<script>
const OUTLETS = <?= json_encode($rosterOutlets) ?>;
let therapists = [];
let rosterData = [];

async function loadRoster() {
    try {
        const [dEmp, dRos] = await Promise.all([
            apiCall('/api/employees/index.php?role=therapist&ignore_roster=1'),
            apiCall('/api/employees/roster.php?type=weekly')
        ]);

        therapists = dEmp.employees || [];
        rosterData = dRos.roster || [];
        renderRoster();
    } catch (err) {
        console.error(err);
        toast('Failed to load roster data', 'error');
    }
}

function renderRoster() {
    const tbody = document.getElementById('roster-tbody');
    if (!therapists.length) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:40px">No therapists found.</td></tr>';
        return;
    }

    tbody.innerHTML = therapists.map(t => {
        const initials = (t.EMP_NAME || '??').split(' ').map(n => n[0]).join('').slice(0,2).toUpperCase();
        const myOutlets = OUTLETS.filter(o => (t.outlet_ids || []).includes(o.OUTLET_ID));

        // JS getDay(): 0=Sun, 1=Mon … 6=Sat. staff_roster.OFF_DAY uses the same scale.
        const days = [1, 2, 3, 4, 5, 6, 0];

        const dayCells = days.map(d => {
            const entry = rosterData.find(r => r.EMP_ID == t.EMP_ID && r.OFF_DAY == d);
            const value = !entry ? 'default' : (entry.OUTLET_ID ? 'o' + entry.OUTLET_ID : 'off');

            const options = [
                `<option value="default" ${value === 'default' ? 'selected' : ''}>Default</option>`,
                `<option value="off" ${value === 'off' ? 'selected' : ''}>Off</option>`,
                ...myOutlets.map(o => `<option value="o${o.OUTLET_ID}" ${value === 'o' + o.OUTLET_ID ? 'selected' : ''}>${o.OUTLET_NAME}</option>`)
            ].join('');

            return `<td><select class="form-control day-cell ${value}" style="font-size:12px; padding:6px" onchange="setDay(${t.EMP_ID}, ${d}, this)">${options}</select></td>`;
        }).join('');

        return `
            <tr>
                <td>
                    <div class="roster-name-cell">
                        <div class="roster-av">${initials}</div>
                        <div class="roster-info">
                            <span class="roster-emp-name">${t.EMP_NAME}</span>
                            <span class="roster-emp-role">${t.ROLE}</span>
                        </div>
                    </div>
                </td>
                ${dayCells}
            </tr>
        `;
    }).join('');
}

async function setDay(empId, day, sel) {
    const val = sel.value;
    const payload = { emp_id: empId, off_day: day, type: 'weekly', action: 'set' };
    if (val === 'default') payload.mode = 'default';
    else if (val === 'off') payload.mode = 'off';
    else { payload.mode = 'outlet'; payload.outlet_id = parseInt(val.slice(1), 10); }

    const res = await apiCall('/api/employees/roster.php', 'POST', payload);
    if (res.success) {
        toast('Schedule updated', 'success');
        loadRoster();
    } else {
        toast(res.error || 'Update failed', 'error');
    }
}

document.addEventListener('DOMContentLoaded', loadRoster);
</script>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
