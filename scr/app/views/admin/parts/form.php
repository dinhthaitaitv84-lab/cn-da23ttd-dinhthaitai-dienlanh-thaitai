<?php $editing = is_array($part); ?>
<div class="page-header"><p>Cập nhật thông tin, giá và tồn kho linh kiện.</p></div>
<div class="admin-form-layout inventory-form-layout">
    <section class="card admin-form inventory-form-card">
        <div class="inventory-form-heading">
            <span class="inventory-form-heading-icon"><?= icon('cube') ?></span>
            <div>
                <span class="inventory-form-eyebrow">KHO LINH KIỆN</span>
                <h2>Thông tin linh kiện</h2>
                <p>Quản lý nhận diện, giá bán và số lượng tồn kho.</p>
            </div>
        </div>
        <form class="inventory-form" method="post" action="<?= htmlspecialchars($editing ? url('/part/edit/' . (int) $part['id']) : url('/part/create'), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <h3 class="form-full">Thông tin nhận diện</h3>
            <div class="form-group">
                <label for="part-name">Tên linh kiện *</label>
                <input id="part-name" name="name" maxlength="180" required value="<?= htmlspecialchars($part['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label for="part-sku">Mã SKU *</label>
                <input id="part-sku" name="sku" maxlength="80" required value="<?= htmlspecialchars($part['sku'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label for="part-unit">Đơn vị *</label>
                <input id="part-unit" name="unit" maxlength="40" required value="<?= htmlspecialchars($part['unit'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <h3 class="form-full">Giá và tồn kho</h3>
            <div class="form-group">
                <label for="part-price">Giá (₫) *</label>
                <input id="part-price" type="number" name="price" min="0" step="1" required value="<?= htmlspecialchars((string) ($part['price'] ?? '0'), ENT_QUOTES, 'UTF-8') ?>">
                <small>Nhập giá bán theo đơn vị tính ở trên.</small>
            </div>
            <div class="form-group">
                <label for="part-stock">Tồn kho *</label>
                <input id="part-stock" type="number" name="stock_qty" min="0" step="1" required value="<?= (int) ($part['stock_qty'] ?? 0) ?>">
            </div>
            <div class="form-group">
                <label for="part-status">Trạng thái</label>
                <select id="part-status" name="status">
                    <option value="1" <?= !isset($part['status']) || (int) $part['status'] === 1 ? 'selected' : '' ?>>Đang bán</option>
                    <option value="0" <?= isset($part['status']) && (int) $part['status'] === 0 ? 'selected' : '' ?>>Đã ẩn</option>
                </select>
            </div>
            <div class="form-actions">
                <button type="submit">Lưu</button>
                <a class="button button-outline" href="<?= htmlspecialchars(url('/part/index'), ENT_QUOTES, 'UTF-8') ?>">Hủy</a>
            </div>
        </form>
    </section>
    <aside class="card inventory-form-help">
        <span class="inventory-form-help-icon"><?= icon('lightbulb') ?></span>
        <span class="inventory-form-eyebrow">GỢI Ý QUẢN LÝ</span>
        <h2>Quản lý kho linh kiện</h2>
        <p>Thông tin linh kiện được dùng trong báo giá và theo dõi tồn kho.</p>
        <div class="inventory-form-tip">
            <strong>Mã SKU và đơn vị</strong>
            <p>Dùng mã dễ nhận biết và đơn vị tính nhất quán để tránh nhầm lẫn khi lập báo giá.</p>
        </div>
        <div class="inventory-form-tip">
            <strong>Số lượng tồn</strong>
            <p>Cập nhật số lượng chính xác để tiện kiểm soát nhập kho và sử dụng linh kiện.</p>
        </div>
    </aside>
</div>
