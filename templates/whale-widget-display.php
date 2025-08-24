<?php
if (!isset($whale_transactions) || !is_array($whale_transactions)) {
    echo '<p>' . esc_html__('No whale transactions available.', 'hashlytics-whale-alert') . '</p>';
    return;
}
?>
<div class="hashlytics-whale-widget">
    <div class="whale-ticker-container">
        <div class="whale-ticker" id="hashlytics-whale-ticker">
            <?php foreach ($whale_transactions as $tx): ?>
                <div class="whale-transaction whale-tx-<?php echo esc_attr($tx['type']); ?>">
                    <span class="whale-tx-amount"><?php echo esc_html($tx['amount']); ?> <?php echo esc_html($tx['symbol']); ?></span>
                    <span class="whale-tx-usd">(<?php echo esc_html($tx['amount_usd']); ?>)</span>
                    <span class="whale-tx-direction"><?php echo esc_html($tx['from']); ?> &rarr; <?php echo esc_html($tx['to']); ?></span>
                    <span class="whale-tx-time"><?php echo esc_html($tx['timestamp']); ?></span>
                    <span class="whale-tx-type">[<?php echo esc_html(ucfirst($tx['type'])); ?>]</span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
