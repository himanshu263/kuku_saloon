<?php $pageTitle = 'Outlet Master'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div class="card">
  <div class="card-header">
    <span class="card-title">🏢 Outlet Master</span>
    <button class="btn btn-primary" onclick="openAdd()"><i class="fas fa-plus"></i> Add Outlet</button>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Outlet</th><th>Location</th><th>GST Number</th><th>Contact</th><th>Rooms</th><th>Staff</th><th>Today Rev</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody id="tbody"></tbody>
    </table>
  </div>
</div>

<script>
async function load() {
  const d = await apiCall('/api/outlets/index.php');
  if (!d.success) return;
  document.getElementById('tbody').innerHTML = d.outlets.map(o => `<tr>
    <td style="color:var(--muted)">${o.OUTLET_CODE}</td>
    <td><strong>${o.OUTLET_NAME}</strong></td>
    <td style="font-size:12px">${o.LOCATION||'—'}</td>
    <td style="font-size:12px;color:var(--muted)">${o.GST_NUMBER||'—'}</td>
    <td style="font-size:12px">${o.CONTACT_PHONE||'—'}</td>
    <td style="color:var(--teal)">${o.total_rooms}</td>
    <td style="color:var(--purple)">${o.total_staff}</td>
    <td style="color:var(--gold);font-weight:700">₹${parseFloat(o.revenue_month||0).toLocaleString('en-IN')}</td>
    <td>${statusBadge(o.IS_ACTIVE==1?'active':'inactive')}</td>
    <td><div style="display:flex;gap:5px">
      <button class="btn btn-teal btn-sm btn-icon" onclick='openEdit(${JSON.stringify(o)})'><i class="fas fa-edit"></i></button>
    </div></td>
  </tr>`).join('');
}

function formHTML(o={}) {
  return `
    <div class="form-grid-2" style="padding:0">
      <div class="form-group"><label class="form-label">Outlet Code</label><input class="form-control" id="m-code" value="${o.OUTLET_CODE||''}"></div>
      <div class="form-group"><label class="form-label">Outlet Name</label><input class="form-control" id="m-name" value="${o.OUTLET_NAME||''}"></div>
      <div class="form-group"><label class="form-label">Location</label><input class="form-control" id="m-loc" value="${o.LOCATION||''}"></div>
      <div class="form-group"><label class="form-label">City</label><input class="form-control" id="m-city" value="${o.CITY||''}"></div>
      <div class="form-group"><label class="form-label">GST Number</label><input class="form-control" id="m-gst" value="${o.GST_NUMBER||''}"></div>
      <div class="form-group"><label class="form-label">Contact Phone</label><input class="form-control" id="m-phone" value="${o.CONTACT_PHONE||''}"></div>
      <div class="form-group"><label class="form-label">Email</label><input class="form-control" id="m-email" value="${o.CONTACT_EMAIL||''}"></div>
      <div class="form-group"><label class="form-label">WhatsApp</label><input class="form-control" id="m-wa" value="${o.WHATSAPP||''}"></div>
    </div>
    <div class="form-group"><label class="form-label">Address</label><input class="form-control" id="m-addr" value="${o.ADDRESS||''}"></div>`;
}

function openAdd() {
  showModal(`<div class="modal-header"><h3 class="modal-title">Add Outlet</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
    <div style="padding:22px;overflow-y:auto;max-height:65vh">${formHTML()}</div>
    <div class="modal-footer"><button class="btn btn-outline" onclick="closeModal()">Cancel</button><button class="btn btn-primary" onclick="save()"><i class="fas fa-check"></i> Save Outlet</button></div>`);
}
function openEdit(o) {
  showModal(`<div class="modal-header"><h3 class="modal-title">Edit Outlet</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
    <input type="hidden" id="m-id" value="${o.OUTLET_ID}">
    <div style="padding:22px;overflow-y:auto;max-height:65vh">${formHTML(o)}</div>
    <div class="modal-footer"><button class="btn btn-outline" onclick="closeModal()">Cancel</button><button class="btn btn-primary" onclick="save()"><i class="fas fa-check"></i> Update</button></div>`);
}
async function save() {
  const d = await apiCall('/api/outlets/index.php','POST',{
    outlet_id:     parseInt(document.getElementById('m-id')?.value)||0,
    outlet_code:   document.getElementById('m-code').value,
    outlet_name:   document.getElementById('m-name').value,
    location:      document.getElementById('m-loc').value,
    city:          document.getElementById('m-city').value,
    gst_number:    document.getElementById('m-gst').value,
    contact_phone: document.getElementById('m-phone').value,
    contact_email: document.getElementById('m-email').value,
    whatsapp:      document.getElementById('m-wa').value,
    address:       document.getElementById('m-addr').value,
    is_active:     1
  });
  if (d.success) { toast('Outlet saved','success'); closeModal(); load(); }
  else toast(d.error,'error');
}
load();
</script>
<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
