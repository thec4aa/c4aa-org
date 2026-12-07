<?php
/**
 * The template for displaying the footer
 *
 * Contains the closing of the #content div and all content after.
 *
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package WordPress
 * @subpackage Twenty_Nineteen
 * @since 1.0.0
 */

?>

	</div><!-- #content -->

	<footer id="colophon" class="site-footer">
		<?php get_template_part( 'template-parts/footer/footer', 'widgets' ); ?>

		<div class="site-info u-align-items-center a-colophon-grid">

			<div class="footer-contact">
				<div class="u-display-inline-block">
					<a href="https://creativecommons.org/licenses/by-nc-sa/4.0/" aria-label="<?php esc_attr_e( 'Creative Commons Attribution-NonCommercial-ShareAlike 4.0 license', 'c4aa-org' ); ?>"><?php echo file_get_contents( get_stylesheet_directory() . '/svg/cc.logo.circle.svg' ); ?></a>
				</div>
				<?php $blog_info = get_bloginfo( 'name' ); ?>
				<?php if ( ! empty( $blog_info ) ) : ?>
					<a class="site-name" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bloginfo( 'name' ); ?></a>
				<?php endif; ?>
				<br />
				<?php echo esc_html__( 'New York, USA', 'c4aa-org' ); ?>  &nbsp;• &nbsp;+1&nbsp;(646)&nbsp;832-2454
				<br>
				<?php echo esc_html__( 'EIN:', 'c4aa-org' ); ?> 45-3557000
			</div>
				
			<div class="c4aa-magic-hand u-text-align-center">

				<div class="u-display-block">
					<img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/svg/c4aa.magic.hand.red.optimized.svg' ); ?>" width="80" height="77" alt="" loading="lazy" decoding="async">
				</div>

			</div>

			<div class="footer-menu-column u-text-align-right">

				<?php if ( has_nav_menu( 'footer' ) ) : ?>
					<nav class="footer-navigation" aria-label="<?php esc_attr_e( 'Footer Menu', 'twentynineteen' ); ?>">
						<?php
						wp_nav_menu(
							array(
								'theme_location' => 'footer',
								'menu_class'     => 'footer-menu',
								'depth'          => 2, // one level of sub-items, shown as a dropdown (_02-elements.scss)
							)
						);
						?>
					</nav><!-- .footer-navigation -->
				<?php endif; ?>
			</div>

		</div><!-- .site-info -->
	</footer><!-- #colophon -->

</div><!-- #page -->

<?php wp_footer(); ?>

</body>
</html>
