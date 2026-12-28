<?php $pageTitle = 'Customers'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div class="card" style="margin-bottom:16px">
  <div class="card-header">
    <span class="card-title">👥 Customer Master</span>
    <div style="display:flex; gap:10px; flex:1; justify-content:flex-end">
      <button class="btn btn-primary btn-sm" id="unlock-btn" onclick="askPin()" style="background:var(--primary); color:white"><i class="fas fa-lock"></i> Show Full Data</button>
      <input class="search-input" id="q" placeholder="🔍 Search Name, Mobile or Code…" oninput="load()" style="max-width:300px">
      <button class="btn btn-primary" onclick="openAdd()"><i class="fas fa-plus"></i> Add Customer</button>
      <button class="btn btn-outline" onclick="doExport(false)"><i class="fas fa-file-excel"></i> Export (Masked)</button>
      <button class="btn btn-outline" onclick="doExport(true)"><i class="fas fa-lock"></i> Export Full 🔒</button>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Name</th><th>Mobile</th><th>Gender</th><th>Visits</th><th>Package Name</th><th>Package Value</th><th>Used Amount</th><th>Balanced Amount</th><th>Last Visit</th><th>Actions</th></tr></thead>
      <tbody id="tbody"></tbody>
    </table>
  </div>
</div>

<script>
let isPinVerified = false;
let verifiedPin = '';

async function load() {
  const q = document.getElementById('q').value;
  const d = await apiCall(`/api/customers/index.php?q=${encodeURIComponent(q)}&show_full=${isPinVerified}&pin=${verifiedPin}`);
  if (!d.success) return;
  
  // Update Unlock Button state
  const btn = document.getElementById('unlock-btn');
  if (isPinVerified) {
      btn.innerHTML = '<i class="fas fa-eye-slash"></i> Mask Numbers';
      btn.className = 'btn btn-outline btn-sm';
  } else {
      btn.innerHTML = '<i class="fas fa-lock"></i> Show Full Data';
      btn.className = 'btn btn-primary btn-sm';
  }

  document.getElementById('tbody').innerHTML = d.customers.length
    ? d.customers.map(c => {
        const val = c.pkg_value ? parseFloat(c.pkg_value) : 0;
        const bal = c.pkg_balance ? parseFloat(c.pkg_balance) : 0;
        const used = c.active_pkg ? (val - bal) : 0;

        let mobile = c.MOBILE;

        return `<tr onclick="viewDetails(${c.CUSTOMER_ID})" style="cursor:pointer">
            <td style="color:var(--muted);font-size:12px">${c.CUST_CODE}</td>
            <td><strong>${c.FULL_NAME}</strong></td>
            <td><code style="font-family:monospace">${mobile}</code></td>
            <td>${c.GENDER||'—'}</td>
            <td style="color:var(--teal)">${c.TOTAL_VISITS}</td>
            <td>${c.active_pkg ? `<span class="badge bg-gold">${c.active_pkg}</span>` : '—'}</td>
            <td style="font-weight:600">${c.active_pkg ? '₹'+val.toLocaleString('en-IN') : '—'}</td>
            <td style="color:var(--red)">${c.active_pkg ? '₹'+used.toLocaleString('en-IN') : '—'}</td>
            <td style="color:var(--green); font-weight:700">${c.active_pkg ? '₹'+bal.toLocaleString('en-IN') : '—'}</td>
            <td style="color:var(--muted);font-size:12px">${c.last_visit||'—'}</td>
            <td><div style="display:flex;gap:8px">
              <button class="btn btn-sm btn-icon" onclick="event.stopPropagation();openEdit(${c.CUSTOMER_ID})" title="Edit" style="background:rgba(79, 70, 229, 0.1); color:#4f46e5; border:none"><i class="fas fa-edit"></i></button>
              <button class="btn btn-sm btn-icon" onclick="event.stopPropagation();del(${c.CUSTOMER_ID})" title="Deactivate" style="background:rgba(225, 29, 72, 0.1); color:#e11d48; border:none"><i class="fas fa-trash"></i></button>
            </div></td>
        </tr>`;
    }).join('')
    : '<tr><td colspan="11" style="text-align:center;color:var(--muted);padding:24px">No customers found</td></tr>';
}

