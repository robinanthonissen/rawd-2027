<?php
function wp_dequeue_gutenberg_styles() {
	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'wp-block-library-theme' );
}
add_action( 'wp_print_styles', 'wp_dequeue_gutenberg_styles', 100 );

// new gutenberg blocks category
function rawd_block_category( $categories, $post ) {
	return array_merge(
		$categories,
		array(
			array(
				'slug' => 'rawd-blocks',
				'title' => __( 'RAWD Blocks', 'rawd' ),
			),
		)
	);
}
add_filter( 'block_categories_all', 'rawd_block_category', 10, 2);

//add_filter( 'use_block_editor_for_post', 'rawd_disable_gutenberg_project', 10, 2 );
function rawd_disable_gutenberg_project( $use_block_editor, $post ) {
    if( $post->post_type == 'cpt_project' ) {
        return false;
    }
    return $use_block_editor;
}

add_action( 'acf/init', 'my_acf_init' );
function my_acf_init() {

	if ( ! function_exists( 'acf_register_block_type' ) ) {
		return;
	}

	// name => [ title, icon, keywords ]
	$blocks = array(
		// RAWD 2027 blocks
		'page-hero'     => array( 'Pagina-hero', 'cover-image', array( 'hero', 'titel', 'intro' ) ),
		'featured-work' => array( 'Uitgelicht project', 'format-gallery', array( 'werk', 'project', 'realisatie', 'case' ) ),
		'services'      => array( 'Diensten-kaarten', 'grid-view', array( 'diensten', 'kaarten', 'cards' ) ),
		'approach'      => array( 'Aanpak (foto + punten)', 'id-alt', array( 'aanpak', 'over', 'waarden' ) ),
		'feature-rows'  => array( 'Beeld + tekst rijen', 'align-pull-left', array( 'rijen', 'diensten', 'referenties' ) ),
		'checklist'     => array( 'Inbegrepen-lijst', 'yes-alt', array( 'pakket', 'inbegrepen', 'lijst' ) ),
		'features'      => array( 'Kenmerken (kolommen)', 'columns', array( 'waarom', 'kenmerken', 'usp' ) ),
		'process'       => array( 'Stappenplan', 'editor-ol', array( 'stappen', 'proces', 'aanpak' ) ),
		'projects'      => array( 'Projectenraster', 'screenoptions', array( 'projecten', 'referenties', 'grid' ) ),
		'clients'       => array( "Klantenlogo's", 'awards', array( 'klanten', 'logos', 'vertrouwen' ) ),
		'image-text'    => array( 'Afbeelding + tekst', 'align-left', array( 'image', 'text', 'afbeelding' ) ),
		'contact'       => array( 'Contact (formulier)', 'email', array( 'contact', 'form', 'formulier' ) ),
		'editor'        => array( 'Tekst (editor)', 'editor-paragraph', array( 'content', 'editor', 'text', 'privacy' ) ),
		// Starter blocks
		'hero'          => array( 'Hero (starter)', 'welcome-widgets-menus', array( 'hero', 'header' ) ),
		'cards'         => array( 'Cards (starter)', 'welcome-widgets-menus', array( 'cards', 'items' ) ),
		'cta'           => array( 'CTA (starter)', 'welcome-widgets-menus', array( 'cta', 'action' ) ),
	);

	foreach ( $blocks as $name => $block ) {
		acf_register_block_type( array(
			'name'            => $name,
			'title'           => $block[0],
			'description'     => $block[0],
			'render_callback' => 'block_render_callback',
			'category'        => 'rawd-blocks',
			'icon'            => $block[1],
			'mode'            => 'auto',
			'supports'        => array(
				'align'  => false,
				'anchor' => true,
				'jsx'    => false,
			),
			'keywords'        => $block[2],
		) );
	}
}

function block_render_callback( $block, $content = '', $is_preview = false ) {
	//$parent = Timber::query_post(get_queried_object_id());
	$context = Timber::context();
	$context['post'] = Timber::get_post();
	$context['block'] = $block;
	$context['fields'] = get_fields();
	//$content['parent'] = $parent;
	$context['is_preview'] = $is_preview;
	$slug = str_replace('acf/', '', $block['name']);
	Timber::render( "views/blocks/block-{$slug}.twig", $context );
}

add_filter('allowed_block_types_all', 'allowed_blocks_function');
function allowed_blocks_function( $allowed_block_types ) {
	$allowed_block_types =  array('core/block');//, 'jetpack/layout-grid'); 
	$rawd_blocks = acf_get_block_types();
	foreach($rawd_blocks as $rawd_block) {
		array_push($allowed_block_types, $rawd_block['name']);
	}

    return $allowed_block_types;
}
?>
