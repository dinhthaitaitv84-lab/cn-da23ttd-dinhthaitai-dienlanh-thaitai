<div class="page-header">
    <p>Tra cứu hồ sơ, yêu cầu và tình trạng tài khoản khách hàng.</p>
</div>
<section class="card admin-list-card">
    <form class="toolbar" method="get" action="<?= htmlspecialchars(url('/customer/index'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-group search-input">
            <?= icon('search') ?>
            <label class="sr-only" for="customer-search">Tìm tên, SĐT hoặc email</label>
            <input id="customer-search" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Tìm tên, SĐT hoặc email">
        </div>
        <div class="toolbar-actions">
            <button type="submit" class="button">Tìm kiếm</button>
            <a class="button button-outline" href="<?= htmlspecialchars(url('/customer/index'), ENT_QUOTES, 'UTF-8') ?>">Xóa lọc</a>
        </div>
    </form>
    <div class="toolbar-summary"><?= (int) ($total ?? count($customers)) ?> khách hàng</div>
    <div class="table-wrap">
        <?php if (!empty($customers)): ?>
            <table>
                <thead><tr><th>Khách hàng</th><th class="text-center">Số yêu cầu</th><th class="text-right">Tổng chi tiêu</th><th class="hide-mobile">Ngày đăng ký</th><th>Tài khoản</th><th>Thao tác</th></tr></thead>
                <tbody>
                <?php foreach ($customers as $customer): ?>
                    <tr>
                        <td>
                            <div class="table-person-cell">
                                <span class="table-avatar" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr($customer['full_name'], 0, 1, 'UTF-8'), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="table-person-copy">
                                    <a class="table-primary-link" href="<?= htmlspecialchars(url('/customer/detail/' . (int) $customer['id']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($customer['full_name'], ENT_QUOTES, 'UTF-8') ?></a>
                                    <span class="table-subtext"><?= htmlspecialchars($customer['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="table-subtext"><?= htmlspecialchars($customer['email'], ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                            </div>
                        </td>
                        <td class="text-center"><?= (int) $customer['request_count'] ?></td>
                        <td class="text-right"><strong><?= number_format((float) $customer['total_spent'], 0, ',', '.') ?>&nbsp;₫</strong></td>
                        <td class="hide-mobile"><?= htmlspecialchars(date('d/m/Y', strtotime($customer['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="badge <?= (int) $customer['status'] === 1 ? 'badge-account-active' : 'badge-account-locked' ?>"><?= (int) $customer['status'] === 1 ? 'Hoạt động' : 'Đã khóa' ?></span></td>
                        <td>
                            <div class="table-actions text-actions">
                                <a class="text-action" title="Xem hồ sơ khách hàng" aria-label="Xem hồ sơ khách hàng <?= htmlspecialchars($customer['full_name'], ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(url('/customer/detail/' . (int) $customer['id']), ENT_QUOTES, 'UTF-8') ?>">Chi tiết</a>
                                <form method="post" action="<?= htmlspecialchars(url('/customer/status/' . (int) $customer['id']), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="status" value="<?= (int) $customer['status'] === 1 ? '0' : '1' ?>">
                                    <button class="text-action <?= (int) $customer['status'] === 1 ? 'text-action-danger' : 'text-action-neutral' ?>" type="submit" title="<?= (int) $customer['status'] === 1 ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?>" aria-label="<?= (int) $customer['status'] === 1 ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?> của <?= htmlspecialchars($customer['full_name'], ENT_QUOTES, 'UTF-8') ?>"><?= (int) $customer['status'] === 1 ? 'Khóa' : 'Mở' ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-state-icon"><?= icon('users') ?></span>
                <span>Không tìm thấy khách hàng.</span>
            </div>
        <?php endif; ?>
    </div>
    <?php require __DIR__ . '/../../partials/pagination.php'; ?>
</section>
