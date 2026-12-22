<?php
$isPhoneOrder = ($request['source'] ?? 'web') === 'phone';
$trackingPhone = preg_replace('/\s+/', '', (string) ($request['customer_phone'] ?? ''));
$zaloPhone = preg_replace('/\D+/', '', $trackingPhone);
if (strncmp($zaloPhone, '0', 1) === 0) {
    $zaloPhone = '84' . substr($zaloPhone, 1);
}
$trackingMessage = $trackingUrl !== ''
    ? 'Điện Lạnh Tại Nhà: hóa đơn dịch vụ ' . $request['code'] . ', giá '
        . number_format((float) $request['quoted_amount'], 0, ',', '.') . ' đ. Anh/chị vui lòng xem và xác nhận tại: ' . $trackingUrl
    : '';
$smsUrl = $trackingUrl !== ''
    ? 'sms:' . $trackingPhone . '?body=' . rawurlencode($trackingMessage)
    : '';
?>
<section class="request-detail<?= $isPhoneOrder ? ' phone-order-detail' : '' ?>">
    <header class="request-detail-header">
        <div>
            <h1><?= htmlspecialchars($request['code'], ENT_QUOTES, 'UTF-8') ?></h1>
            <div class="request-detail-meta">
                <span class="badge badge-status badge-<?= htmlspecialchars($request['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$request['status']] ?? $request['status'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="badge badge-priority badge-priority-<?= htmlspecialchars($request['priority'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($priorityLabels[$request['priority']] ?? $request['priority'], ENT_QUOTES, 'UTF-8') ?></span>
                <time><?= htmlspecialchars(date('d/m/Y H:i', strtotime($request['created_at'])), ENT_QUOTES, 'UTF-8') ?></time>
            </div>
            <p><?= htmlspecialchars($request['title'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </header>

    <div class="request-detail-layout">
        <div class="request-detail-primary">
            <section class="card info-grid-card">
                <h2>Thông tin yêu cầu</h2>
                <div class="request-info-grid info-grid">
                    <div><strong>Nguồn đơn</strong><span><?= ($request['source'] ?? 'web') === 'phone' ? 'Đặt qua hotline' : 'Đặt trên website' ?></span></div>
                    <div><strong>Dịch vụ</strong><span><?= htmlspecialchars($request['service_name'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($request['category_name'], ENT_QUOTES, 'UTF-8') ?>)</span></div>
                    <div><strong>Thiết bị</strong><span><?= htmlspecialchars(trim(($request['device_name'] ?? '') . (($request['device_brand'] ?? '') !== '' ? ' - ' . $request['device_brand'] : '') . (($request['device_model'] ?? '') !== '' ? ' ' . $request['device_model'] : '')) ?: 'Chưa khai báo', ENT_QUOTES, 'UTF-8') ?></span></div>
                    <?php if (!$isPhoneOrder): ?><div><strong>Địa chỉ</strong><span><?= nl2br(htmlspecialchars($request['address'], ENT_QUOTES, 'UTF-8')) ?></span></div><?php endif; ?>
                    <div><strong>Thời gian mong muốn</strong><span><?= htmlspecialchars(date('d/m/Y H:i', strtotime($request['preferred_time'])), ENT_QUOTES, 'UTF-8') ?></span></div>
                    <div><strong>Kỹ thuật viên</strong><span><?= htmlspecialchars($request['technician_name'] ?? 'Chưa phân công', ENT_QUOTES, 'UTF-8') ?></span></div>
                    <div><strong>Tiêu đề</strong><span><?= htmlspecialchars($request['title'], ENT_QUOTES, 'UTF-8') ?></span></div>
                    <div class="request-description"><strong>Mô tả hư hỏng</strong><span><?= !empty($request['description']) ? nl2br(htmlspecialchars($request['description'], ENT_QUOTES, 'UTF-8')) : 'Chưa có mô tả.' ?></span></div>
                </div>
            </section>
            <?php if ($isPhoneOrder): ?>
                <section class="card info-grid-card">
                    <h2>Khách hàng</h2>
                    <div class="request-info-grid info-grid">
                        <div><strong>Họ tên</strong><span><?= htmlspecialchars($request['customer_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></div>
                        <div><strong>Số điện thoại</strong><span><a href="tel:<?= htmlspecialchars(preg_replace('/[^\d+]/', '', $trackingPhone), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($request['customer_phone'] ?? '', ENT_QUOTES, 'UTF-8') ?></a></span></div>
                        <div><strong>Địa chỉ</strong><span><?= nl2br(htmlspecialchars($request['address'], ENT_QUOTES, 'UTF-8')) ?></span></div>
                        <div><strong>Giá dịch vụ</strong><span><?= number_format((float) $request['quoted_amount'], 0, ',', '.') ?>&nbsp;₫</span></div>
                        <?php if (($request['travel_fee_status'] ?? '') === 'free_first_phone_order'): ?>
                            <div><strong>Phí đi lại</strong><span>Miễn phí (đơn hotline hoàn thành đầu tiên theo số điện thoại)</span></div>
                        <?php elseif (in_array(($request['travel_fee_status'] ?? ''), ['tracking', 'awaiting_customer', 'accepted', 'declined'], true)): ?>
                            <div><strong>Quãng đường một chiều</strong><span><?= number_format((float) $request['travel_distance_km'], 3, ',', '.') ?> km</span></div>
                            <div><strong>Phụ phí đi lại</strong><span><?= number_format((float) $request['travel_fee_amount'], 0, ',', '.') ?>&nbsp;₫
                                <?= $request['travel_fee_status'] === 'awaiting_customer' ? '(chờ khách xác nhận)' : '' ?>
                                <?= $request['travel_fee_status'] === 'accepted' ? '(đã xác nhận)' : '' ?>
                                <?= $request['travel_fee_status'] === 'declined' ? '(khách từ chối)' : '' ?>
                            </span></div>
                        <?php endif; ?>
                        <div><strong>Xác nhận hóa đơn</strong><span>
                            <?php if (!empty($request['customer_confirmed_at'])): ?>
                                Đã xác nhận <?= htmlspecialchars(date('d/m/Y H:i', strtotime($request['customer_confirmed_at'])), ENT_QUOTES, 'UTF-8') ?>
                                (<?= $request['confirmed_via'] === 'staff' ? 'nhân viên ghi nhận' : 'qua liên kết' ?>)
                            <?php elseif ($request['status'] === 'cancelled' && $request['source'] === 'phone'): ?>
                                Khách đã từ chối
                            <?php else: ?>
                                Chưa xác nhận
                            <?php endif; ?>
                        </span></div>
                        <?php if (!empty($request['location_url'])): ?>
                            <div><strong>Vị trí kỹ thuật viên</strong><span><a href="<?= htmlspecialchars($request['location_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Mở liên kết vị trí</a></span></div>
                        <?php endif; ?>
                    </div>
                    <?php if ($request['status'] === 'pending' && empty($request['technician_id'])): ?>
                        <div class="flash flash-warning">Đơn đã được khách xác nhận nhưng chưa có kỹ thuật viên. Hãy phân công thủ công.</div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <section class="detail-section card">
                <h2>Ảnh đính kèm</h2>
                <?php if (!empty($request['images'])): ?>
                    <div class="request-gallery">
                        <?php foreach ($request['images'] as $image): ?>
                            <button class="gallery-image js-image-modal" type="button" data-image="<?= htmlspecialchars(url('/' . ltrim($image, '/\\')), ENT_QUOTES, 'UTF-8') ?>" aria-label="Phóng to ảnh">
                                <img src="<?= htmlspecialchars(url('/' . ltrim($image, '/\\')), ENT_QUOTES, 'UTF-8') ?>" alt="Ảnh yêu cầu <?= htmlspecialchars($request['code'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state"><span class="empty-state-icon"><?= icon('request') ?></span><span>Yêu cầu chưa có ảnh đính kèm.</span></div>
                <?php endif; ?>
            </section>

            <section class="request-detail-processing">
                <h2 class="request-processing-heading">Kết quả xử lý và chi phí</h2>
                <?php if (($request['source'] ?? 'web') !== 'phone'): ?>
                <section class="detail-section card repair-report-section">
                    <h2>Báo cáo sửa chữa</h2>
                    <?php if (!empty($request['report'])): ?>
                        <div class="request-info-grid info-grid">
                            <div><strong>Nguyên nhân</strong><span><?= nl2br(htmlspecialchars($request['report']['cause'] ?? '', ENT_QUOTES, 'UTF-8')) ?></span></div>
                            <div><strong>Phương án xử lý</strong><span><?= nl2br(htmlspecialchars($request['report']['solution'] ?? '', ENT_QUOTES, 'UTF-8')) ?></span></div>
                            <div><strong>Công thợ</strong><span><?= number_format((float) $request['report']['labor_cost'], 0, ',', '.') ?>&nbsp;₫</span></div>
                            <div><strong>Bảo hành</strong><span><?= (int) $request['report']['warranty_months'] ?> tháng</span></div>
                            <?php if ($request['collection_amount'] !== null): ?>
                                <div><strong>Tổng chi phí</strong><span><?= number_format((float) $request['collection_amount'], 2, ',', '.') ?>&nbsp;₫</span></div>
                            <?php endif; ?>
                        </div>
                        <h3>Linh kiện thay thế</h3>
                        <?php if (!empty($request['report_parts'])): ?>
                            <div class="table-wrap quote-table-wrap">
                                <table class="quote-table">
                                    <thead><tr><th>Linh kiện</th><th>Số lượng</th><th>Đơn giá</th><th>Thành tiền</th></tr></thead>
                                    <tbody>
                                    <?php foreach ($request['report_parts'] as $part): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($part['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars(rtrim(rtrim(number_format((float) $part['qty'], 2, '.', ''), '0'), '.'), ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars($part['unit'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= number_format((float) $part['unit_price'], 0, ',', '.') ?>&nbsp;₫</td>
                                            <td><?= number_format((float) $part['qty'] * (float) $part['unit_price'], 0, ',', '.') ?>&nbsp;₫</td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state"><span>Không sử dụng linh kiện thay thế.</span></div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="empty-state"><span class="empty-state-icon"><?= icon('tool') ?></span><span>Chưa có báo cáo sửa chữa.</span></div>
                    <?php endif; ?>
                </section>

                <section class="detail-section card quote-section">
                    <h2>Báo giá</h2>
                    <?php if (!empty($request['quote'])): ?>
                        <div class="quote-status">
                            <span class="badge badge-quote-<?= htmlspecialchars($request['quote']['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($request['quote']['status'], ENT_QUOTES, 'UTF-8') ?></span>
                            <strong><?= number_format((float) $request['quote']['total_amount'], 0, ',', '.') ?>&nbsp;₫</strong>
                        </div>
                    <?php else: ?>
                        <div class="empty-state"><span class="empty-state-icon"><?= icon('request') ?></span><span>Chưa có báo giá.</span></div>
                    <?php endif; ?>
                </section>
                <?php endif; ?>

                <section class="detail-section card payment-section">
                    <h2>Thanh toán</h2>
                    <p><strong>Trạng thái:</strong> <?= $request['payment_status'] === 'paid' ? 'Đã thu' : 'Chưa thu' ?></p>
                    <p><strong>Tổng tiền cần thu:</strong> <?= $request['collection_amount'] === null ? 'Chưa xác định' : number_format((float) $request['collection_amount'], 2, ',', '.') . '&nbsp;₫' ?></p>
                    <?php if ($request['payment_status'] === 'paid'): ?>
                        <p><strong>Hình thức:</strong> <?= $request['payment_method'] === 'cash' ? 'Tiền mặt' : 'Chuyển khoản' ?></p>
                        <p><strong>Số tiền đã thu:</strong> <?= number_format((float) $request['paid_amount'], 2, ',', '.') ?>&nbsp;₫</p>
                        <?php if (!empty($request['paid_at'])): ?><p><strong>Thời gian thu:</strong> <?= htmlspecialchars(date('d/m/Y H:i', strtotime($request['paid_at'])), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                        <?php if (($request['source'] ?? 'web') !== 'phone'): ?>
                            <form method="post" action="<?= htmlspecialchars(url('/admin/requestPayment/' . (int) $request['id']), ENT_QUOTES, 'UTF-8') ?>" data-confirm="Hủy xác nhận đã thu tiền?">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="payment_action" value="unpaid">
                                <button class="button-danger" type="submit">Hủy xác nhận thu tiền</button>
                            </form>
                        <?php endif; ?>
                    <?php elseif ($request['status'] === 'completed' && $request['collection_amount'] !== null): ?>
                        <form method="post" action="<?= htmlspecialchars(url('/admin/requestPayment/' . (int) $request['id']), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="payment_action" value="paid">
                            <div class="form-group">
                                <label for="admin_payment_method">Hình thức thu tiền</label>
                                <select id="admin_payment_method" name="payment_method" required>
                                    <option value="">Chọn hình thức</option>
                                    <option value="cash">Tiền mặt</option>
                                    <option value="transfer">Chuyển khoản</option>
                                </select>
                            </div>
                            <button type="submit">Xác nhận đã thu tiền</button>
                        </form>
                    <?php endif; ?>
                </section>
            </section>

            <section class="detail-section card admin-request-timeline">
                <h2>Lịch sử xử lý</h2>
                <?php if (!empty($request['logs'])): ?>
                    <ol class="request-timeline timeline">
                        <?php foreach ($request['logs'] as $log): ?>
                            <li data-status="<?= htmlspecialchars($log['status'], ENT_QUOTES, 'UTF-8') ?>">
                                <div class="timeline-content">
                                    <span class="badge badge-status badge-<?= htmlspecialchars($log['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$log['status']] ?? $log['status'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if (!empty($log['note'])): ?><p><?= nl2br(htmlspecialchars($log['note'], ENT_QUOTES, 'UTF-8')) ?></p><?php endif; ?>
                                    <time><?= htmlspecialchars(date('d/m/Y H:i', strtotime($log['created_at'])), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($log['changed_by_name'], ENT_QUOTES, 'UTF-8') ?></time>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php else: ?>
                    <div class="empty-state"><span class="empty-state-icon"><?= icon('calendar') ?></span><span>Chưa có lịch sử xử lý.</span></div>
                <?php endif; ?>
            </section>
        </div>

        <aside class="request-detail-sidebar">
            <?php if ($isPhoneOrder): ?>
                <?php if ($trackingUrl !== ''): ?>
                    <section class="card detail-section phone-order-share" data-phone-order-share>
                        <h2>Liên kết theo dõi mới</h2>
                        <p>Liên kết chỉ hiển thị một lần. Hãy sao chép và gửi lại cho khách.</p>
                        <div class="phone-order-link-box">
                            <span>Liên kết theo dõi</span>
                            <a class="phone-order-tracking-link" href="<?= htmlspecialchars($trackingUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($trackingUrl, ENT_QUOTES, 'UTF-8') ?></a>
                        </div>
                        <div class="track-actions">
                            <button class="button button-outline" type="button" data-copy-phone-link="<?= htmlspecialchars($trackingUrl, ENT_QUOTES, 'UTF-8') ?>">Sao chép liên kết</button>
                            <a class="button button-outline" href="https://zalo.me/<?= htmlspecialchars($zaloPhone, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" data-send-zalo data-message="<?= htmlspecialchars($trackingMessage, ENT_QUOTES, 'UTF-8') ?>">Gửi Zalo</a>
                            <a class="button button-outline" href="<?= htmlspecialchars($smsUrl, ENT_QUOTES, 'UTF-8') ?>">Gửi SMS</a>
                        </div>
                        <p class="phone-order-share-status" data-phone-order-share-status aria-live="polite"></p>
                    </section>
                <?php endif; ?>
                <?php if ($request['status'] === 'awaiting_customer'): ?>
                    <form class="card detail-section" method="post" action="<?= htmlspecialchars(url('/admin/regeneratePhoneTrackingToken/' . (int) $request['id']), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                        <h2>Gửi lại liên kết</h2>
                        <p>Tạo liên kết mới để vô hiệu hóa liên kết cũ, sau đó sao chép hoặc gửi lại cho khách.</p>
                        <button type="submit">Tạo lại liên kết và gửi lại</button>
                    </form>
                    <form class="card detail-section" method="post" action="<?= htmlspecialchars(url('/admin/respondPhoneOrder/' . (int) $request['id']), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                        <h2>Ghi nhận xác nhận qua điện thoại</h2>
                        <button type="submit" name="decision" value="accept">Khách đồng ý hóa đơn</button>
                        <button class="button-danger" type="submit" name="decision" value="decline">Khách từ chối hóa đơn</button>
                    </form>
                <?php endif; ?>
            <?php else: ?>
                    <section class="card detail-section request-customer-card">
                        <h2>Khách hàng</h2>
                        <strong><?= htmlspecialchars($request['customer_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                        <?php if (!empty($request['customer_phone'])): ?>
                            <a href="tel:<?= htmlspecialchars(preg_replace('/[^\d+]/', '', $request['customer_phone']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($request['customer_phone'], ENT_QUOTES, 'UTF-8') ?></a>
                        <?php endif; ?>
                        <?php if (!empty($request['customer_email'])): ?>
                            <a href="mailto:<?= htmlspecialchars($request['customer_email'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($request['customer_email'], ENT_QUOTES, 'UTF-8') ?></a>
                        <?php endif; ?>
                    </section>
            <?php endif; ?>
            <?php if (!in_array($request['status'], ['completed', 'cancelled'], true)): ?>
                <div class="admin-action-grid">
                    <?php if (!(($request['source'] ?? 'web') === 'phone' && $request['status'] === 'awaiting_customer')): ?>
                    <form id="requestAssign" class="card admin-action-card" method="post" action="<?= htmlspecialchars(url('/admin/requestAssign/' . (int) $request['id']), ENT_QUOTES, 'UTF-8') ?>" data-schedule-form data-duration="<?= (int) $request['est_minutes'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                        <h2><?= empty($request['technician_id']) ? 'Phân công kỹ thuật viên' : 'Phân công lại' ?></h2>
                        <?php if (!empty($technicianSuggestions)): ?>
                            <div class="form-group">
                                <strong>Gợi ý kỹ thuật viên phù hợp</strong>
                                <ol>
                                    <?php foreach (array_slice($technicianSuggestions, 0, 3) as $index => $suggestion): ?>
                                        <li>
                                            <strong><?= htmlspecialchars($suggestion['full_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            <?php if ($index === 0): ?><span class="badge badge-success">Phù hợp nhất</span><?php endif; ?>
                                            <p>Chuyên môn: <?= htmlspecialchars($suggestion['specialty'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                                            <p>Đang làm <?= (int) $suggestion['active_requests'] ?> việc · Điểm gợi ý: <?= (int) $suggestion['suggestion_score'] ?></p>
                                            <button class="button button-secondary" type="button" data-select-technician="<?= (int) $suggestion['id'] ?>">Chọn</button>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            </div>
                        <?php else: ?>
                            <div class="empty-state"><span>Chưa có kỹ thuật viên phù hợp để gợi ý.</span></div>
                        <?php endif; ?>
                        <div class="form-group">
                            <label for="technician_id">Kỹ thuật viên</label>
                            <select id="technician_id" name="technician_id" required>
                                <option value="">Chọn kỹ thuật viên</option>
                                <?php foreach ($technicians as $technician): ?>
                                    <option value="<?= (int) $technician['id'] ?>" <?= (int) $request['technician_id'] === (int) $technician['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($technician['full_name'] . ' - ' . $technician['specialty'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group"><label for="start_time">Bắt đầu</label><input id="start_time" name="start_time" type="datetime-local" value="<?= htmlspecialchars($defaultStart, ENT_QUOTES, 'UTF-8') ?>" required></div>
                        <div class="form-group"><label for="end_time">Kết thúc</label><input id="end_time" name="end_time" type="datetime-local" value="<?= htmlspecialchars($defaultEnd, ENT_QUOTES, 'UTF-8') ?>" required></div>
                        <button type="submit">Lưu phân công</button>
                    </form>
                    <?php endif; ?>
                    <form class="card admin-action-card" method="post" action="<?= htmlspecialchars(url('/admin/requestPriority/' . (int) $request['id']), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                        <h2>Mức ưu tiên</h2>
                        <div class="form-group">
                            <label for="priority">Mức ưu tiên</label>
                            <select id="priority" name="priority" required>
                                <?php foreach ($priorityLabels as $value => $label): ?>
                                    <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" <?= $request['priority'] === $value ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit">Cập nhật ưu tiên</button>
                    </form>
                    <form class="card admin-action-card cancel-request-form" method="post" action="<?= htmlspecialchars(url('/admin/requestCancel/' . (int) $request['id']), ENT_QUOTES, 'UTF-8') ?>" data-confirm="Xác nhận hủy yêu cầu này?">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                        <h2>Hủy yêu cầu</h2>
                        <div class="form-group"><label for="reason">Lý do hủy</label><textarea id="reason" name="reason" rows="3" maxlength="1000" required></textarea></div>
                        <button class="button-danger" type="submit">Hủy yêu cầu</button>
                    </form>
                </div>
            <?php endif; ?>
            <?php if (!empty($request['review'])): ?>
                <section class="card admin-review-summary">
                    <h2>Đánh giá khách hàng</h2>
                    <p class="review-stars" aria-label="<?= (int) $request['review']['rating'] ?> trên 5"><?= (int) $request['review']['rating'] ?>/5</p>
                    <p><strong>Khách hàng:</strong> <?= htmlspecialchars($request['review']['reviewer_name'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p><strong>Kỹ thuật viên:</strong> <?= htmlspecialchars($request['review']['technician_name'] ?? 'Chưa phân công', ENT_QUOTES, 'UTF-8') ?></p>
                    <?php if (!empty($request['review']['comment'])): ?><p><?= nl2br(htmlspecialchars($request['review']['comment'], ENT_QUOTES, 'UTF-8')) ?></p><?php endif; ?>
                    <time><?= htmlspecialchars(date('d/m/Y H:i', strtotime($request['review']['created_at'])), ENT_QUOTES, 'UTF-8') ?></time>
                </section>
            <?php endif; ?>
        </aside>
    </div>

</section>
<dialog class="image-dialog" aria-label="Ảnh yêu cầu">
    <form method="dialog"><button class="button-secondary" type="submit">Đóng</button></form>
    <img alt="Ảnh yêu cầu được phóng to">
</dialog>
<?php if ($isPhoneOrder && $trackingUrl !== ''): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var status = document.querySelector('[data-phone-order-share-status]');
    function copyText(value) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(value);
        }
        var input = document.createElement('textarea');
        input.value = value;
        input.setAttribute('readonly', '');
        input.style.position = 'fixed';
        input.style.opacity = '0';
        document.body.appendChild(input);
        input.select();
        var copied = document.execCommand('copy');
        input.remove();
        return copied ? Promise.resolve() : Promise.reject(new Error('copy'));
    }

    document.querySelectorAll('[data-copy-phone-link]').forEach(function (button) {
        button.addEventListener('click', function () {
            copyText(button.dataset.copyPhoneLink)
                .then(function () {
                    if (status) {
                        status.textContent = 'Đã sao chép liên kết theo dõi.';
                    }
                })
                .catch(function () {
                    if (status) {
                        status.textContent = 'Không thể sao chép tự động. Hãy sao chép liên kết bên trên.';
                    }
                });
        });
    });

    document.querySelectorAll('[data-send-zalo]').forEach(function (link) {
        link.addEventListener('click', function () {
            copyText(link.dataset.message || '')
                .then(function () {
                    if (status) {
                        status.textContent = 'Đã sao chép nội dung. Dán tin nhắn vào cuộc trò chuyện Zalo vừa mở.';
                    }
                })
                .catch(function () {
                    if (status) {
                        status.textContent = 'Không thể sao chép tự động. Hãy sao chép nội dung tin nhắn thủ công.';
                    }
                });
        });
    });
});
</script>
<?php endif; ?>
