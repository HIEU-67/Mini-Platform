<?php
$wizardSteps = [
    1 => ['title' => 'Thông tin giao hàng', 'path' => '/checkout/step-1'],
    2 => ['title' => 'Phương thức thanh toán', 'path' => '/checkout/step-2'],
    3 => ['title' => 'Xem lại & Đặt hàng', 'path' => '/checkout/step-3'],
];
?>
<div class="wizard-steps">
    <?php foreach ($wizardSteps as $num => $step): ?>
        <?php
        $stateClass = $num < $currentStep ? 'is-done' : ($num === $currentStep ? 'is-active' : 'is-upcoming');
        ?>
        <div class="wizard-step <?= $stateClass ?>">
            <div class="wizard-circle"><?= $num < $currentStep ? '&#10003;' : $num ?></div>
            <div class="wizard-label">
                <span class="wizard-step-num">Bước <?= $num ?></span>
                <?php if ($num < $currentStep): ?>
                    <a href="<?= View::e(View::url($step['path'])) ?>"><?= View::e($step['title']) ?></a>
                <?php else: ?>
                    <span><?= View::e($step['title']) ?></span>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
