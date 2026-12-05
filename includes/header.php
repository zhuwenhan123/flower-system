<?php
/**
 * 前台公共头部
 */
require_once __DIR__ . '/auth.php';
$user = currentUser();
$cartNum = cartCount();
$categories = getCategories();
$flash = getMessage();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>花语鲜花 — 预订配送管理系统</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/flower-system/assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- 顶部导航栏 -->
<nav class="navbar navbar-expand-lg navbar-dark bg-success sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="/flower-system/index.php">
            <i class="bi bi-flower1"></i> 花语鲜花
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="/flower-system/index.php">首页</a></li>
                <li class="nav-item"><a class="nav-link" href="/flower-system/modules/coupon/center.php">🎫 领券中心</a></li>
                <li class="nav-item"><a class="nav-link text-warning fw-bold" href="/flower-system/modules/bargain/index.php">🪓 砍价专区</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">鲜花分类</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="/flower-system/modules/flower/list.php">全部鲜花</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <?php foreach ($categories as $cat): ?>
                        <li><a class="dropdown-item" href="/flower-system/modules/flower/list.php?category_id=<?= $cat['id'] ?>">
                            <?= h($cat['name']) ?>
                        </a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link position-relative" href="/flower-system/modules/cart/view.php">
                        <i class="bi bi-cart3"></i> 购物车
                        <?php if ($cartNum > 0): ?>
                        <span class="badge bg-danger rounded-pill cart-badge"><?= $cartNum ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <?php if ($user): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i> <?= h($user['username']) ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="/flower-system/modules/order/list.php">我的订单</a></li>
                        <li><a class="dropdown-item" href="/flower-system/modules/user/profile.php">个人中心</a></li>
                        <?php if ($user['role'] === 'admin'): ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="/flower-system/modules/admin/index.php">后台管理</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="/flower-system/modules/user/logout.php">退出登录</a></li>
                    </ul>
                </li>
                <?php else: ?>
                <li class="nav-item"><a class="nav-link" href="/flower-system/modules/user/login.php">登录</a></li>
                <li class="nav-item"><a class="nav-link" href="/flower-system/modules/user/register.php">注册</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- 提示消息 -->
<?php if ($flash): ?>
<div class="container mt-3">
    <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> alert-dismissible fade show" role="alert">
        <?= h($flash['text']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
</div>
<?php endif; ?>

<main class="py-4">
