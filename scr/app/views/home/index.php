<?php
$categoryServiceNames = [];
foreach ($categoryServices as $categoryService) {
    $categoryId = (int) $categoryService['category_id'];
    if (!isset($categoryServiceNames[$categoryId])) {
        $categoryServiceNames[$categoryId] = [];
    }
    if (count($categoryServiceNames[$categoryId]) < 2) {
        $categoryServiceNames[$categoryId][] = $categoryService['name'];
    }
}
$role = $_SESSION['user']['role'] ?? null;
$isLoggedIn = !empty($_SESSION['user']['id']);
$isCustomer = ($role === 'customer');
$isAdmin = ($role === 'admin');
$isTechnician = ($role === 'technician');
$isStaff = $isAdmin || $isTechnician;
$requestUrl = $isStaff
    ? $baseUrl . ($isAdmin ? '/admin/dashboard' : '/technicianWork/dashboard')
    : ($isLoggedIn && ($isCustomer ?? false)
        ? $baseUrl . '/request/create'
        : $baseUrl . '/auth/login');
$requestLabel = $isStaff ? 'Vào trang làm việc' : 'Gửi yêu cầu sửa chữa';
$requestButtonClass = $isStaff ? 'btn-primary' : 'btn-accent';
$serviceUrl = $baseUrl . '/service';
$processUrl = '#home-process';
$averageRating = $statistics['average_rating'] ?? null;
$shortCustomerName = static function ($name) {
    $parts = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
    if (!$parts) {
        return 'Khách hàng';
    }
    if (count($parts) === 1) {
        return $parts[0];
    }
    return $parts[0] . ' ' . mb_substr($parts[1], 0, 1, 'UTF-8') . '.';
};
$normalizeCategoryName = static function ($name) {
    $name = (string) $name;
    $name = function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
    return strtr($name, [
        'á' => 'a', 'à' => 'a', 'ả' => 'a', 'ã' => 'a', 'ạ' => 'a',
        'ă' => 'a', 'ắ' => 'a', 'ằ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a', 'ặ' => 'a',
        'â' => 'a', 'ấ' => 'a', 'ầ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a', 'ậ' => 'a',
        'é' => 'e', 'è' => 'e', 'ẻ' => 'e', 'ẽ' => 'e', 'ẹ' => 'e',
        'ê' => 'e', 'ế' => 'e', 'ề' => 'e', 'ể' => 'e', 'ễ' => 'e', 'ệ' => 'e',
        'í' => 'i', 'ì' => 'i', 'ỉ' => 'i', 'ĩ' => 'i', 'ị' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ỏ' => 'o', 'õ' => 'o', 'ọ' => 'o',
        'ô' => 'o', 'ố' => 'o', 'ồ' => 'o', 'ổ' => 'o', 'ỗ' => 'o', 'ộ' => 'o',
        'ơ' => 'o', 'ớ' => 'o', 'ờ' => 'o', 'ở' => 'o', 'ỡ' => 'o', 'ợ' => 'o',
        'ú' => 'u', 'ù' => 'u', 'ủ' => 'u', 'ũ' => 'u', 'ụ' => 'u',
        'ư' => 'u', 'ứ' => 'u', 'ừ' => 'u', 'ử' => 'u', 'ữ' => 'u', 'ự' => 'u',
        'ý' => 'y', 'ỳ' => 'y', 'ỷ' => 'y', 'ỹ' => 'y', 'ỵ' => 'y', 'đ' => 'd',
    ]);
};
$categoryIconFor = static function ($name) use ($normalizeCategoryName) {
    $normalizedName = $normalizeCategoryName($name);
    $keywordsByIcon = [
        'lightbulb' => ['dien dan dung', 'dien dung', 'o cam', 'dien'],
        'washing-machine' => ['may giat'],
        'air-conditioner' => ['may lanh', 'dieu hoa'],
        'water-heater' => ['may nuoc nong', 'binh nuoc nong'],
        'refrigerator' => ['tu lanh'],
        'appliance' => ['thiet bi gia dung', 'gia dung', 'thiet bi khac'],
    ];
    foreach ($keywordsByIcon as $iconName => $keywords) {
        foreach ($keywords as $keyword) {
            if (strpos($normalizedName, $keyword) !== false) {
                return $iconName;
            }
        }
    }
    return 'grid';
};
?>
<section class="home-carousel" data-home-carousel tabindex="0" aria-label="Giới thiệu dịch vụ" aria-roledescription="carousel" aria-live="off">
    <div class="home-carousel-ambience" aria-hidden="true">
        <span class="home-carousel-orb home-carousel-orb-one"></span>
        <span class="home-carousel-orb home-carousel-orb-two"></span>
        <span class="home-carousel-orb home-carousel-orb-three"></span>
    </div>
    <div class="home-carousel-viewport">
        <article class="home-carousel-slide is-active" role="group" aria-roledescription="slide" aria-label="1 / 4" aria-hidden="false">
            <div class="home-carousel-inner container">
                <div class="home-carousel-copy">
                    <p class="home-carousel-eyebrow">DỊCH VỤ SỬA CHỮA TẠI NHÀ</p>
                    <h1>Sửa chữa điện, điện lạnh tại nhà - nhanh chóng, minh bạch</h1>
                    <p>Gửi yêu cầu thuận tiện, theo dõi tiến độ rõ ràng và nắm chi phí trước khi sửa chữa.</p>
                    <div class="home-carousel-actions">
                        <a class="<?= htmlspecialchars($requestButtonClass, ENT_QUOTES, 'UTF-8') ?> btn-lg home-carousel-primary" href="<?= htmlspecialchars($requestUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($requestLabel, ENT_QUOTES, 'UTF-8') ?></a>
                        <a class="btn-outline btn-lg home-carousel-secondary" href="<?= htmlspecialchars($serviceUrl, ENT_QUOTES, 'UTF-8') ?>">Xem dịch vụ</a>
                    </div>
                </div>
                <div class="home-carousel-art" aria-hidden="true">
                    <svg viewBox="0 0 520 420" focusable="false">
                        <circle cx="266" cy="210" r="172" fill="var(--white-overlay-12)"/>
                        <circle cx="266" cy="210" r="132" fill="var(--white-overlay-12)"/>
                        <rect x="92" y="126" width="338" height="118" rx="24" fill="var(--surface)"/>
                        <rect x="116" y="151" width="290" height="17" rx="8.5" fill="var(--primary-soft)"/>
                        <path d="M142 195h232" stroke="var(--primary)" stroke-width="8" stroke-linecap="round"/>
                        <path d="M172 222h172" stroke="var(--border)" stroke-width="7" stroke-linecap="round"/>
                        <circle cx="385" cy="195" r="8" fill="var(--accent)"/>
                        <g fill="none" stroke="var(--surface)" stroke-linecap="round" stroke-width="5">
                            <path d="M165 280c18 11 18 25 0 36"/>
                            <path d="M252 280c18 11 18 25 0 36"/>
                            <path d="M339 280c18 11 18 25 0 36"/>
                        </g>
                        <g transform="translate(390 78)" fill="none" stroke="var(--accent)" stroke-linecap="round" stroke-width="5">
                            <path d="M0-22v44M-19-11l38 22M-19 11l38-22"/>
                            <path d="m-7-19 7 4 7-4M-7 19l7-4 7 4M-20-4l7 4-7 4M20-4l-7 4 7 4"/>
                        </g>
                    </svg>
                </div>
            </div>
        </article>
        <article class="home-carousel-slide" role="group" aria-roledescription="slide" aria-label="2 / 4" aria-hidden="true" hidden inert>
            <div class="home-carousel-inner container">
                <div class="home-carousel-copy">
                    <p class="home-carousel-eyebrow">CẬP NHẬT TỪNG BƯỚC</p>
                    <h2>Theo dõi tiến độ trực tuyến từng bước</h2>
                    <p>Nắm tình trạng yêu cầu từ lúc tiếp nhận đến khi hoàn tất, ngay trên tài khoản của bạn.</p>
                    <div class="home-carousel-actions">
                        <a class="<?= htmlspecialchars($requestButtonClass, ENT_QUOTES, 'UTF-8') ?> btn-lg home-carousel-primary" href="<?= htmlspecialchars($requestUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($requestLabel, ENT_QUOTES, 'UTF-8') ?></a>
                        <a class="btn-outline btn-lg home-carousel-secondary" href="<?= htmlspecialchars($processUrl, ENT_QUOTES, 'UTF-8') ?>">Xem quy trình</a>
                    </div>
                </div>
                <div class="home-carousel-art" aria-hidden="true">
                    <svg viewBox="0 0 520 420" focusable="false">
                        <rect x="90" y="58" width="340" height="300" rx="28" fill="var(--surface)"/>
                        <rect x="122" y="91" width="174" height="16" rx="8" fill="var(--primary-soft)"/>
                        <circle cx="365" cy="100" r="18" fill="var(--accent-soft)"/>
                        <path d="M138 153h230M138 220h230M138 287h230" stroke="var(--border)" stroke-width="4" stroke-linecap="round"/>
                        <path d="M138 153h142M138 220h185M138 287h104" stroke="var(--primary)" stroke-width="7" stroke-linecap="round"/>
                        <g fill="var(--surface)" stroke="var(--primary)" stroke-width="5">
                            <circle cx="138" cy="153" r="17"/>
                            <circle cx="138" cy="220" r="17"/>
                            <circle cx="138" cy="287" r="17"/>
                        </g>
                        <g fill="none" stroke="var(--accent-dark)" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m131 153 5 5 10-11"/>
                            <path d="m131 220 5 5 10-11"/>
                            <path d="m131 287 5 5 10-11"/>
                        </g>
                    </svg>
                </div>
            </div>
        </article>
        <article class="home-carousel-slide" role="group" aria-roledescription="slide" aria-label="3 / 4" aria-hidden="true" hidden inert>
            <div class="home-carousel-inner container">
                <div class="home-carousel-copy">
                    <p class="home-carousel-eyebrow">RÕ RÀNG CHI PHÍ</p>
                    <h2>Báo giá rõ ràng trước khi sửa, bảo hành theo biên bản</h2>
                    <p>Thông tin chi phí được trao đổi để bạn xác nhận; nội dung bảo hành được ghi nhận sau sửa chữa.</p>
                    <div class="home-carousel-actions">
                        <a class="<?= htmlspecialchars($requestButtonClass, ENT_QUOTES, 'UTF-8') ?> btn-lg home-carousel-primary" href="<?= htmlspecialchars($requestUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($requestLabel, ENT_QUOTES, 'UTF-8') ?></a>
                        <a class="btn-outline btn-lg home-carousel-secondary" href="<?= htmlspecialchars($serviceUrl, ENT_QUOTES, 'UTF-8') ?>">Xem dịch vụ</a>
                    </div>
                </div>
                <div class="home-carousel-art" aria-hidden="true">
                    <svg viewBox="0 0 520 420" focusable="false">
                        <rect x="114" y="48" width="292" height="326" rx="24" fill="var(--surface)"/>
                        <path d="M153 98h177" stroke="var(--primary-soft)" stroke-width="13" stroke-linecap="round"/>
                        <path d="M153 132h132" stroke="var(--border)" stroke-width="8" stroke-linecap="round"/>
                        <path d="M153 170h214M153 193h184" stroke="var(--border)" stroke-width="6" stroke-linecap="round"/>
                        <rect x="150" y="225" width="220" height="70" rx="14" fill="var(--primary-soft)"/>
                        <path d="M170 247h64M170 270h94" stroke="var(--primary)" stroke-width="6" stroke-linecap="round"/>
                        <path d="M312 258h38" stroke="var(--accent-dark)" stroke-width="8" stroke-linecap="round"/>
                        <circle cx="347" cy="316" r="33" fill="var(--accent)"/>
                        <path d="m332 316 10 10 20-22" fill="none" stroke="var(--on-accent)" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
            </div>
        </article>
        <article class="home-carousel-slide" role="group" aria-roledescription="slide" aria-label="4 / 4" aria-hidden="true" hidden inert>
            <div class="home-carousel-inner container">
                <div class="home-carousel-copy">
                    <p class="home-carousel-eyebrow">ĐÚNG CHUYÊN MÔN, ĐÚNG THIẾT BỊ</p>
                    <h2>Đội ngũ kỹ thuật viên được phân công phù hợp thiết bị</h2>
                    <p>Thông tin thiết bị và nhu cầu sửa chữa giúp việc phân công sát với chuyên môn hơn.</p>
                    <div class="home-carousel-actions">
                        <a class="<?= htmlspecialchars($requestButtonClass, ENT_QUOTES, 'UTF-8') ?> btn-lg home-carousel-primary" href="<?= htmlspecialchars($requestUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($requestLabel, ENT_QUOTES, 'UTF-8') ?></a>
                        <a class="btn-outline btn-lg home-carousel-secondary" href="<?= htmlspecialchars($processUrl, ENT_QUOTES, 'UTF-8') ?>">Xem quy trình</a>
                    </div>
                </div>
                <div class="home-carousel-art" aria-hidden="true">
                    <svg viewBox="0 0 520 420" focusable="false">
                        <circle cx="262" cy="208" r="166" fill="var(--white-overlay-12)"/>
                        <path d="M124 338c12-62 55-94 138-94s126 32 138 94" fill="var(--surface)"/>
                        <path d="M190 254c12 29 35 44 72 44s60-15 72-44" fill="var(--primary-soft)"/>
                        <circle cx="262" cy="151" r="65" fill="var(--surface)"/>
                        <path d="M198 145c2-48 30-73 68-73 37 0 62 25 63 72-19-17-41-25-66-25-25 0-47 9-65 26Z" fill="var(--accent)"/>
                        <path d="M240 163h1M284 163h1" stroke="var(--primary-dark)" stroke-width="9" stroke-linecap="round"/>
                        <path d="M245 187c10 9 23 9 34 0" fill="none" stroke="var(--primary)" stroke-width="5" stroke-linecap="round"/>
                        <rect x="95" y="176" width="56" height="84" rx="12" fill="var(--surface)"/>
                        <path d="M108 196h30M108 214h30M108 232h21" stroke="var(--primary)" stroke-width="5" stroke-linecap="round"/>
                        <circle cx="403" cy="116" r="27" fill="var(--accent-soft)"/>
                        <path d="m391 116 8 8 16-18" fill="none" stroke="var(--accent-dark)" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
            </div>
        </article>
    </div>
    <div class="home-carousel-controls" aria-label="Điều khiển banner">
        <button class="home-carousel-arrow home-carousel-prev" type="button" aria-label="Slide trước" data-carousel-prev>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        </button>
        <div class="home-carousel-dots" role="group" aria-label="Chọn slide">
            <button type="button" class="home-carousel-dot is-active is-counting" aria-label="Hiện slide 1" aria-current="true" data-carousel-index="0"></button>
            <button type="button" class="home-carousel-dot" aria-label="Hiện slide 2" data-carousel-index="1"></button>
            <button type="button" class="home-carousel-dot" aria-label="Hiện slide 3" data-carousel-index="2"></button>
            <button type="button" class="home-carousel-dot" aria-label="Hiện slide 4" data-carousel-index="3"></button>
        </div>
        <button class="home-carousel-arrow home-carousel-next" type="button" aria-label="Slide tiếp theo" data-carousel-next>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
        </button>
    </div>
