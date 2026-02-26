<?php
/**
 * Plugin Name:       ارسال اطلاعات محصولات به ایتا
 * Plugin URI:        https://example.com/send-products-to-eitaa
 * Description:       افزودن دکمه ارسال به ایتا در کنار محصولات برای ارسال اطلاعات محصول به کانال یا گروه ایتا
 * Version:           1.0.0
 * Requires at least: 5.2
 * Requires PHP:      7.2
 * Author:            امین گلی
 * Author URI:        https://selller.ir
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       send-products-to-eitaa
 * Domain Path:       /languages
 * WC requires at least: 3.0
 * WC tested up to: 8.0
 */

// جلوگیری از دسترسی مستقیم
if (!defined('ABSPATH')) {
    exit;
}

class Send_Products_To_Eitaa {
    
    public function __construct() {
        // هوک برای اضافه کردن دکمه ارسال به ایتا به اکشن‌های محصول
        add_filter('post_row_actions', array($this, 'add_send_button'), 10, 2);
        
        // هوک برای نمایش نام و شعار زیر محصول
        add_action('manage_product_posts_custom_column', array($this, 'display_name_and_slogan'), 10, 2);
        
        // هوک برای اضافه کردن ستون نام و شعار
        add_filter('manage_product_posts_columns', array($this, 'add_info_column'), 15);
        
        // هوک برای اضافه کردن منوی تنظیمات
        add_action('admin_menu', array($this, 'add_admin_menu'));
        
        // هوک برای ثبت تنظیمات
        add_action('admin_init', array($this, 'register_settings'));
        
        // هوک برای اضافه کردن استایل و اسکریپت به صفحه مدیریت
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        
        // هوک برای اضافه کردن کد جاوااسکریپت
        add_action('admin_footer', array($this, 'add_admin_js'));
        
        // هوک برای پردازش ایجکس ارسال به ایتا
        add_action('wp_ajax_send_to_eitaa', array($this, 'handle_send_to_eitaa'));
    }
    
    /**
     * اضافه کردن منوی تنظیمات به پیشخوان
     */
    public function add_admin_menu() {
        add_options_page(
            'تنظیمات ارسال محصولات به ایتا',
            'ارسال به ایتا',
            'manage_options',
            'send-products-to-eitaa',
            array($this, 'render_settings_page')
        );
    }
    
    /**
     * ثبت تنظیمات
     */
    public function register_settings() {
        register_setting('eitaa_settings_group', 'eitaa_name');
        register_setting('eitaa_settings_group', 'eitaa_slogan');
        register_setting('eitaa_settings_group', 'eitaa_token');
        register_setting('eitaa_settings_group', 'eitaa_chat_id');
        register_setting('eitaa_settings_group', 'eitaa_footer_text');
    }
    
    /**
     * نمایش صفحه تنظیمات
     */
    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1>تنظیمات ارسال محصولات به ایتا</h1>
            
            <form method="post" action="options.php">
                <?php settings_fields('eitaa_settings_group'); ?>
                <?php do_settings_sections('eitaa_settings_group'); ?>
                
                <h2 class="title">اطلاعات فروشنده</h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="eitaa_name">نام فروشنده</label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="eitaa_name" 
                                   name="eitaa_name" 
                                   value="<?php echo esc_attr(get_option('eitaa_name', 'فروشگاه اینترنتی')); ?>" 
                                   class="regular-text" 
                                   placeholder="مثال: فروشگاه اینترنتی">
                            <p class="description">این نام در بالای اطلاعات محصول نمایش داده می‌شود</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="eitaa_slogan">شعار فروشنده</label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="eitaa_slogan" 
                                   name="eitaa_slogan" 
                                   value="<?php echo esc_attr(get_option('eitaa_slogan', 'بهترین کیفیت، بهترین قیمت')); ?>" 
                                   class="regular-text" 
                                   placeholder="مثال: بهترین کیفیت، بهترین قیمت">
                            <p class="description">این شعار زیر نام فروشنده نمایش داده می‌شود</p>
                        </td>
                    </tr>
                </table>
                
