<div class="auth-wrapper">
    <div class="card auth-card">
        <h1>Đăng ký tài khoản</h1>
        <p class="muted">Tạo tài khoản khách hàng mới để mua sắm và theo dõi đơn hàng.</p>

        <form action="<?= View::e(View::url('/register')) ?>" method="post" class="form-stack">
            <?= Csrf::field() ?>

            <div class="form-group">
                <label for="full_name">Họ và tên <span class="req">*</span></label>
                <input type="text" id="full_name" name="full_name" value="<?= View::e($old['full_name'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email <span class="req">*</span></label>
                <input type="email" id="email" name="email" value="<?= View::e($old['email'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="phone">Số điện thoại</label>
                <input type="text" id="phone" name="phone" value="<?= View::e($old['phone'] ?? '') ?>" placeholder="0909xxxxxx">
            </div>

            <div class="form-group">
                <label for="address">Địa chỉ giao hàng mặc định</label>
                <input type="text" id="address" name="address" value="<?= View::e($old['address'] ?? '') ?>">
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="password">Mật khẩu (tối thiểu 6 ký tự) <span class="req">*</span></label>
                    <input type="password" id="password" name="password" minlength="6" required>
                </div>

                <div class="form-group">
                    <label for="password_confirm">Xác nhận mật khẩu <span class="req">*</span></label>
                    <input type="password" id="password_confirm" name="password_confirm" minlength="6" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Tạo tài khoản</button>
        </form>

        <div class="auth-footer">
            Đã có tài khoản? <a href="<?= View::e(View::url('/login')) ?>">Đăng nhập ngay</a>
        </div>
    </div>
</div>
