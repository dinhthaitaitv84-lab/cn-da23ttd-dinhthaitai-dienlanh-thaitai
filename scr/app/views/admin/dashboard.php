<?php
$dashboardRevenueTotal = array_sum(array_column($dashboardRevenue['items'], 'value'));
$unassignedPhoneOrderCount = (int) ($stats['unassigned_phone'] ?? 0);
$pendingRequestsCount = (int) $stats['pending'] + $unassignedPhoneOrderCount;
$otherRequestStatuses = max(0, (int) $stats['requests'] - (int) $stats['pending'] - (int) $stats['completed']);
$dashboardStatusSeries = [
    ['label' => 'Chờ tiếp nhận', 'value' => (int) $stats['pending']],
    ['label' => 'Hoàn thành', 'value' => (int) $stats['completed']],
    ['label' => 'Trạng thái khác', 'value' => $otherRequestStatuses],
];
?>
<section class="dashboard-grid grid-4">
    <article class="dashboard-card stat-card dashboard-stat-new">
        <div class="dashboard-stat-copy">
            <span>Yêu cầu mới</span>
            <strong><?= (int) $stats['pending'] ?></strong>
        </div>
        <span class="dashboard-stat-icon"><?= icon('request') ?></span>
    </article>
    <article class="dashboard-card stat-card dashboard-stat-total">
        <div class="dashboard-stat-copy">
            <span>Tổng yêu cầu</span>
            <strong><?= (int) $stats['requests'] ?></strong>
        </div>
        <span class="dashboard-stat-icon"><?= icon('clock') ?></span>
    </article>
    <article class="dashboard-card stat-card dashboard-stat-completed">
        <div class="dashboard-stat-copy">
            <span>Đã hoàn thành</span>
            <strong><?= (int) $stats['completed'] ?></strong>
        </div>
        <span class="dashboard-stat-icon"><?= icon('check') ?></span>
    </article>
    <article class="dashboard-card stat-card dashboard-stat-revenue">
        <div class="dashboard-stat-copy">
            <span>Doanh thu 7 ngày</span>
            <strong class="money-stat-value"><?= number_format((float) $dashboardRevenueTotal, 0, ',', '.') ?>&nbsp;₫</strong>
        </div>
        <span class="dashboard-stat-icon"><?= icon('chart') ?></span>
    </article>
</section>

<section class="dashboard-report-grid grid-2">
    <article class="card report-chart-card">
        <div class="dashboard-card-heading card-header">
            <div>
                <h2>Doanh thu</h2>
                <p>7 ngày gần nhất · Đơn vị: đồng</p>
            </div>
            <a href="<?= htmlspecialchars(url('/report/index'), ENT_QUOTES, 'UTF-8') ?>">Xem báo cáo</a>
        </div>
        <div class="chart-container">
            <canvas class="report-chart" data-chart="line" data-empty-message="Chưa có doanh thu trong 7 ngày gần nhất." data-value-unit="currency" data-series="<?= htmlspecialchars(json_encode($dashboardRevenue['items'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>" aria-label="Doanh thu bảy ngày gần nhất" role="img"></canvas>
        </div>
        <div class="dashboard-chart-legend"><span></span>Doanh thu dịch vụ</div>
    </article>

    <article class="card report-chart-card dashboard-status-summary">
        <div class="dashboard-card-heading card-header">
            <div>
                <h2>Tình hình yêu cầu</h2>
                <p>Phân bổ theo trạng thái hiện tại</p>
            </div>
            <a href="<?= htmlspecialchars(url('/report/status'), ENT_QUOTES, 'UTF-8') ?>">Xem báo cáo</a>
        </div>
        <div class="chart-container">
            <canvas class="report-chart" data-chart="pie" data-value-unit="count" data-empty-message="Chưa có yêu cầu để phân bổ theo trạng thái." data-series="<?= htmlspecialchars(json_encode($dashboardStatusSeries, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>" aria-label="Phân bổ yêu cầu theo trạng thái" role="img"></canvas>
        </div>
    </article>
</section>

<section class="dashboard-action-grid grid-2">
    <article class="dashboard-pending-callout">
        <span class="dashboard-callout-label">CẦN XỬ LÝ</span>
        <div class="dashboard-pending-summary">
            <strong class="dashboard-pending-count"><?= $pendingRequestsCount ?></strong>
            <div>
                <h2><?= $pendingRequestsCount > 0 ? 'yêu cầu cần xử lý' : 'Không có yêu cầu tồn đọng' ?></h2>
                <p>
                    <?php if ($unassignedPhoneOrderCount > 0): ?>
                        <?= $unassignedPhoneOrderCount ?> đơn hotline chưa có kỹ thuật viên.
                    <?php elseif ($pendingRequestsCount > 0): ?>
                        Tiếp nhận sớm để bắt đầu xử lý yêu cầu.
                    <?php else: ?>
                        Yêu cầu mới sẽ hiển thị tại đây.
                    <?php endif; ?>
                </p>
            </div>
        </div>
        <a class="button" href="<?= htmlspecialchars(url('/admin/requests'), ENT_QUOTES, 'UTF-8') ?>">Xem yêu cầu</a>
    </article>
    <article class="card dashboard-top-technicians">
        <div class="dashboard-card-heading card-header">
            <div>
                <h2>Kỹ thuật viên nổi bật</h2>
                <p>Top 3 · 7 ngày gần nhất</p>
            </div>
        </div>
        <?php if (!empty($topTechnicians)): ?>
            <ol>
                <?php foreach ($topTechnicians as $index => $technician): ?>
                    <li>
                        <span class="dashboard-rank"><?= sprintf('%02d', $index + 1) ?></span>
                        <div class="dashboard-technician-copy">
                            <strong><?= htmlspecialchars($technician['full_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <small><?= (int) $technician['completed_count'] ?> việc hoàn thành</small>
                        </div>
                        <strong class="dashboard-technician-revenue money-stat-value"><?= number_format((float) $technician['revenue'], 0, ',', '.') ?>&nbsp;₫</strong>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php else: ?>
            <div class="empty-state dashboard-empty-state">
                <span class="empty-state-icon" aria-hidden="true"><?= icon('users') ?></span>
                <p>Chưa có việc hoàn thành trong 7 ngày gần nhất.</p>
            </div>
        <?php endif; ?>
        <a class="dashboard-card-link" href="<?= htmlspecialchars(url('/technician/index'), ENT_QUOTES, 'UTF-8') ?>">Xem tất cả kỹ thuật viên</a>
    </article>
</section>