                <h2 class="title">تنظیمات ایتا (Eitaa)</h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="eitaa_token">توکن ایتا</label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="eitaa_token" 
                                   name="eitaa_token" 
                                   value="<?php echo esc_attr(get_option('eitaa_token', '')); ?>" 
                                   class="regular-text" 
                                   placeholder="توکن دریافتی از eitaayar.ir">
                            <p class="description">توکنی که از سایت <a href="https://eitaayar.ir" target="_blank">eitaayar.ir</a> دریافت کردید</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="eitaa_chat_id">شناسه مقصد</label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="eitaa_chat_id" 
                                   name="eitaa_chat_id" 
                                   value="<?php echo esc_attr(get_option('eitaa_chat_id', '')); ?>" 
                                   class="regular-text" 
                                   placeholder="مثال: 1404 یا channel_username">
                            <p class="description">شناسه عددی کانال/گروه یا یوزرنیم (بدون @)</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="eitaa_footer_text">متن ثابت زیر هر پیام</label>
                        </th>
                        <td>
                            <textarea id="eitaa_footer_text" 
                                      name="eitaa_footer_text" 
                                      rows="3" 
                                      class="large-text" 
                                      placeholder="متن ثابتی که در انتهای هر پیام قرار می‌گیرد"><?php echo esc_textarea(get_option('eitaa_footer_text', '🌐 برای مشاهده محصول به سایت ما مراجعه کنید')); ?></textarea>
                            <p class="description">این متن در انتهای هر پیام ارسالی به ایتا اضافه می‌شود</p>
                        </td>
                    </tr>
                </table>
                
                <h2 class="title">اتصال تست</h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            تست اتصال
                        </th>
                        <td>
                            <button type="button" id="test-eitaa-connection" class="button button-secondary">بررسی اتصال به ایتا</button>
                            <span id="test-connection-result" style="margin-left: 10px;"></span>
                            <p class="description">با کلیک روی این دکمه، اتصال با توکن و شناسه وارد شده تست می‌شود</p>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button('ذخیره تنظیمات'); ?>
            </form>
            
            <div class="card" style="max-width: 100%; margin-top: 20px; padding: 15px; background: #fff; border: 1px solid #ccd0d4; border-radius: 4px;">
                <h2>پیش‌نمایش پیام ارسالی به ایتا</h2>
                <div style="background: #e8f5e9; padding: 15px; border-radius: 8px; border-right: 4px solid #00acc1;">
                    <p><strong>🏷 <?php echo esc_html(get_option('eitaa_name', 'فروشگاه اینترنتی')); ?></strong></p>
                    <p><em><?php echo esc_html(get_option('eitaa_slogan', 'بهترین کیفیت، بهترین قیمت')); ?></em></p>
                    <hr style="border: 1px dashed #ccc;">
                    <p><strong>🛍 </strong> نام محصول اینجا نمایش داده می‌شود</p>
                    <p><strong>📝 </strong> خلاصه کوتاهی از محصول...</p>
                    <p><strong>💰 </strong> ۱,۲۰۰,۰۰۰ تومان</p>
                    <!-- <p><strong>🔗 </strong> <?php echo home_url('/product/sample-product/'); ?></p> -->
                    <hr style="border: 1px dashed #ccc;">
                    <p style="color: #666; font-style: italic;"><?php echo nl2br(esc_html(get_option('eitaa_footer_text', '🌐 برای مشاهده محصول به سایت ما مراجعه کنید'))); ?></p>
                </div>
            </div>
        </div>
        
