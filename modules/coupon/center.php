<?php
/**
 * 领券中心 — 浏览和领取优惠券
 */
require_once __DIR__ . '/../../includes/header.php';
requireLogin();

$pdo = getDB();
$userId = $_SESSION['user_id'];
$today = date('Y-m-d');
$flash = getMessage();

// 可领优惠券（启用中、有效期内、未领完）
$stmt = $pdo->prepare("SELECT * FROM coupons WHERE status = 'on' AND start_date <= ? AND end_date >= ? AND used_count < total_count ORDER BY id DESC");
$stmt->execute([$today, $today]);
$available = $stmt->fetchAll();

// 用户已领的优惠券
$stmt = $pdo->prepare('SELECT uc.*, c.title, c.type, c.value, c.min_amount, c.max_discount, c.end_date, c.code
                       FROM user_coupons uc JOIN coupons c ON uc.coupon_id = c.id
                       WHERE uc.user_id = ? ORDER BY uc.claimed_at DESC');
$stmt->execute([$userId]);
$myCoupons = $stmt->fetchAll();

// 标记已过期的
foreach ($myCoupons as $mc) {
    if ($mc['status'] === 'unused' && $mc['end_date'] < $today) {
        $pdo->prepare("UPDATE user_coupons SET status = 'expired' WHERE id = ?")->execute([$mc['id']]);
        $mc['status'] = 'expired';
    }
}
// 重新查询
$stmt->execute([$userId]);
$myCoupons = $stmt->fetchAll();
?>

<div class="container">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/flower-system/index.php">首页</a></li>
            <li class="breadcrumb-item active">领券中心</li>
        </ol>
    </nav>

    <h3 class="mb-4">🎫 领券中心</h3>

    <!-- 可领优惠券 -->
    <h5 class="mb-3"><i class="bi bi-ticket-perforated"></i> 可领取的优惠券</h5>
    <?php if (empty($available)): ?>
    <div class="text-center py-4 text-muted"><p>暂无可用优惠券，敬请期待~</p></div>
    <?php else: ?>
    <div class="row mb-5">
        <?php foreach ($available as $c):
            // 检查用户是否已领取
            $stmt = $pdo->prepare('SELECT id FROM user_coupons WHERE user_id = ? AND coupon_id = ?');
            $stmt->execute([$userId, $c['id']]);
            $alreadyClaimed = (bool)$stmt->fetch();

            $badgeCls = $c['type'] === 'fixed' ? 'bg-danger' : 'bg-warning text-dark';
            $desc = $c['type'] === 'fixed'
                ? '满' . number_format($c['min_amount'], 0) . '减' . number_format($c['value'], 0)
                : number_format($c['value'], 0) . '折';
            if ($c['type'] === 'percent' && $c['max_discount'] > 0) {
                $desc .= ' (最高减¥' . number_format($c['max_discount'], 0) . ')';
            }
        ?>
        <div class="col-md-4 col-sm-6 mb-3">
            <div class="card coupon-card shadow-sm h-100 <?= $alreadyClaimed ? 'opacity-50' : '' ?>">
                <div class="card-body text-center">
                    <div class="coupon-badge mb-2">
                        <span class="badge <?= $badgeCls ?> fs-6 px-3 py-2">
                            <?= $c['type'] === 'fixed' ? '满减券' : '折扣券' ?>
                        </span>
                    </div>
                    <div class="coupon-value mb-2">
                        <span class="text-danger fw-bold" style="font-size: 2rem;">
                            <?= $c['type'] === 'fixed' ? '¥' . number_format($c['value'], 0) : number_format($c['value'], 0) . '%' ?>
                        </span>
                    </div>
                    <h6><?= h($c['title']) ?></h6>
                    <p class="text-muted small mb-1"><?= $desc ?></p>
                    <?php if ($c['min_amount'] > 0): ?>
                    <p class="text-muted small mb-1">满 ¥<?= number_format($c['min_amount'], 0) ?> 可用</p>
                    <?php endif; ?>
                    <p class="text-muted small mb-2">
                        <?= $c['start_date'] ?> ~ <?= $c['end_date'] ?><br>
                        剩余 <?= $c['total_count'] - $c['used_count'] ?> / <?= $c['total_count'] ?>
                    </p>
                    <?php if ($alreadyClaimed): ?>
                    <button class="btn btn-secondary btn-sm" disabled>已领取</button>
                    <?php else: ?>
                    <a href="claim.php?coupon_id=<?= $c['id'] ?>" class="btn btn-danger btn-sm"
                       onclick="return confirm('确认领取「<?= h($c['title']) ?>」？')">
                        立即领取
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- 我的优惠券 -->
    <h5 class="mb-3"><i class="bi bi-wallet2"></i> 我的优惠券 (<?= count($myCoupons) ?>)</h5>
    <?php if (empty($myCoupons)): ?>
    <div class="text-center py-4 text-muted"><p>还没有优惠券，快去领取吧~</p></div>
    <?php else: ?>
    <div class="row">
        <?php foreach ($myCoupons as $mc):
            $statusCls = [
                'unused'  => 'border-success',
                'used'    => 'border-secondary opacity-50',
                'expired' => 'border-danger opacity-50',
            ];
            $statusText = ['unused' => '可使用', 'used' => '已使用', 'expired' => '已过期'];
            $statusClr = ['unused' => 'text-success', 'used' => 'text-muted', 'expired' => 'text-danger'];
        ?>
        <div class="col-md-4 col-sm-6 mb-3">
            <div class="card coupon-card border-2 <?= $statusCls[$mc['status']] ?> h-100">
                <div class="card-body text-center">
                    <span class="badge <?= $mc['status']==='unused' ? 'bg-success' : ($mc['status']==='expired' ? 'bg-danger' : 'bg-secondary') ?> mb-2">
                        <?= $statusText[$mc['status']] ?>
                    </span>
                    <div class="coupon-value mb-1">
                        <span class="fw-bold <?= $statusClr[$mc['status']] ?>" style="font-size: 1.8rem;">
                            <?= $mc['type'] === 'fixed' ? '¥' . number_format($mc['value'], 0) : number_format($mc['value'], 0) . '%' ?>
                        </span>
                    </div>
                    <h6><?= h($mc['title']) ?></h6>
                    <?php if ($mc['min_amount'] > 0): ?>
                    <p class="text-muted small mb-1">满 ¥<?= number_format($mc['min_amount'], 0) ?> 可用</p>
                    <?php endif; ?>
                    <p class="text-muted small mb-1">有效期至 <?= $mc['end_date'] ?></p>
                    <?php if ($mc['used_at']): ?>
                    <p class="text-muted small">使用时间：<?= $mc['used_at'] ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
