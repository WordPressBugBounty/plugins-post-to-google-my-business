<?php

namespace PGMB\Admin;

use PGMB\Components\BusinessSelector;
use PGMB\Components\PostEditor;
use PGMB\EventManagement\SubscriberInterface;
use PGMB\FormFields;
use PGMB\Notifications\BasicNotification;
use PGMB\Notifications\NotificationManager;
use PGMB\PostTypes\SubPost;
use PGMB\Premium\Components\MultiAccountBusinessSelector;
use PGMB\Premium\PostTypes\PostCampaign;
use PGMB\Premium\PostTypes\PostTypeAutoPostTemplate;
use PGMB\Vendor\Rarst\WordPress\DateTime\WpDateTimeZone;
use PGMB\Vendor\WeDevsSettingsAPI;
use PGMB\WordPressInitializable;
class AdminPage extends AbstractPage implements ConfigurablePageInterface, EnqueuesScriptsInterface, AjaxCallbackInterface {
    const POST_EDITOR_CALLBACK_PREFIX = 'mbp_settings_posteditor';

    const BUSINESSSELECTOR_CALLBACK_PREFIX = 'mbp_settings_selector';

    const FIELD_PREFIX = 'mbp_quick_post_settings[autopost_template]';

    public $settings_api;

    private $plugin_version;

    public $notification_manager;

    private $business_selector;

    private $autopost_editor;

    private $plugin_path;

    public function __construct(
        WeDevsSettingsAPI $settings_api,
        $plugin_version,
        $business_selector,
        $autopost_editor,
        $template_path,
        $plugin_url,
        $plugin_path
    ) {
        if ( !$business_selector instanceof BusinessSelector ) {
            throw new \InvalidArgumentException('Admin page expects valid BusinessSelector component');
        }
        if ( !$autopost_editor instanceof PostEditor ) {
            throw new \InvalidArgumentException('Admin page expects valid PostEditor component');
        }
        $this->settings_api = $settings_api;
        $this->plugin_version = $plugin_version;
        $this->template_path = $template_path;
        $this->business_selector = $business_selector;
        $this->autopost_editor = $autopost_editor;
        $this->plugin_path = $plugin_path;
        parent::__construct( $template_path, $plugin_url );
    }

    public function enqueue_scripts() {
        wp_enqueue_style( 'jquery-ui', $this->plugin_url . 'css/jquery-ui.min.css' );
        add_thickbox();
        $localize_vars = [
            'POST_EDITOR_CALLBACK_PREFIX'      => self::POST_EDITOR_CALLBACK_PREFIX,
            'BUSINESSSELECTOR_CALLBACK_PREFIX' => self::BUSINESSSELECTOR_CALLBACK_PREFIX,
            'FIELD_PREFIX'                     => self::FIELD_PREFIX,
            'locale'                           => get_locale(),
            'nonce'                            => wp_create_nonce( 'pgmb-nonce' ),
            'post_editor_nonce'                => wp_create_nonce( 'mbp_post_nonce' ),
            'disable_event_dateselector'       => $this->settings_api->get_option( 'disable_event_dateselector', 'mbp_misc' ) === 'on',
            'setting_selected_location'        => $this->settings_api->get_option( 'google_location', 'mbp_google_settings', (object) [] ),
            'localize_post_editor'             => $this->autopost_editor->localize_vars(),
            'default_autopost_fields'          => FormFields::default_autopost_fields(),
        ];
        $script_assets = (require $this->plugin_path . 'js/settings.asset.php');
        wp_enqueue_script(
            'mbp-settings-page',
            $this->plugin_url . 'js/settings.js',
            array_merge( $script_assets['dependencies'], ['jquery-ui-core', 'jquery-ui-datepicker', 'jquery-ui-slider'] ),
            $script_assets['version'],
            true
        );
        wp_enqueue_style( 'pgmb-settings-page', $this->plugin_url . 'js/settings.css' );
        wp_set_script_translations( 'mbp-settings-page', 'post-to-google-my-business', $this->plugin_path . 'languages' );
        wp_localize_script( 'mbp-settings-page', 'mbp_localize_script', $localize_vars );
    }

