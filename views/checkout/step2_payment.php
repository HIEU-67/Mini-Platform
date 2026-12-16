<h1>Thanh toán đơn hàng</h1>
<?php require VIEW_PATH . '/checkout/_wizard_steps.php'; ?>

<div class="checkout-layout">
    <div class="card">
        <h2>Bước 2: Chọn phương thức thanh toán</h2>
        <p class="muted">Lựa chọn hình thức thanh toán phù hợp với bạn.</p>

        <form action="<?= View::e(View::url('/checkout/step-2')) ?>" method="post" class="form-stack">
            <?= Csrf::field() ?>

            <div class="payment-options">
                <?php foreach (PAYMENT_METHODS as $key => $method): ?>
                    <label class="payment-card">
                        <input
                            type="radio"
                            name="payment_method"
                            value="<?= View::e($key) ?>"
                            <?= $selectedMethod === $key ? 'checked' : '' ?>
                            required
                        >
                        <div>
                            <div class="payment-title"><?= View::e($method['label']) ?></div>
                            <div class="muted text-sm"><?= View::e($method['description']) ?></div>
                        </div>
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="wizard-actions">
                <a href="<?= View::e(View::url('/checkout/step-1')) ?>" class="btn btn-outline">&larr; Quay lại Bước 1</a>
                <button type="submit" class="btn btn-primary">Tiếp tục: Xem lại &amp; Đặt hàng &rarr;</button>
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
