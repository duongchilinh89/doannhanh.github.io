<?php
// === FILE: public/cart.php ===
// Trang giỏ hàng: xem, cập nhật, xóa; hiển thị tổng
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/header.php';

// Lấy chi tiết sản phẩm từ DB dựa trên session cart
$cart = $_SESSION['cart'] ?? [];
$items = [];
$subtotal = 0;

$productIds = [];
foreach ($cart as $key => $entry) {
  $pid = is_array($entry) && isset($entry['id']) ? (int)$entry['id'] : (int)$key;
  if ($pid > 0) {
    $productIds[$pid] = $pid;
  }
}
if ($productIds) {
  $productIds = array_values($productIds);
  $in  = implode(',', array_fill(0, count($productIds), '?'));
  $stmt = $pdo->prepare("SELECT id, name, price, image FROM products WHERE id IN ($in)");
  foreach ($productIds as $i => $pid) {
    $stmt->bindValue($i + 1, $pid, PDO::PARAM_INT);
  }
  $stmt->execute();
  $rows = $stmt->fetchAll();
  $byId = [];
  foreach ($rows as $r) {
    $byId[(int)$r['id']] = $r;
  }
  foreach ($cart as $key => $entry) {
    $qty = is_array($entry) ? (int)($entry['qty'] ?? 0) : (int)$entry;
    if ($qty < 1) {
      $qty = 1;
    }
    $pid = is_array($entry) && isset($entry['id']) ? (int)$entry['id'] : (int)$key;
    if (!isset($byId[$pid])) {
      continue;
    }
    $r = $byId[$pid];
    $line = $r['price'] * $qty;
    $subtotal += $line;
    $items[] = [
      'id' => $pid,
      'name' => $r['name'],
      'price' => $r['price'],
      'image' => $r['image'],
      'qty' => $qty,
      'line' => $line,
      'key' => (string)$key,
    ];
  }
}
?>

<div class="container py-4 text-white">
  <h1 class="h3 mb-3">Giỏ hàng</h1>
  <?php if (!$items): ?>
    <p>Giỏ hàng trống. <a class="link-warning" href="menu.php">Tiếp tục mua sắm</a></p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-dark table-striped align-middle">
        <thead>
          <tr>
            <th>Sản phẩm</th>
            <th class="text-end">Giá</th>
            <th style="width:120px">SL</th>
            <th class="text-end">Thành tiền</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $it): ?>
          <tr>
            <td><?php echo htmlspecialchars($it['name']); ?></td>
            <td class="text-end"><?php echo number_format($it['price'], 0, '.', ','); ?> đ</td>
            <td>
              <input type="number" class="form-control form-control-sm cart-qty"
                     value="<?php echo (int)$it['qty']; ?>" min="1" max="99"
                     data-key="<?php echo htmlspecialchars($it['key'], ENT_QUOTES, 'UTF-8'); ?>">
              <div class="small text-white-50 mt-1">Số lượng: <strong class="text-warning cart-qty-display"><?php echo (int)$it['qty']; ?></strong></div>
            </td>
            <td class="text-end line-total"><?php echo number_format($it['line'], 0, '.', ','); ?> đ</td>
            <td class="text-end"><button class="btn btn-sm btn-outline-danger remove-from-cart" data-id="<?php echo (int)$it['id']; ?>">Xóa</button></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="d-flex justify-content-between align-items-center mt-3">
      <a class="btn btn-outline-light" href="menu.php">Tiếp tục mua sắm</a>
      <div class="text-end">
        <div class="fs-5 mb-2">Tổng: <strong class="text-warning" id="cart-grand-total"><?php echo number_format($subtotal, 0, '.', ','); ?> đ</strong></div>
        <a class="btn btn-warning" href="checkout.php">Thanh toán</a>
      </div>
    </div>
  <?php endif; ?>
</div>

<script>
(function(){
  const fmt = n => n.toLocaleString('vi-VN') + ' đ';
  let timer = null;
  const debounce = (fn, delay=350) => {
    return function(...args){
      clearTimeout(timer);
      timer = setTimeout(()=>fn.apply(this,args),delay);
    };
  };
  const onQtyChange = debounce(async(input)=>{
    const key = input.dataset.key;
    const qty = parseInt(input.value,10)||1;
    try{
      const res = await fetch('cart_update.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},
        body:new URLSearchParams({
          key,
          qty,
          source: window.location.pathname + window.location.search
        })
      });
      let data = {};
      try{
        data = await res.json();
      }catch(_){ data = {}; }
      if (res.status === 401){
        if (data.redirect){
          window.location.href = data.redirect;
        }else{
          window.location.href = 'login.php';
        }
        return;
      }
      if(!data.ok) return alert(data.message||'Lỗi cập nhật');
      const row = input.closest('tr');
      if(row){
        const total=row.querySelector('.line-total');
        if(total) total.textContent=fmt(data.line_total);
        const qtyDisplay=row.querySelector('.cart-qty-display');
        if(qtyDisplay) qtyDisplay.textContent=qty;
      }
      const grand=document.getElementById('cart-grand-total');
      if(grand) grand.textContent=fmt(data.grand_total);
    }catch(e){console.error(e);}
  });
  document.addEventListener('input',e=>{
    if(e.target.classList.contains('cart-qty')) onQtyChange(e.target);
  });
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
