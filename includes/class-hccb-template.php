<?php
/**
 * Banner, preference centre and revisit button markup.
 *
 * @package HCCB
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the banner markup. Used on the site and for the admin preview.
 */
class HCCB_Template {

	/**
	 * CSS custom properties for the colours and design settings.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	public static function css_vars( $s ) {
		$vars = array();
		foreach ( $s['colours'] as $key => $value ) {
			$vars[] = '--hccb-' . str_replace( '_', '-', $key ) . ':' . $value;
		}
		$vars[] = '--hccb-banner-radius:' . (int) $s['design']['banner_radius'] . 'px';
		$vars[] = '--hccb-button-radius:' . (int) $s['design']['button_radius'] . 'px';
		$vars[] = '--hccb-font-size:' . (int) $s['design']['font_size'] . 'px';
		$vars[] = '--hccb-overlay-opacity:' . ( (int) $s['design']['overlay_opacity'] / 100 );
		if ( '' !== trim( $s['design']['font_family'] ) ) {
			$vars[] = '--hccb-font-family:' . $s['design']['font_family'];
		}
		return implode( ';', $vars );
	}

	/**
	 * Cookie icon used on the revisit button.
	 *
	 * @return string
	 */
	private static function icon() {
		return '<svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true" focusable="false"><path fill="currentColor" d="M21.6 11.2a3.4 3.4 0 0 1-3.6-3.3 3.4 3.4 0 0 1-3.6-3.6A3.4 3.4 0 0 1 13 2.1 10 10 0 1 0 21.9 12a3 3 0 0 1-.3-.8zM8 16a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3zm1-6.5a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3zm6 7.5a1 1 0 1 1 0-2 1 1 0 0 1 0 2zm1.5-4.5a1 1 0 1 1 0-2 1 1 0 0 1 0 2z"/></svg>';
	}

	/**
	 * Close (X) icon.
	 *
	 * @return string
	 */
	private static function close_icon() {
		return '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path fill="currentColor" d="M18.3 5.7a1 1 0 0 0-1.4 0L12 10.6 7.1 5.7a1 1 0 0 0-1.4 1.4l4.9 4.9-4.9 4.9a1 1 0 1 0 1.4 1.4l4.9-4.9 4.9 4.9a1 1 0 0 0 1.4-1.4L13.4 12l4.9-4.9a1 1 0 0 0 0-1.4z"/></svg>';
	}

	/**
	 * A banner or modal button.
	 *
	 * @param string $action Action name.
	 * @param string $label  Label.
	 * @param string $style  Colour style (accept, reject, customise, save).
	 * @param bool   $hidden Render hidden.
	 * @return string
	 */
	private static function button( $action, $label, $style, $hidden = false ) {
		return sprintf(
			'<button type="button" class="hccb-btn hccb-btn-%1$s" data-hccb-action="%2$s"%4$s>%3$s</button>',
			esc_attr( $style ),
			esc_attr( $action ),
			esc_html( $label ),
			$hidden ? ' hidden' : ''
		);
	}

	/**
	 * Cookie table for one category.
	 *
	 * @param array $cat     Category settings.
	 * @param array $content Content settings.
	 * @return string
	 */
	public static function cookie_table( $cat, $content ) {
		$rows = HCCB_Settings::parse_cookies( $cat['cookies'] );
		if ( empty( $rows ) ) {
			return '<p class="hccb-no-cookies">' . esc_html( $content['no_cookies'] ) . '</p>';
		}
		$html  = '<table class="hccb-cookie-table"><thead><tr>';
		$html .= '<th scope="col">' . esc_html__( 'Cookie', 'hc-wp-consent-banner' ) . '</th>';
		$html .= '<th scope="col">' . esc_html__( 'Duration', 'hc-wp-consent-banner' ) . '</th>';
		$html .= '<th scope="col">' . esc_html__( 'Description', 'hc-wp-consent-banner' ) . '</th>';
		$html .= '</tr></thead><tbody>';
		foreach ( $rows as $row ) {
			$html .= '<tr><td>' . esc_html( $row['name'] ) . '</td><td>' . esc_html( $row['duration'] ) . '</td><td>' . esc_html( $row['description'] ) . '</td></tr>';
		}
		return $html . '</tbody></table>';
	}

