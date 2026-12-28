<?php
$pageTitle = 'Bookings';
include dirname(__DIR__, 2) . '/admin/_header.php';

$outlet = $pdo->prepare("SELECT * FROM outlets WHERE OUTLET_ID = ?");
$outlet->execute([$_SESSION['outlet_id'] ?: 1]);
$settings = $outlet->fetch();

$openTime  = $settings['OPENING_TIME']  ?? '09:00:00';
$closeTime = $settings['CLOSING_TIME']  ?? '21:00:00';
$startHour = (int)substr($openTime,  0, 2);
$endHour   = (int)substr($closeTime, 0, 2);
$totalHours = $endHour - $startHour;
?>

<script>
window.SALON_SETTINGS = {
    startHour:  <?= $startHour ?>,
    endHour:    <?= $endHour ?>,
    totalHours: <?= $totalHours ?>,
    outletId:   <?= $_SESSION['outlet_id'] ?: 1 ?>,
    isOwner:    <?= isAdminOrAbove($_SESSION) ? 'true' : 'false' ?>
};
</script>

<!-- HEADER -->
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
    <h2 style="font-family:'Playfair Display',serif;color:var(--primary);margin:0">📅 Appointment Sheet</h2>
    <div style="display:flex;align-items:center;gap:12px">
        <div class="date-nav">
            <button class="date-nav-btn" onclick="changeDate(-1)"><i class="fas fa-chevron-left"></i></button>
            <input type="date" id="list-date" class="date-input" onchange="loadResources()">
            <button class="date-nav-btn" onclick="changeDate(1)"><i class="fas fa-chevron-right"></i></button>
        </div>
        <button class="btn btn-primary" onclick="openBookingModal()">
            <i class="fas fa-plus"></i> New Appointment
        </button>
    </div>
</div>

<!-- FULL HEIGHT BOOKING SHEET -->
<div class="booking-sheet-container" style="height:calc(100vh - 140px)">
    <div id="calendar-view" class="cal-view"></div>
</div>

<!-- CONTEXT MENU -->
<div id="context-menu" class="lux-context-menu">
    <div class="cm-header">Appointment Actions</div>
    <div class="cm-item" id="cm-new"     onclick="onContextNew()"><i class="fas fa-plus"></i> New Booking</div>
    <div class="cm-item" id="cm-checkin" onclick="onContextStatus('checked_in')"><i class="fas fa-user-check"></i> Mark Checked-In</div>
    <div class="cm-item" id="cm-start"   onclick="onContextStatus('ongoing')"><i class="fas fa-play"></i> Start Service</div>
    <div class="cm-item" id="cm-bill"    onclick="onContextBill()"><i class="fas fa-file-invoice-dollar"></i> Generate Invoice</div>
    <div class="cm-divider"></div>
    <div class="cm-item cm-danger" id="cm-cancel" onclick="onContextStatus('cancelled')"><i class="fas fa-calendar-times"></i> Cancel Booking</div>
</div>

<script>
let therapists = [], bookings = [], services = [], rosterToday = [];
let currentContext = { x:0, y:0, sid:null, time:null, bid:null, status:null };

async function loadResources() {
    try {
        const date = document.getElementById('list-date').value || new Date().toISOString().split('T')[0];
        if (!document.getElementById('list-date').value) document.getElementById('list-date').value = date;
        const outletId = window.SALON_SETTINGS.outletId;

        const [dEmp, dServ, dBook, dRos] = await Promise.all([
            apiCall(`/api/employees/index.php?role=therapist&date=${date}&outlet_id=${outletId}`),
            apiCall('/api/services/index.php'),
            apiCall(`/api/bookings/index.php?date=${date}&outlet_id=${outletId}`),
            apiCall(`/api/employees/roster.php?date=${date}`)
        ]);

        therapists  = dEmp.employees  || [];
        therapists.sort((a,b) => (a.in_time||'99:99').localeCompare(b.in_time||'99:99'));
        services    = dServ.services   || [];
        bookings    = dBook.bookings   || [];
        rosterToday = dRos.roster      || [];

        renderCalendar();
        setTimeout(scrollToCurrentTime, 300);
    } catch(err) { console.error(err); }
}

