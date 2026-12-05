<?php
/**
 * 我的订单
 */
require_once __DIR__ . '/../../includes/header.php';
requireLogin();

$pdo = getDB();
$userId = $_SESSION['user_id'];
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE user_id = ?');
$stmt->execute([$userId]);
$total = $stmt->fetchColumn();
$totalPages = ceil($total / $perPage);

$stmt = $pdo->prepare('SELECT o.*, d.status AS delivery_status FROM orders o
                       LEFT JOIN delivery d ON o.id = d.order_id
                       WHERE o.user_id = ?
                       ORDER BY o.created_at DESC LIMIT ? OFFSET ?');
$stmt->bindValue(1, $userId, PDO::PARAM_INT);
$stmt->bindValue(2, $perPage, PDO::PARAM_INT);
$stmt->bindValue(3, $offset, PDO::PARAM_INT);
$stmt->execute();
$orders = $stmt->fetchAll();
?>

<div class="container">
    <h3 class="mb-4"><i class="bi bi-receipt"></i> 我的订单</h3>

    <?php if (empty($orders)): ?>
    <div class="text-center py-5">
        <span style="font-size: 5rem;">📋</span>
        <h4 class="text-muted">还没有订单</h4>
        <a href="/flower-system/modules/flower/list.php" class="btn btn-success">去选购鲜花</a>
    </div>
    <?php else: ?>
    <div class="row">
        <?php foreach ($orders as $order): ?>
        <div class="col-12 mb-3">
            <div class="card shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted me-3">订单号：<?= h($order['order_no']) ?></span>
                        <span class="text-muted"><?= h($order['created_at']) ?></span>
                    </div>
                    <div>
                        <?= orderStatusLabel($order['status']) ?>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-4">
                            <p class="mb-1"><strong>收花人：</strong><?= h($order['receiver_name']) ?></p>
                            <p class="mb-1"><strong>电话：</strong><?= h($order['receiver_phone']) ?></p>
                            <p class="mb-1"><strong>地址：</strong><?= h($order['delivery_address']) ?></p>
                            <p class="mb-0"><strong>配送日期：</strong><?= h($order['delivery_date']) ?> <?= h($order['delivery_time']) ?></p>
                        </div>
                        <div class="col-md-4">
                            <p class="mb-1"><strong>金额：</strong><span class="text-danger fw-bold fs-5">¥<?= number_format($order['total_amount'], 2) ?></span></p>
                            <?php if ($order['note']): ?>
                            <p class="mb-0 text-muted"><small>留言：<?= h($order['note']) ?></small></p>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-4 text-md-end mt-2 mt-md-0">
                            <a href="detail.php?id=<?= $order['id'] ?>" class="btn btn-outline-success btn-sm">订单详情</a>
                            <?php if ($order['status'] === 'pending'): ?>
                            <a href="cancel.php?id=<?= $order['id'] ?>" class="btn btn-outline-danger btn-sm"
                               onclick="return confirm('确定取消此订单吗？')">取消订单</a>
                            <?php endif; ?>
                            <?php if (in_array($order['status'], ['paid', 'shipped'])): ?>
                            <a href="/flower-system/modules/delivery/track.php?order_id=<?= $order['id'] ?>" class="btn btn-outline-primary btn-sm">
                                查看配送
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- 分页 -->
    <?php if ($totalPages > 1): ?>
    <nav>
        <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
            </li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
