<?php
if( !defined('POWERPRESS_NO_REMOVE_WP_HEAD') ) {
	define( 'POWERPRESS_NO_REMOVE_WP_HEAD', true );
}

/* remove  parent script that inserts ellipsis icon on mobile */
function c4aa_dequeue_priority_menu() {
	wp_dequeue_script( 'twentynineteen-priority-menu' );
}
add_action( 'wp_enqueue_scripts', 'c4aa_dequeue_priority_menu', 100 );

function c4aa_enqueue_assets() {
    $build_dir = get_stylesheet_directory() . '/build/';
    $build_uri = get_stylesheet_directory_uri() . '/build/';

    // Versioned by mtime so a rebuild busts the cache; '1.0' only if build/ is missing
    $style_version  = file_exists( $build_dir . 'main.css' ) ? filemtime( $build_dir . 'main.css' ) : '1.0';
    $script_version = file_exists( $build_dir . 'main.js' ) ? filemtime( $build_dir . 'main.js' ) : '1.0';

    // The parent's rules are compiled into build/main.css (src/css/_twentynineteen.css).
    // Registering the handle without a src makes the parent's own enqueue print nothing,
    // while inline styles attached to the handle still print.
    wp_register_style('twentynineteen-style', false);
    wp_enqueue_style('c4aa-style', $build_uri . 'main.css', [], $style_version);

    // One bundle (esbuild, see package.json) of the js/ front-end files. Deferred
    // from the head: downloads early, runs after parsing, before DOMContentLoaded.
    wp_enqueue_script('c4aa-js', $build_uri . 'main.js', [], $script_version, ['strategy' => 'defer', 'in_footer' => false]);

    // Tells HubSpot's chat not to build its widget as soon as its script arrives;
    // js/chatWidget.js loads it on the visitor's first interaction instead (#426).
    // Printed inline ahead of our bundle so it is set before HubSpot's loader,
    // which sits in the footer, can run. A "before" inline script keeps the defer.
    // Added to the object rather than replacing it, in case something else set it.
    wp_add_inline_script('c4aa-js', '(window.hsConversationsSettings=window.hsConversationsSettings||{}).loadImmediately=false;', 'before');
}

add_action( 'wp_enqueue_scripts', 'c4aa_enqueue_assets' );

/**
 * Move jQuery and the two plugin scripts that pull it into the head down to
 * the footer.
 *
 * Simple Banner and TaxoPress enqueue jQuery-dependent scripts in the head, so
 * jquery + migrate (36KB) block rendering on every page for two scripts that
 * only do their work from jQuery(document).ready. In the footer the page has
 * already painted before any of this downloads, and the scripts still run
 * before DOMContentLoaded, so the plugins see no difference.
 *
 * Why the footer and not the defer strategy: WordPress decides a head
 * script's strategy when it prints the head, but Formidable only enqueues its
 * jQuery-dependent script from wp_footer once a form has rendered. Deferred
 * jQuery in the head plus a blocking Formidable script in the footer would
 * throw "jQuery is not defined" on every form page. Group placement is worked
 * out at print time, so with everything in the footer jQuery always lands
 * before whatever needs it. If some other plugin still enqueues a jQuery
 * dependent for the head, WordPress pulls the whole chain back up there.
 *
 * The jquery alias handle needs the group too: a dependency only inherits a
 * dependent's group when it is not lower than its own, and the alias declares
 * none. Runs late so the plugins have registered their handles.
 */
function c4aa_jquery_in_footer() {
	foreach ( array( 'jquery', 'jquery-core', 'jquery-migrate', 'simple-banner-script', 'taxopress-frontend-js' ) as $handle ) {
		wp_script_add_data( $handle, 'group', 1 );
	}
}
add_action( 'wp_enqueue_scripts', 'c4aa_jquery_in_footer', 100 );

