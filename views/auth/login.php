<div class="auth-wrapper">
    <div class="card auth-card">
        <h1>Đăng nhập</h1>
        <p class="muted">Đăng nhập để đặt hàng đa bước, theo dõi đơn hàng hoặc quản trị hệ thống.</p>

        <form action="<?= View::e(View::url('/login')) ?>" method="post" class="form-stack">
            <?= Csrf::field() ?>

            <div class="form-group">
                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= View::e($email ?? '') ?>"
                    placeholder="vd: customer@miniplatform.local"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">
                <label for="password">Mật khẩu</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Nhập mật khẩu"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary btn-block">Đăng nhập</button>
        </form>

        <div class="auth-footer">
            Chưa có tài khoản? <a href="<?= View::e(View::url('/register')) ?>">Đăng ký tài khoản khách hàng</a>
        </div>

        <div class="demo-accounts-box">
            <strong>Tài khoản demo (trong seed.sql):</strong>
            <ul>
                <li><strong>Customer:</strong> <code>customer@miniplatform.local</code> / <code>Customer@123</code></li>
                <li><strong>Admin:</strong> <code>admin@miniplatform.local</code> / <code>Admin@123</code></li>
            </ul>
        </div>
    </div>
</div>
