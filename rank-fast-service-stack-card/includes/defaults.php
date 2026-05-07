<?php
/**
 * Default plugin settings (5 prebuilt service cards).
 *
 * The "slug" controls per-card layout (top padding, image margin, tag style)
 * via the .rf-card-{slug} class. Don't change slugs unless you also update
 * the CSS rules that match them.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Returns the full default settings array.
 *
 * @return array
 */
function rfsstack_default_settings() {
    return array(
        'cards' => array(
            array(
                'slug'        => 'dev',
                'title'       => 'Shopify Store Development',
                'description' => 'Rajimul builds high-performing Shopify stores from Figma, custom design, or brand requirements with clean structure, responsive layout and conversion-focused user experience.',
                'tags'        => array(
                    'Figma to Shopify development',
                    'Custom Shopify theme development',
                    'Responsive storefront design',
                    'Product and collection setup',
                    'Payment gateway setup',
                    'Shipping and tax configuration',
                    'Shopify app integration',
                    'Store launch support',
                ),
                'image_url'   => 'https://rankfastllc.com/wp-content/uploads/2026/05/dev_400x500.svg',
                'image_alt'   => 'Shopify Store Development',
                'bg_left'     => '#442af5',
                'bg_right'    => '#050509',
                'card_bg'     => '#050509',
                'strip_color' => '#442af5',
            ),
            array(
                'slug'        => 'customize',
                'title'       => 'Shopify Store Customization',
                'description' => 'Rajimul customizes existing Shopify stores with better design, improved sections, smoother layout, and storefront features that match the brand properly.',
                'tags'        => array(
                    'Shopify theme customization',
                    'UI / UX improvements',
                    'Custom section development',
                    'Homepage and product page updates',
                    'Store layout modifications',
                    'App-based feature setup',
                    'Theme update support',
                ),
                'image_url'   => 'https://rankfastllc.com/wp-content/uploads/2026/05/customization_400x500.svg',
                'image_alt'   => 'Shopify Store Customization',
                'bg_left'     => '#ffffff',
                'bg_right'    => '#f1f0eb',
                'card_bg'     => '#f5f5f2',
                'strip_color' => '#f5f5f2',
            ),
            array(
                'slug'        => 'performance',
                'title'       => 'Shopify Performance<br>Optimization',
                'description' => 'Rajimul improves Shopify store speed, Core Web Vitals, and overall performance to create a faster shopping experience for customers.',
                'tags'        => array(
                    'Shopify speed optimization',
                    'Core Web Vitals improvement',
                    'Image and media optimization',
                    'Script and app cleanup',
                    'Theme code optimization',
                    'Performance audit and fixes',
                ),
                'image_url'   => 'https://rankfastllc.com/wp-content/uploads/2026/05/performance_400x500.svg',
                'image_alt'   => 'Shopify Performance Optimization',
                'bg_left'     => '#ffd400',
                'bg_right'    => '#f2c600',
                'card_bg'     => '#ffd400',
                'strip_color' => '#ffd400',
            ),
            array(
                'slug'        => 'features',
                'title'       => 'Shopify Custom Features',
                'description' => 'Rajimul develops custom Shopify features, sections, and storefront functionality to make stores more flexible, interactive and business-ready.',
                'tags'        => array(
                    'Custom Shopify sections',
                    'Advanced storefront interactions',
                    'Custom cart features',
                    'Product filter setup',
                    'Bundle and offer features',
                    'Third-party integration',
                    'Custom Shopify functionality',
                ),
                'image_url'   => 'https://rankfastllc.com/wp-content/uploads/2026/05/features_400x500.svg',
                'image_alt'   => 'Shopify Custom Features',
                'bg_left'     => '#ff491d',
                'bg_right'    => '#ee6500',
                'card_bg'     => '#ff491d',
                'strip_color' => '#ff491d',
            ),
            array(
                'slug'        => 'support',
                'title'       => 'Shopify Development Support',
                'description' => 'Rajimul provides ongoing Shopify development support for store owners, designers, agencies and ecommerce teams who need reliable technical help.',
                'tags'        => array(
                    'Ongoing Shopify support',
                    'Bug fixing and maintenance',
                    'Store updates and improvements',
                    'UI and storefront adjustments',
                    'New feature development',
                    'Long-term technical support',
                ),
                'image_url'   => 'https://rankfastllc.com/wp-content/uploads/2026/05/support_400x500.svg',
                'image_alt'   => 'Shopify Development Support',
                'bg_left'     => '#242424',
                'bg_right'    => '#091016',
                'card_bg'     => '#242424',
                'strip_color' => '#242424',
            ),
        ),
        'custom_css' => '',
    );
}

/**
 * Allowed style-preset slugs. Each slug maps to a per-card visual preset
 * (text color, top padding, image margin, tag style) baked into the CSS.
 *
 * @return array
 */
function rfsstack_allowed_slugs() {
    return array( 'dev', 'customize', 'performance', 'features', 'support' );
}

/**
 * Human-readable labels for each style preset (shown in the admin dropdown).
 *
 * @return array
 */
function rfsstack_slug_labels() {
    return array(
        'dev'         => __( 'Dark / Purple (white text)', 'rank-fast-service-stack-card' ),
        'customize'   => __( 'Light / Cream (black text)', 'rank-fast-service-stack-card' ),
        'performance' => __( 'Yellow (black text)', 'rank-fast-service-stack-card' ),
        'features'    => __( 'Orange / Red (white text)', 'rank-fast-service-stack-card' ),
        'support'     => __( 'Dark Slate (white text)', 'rank-fast-service-stack-card' ),
    );
}

/**
 * Return a blank card record with sensible defaults (used for newly added cards
 * and as a fallback template when merging saved cards).
 *
 * @return array
 */
function rfsstack_blank_card_data() {
    return array(
        'slug'        => 'dev',
        'title'       => '',
        'description' => '',
        'tags'        => array(),
        'image_url'   => '',
        'image_alt'   => '',
        'bg_left'     => '#442af5',
        'bg_right'    => '#050509',
        'card_bg'     => '#050509',
        'strip_color' => '#442af5',
    );
}
