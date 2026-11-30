<section class="auth-layout auth-layout-register">
    <aside class="auth-promo auth-promo-register">
        <a class="auth-promo-brand" href="<?= htmlspecialchars(url('/home'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="brand-mark"><?= icon('home-repair') ?></span>
            <span class="brand-copy"><strong>Điện Lạnh Tại Nhà</strong></span>
        </a>
        <p class="auth-promo-eyebrow">HOÀN TẤT ĐĂNG KÝ</p>
        <h1>Xác thực email<br>để bắt đầu sử dụng.</h1>
        <p class="auth-promo-intro">Mã xác thực giúp bảo vệ tài khoản và xác nhận địa chỉ email của bạn.</p>
        <div class="auth-promo-contact">
            <div>
                <span>Khu vực phục vụ</span>
                <strong><?= htmlspecialchars(SERVICE_AREA_TEXT, ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
            <div>
                <span>Hotline hỗ trợ</span>
                <strong><?= htmlspecialchars(CONTACT_HOTLINE, ENT_QUOTES, 'UTF-8') ?></strong>
                <small><?= htmlspecialchars(CONTACT_HOURS, ENT_QUOTES, 'UTF-8') ?></small>
            </div>
        </div>
    </aside>

    <section class="card auth-card">
        <h1>Xác thực email</h1>
        <?php if ($maskedEmail !== '' && $secondsRemaining > 0): ?>
            <p class="auth-description">Nhập mã 6 chữ số đã gửi đến <strong><?= htmlspecialchars($maskedEmail, ENT_QUOTES, 'UTF-8') ?></strong>.</p>
        <?php elseif ($maskedEmail !== ''): ?>
            <p class="auth-description">Mã xác thực đã hết hạn. Vui lòng đăng ký lại.</p>
        <?php else: ?>
            <p class="auth-description">Phiên xác thực không còn hiệu lực. Vui lòng đăng ký lại.</p>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="flash flash-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($maskedEmail !== '' && $secondsRemaining > 0): ?>
            <p class="auth-verification-countdown">
                Mã hết hạn sau <strong id="verification-countdown" data-seconds="<?= (int) $secondsRemaining ?>"></strong>
            </p>
            <form method="post" action="<?= htmlspecialchars(url('/auth/verify'), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <div class="form-group">
                    <label for="verification-code">Mã xác thực</label>
                    <input
                        class="auth-verification-code"
                        id="verification-code"
                        name="code"
                        type="text"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        minlength="6"
                        placeholder="••••••"
                        aria-label="Mã xác thực gồm 6 chữ số"
                        required
                    >
                </div>
                <button type="submit">Xác thực tài khoản</button>
            </form>

            <form class="auth-resend-form" method="post" action="<?= htmlspecialchars(url('/auth/resend'), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="button-secondary">Gửi lại mã</button>
            </form>
        <?php else: ?>
            <p class="auth-switch"><a href="<?= htmlspecialchars(url('/auth/register'), ENT_QUOTES, 'UTF-8') ?>">Đăng ký lại</a></p>
        <?php endif; ?>

        <p class="auth-switch">Đã có tài khoản? <a href="<?= htmlspecialchars(url('/auth/login'), ENT_QUOTES, 'UTF-8') ?>">Đăng nhập</a></p>
    </section>
</section>

<?php if ($secondsRemaining > 0): ?>
    <script>
        (function () {
            var countdown = document.getElementById('verification-countdown');
            if (!countdown) {
                return;
            }
            var remaining = parseInt(countdown.getAttribute('data-seconds'), 10) || 0;
            var update = function () {
                var minutes = Math.floor(remaining / 60);
                var seconds = remaining % 60;
                countdown.textContent = String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
                if (remaining <= 0) {
                    countdown.textContent = 'Đã hết hạn';
                    return;
                }
                remaining -= 1;
                window.setTimeout(update, 1000);
            };
            update();
        }());
    </script>
<?php endif; ?>
