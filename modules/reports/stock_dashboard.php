<?php $pageTitle = 'Stock Dashboard'; include dirname(__DIR__, 2) . '/admin/_header.php'; ?>

<div class="card">
    <div class="card-header">
        <span class="card-title">📦 Stock Summary Dashboard</span>
        <div style="display:flex; gap:10px">
            <input type="text" class="search-input" id="stock-search" placeholder="🔍 Search Barcode or Item..." oninput="filterStock()">
            <button class="btn btn-primary" onclick="loadStock()"><i class="fas fa-sync"></i> Refresh</button>
        </div>
    </div>
    <div class="table-wrap">
        <table id="stock-table">
            <thead>
                <tr>
                    <th>Item Name</th>
                    <th>Barcode</th>
                    <th style="text-align:center">Opening</th>
                    <th style="text-align:center">Purchase</th>
                    <th style="text-align:center">Issue</th>
                    <th style="text-align:center">Current Stock</th>
                    <th style="text-align:center">Status</th>
                </tr>
            </thead>
            <tbody id="stock-tbody">
                <tr><td colspan="7" style="text-align:center; padding:50px">Loading stock data...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<script>
let stockData = [];

async function loadStock() {
    const d = await apiCall('/api/inventory/stock_summary.php');
    if (!d.success) return;
    stockData = d.items;
    renderStock(stockData);
}

function renderStock(data) {
    const tbody = document.getElementById('stock-tbody');
    if (!data.length) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:50px">No items found</td></tr>';
        return;
    }

    tbody.innerHTML = data.map(item => {
        const isLow = parseFloat(item.current_stock) <= parseFloat(item.MIN_STOCK_LEVEL);
        const statusClass = isLow ? 'badge bg-red' : 'badge bg-green';
        const statusText = isLow ? 'LOW STOCK' : 'HEALTHY';

        return `
            <tr onclick="viewLedger(${item.ITEM_ID})" style="cursor:pointer">
                <td>
                    <div style="font-weight:700">${item.ITEM_NAME}</div>
                    <div style="font-size:11px; color:var(--muted)">${item.CATEGORY || 'No Category'}</div>
                </td>
                <td style="font-family:monospace">${item.BARCODE || '—'}</td>
                <td style="text-align:center">${parseFloat(item.OPENING_STOCK).toFixed(0)}</td>
                <td style="text-align:center; color:var(--teal)">+${parseFloat(item.total_purchase).toFixed(0)}</td>
                <td style="text-align:center; color:var(--red)">-${parseFloat(item.total_issue).toFixed(0)}</td>
                <td style="text-align:center; font-weight:800; font-size:14px">${parseFloat(item.current_stock).toFixed(0)}</td>
                <td style="text-align:center"><span class="${statusClass}">${statusText}</span></td>
            </tr>
        `;
    }).join('');
}

function filterStock() {
    const q = document.getElementById('stock-search').value.toLowerCase();
    const filtered = stockData.filter(i => 
        i.ITEM_NAME.toLowerCase().includes(q) || 
        (i.BARCODE && i.BARCODE.toLowerCase().includes(q)) ||
        (i.ITEM_CODE && i.ITEM_CODE.toLowerCase().includes(q))
    );
    renderStock(filtered);
}

async function viewLedger(itemId) {
    const d = await apiCall(`/api/inventory/stock_ledger.php?item_id=${itemId}`);
    if (!d.success) return;

    const item = d.item;
    showModal(`
        <div class="modal-header">
            <h3 class="modal-title">Stock Ledger: ${item.ITEM_NAME}</h3>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div style="padding:20px; max-height:80vh; overflow-y:auto">
            <div style="margin-bottom:15px; display:flex; gap:20px">
                <div class="badge bg-blue">Current Stock: ${parseFloat(item.QUANTITY).toFixed(0)}</div>
                <div class="badge bg-outline">Min Level: ${parseFloat(item.MIN_STOCK_LEVEL).toFixed(0)}</div>
            </div>
            <table class="table-sm">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th style="text-align:right">In</th>
                        <th style="text-align:right">Out</th>
                        <th style="text-align:right">Balance</th>
                        <th>Reference</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>—</td>
                        <td style="font-style:italic">Opening Balance</td>
                        <td style="text-align:right">${parseFloat(item.OPENING_STOCK).toFixed(0)}</td>
                        <td style="text-align:right">0</td>
                        <td style="text-align:right; font-weight:700">${parseFloat(item.OPENING_STOCK).toFixed(0)}</td>
                        <td>Initial</td>
                    </tr>
                    ${d.ledger.map(tx => `
                        <tr>
                            <td>${new Date(tx.CREATED_AT).toLocaleDateString()}</td>
                            <td style="text-transform:capitalize">${tx.TRANS_TYPE}</td>
                            <td style="text-align:right; color:var(--green)">${tx.qty_in > 0 ? tx.qty_in : ''}</td>
                            <td style="text-align:right; color:var(--red)">${tx.qty_out > 0 ? tx.qty_out : ''}</td>
                            <td style="text-align:right; font-weight:700">${parseFloat(tx.balance_after).toFixed(0)}</td>
                            <td style="font-size:11px">${tx.REFERENCE || '—'}</td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        </div>
    `);
}

loadStock();
</script>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
