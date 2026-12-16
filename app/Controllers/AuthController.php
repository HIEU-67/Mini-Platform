<?php

declare(strict_types=1);

class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            View::redirect(Auth::isAdmin() ? '/admin/orders' : '/');
        }

        View::render('auth/login', [
            'email' => $_SESSION['_old_email'] ?? '',
        ], 'Đăng nhập');
        unset($_SESSION['_old_email']);
    }

    public function login(): void
    {
        Csrf::requireValid('/login');

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $_SESSION['_old_email'] = $email;

        if ($email === '' || $password === '') {
            Flash::set('error', 'Vui lòng nhập đầy đủ email và mật khẩu.');
            View::redirect('/login');
        }

        $user = User::findByEmail($email);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            Flash::set('error', 'Email hoặc mật khẩu không chính xác.');
            View::redirect('/login');
        }

        unset($_SESSION['_old_email']);
        Auth::login($user);

        Flash::set('success', 'Xin chào, ' . $user['full_name'] . '!');
        View::redirect($user['role'] === 'admin' ? '/admin/orders' : '/');
    }

    public function showRegister(): void
    {
        if (Auth::check()) {
            View::redirect('/');
        }

        $old = $_SESSION['_old_register'] ?? [];
        unset($_SESSION['_old_register']);

        View::render('auth/register', ['old' => $old], 'Đăng ký tài khoản');
    }

    public function register(): void
    {
        Csrf::requireValid('/register');

        $data = [
            'full_name'        => trim((string) ($_POST['full_name'] ?? '')),
            'email'            => strtolower(trim((string) ($_POST['email'] ?? ''))),
            'phone'            => trim((string) ($_POST['phone'] ?? '')),
            'address'          => trim((string) ($_POST['address'] ?? '')),
            'password'         => (string) ($_POST['password'] ?? ''),
            'password_confirm' => (string) ($_POST['password_confirm'] ?? ''),
        ];

        $_SESSION['_old_register'] = [
            'full_name' => $data['full_name'],
            'email'     => $data['email'],
            'phone'     => $data['phone'],
            'address'   => $data['address'],
        ];

        if ($data['full_name'] === '' || $data['email'] === '' || $data['password'] === '') {
            Flash::set('error', 'Vui lòng điền đầy đủ họ tên, email và mật khẩu.');
            View::redirect('/register');
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            Flash::set('error', 'Định dạng email không hợp lệ.');
            View::redirect('/register');
        }

        if (mb_strlen($data['password']) < 6) {
            Flash::set('error', 'Mật khẩu phải có ít nhất 6 ký tự.');
            View::redirect('/register');
        }

        if ($data['password'] !== $data['password_confirm']) {
            Flash::set('error', 'Xác nhận mật khẩu không khớp.');
            View::redirect('/register');
        }

        if (User::findByEmail($data['email']) !== null) {
            Flash::set('error', 'Email này đã được đăng ký.');
            View::redirect('/register');
        }

        $newUserId = User::createCustomer($data);
        $user = User::findById($newUserId);
        if ($user) {
            Auth::login($user);
        }

        unset($_SESSION['_old_register']);
        Flash::set('success', 'Đăng ký tài khoản thành công!');
        View::redirect('/');
    }

    public function logout(): void
    {
        Csrf::requireValid('/');
        Auth::logout();
        Flash::set('info', 'Bạn đã đăng xuất.');
        View::redirect('/login');
    }
}
