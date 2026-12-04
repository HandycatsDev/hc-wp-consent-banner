<?php
/**
 * Settings screen: Settings → Cookie Consent.
 *
 * @package HCCB
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The admin settings page with tabs and a live preview.
 */
class HCCB_Admin {

	/**
	 * Page slug.
	 */
	const PAGE = 'hccb';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_hccb_check_updates', array( __CLASS__, 'check_updates' ) );
		add_action( 'admin_post_hccb_import', array( __CLASS__, 'import' ) );
	}

	/**
	 * Menu item.
	 */
	public static function menu() {
		add_options_page(
			__( 'Cookie Consent', 'hc-wp-consent-banner' ),
			__( 'Cookie Consent', 'hc-wp-consent-banner' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'page' )
		);
	}

	/**
	 * Register the option.
	 */
	public static function register() {
		// Create the option if activation did not (for example on multisite
		// subsites), so the first save does not run the sanitiser twice.
		if ( false === get_option( HCCB_OPTION ) ) {
			add_option( HCCB_OPTION, HCCB_Settings::defaults() );
		}
		register_setting(
			'hccb',
			HCCB_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'HCCB_Settings', 'sanitize' ),
				'default'           => HCCB_Settings::defaults(),
			)
		);
	}

	/**
	 * Admin assets, only on our page.
	 *
	 * @param string $hook Current screen hook.
	 */
	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'hccb-banner', HCCB_URL . 'assets/css/banner.css', array(), HCCB_VERSION );
		wp_enqueue_style( 'hccb-admin', HCCB_URL . 'assets/css/admin.css', array(), HCCB_VERSION );
		wp_enqueue_script( 'hccb-admin', HCCB_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker' ), HCCB_VERSION, true );

		$defaults = HCCB_Settings::defaults();
		wp_localize_script(
			'hccb-admin',
			'hccbAdmin',
			array(
				'light'   => $defaults['colours'],
				'confirm' => __( 'Replace all colours with this preset?', 'hc-wp-consent-banner' ),
			)
		);
	}

	/**
	 * Field name helper.
	 *
	 * @param string $section Section.
	 * @param string $key     Key.
	 * @param string $sub     Optional sub key.
	 * @return string
	 */
	private static function name( $section, $key, $sub = '' ) {
		return HCCB_OPTION . '[' . $section . '][' . $key . ']' . ( '' !== $sub ? '[' . $sub . ']' : '' );
	}

	/**
	 * Checkbox row.
	 *
	 * @param string $section Section.
	 * @param string $key     Key.
	 * @param string $label   Label.
	 * @param string $help    Help text.
	 * @param array  $s       Settings.
	 */
	private static function checkbox( $section, $key, $label, $help, $s ) {
		?>
		<tr>
			<th scope="row"><?php echo esc_html( $label ); ?></th>
			<td>
				<input type="hidden" name="<?php echo esc_attr( self::name( $section, $key ) ); ?>" value="0">
				<label><input type="checkbox" name="<?php echo esc_attr( self::name( $section, $key ) ); ?>" value="1" <?php checked( ! empty( $s[ $section ][ $key ] ) ); ?> data-preview="<?php echo esc_attr( $section . '.' . $key ); ?>"> <?php echo esc_html( $help ); ?></label>
			</td>
		</tr>
		<?php
	}

	/**
	 * Text/number row.
	 *
	 * @param string $section Section.
	 * @param string $key     Key.
	 * @param string $label   Label.
	 * @param array  $s       Settings.
	 * @param string $type    Input type.
	 * @param string $help    Help text.
	 * @param array  $extra   Extra attributes.
	 */
	private static function input( $section, $key, $label, $s, $type = 'text', $help = '', $extra = array() ) {
		$attrs = '';
		foreach ( $extra as $k => $v ) {
			$attrs .= ' ' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"';
		}
		$id = 'hccb-' . $section . '-' . $key;
		?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<input type="<?php echo esc_attr( $type ); ?>" id="<?php echo esc_attr( $id ); ?>" class="<?php echo 'number' === $type ? 'small-text' : 'regular-text'; ?>" name="<?php echo esc_attr( self::name( $section, $key ) ); ?>" value="<?php echo esc_attr( $s[ $section ][ $key ] ); ?>" data-preview="<?php echo esc_attr( $section . '.' . $key ); ?>"<?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
				<?php if ( $help ) : ?>
					<p class="description"><?php echo esc_html( $help ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Textarea row.
	 *
	 * @param string $section Section.
	 * @param string $key     Key.
	 * @param string $label   Label.
	 * @param array  $s       Settings.
	 * @param string $help    Help text.
	 */
	private static function textarea( $section, $key, $label, $s, $help = '' ) {
		$id = 'hccb-' . $section . '-' . $key;
		?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<textarea id="<?php echo esc_attr( $id ); ?>" class="large-text" rows="4" name="<?php echo esc_attr( self::name( $section, $key ) ); ?>" data-preview="<?php echo esc_attr( $section . '.' . $key ); ?>"><?php echo esc_textarea( $s[ $section ][ $key ] ); ?></textarea>
				<?php if ( $help ) : ?>
					<p class="description"><?php echo esc_html( $help ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * The settings page.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		HCCB_Settings::flush();
		$s    = HCCB_Settings::get();
		$tabs = array(
			'general'      => __( 'General', 'hc-wp-consent-banner' ),
			'colours'      => __( 'Colours & Design', 'hc-wp-consent-banner' ),
			'content'      => __( 'Content', 'hc-wp-consent-banner' ),
			'categories'   => __( 'Categories & Cookies', 'hc-wp-consent-banner' ),
			'integrations' => __( 'Integrations', 'hc-wp-consent-banner' ),
			'updates'      => __( 'Updates & Tools', 'hc-wp-consent-banner' ),
		);
		?>
		<div class="wrap hccb-admin">
			<h1><?php esc_html_e( 'Cookie Consent', 'hc-wp-consent-banner' ); ?></h1>
			<?php self::notices(); ?>

			<nav class="nav-tab-wrapper hccb-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'hc-wp-consent-banner' ); ?>">
				<?php foreach ( $tabs as $slug => $label ) : ?>
					<a href="#<?php echo esc_attr( $slug ); ?>" class="nav-tab" data-tab="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="hccb-layout">
				<form method="post" action="options.php" class="hccb-form" novalidate>
					<?php settings_fields( 'hccb' ); ?>

					<section class="hccb-panel" data-panel="general">
						<table class="form-table" role="presentation">
							<?php self::checkbox( 'general', 'enabled', __( 'Banner', 'hc-wp-consent-banner' ), __( 'Show the cookie consent banner on the site', 'hc-wp-consent-banner' ), $s ); ?>
							<tr>
								<th scope="row"><label for="hccb-general-layout"><?php esc_html_e( 'Layout', 'hc-wp-consent-banner' ); ?></label></th>
								<td>
									<select id="hccb-general-layout" name="<?php echo esc_attr( self::name( 'general', 'layout' ) ); ?>" data-preview="general.layout">
										<?php foreach ( HCCB_Settings::layouts() as $value => $label ) : ?>
											<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $s['general']['layout'], $value ); ?>><?php echo esc_html( $label ); ?></option>
										<?php endforeach; ?>
									</select>
								</td>
							</tr>
							<?php
							self::checkbox( 'general', 'show_reject', __( 'Reject button', 'hc-wp-consent-banner' ), __( 'Show "Reject All" on the banner, which turns off everything except necessary cookies (recommended for UK and EU GDPR)', 'hc-wp-consent-banner' ), $s );
							self::checkbox( 'general', 'show_customise', __( 'Manage preferences', 'hc-wp-consent-banner' ), __( 'Show "Manage Preferences" on the banner', 'hc-wp-consent-banner' ), $s );
							?>
							<tr>
								<th scope="row"><label for="hccb-general-customise_style"><?php esc_html_e( 'Manage preferences style', 'hc-wp-consent-banner' ); ?></label></th>
								<td>
									<select id="hccb-general-customise_style" name="<?php echo esc_attr( self::name( 'general', 'customise_style' ) ); ?>" data-preview="general.customise_style">
										<option value="link" <?php selected( $s['general']['customise_style'], 'link' ); ?>><?php esc_html_e( 'Small text link', 'hc-wp-consent-banner' ); ?></option>
										<option value="button" <?php selected( $s['general']['customise_style'], 'button' ); ?>><?php esc_html_e( 'Full button', 'hc-wp-consent-banner' ); ?></option>
									</select>
								</td>
							</tr>
							<?php
							self::checkbox( 'general', 'show_close', __( 'Close button', 'hc-wp-consent-banner' ), __( 'Show a close (X) button. Closing counts as rejecting.', 'hc-wp-consent-banner' ), $s );
							self::input( 'general', 'policy_url', __( 'Cookie policy URL', 'hc-wp-consent-banner' ), $s, 'url', __( 'Adds a link after the banner message. Leave empty to hide it.', 'hc-wp-consent-banner' ) );
							self::input( 'general', 'consent_expiry', __( 'Remember consent for (days)', 'hc-wp-consent-banner' ), $s, 'number', __( 'The banner shows again after this many days. 180 is common.', 'hc-wp-consent-banner' ), array( 'min' => 1, 'max' => 3650 ) );
							self::checkbox( 'general', 'reload_on_consent', __( 'Reload page', 'hc-wp-consent-banner' ), __( 'Reload the page after the visitor makes a choice', 'hc-wp-consent-banner' ), $s );
							self::checkbox( 'general', 'revisit_enabled', __( 'Revisit consent button', 'hc-wp-consent-banner' ), __( 'Show a floating button so visitors can change their choice', 'hc-wp-consent-banner' ), $s );
							?>
							<tr>
								<th scope="row"><label for="hccb-general-revisit_position"><?php esc_html_e( 'Revisit button position', 'hc-wp-consent-banner' ); ?></label></th>
								<td>
									<select id="hccb-general-revisit_position" name="<?php echo esc_attr( self::name( 'general', 'revisit_position' ) ); ?>" data-preview="general.revisit_position">
										<option value="left" <?php selected( $s['general']['revisit_position'], 'left' ); ?>><?php esc_html_e( 'Bottom left', 'hc-wp-consent-banner' ); ?></option>
										<option value="right" <?php selected( $s['general']['revisit_position'], 'right' ); ?>><?php esc_html_e( 'Bottom right', 'hc-wp-consent-banner' ); ?></option>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Ask everyone again', 'hc-wp-consent-banner' ); ?></th>
								<td>
									<label><input type="checkbox" name="<?php echo esc_attr( self::name( 'general', 'reset_consent' ) ); ?>" value="1"> <?php esc_html_e( 'On save, clear every visitor\'s stored choice so the banner shows again', 'hc-wp-consent-banner' ); ?></label>
									<p class="description"><?php esc_html_e( 'Use this after adding new cookies or categories.', 'hc-wp-consent-banner' ); ?></p>
								</td>
							</tr>
						</table>
					</section>

					<section class="hccb-panel" data-panel="colours">
						<div class="hccb-presets">
							<strong><?php esc_html_e( 'Quick start', 'hc-wp-consent-banner' ); ?></strong>
							<button type="button" class="button" data-hccb-preset="light"><?php esc_html_e( 'Light', 'hc-wp-consent-banner' ); ?></button>
							<button type="button" class="button" data-hccb-preset="dark"><?php esc_html_e( 'Dark', 'hc-wp-consent-banner' ); ?></button>
							<span class="hccb-brand">
								<label for="hccb-brand-colour"><?php esc_html_e( 'Brand colour', 'hc-wp-consent-banner' ); ?></label>
								<input type="text" id="hccb-brand-colour" value="<?php echo esc_attr( $s['colours']['accept_bg'] ); ?>" class="hccb-brand-picker">
								<button type="button" class="button" data-hccb-preset="brand"><?php esc_html_e( 'Apply brand colour', 'hc-wp-consent-banner' ); ?></button>
							</span>
							<p class="description"><?php esc_html_e( 'The brand colour fills the Accept button, outlines, links and toggles in one go. Fine-tune any colour below. Changes show in the preview straight away; click Save Changes to publish them.', 'hc-wp-consent-banner' ); ?></p>
						</div>

						<?php foreach ( HCCB_Settings::colour_fields() as $group => $fields ) : ?>
							<h2 class="title"><?php echo esc_html( $group ); ?></h2>
							<div class="hccb-colour-grid">
								<?php foreach ( $fields as $key => $field ) : ?>
									<div class="hccb-colour">
										<label for="hccb-colour-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[0] ); ?></label>
										<input type="text" id="hccb-colour-<?php echo esc_attr( $key ); ?>" class="hccb-colour-picker" name="<?php echo esc_attr( self::name( 'colours', $key ) ); ?>" value="<?php echo esc_attr( $s['colours'][ $key ] ); ?>" data-default-color="<?php echo esc_attr( $field[1] ); ?>" data-var="--hccb-<?php echo esc_attr( str_replace( '_', '-', $key ) ); ?>">
									</div>
								<?php endforeach; ?>
							</div>
						<?php endforeach; ?>

						<h2 class="title"><?php esc_html_e( 'Shape and type', 'hc-wp-consent-banner' ); ?></h2>
						<table class="form-table" role="presentation">
							<?php
							self::input( 'design', 'banner_radius', __( 'Banner corner radius (px)', 'hc-wp-consent-banner' ), $s, 'number', '', array( 'min' => 0, 'max' => 40, 'data-var' => '--hccb-banner-radius', 'data-unit' => 'px' ) );
							self::input( 'design', 'button_radius', __( 'Button corner radius (px)', 'hc-wp-consent-banner' ), $s, 'number', '', array( 'min' => 0, 'max' => 40, 'data-var' => '--hccb-button-radius', 'data-unit' => 'px' ) );
							self::input( 'design', 'font_size', __( 'Font size (px)', 'hc-wp-consent-banner' ), $s, 'number', '', array( 'min' => 10, 'max' => 24, 'data-var' => '--hccb-font-size', 'data-unit' => 'px' ) );
							self::input( 'design', 'font_family', __( 'Font family', 'hc-wp-consent-banner' ), $s, 'text', __( 'Leave empty to use the theme\'s font. Example: "Poppins", sans-serif', 'hc-wp-consent-banner' ), array( 'data-var' => '--hccb-font-family' ) );
							self::input( 'design', 'overlay_opacity', __( 'Overlay opacity (%)', 'hc-wp-consent-banner' ), $s, 'number', __( 'How dark the page gets behind the preference centre and popup.', 'hc-wp-consent-banner' ), array( 'min' => 0, 'max' => 100 ) );
							self::checkbox( 'design', 'popup_overlay', __( 'Popup overlay', 'hc-wp-consent-banner' ), __( 'Darken the page behind the popup layout', 'hc-wp-consent-banner' ), $s );
							?>
						</table>
					</section>

					<section class="hccb-panel" data-panel="content">
						<table class="form-table" role="presentation">
							<?php
							self::input( 'content', 'title', __( 'Banner title', 'hc-wp-consent-banner' ), $s );
							self::textarea( 'content', 'message', __( 'Banner message', 'hc-wp-consent-banner' ), $s, __( 'Basic HTML allowed: links, bold, italics.', 'hc-wp-consent-banner' ) );
							self::input( 'content', 'read_more', __( 'Policy link text', 'hc-wp-consent-banner' ), $s );
							self::input( 'content', 'accept', __( 'Accept button', 'hc-wp-consent-banner' ), $s );
							self::input( 'content', 'reject', __( 'Reject button', 'hc-wp-consent-banner' ), $s, 'text', __( 'Used on the banner and in the preference centre. Turns off everything except necessary cookies.', 'hc-wp-consent-banner' ) );
							self::input( 'content', 'customise', __( 'Manage preferences link', 'hc-wp-consent-banner' ), $s );
							self::input( 'content', 'save', __( 'Save preferences button', 'hc-wp-consent-banner' ), $s );
							self::input( 'content', 'pref_title', __( 'Preference centre title', 'hc-wp-consent-banner' ), $s );
							self::textarea( 'content', 'pref_intro', __( 'Preference centre introduction', 'hc-wp-consent-banner' ), $s );
							self::input( 'content', 'always_active', __( '"Always active" label', 'hc-wp-consent-banner' ), $s );
							self::input( 'content', 'show_cookies', __( '"Show cookies" label', 'hc-wp-consent-banner' ), $s );
							self::input( 'content', 'no_cookies', __( 'Empty cookie list text', 'hc-wp-consent-banner' ), $s );
							self::input( 'content', 'revisit', __( 'Revisit button label', 'hc-wp-consent-banner' ), $s, 'text', __( 'Read by screen readers and shown on hover.', 'hc-wp-consent-banner' ) );
							self::input( 'content', 'close', __( 'Close button label', 'hc-wp-consent-banner' ), $s );
							self::input( 'content', 'placeholder', __( 'Blocked embed message', 'hc-wp-consent-banner' ), $s, 'text', __( '%s is replaced with the category name.', 'hc-wp-consent-banner' ) );
							self::input( 'content', 'placeholder_button', __( 'Blocked embed button', 'hc-wp-consent-banner' ), $s );
							?>
						</table>
					</section>

					<section class="hccb-panel" data-panel="categories">
						<p><?php esc_html_e( 'Cookies: one per line, as "name | duration | description". End a name with * to match a prefix (for example _ga_*). Blocking patterns: one per line, part of a script or embed URL (for example connect.facebook.net). Matching scripts and embeds wait until the visitor accepts that category.', 'hc-wp-consent-banner' ); ?></p>
						<?php foreach ( $s['categories'] as $slug => $cat ) : ?>
							<div class="hccb-category-box">
								<h2 class="title"><?php echo esc_html( $cat['name'] ); ?> <code><?php echo esc_html( $slug ); ?></code></h2>
								<table class="form-table" role="presentation">
									<tr>
										<th scope="row"><?php esc_html_e( 'Show category', 'hc-wp-consent-banner' ); ?></th>
										<td>
											<?php if ( 'necessary' === $slug ) : ?>
												<input type="hidden" name="<?php echo esc_attr( self::name( 'categories', $slug, 'enabled' ) ); ?>" value="1">
												<?php esc_html_e( 'Always shown and always on.', 'hc-wp-consent-banner' ); ?>
											<?php else : ?>
												<input type="hidden" name="<?php echo esc_attr( self::name( 'categories', $slug, 'enabled' ) ); ?>" value="0">
												<label><input type="checkbox" name="<?php echo esc_attr( self::name( 'categories', $slug, 'enabled' ) ); ?>" value="1" <?php checked( ! empty( $cat['enabled'] ) ); ?>> <?php esc_html_e( 'Show in the preference centre and block its scripts', 'hc-wp-consent-banner' ); ?></label>
											<?php endif; ?>
										</td>
									</tr>
									<tr>
										<th scope="row"><label for="hccb-cat-<?php echo esc_attr( $slug ); ?>-name"><?php esc_html_e( 'Name', 'hc-wp-consent-banner' ); ?></label></th>
										<td><input type="text" class="regular-text" id="hccb-cat-<?php echo esc_attr( $slug ); ?>-name" name="<?php echo esc_attr( self::name( 'categories', $slug, 'name' ) ); ?>" value="<?php echo esc_attr( $cat['name'] ); ?>"></td>
									</tr>
									<tr>
										<th scope="row"><label for="hccb-cat-<?php echo esc_attr( $slug ); ?>-desc"><?php esc_html_e( 'Description', 'hc-wp-consent-banner' ); ?></label></th>
										<td><textarea class="large-text" rows="3" id="hccb-cat-<?php echo esc_attr( $slug ); ?>-desc" name="<?php echo esc_attr( self::name( 'categories', $slug, 'description' ) ); ?>"><?php echo esc_textarea( $cat['description'] ); ?></textarea></td>
									</tr>
									<tr>
										<th scope="row"><label for="hccb-cat-<?php echo esc_attr( $slug ); ?>-cookies"><?php esc_html_e( 'Cookies', 'hc-wp-consent-banner' ); ?></label></th>
										<td><textarea class="large-text code" rows="4" id="hccb-cat-<?php echo esc_attr( $slug ); ?>-cookies" name="<?php echo esc_attr( self::name( 'categories', $slug, 'cookies' ) ); ?>" placeholder="_ga | 1 year | Google Analytics visitor ID"><?php echo esc_textarea( $cat['cookies'] ); ?></textarea></td>
									</tr>
									<?php if ( 'necessary' !== $slug ) : ?>
										<tr>
											<th scope="row"><label for="hccb-cat-<?php echo esc_attr( $slug ); ?>-patterns"><?php esc_html_e( 'Blocking patterns', 'hc-wp-consent-banner' ); ?></label></th>
											<td><textarea class="large-text code" rows="4" id="hccb-cat-<?php echo esc_attr( $slug ); ?>-patterns" name="<?php echo esc_attr( self::name( 'categories', $slug, 'patterns' ) ); ?>"><?php echo esc_textarea( $cat['patterns'] ); ?></textarea></td>
										</tr>
									<?php endif; ?>
								</table>
							</div>
						<?php endforeach; ?>
					</section>

					<section class="hccb-panel" data-panel="integrations">
						<table class="form-table" role="presentation">
							<?php
							self::checkbox( 'integrations', 'block_scripts', __( 'Block scripts', 'hc-wp-consent-banner' ), __( 'Hold back scripts that match a category\'s blocking patterns until consent', 'hc-wp-consent-banner' ), $s );
							self::checkbox( 'integrations', 'block_iframes', __( 'Block embeds', 'hc-wp-consent-banner' ), __( 'Hold back matching iframes (YouTube, Vimeo, Google Maps) and show a placeholder', 'hc-wp-consent-banner' ), $s );
							self::checkbox( 'integrations', 'gcm_enabled', __( 'Google Consent Mode v2', 'hc-wp-consent-banner' ), __( 'Send consent signals to Google tags (GA4, Google Ads, Tag Manager). Google tags are then not blocked, they follow the signals instead.', 'hc-wp-consent-banner' ), $s );
							self::input( 'integrations', 'gcm_wait', __( 'Wait for update (ms)', 'hc-wp-consent-banner' ), $s, 'number', __( 'How long Google tags wait for a consent choice before firing.', 'hc-wp-consent-banner' ), array( 'min' => 0, 'max' => 10000 ) );
							self::checkbox( 'integrations', 'gcm_url_passthrough', __( 'URL passthrough', 'hc-wp-consent-banner' ), __( 'Pass ad click information in URLs when cookies are denied', 'hc-wp-consent-banner' ), $s );
							self::checkbox( 'integrations', 'gcm_ads_redaction', __( 'Redact ads data', 'hc-wp-consent-banner' ), __( 'Redact ad click identifiers when advertising consent is denied', 'hc-wp-consent-banner' ), $s );
							self::checkbox( 'integrations', 'wp_consent_api', __( 'WP Consent API', 'hc-wp-consent-banner' ), __( 'Share consent with plugins that use the WP Consent API (for example Site Kit and WooCommerce)', 'hc-wp-consent-banner' ), $s );
							?>
						</table>
						<h2 class="title"><?php esc_html_e( 'Shortcodes and manual blocking', 'hc-wp-consent-banner' ); ?></h2>
						<ul class="hccb-help">
							<li><code>[hccb_cookie_list]</code> <?php esc_html_e( 'shows the cookie list on a page, such as your cookie policy. Add category="analytics" to show one category.', 'hc-wp-consent-banner' ); ?></li>
							<li><code>[hccb_preferences]</code> <?php esc_html_e( 'adds a link that opens the preference centre. Any link to #hccb-preferences does the same.', 'hc-wp-consent-banner' ); ?></li>
							<li><?php esc_html_e( 'To block a script by hand, add type="text/plain" data-hccb-category="analytics" to its script tag.', 'hc-wp-consent-banner' ); ?></li>
							<li><?php esc_html_e( 'JavaScript: window.hccb.hasConsent("analytics"), and the "hccb:consent" event on document.', 'hc-wp-consent-banner' ); ?></li>
						</ul>
					</section>

					<section class="hccb-panel" data-panel="updates">
						<table class="form-table" role="presentation">
							<?php self::checkbox( 'updates', 'auto_update', __( 'Automatic updates', 'hc-wp-consent-banner' ), __( 'Install new versions of this plugin automatically', 'hc-wp-consent-banner' ), $s ); ?>
							<tr>
								<th scope="row"><?php esc_html_e( 'Version', 'hc-wp-consent-banner' ); ?></th>
								<td>
									<?php
									$release = HCCB_Updater::release();
									/* translators: %s: version number. */
									printf( esc_html__( 'Installed: %s', 'hc-wp-consent-banner' ), esc_html( HCCB_VERSION ) );
									if ( $release ) {
										/* translators: %s: version number. */
										echo ' &middot; ' . sprintf( esc_html__( 'Latest release: %s', 'hc-wp-consent-banner' ), esc_html( $release['version'] ) );
									}
									?>
									<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=hccb_check_updates' ), 'hccb_check_updates' ) ); ?>"><?php esc_html_e( 'Check for updates now', 'hc-wp-consent-banner' ); ?></a></p>
								</td>
							</tr>
						</table>
					</section>

					<div class="hccb-submit"><?php submit_button(); ?></div>
				</form>

				<aside class="hccb-preview-pane" aria-label="<?php esc_attr_e( 'Banner preview', 'hc-wp-consent-banner' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'hc-wp-consent-banner' ); ?></h2>
					<div class="hccb-preview-stage">
						<?php echo HCCB_Template::render( $s, true ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</div>
				</aside>
			</div>

			<div class="hccb-tools" data-panel="updates">
				<h2><?php esc_html_e( 'Copy settings between sites', 'hc-wp-consent-banner' ); ?></h2>
				<p><?php esc_html_e( 'Copy this text from one site and paste it into the import box on another to reuse the same banner.', 'hc-wp-consent-banner' ); ?></p>
				<textarea class="large-text code" rows="5" readonly onclick="this.select()"><?php echo esc_textarea( wp_json_encode( $s ) ); ?></textarea>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="hccb_import">
					<?php wp_nonce_field( 'hccb_import' ); ?>
					<p><label for="hccb-import"><strong><?php esc_html_e( 'Import settings', 'hc-wp-consent-banner' ); ?></strong></label></p>
					<textarea id="hccb-import" name="hccb_import" class="large-text code" rows="5"></textarea>
					<?php submit_button( __( 'Import', 'hc-wp-consent-banner' ), 'secondary' ); ?>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Notices after our admin-post actions.
	 */
	private static function notices() {
		// phpcs:disable WordPress.Security.NonceVerification
		if ( isset( $_GET['hccb_notice'] ) ) {
			$notice = sanitize_key( $_GET['hccb_notice'] );
			$map    = array(
				'checked'       => array( 'success', __( 'Checked GitHub for updates.', 'hc-wp-consent-banner' ) ),
				'imported'      => array( 'success', __( 'Settings imported.', 'hc-wp-consent-banner' ) ),
				'import_failed' => array( 'error', __( 'That text is not a valid settings export.', 'hc-wp-consent-banner' ) ),
			);
			if ( isset( $map[ $notice ] ) ) {
				printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $map[ $notice ][0] ), esc_html( $map[ $notice ][1] ) );
			}
		}
		// phpcs:enable
	}

	/**
	 * "Check for updates now".
	 */
	public static function check_updates() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'hc-wp-consent-banner' ) );
		}
		check_admin_referer( 'hccb_check_updates' );
		HCCB_Updater::flush();
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();
		wp_safe_redirect( admin_url( 'options-general.php?page=' . self::PAGE . '&hccb_notice=checked#updates' ) );
		exit;
	}

	/**
	 * Import settings JSON.
	 */
	public static function import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'hc-wp-consent-banner' ) );
		}
		check_admin_referer( 'hccb_import' );
		$raw    = isset( $_POST['hccb_import'] ) ? trim( wp_unslash( $_POST['hccb_import'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$data   = json_decode( $raw, true );
		$notice = 'import_failed';
		if ( is_array( $data ) && isset( $data['colours'], $data['general'] ) ) {
			// The registered sanitize callback cleans the data on save.
			update_option( HCCB_OPTION, $data );
			$notice = 'imported';
		}
		wp_safe_redirect( admin_url( 'options-general.php?page=' . self::PAGE . '&hccb_notice=' . $notice . '#updates' ) );
		exit;
	}
}
