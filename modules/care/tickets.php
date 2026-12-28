<?php $pageTitle = 'Support Tickets'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <span class="card-title">🎫 Support Tickets</span>
        <div style="display:flex; gap:10px; flex-wrap:wrap">
            <select class="form-control" id="tk-status">
                <option value="">All Statuses</option>
                <option value="open">Open</option>
                <option value="in_progress">In Progress</option>
                <option value="resolved">Resolved</option>
                <option value="closed">Closed</option>
            </select>
            <select class="form-control" id="tk-priority">
                <option value="">All Priorities</option>
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
                <option value="urgent">Urgent</option>
            </select>
            <button class="btn btn-primary" onclick="tkLoad()"><i class="fas fa-sync"></i> Filter</button>
            <button class="btn btn-primary" style="background:#e11d48" onclick="tkNewTicket()"><i class="fas fa-plus"></i> New Ticket</button>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Ticket #</th>
                    <th>Customer</th>
                    <th>Subject</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Branch</th>
                    <th>Updated</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="tk-tbody"></tbody>
        </table>
    </div>
</div>

<style>
.tk-badge { display:inline-block; padding:3px 9px; border-radius:6px; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.3px; }
.tk-bubble { border-radius:12px; padding:10px 14px; margin-bottom:10px; font-size:13px; max-width:85%; }
.tk-bubble.customer { background:var(--surface2); }
.tk-bubble.staff { background:#eef2ff; margin-left:auto; }
.tk-bubble .who { font-size:10px; font-weight:700; text-transform:uppercase; color:var(--muted); margin-bottom:4px; }
.tk-bubble .when { font-size:10px; color:var(--muted); margin-top:4px; }
</style>

<script>
const TK_PRI_COLOR = { low:'#64748b', medium:'#d97706', high:'#dc2626', urgent:'#991b1b' };
const TK_STATUS_COLOR = { open:'#3b82f6', in_progress:'#d97706', resolved:'#16a34a', closed:'#64748b' };
const TK_STATUS_LABEL = { open:'Open', in_progress:'In Progress', resolved:'Resolved', closed:'Closed' };

async function tkLoad() {
    const status = document.getElementById('tk-status').value;
    const priority = document.getElementById('tk-priority').value;
    const d = await apiCall(`/api/tickets/index.php?status=${status}&priority=${priority}`);
    if (!d.success) return toast(d.error || 'Failed to load tickets', 'error');

    if (!d.tickets.length) {
        document.getElementById('tk-tbody').innerHTML = '<tr><td colspan="8" style="text-align:center; padding:30px; color:var(--muted)">No tickets found.</td></tr>';
        return;
    }

    document.getElementById('tk-tbody').innerHTML = d.tickets.map(t => `
        <tr style="cursor:pointer" onclick="tkOpen(${t.TICKET_ID})">
            <td style="font-weight:700; color:var(--primary)">${t.TICKET_NUMBER}</td>
            <td>
                <div style="font-weight:600">${t.customer_name}</div>
                <div style="font-size:11px; color:var(--muted)">${t.MOBILE}</div>
            </td>
            <td>${t.SUBJECT}${t.reply_count > 0 ? ` <span style="font-size:11px; color:var(--muted)">(${t.reply_count})</span>` : ''}</td>
            <td><span class="tk-badge" style="background:${TK_PRI_COLOR[t.PRIORITY]}22; color:${TK_PRI_COLOR[t.PRIORITY]}">${t.PRIORITY}</span></td>
            <td><span class="tk-badge" style="background:${TK_STATUS_COLOR[t.STATUS]}22; color:${TK_STATUS_COLOR[t.STATUS]}">${TK_STATUS_LABEL[t.STATUS]}</span></td>
            <td style="font-size:12px; color:var(--muted)">${t.OUTLET_NAME || '—'}</td>
            <td style="font-size:12px; color:var(--muted)">${new Date(t.UPDATED_AT.replace(' ', 'T')).toLocaleDateString('en-IN', {day:'2-digit', month:'short'})}</td>
            <td><i class="fas fa-chevron-right" style="color:var(--muted)"></i></td>
        </tr>
    `).join('');
}

// ── New Ticket (staff-logged) ────────────────────────
let tkNewCustId = null, tkSearchTimer = null;

function tkNewTicket() {
    tkNewCustId = null;
    showModal(`
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-plus"></i> New Ticket</h3>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div style="padding:20px">
            <div class="form-group" style="position:relative">
                <label class="form-label">Customer</label>
                <input class="form-control" id="tk-n-cust-q" placeholder="Search by name or mobile..." autocomplete="off" oninput="tkSearchCust(this.value)">
                <div id="tk-n-cust-dd" class="dropdown-menu" style="display:none; position:absolute; z-index:50; width:100%; max-height:200px; overflow-y:auto; background:var(--surface); border:1px solid var(--border); border-radius:8px"></div>
                <div style="font-size:11px; color:var(--muted); margin-top:4px">No match? <a href="javascript:void(0)" onclick="tkQuickAddCust()">Add new customer</a></div>
            </div>
            <div class="form-group">
                <label class="form-label">Priority</label>
                <select class="form-control" id="tk-n-priority">
                    <option value="low">Low</option>
                    <option value="medium" selected>Medium</option>
                    <option value="high">High</option>
                    <option value="urgent">Urgent</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Subject</label>
                <input class="form-control" id="tk-n-subject" placeholder="Briefly describe the issue">
            </div>
            <div class="form-group">
                <label class="form-label">Details</label>
                <textarea class="form-control" id="tk-n-description" style="min-height:80px" placeholder="What happened..."></textarea>
            </div>
            <button class="btn btn-primary" style="width:100%" onclick="tkSubmitNewTicket()"><i class="fas fa-save"></i> Create Ticket</button>
        </div>
    `);
}

function tkSearchCust(q) {
    clearTimeout(tkSearchTimer);
    tkNewCustId = null;
    const dd = document.getElementById('tk-n-cust-dd');
    if (q.length < 2) { dd.style.display = 'none'; return; }
    tkSearchTimer = setTimeout(async () => {
        const d = await apiCall('/api/customers/index.php?q=' + encodeURIComponent(q));
        if (!d.success || !d.customers.length) { dd.style.display = 'none'; return; }
        dd.style.display = 'block';
        dd.innerHTML = d.customers.map(c => `
            <div class="dropdown-item" style="padding:8px 10px; cursor:pointer" onmousedown="tkPickCust(${c.CUSTOMER_ID}, '${c.FULL_NAME.replace(/'/g, "\\'")}', '${c.MOBILE}')">
                <strong>${c.FULL_NAME}</strong> — ${c.MOBILE}
            </div>
        `).join('');
    }, 300);
}

function tkPickCust(id, name, mobile) {
    tkNewCustId = id;
    document.getElementById('tk-n-cust-q').value = `${name} (${mobile})`;
    document.getElementById('tk-n-cust-dd').style.display = 'none';
}

function tkQuickAddCust() {
    const q = document.getElementById('tk-n-cust-q').value.trim();
    const isPhone = /^\d{6,}$/.test(q);
    showModal(`
        <div class="modal-header">
            <h3 class="modal-title">Quick Add Customer</h3>
            <button class="modal-close" onclick="tkNewTicket()">✕</button>
        </div>
        <div style="padding:20px">
            <div class="form-group"><label class="form-label">Full Name *</label><input class="form-control" id="tk-qa-name" value="${isPhone ? '' : q}"></div>
            <div class="form-group"><label class="form-label">Mobile *</label><input class="form-control" id="tk-qa-mob" maxlength="10" value="${isPhone ? q.slice(0,10) : ''}" oninput="this.value=this.value.replace(/[^0-9]/g,'')"></div>
            <button class="btn btn-primary" style="width:100%" onclick="tkSaveQuickCust()"><i class="fas fa-save"></i> Add &amp; Continue</button>
        </div>
    `);
}

async function tkSaveQuickCust() {
    const full_name = document.getElementById('tk-qa-name').value.trim();
    const mobile = document.getElementById('tk-qa-mob').value.trim();
    if (!full_name || mobile.length !== 10) return toast('Name and valid 10-digit mobile required', 'error');
    const d = await apiCall('/api/customers/index.php', 'POST', { full_name, mobile });
    if (!d.success) return toast(d.error || 'Failed to add customer', 'error');
    tkNewTicket();
    tkPickCust(d.customer_id, full_name, mobile);
}

async function tkSubmitNewTicket() {
    const subject = document.getElementById('tk-n-subject').value.trim();
    const description = document.getElementById('tk-n-description').value.trim();
    const priority = document.getElementById('tk-n-priority').value;
    if (!tkNewCustId) return toast('Pick a customer first', 'warning');
    if (!subject || !description) return toast('Subject and details are required', 'warning');

    const d = await apiCall('/api/tickets/create_staff.php', 'POST', { customer_id: tkNewCustId, subject, description, priority });
    if (d.success) { toast(`Ticket ${d.ticket_number} created`, 'success'); closeModal(); tkLoad(); }
    else toast(d.error || 'Failed to create ticket', 'error');
}
// ────────────────────────────────────────────────────

async function tkOpen(ticketId) {
    const d = await apiCall(`/api/tickets/index.php?ticket_id=${ticketId}`);
    if (!d.success) return toast(d.error || 'Failed to load ticket', 'error');
    const t = d.ticket;

    showModal(`
        <div class="modal-header">
            <h3 class="modal-title">🎫 ${t.TICKET_NUMBER}</h3>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div style="padding:20px; max-height:75vh; overflow-y:auto">
            <div style="display:flex; gap:10px; margin-bottom:14px; flex-wrap:wrap">
                <select class="form-control" id="tk-d-status" style="width:auto">
                    ${Object.entries(TK_STATUS_LABEL).map(([k,v]) => `<option value="${k}" ${k===t.STATUS?'selected':''}>${v}</option>`).join('')}
                </select>
                <select class="form-control" id="tk-d-priority" style="width:auto">
                    ${Object.keys(TK_PRI_COLOR).map(k => `<option value="${k}" ${k===t.PRIORITY?'selected':''}>${k.charAt(0).toUpperCase()+k.slice(1)}</option>`).join('')}
                </select>
                <button class="btn btn-outline btn-sm" onclick="tkSaveMeta(${t.TICKET_ID})"><i class="fas fa-save"></i> Update</button>
            </div>

            <div style="font-size:12px; color:var(--muted); margin-bottom:4px">
                ${t.customer_name} · ${t.MOBILE} ${t.OUTLET_NAME ? '· ' + t.OUTLET_NAME : ''}
                ${t.INVOICE_ID ? ` · Invoice #${t.INVOICE_ID}` : ''}${t.BOOKING_ID ? ` · Booking #${t.BOOKING_ID}` : ''}
            </div>
            <div style="font-weight:700; font-size:15px; margin:6px 0">${t.SUBJECT}</div>
            <div style="font-size:13px; color:var(--muted); white-space:pre-wrap; padding-bottom:14px; margin-bottom:14px; border-bottom:1px solid var(--surface2)">${t.DESCRIPTION}</div>

            <div id="tk-thread">
                ${t.replies.map(r => `
                    <div class="tk-bubble ${r.AUTHOR_TYPE}">
                        <div class="who">${r.AUTHOR_TYPE === 'staff' ? (r.staff_name || 'Staff') : t.customer_name}</div>
                        ${r.MESSAGE}
                        <div class="when">${new Date(r.CREATED_AT.replace(' ', 'T')).toLocaleString('en-IN', {day:'2-digit', month:'short', hour:'2-digit', minute:'2-digit'})}</div>
                    </div>
                `).join('') || '<p style="color:var(--muted); font-size:13px">No replies yet.</p>'}
            </div>

            <div style="margin-top:14px">
                <textarea class="form-control" id="tk-reply-msg" placeholder="Reply to customer..." style="min-height:70px; margin-bottom:10px"></textarea>
                <button class="btn btn-primary" style="width:100%" onclick="tkSendReply(${t.TICKET_ID})"><i class="fas fa-paper-plane"></i> Send Reply</button>
            </div>
        </div>
    `);
}

async function tkSaveMeta(ticketId) {
    const status = document.getElementById('tk-d-status').value;
    const priority = document.getElementById('tk-d-priority').value;
    const d = await apiCall('/api/tickets/update.php', 'POST', { ticket_id: ticketId, status, priority });
    if (d.success) { toast('Ticket updated', 'success'); closeModal(); tkLoad(); }
    else toast(d.error || 'Failed to update', 'error');
}

async function tkSendReply(ticketId) {
    const msg = document.getElementById('tk-reply-msg').value.trim();
    if (!msg) return toast('Type a reply first', 'warning');
    const d = await apiCall('/api/tickets/staff_reply.php', 'POST', { ticket_id: ticketId, message: msg });
    if (d.success) { toast('Reply sent', 'success'); tkOpen(ticketId); tkLoad(); }
    else toast(d.error || 'Failed to send reply', 'error');
}

tkLoad();
</script>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
