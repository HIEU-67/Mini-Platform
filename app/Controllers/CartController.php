<?php

declare(strict_types=1);

class CartController
{
    public static function getRawCart(): array
    {
        return $_SESSION['cart'] ?? [];
    }

    public static function getTotalQuantity(): int
    {
        $total = 0;
        foreach (self::getRawCart() as $qty) {
            $total += max(0, (int) $qty);
        }
        return $total;
    }

    /**
     * Resolve session cart against live database products.
     *
     * @return array{items: array<int, array>, total_amount: float, total_qty: int, raw_quantities: array<int, int>}
     */
    public static function getDetailedCart(): array
    {
        $rawCart = self::getRawCart();
        if ($rawCart === []) {
            return [
                'items'          => [],
                'total_amount'   => 0.0,
                'total_qty'      => 0,
                'raw_quantities' => [],
            ];
        }

        $products = Product::findByIds(array_keys($rawCart));
        $items = [];
        $totalAmount = 0.0;
        $totalQty = 0;
        $cleanQuantities = [];

        foreach ($rawCart as $productId => $qty) {
            $pid = (int) $productId;
            $q = (int) $qty;
            if (!isset($products[$pid]) || $q <= 0) {
                unset($_SESSION['cart'][$pid]);
                continue;
            }

            $product = $products[$pid];
            $price = (float) $product['price'];
            $subtotal = $price * $q;

            $items[] = [
                'product'         => $product,
                'quantity'        => $q,
                'subtotal'        => $subtotal,
                'exceeds_stock'   => $q > (int) $product['stock_qty'],
            ];
            $totalAmount += $subtotal;
            $totalQty += $q;
            $cleanQuantities[$pid] = $q;
        }

        return [
            'items'          => $items,
            'total_amount'   => $totalAmount,
            'total_qty'      => $totalQty,
            'raw_quantities' => $cleanQuantities,
        ];
    }

    public function index(): void
    {
        Auth::forbidAdminForShopping();

        $cart = self::getDetailedCart();
        View::render('checkout/cart', ['cart' => $cart], 'Giỏ hàng');
    }

    public function add(): void
    {
        Auth::forbidAdminForShopping();
        Csrf::requireValid('/');

        $productId = (int) ($_POST['product_id'] ?? 0);
        $qty = max(1, (int) ($_POST['quantity'] ?? 1));
        $redirectTo = (string) ($_POST['redirect_to'] ?? '/cart');

        $product = $productId > 0 ? Product::findById($productId) : null;
        if (!$product) {
            Flash::set('error', 'Sản phẩm không tồn tại.');
            View::redirect('/');
        }

        $stock = (int) $product['stock_qty'];
        if ($stock <= 0) {
            Flash::set('error', 'Sản phẩm "' . $product['name'] . '" hiện đã hết hàng.');
            View::redirect('/products/show?id=' . $productId);
        }

        $currentQty = (int) ($_SESSION['cart'][$productId] ?? 0);
        $newQty = $currentQty + $qty;

        if ($newQty > $stock) {
            $_SESSION['cart'][$productId] = $stock;
            Flash::set('warning', sprintf(
                'Đã điều chỉnh số lượng "%s" về mức tối đa trong kho (%d).',
                $product['name'],
                $stock
            ));
        } else {
            $_SESSION['cart'][$productId] = $newQty;
            Flash::set('success', sprintf('Đã thêm %d × "%s" vào giỏ hàng.', $qty, $product['name']));
        }

        if ($redirectTo === 'back' && !empty($_POST['back_path'])) {
            View::redirect((string) $_POST['back_path']);
        }

        View::redirect('/cart');
    }

    public function update(): void
    {
        Auth::forbidAdminForShopping();
        Csrf::requireValid('/cart');

        $quantities = $_POST['quantities'] ?? [];
        if (!is_array($quantities)) {
            View::redirect('/cart');
        }

        $products = Product::findByIds(array_keys($quantities));
        $warnings = [];

        foreach ($quantities as $productId => $qty) {
            $pid = (int) $productId;
            $q = (int) $qty;

            if ($q <= 0 || !isset($products[$pid])) {
                unset($_SESSION['cart'][$pid]);
                continue;
            }

            $stock = (int) $products[$pid]['stock_qty'];
            if ($stock <= 0) {
                unset($_SESSION['cart'][$pid]);
                $warnings[] = $products[$pid]['name'] . ' đã hết hàng nên được xóa khỏi giỏ.';
                continue;
            }

            if ($q > $stock) {
                $_SESSION['cart'][$pid] = $stock;
                $warnings[] = $products[$pid]['name'] . ' chỉ còn ' . $stock . ' sản phẩm trong kho.';
            } else {
                $_SESSION['cart'][$pid] = $q;
            }
        }

        if ($warnings !== []) {
            Flash::set('warning', implode(' ', $warnings));
        } else {
            Flash::set('success', 'Đã cập nhật giỏ hàng.');
        }

        View::redirect('/cart');
    }

    public function remove(): void
    {
        Auth::forbidAdminForShopping();
        Csrf::requireValid('/cart');

        $productId = (int) ($_POST['product_id'] ?? 0);
        unset($_SESSION['cart'][$productId]);
        Flash::set('info', 'Đã xóa sản phẩm khỏi giỏ hàng.');
        View::redirect('/cart');
    }

    public function clear(): void
    {
        Auth::forbidAdminForShopping();
        Csrf::requireValid('/cart');

        unset($_SESSION['cart'], $_SESSION['checkout']);
        Flash::set('info', 'Đã làm trống giỏ hàng.');
        View::redirect('/cart');
    }
}
