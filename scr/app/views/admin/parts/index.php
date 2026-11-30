<div class="page-header">
    <p>Quản lý danh sách linh kiện, giá bán và số lượng tồn kho.</p>
    <a class="button" href="<?= htmlspecialchars(url('/part/create'), ENT_QUOTES, 'UTF-8') ?>">Thêm linh kiện</a>
</div>
<section class="card admin-list-card">
    <form class="toolbar" method="get" action="<?= htmlspecialchars(url('/part/index'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-group search-input">
            <?= icon('search') ?>
            <label class="sr-only" for="part-search">Tìm tên hoặc SKU</label>
            <input id="part-search" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Tìm tên hoặc SKU">
        </div>
        <div class="form-group form-check">
            <label><input type="checkbox" name="low_stock" value="1" <?= $lowStock ? 'checked' : '' ?>> Sắp hết hàng (tồn kho ≤ 5)</label>
        </div>
        <div class="toolbar-actions">
            <button type="submit" class="button">Lọc</button>
            <a class="button button-outline" href="<?= htmlspecialchars(url('/part/index'), ENT_QUOTES, 'UTF-8') ?>">Xóa lọc</a>
        </div>
    </form>
    <div class="toolbar-summary"><?= (int) ($total ?? count($parts)) ?> linh kiện</div>
    <div class="table-wrap">
        <?php if (!empty($parts)): ?>
            <table>
                <thead><tr><th>Linh kiện</th><th>Đơn vị</th><th class="text-right">Giá</th><th>Tồn kho</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                <tbody>
                <?php foreach ($parts as $part): ?>
                    <tr class="<?= (int) $part['stock_qty'] <= 5 ? 'inventory-low-stock-row' : '' ?>">
                        <td><strong class="table-primary-link"><?= htmlspecialchars($part['name'], ENT_QUOTES, 'UTF-8') ?></strong><span class="table-subtext">SKU: <?= htmlspecialchars($part['sku'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><?= htmlspecialchars($part['unit'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-right"><?= number_format((float) $part['price'], 0, ',', '.') ?>&nbsp;₫</td>
                        <td>
                            <strong class="<?= (int) $part['stock_qty'] <= 5 ? 'stock-low-count' : '' ?>"><?= (int) $part['stock_qty'] ?></strong>
                            <?php if ((int) $part['stock_qty'] <= 5): ?><span class="badge stock-low-badge">Sắp hết</span><?php endif; ?>
                        </td>
                        <td><span class="badge <?= (int) $part['status'] === 1 ? 'badge-success' : 'badge-muted' ?>"><?= (int) $part['status'] === 1 ? 'Hiển thị' : 'Đang ẩn' ?></span></td>
                        <td>
                            <div class="table-actions text-actions">
                                <a class="text-action" title="Sửa linh kiện" aria-label="Sửa <?= htmlspecialchars($part['name'], ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(url('/part/edit/' . (int) $part['id']), ENT_QUOTES, 'UTF-8') ?>">Sửa</a>
                                <form class="part-stock-form" method="post" action="<?= htmlspecialchars(url('/part/stock/' . (int) $part['id']), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                    <label class="sr-only" for="stock-<?= (int) $part['id'] ?>">Số lượng nhập kho</label>
                                    <input class="inline-number" id="stock-<?= (int) $part['id'] ?>" type="number" name="quantity" min="1" step="1" required>
                                    <button class="text-action text-action-neutral" type="submit" title="Nhập kho" aria-label="Nhập kho <?= htmlspecialchars($part['name'], ENT_QUOTES, 'UTF-8') ?>">Nhập kho</button>
                                </form>
                                <form method="post" action="<?= htmlspecialchars(url('/part/status/' . (int) $part['id']), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="status" value="<?= (int) $part['status'] === 1 ? '0' : '1' ?>">
                                    <button class="text-action text-action-neutral" type="submit" title="<?= (int) $part['status'] === 1 ? 'Ẩn linh kiện' : 'Hiện linh kiện' ?>" aria-label="<?= (int) $part['status'] === 1 ? 'Ẩn linh kiện' : 'Hiện linh kiện' ?> <?= htmlspecialchars($part['name'], ENT_QUOTES, 'UTF-8') ?>"><?= (int) $part['status'] === 1 ? 'Ẩn' : 'Hiện' ?></button>
                                </form>
                                <form method="post" action="<?= htmlspecialchars(url('/part/delete/' . (int) $part['id']), ENT_QUOTES, 'UTF-8') ?>" data-confirm="Xác nhận xóa linh kiện này?">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="page" value="<?= (int) $page ?>">
                                    <input type="hidden" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="low_stock" value="<?= $lowStock ? '1' : '0' ?>">
                                    <button class="text-action text-action-danger" type="submit" title="Xóa linh kiện" aria-label="Xóa <?= htmlspecialchars($part['name'], ENT_QUOTES, 'UTF-8') ?>">Xóa</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-state-icon"><?= icon('cube') ?></span>
                <span>Không tìm thấy linh kiện.</span>
            </div>
        <?php endif; ?>
    </div>
    <?php require __DIR__ . '/../../partials/pagination.php'; ?>
</section>
