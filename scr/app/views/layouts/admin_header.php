<?php
require_once __DIR__ . '/../partials/icons.php';
$currentUser = $_SESSION['user'] ?? [];
$userName = trim((string) ($currentUser['full_name'] ?? ''));
if ($userName === '' && (int) ($currentUser['id'] ?? 0) > 0) {
    $profile = $this->model('UserModel')->findProfile((int) $currentUser['id']);
    if ($profile) {
        $userName = trim((string) ($profile['full_name'] ?? ''));
        $_SESSION['user']['full_name'] = $userName;
        if (!empty($profile['email'])) {
            $currentUser['email'] = $profile['email'];
            $_SESSION['user']['email'] = $profile['email'];
        }
    }
}
$userEmail = trim((string) ($currentUser['email'] ?? ''));
if ($userName === '') {
    $userName = $userEmail;
}
$role = $currentUser['role'] ?? '';
$roleLabel = $role === 'admin' ? 'Quản trị viên' : 'Kỹ thuật viên';
$dashboardUrl = $role === 'admin'
    ? url('/admin/dashboard')
    : url('/technicianWork/dashboard');
$homeUrl = url('/home');
$flashMessages = $this->getFlash();
$currentRoute = trim((string) ($_GET['url'] ?? ''), '/');
$routeSegments = explode('/', $currentRoute);
$routePage = $routeSegments[1] ?? '';
$activeSidebarRoute = $currentRoute;
$routeAliases = [
    'admin/requestDetail' => 'admin/requests',
    'admin/categoryCreate' => 'admin/categories',
    'admin/categoryEdit' => 'admin/categories',
    'admin/serviceCreate' => 'admin/services',
    'admin/serviceEdit' => 'admin/services',
    'admin/requestCreate' => 'admin/requests',
    'admin/requestEdit' => 'admin/requests',
    'admin/createPhoneOrder' => 'admin/phoneOrders',
    'part/create' => 'part/index',
    'part/edit' => 'part/index',
    'technician/create' => 'technician/index',
    'technician/edit' => 'technician/index',
    'technicianWork/detail' => 'technicianWork/jobs',
    'customer/detail' => 'customer/index',
];
foreach ($routeAliases as $routePrefix => $navRoute) {
    if ($currentRoute === $routePrefix || strpos($currentRoute, $routePrefix . '/') === 0) {
        $activeSidebarRoute = $navRoute;
        break;
    }
}
$routeTitles = [
    'dashboard' => 'Tổng quan',
    'requests' => 'Yêu cầu',
    'requestDetail' => 'Chi tiết yêu cầu',
    'schedule' => 'Lịch kỹ thuật viên',
    'reviews' => 'Đánh giá',
    'categories' => 'Nhóm dịch vụ',
    'services' => 'Dịch vụ',
    'technicians' => 'Kỹ thuật viên',
    'customers' => 'Khách hàng',
    'activity' => 'Lịch sử hoạt động',
    'index' => 'Tổng quan',
    'parts' => 'Linh kiện',
];
$pageTitle = $pageTitle ?? ($title ?? ($routeTitles[$routePage] ?? 'Quản trị hệ thống'));
if ($currentRoute === 'admin/dashboard' || $pageTitle === 'Dashboard') {
    $pageTitle = 'Tổng quan';
}
$breadcrumb = $breadcrumb ?? $pageTitle;
$pageDescriptions = [
    'admin/dashboard' => 'Theo dõi hoạt động và các yêu cầu dịch vụ.',
    'admin/requests' => 'Tiếp nhận, theo dõi và điều phối yêu cầu dịch vụ.',
    'admin/schedule' => 'Theo dõi lịch làm việc và phân công kỹ thuật viên.',
    'admin/reviews' => 'Theo dõi đánh giá và phản hồi của khách hàng.',
    'admin/categories' => 'Quản lý các nhóm dịch vụ hiện có.',
    'admin/services' => 'Quản lý danh sách dịch vụ và thông tin dịch vụ.',
    'report/index' => 'Tổng hợp doanh thu và hiệu quả hoạt động.',
    'technicianWork/dashboard' => 'Theo dõi công việc và lịch làm việc của bạn.',
];
$descriptionRoute = implode('/', array_slice($routeSegments, 0, 2));
$pageDesc = $pageDesc ?? ($pageDescriptions[$descriptionRoute] ?? '');
$pendingRequestCount = isset($stats['pending'])
    ? (int) $stats['pending']
    : ($role === 'admin' ? $this->model('AdminRequestModel')->countAll(['status' => 'pending']) : 0);
