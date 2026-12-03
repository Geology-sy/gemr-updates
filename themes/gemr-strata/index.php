<?php
/**
 * Fallback template: generic list.
 *
 * @package GemrStrata
 */

defined( 'ABSPATH' ) || exit;

get_header();
gemr_strata_page_head( array( 'title' => wp_get_document_title() ) );
?>
<div class="gemr-container gemr-archive">
	<?php if ( have_posts() ) : ?>
		<div class="gemr-rows">
			<?php
			while ( have_posts() ) {
				the_post();
				gemr_strata_row( get_post() );
			}
			?>
		</div>
		<?php gemr_strata_pagination(); ?>
	<?php else : ?>
		<p class="gemr-empty"><?php esc_html_e( 'لا يوجد محتوى منشور هنا بعد.', 'gemr-strata' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