    function get_settings_sections() {
        return array(
            array(
                'id'    => 'mbp_google_settings',
                'title' => __( 'Google settings', 'post-to-google-my-business' ),
            ),
            array(
                'id'    => 'mbp_quick_post_settings',
                'title' => __( 'Auto-post settings', 'post-to-google-my-business' ),
            ),
            array(
                'id'    => 'mbp_post_type_settings',
                'title' => __( 'Post type settings', 'post-to-google-my-business' ),
            ),
            [
                'id'    => 'pgmb_evergreen_settings',
                'title' => __( 'Evergreen content', 'post-to-google-my-business' ),
            ],
            array(
                'id'    => 'mbp_misc',
                'title' => __( 'Misc', 'post-to-google-my-business' ),
            )
        );
    }

    function get_settings_fields() {
        return array(
            'mbp_google_settings'     => array(array(
                'name'              => 'google_location',
                'label'             => __( 'Default location', 'post-to-google-my-business' ),
                'desc'              => __( 'Select the post-types where the GMB metabox & auto-post controls should be displayed', 'post-to-google-my-business' ),
                'callback'          => [$this, 'settings_field_google_business'],
                'sanitize_callback' => [$this, 'validate_default_location'],
            )),
            'mbp_quick_post_settings' => array(array(
                'name'  => 'invert',
                'label' => __( 'Post to GMB by default', 'post-to-google-my-business' ),
                'desc'  => __( 'The Auto-post checkbox will be checked by default, and your WordPress posts will be automatically published to GMB, unless you uncheck it.', 'post-to-google-my-business' ),
                'type'  => 'checkbox',
            ), array(
                'name'              => 'autopost_template',
                'label'             => __( 'Default template', 'post-to-google-my-business' ),
                'callback'          => [$this, 'settings_field_autopost_template'],
                'sanitize_callback' => [$this, 'validate_autopost_template'],
                'default'           => \PGMB\FormFields::default_autopost_fields(),
            ), [
                'name'    => 'enabled_request_types',
                'label'   => __( 'Enabled request types (advanced)', 'post-to-google-my-business' ),
                'desc'    => __( 'Select which request types the plugin should listen for to create auto-posts. Do not change unless you know what you are doing. Incorrect settings could result in duplicate posts or spamming your listing with posts.', 'post-to-google-my-business' ),
                'type'    => 'multicheck',
                'options' => [
                    'editor'   => __( 'Posts/pages/CPTs created in the WordPress Dashboard through the Block- or Classic editor', 'post-to-google-my-business' ),
                    'internal' => __( 'Internal (e.g. items created internally by 3rd party plugins like import plugins)', 'post-to-google-my-business' ),
                    'rest'     => __( 'REST API (Items created through the WP REST API)', 'post-to-google-my-business' ),
                    'xmlrpc'   => __( 'XML-RPC (Items created through XML-RPC)', 'post-to-google-my-business' ),
                ],
                'default' => array(
                    'editor' => 'editor',
                ),
            ]),
            'mbp_post_type_settings'  => [[
                'name'    => 'post_types',
                'label'   => __( 'Enabled for post types', 'post-to-google-my-business' ),
                'desc'    => __( 'Select the post-types where the GMB metabox should be displayed', 'post-to-google-my-business' ),
                'type'    => 'multicheck',
                'default' => array(
                    'post' => 'post',
                ),
                'options' => $this->settings_field_post_types(),
            ]],
            'mbp_misc'                => [
                [
                    'name'    => 'delete_gmb_posts',
                    'label'   => __( 'Delete GMB posts', 'post-to-google-my-business' ),
                    'desc'    => __( 'Delete post(s) from GMB when the parent post/page/content in WordPress is deleted', 'post-to-google-my-business' ),
                    'type'    => 'checkbox',
                    'default' => 'on',
                ],
                [
                    'name'    => 'uninstall_cleanup',
                    'label'   => __( 'Uninstall cleanup', 'post-to-google-my-business' ),
                    'desc'    => __( 'Choose which data the plugin should (try to) delete when uninstalling the plugin', 'post-to-google-my-business' ),
                    'type'    => 'multicheck',
                    'options' => [
                        'delete_settings'  => __( 'Delete plugin settings', 'post-to-google-my-business' ),
                        'delete_posttypes' => __( 'Delete GMB post data, post campaigns & auto-post templates', 'post-to-google-my-business' ),
                    ],
                ],
                [
                    'name'    => 'disable_event_dateselector',
                    'label'   => __( 'Disable date & time selector for events/offers', 'post-to-google-my-business' ),
                    'desc'    => __( 'Disable the event/offer date & time selector to allow for relative dates in those fields', 'post-to-google-my-business' ),
                    'type'    => 'checkbox',
                    'default' => 'off',
                ],
                [
                    'name'    => 'bypass_wp_cron',
                    'label'   => __( 'Bypass WP-Cron', 'post-to-google-my-business' ),
                    'desc'    => __( 'Enable this only if your posts are not being published. Will publish posts in foreground, at expense of performance.', 'post-to-google-my-business' ),
                    'type'    => 'checkbox',
                    'default' => 'off',
                ],
                [
                    'name'    => 'enable_alert_post_type',
                    'label'   => __( 'Enable Alert/COVID-19 post type', 'post-to-google-my-business' ),
                    'desc'    => __( 'Enable ALERT post type. This is a currently unused GBP post type that will take priority over all other posts until it is deleted, introduced during the COVID-19 pandemic for emergency announcements.', 'post-to-google-my-business' ),
                    'type'    => 'checkbox',
                    'default' => 'off',
                ]
            ],
        );
    }

