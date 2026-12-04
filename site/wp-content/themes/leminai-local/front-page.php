<?php
get_header();
?>
<section class="lmn-hero">
	<div class="lmn-container lmn-hero-grid">
		<div>
			<h1>Brand Building Automation</h1>
			<p>Grow your business across WhatsApp, RCS, SMS, and Web Push with LeminAi (Meta Tech Ventures Limited) — built with DPDP Act, 2023 &amp; Google Consent Mode v2 compliance.</p>
			<div style="display:flex;gap:12px;flex-wrap:wrap;">
				<a class="leminai-cb-btn" href="<?php echo esc_url( home_url( '/meeting/' ) ); ?>">Book a Demo</a>
				<button type="button" class="leminai-cb-btn leminai-cb-btn-secondary leminai-open-cookie-settings">Cookie Settings</button>
			</div>
		</div>
		<div class="lmn-hero-card">
			<h3>Local DPDP Verification Quick Links</h3>
			<ul>
				<li><a href="<?php echo esc_url( home_url( '/cookie-policy/' ) ); ?>">/cookie-policy/</a> &mdash; Cookie inventory &amp; settings button</li>
				<li><a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>">/privacy-policy/</a> &mdash; Privacy Notice &amp; #retention schedule</li>
				<li><a href="<?php echo esc_url( home_url( '/data-request/' ) ); ?>">/data-request/</a> &mdash; Your Data Rights (LMN-DPR ticket)</li>
				<li><a href="<?php echo esc_url( home_url( '/grievance/' ) ); ?>">/grievance/</a> &mdash; Grievance Officer &amp; SLA timelines</li>
				<li><a href="<?php echo esc_url( home_url( '/partner/' ) ); ?>">/partner/</a> &mdash; Partner application form</li>
				<li><a href="<?php echo esc_url( home_url( '/term-conditions/#data-protection' ) ); ?>">/term-conditions/#data-protection</a> &mdash; Processor clause</li>
			</ul>
		</div>
	</div>
</section>

<main class="lmn-main">
	<div class="lmn-container lmn-two-col">
		<div>
			<?php echo do_shortcode( '[leminai_contact_form]' ); ?>
		</div>
		<div>
			<?php echo do_shortcode( '[leminai_newsletter_form]' ); ?>
			<?php echo do_shortcode( '[leminai_grievance_block]' ); ?>
		</div>
	</div>
</main>
<?php
get_footer();
