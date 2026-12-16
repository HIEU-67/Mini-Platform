<div class="page-head">
    <div>
        <h1>Quản lý đơn hàng (Admin)</h1>
        <p class="muted">Chuyển bước đơn hàng hợp lệ theo quy trình và tự động hoàn tồn kho khi hủy trước bước giao hàng.</p>
    </div>
</div>

<div class="filter-tabs">
    <a href="<?= View::e(View::url('/admin/orders')) ?>" class="filter-tab <?= $statusFilter === '' ? 'is-active' : '' ?>">
        Tất cả (<?= (int) ($statusCounts['all'] ?? 0) ?>)
    </a>
    <?php foreach (ORDER_STATUS_META as $statusKey => $meta): ?>
        <a
            href="<?= View::e(View::url('/admin/orders?status=' . urlencode($statusKey))) ?>"
            class="filter-tab <?= $statusFilter === $statusKey ? 'is-active' : '' ?>"
        >
            <?= View::e($meta['label']) ?> (<?= (int) ($statusCounts[$statusKey] ?? 0) ?>)
        </a>
    <?php endforeach; ?>
</div>

<?php if ($orders === []): ?>
    <div class="card empty-state">
        <p>Không có đơn hàng nào trong bộ lọc này.</p>
    </div>
<?php else: ?>
    <div class="card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th>Ngày đặt</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th>Thao tác nhanh</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <?php
                        $status = $order['status'];
                        $meta = ORDER_STATUS_META[$status] ?? ['label' => $status, 'badge' => 'badge-info'];
                        $nextStatus = ORDER_NEXT_STATUS[$status] ?? null;
                        $canCancel = in_array($status, ORDER_CANCELLABLE_STATUSES, true);
                        ?>
                        <tr>
                            <td>
                                <a href="<?= View::e(View::url('/admin/orders/show?id=' . (int) $order['id'])) ?>" class="font-semibold">
                                    <?= View::e($order['order_code']) ?>
                                </a>
                                <div class="muted text-sm"><?= (int) $order['total_items'] ?> sản phẩm</div>
                            </td>
                            <td>
                                <div class="font-semibold"><?= View::e($order['customer_name']) ?></div>
                                <div class="muted text-sm"><?= View::e($order['customer_phone']) ?></div>
                            </td>
                            <td><?= View::e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></td>
                            <td class="font-semibold"><?= View::e(View::formatVnd($order['total_amount'])) ?></td>
                            <td>
                                <span class="badge <?= View::e($meta['badge']) ?>">
                                    <?= View::e($meta['label']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="admin-inline-actions">
                                    <a href="<?= View::e(View::url('/admin/orders/show?id=' . (int) $order['id'])) ?>" class="btn btn-outline btn-sm">Chi tiết</a>

                                    <?php if ($nextStatus !== null): ?>
                                        <form action="<?= View::e(View::url('/admin/orders/advance')) ?>" method="post" class="inline-form">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                            <input type="hidden" name="redirect_to" value="index">
                                            <button type="submit" class="btn btn-primary btn-sm">
                                                &rarr; <?= View::e(ORDER_STATUS_META[$nextStatus]['label']) ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($canCancel): ?>
                                        <form action="<?= View::e(View::url('/admin/orders/cancel')) ?>" method="post" class="inline-form">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                            <input type="hidden" name="redirect_to" value="index">
                                            <button
                                                type="submit"
                                                class="btn btn-danger-outline btn-sm"
                                                data-confirm="Hủy đơn <?= View::e($order['order_code']) ?> và hoàn lại tồn kho?"
                                            >Hủy đơn</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
