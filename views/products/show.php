<div class="breadcrumb">
    <a href="<?= View::e(View::url('/')) ?>">&larr; Quay lại danh sách sản phẩm</a>
</div>

<?php
$inStock = (int) $product['stock_qty'] > 0;
$isAdmin = Auth::isAdmin();
?>

<div class="card product-detail">
    <div class="product-detail-media">
        <img
            src="<?= View::e(View::asset($product['image_path'] ?: 'assets/images/product-1.svg')) ?>"
            alt="<?= View::e($product['name']) ?>"
        >
    </div>

    <div class="product-detail-info">
        <span class="stock-badge <?= $inStock ? 'in-stock' : 'out-of-stock' ?>">
            <?= $inStock ? 'Còn hàng: ' . (int) $product['stock_qty'] . ' sản phẩm' : 'Đã hết hàng' ?>
        </span>

        <h1><?= View::e($product['name']) ?></h1>
        <div class="detail-price"><?= View::e(View::formatVnd($product['price'])) ?></div>
        <p class="detail-desc"><?= nl2br(View::e($product['description'])) ?></p>

        <?php if ($isAdmin): ?>
            <div class="alert alert-info">
                <strong>Chế độ xem trước (Admin):</strong> Tài khoản quản trị không dùng giỏ hàng hoặc đặt đơn hàng.
                <a href="<?= View::e(View::url('/admin/orders')) ?>" class="font-semibold">Đi tới Quản lý đơn hàng &rarr;</a>
            </div>
        <?php else: ?>
            <form action="<?= View::e(View::url('/cart/add')) ?>" method="post" class="detail-cart-form">
                <?= Csrf::field() ?>
                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">

                <div class="qty-group">
                    <label for="qty">Số lượng:</label>
                    <input
                        type="number"
                        id="qty"
                        name="quantity"
                        value="1"
                        min="1"
                        max="<?= max(1, (int) $product['stock_qty']) ?>"
                        <?= !$inStock ? 'disabled' : '' ?>
                    >
                </div>

                <button type="submit" class="btn btn-primary" <?= !$inStock ? 'disabled' : '' ?>>
                    <?= $inStock ? 'Thêm vào giỏ hàng' : 'Hết hàng' ?>
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>
