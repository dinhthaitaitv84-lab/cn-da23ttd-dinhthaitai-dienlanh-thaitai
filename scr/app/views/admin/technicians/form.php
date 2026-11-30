<div class="page-header"><p>Cập nhật hồ sơ, chuyên môn và trạng thái làm việc.</p></div>
<div class="admin-form-layout technician-profile-form-layout">
    <section class="card admin-form technician-profile-form-card">
        <div class="technician-profile-form-heading">
            <span class="technician-profile-form-heading-icon"><?= icon('users') ?></span>
            <div>
                <span class="technician-profile-form-eyebrow">ĐỘI NGŨ KỸ THUẬT</span>
                <h2><?= $technician === null ? 'Tạo hồ sơ mới' : 'Cập nhật hồ sơ' ?></h2>
                <p>Quản lý thông tin liên hệ, chuyên môn và lịch làm việc.</p>
            </div>
        </div>
        <form class="technician-profile-form" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <h3 class="form-full">Thông tin cá nhân</h3>
            <div class="form-group">
                <label for="full_name">Họ tên *</label>
                <input id="full_name" name="full_name" maxlength="150" value="<?= htmlspecialchars($technician['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email *</label>
                <input id="email" name="email" type="email" maxlength="191" value="<?= htmlspecialchars($technician['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="form-group">
                <label for="phone">SĐT</label>
                <input id="phone" name="phone" maxlength="30" value="<?= htmlspecialchars($technician['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label for="specialty">Chuyên môn *</label>
                <input id="specialty" name="specialty" maxlength="150" value="<?= htmlspecialchars($technician['specialty'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                <small>Ghi rõ nhóm thiết bị hoặc dịch vụ kỹ thuật viên phụ trách.</small>
            </div>
            <h3 class="form-full">Kinh nghiệm và trạng thái</h3>
            <div class="form-group">
                <label for="experience_years">Kinh nghiệm (năm) *</label>
                <input id="experience_years" name="experience_years" type="number" min="0" max="65535" value="<?= htmlspecialchars((string) ($technician['experience_years'] ?? '0'), ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="form-group">
                <label for="status">Trạng thái *</label>
                <select id="status" name="status" required>
                    <?php foreach (['available' => 'Sẵn sàng', 'busy' => 'Bận', 'off' => 'Ngừng'] as $value => $label): ?>
                        <option value="<?= $value ?>" <?= ($technician['technician_status'] ?? 'available') === $value ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($technician === null): ?>
                <div class="form-group">
                    <label for="password">Mật khẩu *</label>
                    <input id="password" name="password" type="password" minlength="8" maxlength="255" required>
                    <small>Mật khẩu cần có ít nhất 8 ký tự.</small>
                </div>
            <?php endif; ?>
            <div class="form-actions">
                <button type="submit">Lưu</button>
                <a class="button button-outline" href="<?= htmlspecialchars(url('/technician/index'), ENT_QUOTES, 'UTF-8') ?>">Hủy</a>
            </div>
        </form>
        <?php if ($technician !== null): ?>
            <form class="reset-password-form technician-reset-form" method="post" action="<?= htmlspecialchars(url('/technician/resetPassword/' . (int) $technician['id']), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <h3>Đặt lại mật khẩu</h3>
                <div class="form-group">
                    <label for="password">Mật khẩu mới *</label>
                    <input id="password" name="password" type="password" minlength="8" maxlength="255" required>
                    <small>Mật khẩu cần có ít nhất 8 ký tự.</small>
                </div>
                <button class="button-secondary" type="submit">Đặt lại mật khẩu</button>
            </form>
        <?php endif; ?>
    </section>
    <aside class="card technician-profile-form-help">
        <span class="technician-profile-form-help-icon"><?= icon('lightbulb') ?></span>
        <span class="technician-profile-form-eyebrow">GỢI Ý QUẢN LÝ</span>
        <h2>Tài khoản kỹ thuật viên</h2>
        <p><?= $technician === null ? 'Tạo hồ sơ và tài khoản cho thành viên mới.' : 'Cập nhật thông tin liên hệ, chuyên môn và kinh nghiệm.' ?></p>
        <div class="technician-profile-form-tip">
            <strong>Chuyên môn</strong>
            <p>Ghi rõ nhóm thiết bị hoặc dịch vụ để thuận tiện phân công yêu cầu.</p>
        </div>
        <div class="technician-profile-form-tip">
            <strong>Trạng thái làm việc</strong>
            <p>Chọn trạng thái phù hợp để hỗ trợ điều phối lịch kỹ thuật viên.</p>
        </div>
        <?php if ($technician === null): ?>
            <div class="technician-profile-form-tip">
                <strong>Mật khẩu</strong>
                <p>Mật khẩu tài khoản cần có ít nhất 8 ký tự.</p>
            </div>
        <?php endif; ?>
    </aside>
</div>
