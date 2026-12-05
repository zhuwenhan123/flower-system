<?php
/**
 * 购物车
 */
require_once __DIR__ . '/../../includes/header.php';
requireLogin();

$pdo = getDB();
$userId = $_SESSION['user_id'];

// 获取购物车
$stmt = $pdo->prepare('SELECT c.*, f.name, f.price, f.image, f.stock, f.status
                       FROM cart c JOIN flowers f ON c.flower_id = f.id
                       WHERE c.user_id = ?');
$stmt->execute([$userId]);
$items = $stmt->fetchAll();

// 过滤已下架商品
$items = array_filter($items, function($i) { return $i['status'] === 'on'; });

// 计算总价
$total = 0;
foreach ($items as $item) {
    $total += $item['price'] * $item['quantity'];
}
?>

<div class="container">
    <h3 class="mb-4"><i class="bi bi-cart3"></i> 我的购物车</h3>

    <?php if (empty($items)): ?>
    <div class="text-center py-5">
        <span style="font-size: 5rem;">🛒</span>
        <h4 class="text-muted">购物车是空的</h4>
        <a href="/flower-system/modules/flower/list.php" class="btn btn-success">去逛逛</a>
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle shadow-sm">
            <thead class="table-success">
                <tr>
                    <th>鲜花</th>
                    <th>单价</th>
                    <th>数量</th>
                    <th>小计</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $emojis = ['🌹','💐','🌸','🌺','🌻','🌷','🥀','💮','🏵️','🌼','🌾','💠','🪷','🎀','💝'];
                foreach ($items as $item):
                    $emoji = $emojis[$item['flower_id'] % count($emojis)];
                    $subtotal = $item['price'] * $item['quantity'];
                ?>
                <tr>
                    <td>
                        <span style="font-size: 2rem;"><?= $emoji ?></span>
                        <strong><?= h($item['name']) ?></strong>
                    </td>
                    <td>¥<?= number_format($item['price'], 2) ?></td>
                    <td style="width: 150px;">
                        <form action="update.php" method="post" class="input-group input-group-sm">
                            <input type="hidden" name="cart_id" value="<?= $item['id'] ?>">
                            <input type="number" name="quantity" class="form-control"
                                   value="<?= $item['quantity'] ?>" min="1" max="<?= $item['stock'] ?>">
                            <button class="btn btn-outline-secondary" type="submit">更新</button>
                        </form>
                    </td>
                    <td class="text-danger fw-bold">¥<?= number_format($subtotal, 2) ?></td>
                    <td>
                        <a href="remove.php?id=<?= $item['id'] ?>" class="btn btn-outline-danger btn-sm"
                           onclick="return confirm('确定要移除这件商品吗？')">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <tr class="table-light">
                    <td colspan="3" class="text-end fw-bold">合计：</td>
                    <td class="text-danger fw-bold fs-5">¥<?= number_format($total, 2) ?></td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="text-end mt-3">
        <a href="/flower-system/modules/flower/list.php" class="btn btn-outline-secondary">继续选购</a>
        <a href="/flower-system/modules/order/create.php" class="btn btn-success btn-lg ms-2">
            <i class="bi bi-credit-card"></i> 提交订单
        </a>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