</section>

<section class="home-contact-strip" aria-label="Thông tin tiếp nhận">
    <article class="home-contact-item">
        <span class="home-contact-icon"><?= icon('clock') ?></span>
        <div><span>Giờ làm việc</span><strong><?= htmlspecialchars(CONTACT_HOURS, ENT_QUOTES, 'UTF-8') ?></strong></div>
    </article>
    <article class="home-contact-item">
        <span class="home-contact-icon"><?= icon('grid') ?></span>
        <div><span>Khu vực phục vụ</span><strong><?= htmlspecialchars(SERVICE_AREA_TEXT, ENT_QUOTES, 'UTF-8') ?></strong></div>
    </article>
    <article class="home-contact-item">
        <span class="home-contact-icon"><?= icon('message') ?></span>
        <div><span>Hotline</span><strong><a href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', CONTACT_HOTLINE), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(CONTACT_HOTLINE, ENT_QUOTES, 'UTF-8') ?></a></strong></div>
    </article>
    <article class="home-contact-item">
        <span class="home-contact-icon"><?= icon('check') ?></span>
        <div><span>Thời gian phản hồi</span><strong>Trong giờ làm việc</strong></div>
    </article>
</section>

<section class="home-statistics" aria-label="Thống kê dịch vụ">
    <article class="home-stat-card"><span class="home-stat-icon"><?= icon('grid') ?></span><span>Nhóm dịch vụ</span><strong data-count="<?= (int) ($statistics['category_count'] ?? 0) ?>" data-count-decimals="0"><?= (int) ($statistics['category_count'] ?? 0) ?></strong></article>
    <article class="home-stat-card"><span class="home-stat-icon"><?= icon('tool') ?></span><span>Dịch vụ đang hiển thị</span><strong data-count="<?= (int) ($statistics['service_count'] ?? 0) ?>" data-count-decimals="0"><?= (int) ($statistics['service_count'] ?? 0) ?></strong></article>
    <article class="home-stat-card"><span class="home-stat-icon"><?= icon('check') ?></span><span>Yêu cầu hoàn thành</span><strong data-count="<?= (int) ($statistics['completed_count'] ?? 0) ?>" data-count-decimals="0"><?= (int) ($statistics['completed_count'] ?? 0) ?></strong></article>
    <article class="home-stat-card">
        <span class="home-stat-icon"><?= icon('star') ?></span>
        <span>Điểm đánh giá trung bình</span>
        <?php if ($averageRating === null): ?>
            <strong>Mới</strong>
            <small>Hãy là người đầu tiên đánh giá</small>
        <?php else: ?>
            <strong data-count="<?= htmlspecialchars((string) (float) $averageRating, ENT_QUOTES, 'UTF-8') ?>" data-count-decimals="1" data-count-suffix="/5"><?= number_format((float) $averageRating, 1, ',', '.') ?>/5</strong>
        <?php endif; ?>
    </article>
