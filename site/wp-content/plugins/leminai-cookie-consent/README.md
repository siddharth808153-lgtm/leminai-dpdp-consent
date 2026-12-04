# LeminAi Cookie Consent (WordPress plugin)

Implements the "Cookie and consent banner" spec: bottom bar, Reject / Customise / Accept (same size), Customise panel
(Essential locked, Analytics + Marketing off by default), Google Consent Mode v2, consent log, 12-month re-ask.

## Install
1. **Deactivate CookieYes** (and any other consent plugin) first, or you will get two banners.
2. Plugins > Add New > Upload `leminai-cookie-consent.zip` > Activate.
3. Settings > Cookie Consent: enter GA4 ID, Meta Pixel ID (and Ads ID if used), check the Cookie Policy / Privacy URLs, Save.
4. **Remove the hard-coded Facebook Pixel / GA code** from header.php, Insert Headers and Footers, Redux options, Site Kit, etc.
   The plugin now loads them, and only after consent.
5. Footer link: Appearance > Menus > Custom Link, URL `#cookie-settings`, text "Cookie Settings".
6. /cookie-policy/ page: `[leminai_cookie_settings style="button" text="Change cookie settings"]` then `[leminai_cookie_table]`.
7. If you use WP Rocket / BeRocket / LiteSpeed: exclude `leminai-cookie-consent/assets/banner.js` from "delay JS" and combine/minify.

## Test (incognito)
DevTools > Network, filter `facebook` and `google`: nothing before Accept, both after Accept. Reject: nothing loads.
Settings > Cookie Consent Log shows the entries (anonymised IP, choices, banner version). CSV export included.

## Gate any other script
    <script type="text/plain" data-lcc-category="analytics"> ... </script>
    <iframe data-lcc-category="marketing" data-src="https://..."></iframe>

Developer hooks: filters `lcc_strings`, `lcc_cookie_table`, `lcc_client_ip`, `lcc_should_run`; JS event `lcc:consent`; `LCC.open()`, `LCC.has('analytics')`.
Tick "Ask every visitor again" in settings whenever the cookie list changes. Uninstall keeps the log table as proof of consent.
