<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Whale_Data {
    private $api_endpoint = 'https://api.whale-alert.io/v1/transactions';
    private $cache_key = 'hashlytics_whale_transactions';
    private $cache_duration = 6 * HOUR_IN_SECONDS; // 6 hours

    public function __construct() {
        add_action('hashlytics_whale_alert_cron', array($this, 'fetch_and_cache_transactions'));
    }

    public function fetch_and_cache_transactions() {
        $transactions = $this->fetch_whale_data();
        if (is_array($transactions)) {
            set_transient($this->cache_key, $transactions, $this->cache_duration);
            return true;
        }
        return false;
    }

    public function fetch_whale_data() {
        $api_key = get_option('hashlytics_whale_api_key');
        if (empty($api_key)) {
            error_log('Whale Alert API key not set in options.');
            return false;
        }
        $url = add_query_arg([
            'api_key'   => $api_key,
            'min_value' => 500000,
            'limit'     => 30
        ], $this->api_endpoint);

        $response = wp_remote_get($url);
        if (is_wp_error($response)) {
            error_log('Whale Alert API request failed: ' . $response->get_error_message());
            return false;
        }
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        if (json_last_error() !== JSON_ERROR_NONE || empty($data['transactions'])) {
            error_log('Whale Alert API returned invalid or empty data.');
            return false;
        }
        return $data['transactions'];
    }

    public function get_transactions() {
        $transactions = get_transient($this->cache_key);
        if ($transactions === false) {
            $this->fetch_and_cache_transactions();
            $transactions = get_transient($this->cache_key);
        }
        return is_array($transactions) ? $transactions : [];
    }

    /**
     * Process and format raw API transaction data
     * @param array $raw_data
     * @return array
     */
    public function process_transactions($raw_data) {
        $formatted = [];
        if (!is_array($raw_data)) return $formatted;
        foreach ($raw_data as $tx) {
            $amount = $tx['amount'] ?? 0;
            $amount_usd = $tx['amount_usd'] ?? 0;
            $symbol = strtoupper($tx['symbol'] ?? '');
            $hash = $tx['hash'] ?? '';
            $from = $tx['from']['address'] ?? '';
            $to = $tx['to']['address'] ?? '';
            $timestamp = isset($tx['timestamp']) ? date('Y-m-d H:i:s', $tx['timestamp']) : '';

            // Format amount with K/M suffix
            if ($amount >= 1000000) {
                $amount_fmt = number_format($amount / 1000000, 2) . 'M';
            } elseif ($amount >= 1000) {
                $amount_fmt = number_format($amount / 1000, 2) . 'K';
            } else {
                $amount_fmt = number_format($amount, 2);
            }

            // Format USD amount
            $amount_usd_fmt = '$' . number_format($amount_usd, 2);

            // Transaction type detection
            $from_type = $tx['from']['owner_type'] ?? '';
            $to_type = $tx['to']['owner_type'] ?? '';
            if ($from_type === 'exchange' && $to_type !== 'exchange') {
                $type = 'outflow';
            } elseif ($from_type !== 'exchange' && $to_type === 'exchange') {
                $type = 'inflow';
            } else {
                $type = 'transfer';
            }

            $formatted[] = [
                'hash'        => $hash,
                'amount'      => $amount_fmt,
                'amount_usd'  => $amount_usd_fmt,
                'symbol'      => $symbol,
                'from'        => $from,
                'to'          => $to,
                'timestamp'   => $timestamp,
                'type'        => $type
            ];
        }
        return $formatted;
    }
}
