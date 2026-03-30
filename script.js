const priceMap = {};
ITEMS.forEach(x => { priceMap[x.sku] = x; });

const optionsHTML = ITEMS.map(x =>
  `<option value="${x.sku}" data-price="${x.price}">${x.sku} – ${x.name}</option>`
).join('');

function addRow() {
  const tbody = document.getElementById('itemsBody');
  const tr = document.createElement('tr');
  const firstSku = ITEMS[0];
  
  tr.innerHTML = `
    <td>
      <select class="row-select" name="sku[]" onchange="rowChanged(this)">
        ${optionsHTML}
      </select>
    </td>
    <td style="text-align:center">
      <input class="row-qty" type="number" name="qty[]" value="1" min="1" oninput="rowChanged(this)">
    </td>
    <td class="r row-unit">$${firstSku.price.toFixed(2)}</td>
    <td class="r row-total">$${firstSku.price.toFixed(2)}</td>
    <td style="text-align:center">
      <button type="button" class="btn-del-row" onclick="delRow(this)" title="Remove">×</button>
    </td>`;
    
  tbody.appendChild(tr);
  refreshSummary();
}

function delRow(btn) {
  btn.closest('tr').remove();
  refreshSummary();
}

function rowChanged(el) {
  const tr = el.closest('tr');
  const sel = tr.querySelector('.row-select');
  const qty = Math.max(1, parseInt(tr.querySelector('.row-qty').value) || 1);
  const price = parseFloat(sel.options[sel.selectedIndex].dataset.price);
  
  tr.querySelector('.row-unit').textContent = '$' + price.toFixed(2);
  tr.querySelector('.row-total').textContent = '$' + (price * qty).toFixed(2);
  refreshSummary();
}

function refreshSummary() {
  let net = 0, html = '';
  const rows = document.querySelectorAll('#itemsBody tr');
  
  rows.forEach(tr => {
    const sel = tr.querySelector('.row-select');
    const qty = Math.max(1, parseInt(tr.querySelector('.row-qty').value) || 1);
    const sku = sel.value;
    const itemData = priceMap[sku];
    const total = itemData.price * qty;
    
    net += total;
    html += `
      <li class="sum-item">
        <span>${itemData.name} <small>×${qty}</small></span>
        <span class="sv">$${total.toFixed(2)}</span>
      </li>`;
  });

  // Grand total is now just the net total (no tax)
  const grand = net;

  document.getElementById('sumList').innerHTML = html || '<li style="text-align:center;padding:10px;color:#999">No items</li>';
  document.getElementById('dGrand').textContent = '$' + grand.toFixed(2);
}

function closeInv() {
  document.getElementById('overlay').classList.remove('open');
  document.body.style.overflow = '';
}

function resetForm() {
    if(confirm('Reset the form?')) {
        document.getElementById('mainForm').reset();
        refreshSummary();
    }
}

// Initialization
window.addEventListener('DOMContentLoaded', () => {
    refreshSummary();
    
    if (SHOW_INVOICE) {
        document.getElementById('overlay').classList.add('open');
        document.body.style.overflow = 'hidden';
        const t = document.getElementById('toast');
        t.classList.add('show');
        setTimeout(() => t.classList.remove('show'), 3000);
    }
});