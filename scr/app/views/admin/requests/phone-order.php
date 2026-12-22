<section class="page-heading">
    <h1>Tạo đơn qua hotline</h1>
    <p>Chọn dịch vụ để hệ thống tự lấy giá; đơn hotline hoàn thành đầu tiên theo số điện thoại được miễn phí đi lại.</p>
</section>
<section class="card">
    <?php if (!empty($error)): ?>
        <div class="flash flash-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <form method="post" action="<?= htmlspecialchars(url('/admin/createPhoneOrder'), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
        <div class="request-field-grid">
            <div class="form-group">
                <label for="guest_name">Họ tên khách hàng</label>
                <input id="guest_name" name="guest_name" maxlength="150" value="<?= htmlspecialchars($formData['guest_name'], ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="form-group">
                <label for="guest_phone">Số điện thoại</label>
                <input id="guest_phone" name="guest_phone" type="tel" inputmode="tel" maxlength="30" value="<?= htmlspecialchars($formData['guest_phone'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Ví dụ: 0355 527 497" required>
                <small>Nhập số Việt Nam, có thể bắt đầu bằng 0 hoặc +84.</small>
            </div>
            <div class="form-group">
                <label for="category_id">Nhóm dịch vụ</label>
                <select id="category_id" name="category_id" required>
                    <option value="">Chọn nhóm dịch vụ</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= (string) $formData['category_id'] === (string) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="service_id">Dịch vụ</label>
                <select id="service_id" name="service_id" data-selected="<?= htmlspecialchars($formData['service_id'], ENT_QUOTES, 'UTF-8') ?>" required>
                    <option value="">Chọn dịch vụ</option>
                    <?php foreach ($services as $service): ?>
                        <option value="<?= (int) $service['id'] ?>"
                            data-category="<?= (int) $service['category_id'] ?>"
                            data-base-price="<?= (int) $service['base_price'] ?>"
                            <?= (string) $formData['service_id'] === (string) $service['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($service['name'] . ' · ' . number_format((float) $service['base_price'], 0, ',', '.') . ' ₫', ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="service-price">Giá dịch vụ tự động</label>
                <input id="service-price" type="text" value="" placeholder="Chọn dịch vụ để xem giá" readonly>
            </div>
            <div class="form-group request-field-full">
                <label for="address">Địa chỉ sửa chữa</label>
                <textarea id="address" name="address" rows="3" maxlength="500" required><?= htmlspecialchars($formData['address'], ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
            <div class="form-group request-field-full">
                <label for="description">Mô tả hư hỏng / ghi chú cho kỹ thuật viên</label>
                <textarea id="description" name="description" rows="4" maxlength="65535"><?= htmlspecialchars($formData['description'], ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
            <div class="form-group">
                <label for="preferred_time">Thời gian hẹn</label>
                <input id="preferred_time" name="preferred_time" type="datetime-local" value="<?= htmlspecialchars($formData['preferred_time'], ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
        </div>
        <label class="phone-order-consent">
            <input type="checkbox" name="privacy_notice" value="1" <?= $formData['privacy_notice'] === '1' ? 'checked' : '' ?> required>
            <span>Đã thông báo khách về việc lưu thông tin để xử lý đơn</span>
        </label>
        <button type="submit">Tạo đơn và liên kết theo dõi</button>
    </form>
</section>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var service = document.getElementById('service_id');
    var price = document.getElementById('service-price');
    if (!service || !price) {
        return;
    }

    function updatePrice() {
        var option = service.options[service.selectedIndex];
        var amount = option && option.dataset.basePrice;
        price.value = amount ? Number(amount).toLocaleString('vi-VN') + ' ₫' : '';
    }

    service.addEventListener('change', updatePrice);
    updatePrice();
});
</script>
