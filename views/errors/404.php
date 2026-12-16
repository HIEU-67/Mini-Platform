<div class="card empty-state">
    <h1>404 - Không tìm thấy trang</h1>
    <p class="muted">Đường dẫn <code><?= View::e($path ?? '') ?></code> không tồn tại.</p>
    <a href="<?= View::e(View::url('/')) ?>" class="btn btn-primary">Về trang chủ</a>
</div>
