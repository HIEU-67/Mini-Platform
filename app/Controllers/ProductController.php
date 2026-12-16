<?php

declare(strict_types=1);

class ProductController
{
    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $products = Product::allActive($search);

        View::render('products/index', [
            'products' => $products,
            'search'   => $search,
        ], 'Danh sách sản phẩm');
    }

    public function show(?int $routeId = null): void
    {
        $id = $routeId ?? (int) ($_GET['id'] ?? 0);
        $product = $id > 0 ? Product::findById($id) : null;

        if (!$product) {
            Flash::set('error', 'Không tìm thấy sản phẩm yêu cầu.');
            View::redirect('/');
        }

        View::render('products/show', [
            'product' => $product,
        ], $product['name']);
    }
}
