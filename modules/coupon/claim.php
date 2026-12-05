<?php
/**
 * 领取优惠券
 */
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$couponId = (int)($_GET['coupon_id'] ?? 0);
$userId = $_SESSION['user_id'];
$pdo = getDB();
$today = date('Y-m-d');

// 检查优惠券是否存在且有效
$stmt = $pdo->prepare("SELECT * FROM coupons WHERE id = ? AND status = 'on' AND start_date <= ? AND end_date >= ? AND used_count < total_count");
$stmt->execute([$couponId, $today, $today]);
$coupon = $stmt->fetch();

if (!$coupon) {
    setMessage('error', '优惠券不存在、已下架或已领完');
    redirect('/flower-system/modules/coupon/center.php');
}

// 检查是否已领取
$stmt = $pdo->prepare('SELECT id FROM user_coupons WHERE user_id = ? AND coupon_id = ?');
$stmt->execute([$userId, $couponId]);
if ($stmt->fetch()) {
    setMessage('error', '您已领取过该优惠券');
    redirect('/flower-system/modules/coupon/center.php');
}

// 领取
$stmt = $pdo->prepare('INSERT INTO user_coupons (user_id, coupon_id) VALUES (?, ?)');
$stmt->execute([$userId, $couponId]);

// 更新总领取数
$pdo->prepare('UPDATE coupons SET used_count = used_count + 1 WHERE id = ?')->execute([$couponId]);

setMessage('success', '领取成功！「' . $coupon['title'] . '」已加入您的优惠券');
redirect('/flower-system/modules/coupon/center.php');