/**
 * TaxoPress enqueues a small script on every page, and with it jQuery. All the
 * script does is run the "See more" button on TaxoPress's table-style term
 * lists, which the site doesn't use (related posts are in the box format). It
 * was the last thing pulling jQuery onto pages with no form or table of
 * contents (#417). Its stylesheet stays.
 *
 * If a table list is ever added, TaxoPress enqueues the script again itself
 * while it renders the table, after this has run, so the button still works.
 * Priority 1000 because TaxoPress enqueues at 10 and at 999.
 */
function c4aa_dequeue_taxopress_script() {
	wp_dequeue_script( 'taxopress-frontend-js' );
}
add_action( 'wp_enqueue_scripts', 'c4aa_dequeue_taxopress_script', 1000 );

/**
 * Preload the two font files every page needs above the fold, so the browser
 * fetches them alongside the CSS instead of after parsing it. Work Sans is a
 * variable font split by script; the Latin piece covers every weight and the
 * Latin Extended piece loads on demand. Zilla Slab 700 (Latin piece) is the
 * heading face; the other Zilla Slab weights keep loading on demand. The URLs
 * must match the @font-face sources theme.json generates, or the browser
 * fetches the file twice.
 */
function c4aa_preload_fonts( $resources ) {
	$dir = get_stylesheet_directory_uri() . '/fonts/';
	foreach ( array( 'WorkSans-VariableFont_wght-latin.woff2', 'zilla-slab-v12-700-latin.woff2' ) as $file ) {
		$resources[] = array(
			'href'        => $dir . $file,
			'as'          => 'font',
			'type'        => 'font/woff2',
			'crossorigin' => 'anonymous',
		);
	}
	return $resources;
}
add_filter( 'wp_preload_resources', 'c4aa_preload_fonts' );

/**
 * Gutenberg scripts and styles
 * link https://www.billerickson.net/block-styles-in-gutenberg/
 */

