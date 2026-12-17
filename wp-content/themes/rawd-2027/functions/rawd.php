<?php
/**
 * RAWD 2027 — theme helpers
 *
 * - Twig filter "rich": lightweight markup for titles typed in ACF fields
 *     *woord*  → <em class="is-grad">woord</em>   (italic, gradient)
 *     _woord_  → <em>woord</em>                   (italic, plain)
 *     ~        → non-breaking space (keeps words together)
 *     newline  → <br>
 * - Twig function "rawd_img": responsive <img> for an attachment ID.
 * - Extra Timber context.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Convert the light title markup to HTML. Input is escaped first.
 */
function rawd_rich_text( $text ) {
	if ( $text === null || $text === '' || $text === false ) {
		return '';
	}
	$html = esc_html( (string) $text );
	$html = preg_replace( '/\*([^*]+)\*/u', '<em class="is-grad">$1</em>', $html );
	$html = preg_replace( '/(?<![\w])_([^_]+)_(?![\w])/u', '<em>$1</em>', $html );
	$html = str_replace( '~', '&nbsp;', $html );
	$html = nl2br( $html, false );
	return $html;
}

/**
 * Responsive image markup for an attachment.
 *
 * @param int|array $image  Attachment ID (or ACF image array).
 * @param array     $args   size, sizes, class, eager, alt.
 */
function rawd_image( $image, $args = array() ) {
	if ( is_array( $image ) ) {
		$image = isset( $image['ID'] ) ? $image['ID'] : ( isset( $image['id'] ) ? $image['id'] : 0 );
	}
	$id = (int) $image;
	if ( ! $id ) {
		return '';
	}

	$args = wp_parse_args( $args, array(
		'size'  => 'img-xlarge',
		'sizes' => '100vw',
		'class' => '',
		'eager' => false,
		'alt'   => null,
	) );

	$attrs = array(
		'class'    => $args['class'],
		'sizes'    => $args['sizes'],
		'loading'  => $args['eager'] ? 'eager' : 'lazy',
		'decoding' => 'async',
	);
	if ( $args['eager'] ) {
		$attrs['fetchpriority'] = 'high';
	}
	if ( null !== $args['alt'] ) {
		$attrs['alt'] = $args['alt'];
	}

	// SVG: no intermediate sizes, keep it simple.
	if ( 'image/svg+xml' === get_post_mime_type( $id ) ) {
		$alt = null !== $args['alt'] ? $args['alt'] : get_post_meta( $id, '_wp_attachment_image_alt', true );
		return sprintf(
			'<img src="%s" alt="%s" class="%s" loading="%s" decoding="async">',
			esc_url( wp_get_attachment_url( $id ) ),
			esc_attr( $alt ),
			esc_attr( $args['class'] ),
			esc_attr( $attrs['loading'] )
		);
	}

	return wp_get_attachment_image( $id, $args['size'], false, $attrs );
}

/**
 * Twig additions.
 */
add_filter( 'timber/twig', function ( $twig ) {
	$twig->addFilter( new \Twig\TwigFilter( 'rich', 'rawd_rich_text', array( 'is_safe' => array( 'html' ) ) ) );
	$twig->addFunction( new \Twig\TwigFunction( 'rawd_img', 'rawd_image', array( 'is_safe' => array( 'html' ) ) ) );
	$twig->addFunction( new \Twig\TwigFunction( 'rawd_lines', function ( $text ) {
		$lines = preg_split( '/\r\n|\r|\n/', (string) $text );
		return array_values( array_filter( array_map( 'trim', $lines ), 'strlen' ) );
	} ) );
	return $twig;
} );

/**
 * Global context.
 */
add_filter( 'timber/context', function ( $context ) {
	$context['is_404'] = is_404();
	return $context;
} );

/**
 * SVG logos: allow administrators to upload SVG files (client logos).
 * Only for users with "unfiltered_html" (administrators on single sites).
 */
add_filter( 'upload_mimes', function ( $mimes ) {
	if ( current_user_can( 'unfiltered_html' ) ) {
		$mimes['svg'] = 'image/svg+xml';
	}
	return $mimes;
} );

/**
 * Body class for pages that hide the footer contact section.
 */
add_filter( 'body_class', function ( $classes ) {
	if ( is_singular() && get_post_meta( get_queried_object_id(), 'hide_footer_contact', true ) ) {
		$classes[] = 'has-no-footer-contact';
	}
	return $classes;
} );

/**
 * Contact Form 7: no automatic <p>/<br> so the form template controls the layout.
 */
add_filter( 'wpcf7_autop_or_not', '__return_false' );