    public function is_configured() {
        $accounts = get_option( 'pgmb_accounts' );
        return sprintf( '<br /><span class="dashicons dashicons-%s"></span> %s', ( $accounts ? 'yes' : 'no' ), ( $accounts ? __( 'Connected', 'post-to-google-my-business' ) : __( 'Not connected', 'post-to-google-my-business' ) ) );
    }

    public function google_form_top() {
        echo wp_kses_post( $this->is_configured() );
        $this->auth_urls();
        echo '<br /><br />';
    }

    public function settings_field_autopost_template( $args ) {
        $values = $this->settings_api->get_option( $args['id'], $args['section'], $args['std'] );
        $name = sprintf( '%1$s[%2$s]', $args['section'], $args['id'] );
        //$user = $this->get_current_setting('google_user', 'mbp_google_settings');
        //Fix for default checkboxes enabled by default not saving when turned off
        $values = array_merge( FormFields::empty_post_fields(), $values );
        //todo: see if this can be replaced easily by storing on/off string instead of bool
        $this->autopost_editor->set_field_name( $name );
        $this->autopost_editor->set_values( $values );
        echo $this->autopost_editor->generate();
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- PostEditor templates escape values in their output contexts.
    }

    public function settings_field_post_types() {
        $query_args = array(
            'public' => true,
        );
        //Maybe add some additional filtering later
        $post_types = array();
        foreach ( get_post_types( $query_args, 'objects' ) as $type ) {
            $post_types[$type->name] = $type->label;
        }
        return $post_types;
    }

    public function settings_field_google_business( $args ) {
        $value = $this->settings_api->get_option( $args['id'], $args['section'], $args['std'] );
        $name = sprintf( '%1$s[%2$s]', $args['section'], $args['id'] );
        //$user = $this->get_current_setting('google_user', 'mbp_google_settings');
        ?>
		<div class="mbp-google-settings-business-selector">
			<?php 
        $this->business_selector->set_field_name( $name );
        $this->business_selector->set_selected_locations( $value );
        echo $this->business_selector->location_blocked_info();
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- BusinessSelector escapes dynamic values while building form markup.
        echo $this->business_selector->generate();
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- BusinessSelector escapes dynamic values while building form markup.
        echo $this->business_selector->business_selector_controls();
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- BusinessSelector escapes dynamic values while building form markup.
        ?>
		</div>
		<br /><br />
		<?php 
        echo wp_kses_post( $this->message_of_the_day() );
    }

