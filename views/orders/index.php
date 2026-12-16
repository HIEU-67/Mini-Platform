<div class="page-head">
    <h1>Đơn hàng của tôi</h1>
    <a href="<?= View::e(View::url('/')) ?>" class="btn btn-outline btn-sm">+ Mua thêm sản phẩm</a>
</div>

<?php if ($orders === []): ?>
    <div class="card empty-state">
        <p>Bạn chưa có đơn hàng nào.</p>
        <a href="<?= View::e(View::url('/')) ?>" class="btn btn-primary">Bắt đầu mua sắm</a>
    </div>
<?php else: ?>
    <div class="card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Ngày đặt</th>
                        <th>Số lượng</th>
                        <th>Thanh toán</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <?php $meta = ORDER_STATUS_META[$order['status']] ?? ['label' => $order['status'], 'badge' => 'badge-info']; ?>
                        <tr>
                            <td class="font-semibold"><?= View::e($order['order_code']) ?></td>
                            <td><?= View::e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></td>
                            <td><?= (int) $order['total_items'] ?> sp</td>
                            <td><?= View::e(PAYMENT_METHODS[$order['payment_method']]['label'] ?? $order['payment_method']) ?></td>
                            <td class="font-semibold"><?= View::e(View::formatVnd($order['total_amount'])) ?></td>
                            <td>
                                <span class="badge <?= View::e($meta['badge']) ?>">
                                    <?= View::e($meta['label']) ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?= View::e(View::url('/orders/show?id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm">
                                    Theo dõi &rarr;
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
