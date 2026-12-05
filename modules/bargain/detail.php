<?php
/**
 * 砍价详情 — 发起砍价 & 查看进度
 */
require_once __DIR__ . '/../../includes/header.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
$userId = $_SESSION['user_id'];
$pdo = getDB();
$today = date('Y-m-d');

// 获取活动
$stmt = $pdo->prepare("SELECT b.*, f.name AS flower_name
    FROM bargains b JOIN flowers f ON b.flower_id = f.id
    WHERE b.id = ? AND b.status = 'on' AND b.start_date <= ? AND b.end_date >= ?");
$stmt->execute([$id, $today, $today]);
$bargain = $stmt->fetch();

if (!$bargain) {
    setMessage('error', '砍价活动不存在或已结束');
    redirect('/flower-system/modules/bargain/index.php');
}

// 查找用户已有的砍价订单
$stmt = $pdo->prepare('SELECT * FROM bargain_orders WHERE user_id = ? AND bargain_id = ? AND status = "bargaining"');
$stmt->execute([$userId, $id]);
$myOrder = $stmt->fetch();

// 过期处理
if ($myOrder && strtotime($myOrder['expired_at']) < time()) {
    $pdo->prepare("UPDATE bargain_orders SET status = 'failed' WHERE id = ?")->execute([$myOrder['id']]);
    $myOrder = null;
}

// 获取帮砍记录
$helpers = [];
if ($myOrder) {
    $stmt = $pdo->prepare('SELECT bh.*, u.username FROM bargain_helpers bh JOIN users u ON bh.helper_user_id = u.id WHERE bh.bargain_order_id = ? ORDER BY bh.created_at DESC');
    $stmt->execute([$myOrder['id']]);
    $helpers = $stmt->fetchAll();
}

// 发起砍价
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['start_bargain'])) {
    if ($myOrder) {
        setMessage('error', '您已发起过砍价，请继续邀请好友帮砍');
    } else {
        $expiredAt = date('Y-m-d H:i:s', time() + 86400); // 24h
        $stmt = $pdo->prepare('INSERT INTO bargain_orders (user_id, bargain_id, current_price, expired_at) VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId, $id, $bargain['original_price'], $expiredAt]);
        setMessage('success', '砍价已发起！快邀请好友帮砍吧');
    }
    redirect('/flower-system/modules/bargain/detail.php?id=' . $id);
}

// 计算进度
$totalCut = $myOrder ? $bargain['original_price'] - $myOrder['current_price'] : 0;
$maxCut = $bargain['original_price'] - $bargain['min_price'];
$progress = $maxCut > 0 ? min(100, round($totalCut / $maxCut * 100)) : 100;
?>

<div class="container">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/flower-system/index.php">首页</a></li>
            <li class="breadcrumb-item"><a href="index.php">砍价专区</a></li>
            <li class="breadcrumb-item active">砍价详情</li>
        </ol>
    </nav>

    <div class="row">
        <!-- 商品信息 -->
        <div class="col-md-5 mb-4">
            <div class="card shadow-sm">
                <div class="card-body text-center p-4">
                    <?php
                    $emojis = ['🌹','💐','🌸','🌺','🌻','🌷','🥀','💮','🏵️','🌼','🌾','💠','🪷','🎀','💝'];
                    $emoji = $emojis[$bargain['flower_id'] % count($emojis)];
                    ?>
                    <span style="font-size: 8rem;"><?= $emoji ?></span>
                    <h4 class="mt-3"><?= h($bargain['flower_name']) ?></h4>
                    <h5 class="text-muted"><?= h($bargain['title']) ?></h5>
                    <div class="mt-3">
                        <span class="text-muted text-decoration-line-through fs-5">¥<?= number_format($bargain['original_price'], 2) ?></span>
                        <br>
                        <span class="text-danger fw-bold" style="font-size: 2rem;">
                            <?= $myOrder ? '¥' . number_format($myOrder['current_price'], 2) : '¥' . number_format($bargain['original_price'], 2) ?>
                        </span>
                        <?php if ($myOrder && $totalCut > 0): ?>
                        <p class="text-success">已砍掉 ¥<?= number_format($totalCut, 2) ?></p>
                        <?php endif; ?>
                    </div>
                    <p class="text-muted small mt-2">
                        底价 ¥<?= number_format($bargain['min_price'], 2) ?> |
                        已 <?= $myOrder ? $myOrder['helper_count'] : 0 ?>/<?= $bargain['helper_limit'] ?> 人帮砍
                    </p>
                </div>
            </div>
        </div>

        <!-- 砍价进度 -->
        <div class="col-md-7">
            <?php if (!$myOrder): ?>
            <!-- 未发起：显示发起按钮 -->
            <div class="card shadow-sm">
                <div class="card-header bg-danger text-white"><strong>🔪 发起砍价</strong></div>
                <div class="card-body text-center py-5">
                    <h5 class="mb-3">喜欢这束花？开砍！</h5>
                    <p class="text-muted">邀请 <?= $bargain['helper_limit'] ?> 位好友帮砍，最低可砍到</p>
                    <p class="text-danger fw-bold" style="font-size: 2.5rem;">¥<?= number_format($bargain['min_price'], 2) ?></p>
                    <form method="post">
                        <button type="submit" name="start_bargain" class="btn btn-danger btn-lg px-5">
                            <i class="bi bi-scissors"></i> 发起砍价
                        </button>
                    </form>
                </div>
            </div>

            <?php else: ?>
            <!-- 已发起：显示进度 -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-danger text-white d-flex justify-content-between">
                    <strong>🔪 砍价进度</strong>
                    <span><?= $myOrder['status'] === 'done' ? '<span class="badge bg-success">已完成</span>' : '<span class="badge bg-warning text-dark">砍价中</span>' ?></span>
                </div>
                <div class="card-body">
                    <!-- 进度条 -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <small>原价 ¥<?= number_format($bargain['original_price'], 0) ?></small>
                            <small class="text-danger fw-bold">当前 ¥<?= number_format($myOrder['current_price'], 2) ?></small>
                            <small>底价 ¥<?= number_format($bargain['min_price'], 0) ?></small>
                        </div>
                        <div class="progress" style="height: 20px;">
                            <div class="progress-bar bg-danger progress-bar-striped progress-bar-animated"
                                 style="width: <?= $progress ?>%;">
                                <?= $progress ?>%
                            </div>
                        </div>
                    </div>

                    <!-- 帮砍入口 -->
                    <?php if ($myOrder['status'] === 'bargaining'): ?>
                    <div class="share-help text-center p-3 bg-light rounded mb-3">
                        <p class="mb-2 fw-bold">邀请好友帮砍</p>
                        <div class="input-group mb-2">
                            <input type="text" class="form-control form-control-sm" readonly
                                   value="http://localhost/flower-system/modules/bargain/detail.php?id=<?= $id ?>&help=<?= $myOrder['id'] ?>"
                                   id="shareLink" onclick="this.select()">
                            <button class="btn btn-outline-secondary btn-sm" onclick="navigator.clipboard.writeText(document.getElementById('shareLink').value);alert('链接已复制！发送给好友来帮砍吧')">
                                复制链接
                            </button>
                        </div>
                        <small class="text-muted">好友打开链接即可帮你砍掉 ¥<?= number_format($bargain['min_cut'], 0) ?>~¥<?= number_format($bargain['max_cut'], 0) ?> </small>
                    </div>
                    <?php endif; ?>

                    <!-- 砍到底价 → 下单 -->
                    <?php if ($myOrder['status'] === 'done'): ?>
                    <a href="checkout.php?order_id=<?= $myOrder['id'] ?>" class="btn btn-danger btn-lg w-100 mb-3">
                        <i class="bi bi-bag-check"></i> 以 ¥<?= number_format($myOrder['current_price'], 2) ?> 下单购买
                    </a>
                    <?php endif; ?>

                    <!-- 过期提示 -->
                    <?php if ($myOrder['status'] === 'bargaining'): ?>
                    <?php $remaining = strtotime($myOrder['expired_at']) - time(); ?>
                    <p class="text-center mb-0 <?= $remaining < 3600 ? 'text-danger' : 'text-muted' ?> small">
                        <?php if ($remaining > 0): ?>
                        ⏰ 剩余 <?= floor($remaining / 3600) ?>小时<?= floor(($remaining % 3600) / 60) ?>分钟
                        <?php else: ?>
                        ⏰ 已过期
                        <?php endif; ?>
                    </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 帮砍记录 -->
            <div class="card shadow-sm">
                <div class="card-header"><strong>👥 帮砍记录</strong></div>
                <div class="card-body p-0">
                    <?php if (empty($helpers)): ?>
                    <p class="text-center text-muted py-4 mb-0">还没有好友帮你砍价，快分享链接吧！</p>
                    <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($helpers as $h): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='32' height='32'%3E%3Ccircle cx='16' cy='16' r='16' fill='%23e63946'/%3E%3Ctext x='16' y='21' text-anchor='middle' fill='white' font-size='14'%3E👤%3C/text%3E%3C/svg%3E"
                                     class="me-2 rounded-circle" width="32" height="32" alt="">
                                <strong><?= h($h['username']) ?></strong>
                            </div>
                            <div class="text-success fw-bold">
                                砍掉 ¥<?= number_format($h['cut_amount'], 2) ?>
                                <small class="text-muted ms-2"><?= h($h['created_at']) ?></small>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
