<div class="page-header">
    <p>Theo dõi trạng thái, mức ưu tiên và lịch phân công.</p>
    <a class="button" href="<?= htmlspecialchars(url('/admin/createPhoneOrder'), ENT_QUOTES, 'UTF-8') ?>">Tạo đơn hotline</a>
</div>
<section class="card admin-list-card">
    <form class="toolbar" method="get" action="<?= htmlspecialchars(url('/admin/requests'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-group search-input">
            <?= icon('search') ?>
            <label class="sr-only" for="request-search">Tìm mã / khách hàng</label>
            <input id="request-search" name="search" value="<?= htmlspecialchars($filters['search'], ENT_QUOTES, 'UTF-8') ?>" maxlength="100" placeholder="Tìm mã / khách hàng">
        </div>
        <div class="form-group">
            <label class="sr-only" for="request-status">Trạng thái</label>
            <select id="request-status" name="status">
                <option value="">Tất cả trạng thái</option>
                <?php foreach ($statuses as $value => $label): ?>
                    <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="sr-only" for="request-priority">Ưu tiên</label>
            <select id="request-priority" name="priority">
                <option value="">Mọi mức ưu tiên</option>
                <?php foreach ($priorities as $value => $label): ?>
                    <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" <?= $filters['priority'] === $value ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="sr-only" for="request-category">Nhóm dịch vụ</label>
            <select id="request-category" name="category_id">
                <option value="0">Mọi nhóm dịch vụ</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= (int) $filters['category_id'] === (int) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="sr-only" for="request-technician">Kỹ thuật viên</label>
            <select id="request-technician" name="technician_id">
                <option value="0">Mọi kỹ thuật viên</option>
                <?php foreach ($technicians as $technician): ?>
                    <option value="<?= (int) $technician['id'] ?>" <?= (int) $filters['technician_id'] === (int) $technician['id'] ? 'selected' : '' ?>><?= htmlspecialchars($technician['full_name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="toolbar-actions">
            <button type="submit" class="button">Lọc</button>
            <a class="button button-outline" href="<?= htmlspecialchars(url('/admin/requests'), ENT_QUOTES, 'UTF-8') ?>">Xóa lọc</a>
        </div>
    </form>

    <?php
    $processingStatuses = ['received', 'checking', 'waiting_parts', 'repairing', 'quoted'];
    $processingSelected = in_array($filters['status'], $processingStatuses, true);
    ?>
    <nav class="request-filter-chips" aria-label="Lọc nhanh theo trạng thái">
        <a class="badge badge-status badge-received request-filter-chip<?= $filters['status'] === '' ? ' is-active' : '' ?>" href="<?= htmlspecialchars(url('/admin/requests'), ENT_QUOTES, 'UTF-8') ?>">Tất cả</a>
        <a class="badge badge-status badge-pending request-filter-chip<?= $filters['status'] === 'pending' ? ' is-active' : '' ?>" href="<?= htmlspecialchars(url('/admin/requests?status=pending'), ENT_QUOTES, 'UTF-8') ?>">Chờ tiếp nhận</a>
        <span class="badge badge-status badge-checking request-filter-chip request-filter-chip-static<?= $processingSelected ? ' is-active' : '' ?>" title="Chọn trạng thái cụ thể trong bộ lọc phía trên">Đang xử lý</span>
        <a class="badge badge-status badge-completed request-filter-chip<?= $filters['status'] === 'completed' ? ' is-active' : '' ?>" href="<?= htmlspecialchars(url('/admin/requests?status=completed'), ENT_QUOTES, 'UTF-8') ?>">Hoàn thành</a>
        <a class="badge badge-status badge-cancelled request-filter-chip<?= $filters['status'] === 'cancelled' ? ' is-active' : '' ?>" href="<?= htmlspecialchars(url('/admin/requests?status=cancelled'), ENT_QUOTES, 'UTF-8') ?>">Đã hủy</a>
    </nav>

    <div class="toolbar-summary"><?= (int) ($total ?? count($requests)) ?> yêu cầu</div>
    <div class="table-wrap">
        <?php if (!empty($requests)): ?>
            <table>
                <thead><tr><th>Mã yêu cầu</th><th>Khách hàng</th><th>Dịch vụ</th><th>Ưu tiên</th><th>Trạng thái</th><th>Kỹ thuật viên</th><th class="hide-mobile">Ngày gửi</th><th>Thao tác</th></tr></thead>
                <tbody>
                <?php foreach ($requests as $item): ?>
                    <tr>
                        <td><strong class="table-primary-link"><?= htmlspecialchars($item['code'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                            <td>
                                <?= htmlspecialchars($item['customer_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                <?php if (($item['source'] ?? 'web') === 'phone'): ?><small class="badge">Hotline</small><?php endif; ?>
                            </td>
                        <td><?= htmlspecialchars($item['service_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="badge badge-priority badge-priority-<?= htmlspecialchars($item['priority'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($priorities[$item['priority']] ?? $item['priority'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><span class="badge badge-status badge-<?= htmlspecialchars($item['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statuses[$item['status']] ?? $item['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><?= htmlspecialchars($item['technician_name'] ?? 'Chưa phân công', ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="hide-mobile"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($item['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><a class="text-action" title="Xem chi tiết yêu cầu" aria-label="Xem chi tiết yêu cầu <?= htmlspecialchars($item['code'], ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars(url('/admin/requestDetail/' . (int) $item['id']), ENT_QUOTES, 'UTF-8') ?>">Chi tiết</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-state-icon"><?= icon('request') ?></span>
                <span>Không tìm thấy yêu cầu phù hợp.</span>
            </div>
        <?php endif; ?>
    </div>
    <?php require __DIR__ . '/../../partials/pagination.php'; ?>
</section>