</section>

<section class="section home-section home-category-section">
    <div class="section-head reveal">
        <div>
            <h2>Nhóm dịch vụ</h2>
            <p>Khám phá các nhóm thiết bị và dịch vụ sẵn có.</p>
        </div>
        <a class="section-header-link" href="<?= htmlspecialchars($serviceUrl, ENT_QUOTES, 'UTF-8') ?>">Xem tất cả dịch vụ</a>
    </div>
    <div class="home-card-grid home-category-grid">
        <?php foreach ($categories as $category): ?>
            <?php
            $categoryDescription = trim((string) ($category['description'] ?? ''));
            if ($categoryDescription === '') {
                $categoryDescription = 'Khám phá các dịch vụ sửa chữa thuộc nhóm này.';
            }
            ?>
            <article class="card home-category-card reveal">
                <span class="home-category-icon"><?= icon($categoryIconFor($category['name'])) ?></span>
                <h3><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p><?= htmlspecialchars($categoryDescription, ENT_QUOTES, 'UTF-8') ?></p>
                <?php if (!empty($categoryServiceNames[(int) $category['id']])): ?>
                    <ul class="home-category-services">
                        <?php foreach ($categoryServiceNames[(int) $category['id']] as $categoryServiceName): ?>
                            <li><?= htmlspecialchars($categoryServiceName, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <div class="home-category-meta">
                    <span><?= (int) $category['service_count'] ?> dịch vụ</span>
                    <a href="<?= htmlspecialchars(url('/service?category_id=' . (int) $category['id']), ENT_QUOTES, 'UTF-8') ?>">Xem dịch vụ <span><?= icon('chevron-right') ?></span></a>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (empty($categories)): ?>
            <p class="empty-state">Chưa có nhóm dịch vụ đang hiển thị.</p>
        <?php endif; ?>
    </div>
    <aside class="home-consult-band reveal">
        <div>
            <span class="eyebrow">Cần hỗ trợ chọn dịch vụ?</span>
            <h3>Chúng tôi sẵn sàng tư vấn</h3>
            <p>Liên hệ trong giờ hỗ trợ để được hướng dẫn lựa chọn dịch vụ phù hợp.</p>
        </div>
        <div class="home-consult-actions">
            <a class="home-consult-hotline" href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', CONTACT_HOTLINE), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(CONTACT_HOTLINE, ENT_QUOTES, 'UTF-8') ?></a>
            <a class="btn-primary home-consult-call" href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', CONTACT_HOTLINE), ENT_QUOTES, 'UTF-8') ?>">Gọi ngay</a>
            <small><?= htmlspecialchars(CONTACT_HOURS, ENT_QUOTES, 'UTF-8') ?></small>
        </div>
    </aside>
</section>

<section class="section home-section home-popular-section">
    <div class="section-head reveal">
        <div>
            <h2>Dịch vụ thường được yêu cầu</h2>
            <p>Một số dịch vụ được khách hàng quan tâm gần đây.</p>
        </div>
    </div>
    <div class="home-card-grid home-popular-grid">
        <?php foreach ($popularServices as $service): ?>
            <article class="card home-service-card reveal">
                <p class="home-service-category"><?= htmlspecialchars($service['category_name'], ENT_QUOTES, 'UTF-8') ?></p>
                <h3><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                <?php if (trim((string) ($service['description'] ?? '')) !== ''): ?>
                    <p class="home-service-description"><?= htmlspecialchars($service['description'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <div class="home-service-meta">
                    <p class="home-service-price">Từ <strong><?= number_format((float) $service['base_price'], 0, ',', '.') ?>&nbsp;đ</strong></p>
                    <?php if (isset($service['est_minutes']) && (int) $service['est_minutes'] > 0): ?>
                        <p class="home-service-estimate"><?= (int) $service['est_minutes'] ?> phút dự kiến</p>
                    <?php endif; ?>
                </div>
                <a class="btn-outline home-service-action" href="<?= $isLoggedIn && ($isCustomer ?? false)
                    ? url('/request/create?service_id=' . (int) $service['id'])
                    : url('/auth/login') ?>"><?= $isLoggedIn && ($isCustomer ?? false) ? 'Đặt dịch vụ' : 'Đăng nhập để đặt dịch vụ' ?></a>
            </article>
        <?php endforeach; ?>
        <?php if (empty($popularServices)): ?>
            <p class="empty-state">Chưa có dịch vụ đang hiển thị.</p>
        <?php endif; ?>
    </div>
    <div class="home-service-footer reveal">
        <a class="btn-outline" href="<?= htmlspecialchars($serviceUrl, ENT_QUOTES, 'UTF-8') ?>">Xem tất cả dịch vụ</a>
    </div>
</section>

<section class="section home-section home-process-section" id="home-process">
    <div class="section-head reveal">
        <div>
            <h2>Quy trình tiếp nhận</h2>
            <p>Các bước rõ ràng từ lúc gửi yêu cầu đến khi hoàn tất.</p>
        </div>
    </div>
    <div class="process-grid home-process-timeline reveal">
        <article class="process-step reveal reveal-delay-1"><span class="home-process-number">1</span><h3>Gửi yêu cầu</h3><p>Gửi thông tin thiết bị, mô tả tình trạng và thời gian mong muốn.</p></article>
        <article class="process-step reveal reveal-delay-2"><span class="home-process-number">2</span><h3>Tiếp nhận &amp; phân công</h3><p>Yêu cầu được tiếp nhận và phân công kỹ thuật viên phù hợp.</p></article>
        <article class="process-step reveal reveal-delay-3"><span class="home-process-number">3</span><h3>Sửa chữa</h3><p>Kỹ thuật viên kiểm tra tình trạng và cập nhật phương án xử lý.</p></article>
        <article class="process-step reveal reveal-delay-1"><span class="home-process-number">4</span><h3>Báo giá &amp; xác nhận</h3><p>Khách hàng xem thông tin báo giá và xác nhận trước khi thực hiện.</p></article>
        <article class="process-step reveal reveal-delay-2"><span class="home-process-number">5</span><h3>Bảo hành</h3><p>Thông tin bảo hành được ghi nhận trong biên bản sửa chữa.</p></article>
    </div>
</section>

<section class="section home-section home-commitment-section">
    <div class="section-head reveal">
        <div>
            <h2>Cam kết dịch vụ</h2>
            <p>Thông tin chi phí, bảo hành và tiến độ được trao đổi minh bạch.</p>
        </div>
    </div>
    <div class="home-commitment-grid">
        <article class="card home-commitment-card reveal reveal-delay-1">
            <span class="home-commitment-icon"><?= icon('request') ?></span>
            <h3>Báo giá trước khi sửa</h3>
            <p>Khách hàng xem và xác nhận thông tin chi phí trước khi tiến hành sửa chữa.</p>
        </article>
        <article class="card home-commitment-card reveal reveal-delay-2">
            <span class="home-commitment-icon"><?= icon('check') ?></span>
            <h3>Bảo hành theo biên bản</h3>
            <p>Thông tin thời hạn bảo hành được ghi nhận trong biên bản sửa chữa.</p>
        </article>
        <article class="card home-commitment-card reveal reveal-delay-3">
            <span class="home-commitment-icon"><?= icon('chart') ?></span>
            <h3>Theo dõi tiến độ trực tuyến</h3>
            <p>Khách hàng có thể xem trạng thái yêu cầu trong tài khoản của mình.</p>
        </article>
        <article class="card home-commitment-card reveal reveal-delay-1">
            <span class="home-commitment-icon"><?= icon('users') ?></span>
            <h3>Phân công phù hợp</h3>
            <p>Kỹ thuật viên được lựa chọn theo thông tin thiết bị và yêu cầu sửa chữa.</p>
        </article>
    </div>
</section>

<?php if (!empty($recentReviews)): ?>
    <section class="section home-section home-review-section">
        <div class="section-head reveal">
            <div>
                <h2>Đánh giá gần đây</h2>
                <p>Chia sẻ từ khách hàng sau khi sử dụng dịch vụ.</p>
            </div>
        </div>
        <div class="home-card-grid home-review-grid">
            <?php foreach ($recentReviews as $review): ?>
                <article class="card home-review-card reveal">
                    <div class="home-review-heading">
                        <strong><?= htmlspecialchars($shortCustomerName($review['customer_name']), ENT_QUOTES, 'UTF-8') ?></strong>
                        <span class="home-review-rating"><?= (int) $review['rating'] ?>/5</span>
                    </div>
                    <?php if (trim((string) ($review['comment'] ?? '')) !== ''): ?>
                        <p><?= nl2br(htmlspecialchars($review['comment'], ENT_QUOTES, 'UTF-8')) ?></p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<section class="section home-section home-faq-section" data-home-faq>
    <div class="section-head reveal">
        <div>
            <h2>Câu hỏi thường gặp</h2>
            <p>Thông tin cơ bản về quá trình tiếp nhận và sửa chữa.</p>
        </div>
    </div>
    <div class="home-faq-list">
        <article class="home-faq-item reveal">
            <h3><button class="home-faq-question" type="button" aria-expanded="false" aria-controls="home-faq-answer-1" data-home-faq-toggle>
                <span>Làm thế nào để gửi yêu cầu sửa chữa?</span><span class="home-faq-chevron"><?= icon('chevron-down') ?></span>
            </button></h3>
            <div class="home-faq-answer" id="home-faq-answer-1" hidden><div><p>Đăng nhập tài khoản khách hàng, chọn dịch vụ và thiết bị, mô tả tình trạng, nhập địa chỉ cùng thời gian mong muốn rồi gửi yêu cầu.</p></div></div>
        </article>
        <article class="home-faq-item reveal">
            <h3><button class="home-faq-question" type="button" aria-expanded="false" aria-controls="home-faq-answer-2" data-home-faq-toggle>
                <span>Khi nào tôi nhận được báo giá?</span><span class="home-faq-chevron"><?= icon('chevron-down') ?></span>
            </button></h3>
            <div class="home-faq-answer" id="home-faq-answer-2" hidden><div><p>Sau khi kiểm tra yêu cầu, kỹ thuật viên cập nhật báo giá để khách hàng xem và xác nhận trong tài khoản trước khi tiếp tục.</p></div></div>
        </article>
        <article class="home-faq-item reveal">
            <h3><button class="home-faq-question" type="button" aria-expanded="false" aria-controls="home-faq-answer-3" data-home-faq-toggle>
                <span>Tôi xem tiến độ sửa chữa ở đâu?</span><span class="home-faq-chevron"><?= icon('chevron-down') ?></span>
            </button></h3>
            <div class="home-faq-answer" id="home-faq-answer-3" hidden><div><p>Đăng nhập và mở mục “Yêu cầu của tôi” để xem trạng thái xử lý và thông tin cập nhật của từng yêu cầu.</p></div></div>
        </article>
        <article class="home-faq-item reveal">
            <h3><button class="home-faq-question" type="button" aria-expanded="false" aria-controls="home-faq-answer-4" data-home-faq-toggle>
                <span>Thông tin bảo hành được ghi nhận như thế nào?</span><span class="home-faq-chevron"><?= icon('chevron-down') ?></span>
            </button></h3>
            <div class="home-faq-answer" id="home-faq-answer-4" hidden><div><p>Nếu có bảo hành, thời hạn và thông tin liên quan được ghi nhận trong biên bản sửa chữa của yêu cầu.</p></div></div>
        </article>
        <article class="home-faq-item reveal">
            <h3><button class="home-faq-question" type="button" aria-expanded="false" aria-controls="home-faq-answer-5" data-home-faq-toggle>
                <span>Dịch vụ hiện phục vụ ở những khu vực nào?</span><span class="home-faq-chevron"><?= icon('chevron-down') ?></span>
            </button></h3>
            <div class="home-faq-answer" id="home-faq-answer-5" hidden><div><p>Hiện tiếp nhận yêu cầu tại <?= htmlspecialchars(SERVICE_AREA_TEXT, ENT_QUOTES, 'UTF-8') ?>.</p></div></div>
        </article>
        <article class="home-faq-item reveal">
            <h3><button class="home-faq-question" type="button" aria-expanded="false" aria-controls="home-faq-answer-6" data-home-faq-toggle>
                <span>Giờ hỗ trợ của dịch vụ là khi nào?</span><span class="home-faq-chevron"><?= icon('chevron-down') ?></span>
            </button></h3>
            <div class="home-faq-answer" id="home-faq-answer-6" hidden><div><p>Thời gian hỗ trợ hiện tại là <?= htmlspecialchars(CONTACT_HOURS, ENT_QUOTES, 'UTF-8') ?>.</p></div></div>
        </article>
    </div>
</section>

<section class="section home-cta-section">
    <div class="home-cta reveal">
        <div>
            <span class="eyebrow">Điện Lạnh Tại Nhà</span>
            <h2>Sẵn sàng đặt lịch sửa chữa?</h2>
            <p><?= $isStaff ? 'Truy cập khu vực làm việc để tiếp tục xử lý công việc.' : 'Gửi yêu cầu sửa chữa và theo dõi tiến độ dịch vụ trực tuyến.' ?></p>
        </div>
        <div class="home-cta-actions">
            <a class="btn-accent btn-lg" href="<?= htmlspecialchars($requestUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($requestLabel, ENT_QUOTES, 'UTF-8') ?></a>
            <a class="btn-outline btn-lg home-cta-call" href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', CONTACT_HOTLINE), ENT_QUOTES, 'UTF-8') ?>">Gọi hotline</a>
        </div>
    </div>
</section>
