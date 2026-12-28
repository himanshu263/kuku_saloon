<?php $pageTitle = 'Inventory Masters'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:25px">
    <h2 style="font-family:'Playfair Display',serif; color:var(--primary); margin:0">Inventory Masters</h2>
    <a href="stock.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Stock</a>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:20px">
    <!-- HSN MASTER -->
    <div class="card">
        <div class="card-header"><span class="card-title">🔢 HSN & GST Master</span><button class="btn btn-sm btn-primary" onclick="openAdd('hsn')">+ Add</button></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>HSN</th><th>GST %</th><th>Description</th><th>Actions</th></tr></thead>
                <tbody id="hsn-tbody"></tbody>
            </table>
        </div>
    </div>

    <!-- BRAND MASTER -->
    <div class="card">
        <div class="card-header"><span class="card-title">🏷️ Brand Master</span><button class="btn btn-sm btn-primary" onclick="openAdd('brand')">+ Add</button></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Brand Name</th><th>Actions</th></tr></thead>
                <tbody id="brand-tbody"></tbody>
            </table>
        </div>
    </div>

    <!-- CATEGORY MASTER -->
    <div class="card">
        <div class="card-header"><span class="card-title">📁 Category Master</span><button class="btn btn-sm btn-primary" onclick="openAdd('category')">+ Add</button></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Category Name</th><th>Actions</th></tr></thead>
                <tbody id="cat-tbody"></tbody>
            </table>
        </div>
    </div>
</div>

<script>
async function load() {
    const [h, b, c] = await Promise.all([
        apiCall('/api/inventory/masters.php?type=hsn'),
        apiCall('/api/inventory/masters.php?type=brands'),
        apiCall('/api/inventory/masters.php?type=categories')
    ]);

    if (h.success) {
        document.getElementById('hsn-tbody').innerHTML = h.data.map(x => `
            <tr>
                <td><strong>${x.HSN_CODE}</strong></td>
                <td>${x.GST_RATE}%</td>
                <td style="font-size:12px; color:var(--muted)">${x.DESCRIPTION || '-'}</td>
                <td><button class="btn btn-outline btn-sm" onclick="del('hsn', '${x.HSN_CODE}')"><i class="fas fa-trash"></i></button></td>
            </tr>
        `).join('');
    }

    if (b.success) {
        document.getElementById('brand-tbody').innerHTML = b.data.map(x => `
            <tr>
                <td><strong>${x.BRAND_NAME}</strong></td>
                <td><button class="btn btn-outline btn-sm" onclick="del('brand', ${x.BRAND_ID})"><i class="fas fa-trash"></i></button></td>
            </tr>
        `).join('');
    }

    if (c.success) {
        document.getElementById('cat-tbody').innerHTML = c.data.map(x => `
            <tr>
                <td><strong>${x.CAT_NAME}</strong></td>
                <td><button class="btn btn-outline btn-sm" onclick="del('category', ${x.CAT_ID})"><i class="fas fa-trash"></i></button></td>
            </tr>
        `).join('');
    }
}

function openAdd(type) {
    let html = '';
    if (type === 'hsn') {
        html = `
            <div class="form-group"><label class="form-label">HSN Code</label><input class="form-control" id="m-code"></div>
            <div class="form-group"><label class="form-label">GST Rate (%)</label><input class="form-control" id="m-gst" type="number" value="18"></div>
            <div class="form-group"><label class="form-label">Description</label><input class="form-control" id="m-desc"></div>
        `;
    } else {
        html = `<div class="form-group"><label class="form-label">Name</label><input class="form-control" id="m-name"></div>`;
    }

    showModal(`
        <div class="modal-header"><h3 class="modal-title">Add ${type.toUpperCase()}</h3><button class="modal-close" onclick="closeModal()">✕</button></div>
        <div style="padding:20px">${html}</div>
        <div class="modal-footer"><button class="btn btn-primary" onclick="save('${type}')">Save</button></div>
    `);
}

async function save(type) {
    const payload = { type: type };
    if (type === 'hsn') {
        payload.code = document.getElementById('m-code').value;
        payload.gst = document.getElementById('m-gst').value;
        payload.desc = document.getElementById('m-desc').value;
    } else {
        payload.name = document.getElementById('m-name').value;
    }

    const d = await apiCall('/api/inventory/masters_save.php', 'POST', payload);
    if (d.success) { toast('Master updated', 'success'); closeModal(); load(); }
    else toast(d.error, 'error');
}

async function del(type, id) {
    if (!confirm('Are you sure?')) return;
    const d = await apiCall('/api/inventory/masters_save.php', 'DELETE', { type, id });
    if (d.success) load();
}

load();
</script>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
