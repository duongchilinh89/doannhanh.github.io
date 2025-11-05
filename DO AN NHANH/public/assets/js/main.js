// === FILE: public/assets/js/main.js ===
// JS chính: AJAX giỏ hàng, toast, validate checkout, admin confirm, UX nhỏ

function showToast(msg, variant = 'success'){
  const wrap = document.getElementById('toastContainer');
  if (!wrap) return;
  const el = document.createElement('div');
  el.className = 'toast align-items-center text-bg-' + (variant==='success'?'dark':'danger');
  el.role = 'alert'; el.ariaLive = 'assertive'; el.ariaAtomic = 'true';
  el.innerHTML = `<div class="d-flex"><div class="toast-body">${msg}</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>`;
  wrap.appendChild(el);
  const t = new bootstrap.Toast(el, { delay: 1800 });
  t.show();
  el.addEventListener('hidden.bs.toast', ()=> el.remove());
}

async function cartRequest(payload){
  try{
    const params = new URLSearchParams({
      ...payload,
      source: window.location.pathname + window.location.search,
    });
    const res = await fetch('cart_action.php', { method:'POST', headers:{'Accept':'application/json'}, body: params });
    let data = {};
    try{
      data = await res.json();
    }catch(_){ data = {}; }
    if (res.status === 401){
      if (data.redirect){
        window.location.href = data.redirect;
      } else {
        window.location.href = 'login.php';
      }
      throw new Error(data.message || 'Vui lòng đăng nhập');
    }
    if (!res.ok || !data.success){
      throw new Error(data.message || 'Lỗi');
    }
    const c = document.getElementById('cartCount');
    if (c) c.textContent = data.cart_count ?? 0;
    return data;
  }catch(e){
    if (e && e.message && !/đăng nhập/i.test(e.message)){
      showToast(e.message || 'Lỗi', 'danger');
    }
    return null;
  }
}

// Add to cart
document.addEventListener('click', async (e)=>{
  const btn = e.target.closest('.add-to-cart');
  if (!btn) return;
  if (btn.disabled || btn.classList.contains('disabled') || btn.getAttribute('aria-disabled') === 'true') {
    return;
  }
  const id = btn.getAttribute('data-id');
  let qty = 1;
  const sel = btn.getAttribute('data-qty-input');
  if (sel){ const input = document.querySelector(sel); if (input) qty = Math.max(1, parseInt(input.value||'1',10)); }
  const ok = await cartRequest({ action:'add', product_id:id, qty: String(qty) });
  if (ok) showToast('Đã thêm vào giỏ');
});

// Update cart line
document.addEventListener('click', async (e)=>{
  const btn = e.target.closest('.update-cart');
  if (!btn) return;
  const id = btn.getAttribute('data-id');
  const input = btn.closest('tr').querySelector('.cart-qty');
  const qty = Math.max(1, parseInt(input.value||'1',10));
  const ok = await cartRequest({ action:'update', product_id:id, qty:String(qty) });
  if (ok) location.reload();
});

// Remove from cart
document.addEventListener('click', async (e)=>{
  const btn = e.target.closest('.remove-from-cart');
  if (!btn) return;
  const id = btn.getAttribute('data-id');
  const ok = await cartRequest({ action:'remove', product_id:id });
  if (ok) location.reload();
});

// Simple checkout validation
const checkoutForm = document.getElementById('checkoutForm');
if (checkoutForm){
  checkoutForm.addEventListener('submit', (e)=>{
    const name = checkoutForm.querySelector('[name="name"]').value.trim();
    const email = checkoutForm.querySelector('[name="email"]').value.trim();
    const address = checkoutForm.querySelector('[name="address"]').value.trim();
    if (!name || !email || !address){
      e.preventDefault();
      showToast('Vui lòng điền đầy đủ thông tin', 'danger');
    }
  });
}

// Smooth anchor scroll for same-page links
document.addEventListener('click', (e)=>{
  const a = e.target.closest('a[href^="#"]');
  if (!a) return;
  const id = a.getAttribute('href').slice(1);
  if (!id) return;
  const el = document.getElementById(id);
  if (el){ e.preventDefault(); el.scrollIntoView({behavior:'smooth', block:'start'}); }
});
