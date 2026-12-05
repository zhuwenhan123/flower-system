<?php
/**
 * 订单详情
 */
require_once __DIR__ . '/../../includes/header.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
$pdo = getDB();
$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $userId]);
$order = $stmt->fetch();

if (!$order) {
    setMessage('error', '订单不存在');
    redirect('/flower-system/modules/order/list.php');
}

// 订单明细
$stmt = $pdo->prepare('SELECT oi.*, f.name, f.image FROM order_items oi JOIN flowers f ON oi.flower_id = f.id WHERE oi.order_id = ?');
$stmt->execute([$id]);
$items = $stmt->fetchAll();

// 配送信息
$stmt = $pdo->prepare('SELECT * FROM delivery WHERE order_id = ?');
$stmt->execute([$id]);
$delivery = $stmt->fetch();
?>

<div class="container">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/flower-system/index.php">首页</a></li>
            <li class="breadcrumb-item"><a href="list.php">我的订单</a></li>
            <li class="breadcrumb-item active">订单详情</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-md-8">
            <!-- 订单状态 -->
            <div class="card shadow-sm mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>订单号：<?= h($order['order_no']) ?></strong>
                    <?= orderStatusLabel($order['status']) ?>
                </div>
                <div class="card-body">
                    <!-- 状态进度条 -->
                    <div class="order-progress mb-4">
                        <?php
                        $statuses = [
                            'pending'   => ['待付款', 0],
                            'paid'      => ['已付款', 1],
                            'shipped'   => ['配送中', 2],
                            'delivered' => ['已送达', 3],
                        ];
                        $currentIdx = $statuses[$order['status']][1] ?? 0;
                        if ($order['status'] === 'cancelled') $currentIdx = -1;
                        ?>
                        <div class="d-flex justify-content-between position-relative">
                            <div class="progress-bar-line"></div>
                            <?php foreach ($statuses as $sk => [$sl, $si]):
                                $cls = ($order['status'] === 'cancelled') ? 'cancelled' : ($si <= $currentIdx ? 'active' : '');
                            ?>
                            <div class="step-item <?= $cls ?>">
                                <div class="step-circle">
                                    <?php if ($order['status'] === 'cancelled'): ?>
                                        <i class="bi bi-x-lg"></i>
                                    <?php elseif ($si < $currentIdx): ?>
                                        <i class="bi bi-check-lg"></i>
                                    <?php elseif ($si == $currentIdx): ?>
                                        <i class="bi bi-clock"></i>
                                    <?php else: ?>
                                        <?= $si + 1 ?>
                                    <?php endif; ?>
                                </div>
                                <small><?= $sl ?></small>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($order['status'] === 'cancelled'): ?>
                        <p class="text-center text-muted mt-2 mb-0">此订单已取消</p>
                        <?php endif; ?>
                    </div>

                    <h6>商品明细</h6>
                    <table class="table table-bordered">
                        <thead><tr><th>鲜花名称</th><th>单价</th><th>数量</th><th>小计</th></tr></thead>
                        <tbody>
                            <?php foreach ($items as $i): ?>
                            <tr>
                                <td><?= h($i['name']) ?></td>
                                <td>¥<?= number_format($i['price'], 2) ?></td>
                                <td><?= $i['quantity'] ?></td>
                                <td class="text-danger">¥<?= number_format($i['price'] * $i['quantity'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr><td colspan="3" class="text-end fw-bold">商品总额</td>
                                <td class="fw-bold">¥<?= number_format($order['total_amount'], 2) ?></td></tr>
                            <?php if ($order['discount_amount'] > 0): ?>
                            <tr><td colspan="3" class="text-end text-danger">优惠券抵扣</td>
                                <td class="text-danger">-¥<?= number_format($order['discount_amount'], 2) ?></td></tr>
                            <tr><td colspan="3" class="text-end fw-bold fs-5">实付金额</td>
                                <td class="text-danger fw-bold fs-5">¥<?= number_format($order['total_amount'] - $order['discount_amount'], 2) ?></td></tr>
                            <?php else: ?>
                            <tr><td colspan="3" class="text-end fw-bold">合计</td>
                                <td class="text-danger fw-bold fs-5">¥<?= number_format($order['total_amount'], 2) ?></td></tr>
                            <?php endif; ?>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <!-- 配送信息 -->
            <div class="card shadow-sm mb-3">
                <div class="card-header"><strong>配送信息</strong></div>
                <div class="card-body">
                    <p><strong>收花人：</strong><?= h($order['receiver_name']) ?></p>
                    <p><strong>电话：</strong><?= h($order['receiver_phone']) ?></p>
                    <p><strong>地址：</strong><?= h($order['delivery_address']) ?></p>
                    <p><strong>配送日期：</strong><?= h($order['delivery_date']) ?> <?= h($order['delivery_time']) ?></p>
                    <?php if ($order['note']): ?>
                    <p><strong>贺卡留言：</strong><?= h($order['note']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 优惠券信息 -->
            <?php if ($order['discount_amount'] > 0 && $order['coupon_id']):
                $stmt = $pdo->prepare('SELECT title, type, value FROM coupons WHERE id = ?');
                $stmt->execute([$order['coupon_id']]);
                $couponInfo = $stmt->fetch();
            ?>
            <div class="card shadow-sm mb-3 border-danger">
                <div class="card-header text-danger"><strong>🎫 已使用优惠券</strong></div>
                <div class="card-body">
                    <p class="mb-1"><strong><?= h($couponInfo['title']) ?></strong></p>
                    <p class="text-danger mb-0">已优惠 ¥<?= number_format($order['discount_amount'], 2) ?></p>
                </div>
            </div>
            <?php endif; ?>

            <!-- 配送状态 -->
            <?php if ($delivery): ?>
            <div class="card shadow-sm mb-3">
                <div class="card-header"><strong>配送状态</strong></div>
                <div class="card-body">
                    <p><strong>状态：</strong><?= deliveryStatusLabel($delivery['status']) ?></p>
                    <?php if ($delivery['delivery_person']): ?>
                    <p><strong>配送员：</strong><?= h($delivery['delivery_person']) ?></p>
                    <p><strong>电话：</strong><?= h($delivery['delivery_phone']) ?></p>
                    <?php endif; ?>
                    <?php if ($delivery['estimated_time']): ?>
                    <p><strong>预计送达：</strong><?= h($delivery['estimated_time']) ?></p>
                    <?php endif; ?>
                    <?php if ($delivery['actual_time']): ?>
                    <p><strong>实际送达：</strong><?= h($delivery['actual_time']) ?></p>
                    <?php endif; ?>
                    <?php if ($delivery['remark']): ?>
                    <p><strong>备注：</strong><?= h($delivery['remark']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- 操作 -->
            <div class="d-grid gap-2">
                <?php if ($order['status'] === 'pending'): ?>
                <a href="cancel.php?id=<?= $order['id'] ?>" class="btn btn-outline-danger"
                   onclick="return confirm('确定取消此订单吗？')">取消订单</a>
                <?php endif; ?>
                <a href="list.php" class="btn btn-outline-secondary">返回订单列表</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
