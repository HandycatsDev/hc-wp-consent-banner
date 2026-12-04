# HC WP Consent Banner

A lightweight, brandable cookie consent banner plugin for WordPress, by Handy Cats.

It shows visitors a consent banner, stores their choice, holds back tracking scripts and embeds until they agree, and passes their choice to Google Consent Mode v2 and the WP Consent API. Every colour can be set to match the site's brand, and the plugin updates itself from GitHub Releases.

It covers the free features of the CookieYes plugin (and its locked colour options) without a CookieYes account or cloud service. It is our own code, not a copy of CookieYes.

## Requirements

- WordPress 6.0 or later
- PHP 7.4 or later

## Installation

1. Download `hc-wp-consent-banner.zip` from the latest [GitHub release](https://github.com/HandycatsDev/hc-wp-consent-banner/releases/latest).
2. In WordPress, go to **Plugins → Add New → Upload Plugin**, upload the zip and activate it.
3. Go to **Settings → Cookie Consent**. The banner is already live with sensible defaults.

## Features

- **Layouts:** box (bottom left or right), bar (top or bottom) or a centred popup.
- **Full colour control:** banner, title, text, links, border, each button (Accept, Reject, Customise, Save), preference centre, toggles, overlay and revisit button. Light and dark presets, plus a one-click **brand colour** that fills buttons, links and toggles, with a contrast warning.
- **Design:** corner radius, font size, font family.
- **Live preview** in the settings screen as you change colours and text.
- **Accept All, Reject All and Customise** buttons, optional close (X).
- **Preference centre** with per-category toggles and a cookie list for each category.
- **Categories:** Necessary (always on), Functional, Analytics, Performance, Advertisement. Rename, describe or hide any of them.
- **Script and embed blocking:** scripts and iframes whose URL matches a category's patterns wait until the visitor consents. Blocked embeds (YouTube, Vimeo, Google Maps) show a placeholder. Pages stay cache-friendly because unblocking happens in the browser.
- **Google Consent Mode v2:** defaults set before Google tags load, updated on consent, with wait-for-update, URL passthrough and ads data redaction options.
- **WP Consent API** support.
- **Revisit consent button** so visitors can change their choice.
- **Ask everyone again:** reset all stored choices after adding cookies.
- **Shortcodes:** `[hccb_cookie_list]` and `[hccb_preferences]`.
- **Copy settings between sites:** export and import JSON.
- **Caching plugins:** banner scripts are excluded from WP Rocket, LiteSpeed Cache, Autoptimize and SiteGround Optimizer delay/defer/combine.
- **Accessibility:** keyboard navigation, focus trap in the preference centre, Escape to close, screen reader labels.
- **Automatic updates** from GitHub Releases, on by default.

## Usage

### Blocking a script by hand

Add `type="text/plain"` and a category to any script tag:

```html
<script type="text/plain" data-hccb-category="analytics" src="https://example.com/tracker.js"></script>
```

### JavaScript

```js
window.hccb.hasConsent('analytics'); // true or false
window.hccb.open();                  // open the preference centre

document.addEventListener('hccb:consent', function (e) {
	console.log(e.detail.cats); // { necessary: 1, analytics: 0, ... }
});
```

Any link to `#hccb-preferences` also opens the preference centre. A `hccb_consent_update` event is pushed to `dataLayer` for Google Tag Manager.

### PHP filters

- `hccb_should_load` (bool): turn the banner off for a request.
- `hccb_block_patterns` (array): change the pattern → category map used for blocking.

## Automatic updates

Sites check GitHub Releases on this repository every six hours, and WordPress installs new versions automatically (this can be turned off under **Settings → Cookie Consent → Updates & Tools**).

The repository must be **public** for sites to see releases without a token. For a private repository, add a read-only token to each site's `wp-config.php`:

```php
define( 'HCCB_GITHUB_TOKEN', 'github_pat_...' );
```

## Releasing a new version

1. Update the version number in `hc-wp-consent-banner.php`, in both the `Version:` header and the `HCCB_VERSION` constant.
2. Commit, then tag and push:

```bash
git tag v1.0.1
```

```bash
git push origin main --tags
```

The **Release** GitHub Action checks that the tag matches the version, builds `hc-wp-consent-banner.zip` and publishes the release. Sites pick it up on their next update check.

## Development

Clone the repository into a local WordPress install's `wp-content/plugins/` folder:

```bash
git clone https://github.com/HandycatsDev/hc-wp-consent-banner.git
```

The repository root is the plugin folder. There is no build step.

## Licence

GPL-2.0-or-later.
