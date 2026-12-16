<?php

declare(strict_types=1);

return static function (TestRunner $runner, array $ctx): void {
    $rootDir = $ctx['rootDir'];
    $runner->suite('1. PHP Syntax & Project Structure');

    $runner->test('T1.1', 'PHP syntax lint (php -l) across entire application codebase', static function () use ($rootDir): void {
        $dirs = ['config', 'app', 'views', 'public'];
        $phpFiles = [];

        foreach ($dirs as $dir) {
            $fullDir = $rootDir . DIRECTORY_SEPARATOR . $dir;
            TestRunner::assertTrue(is_dir($fullDir), "Missing required directory: {$dir}/");
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($fullDir));
            foreach ($it as $file) {
                if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
                    $phpFiles[] = $file->getPathname();
                }
            }
        }

        TestRunner::assertTrue(count($phpFiles) >= 25, 'Expected at least 25 PHP source files, found ' . count($phpFiles));

        $errors = [];
        foreach ($phpFiles as $path) {
            $cmd = escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($path) . ' 2>&1';
            $output = [];
            $code = 0;
            exec($cmd, $output, $code);
            if ($code !== 0) {
                $rel = str_replace($rootDir . DIRECTORY_SEPARATOR, '', $path);
                $errors[] = "{$rel}: " . implode(' ', $output);
            }
        }

        TestRunner::assertSame([], $errors, 'PHP syntax errors detected');
    });

    $runner->test('T1.2', 'Core config, database, models, controllers, helpers, views & assets exist', static function () use ($rootDir): void {
        $requiredFiles = [
            'config/constants.php',
            'config/database.php',
            'database/schema.sql',
            'database/seed.sql',
            'public/index.php',
            'public/.htaccess',
            '.htaccess',
            'public/assets/css/style.css',
            'public/assets/js/app.js',
            'app/Helpers/Auth.php',
            'app/Helpers/Csrf.php',
            'app/Helpers/Flash.php',
            'app/Helpers/View.php',
            'app/Models/User.php',
            'app/Models/Product.php',
            'app/Models/Order.php',
            'app/Models/OrderStatusLog.php',
            'app/Controllers/AuthController.php',
            'app/Controllers/ProductController.php',
            'app/Controllers/CartController.php',
            'app/Controllers/CheckoutController.php',
            'app/Controllers/OrderController.php',
            'app/Controllers/AdminOrderController.php',
            'views/layouts/header.php',
            'views/layouts/footer.php',
            'views/errors/404.php',
            'views/auth/login.php',
            'views/auth/register.php',
            'views/products/index.php',
            'views/products/show.php',
            'views/checkout/cart.php',
            'views/checkout/_wizard_steps.php',
            'views/checkout/step1_shipping.php',
            'views/checkout/step2_payment.php',
            'views/checkout/step3_review.php',
            'views/orders/index.php',
            'views/orders/show.php',
            'views/orders/_stepper_and_logs.php',
            'views/admin/orders/index.php',
            'views/admin/orders/show.php',
        ];

        $missing = [];
        foreach ($requiredFiles as $rel) {
            if (!is_file($rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel))) {
                $missing[] = $rel;
            }
        }

        TestRunner::assertSame([], $missing, 'Missing core application files');
    });

    $runner->test('T1.3', 'Order state machine & payment constants are consistent', static function (): void {
        TestRunner::assertSame(
            ['pending', 'confirmed', 'packing', 'shipping', 'completed'],
            ORDER_FLOW_STEPS,
            'ORDER_FLOW_STEPS sequence mismatch'
        );

        TestRunner::assertSame(
            [
                'pending'   => 'confirmed',
                'confirmed' => 'packing',
                'packing'   => 'shipping',
                'shipping'  => 'completed',
            ],
            ORDER_NEXT_STATUS,
            'ORDER_NEXT_STATUS transition table mismatch'
        );

        TestRunner::assertSame(
            ['pending', 'confirmed', 'packing'],
            ORDER_CANCELLABLE_STATUSES,
            'ORDER_CANCELLABLE_STATUSES must only include pre-shipping states'
        );

        foreach (['pending', 'confirmed', 'packing', 'shipping', 'completed', 'cancelled'] as $status) {
            TestRunner::assertTrue(isset(ORDER_STATUS_META[$status]['label']), "Missing ORDER_STATUS_META for {$status}");
        }

        foreach (['cod', 'bank_transfer', 'e_wallet'] as $method) {
            TestRunner::assertTrue(isset(PAYMENT_METHODS[$method]['label']), "Missing PAYMENT_METHODS entry for {$method}");
        }
    });
};