        <script type="text/javascript">
            jQuery(document).ready(function($) {
                $('#test-eitaa-connection').on('click', function() {
                    var $btn = $(this);
                    var $result = $('#test-connection-result');
                    
                    $btn.prop('disabled', true);
                    $result.html('در حال بررسی...').css('color', '#666');
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'send_to_eitaa',
                            test_connection: true,
                            token: $('#eitaa_token').val(),
                            chat_id: $('#eitaa_chat_id').val(),
                            nonce: '<?php echo wp_create_nonce('eitaa_test_nonce'); ?>'
                        },
                        success: function(response) {
                            if (response.success) {
                                $result.html('✅ اتصال برقرار است').css('color', '#46b450');
                            } else {
                                $result.html('❌ خطا: ' + response.data).css('color', '#dc3232');
                            }
                        },
                        error: function() {
                            $result.html('❌ خطا در برقراری ارتباط').css('color', '#dc3232');
                        },
                        complete: function() {
                            $btn.prop('disabled', false);
                        }
                    });
                });
            });
        </script>
        <?php
    }
    
    /**
     * اضافه کردن ستون جدید برای نام و شعار
     */
    public function add_info_column($columns) {
        $columns['seller_info'] = 'فروشنده';
        return $columns;
    }
    
    /**
     * نمایش نام و شعار زیر هر محصول
     */
    public function display_name_and_slogan($column, $post_id) {
        if ($column == 'seller_info') {
            $name = get_option('eitaa_name', 'فروشگاه اینترنتی');
            $slogan = get_option('eitaa_slogan', 'بهترین کیفیت، بهترین قیمت');
            
            echo '<div style="background: #f9f9f9; padding: 8px; border-radius: 4px; border-right: 3px solid #00acc1;">';
            echo '<strong>' . esc_html($name) . '</strong>';
            if (!empty($slogan)) {
                echo '<p style="margin: 5px 0 0 0; color: #666; font-size: 12px;">' . esc_html($slogan) . '</p>';
            }
            echo '</div>';
        }
    }
    
    /**
     * اضافه کردن دکمه ارسال به ایتا به اکشن‌های محصول
     */
    public function add_send_button($actions, $post) {
        // فقط برای محصولات
        if ($post->post_type !== 'product') {
            return $actions;
        }
        
        $product = wc_get_product($post->ID);
        
        if (!$product) {
            return $actions;
        }
        
        $product_name = $product->get_name();
        $product_image = wp_get_attachment_image_url($product->get_image_id(), 'full');
        $product_excerpt = $product->get_short_description();
        $product_price = $product->get_price();
        $product_url = get_permalink($post->ID);
        
        if (!$product_image) {
            $product_image = wc_placeholder_img_src('full');
        }
        
        // اضافه کردن دکمه ارسال به ایتا
        $actions['send_to_eitaa'] = sprintf(
            '<a href="#" class="send-to-eitaa-btn" data-product-id="%s" data-product-name="%s" data-product-image="%s" data-product-excerpt="%s" data-product-price="%s" data-product-url="%s" style="color: #00acc1; font-weight: bold;">📤 ارسال به ایتا</a>',
            esc_attr($post->ID),
            esc_attr($product_name),
            esc_url($product_image),
            esc_attr($product_excerpt),
            esc_attr($product_price),
            esc_url($product_url)
        );
        
        return $actions;
    }
    
    /**
     * پردازش ارسال به ایتا
     */
    public function handle_send_to_eitaa() {
        // بررسی درخواست تست
        if (isset($_POST['test_connection'])) {
            $this->test_eitaa_connection();
            return;
        }
        
        // بررسی nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'send_to_eitaa_nonce')) {
            wp_send_json_error('درخواست نامعتبر');
            return;
        }
        
        $product_id = intval($_POST['product_id']);
        $product = wc_get_product($product_id);
        
        if (!$product) {
            wp_send_json_error('محصول یافت نشد');
            return;
        }
        
        // دریافت تنظیمات
        $name = get_option('eitaa_name', 'فروشگاه اینترنتی');
        $slogan = get_option('eitaa_slogan', 'بهترین کیفیت، بهترین قیمت');
        $token = get_option('eitaa_token');
        $chat_id = get_option('eitaa_chat_id');
        $footer_text = get_option('eitaa_footer_text', '🌐 برای مشاهده محصول به سایت ما مراجعه کنید');
        
        if (empty($token)) {
            wp_send_json_error('توکن ایتا در تنظیمات وارد نشده است');
            return;
        }
        
        if (empty($chat_id)) {
            wp_send_json_error('شناسه مقصد در تنظیمات وارد نشده است');
            return;
        }
        
        // ساخت متن پیام
        $product_name = $product->get_name();
        $product_excerpt = $product->get_short_description();
        $product_price = $product->get_price();
        $product_weight = $product->get_weight(); // دریافت وزن محصول
        $product_image = wp_get_attachment_image_url($product->get_image_id(), 'full');
        
        // دریافت قیمت طلا از شورتکد
        $gold_price = do_shortcode('[wpg-price item=gold18 price=1 jalali=1 currency=1 separator=" "]');

        // دریافت اجرت ساخت از شورتکد
        // روش دیگه: تنظیم global $post قبل از اجرای شورتکد
        global $post;
        $original_post = $post;
        $post = get_post($product_id);
        setup_postdata($post);
        $production_fee = do_shortcode('[wp-parameter-details unique_key="production_fee" title="اجرت ساخت:"]');
        wp_reset_postdata();
        $post = $original_post;
        
        // لینک محصول - استفاده از لینک کوتاه
        $product_url = wp_get_shortlink($product_id);
        // اگه لینک کوتاه وجود نداشت، از لینک معمولی استفاده کن
        if (empty($product_url)) {
            $product_url = get_permalink($product_id);
        }
        
        if (empty($product_excerpt)) {
            $product_excerpt = '';
        } else {
            // پاکسازی HTML از توضیحات
            $product_excerpt = $this->clean_text($product_excerpt);
        }
        
        // پاکسازی نام و شعار و فوتر (احتیاطی)
        $name = $this->clean_text($name);
        $slogan = $this->clean_text($slogan);
        $footer_text = $this->clean_text($footer_text);
        $product_name = $this->clean_text($product_name);
        
        // فرمت قیمت
        $formatted_price = number_format($product_price) . ' تومان';
        
        // فرمت وزن (اگه وزن وجود داشته باشه)
        $weight_text = '';
        if (!empty($product_weight)) {
            $weight_unit = get_option('woocommerce_weight_unit'); // دریافت واحد وزن
            
            // تبدیل واحد به فارسی
            $persian_unit = '';
            switch ($weight_unit) {
                case 'kg':
                    $persian_unit = 'کیلوگرم';
                    break;
                case 'g':
                    $persian_unit = 'گرم';
                    break;
                case 'lbs':
                    $persian_unit = 'پوند';
                    break;
                case 'oz':
                    $persian_unit = 'اونس';
                    break;
                default:
                    $persian_unit = $weight_unit; // اگه واحد دیگه‌ای بود، همون رو نشون بده
            }
            
            $weight_text = "🔸وزن {$product_weight} {$persian_unit}\n";
        }
        
        // ساخت متن اصلی با نام و شعار فروشنده
        if(!empty($name) || !empty($slogan)){
            $message = "{$name}\n";
            $message .= "{$slogan}\n";
            $message .= "──────────────\n";
        }
        $message .= "☘️ {$product_name}\n";
        if(!empty($product_excerpt)){
            $message .= "{$product_excerpt}\n";
        }
        $message .= $weight_text; // اضافه کردن وزن محصول
        // و بعدا توی ساخت پیام:
        if (!empty($production_fee)) {
            // پاکسازی تگ‌های HTML از اجرت ساخت
            $production_fee_clean = $this->clean_text($production_fee);
            if($production_fee_clean == "اجرت ساخت: 0%"){
                $message .= "🔸 بدون اجرت\n";
            }else{
                $message .= "🔸 {$production_fee_clean}\n";
            }
            
        }
        $message .= "\n"; 
        // اضافه کردن قیمت طلا به پیام (اگه وجود داشته باشه)
        if (!empty($gold_price)) {
            // پاکسازی تگ‌های HTML از قیمت طلا
            $gold_price_clean = $this->clean_text($gold_price);
            $message .= "💰 قیمت لحظه‌ای طلا: {$gold_price_clean}\n";
        }
        $message .= "💵 قیمت محصول: {$formatted_price}\n";
        $message .= "\n";
        $message .= "⬅️ لینک خرید از سایت {$product_url}";
        if(!empty($footer_text)){
            $message .= "\n\n";
            $message .= "──────────────\n";
            $message .= "{$footer_text}";
        }
        
        // ارسال به ایتا - فقط با متد sendFile
        $result = $this->send_to_eitaa_api($token, $chat_id, $message, $product_image);
        
        if ($result['success']) {
            wp_send_json_success('✅ پیام با عکس با موفقیت به ایتا ارسال شد');
        } else {
            wp_send_json_success('⚠️ پیام بدون عکس ارسال شد (خطا: ' . $result['error'] . ')');
        }
    }

    /**
     * پاک کردن تگ‌های HTML از متن
     */
    private function clean_text($text) {
        // حذف تمام تگ‌های HTML
        $text = wp_strip_all_tags($text);
        
        // تبدیل موجودیت‌های HTML به کاراکترهای معمولی
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        
        // حذف فضاهای خالی اضافی
        $text = preg_replace('/\s+/', ' ', $text);
        
        // trim کردن متن
        $text = trim($text);
        
        return $text;
    }
        
    /**
     * تست اتصال به ایتا
     */
    private function test_eitaa_connection() {
        $token = isset($_POST['token']) ? sanitize_text_field($_POST['token']) : '';
        $chat_id = isset($_POST['chat_id']) ? sanitize_text_field($_POST['chat_id']) : '';
        
        if (empty($token)) {
            wp_send_json_error('توکن وارد نشده است');
            return;
        }
        
        if (empty($chat_id)) {
            wp_send_json_error('شناسه مقصد وارد نشده است');
            return;
        }
        
        // تست با متد getMe
        $url = "https://eitaayar.ir/api/{$token}/getMe";
        
        $response = wp_remote_get($url, array(
            'timeout' => 30
        ));
        
        if (is_wp_error($response)) {
            wp_send_json_error('خطا در ارتباط با سرور ایتا');
            return;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['ok']) && $data['ok'] === true) {
            // تست ارسال یک پیام ساده
            $test_message = "✅ تست اتصال موفقیت‌آمیز بود\n\n";
            $test_message .= "افزونه ارسال اطلاعات محصولات به ایتا با موفقیت متصل شد.";
            
            $send_test = $this->send_text_message($token, $chat_id, $test_message);
            
            if ($send_test['success']) {
                wp_send_json_success('اتصال برقرار است و پیام تست ارسال شد');
            } else {
                wp_send_json_success('اتصال برقرار است اما در ارسال پیام تست مشکل وجود دارد');
            }
        } else {
            wp_send_json_error('توکن نامعتبر است');
        }
    }
    
    /**
     * ارسال به API ایتا - فقط با متد sendFile
     */
    private function send_to_eitaa_api($token, $chat_id, $text, $image_url) {
        // اگه عکس نباشه، خطا بده
        if (empty($image_url)) {
            return array('success' => false, 'error' => 'عکسی برای ارسال وجود ندارد');
        }
        
        // استفاده از متد sendFile
        $url = "https://eitaayar.ir/api/{$token}/sendFile";
        
        // دانلود عکس
        $image_data = wp_remote_get($image_url, array(
            'timeout' => 60,
            'sslverify' => false
        ));
        
        if (is_wp_error($image_data)) {
            $error_message = $image_data->get_error_message();
            return array('success' => false, 'error' => "خطا در دانلود عکس: {$error_message}");
        }
        
        $response_code = wp_remote_retrieve_response_code($image_data);
        if ($response_code != 200) {
            return array('success' => false, 'error' => "خطا در دانلود عکس - کد خطا: {$response_code}");
        }
        
        $image_content = wp_remote_retrieve_body($image_data);
        if (empty($image_content)) {
            return array('success' => false, 'error' => 'محتوای عکس دریافت نشد');
        }
        
        // تشخیص پسوند فایل
        $path_parts = pathinfo($image_url);
        $extension = isset($path_parts['extension']) ? strtolower($path_parts['extension']) : 'jpg';
        $filename = "product." . $extension;
        
        // تشخیص MIME Type
        $mime_types = array(
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp'
        );
        $mime_type = isset($mime_types[$extension]) ? $mime_types[$extension] : 'image/jpeg';
        
        // ارسال با multipart/form-data
        $boundary = wp_generate_password(24, false);
        
        $body = "--{$boundary}\r\n";
        $body .= "Content-Disposition: form-data; name=\"chat_id\"\r\n\r\n";
        $body .= $chat_id . "\r\n";
        
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Disposition: form-data; name=\"caption\"\r\n\r\n";
        $body .= $text . "\r\n";
        
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Disposition: form-data; name=\"file\"; filename=\"{$filename}\"\r\n";
        $body .= "Content-Type: {$mime_type}\r\n\r\n";
        $body .= $image_content . "\r\n";
        $body .= "--{$boundary}--\r\n";
        
        $response = wp_remote_post($url, array(
            'headers' => array(
                'Content-Type' => "multipart/form-data; boundary={$boundary}"
            ),
            'body' => $body,
            'timeout' => 60,
            'sslverify' => false
        ));
        
        if (is_wp_error($response)) {
            $error_message = $response->get_error_message();
            return array('success' => false, 'error' => "خطا در ارسال به سرور ایتا: {$error_message}");
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        $data = json_decode($response_body, true);
        
        // بررسی پاسخ
        if (isset($data['ok']) && $data['ok'] === true) {
            return array('success' => true, 'data' => $data);
        } else {
            // خطای دقیق از سمت API
            $error_msg = 'خطای ناشناخته';
            if (isset($data['description'])) {
                $error_msg = $data['description'];
            } elseif (isset($data['error'])) {
                $error_msg = $data['error'];
            } elseif (!empty($response_body)) {
                $error_msg = 'پاسخ دریافتی: ' . substr($response_body, 0, 200);
            } else {
                $error_msg = "کد خطا: {$response_code}";
            }
            
            return array('success' => false, 'error' => $error_msg);
        }
    }
    /**
     * ارسال متن ساده به ایتا
     */
    private function send_text_message($token, $chat_id, $text) {
        $url = "https://eitaayar.ir/api/{$token}/sendMessage";
        
        $response = wp_remote_post($url, array(
            'headers' => array(
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode(array(
                'chat_id' => $chat_id,
                'text' => $text
            )),
            'timeout' => 30
        ));
        
        if (is_wp_error($response)) {
            return array('success' => false, 'error' => 'خطا در ارسال به سرور');
        }
        
        $response_body = wp_remote_retrieve_body($response);
        $data = json_decode($response_body, true);
        
        if (isset($data['ok']) && $data['ok'] === true) {
            return array('success' => true, 'data' => $data);
        } else {
            $error_msg = isset($data['description']) ? $data['description'] : 'خطای ناشناخته';
            return array('success' => false, 'error' => $error_msg);
        }
    }
    
    /**
     * اضافه کردن استایل به صفحه مدیریت
     */
    public function enqueue_admin_scripts($hook) {
        global $post_type;
        
        // فقط در صفحه لیست محصولات یا صفحه تنظیمات
        if (($hook == 'edit.php' && $post_type == 'product') || $hook == 'settings_page_send-products-to-eitaa') {
            // اضافه کردن استایل
            wp_add_inline_style('wp-admin', '
                .send-to-eitaa-btn {
                    cursor: pointer !important;
                    transition: all 0.3s ease !important;
                }
                .send-to-eitaa-btn:hover {
                    transform: scale(1.05) !important;
                    text-decoration: none !important;
                }
                .eitaa-product-modal {
                    position: fixed;
                    top: 50%;
                    left: 50%;
                    transform: translate(-50%, -50%);
                    background: white;
                    padding: 25px;
                    border-radius: 12px;
                    box-shadow: 0 5px 30px rgba(0,0,0,0.3);
                    z-index: 100000;
                    max-width: 400px;
                    width: 90%;
                    text-align: center;
                    animation: eitaaModalFadeIn 0.3s;
                    direction: rtl;
                }
                @keyframes eitaaModalFadeIn {
                    from {
                        opacity: 0;
                        transform: translate(-50%, -60%);
                    }
                    to {
                        opacity: 1;
                        transform: translate(-50%, -50%);
                    }
                }
                .eitaa-product-modal-overlay {
                    position: fixed;
                    top: 0;
                    left: 0;
                    right: 0;
                    bottom: 0;
                    background: rgba(0,0,0,0.7);
                    z-index: 99999;
                    animation: eitaaOverlayFadeIn 0.3s;
                }
                @keyframes eitaaOverlayFadeIn {
                    from { opacity: 0; }
                    to { opacity: 1; }
                }
                .eitaa-product-modal img {
                    max-width: 100%;
                    height: auto;
                    border-radius: 8px;
                    margin-bottom: 15px;
                    border: 3px solid #f0f0f0;
                }
                .eitaa-product-modal h3 {
                    margin: 10px 0;
                    color: #333;
                    font-size: 18px;
                    font-weight: bold;
                }
                .eitaa-product-modal p {
                    color: #666;
                    margin: 5px 0;
                    text-align: right;
                }
                .eitaa-product-modal .product-price {
                    font-size: 16px;
                    color: #00acc1;
                    font-weight: bold;
                }
                .eitaa-close-modal {
                    margin: 10px 5px;
                    padding: 8px 20px;
                    background: #dc3545;
                    color: white;
                    border: none;
                    border-radius: 4px;
                    cursor: pointer;
                    font-size: 14px;
                    transition: all 0.3s;
                }
                .eitaa-close-modal:hover {
                    background: #c82333;
                }
                .eitaa-send-btn {
                    margin: 10px 5px;
                    padding: 8px 20px;
                    background: #00acc1;
                    color: white;
                    border: none;
                    border-radius: 4px;
                    cursor: pointer;
                    font-size: 14px;
                    transition: all 0.3s;
                }
                .eitaa-send-btn:hover {
                    background: #00838f;
                }
                .eitaa-product-id {
                    background: #f0f0f0;
                    padding: 5px 10px;
                    border-radius: 4px;
                    font-family: monospace;
                    font-size: 14px;
                    margin: 10px 0;
                    display: inline-block;
                }
                
                /* استایل برای ستون فروشنده */
                .column-seller_info {
                    width: 200px;
                }
                
                .eitaa-loading {
                    display: inline-block;
                    width: 20px;
                    height: 20px;
                    border: 3px solid #f3f3f3;
                    border-top: 3px solid #00acc1;
                    border-radius: 50%;
                    animation: spin 1s linear infinite;
                }
                @keyframes spin {
                    0% { transform: rotate(0deg); }
                    100% { transform: rotate(360deg); }
                }
            ');
        }
    }
    
    /**
     * اضافه کردن جاوااسکریپت به فوتر صفحه مدیریت
     */
    public function add_admin_js() {
        global $hook_suffix, $post_type;
        
        // فقط در صفحه لیست محصولات
        if ($hook_suffix == 'edit.php' && $post_type == 'product') {
            $eitaa_token = get_option('eitaa_token');
            $eitaa_chat_id = get_option('eitaa_chat_id');
            $seller_name = get_option('eitaa_name', 'فروشگاه اینترنتی');
            $seller_slogan = get_option('eitaa_slogan', 'بهترین کیفیت، بهترین قیمت');
            ?>
            <script type="text/javascript">
                jQuery(document).ready(function($) {
                    // تابع نمایش مودال
                    function showProductModal(productData) {
                        // پاک کردن مودال‌های قبلی
                        $('.eitaa-product-modal, .eitaa-product-modal-overlay').remove();
                        
                        // فرمت قیمت
                        var price = productData.price ? Number(productData.price).toLocaleString('fa-IR') + ' تومان' : 'تماس بگیرید';
                        var excerpt = productData.excerpt ? productData.excerpt : 'توضیحاتی موجود نیست';
                        
                        // ایجاد overlay
                        $('body').append('<div class="eitaa-product-modal-overlay"></div>');
                        
                        // ایجاد modal
                        var modal = '<div class="eitaa-product-modal">' +
                            '<img src="' + productData.image + '" alt="' + productData.name + '">' +
                            '<h3>' + productData.name + '</h3>' +
                            '<p><strong>📝 توضیحات:</strong> ' + excerpt + '</p>' +
                            '<p class="product-price"><strong>💰 قیمت:</strong> ' + price + '</p>' +
                            '<p><strong>🔗 لینک:</strong> <a href="' + productData.url + '" target="_blank">مشاهده محصول</a></p>';
                        
                        // اگر تنظیمات ایتا پر شده باشه، دکمه ارسال نشون بده
                        <?php if (!empty($eitaa_token) && !empty($eitaa_chat_id)): ?>
                        modal += '<div style="margin-top: 15px;">' +
                            '<button class="eitaa-send-btn" data-product-id="' + productData.id + '">📤 تایید و ارسال به ایتا</button>' +
                            '<button class="eitaa-close-modal">❌ انصراف</button>' +
                            '</div>';
                        <?php else: ?>
                        modal += '<div style="margin-top: 15px;">' +
                            '<button class="eitaa-close-modal">❌ بستن</button>' +
                            '</div>' +
                            '<p style="color: #f00; font-size: 12px;">⚠️ برای ارسال به ایتا، لطفاً ابتدا تنظیمات را تکمیل کنید</p>';
                        <?php endif; ?>
                        
                        modal += '</div>';
                        
                        $('body').append(modal);
                        
                        // بستن modal با کلیک روی دکمه بستن یا overlay
                        $('.eitaa-close-modal, .eitaa-product-modal-overlay').on('click', function() {
                            $('.eitaa-product-modal, .eitaa-product-modal-overlay').fadeOut(300, function() {
                                $(this).remove();
                            });
                        });
                        
                        // ارسال به ایتا
                        $('.eitaa-send-btn').on('click', function() {
                            var $btn = $(this);
                            var productId = $btn.data('product-id');
                            
                            $btn.prop('disabled', true).html('<span class="eitaa-loading"></span> در حال ارسال...');
                            
                            $.ajax({
                                url: ajaxurl,
                                type: 'POST',
                                data: {
                                    action: 'send_to_eitaa',
                                    product_id: productId,
                                    nonce: '<?php echo wp_create_nonce('send_to_eitaa_nonce'); ?>'
                                },
                                success: function(response) {
                                    if (response.success) {
                                        alert('✅ ' + response.data);
                                        $('.eitaa-product-modal, .eitaa-product-modal-overlay').fadeOut(300, function() {
                                            $(this).remove();
                                        });
                                    } else {
                                        alert('❌ ' + response.data);
                                        $btn.prop('disabled', false).text('📤 تایید و ارسال به ایتا');
                                    }
                                },
                                error: function() {
                                    alert('❌ خطا در برقراری ارتباط');
                                    $btn.prop('disabled', false).text('📤 تایید و ارسال به ایتا');
                                }
                            });
                        });
                        
                        // بستن با دکمه ESC
                        $(document).on('keyup.eitaa', function(e) {
                            if (e.key === 'Escape') {
                                $('.eitaa-product-modal, .eitaa-product-modal-overlay').fadeOut(300, function() {
                                    $(this).remove();
                                });
                                $(document).off('keyup.eitaa');
                            }
                        });
                    }
                    
                    // کلیک روی دکمه ارسال به ایتا
                    $(document).on('click', '.send-to-eitaa-btn', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        
                        var $btn = $(this);
                        var productData = {
                            id: $btn.data('product-id'),
                            name: $btn.data('product-name'),
                            image: $btn.data('product-image'),
                            excerpt: $btn.data('product-excerpt'),
                            price: $btn.data('product-price'),
                            url: $btn.data('product-url')
                        };
                        
                        showProductModal(productData);
                    });
                });
            </script>
            <?php
        }
    }
}


// راه‌اندازی افزونه
new Send_Products_To_Eitaa();