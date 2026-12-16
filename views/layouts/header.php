<?php
$currentUser = Auth::user();
$isAdmin = Auth::isAdmin();
$cartCount = $isAdmin ? 0 : CartController::getTotalQuantity();
$flashes = Flash::getAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::e(($pageTitle ?? 'Trang chủ') . ' | ' . APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= View::e(View::asset('assets/css/style.css')) ?>">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= View::e(View::url('/')) ?>">
            <span class="brand-badge">MP</span>
            <span>Mini-Platform</span>
        </a>

        <nav class="main-nav">
            <a href="<?= View::e(View::url('/')) ?>">Sản phẩm</a>
            <?php if (!$isAdmin): ?>
                <a href="<?= View::e(View::url('/cart')) ?>" class="nav-cart">
                    Giỏ hàng
                    <?php if ($cartCount > 0): ?>
                        <span class="cart-pill"><?= $cartCount ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>

            <?php if ($currentUser): ?>
                <?php if ($isAdmin): ?>
                    <a href="<?= View::e(View::url('/admin/orders')) ?>" class="nav-admin">Quản lý đơn hàng</a>
                <?php else: ?>
                    <a href="<?= View::e(View::url('/orders')) ?>">Đơn hàng của tôi</a>
                <?php endif; ?>
                <span class="user-greeting">
                    <?= View::e($currentUser['full_name']) ?>
                    <span class="role-tag"><?= $isAdmin ? 'Admin' : 'Customer' ?></span>
                </span>
                <form action="<?= View::e(View::url('/logout')) ?>" method="post" class="inline-form">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-outline btn-sm">Đăng xuất</button>
                </form>
            <?php else: ?>
                <a href="<?= View::e(View::url('/login')) ?>" class="btn btn-primary btn-sm">Đăng nhập</a>
                <a href="<?= View::e(View::url('/register')) ?>" class="btn btn-outline btn-sm">Đăng ký</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container main-content">
    <?php foreach ($flashes as $flash): ?>
        <div class="alert alert-<?= View::e($flash['type']) ?>">
            <?= View::e($flash['message']) ?>
        </div>
    <?php endforeach; ?>
