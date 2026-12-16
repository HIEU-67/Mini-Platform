<div class="page-head">
    <h1>Giỏ hàng của bạn</h1>
    <a href="<?= View::e(View::url('/')) ?>" class="btn btn-outline btn-sm">&larr; Tiếp tục mua sắm</a>
</div>

<?php if ($cart['items'] === []): ?>
    <div class="card empty-state">
        <p>Giỏ hàng của bạn đang trống.</p>
        <a href="<?= View::e(View::url('/')) ?>" class="btn btn-primary">Khám phá sản phẩm</a>
    </div>
<?php else: ?>
    <div class="card">
        <form action="<?= View::e(View::url('/cart/update')) ?>" method="post">
            <?= Csrf::field() ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Sản phẩm</th>
                            <th>Đơn giá</th>
                            <th>Số lượng</th>
                            <th>Tạm tính</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart['items'] as $item): ?>
                            <?php $product = $item['product']; ?>
                            <tr>
                                <td>
                                    <div class="table-product">
                                        <img src="<?= View::e(View::asset($product['image_path'] ?: 'assets/images/product-1.svg')) ?>" alt="">
                                        <div>
                                            <a href="<?= View::e(View::url('/products/show?id=' . (int) $product['id'])) ?>" class="font-semibold">
                                                <?= View::e($product['name']) ?>
                                            </a>
                                            <div class="muted text-sm">Kho còn: <?= (int) $product['stock_qty'] ?></div>
                                            <?php if ($item['exceeds_stock']): ?>
                                                <div class="text-danger text-sm">Số lượng vượt quá tồn kho hiện có!</div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><?= View::e(View::formatVnd($product['price'])) ?></td>
                                <td>
                                    <input
                                        type="number"
                                        name="quantities[<?= (int) $product['id'] ?>]"
                                        value="<?= (int) $item['quantity'] ?>"
                                        min="0"
                                        max="<?= max(1, (int) $product['stock_qty']) ?>"
                                        class="qty-input"
                                    >
                                </td>
                                <td class="font-semibold"><?= View::e(View::formatVnd($item['subtotal'])) ?></td>
                                <td>
                                    <button
                                        type="submit"
                                        form="remove-item-<?= (int) $product['id'] ?>"
                                        class="btn btn-danger-outline btn-sm"
                                    >Xóa</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="cart-actions-bar">
                <div class="cart-left-actions">
                    <button type="submit" class="btn btn-outline">Cập nhật giỏ hàng</button>
                    <button type="submit" form="clear-cart-form" class="btn btn-danger-outline" data-confirm="Bạn chắc chắn muốn xóa toàn bộ giỏ hàng?">Xóa tất cả</button>
                </div>

                <div class="cart-summary-box">
                    <div class="summary-total">
                        <span>Tổng cộng (<?= (int) $cart['total_qty'] ?> sp):</span>
                        <strong><?= View::e(View::formatVnd($cart['total_amount'])) ?></strong>
                    </div>
                    <a href="<?= View::e(View::url('/checkout/step-1')) ?>" class="btn btn-primary">
                        Tiến hành đặt hàng (3 bước) &rarr;
                    </a>
                </div>
            </div>
        </form>

        <?php foreach ($cart['items'] as $item): ?>
            <form id="remove-item-<?= (int) $item['product']['id'] ?>" action="<?= View::e(View::url('/cart/remove')) ?>" method="post" class="hidden-form">
                <?= Csrf::field() ?>
                <input type="hidden" name="product_id" value="<?= (int) $item['product']['id'] ?>">
            </form>
        <?php endforeach; ?>

        <form id="clear-cart-form" action="<?= View::e(View::url('/cart/clear')) ?>" method="post" class="hidden-form">
            <?= Csrf::field() ?>
        </form>
    </div>
<?php endif; ?>