function renderCalendar() {
    const container = document.getElementById('calendar-view');
    const { startHour, totalHours } = window.SALON_SETTINGS;

    if (!therapists.length) {
        container.innerHTML = `<div class="empty-state"><i class="fas fa-user-clock"></i><p>No therapists scheduled for this date.</p></div>`;
        return;
    }

    container.innerHTML = `
        <div class="cal-header">
            <div class="cal-time-col-header">TIME</div>
            <div class="cal-staff-row" id="cal-staff-row">
                ${therapists.map(t => {
                    const initials = (t.EMP_NAME||'??').split(' ').map(n=>n[0]).join('').slice(0,2).toUpperCase();
                    const isOff = rosterToday.some(r => r.EMP_ID == t.EMP_ID);
                    const isOnline = !!t.in_time && !isOff;
                    let statusText = isOnline ? 'Since ' + t.in_time.slice(0,5) : 'Not Checked In';
                    if (isOff) statusText = '<span style="color:var(--red);font-weight:800">WEEKLY OFF</span>';
                    return `<div class="cal-staff-header ${isOff?'staff-off':''}">
                        <div class="staff-header-content">
                            <div class="staff-av ${isOnline?'online':''}">${initials}</div>
                            <div class="staff-info">
                                <div class="staff-name">${t.EMP_NAME}${t.DESIGNATION?`<small style="font-size:10px;color:var(--muted);display:block">(${t.DESIGNATION})</small>`:''}</div>
                                <div class="staff-status">${statusText}</div>
                            </div>
                        </div>
                    </div>`;
                }).join('')}
            </div>
        </div>
        <div class="cal-body" id="cal-body" onscroll="syncHeaderScroll(this)" oncontextmenu="handleGlobalContextMenu(event)">
            <div class="cal-time-col" style="height:${totalHours*80+40}px">
                ${Array.from({length:totalHours+1}).map((_,i)=>{
                    const h = i+startHour;
                    const d = h>12?(h-12)+' PM':(h===12?'12 PM':h+' AM');
                    return `<div class="time-slot-label"><span>${d}</span></div>`;
                }).join('')}
            </div>
            <div class="cal-grid-area" style="height:${totalHours*80+40}px">
                <div id="now-line" class="cal-now-line"></div>
                ${therapists.map(t => {
                    const isOff = rosterToday.some(r => r.EMP_ID == t.EMP_ID);
                    return `<div class="cal-staff-column ${isOff?'col-off':''}" data-sid="${t.EMP_ID}" oncontextmenu="handleColContextMenu(event,${t.EMP_ID})">
                        ${isOff?'<div class="off-overlay">OFF</div>':''}
                        ${renderBookingsForStaff(t.EMP_ID)}
                    </div>`;
                }).join('')}
            </div>
        </div>`;
    updateNowLine();
}

function syncHeaderScroll(body) {
    const h = document.getElementById('cal-staff-row');
    if (h) h.scrollLeft = body.scrollLeft;
}