$assignedJobCount = $role === 'technician' ? max(0, (int) ($assignedJobCount ?? 0)) : 0;
$sidebarGroups = $role === 'admin'
    ? [
        ['KHÔNG GIAN QUẢN TRỊ', [
            ['Tổng quan', '/admin/dashboard', 'grid'],
        ]],
        ['VẬN HÀNH', [
            ['Yêu cầu', '/admin/requests', 'request', $pendingRequestCount],
            ['Đơn qua hotline', '/admin/phoneOrders', 'request'],
            ['Lịch kỹ thuật viên', '/admin/schedule', 'calendar'],
            ['Đánh giá', '/admin/reviews', 'star'],
            ['Hỗ trợ khách hàng', '/support/inbox', 'message'],
        ]],
        ['DANH MỤC', [
            ['Nhóm dịch vụ', '/admin/categories', 'folder'],
            ['Dịch vụ', '/admin/services', 'tool'],
            ['Linh kiện', '/part/index', 'cube'],
        ]],
        ['NHÂN SỰ & KHÁCH HÀNG', [
            ['Kỹ thuật viên', '/technician/index', 'users'],
            ['Khách hàng', '/customer/index', 'user'],
        ]],
        ['BÁO CÁO', [
            ['Báo cáo doanh thu', '/report/index', 'chart'],
            ['Dịch vụ', '/report/services', 'tool'],
            ['Kỹ thuật viên', '/report/technicians', 'users'],
            ['Trạng thái', '/report/status', 'chart'],
            ['Linh kiện', '/report/parts', 'cube'],
        ]],
        ['HỆ THỐNG', [
            ['Lịch sử hoạt động', '/activity/index', 'clock'],
        ]],
    ]
    : [
        ['CÔNG VIỆC', [
            ['Tổng quan', '/technicianWork/dashboard', 'grid'],
            ['Việc của tôi', '/technicianWork/jobs', 'request'],
            ['Lịch làm việc', '/technicianWork/schedule', 'calendar'],
        ]],
        ['KHO', [
            ['Linh kiện', '/technicianWork/parts', 'cube'],
        ]],
    ];
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('public/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="admin-layout <?= $role === 'technician' ? 'technician-layout' : '' ?>">
    <button class="admin-sidebar-overlay" type="button" aria-label="Đóng menu"></button>
    <aside class="admin-sidebar" id="admin-sidebar" aria-label="Điều hướng quản trị">
        <nav class="admin-sidebar-nav">
            <?php foreach ($sidebarGroups as [$groupTitle, $items]): ?>
                <section class="admin-nav-group">
                    <h2><?= htmlspecialchars($groupTitle, ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php foreach ($items as $item): ?>
                        <?php list($label, $url, $iconName) = $item; ?>
                        <?php
                        $navPath = (string) parse_url($url, PHP_URL_PATH);
                        $basePath = parse_url(BASE_URL, PHP_URL_PATH);
                        $basePath = is_string($basePath) ? rtrim($basePath, '/') : '';
                        $navRoute = trim(str_replace($basePath, '', $navPath), '/');
                        $isNavActive = $activeSidebarRoute === $navRoute
                            || strpos($activeSidebarRoute, $navRoute . '/') === 0;
                        ?>
                        <a class="admin-nav-link <?= $isNavActive ? 'is-active' : '' ?>" href="<?= htmlspecialchars(url($url), ENT_QUOTES, 'UTF-8') ?>"<?= $isNavActive ? ' aria-current="page"' : '' ?>>
                            <?= icon($iconName) ?>
                            <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                            <?php if ($label === 'Yêu cầu'): ?><span class="admin-nav-count"><?= (int) ($item[3] ?? 0) ?></span><?php elseif ($role === 'technician' && $label === 'Việc của tôi' && $assignedJobCount > 0): ?><span class="admin-nav-count" aria-label="<?= $assignedJobCount ?> việc đang được giao"><?= $assignedJobCount ?></span><?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </section>
            <?php endforeach; ?>
            <?php if ($role === 'technician'): ?>
                <a class="admin-sidebar-home" href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8') ?>">
                    <span>Xem trang chủ</span><?= icon('arrow') ?>
                </a>
            <?php endif; ?>
        </nav>
        <?php if ($role !== 'technician'): ?>
            <a class="admin-sidebar-home" href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8') ?>">
                <span>Xem trang chủ</span><?= icon('arrow') ?>
            </a>
        <?php endif; ?>
    </aside>
    <div class="admin-shell">
        <header class="admin-topbar">
            <div class="admin-topbar-left">
                <button class="admin-menu-toggle" type="button" aria-label="Mở menu" aria-expanded="false" aria-controls="admin-sidebar">
                    Menu
                </button>
                <h1 class="admin-topbar-title"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
            </div>
            <div class="admin-user-menu">
                <button class="admin-user-trigger" type="button" aria-label="Mở menu tài khoản" aria-haspopup="true" aria-expanded="false" aria-controls="admin-user-dropdown">
                    <span class="admin-user-trigger-details">
                        <strong><?= htmlspecialchars((string) $userName, ENT_QUOTES, 'UTF-8') ?></strong>
                    </span>
                </button>
                <div class="admin-user-dropdown" id="admin-user-dropdown" hidden>
                    <div class="admin-user-dropdown-links">
                        <a href="<?= htmlspecialchars(url('/profile/index'), ENT_QUOTES, 'UTF-8') ?>">Hồ sơ cá nhân</a>
                        <a href="<?= htmlspecialchars(url('/auth/logout'), ENT_QUOTES, 'UTF-8') ?>">Đăng xuất</a>
                    </div>
                </div>
            </div>
        </header>
        <main class="admin-main">
            <?php if ($currentRoute === 'admin/dashboard'): ?>
                <div class="page-header">
                    <p><?= htmlspecialchars($pageDesc, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            <?php endif; ?>
            <?php foreach ($flashMessages as $type => $message): ?>
                <div class="flash flash-<?= htmlspecialchars((string) $type, ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endforeach; ?>
