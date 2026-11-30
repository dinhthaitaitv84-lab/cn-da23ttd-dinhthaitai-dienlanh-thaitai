<?php
$priorityLabels = ['low' => 'Thấp', 'normal' => 'Bình thường', 'high' => 'Cao', 'urgent' => 'Khẩn cấp'];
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
                    <div><strong>Khách hàng</strong><span><?= htmlspecialchars($job['customer_name'], ENT_QUOTES, 'UTF-8') ?></span></div>
                    <div><strong>SĐT khách hàng</strong><span><a href="tel:<?= htmlspecialchars(preg_replace('/[^\d+]/', '', $job['customer_phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($job['customer_phone'] ?? '', ENT_QUOTES, 'UTF-8') ?></a></span></div>
                    <div><strong>Địa chỉ</strong><span><?= nl2br(htmlspecialchars($job['address'], ENT_QUOTES, 'UTF-8')) ?></span></div>
                    <div><strong>Thiết bị</strong><span><?= htmlspecialchars(trim(($job['device_name'] ?? '') . (($job['device_brand'] ?? '') !== '' ? ' - ' . $job['device_brand'] : '') . (($job['device_model'] ?? '') !== '' ? ' ' . $job['device_model'] : '')) ?: 'Chưa khai báo', ENT_QUOTES, 'UTF-8') ?></span></div>
                    <div><strong>Thời gian mong muốn</strong><span><?= htmlspecialchars(date('d/m/Y H:i', strtotime($job['preferred_time'])), ENT_QUOTES, 'UTF-8') ?></span></div>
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

            <?php if ($job['report']): ?>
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
        </div>
        <aside class="technician-detail-actions request-detail-sidebar">
    <?php if (!$readOnly && !empty($transitions[$job['status']])): ?>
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

    <?php if (!$readOnly): ?>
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

    <?php if (!$readOnly && in_array($job['status'], ['repairing', 'quoted'], true) && $job['report']): ?>
        <form class="card technician-action-card" method="post" action="<?= htmlspecialchars(url('/technicianWork/createQuote/' . (int) $job['id']), ENT_QUOTES, 'UTF-8') ?>" data-confirm="Tạo và gửi báo giá cho yêu cầu này?">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <h2>Báo giá</h2>
            <?php if ($job['quote']): ?><p>Báo giá gần nhất: <strong><?= number_format((float) $job['quote']['total_amount'], 0, ',', '.') ?>&nbsp;₫</strong></p><?php endif; ?>
            <p>Tổng tiền lấy từ tiền công và linh kiện đã lưu trong biên bản.</p>
            <button type="submit"><?= $job['status'] === 'quoted' ? 'Gửi lại báo giá' : 'Tạo báo giá' ?></button>
        </form>
    <?php endif; ?>

    <?php if ($job['status'] === 'completed'): ?>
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
<dialog class="image-dialog" aria-label="Ảnh yêu cầu">
    <form method="dialog"><button class="button-secondary" type="submit">Đóng</button></form>
    <img alt="Ảnh yêu cầu được phóng to">
</dialog>
