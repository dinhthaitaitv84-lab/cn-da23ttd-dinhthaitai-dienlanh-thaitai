<div class="page-header technician-schedule-page-header">
    <p>Lịch hẹn và các ca làm việc đã được phân công.</p>
    <div class="page-header-actions">
        <a class="button button-secondary" href="<?= htmlspecialchars(url('/technicianWork/parts'), ENT_QUOTES, 'UTF-8') ?>">Kho linh kiện</a>
        <a class="button" href="<?= htmlspecialchars(url('/technicianWork/jobs'), ENT_QUOTES, 'UTF-8') ?>">Việc của tôi</a>
    </div>
</div>
<section class="card technician-schedule-filter-card">
    <div class="card-header"><h2>Chọn khoảng thời gian</h2></div>
    <form class="toolbar schedule-filter" method="get" action="<?= htmlspecialchars(url('/technicianWork/schedule'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-group">
            <label for="date">Ngày bắt đầu</label>
            <input id="date" name="date" type="date" value="<?= htmlspecialchars($date, ENT_QUOTES, 'UTF-8') ?>" required>
        </div>
        <div class="form-group">
            <label for="period">Hiển thị theo</label>
            <select id="period" name="period">
                <option value="day" <?= $period === 'day' ? 'selected' : '' ?>>Một ngày</option>
                <option value="week" <?= $period === 'week' ? 'selected' : '' ?>>Một tuần</option>
            </select>
        </div>
        <div class="toolbar-actions"><button type="submit">Xem lịch</button></div>
    </form>
</section>
<section class="card technician-schedule-list">
    <div class="card-header">
        <h2 class="schedule-range"><?= htmlspecialchars($start, ENT_QUOTES, 'UTF-8') ?><?= $period === 'week' ? ' – ' . htmlspecialchars($end, ENT_QUOTES, 'UTF-8') : '' ?></h2>
        <span class="technician-schedule-summary"><?= (int) ($total ?? count($events)) ?> lịch</span>
    </div>
    <?php if (!empty($events)): ?>
        <?php
        $scheduleDay = '';
        $weekdayLabels = ['Chủ nhật', 'Thứ hai', 'Thứ ba', 'Thứ tư', 'Thứ năm', 'Thứ sáu', 'Thứ bảy'];
        ?>
        <?php foreach ($events as $event): ?>
            <?php
            $eventDay = date('Y-m-d', strtotime($event['start_time']));
            if ($eventDay !== $scheduleDay):
                if ($scheduleDay !== ''):
                    ?>
                    </section>
                    <?php
                endif;
                $scheduleDay = $eventDay;
            ?>
                <section class="schedule-day<?= $eventDay === date('Y-m-d') ? ' is-today' : '' ?>">
                    <h2><?= htmlspecialchars($weekdayLabels[(int) date('w', strtotime($eventDay))] . ', ' . date('d/m/Y', strtotime($eventDay)), ENT_QUOTES, 'UTF-8') ?><?= $eventDay === date('Y-m-d') ? ' · Hôm nay' : '' ?></h2>
            <?php endif; ?>
            <article class="card schedule-entry">
                <div class="schedule-entry-time">
                    <?= htmlspecialchars(date('H:i', strtotime($event['start_time'])), ENT_QUOTES, 'UTF-8') ?>
                    – <?= htmlspecialchars(date('H:i', strtotime($event['end_time'])), ENT_QUOTES, 'UTF-8') ?>
                </div>
                <div class="schedule-entry-details">
                    <strong><?= htmlspecialchars($event['code'] ?? 'Lịch cá nhân', ENT_QUOTES, 'UTF-8') ?></strong>
                    <?php if (($event['source'] ?? 'web') === 'phone'): ?><span class="badge badge-success">Hotline</span><?php endif; ?>
                    <?php if (!empty($event['customer_name'])): ?><span><?= htmlspecialchars($event['customer_name'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                    <span><?= htmlspecialchars($event['title'] ?? ($event['note'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                    <?php if ($event['status']): ?><span class="badge badge-status badge-<?= htmlspecialchars($event['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$event['status']] ?? $event['status'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                    <?php if ($event['request_id']): ?><a class="button button-secondary" href="<?= htmlspecialchars(url('/technicianWork/detail/' . (int) $event['request_id']), ENT_QUOTES, 'UTF-8') ?>">Chi tiết</a><?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
        </section>
    <?php else: ?>
        <div class="empty-state"><span class="empty-state-icon"><?= icon('calendar') ?></span><span>Không có lịch trong khoảng thời gian này.</span></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../partials/pagination.php'; ?>
