<?php
/**
 * Shortcode renderer for [rankfast_service_stack_card].
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Render the sticky service-stack section.
 *
 * @param array|string $atts Shortcode attributes (currently unused).
 * @return string
 */
function rfsstack_render_shortcode( $atts = array() ) {
    static $instance = 0;
    $instance++;

    // Enqueue assets only when shortcode is used.
    wp_enqueue_style( 'rf-shopify-stack' );
    wp_enqueue_script( 'rf-shopify-stack' );

    // Append admin-provided custom CSS to our registered stylesheet (only added once).
    $custom_css = rfsstack_get_custom_css();
    if ( '' !== $custom_css ) {
        static $inline_added = false;
        if ( ! $inline_added ) {
            wp_add_inline_style( 'rf-shopify-stack', $custom_css );
            $inline_added = true;
        }
    }

    $cards = rfsstack_get_cards();
    if ( empty( $cards ) ) {
        return '';
    }

    $section_id = 'rf-shopify-stack-' . $instance;

    ob_start();
    ?>
    <section class="rf-shopify-stack" id="<?php echo esc_attr( $section_id ); ?>">
        <?php foreach ( $cards as $i => $card ) :
            $slug = isset( $card['slug'] ) ? sanitize_html_class( $card['slug'] ) : 'dev';

            $card_classes = 'rf-shop-card rf-card-' . $slug;

            $bg_left     = ! empty( $card['bg_left'] )     ? $card['bg_left']     : '#442af5';
            $bg_right    = ! empty( $card['bg_right'] )    ? $card['bg_right']    : '#050509';
            $card_bg     = ! empty( $card['card_bg'] )     ? $card['card_bg']     : '#050509';
            $strip_color = ! empty( $card['strip_color'] ) ? $card['strip_color'] : '#442af5';

            // Stacking order: each card sits above the one before it. (i+1)*10 keeps
            // a comfortable gap between layers and matches the original 10/20/30/40/50 scheme.
            $z_index = ( $i + 1 ) * 10;

            $inline_style = sprintf(
                '--rf-bg-left:%s;--rf-bg-right:%s;--rf-card-bg:%s;--strip-color:%s;--rf-z:%d;z-index:%d;',
                esc_attr( $bg_left ),
                esc_attr( $bg_right ),
                esc_attr( $card_bg ),
                esc_attr( $strip_color ),
                (int) $z_index,
                (int) $z_index
            );

            $tags = isset( $card['tags'] ) && is_array( $card['tags'] ) ? $card['tags'] : array();
        ?>
        <article class="<?php echo esc_attr( $card_classes ); ?>" data-index="<?php echo esc_attr( (string) $i ); ?>" style="<?php echo esc_attr( $inline_style ); ?>">
            <div class="rf-shop-inner">
                <div class="rf-copy">
                    <h2><?php echo wp_kses( $card['title'], rfsstack_allowed_title_tags() ); ?></h2>
                    <p><?php echo wp_kses_post( $card['description'] ); ?></p>

                    <?php if ( ! empty( $tags ) ) : ?>
                    <div class="rf-tags">
                        <?php foreach ( $tags as $tag ) :
                            $tag = trim( (string) $tag );
                            if ( '' === $tag ) {
                                continue;
                            }
                        ?>
                            <span><?php echo esc_html( $tag ); ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="rf-visual">
                    <?php if ( ! empty( $card['image_url'] ) ) : ?>
                        <img class="rf-side-img rf-img-<?php echo esc_attr( $slug ); ?>"
                             src="<?php echo esc_url( $card['image_url'] ); ?>"
                             alt="<?php echo esc_attr( isset( $card['image_alt'] ) ? $card['image_alt'] : '' ); ?>"
                             loading="lazy"
                             decoding="async">
                    <?php endif; ?>
                </div>
            </div>
            <div class="rf-collapse-strip"></div>
        </article>
        <?php endforeach; ?>
    </section>
    <?php
    return ob_get_clean();
}
add_shortcode( RFSSTACK_SHORTCODE, 'rfsstack_render_shortcode' );

/**
 * Restrict allowed HTML in the card title to a small whitelist (BR, SPAN, EM, STRONG).
 *
 * @return array
 */
function rfsstack_allowed_title_tags() {
    return array(
        'br'     => array(),
        'span'   => array( 'class' => array() ),
        'em'     => array(),
        'strong' => array(),
        'b'      => array(),
        'i'      => array(),
    );
}
