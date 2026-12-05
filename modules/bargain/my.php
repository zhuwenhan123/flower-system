<?php
/**
 * 我的砍价
 */
require_once __DIR__ . '/../../includes/header.php';
requireLogin();

$userId = $_SESSION['user_id'];
$pdo = getDB();

// 过期处理
$pdo->prepare("UPDATE bargain_orders SET status = 'failed' WHERE user_id = ? AND status = 'bargaining' AND expired_at < NOW()")->execute([$userId]);

// 我的砍价订单
$stmt = $pdo->prepare('SELECT bo.*, b.title, b.original_price, b.min_price, b.helper_limit, f.name AS flower_name
    FROM bargain_orders bo JOIN bargains b ON bo.bargain_id = b.id
    JOIN flowers f ON b.flower_id = f.id
    WHERE bo.user_id = ? ORDER BY bo.created_at DESC');
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();
?>

<div class="container">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/flower-system/index.php">首页</a></li>
            <li class="breadcrumb-item"><a href="index.php">砍价专区</a></li>
            <li class="breadcrumb-item active">我的砍价</li>
        </ol>
    </nav>

    <h4 class="mb-4">🪓 我的砍价</h4>

    <?php if (empty($orders)): ?>
    <div class="text-center py-5">
        <span style="font-size: 4rem;">🪓</span>
        <h5 class="text-muted">还没有发起过砍价</h5>
        <a href="index.php" class="btn btn-danger">去砍价专区</a>
    </div>
    <?php else: ?>
    <div class="row">
        <?php foreach ($orders as $o):
            $totalCut = $o['original_price'] - $o['current_price'];
            $maxCut = $o['original_price'] - $o['min_price'];
            $progress = $maxCut > 0 ? min(100, round($totalCut / $maxCut * 100)) : 100;
            $statusCls = ['bargaining' => 'border-danger', 'done' => 'border-success', 'failed' => 'border-secondary opacity-50'];
            $statusText = ['bargaining' => '砍价中', 'done' => '已完成', 'failed' => '已过期'];
            $statusClr = ['bargaining' => 'bg-danger', 'done' => 'bg-success', 'failed' => 'bg-secondary'];
        ?>
        <div class="col-md-4 col-sm-6 mb-4">
            <div class="card border-2 <?= $statusCls[$o['status']] ?> h-100 shadow-sm">
                <div class="card-body">
                    <span class="badge <?= $statusClr[$o['status']] ?> mb-2"><?= $statusText[$o['status']] ?></span>
                    <h6><?= h($o['title']) ?></h6>
                    <p class="text-muted small"><?= h($o['flower_name']) ?></p>

                    <div class="mb-2">
                        <span class="text-muted small">当前价格</span>
                        <span class="text-danger fw-bold fs-5 ms-1">¥<?= number_format($o['current_price'], 2) ?></span>
                        <?php if ($totalCut > 0): ?>
                        <span class="text-success small">(已砍 ¥<?= number_format($totalCut, 2) ?>)</span>
                        <?php endif; ?>
                    </div>

                    <div class="progress mb-2" style="height: 10px;">
                        <div class="progress-bar <?= $o['status'] === 'done' ? 'bg-success' : 'bg-danger' ?>"
                             style="width: <?= $progress ?>%;"></div>
                    </div>

                    <p class="text-muted small mb-2">
                        已帮砍 <?= $o['helper_count'] ?>/<?= $o['helper_limit'] ?> |
                        底价 ¥<?= number_format($o['min_price'], 2) ?>
                    </p>

                    <?php if ($o['status'] === 'bargaining'): ?>
                    <a href="detail.php?id=<?= $o['bargain_id'] ?>" class="btn btn-danger btn-sm w-100">继续邀请好友</a>
                    <?php elseif ($o['status'] === 'done'): ?>
                    <a href="checkout.php?order_id=<?= $o['id'] ?>" class="btn btn-success btn-sm w-100">
                        立即下单 ¥<?= number_format($o['current_price'], 2) ?>
                    </a>
                    <?php else: ?>
                    <a href="index.php" class="btn btn-outline-secondary btn-sm w-100">重新砍价</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
