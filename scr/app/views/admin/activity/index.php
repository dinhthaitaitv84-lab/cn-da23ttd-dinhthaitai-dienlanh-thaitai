<div class="page-header">
    <p>Theo dõi đăng nhập, đăng xuất và thao tác gửi dữ liệu trên toàn hệ thống.</p>
    <span class="badge badge-muted"><?= (int) $total ?> hoạt động</span>
</div>
<section class="card admin-list-card">
    <form class="filter-form" method="get" action="<?= htmlspecialchars(url('/activity/index'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-group">
            <label for="activity-search">Từ khóa</label>
            <input id="activity-search" type="search" name="search" value="<?= htmlspecialchars($filters['search'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Tên, hoạt động hoặc đường dẫn">
        </div>
        <div class="form-group">
            <label for="activity-role">Vai trò</label>
            <select id="activity-role" name="role">
                <option value="">Tất cả vai trò</option>
                <option value="admin" <?= $filters['role'] === 'admin' ? 'selected' : '' ?>>Quản trị viên</option>
                <option value="technician" <?= $filters['role'] === 'technician' ? 'selected' : '' ?>>Kỹ thuật viên</option>
                <option value="customer" <?= $filters['role'] === 'customer' ? 'selected' : '' ?>>Khách hàng</option>
                <option value="guest" <?= $filters['role'] === 'guest' ? 'selected' : '' ?>>Khách chưa đăng nhập</option>
            </select>
        </div>
        <div class="form-group">
            <label for="activity-from">Từ ngày</label>
            <input id="activity-from" type="date" name="from" value="<?= htmlspecialchars($filters['from'], ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="form-group">
            <label for="activity-to">Đến ngày</label>
            <input id="activity-to" type="date" name="to" value="<?= htmlspecialchars($filters['to'], ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <input type="hidden" name="per_page" value="<?= (int) $perPage ?>">
        <button class="button" type="submit">Lọc lịch sử</button>
    </form>

    <?php if ($filterError !== ''): ?>
        <div class="flash flash-error"><?= htmlspecialchars($filterError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="table-wrap">
        <?php if (!empty($logs)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Thời gian</th>
                        <th>Người thực hiện</th>
                        <th>Vai trò</th>
                        <th>Hoạt động</th>
                        <th>Đường dẫn</th>
                        <th>Mã phản hồi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <?php
                        $roleLabels = [
                            'admin' => 'Quản trị viên',
                            'technician' => 'Kỹ thuật viên',
                            'customer' => 'Khách hàng',
                            'guest' => 'Khách',
                        ];
                        ?>
                        <tr>
                            <td><?= htmlspecialchars(date('d/m/Y H:i:s', strtotime($log['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><strong><?= htmlspecialchars($log['actor_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td><span class="badge badge-muted"><?= htmlspecialchars($roleLabels[$log['actor_role']] ?? $log['actor_role'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><?= htmlspecialchars($log['event_label'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <code><?= htmlspecialchars($log['route_path'], ENT_QUOTES, 'UTF-8') ?></code>
                                <span class="muted-text"><?= htmlspecialchars($log['http_method'], ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td><span class="badge badge-muted"><?= (int) $log['response_code'] ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-state-icon"><?= icon('clock') ?></span>
                <span>Chưa có hoạt động phù hợp với bộ lọc.</span>
            </div>
        <?php endif; ?>
    </div>
    <?php require __DIR__ . '/../../partials/pagination.php'; ?>
</section>
