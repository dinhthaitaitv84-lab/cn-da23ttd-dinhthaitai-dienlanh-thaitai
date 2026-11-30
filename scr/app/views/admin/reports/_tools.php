<header class="report-page-heading">
    <div>
        <span class="report-page-eyebrow">PHÂN TÍCH &amp; BÁO CÁO</span>
        <h1><?= htmlspecialchars((string) ($title ?? 'Báo cáo quản trị'), ENT_QUOTES, 'UTF-8') ?></h1>
        <p>Tổng hợp hoạt động và hiệu quả vận hành theo thời gian.</p>
    </div>
    <div class="report-period-card">
        <span>KỲ ĐANG XEM</span>
        <strong><?= htmlspecialchars(date('d/m/Y', strtotime($filters['from'])), ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars(date('d/m/Y', strtotime($filters['to'])), ENT_QUOTES, 'UTF-8') ?></strong>
    </div>
</header>
<nav class="report-tabs" aria-label="Các báo cáo">
    <a class="<?= $reportType === 'index' ? 'active' : '' ?>" href="<?= htmlspecialchars(url('/report/index'), ENT_QUOTES, 'UTF-8') ?>">Tổng quan</a>
    <a class="<?= $reportType === 'services' ? 'active' : '' ?>" href="<?= htmlspecialchars(url('/report/services'), ENT_QUOTES, 'UTF-8') ?>">Dịch vụ</a>
    <a class="<?= $reportType === 'technicians' ? 'active' : '' ?>" href="<?= htmlspecialchars(url('/report/technicians'), ENT_QUOTES, 'UTF-8') ?>">Kỹ thuật viên</a>
    <a class="<?= $reportType === 'status' ? 'active' : '' ?>" href="<?= htmlspecialchars(url('/report/status'), ENT_QUOTES, 'UTF-8') ?>">Trạng thái</a>
    <a class="<?= $reportType === 'parts' ? 'active' : '' ?>" href="<?= htmlspecialchars(url('/report/parts'), ENT_QUOTES, 'UTF-8') ?>">Linh kiện</a>
</nav>
<form class="card report-toolbar" method="get" action="<?= htmlspecialchars(url('/report/' . rawurlencode($reportType)), ENT_QUOTES, 'UTF-8') ?>">
    <div class="report-toolbar-main">
        <div class="report-date-controls">
            <div class="report-date-fields">
                <div class="form-group">
                    <label for="report-from">Từ ngày</label>
                    <input id="report-from" type="date" name="from" value="<?= htmlspecialchars($filters['from'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="form-group">
                    <label for="report-to">Đến ngày</label>
                    <input id="report-to" type="date" name="to" value="<?= htmlspecialchars($filters['to'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
            </div>
            <button class="report-apply-button" type="submit"><?= icon('search') ?> Áp dụng</button>
        </div>
        <div class="report-quick-range">
            <span class="report-tool-label">Chọn khoảng nhanh</span>
            <div class="report-filter-actions">
                <button class="button button-outline" type="button" data-report-quick="7days">7 ngày</button>
                <button class="button button-outline" type="button" data-report-quick="30days">30 ngày</button>
                <button class="button button-outline" type="button" data-report-quick="month">Tháng này</button>
                <button class="button button-outline" type="button" data-report-quick="today">Hôm nay</button>
                <button class="button button-outline" type="button" data-report-quick="year">Năm nay</button>
            </div>
        </div>
    </div>
    <div class="report-toolbar-footer">
        <span class="report-tool-label">Xuất báo cáo</span>
        <div class="report-export-actions">
            <?php $exportUrl = url('/report/export/' . rawurlencode($reportType) . '?from=' . rawurlencode($filters['from']) . '&to=' . rawurlencode($filters['to'])); ?>
            <a class="button button-outline" href="<?= htmlspecialchars($exportUrl . '&format=csv', ENT_QUOTES, 'UTF-8') ?>">Xuất CSV</a>
            <a class="button button-outline" href="<?= htmlspecialchars($exportUrl . '&format=xlsx', ENT_QUOTES, 'UTF-8') ?>">Xuất Excel</a>
            <a class="button button-outline" href="<?= htmlspecialchars($exportUrl . '&format=pdf', ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">Xuất PDF</a>
            <button class="button button-outline" type="button" data-print-report>In báo cáo</button>
        </div>
    </div>
</form>
