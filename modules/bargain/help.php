<?php
/**
 * 帮砍 — 好友通过分享链接帮砍
 * GET参数: order_id (砍价订单ID)
 */
require_once __DIR__ . '/../../includes/header.php';

$orderId = (int)($_GET['order_id'] ?? 0);
$userId = $_SESSION['user_id'] ?? 0;
$pdo = getDB();
$today = date('Y-m-d');

if ($orderId <= 0) {
    setMessage('error', '参数错误');
    redirect('/flower-system/modules/bargain/index.php');
}

// 获取砍价订单
$stmt = $pdo->prepare('SELECT bo.*, b.id AS bargain_id, b.title, b.max_cut, b.min_cut, b.min_price, b.helper_limit, f.name AS flower_name
    FROM bargain_orders bo JOIN bargains b ON bo.bargain_id = b.id
    JOIN flowers f ON b.flower_id = f.id
    WHERE bo.id = ? AND bo.status = "bargaining" AND bo.expired_at > NOW()');
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    setMessage('error', '砍价已结束或不存在');
    redirect('/flower-system/modules/bargain/index.php');
}

// 帮砍
$alreadyHelped = false;
$cutAmount = 0;
$error = '';

if ($userId > 0) {
    // 不能自己帮自己砍
    if ($order['user_id'] === $userId) {
        $error = '不能给自己的砍价帮砍哦~';
        $alreadyHelped = true;
    } else {
        // 检查是否已经帮砍过
        $stmt = $pdo->prepare('SELECT id FROM bargain_helpers WHERE bargain_order_id = ? AND helper_user_id = ?');
        $stmt->execute([$orderId, $userId]);
        if ($stmt->fetch()) {
            $error = '您已经帮砍过了~';
            $alreadyHelped = true;
        }
    }

    if (!$alreadyHelped && !$error && isset($_POST['help'])) {
        $cutAmount = rand((int)($order['min_cut'] * 100), (int)($order['max_cut'] * 100)) / 100;

        // 不能砍到低于底价
        if ($order['current_price'] - $cutAmount < $order['min_price']) {
            $cutAmount = round($order['current_price'] - $order['min_price'], 2);
        }
        if ($cutAmount <= 0) {
            // 已达底价
            $pdo->prepare("UPDATE bargain_orders SET status = 'done' WHERE id = ?")->execute([$orderId]);
            setMessage('success', '已砍到底价！');
            redirect('/flower-system/modules/bargain/detail.php?id=' . $order['bargain_id']);
        }

        $pdo->beginTransaction();
        try {
            // 插入帮砍记录
            $stmt = $pdo->prepare('INSERT INTO bargain_helpers (bargain_order_id, helper_user_id, cut_amount) VALUES (?, ?, ?)');
            $stmt->execute([$orderId, $userId, $cutAmount]);

            // 更新砍价订单
            $newPrice = round($order['current_price'] - $cutAmount, 2);
            $newCount = $order['helper_count'] + 1;
            $newStatus = 'bargaining';

            if ($newPrice <= $order['min_price']) {
                $newPrice = $order['min_price'];
                $newStatus = 'done';
            } elseif ($newCount >= $order['helper_limit']) {
                $newStatus = 'done';
            }

            $stmt = $pdo->prepare('UPDATE bargain_orders SET current_price = ?, helper_count = ?, status = ? WHERE id = ?');
            $stmt->execute([$newPrice, $newCount, $newStatus, $orderId]);

            $pdo->commit();
            setMessage('success', "帮砍成功！帮好友砍掉了 ¥{$cutAmount}！");
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = '帮砍失败，请重试';
        }
        redirect('/flower-system/modules/bargain/detail.php?id=' . $order['bargain_id'] . '&help=' . $orderId);
    }
}
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-danger text-white text-center">
                    <h5 class="mb-0">🔪 帮好友砍一刀</h5>
                </div>
                <div class="card-body text-center p-4">
                    <span style="font-size: 5rem;">🪓</span>
                    <h5 class="mt-3"><?= h($order['flower_name']) ?></h5>
                    <p class="text-muted"><?= h($order['title']) ?></p>

                    <div class="mb-3">
                        <p>当前价格：<span class="text-danger fw-bold fs-4">¥<?= number_format($order['current_price'], 2) ?></span></p>
                        <p class="text-muted small">底价 ¥<?= number_format($order['min_price'], 2) ?> |
                            已 <?= $order['helper_count'] ?>/<?= $order['helper_limit'] ?> 人帮砍</p>
                    </div>

                    <?php if (!$userId): ?>
                    <a href="/flower-system/modules/user/login.php?redirect=<?= urlencode('/flower-system/modules/bargain/help.php?order_id=' . $orderId) ?>" class="btn btn-danger btn-lg w-100">
                        登录后帮砍
                    </a>
                    <?php elseif ($error): ?>
                    <div class="alert alert-warning"><?= h($error) ?></div>
                    <a href="/flower-system/modules/bargain/index.php" class="btn btn-outline-danger">去砍价专区看看</a>
                    <?php else: ?>
                    <form method="post">
                        <button type="submit" name="help" class="btn btn-danger btn-lg px-5">
                            <i class="bi bi-scissors"></i> 帮砍一刀
                        </button>
                    </form>
                    <p class="text-muted small mt-2">随机砍掉 ¥<?= number_format($order['min_cut'], 0) ?>~¥<?= number_format($order['max_cut'], 0) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
