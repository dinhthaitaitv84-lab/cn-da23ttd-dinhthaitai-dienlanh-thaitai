<div class="page-header"><p>Cập nhật thông tin nhóm dịch vụ.</p></div>
<div class="admin-form-layout category-form-layout">
    <section class="card admin-form category-form-card">
        <div class="category-form-heading">
            <span class="category-form-heading-icon"><?= icon('folder') ?></span>
            <div>
                <span class="category-form-eyebrow">NHÓM DỊCH VỤ</span>
                <h2>Thông tin cơ bản</h2>
                <p>Đặt tên và mô tả rõ loại thiết bị được hỗ trợ.</p>
            </div>
        </div>
        <form class="category-form" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <div class="form-group">
                <label for="name">Tên nhóm *</label>
                <input id="name" name="name" required value="<?= htmlspecialchars($category['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group form-full">
                <label for="description">Mô tả</label>
                <textarea id="description" name="description" rows="4"><?= htmlspecialchars($category['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
            <div class="form-actions">
                <button type="submit">Lưu</button>
                <a class="button button-outline" href="<?= htmlspecialchars(url('/admin/categories'), ENT_QUOTES, 'UTF-8') ?>">Hủy</a>
            </div>
        </form>
    </section>
    <aside class="card category-form-help">
        <span class="category-form-help-icon"><?= icon('grid') ?></span>
        <span class="category-form-eyebrow">GỢI Ý</span>
        <h2>Nhóm dịch vụ</h2>
        <p>Nhóm dịch vụ giúp khách hàng tìm đúng dịch vụ theo loại thiết bị.</p>
        <p><?= empty($category) ? 'Đặt tên ngắn gọn, dễ hiểu và mô tả các thiết bị phù hợp.' : 'Thay đổi tên hoặc mô tả sẽ cập nhật thông tin hiển thị trên website.' ?></p>
    </aside>
</div>