function renderBookingsForStaff(sid) {
    const { startHour } = window.SALON_SETTINGS;
    let items = [];
    bookings.forEach(b => {
        b.items.forEach(it => {
            if (it.THERAPIST_ID == sid)
                items.push({...it, customer_name:b.customer_name, customer_mobile:b.customer_mobile, booking_status:b.STATUS, START_TIME:b.START_TIME});
        });
    });
    return items.map(it => {
        const [h,m] = it.START_TIME ? it.START_TIME.split(':').map(Number) : [startHour,0];
        const top    = ((h-startHour)*80) + (m/60*80);
        const height = (it.DURATION||60)/60*80;
        const status = (it.STATUS==='booked'?it.booking_status:it.STATUS).toLowerCase();
        return `<div class="booking-card bcard-${status}" style="top:${top}px;height:${height}px"
            oncontextmenu="handleBookingContextMenu(event,${it.BOOKING_ID},'${it.booking_status}')"
            onclick="event.stopPropagation();openBookingModal({booking_id:${it.BOOKING_ID}})">
            <div class="bc-time">${h.toString().padStart(2,'0')}:${m.toString().padStart(2,'0')} • ${it.DURATION}m</div>
            <div class="bc-name">${it.customer_name}${window.SALON_SETTINGS.isOwner?` <span class="bc-mobile-inline">${it.customer_mobile||''}</span>`:''}</div>
            <div class="bc-service">${it.SERVICE_NAME}</div>
        </div>`;
    }).join('');
}

function scrollToCurrentTime() {
    const body = document.getElementById('cal-body');
    if (!body) return;
    const now = new Date(), h = now.getHours();
    const { startHour, endHour } = window.SALON_SETTINGS;
    if (h >= startHour && h <= endHour)
        body.scrollTo({ top:(h-startHour)*80-60, behavior:'smooth' });
}

function handleGlobalContextMenu(e) { e.preventDefault(); }

function handleColContextMenu(e, sid) {
    e.preventDefault(); e.stopPropagation();
    const { startHour } = window.SALON_SETTINGS;
    const rect = e.currentTarget.getBoundingClientRect();
    const y = e.clientY - rect.top;
    const totalMinutes = (y/120)*60;
    const h = Math.floor(totalMinutes/60)+startHour;
    const m = Math.round((totalMinutes%60)/15)*15;
    currentContext = { x:e.clientX, y:e.clientY, sid, time:`${h.toString().padStart(2,'0')}:${m.toString().padStart(2,'0')}`, bid:null, status:null };
    showContextMenu('new');
}

function handleBookingContextMenu(e, bid, status) {
    e.preventDefault(); e.stopPropagation();
    currentContext = { x:e.clientX, y:e.clientY, bid, status };
    showContextMenu(status);
}

function showContextMenu(mode) {
    const menu = document.getElementById('context-menu');
    menu.style.left = Math.min(currentContext.x, window.innerWidth-220)+'px';
    menu.style.top  = Math.min(currentContext.y, window.innerHeight-300)+'px';
    menu.style.display = 'block';
    document.getElementById('cm-new').style.display     = mode==='new'?'flex':'none';
    document.getElementById('cm-checkin').style.display = mode==='confirmed'?'flex':'none';
    document.getElementById('cm-start').style.display   = mode==='checked_in'?'flex':'none';
    document.getElementById('cm-bill').style.display    = (mode==='checked_in'||mode==='ongoing')?'flex':'none';
    document.getElementById('cm-cancel').style.display  = (mode!=='new'&&mode!=='completed'&&mode!=='cancelled')?'flex':'none';
}

window.addEventListener('click', () => { const m=document.getElementById('context-menu'); if(m) m.style.display='none'; });

function onContextNew()            { openBookingModal({ staffId:currentContext.sid, time:currentContext.time }); }
function onContextBill()           { location.href=`billing.php?booking_id=${currentContext.bid}`; }
async function onContextStatus(st) {
    const d = await apiCall('/api/bookings/index.php','PATCH',{booking_id:currentContext.bid,status:st});
    if (d.success) { toast(`Appointment ${st.replace('_',' ')}`,'success'); loadResources(); }
}

