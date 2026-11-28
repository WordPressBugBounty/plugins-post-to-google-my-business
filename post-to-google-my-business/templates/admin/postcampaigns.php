<?php
    if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="wrap mbp-settings">
	<h2><?php esc_html_e('Post Campaigns are a Post to Google My Business "Agency" feature', 'post-to-google-my-business'); ?></h2>
    <img src="<?php echo esc_url($this->plugin_url . '/img/promotional/post-campaigns.png'); ?>" style="float:right;" alt="<?php esc_attr_e('Post campaigns screenshot', 'post-to-google-my-business'); ?>" />
	<p><?php esc_html_e("Manage & schedule your own, or your clients' Google My Business posts from a single location, without being tied to a specific WordPress post or page.", 'post-to-google-my-business'); ?></p>

	<p><strong><?php esc_html_e('Post to Google my Business for Agencies lets you:', 'post-to-google-my-business'); ?></strong></p>
	<ul>
		<li><?php
            printf(
                /* translators: %1$s opens bold text, %2$s closes it. */
                esc_html__('Connect %1$smultiple%2$s Google accounts to a single website', 'post-to-google-my-business'),
                '<strong>',
                '</strong>'
            );
        ?></li>
		<li><?php esc_html_e('Assign accounts & GMB locations to specific WordPress users (and hide others)', 'post-to-google-my-business'); ?></li>
		<li><?php esc_html_e('Let your users add &amp; manage their own Google accounts', 'post-to-google-my-business'); ?></li>
		<li><?php esc_html_e('Publish posts to multiple locations across multiple Google accounts at once', 'post-to-google-my-business'); ?></li>
	</ul>
	<br />
	<a class="button button-primary" href="<?php echo esc_url(mbp_fs()->get_upgrade_url()); ?>"><?php esc_html_e('View pricing &amp; buy now &raquo;', 'post-to-google-my-business'); ?></a>
</div>
