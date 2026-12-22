<div class="page-header">
    <p>Tra cứu và xử lý các đơn được tiếp nhận qua điện thoại.</p>
    <a class="button" href="<?= htmlspecialchars(url('/admin/createPhoneOrder'), ENT_QUOTES, 'UTF-8') ?>">Tạo đơn mới</a>
</div>
<section class="card admin-list-card">
    <form class="toolbar" method="get" action="<?= htmlspecialchars(url('/admin/phoneOrders'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-group search-input">
            <?= icon('search') ?>
            <label class="sr-only" for="phone-order-search">Tìm mã, tên hoặc số điện thoại</label>
            <input id="phone-order-search" name="search" value="<?= htmlspecialchars($filters['search'], ENT_QUOTES, 'UTF-8') ?>" maxlength="100" placeholder="Mã đơn, tên hoặc số điện thoại">
        </div>
        <div class="form-group">
            <label class="sr-only" for="phone-order-status">Trạng thái</label>
            <select id="phone-order-status" name="status">
                <option value="">Tất cả trạng thái</option>
                <?php foreach ($statuses as $value => $label): ?>
                    <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="toolbar-actions">
            <button type="submit" class="button">Lọc</button>
            <a class="button button-outline" href="<?= htmlspecialchars(url('/admin/phoneOrders'), ENT_QUOTES, 'UTF-8') ?>">Xóa lọc</a>
        </div>
    </form>

    <div class="toolbar-summary"><?= (int) ($total ?? count($requests)) ?> đơn điện thoại</div>
    <div class="table-wrap">
        <?php if (!empty($requests)): ?>
            <table>
                <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Dịch vụ</th><th>Giá gửi khách</th><th>Trạng thái</th><th>Kỹ thuật viên</th><th>Thao tác</th></tr></thead>
                <tbody>
                <?php foreach ($requests as $item): ?>
                    <tr>
                        <td>
                            <strong class="table-primary-link"><?= htmlspecialchars($item['code'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <small class="badge">Điện thoại</small>
                        </td>
                        <td>
                            <?= htmlspecialchars($item['customer_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                            <small><?= htmlspecialchars($item['customer_phone'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
                        </td>
                        <td><?= htmlspecialchars($item['service_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= $item['quoted_amount'] === null ? '—' : number_format((float) $item['quoted_amount'], 0, ',', '.') . ' ₫' ?></td>
                        <td><span class="badge badge-status badge-<?= htmlspecialchars($item['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statuses[$item['status']] ?? $item['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><?= htmlspecialchars($item['technician_name'] ?? 'Chưa phân công', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><a class="text-action" href="<?= htmlspecialchars(url('/admin/requestDetail/' . (int) $item['id']), ENT_QUOTES, 'UTF-8') ?>">Chi tiết</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state"><span class="empty-state-icon"><?= icon('request') ?></span><span>Không tìm thấy đơn điện thoại phù hợp.</span></div>
        <?php endif; ?>
    </div>
    <?php require __DIR__ . '/../../partials/pagination.php'; ?>
</section>
