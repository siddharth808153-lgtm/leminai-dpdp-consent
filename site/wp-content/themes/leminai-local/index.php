<?php
get_header();
?>
<main class="lmn-main">
	<div class="lmn-container lmn-content">
		<?php
		if ( have_posts() ) :
			while ( have_posts() ) :
				the_post();
				?>
				<article <?php post_class(); ?>>
					<?php if ( has_post_thumbnail() ) : ?>
						<div style="margin-bottom:24px;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;">
							<?php the_post_thumbnail( 'large', array( 'style' => 'width:100%;height:auto;display:block;' ) ); ?>
						</div>
					<?php endif; ?>
					<div class="lmn-page-header">
						<h1><?php the_title(); ?></h1>
						<?php if ( is_singular( 'post' ) ) : ?>
							<p style="margin:10px 0 0;font-size:14px;color:#64748b;">
								Published <?php echo esc_html( get_the_date() ); ?>
								<?php
								$cats = get_the_category();
								if ( ! empty( $cats ) ) {
									echo ' &bull; ' . esc_html( $cats[0]->name );
								}
								?>
							</p>
						<?php endif; ?>
					</div>
					<div><?php the_content(); ?></div>
				</article>
				<?php
			endwhile;
		endif;
		?>
	</div>
</main>
<?php
get_footer();
