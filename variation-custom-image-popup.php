<?php
/**
 * Plugin Name: Woo Variation Image Popup (Inline)
 * Description: Show variation custom images in a popup gallery with feature image
 * Version: 1.0.0
 * Author: Your Name
 */

if (!defined('ABSPATH')) exit;









/*=========================================================================
                            WooCommerce Overwride
==========================================================================*/ 


// Add Custom Field in WooCommerce Variation
// 1. Meta Box UI
function variation_custom_meta_field($loop, $variation_data, $variation){

    $image_id  = get_post_meta($variation->ID, '_variation_custom_image_id', true);
    $image_url = $image_id ? wp_get_attachment_image_url($image_id, 'thumbnail') : '';

    ?>
        <div class="form-row form-row-full variation-custom-image-wrap">
            <label><strong>Variation Custom Image</strong></label>

            <div style="display:flex;align-items:center;gap:10px;">
                <img class="variation-custom-image-preview"
                        src="<?php echo esc_url($image_url); ?>"
                        style="width:60px;<?php echo $image_url ? '' : 'display:none;'; ?>">

                <input type="hidden"
                        class="variation-custom-image-id"
                        name="variation_custom_image[<?php echo esc_attr($loop); ?>]"
                        value="<?php echo esc_attr($image_id); ?>">

                <button type="button" class="button upload-variation-custom-image">
                    Upload
                </button>

                <button type="button"
                        class="button remove-variation-custom-image"
                        <?php echo $image_url ? '' : 'style="display:none;"'; ?>>
                    Remove
                </button>
            </div>
        </div>
    <?php

}
add_action('woocommerce_variation_options_pricing' , 'variation_custom_meta_field', 10,3);


// 2. Save Meta Data
function save_variation_custom_meta($variation, $i){
    if (isset($_POST['variation_custom_image'][$i])) {
        $variation->update_meta_data(
            '_variation_custom_image_id',
            absint($_POST['variation_custom_image'][$i])
        );
    }
}
add_action('woocommerce_admin_process_variation_object', 'save_variation_custom_meta', 10 , 2);


// 3. Add jQuerry
function variation_custom_meta_js(){

     if (!function_exists('get_current_screen')) return;
    $screen = get_current_screen();
    if (!$screen || $screen->id !== 'product') return;
    ?>
    <script>
        jQuery(function ($) {

            let frame;

            function triggerVariationSave(wrap) {
                wrap.find('.variation-custom-image-id').trigger('change');

                $('#variable_product_options')
                    .trigger('woocommerce_variations_input_changed')
                    .trigger('woocommerce_variations_changed');
            }

            // Upload image
            $(document).on('click', '.upload-variation-custom-image', function (e) {
                e.preventDefault();

                let wrap = $(this).closest('.variation-custom-image-wrap');

                frame = wp.media({
                    title: 'Select Variation Image',
                    multiple: false
                });

                frame.on('select', function () {
                    let attachment = frame.state().get('selection').first().toJSON();

                    wrap.find('.variation-custom-image-id').val(attachment.id);
                    wrap.find('.variation-custom-image-preview')
                        .attr('src', attachment.sizes.thumbnail.url)
                        .show();

                    wrap.find('.remove-variation-custom-image').show();

                    triggerVariationSave(wrap);
                });

                frame.open();
            });

            // Remove image
            $(document).on('click', '.remove-variation-custom-image', function () {
                let wrap = $(this).closest('.variation-custom-image-wrap');

                wrap.find('.variation-custom-image-id').val('');
                wrap.find('.variation-custom-image-preview').hide();
                $(this).hide();

                triggerVariationSave(wrap);
            });

        });
    </script>
    <?php
}
add_action('admin_footer','variation_custom_meta_js');



add_filter(
    'woocommerce_available_variation',
    function ($data, $product, $variation) {

        $image_id = get_post_meta(
            $variation->get_id(),
            '_variation_custom_image_id',
            true
        );

        $data['custom_image'] = $image_id
            ? wp_get_attachment_image_url($image_id, 'large')
            : '';

        return $data;
    },
    10,
    3
);








/**
 * Add Button below Add to Cart
 */
add_action('woocommerce_after_add_to_cart_button', function () {
    ?>
    <button type="button" id="vcip-open-popup" class="button alt">
        ENGRAVE YOUR WALLET
    </button>
    <?php
});

/**
 * Popup HTML + Inline CSS + Inline JS
 */
add_action('wp_footer', function () {
    if (!is_product()) return;
    ?>

    <!-- ================= POPUP CSS (INLINE) ================= -->
    <style>
        #vcip-modal{
            position:fixed;
            inset:0;
            z-index:9999;
            display:none;
        }
        .vcip-overlay{
            position:absolute;
            inset:0;
            background:rgba(0,0,0,.75);
        }
        .vcip-modal-content{
            position:relative;
            max-width:900px;
            max-height:80vh;
            margin:5% auto;
            background:#fff;
            padding:20px;
            overflow-y:auto;
        }
        .vcip-close{
            position:absolute;
            top:10px;
            right:15px;
            font-size:28px;
            cursor:pointer;
        }
        .vcip-slider{
            display:grid;
            grid-template-columns:repeat(auto-fill,minmax(180px,1fr));
            gap:15px;
        }
        .vcip-gallery-item{
            border:1px solid #eee;
            padding:5px;
        }
        .vcip-gallery-item img{
            width:100%;
            height:auto;
            display:block;
        }
        .vcip-empty{
            text-align:center;
            padding:40px 0;
            font-size:16px;
        }
        .feature-image img{
            width:100%;
            max-width:100%;
            margin-bottom:20px;
        }
    </style>

    <!-- ================= POPUP HTML ================= -->
    <div id="vcip-modal">
        <div class="vcip-overlay"></div>

        <div class="vcip-modal-content">
            <span class="vcip-close">&times;</span>

            <!-- FEATURE IMAGE (STATIC) -->
            <div class="vcip-gallery-item feature-image">
                <img src="FEATURE_IMAGE_URL_HERE" alt="">
            </div>

            <!-- VARIATION GALLERY -->
            <div class="vcip-slider"></div>
        </div>
    </div>

    <!-- ================= POPUP JS (INLINE) ================= -->
    <script>
    jQuery(function ($) {

        $('#vcip-open-popup').on('click', function () {

            let html = '';
            let images = [];

            const variations = $('.variations_form').data('product_variations');

            if (variations && variations.length) {
                variations.forEach(function (variation) {
                    if (variation.custom_image) {
                        images.push(variation.custom_image);
                    }
                });
            }

            // remove duplicates
            images = [...new Set(images)];

            if (images.length === 0) {
                html = '<p class="vcip-empty">No images available.</p>';
            } else {
                images.forEach(function (img) {
                    html += `
                        <div class="vcip-gallery-item">
                            <img src="${img}" alt="">
                        </div>
                    `;
                });
            }

            $('.vcip-slider').html(html);
            $('#vcip-modal').fadeIn();
        });

        // close popup
        $(document).on('click', '.vcip-close, .vcip-overlay', function () {
            $('#vcip-modal').fadeOut();
        });

    });
    </script>

    <?php
});
