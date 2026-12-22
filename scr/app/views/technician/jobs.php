<div class="page-header">
    <p>Danh sách yêu cầu được phân công cho bạn.</p>
    <a class="button button-secondary" href="<?= htmlspecialchars(url('/technicianWork/schedule'), ENT_QUOTES, 'UTF-8') ?>">Lịch làm việc</a>
</div>
<form class="toolbar technician-jobs-toolbar" method="get" action="<?= htmlspecialchars(url('/technicianWork/jobs'), ENT_QUOTES, 'UTF-8') ?>">
    <div class="form-group">
        <label for="status">Trạng thái</label>
        <select id="status" name="status">
            <option value="">Tất cả trạng thái</option>
            <?php foreach ($statuses as $value => $label): ?>
                <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" <?= $selectedStatus === $value ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label for="search">Tìm theo mã</label>
        <input id="search" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" maxlength="40">
    </div>
    <div class="toolbar-actions"><button type="submit">Lọc</button></div>
</form>
<nav class="technician-job-chips" aria-label="Lọc theo trạng thái">
    <?php
    $allJobsUrl = url('/technicianWork/jobs?' . http_build_query(['search' => $search]));
    ?>
    <a class="badge badge-status<?= $selectedStatus === '' ? ' is-active' : '' ?>" href="<?= htmlspecialchars($allJobsUrl, ENT_QUOTES, 'UTF-8') ?>">Tất cả</a>
    <?php foreach ($statuses as $value => $label): ?>
        <a class="badge badge-status<?= $selectedStatus === $value ? ' is-active' : '' ?>" href="<?= htmlspecialchars(url('/technicianWork/jobs?' . http_build_query(['status' => $value, 'search' => $search])), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a>
    <?php endforeach; ?>
</nav>
<section class="card technician-job-list">
    <div class="card-header"><h2>Danh sách công việc</h2></div>
    <?php if (!empty($jobs)): ?>
        <div class="table-wrap">
            <table class="technician-job-table">
                <thead><tr><th>Mã</th><th>Tiêu đề</th><th>Khách hàng</th><th>Dịch vụ</th><th>Trạng thái</th><th>Ưu tiên</th><th>Thời gian hẹn</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($jobs as $job): ?>
                    <tr>
                        <td data-label="Mã"><strong><?= htmlspecialchars($job['code'], ENT_QUOTES, 'UTF-8') ?></strong><?php if (($job['source'] ?? 'web') === 'phone'): ?><br><span class="badge badge-success">Hotline</span><?php endif; ?></td>
                        <td data-label="Tiêu đề"><?= htmlspecialchars($job['title'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td data-label="Khách hàng"><?= ($job['source'] ?? 'web') === 'phone' ? htmlspecialchars($job['customer_name'] ?? '', ENT_QUOTES, 'UTF-8') : '' ?></td>
                        <td data-label="Dịch vụ"><?= htmlspecialchars($job['service_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td data-label="Trạng thái"><span class="badge badge-status badge-<?= htmlspecialchars($job['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statuses[$job['status']] ?? $job['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td data-label="Ưu tiên"><span class="badge badge-priority badge-priority-<?= htmlspecialchars($job['priority'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(['low' => 'Thấp', 'normal' => 'Bình thường', 'high' => 'Cao', 'urgent' => 'Khẩn cấp'][$job['priority']] ?? $job['priority'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td data-label="Thời gian hẹn"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($job['preferred_time'])), ENT_QUOTES, 'UTF-8') ?></td>
                        <td data-label="Thao tác"><a class="button button-secondary" href="<?= htmlspecialchars(url('/technicianWork/detail/' . (int) $job['id']), ENT_QUOTES, 'UTF-8') ?>">Xem</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state"><span class="empty-state-icon"><?= icon('search') ?></span><span>Không tìm thấy công việc.</span></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../partials/pagination.php'; ?>
