<div class="page-header technician-dashboard-page-header">
    <div class="technician-dashboard-intro">
        <span class="technician-dashboard-intro-icon"><?= icon('tool') ?></span>
        <div>
            <span class="technician-dashboard-eyebrow">TRUNG TÂM CÔNG VIỆC</span>
            <p>Theo dõi công việc, lịch hẹn và linh kiện được phân công tại một nơi.</p>
        </div>
    </div>
    <div class="page-header-actions">
        <a class="button technician-dashboard-primary-action" href="<?= htmlspecialchars(url('/technicianWork/schedule'), ENT_QUOTES, 'UTF-8') ?>">Lịch sắp tới</a>
        <a class="button button-secondary" href="<?= htmlspecialchars(url('/technicianWork/parts'), ENT_QUOTES, 'UTF-8') ?>">Kho linh kiện</a>
    </div>
</div>
<section class="dashboard-grid technician-dashboard-grid" aria-label="Thống kê công việc">
    <article class="stat-card dashboard-stat-new">
        <div class="dashboard-stat-copy"><span>Việc hôm nay</span><strong><?= (int) $stats['today_jobs'] ?></strong></div>
        <span class="dashboard-stat-icon"><?= icon('calendar') ?></span>
    </article>
    <article class="stat-card dashboard-stat-total">
        <div class="dashboard-stat-copy"><span>Đang làm</span><strong><?= (int) $stats['in_progress'] ?></strong></div>
        <span class="dashboard-stat-icon"><?= icon('tool') ?></span>
    </article>
    <article class="stat-card dashboard-stat-pending">
        <div class="dashboard-stat-copy"><span>Chờ linh kiện</span><strong><?= (int) $stats['waiting_parts'] ?></strong></div>
        <span class="dashboard-stat-icon"><?= icon('clock') ?></span>
    </article>
    <article class="stat-card dashboard-stat-completed">
        <div class="dashboard-stat-copy"><span>Hoàn thành tuần này</span><strong><?= (int) $stats['completed_week'] ?></strong></div>
        <span class="dashboard-stat-icon"><?= icon('check') ?></span>
    </article>
</section>
<section class="grid-2 technician-dashboard-content">
    <section class="card technician-dashboard-jobs">
        <div class="card-header">
            <div class="technician-dashboard-panel-title">
                <span class="technician-dashboard-panel-icon"><?= icon('request') ?></span>
                <div>
                    <h2>Việc cần làm</h2>
                    <p>Các yêu cầu đang chờ bạn xử lý</p>
                </div>
            </div>
            <a href="<?= htmlspecialchars(url('/technicianWork/jobs'), ENT_QUOTES, 'UTF-8') ?>">Xem tất cả</a>
        </div>
        <?php if (!empty($jobs)): ?>
            <div class="technician-task-list">
            <?php foreach ($jobs as $job): ?>
                <article class="technician-task-item">
                    <div class="technician-task-main">
                        <div class="technician-task-heading">
                            <a class="table-primary-link" href="<?= htmlspecialchars(url('/technicianWork/detail/' . (int) $job['id']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($job['code'], ENT_QUOTES, 'UTF-8') ?></a>
                            <?php if (($job['source'] ?? 'web') === 'phone'): ?><span class="badge badge-success">Hotline</span><?php endif; ?>
                            <time datetime="<?= htmlspecialchars(date('c', strtotime($job['preferred_time'])), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(date('d/m/Y · H:i', strtotime($job['preferred_time'])), ENT_QUOTES, 'UTF-8') ?></time>
                        </div>
                        <strong><?= htmlspecialchars($job['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <span><?= htmlspecialchars($job['service_name'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php if (($job['source'] ?? 'web') === 'phone' && !empty($job['customer_name'])): ?><small><?= htmlspecialchars($job['customer_name'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                        <div class="technician-task-meta">
                            <span class="badge badge-status badge-<?= htmlspecialchars($job['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$job['status']] ?? $job['status'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="badge badge-priority badge-priority-<?= htmlspecialchars($job['priority'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(['low' => 'Thấp', 'normal' => 'Bình thường', 'high' => 'Cao', 'urgent' => 'Khẩn cấp'][$job['priority']] ?? $job['priority'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>
                    <a class="button button-secondary technician-task-action" href="<?= htmlspecialchars(url('/technicianWork/detail/' . (int) $job['id']), ENT_QUOTES, 'UTF-8') ?>">
                        Chi tiết <?= icon('chevron-right') ?>
                    </a>
                </article>
            <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state"><span class="empty-state-icon"><?= icon('check') ?></span><span>Chưa có công việc được giao.</span></div>
        <?php endif; ?>
    </section>
    <section class="card technician-upcoming-card">
        <div class="card-header">
            <div class="technician-dashboard-panel-title">
                <span class="technician-dashboard-panel-icon"><?= icon('calendar') ?></span>
                <div>
                    <h2>Lịch sắp tới</h2>
                    <p>Các cuộc hẹn gần nhất</p>
                </div>
            </div>
            <a href="<?= htmlspecialchars(url('/technicianWork/schedule'), ENT_QUOTES, 'UTF-8') ?>">Xem lịch</a>
        </div>
        <?php if (!empty($upcomingEvents)): ?>
            <div class="technician-upcoming-list">
                <?php foreach ($upcomingEvents as $event): ?>
                    <article class="technician-upcoming-item">
                        <time class="technician-upcoming-time" datetime="<?= htmlspecialchars(date('c', strtotime($event['start_time'])), ENT_QUOTES, 'UTF-8') ?>">
                            <span class="technician-upcoming-date"><?= htmlspecialchars(date('d/m', strtotime($event['start_time'])), ENT_QUOTES, 'UTF-8') ?></span>
                            <strong><?= htmlspecialchars(date('H:i', strtotime($event['start_time'])), ENT_QUOTES, 'UTF-8') ?></strong>
                        </time>
                        <div class="technician-upcoming-copy">
                            <strong><?= htmlspecialchars($event['code'] ?? 'Lịch cá nhân', ENT_QUOTES, 'UTF-8') ?></strong>
                            <?php if (($event['source'] ?? 'web') === 'phone'): ?><span class="badge badge-success">Hotline</span><?php endif; ?>
                            <span><?= htmlspecialchars($event['title'] ?? ($event['note'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if (!empty($event['customer_name'])): ?><small><?= htmlspecialchars($event['customer_name'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                            <?php if (!empty($event['request_id'])): ?>
                                <a href="<?= htmlspecialchars(url('/technicianWork/detail/' . (int) $event['request_id']), ENT_QUOTES, 'UTF-8') ?>">Mở công việc</a>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($event['status'])): ?>
                            <span class="badge badge-status badge-<?= htmlspecialchars($event['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$event['status']] ?? $event['status'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="technician-upcoming-empty">
                <div class="empty-state"><span class="empty-state-icon"><?= icon('calendar') ?></span><span>Chưa có lịch sắp tới.</span></div>
                <a class="button button-secondary" href="<?= htmlspecialchars(url('/technicianWork/schedule'), ENT_QUOTES, 'UTF-8') ?>">Mở lịch làm việc</a>
            </div>
        <?php endif; ?>
    </section>
</section>
