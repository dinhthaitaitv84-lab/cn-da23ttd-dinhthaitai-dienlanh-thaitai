<div class="page-header customer-detail-heading">
    <p>Hồ sơ, thiết bị và lịch sử sửa chữa của khách hàng.</p>
    <a class="button button-outline" href="<?= htmlspecialchars(url('/customer/index'), ENT_QUOTES, 'UTF-8') ?>">Danh sách khách hàng</a>
</div>
<section class="customer-detail-page">
    <section class="card customer-profile">
        <div class="customer-profile-heading">
            <div class="customer-profile-main">
                <span class="customer-profile-eyebrow">HỒ SƠ KHÁCH HÀNG</span>
                <div class="customer-profile-title">
                    <h1><?= htmlspecialchars($customer['full_name'], ENT_QUOTES, 'UTF-8') ?></h1>
                    <span class="badge <?= (int) $customer['status'] === 1 ? 'badge-account-active' : 'badge-account-locked' ?>"><?= (int) $customer['status'] === 1 ? 'Hoạt động' : 'Đã khóa' ?></span>
                </div>
            </div>
        </div>
        <div class="customer-profile-details info-grid">
            <div><strong>Số điện thoại</strong><span><?php if (!empty($customer['phone'])): ?><a href="tel:<?= htmlspecialchars(preg_replace('/[^\d+]/', '', $customer['phone']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($customer['phone'], ENT_QUOTES, 'UTF-8') ?></a><?php else: ?>Chưa cập nhật<?php endif; ?></span></div>
            <div><strong>Email</strong><span><a href="mailto:<?= htmlspecialchars($customer['email'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($customer['email'], ENT_QUOTES, 'UTF-8') ?></a></span></div>
            <div><strong>Địa chỉ</strong><span><?= htmlspecialchars($customer['address'] ?? 'Chưa cập nhật', ENT_QUOTES, 'UTF-8') ?></span></div>
            <div><strong>Ngày đăng ký</strong><span><?= htmlspecialchars(date('d/m/Y', strtotime($customer['created_at'])), ENT_QUOTES, 'UTF-8') ?></span></div>
        </div>
        <div class="customer-profile-actions">
            <div class="customer-profile-actions-heading">
                <h2>Quản lý tài khoản</h2>
                <p>Khóa tài khoản, đặt lại mật khẩu hoặc xóa hồ sơ khách hàng.</p>
            </div>
            <div class="customer-profile-actions-controls">
                <form class="customer-status-form" method="post" action="<?= htmlspecialchars(url('/customer/status/' . (int) $customer['id']), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="status" value="<?= (int) $customer['status'] === 1 ? '0' : '1' ?>">
                    <button class="<?= (int) $customer['status'] === 1 ? 'button-danger' : 'button' ?>" type="submit"><?= (int) $customer['status'] === 1 ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?></button>
                </form>
                <form class="customer-reset-password" method="post" action="<?= htmlspecialchars(url('/customer/resetPassword/' . (int) $customer['id']), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="form-group">
                        <label class="sr-only" for="customer-new-password">Mật khẩu mới (ít nhất 8 ký tự)</label>
                        <input id="customer-new-password" type="password" name="password" minlength="8" maxlength="255" required placeholder="Mật khẩu mới (ít nhất 8 ký tự)">
                    </div>
                    <button class="button-secondary" type="submit">Đặt lại mật khẩu</button>
                </form>
                <form class="customer-delete-form" method="post" action="<?= htmlspecialchars(url('/customer/delete/' . (int) $customer['id']), ENT_QUOTES, 'UTF-8') ?>" data-confirm="Xóa vĩnh viễn tài khoản <?= htmlspecialchars($customer['full_name'], ENT_QUOTES, 'UTF-8') ?> cùng toàn bộ thiết bị, yêu cầu, đánh giá và tin nhắn liên quan? Hành động này không thể hoàn tác.">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($this->csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                    <button class="button-danger" type="submit">Xóa tài khoản</button>
                </form>
            </div>
        </div>
    </section>

    <div class="customer-detail-lists grid-2">
        <section class="card detail-section">
            <h2>Thiết bị</h2>
            <div class="table-wrap">
                <?php if (!empty($customer['devices'])): ?>
                    <table>
                        <thead><tr><th>Nhóm</th><th>Thiết bị</th><th>Hãng / Model</th><th>Lịch sử</th></tr></thead>
                        <tbody>
                        <?php foreach ($customer['devices'] as $device): ?>
                            <tr>
                                <td><?= htmlspecialchars($device['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($device['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars(trim(($device['brand'] ?? '') . ' ' . ($device['model'] ?? '')), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><a class="button button-secondary" href="<?= htmlspecialchars(url('/customer/device/' . (int) $device['id']), ENT_QUOTES, 'UTF-8') ?>">Xem lịch sử</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state"><span class="empty-state-icon"><?= icon('cube') ?></span><span>Khách hàng chưa đăng ký thiết bị.</span></div>
                <?php endif; ?>
            </div>
        </section>

        <section class="card detail-section">
            <h2>Lịch sử sửa chữa</h2>
            <div class="table-wrap">
                <?php if (!empty($customer['requests'])): ?>
                    <table>
                        <thead><tr><th>Mã / Dịch vụ</th><th>Thiết bị</th><th>Trạng thái</th><th>Ngày</th><th>Chi phí</th><th>Bảo hành</th></tr></thead>
                        <tbody>
                        <?php foreach ($customer['requests'] as $request): ?>
                            <?php
                            $statusLabels = [
                                'pending' => 'Chờ tiếp nhận', 'received' => 'Đã tiếp nhận',
                                'checking' => 'Đang kiểm tra', 'waiting_parts' => 'Chờ linh kiện',
                                'repairing' => 'Đang sửa chữa', 'quoted' => 'Đã báo giá',
                                'completed' => 'Hoàn thành', 'cancelled' => 'Đã hủy',
                            ];
                            $warrantyEnd = null;
                            if ($request['completed_at'] && (int) $request['warranty_months'] > 0) {
                                $warrantyEnd = strtotime('+' . (int) $request['warranty_months'] . ' months', strtotime($request['completed_at']));
                            }
                            ?>
                            <tr>
                                <td>
                                    <a class="table-primary-link" href="<?= htmlspecialchars(url('/admin/requestDetail/' . (int) $request['id']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($request['code'], ENT_QUOTES, 'UTF-8') ?></a>
                                    <span class="table-subtext"><?= htmlspecialchars($request['service_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td>
                                    <?php if ($request['device_id']): ?>
                                        <a href="<?= htmlspecialchars(url('/customer/device/' . (int) $request['device_id']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(trim(($request['device_brand'] ?? '') . ' ' . ($request['device_name'] ?? '') . ' ' . ($request['device_model'] ?? '')), ENT_QUOTES, 'UTF-8') ?></a>
                                    <?php else: ?>—<?php endif; ?>
                                </td>
                                <td><span class="badge badge-status badge-<?= htmlspecialchars($request['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$request['status']] ?? $request['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><?= htmlspecialchars(date('d/m/Y', strtotime($request['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= $request['cost'] !== null ? number_format((float) $request['cost'], 0, ',', '.') . '&nbsp;₫' : '—' ?></td>
                                <td>
                                    <?php if ($warrantyEnd): ?>
                                        <?= $warrantyEnd >= time() ? 'Còn hạn đến ' : 'Hết hạn ' ?><?= htmlspecialchars(date('d/m/Y', $warrantyEnd), ENT_QUOTES, 'UTF-8') ?>
                                    <?php else: ?>—<?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state"><span class="empty-state-icon"><?= icon('request') ?></span><span>Khách hàng chưa có yêu cầu sửa chữa.</span></div>
                <?php endif; ?>
            </div>
            <?php require __DIR__ . '/../../partials/pagination.php'; ?>
        </section>
    </div>
</section>
