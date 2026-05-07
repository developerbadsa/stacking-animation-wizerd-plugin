<?php
/**
 * Admin settings page for the Rank Fast Service Stack Card plugin.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register the admin menu.
 */
function rfsstack_admin_menu() {
    add_menu_page(
        __( 'Rank Fast Stack', 'rank-fast-service-stack-card' ),
        __( 'Rank Fast Stack', 'rank-fast-service-stack-card' ),
        'manage_options',
        'rfsstack-settings',
        'rfsstack_admin_render_page',
        'dashicons-screenoptions',
        58
    );
}
add_action( 'admin_menu', 'rfsstack_admin_menu' );

/**
 * Enqueue admin assets only on our settings screen.
 *
 * @param string $hook
 */
function rfsstack_admin_enqueue( $hook ) {
    if ( 'toplevel_page_rfsstack-settings' !== $hook ) {
        return;
    }

    wp_enqueue_media();

    wp_enqueue_style(
        'rfsstack-admin',
        RFSSTACK_URL . 'assets/css/admin.css',
        array( 'wp-color-picker' ),
        RFSSTACK_VERSION
    );

    wp_enqueue_script(
        'rfsstack-admin',
        RFSSTACK_URL . 'assets/js/admin.js',
        array( 'jquery', 'wp-color-picker' ),
        RFSSTACK_VERSION,
        true
    );

    wp_localize_script( 'rfsstack-admin', 'rfsstackAdmin', array(
        'mediaTitle'  => __( 'Select or Upload Card Image', 'rank-fast-service-stack-card' ),
        'mediaButton' => __( 'Use this image', 'rank-fast-service-stack-card' ),
    ) );
}
add_action( 'admin_enqueue_scripts', 'rfsstack_admin_enqueue' );

/**
 * Handle save / reset POST actions before page render.
 */
function rfsstack_admin_handle_post() {
    if ( empty( $_POST['rfsstack_action'] ) ) {
        return;
    }

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to do that.', 'rank-fast-service-stack-card' ) );
    }

    $action = sanitize_text_field( wp_unslash( $_POST['rfsstack_action'] ) );

    if ( 'save' === $action ) {
        check_admin_referer( 'rfsstack_save_settings', 'rfsstack_nonce' );

        $raw      = isset( $_POST['rfsstack'] ) ? wp_unslash( $_POST['rfsstack'] ) : array();
        $clean    = rfsstack_sanitize_settings( $raw );
        update_option( RFSSTACK_OPTION_KEY, $clean );

        add_settings_error(
            'rfsstack_messages',
            'rfsstack_saved',
            __( 'Settings saved.', 'rank-fast-service-stack-card' ),
            'updated'
        );
    } elseif ( 'reset' === $action ) {
        check_admin_referer( 'rfsstack_reset_settings', 'rfsstack_reset_nonce' );

        update_option( RFSSTACK_OPTION_KEY, rfsstack_default_settings() );

        add_settings_error(
            'rfsstack_messages',
            'rfsstack_reset',
            __( 'Settings reset to default.', 'rank-fast-service-stack-card' ),
            'updated'
        );
    }
}
add_action( 'admin_init', 'rfsstack_admin_handle_post' );

/**
 * Sanitize the entire settings payload.
 *
 * @param array $raw
 * @return array
 */
