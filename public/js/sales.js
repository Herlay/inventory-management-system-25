document.addEventListener('DOMContentLoaded', () => {
  // === DOM Elements ===
  const salesSearch = document.querySelector('#salesSearch');
  const productsList = document.querySelector('#productsList');
  const cartItems = document.querySelector('#cartItems');
  const cartTotal = document.querySelector('#cartTotal');
  const checkoutBtn = document.querySelector('#checkoutBtn');
  const salesToday = document.querySelector('#salesToday');
  const salesCount = document.querySelector('#salesCount');
  const topProduct = document.querySelector('#topProduct');
  const salesHistory = document.querySelector('#salesHistory');

  let cart = [];

  // === Helper: fetch JSON ===
  const fetchJSON = async (url, options) => {
    const res = await fetch(url, options);
    if (!res.ok) throw new Error(`Fetch failed: ${res.status} ${res.statusText}`);
    return res.json();
  };

  // === Load Products ===
  const loadProducts = async (query = '') => {
    try {
      const data = await fetchJSON(`../api/products.php?q=${encodeURIComponent(query)}`);
      productsList.innerHTML = Array.isArray(data) && data.length
        ? data.map(p => `
          <div class="product-card" data-id="${p.id}">
            <h4>${p.name}</h4>
            <div class="muted">${p.category || ''}</div>
            <div class="selling_price">₦${Number(p.selling_price).toFixed(2)}</div>
            <div class="muted">Stock: ${p.quantity}</div>
            <button class="btn w-100 add-btn" data-id="${p.id}" data-price="${p.selling_price}" data-name="${p.name}">Add</button>
          </div>`).join('')
        : '<p class="muted">No products found</p>';

      productsList.querySelectorAll('.add-btn').forEach(btn => {
        btn.onclick = () => addToCart(btn.dataset.id, btn.dataset.price, btn.dataset.name);
      });
    } catch (err) {
      console.error('loadProducts error:', err);
      productsList.innerHTML = '<p class="muted">Error loading products</p>';
    }
  };

  salesSearch?.addEventListener('input', e => loadProducts(e.target.value));
  loadProducts();

  // === Refresh Cart ===
  const refreshCart = async () => {
    try {
      const data = await fetchJSON('../api/sales.php?action=get_cart');
      cart = (data.items || []).map(i => ({ ...i, line_total: Number(i.line_total) || 0 }));

      if (!cart.length) {
        cartItems.innerHTML = '<p class="muted">No items</p>';
        cartTotal.textContent = '0.00';
        return;
      }

      cartItems.innerHTML = cart.map(i => `
        <div class="cart-item" data-id="${i.id}">
          <div>${i.name} × ${i.qty}</div>
          <div>₦${Number(i.line_total).toFixed(2)}</div>
          <button class="btn remove-btn" data-id="${i.id}">x</button>
        </div>`).join('');

      cartItems.querySelectorAll('.remove-btn').forEach(btn => {
        btn.onclick = () => removeFromCart(btn.dataset.id);
      });

      cartTotal.textContent = Number(data.total).toFixed(2);
    } catch (err) {
      console.error('refreshCart error:', err);
      cartItems.innerHTML = '<p class="muted">Error loading cart</p>';
    }
  };
  refreshCart();

  // === Add To Cart ===
  const addToCart = async (id, price, name) => {
    try {
      const form = new FormData();
      form.append('id', id);
      form.append('qty', 1);
      const data = await fetchJSON('../api/sales.php?action=add_cart', { method: 'POST', body: form });
      if (data.error) alert(data.error);
      await refreshCart();
    } catch (err) {
      console.error('addToCart error:', err);
    }
  };

  // === Remove From Cart ===
  const removeFromCart = async (id) => {
    try {
      const form = new FormData();
      form.append('id', id);
      const data = await fetchJSON('/api/sales.php?action=remove_cart', { method: 'POST', body: form });
      if (!data.success) return alert('Error: ' + data.message);

      // Remove item from cart array and UI immediately
      cart = cart.filter(item => item.id !== id);
      refreshCart();
    } catch (err) {
      console.error('removeFromCart error:', err);
      alert('Failed to remove item: ' + err.message);
    }
  };

  // === Checkout ===
  checkoutBtn?.addEventListener('click', async () => {
    if (!cart.length) return alert('Cart is empty!');

    const customerName = document.getElementById("customerName")?.value.trim() || 'Walk in Customer';
    const customerAddress = document.getElementById("customerAddress")?.value.trim() || 'Nill';
    const customerPhone = document.getElementById("customerPhone")?.value.trim() || 'Nill';

    try {
      const data = await fetchJSON('../api/sales_checkout.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ cart, customer_name: customerName, customer_address: customerAddress, customer_phone: customerPhone })
      });

      if (!data.success) return alert(data.message);

      // Print receipt
      const w = window.open('', 'PRINT', 'width=600,height=700');
      w.document.write('<html><head><title>Receipt</title></head><body>');
      w.document.write('<h3>Receipt</h3>');
      w.document.write(`<p>Cashier: ${data.receipt?.cashier || 'N/A'}<br>Date: ${new Date().toLocaleString()}</p>`);
      w.document.write(`<p>Customer: ${customerName}<br>Phone: ${customerPhone}<br>Address: ${customerAddress}</p><hr>`);
      w.document.write('<table style="width:100%;border-collapse:collapse;" border="1" cellpadding="5">');
      w.document.write('<tr><th>Product</th><th>Qty</th><th>Price</th><th>Total</th></tr>');
      cart.forEach(item => {
        w.document.write(`<tr>
          <td>${item.name}</td>
          <td>${item.qty}</td>
          <td>₦${Number(item.selling_price).toFixed(2)}</td>
          <td>₦${Number(item.line_total).toFixed(2)}</td>
        </tr>`);
      });
      const grandTotal = cart.reduce((sum, i) => sum + (Number(i.line_total) || 0), 0);
      w.document.write(`</table><hr><p><strong>Grand Total: ₦${grandTotal.toFixed(2)}</strong></p>`);
      w.document.write('<p>Thanks for your purchase!</p></body></html>');
      w.document.close();
      w.focus();
      w.print();
      w.close();

      // Reset
      cart = [];
      document.getElementById("customerName").value = "";
      document.getElementById("customerAddress").value = "";
      document.getElementById("customerPhone").value = "";
      await refreshCart();
      await loadProducts(salesSearch?.value || '');
      await loadMetrics();
      await loadHistory();
    } catch (err) {
      console.error('checkout error:', err);
      alert("Checkout failed: " + err.message);
    }
  });

  // === Sales Metrics ===
  const loadMetrics = async () => {
    try {
      const d = await fetchJSON('../api/sales.php?action=metrics');
      salesToday.textContent = '₦' + Number(d.today_sales).toFixed(2);
      salesCount.textContent = d.count;
      topProduct.textContent = d.top;
    } catch (err) {
      console.error('loadMetrics error:', err);
    }
  };
  loadMetrics();

  // === Sales History ===
  const loadHistory = async () => {
    try {
      const data = await fetchJSON('../api/sales.php?action=history');
      salesHistory.innerHTML = `<table class="table"><thead><tr><th>Date</th><th>Product</th><th>Qty</th><th>Total</th></tr></thead><tbody>` +
        data.map(r => `<tr>
          <td>${r.sale_date}</td>
          <td>${r.name}</td>
          <td>${r.quantity_sold}</td>
          <td>₦${Number(r.total_price).toFixed(2)}</td>
        </tr>`).join('') +
        `</tbody></table>`;
    } catch (err) {
      console.error('loadHistory error:', err);
    }
  };
  loadHistory();
});
