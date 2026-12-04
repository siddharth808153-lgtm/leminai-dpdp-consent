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
					<div class="lmn-page-header">
						<h1><?php the_title(); ?></h1>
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
