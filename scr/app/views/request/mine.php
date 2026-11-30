<section class="requests-page">
    <div class="page-heading">
        <h1>Yêu cầu của tôi</h1>
        <p>Theo dõi trạng thái và cập nhật mới nhất của các yêu cầu dịch vụ.</p>
    </div>
    <section class="card request-list-card">
        <div class="request-list-heading">
            <h2>Danh sách yêu cầu</h2>
            <a class="button" href="<?= htmlspecialchars(url('/request/create'), ENT_QUOTES, 'UTF-8') ?>">Gửi yêu cầu</a>
        </div>
        <form class="filter-form" method="get" action="<?= htmlspecialchars(url('/request/mine'), ENT_QUOTES, 'UTF-8') ?>">
            <div class="form-group">
                <label for="status">Trạng thái</label>
                <select id="status" name="status">
                    <option value="">Tất cả trạng thái</option>
                    <?php foreach ($statuses as $value => $label): ?>
                        <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" <?= $selectedStatus === $value ? 'selected' : '' ?>>
                            <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="search">Tìm theo mã</label>
                <input id="search" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" maxlength="40">
            </div>
            <button type="submit">Lọc</button>
        </form>
        <?php if (!empty($requests)): ?>
            <ol class="request-history-list" aria-label="Danh sách yêu cầu theo thời gian">
                <?php foreach ($requests as $request): ?>
                    <li class="request-history-item">
                        <article class="request-history-card">
                            <div class="request-history-status">
                                <span class="request-history-marker" aria-hidden="true"></span>
                                <span class="badge badge-status badge-<?= htmlspecialchars($request['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statuses[$request['status']] ?? $request['status'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="request-history-copy">
                                <h3><?= htmlspecialchars($request['code'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p><?= htmlspecialchars($request['service_name'], ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="request-history-meta">
                                <time datetime="<?= htmlspecialchars(date('c', strtotime($request['created_at'])), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($request['created_at'])), ENT_QUOTES, 'UTF-8') ?></time>
                                <a class="request-detail-link" href="<?= htmlspecialchars(url('/request/detail/' . (int) $request['id']), ENT_QUOTES, 'UTF-8') ?>">Xem chi tiết</a>
                            </div>
                        </article>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php else: ?>
            <p class="empty-state request-empty-state">Không tìm thấy yêu cầu nào.</p>
        <?php endif; ?>
        <?php require __DIR__ . '/../partials/pagination.php'; ?>
    </section>
</section>
