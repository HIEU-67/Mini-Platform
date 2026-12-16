<div class="page-head">
    <h1>Theo dõi đơn hàng #<?= View::e($order['order_code']) ?></h1>
    <a href="<?= View::e(View::url('/orders')) ?>" class="btn btn-outline btn-sm">&larr; Danh sách đơn hàng</a>
</div>

<?php require VIEW_PATH . '/orders/_stepper_and_logs.php'; ?>