async function openBookingModal(data={}) {
    let bookingData = null;
    if (data.booking_id) {
        const d = await apiCall(`/api/bookings/index.php?booking_id=${data.booking_id}`);
        if (d.success && d.bookings.length) bookingData = d.bookings[0];
    }
    showModal(`
        <div class="modal-header">
            <div>
                <h3 class="modal-title">${data.booking_id?'Edit':'New'} Appointment</h3>
                <p style="font-size:12px;color:var(--muted);margin:0">Fill in the details to reserve a slot.</p>
            </div>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div style="padding:24px;max-height:85vh;overflow-y:auto">
            <input type="hidden" id="m-booking-id" value="${data.booking_id||''}">
            <div class="form-group">
                <label class="form-label">Client Details</label>
                <div style="position:relative">
                    <i class="fas fa-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted)"></i>
                    <input class="form-control" id="m-cust" style="padding-left:35px" placeholder="Search by name or mobile..."
                           oninput="searchCustomer(this.value)" autocomplete="off"
                           value="${bookingData?bookingData.customer_name+' ('+bookingData.customer_mobile+')':''}">
                    <div id="m-cust-results" class="results-dropdown"></div>
                </div>
                <input type="hidden" id="m-cust-id" value="${bookingData?bookingData.CUSTOMER_ID:''}">
            </div>
            <div id="m-new-cust-fields" style="display:none;background:var(--bg);padding:16px;border-radius:14px;margin-bottom:20px;border:1px dashed var(--primary)">
                <div style="font-size:11px;color:var(--primary);font-weight:800;text-transform:uppercase;letter-spacing:1px;margin-bottom:12px">Register New Client</div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div class="form-group"><label class="form-label">Full Name</label><input class="form-control" id="m-new-name"></div>
                    <div class="form-group"><label class="form-label">Mobile</label><input class="form-control" id="m-new-mobile"></div>
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;margin-bottom:20px">
                <div class="form-group"><label class="form-label">Date</label>
                    <input class="form-control" type="date" id="m-date" value="${bookingData?bookingData.BOOKING_DATE:document.getElementById('list-date').value}">
                </div>
                <div class="form-group"><label class="form-label">Time</label>
                    <input class="form-control" type="time" id="m-time" value="${bookingData?bookingData.START_TIME.slice(0,5):(data.time||'09:00')}">
                </div>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px">
                <div class="form-label" style="margin:0">Services & Specialists</div>
                <button class="btn btn-outline btn-sm" onclick="addServiceRow()"><i class="fas fa-plus"></i> Add Service</button>
            </div>
            <div id="m-services-container"></div>
            <div class="form-group"><label class="form-label">Notes</label>
                <textarea class="form-control" id="m-notes" rows="2">${bookingData?bookingData.NOTES:''}</textarea>
            </div>
            <button class="btn btn-primary" style="width:100%;justify-content:center;padding:16px;font-size:16px;margin-top:10px" onclick="saveBooking()">
                <i class="fas fa-check-circle"></i> ${data.booking_id?'Update':'Confirm'} Appointment
            </button>
        </div>`);

    if (bookingData && bookingData.items.length)
        bookingData.items.forEach(item => addServiceRow(item.THERAPIST_ID, item));
    else
        addServiceRow(data.staffId);
}

function addServiceRow(staffId=null, itemData=null) {
    const container = document.getElementById('m-services-container');
    const row = document.createElement('div');
    row.className = 'svc-row-lux';
    row.innerHTML = `
        <button class="btn-remove-svc" onclick="this.parentElement.remove()">✕</button>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
            <div class="form-group"><label class="form-label">Service</label>
                <select class="form-control m-svc-select" onchange="onSvcChange(this)">
                    <option value="">Select Service</option>
                    ${services.map(s=>`<option value="${s.SERVICE_ID}" data-price="${s.PRICE}" ${itemData&&itemData.SERVICE_ID==s.SERVICE_ID?'selected':''}>${s.SERVICE_NAME}</option>`).join('')}
                </select>
            </div>
            <div class="form-group"><label class="form-label">Specialist</label>
                <select class="form-control m-staff-select">
                    <option value="">Any Specialist</option>
                    ${therapists.map(t=>`<option value="${t.EMP_ID}" ${staffId==t.EMP_ID?'selected':(itemData&&itemData.THERAPIST_ID==t.EMP_ID?'selected':'')}>${t.EMP_NAME}</option>`).join('')}
                </select>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:10px">
            <div class="form-group"><label class="form-label">Price (₹)</label>
                <input class="form-control m-price" type="number" readonly style="background:var(--surface2)" value="${itemData?itemData.PRICE:''}">
            </div>
            <div class="form-group"><label class="form-label">Duration (Min)</label>
                <input class="form-control m-duration" type="number" value="${itemData?itemData.DURATION:'60'}">
            </div>
        </div>`;
    container.appendChild(row);
}

