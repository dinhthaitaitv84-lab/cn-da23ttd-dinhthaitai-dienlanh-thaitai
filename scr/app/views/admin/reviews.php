<div class="page-header">
    <p>Theo dõi phản hồi và điểm đánh giá sau khi hoàn tất dịch vụ.</p>
</div>
<section class="card admin-list-card">
    <form class="toolbar" method="get" action="<?= htmlspecialchars(url('/admin/reviews'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-group">
            <label class="sr-only" for="rating">Số sao</label>
            <select id="rating" name="rating">
                <option value="0">Tất cả mức sao</option>
                <?php for ($stars = 5; $stars >= 1; $stars--): ?>
                    <option value="<?= $stars ?>" <?= $rating === $stars ? 'selected' : '' ?>><?= $stars ?> sao</option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="sr-only" for="technician_id">Kỹ thuật viên</label>
            <select id="technician_id" name="technician_id">
                <option value="0">Mọi kỹ thuật viên</option>
                <?php foreach ($technicians as $technician): ?>
                    <option value="<?= (int) $technician['id'] ?>" <?= $technicianId === (int) $technician['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($technician['full_name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="toolbar-actions">
            <button type="submit" class="button">Lọc</button>
            <a class="button button-outline" href="<?= htmlspecialchars(url('/admin/reviews'), ENT_QUOTES, 'UTF-8') ?>">Xóa lọc</a>
        </div>
    </form>
    <div class="toolbar-summary"><?= (int) ($total ?? count($reviews)) ?> đánh giá</div>
    <div class="table-wrap">
        <?php if (!empty($reviews)): ?>
            <table>
                <thead><tr><th>Ngày</th><th>Yêu cầu / khách hàng</th><th>Kỹ thuật viên</th><th>Đánh giá</th><th>Nội dung</th></tr></thead>
                <tbody>
                <?php foreach ($reviews as $review): ?>
                    <tr>
                        <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($review['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <a class="table-primary-link" href="<?= htmlspecialchars(url('/admin/requestDetail/' . (int) $review['request_id']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($review['code'], ENT_QUOTES, 'UTF-8') ?></a>
                            <span class="table-subtext">Khách hàng: <?= htmlspecialchars($review['customer_name'], ENT_QUOTES, 'UTF-8') ?></span>
                        </td>
                        <td><?= htmlspecialchars($review['technician_name'] ?? 'Chưa phân công', ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <span class="review-stars" role="img" aria-label="<?= (int) $review['rating'] ?> trên 5 sao">
                                <?php for ($star = 1; $star <= 5; $star++): ?>
                                    <span class="review-star<?= $star <= (int) $review['rating'] ? ' is-filled' : '' ?>" aria-hidden="true"><?= icon('star') ?></span>
                                <?php endfor; ?>
                            </span>
                        </td>
                        <td><div class="review-comment"><?= nl2br(htmlspecialchars($review['comment'] ?? '', ENT_QUOTES, 'UTF-8')) ?></div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-state-icon"><?= icon('star') ?></span>
                <span>Chưa có đánh giá phù hợp.</span>
            </div>
        <?php endif; ?>
    </div>
    <?php require __DIR__ . '/../partials/pagination.php'; ?>
</section>