async function viewDetails(id) {
    const d = await apiCall('/api/customers/index.php?id='+id);
    if (!d.success) return;
    const c = d.customer;
    const history = c.history || [];
    const pkgs = c.packages || [];
    
    showModal(`
        <div class="modal-header">
            <div>
                <h3 class="modal-title">${c.FULL_NAME}</h3>
                <div style="font-size:12px; color:var(--muted)">${c.CUST_CODE} • ${c.MOBILE}</div>
            </div>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div style="padding:22px; overflow-y:auto; max-height:75vh">
            <!-- Summary -->
            <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:15px; margin-bottom:25px">
                <div style="background:var(--surface2); padding:15px; border-radius:12px; text-align:center">
                    <div style="font-size:11px; text-transform:uppercase; color:var(--muted); font-weight:700">Total Visits</div>
                    <div style="font-size:24px; font-weight:800; color:var(--primary)">${c.TOTAL_VISITS}</div>
                </div>
                <div style="background:var(--surface2); padding:15px; border-radius:12px; text-align:center">
                    <div style="font-size:11px; text-transform:uppercase; color:var(--muted); font-weight:700">Gender</div>
                    <div style="font-size:20px; font-weight:800">${(c.GENDER||'—').toUpperCase()}</div>
                </div>
                <div style="background:var(--surface2); padding:15px; border-radius:12px; text-align:center">
                    <div style="font-size:11px; text-transform:uppercase; color:var(--muted); font-weight:700">Pref. Therapist</div>
                    <div style="font-size:20px; font-weight:800; color:var(--teal)">${(c.THERAPIST_GENDER_PREF||'ANY').toUpperCase()}</div>
                </div>
            </div>

            <!-- Active Packages -->
            <h4 style="margin-bottom:12px; color:var(--primary); font-size:14px; text-transform:uppercase; letter-spacing:1px">Active Packages</h4>
            ${pkgs.length ? `
                <div style="display:flex; flex-direction:column; gap:10px; margin-bottom:25px">
                    ${pkgs.map(p => `
                        <div style="border:1px solid var(--border); padding:15px; border-radius:12px; background:linear-gradient(to right, var(--surface), var(--surface2))">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px">
                                <strong style="color:var(--text)">${p.name}</strong>
                                <span class="badge bg-gold">ACTIVE</span>
                            </div>
                            <div style="display:grid; grid-template-columns:repeat(2,1fr); gap:10px; font-size:12px">
                                <div>Balance: <strong style="color:var(--green)">${money(p.remaining_balance)}</strong></div>
                                <div>Sessions: <strong>${p.remaining_sessions}</strong></div>
                            </div>
                        </div>
                    `).join('')}
                </div>
            ` : `<p style="color:var(--muted); font-size:12px; margin-bottom:25px">No active packages</p>`}

            <!-- History -->
            <h4 style="margin-bottom:12px; color:var(--primary); font-size:14px; text-transform:uppercase; letter-spacing:1px">Visit History</h4>
            <div class="table-wrap" style="border:1px solid var(--border); border-radius:12px; overflow:hidden">
                <table style="font-size:12px">
                    <thead><tr style="background:var(--surface2)"><th>Date</th><th>Service</th><th>Amount</th><th>Status</th></tr></thead>
                    <tbody>
                        ${history.map(h => `
                            <tr>
                                <td>${new Date(h.BOOKING_DATE).toLocaleDateString([], {day:'2-digit', month:'short'})}</td>
                                <td>${h.SERVICE_NAME}</td>
                                <td style="font-weight:700">${money(h.GRAND_TOTAL)}</td>
                                <td>${statusBadge(h.STATUS)}</td>
                            </tr>
                        `).join('') || '<tr><td colspan="4" style="text-align:center; padding:15px">No history found</td></tr>'}
                    </tbody>
                </table>
            </div>
        </div>
        <div class="modal-footer" style="padding:15px">
            <button class="btn btn-outline" style="width:100%" onclick="closeModal()">Close Details</button>
        </div>
    `);
}

function openAdd() {
  showModal(`
    <div class="modal-header"><h3 class="modal-title">Add Customer</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
    <div style="padding:22px;overflow-y:auto;max-height:65vh">
      <div class="form-grid-2" style="padding:0">
        <div class="form-group"><label class="form-label">Full Name *</label><input class="form-control" id="m-name" placeholder="Customer name"></div>
        <div class="form-group"><label class="form-label">Mobile *</label><input class="form-control" id="m-mob" maxlength="10" placeholder="10 Digit Mobile Number" oninput="this.value=this.value.replace(/[^0-9]/g,'')"></div>
        <div class="form-group"><label class="form-label">Email <span style="color:var(--muted);font-weight:400">(Optional)</span></label><input class="form-control" id="m-email" type="email" placeholder="Optional"></div>
        <div class="form-group"><label class="form-label">Gender <span style="color:var(--muted);font-weight:400">(Optional)</span></label><select class="form-control" id="m-gender"><option value="">Select</option><option value="female">Female</option><option value="male">Male</option><option value="other">Other</option></select></div>
        <div class="form-group"><label class="form-label">Date of Birth <span style="color:var(--muted);font-weight:400">(Optional)</span></label><input class="form-control" id="m-dob" type="date"></div>
        <div class="form-group"><label class="form-label">Anniversary <span style="color:var(--muted);font-weight:400">(Optional)</span></label><input class="form-control" id="m-anniv" type="date"></div>
        <div class="form-group"><label class="form-label">Therapist Pref</label><select class="form-control" id="m-tpref"><option value="any">Any</option><option value="female">Female Only</option><option value="male">Male Only</option></select></div>
      </div>
      <div class="form-group"><label class="form-label">Address</label><input class="form-control" id="m-addr" placeholder="Address"></div>
      <div class="form-group"><label class="form-label">Notes</label><input class="form-control" id="m-notes" placeholder="Preferences / allergies…"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
      <button class="btn btn-primary" onclick="save()"><i class="fas fa-check"></i> Save Customer</button>
    </div>`);
}

