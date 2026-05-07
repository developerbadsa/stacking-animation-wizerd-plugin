<?php
/**
 * Plugin Name:       Rank Fast Service Stack Card
 * Plugin URI:        https://rankfastllc.com/
 * Description:       Sticky stacked-card service section. Embed anywhere via the [rankfast_service_stack_card] shortcode and edit every card from the admin panel.
 * Version:           1.0.0
 * Author:            Ranfast
 * Author URI:        https://rankfastllc.com/
 * Requires at least: 5.5
 * Requires PHP:      7.2
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rank-fast-service-stack-card
 *
 * Plugin credit: Rank Fast by Rahim Badsa
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'RFSSTACK_VERSION',    '1.0.0' );
define( 'RFSSTACK_FILE',       __FILE__ );
define( 'RFSSTACK_DIR',        plugin_dir_path( __FILE__ ) );
define( 'RFSSTACK_URL',        plugin_dir_url( __FILE__ ) );
define( 'RFSSTACK_BASENAME',   plugin_basename( __FILE__ ) );
define( 'RFSSTACK_OPTION_KEY', 'rfsstack_settings' );
define( 'RFSSTACK_SHORTCODE',  'rankfast_service_stack_card' );

require_once RFSSTACK_DIR . 'includes/defaults.php';
require_once RFSSTACK_DIR . 'includes/frontend-render.php';

if ( is_admin() ) {
    require_once RFSSTACK_DIR . 'includes/admin-page.php';
}

/**
 * Activation: seed default settings if not present.
 */
function rfsstack_activate() {
    if ( false === get_option( RFSSTACK_OPTION_KEY ) ) {
        add_option( RFSSTACK_OPTION_KEY, rfsstack_default_settings() );
    }
}
register_activation_hook( __FILE__, 'rfsstack_activate' );

/**
 * Return saved cards (any number — admin can add or remove cards). Falls back
 * to the 5 prebuilt defaults when the option is empty/corrupted.
 *
 * @return array
 */
function rfsstack_get_cards() {
    $settings = get_option( RFSSTACK_OPTION_KEY );

    if ( empty( $settings ) || ! is_array( $settings ) || empty( $settings['cards'] ) || ! is_array( $settings['cards'] ) ) {
        $settings = rfsstack_default_settings();
    }

    $template = rfsstack_blank_card_data();
    $cards    = array();

    foreach ( $settings['cards'] as $card ) {
        if ( ! is_array( $card ) ) {
            continue;
        }

        $merged = wp_parse_args( $card, $template );

        if ( ! in_array( $merged['slug'], rfsstack_allowed_slugs(), true ) ) {
            $merged['slug'] = 'dev';
        }

        if ( ! is_array( $merged['tags'] ) ) {
            $merged['tags'] = array();
        }

        $cards[] = $merged;
    }

    return $cards;
}

/**
 * Return saved custom CSS (or empty string).
 *
 * @return string
 */
function rfsstack_get_custom_css() {
    $settings = get_option( RFSSTACK_OPTION_KEY );

    if ( empty( $settings ) || ! is_array( $settings ) || empty( $settings['custom_css'] ) ) {
        return '';
    }

    return is_string( $settings['custom_css'] ) ? $settings['custom_css'] : '';
}

/**
 * Register frontend assets. Enqueued only when the shortcode renders.
 */
function rfsstack_register_assets() {
    wp_register_style(
        'rf-shopify-stack-fonts',
        'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap',
        array(),
        null
    );

    wp_register_style(
        'rf-shopify-stack',
        RFSSTACK_URL . 'assets/css/rf-shopify-stack.css',
        array( 'rf-shopify-stack-fonts' ),
        RFSSTACK_VERSION
    );

    wp_register_script(
        'rf-shopify-stack',
        RFSSTACK_URL . 'assets/js/rf-shopify-stack.js',
        array(),
        RFSSTACK_VERSION,
        true
    );
}
add_action( 'wp_enqueue_scripts', 'rfsstack_register_assets' );

/**
 * Add a "Settings" link on the plugin row.
 *
 * @param array $links
 * @return array
 */
function rfsstack_action_links( $links ) {
    $url      = admin_url( 'admin.php?page=rfsstack-settings' );
    $settings = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'rank-fast-service-stack-card' ) . '</a>';
    array_unshift( $links, $settings );
    return $links;
}
add_filter( 'plugin_action_links_' . RFSSTACK_BASENAME, 'rfsstack_action_links' );
