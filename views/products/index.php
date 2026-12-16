<?php $isAdmin = Auth::isAdmin(); ?>
<section class="page-hero">
    <div>
        <h1>Danh mục sản phẩm</h1>
        <?php if ($isAdmin): ?>
            <p class="muted">Đang xem danh mục ở chế độ quản trị viên &mdash; tài khoản quản trị không dùng giỏ hàng.</p>
        <?php else: ?>
            <p class="muted">Chọn sản phẩm bạn yêu thích và trải nghiệm quy trình Checkout 3 bước với kiểm tra tồn kho tức thời.</p>
        <?php endif; ?>
    </div>

    <form action="<?= View::e(View::url('/')) ?>" method="get" class="search-form">
        <input
            type="text"
            name="q"
            value="<?= View::e($search) ?>"
            placeholder="Tìm sản phẩm (bàn phím, chuột, tai nghe...)"
        >
        <button type="submit" class="btn btn-primary">Tìm kiếm</button>
        <?php if ($search !== ''): ?>
            <a href="<?= View::e(View::url('/')) ?>" class="btn btn-outline">Xóa lọc</a>
        <?php endif; ?>
    </form>
</section>

<?php if ($products === []): ?>
    <div class="card empty-state">
        <p>Không tìm thấy sản phẩm phù hợp với từ khóa "<strong><?= View::e($search) ?></strong>".</p>
        <a href="<?= View::e(View::url('/')) ?>" class="btn btn-primary">Xem tất cả sản phẩm</a>
    </div>
<?php else: ?>
    <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <?php $inStock = (int) $product['stock_qty'] > 0; ?>
            <article class="card product-card">
                <a href="<?= View::e(View::url('/products/show?id=' . (int) $product['id'])) ?>" class="product-thumb">
                    <img
                        src="<?= View::e(View::asset($product['image_path'] ?: 'assets/images/product-1.svg')) ?>"
                        alt="<?= View::e($product['name']) ?>"
                    >
                </a>

                <div class="product-body">
                    <div class="product-meta-row">
                        <span class="stock-badge <?= $inStock ? 'in-stock' : 'out-of-stock' ?>">
                            <?= $inStock ? 'Còn ' . (int) $product['stock_qty'] . ' sp' : 'Hết hàng' ?>
                        </span>
                    </div>

                    <h2 class="product-title">
                        <a href="<?= View::e(View::url('/products/show?id=' . (int) $product['id'])) ?>">
                            <?= View::e($product['name']) ?>
                        </a>
                    </h2>

                    <p class="product-desc"><?= View::e($product['description']) ?></p>

                    <div class="product-footer">
                        <span class="product-price"><?= View::e(View::formatVnd($product['price'])) ?></span>

                        <?php if ($isAdmin): ?>
                            <span class="badge badge-info">Chế độ xem trước</span>
                        <?php else: ?>
                            <form action="<?= View::e(View::url('/cart/add')) ?>" method="post" class="add-cart-inline">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                <input type="hidden" name="quantity" value="1">
                                <input type="hidden" name="redirect_to" value="back">
                                <input type="hidden" name="back_path" value="/">
                                <button type="submit" class="btn btn-primary btn-sm" <?= !$inStock ? 'disabled' : '' ?>>
                                    <?= $inStock ? '+ Thêm vào giỏ' : 'Tạm hết' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
