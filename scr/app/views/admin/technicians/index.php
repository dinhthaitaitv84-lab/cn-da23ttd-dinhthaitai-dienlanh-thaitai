<div class="page-header">
    <p>Quản lý hồ sơ, trạng thái làm việc và tài khoản của đội ngũ.</p>
    <a class="button" href="<?= htmlspecialchars(url('/technician/create'), ENT_QUOTES, 'UTF-8') ?>">Thêm kỹ thuật viên</a>
</div>
<section class="card admin-list-card">
    <form class="toolbar technician-search" method="get" action="<?= htmlspecialchars(url('/technician/index'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-group search-input">
            <?= icon('search') ?>
            <label class="sr-only" for="search">Tìm theo tên</label>
            <input id="search" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" maxlength="100" placeholder="Tìm theo tên">
        </div>
        <div class="toolbar-actions">
            <button type="submit" class="button">Tìm</button>
            <a class="button button-outline" href="<?= htmlspecialchars(url('/technician/index'), ENT_QUOTES, 'UTF-8') ?>">Xóa lọc</a>
        </div>
    </form>
    <div class="toolbar-summary"><?= (int) ($total ?? count($technicians)) ?> kỹ thuật viên</div>
    <div class="table-wrap">
        <?php if (!empty($technicians)): ?>
            <table>
                <thead><tr><th>Kỹ thuật viên</th><th>Chuyên môn</th><th>Kinh nghiệm</th><th>Làm việc</th><th>Tài khoản</th><th class="text-center">Đang xử lý</th><th>Thao tác</th></tr></thead>
                <tbody>
                <?php foreach ($technicians as $technician): ?>
                    <tr>
                        <td>
                            <div class="table-person-cell">
                                <span class="table-avatar" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr($technician['full_name'], 0, 1, 'UTF-8'), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="table-person-copy">
                                    <strong class="table-primary-link"><?= htmlspecialchars($technician['full_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="table-subtext"><?= htmlspecialchars($technician['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="table-subtext"><?= htmlspecialchars($technician['email'], ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($technician['specialty'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int) $technician['experience_years'] ?> năm</td>
                        <td><span class="badge badge-tech-<?= htmlspecialchars($technician['technician_status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(['available' => 'Sẵn sàng', 'busy' => 'Bận', 'off' => 'Ngừng'][$technician['technician_status']] ?? $technician['technician_status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><span class="badge <?= (int) $technician['account_status'] === 1 ? 'badge-account-active' : 'badge-account-locked' ?>"><?= (int) $technician['account_status'] === 1 ? 'Hoạt động' : 'Đã khóa' ?></span></td>
                        <td class="text-center"><strong><?= (int) $technician['active_requests'] ?></strong></td>
                        <td>
                            <div class="table-actions technician-actions text-actions">
                                <a class="text-action" title="Sửa thông tin kỹ thuật viên" aria-label="Sửa thông tin <?= htmlspecialchars($technician['full_name'], ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(url('/technician/edit/' . (int) $technician['id']), ENT_QUOTES, 'UTF-8') ?>">Sửa</a>
                                <form method="post" action="<?= htmlspecialchars(url('/technician/accountStatus/' . (int) $technician['id']), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="status" value="<?= (int) $technician['account_status'] === 1 ? 0 : 1 ?>">
                                    <button class="text-action <?= (int) $technician['account_status'] === 1 ? 'text-action-danger' : 'text-action-neutral' ?>" type="submit" title="<?= (int) $technician['account_status'] === 1 ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?>" aria-label="<?= (int) $technician['account_status'] === 1 ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?> của <?= htmlspecialchars($technician['full_name'], ENT_QUOTES, 'UTF-8') ?>"><?= (int) $technician['account_status'] === 1 ? 'Khóa' : 'Mở' ?></button>
                                </form>
                                <form method="post" action="<?= htmlspecialchars(url('/technician/delete/' . (int) $technician['id']), ENT_QUOTES, 'UTF-8') ?>" data-confirm="Xóa kỹ thuật viên này? Chỉ xóa được khi chưa được phân công yêu cầu.">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="page" value="<?= (int) $page ?>">
                                    <input type="hidden" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="text-action text-action-danger" type="submit" title="Xóa kỹ thuật viên" aria-label="Xóa <?= htmlspecialchars($technician['full_name'], ENT_QUOTES, 'UTF-8') ?>">Xóa</button>
                                </form>
                                <button class="button button-secondary technician-status-trigger" type="button" aria-expanded="false" aria-controls="technician-status-card"
                                    data-technician-status-trigger
                                    data-technician-id="<?= (int) $technician['id'] ?>"
                                    data-technician-name="<?= htmlspecialchars($technician['full_name'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-current-status="<?= htmlspecialchars($technician['technician_status'], ENT_QUOTES, 'UTF-8') ?>">Trạng thái</button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-state-icon"><?= icon('tool') ?></span>
                <span>Không tìm thấy kỹ thuật viên.</span>
            </div>
        <?php endif; ?>
    </div>
    <?php require __DIR__ . '/../../partials/pagination.php'; ?>
</section>
<section class="card technician-status-card" id="technician-status-card" data-technician-status-panel hidden>
    <div class="technician-status-heading">
        <div>
            <h2>Cập nhật trạng thái · <span data-technician-status-name></span></h2>
            <p>Chọn trạng thái làm việc và lưu thay đổi.</p>
        </div>
        <button class="button button-secondary" type="button" data-close-technician-status>Đóng</button>
    </div>
    <form class="technician-status-form" method="post" action="<?= htmlspecialchars(url('/technician/status/'), ENT_QUOTES, 'UTF-8') ?>" data-action-prefix="<?= htmlspecialchars(url('/technician/status/'), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
        <fieldset class="state-options">
            <legend>Trạng thái làm việc</legend>
            <?php foreach (['available' => 'Sẵn sàng', 'busy' => 'Bận', 'off' => 'Ngừng'] as $value => $label): ?>
                <label class="state-option">
                    <input type="radio" name="status" value="<?= $value ?>" required>
                    <span><?= $label ?></span>
                </label>
            <?php endforeach; ?>
        </fieldset>
        <button type="submit">Lưu trạng thái</button>
    </form>
</section>
