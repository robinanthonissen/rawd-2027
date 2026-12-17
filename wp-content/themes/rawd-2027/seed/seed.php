<?php
/**
 * RAWD 2027 — content seed
 *
 * Builds the pages from the Claude Design file (homepage concept E, Diensten,
 * Webdesign, Printing, Referenties, Contact, Privacyverklaring) with the theme's
 * ACF blocks, imports the images, fills the Website options, creates the
 * Contact Form 7 form and the menus.
 *
 *   wp rawd seed            → create what doesn't exist yet (safe to run twice)
 *   wp rawd seed --force    → overwrite the content of the seeded pages
 *
 * Without WP-CLI: Tools → "RAWD inhoud" (administrators only).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RAWD_Seed {

	/** @var array<string,int> image slug => attachment ID */
	private $img = array();

	/** @var array<string,int> page slug => post ID */
	private $pages = array();

	/** @var string[] */
	public $log = array();

	private $force = false;

	public function run( $force = false ) {
		if ( ! function_exists( 'acf_get_field_groups' ) ) {
			$this->log[] = 'ACF Pro is niet actief — gestopt.';
			return $this->log;
		}
		$this->force = $force;

		$this->import_images();
		$this->create_page_shells();
		$this->options();
		$form = $this->contact_form();
		$this->fill_pages( $form );
		$this->menus();

		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $this->pages['home'] );

		return $this->log;
	}

	// ------------------------------------------------------------------
	//  Images
	// ------------------------------------------------------------------

	private function import_images() {
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$images = array(
			'kraaienhorst-desktop'        => 'Website van Rijhal Kraaienhorst op desktop',
			'kraaienhorst-mobiel'         => 'Website van Rijhal Kraaienhorst op smartphone',
			'kraaienhorst-desktop-mobiel' => 'Website van Rijhal Kraaienhorst op desktop en smartphone',
			'oss-cataloog-2026'           => 'Hengstencataloog 2026 van Open Stallion Show',
			'oss-web-en-print'            => 'Website en hengstencataloog van Open Stallion Show',
			'oss-desktop-mobiel'          => 'Website van Open Stallion Show op desktop en smartphone',
			'jv-horses-cataloog'          => 'Opengeslagen hengstencataloog 2025 van JV-Horses',
			'equi-events-schermen'        => 'Website van Equi Events: homepage, eventoverzicht en eventpagina',
			'hosting-serverrack'          => 'Serverrack met groene en blauwe statuslampjes',
			'logo-oss-mark'               => 'Logo van Open Stallion Show',
			'logo-grobat'                 => 'Grobat',
			'logo-4best'                  => '4best',
			'logo-rs-jumps'               => 'RS-Jumps',
			'logo-open-stallion-show'     => 'Open Stallion Show',
			'logo-parkhappening'          => 'Parkhappening',
			'logo-ct-horse-gear'          => 'C&T Horse Gear',
		);

		// SVG logo: allow the mime type during the seed only.
		$allow_svg = function ( $mimes ) {
			$mimes['svg'] = 'image/svg+xml';
			return $mimes;
		};
		add_filter( 'upload_mimes', $allow_svg, 99 );

		foreach ( $images as $slug => $alt ) {
			$existing = get_posts( array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'meta_key'       => '_rawd_seed',
				'meta_value'     => $slug,
				'fields'         => 'ids',
				'posts_per_page' => 1,
			) );
			if ( $existing ) {
				$this->img[ $slug ] = (int) $existing[0];
				continue;
			}

			$ext  = 'logo-open-stallion-show' === $slug ? 'svg' : 'webp';
			$src  = __DIR__ . "/images/{$slug}.{$ext}";
			$tmp  = wp_tempnam( $slug );
			copy( $src, $tmp );
			$file = array( 'name' => "{$slug}.{$ext}", 'tmp_name' => $tmp );
			$id   = media_handle_sideload( $file, 0, $alt );

			if ( is_wp_error( $id ) ) {
				$this->log[] = "Afbeelding {$slug}: " . $id->get_error_message();
				@unlink( $tmp );
				continue;
			}
			update_post_meta( $id, '_wp_attachment_image_alt', $alt );
			update_post_meta( $id, '_rawd_seed', $slug );
			$this->img[ $slug ] = (int) $id;
			$this->log[]        = "Afbeelding geïmporteerd: {$slug}";
		}

		remove_filter( 'upload_mimes', $allow_svg, 99 );
	}

	private function img( $slug ) {
		return isset( $this->img[ $slug ] ) ? $this->img[ $slug ] : '';
	}

	// ------------------------------------------------------------------
	//  Pages
	// ------------------------------------------------------------------

	private function create_page_shells() {
		$pages = array(
			'home'              => array( 'Home', 0 ),
			'diensten'          => array( 'Diensten', 0 ),
			'webdesign'         => array( 'Webdesign', 'diensten' ),
			'printing'          => array( 'Printing', 'diensten' ),
			'referenties'       => array( 'Referenties', 0 ),
			'contact'           => array( 'Contact', 0 ),
			'privacyverklaring' => array( 'Privacyverklaring', 0 ),
		);
		foreach ( $pages as $slug => $page ) {
			$parent = $page[1] ? $this->pages[ $page[1] ] : 0;
			$found  = get_page_by_path( $parent ? $page[1] . '/' . $slug : $slug );
			if ( $found ) {
				$this->pages[ $slug ] = $found->ID;
				continue;
			}
			$this->pages[ $slug ] = wp_insert_post( array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => $page[0],
				'post_name'   => $slug,
				'post_parent' => $parent,
				'meta_input'  => array( '_rawd_seed' => 1 ),
			) );
			$this->log[] = "Pagina aangemaakt: {$page[0]}";
		}
	}

	private function url( $slug, $hash = '' ) {
		return get_permalink( $this->pages[ $slug ] ) . $hash;
	}

	private function link( $title, $url, $target = '' ) {
		return array( 'title' => $title, 'url' => $url, 'target' => $target );
	}

	private function save_page( $slug, $blocks, $meta = array() ) {
		$id      = $this->pages[ $slug ];
		$current = get_post_field( 'post_content', $id );
		if ( trim( $current ) && ! $this->force ) {
			$this->log[] = "Pagina {$slug} heeft al inhoud — overgeslagen (gebruik --force).";
			return;
		}
		wp_update_post( array(
			'ID'           => $id,
			// wp_update_post() unslashes, so slash first (keeps "\n" in the block JSON).
			'post_content' => wp_slash( implode( "\n\n", $blocks ) ),
		) );
		foreach ( $meta as $key => $value ) {
			update_post_meta( $id, $key, $value );
		}
		$this->log[] = "Pagina gevuld: {$slug}";
	}

	/**
	 * Serialized ACF block, data in ACF's flat "name / _name => key" format.
	 */
	private function block( $name, $values, $anchor = '' ) {
		$groups = acf_get_field_groups( array( 'block' => 'acf/' . $name ) );
		$fields = array();
		foreach ( $groups as $group ) {
			$fields = array_merge( $fields, acf_get_fields( $group ) );
		}
		$data = array();
		$this->flatten( $fields, $values, '', $data );

		$attrs = array(
			'name' => 'acf/' . $name,
			'data' => $data,
			'mode' => 'preview',
		);
		if ( $anchor ) {
			$attrs['anchor'] = $anchor;
		}
		return '<!-- wp:acf/' . $name . ' ' . wp_json_encode( $attrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ' /-->';
	}

	private function flatten( $fields, $values, $prefix, &$data ) {
		foreach ( $fields as $field ) {
			$name = $field['name'];
			if ( ! $name || ! array_key_exists( $name, $values ) ) {
				continue;
			}
			$value = $values[ $name ];
			if ( 'repeater' === $field['type'] ) {
				$rows = array_values( (array) $value );
				foreach ( $rows as $i => $row ) {
					$this->flatten( $field['sub_fields'], $row, $prefix . $name . '_' . $i . '_', $data );
				}
				$data[ $prefix . $name ]       = count( $rows );
				$data[ '_' . $prefix . $name ] = $field['key'];
				continue;
			}
			if ( 'true_false' === $field['type'] ) {
				$value = $value ? '1' : '0';
			}
			$data[ $prefix . $name ]       = $value;
			$data[ '_' . $prefix . $name ] = $field['key'];
		}
	}

	private function fill_pages( $form_id ) {
		$shortcode = $form_id ? '[contact-form-7 id="' . $form_id . '" title="Contact"]' : '';

		$uniek = array( 'title' => 'Uniek', 'text' => 'Nooit een gekocht thema. Elk ontwerp start bij uw merk en uw klanten.' );
		$persoonlijk = array( 'title' => 'Persoonlijk', 'text' => 'U spreekt rechtstreeks met de ontwerper die uw project maakt.' );
		$kraaienhorst_long = 'Cobepa-GB VZW baat Rijhal Kraaienhorst in Brecht uit: binnen- en buitenpistes voor trainingen en wedstrijden, voor paarden en pony\'s. De nieuwe website zet de evenementenkalender centraal, met het eerstvolgende evenement meteen bovenaan, en toont de infrastructuur in één oogopslag.';
		$jv_long = 'JV-Horses is een Belgische fokkerij en handelstal uit Wuustwezel die in 2025 haar tienjarig bestaan viert. Voor dat jubileum ontwierpen we de hengstencataloog 2025: een verzorgde brochure waarin vijftien hengsten elk een eigen spread krijgen, met sportfoto\'s, stamboom en palmares.';

		// ---------------- Home ----------------
		$this->save_page( 'home', array(
			$this->block( 'page-hero', array(
				'size'             => 'display',
				'arc'              => 1,
				'eyebrow'          => 'Studio voor web & print · Loenhout',
				'title'            => 'Websites die~enkel *bij~u*~passen.',
				'intro'            => 'Elk ontwerp wordt van nul gemaakt, rond uw merk, met zorg voor elk detail. Van website tot visitekaartje.',
				'button'           => $this->link( 'Plan een kennismaking', '#contact' ),
				'secondary_button' => $this->link( 'Bekijk werk', '#werk' ),
			), 'top' ),
			$this->block( 'featured-work', array(
				'layout'        => 'stacked',
				'heading'       => 'Geselecteerd *werk*',
				'label'         => '01 — Rijhal Kraaienhorst',
				'image'         => $this->img( 'kraaienhorst-desktop' ),
				'image_side'    => $this->img( 'kraaienhorst-mobiel' ),
				'image_mobile'  => $this->img( 'kraaienhorst-desktop-mobiel' ),
				'project_title' => 'Rijhal _Kraaienhorst_',
				'text'          => 'Een nieuwe website voor Cobepa-GB VZW, met de evenementenkalender centraal en het eerstvolgende evenement meteen bovenaan.',
				'links'         => array( array( 'link' => $this->link( 'Bezoek de site ↗', '#', '_blank' ) ) ),
			), 'werk' ),
			$this->block( 'services', array(
				'title' => 'Online en op papier, *één~stijl*.',
				'ratio' => '4-3',
				'swipe' => 1,
				'line'  => 1,
				'cards' => array(
					array( 'image' => $this->img( 'kraaienhorst-desktop-mobiel' ), 'fit' => 'contain', 'title' => 'Webdesign', 'text' => 'Ontwerp en ontwikkeling op maat, in huis gebouwd en verfijnd voor elk scherm.', 'link' => $this->link( 'Webdesign', $this->url( 'webdesign' ) ) ),
					array( 'image' => $this->img( 'oss-cataloog-2026' ), 'fit' => 'contain', 'title' => 'Print', 'text' => 'Visitekaartjes, brochures en flyers in dezelfde zorgvuldige huisstijl.', 'link' => $this->link( 'Print', $this->url( 'printing' ) ) ),
					array( 'image' => $this->img( 'hosting-serverrack' ), 'fit' => 'cover', 'title' => 'Hosting & zorg', 'text' => 'Domein, hosting, tien e-mailadressen en basic SEO inbegrepen. Zonder verborgen kosten.', 'link' => $this->link( 'Hosting & zorg', $this->url( 'diensten', '#zorg' ) ) ),
				),
			), 'diensten' ),
			$this->block( 'approach', array(
				'placeholder' => 'Portret Robin of de studio',
				'title'       => 'Eén ontwerper, *van schets tot lancering*.',
				'items'       => array(
					$uniek,
					array( 'title' => 'Verfijnd', 'text' => 'Witruimte, typografie en ritme krijgen dezelfde zorg als de code eronder.' ),
					$persoonlijk,
				),
			), 'aanpak' ),
			$this->block( 'clients', array( 'label' => 'Met vertrouwen gekozen door', 'style' => 'strip' ) ),
		) );

		// ---------------- Diensten ----------------
		$this->save_page( 'diensten', array(
			$this->block( 'page-hero', array(
				'size'       => 'page',
				'eyebrow'    => 'Diensten',
				'title'      => 'Alles wat uw merk nodig heeft, *in één stijl*.',
				'intro'      => 'Van uw website tot uw visitekaartje: we ontwerpen alles zelf, op maat van uw bedrijf. Zo vertelt elk contactmoment hetzelfde verhaal.',
				'jump_links' => array(
					array( 'link' => $this->link( '01 Webdesign', '#web' ) ),
					array( 'link' => $this->link( '02 Printing', '#print' ) ),
					array( 'link' => $this->link( '03 Hosting & zorg', '#zorg' ) ),
				),
			) ),
			$this->block( 'feature-rows', array(
				'alternate'  => 1,
				'title_size' => 'large',
				'rows'       => array(
					array(
						'anchor' => 'web', 'number' => '01',
						'image'  => $this->img( 'kraaienhorst-desktop-mobiel' ),
						'title'  => 'Webdesign, *op maat.*',
						'text'   => 'Een unieke website in de huisstijl van uw bedrijf, ontworpen van nul en mobile first gebouwd. Zo valt u op, op elk scherm.',
						'chips'  => "Design op maat\nMobile first\nIn huis gebouwd",
						'button' => $this->link( 'Meer over webdesign', $this->url( 'webdesign' ) ),
					),
					array(
						'anchor' => 'print', 'number' => '02',
						'image'  => $this->img( 'oss-cataloog-2026' ),
						'title'  => 'Printing, *tot in de details.*',
						'text'   => 'Visitekaartjes, brochures, catalogi en logo\'s die perfect aansluiten bij uw website. Uniek, helder en herkenbaar.',
						'chips'  => "Visitekaartjes\nBrochures & catalogi\nLogo's",
						'button' => $this->link( 'Meer over printing', $this->url( 'printing' ) ),
					),
				),
			) ),
			$this->block( 'checklist', array(
				'layout' => 'grid',
				'number' => '03',
				'title'  => 'Hosting & zorg, *inbegrepen*.',
				'text'   => 'Bij elke website hoort één totaalpakket. Geen extra of verborgen kosten voor domeinnaam of hosting.',
				'items'  => array(
					array( 'title' => 'Eigen domeinnaam' ),
					array( 'title' => 'Hosting' ),
					array( 'title' => '10 e-mailadressen' ),
					array( 'title' => 'Basic SEO' ),
				),
			), 'zorg' ),
			$this->block( 'features', array(
				'title'    => 'Waarom *RAWD*?',
				'style'    => 'italic',
				'numbered' => 0,
				'line'     => 1,
				'items'    => array(
					$uniek,
					array( 'title' => 'Eén stijl', 'text' => 'Website en drukwerk uit één hand, dus alles klopt met elkaar.' ),
					$persoonlijk,
				),
			) ),
			$this->block( 'clients', array( 'label' => 'Met vertrouwen gekozen door', 'style' => 'strip' ) ),
		), array( 'footer_title' => 'Niet zeker wat u nodig heeft? *Laten we praten*.' ) );

		// ---------------- Webdesign ----------------
		$this->save_page( 'webdesign', array(
			$this->block( 'page-hero', array(
				'size'    => 'page',
				'parent'  => $this->link( 'Diensten', $this->url( 'diensten' ) ),
				'eyebrow' => 'Webdesign',
				'title'   => 'Uw website is vaak *de eerste indruk*.',
				'intro'   => 'Daarom ontwerpen we elke website van nul, in de huisstijl van uw bedrijf. Zo valt u op tegenover uw concurrenten, op elk scherm.',
				'button'  => $this->link( 'Bespreek uw project', '#contact' ),
				'image'   => $this->img( 'kraaienhorst-desktop-mobiel' ),
			) ),
			$this->block( 'features', array(
				'title'    => 'Geen sjabloon, maar *een ontwerp* rond uw merk.',
				'style'    => 'regular',
				'numbered' => 1,
				'line'     => 0,
				'items'    => array(
					array( 'title' => 'Design op maat', 'text' => 'Geen gekocht thema. We vertrekken van uw huisstijl, uw klanten en wat uw bedrijf uniek maakt, zodat uw site echt van u is.' ),
					array( 'title' => 'Mobile first', 'text' => 'Steeds meer bezoekers komen via hun smartphone. Daarom ontwerpen we eerst voor het kleine scherm, en verfijnen we tot op desktop.' ),
					array( 'title' => 'In huis gebouwd', 'text' => 'Ontwerp en ontwikkeling gebeuren bij ons. U spreekt rechtstreeks met de persoon die uw site maakt, van eerste schets tot lancering.' ),
				),
				'image'    => $this->img( 'equi-events-schermen' ),
			) ),
			$this->block( 'checklist', array(
				'layout' => 'list',
				'title'  => 'Eén pakket, *alles inbegrepen*.',
				'text'   => 'Geen extra of verborgen kosten voor domeinnaam of hosting. U krijgt een werkende website, klaar om gevonden te worden.',
				'image'  => $this->img( 'oss-desktop-mobiel' ),
				'items'  => array(
					array( 'title' => 'Website op maat', 'text' => 'Uniek ontwerp in uw huisstijl, geoptimaliseerd voor elk scherm.' ),
					array( 'title' => 'Eigen domeinnaam', 'text' => 'Uw digitale adres, zoals www.rawd.be in ons geval.' ),
					array( 'title' => 'Hosting', 'text' => 'Snel en zorgeloos online, zonder dat u er omkijken naar heeft.' ),
					array( 'title' => '10 e-mailadressen', 'text' => 'Professionele adressen op uw eigen domein, zoals info@rawd.be.' ),
					array( 'title' => 'Basic SEO', 'text' => 'Een goede basis zodat zoekmachines uw site vinden en begrijpen.' ),
				),
			) ),
			$this->block( 'process', array(
				'title' => 'Van schets tot *lancering*.',
				'steps' => array(
					array( 'title' => 'Kennismaking', 'text' => 'We bespreken uw bedrijf, doelen en wensen, bij u of in Loenhout.' ),
					array( 'title' => 'Ontwerp', 'text' => 'U krijgt een design in uw huisstijl om op te reageren en bij te sturen.' ),
					array( 'title' => 'Bouw', 'text' => 'We bouwen uw site in huis, snel en geoptimaliseerd voor elk scherm.' ),
					array( 'title' => 'Lancering', 'text' => 'Online gezet, e-mail ingesteld, en daarna blijven we bereikbaar.' ),
				),
			), 'aanpak' ),
			$this->block( 'featured-work', array(
				'layout'        => 'split',
				'eyebrow'       => 'Realisatie',
				'image'         => $this->img( 'kraaienhorst-desktop' ),
				'image_side'    => $this->img( 'kraaienhorst-mobiel' ),
				'image_mobile'  => $this->img( 'kraaienhorst-desktop-mobiel' ),
				'project_title' => 'Rijhal _Kraaienhorst_',
				'text'          => $kraaienhorst_long,
				'links'         => array( array( 'link' => $this->link( 'Bezoek de site ↗', '#', '_blank' ) ) ),
			), 'werk' ),
			$this->block( 'clients', array( 'label' => 'Met vertrouwen gekozen door', 'style' => 'strip' ) ),
		), array( 'footer_title' => 'Klaar voor een website *op~maat*?' ) );

		// ---------------- Printing ----------------
		$this->save_page( 'printing', array(
			$this->block( 'page-hero', array(
				'size'    => 'page',
				'parent'  => $this->link( 'Diensten', $this->url( 'diensten' ) ),
				'eyebrow' => 'Printing',
				'title'   => 'Ook op papier, *een indruk die blijft*.',
				'intro'   => 'Van visitekaartje tot volledige catalogus: we ontwerpen uw drukwerk in de stijl van uw bedrijf. Uniek, helder en herkenbaar.',
				'button'  => $this->link( 'Bespreek uw drukwerk', '#contact' ),
				'image'   => $this->img( 'oss-cataloog-2026' ),
			) ),
			$this->block( 'services', array(
				'title' => 'Wat we voor u *op papier* zetten.',
				'ratio' => '4-5',
				'swipe' => 0,
				'line'  => 0,
				'cards' => array(
					array( 'placeholder' => 'Foto: visitekaartjes', 'fit' => 'cover', 'title' => 'Visitekaartjes', 'text' => 'Vaak het eerste wat een klant van u in handen krijgt. Daarom uniek, duidelijk en helemaal in de stijl van uw bedrijf.' ),
					array( 'image' => $this->img( 'jv-horses-cataloog' ), 'fit' => 'contain', 'title' => 'Brochures & catalogi', 'text' => 'Leg uw diensten of producten helder uit. Een korte folder of een volledige catalogus, in uw huisstijl.' ),
					array( 'image' => $this->img( 'logo-oss-mark' ), 'fit' => 'logo', 'title' => 'Logo\'s', 'text' => 'Nog geen logo, of toe aan een nieuw? Vertel ons over uw bedrijf en we ontwerpen een logo dat echt bij u past.' ),
				),
			) ),
			$this->block( 'image-text', array(
				'image'  => $this->img( 'oss-web-en-print' ),
				'title'  => 'Online en op papier, *één~stijl*.',
				'text'   => 'Omdat we zowel uw website als uw drukwerk ontwerpen, klopt alles: dezelfde kleuren, dezelfde typografie, hetzelfde gevoel. Zo wordt uw bedrijf overal herkend.',
				'button' => $this->link( 'Ontdek ook webdesign →', $this->url( 'webdesign' ) ),
				'line'   => 1,
			) ),
			$this->block( 'process', array(
				'title' => 'Van idee tot *drukklaar*.',
				'steps' => array(
					array( 'title' => 'Kennismaking', 'text' => 'U vertelt over uw bedrijf en wat u wil communiceren.' ),
					array( 'title' => 'Ontwerp', 'text' => 'We maken een eerste ontwerp in uw huisstijl.' ),
					array( 'title' => 'Bijsturen', 'text' => 'U geeft feedback, wij werken het af tot in de details.' ),
					array( 'title' => 'Drukklaar', 'text' => 'U ontvangt een ontwerp dat klaar is voor de drukker.' ),
				),
			), 'aanpak' ),
			$this->block( 'featured-work', array(
				'layout'        => 'split',
				'eyebrow'       => 'Realisatie',
				'image'         => $this->img( 'jv-horses-cataloog' ),
				'project_title' => 'Hengstencataloog _JV-Horses_',
				'text'          => $jv_long,
				'links'         => array( array( 'link' => $this->link( 'Bekijk de cataloog (PDF) ↗', '#', '_blank' ) ) ),
			), 'werk' ),
			$this->block( 'clients', array( 'label' => 'Met vertrouwen gekozen door', 'style' => 'strip' ) ),
		), array( 'footer_title' => 'Zullen we iets *op papier* zetten?' ) );

		// ---------------- Referenties ----------------
		$this->save_page( 'referenties', array(
			$this->block( 'page-hero', array(
				'size'    => 'page',
				'eyebrow' => 'Referenties',
				'title'   => 'Werk waar we *trots* op zijn.',
				'intro'   => 'Een selectie van websites en drukwerk die we ontwierpen. Elk project vertrekt van een wit blad en van het verhaal van de klant.',
			) ),
			$this->block( 'feature-rows', array(
				'alternate'  => 1,
				'title_size' => 'medium',
				'rows'       => array(
					array(
						'number' => '01', 'tag' => 'Webdesign',
						'image' => $this->img( 'kraaienhorst-desktop' ), 'image_side' => $this->img( 'kraaienhorst-mobiel' ), 'image_mobile' => $this->img( 'kraaienhorst-desktop-mobiel' ),
						'title' => 'Rijhal _Kraaienhorst_',
						'text'  => $kraaienhorst_long,
						'meta'  => array(
							array( 'label' => 'Klant', 'value' => 'Cobepa-GB VZW' ),
							array( 'label' => 'Wat', 'value' => 'Website met evenementenkalender' ),
							array( 'label' => 'Sector', 'value' => 'Ruitersport' ),
							array( 'label' => 'Jaar', 'value' => '2026' ),
						),
						'links' => array( array( 'link' => $this->link( 'Bezoek de site ↗', '#', '_blank' ) ) ),
					),
					array(
						'number' => '02', 'tag' => 'Printing',
						'image' => $this->img( 'jv-horses-cataloog' ),
						'title' => 'Hengstencataloog _JV-Horses_',
						'text'  => $jv_long,
						'meta'  => array(
							array( 'label' => 'Klant', 'value' => 'JV-Horses' ),
							array( 'label' => 'Wat', 'value' => 'Hengstencataloog 2025' ),
							array( 'label' => 'Sector', 'value' => 'Paardenfokkerij' ),
							array( 'label' => 'Jaar', 'value' => '2025' ),
						),
						'links' => array( array( 'link' => $this->link( 'Bekijk de cataloog (PDF) ↗', '#', '_blank' ) ) ),
					),
					array(
						'number' => '03', 'tag' => 'Logo · Web · Print',
						'image' => $this->img( 'oss-web-en-print' ),
						'title' => 'Open Stallion _Show_',
						'text'  => 'Open Stallion Show is een hengstenshow in Brecht die jonge hengsten van kleinere fokkers en particulieren een podium geeft, naast de nieuwste aanwinsten van gerenommeerde sportstallen. Voor de show ontwierpen we het volledige beeld: het logo, de website met een overzicht van alle hengsten en de hengstencataloog 2026.',
						'meta'  => array(
							array( 'label' => 'Klant', 'value' => 'Open Stallion Show' ),
							array( 'label' => 'Wat', 'value' => 'Logo, website & cataloog' ),
							array( 'label' => 'Sector', 'value' => 'Paardenfokkerij' ),
							array( 'label' => 'Jaar', 'value' => '2026' ),
						),
						'links' => array(
							array( 'link' => $this->link( 'Bezoek de site ↗', 'https://openstallionshow.com', '_blank' ) ),
							array( 'link' => $this->link( 'Bekijk de cataloog (PDF) ↗', 'https://openstallionshow.com/wp-content/uploads/2026/03/cataloog-2026-web.pdf', '_blank' ) ),
						),
					),
				),
			) ),
			$this->block( 'projects', array(
				'title' => 'Meer *projecten*',
				'items' => array(
					array( 'image' => $this->img( 'logo-grobat' ), 'logo_height' => 70, 'type' => '[Type]', 'title' => 'Grobat', 'text' => '[Korte omschrijving van het project]' ),
					array( 'image' => $this->img( 'logo-rs-jumps' ), 'logo_height' => 64, 'type' => '[Type]', 'title' => 'RS-Jumps', 'text' => '[Korte omschrijving van het project]' ),
					array( 'label' => 'Equi Masters', 'type' => '[Type]', 'title' => 'Equi Masters', 'text' => '[Korte omschrijving van het project]' ),
					array( 'image' => $this->img( 'logo-ct-horse-gear' ), 'logo_height' => 80, 'type' => '[Type]', 'title' => 'C&T Horse Gear', 'text' => '[Korte omschrijving van het project]' ),
				),
			) ),
		), array( 'footer_title' => 'Uw project als volgende referentie? *Laten we praten*.' ) );

		// ---------------- Contact ----------------
		$this->save_page( 'contact', array(
			$this->block( 'page-hero', array(
				'size'    => 'page',
				'eyebrow' => 'Contact',
				'title'   => 'Laten we kennismaken, *bij een koffie*.',
				'intro'   => 'Vertel kort wat u zoekt. Een nieuwe website, drukwerk of gewoon een vraag: u krijgt zo snel mogelijk een persoonlijk antwoord van Robin.',
			) ),
			$this->block( 'contact', array(
				'form_title'  => 'Stuur ons *een bericht*',
				'form'        => $shortcode,
				'placeholder' => 'Foto: studio of kaart Loenhout',
			) ),
		), array( 'hide_footer_contact' => 1 ) );

		// ---------------- Privacy ----------------
		$content = '<p>In deze verklaring leest u welke persoonsgegevens RAWD verzamelt wanneer u rawd.be bezoekt of contact met ons opneemt, waarom we dat doen en welke rechten u heeft.</p>'
			. '<h2>Welke gegevens verzamelen we?</h2><p><strong>Apparaatgegevens</strong>: wanneer u de site bezoekt, verzamelen we automatisch informatie zoals uw browser, IP-adres, tijdzone, bezochte pagina\'s en de site waarlangs u binnenkwam. Dat gebeurt via cookies en logbestanden.</p><p><strong>Contactgegevens</strong>: wanneer u ons contacteert of het contactformulier gebruikt, ontvangen we uw naam, e-mailadres en eventueel uw telefoonnummer.</p>'
			. '<h2>Waarvoor gebruiken we ze?</h2><p>Contactgegevens gebruiken we om uw vraag te beantwoorden en met u te communiceren. Apparaatgegevens gebruiken we om de site te analyseren en te verbeteren.</p>'
			. '<h2>Delen met derden</h2><p>We gebruiken Google Analytics om te begrijpen hoe bezoekers de site gebruiken. Meer daarover leest u in het privacybeleid van Google. We kunnen gegevens ook delen wanneer de wet dat vereist.</p>'
			. '<h2>Hoe lang bewaren we ze?</h2><p>Contactgegevens bewaren we tot u vraagt om ze te verwijderen. Basisgegevens zoals naam en adres kunnen langer bewaard worden voor onze boekhouding.</p>'
			. '<h2>Uw rechten</h2><p>U heeft het recht om uw gegevens in te kijken, te laten verbeteren, bij te werken of te laten verwijderen. Stuur daarvoor een e-mail naar <a href="mailto:info@rawd.be">info@rawd.be</a>.</p>'
			. '<h2>Cookies</h2><p>Meer over de cookies die we gebruiken en hoe u ze kunt weigeren, leest u in ons cookiebeleid.</p>'
			. '<h2>Wijzigingen</h2><p>We kunnen deze verklaring aanpassen, bijvoorbeeld bij wijzigingen in onze werking of in de wetgeving. De datum bovenaan toont de laatste versie.</p>'
			. '<h2>Contact</h2><p>Vragen over uw privacy? Neem contact op via <a href="mailto:info@rawd.be">info@rawd.be</a> of schrijf naar:</p><p>[NAAM ONDERNEMING]<br>Leiweg 15, Loenhout<br>België</p>';
		$this->save_page( 'privacyverklaring', array(
			$this->block( 'page-hero', array(
				'size'    => 'legal',
				'eyebrow' => 'Juridisch',
				'title'   => 'Privacy*verklaring*',
				'meta'    => 'Laatst bijgewerkt: [DATUM]',
			) ),
			$this->block( 'editor', array( 'content' => $content, 'small' => 1 ) ),
		), array( 'hide_footer_contact' => 1 ) );

		update_option( 'wp_page_for_privacy_policy', $this->pages['privacyverklaring'] );
	}

	// ------------------------------------------------------------------
	//  Options, form, menus
	// ------------------------------------------------------------------

	private function options() {
		$set = function ( $name, $value ) {
			$current = get_field( $name, 'option' );
			if ( $this->force || empty( $current ) ) {
				update_field( $name, $value, 'option' );
			}
		};
		$set( 'address', 'Leiweg 15' );
		$set( 'city', 'Loenhout' );
		$set( 'country', 'België' );
		$set( 'phone', '+32 477 88 85 57' );
		$set( 'email', 'info@rawd.be' );
		$set( 'contact_person', 'Robin' );
		$set( 'footer_title', 'Laten we kennismaken, *bij een koffie*.' );
		$set( 'contact_page', $this->pages['contact'] );
		$set( 'client_logos', array(
			array( 'logo' => $this->img( 'logo-grobat' ), 'name' => 'Grobat', 'height' => 44 ),
			array( 'logo' => $this->img( 'logo-4best' ), 'name' => '4best', 'height' => 22 ),
			array( 'logo' => $this->img( 'logo-rs-jumps' ), 'name' => 'RS-Jumps', 'height' => 38 ),
			array( 'logo' => $this->img( 'logo-open-stallion-show' ), 'name' => 'Open Stallion Show', 'height' => 46 ),
			array( 'logo' => $this->img( 'logo-parkhappening' ), 'name' => 'Parkhappening', 'height' => 52 ),
			array( 'logo' => $this->img( 'logo-ct-horse-gear' ), 'name' => 'C&T Horse Gear', 'height' => 46 ),
		) );
		$this->log[] = 'Website-instellingen ingevuld (BTW-nummer nog zelf aanvullen).';
	}

	private function contact_form() {
		if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
			$this->log[] = 'Contact Form 7 is niet actief — formulier overgeslagen.';
			return 0;
		}
		$existing = get_posts( array(
			'post_type'      => 'wpcf7_contact_form',
			'meta_key'       => '_rawd_seed',
			'fields'         => 'ids',
			'posts_per_page' => 1,
		) );
		if ( $existing ) {
			return (int) $existing[0];
		}

		$privacy = get_permalink( $this->pages['privacyverklaring'] );
		$form    = WPCF7_ContactForm::get_template();
		$form->set_title( 'Contact' );
		$form->set_properties( array(
			'form' => str_replace( '{privacy_url}', esc_url( $privacy ), (string) file_get_contents( __DIR__ . '/contact-form.html' ) ),
			'mail' => array(
				'active'             => true,
				'subject'            => '[_site_title] Nieuw bericht: [your-subject]',
				'sender'             => '[_site_title] <wordpress@[_site_url]>',
				'recipient'          => '[_site_admin_email]',
				'body'               => "Van: [your-name] <[your-email]>\nOnderwerp: [your-subject]\nWaarover: [your-topic]\n\n[your-message]\n\n-- \nVerzonden via het contactformulier op [_site_url]",
				'additional_headers' => 'Reply-To: [your-email]',
				'attachments'        => '',
				'use_html'           => false,
				'exclude_blank'      => false,
			),
		) );
		$form->save();
		update_post_meta( $form->id(), '_rawd_seed', 1 );
		$this->log[] = 'Contactformulier aangemaakt.';
		return (int) $form->id();
	}

	private function menus() {
		$locations = get_theme_mod( 'nav_menu_locations', array() );

		$main = wp_get_nav_menu_object( 'Hoofdmenu' );
		if ( ! $main ) {
			$main_id = wp_create_nav_menu( 'Hoofdmenu' );
			wp_update_nav_menu_item( $main_id, 0, array( 'menu-item-title' => 'Werk', 'menu-item-object' => 'page', 'menu-item-object-id' => $this->pages['referenties'], 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
			wp_update_nav_menu_item( $main_id, 0, array( 'menu-item-title' => 'Diensten', 'menu-item-object' => 'page', 'menu-item-object-id' => $this->pages['diensten'], 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
			wp_update_nav_menu_item( $main_id, 0, array( 'menu-item-title' => 'Aanpak', 'menu-item-url' => home_url( '/#aanpak' ), 'menu-item-type' => 'custom', 'menu-item-status' => 'publish' ) );
			wp_update_nav_menu_item( $main_id, 0, array( 'menu-item-title' => 'Contact', 'menu-item-object' => 'page', 'menu-item-object-id' => $this->pages['contact'], 'menu-item-type' => 'post_type', 'menu-item-classes' => 'is-cta', 'menu-item-status' => 'publish' ) );
			$this->log[] = 'Hoofdmenu aangemaakt.';
		} else {
			$main_id = $main->term_id;
		}

		$legal = wp_get_nav_menu_object( 'Juridisch' );
		if ( ! $legal ) {
			$legal_id = wp_create_nav_menu( 'Juridisch' );
			wp_update_nav_menu_item( $legal_id, 0, array( 'menu-item-title' => 'Privacy', 'menu-item-object' => 'page', 'menu-item-object-id' => $this->pages['privacyverklaring'], 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
			$this->log[] = 'Menu "Juridisch" aangemaakt (voeg zelf een cookiebeleid toe).';
		} else {
			$legal_id = $legal->term_id;
		}

		if ( empty( $locations['main'] ) || $this->force ) {
			$locations['main'] = $main_id;
		}
		if ( empty( $locations['legal'] ) || $this->force ) {
			$locations['legal'] = $legal_id;
		}
		set_theme_mod( 'nav_menu_locations', $locations );
	}
}

// ----------------------------------------------------------------------
//  Entry points
// ----------------------------------------------------------------------

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'rawd seed', function ( $args, $assoc ) {
		$seed = new RAWD_Seed();
		foreach ( $seed->run( ! empty( $assoc['force'] ) ) as $line ) {
			WP_CLI::log( $line );
		}
		WP_CLI::success( 'RAWD-inhoud klaar.' );
	} );
}

add_action( 'admin_menu', function () {
	add_management_page( 'RAWD inhoud', 'RAWD inhoud', 'manage_options', 'rawd-seed', function () {
		echo '<div class="wrap"><h1>RAWD inhoud</h1>';
		if ( isset( $_POST['rawd_seed'] ) && check_admin_referer( 'rawd_seed' ) ) {
			$seed = new RAWD_Seed();
			echo '<pre>' . esc_html( implode( "\n", $seed->run( ! empty( $_POST['force'] ) ) ) ) . '</pre>';
		}
		echo '<p>Maakt de pagina\'s, afbeeldingen, menu\'s en het contactformulier uit het ontwerp aan. Bestaande inhoud blijft staan, tenzij je "overschrijven" aanvinkt.</p>';
		echo '<form method="post">';
		wp_nonce_field( 'rawd_seed' );
		echo '<p><label><input type="checkbox" name="force" value="1"> Inhoud van de RAWD-pagina\'s overschrijven</label></p>';
		submit_button( 'Inhoud aanmaken', 'primary', 'rawd_seed' );
		echo '</form></div>';
	} );
} );
