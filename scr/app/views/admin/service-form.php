<div class="page-header"><p>Cập nhật thông tin và thời lượng dịch vụ.</p></div>
<div class="admin-form-layout service-form-layout">
    <section class="card admin-form service-form-card">
        <div class="service-form-heading">
            <span class="service-form-heading-icon"><?= icon('tool') ?></span>
            <div>
                <span class="service-form-eyebrow">DỊCH VỤ</span>
                <h2>Thông tin cơ bản</h2>
                <p>Thiết lập nội dung, giá tham khảo và thời lượng dự kiến.</p>
            </div>
        </div>
        <form class="service-form" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <h3 class="form-full">Thông tin dịch vụ</h3>
            <div class="form-group">
                <label for="name">Tên dịch vụ *</label>
                <input id="name" name="name" required value="<?= htmlspecialchars($service['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label for="category_id">Nhóm dịch vụ *</label>
                <select id="category_id" name="category_id" required>
                    <option value="">Chọn nhóm dịch vụ</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= (int) ($service['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group form-full">
                <label for="description">Mô tả</label>
                <textarea id="description" name="description" rows="4"><?= htmlspecialchars($service['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
            <h3 class="form-full service-form-section-title">Giá và thời lượng</h3>
            <div class="form-group">
                <label for="base_price">Giá cơ bản (₫) *</label>
                <input id="base_price" name="base_price" type="number" min="0" step="1000" required value="<?= htmlspecialchars((string) ($service['base_price'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <small>Giá tham khảo trước khi kiểm tra thiết bị.</small>
            </div>
            <div class="form-group">
                <label for="est_minutes">Thời lượng ước tính (phút) *</label>
                <input id="est_minutes" name="est_minutes" type="number" min="1" step="1" required value="<?= htmlspecialchars((string) ($service['est_minutes'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-actions">
                <button type="submit">Lưu</button>
                <a class="button button-outline" href="<?= htmlspecialchars(url('/admin/services'), ENT_QUOTES, 'UTF-8') ?>">Hủy</a>
            </div>
        </form>
    </section>
    <aside class="card service-form-help">
        <span class="service-form-help-icon"><?= icon('lightbulb') ?></span>
        <span class="service-form-eyebrow">GỢI Ý QUẢN LÝ</span>
        <h2>Thông tin hiển thị với khách</h2>
        <p>Mô tả rõ phạm vi sửa chữa để khách hàng hiểu dịch vụ trước khi gửi yêu cầu.</p>
        <div class="service-form-tip">
            <strong>Giá cơ bản</strong>
            <p>Là mức tham khảo; chi phí chính thức được xác nhận sau khi kiểm tra thiết bị.</p>
        </div>
        <div class="service-form-tip">
            <strong>Thời lượng ước tính</strong>
            <p>Giúp khách hàng dự kiến thời gian cần thiết cho dịch vụ.</p>
        </div>
    </aside>
</div>
