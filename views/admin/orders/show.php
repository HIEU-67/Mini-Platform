<?php
$status = $order['status'];
$nextStatus = ORDER_NEXT_STATUS[$status] ?? null;
$canCancel = in_array($status, ORDER_CANCELLABLE_STATUSES, true);
?>

<div class="page-head">
    <div>
        <h1>Quản trị đơn hàng #<?= View::e($order['order_code']) ?></h1>
        <p class="muted">Tài khoản đặt hàng: <?= View::e($order['account_name']) ?> (<?= View::e($order['account_email']) ?>)</p>
    </div>
    <a href="<?= View::e(View::url('/admin/orders')) ?>" class="btn btn-outline btn-sm">&larr; Danh sách đơn hàng</a>
</div>

<div class="card admin-action-panel">
    <h3>Điều phối trạng thái đơn hàng</h3>

    <?php if ($nextStatus === null && !$canCancel): ?>
        <p class="muted">
            Đơn hàng hiện đang ở trạng thái cuối (<strong><?= View::e(ORDER_STATUS_META[$status]['label'] ?? $status) ?></strong>). Không còn thao tác chuyển bước.
        </p>
    <?php else: ?>
        <div class="admin-action-forms">
            <?php if ($nextStatus !== null): ?>
                <form action="<?= View::e(View::url('/admin/orders/advance')) ?>" method="post" class="action-box">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                    <input type="hidden" name="redirect_to" value="show">

                    <label for="advance-note" class="font-semibold">
                        Chuyển bước tiếp theo: <?= View::e(ORDER_STATUS_META[$status]['label']) ?> &rarr; <?= View::e(ORDER_STATUS_META[$nextStatus]['label']) ?>
                    </label>
                    <input type="text" id="advance-note" name="note" placeholder="Ghi chú log (tùy chọn)...">
                    <button type="submit" class="btn btn-primary">
                        Chuyển sang "<?= View::e(ORDER_STATUS_META[$nextStatus]['label']) ?>"
                    </button>
                </form>
            <?php endif; ?>

            <?php if ($canCancel): ?>
                <form action="<?= View::e(View::url('/admin/orders/cancel')) ?>" method="post" class="action-box action-box-danger">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                    <input type="hidden" name="redirect_to" value="show">

                    <label for="cancel-note" class="font-semibold text-danger">
                        Hủy đơn hàng (Trước bước Giao hàng &mdash; Tự động hoàn tồn kho)
                    </label>
                    <input type="text" id="cancel-note" name="note" placeholder="Lý do hủy đơn (tùy chọn)...">
                    <button
                        type="submit"
                        class="btn btn-danger"
                        data-confirm="Xác nhận hủy đơn #<?= View::e($order['order_code']) ?> và hoàn lại tồn kho cho toàn bộ sản phẩm?"
                    >Hủy đơn &amp; Hoàn tồn kho</button>
                </form>
            <?php else: ?>
                <div class="action-box action-box-muted">
                    <strong>Không thể hủy đơn</strong>
                    <p class="muted text-sm">Đơn hàng đã chuyển sang bước giao hàng (<code><?= View::e($status) ?></code>) nên không áp dụng hủy hoàn kho.</p>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php require VIEW_PATH . '/orders/_stepper_and_logs.php'; ?>