	/**
	 * Full markup.
	 *
	 * @param array $s       Settings.
	 * @param bool  $preview Render for the admin preview (everything visible, nothing fixed).
	 * @return string
	 */
	public static function render( $s, $preview = false ) {
		$g       = $s['general'];
		$content = $s['content'];
		$hidden  = $preview ? '' : ' hidden';
		$classes = array( 'hccb', 'hccb-layout-' . $g['layout'] );
		if ( $preview ) {
			$classes[] = 'hccb-preview';
		}
		if ( 'popup' === $g['layout'] && ! empty( $s['design']['popup_overlay'] ) ) {
			$classes[] = 'hccb-has-popup-overlay';
		}

		ob_start();
		?>
<div id="<?php echo $preview ? 'hccb-preview-root' : 'hccb-root'; ?>" class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" style="<?php echo esc_attr( self::css_vars( $s ) ); ?>">
	<div class="hccb-banner" role="region" aria-label="<?php esc_attr_e( 'Cookie consent', 'hc-wp-consent-banner' ); ?>" data-hccb-banner<?php echo $hidden; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
		<?php if ( ! empty( $g['show_close'] ) || $preview ) : ?>
			<button type="button" class="hccb-close" data-hccb-action="reject" aria-label="<?php echo esc_attr( $content['close'] ); ?>"<?php echo empty( $g['show_close'] ) ? ' hidden' : ''; ?>><?php echo self::close_icon(); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		<?php endif; ?>
		<div class="hccb-banner-inner">
			<div class="hccb-banner-text">
				<?php if ( '' !== $content['title'] ) : ?>
					<p class="hccb-title"><?php echo esc_html( $content['title'] ); ?></p>
				<?php endif; ?>
				<div class="hccb-message">
					<p><?php echo wp_kses( $content['message'], HCCB_Settings::allowed_html() ); ?>
					<?php if ( '' !== $g['policy_url'] && '' !== $content['read_more'] ) : ?>
						<a class="hccb-link" href="<?php echo esc_url( $g['policy_url'] ); ?>"><?php echo esc_html( $content['read_more'] ); ?></a>
					<?php endif; ?>
					</p>
				</div>
			</div>
			<div class="hccb-actions">
				<?php
				$show_customise = ! empty( $g['show_customise'] ) || $preview;
				$customise_link = 'link' === $g['customise_style'];
				$customise      = $show_customise ? self::button( 'customise', $content['customise'], $customise_link ? 'customise hccb-btn-link' : 'customise', empty( $g['show_customise'] ) ) : '';
				?>
				<div class="hccb-choices">
					<?php
					// The main choices share one grid, so they are always the same width.
					if ( ! $customise_link ) {
						echo $customise; // phpcs:ignore WordPress.Security.EscapeOutput
					}
					if ( ! empty( $g['show_reject'] ) || $preview ) {
						echo self::button( 'reject', $content['reject'], 'reject', empty( $g['show_reject'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
					}
					echo self::button( 'accept', $content['accept'], 'accept' ); // phpcs:ignore WordPress.Security.EscapeOutput
					?>
				</div>
				<?php
				if ( $customise_link ) {
					echo $customise; // phpcs:ignore WordPress.Security.EscapeOutput
				}
				?>
			</div>
		</div>
	</div>

	<?php if ( ! $preview ) : ?>
		<div class="hccb-overlay" data-hccb-overlay hidden></div>
	<?php endif; ?>

	<div class="hccb-modal" role="dialog" aria-modal="true" aria-labelledby="<?php echo $preview ? 'hccb-preview-modal-title' : 'hccb-modal-title'; ?>" data-hccb-modal tabindex="-1"<?php echo $hidden; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
		<div class="hccb-modal-header">
			<p class="hccb-modal-title" id="<?php echo $preview ? 'hccb-preview-modal-title' : 'hccb-modal-title'; ?>"><?php echo esc_html( $content['pref_title'] ); ?></p>
			<button type="button" class="hccb-close hccb-modal-close" data-hccb-action="close-modal" aria-label="<?php echo esc_attr( $content['close'] ); ?>"><?php echo self::close_icon(); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		</div>
		<div class="hccb-modal-body">
			<div class="hccb-intro"><p><?php echo wp_kses( $content['pref_intro'], HCCB_Settings::allowed_html() ); ?></p></div>
			<?php
			foreach ( $s['categories'] as $slug => $cat ) :
				if ( 'necessary' !== $slug && empty( $cat['enabled'] ) ) {
					continue;
				}
				$id = ( $preview ? 'hccb-preview-cat-' : 'hccb-cat-' ) . $slug;
				?>
				<div class="hccb-category">
					<div class="hccb-category-head">
						<p class="hccb-category-name" id="<?php echo esc_attr( $id ); ?>-label"><?php echo esc_html( $cat['name'] ); ?></p>
						<?php if ( 'necessary' === $slug ) : ?>
							<span class="hccb-always-active"><?php echo esc_html( $content['always_active'] ); ?></span>
						<?php else : ?>
							<label class="hccb-switch" for="<?php echo esc_attr( $id ); ?>">
								<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" data-hccb-category="<?php echo esc_attr( $slug ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>-label">
								<span class="hccb-slider" aria-hidden="true"></span>
							</label>
						<?php endif; ?>
					</div>
					<div class="hccb-category-description"><p><?php echo wp_kses( $cat['description'], HCCB_Settings::allowed_html() ); ?></p></div>
					<details class="hccb-cookies">
						<summary><?php echo esc_html( $content['show_cookies'] ); ?></summary>
						<?php echo self::cookie_table( $cat, $content ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</details>
				</div>
			<?php endforeach; ?>
		</div>
		<div class="hccb-modal-footer">
			<?php
			echo self::button( 'reject', $content['reject'], 'reject' ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo self::button( 'save', $content['save'], 'save' ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo self::button( 'accept', $content['accept'], 'accept' ); // phpcs:ignore WordPress.Security.EscapeOutput
			?>
		</div>
	</div>

	<?php if ( ! empty( $g['revisit_enabled'] ) || $preview ) : ?>
		<button type="button" class="hccb-revisit hccb-revisit-<?php echo esc_attr( $g['revisit_position'] ); ?>" data-hccb-action="customise" data-hccb-revisit aria-label="<?php echo esc_attr( $content['revisit'] ); ?>" title="<?php echo esc_attr( $content['revisit'] ); ?>"<?php echo ( ! $preview || empty( $g['revisit_enabled'] ) ) ? ' hidden' : ''; ?>><?php echo self::icon(); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	<?php endif; ?>
</div>
		<?php
		return ob_get_clean();
	}
}
