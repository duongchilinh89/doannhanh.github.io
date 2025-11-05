<?php
// === FILE: admin/dashboard.php ===
// Dashboard tổng quan: thống kê số liệu + biểu đồ Chart.js.
require_once __DIR__ . '/includes/admin_init.php';

admin_require_auth();

$totalOrders = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalProcessing = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending','preparing','dang_giao')")->fetchColumn();
$totalRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total_price),0) FROM orders WHERE status = 'completed'")->fetchColumn();
$totalProducts = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();

$stmt = $pdo->prepare("
    SELECT DATE(created_at) AS day, SUM(total_price) AS total
    FROM orders
    WHERE status = 'completed' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)
    ORDER BY day ASC
");
$stmt->execute();
$rawRevenue = $stmt->fetchAll();

$last7Days = [];
$today = new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh'));
for ($i = 6; $i >= 0; $i--) {
    $day = $today->sub(new DateInterval("P{$i}D"));
    $key = $day->format('Y-m-d');
    $last7Days[$key] = [
        'label' => $day->format('d/m'),
        'value' => 0,
    ];
}
foreach ($rawRevenue as $row) {
    $key = $row['day'];
    if (isset($last7Days[$key])) {
        $last7Days[$key]['value'] = (float)$row['total'];
    }
}

$chartLabels = array_column($last7Days, 'label');
$chartValues = array_map(
    static fn ($point) => round((float)$point['value'], 2),
    array_values($last7Days)
);
$chartLabelsJson = json_encode($chartLabels, JSON_UNESCAPED_UNICODE);
$chartValuesJson = json_encode($chartValues, JSON_UNESCAPED_UNICODE);

admin_render_header('Dashboard', 'dashboard');
?>

<section class="metric-cards">
    <article class="metric-card">
        <span>Tổng đơn hàng</span>
        <strong><?php echo number_format($totalOrders); ?></strong>
        <small>+ <?php echo number_format($totalProcessing); ?> đang xử lý/giao</small>
    </article>
    <article class="metric-card">
        <span>Doanh thu (hoàn tất)</span>
        <strong><?php echo number_format($totalRevenue, 0, '.', ','); ?> ₫</strong>
        <small>Trong toàn thời gian</small>
    </article>
    <article class="metric-card">
        <span>Sản phẩm đang bán</span>
        <strong><?php echo number_format($totalProducts); ?></strong>
        <small>Quản lý tại trang Sản phẩm</small>
    </article>
    <article class="metric-card">
        <span>Khách hàng</span>
        <strong><?php echo number_format($totalCustomers); ?></strong>
        <small>Tính cả khách đăng ký tài khoản</small>
    </article>
</section>

<?php admin_flash(); ?>

<section class="card-panel">
    <div class="section-header">
        <h2>Biểu đồ doanh thu 7 ngày gần nhất</h2>
        <span class="note-muted">Dữ liệu từ đơn hàng đã hoàn tất</span>
    </div>
    <canvas id="revenueChart" height="260"></canvas>
</section>

<?php
admin_render_footer(
    ['https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js'],
    <<<JS
const ctx = document.getElementById('revenueChart');
if (ctx) {
  new Chart(ctx, {
    type: 'line',
    data: {
      labels: {$chartLabelsJson},
      datasets: [{
        label: 'Doanh thu (VND)',
        data: {$chartValuesJson},
        fill: true,
        tension: 0.35,
        backgroundColor: 'rgba(255, 179, 71, 0.18)',
        borderColor: 'rgba(255, 179, 71, 0.9)',
        borderWidth: 2.2,
        pointRadius: 4,
        pointHoverRadius: 6,
        pointBackgroundColor: '#ffb347'
      }]
    },
    options: {
      responsive: true,
      scales: {
        y: {
          ticks: {
            color: '#a0a8b4',
            callback: value => new Intl.NumberFormat('vi-VN').format(value)
          },
          grid: { color: 'rgba(255,255,255,0.05)' }
        },
        x: {
          ticks: { color: '#a0a8b4' },
          grid: { display: false }
        }
      },
      plugins: {
        legend: { labels: { color: '#c7ceda' } },
        tooltip: {
          callbacks: {
            label: ctx => {
              const value = ctx.parsed.y || 0;
              return ' ' + new Intl.NumberFormat('vi-VN').format(value) + ' ₫';
            }
          }
        }
      }
    }
  });
}
JS
);
