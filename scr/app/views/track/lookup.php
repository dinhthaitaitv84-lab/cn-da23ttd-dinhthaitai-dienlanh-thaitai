<section class="track-page">
    <div class="track-card track-lookup-card">
        <p class="track-eyebrow">Điện Lạnh Tại Nhà</p>
        <h1>Tra cứu đơn</h1>
        <p>Nhập mã đơn và số điện thoại đã dùng khi đặt dịch vụ.</p>
        <?php if (!empty($error)): ?>
            <div class="flash flash-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <form method="post" action="<?= htmlspecialchars(url('/track/lookup'), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <div class="form-group">
                <label for="lookup-code">Mã đơn</label>
                <input id="lookup-code" name="code" maxlength="40" autocomplete="off" required>
            </div>
            <div class="form-group">
                <label for="lookup-phone">Số điện thoại</label>
                <input id="lookup-phone" name="phone" type="tel" inputmode="tel" maxlength="30" autocomplete="tel" required>
            </div>
            <button class="button" type="submit">Tra cứu</button>
        </form>
    </div>
</section>
