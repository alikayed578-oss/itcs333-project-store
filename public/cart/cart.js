const API_BASE = '/api/cart';

const cartBody = document.getElementById('cart-body');
const cartTotalEl = document.getElementById('cart-total');
const statusMsgEl = document.getElementById('status-msg');
const productIdInput = document.getElementById('product-id-input');
const qtyInput = document.getElementById('qty-input');
const addBtn = document.getElementById('add-btn');
const refreshBtn = document.getElementById('refresh-btn');

function setStatus(text = '') {
  statusMsgEl.textContent = text;
}

async function apiRequest(url, options = {}) {
  const res = await fetch(url, {
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', ...(options.headers || {}) },
    ...options,
  });
  const payload = await res.json().catch(() => ({}));
  if (!res.ok) {
    throw new Error(payload.error || `Request failed (${res.status})`);
  }
  return payload;
}

function renderCart(lines = [], total = 0) {
  cartBody.innerHTML = '';

  lines.forEach((item) => {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>${item.id}</td>
      <td>${item.product_id}</td>
      <td>$${Number(item.unit_price).toFixed(2)}</td>
      <td>
        <input type="number" min="1" value="${item.qty}" data-qty-id="${item.id}" style="width:70px;">
      </td>
      <td>$${Number(item.subtotal).toFixed(2)}</td>
      <td>
        <button type="button" data-update-id="${item.id}">Update</button>
        <button type="button" data-delete-id="${item.id}">Remove</button>
      </td>
    `;
    cartBody.appendChild(tr);
  });

  cartTotalEl.textContent = Number(total).toFixed(2);
}

async function loadCart() {
  try {
    setStatus('');
    const result = await apiRequest(API_BASE);
    renderCart(result.data || [], result.total || 0);
  } catch (err) {
    setStatus(err.message);
  }
}

addBtn.addEventListener('click', async () => {
  const productId = Number(productIdInput.value);
  const qty = Number(qtyInput.value);

  if (!productId || productId < 1 || !qty || qty < 1) {
    setStatus('Please enter a valid Product ID and Qty >= 1.');
    return;
  }

  try {
    setStatus('');
    await apiRequest(API_BASE, {
      method: 'POST',
      body: JSON.stringify({ product_id: productId, qty }),
    });
    productIdInput.value = '';
    qtyInput.value = '1';
    await loadCart();
  } catch (err) {
    setStatus(err.message);
  }
});

refreshBtn.addEventListener('click', loadCart);

cartBody.addEventListener('click', async (e) => {
  const updateId = e.target.getAttribute('data-update-id');
  const deleteId = e.target.getAttribute('data-delete-id');

  if (updateId) {
    const input = cartBody.querySelector(`input[data-qty-id="${updateId}"]`);
    const qty = Number(input?.value);
    if (!qty || qty < 1) {
      setStatus('Quantity must be >= 1.');
      return;
    }
    try {
      setStatus('');
      await apiRequest(`${API_BASE}/${updateId}`, {
        method: 'PATCH',
        body: JSON.stringify({ qty }),
      });
      await loadCart();
    } catch (err) {
      setStatus(err.message);
    }
  }

  if (deleteId) {
    try {
      setStatus('');
      await apiRequest(`${API_BASE}/${deleteId}`, { method: 'DELETE' });
      await loadCart();
    } catch (err) {
      setStatus(err.message);
    }
  }
});

loadCart();
