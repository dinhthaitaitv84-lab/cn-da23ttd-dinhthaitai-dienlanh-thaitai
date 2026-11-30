<div class="page-header">
    <p>Tra cứu linh kiện đang hoạt động và số lượng hiện có trong kho.</p>
</div>
<section class="card admin-list-card technician-inventory-card">
    <form class="toolbar" method="get" action="<?= htmlspecialchars(url('/technicianWork/parts'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-group search-input">
            <?= icon('search') ?>
            <label class="sr-only" for="technician-part-search">Tìm linh kiện</label>
            <input id="technician-part-search" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Tìm tên hoặc mã SKU">
        </div>
        <div class="toolbar-actions">
            <button type="submit">Tìm kiếm</button>
            <?php if ($search !== ''): ?>
                <a class="button button-outline" href="<?= htmlspecialchars(url('/technicianWork/parts'), ENT_QUOTES, 'UTF-8') ?>">Xóa lọc</a>
            <?php endif; ?>
        </div>
    </form>
    <div class="toolbar-summary"><?= (int) ($total ?? count($parts)) ?> linh kiện trong kho</div>
    <div class="table-wrap">
        <?php if (!empty($parts)): ?>
            <table>
                <thead>
                    <tr><th>Linh kiện</th><th>Đơn vị</th><th class="text-right">Giá tham khảo</th><th>Tồn kho</th><th>Tình trạng</th></tr>
                </thead>
                <tbody>
                <?php foreach ($parts as $part): ?>
                    <?php $stock = (int) $part['stock_qty']; ?>
                    <tr class="<?= $stock <= 5 ? 'inventory-low-stock-row' : '' ?>">
                        <td data-label="Linh kiện">
                            <strong class="table-primary-link"><?= htmlspecialchars($part['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <span class="table-subtext">SKU: <?= htmlspecialchars($part['sku'], ENT_QUOTES, 'UTF-8') ?></span>
                        </td>
                        <td data-label="Đơn vị"><?= htmlspecialchars($part['unit'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-right" data-label="Giá tham khảo"><?= number_format((float) $part['price'], 0, ',', '.') ?>&nbsp;₫</td>
                        <td data-label="Tồn kho"><strong class="<?= $stock <= 5 ? 'stock-low-count' : '' ?>"><?= $stock ?></strong></td>
                        <td data-label="Tình trạng">
                            <?php if ($stock < 1): ?>
                                <span class="badge badge-muted">Hết hàng</span>
                            <?php elseif ($stock <= 5): ?>
                                <span class="badge stock-low-badge">Sắp hết</span>
                            <?php else: ?>
                                <span class="badge badge-success">Còn hàng</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-state-icon"><?= icon('cube') ?></span>
                <span><?= $search !== '' ? 'Không tìm thấy linh kiện phù hợp.' : 'Kho hiện chưa có linh kiện đang hoạt động.' ?></span>
            </div>
        <?php endif; ?>
    </div>
    <?php require __DIR__ . '/../partials/pagination.php'; ?>
</section>
