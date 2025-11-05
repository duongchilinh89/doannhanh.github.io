<?php
// === FILE: admin/orders.php ===
// Quản lý đơn hàng: lọc trạng thái, cập nhật và xem chi tiết món.
require_once __DIR__ . '/includes/admin_init.php';

admin_require_auth();

$availableStatus = [
    'all'        => 'Tất cả',
    'pending'    => 'Chờ xử lý',
    'preparing'  => 'Đang chuẩn bị',
    'dang_giao'  => 'Đang giao',
    'completed'  => 'Hoàn tất',
    'cancelled'  => 'Đã hủy',
];
$statusValues = ['pending', 'preparing', 'dang_giao', 'completed', 'cancelled'];
$statusTransitions = [
    'pending'    => ['pending', 'preparing', 'completed', 'cancelled'],
    'preparing'  => ['pending', 'preparing', 'dang_giao', 'completed', 'cancelled'],
    'dang_giao'  => ['dang_giao', 'completed'],
    'completed'  => ['completed'],
    'cancelled'  => ['cancelled'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        admin_add_flash('Phiên làm việc hết hạn, vui lòng thử lại.', 'danger');
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $status = is_string($_POST['status'] ?? null) ? $_POST['status'] : 'pending';
        if (!in_array($status, $statusValues, true)) {
            $status = 'pending';
        }
        if ($id > 0) {
            $stmt = $pdo->prepare('SELECT status FROM orders WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $currentStatus = $stmt->fetchColumn();

            if ($currentStatus === false) {
                admin_add_flash('Không tìm thấy đơn hàng #' . $id . '.', 'danger');
            } else {
                $allowedTargets = $statusTransitions[$currentStatus] ?? $statusValues;
                if (!in_array($status, $allowedTargets, true)) {
                    $currentLabel = $availableStatus[$currentStatus] ?? $currentStatus;
                    $targetLabel = $availableStatus[$status] ?? $status;
                    admin_add_flash(
                        sprintf('Không thể chuyển từ trạng thái "%s" sang "%s".', $currentLabel, $targetLabel),
                        'danger'
                    );
                } elseif ($status === $currentStatus) {
                    admin_add_flash('Trạng thái đơn #' . $id . ' không thay đổi.', 'info');
                } else {
                    try {
                        $pdo->beginTransaction();

                        if ($status === 'cancelled' && $currentStatus !== 'cancelled') {
                            $itemStmt = $pdo->prepare('
                                SELECT oi.product_id, oi.qty, p.stock_qty, p.is_out_of_stock
                                FROM order_items oi
                                JOIN products p ON p.id = oi.product_id
                                WHERE oi.order_id = ?
                            ');
                            $itemStmt->execute([$id]);
                            $items = $itemStmt->fetchAll();

                            if ($items) {
                                $restoreStmt = $pdo->prepare('UPDATE products SET stock_qty = ?, is_out_of_stock = ? WHERE id = ?');
                                foreach ($items as $item) {
                                    $pid = (int)$item['product_id'];
                                    $delta = (int)$item['qty'];
                                    $currentStock = array_key_exists('stock_qty', $item) ? (int)$item['stock_qty'] : 0;
                                    $newStock = max(0, $currentStock + $delta);
                                    $newOut = $newStock <= 0 ? 1 : 0;
                                    $restoreStmt->execute([$newStock, $newOut, $pid]);
                                }
                            }
                        }

                        $updateStmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
                        $updateStmt->execute([$status, $id]);
                        $pdo->commit();

                        admin_add_flash('Đã cập nhật trạng thái đơn #' . $id . '.', 'success');
                        if ($status === 'cancelled' && $currentStatus !== 'cancelled') {
                            admin_add_flash('Đã hoàn trả tồn kho cho đơn bị hủy.', 'info');
                        }
                    } catch (Throwable $e) {
                        $pdo->rollBack();
                        admin_add_flash('Không thể cập nhật trạng thái đơn hàng lúc này.', 'danger');
                    }
                }
            }
        }
    }
    header('Location: orders.php');
    exit;
}

$filter = $_GET['status'] ?? 'all';
$query = 'SELECT * FROM orders';
$params = [];
if ($filter !== 'all' && array_key_exists($filter, $availableStatus)) {
    $query .= ' WHERE status = ?';
    $params[] = $filter;
}
$query .= ' ORDER BY created_at DESC';
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$itemsByOrder = [];
if ($orders) {
    $ids = array_map(static fn ($order) => (int)$order['id'], $orders);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT oi.*, p.name FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE order_id IN ($placeholders)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $item) {
        $itemsByOrder[$item['order_id']][] = $item;
    }
}

admin_render_header('Đơn hàng', 'orders');
?>

<section class="card-panel">
    <div class="section-header">
        <h2>Đơn hàng gần đây</h2>
        <form method="get" class="form-inline">
            <label class="note-muted" for="status">Lọc:</label>
            <select id="status" name="status" onchange="this.form.submit()">
                <?php foreach ($availableStatus as $value => $label): ?>
                    <option value="<?php echo $value; ?>" <?php if ($filter === $value) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($label); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    <?php admin_flash(); ?>
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Khách hàng</th>
                    <th>Liên hệ</th>
                    <th>Thanh toán</th>
                    <th>Tổng (₫)</th>
                    <th>Trạng thái</th>
                    <th>Thời gian</th>
                    <th>Chi tiết</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td><?php echo (int)$order['id']; ?></td>
                    <td>
                        <strong><?php echo htmlspecialchars($order['customer_name']); ?></strong>
                        <div class="note-muted smaller"><?php echo htmlspecialchars($order['address']); ?></div>
                    </td>
                    <td>
                        <div class="note-muted smaller"><?php echo htmlspecialchars($order['customer_email']); ?></div>
                        <div class="note-muted smaller"><?php echo htmlspecialchars($order['phone'] ?? ''); ?></div>
                    </td>
                    <td><?php echo htmlspecialchars($order['payment_method'] ?? ''); ?></td>
                    <td><?php echo number_format((float)$order['total_price'], 0, '.', ','); ?></td>
                    <td>
                        <?php echo admin_order_status_badge($order['status']); ?>
                        <form method="post" class="form-inline" style="margin-top:8px;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="id" value="<?php echo (int)$order['id']; ?>">
                            <?php
                                $allowedOptions = $statusTransitions[$order['status']] ?? $statusValues;
                                $orderedOptions = array_values(array_filter(
                                    $statusValues,
                                    static fn ($value) => in_array($value, $allowedOptions, true)
                                ));
                            ?>
                            <select name="status" onchange="this.form.submit()">
                                <?php foreach ($orderedOptions as $value): ?>
                                    <option value="<?php echo $value; ?>" <?php if ($order['status'] === $value) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($availableStatus[$value]); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </td>
                    <td>
                        <div class="note-muted smaller"><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></div>
                    </td>
                    <td>
                        <details>
                            <summary class="pill-button">Xem món</summary>
                            <div style="margin-top:10px;">
                                <ul class="note-muted smaller" style="list-style:disc;padding-left:18px;">
                                    <?php foreach ($itemsByOrder[$order['id']] ?? [] as $item): ?>
                                        <li>
                                            <?php echo htmlspecialchars($item['name']); ?>
                                            × <?php echo (int)$item['qty']; ?>
                                            — <?php echo number_format((float)$item['price'], 0, '.', ','); ?> ₫
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <?php if (!empty($order['note'])): ?>
                                    <div class="note-muted smaller" style="margin-top:8px;">
                                        <strong>Ghi chú:</strong> <?php echo nl2br(htmlspecialchars($order['note'])); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php
admin_render_footer();
