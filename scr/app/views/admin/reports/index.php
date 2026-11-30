<?php $reportType = 'index'; ?>
<section class="report-page">
    <?php require __DIR__ . '/_tools.php'; ?>
    <section class="grid-4 report-summary report-summary-six">
        <article class="stat-card dashboard-stat-revenue"><div class="dashboard-stat-copy"><span>Tổng doanh thu</span><strong class="money-stat-value"><?= number_format((float) $report['revenue'], 0, ',', '.') ?>&nbsp;₫</strong></div><span class="dashboard-stat-icon"><?= icon('chart') ?></span></article>
        <article class="stat-card dashboard-stat-total"><div class="dashboard-stat-copy"><span>Đã thu</span><strong class="money-stat-value"><?= number_format((float) $report['collected'], 0, ',', '.') ?>&nbsp;₫</strong></div><span class="dashboard-stat-icon"><?= icon('check') ?></span></article>
        <article class="stat-card dashboard-stat-new"><div class="dashboard-stat-copy"><span>Chưa thu</span><strong class="money-stat-value"><?= number_format((float) $report['unpaid'], 0, ',', '.') ?>&nbsp;₫</strong></div><span class="dashboard-stat-icon"><?= icon('clock') ?></span></article>
        <article class="stat-card dashboard-stat-completed"><div class="dashboard-stat-copy"><span>Yêu cầu hoàn thành</span><strong><?= (int) $report['completed'] ?></strong></div><span class="dashboard-stat-icon"><?= icon('request') ?></span></article>
        <article class="stat-card dashboard-stat-total"><div class="dashboard-stat-copy"><span>Giá trị trung bình/đơn</span><strong class="money-stat-value"><?= number_format((float) $report['average_order'], 0, ',', '.') ?>&nbsp;₫</strong></div><span class="dashboard-stat-icon"><?= icon('chart') ?></span></article>
        <article class="stat-card dashboard-stat-revenue"><div class="dashboard-stat-copy"><span>Điểm đánh giá trung bình</span><strong><?= number_format((float) $report['average_rating'], 2, ',', '.') ?> / 5</strong></div><span class="dashboard-stat-icon"><?= icon('star') ?></span></article>
    </section>
    <section class="card report-chart-card">
        <div class="card-header">
            <div><h2>Doanh thu <?= $report['revenue_series']['monthly'] ? 'theo tháng' : 'theo ngày' ?></h2><p><?= htmlspecialchars(date('d/m/Y', strtotime($filters['from'])), ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars(date('d/m/Y', strtotime($filters['to'])), ENT_QUOTES, 'UTF-8') ?> · Đơn vị: đồng</p></div>
        </div>
        <?php if (!empty($report['revenue_series']['items'])): ?>
            <div class="chart-container">
                <canvas class="report-chart" data-chart="line" data-value-unit="currency" data-series="<?= htmlspecialchars(json_encode($report['revenue_series']['items'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>" aria-label="Biểu đồ doanh thu" role="img"></canvas>
            </div>
            <p class="chart-legend chart-legend-line"><span></span>Doanh thu dịch vụ</p>
        <?php else: ?>
            <div class="chart-container chart-empty"><div class="empty-state"><span class="empty-state-icon"><?= icon('chart') ?></span><span>Chưa có dữ liệu doanh thu trong kỳ.</span></div></div>
        <?php endif; ?>
    </section>
    <section class="report-highlight"><strong><?= (int) $report['completed'] ?> yêu cầu hoàn thành trong kỳ</strong><p>Tổng doanh thu <?= number_format((float) $report['revenue'], 0, ',', '.') ?>&nbsp;₫ · Đã thu <?= number_format((float) $report['collected'], 0, ',', '.') ?>&nbsp;₫ · Chưa thu <?= number_format((float) $report['unpaid'], 0, ',', '.') ?>&nbsp;₫ · Điểm đánh giá trung bình <?= number_format((float) $report['average_rating'], 2, ',', '.') ?>/5.</p></section>
</section>
