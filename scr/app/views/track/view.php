<?php
$statusLabels = [
    'awaiting_customer' => 'Chờ khách xác nhận',
    'pending' => 'Chờ tiếp nhận',
    'received' => 'Đã tiếp nhận',
    'checking' => 'Đang kiểm tra',
    'waiting_parts' => 'Chờ linh kiện',
    'repairing' => 'Đang sửa chữa',
    'quoted' => 'Đã báo giá',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy',
];
$isCompleted = $request['status'] === 'completed';
$isCancelled = $request['status'] === 'cancelled';
$confirmExpired = $request['status'] === 'awaiting_customer'
    && !empty($request['confirm_expires_at'])
    && strtotime($request['confirm_expires_at']) <= time();
$travelFeeStatus = $request['travel_fee_status'] ?? 'not_started';
$customerLocationShared = !empty($request['customer_location_shared_at'])
    && $request['customer_location_lat'] !== null
    && $request['customer_location_lng'] !== null;
$canShareLocation = empty($lookupMode)
    && ($request['source'] ?? '') === 'phone'
    && (int) ($request['technician_id'] ?? 0) > 0
    && in_array($request['status'], ['received', 'checking'], true)
    && in_array($travelFeeStatus, ['not_started', 'tracking', 'free_first_phone_order'], true);
$canViewTechnicianLocation = empty($lookupMode)
    && $customerLocationShared
    && !empty($request['technician_location_shared_at'])
    && $request['status'] === 'checking'
    && in_array($travelFeeStatus, ['tracking', 'free_first_phone_order'], true);
$travelFeeExpired = $travelFeeStatus === 'awaiting_customer'
    && !empty($request['travel_confirm_expires_at'])
    && strtotime($request['travel_confirm_expires_at']) <= time();
