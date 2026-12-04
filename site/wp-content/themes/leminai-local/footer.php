<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<footer class="lmn-footer">
	<div class="lmn-container">
		<div class="lmn-footer-top">
			<div>
				<strong>LeminAi</strong> &mdash; Meta Tech Ventures Limited
			</div>
			<div class="lmn-footer-links">
				<a href="<?php echo esc_url( home_url( '/cookie-policy/' ) ); ?>">Cookie Policy</a>
				<a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>">Privacy Notice</a>
				<a href="<?php echo esc_url( home_url( '/data-request/' ) ); ?>">Your Data Rights</a>
				<a href="<?php echo esc_url( home_url( '/grievance/' ) ); ?>">Grievance Officer</a>
				<a href="<?php echo esc_url( home_url( '/term-conditions/' ) ); ?>">Terms &amp; Conditions</a>
				<a href="#cookie-settings" class="leminai-open-cookie-settings">Cookie Settings</a>
			</div>
		</div>
		<?php echo do_shortcode( '[leminai_grievance_block compact="1"]' ); ?>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