function onSvcChange(select) {
    select.closest('.svc-row-lux').querySelector('.m-price').value = select.options[select.selectedIndex].dataset.price;
}

async function saveBooking() {
    const bid   = document.getElementById('m-booking-id').value;
    let cid     = document.getElementById('m-cust-id').value;
    const date  = document.getElementById('m-date').value;
    const time  = document.getElementById('m-time').value;
    const notes = document.getElementById('m-notes').value;

    if (!cid) {
        const nm = document.getElementById('m-new-name').value;
        const mb = document.getElementById('m-new-mobile').value;
        if (nm && mb) {
            const r = await apiCall('/api/customers/index.php','POST',{full_name:nm,mobile:mb});
            if (r.success) cid = r.customer_id; else return toast(r.error||'Failed','error');
        }
    }

    const items = [];
    document.querySelectorAll('.svc-row-lux').forEach(row => {
        const sid = row.querySelector('.m-svc-select').value;
        const eid = row.querySelector('.m-staff-select').value;
        const price = row.querySelector('.m-price').value;
        const duration = row.querySelector('.m-duration').value;
        if (sid) items.push({service_id:sid,therapist_id:eid,price,duration});
    });

    if (!cid||!items.length) return toast('Select client and service','warning');
    const d = await apiCall('/api/bookings/index.php', bid?'PUT':'POST', {booking_id:bid,customer_id:cid,date,start_time:time,notes,items,outlet_id:window.SALON_SETTINGS.outletId});
    if (d.success) { toast(bid?'Updated!':'Confirmed!','success'); closeModal(); loadResources(); }
    else toast(d.error||'Save failed','error');
}

let searchTimer;
function searchCustomer(q) {
    clearTimeout(searchTimer);
    const results = document.getElementById('m-cust-results');
    if (q.length < 2) { results.style.display='none'; return; }
    searchTimer = setTimeout(async () => {
        const d = await apiCall(`/api/customers/index.php?q=${q}`);
        results.style.display = 'block';
        let html = (d.customers||[]).map(c=>`
            <div class="dropdown-item" onclick="selectCust(${c.CUSTOMER_ID},'${c.FULL_NAME}','${c.MOBILE}')">
                <div style="font-weight:700">${c.FULL_NAME}</div>
                <div style="font-size:11px;color:var(--muted)">${c.MOBILE}</div>
            </div>`).join('');
        html += `<div class="dropdown-item add-new-btn" onclick="prepareNewCust('${q}')"><i class="fas fa-plus-circle"></i> Add "${q}"</div>`;
        results.innerHTML = html;
    }, 300);
}

function selectCust(id, name, mobile) {
    document.getElementById('m-cust-id').value = id;
    document.getElementById('m-cust').value = `${name} (${mobile})`;
    document.getElementById('m-cust-results').style.display = 'none';
    document.getElementById('m-new-cust-fields').style.display = 'none';
}

function prepareNewCust(q) {
    document.getElementById('m-cust-id').value = '';
    document.getElementById('m-cust').value = 'NEW: '+q;
    document.getElementById('m-cust-results').style.display = 'none';
    document.getElementById('m-new-cust-fields').style.display = 'block';
    const isNum = /^\d+$/.test(q);
    if (isNum) { document.getElementById('m-new-mobile').value=q; document.getElementById('m-new-name').focus(); }
    else { document.getElementById('m-new-name').value=q; document.getElementById('m-new-mobile').focus(); }
}

