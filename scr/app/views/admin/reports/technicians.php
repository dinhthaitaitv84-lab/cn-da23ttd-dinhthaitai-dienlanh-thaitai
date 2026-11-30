<?php
$reportType = 'technicians';
$summary = ['assigned' => 0, 'completed' => 0, 'revenue' => 0.0, 'collected' => 0.0, 'unpaid' => 0.0];
foreach ($printRows as $summaryRow) {
    $summary['assigned'] += (int) $summaryRow['assigned_count'];
    $summary['completed'] += (int) $summaryRow['completed_count'];
    $summary['revenue'] += (float) $summaryRow['revenue'];
    $summary['collected'] += (float) $summaryRow['collected'];
    $summary['unpaid'] += (float) $summaryRow['unpaid'];
}
?>
<section class="report-page">
    <?php require __DIR__ . '/_tools.php'; ?>
    <section class="grid-4 report-summary report-summary-six">
        <article class="stat-card dashboard-stat-total"><div class="dashboard-stat-copy"><span>Kỹ thuật viên</span><strong><?= count($printRows) ?></strong></div><span class="dashboard-stat-icon"><?= icon('users') ?></span></article>
        <article class="stat-card dashboard-stat-new"><div class="dashboard-stat-copy"><span>Công việc được giao</span><strong><?= $summary['assigned'] ?></strong></div><span class="dashboard-stat-icon"><?= icon('request') ?></span></article>
        <article class="stat-card dashboard-stat-completed"><div class="dashboard-stat-copy"><span>Đã hoàn thành</span><strong><?= $summary['completed'] ?></strong></div><span class="dashboard-stat-icon"><?= icon('check') ?></span></article>
        <article class="stat-card dashboard-stat-revenue"><div class="dashboard-stat-copy"><span>Tổng doanh thu</span><strong class="money-stat-value"><?= number_format($summary['revenue'], 0, ',', '.') ?>&nbsp;₫</strong></div><span class="dashboard-stat-icon"><?= icon('chart') ?></span></article>
        <article class="stat-card dashboard-stat-total"><div class="dashboard-stat-copy"><span>Đã thu</span><strong class="money-stat-value"><?= number_format($summary['collected'], 0, ',', '.') ?>&nbsp;₫</strong></div><span class="dashboard-stat-icon"><?= icon('check') ?></span></article>
        <article class="stat-card dashboard-stat-new"><div class="dashboard-stat-copy"><span>Chưa thu</span><strong class="money-stat-value"><?= number_format($summary['unpaid'], 0, ',', '.') ?>&nbsp;₫</strong></div><span class="dashboard-stat-icon"><?= icon('clock') ?></span></article>
    </section>
    <section class="grid-2 report-grid">
        <section class="card report-chart-card">
            <div class="card-header"><div><h2>So sánh số việc được giao và hoàn thành</h2><p>Theo kỳ báo cáo · Số yêu cầu</p></div></div>
            <?php if (!empty($chartRows)): ?>
                <div class="chart-container">
                    <canvas class="report-chart" data-chart="grouped-bar" data-value-unit="count" data-series="<?= htmlspecialchars(json_encode(array_map(function ($row) {
                        return ['label' => $row['technician_name'], 'assigned' => (int) $row['assigned_count'], 'completed' => (int) $row['completed_count']];
                    }, $chartRows), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>" aria-label="So sánh công việc kỹ thuật viên" role="img"></canvas>
                </div>
            <?php else: ?>
                <div class="chart-container chart-empty"><div class="empty-state"><span class="empty-state-icon"><?= icon('chart') ?></span><span>Chưa có dữ liệu công việc.</span></div></div>
            <?php endif; ?>
        </section>
        <section class="card report-table-card screen-only">
            <div class="card-header"><h2>Chi tiết theo kỹ thuật viên</h2></div>
            <?php if (!empty($report)): ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Kỹ thuật viên</th><th>Được giao</th><th>Hoàn thành</th><th class="text-right">Doanh thu</th><th class="text-right">Đã thu</th><th class="text-right">Chưa thu</th><th>Điểm đánh giá</th><th>Xử lý TB (giờ)</th></tr></thead>
                        <tbody>
                        <?php foreach ($report as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['technician_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= (int) $row['assigned_count'] ?></td>
                                <td><?= (int) $row['completed_count'] ?></td>
                                <td class="text-right"><?= number_format((float) $row['revenue'], 0, ',', '.') ?>&nbsp;₫</td>
                                <td class="text-right"><?= number_format((float) $row['collected'], 0, ',', '.') ?>&nbsp;₫</td>
                                <td class="text-right"><?= number_format((float) $row['unpaid'], 0, ',', '.') ?>&nbsp;₫</td>
                                <td><?= $row['average_rating'] === null ? '—' : number_format((float) $row['average_rating'], 2, ',', '.') ?></td>
                                <td><?= number_format((float) $row['average_hours'], 1, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state"><span class="empty-state-icon"><?= icon('users') ?></span><span>Chưa có dữ liệu kỹ thuật viên.</span></div>
            <?php endif; ?>
        </section>
    </section>
    <div class="report-print-all table-card">
        <table>
            <thead><tr><th>Kỹ thuật viên</th><th>Được giao</th><th>Hoàn thành</th><th>Doanh thu</th><th>Đã thu</th><th>Chưa thu</th><th>Điểm đánh giá</th><th>Xử lý TB (giờ)</th></tr></thead>
            <tbody>
            <?php foreach ($printRows as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row['technician_name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int) $row['assigned_count'] ?></td>
                    <td><?= (int) $row['completed_count'] ?></td>
                    <td><?= number_format((float) $row['revenue'], 0, ',', '.') ?>&nbsp;₫</td>
                    <td><?= number_format((float) $row['collected'], 0, ',', '.') ?>&nbsp;₫</td>
                    <td><?= number_format((float) $row['unpaid'], 0, ',', '.') ?>&nbsp;₫</td>
                    <td><?= $row['average_rating'] === null ? '—' : number_format((float) $row['average_rating'], 2, ',', '.') ?></td>
                    <td><?= number_format((float) $row['average_hours'], 1, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <section class="report-highlight"><strong><?= $summary['completed'] ?> yêu cầu hoàn thành trong kỳ</strong><p><?= $summary['assigned'] ?> công việc được giao · Doanh thu <?= number_format($summary['revenue'], 0, ',', '.') ?>&nbsp;₫ · Đã thu <?= number_format($summary['collected'], 0, ',', '.') ?>&nbsp;₫ · Chưa thu <?= number_format($summary['unpaid'], 0, ',', '.') ?>&nbsp;₫.</p></section>
    <?php require __DIR__ . '/../../partials/pagination.php'; ?>
</section>
