<?php
/**
 * 公共函数库
 */
require_once __DIR__ . '/../config/database.php';

/**
 * 输出安全 HTML
 */
function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

/**
 * 生成订单编号 FL + 年月日时分秒 + 4位随机数
 */
function generateOrderNo(): string {
    return 'FL' . date('YmdHis') . str_pad(mt_rand(0, 9999), 4, '0', STR_PAD_LEFT);
}

/**
 * 获取当前登录用户信息（未登录返回 null）
 */
function currentUser(): ?array {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

/**
 * 检查是否已登录，未登录则跳转
 */
function requireLogin(): void {
    if (!isset($_SESSION['user_id'])) {
        header('Location: /flower-system/modules/user/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

/**
 * 检查是否为管理员，非管理员则跳转到首页
 */
function requireAdmin(): void {
    requireLogin();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        header('Location: /flower-system/index.php');
        exit;
    }
}

/**
 * 获取购物车商品总数
 */
function cartCount(): int {
    if (!isset($_SESSION['user_id'])) return 0;
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT SUM(quantity) FROM cart WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return (int)$stmt->fetchColumn();
}

/**
 * 获取所有鲜花分类
 */
function getCategories(): array {
    $pdo = getDB();
    return $pdo->query('SELECT * FROM categories ORDER BY id')->fetchAll();
}

/**
 * 文件上传处理，返回文件名或 false
 */
function uploadImage(array $file) {
    if ($file['error'] !== UPLOAD_ERR_OK) return false;

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) return false;
    if ($file['size'] > 2 * 1024 * 1024) return false; // 2MB

    $filename = date('YmdHis') . '_' . mt_rand(1000, 9999) . '.' . $ext;
    $dest = __DIR__ . '/../assets/images/' . $filename;
    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return $filename;
    }
    return false;
}

/**
 * 重定向
 */
function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

/**
 * 设置提示消息
 */
function setMessage(string $type, string $text): void {
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
}

/**
 * 获取并清除提示消息
 */
function getMessage(): ?array {
    $msg = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $msg;
}

/**
 * 获取订单状态标签
 */
function orderStatusLabel(string $status): string {
    $map = [
        'pending'   => '<span class="badge bg-warning text-dark">待付款</span>',
        'paid'      => '<span class="badge bg-info">已付款</span>',
        'shipped'   => '<span class="badge bg-primary">配送中</span>',
        'delivered' => '<span class="badge bg-success">已送达</span>',
        'cancelled' => '<span class="badge bg-secondary">已取消</span>',
    ];
    return $map[$status] ?? $status;
}

/**
 * 校验配送时段是否有效（若为今天则检查是否已过期）
 */
function isTimeSlotValid(string $date, string $timeSlot): bool {
    if ($date !== date('Y-m-d')) {
        return true; // 非今天，所有时段都有效
    }
    // 今天：时段结束时间必须 > 当前时间 + 2小时
    if (preg_match('/(\d{2}):\d{2}-(\d{2}):\d{2}/', $timeSlot, $m)) {
        $endHour = (int)$m[2];
        return $endHour > ((int)date('H') + 2);
    }
    return true;
}

/**
 * 根据配送日期和时段计算预计送达时间
 */
function calcEstimatedTime(string $deliveryDate, string $timeSlot): string {
    // 从时段中提取结束时间，如 "08:00-10:00" → "10:00"
    if (preg_match('/(\d{2}:\d{2})$/', $timeSlot, $m)) {
        return $deliveryDate . ' ' . $m[1] . ':00';
    }
    // fallback: 配送日期当天 18:00
    return $deliveryDate . ' 18:00:00';
}

/**
 * 获取配送状态标签
 */
function deliveryStatusLabel(string $status): string {
    $map = [
        'pending'    => '<span class="badge bg-warning text-dark">待拣货</span>',
        'picking'    => '<span class="badge bg-info">拣货中</span>',
        'in_transit' => '<span class="badge bg-primary">配送中</span>',
        'delivered'  => '<span class="badge bg-success">已签收</span>',
    ];
    return $map[$status] ?? $status;
}
