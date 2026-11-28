<?php

if ( ! defined( 'ABSPATH' ) ) exit;

use PGMB\Admin\AdminPage;

if( $this instanceof AdminPage) : ?>
<div class="wrap mbp-settings">
    <h2><?php esc_html_e('Post to Google My Business settings', 'post-to-google-my-business'); ?></h2>
	<?php settings_errors(); ?>
	<p><?php esc_html_e('Thanks for choosing Post to Google My Business! The easiest and most versatile Google My Business plugin for WordPress.', 'post-to-google-my-business'); ?></p>
	<p><?php
        printf(
            /* translators: %1$s opens the tutorial video link, %2$s closes it. */
            esc_html__('Need help getting started? Check out the %1$stutorial video%2$s', 'post-to-google-my-business'),
            '<a target="_blank" href="https://tycoonmedia.net/gmb-tutorial-video/">',
            '</a>'
        );
    ?></p>
	<?php $this->settings_api->show_navigation(); ?>
	<?php $this->settings_api->show_forms(); ?>
</div>



<div id="multi-account-upgrade-notification" style="display:none;">
    <div class="mbp-thickbox-inner">
        <img src="<?php echo esc_url($this->plugin_url . 'img/plugin-icon.png'); ?>" style="float:right; width:128px; padding-left:10px;" alt="Plugin icon" />
        <p>
            <?php
            printf(
                /* translators: %1$s and %2$s open and close bold text; %3$s and %4$s open and close italic text. */
                esc_html__('Upgrade to the %1$sAgency%2$s plan of %3$sPost to Google My Business%4$s to handle multiple Google accounts within a single installation of the plugin. With Post to Google My Business for Agencies, you can:', 'post-to-google-my-business'),
                '<strong>',
                '</strong>',
                '<i>',
                '</i>'
            );
            ?>
        </p>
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
</div>
<?php endif; ?>