    public function message_of_the_day() {
        if ( !mbp_fs()->can_use_premium_code() ) {
            $upgrade_url_format = '%s <a target="_blank" href="%s">%s</a> %s';
            $upgrade_url = mbp_fs()->get_upgrade_url();
            $messages = [
                sprintf(
                    $upgrade_url_format,
                    esc_html__( 'Manage multiple businesses or locations?', 'post-to-google-my-business' ),
                    $upgrade_url,
                    esc_html__( 'Upgrade to Premium (Pro)', 'post-to-google-my-business' ),
                    esc_html__( 'to pick a location per post, or post to multiple locations at once.', 'post-to-google-my-business' )
                ),
                sprintf(
                    $upgrade_url_format,
                    esc_html__( 'Not the right time?', 'post-to-google-my-business' ),
                    $upgrade_url,
                    esc_html__( 'Upgrade to Premium', 'post-to-google-my-business' ),
                    esc_html__( 'and schedule your GBP posts to be automagically published at a later time.', 'post-to-google-my-business' )
                ),
                sprintf(
                    $upgrade_url_format,
                    esc_html__( 'Manage GBP locations for clients?', 'post-to-google-my-business' ),
                    $upgrade_url,
                    esc_html__( 'Upgrade to Premium (Agency)', 'post-to-google-my-business' ),
                    esc_html__( 'to connect multiple Google accounts, and centrally manage GBP post campaigns.', 'post-to-google-my-business' )
                ),
                sprintf(
                    $upgrade_url_format,
                    wp_kses( __( 'Publish <em>real</em> GBP products.', 'post-to-google-my-business' ), [
                        'em' => [],
                    ] ),
                    $upgrade_url,
                    esc_html__( 'Upgrade to Premium', 'post-to-google-my-business' ),
                    esc_html__( 'to enable publishing GBP products', 'post-to-google-my-business' )
                ),
                sprintf(
                    $upgrade_url_format,
                    esc_html__( 'Automatically re-publish your GBP posts a specific or unlimited amount of times.', 'post-to-google-my-business' ),
                    $upgrade_url,
                    esc_html__( 'Upgrade to Premium (Pro)', 'post-to-google-my-business' ),
                    esc_html__( 'to set custom intervals and specify the amount of reposts.', 'post-to-google-my-business' )
                ),
                sprintf(
                    $upgrade_url_format,
                    esc_html__( 'Use ACF or custom meta fields in your post templates.', 'post-to-google-my-business' ),
                    $upgrade_url,
                    esc_html__( 'Upgrade to Premium', 'post-to-google-my-business' ),
                    esc_html__( 'for custom meta field and ACF support.', 'post-to-google-my-business' )
                ),
                sprintf(
                    $upgrade_url_format,
                    esc_html__( 'I hope you enjoy using my Post to Google My Business plugin! Help spread the word with a', 'post-to-google-my-business' ),
                    'https://wordpress.org/support/plugin/post-to-google-my-business/reviews/#new-post',
                    esc_html__( '5-star rating on WordPress.org', 'post-to-google-my-business' ),
                    esc_html__( '. Many thanks! - Koen Reus, plugin developer', 'post-to-google-my-business' )
                )
            ];
            //mt_srand(date('dmY'));
            $motd = wp_rand( 0, count( $messages ) - 1 );
            return '<span class="description">' . $messages[$motd] . '</span><br />';
        }
        return false;
    }

    public function auth_urls() {
        if ( !current_user_can( 'pgmb_manage_google_accounts' ) ) {
            return;
        }
        //$configured = $this->api_connected;
        $accounts = get_option( 'pgmb_accounts' );
        echo "<br /><br />";
        if ( empty( $accounts ) ) {
            echo sprintf( '<a href="%s" class="button button-primary button-hero">%s</a>', esc_url( admin_url( 'admin-post.php?action=mbp_generate_url' ) ), esc_html__( 'Connect to Google Business Profile', 'post-to-google-my-business' ) );
            return;
        }
        echo sprintf( '<a title="%s" href="#TB_inline?width=500&height=300&inlineId=multi-account-upgrade-notification" class="thickbox button button-primary">%s</a>', esc_html__( 'Multi-account support is a Post to Google My Business Agency Feature', 'post-to-google-my-business' ), esc_html__( '+ Add another Google account', 'post-to-google-my-business' ) );
        if ( !mbp_fs()->is_plan_or_trial( 'business' ) ) {
            echo sprintf( '<br /><br /><a href="%s" class="button button-secondary pgmb-disconnect-website">%s</a>', esc_url( admin_url( 'admin-post.php?action=mbp_disconnect' ) ), esc_html__( 'Disconnect Google account from this website', 'post-to-google-my-business' ) );
        } else {
            echo sprintf( '<br /><br /><a href="%s" class="button button-secondary pgmb-disconnect-website">%s</a>', esc_url( admin_url( 'admin-post.php?action=mbp_disconnect' ) ), esc_html__( 'Disconnect all Google accounts from this website', 'post-to-google-my-business' ) );
        }
    }

    public function get_business_selector() {
        return $this->business_selector;
    }

    public function get_autopost_editor() {
        return $this->autopost_editor;
    }

