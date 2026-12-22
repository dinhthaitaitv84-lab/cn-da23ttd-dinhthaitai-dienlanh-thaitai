<?php
$statusLabels = $statusLabels ?? [];
$isPhoneOrder = ($request['source'] ?? '') === 'phone';
?>
<section class="request-detail">
    <header class="request-detail-header">
        <div>
            <h1>Đơn <?= htmlspecialchars($request['code'], ENT_QUOTES, 'UTF-8') ?></h1>
            <div class="request-detail-meta">
                <span class="badge badge-status badge-<?= htmlspecialchars($request['status'], ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($statusLabels[$request['status']] ?? $request['status'], ENT_QUOTES, 'UTF-8') ?>
                </span>
                <time><?= htmlspecialchars(date('d/m/Y H:i', strtotime($request['created_at'])), ENT_QUOTES, 'UTF-8') ?></time>
            </div>
            <p><?= htmlspecialchars($request['title'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </header>

    <div class="request-detail-layout">
        <div class="request-detail-primary">
            <section class="card info-grid-card">
                <h2>Thông tin hóa đơn</h2>
                <div class="request-info-grid info-grid">
                    <div><strong>Khách hàng</strong><span><?= htmlspecialchars($request['customer_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></div>
                    <div><strong>Số điện thoại</strong><span><?= htmlspecialchars($request['customer_phone'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></div>
                    <div><strong>Dịch vụ</strong><span><?= htmlspecialchars($request['service_name'], ENT_QUOTES, 'UTF-8') ?></span></div>
                    <div><strong>Thiết bị và mô tả</strong><span><?= nl2br(htmlspecialchars($request['description'] ?? 'Chưa có mô tả.', ENT_QUOTES, 'UTF-8')) ?></span></div>
                    <div><strong>Địa chỉ sửa chữa</strong><span><?= nl2br(htmlspecialchars($request['address'], ENT_QUOTES, 'UTF-8')) ?></span></div>
                    <div><strong>Thời gian dự kiến</strong><span><?= htmlspecialchars(date('d/m/Y H:i', strtotime($request['preferred_time'])), ENT_QUOTES, 'UTF-8') ?></span></div>
                    <div><strong>Tổng tiền</strong><span><?= number_format((float) $request['quoted_amount'], 0, ',', '.') ?>&nbsp;₫</span></div>
                    <?php if (!empty($request['customer_confirmed_at'])): ?>
                        <div><strong>Thời điểm xác nhận</strong><span><?= htmlspecialchars(date('d/m/Y H:i', strtotime($request['customer_confirmed_at'])), ENT_QUOTES, 'UTF-8') ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($request['technician_name'])): ?>
                        <div><strong>Kỹ thuật viên</strong><span><?= htmlspecialchars($request['technician_name'], ENT_QUOTES, 'UTF-8') ?></span></div>
                        <div><strong>Chuyên môn</strong><span><?= htmlspecialchars($request['technician_specialty'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></div>
                        <div><strong>Điện thoại kỹ thuật viên</strong><span><a href="tel:<?= htmlspecialchars(preg_replace('/[^\d+]/', '', $request['technician_phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($request['technician_phone'] ?? '', ENT_QUOTES, 'UTF-8') ?></a></span></div>
                    <?php endif; ?>
                    <?php if (!empty($request['location_url'])): ?>
                        <div><strong>Vị trí kỹ thuật viên</strong><span><a href="<?= htmlspecialchars($request['location_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Mở liên kết vị trí</a></span></div>
                    <?php endif; ?>
                    <?php if ($request['payment_status'] === 'paid'): ?>
                        <div><strong>Thanh toán</strong><span>Đã thanh toán bằng <?= $request['payment_method'] === 'cash' ? 'tiền mặt' : 'chuyển khoản' ?></span></div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="detail-section card admin-request-timeline">
                <h2>Lịch sử xử lý</h2>
                <?php if (!empty($request['logs'])): ?>
                    <ol class="request-timeline timeline">
                        <?php foreach ($request['logs'] as $log): ?>
                            <li data-status="<?= htmlspecialchars($log['status'], ENT_QUOTES, 'UTF-8') ?>">
                                <div class="timeline-content">
                                    <span class="badge badge-status badge-<?= htmlspecialchars($log['status'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($statusLabels[$log['status']] ?? $log['status'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <?php if (!empty($log['note'])): ?><p><?= nl2br(htmlspecialchars($log['note'], ENT_QUOTES, 'UTF-8')) ?></p><?php endif; ?>
                                    <time><?= htmlspecialchars(date('d/m/Y H:i', strtotime($log['created_at'])), ENT_QUOTES, 'UTF-8') ?></time>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php else: ?>
                    <div class="empty-state"><span>Chưa có lịch sử xử lý.</span></div>
                <?php endif; ?>
            </section>
        </div>

        <?php if ($canRespond): ?>
            <aside class="request-detail-sidebar">
                <section class="card detail-section">
                    <h2>Xác nhận hóa đơn</h2>
                    <p>Vui lòng xác nhận hoặc từ chối trước <?= htmlspecialchars(date('d/m/Y H:i', strtotime($request['confirm_expires_at'])), ENT_QUOTES, 'UTF-8') ?>.</p>
                    <form method="post" action="<?= htmlspecialchars(url('/tracking/respond/' . rawurlencode($trackingToken)), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="decision" value="accept">
                        <button type="submit">Xác nhận hóa đơn</button>
                    </form>
                    <form method="post" action="<?= htmlspecialchars(url('/tracking/respond/' . rawurlencode($trackingToken)), ENT_QUOTES, 'UTF-8') ?>" data-confirm="Bạn có chắc muốn từ chối hóa đơn này?">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="decision" value="decline">
                        <button class="button-danger" type="submit">Từ chối hóa đơn</button>
                    </form>
                </section>
            </aside>
        <?php endif; ?>
    </div>
</section>