function rfsstack_sanitize_settings( $raw ) {
    $defaults    = rfsstack_default_settings();
    $allowed     = rfsstack_allowed_slugs();
    $clean_cards = array();

    $raw_cards = isset( $raw['cards'] ) && is_array( $raw['cards'] ) ? $raw['cards'] : array();

    foreach ( $defaults['cards'] as $i => $default_card ) {
        $card_in = isset( $raw_cards[ $i ] ) && is_array( $raw_cards[ $i ] ) ? $raw_cards[ $i ] : array();

        // slug is fixed per index — never trust user input here.
        $slug = $default_card['slug'];
        if ( ! in_array( $slug, $allowed, true ) ) {
            $slug = 'dev';
        }

        // Title supports a small set of inline tags (e.g. <br>).
        $title = isset( $card_in['title'] ) ? wp_kses( wp_unslash( $card_in['title'] ), rfsstack_allowed_title_tags() ) : $default_card['title'];

        $description = isset( $card_in['description'] ) ? wp_kses_post( wp_unslash( $card_in['description'] ) ) : $default_card['description'];

        // Tags can come as a textarea (one per line) or as an array.
        $tags = array();
        if ( isset( $card_in['tags'] ) ) {
            if ( is_array( $card_in['tags'] ) ) {
                foreach ( $card_in['tags'] as $t ) {
                    $t = sanitize_text_field( wp_unslash( $t ) );
                    if ( '' !== $t ) {
                        $tags[] = $t;
                    }
                }
            } else {
                $raw_tags = sanitize_textarea_field( wp_unslash( $card_in['tags'] ) );
                $lines    = preg_split( "/\r\n|\r|\n/", $raw_tags );
                foreach ( $lines as $line ) {
                    $line = trim( $line );
                    if ( '' !== $line ) {
                        $tags[] = $line;
                    }
                }
            }
        } else {
            $tags = $default_card['tags'];
        }

        $image_url = isset( $card_in['image_url'] ) ? esc_url_raw( wp_unslash( $card_in['image_url'] ) ) : $default_card['image_url'];
        $image_alt = isset( $card_in['image_alt'] ) ? sanitize_text_field( wp_unslash( $card_in['image_alt'] ) ) : $default_card['image_alt'];

        $bg_left     = isset( $card_in['bg_left'] )     ? rfsstack_sanitize_color( $card_in['bg_left'],     $default_card['bg_left'] )     : $default_card['bg_left'];
        $bg_right    = isset( $card_in['bg_right'] )    ? rfsstack_sanitize_color( $card_in['bg_right'],    $default_card['bg_right'] )    : $default_card['bg_right'];
        $card_bg     = isset( $card_in['card_bg'] )     ? rfsstack_sanitize_color( $card_in['card_bg'],     $default_card['card_bg'] )     : $default_card['card_bg'];
        $strip_color = isset( $card_in['strip_color'] ) ? rfsstack_sanitize_color( $card_in['strip_color'], $default_card['strip_color'] ) : $default_card['strip_color'];

        $clean_cards[] = array(
            'slug'        => $slug,
            'title'       => $title,
            'description' => $description,
            'tags'        => $tags,
            'image_url'   => $image_url,
            'image_alt'   => $image_alt,
            'bg_left'     => $bg_left,
            'bg_right'    => $bg_right,
            'card_bg'     => $card_bg,
            'strip_color' => $strip_color,
        );
    }

    $custom_css = isset( $raw['custom_css'] ) ? rfsstack_sanitize_css( wp_unslash( $raw['custom_css'] ) ) : '';

    return array(
        'cards'      => $clean_cards,
        'custom_css' => $custom_css,
    );
}

/**
 * Sanitize a CSS payload submitted from the admin Custom CSS field.
 *
 * Strips dangerous tag pairs (script/style/iframe/object/embed/link/php) while
 * leaving valid CSS — including child combinators (`>`) — intact.
 *
 * @param string $css
 * @return string
 */
function rfsstack_sanitize_css( $css ) {
    if ( ! is_string( $css ) ) {
        return '';
    }

    // Remove dangerous tag pairs entirely (with content) in a case-insensitive way.
    $css = preg_replace(
        '#<\s*(script|style|iframe|object|embed|link)\b[^>]*>.*?<\s*/\s*\1\s*>#is',
        '',
        $css
    );

    // Strip any stray opening/closing tags for the same elements (no closer present).
    $css = preg_replace( '#<\s*/?\s*(script|style|iframe|object|embed|link)\b[^>]*>#i', '', $css );

    // Strip PHP open/close tags so the value can never become executable code.
    $css = preg_replace( '#<\?(?:php)?#i', '', $css );
    $css = str_replace( '?>', '', $css );

    // Drop any control characters except tab, LF, CR.
    $css = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $css );

    return trim( $css );
}