    public function validate_default_location( $value ) {
        //$value['load_success'] = "no" means the business selector failed to load fully.
        $original = $this->settings_api->get_option( 'google_location', 'mbp_google_settings', (object) [] );
        if ( !empty( $value['load_success'] ) && $value['load_success'] === 'no' ) {
            add_settings_error( 'mbp_google_settings[google_location]', 'locations_load_fail', __( 'Google locations could not be loaded at the time of saving. Location settings were not updated. Please reload locations and save again.', 'post-to-google-my-business' ) );
            $value = $original;
        }
        return $value;
    }

    public function validate_autopost_template( $value ) {
        //print_r($value);
        //error_log($value);
        return $value;
    }

    public function get_menu_slug() {
        return 'pgmb_settings';
    }

    public function get_page_title() {
        return __( 'Post to Google My Business settings', 'post-to-google-my-business' );
    }

    public function get_menu_title() {
        return __( 'Settings', 'post-to-google-my-business' );
    }

    public function render_content() {
        include $this->template_path . 'settings.php';
    }

    public function get_position() {
        return 3;
    }

    public function evergreen_promotional() {
        ?>
        <h4><?php 
        esc_html_e( 'Evergreen content is a Post to Google My Business Pro feature', 'post-to-google-my-business' );
        ?></h4>
        <img src="<?php 
        echo esc_url( $this->plugin_url . '/img/promotional/evergreen_demo.gif' );
        ?>" style="float:right;" alt="<?php 
        esc_attr_e( 'Evergreen content screenshot', 'post-to-google-my-business' );
        ?>" />
        <p><?php 
        esc_html_e( 'Define a posting schedule, select your existing content in bulk, and the plugin will automatically keep your GMB listing(s) fresh with new posts.', 'post-to-google-my-business' );
        ?></p>
        <p><strong><?php 
        esc_html_e( 'Post to Google my Business Pro lets you:', 'post-to-google-my-business' );
        ?></strong></p>
        <ul>
            <li><?php 
        esc_html_e( 'Create multiple auto-post templates', 'post-to-google-my-business' );
        ?></li>
            <li><?php 
        esc_html_e( 'Publish posts to multiple GMB locations at once', 'post-to-google-my-business' );
        ?></li>
            <li><?php 
        esc_html_e( 'Automatically re-cycle your posts', 'post-to-google-my-business' );
        ?></li>
            <li><?php 
        esc_html_e( 'Publish posts to multiple locations across multiple Google accounts at once', 'post-to-google-my-business' );
        ?></li>
        </ul>
        <br />
        <a class="button button-primary" href="<?php 
        echo esc_url( mbp_fs()->get_upgrade_url() );
        ?>"><?php 
        esc_html_e( 'View pricing &amp; buy now &raquo;', 'post-to-google-my-business' );
        ?></a>

        <?php 
    }

    public function configure() {
        $this->autopost_editor->register_ajax_callbacks( self::POST_EDITOR_CALLBACK_PREFIX );
        $this->business_selector->register_ajax_callbacks( self::BUSINESSSELECTOR_CALLBACK_PREFIX );
        $this->business_selector->set_field_name( 'mbp_google_settings[google_location]' );
        $selected_locations = $this->settings_api->get_option( 'google_location', 'mbp_google_settings', (object) [] );
        $this->business_selector->set_selected_locations( $selected_locations );
        if ( mbp_fs()->is_plan_or_trial__premium_only( 'starter' ) && $this->business_selector instanceof MultiAccountBusinessSelector ) {
            $this->business_selector->enable_account_cookie_control( true );
        }
        if ( mbp_fs()->is_plan_or_trial__premium_only( 'business' ) && $this->business_selector instanceof MultiAccountBusinessSelector ) {
            $this->business_selector->enable_account_delete_control( true );
        }
        $this->settings_api->set_sections( $this->get_settings_sections() );
        $this->settings_api->set_fields( $this->get_settings_fields() );
        $this->settings_api->admin_init();
        add_filter( 'wsa_form_top_mbp_google_settings', [$this, 'google_form_top'] );
        if ( !mbp_fs()->is_plan_or_trial( 'pro' ) ) {
            add_filter( 'wsa_form_bottom_pgmb_evergreen_settings', [$this, 'evergreen_promotional'] );
        }
    }

    public function ajax_callbacks() {
        return [];
    }

}
