<div class="page-header">
    <p>Quản lý các nhóm thiết bị và dịch vụ đang cung cấp.</p>
    <a class="button" href="<?= htmlspecialchars(url('/admin/categoryCreate'), ENT_QUOTES, 'UTF-8') ?>">Thêm nhóm dịch vụ</a>
</div>
<section class="card admin-list-card">
    <div class="toolbar">
        <span class="toolbar-summary"><?= (int) ($total ?? count($categories)) ?> nhóm dịch vụ</span>
    </div>
    <div class="table-wrap">
        <?php if (!empty($categories)): ?>
            <table>
                <thead><tr><th>Nhóm dịch vụ</th><th>Mô tả</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                <tbody>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td><strong class="table-primary-link"><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><span class="table-truncate" title="<?= htmlspecialchars($category['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($category['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><span class="badge <?= (int) $category['status'] === 1 ? 'badge-success' : 'badge-muted' ?>"><?= (int) $category['status'] === 1 ? 'Hiển thị' : 'Đang ẩn' ?></span></td>
                        <td>
                            <div class="table-actions text-actions">
                                <a class="text-action" title="Sửa nhóm dịch vụ" aria-label="Sửa nhóm <?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(url('/admin/categoryEdit/' . (int) $category['id']), ENT_QUOTES, 'UTF-8') ?>">Sửa</a>
                                <form method="post" action="<?= htmlspecialchars(url('/admin/categoryToggle/' . (int) $category['id']), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="text-action text-action-neutral" type="submit" title="<?= (int) $category['status'] === 1 ? 'Ẩn nhóm dịch vụ' : 'Hiện nhóm dịch vụ' ?>" aria-label="<?= (int) $category['status'] === 1 ? 'Ẩn nhóm dịch vụ' : 'Hiện nhóm dịch vụ' ?> <?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>"><?= (int) $category['status'] === 1 ? 'Ẩn' : 'Hiện' ?></button>
                                </form>
                                <form method="post" action="<?= htmlspecialchars(url('/admin/categoryDelete/' . (int) $category['id']), ENT_QUOTES, 'UTF-8') ?>" data-confirm="Xóa nhóm dịch vụ này?">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="page" value="<?= (int) $page ?>">
                                    <button class="text-action text-action-danger" type="submit" title="Xóa nhóm dịch vụ" aria-label="Xóa nhóm <?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>">Xóa</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-state-icon"><?= icon('folder') ?></span>
                <span>Chưa có nhóm dịch vụ.</span>
            </div>
        <?php endif; ?>
    </div>
    <?php require __DIR__ . '/../partials/pagination.php'; ?>
</section>
