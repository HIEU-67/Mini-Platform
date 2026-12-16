<?php

declare(strict_types=1);

class CheckoutController
{
    private function ensureCheckoutReady(): array
    {
        Auth::requireLogin();
        Auth::forbidAdminForShopping();

        $cart = CartController::getDetailedCart();
        if ($cart['items'] === []) {
            Flash::set('warning', 'Giỏ hàng của bạn đang trống. Hãy chọn sản phẩm trước khi thanh toán.');
            View::redirect('/');
        }

        foreach ($cart['items'] as $item) {
            if ($item['exceeds_stock']) {
                Flash::set('error', sprintf(
                    'Sản phẩm "%s" vượt quá tồn kho hiện tại (%d). Vui lòng điều chỉnh giỏ hàng.',
                    $item['product']['name'],
                    (int) $item['product']['stock_qty']
                ));
                View::redirect('/cart');
            }
        }

        return $cart;
    }

    private function hasValidShipping(?array $shipping): bool
    {
        if (!is_array($shipping)) {
            return false;
        }

        return trim((string) ($shipping['customer_name'] ?? '')) !== ''
            && trim((string) ($shipping['customer_phone'] ?? '')) !== ''
            && trim((string) ($shipping['shipping_address'] ?? '')) !== '';
    }

    public function step1(): void
    {
        $cart = $this->ensureCheckoutReady();
        $user = Auth::user();

        $oldShipping = $_SESSION['_old_checkout_shipping'] ?? null;
        unset($_SESSION['_old_checkout_shipping']);

        $shipping = $oldShipping ?? $_SESSION['checkout']['shipping'] ?? [
            'customer_name'    => $user['full_name'] ?? '',
            'customer_phone'   => $user['phone'] ?? '',
            'shipping_address' => $user['address'] ?? '',
            'note'             => '',
        ];

        View::render('checkout/step1_shipping', [
            'cart'        => $cart,
            'shipping'    => $shipping,
            'currentStep' => 1,
        ], 'Thanh toán - Bước 1: Thông tin giao hàng');
    }

    public function postStep1(): void
    {
        Auth::forbidAdminForShopping();
        Csrf::requireValid('/checkout/step-1');
        $this->ensureCheckoutReady();

        $shipping = [
            'customer_name'    => trim((string) ($_POST['customer_name'] ?? '')),
            'customer_phone'   => trim((string) ($_POST['customer_phone'] ?? '')),
            'shipping_address' => trim((string) ($_POST['shipping_address'] ?? '')),
            'note'             => trim((string) ($_POST['note'] ?? '')),
        ];

        if (!$this->hasValidShipping($shipping)) {
            unset($_SESSION['checkout']['shipping']);
            $_SESSION['_old_checkout_shipping'] = $shipping;
            Flash::set('error', 'Vui lòng nhập đầy đủ họ tên người nhận, số điện thoại và địa chỉ giao hàng.');
            View::redirect('/checkout/step-1');
        }

        unset($_SESSION['_old_checkout_shipping']);
        $_SESSION['checkout']['shipping'] = $shipping;

        View::redirect('/checkout/step-2');
    }

    public function step2(): void
    {
        $cart = $this->ensureCheckoutReady();
        if (!$this->hasValidShipping($_SESSION['checkout']['shipping'] ?? null)) {
            Flash::set('warning', 'Vui lòng hoàn thành Bước 1 trước.');
            View::redirect('/checkout/step-1');
        }

        $selectedMethod = $_SESSION['checkout']['payment_method'] ?? 'cod';

        View::render('checkout/step2_payment', [
            'cart'           => $cart,
            'selectedMethod' => $selectedMethod,
            'currentStep'    => 2,
        ], 'Thanh toán - Bước 2: Phương thức thanh toán');
    }

    public function postStep2(): void
    {
        Auth::forbidAdminForShopping();
        Csrf::requireValid('/checkout/step-2');
        $this->ensureCheckoutReady();

        $paymentMethod = trim((string) ($_POST['payment_method'] ?? ''));
        if (!isset(PAYMENT_METHODS[$paymentMethod])) {
            Flash::set('error', 'Vui lòng chọn phương thức thanh toán hợp lệ.');
            View::redirect('/checkout/step-2');
        }

        $_SESSION['checkout']['payment_method'] = $paymentMethod;
        View::redirect('/checkout/step-3');
    }

    public function step3(): void
    {
        $cart = $this->ensureCheckoutReady();

        $shipping = $_SESSION['checkout']['shipping'] ?? null;
        $paymentMethod = $_SESSION['checkout']['payment_method'] ?? null;

        if (!$this->hasValidShipping($shipping)) {
            Flash::set('warning', 'Vui lòng nhập đầy đủ thông tin giao hàng trước.');
            View::redirect('/checkout/step-1');
        }

        if (!$paymentMethod || !isset(PAYMENT_METHODS[$paymentMethod])) {
            Flash::set('warning', 'Vui lòng chọn phương thức thanh toán trước.');
            View::redirect('/checkout/step-2');
        }

        View::render('checkout/step3_review', [
            'cart'          => $cart,
            'shipping'      => $shipping,
            'paymentMethod' => $paymentMethod,
            'currentStep'   => 3,
        ], 'Thanh toán - Bước 3: Xem lại & Đặt hàng');
    }

    public function placeOrder(): void
    {
        Auth::forbidAdminForShopping();
        Csrf::requireValid('/checkout/step-3');
        $cart = $this->ensureCheckoutReady();

        $shipping = $_SESSION['checkout']['shipping'] ?? null;
        $paymentMethod = $_SESSION['checkout']['payment_method'] ?? null;

        if (!$this->hasValidShipping($shipping) || !$paymentMethod || !isset(PAYMENT_METHODS[$paymentMethod])) {
            Flash::set('error', 'Thông tin thanh toán chưa đầy đủ. Vui lòng thực hiện lại từng bước.');
            View::redirect('/checkout/step-1');
        }

        try {
            $result = Order::createWithTransaction(
                (int) Auth::id(),
                $shipping,
                $paymentMethod,
                $cart['raw_quantities']
            );

            unset($_SESSION['cart'], $_SESSION['checkout']);

            Flash::set('success', sprintf(
                'Đặt hàng thành công! Mã đơn hàng của bạn là %s.',
                $result['order_code']
            ));
            View::redirect('/orders/show?id=' . $result['id']);
        } catch (Throwable $e) {
            Flash::set('error', 'Không thể đặt hàng: ' . $e->getMessage());
            View::redirect('/checkout/step-3');
        }
    }
}