function c4aa_gutenberg_scripts() {
	wp_enqueue_script(
		'be-editor',
		get_stylesheet_directory_uri() . '/js/editor.js',
		array( 'wp-blocks', 'wp-dom-ready', 'wp-hooks', 'wp-compose', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-data', 'wp-i18n' ),
		filemtime( get_stylesheet_directory() . '/js/editor.js' ),
		true
	);
	wp_set_script_translations( 'be-editor', 'c4aa-org', get_stylesheet_directory() . '/languages' );
}
add_action( 'enqueue_block_editor_assets', 'c4aa_gutenberg_scripts' );

add_action( 'admin_init', 'c4aa_add_editor_styles' );
function c4aa_add_editor_styles() {
  add_theme_support( 'editor-styles' );
  add_editor_style( '/build/editor.css' );

}

// The front end sets html { font-size: 18px } (_02-elements), so rem is 18px there.
// add_editor_style() CSS gets rescoped to .editor-styles-wrapper, which can't change
// rem, so the editor sat at 16px and everything sized in rem came out ~11% small.
// enqueue_block_assets styles reach the editor iframe unchanged. The :has() keeps
// it to the iframe's own <html>, whose body is the .editor-styles-wrapper.
function c4aa_editor_root_font_size() {
	if ( ! is_admin() ) {
		return;
	}
	wp_register_style( 'c4aa-editor-root', false );
	wp_enqueue_style( 'c4aa-editor-root' );
	wp_add_inline_style( 'c4aa-editor-root', 'html:has(> body.editor-styles-wrapper) { font-size: 18px; }' );
}
add_action( 'enqueue_block_assets', 'c4aa_editor_root_font_size' );

// WordPress prints a 3KB script on every page that checks whether the browser
// can draw a few recent emoji and swaps in images if it can't. Every current
// browser can, so skip the script and its inline styles on the front end.
// Core still hooks the deprecated print_emoji_styles() to wp_print_styles for
// back-compat and relies on wp_enqueue_emoji_styles() to unhook it, so once
// that is gone the old one has to go too or it fires a deprecation notice.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

// Add Social Link Icons for Bluesky and for the Search link
// Directly modify the TwentyNineteen SVG Icons class to add them. The parent
// picks an icon by looking for these strings anywhere in the menu item's URL,
// trying the icons in the order they sit in $social_icons, so the search one is
// added last. Its string can't hold a slash (the parent builds a regex from it
// without escaping slashes), which means a link with "research" in it and no
// icon of its own would get the magnifier too.
function c4aa_add_social_icons() {
    // Add Bluesky to the social icons map
    TwentyNineteen_SVG_Icons::$social_icons_map['bluesky'] = array('bsky.app');

    // Add the Bluesky SVG icon
    TwentyNineteen_SVG_Icons::$social_icons['bluesky'] = '
<svg viewBox="0 0 600 530" version="1.1" xmlns="http://www.w3.org/2000/svg">
    <path d="m135.72 44.03c66.496 49.921 138.02 151.14 164.28 205.46 26.262-54.316 97.782-155.54 164.28-205.46 47.98-36.021 125.72-63.892 125.72 24.795 0 17.712-10.155 148.79-16.111 170.07-20.703 73.984-96.144 92.854-163.25 81.433 117.3 19.964 147.14 86.092 82.697 152.22-122.39 125.59-175.91-31.511-189.63-71.766-2.514-7.3797-3.6904-10.832-3.7077-7.8964-0.0174-2.9357-1.1937 0.51669-3.7077 7.8964-13.714 40.255-67.233 197.36-189.63 71.766-64.444-66.128-34.605-132.26 82.697-152.22-67.108 11.421-142.55-7.4491-163.25-81.433-5.9562-21.282-16.111-152.36-16.111-170.07 0-88.687 77.742-60.816 125.72-24.795z" />
</svg>';

    // The Search item in the social menu links to /search
    TwentyNineteen_SVG_Icons::$social_icons_map['search'] = array('search');
    TwentyNineteen_SVG_Icons::$social_icons['search'] = '
<svg viewBox="0 0 50 50" version="1.1" xmlns="http://www.w3.org/2000/svg">
    <path d="M 21 3 C 11.601563 3 4 10.601563 4 20 C 4 29.398438 11.601563 37 21 37 C 24.355469 37 27.460938 36.015625 30.09375 34.34375 L 42.375 46.625 L 46.625 42.375 L 34.5 30.28125 C 36.679688 27.421875 38 23.878906 38 20 C 38 10.601563 30.398438 3 21 3 Z M 21 7 C 28.199219 7 34 12.800781 34 20 C 34 27.199219 28.199219 33 21 33 C 13.800781 33 8 27.199219 8 20 C 8 12.800781 13.800781 7 21 7 Z" />
</svg>';
}
add_action( 'after_setup_theme', 'c4aa_add_social_icons' );
/**
 * ACF Body Class Options
 *
 * Add a body_class according to ACF options to
 * provide hooks for CSS.
 */

function c4aa_add_body_class_from_acf_options_on_single_or_page( $classes ) {
	if ( ! function_exists( 'get_field' ) ) {
		return $classes;
	}

	// Only single posts and pages carry these fields, so don't ask ACF on
	// archives, search and the front page.
	if ( ! is_single() && ! is_page() ) {
		return $classes;
	}

	$image_filter = get_field( 'c4aa_image_filter' );
	$title_effect = get_field( 'c4aa_title_effect' );

	if ( ! empty( $image_filter ) ) {
		$classes[] = "$image_filter";
	}

	if ( ! empty( $title_effect ) ) {
		$classes[] = "$title_effect";
	}

	return $classes;
}
add_filter( 'body_class', 'c4aa_add_body_class_from_acf_options_on_single_or_page' );

/**
 * Declare the page's language on <html> when the content isn't in the site's
 * language, so screen readers, hyphenation and search engines use the right
 * rules. Set per post/page with the ACF "Content Language" field; empty means
 * the site default. Pages that are only partly in another language need lang
 * on the block wrapping that part instead.
 */
function c4aa_content_language_attribute( $output ) {
	if ( ! function_exists( 'get_field' ) || ! is_singular() ) {
		return $output;
	}

	$lang = get_field( 'c4aa_content_language', get_queried_object_id() );

	// The field's choices are the real list; this only guards what reaches the attribute.
	if ( ! is_string( $lang ) || ! preg_match( '/^[a-z]{2,3}(-[A-Z]{2})?$/D', $lang ) ) {
		return $output;
	}

	return preg_replace( '/\blang="[^"]*"/', 'lang="' . esc_attr( $lang ) . '"', $output );
}
add_filter( 'language_attributes', 'c4aa_content_language_attribute' );

// Adds a search form to the search results page.
// so if you search for something and don't find it, you can search again!

/**
 * Setup a custom hook before the first post on the search page.
 * Hooked up from template_redirect so the_post only carries it on search
 * requests instead of every loop on the site.
 */
add_action( 'template_redirect', function()
{
    if ( ! is_search() ) {
        return;
    }

    add_action( 'the_post', function( $post, \WP_Query $q )
    {
        if( $q->is_main_query() && ! $q->is_feed() && 0 === $q->current_post )
        {
            do_action( 'c4aa_before_first_post_in_search' );
        }
    }, 10, 2 );
} );

/**
 * Print the search form above the first result on the search page
 */
add_action( 'c4aa_before_first_post_in_search', function()
{
	// get_search_form() only knows about 'echo' and 'aria_label', so the custom
	// label and placeholder never showed up. Write the form out directly instead.
	?>
	<article class="entry search-results-search-form"><div class="entry-content"><div class="wp-block-group"><div class="wp-block-group__inner-container search-form-in-results">
		<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<label for="search-again" class="search-again-label"><?php esc_html_e( "Didn't find what you're looking for?", 'c4aa-org' ); ?></label>
			<input type="search" id="search-again" class="search-field" placeholder="<?php esc_attr_e( 'Search again…', 'c4aa-org' ); ?>" value="<?php echo get_search_query(); ?>" name="s" />
			<input type="submit" class="search-submit" value="<?php esc_attr_e( 'Search', 'c4aa-org' ); ?>" />
		</form>
	</div></div></div></article>
	<?php
} );

// Initialize Duotone on all post-thumbnails on archives. The specific color
// scheme is set by filtering the post class below, and overriding the
// defaults via the cascade.
function c4aa_add_archive_body_class( $classes ) {

	if ( is_archive() || is_search() ) {
		$classes[] = "c4aa-excerpt-grid";
	}

	return $classes;
}
add_filter( 'body_class', 'c4aa_add_archive_body_class' );

function c4aa_add_post_class_from_acf_options( $classes ) {
	if ( ! function_exists( 'get_field' ) ) {
		return $classes;
	}

	$image_filter = get_field( 'c4aa_image_filter', get_the_ID() );

	if ( ! empty( $image_filter ) ) {
		$classes[] = $image_filter;
	}

	return $classes;
}
add_filter( 'post_class', 'c4aa_add_post_class_from_acf_options' );

/**
 * Add Dashboard Widget
 *
 * A place for specific reference info & instructions about the theme
 * for users of the site.
 */

function c4aa_custom_dashboard_widgets() {
	wp_add_dashboard_widget('custom_help_widget', __( 'C4AA Theme Notes', 'c4aa-org' ), 'c4aa_custom_dashboard_help');
}
add_action('wp_dashboard_setup', 'c4aa_custom_dashboard_widgets');


function c4aa_custom_dashboard_help() {
	?>
		<h3 id="welcometothenewc4aatheme"><?php esc_html_e( 'Welcome to the new Center for Artistic Activism theme!', 'c4aa-org' ); ?></h3>
		<p><?php esc_html_e( 'The new theme uses Gutenberg Blocks.', 'c4aa-org' ); ?> <a href="https://wordpress.org/gutenberg/"><?php esc_html_e( 'Get an introduction and experiment with it here.', 'c4aa-org' ); ?></a></p>
		<p><strong><?php esc_html_e( 'Good ideas:', 'c4aa-org' ); ?></strong></p>
		<ul>
			<li>➡ <?php esc_html_e( 'upload images at 1400px wide where possible', 'c4aa-org' ); ?></li>
			<li>➡ <?php esc_html_e( 'use colors from the color picker', 'c4aa-org' ); ?></li>
			<li>➡ <?php esc_html_e( 'If you have questions, ask Steve Lambert.', 'c4aa-org' ); ?></li>
		</ul>

		<p><strong><?php esc_html_e( 'Advanced Settings:', 'c4aa-org' ); ?></strong></p>
			<ul>
				<li><?php
					/* translators: %s: the CSS class name no-hyphens, wrapped in a <code> tag */
					printf( esc_html__( '%s will turn off auto-hyphenating on everything in the block.', 'c4aa-org' ), '<code>no-hyphens</code>' );
				?></li>
			</ul>
	<?php
}

/**
 * Theme support.
 *
 */
function c4aa_setup_theme_supported_features() {

	// There is a bug with jetpack responsive videos, and they are
	// already supported in core.
	// @see https://github.com/Automattic/jetpack/issues/17170
	remove_theme_support( 'jetpack-responsive-videos' );

} // end c4aa_setup_theme_supported_features

add_action( 'after_setup_theme', 'c4aa_setup_theme_supported_features', 11 );

/**
 * Filter to disable post thumbnail display for 'people' custom post type.
 *
 * @param bool $can_show Whether the post thumbnail can be displayed.
 * @return bool Modified value for post thumbnail display.
 */
function c4aa_disable_people_post_thumbnail( $can_show ) {
    if ( is_singular( 'people' ) ) {	
        return false;
    }
    return $can_show;
}
add_filter( 'twentynineteen_can_show_post_thumbnail', 'c4aa_disable_people_post_thumbnail', 20 );


/**
 * Override default 2019 post thumbnail.
 * Only change is adding the class for the image
 * filter CSS algorithm, a-filter-child-img
 */
function twentynineteen_post_thumbnail() {
	if ( ! twentynineteen_can_show_post_thumbnail() ) {
		return;
	}

	if ( is_singular() ) :
		?>

		<figure class="post-thumbnail a-filter-child-img">
			<?php the_post_thumbnail(); ?>
		</figure><!-- .post-thumbnail -->

		<?php
	else :
		?>

	<figure class="post-thumbnail a-filter-child-img">
		<a class="post-thumbnail-inner" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1">
			<?php the_post_thumbnail( 'post-thumbnail' ); ?>
		</a>
	</figure>

		<?php
	endif; // End is_singular().
}



/* Register themes's custom blocks */

add_action( 'init', 'c4aa_register_blocks' );

function c4aa_register_blocks() {
    register_block_type( dirname(__FILE__) . '/blocks/person-title');
    register_block_type( dirname(__FILE__) . '/blocks/person-email' );
	register_block_type( dirname(__FILE__) . '/blocks/promo-image' );
}

/* Register the block category all the theme's blocks sit in */
function c4aa_register_block_category( $block_categories, $editor_context ) {
    if ( ! empty( $editor_context->post ) ) {
        array_push(
            $block_categories,
            array(
                'slug'  => 'c4aa',
                'title' => __( 'C4AA', 'c4aa-org' ),
                'icon'  => 'groups'
            )
        );
    }
    return $block_categories;
}
add_filter( 'block_categories_all', 'c4aa_register_block_category', 10, 2 );


/* oEmbeds */

function c4aa_add_custom_styles_to_embeds()
{

?>
    <style>
        .wp-embed {
			font-family: "Work Sans", Helvetica Neue, Helvetica, Arial, sans-serif !important;
			border: 1rem solid #f9f4d2 !important;
            background-color: #fffef6 !important;
            color: #292724 !important;
        }

		.wp-embed .wp-embed-heading, .wp-embed .wp-embed-site-title {
			font-family: "Zilla Slab", Courier Bold, Courier, Georgia, Times, Times New Roman, serif;
		}

		.wp-embed .wp-embed-heading a {
			text-decoration: underline;
    		text-decoration-style: dotted;
    		text-decoration-thickness: 10%;
			text-underline-offset: 0.2em;
		}

		.wp-embed .wp-embed-heading a:hover {
			text-decoration: underline;
    		text-decoration-style: solid;
    		text-decoration-thickness: 10%;
			text-underline-offset: 0.2em;
			text-decoration-skip-ink: none;
		}

		.wp-embed .wp-embed-site-title {
			text-transform: uppercase;
			font-weight: 400;			
		}

		.wp-embed .wp-embed-site-title span {
			color: #292724
		}	

		.wp-embed a.wp-embed-more {
			text-decoration: underline;
    		text-decoration-style: dotted;
    		text-decoration-thickness: 10%;
			text-underline-offset: 0.2em;
			color: #f5333f;
		}

		.wp-embed a.wp-embed-more:hover {
			text-decoration: underline;
    		text-decoration-style: solid;
    		text-decoration-thickness: 10%;
			text-underline-offset: 0.2em;
		}

        .wp-embed .button {
            color: #7B736c;
        }

		.wp-embed .button:hover {
			color: #27aae1;
		}

    </style>

<?php
}
add_action('embed_head', "c4aa_add_custom_styles_to_embeds");

// remove whisper pages from indexing

add_filter( 'wp_robots', function ( $robots ) {
    if ( is_singular( 'whisper' ) ) {
        $robots['noindex']  = true;
        $robots['nofollow'] = true;
    }
    return $robots;
} );

// Whisper pages are unlisted: no search, no sitemap, noindex, and only people
// with the link are meant to find them. WordPress would still list them to
// anyone who asks for the post type by name, on the front end
// (?post_type=whisper, its feed, a search limited to it) and through the REST
// API (the whisper collection and /wp/v2/search). Visitors who can't edit
// posts get an empty list from all of those. A single whisper still answers
// by URL or ID, which is the point of an unlisted page.
function c4aa_can_list_whispers() {
	return current_user_can( 'edit_posts' );
}
add_action( 'pre_get_posts', function ( $query ) {
	if ( is_admin() || ! $query->is_main_query() || $query->is_singular() || c4aa_can_list_whispers() ) {
		return;
	}
	if ( in_array( 'whisper', (array) $query->get( 'post_type' ), true ) ) {
		$query->set( 'post__in', array( 0 ) );
	}
} );
add_filter( 'rest_whisper_query', function ( $args ) {
	if ( ! c4aa_can_list_whispers() ) {
		$args['post__in'] = array( 0 );
	}
	return $args;
} );
add_filter( 'rest_post_search_query', function ( $args ) {
	if ( c4aa_can_list_whispers() ) {
		return $args;
	}
	$types = array_diff( (array) $args['post_type'], array( 'whisper' ) );
	if ( $types ) {
		$args['post_type'] = $types;
	} else {
		$args['post__in'] = array( 0 );
	}
	return $args;
} );

/**
 * Render HubSpot forms into the page instead of an iframe, so they use the
 * theme's fonts rather than downloading HubSpot's copies of the same ones.
 *
 * The HubSpot plugin prints `<div class="hs-form-frame">` plus the portal's v4
 * embed script, which draws the form in a cross-origin iframe with its own
 * fonts. HubSpot's "developer code" embed is the same form with a different
 * class and loader: `developer/<portal>.js` fetches the form as HTML and puts it
 * in the div, and falls back to the iframe embed if that fetch fails. The block
 * saves a [hubspot] shortcode, so filtering the shortcode covers the block too.
 *
 * Each loader only looks for its own class, so the class and the script have to
 * change together or the form doesn't show at all. The script is switched here,
 * and only once the class rename has worked; if a plugin update changes the
 * markup, forms quietly go back to the iframe. Re-check after leadin updates.
 *
 * Only the first form on a page goes in the page. With two in-page forms, one
 * of them often ended up with reCAPTCHA not loaded and its submit failed; one
 * in-page form plus iframe forms loaded cleanly every time. So any later form
 * keeps the iframe (and HubSpot's fonts, but only inside that iframe), which
 * means printing the iframe loader as well, under its own handle.
 *
 * Left alone in wp-admin: the block editor's preview injects the iframe embed
 * itself and expects `.hs-form-frame`.
 */
function c4aa_hubspot_form_html_embed( $output, $tag, $attr ) {
	if ( is_admin() || 'hubspot' !== $tag || ! is_array( $attr ) || ! is_string( $output )
		|| ( $attr['type'] ?? '' ) !== 'form' || ( $attr['version'] ?? '' ) !== 'v4' ) {
		return $output;
	}

	static $frame_src = '';
	if ( $frame_src ) {
		wp_enqueue_script( 'c4aa-hubspot-forms-frame', $frame_src, array(), null, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		return $output;
	}

	$script = wp_scripts()->query( 'leadin-forms-v4' );
	if ( ! $script ) {
		return $output;
	}
	$output = str_replace( 'class="hs-form-frame"', 'class="hs-form-html"', $output, $renamed );
	if ( ! $renamed ) {
		return $output;
	}

	$frame_src   = $script->src;
	$script->src = str_replace( '/forms/embed/', '/forms/embed/developer/', $script->src );

	// The form's HTML brings @font-face rules for Work Sans and Zilla Slab pointing
	// at HubSpot's CDN. They share the theme's family names and cover every
	// character, so the browser would download them and use them for the whole
	// page, not just the form. This deletes those families from any <style> added
	// to the head after it runs (the theme's own rules are printed before it), as
	// soon as the <style> lands and before the browser next renders, so nothing is
	// fetched. Matched on family rather than HubSpot's URL so a CDN move can't let
	// them through. The form's fonts are set from the theme in _04-content.scss.
	// Keep the string "src" out of this script: leadin adds defer by replacing
	// "src" in the whole printed tag, inline part included.
	wp_add_inline_script(
		'leadin-forms-v4',
		'new MutationObserver(function(ms){ms.forEach(function(m){m.addedNodes.forEach(function(n){var s=n.nodeName==="STYLE"&&n.sheet;if(!s)return;for(var i=s.cssRules.length-1;i>=0;i--){var r=s.cssRules[i];if(r instanceof CSSFontFaceRule&&/^["\']?(Work Sans|Zilla Slab)["\']?$/.test(r.style.getPropertyValue("font-family")))s.deleteRule(i);}});});}).observe(document.head,{childList:true});',
		'before'
	);

	return $output;
}
add_filter( 'do_shortcode_tag', 'c4aa_hubspot_form_html_embed', 10, 3 );

/**
 * Serve the theme's llms.txt at /llms.txt. It's a Markdown summary of the site
 * with links to its main pages, for AI tools that look for one (llmstxt.org).
 * Kept in the theme so it's versioned and deploys with everything else; edit
 * llms.txt in the theme root to change it. Without this the URL is a 404 page.
 */
function c4aa_serve_llms_txt() {
	$request = wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
	$file    = get_stylesheet_directory() . '/llms.txt';
	if ( wp_parse_url( home_url( '/llms.txt' ), PHP_URL_PATH ) !== $request || ! is_readable( $file ) ) {
		return;
	}
	header( 'Content-Type: text/plain; charset=utf-8' );
	readfile( $file );
	exit;
}
add_action( 'init', 'c4aa_serve_llms_txt' );

// No pingbacks or trackbacks anywhere. Core's "close comments on old posts"
// setting already refuses them on old posts, but not on recent ones or on
// pages, attachments and CPTs, and ping_status is still stored open on many
// posts. A filter instead of bulk-editing the rows leaves post_modified alone.
add_filter( 'pings_open', '__return_false' );
