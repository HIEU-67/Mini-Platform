<?php
$currentStatus = $order['status'];
$currentMeta = ORDER_STATUS_META[$currentStatus] ?? ['label' => $currentStatus, 'description' => '', 'badge' => 'badge-info', 'step' => 0];
$currentStepNumber = (int) ($currentMeta['step'] ?? 0);

// Map timestamps of reached steps from order_status_logs
$stepTimestamps = [];
foreach ($order['logs'] as $log) {
    $stepTimestamps[$log['to_status']] = $log['created_at'];
}
?>

<div class="card">
    <div class="order-top-bar">
        <div>
            <div class="muted text-sm">Mã đơn hàng</div>
            <h2 class="order-code-title"><?= View::e($order['order_code']) ?></h2>
            <div class="muted text-sm">Đặt lúc: <?= View::e(date('d/m/Y H:i:s', strtotime($order['created_at']))) ?></div>
        </div>
        <div class="order-status-summary">
            <span class="badge badge-lg <?= View::e($currentMeta['badge']) ?>">
                <?= View::e($currentMeta['label']) ?>
            </span>
            <p class="muted text-sm"><?= View::e($currentMeta['description']) ?></p>
        </div>
    </div>

    <?php if ($currentStatus === ORDER_STATUS_CANCELLED): ?>
        <div class="alert alert-error mt-16">
            <strong>Đơn hàng đã hủy:</strong> Đơn hàng này đã dừng xử lý ở trạng thái <code>cancelled</code>. Xem lịch sử chi tiết bên dưới.
        </div>
    <?php endif; ?>

    <div class="order-stepper" aria-label="Tiến trình đơn hàng">
        <?php foreach (ORDER_FLOW_STEPS as $index => $stepKey): ?>
            <?php
            $stepMeta = ORDER_STATUS_META[$stepKey];
            $stepNum = $index + 1;
            $reachedAt = $stepTimestamps[$stepKey] ?? null;

            if ($currentStatus === ORDER_STATUS_CANCELLED) {
                $stepClass = $reachedAt !== null ? 'is-done' : 'is-cancelled-skip';
            } elseif ($stepNum < $currentStepNumber || $currentStatus === ORDER_STATUS_COMPLETED) {
                $stepClass = 'is-done';
            } elseif ($stepNum === $currentStepNumber) {
                $stepClass = 'is-active';
            } else {
                $stepClass = 'is-pending';
            }
            ?>
            <div class="stepper-item <?= $stepClass ?>">
                <div class="stepper-node">
                    <?= $stepClass === 'is-done' ? '&#10003;' : $stepNum ?>
                </div>
                <div class="stepper-title"><?= View::e($stepMeta['label']) ?></div>
                <div class="stepper-code"><code><?= View::e($stepKey) ?></code></div>
                <?php if ($reachedAt !== null): ?>
                    <div class="stepper-time"><?= View::e(date('d/m H:i', strtotime($reachedAt))) ?></div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="order-detail-grid">
    <div class="card">
        <h3>Thông tin giao hàng &amp; thanh toán</h3>
        <dl class="info-list">
            <div>
                <dt>Người nhận</dt>
                <dd><?= View::e($order['customer_name']) ?></dd>
            </div>
            <div>
                <dt>Số điện thoại</dt>
                <dd><?= View::e($order['customer_phone']) ?></dd>
            </div>
            <div>
                <dt>Địa chỉ giao</dt>
                <dd><?= View::e($order['shipping_address']) ?></dd>
            </div>
            <div>
                <dt>Thanh toán</dt>
                <dd><?= View::e(PAYMENT_METHODS[$order['payment_method']]['label'] ?? $order['payment_method']) ?></dd>
            </div>
            <?php if (!empty($order['note'])): ?>
                <div>
                    <dt>Ghi chú</dt>
                    <dd><?= View::e($order['note']) ?></dd>
                </div>
            <?php endif; ?>
        </dl>
    </div>

    <div class="card">
        <h3>Sản phẩm trong đơn</h3>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Đơn giá</th>
                        <th>SL</th>
                        <th>Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($order['items'] as $item): ?>
                        <tr>
                            <td><?= View::e($item['product_name']) ?></td>
                            <td><?= View::e(View::formatVnd($item['unit_price'])) ?></td>
                            <td><?= (int) $item['quantity'] ?></td>
                            <td class="font-semibold"><?= View::e(View::formatVnd($item['subtotal'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-right">Tổng cộng</th>
                        <th><?= View::e(View::formatVnd($order['total_amount'])) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <h3>Lịch sử chuyển bước (order_status_logs)</h3>
    <?php if ($order['logs'] === []): ?>
        <p class="muted">Chưa có nhật ký trạng thái.</p>
    <?php else: ?>
        <ul class="timeline-list">
            <?php foreach (array_reverse($order['logs']) as $log): ?>
                <?php
                $toMeta = ORDER_STATUS_META[$log['to_status']] ?? ['label' => $log['to_status'], 'badge' => 'badge-info'];
                $fromLabel = $log['from_status'] ? (ORDER_STATUS_META[$log['from_status']]['label'] ?? $log['from_status']) : 'Khởi tạo';
                ?>
                <li class="timeline-item">
                    <div class="timeline-dot"></div>
                    <div class="timeline-content">
                        <div class="timeline-header">
                            <span class="badge <?= View::e($toMeta['badge']) ?>"><?= View::e($toMeta['label']) ?></span>
                            <span class="muted text-sm">
                                (<?= View::e($fromLabel) ?> &rarr; <?= View::e($toMeta['label']) ?>)
                            </span>
                            <span class="timeline-date"><?= View::e(date('d/m/Y H:i:s', strtotime($log['created_at']))) ?></span>
                        </div>
                        <?php if (!empty($log['note'])): ?>
                            <p class="timeline-note"><?= View::e($log['note']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($log['actor_name'])): ?>
                            <div class="muted text-sm">Thực hiện bởi: <?= View::e($log['actor_name']) ?> (<?= View::e($log['actor_role']) ?>)</div>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