/**
 * Sanitize a hex color, falling back to a default when invalid.
 *
 * @param string $value
 * @param string $fallback
 * @return string
 */
function rfsstack_sanitize_color( $value, $fallback = '#000000' ) {
    $value = is_string( $value ) ? trim( wp_unslash( $value ) ) : '';

    if ( '' === $value ) {
        return $fallback;
    }

    if ( preg_match( '/^#([a-f0-9]{3}|[a-f0-9]{6}|[a-f0-9]{8})$/i', $value ) ) {
        return $value;
    }

    // sanitize_hex_color is loaded in customizer contexts only; fallback if missing.
    if ( function_exists( 'sanitize_hex_color' ) ) {
        $maybe = sanitize_hex_color( $value );
        if ( ! empty( $maybe ) ) {
            return $maybe;
        }
    }

    return $fallback;
}

/**
 * Render the admin settings page.
 */
function rfsstack_admin_render_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $cards      = rfsstack_get_cards();
    $custom_css = rfsstack_get_custom_css();
    settings_errors( 'rfsstack_messages' );
    ?>
    <div class="wrap rfsstack-wrap">
        <h1><?php esc_html_e( 'Rank Fast Service Stack Card', 'rank-fast-service-stack-card' ); ?></h1>

        <div class="rfsstack-shortcode-box">
            <label for="rfsstack-shortcode-input">
                <strong><?php esc_html_e( 'Shortcode:', 'rank-fast-service-stack-card' ); ?></strong>
            </label>
            <input
                id="rfsstack-shortcode-input"
                type="text"
                readonly
                value="[<?php echo esc_attr( RFSSTACK_SHORTCODE ); ?>]"
                onclick="this.select();"
            />
            <button type="button" class="button" id="rfsstack-copy-shortcode">
                <?php esc_html_e( 'Copy', 'rank-fast-service-stack-card' ); ?>
            </button>
            <p class="description">
                <?php esc_html_e( 'Paste this shortcode into any page, post, or block-enabled area to display the section.', 'rank-fast-service-stack-card' ); ?>
            </p>
        </div>

        <form method="post" action="" class="rfsstack-form">
            <input type="hidden" name="rfsstack_action" value="save" />
            <?php wp_nonce_field( 'rfsstack_save_settings', 'rfsstack_nonce' ); ?>

            <h2 class="rfsstack-section-title"><?php esc_html_e( 'Cards', 'rank-fast-service-stack-card' ); ?></h2>

            <?php foreach ( $cards as $i => $card ) :
                $slug  = isset( $card['slug'] )  ? $card['slug']  : 'dev';
                $title = isset( $card['title'] ) ? $card['title'] : '';
                $desc  = isset( $card['description'] ) ? $card['description'] : '';
                $tags  = isset( $card['tags'] ) && is_array( $card['tags'] ) ? implode( "\n", $card['tags'] ) : '';
                $img   = isset( $card['image_url'] ) ? $card['image_url'] : '';
                $alt   = isset( $card['image_alt'] ) ? $card['image_alt'] : '';

                $bg_left     = isset( $card['bg_left'] )     ? $card['bg_left']     : '';
                $bg_right    = isset( $card['bg_right'] )    ? $card['bg_right']    : '';
                $card_bg     = isset( $card['card_bg'] )     ? $card['card_bg']     : '';
                $strip_color = isset( $card['strip_color'] ) ? $card['strip_color'] : '';

                $field_prefix = 'rfsstack[cards][' . $i . ']';
                $label_num    = $i + 1;
            ?>
            <div class="rfsstack-card postbox">
                <div class="rfsstack-card-header">
                    <h3>
                        <?php
                        /* translators: 1: card index (1-based), 2: card slug */
                        printf(
                            esc_html__( 'Card %1$d — %2$s', 'rank-fast-service-stack-card' ),
                            (int) $label_num,
                            esc_html( $slug )
                        );
                        ?>
                    </h3>
                    <button type="button" class="button-link rfsstack-toggle" aria-expanded="true">
                        <span class="dashicons dashicons-arrow-up-alt2"></span>
                    </button>
                </div>

                <div class="rfsstack-card-body">
                    <table class="form-table" role="presentation">
                        <tbody>
                        <tr>
                            <th scope="row">
                                <label for="rfsstack-title-<?php echo (int) $i; ?>">
                                    <?php esc_html_e( 'Title', 'rank-fast-service-stack-card' ); ?>
                                </label>
                            </th>
                            <td>
                                <input type="text"
                                       id="rfsstack-title-<?php echo (int) $i; ?>"
                                       name="<?php echo esc_attr( $field_prefix ); ?>[title]"
                                       value="<?php echo esc_attr( $title ); ?>"
                                       class="regular-text rfsstack-wide" />
                                <p class="description">
                                    <?php esc_html_e( 'Inline HTML allowed: <br>, <em>, <strong>. Use <br> to control line breaks.', 'rank-fast-service-stack-card' ); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="rfsstack-desc-<?php echo (int) $i; ?>">
                                    <?php esc_html_e( 'Description', 'rank-fast-service-stack-card' ); ?>
                                </label>
                            </th>
                            <td>
                                <textarea id="rfsstack-desc-<?php echo (int) $i; ?>"
                                          name="<?php echo esc_attr( $field_prefix ); ?>[description]"
                                          rows="3"
                                          class="rfsstack-wide"><?php echo esc_textarea( $desc ); ?></textarea>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="rfsstack-tags-<?php echo (int) $i; ?>">
                                    <?php esc_html_e( 'Tags', 'rank-fast-service-stack-card' ); ?>
                                </label>
                            </th>
                            <td>
                                <textarea id="rfsstack-tags-<?php echo (int) $i; ?>"
                                          name="<?php echo esc_attr( $field_prefix ); ?>[tags]"
                                          rows="6"
                                          class="rfsstack-wide"><?php echo esc_textarea( $tags ); ?></textarea>
                                <p class="description">
                                    <?php esc_html_e( 'One tag per line. Empty lines are ignored.', 'rank-fast-service-stack-card' ); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="rfsstack-img-<?php echo (int) $i; ?>">
                                    <?php esc_html_e( 'Image URL', 'rank-fast-service-stack-card' ); ?>
                                </label>
                            </th>
                            <td>
                                <div class="rfsstack-media-row">
                                    <input type="url"
                                           id="rfsstack-img-<?php echo (int) $i; ?>"
                                           name="<?php echo esc_attr( $field_prefix ); ?>[image_url]"
                                           value="<?php echo esc_url( $img ); ?>"
                                           class="regular-text rfsstack-wide rfsstack-image-url"
                                           placeholder="https://" />
                                    <button type="button" class="button rfsstack-pick-image">
                                        <?php esc_html_e( 'Select Image', 'rank-fast-service-stack-card' ); ?>
                                    </button>
                                    <button type="button" class="button rfsstack-clear-image">
                                        <?php esc_html_e( 'Remove', 'rank-fast-service-stack-card' ); ?>
                                    </button>
                                </div>
                                <div class="rfsstack-image-preview">
                                    <?php if ( ! empty( $img ) ) : ?>
                                        <img src="<?php echo esc_url( $img ); ?>" alt="" />
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="rfsstack-alt-<?php echo (int) $i; ?>">
                                    <?php esc_html_e( 'Image Alt Text', 'rank-fast-service-stack-card' ); ?>
                                </label>
                            </th>
                            <td>
                                <input type="text"
                                       id="rfsstack-alt-<?php echo (int) $i; ?>"
                                       name="<?php echo esc_attr( $field_prefix ); ?>[image_alt]"
                                       value="<?php echo esc_attr( $alt ); ?>"
                                       class="regular-text rfsstack-wide" />
                            </td>
                        </tr>

                        <tr>
                            <th scope="row"><?php esc_html_e( 'Background Colors', 'rank-fast-service-stack-card' ); ?></th>
                            <td>
                                <div class="rfsstack-color-grid">
                                    <label>
                                        <span><?php esc_html_e( 'Inner Left (60%)', 'rank-fast-service-stack-card' ); ?></span>
                                        <input type="text"
                                               name="<?php echo esc_attr( $field_prefix ); ?>[bg_left]"
                                               value="<?php echo esc_attr( $bg_left ); ?>"
                                               class="rfsstack-color"
                                               data-default-color="<?php echo esc_attr( $bg_left ); ?>" />
                                    </label>

                                    <label>
                                        <span><?php esc_html_e( 'Inner Right (40%)', 'rank-fast-service-stack-card' ); ?></span>
                                        <input type="text"
                                               name="<?php echo esc_attr( $field_prefix ); ?>[bg_right]"
                                               value="<?php echo esc_attr( $bg_right ); ?>"
                                               class="rfsstack-color"
                                               data-default-color="<?php echo esc_attr( $bg_right ); ?>" />
                                    </label>

                                    <label>
                                        <span><?php esc_html_e( 'Outer Card BG', 'rank-fast-service-stack-card' ); ?></span>
                                        <input type="text"
                                               name="<?php echo esc_attr( $field_prefix ); ?>[card_bg]"
                                               value="<?php echo esc_attr( $card_bg ); ?>"
                                               class="rfsstack-color"
                                               data-default-color="<?php echo esc_attr( $card_bg ); ?>" />
                                    </label>

                                    <label>
                                        <span><?php esc_html_e( 'Strip Color', 'rank-fast-service-stack-card' ); ?></span>
                                        <input type="text"
                                               name="<?php echo esc_attr( $field_prefix ); ?>[strip_color]"
                                               value="<?php echo esc_attr( $strip_color ); ?>"
                                               class="rfsstack-color"
                                               data-default-color="<?php echo esc_attr( $strip_color ); ?>" />
                                    </label>
                                </div>
                                <p class="description">
                                    <?php esc_html_e( 'On desktop the inner card uses a 60/40 vertical split between Inner Left and Inner Right. On tablet/mobile it uses Inner Left only.', 'rank-fast-service-stack-card' ); ?>
                                </p>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endforeach; ?>

            <h2 class="rfsstack-section-title"><?php esc_html_e( 'Custom CSS', 'rank-fast-service-stack-card' ); ?></h2>

            <div class="rfsstack-card postbox">
                <div class="rfsstack-card-body">
                    <p class="description rfsstack-css-help">
                        <?php esc_html_e( 'Paste any CSS here to override the section styles. This CSS is appended to the plugin stylesheet only when the shortcode renders, so it stays scoped to pages that use the section. Tip: prefix selectors with .rf-shopify-stack to limit overrides to this section.', 'rank-fast-service-stack-card' ); ?>
                    </p>
                    <textarea id="rfsstack-custom-css"
                              name="rfsstack[custom_css]"
                              rows="14"
                              spellcheck="false"
                              class="rfsstack-wide rfsstack-css-textarea"
                              placeholder=".rf-shopify-stack { /* your CSS */ }"><?php echo esc_textarea( $custom_css ); ?></textarea>
                </div>
            </div>

            <p class="submit">
                <button type="submit" class="button button-primary button-hero">
                    <?php esc_html_e( 'Save Settings', 'rank-fast-service-stack-card' ); ?>
                </button>
            </p>
        </form>

        <form method="post" action="" class="rfsstack-reset-form" onsubmit="return confirm('<?php echo esc_js( __( 'Reset all card content to factory defaults?', 'rank-fast-service-stack-card' ) ); ?>');">
            <input type="hidden" name="rfsstack_action" value="reset" />
            <?php wp_nonce_field( 'rfsstack_reset_settings', 'rfsstack_reset_nonce' ); ?>
            <button type="submit" class="button button-secondary">
                <?php esc_html_e( 'Reset to Default', 'rank-fast-service-stack-card' ); ?>
            </button>
        </form>

        <p class="rfsstack-credit">
            <?php esc_html_e( 'Rank Fast by Rahim Badsa', 'rank-fast-service-stack-card' ); ?>
            &middot;
            <a href="https://rankfastllc.com/" target="_blank" rel="noopener noreferrer">rankfastllc.com</a>
        </p>
    </div>
    <?php
}
