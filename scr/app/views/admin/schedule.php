<?php
$days = [];
$weekdayLabels = ['Chủ nhật', 'Thứ hai', 'Thứ ba', 'Thứ tư', 'Thứ năm', 'Thứ sáu', 'Thứ bảy'];
foreach ($schedules as $schedule) {
    $day = date('Y-m-d', strtotime($schedule['start_time']));
    $days[$day][] = $schedule;
}
?>
<section class="admin-schedule-page">
    <div class="page-header"><p>Theo dõi lịch phân công của đội ngũ theo tuần.</p></div>
    <div class="admin-schedule-controls">
        <div class="schedule-week-nav admin-schedule-week-nav">
            <a class="button button-secondary" href="?week=<?= htmlspecialchars($previousWeek, ENT_QUOTES, 'UTF-8') ?>&amp;technician_id=<?= (int) $technicianId ?>">Tuần trước</a>
            <strong><?= htmlspecialchars($weekStart->format('d/m/Y'), ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars($weekEnd->format('d/m/Y'), ENT_QUOTES, 'UTF-8') ?></strong>
            <a class="button button-secondary" href="?week=<?= htmlspecialchars($nextWeek, ENT_QUOTES, 'UTF-8') ?>&amp;technician_id=<?= (int) $technicianId ?>">Tuần sau</a>
        </div>
        <form class="toolbar admin-schedule-filter" method="get" action="<?= htmlspecialchars(url('/admin/schedule'), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="week" value="<?= htmlspecialchars($weekStart->format('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>">
            <div class="form-group">
                <label for="schedule-technician">Lọc theo kỹ thuật viên</label>
                <select id="schedule-technician" name="technician_id">
                    <option value="0">Tất cả kỹ thuật viên</option>
                    <?php foreach ($technicians as $technician): ?>
                        <option value="<?= (int) $technician['id'] ?>" <?= (int) $technicianId === (int) $technician['id'] ? 'selected' : '' ?>><?= htmlspecialchars($technician['full_name'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="toolbar-actions"><button type="submit">Lọc lịch</button></div>
        </form>
    </div>

    <?php $scheduleStatusLabels = ['pending' => 'Chờ tiếp nhận', 'awaiting_customer' => 'Chờ khách xác nhận', 'received' => 'Đã tiếp nhận', 'checking' => 'Đang kiểm tra', 'waiting_parts' => 'Chờ linh kiện', 'repairing' => 'Đang sửa chữa', 'quoted' => 'Đã báo giá', 'completed' => 'Hoàn thành', 'cancelled' => 'Đã hủy']; ?>
    <?php foreach ($days as $day => $daySchedules): ?>
        <section class="schedule-day<?= $day === date('Y-m-d') ? ' is-today' : '' ?>">
            <div class="admin-schedule-day-heading">
                <h2><?= htmlspecialchars($weekdayLabels[(int) date('w', strtotime($day))] . ', ' . date('d/m/Y', strtotime($day)), ENT_QUOTES, 'UTF-8') ?></h2>
                <?php if ($day === date('Y-m-d')): ?><span class="admin-schedule-today">Hôm nay</span><?php endif; ?>
                <span class="admin-schedule-day-count"><?= count($daySchedules) ?> lịch</span>
            </div>
            <?php foreach ($daySchedules as $schedule): ?>
                <?php $technicianInitial = mb_strtoupper(mb_substr($schedule['technician_name'], 0, 1, 'UTF-8'), 'UTF-8'); ?>
                <article class="card schedule-entry admin-schedule-entry">
                    <div class="schedule-entry-time admin-schedule-time">
                        <strong><?= htmlspecialchars(date('H:i', strtotime($schedule['start_time'])), ENT_QUOTES, 'UTF-8') ?></strong>
                        <span>đến</span>
                        <strong><?= htmlspecialchars(date('H:i', strtotime($schedule['end_time'])), ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <div class="admin-schedule-details">
                        <div class="admin-schedule-technician">
                            <span class="admin-schedule-avatar" aria-hidden="true"><?= htmlspecialchars($technicianInitial, ENT_QUOTES, 'UTF-8') ?></span>
                            <div>
                                <span class="admin-schedule-role">Kỹ thuật viên</span>
                                <strong><?= htmlspecialchars($schedule['technician_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php if ($schedule['technician_phone']): ?>
                                    <a class="schedule-phone" href="tel:<?= htmlspecialchars(preg_replace('/[^\d+]/', '', $schedule['technician_phone']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($schedule['technician_phone'], ENT_QUOTES, 'UTF-8') ?></a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="admin-schedule-request">
                            <?php if ($schedule['request_id']): ?>
                                <a class="admin-schedule-request-code" href="<?= htmlspecialchars(url('/admin/requestDetail/' . (int) $schedule['request_id']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($schedule['request_code'], ENT_QUOTES, 'UTF-8') ?></a>
                                <p><?= htmlspecialchars($schedule['request_title'], ENT_QUOTES, 'UTF-8') ?></p>
                                <?php if (!empty($schedule['request_status'])): ?>
                                    <span class="badge badge-status badge-<?= htmlspecialchars($schedule['request_status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($scheduleStatusLabels[$schedule['request_status']] ?? $schedule['request_status'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="admin-schedule-personal-label">Ca làm việc</span>
                                <p><?= htmlspecialchars($schedule['note'] ?? 'Ca làm việc', ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
    <?php if (empty($schedules)): ?><div class="empty-state"><span class="empty-state-icon"><?= icon('calendar') ?></span><span>Không có lịch trong tuần này.</span></div><?php endif; ?>
    <?php require __DIR__ . '/../partials/pagination.php'; ?>
</section>
