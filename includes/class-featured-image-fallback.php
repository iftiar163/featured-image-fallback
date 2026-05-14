<?php

if (!defined('ABSPATH')) {
    exit;
}

class Featured_Image_Fallback
{
    private static $instance = null;
    public static function get_instance()
    {
        if (null === self::$instance) {
            self::$instance = new self;
        }

        return self::$instance;
    }
    private function __construct()
    {
        $this->init_hooks();
    }

    private function init_hooks()
    {
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_scripts']);
        add_filter('post_thumbnail_html', [$this, 'fallback_thumbnail_html'], 10, 5);
        add_filter('get_post_metadata', [$this, 'provide_fallback_thumbnail_id'], 10, 4);

        // Woocommerce Support
        if (class_exists('WooCommerce')) {
            add_filter('woocommerce_product_get_image', [$this, 'wc_fallback_product_image'], 10, 5);
        }
    }

    public function run()
    {
        $this->load_textdomain();
    }

    private function load_textdomain()
    {
        load_plugin_textdomain(
            'featured-image-fallback',
            false,
            dirname(plugin_basename(FIF_PLUGIN_DIR)) . '/languages'
        );
    }

    public function add_admin_menu()
    {
        add_menu_page(
            __('Featured Image Fallback', 'featured-image-fallback'),
            __('Image Fallback', 'featured-image-fallback'),
            'manage_options',
            'featured-image-fallback',
            [$this, 'settings_page_callback'],
            'dashicons-format-image',
            81
        );
    }

    public function register_settings()
    {
        register_setting(
            'fif_settings_group',
            'fif_options',
            [$this, 'sanitize_options']
        );

        add_settings_section(
            'fif_general_section',
            __('Fallback Settings', 'featured-image-fallback'),
            null,
            'featured-image-fallback'
        );

        add_settings_field(
            'fif_default_image',
            __('Default Fallback Image', 'featured-image-fallback'),
            [$this, 'image_uploader_callback'],
            'featured-image-fallback',
            'fif_general_section'
        );

        add_settings_field(
            'fif_enable_fallback',
            __('Enable for Post & Pages', 'featured-image-fallback'),
            [$this, 'enable_posts_callback'],
            'featured-image-fallback',
            'fif_general_section'
        );

        if (class_exists('WooCommerce')) {
            add_settings_field(
                'fif_enable_wc',
                __('Enable for WooCommerce Products', 'featured-image-fallback'),
                [$this, 'enable_wc_callback'],
                'featured-image-fallback',
                'fif_general_section'
            );
        }
    }

    public function sanitize_options($input)
    {
        $sanitized = [];
        $sanitized['enable_fallback']   = isset($input['enable_fallback']) ? '1' : '0';
        $sanitized['enable_wc']         = isset($input['enable_wc']) ? '2' : '0';
        $sanitized['default_image_id']  = isset($input['default_image_id']) ? absint($input['default_image_id']) : 0;

        return $sanitized;
    }

    public function image_uploader_callback()
    {
        $options = get_option('fif_options', []);
        $image_id = !empty($options['default_image_id']) ? $options['default_image_id'] : '';
        $image_url = $image_id ? wp_get_attachment_url($image_id) : '';
?>
        <input type="hidden" name="fif_options[default_image_id]" id="fif_default_image_id" value="<?php echo esc_attr($image_id); ?>">

        <div id="fif_image_preview">
            <?php if ($image_url) : ?>
                <img src="<?php echo esc_url($image_url); ?>" style="max-width:300px; height:auto; display:block; margin-bottom:10px;">
            <?php endif; ?>
        </div>

        <button type="button" class="button" id="fif_upload_image"><?php esc_html_e('Select Default Image', 'featured-image-fallback'); ?></button>
        <button type="button" class="button" id="fif_remove_image" style="<?php echo $image_id ? '' : 'display:none;'; ?>"><?php esc_html_e('Remove', 'featured-image-fallback'); ?></button>
    <?php
    }

    public function enable_posts_callback()
    {
        $options = get_option('fif_options', []);
        $checked = !empty($options['enable_fallback']) ? 'checked' : '';
    ?>
        <label>
            <input type="checkbox" name="fif_options[enable_fallback]" value="1" <?php echo $checked; ?>>
            <?php esc_html_e('Enable fallback for Posts and Pages', 'featured-image-fallback'); ?>
        </label>
    <?php
    }

    public function enable_wc_callback()
    {
        $options = get_option('fif_options', array());
        $checked = ! empty($options['enable_wc']) ? 'checked' : '';
    ?>
        <label>
            <input type="checkbox" name="fif_options[enable_wc]" value="1" <?php echo $checked; ?>>
            <?php esc_html_e('Enable fallback for WooCommerce Products', 'featured-image-fallback'); ?>
        </label>
    <?php
    }

    public function fallback_thumbnail_html($html, $post_id, $post_thumbnail_id, $size, $attr)
    {
        $options = get_option('fif_options', []);
        if (empty($options['enable_fallback']) || !empty($post_thumbnail_id)) {
            return $html;
        }

        $default_id = !empty($options['default_image_id']) ? $options['default_image_id'] : 0;
        if ($default_id) {
            return wp_get_attachment_image($default_id, $size, false, $attr);
        }
        return $html;
    }

    public function provide_fallback_thumbnail_id($value, $object_id, $meta_key, $single)
    {
        if ($meta_key !== '_thumbnail_id' || $value !== '') {
            return $value;
        }

        $options = get_option('fif_options', []);
        if (!empty($options['enable_fallback']) && !empty($options['default_image_id'])) {
            return $options['default_image_id'];
        }

        return $value;
    }

    public function wc_fallback_product_image($image, $product, $size, $attr, $placeholder)
    {
        $options = get_option('fif_options', []);

        if (empty($options['enable_wc'])) {
            return $image;
        }

        // If product already has image, return original
        if ($product->get_image_id()) {
            return $image;
        }

        $default_id = !empty($options['default_image_id']) ? $options['default_image_id'] : 0;
        if ($default_id) {
            return wp_get_attachment_image($default_id, $size, false, $attr);
        }

        return $image;
    }

    public function settings_page_callback()
    {
    ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('fif_settings_group');
                do_settings_sections('featured-image-fallback');
                submit_button();
                ?>
            </form>
        </div>
<?php
    }

    public function enqueue_admin_scripts($hook)
    {
        if (strpos($hook, 'featured-image-fallback') === false) {
            return;
        }

        wp_enqueue_media();
        // wp_enqueue_style( 'fif-admin-style', FIF_PLUGIN_URL . 'assets/css/admin.css', array(), FIF_VERSION );
        wp_enqueue_script('fif-admin-script', FIF_PLUGIN_URL . 'assets/js/admin.js', ['jquery'], FIF_VERSION, true);
    }
}
