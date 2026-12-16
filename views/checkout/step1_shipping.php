<h1>Thanh toán đơn hàng</h1>
<?php require VIEW_PATH . '/checkout/_wizard_steps.php'; ?>

<div class="checkout-layout">
    <div class="card">
        <h2>Bước 1: Thông tin giao hàng</h2>
        <p class="muted">Nhập thông tin người nhận để giao hàng chính xác.</p>

        <form action="<?= View::e(View::url('/checkout/step-1')) ?>" method="post" class="form-stack">
            <?= Csrf::field() ?>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="customer_name">Họ tên người nhận <span class="req">*</span></label>
                    <input type="text" id="customer_name" name="customer_name" value="<?= View::e($shipping['customer_name'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="customer_phone">Số điện thoại <span class="req">*</span></label>
                    <input type="text" id="customer_phone" name="customer_phone" value="<?= View::e($shipping['customer_phone'] ?? '') ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="shipping_address">Địa chỉ giao hàng <span class="req">*</span></label>
                <input type="text" id="shipping_address" name="shipping_address" value="<?= View::e($shipping['shipping_address'] ?? '') ?>" placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành phố" required>
            </div>

            <div class="form-group">
                <label for="note">Ghi chú giao hàng (tùy chọn)</label>
                <textarea id="note" name="note" rows="3" placeholder="Ví dụ: Giao trong giờ hành chính, gọi trước khi giao..."><?= View::e($shipping['note'] ?? '') ?></textarea>
            </div>

            <div class="wizard-actions">
                <a href="<?= View::e(View::url('/cart')) ?>" class="btn btn-outline">&larr; Quay lại giỏ hàng</a>
                <button type="submit" class="btn btn-primary">Tiếp tục: Phương thức thanh toán &rarr;</button>
            </div>
        </form>
    </div>

    <aside class="card checkout-sidebar">
        <h3>Tóm tắt giỏ hàng</h3>
        <ul class="mini-item-list">
            <?php foreach ($cart['items'] as $item): ?>
                <li>
                    <span><?= View::e($item['product']['name']) ?> &times; <?= (int) $item['quantity'] ?></span>
                    <strong><?= View::e(View::formatVnd($item['subtotal'])) ?></strong>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="sidebar-total">
            <span>Tổng thanh toán</span>
            <strong><?= View::e(View::formatVnd($cart['total_amount'])) ?></strong>
        </div>
    </aside>
</div>
