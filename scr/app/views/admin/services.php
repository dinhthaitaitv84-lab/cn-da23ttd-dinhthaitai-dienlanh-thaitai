<div class="page-header">
    <p>Quản lý danh sách dịch vụ, giá tham khảo và thời lượng.</p>
    <a class="button" href="<?= htmlspecialchars(url('/admin/serviceCreate'), ENT_QUOTES, 'UTF-8') ?>">Thêm dịch vụ</a>
</div>
<section class="card admin-list-card">
    <form class="toolbar" method="get" action="<?= htmlspecialchars(url('/admin/services'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-group">
            <label class="sr-only" for="category_id">Lọc theo nhóm dịch vụ</label>
            <select id="category_id" name="category_id">
                <option value="0">Tất cả nhóm</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group search-input">
            <?= icon('search') ?>
            <label class="sr-only" for="search">Tìm theo tên</label>
            <input id="search" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Tìm theo tên">
        </div>
        <div class="toolbar-actions">
            <button type="submit" class="button">Lọc</button>
            <a class="button button-outline" href="<?= htmlspecialchars(url('/admin/services'), ENT_QUOTES, 'UTF-8') ?>">Xóa lọc</a>
        </div>
    </form>
    <div class="toolbar-summary"><?= (int) ($total ?? count($services)) ?> dịch vụ</div>
    <div class="table-wrap">
        <?php if (!empty($services)): ?>
            <table>
                <thead><tr><th>Dịch vụ</th><th class="text-right">Giá cơ bản</th><th>Thời lượng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                <tbody>
                <?php foreach ($services as $service): ?>
                    <tr>
                        <td><strong class="table-primary-link"><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></strong><span class="table-subtext"><?= htmlspecialchars($service['category_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td class="text-right"><?= number_format((float) $service['base_price'], 0, ',', '.') ?>&nbsp;₫</td>
                        <td><?= (int) $service['est_minutes'] ?> phút</td>
                        <td><span class="badge <?= (int) $service['status'] === 1 ? 'badge-success' : 'badge-muted' ?>"><?= (int) $service['status'] === 1 ? 'Hiển thị' : 'Đang ẩn' ?></span></td>
                        <td>
                            <div class="table-actions text-actions">
                                <a class="text-action" title="Sửa dịch vụ" aria-label="Sửa <?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(url('/admin/serviceEdit/' . (int) $service['id']), ENT_QUOTES, 'UTF-8') ?>">Sửa</a>
                                <form method="post" action="<?= htmlspecialchars(url('/admin/serviceToggle/' . (int) $service['id']), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="text-action text-action-neutral" type="submit" title="<?= (int) $service['status'] === 1 ? 'Ẩn dịch vụ' : 'Hiện dịch vụ' ?>" aria-label="<?= (int) $service['status'] === 1 ? 'Ẩn dịch vụ' : 'Hiện dịch vụ' ?> <?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?>"><?= (int) $service['status'] === 1 ? 'Ẩn' : 'Hiện' ?></button>
                                </form>
                                <form method="post" action="<?= htmlspecialchars(url('/admin/serviceDelete/' . (int) $service['id']), ENT_QUOTES, 'UTF-8') ?>" data-confirm="Xóa dịch vụ này?">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="page" value="<?= (int) $page ?>">
                                    <input type="hidden" name="category_id" value="<?= (int) $categoryId ?>">
                                    <input type="hidden" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="text-action text-action-danger" type="submit" title="Xóa dịch vụ" aria-label="Xóa <?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?>">Xóa</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-state-icon"><?= icon('tool') ?></span>
                <span>Không tìm thấy dịch vụ.</span>
            </div>
        <?php endif; ?>
    </div>
    <?php require __DIR__ . '/../partials/pagination.php'; ?>
</section>
