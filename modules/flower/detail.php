<?php
/**
 * 鲜花详情
 */
require_once __DIR__ . '/../../includes/header.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) redirect('/flower-system/modules/flower/list.php');

$pdo = getDB();
$stmt = $pdo->prepare('SELECT f.*, c.name AS category_name FROM flowers f JOIN categories c ON f.category_id = c.id WHERE f.id = ? AND f.status = "on"');
$stmt->execute([$id]);
$flower = $stmt->fetch();

if (!$flower) {
    setMessage('error', '鲜花不存在或已下架');
    redirect('/flower-system/modules/flower/list.php');
}

// 同类推荐
$stmt = $pdo->prepare('SELECT id, name, price, sales FROM flowers WHERE category_id = ? AND id != ? AND status = "on" ORDER BY sales DESC LIMIT 4');
$stmt->execute([$flower['category_id'], $id]);
$related = $stmt->fetchAll();
?>

<div class="container">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/flower-system/index.php">首页</a></li>
            <li class="breadcrumb-item"><a href="list.php?category_id=<?= $flower['category_id'] ?>"><?= h($flower['category_name']) ?></a></li>
            <li class="breadcrumb-item active"><?= h($flower['name']) ?></li>
        </ol>
    </nav>

    <div class="row">
        <!-- 商品图片 -->
        <div class="col-md-5 mb-4">
            <div class="flower-detail-img text-center p-5 bg-light rounded shadow-sm">
                <?php
                $emojis = ['🌹','💐','🌸','🌺','🌻','🌷','🥀','💮','🏵️','🌼','🌾','💠','🪷','🎀','💝'];
                $emoji = $emojis[$flower['id'] % count($emojis)];
                ?>
                <span style="font-size: 10rem;"><?= $emoji ?></span>
            </div>
        </div>

        <!-- 商品信息 -->
        <div class="col-md-7">
            <h2><?= h($flower['name']) ?></h2>
            <p class="text-muted">分类：<?= h($flower['category_name']) ?></p>
            <p class="text-danger fw-bold" style="font-size: 2rem;">¥<?= number_format($flower['price'], 2) ?></p>
            <hr>
            <p><?= nl2br(h($flower['description'])) ?></p>
            <div class="mb-3">
                <span class="text-muted">库存：<?= $flower['stock'] ?> 件</span> &nbsp;|&nbsp;
                <span class="text-muted">已售：<?= $flower['sales'] ?> 件</span>
            </div>

            <?php if ($flower['stock'] > 0 && isset($_SESSION['user_id'])): ?>
            <form action="/flower-system/modules/cart/add.php" method="post" class="row g-2 align-items-center">
                <input type="hidden" name="flower_id" value="<?= $flower['id'] ?>">
                <div class="col-auto">
                    <label class="form-label">数量</label>
                    <input type="number" name="quantity" class="form-control" value="1" min="1" max="<?= $flower['stock'] ?>" style="width: 80px;">
                </div>
                <div class="col-auto">
                    <label class="form-label">&nbsp;</label>
                    <button type="submit" class="btn btn-success btn-lg d-block">
                        <i class="bi bi-cart-plus"></i> 加入购物车
                    </button>
                </div>
            </form>
            <?php elseif ($flower['stock'] <= 0): ?>
            <button class="btn btn-secondary btn-lg" disabled>暂时缺货</button>
            <?php else: ?>
            <a href="/flower-system/modules/user/login.php?redirect=<?= urlencode('/flower-system/modules/flower/detail.php?id=' . $flower['id']) ?>" class="btn btn-success btn-lg">登录后购买</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- 同类推荐 -->
    <?php if ($related): ?>
    <h4 class="mt-5 mb-3">同类推荐</h4>
    <div class="row">
        <?php foreach ($related as $r): ?>
        <div class="col-md-3 col-6 mb-3">
            <div class="card flower-card h-100 shadow-sm">
                <div class="flower-img-wrap">
                    <span class="flower-emoji"><?= $emojis[$r['id'] % count($emojis)] ?></span>
                </div>
                <div class="card-body">
                    <h6 class="card-title text-truncate"><?= h($r['name']) ?></h6>
                    <p class="text-danger fw-bold mb-1">¥<?= number_format($r['price'], 2) ?></p>
                    <p class="text-muted small mb-0">已售 <?= $r['sales'] ?> 件</p>
                    <a href="detail.php?id=<?= $r['id'] ?>" class="btn btn-outline-success btn-sm mt-2 w-100">查看详情</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
