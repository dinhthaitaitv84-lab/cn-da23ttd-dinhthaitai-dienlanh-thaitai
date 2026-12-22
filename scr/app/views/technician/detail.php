<?php
$priorityLabels = ['low' => 'Thấp', 'normal' => 'Bình thường', 'high' => 'Cao', 'urgent' => 'Khẩn cấp'];
$isPhoneOrder = ($job['source'] ?? 'web') === 'phone';
$travelFeeStatus = $job['travel_fee_status'] ?? 'not_started';
$phoneCanProceed = !$isPhoneOrder || in_array($travelFeeStatus, ['accepted', 'free_first_phone_order'], true);
$customerLocationShared = !empty($job['customer_location_shared_at'])
    && $job['customer_location_lat'] !== null
    && $job['customer_location_lng'] !== null;
$technicianLocationShared = !empty($job['technician_location_shared_at']);
$mapsDirectionsUrl = 'https://www.google.com/maps/dir/?api=1&destination='
    . rawurlencode((string) ($job['address'] ?? ''));
$readOnly = in_array($job['status'], ['completed', 'cancelled'], true);
$report = $job['report'] ?: ['cause' => '', 'solution' => '', 'labor_cost' => '0', 'warranty_months' => '0'];
$partStocks = [];
foreach ($job['parts'] as $availablePart) {
    $partStocks[(int) $availablePart['id']] = (int) $availablePart['stock_qty'];
}
?>
<section class="technician-job-detail">
    <header class="request-detail-header">
        <h1><?= htmlspecialchars($job['code'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= htmlspecialchars($job['title'], ENT_QUOTES, 'UTF-8') ?></p>
        <div class="request-detail-meta">
            <?php if ($isPhoneOrder): ?><span class="badge badge-success">Hotline</span><?php endif; ?>
            <span class="badge badge-status badge-<?= htmlspecialchars($job['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$job['status']] ?? $job['status'], ENT_QUOTES, 'UTF-8') ?></span>
            <span class="badge badge-priority badge-priority-<?= htmlspecialchars($job['priority'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($priorityLabels[$job['priority']] ?? $job['priority'], ENT_QUOTES, 'UTF-8') ?></span>
            <time><?= htmlspecialchars(date('d/m/Y H:i', strtotime($job['preferred_time'])), ENT_QUOTES, 'UTF-8') ?></time>
        </div>
    </header>
    <div class="technician-detail-layout request-detail-layout">
        <div class="technician-detail-primary request-detail-primary">
            <section class="card info-grid-card">
                <h2>Thông tin yêu cầu</h2>
                <div class="request-info-grid info-grid">
                    <div><strong>Dịch vụ</strong><span><?= htmlspecialchars($job['service_name'], ENT_QUOTES, 'UTF-8') ?></span></div>
                    <div><strong>Khách hàng</strong><span><?= htmlspecialchars($job['customer_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></div>
                    <div><strong>SĐT khách hàng</strong><span><a href="tel:<?= htmlspecialchars(preg_replace('/[^\d+]/', '', $job['customer_phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($job['customer_phone'] ?? '', ENT_QUOTES, 'UTF-8') ?></a></span></div>
                    <div class="request-address"><strong>Địa chỉ</strong><span><?= nl2br(htmlspecialchars($job['address'] ?? '', ENT_QUOTES, 'UTF-8')) ?><?php if ($isPhoneOrder && !empty($job['address'])): ?><br><a href="<?= htmlspecialchars($mapsDirectionsUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Chỉ đường</a><?php endif; ?></span></div>
                    <div><strong>Thiết bị</strong><span><?= htmlspecialchars(trim(($job['device_name'] ?? '') . (($job['device_brand'] ?? '') !== '' ? ' - ' . $job['device_brand'] : '') . (($job['device_model'] ?? '') !== '' ? ' ' . $job['device_model'] : '')) ?: 'Chưa khai báo', ENT_QUOTES, 'UTF-8') ?></span></div>
                    <div><strong>Thời gian mong muốn</strong><span><?= htmlspecialchars(date('d/m/Y H:i', strtotime($job['preferred_time'])), ENT_QUOTES, 'UTF-8') ?></span></div>
                    <?php if ($isPhoneOrder): ?>
                        <div><strong>Giá khách đã đồng ý</strong><span><?= number_format((float) $job['quoted_amount'], 0, ',', '.') ?>&nbsp;₫</span></div>
                        <?php if ($travelFeeStatus === 'free_first_phone_order'): ?>
                            <div><strong>Phí đi lại</strong><span>Miễn phí cho đơn hotline hoàn thành đầu tiên theo số điện thoại</span></div>
                        <?php elseif (in_array($travelFeeStatus, ['awaiting_customer', 'accepted'], true)): ?>
                            <div><strong>Quãng đường GPS thẳng ước tính</strong><span><?= number_format((float) $job['travel_distance_km'], 3, ',', '.') ?> km</span></div>
                            <div><strong>Phụ phí đi lại</strong><span><?= number_format((float) $job['travel_fee_amount'], 0, ',', '.') ?>&nbsp;₫<?= $travelFeeStatus === 'awaiting_customer' ? ' (chờ khách xác nhận)' : '' ?></span></div>
                        <?php endif; ?>
                        <?php if (!empty($job['tech_accepted_at'])): ?><div><strong>Đã nhận việc</strong><span><?= htmlspecialchars(date('d/m/Y H:i', strtotime($job['tech_accepted_at'])), ENT_QUOTES, 'UTF-8') ?></span></div><?php endif; ?>
                    <?php endif; ?>
                    <?php if ($job['schedule']): ?>
                        <div><strong>Lịch hẹn</strong><span><?= htmlspecialchars(date('d/m/Y H:i', strtotime($job['schedule']['start_time'])), ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars(date('d/m/Y H:i', strtotime($job['schedule']['end_time'])), ENT_QUOTES, 'UTF-8') ?></span></div>
                    <?php endif; ?>
                    <div class="request-description"><strong>Mô tả hư hỏng</strong><span><?= nl2br(htmlspecialchars($job['description'] ?? 'Không có mô tả.', ENT_QUOTES, 'UTF-8')) ?></span></div>
                </div>
            </section>

            <section class="detail-section card">
                <h2>Ảnh yêu cầu</h2>
                <?php if (!empty($job['images'])): ?>
                    <div class="request-gallery">
                        <?php foreach ($job['images'] as $image): ?>
                            <button class="gallery-image js-image-modal" type="button" data-image="<?= htmlspecialchars(url('/' . ltrim($image, '/\\')), ENT_QUOTES, 'UTF-8') ?>" aria-label="Phóng to ảnh">
                                <img src="<?= htmlspecialchars(url('/' . ltrim($image, '/\\')), ENT_QUOTES, 'UTF-8') ?>" alt="Ảnh yêu cầu <?= htmlspecialchars($job['code'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state"><span>Chưa có ảnh đính kèm.</span></div>
                <?php endif; ?>
            </section>

            <?php if (($job['source'] ?? 'web') !== 'phone' && $job['report']): ?>
                <section class="detail-section card">
                    <h2>Báo cáo sửa chữa đã lưu</h2>
                    <div class="request-info-grid info-grid">
                        <div><strong>Nguyên nhân</strong><span><?= nl2br(htmlspecialchars($job['report']['cause'] ?? '', ENT_QUOTES, 'UTF-8')) ?></span></div>
                        <div><strong>Phương án xử lý</strong><span><?= nl2br(htmlspecialchars($job['report']['solution'] ?? '', ENT_QUOTES, 'UTF-8')) ?></span></div>
                        <div><strong>Tiền công</strong><span><?= number_format((float) ($job['report']['labor_cost'] ?? 0), 0, ',', '.') ?>&nbsp;₫</span></div>
                        <div><strong>Bảo hành</strong><span><?= (int) ($job['report']['warranty_months'] ?? 0) ?> tháng</span></div>
                    </div>
                    <?php if (!empty($job['report_parts'])): ?>
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th>Linh kiện</th><th>Số lượng</th></tr></thead>
                                <tbody>
                                <?php foreach ($job['report_parts'] as $reportPart): ?>
                                    <?php
                                    $partName = '';
                                    foreach ($job['parts'] as $part) {
                                        if ((int) $part['id'] === (int) $reportPart['part_id']) {
                                            $partName = $part['name'];
                                            break;
                                        }
                                    }
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($partName, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars(rtrim(rtrim(number_format((float) $reportPart['qty'], 2, '.', ''), '0'), '.'), ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state"><span>Chưa ghi nhận linh kiện thay thế.</span></div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <?php if (($job['source'] ?? 'web') !== 'phone'): ?>
            <section class="detail-section card">
                <h2>Báo giá</h2>
                <?php if ($job['quote']): ?>
                    <div class="quote-status">
                        <span>Báo giá gần nhất</span>
                        <strong><?= number_format((float) $job['quote']['total_amount'], 0, ',', '.') ?>&nbsp;₫</strong>
                    </div>
                <?php else: ?>
                    <div class="empty-state"><span>Chưa có báo giá.</span></div>
                <?php endif; ?>
            </section>
            <?php endif; ?>
        </div>
        <aside class="technician-detail-actions request-detail-sidebar">
    <?php if (!$readOnly && ($job['source'] ?? 'web') !== 'phone'
        && !empty($transitions[$job['status']])): ?>
        <form class="card technician-action-card" method="post" action="<?= htmlspecialchars(url('/technicianWork/updateStatus/' . (int) $job['id']), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <h2>Cập nhật trạng thái</h2>
            <div class="form-group"><label for="next-status">Chuyển sang</label>
                <select id="next-status" name="status" required>
                    <?php foreach ($transitions[$job['status']] as $value => $label): ?>
                        <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label for="status-note">Ghi chú</label><textarea id="status-note" name="note" rows="3" maxlength="5000"></textarea></div>
            <button type="submit">Cập nhật</button>
        </form>
    <?php endif; ?>

    <?php if (($job['source'] ?? 'web') === 'phone' && $job['status'] === 'received'): ?>
        <form class="card technician-action-card" method="post" action="<?= htmlspecialchars(url('/technicianWork/acceptPhoneJob/' . (int) $job['id']), ENT_QUOTES, 'UTF-8') ?>" data-phone-accept>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <h2>Nhận công việc hotline</h2>
            <p>Vị trí chỉ được chia sẻ sau khi khách đồng ý và bạn bắt đầu hành trình.</p>
            <button type="submit">Nhận việc</button>
        </form>
    <?php endif; ?>

    <?php if ($isPhoneOrder && $job['status'] === 'checking'
        && in_array($travelFeeStatus, ['not_started', 'tracking'], true)): ?>
        <section class="card technician-action-card"
            data-phone-travel
            data-travel-status="<?= htmlspecialchars($travelFeeStatus, ENT_QUOTES, 'UTF-8') ?>"
            data-csrf="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
            data-start-url="<?= htmlspecialchars(url('/technicianWork/startPhoneTravel/' . (int) $job['id']), ENT_QUOTES, 'UTF-8') ?>"
            data-point-url="<?= htmlspecialchars(url('/technicianWork/recordPhoneTravelPoint/' . (int) $job['id']), ENT_QUOTES, 'UTF-8') ?>"
            data-arrive-url="<?= htmlspecialchars(url('/technicianWork/arrivePhoneTravel/' . (int) $job['id']), ENT_QUOTES, 'UTF-8') ?>"
            data-status-url="<?= htmlspecialchars(url('/technicianWork/phoneTravelStatus/' . (int) $job['id']), ENT_QUOTES, 'UTF-8') ?>"
            data-customer-location-shared="<?= $customerLocationShared ? '1' : '0' ?>">
            <h2>Ghi nhận quãng đường đến khách hàng</h2>
            <p>Khoảng cách GPS đường thẳng, phụ phí 6.000&nbsp;₫/km. Đơn hotline đầu tiên theo số điện thoại được miễn phí đi lại.</p>
            <p>Khi bạn bấm bắt đầu, trình duyệt sẽ xin quyền chia sẻ vị trí hiện tại với khách trong lúc di chuyển.</p>
            <p data-travel-message aria-live="polite">
                <?= $travelFeeStatus === 'tracking'
                    ? 'Đang chia sẻ vị trí trực tiếp. Hãy giữ trang này mở trong suốt chuyến đi.'
                    : ($customerLocationShared
                        ? 'Khách đã đồng ý chia sẻ vị trí. Bắt đầu hành trình để tính km và phí.'
                        : 'Đang chờ khách đồng ý chia sẻ vị trí.') ?>
            </p>
            <p data-travel-distance<?= $travelFeeStatus === 'tracking' ? '' : ' hidden' ?>>
                Khoảng cách GPS thẳng: <strong data-travel-distance-value><?= number_format((float) $job['travel_distance_km'], 3, ',', '.') ?></strong> km;
                phụ phí: <strong data-travel-fee-value><?= number_format((float) $job['travel_fee_amount'], 0, ',', '.') ?></strong>&nbsp;₫.
            </p>
            <?php
            $customerMapUrl = $customerLocationShared
                ? 'https://www.google.com/maps/dir/?api=1&destination='
                    . rawurlencode(
                        number_format((float) $job['customer_location_lat'], 7, '.', '')
                        . ',' . number_format((float) $job['customer_location_lng'], 7, '.', '')
                    )
                : '';
            ?>
            <a class="button button-outline" data-travel-customer-map href="<?= htmlspecialchars($customerMapUrl ?: '#', ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" <?= $customerMapUrl === '' ? 'hidden' : '' ?>>Mở Google Maps đến khách hàng</a>
            <button type="button" data-travel-start <?= $travelFeeStatus === 'tracking' ? 'hidden' : '' ?><?= !$customerLocationShared ? ' disabled' : '' ?>>Bắt đầu hành trình</button>
            <button type="button" data-travel-arrive <?= $travelFeeStatus === 'not_started' ? 'hidden' : '' ?>>Đã đến nơi</button>
        </section>
    <?php elseif ($isPhoneOrder && $travelFeeStatus === 'awaiting_customer'): ?>
        <section class="card technician-action-card">
            <h2>Chờ khách xác nhận phụ phí</h2>
            <p>Quãng đường: <?= number_format((float) $job['travel_distance_km'], 3, ',', '.') ?> km; phụ phí: <strong><?= number_format((float) $job['travel_fee_amount'], 0, ',', '.') ?>&nbsp;₫</strong>.</p>
            <p>Chưa thể tiếp tục sửa chữa cho đến khi khách xác nhận.</p>
        </section>
    <?php endif; ?>

    <?php if ($isPhoneOrder && $job['status'] === 'checking'
        && $travelFeeStatus === 'free_first_phone_order'): ?>
        <section class="card technician-action-card phone-location-card"
            data-phone-location
            data-csrf="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
            data-update-url="<?= htmlspecialchars(url('/technicianWork/updateLocationLink/' . (int) $job['id']), ENT_QUOTES, 'UTF-8') ?>"
            data-status-url="<?= htmlspecialchars(url('/technicianWork/phoneTravelStatus/' . (int) $job['id']), ENT_QUOTES, 'UTF-8') ?>"
            data-initial-url="<?= htmlspecialchars($technicianLocationShared ? ($job['location_url'] ?? '') : '', ENT_QUOTES, 'UTF-8') ?>"
            data-customer-location-shared="<?= $customerLocationShared ? '1' : '0' ?>">
            <h2>Chia sẻ vị trí với khách hàng</h2>
            <p data-location-message aria-live="polite"><?= $customerLocationShared ? 'Khách đã đồng ý. Cho phép vị trí để chia sẻ vị trí của bạn.' : 'Đang chờ khách đồng ý chia sẻ vị trí.' ?></p>
            <?php
            $freeCustomerMapUrl = $customerLocationShared
                ? 'https://www.google.com/maps/dir/?api=1&destination='
                    . rawurlencode(
                        number_format((float) $job['customer_location_lat'], 7, '.', '')
                        . ',' . number_format((float) $job['customer_location_lng'], 7, '.', '')
                    )
                : '';
            ?>
            <a class="button button-outline" data-customer-map-link href="<?= htmlspecialchars($freeCustomerMapUrl ?: '#', ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" <?= $freeCustomerMapUrl === '' ? 'hidden' : '' ?>>Mở Google Maps đến khách hàng</a>
            <a data-location-link href="<?= htmlspecialchars($technicianLocationShared ? ($job['location_url'] ?? '#') : '#', ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" <?= !$technicianLocationShared || empty($job['location_url']) ? 'hidden' : '' ?>>Xem vị trí đã chia sẻ</a>
            <button type="button" data-location-request <?= $customerLocationShared ? '' : 'disabled' ?>>Đồng ý chia sẻ vị trí</button>
        </section>
    <?php endif; ?>
    <?php if ($isPhoneOrder && in_array($job['status'], ['checking', 'repairing', 'waiting_parts'], true)
        && in_array($travelFeeStatus, ['accepted', 'free_first_phone_order'], true)): ?>
        <?php if ($phoneCanProceed): ?>
        <form class="card technician-action-card" method="post" action="<?= htmlspecialchars(url('/technicianWork/completePhoneJob/' . (int) $job['id']), ENT_QUOTES, 'UTF-8') ?>" data-confirm="Xác nhận đã nhận đủ tiền và hoàn thành đơn?">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <h2>Hoàn thành và thu tiền</h2>
            <?php $phoneTotal = (float) $job['quoted_amount'] + ($travelFeeStatus === 'accepted' ? (float) $job['travel_fee_amount'] : 0); ?>
            <p>Số tiền cần thu: <strong><?= number_format($phoneTotal, 0, ',', '.') ?>&nbsp;₫</strong></p>
            <div class="form-group">
                <label for="phone_payment_method">Hình thức thanh toán</label>
                <select id="phone_payment_method" name="payment_method" required>
                    <option value="">Chọn hình thức</option>
                    <option value="cash">Tiền mặt</option>
                    <option value="transfer">Chuyển khoản</option>
                </select>
            </div>
            <button type="submit">Đã nhận tiền và hoàn thành</button>
        </form>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (!$readOnly && ($job['source'] ?? 'web') !== 'phone'): ?>
        <form class="card technician-action-card repair-report-form" method="post" action="<?= htmlspecialchars(url('/technicianWork/saveReport/' . (int) $job['id']), ENT_QUOTES, 'UTF-8') ?>" data-labor-cost="<?= htmlspecialchars((string) $report['labor_cost'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <h2>Biên bản sửa chữa</h2>
            <div class="form-group"><label for="cause">Nguyên nhân hư hỏng</label><textarea id="cause" name="cause" rows="3"><?= htmlspecialchars($report['cause'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea></div>
            <div class="form-group"><label for="solution">Phương án xử lý</label><textarea id="solution" name="solution" rows="3"><?= htmlspecialchars($report['solution'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea></div>
            <div class="form-group"><label for="labor_cost">Tiền công (₫)</label><input id="labor_cost" name="labor_cost" type="number" min="0" step="1000" value="<?= htmlspecialchars((string) $report['labor_cost'], ENT_QUOTES, 'UTF-8') ?>" required></div>
            <div class="form-group"><label for="warranty_months">Bảo hành (tháng)</label><input id="warranty_months" name="warranty_months" type="number" min="0" max="65535" step="1" value="<?= (int) $report['warranty_months'] ?>" required></div>
            <div class="form-group">
                <label>Linh kiện thay thế</label>
                <div class="repair-parts-list" data-parts-list>
                    <p class="repair-parts-empty" data-parts-empty <?= $job['report_parts'] ? 'hidden' : '' ?>>Chưa thêm linh kiện.</p>
                    <?php foreach ($job['report_parts'] as $reportPart): ?>
                        <div class="repair-part-row">
                            <select name="part_ids[]" class="repair-part-select" aria-label="Linh kiện" required>
                                <option value="">Chọn linh kiện</option>
                                <?php foreach ($job['parts'] as $part): ?>
                                    <option value="<?= (int) $part['id'] ?>" data-price="<?= (float) $part['price'] ?>" data-stock="<?= (int) $part['stock_qty'] ?>" <?= (int) $reportPart['part_id'] === (int) $part['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($part['name'] . ' (' . $part['sku'] . ') - tồn ' . $part['stock_qty'] . ' ' . $part['unit'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input name="quantities[]" class="repair-part-qty" type="number" min="0.01" step="0.01" max="<?= $partStocks[(int) $reportPart['part_id']] ?? 0 ?>" value="<?= htmlspecialchars(rtrim(rtrim(number_format((float) $reportPart['qty'], 2, '.', ''), '0'), '.'), ENT_QUOTES, 'UTF-8') ?>" aria-label="Số lượng" required>
                            <button class="button-danger js-remove-part" type="button">Xóa</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button class="button-secondary js-add-part" type="button">Thêm linh kiện</button>
            </div>
            <template class="repair-part-template">
                <div class="repair-part-row">
                    <select name="part_ids[]" class="repair-part-select" aria-label="Linh kiện" required>
                        <option value="">Chọn linh kiện</option>
                        <?php foreach ($job['parts'] as $part): ?>
                            <option value="<?= (int) $part['id'] ?>" data-price="<?= (float) $part['price'] ?>" data-stock="<?= (int) $part['stock_qty'] ?>">
                                <?= htmlspecialchars($part['name'] . ' (' . $part['sku'] . ') - tồn ' . $part['stock_qty'] . ' ' . $part['unit'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input name="quantities[]" class="repair-part-qty" type="number" min="0.01" step="0.01" value="1" aria-label="Số lượng" required>
                    <button class="button-danger js-remove-part" type="button">Xóa</button>
                </div>
            </template>
            <p class="quote-preview">Tổng dự kiến: <strong data-quote-total>0&nbsp;₫</strong></p>
            <button type="submit">Lưu biên bản</button>
        </form>
    <?php endif; ?>

    <?php if (!$readOnly && ($job['source'] ?? 'web') !== 'phone'
        && in_array($job['status'], ['repairing', 'quoted'], true) && $job['report']): ?>
        <form class="card technician-action-card" method="post" action="<?= htmlspecialchars(url('/technicianWork/createQuote/' . (int) $job['id']), ENT_QUOTES, 'UTF-8') ?>" data-confirm="Tạo và gửi báo giá cho yêu cầu này?">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <h2>Báo giá</h2>
            <?php if ($job['quote']): ?><p>Báo giá gần nhất: <strong><?= number_format((float) $job['quote']['total_amount'], 0, ',', '.') ?>&nbsp;₫</strong></p><?php endif; ?>
            <p>Tổng tiền lấy từ tiền công và linh kiện đã lưu trong biên bản.</p>
            <button type="submit"><?= $job['status'] === 'quoted' ? 'Gửi lại báo giá' : 'Tạo báo giá' ?></button>
        </form>
    <?php endif; ?>

    <?php if ($job['status'] === 'completed' && ($job['source'] ?? 'web') !== 'phone'): ?>
        <section class="card technician-action-card">
            <h2>Thu tiền</h2>
            <?php if ($job['collection_amount'] !== null): ?>
                <p>Tổng tiền cần thu: <strong><?= number_format((float) $job['collection_amount'], 2, ',', '.') ?>&nbsp;₫</strong></p>
            <?php else: ?>
                <p>Chưa có báo giá hoặc biên bản để xác định tổng tiền.</p>
            <?php endif; ?>
            <?php if ($job['payment_status'] === 'paid'): ?>
                <p>Trạng thái: <span class="badge badge-success">Đã thu</span></p>
                <p>Hình thức: <?= $job['payment_method'] === 'cash' ? 'Tiền mặt' : 'Chuyển khoản' ?></p>
                <p>Đã thu: <?= number_format((float) $job['paid_amount'], 2, ',', '.') ?>&nbsp;₫</p>
                <?php if (!empty($job['paid_at'])): ?><p>Thời gian: <?= htmlspecialchars(date('d/m/Y H:i', strtotime($job['paid_at'])), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <?php elseif ($job['collection_amount'] !== null): ?>
                <form method="post" action="<?= htmlspecialchars(url('/technicianWork/collectPayment/' . (int) $job['id']), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="form-group">
                        <label for="payment_method">Hình thức thu tiền</label>
                        <select id="payment_method" name="payment_method" required>
                            <option value="">Chọn hình thức</option>
                            <option value="cash">Tiền mặt</option>
                            <option value="transfer">Chuyển khoản</option>
                        </select>
                    </div>
                    <button type="submit">Xác nhận đã thu tiền</button>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>

        </aside>
        <section class="detail-section card technician-detail-timeline admin-request-timeline">
            <h2>Lịch sử xử lý</h2>
            <?php if ($job['logs']): ?>
                <ol class="request-timeline timeline">
                    <?php foreach ($job['logs'] as $log): ?>
                        <li data-status="<?= htmlspecialchars($log['status'], ENT_QUOTES, 'UTF-8') ?>"><div class="timeline-content">
                            <span class="badge badge-status badge-<?= htmlspecialchars($log['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$log['status']] ?? $log['status'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if (!empty($log['note'])): ?><p><?= nl2br(htmlspecialchars($log['note'], ENT_QUOTES, 'UTF-8')) ?></p><?php endif; ?>
                            <time><?= htmlspecialchars(date('d/m/Y H:i', strtotime($log['created_at'])), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($log['changed_by_name'], ENT_QUOTES, 'UTF-8') ?></time>
                        </div></li>
                    <?php endforeach; ?>
                </ol>
            <?php else: ?>
                <div class="empty-state"><span>Chưa có lịch sử trạng thái.</span></div>
            <?php endif; ?>
        </section>
    </div>
</section>
<?php if ($isPhoneOrder && $job['status'] === 'checking'
    && in_array($travelFeeStatus, ['not_started', 'tracking'], true)): ?>
<script>
(function () {
    var panel = document.querySelector('[data-phone-travel]');
    if (!panel) {
        return;
    }
    var status = panel.dataset.travelStatus;
    var customerLocationShared = panel.dataset.customerLocationShared === '1';
    var message = panel.querySelector('[data-travel-message]');
    var startButton = panel.querySelector('[data-travel-start]');
    var arriveButton = panel.querySelector('[data-travel-arrive]');
    var customerMapLink = panel.querySelector('[data-travel-customer-map]');
    var distancePanel = panel.querySelector('[data-travel-distance]');
    var distanceValue = panel.querySelector('[data-travel-distance-value]');
    var feeValue = panel.querySelector('[data-travel-fee-value]');
    var watchId = null;
    var lastSentAt = 0;
    startButton.disabled = !customerLocationShared;

    function send(url, position) {
        var body = new URLSearchParams();
        body.set('csrf_token', panel.dataset.csrf);
        if (position) {
            body.set('latitude', String(position.coords.latitude));
            body.set('longitude', String(position.coords.longitude));
            body.set('accuracy', String(position.coords.accuracy));
        }
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'},
            body: body.toString()
        }).then(function (response) {
            return response.json().catch(function () {
                return {result: 'request'};
            }).then(function (data) {
                if (!response.ok) {
                    throw new Error(data.result || 'request');
                }
                return data;
            });
        });
    }

    function showFailure(error) {
        var messages = {
            invalid_location: 'Độ chính xác GPS chưa đủ hoặc tọa độ không hợp lệ. Hãy thử lại ngoài trời.',
            invalid_status: 'Trạng thái đơn không cho phép ghi nhận hành trình.',
            customer_location_required: 'Cần khách đồng ý chia sẻ vị trí trước khi bắt đầu hành trình.',
            missing: 'Không tìm thấy đơn được phân công cho bạn.',
            csrf: 'Phiên làm việc hết hạn. Hãy tải lại trang.',
            request: 'Không thể cập nhật hành trình. Hãy thử lại.'
        };
        message.textContent = messages[error.message] || 'Không thể lấy vị trí. Hãy bật GPS và cấp quyền vị trí cho trình duyệt.';
    }

    function sendPoint(position) {
        if (Date.now() - lastSentAt < 10000) {
            return;
        }
        lastSentAt = Date.now();
        send(panel.dataset.pointUrl, position).then(function (data) {
            if (data.result === 'updated') {
                message.textContent = 'Đang ghi nhận quãng đường. Hãy giữ trang này mở trong suốt chuyến đi.';
            }
        }).catch(showFailure);
    }

    function watchPosition() {
        if (!navigator.geolocation) {
            showFailure(new Error('geolocation'));
            return;
        }
        watchId = navigator.geolocation.watchPosition(sendPoint, showFailure, {
            enableHighAccuracy: true,
            maximumAge: 5000,
            timeout: 20000
        });
    }

    function syncStatus() {
        fetch(panel.dataset.statusUrl, {cache: 'no-store', credentials: 'same-origin'})
            .then(function (response) {
                return response.ok ? response.json() : Promise.reject(new Error('status'));
            })
            .then(function (data) {
                if (!data || !data.status) {
                    throw new Error('status');
                }
                if (data.status !== 'checking') {
                    window.location.reload();
                    return;
                }
                if (data.travel_fee_status !== status) {
                    window.location.reload();
                    return;
                }
                customerLocationShared = data.customer_location_shared === true;
                panel.dataset.customerLocationShared = customerLocationShared ? '1' : '0';
                startButton.disabled = !customerLocationShared;
                if (customerMapLink) {
                    if (data.customer_map_url) {
                        customerMapLink.href = data.customer_map_url;
                        customerMapLink.hidden = false;
                    } else {
                        customerMapLink.hidden = true;
                    }
                }
                if (data.travel_fee_status === 'tracking') {
                    distancePanel.hidden = false;
                    distanceValue.textContent = Number(data.travel_distance_km).toLocaleString('vi-VN', {
                        minimumFractionDigits: 3,
                        maximumFractionDigits: 3
                    });
                    feeValue.textContent = Number(data.travel_fee_amount).toLocaleString('vi-VN');
                }
                if (customerLocationShared && status === 'not_started') {
                    message.textContent = 'Khách đã đồng ý chia sẻ vị trí. Bắt đầu hành trình để tính km và phí.';
                } else if (!customerLocationShared) {
                    message.textContent = 'Đang chờ khách đồng ý chia sẻ vị trí.';
                }
            })
            .catch(function () {
                message.textContent = 'Chưa thể cập nhật vị trí của khách. Vui lòng thử lại sau.';
            });
    }

    startButton.addEventListener('click', function () {
        if (!customerLocationShared) {
            message.textContent = 'Cần khách đồng ý chia sẻ vị trí trước khi bắt đầu hành trình.';
            return;
        }
        if (!navigator.geolocation) {
            showFailure(new Error('geolocation'));
            return;
        }
        startButton.disabled = true;
        message.textContent = 'Đang xác định vị trí GPS...';
        navigator.geolocation.getCurrentPosition(function (position) {
            send(panel.dataset.startUrl, position).then(function (data) {
                if (data.result !== 'started') {
                    throw new Error(data.result || 'request');
                }
                status = 'tracking';
                startButton.hidden = true;
                startButton.disabled = false;
                arriveButton.hidden = false;
                message.textContent = 'Đã tính khoảng cách GPS và phụ phí. Đang chia sẻ vị trí trực tiếp.';
                syncStatus();
                watchPosition();
            }).catch(function (error) {
                startButton.disabled = false;
                showFailure(error);
            });
        }, function () {
            startButton.disabled = false;
            showFailure(new Error('geolocation'));
        }, {enableHighAccuracy: true, maximumAge: 0, timeout: 20000});
    });

    arriveButton.addEventListener('click', function () {
        arriveButton.disabled = true;
        send(panel.dataset.arriveUrl).then(function (data) {
            if (watchId !== null) {
                navigator.geolocation.clearWatch(watchId);
            }
            if (data.result === 'awaiting_customer') {
                message.textContent = 'Đã gửi phụ phí đi lại để khách xác nhận. Hãy chờ xác nhận trước khi tiếp tục sửa chữa.';
            } else {
                throw new Error(data.result || 'request');
            }
            arriveButton.hidden = true;
            window.setTimeout(function () {
                window.location.reload();
            }, 1200);
        }).catch(function (error) {
            arriveButton.disabled = false;
            showFailure(error);
        });
    });

    if (status === 'tracking') {
        watchPosition();
    }
    syncStatus();
    window.setInterval(syncStatus, 5000);
}());
</script>
<?php endif; ?>
<?php if ($isPhoneOrder && $job['status'] === 'checking'
    && $travelFeeStatus === 'free_first_phone_order'): ?>
<script>
(function () {
    var panel = document.querySelector('[data-phone-location]');
    if (!panel) {
        return;
    }
    var message = panel.querySelector('[data-location-message]');
    var link = panel.querySelector('[data-location-link]');
    var customerMapLink = panel.querySelector('[data-customer-map-link]');
    var requestButton = panel.querySelector('[data-location-request]');
    var customerLocationShared = panel.dataset.customerLocationShared === '1';
    var watchId = null;
    var lastSentAt = 0;
    var sending = false;

    function showError(error) {
        if (error && error.code === 1) {
            message.textContent = 'Quyền vị trí chưa được cấp. Hãy cho phép truy cập vị trí trong trình duyệt.';
        } else if (error && error.code === 2) {
            message.textContent = 'Không xác định được vị trí. Hãy bật GPS và thử lại.';
        } else if (error && error.code === 3) {
            message.textContent = 'Lấy vị trí quá thời gian chờ. Hãy thử lại.';
        } else if (error && error.message === 'invalid_status') {
            message.textContent = 'Đơn không còn ở trạng thái cho phép chia sẻ vị trí. Hãy tải lại trang.';
        } else if (error && error.message === 'missing') {
            message.textContent = 'Không tìm thấy đơn được phân công cho bạn.';
        } else if (error && error.message === 'csrf') {
            message.textContent = 'Phiên làm việc đã hết hạn. Hãy tải lại trang.';
        } else {
            message.textContent = 'Không thể cập nhật vị trí. Hãy thử lại sau.';
        }
    }

    function updateLocation(position) {
        if (sending || Date.now() - lastSentAt < 10000) {
            return Promise.resolve();
        }
        sending = true;
        lastSentAt = Date.now();
        var locationUrl = 'https://www.google.com/maps?q='
            + encodeURIComponent(position.coords.latitude + ',' + position.coords.longitude);
        var body = new URLSearchParams();
        body.set('csrf_token', panel.dataset.csrf);
        body.set('ajax', '1');
        body.set('location_url', locationUrl);

        return fetch(panel.dataset.updateUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'},
            body: body.toString()
        }).then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok || data.result !== 'updated') {
                    throw new Error(data.result || 'request');
                }
                link.href = locationUrl;
                link.hidden = false;
                message.textContent = 'Vị trí đã được cập nhật tự động. Hãy giữ trang này mở khi di chuyển.';
            });
        }).catch(function (error) {
            lastSentAt = 0;
            showError(error);
        }).then(function () {
            sending = false;
        });
    }

    function startWatching() {
        if (!navigator.geolocation) {
            message.textContent = 'Trình duyệt này không hỗ trợ chia sẻ vị trí.';
            return;
        }
        if (watchId === null) {
            watchId = navigator.geolocation.watchPosition(updateLocation, function (error) {
                showError(error);
                if (error.code === 1 && watchId !== null) {
                    navigator.geolocation.clearWatch(watchId);
                    watchId = null;
                }
            }, {enableHighAccuracy: true, maximumAge: 5000, timeout: 20000});
        }
    }

    function syncCustomerLocation() {
        fetch(panel.dataset.statusUrl, {cache: 'no-store', credentials: 'same-origin'})
            .then(function (response) {
                return response.ok ? response.json() : Promise.reject(new Error('status'));
            })
            .then(function (data) {
                if (!data || data.status !== 'checking'
                    || data.travel_fee_status !== 'free_first_phone_order') {
                    window.location.reload();
                    return;
                }
                customerLocationShared = data.customer_location_shared === true;
                panel.dataset.customerLocationShared = customerLocationShared ? '1' : '0';
                requestButton.disabled = !customerLocationShared;
                if (customerMapLink) {
                    if (data.customer_map_url) {
                        customerMapLink.href = data.customer_map_url;
                        customerMapLink.hidden = false;
                    } else {
                        customerMapLink.hidden = true;
                    }
                }
                if (data.location_url) {
                    link.href = data.location_url;
                    link.hidden = false;
                    if (watchId === null) {
                        startWatching();
                    }
                }
                if (!customerLocationShared) {
                    message.textContent = 'Đang chờ khách đồng ý chia sẻ vị trí.';
                } else if (watchId === null && !data.location_url) {
                    message.textContent = 'Khách đã đồng ý. Bấm để đồng ý chia sẻ vị trí của bạn.';
                }
            })
            .catch(function () {
                message.textContent = 'Chưa thể cập nhật quyền chia sẻ vị trí. Vui lòng thử lại sau.';
            });
    }

    requestButton.addEventListener('click', function () {
        if (!customerLocationShared) {
            message.textContent = 'Chờ khách đồng ý chia sẻ vị trí trước.';
            return;
        }
        if (!navigator.geolocation) {
            message.textContent = 'Trình duyệt này không hỗ trợ chia sẻ vị trí.';
            return;
        }
        requestButton.disabled = true;
        message.textContent = 'Đang yêu cầu quyền truy cập vị trí...';
        navigator.geolocation.getCurrentPosition(function (position) {
            updateLocation(position).then(function () {
                requestButton.disabled = false;
                startWatching();
            });
        }, function (error) {
            requestButton.disabled = false;
            showError(error);
        }, {enableHighAccuracy: true, maximumAge: 0, timeout: 20000});
    });

    if (panel.dataset.initialUrl && customerLocationShared) {
        startWatching();
    }
    syncCustomerLocation();
    window.setInterval(syncCustomerLocation, 5000);
}());
</script>
<?php endif; ?>
<dialog class="image-dialog" aria-label="Ảnh yêu cầu">
    <form method="dialog"><button class="button-secondary" type="submit">Đóng</button></form>
    <img alt="Ảnh yêu cầu được phóng to">
</dialog>
