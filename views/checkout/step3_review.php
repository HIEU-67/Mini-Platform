<h1>Thanh toán đơn hàng</h1>
<?php require VIEW_PATH . '/checkout/_wizard_steps.php'; ?>

<div class="checkout-layout">
    <div class="card">
        <h2>Bước 3: Xem lại thông tin &amp; Xác nhận đặt hàng</h2>
        <p class="muted">Khi bạn nhấn Đặt hàng, hệ thống sẽ kiểm tra tồn kho và tạo đơn hàng trong một PDO Transaction an toàn.</p>

        <div class="review-grid">
            <div class="review-box">
                <div class="review-head">
                    <h3>Thông tin giao hàng</h3>
                    <a href="<?= View::e(View::url('/checkout/step-1')) ?>" class="text-sm">Chỉnh sửa</a>
                </div>
                <p><strong>Người nhận:</strong> <?= View::e($shipping['customer_name']) ?></p>
                <p><strong>Số điện thoại:</strong> <?= View::e($shipping['customer_phone']) ?></p>
                <p><strong>Địa chỉ:</strong> <?= View::e($shipping['shipping_address']) ?></p>
                <?php if (!empty($shipping['note'])): ?>
                    <p><strong>Ghi chú:</strong> <?= View::e($shipping['note']) ?></p>
                <?php endif; ?>
            </div>

            <div class="review-box">
                <div class="review-head">
                    <h3>Phương thức thanh toán</h3>
                    <a href="<?= View::e(View::url('/checkout/step-2')) ?>" class="text-sm">Thay đổi</a>
                </div>
                <p><strong><?= View::e(PAYMENT_METHODS[$paymentMethod]['label']) ?></strong></p>
                <p class="muted text-sm"><?= View::e(PAYMENT_METHODS[$paymentMethod]['description']) ?></p>
            </div>
        </div>

        <h3 class="mt-20">Danh sách sản phẩm</h3>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Đơn giá</th>
                        <th>Số lượng</th>
                        <th>Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart['items'] as $item): ?>
                        <tr>
                            <td><?= View::e($item['product']['name']) ?></td>
                            <td><?= View::e(View::formatVnd($item['product']['price'])) ?></td>
                            <td><?= (int) $item['quantity'] ?></td>
                            <td class="font-semibold"><?= View::e(View::formatVnd($item['subtotal'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <form action="<?= View::e(View::url('/checkout/place-order')) ?>" method="post" class="wizard-actions mt-20" data-disable-on-submit>
            <?= Csrf::field() ?>
            <a href="<?= View::e(View::url('/checkout/step-2')) ?>" class="btn btn-outline">&larr; Quay lại Bước 2</a>
            <button type="submit" class="btn btn-success btn-lg">Xác nhận Đặt hàng (<?= View::e(View::formatVnd($cart['total_amount'])) ?>)</button>
        </form>
    </div>

    <aside class="card checkout-sidebar">
        <h3>Tổng kết đơn hàng</h3>
        <div class="sidebar-row">
            <span>Số lượng sản phẩm</span>
            <span><?= (int) $cart['total_qty'] ?></span>
        </div>
        <div class="sidebar-row">
            <span>Phí vận chuyển</span>
            <span>Miễn phí</span>
        </div>
        <div class="sidebar-total">
            <span>Thành tiền</span>
            <strong><?= View::e(View::formatVnd($cart['total_amount'])) ?></strong>
        </div>
    </aside>
</div>
