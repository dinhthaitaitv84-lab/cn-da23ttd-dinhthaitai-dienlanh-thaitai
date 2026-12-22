<?php
require_once __DIR__ . '/../partials/icons.php';
$pageTitle = $title ?? 'Dịch vụ điện lạnh tại nhà';
$currentUser = $_SESSION['user'] ?? null;
$userRole = $currentUser['role'] ?? '';
$currentRoute = trim((string) ($_GET['url'] ?? 'home'), '/');
$routeParts = explode('/', $currentRoute);
$currentPage = strtolower(explode('/', $currentRoute)[0] ?: 'home');
$isAuthPage = in_array($currentRoute, ['auth/login', 'auth/register'], true);
$isProfilePage = $currentPage === 'profile';
$isHomePage = $currentPage === 'home';
$headerIsCustomer = $userRole === 'customer';
$headerIsAdmin = $userRole === 'admin';
$headerIsTechnician = $userRole === 'technician';
$showMobileRequestCta = in_array($currentPage, ['home', 'service'], true)
    && ($currentUser === null || $userRole === 'customer');
$mobileRequestUrl = $userRole === 'customer'
    ? $baseUrl . '/request/create'
    : $baseUrl . '/auth/login';
$headerRequestUrl = $mobileRequestUrl;
$headerUserName = (string) ($currentUser['full_name'] ?? 'Tài khoản');
$flashMessages = $this->getFlash();
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php if (!empty($noIndex)): ?><meta name="robots" content="noindex"><?php endif; ?>
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('public/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="<?= trim(($showMobileRequestCta ? 'has-mobile-request-cta ' : '') . ($isAuthPage ? 'auth-page ' : '') . ($isProfilePage ? 'profile-page ' : '') . ($isHomePage ? 'home-page' : '')) ?>">
    <div class="site-navbar">
        <nav class="navbar container" aria-label="Điều hướng chính">
            <a class="brand" href="<?= htmlspecialchars($baseUrl . '/home', ENT_QUOTES, 'UTF-8') ?>">
                <span class="brand-mark"><?= icon('home-repair') ?></span>
                <span class="brand-copy"><strong>Điện Lạnh Tại Nhà</strong></span>
            </a>
            <button class="nav-toggle" type="button" aria-label="Mở menu" aria-expanded="false" aria-controls="primary-navigation">
                <span class="nav-toggle-icon" aria-hidden="true"></span>
            </button>
            <button class="nav-overlay" type="button" aria-label="Đóng menu" data-nav-overlay hidden></button>
            <form class="header-search-form" method="get" action="<?= htmlspecialchars($baseUrl . '/service', ENT_QUOTES, 'UTF-8') ?>">
                <label class="sr-only" for="header-service-search">Tìm dịch vụ</label>
                <input id="header-service-search" type="search" name="search" maxlength="100" placeholder="Tìm dịch vụ..." value="<?= htmlspecialchars(is_string($_GET['search'] ?? null) ? $_GET['search'] : '', ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" aria-label="Tìm dịch vụ"><?= icon('search') ?></button>
            </form>
            <div class="nav-links" id="primary-navigation">
                <div class="nav-primary-links">
                    <a class="<?= $currentPage === 'home' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/home', ENT_QUOTES, 'UTF-8') ?>">Trang chủ</a>
                    <a class="<?= $currentPage === 'service' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/service', ENT_QUOTES, 'UTF-8') ?>">Dịch vụ</a>
                    <?php if ($headerIsCustomer): ?>
                        <a class="<?= $currentPage === 'request' && ($routeParts[1] ?? '') !== 'create' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/request/mine', ENT_QUOTES, 'UTF-8') ?>">Yêu cầu của tôi</a>
                        <a class="<?= $currentPage === 'device' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/device/index', ENT_QUOTES, 'UTF-8') ?>">Thiết bị</a>
                    <?php elseif ($headerIsAdmin): ?>
                        <a class="<?= $currentPage === 'admin' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/admin/dashboard', ENT_QUOTES, 'UTF-8') ?>">Quản trị</a>
                    <?php elseif ($headerIsTechnician): ?>
                        <a class="<?= in_array($currentPage, ['technician', 'technicianwork'], true) ? 'is-active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/technicianWork/dashboard', ENT_QUOTES, 'UTF-8') ?>">Khu vực kỹ thuật viên</a>
                    <?php endif; ?>
                </div>
                <div class="nav-account-actions">
                    <?php if (in_array($userRole, ['admin', 'technician', 'customer'], true)): ?>
                        <div class="nav-user-menu" data-user-menu>
                            <button class="nav-user-trigger" type="button" aria-expanded="false" aria-haspopup="true" aria-controls="nav-user-dropdown" data-user-menu-toggle>
                                <span class="nav-user-name"><?= htmlspecialchars($headerUserName, ENT_QUOTES, 'UTF-8') ?></span>
                                <?= icon('chevron-down') ?>
                            </button>
                            <div class="nav-user-dropdown" id="nav-user-dropdown" data-user-dropdown hidden>
                                <a href="<?= htmlspecialchars($baseUrl . '/profile/index', ENT_QUOTES, 'UTF-8') ?>">Hồ sơ cá nhân</a>
                                <a class="nav-logout-link" href="<?= htmlspecialchars($baseUrl . '/auth/logout', ENT_QUOTES, 'UTF-8') ?>">Đăng xuất</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <a class="btn-ghost nav-login <?= $currentPage === 'auth' && ($routeParts[1] ?? '') === 'login' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/auth/login', ENT_QUOTES, 'UTF-8') ?>">Đăng nhập</a>
                        <a class="btn-primary nav-register <?= $currentPage === 'auth' && ($routeParts[1] ?? '') === 'register' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($baseUrl . '/auth/register', ENT_QUOTES, 'UTF-8') ?>">Đăng ký</a>
                    <?php endif; ?>
                </div>
            </div>
            <a class="btn-accent btn-lg header-request-cta" href="<?= htmlspecialchars($headerRequestUrl, ENT_QUOTES, 'UTF-8') ?>">Gửi yêu cầu</a>
        </nav>
    </div>
    <main class="container site-main">
        <?php foreach ($flashMessages as $type => $message): ?>
            <div class="flash flash-<?= htmlspecialchars((string) $type, ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endforeach; ?>
