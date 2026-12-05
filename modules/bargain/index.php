<?php
/**
 * 砍价专区 — 活动列表
 */
require_once __DIR__ . '/../../includes/header.php';

$today = date('Y-m-d');
$pdo = getDB();

$stmt = $pdo->prepare("SELECT b.*, f.name AS flower_name,
    (SELECT COUNT(*) FROM bargain_orders WHERE bargain_id = b.id) AS bargain_count
    FROM bargains b JOIN flowers f ON b.flower_id = f.id
    WHERE b.status = 'on' AND b.start_date <= ? AND b.end_date >= ?
    ORDER BY b.id DESC");
$stmt->execute([$today, $today]);
$bargains = $stmt->fetchAll();
?>

<div class="container">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/flower-system/index.php">首页</a></li>
            <li class="breadcrumb-item active">砍价专区</li>
        </ol>
    </nav>

    <!-- 头部横幅 -->
    <div class="bargain-hero rounded-3 p-5 mb-4 text-white text-center" style="background: linear-gradient(135deg, #e63946, #f77f00);">
        <h2 class="fw-bold">⚡ 好友帮砍，价格你定</h2>
        <p class="lead mb-0">选好心仪的鲜花，邀请好友帮忙砍价，砍到满意就下单！</p>
    </div>

    <?php if (empty($bargains)): ?>
    <div class="text-center py-5">
        <span style="font-size: 4rem;">🪓</span>
        <h4 class="text-muted">暂无砍价活动，敬请期待~</h4>
    </div>
    <?php else: ?>
    <div class="row">
        <?php foreach ($bargains as $b):
            $cutPercent = round(($b['original_price'] - $b['min_price']) / $b['original_price'] * 100);
            $emojis = ['🌹','💐','🌸','🌺','🌻','🌷','🥀','💮','🏵️','🌼','🌾','💠','🪷','🎀','💝'];
            $emoji = $emojis[$b['flower_id'] % count($emojis)];
        ?>
        <div class="col-md-4 col-sm-6 mb-4">
            <div class="card bargain-card h-100 shadow-sm border-danger">
                <div class="card-body">
                    <div class="text-center mb-3">
                        <span style="font-size: 4rem;"><?= $emoji ?></span>
                    </div>
                    <div class="bargain-tag mb-2">
                        <span class="badge bg-danger">可砍<?= $cutPercent ?>%</span>
                        <span class="badge bg-warning text-dark ms-1">已有<?= $b['bargain_count'] ?>人发起</span>
                    </div>
                    <h5 class="card-title"><?= h($b['title']) ?></h5>
                    <p class="text-muted"><?= h($b['flower_name']) ?></p>
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="text-muted text-decoration-line-through">¥<?= number_format($b['original_price'], 2) ?></span>
                        <span class="text-danger fw-bold fs-4">¥<?= number_format($b['min_price'], 2) ?>起</span>
                    </div>
                    <div class="bargain-info small text-muted mb-3">
                        <span>每次砍 ¥<?= number_format($b['min_cut'], 0) ?>~¥<?= number_format($b['max_cut'], 0) ?></span>
                        <span class="mx-2">|</span>
                        <span>最多 <?= $b['helper_limit'] ?> 人帮砍</span>
                        <br>
                        <span>有效期：<?= $b['start_date'] ?> ~ <?= $b['end_date'] ?></span>
                    </div>
                    <a href="detail.php?id=<?= $b['id'] ?>" class="btn btn-danger w-100">
                        <i class="bi bi-scissors"></i> 去砍价
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
