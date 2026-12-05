<?php
/**
 * 配送追踪
 */
require_once __DIR__ . '/../../includes/header.php';
requireLogin();

$orderId = (int)($_GET['order_id'] ?? 0);
$pdo = getDB();
$userId = $_SESSION['user_id'];

// 获取订单
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
$stmt->execute([$orderId, $userId]);
$order = $stmt->fetch();

if (!$order) {
    setMessage('error', '订单不存在');
    redirect('/flower-system/modules/order/list.php');
}

// 配送信息
$stmt = $pdo->prepare('SELECT * FROM delivery WHERE order_id = ?');
$stmt->execute([$orderId]);
$delivery = $stmt->fetch();

if (!$delivery) {
    setMessage('error', '暂无配送信息');
    redirect('/flower-system/modules/order/detail.php?id=' . $orderId);
}
?>

<div class="container">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/flower-system/index.php">首页</a></li>
            <li class="breadcrumb-item"><a href="/flower-system/modules/order/list.php">我的订单</a></li>
            <li class="breadcrumb-item active">配送追踪</li>
        </ol>
    </nav>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <!-- 预计送达倒计时 -->
            <?php if ($delivery['estimated_time'] && !in_array($delivery['status'], ['delivered'])): ?>
            <div class="card shadow-sm mb-4 border-primary">
                <div class="card-body text-center py-4">
                    <h6 class="text-muted mb-2">预计送达时间</h6>
                    <h3 class="text-primary fw-bold mb-2">
                        <?= date('Y年m月d日 H:i', strtotime($delivery['estimated_time'])) ?>
                    </h3>
                    <?php
                    $eta = strtotime($delivery['estimated_time']);
                    $remaining = $eta - time();
                    ?>
                    <?php if ($remaining > 0): ?>
                    <div class="countdown-timer" data-eta="<?= $eta ?>">
                        <div class="d-flex justify-content-center gap-4">
                            <div class="text-center">
                                <div class="fs-3 fw-bold text-primary" id="countdown-hours"><?= str_pad(floor($remaining / 3600), 2, '0', STR_PAD_LEFT) ?></div>
                                <small class="text-muted">小时</small>
                            </div>
                            <div class="text-center">
                                <div class="fs-3 fw-bold text-primary" id="countdown-minutes"><?= str_pad(floor(($remaining % 3600) / 60), 2, '0', STR_PAD_LEFT) ?></div>
                                <small class="text-muted">分钟</small>
                            </div>
                            <div class="text-center">
                                <div class="fs-3 fw-bold text-primary" id="countdown-seconds"><?= str_pad($remaining % 60, 2, '0', STR_PAD_LEFT) ?></div>
                                <small class="text-muted">秒</small>
                            </div>
                        </div>
                        <p class="mt-2 mb-0">
                            <span class="badge bg-primary">预计 <span id="countdown-label"><?= $remaining < 3600 ? '即将' : '' ?></span>送达</span>
                        </p>
                    </div>
                    <?php else: ?>
                    <p class="text-warning mb-0">
                        <i class="bi bi-exclamation-triangle"></i> 已超过预计送达时间，配送可能稍有延迟，敬请谅解
                    </p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header">
                    <strong>配送追踪 — <?= h($order['order_no']) ?></strong>
                    <span class="ms-3"><?= orderStatusLabel($order['status']) ?></span>
                </div>
                <div class="card-body">
                    <!-- 配送进度 -->
                    <div class="delivery-timeline">
                        <?php
                        $steps = [
                            ['pending',    '订单确认',    '订单已生成，等待商家处理'],
                            ['picking',    '拣货包装',    '正在精心挑选和包装您的鲜花'],
                            ['in_transit', '配送中',      '配送员已出发，鲜花正在路上'],
                            ['delivered',  '已签收',      '收花人已签收'],
                        ];
                        $currentIdx = 0;
                        foreach ($steps as $idx => [$sk, $st, $sd]) {
                            if ($sk === $delivery['status']) $currentIdx = $idx;
                        }
                        ?>
                        <ul class="timeline">
                            <?php foreach ($steps as $idx => [$sk, $st, $sd]):
                                if ($idx < $currentIdx): $icon = 'check-circle-fill text-success';
                                elseif ($idx == $currentIdx): $icon = 'clock-fill text-primary';
                                else: $icon = 'circle text-muted';
                                endif;
                            ?>
                            <li class="timeline-item <?= $idx <= $currentIdx ? 'active' : '' ?>">
                                <div class="timeline-icon">
                                    <i class="bi bi-<?= $icon ?>" style="font-size: 1.5rem;"></i>
                                </div>
                                <div class="timeline-content">
                                    <h6 class="mb-1"><?= $st ?></h6>
                                    <p class="text-muted small mb-0"><?= $sd ?></p>
                                    <?php if ($idx == $currentIdx && $delivery['estimated_time']): ?>
                                    <small class="text-primary">预计 <?= h($delivery['estimated_time']) ?> 送达</small>
                                    <?php endif; ?>
                                    <?php if ($idx < $currentIdx && $sk === 'delivered' && $delivery['actual_time']): ?>
                                    <small class="text-success">已于 <?= h($delivery['actual_time']) ?> 签收</small>
                                    <?php endif; ?>
                                </div>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- 配送员信息 -->
            <?php if ($delivery['delivery_person']): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header"><strong>配送员信息</strong></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>姓名：</strong><?= h($delivery['delivery_person']) ?></p>
                            <p><strong>电话：</strong><?= h($delivery['delivery_phone']) ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>配送状态：</strong><?= deliveryStatusLabel($delivery['status']) ?></p>
                            <?php if ($delivery['remark']): ?>
                            <p><strong>备注：</strong><?= h($delivery['remark']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- 配送信息卡片 -->
            <div class="card shadow-sm">
                <div class="card-header"><strong>配送详情</strong></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>收花人：</strong><?= h($order['receiver_name']) ?></p>
                            <p><strong>电话：</strong><?= h($order['receiver_phone']) ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>配送地址：</strong><?= h($order['delivery_address']) ?></p>
                            <p><strong>配送日期：</strong><?= h($order['delivery_date']) ?> <?= h($order['delivery_time']) ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center mt-4">
                <a href="/flower-system/modules/order/detail.php?id=<?= $order['id'] ?>" class="btn btn-outline-success">返回订单详情</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