function changeDate(days) {
    const p = document.getElementById('list-date');
    const dt = new Date(p.value); dt.setDate(dt.getDate()+days);
    p.value = dt.toISOString().split('T')[0]; loadResources();
}

function updateNowLine() {
    const line = document.getElementById('now-line');
    if (!line) return;
    const now=new Date(), h=now.getHours(), m=now.getMinutes();
    const {startHour,endHour} = window.SALON_SETTINGS;
    if (h<startHour||h>endHour) { line.style.display='none'; return; }
    line.style.display = 'block';
    line.style.top = ((h-startHour)*80+(m/60*80))+'px';
}

document.addEventListener('DOMContentLoaded', () => {
    loadResources();
    setInterval(updateNowLine, 60000);
});
</script>

<style>
.booking-sheet-container{background:var(--surface);border-radius:20px;border:1px solid var(--border);overflow:hidden;box-shadow:var(--shadow);display:flex;flex-direction:column}
.cal-view{display:flex;flex-direction:column;height:100%;position:relative}
.cal-header{display:flex;background:var(--surface2);border-bottom:2px solid var(--border);z-index:10;position:sticky;top:0}
.cal-time-col-header{width:80px;min-width:80px;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;color:var(--muted);letter-spacing:1px;border-right:1px solid var(--border);background:var(--surface2)}
.cal-staff-row{flex:1;display:flex;overflow-x:hidden;scrollbar-width:none}
.cal-staff-row::-webkit-scrollbar{display:none}
.cal-staff-header{min-width:150px;flex:1;padding:10px 8px;border-right:1px solid var(--border);display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;background:var(--surface2)}
.staff-header-content{display:flex;flex-direction:column;align-items:center;gap:5px;width:100%}
.staff-av{width:32px;height:32px;font-size:11px;border-radius:10px;background:var(--surface);display:flex;align-items:center;justify-content:center;font-weight:800;color:var(--primary);border:1px solid var(--border);position:relative;box-shadow:var(--shadow-sm)}
.staff-av.online::after{content:'';position:absolute;bottom:-2px;right:-2px;width:8px;height:8px;background:var(--green,#22c55e);border-radius:50%;border:1.5px solid var(--surface)}
.staff-name{font-size:13px;font-weight:800;color:var(--text);white-space:normal;word-wrap:break-word;line-height:1.2;max-width:100%}
.staff-status{font-size:10px;color:var(--muted);margin-top:2px}
.cal-body{display:flex;flex:1;overflow:auto;position:relative}
.cal-time-col{width:80px;min-width:80px;background:var(--surface);position:sticky;left:0;z-index:5;border-right:1px solid var(--border)}
.time-slot-label{height:80px;display:flex;align-items:start;justify-content:center;padding-top:10px;border-bottom:1px solid var(--border)}
.time-slot-label span{font-size:10px;font-weight:700;color:var(--muted);background:var(--surface);padding:2px 5px;border-radius:5px}
.cal-grid-area{flex:1;display:flex;position:relative;background-color:var(--surface);background-image:linear-gradient(var(--border) 1px,transparent 1px);background-size:100% 40px;background-repeat:repeat-y}
.cal-staff-column{min-width:150px;flex:1;border-right:1px solid var(--border);position:relative;height:100%;background:transparent}
.cal-now-line{position:absolute;left:0;right:0;height:2px;background:var(--gold);z-index:8;pointer-events:none}
.cal-now-line::before{content:'';position:absolute;left:-4px;top:-4px;width:10px;height:10px;background:var(--gold);border-radius:50%;box-shadow:0 0 10px var(--gold)}
.booking-card{position:absolute;left:8px;right:8px;border-radius:12px;padding:10px;border-left:4px solid var(--primary);box-shadow:var(--shadow-sm);overflow:hidden;cursor:pointer;transition:all .2s;z-index:2;display:flex;flex-direction:column;gap:4px}
.booking-card:hover{transform:translateY(-2px);box-shadow:var(--shadow);z-index:10}
.bcard-confirmed{background:rgba(197,160,89,.1);border-color:var(--gold)}
.bcard-checked_in{background:rgba(59,130,246,.1);border-color:#3b82f6}
.bcard-ongoing{background:rgba(16,185,129,.1);border-color:var(--green)}
.bcard-completed{background:var(--surface2);border-color:var(--text-muted);opacity:.7}
.bcard-cancelled{background:rgba(239,68,68,.05);border-color:var(--red);opacity:.5;text-decoration:line-through}
.bc-time{font-size:10px;font-weight:800;color:var(--primary);opacity:.8}
.bc-name{font-size:12px;font-weight:800;color:var(--text)}
.bc-mobile-inline{font-size:10px;font-weight:600;color:var(--muted)}
.bc-service{font-size:11px;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.staff-off{opacity:.6}
.col-off{background:rgba(239,68,68,.03)!important;position:relative}
.off-overlay{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%) rotate(-15deg);font-size:48px;font-weight:900;color:rgba(239,68,68,.1);letter-spacing:10px;pointer-events:none;z-index:1}
.lux-context-menu{position:fixed;z-index:1000;background:var(--surface);border:1px solid var(--border);border-radius:14px;box-shadow:var(--shadow-lg);width:200px;padding:8px;display:none}
.cm-header{padding:8px 12px;font-size:10px;font-weight:800;color:var(--muted);text-transform:uppercase;letter-spacing:1px;border-bottom:1px solid var(--border);margin-bottom:4px}
.cm-item{display:flex;align-items:center;gap:10px;padding:10px 12px;font-size:13px;color:var(--text);border-radius:8px;cursor:pointer;transition:.2s}
.cm-item:hover{background:var(--surface2);color:var(--primary)}
.cm-item.cm-danger:hover{background:rgba(239,68,68,.1);color:var(--red)}
.cm-divider{height:1px;background:var(--border);margin:4px 0}
.svc-row-lux{background:var(--surface2);padding:15px;border-radius:14px;position:relative;margin-bottom:15px;border:1px solid var(--border)}
.btn-remove-svc{position:absolute;top:-8px;right:-8px;width:24px;height:24px;border-radius:50%;background:var(--red);color:#fff;border:2px solid var(--surface);display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:10px;z-index:5}
.date-nav{display:flex;background:var(--surface2);padding:4px;border-radius:14px;border:1px solid var(--border)}
.date-nav-btn{width:32px;height:32px;border-radius:10px;border:none;background:transparent;color:var(--text);cursor:pointer;transition:.2s}
.date-nav-btn:hover{background:var(--surface);color:var(--primary)}
.date-input{background:transparent;border:none;font-weight:700;color:var(--text);font-family:inherit;padding:0 10px;width:130px;outline:none}
.empty-state{display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;color:var(--muted);gap:15px}
.empty-state i{font-size:64px;opacity:.1}
.add-new-btn{color:var(--primary);font-weight:700;border-top:1px solid var(--border);margin-top:4px}
.results-dropdown{position:absolute;top:100%;left:0;right:0;background:var(--surface);border:1px solid var(--border);border-radius:12px;margin-top:5px;box-shadow:var(--shadow-lg);z-index:100;max-height:250px;overflow-y:auto;display:none}
.dropdown-item{padding:12px 16px;border-bottom:1px solid var(--surface2);cursor:pointer;transition:background .2s}
.dropdown-item:last-child{border-bottom:none}
.dropdown-item:hover{background:var(--primary-light)}
</style>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
