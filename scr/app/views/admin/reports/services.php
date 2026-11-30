<?php
$reportType = 'services';
$summary = ['requests' => 0, 'completed' => 0, 'revenue' => 0.0, 'collected' => 0.0, 'unpaid' => 0.0];
foreach ($printRows as $summaryRow) {
    $summary['requests'] += (int) $summaryRow['request_count'];
    $summary['completed'] += (int) $summaryRow['completed_count'];
    $summary['revenue'] += (float) $summaryRow['revenue'];
    $summary['collected'] += (float) $summaryRow['collected'];
    $summary['unpaid'] += (float) $summaryRow['unpaid'];
}
$completionRate = $summary['requests'] > 0 ? 100 * $summary['completed'] / $summary['requests'] : 0;
?>
<section class="report-page">
    <?php require __DIR__ . '/_tools.php'; ?>
    <section class="grid-4 report-summary report-summary-six">
        <article class="stat-card dashboard-stat-total"><div class="dashboard-stat-copy"><span>Tổng yêu cầu</span><strong><?= $summary['requests'] ?></strong></div><span class="dashboard-stat-icon"><?= icon('request') ?></span></article>
        <article class="stat-card dashboard-stat-completed"><div class="dashboard-stat-copy"><span>Đã hoàn thành</span><strong><?= $summary['completed'] ?></strong></div><span class="dashboard-stat-icon"><?= icon('check') ?></span></article>
        <article class="stat-card dashboard-stat-revenue"><div class="dashboard-stat-copy"><span>Tổng doanh thu</span><strong class="money-stat-value"><?= number_format($summary['revenue'], 0, ',', '.') ?>&nbsp;₫</strong></div><span class="dashboard-stat-icon"><?= icon('chart') ?></span></article>
        <article class="stat-card dashboard-stat-total"><div class="dashboard-stat-copy"><span>Đã thu</span><strong class="money-stat-value"><?= number_format($summary['collected'], 0, ',', '.') ?>&nbsp;₫</strong></div><span class="dashboard-stat-icon"><?= icon('check') ?></span></article>
        <article class="stat-card dashboard-stat-new"><div class="dashboard-stat-copy"><span>Chưa thu</span><strong class="money-stat-value"><?= number_format($summary['unpaid'], 0, ',', '.') ?>&nbsp;₫</strong></div><span class="dashboard-stat-icon"><?= icon('clock') ?></span></article>
        <article class="stat-card dashboard-stat-completed"><div class="dashboard-stat-copy"><span>Tỷ lệ hoàn thành</span><strong><?= number_format($completionRate, 1, ',', '.') ?>%</strong></div><span class="dashboard-stat-icon"><?= icon('check') ?></span></article>
    </section>
    <section class="grid-2 report-grid report-services-grid">
        <section class="card report-table-card report-services-table screen-only">
            <div class="card-header"><h2>Chi tiết theo dịch vụ</h2></div>
            <?php if (!empty($report)): ?>
                <div class="table-wrap report-services-table-wrap">
                    <table>
                        <thead><tr><th>Nhóm dịch vụ</th><th>Dịch vụ</th><th>Yêu cầu</th><th>Hoàn thành</th><th class="text-right">Doanh thu</th><th class="text-right">Đã thu</th><th class="text-right">Chưa thu</th><th>Tỷ lệ</th></tr></thead>
                        <tbody>
                        <?php foreach ($report as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($row['service_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= (int) $row['request_count'] ?></td>
                                <td><?= (int) $row['completed_count'] ?></td>
                                <td class="text-right"><?= number_format((float) $row['revenue'], 0, ',', '.') ?>&nbsp;₫</td>
                                <td class="text-right"><?= number_format((float) $row['collected'], 0, ',', '.') ?>&nbsp;₫</td>
                                <td class="text-right"><?= number_format((float) $row['unpaid'], 0, ',', '.') ?>&nbsp;₫</td>
                                <td><?= number_format((float) $row['completion_rate'], 1, ',', '.') ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state"><span class="empty-state-icon"><?= icon('chart') ?></span><span>Chưa có dữ liệu dịch vụ trong kỳ.</span></div>
            <?php endif; ?>
        </section>
        <div class="report-print-all">
            <table>
                <thead><tr><th>Nhóm dịch vụ</th><th>Dịch vụ</th><th>Yêu cầu</th><th>Hoàn thành</th><th>Doanh thu</th><th>Đã thu</th><th>Chưa thu</th><th>Tỷ lệ</th></tr></thead>
                <tbody>
                <?php foreach ($printRows as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row['service_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int) $row['request_count'] ?></td>
                        <td><?= (int) $row['completed_count'] ?></td>
                        <td><?= number_format((float) $row['revenue'], 0, ',', '.') ?>&nbsp;₫</td>
                        <td><?= number_format((float) $row['collected'], 0, ',', '.') ?>&nbsp;₫</td>
                        <td><?= number_format((float) $row['unpaid'], 0, ',', '.') ?>&nbsp;₫</td>
                        <td><?= number_format((float) $row['completion_rate'], 1, ',', '.') ?>%</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <section class="card report-chart-card">
            <div class="card-header"><div><h2>Doanh thu theo nhóm</h2><p>Phân bổ theo kỳ báo cáo · Đơn vị: đồng</p></div></div>
            <?php if (!empty($categorySeries)): ?>
                <div class="chart-container chart-container-pie">
                    <canvas class="report-chart" data-chart="pie" data-value-unit="currency" data-series="<?= htmlspecialchars(json_encode($categorySeries, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>" aria-label="Biểu đồ tròn doanh thu theo nhóm dịch vụ" role="img"></canvas>
                </div>
            <?php else: ?>
                <div class="chart-container chart-empty"><div class="empty-state"><span class="empty-state-icon"><?= icon('chart') ?></span><span>Chưa có doanh thu theo nhóm.</span></div></div>
            <?php endif; ?>
        </section>
    </section>
    <section class="report-highlight"><strong><?= $summary['completed'] ?> yêu cầu hoàn thành trong kỳ</strong><p>Tỷ lệ hoàn thành <?= number_format($completionRate, 1, ',', '.') ?>% trên <?= $summary['requests'] ?> yêu cầu theo các dịch vụ.</p></section>
    <?php require __DIR__ . '/../../partials/pagination.php'; ?>
</section>