$invoiceNumber = 'HD' . preg_replace('/\D+/', '', (string) $request['code']);
$logCount = !empty($request['logs']) ? count($request['logs']) : 0;
?>
<section class="track-page" data-track-page>
    <header class="track-heading">
        <p class="track-eyebrow">Điện Lạnh Tại Nhà</p>
        <h1><?= $isCompleted ? 'Hóa đơn hoàn thành' : ($request['status'] === 'awaiting_customer' ? 'Hóa đơn tạm' : 'Theo dõi đơn hàng') ?></h1>
        <div class="track-heading-meta">
            <strong><?= htmlspecialchars($request['code'], ENT_QUOTES, 'UTF-8') ?></strong>
            <span class="badge badge-status badge-<?= htmlspecialchars($request['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$request['status']] ?? $request['status'], ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <?php if (!empty($lookupMode)): ?><p class="track-readonly-note">Kết quả tra cứu chỉ xem được trong phiên này; chức năng xác nhận không áp dụng tại đây.</p><?php endif; ?>
    </header>

    <?php if ($isCancelled): ?>
        <section class="track-card track-cancelled" role="status">
            <h2>Đơn hàng đã hủy</h2>
            <p>Đơn dịch vụ này đã được hủy. Vui lòng liên hệ hotline nếu bạn cần hỗ trợ.</p>
        </section>
    <?php else: ?>
        <?php if ($request['status'] === 'awaiting_customer' && $confirmExpired): ?>
            <div class="track-alert" role="status">Thời hạn xác nhận đã hết. Vui lòng liên hệ hotline.</div>
        <?php endif; ?>

        <?php if ($isCompleted): ?>
            <nav class="track-completed-tabs" role="tablist" aria-label="Thông tin đơn hàng đã hoàn thành">
                <button type="button" role="tab" id="track-tab-invoice" aria-controls="track-panel-invoice" aria-selected="true" tabindex="0" data-track-tab="invoice">Hóa đơn</button>
                <button type="button" role="tab" id="track-tab-history" aria-controls="track-panel-history" aria-selected="false" tabindex="-1" data-track-tab="history">Lịch sử</button>
                <?php if (!empty($request['technician_name'])): ?>
                    <button type="button" role="tab" id="track-tab-technician" aria-controls="track-panel-technician" aria-selected="false" tabindex="-1" data-track-tab="technician">Kỹ thuật viên</button>
                <?php endif; ?>
                <?php if (!empty($request['review']) || !empty($canReview)): ?>
                    <button type="button" role="tab" id="track-tab-review" aria-controls="track-panel-review" aria-selected="false" tabindex="-1" data-track-tab="review">Đánh giá</button>
                <?php endif; ?>
            </nav>
        <?php endif; ?>

        <div class="track-layout">
            <div class="track-main">
                <?php if ($isCompleted): ?>
                    <section class="track-card track-invoice" id="track-panel-invoice" data-track-panel="invoice" role="tabpanel" aria-labelledby="track-tab-invoice" tabindex="0">
                        <p class="track-eyebrow">Hóa đơn</p>
                        <h2><?= htmlspecialchars($invoiceNumber, ENT_QUOTES, 'UTF-8') ?></h2>
                        <div class="track-info-grid">
                            <div><strong>Khách hàng</strong><span><?= htmlspecialchars($request['customer_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></div>
                            <div><strong>Số điện thoại</strong><span><?= htmlspecialchars($phoneMasked, ENT_QUOTES, 'UTF-8') ?></span></div>
                            <div><strong>Dịch vụ</strong><span><?= htmlspecialchars($request['service_name'], ENT_QUOTES, 'UTF-8') ?></span></div>
                            <div><strong>Địa chỉ</strong><span><?= nl2br(htmlspecialchars($request['address'], ENT_QUOTES, 'UTF-8')) ?></span></div>
                            <div><strong>Kỹ thuật viên</strong><span><?= htmlspecialchars($request['technician_name'] ?? 'Chưa cập nhật', ENT_QUOTES, 'UTF-8') ?></span></div>
                            <?php if ((float) ($request['travel_fee_amount'] ?? 0) > 0): ?>
                                <div><strong>Giá dịch vụ</strong><span><?= number_format((float) $request['quoted_amount'], 0, ',', '.') ?>&nbsp;₫</span></div>
                                <div><strong>Phụ phí đi lại GPS thẳng (<?= number_format((float) $request['travel_distance_km'], 3, ',', '.') ?> km)</strong><span><?= number_format((float) $request['travel_fee_amount'], 0, ',', '.') ?>&nbsp;₫</span></div>
                            <?php endif; ?>
                            <div><strong>Số tiền</strong><span><?= number_format((float) ($request['paid_amount'] ?? $request['quoted_amount']), 0, ',', '.') ?>&nbsp;₫</span></div>
                            <div><strong>Hình thức thanh toán</strong><span><?= $request['payment_method'] === 'cash' ? 'Tiền mặt' : 'Chuyển khoản' ?></span></div>
                            <div><strong>Thời điểm thanh toán</strong><span><?= !empty($request['paid_at']) ? htmlspecialchars(date('d/m/Y H:i', strtotime($request['paid_at'])), ENT_QUOTES, 'UTF-8') : '—' ?></span></div>
                        </div>
                        <p class="track-thank-you">Dịch vụ của bạn đã hoàn thành, cảm ơn bạn đã tin tưởng Điện Lạnh Tại Nhà</p>
                        <button class="button button-outline track-print-button" type="button" onclick="window.print()">In / Lưu PDF</button>
                    </section>
                <?php else: ?>
                    <section class="track-card<?= $request['status'] === 'awaiting_customer' ? ' track-quote-card' : '' ?>">
                        <h2><?= $request['status'] === 'awaiting_customer' ? 'Thông tin hóa đơn tạm' : 'Thông tin đơn hàng' ?></h2>
                        <div class="track-info-grid">
                            <div><strong>Dịch vụ</strong><span><?= htmlspecialchars($request['service_name'], ENT_QUOTES, 'UTF-8') ?></span></div>
                            <div><strong>Khách hàng</strong><span><?= htmlspecialchars($request['customer_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></div>
                            <div><strong>Số điện thoại</strong><span><?= htmlspecialchars($phoneMasked, ENT_QUOTES, 'UTF-8') ?></span></div>
                            <div><strong>Địa chỉ</strong><span><?= nl2br(htmlspecialchars($request['address'], ENT_QUOTES, 'UTF-8')) ?></span></div>
                            <div><strong>Thời gian hẹn</strong><span><?= htmlspecialchars(date('d/m/Y H:i', strtotime($request['preferred_time'])), ENT_QUOTES, 'UTF-8') ?></span></div>
                            <div class="track-price-field"><strong>Giá dịch vụ đã gửi</strong><span class="track-price"><?= number_format((float) $request['quoted_amount'], 0, ',', '.') ?>&nbsp;₫</span></div>
                            <div class="track-description"><strong>Nội dung cần sửa</strong><span><?= nl2br(htmlspecialchars($request['description'] ?? 'Chưa có mô tả.', ENT_QUOTES, 'UTF-8')) ?></span></div>
                        </div>
                        <?php if (!empty($request['customer_confirmed_at']) && empty($request['technician_id'])): ?>
                            <p class="track-readonly-note">Đơn đã được xác nhận, chúng tôi đang sắp xếp kỹ thuật viên.</p>
                        <?php endif; ?>
                        <?php if ($canRespond): ?>
                            <p class="track-deadline">Vui lòng xác nhận trước <?= htmlspecialchars(date('d/m/Y H:i', strtotime($request['confirm_expires_at'])), ENT_QUOTES, 'UTF-8') ?>.</p>
                            <div class="track-actions">
                                <form method="post" action="<?= htmlspecialchars(url('/track/respond/' . rawurlencode($trackingToken)), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="decision" value="accept">
                                    <button class="button" type="submit">Đồng ý</button>
                                </form>
                                <form method="post" action="<?= htmlspecialchars(url('/track/respond/' . rawurlencode($trackingToken)), ENT_QUOTES, 'UTF-8') ?>" data-confirm="Bạn có chắc muốn từ chối hóa đơn này?">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="decision" value="decline">
                                    <button class="button button-danger" type="submit">Từ chối</button>
                                </form>
                            </div>
                        <?php elseif ($request['status'] === 'awaiting_customer' && !$confirmExpired): ?>
                            <p class="track-readonly-note">Không thể xác nhận từ chế độ tra cứu. Hãy dùng liên kết theo dõi đã được gửi cho bạn.</p>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>

                <?php if ($travelFeeStatus === 'free_first_phone_order' && !$isCompleted): ?>
                    <section class="track-card track-travel-free"><h2>Phí đi lại</h2><p>Đơn hotline hoàn thành đầu tiên theo số điện thoại được miễn phí đi lại.</p></section>
                <?php elseif ($travelFeeStatus === 'tracking' && !$isCompleted): ?>
                    <section class="track-card">
                        <h2>Hành trình kỹ thuật viên</h2>
                        <p>Kỹ thuật viên đang di chuyển đến địa chỉ của bạn. Vị trí được chia sẻ trực tiếp.</p>
                        <p>Khoảng cách GPS thẳng: <?= number_format((float) $request['travel_distance_km'], 3, ',', '.') ?> km; phụ phí ước tính: <strong><?= number_format((float) $request['travel_fee_amount'], 0, ',', '.') ?>&nbsp;₫</strong>.</p>
                    </section>
                <?php elseif ($travelFeeStatus === 'awaiting_customer' && !$isCompleted): ?>
                    <section class="track-card">
                        <h2>Xác nhận phụ phí đi lại</h2>
                        <div class="track-info-grid">
                            <div><strong>Quãng đường GPS thẳng ước tính</strong><span><?= number_format((float) $request['travel_distance_km'], 3, ',', '.') ?> km</span></div>
                            <div><strong>Phụ phí (6.000&nbsp;₫/km)</strong><span><?= number_format((float) $request['travel_fee_amount'], 0, ',', '.') ?>&nbsp;₫</span></div>
                            <div><strong>Tổng sau xác nhận</strong><span class="track-price"><?= number_format((float) $request['quoted_amount'] + (float) $request['travel_fee_amount'], 0, ',', '.') ?>&nbsp;₫</span></div>
                        </div>
                        <?php if ($travelFeeExpired): ?>
                            <p class="track-alert" role="status">Thời hạn xác nhận phụ phí đã hết. Vui lòng liên hệ hotline.</p>
                        <?php elseif (!empty($canRespondTravelFee)): ?>
                            <p class="track-deadline">Vui lòng xác nhận trước <?= htmlspecialchars(date('d/m/Y H:i', strtotime($request['travel_confirm_expires_at'])), ENT_QUOTES, 'UTF-8') ?>.</p>
                            <div class="track-actions">
                                <form method="post" action="<?= htmlspecialchars(url('/track/respond/' . rawurlencode($trackingToken)), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="response_type" value="travel_fee">
                                    <input type="hidden" name="decision" value="accept">
                                    <button class="button" type="submit">Đồng ý phụ phí</button>
                                </form>
                                <form method="post" action="<?= htmlspecialchars(url('/track/respond/' . rawurlencode($trackingToken)), ENT_QUOTES, 'UTF-8') ?>" data-confirm="Từ chối phụ phí sẽ hủy đơn hàng. Bạn có chắc chắn?">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="response_type" value="travel_fee">
                                    <input type="hidden" name="decision" value="decline">
                                    <button class="button button-danger" type="submit">Từ chối và hủy đơn</button>
                                </form>
                            </div>
                        <?php else: ?>
                            <p class="track-readonly-note">Không thể xác nhận từ chế độ tra cứu. Hãy dùng liên kết theo dõi đã được gửi cho bạn.</p>
                        <?php endif; ?>
                    </section>
                <?php elseif ($travelFeeStatus === 'accepted' && !$isCompleted): ?>
                    <section class="track-card">
                        <h2>Phụ phí đã xác nhận</h2>
                        <p><?= number_format((float) $request['travel_distance_km'], 3, ',', '.') ?> km × 6.000&nbsp;₫ = <?= number_format((float) $request['travel_fee_amount'], 0, ',', '.') ?>&nbsp;₫.</p>
                        <p>Tổng tiền dịch vụ và đi lại: <strong><?= number_format((float) $request['quoted_amount'] + (float) $request['travel_fee_amount'], 0, ',', '.') ?>&nbsp;₫</strong></p>
                    </section>
                <?php endif; ?>

                <?php if ($canShareLocation): ?>
                    <section class="track-card" data-customer-location-share
                        data-share-url="<?= htmlspecialchars(url('/track/shareLocation/' . rawurlencode($trackingToken)), ENT_QUOTES, 'UTF-8') ?>"
                        data-csrf="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
                        data-shared="<?= $customerLocationShared ? '1' : '0' ?>">
                        <h2>Chia sẻ vị trí với kỹ thuật viên</h2>
                        <p data-customer-location-message aria-live="polite">
                            <?= $customerLocationShared
                                ? 'Bạn đã đồng ý chia sẻ vị trí. Kỹ thuật viên sẽ dùng vị trí này để tìm đường; khi kỹ thuật viên chia sẻ lại vị trí, bản đồ sẽ hiện ở mục Kỹ thuật viên.'
                                : 'Hãy mở liên kết khi bạn đang ở địa chỉ cần sửa. Vị trí chỉ được chia sẻ khi bạn bấm nút và cho phép trình duyệt truy cập GPS.' ?>
                        </p>
                        <p>Khoảng cách và phụ phí được ước tính theo đường thẳng GPS; vị trí được xóa khi kỹ thuật viên đến nơi.</p>
                        <button class="button" type="button" data-share-customer-location <?= $customerLocationShared ? 'hidden' : '' ?>>Đồng ý chia sẻ vị trí</button>
                    </section>
                <?php endif; ?>

                <?php if ($request['status'] !== 'awaiting_customer'): ?>
                    <details class="track-card track-history" id="track-panel-history" data-track-panel="history"<?= $isCompleted ? ' role="tabpanel" aria-labelledby="track-tab-history" tabindex="0" hidden' : '' ?>>
                        <summary class="track-history-summary">
                            <span>Lịch sử xử lý</span>
                            <span class="track-history-count"><?= $logCount ?> cập nhật</span>
                        </summary>
                        <?php if (!empty($request['logs'])): ?>
                            <ol class="track-timeline">
                                <?php foreach (array_reverse($request['logs']) as $log): ?>
                                    <li>
                                        <span class="track-timeline-dot" aria-hidden="true"></span>
                                        <div>
                                            <strong><?= htmlspecialchars($statusLabels[$log['status']] ?? $log['status'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            <?php if (!empty($log['note'])): ?><p><?= nl2br(htmlspecialchars($log['note'], ENT_QUOTES, 'UTF-8')) ?></p><?php endif; ?>
                                            <time><?= htmlspecialchars(date('d/m/Y H:i', strtotime($log['created_at'])), ENT_QUOTES, 'UTF-8') ?></time>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        <?php else: ?>
                            <p>Chưa có cập nhật xử lý.</p>
                        <?php endif; ?>
                    </details>

                    <?php if (!empty($request['technician_name'])): ?>
                        <section class="track-card" id="track-panel-technician" data-track-panel="technician"<?= $isCompleted ? ' role="tabpanel" aria-labelledby="track-tab-technician" tabindex="0" hidden' : '' ?>>
                            <h2>Kỹ thuật viên</h2>
                            <div class="track-info-grid">
                                <div><strong>Họ tên</strong><span><?= htmlspecialchars($request['technician_name'], ENT_QUOTES, 'UTF-8') ?></span></div>
                                <div>
                                    <strong>Chuyên môn</strong>
                                    <span><?= htmlspecialchars($request['technician_specialty'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                                    <a class="button button-outline track-technician-location" data-track-location-link href="<?= htmlspecialchars($canViewTechnicianLocation ? ($request['location_url'] ?? '#') : '#', ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" <?= !$canViewTechnicianLocation || empty($request['location_url']) ? 'hidden' : '' ?>>Xem vị trí kỹ thuật viên</a>
                                </div>
                                <?php if (!empty($request['technician_phone'])): ?>
                                    <div><strong>Điện thoại</strong><span><a href="tel:<?= htmlspecialchars(preg_replace('/[^\d+]/', '', $request['technician_phone']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($request['technician_phone'], ENT_QUOTES, 'UTF-8') ?></a></span></div>
                                <?php endif; ?>
                            </div>
                        </section>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($isCompleted && !empty($request['review'])): ?>
                    <section class="track-card" id="track-panel-review" data-track-panel="review"<?= $isCompleted ? ' role="tabpanel" aria-labelledby="track-tab-review" tabindex="0" hidden' : '' ?>>
                        <h2>Đánh giá của bạn</h2>
                        <p class="track-review-stars" aria-label="<?= (int) $request['review']['rating'] ?> trên 5 sao"><?= str_repeat('★', (int) $request['review']['rating']) ?><?= str_repeat('☆', 5 - (int) $request['review']['rating']) ?></p>
                        <?php if (!empty($request['review']['comment'])): ?><p><?= nl2br(htmlspecialchars($request['review']['comment'], ENT_QUOTES, 'UTF-8')) ?></p><?php endif; ?>
                    </section>
                <?php elseif (!empty($canReview)): ?>
                    <section class="track-card" id="track-panel-review" data-track-panel="review"<?= $isCompleted ? ' role="tabpanel" aria-labelledby="track-tab-review" tabindex="0" hidden' : '' ?>>
                        <h2>Đánh giá dịch vụ</h2>
                        <form method="post" action="<?= htmlspecialchars(url('/track/review/' . rawurlencode($trackingToken)), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                            <div class="form-group">
                                <label for="track-rating">Số sao</label>
                                <select id="track-rating" name="rating" required>
                                    <option value="">Chọn số sao</option>
                                    <option value="5">5 sao - Rất hài lòng</option>
                                    <option value="4">4 sao - Hài lòng</option>
                                    <option value="3">3 sao - Bình thường</option>
                                    <option value="2">2 sao - Chưa hài lòng</option>
                                    <option value="1">1 sao - Không hài lòng</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="track-comment">Nhận xét</label>
                                <textarea id="track-comment" name="comment" rows="3" maxlength="2000"></textarea>
                            </div>
                            <button class="button" type="submit">Gửi đánh giá</button>
                        </form>
                    </section>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
<?php if (empty($lookupMode) && !$isCompleted && !$isCancelled): ?>
<p class="track-poll-message" data-track-poll-message aria-live="polite"></p>
<script>
(function () {
    var currentStatus = <?= json_encode($request['status']) ?>;
    var currentUpdatedAt = <?= json_encode($request['updated_at']) ?>;
    var currentLocationUpdatedAt = <?= json_encode($request['location_updated_at'] ?? null) ?>;
    var currentTravelFeeStatus = <?= json_encode($travelFeeStatus) ?>;
    var currentTravelFeeAmount = <?= json_encode($request['travel_fee_amount'] ?? 0) ?>;
    var currentTravelDistance = <?= json_encode($request['travel_distance_km'] ?? 0) ?>;
    var currentCustomerLocationShared = <?= $customerLocationShared ? 'true' : 'false' ?>;
    var locationLink = document.querySelector('[data-track-location-link]');
    var endpoint = <?= json_encode(url('/track/status/' . rawurlencode($trackingToken))) ?>;
    var sharePanel = document.querySelector('[data-customer-location-share]');
    if (sharePanel) {
        var shareButton = sharePanel.querySelector('[data-share-customer-location]');
        var shareMessage = sharePanel.querySelector('[data-customer-location-message]');

        function shareLocation() {
            if (!navigator.geolocation) {
                shareMessage.textContent = 'Trình duyệt này không hỗ trợ lấy vị trí.';
                return;
            }
            shareButton.disabled = true;
            shareMessage.textContent = 'Đang xác định vị trí. Trình duyệt sẽ yêu cầu bạn cấp quyền.';
            navigator.geolocation.getCurrentPosition(function (position) {
                var body = new URLSearchParams();
                body.set('csrf_token', sharePanel.dataset.csrf);
                body.set('latitude', String(position.coords.latitude));
                body.set('longitude', String(position.coords.longitude));
                body.set('accuracy', String(position.coords.accuracy));
                fetch(sharePanel.dataset.shareUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'},
                    body: body.toString()
                }).then(function (response) {
                    return response.json().then(function (data) {
                        if (!response.ok || !data.result) {
                            throw new Error(data.result || 'request');
                        }
                        if (data.result !== 'shared' && data.result !== 'already_shared') {
                            throw new Error(data.result);
                        }
                        shareMessage.textContent = 'Đã chia sẻ vị trí. Chờ kỹ thuật viên bắt đầu hành trình.';
                        window.location.reload();
                    });
                }).catch(function (error) {
                    var messages = {
                        invalid_location: 'GPS chưa đủ chính xác. Hãy bật vị trí chính xác và thử lại ngoài trời.',
                        invalid_status: 'Đơn không còn ở trạng thái cho phép chia sẻ vị trí.',
                        missing: 'Không tìm thấy đơn hoặc liên kết đã hết hạn.',
                        csrf: 'Phiên làm việc đã hết hạn. Hãy tải lại trang.'
                    };
                    shareButton.disabled = false;
                    shareMessage.textContent = messages[error.message] || 'Không thể chia sẻ vị trí. Vui lòng thử lại.';
                });
            }, function (error) {
                shareButton.disabled = false;
                if (error.code === 1) {
                    shareMessage.textContent = 'Bạn chưa cấp quyền vị trí. Hãy cho phép truy cập vị trí trong trình duyệt.';
                } else if (error.code === 2) {
                    shareMessage.textContent = 'Không xác định được vị trí. Hãy bật GPS và thử lại.';
                } else {
                    shareMessage.textContent = 'Lấy vị trí quá thời gian chờ. Hãy thử lại ngoài trời.';
                }
            }, {enableHighAccuracy: true, maximumAge: 0, timeout: 30000});
        }

        shareButton.addEventListener('click', shareLocation);
    }
    if (currentStatus === 'completed' || currentStatus === 'cancelled') {
        return;
    }
    window.setInterval(function () {
        fetch(endpoint, { cache: 'no-store', credentials: 'same-origin' })
            .then(function (response) {
                return response.ok ? response.json() : Promise.reject(new Error('status'));
            })
            .then(function (data) {
                if (!data || !data.status) {
                    throw new Error('status');
                }
                if (data.location_updated_at !== currentLocationUpdatedAt) {
                    currentLocationUpdatedAt = data.location_updated_at;
                    if (locationLink) {
                        if (data.location_url) {
                            locationLink.href = data.location_url;
                            locationLink.hidden = false;
                        } else {
                            locationLink.hidden = true;
                        }
                    }
                }
                if (data.status !== currentStatus || data.updated_at !== currentUpdatedAt
                    || data.travel_fee_status !== currentTravelFeeStatus
                    || String(data.travel_fee_amount) !== String(currentTravelFeeAmount)
                    || String(data.travel_distance_km) !== String(currentTravelDistance)
                    || data.customer_location_shared !== currentCustomerLocationShared) {
                    window.location.reload();
                }
            })
            .catch(function () {
                var message = document.querySelector('[data-track-poll-message]');
                if (message) {
                    message.textContent = 'Chưa thể cập nhật trạng thái. Vui lòng thử lại sau.';
                }
            });
    }, 10000);
}());
</script>
<?php endif; ?>
<?php if ($isCompleted): ?>
<script>
(function () {
    var tabs = Array.prototype.slice.call(document.querySelectorAll('[data-track-tab]'));
    var panels = Array.prototype.slice.call(document.querySelectorAll('[data-track-panel]'));

    function activate(tab, moveFocus) {
        var selected = tab.dataset.trackTab;
        tabs.forEach(function (item) {
            var active = item === tab;
            item.setAttribute('aria-selected', active ? 'true' : 'false');
            item.tabIndex = active ? 0 : -1;
        });
        panels.forEach(function (panel) {
            var active = panel.dataset.trackPanel === selected;
            panel.hidden = !active;
            if (active && selected === 'history' && panel.tagName.toLowerCase() === 'details') {
                panel.open = true;
            }
        });
        if (moveFocus) {
            tab.focus();
        }
    }

    tabs.forEach(function (tab, index) {
        tab.addEventListener('click', function () {
            activate(tab, false);
        });
        tab.addEventListener('keydown', function (event) {
            var nextIndex = index;
            if (event.key === 'ArrowRight') {
                nextIndex = (index + 1) % tabs.length;
            } else if (event.key === 'ArrowLeft') {
                nextIndex = (index - 1 + tabs.length) % tabs.length;
            } else if (event.key === 'Home') {
                nextIndex = 0;
            } else if (event.key === 'End') {
                nextIndex = tabs.length - 1;
            } else {
                return;
            }
            event.preventDefault();
            activate(tabs[nextIndex], true);
        });
    });
}());
</script>
<?php endif; ?>