async function openEdit(id) {
  const d = await apiCall('/api/customers/index.php?id='+id);
  if (!d.success) return;
  const c = d.customer;
  showModal(`
    <div class="modal-header"><h3 class="modal-title">Edit Customer</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
    <input type="hidden" id="m-id" value="${c.CUSTOMER_ID}">
    <div style="padding:22px;overflow-y:auto;max-height:65vh">
      <div class="form-grid-2" style="padding:0">
        <div class="form-group"><label class="form-label">Full Name</label><input class="form-control" id="m-name" value="${c.FULL_NAME||''}"></div>
        <div class="form-group"><label class="form-label">Mobile</label><input class="form-control" id="m-mob" maxlength="10" value="${c.MOBILE||''}" oninput="this.value=this.value.replace(/[^0-9]/g,'')"></div>
        <div class="form-group"><label class="form-label">Email <span style="color:var(--muted);font-weight:400">(Optional)</span></label><input class="form-control" id="m-email" value="${c.EMAIL||''}"></div>
        <div class="form-group"><label class="form-label">Gender <span style="color:var(--muted);font-weight:400">(Optional)</span></label><select class="form-control" id="m-gender"><option value="">Select</option><option value="female" ${c.GENDER==='female'?'selected':''}>Female</option><option value="male" ${c.GENDER==='male'?'selected':''}>Male</option><option value="other" ${c.GENDER==='other'?'selected':''}>Other</option></select></div>
        <div class="form-group"><label class="form-label">Date of Birth <span style="color:var(--muted);font-weight:400">(Optional)</span></label><input class="form-control" id="m-dob" type="date" value="${c.DATE_OF_BIRTH||''}"></div>
        <div class="form-group"><label class="form-label">Anniversary <span style="color:var(--muted);font-weight:400">(Optional)</span></label><input class="form-control" id="m-anniv" type="date" value="${c.ANNIVERSARY||''}"></div>
        <div class="form-group"><label class="form-label">Therapist Pref</label><select class="form-control" id="m-tpref"><option value="any" ${c.THERAPIST_GENDER_PREF==='any'?'selected':''}>Any</option><option value="female" ${c.THERAPIST_GENDER_PREF==='female'?'selected':''}>Female</option><option value="male" ${c.THERAPIST_GENDER_PREF==='male'?'selected':''}>Male</option></select></div>
      </div>
      <div class="form-group"><label class="form-label">Address</label><input class="form-control" id="m-addr" value="${c.ADDRESS||''}"></div>
      <div class="form-group"><label class="form-label">Notes</label><input class="form-control" id="m-notes" value="${c.NOTES||''}"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
      <button class="btn btn-primary" onclick="save()"><i class="fas fa-check"></i> Update Customer</button>
    </div>`);
}

async function save() {
  const payload = {
    customer_id: parseInt(document.getElementById('m-id')?.value)||0,
    full_name: document.getElementById('m-name').value.trim(),
    mobile: document.getElementById('m-mob').value.trim(),
    email: document.getElementById('m-email').value.trim() || null,
    gender: document.getElementById('m-gender').value || null,
    date_of_birth: document.getElementById('m-dob').value || null,
    anniversary: document.getElementById('m-anniv').value || null,
    therapist_gender_pref: document.getElementById('m-tpref').value,
    address: document.getElementById('m-addr').value.trim() || null,
    notes: document.getElementById('m-notes').value.trim() || null
  };
  if (!payload.full_name || !payload.mobile) { toast('Name and mobile required','error'); return; }
  if (payload.mobile.length !== 10) { toast('Mobile must be exactly 10 digits','error'); return; }
  const d = await apiCall('/api/customers/index.php','POST',payload);
  if (d.success) { toast(d.message,'success'); closeModal(); load(); }
  else toast(d.error,'error');
}

async function del(id) {
  if (!confirm('Deactivate this customer?')) return;
  const d = await apiCall('/api/customers/index.php','DELETE',{customer_id:id});
  if (d.success) { toast('Customer deactivated','success'); load(); }
}

async function askPin() {
    if (isPinVerified) {
        isPinVerified = false;
        verifiedPin = '';
        load();
        return;
    }
    const pin = await confirmPin("Show Full Data");
    if (!pin) return;
    const d = await apiCall('/api/settings/verify_pin.php', 'POST', { pin });
    if (d.success) {
        isPinVerified = true;
        verifiedPin = pin;
        load();
    } else toast(d.error || 'Invalid PIN', 'error');
}

async function doExport(full) {
    let pin = '';
    if (full) {
        pin = await confirmPin("Export Full Data");
        if (!pin) return;
        const d = await apiCall('/api/settings/verify_pin.php', 'POST', { pin });
        if (!d.success) return toast(d.error || 'Invalid PIN', 'error');
        toast('PIN Verified. Preparing Full Export...', 'success');
    }
    
    // Most robust way for downloads: browser stays on page if it's an attachment
    window.location.href = `${window.APP_BASE}api/reports/export.php?type=customers&pin=${pin}`;
}

load();
</script>
<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
