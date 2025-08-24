<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Whale_Widget extends WP_Widget {
    public function __construct() {
        parent::__construct(
            'hashlytics_whale_widget',
            __('Hashlytics Whale Alert', 'hashlytics-whale-alert'),
            array('description' => __('Displays recent large crypto transactions in a horizontal scrolling ticker.', 'hashlytics-whale-alert'))
        );
    }

    public function widget($args, $instance) {
        $title = !empty($instance['title']) ? apply_filters('widget_title', $instance['title']) : __('Whale Alert', 'hashlytics-whale-alert');
        $limit = !empty($instance['limit']) ? intval($instance['limit']) : 10;

        if ( ! class_exists('Whale_Data') ) {
            echo $args['before_widget'];
            echo '<p>' . esc_html__('Transaction data class not found.', 'hashlytics-whale-alert') . '</p>';
            echo $args['after_widget'];
            return;
        }
        $data = new Whale_Data();
        $raw_transactions = $data->get_transactions();
        $transactions = $data->process_transactions($raw_transactions);
        $transactions = array_slice($transactions, 0, $limit);

        echo $args['before_widget'];
        if ( !empty($title) ) {
            echo $args['before_title'] . esc_html($title) . $args['after_title'];
        }

        if (empty($transactions)) {
            echo '<p>' . esc_html__('No recent whale transactions found.', 'hashlytics-whale-alert') . '</p>';
        } else {
            $template = HASHLYTICS_WHALE_PLUGIN_PATH . 'templates/whale-widget-display.php';
            if (file_exists($template)) {
                $whale_transactions = $transactions;
                include $template;
            } else {
                echo '<p>' . esc_html__('Template file not found.', 'hashlytics-whale-alert') . '</p>';
            }
        }
        echo $args['after_widget'];
    }

    public function form($instance) {
        $title = isset($instance['title']) ? $instance['title'] : __('Whale Alert', 'hashlytics-whale-alert');
        $limit = isset($instance['limit']) ? intval($instance['limit']) : 10;
        ?>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('title')); ?>"><?php _e('Title:', 'hashlytics-whale-alert'); ?></label>
            <input class="widefat" id="<?php echo esc_attr($this->get_field_id('title')); ?>" name="<?php echo esc_attr($this->get_field_name('title')); ?>" type="text" value="<?php echo esc_attr($title); ?>" />
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('limit')); ?>"><?php _e('Transaction Limit:', 'hashlytics-whale-alert'); ?></label>
            <input class="tiny-text" id="<?php echo esc_attr($this->get_field_id('limit')); ?>" name="<?php echo esc_attr($this->get_field_name('limit')); ?>" type="number" value="<?php echo esc_attr($limit); ?>" min="5" max="30" step="1" />
            <small><?php _e('Number of transactions to show (5-30)', 'hashlytics-whale-alert'); ?></small>
        </p>
        <?php
    }

    public function update($new_instance, $old_instance) {
        $instance = array();
        $instance['title'] = (!empty($new_instance['title'])) ? strip_tags($new_instance['title']) : '';
        return $instance;
    }
}
// Register the widget
add_action('widgets_init', function(){
    register_widget('Whale_Widget');
});
