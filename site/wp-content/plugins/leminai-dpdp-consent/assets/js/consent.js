(function () {
	'use strict';

	var cfg = window.leminaiConsentConfig || {
		cookieName: 'leminai-consent',
		bannerVersion: '1.0',
		reaskDays: 365,
		logEnabled: true,
		restUrl: '',
		nonce: ''
	};

	var banner = null;
	var modal = null;
	var toggleAnalytics = null;
	var toggleMarketing = null;
	var statusAnalytics = null;
	var statusMarketing = null;

	function getCookie(name) {
		var prefix = name + '=';
		var parts = document.cookie.split(';');
		for (var i = 0; i < parts.length; i++) {
			var c = parts[i].trim();
			if (c.indexOf(prefix) === 0) {
				try {
					return decodeURIComponent(c.substring(prefix.length));
				} catch (e) {
					return c.substring(prefix.length);
				}
			}
		}
		return null;
	}

	function setCookie(name, value, days) {
		var maxAge = Math.max(1, days) * 86400;
		var secure = window.location.protocol === 'https:' ? '; Secure' : '';
		document.cookie = name + '=' + encodeURIComponent(value) + '; Path=/; Max-Age=' + maxAge + '; SameSite=Lax' + secure;
	}

	function readStoredConsent() {
		var raw = getCookie(cfg.cookieName);
		if (!raw) return null;
		try {
			var parsed = JSON.parse(raw);
			if (!parsed || typeof parsed !== 'object') return null;
			if (String(parsed.v) !== String(cfg.bannerVersion)) return null;
			var nowSec = Math.floor(Date.now() / 1000);
			var maxAgeSec = (parseInt(cfg.reaskDays, 10) || 365) * 86400;
			if (!parsed.ts || (nowSec - parsed.ts) > maxAgeSec) return null;
			return parsed;
		} catch (e) {
			return null;
		}
	}

	function generateId() {
		if (window.crypto && typeof window.crypto.randomUUID === 'function') {
			return window.crypto.randomUUID();
		}
		return 'lmn-' + Date.now() + '-' + Math.random().toString(16).slice(2);
	}

	function updateGoogleConsentMode(analyticsGranted, marketingGranted) {
		if (typeof window.gtag !== 'function') {
			window.dataLayer = window.dataLayer || [];
			window.gtag = function () { window.dataLayer.push(arguments); };
		}
		window.gtag('consent', 'update', {
			'analytics_storage': analyticsGranted ? 'granted' : 'denied',
			'ad_storage': marketingGranted ? 'granted' : 'denied',
			'ad_user_data': marketingGranted ? 'granted' : 'denied',
			'ad_personalization': marketingGranted ? 'granted' : 'denied'
		});
	}

	function activateBlockedScripts(analyticsGranted, marketingGranted) {
		var scripts = document.querySelectorAll('script[type="text/plain"][data-consent-category]');
		for (var i = 0; i < scripts.length; i++) {
			var el = scripts[i];
			var cat = el.getAttribute('data-consent-category');
			if ((cat === 'analytics' && analyticsGranted) || (cat === 'marketing' && marketingGranted)) {
				var live = document.createElement('script');
				live.type = 'text/javascript';
				var deferredSrc = el.getAttribute('data-consent-src');
				if (deferredSrc) {
					live.src = deferredSrc;
					live.async = true;
				} else {
					live.text = el.text || el.textContent || '';
				}
				live.setAttribute('data-consent-activated', cat);
				el.parentNode.replaceChild(live, el);
			}
		}
	}

	function sendConsentLog(consentObj, actionName) {
		if (!cfg.logEnabled || !cfg.restUrl) return;
		try {
			fetch(cfg.restUrl, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': cfg.nonce || ''
				},
				body: JSON.stringify({
					consent_id: consentObj.id,
					action: actionName,
					analytics: consentObj.analytics,
					marketing: consentObj.marketing,
					banner_version: consentObj.v,
					page_url: window.location.pathname
				})
			}).catch(function () {});
		} catch (e) {}
	}

	function syncModalLabels() {
		if (toggleAnalytics && statusAnalytics) {
			statusAnalytics.textContent = toggleAnalytics.checked ? 'On' : 'Off';
		}
		if (toggleMarketing && statusMarketing) {
			statusMarketing.textContent = toggleMarketing.checked ? 'On' : 'Off';
		}
	}

	function applyConsent(analyticsGranted, marketingGranted, actionName) {
		var existing = readStoredConsent();
		var payload = {
			id: (existing && existing.id) ? existing.id : generateId(),
			v: String(cfg.bannerVersion),
			ts: Math.floor(Date.now() / 1000),
			essential: true,
			analytics: !!analyticsGranted,
			marketing: !!marketingGranted
		};
		setCookie(cfg.cookieName, JSON.stringify(payload), parseInt(cfg.reaskDays, 10) || 365);
		updateGoogleConsentMode(payload.analytics, payload.marketing);
		activateBlockedScripts(payload.analytics, payload.marketing);
		if (banner) banner.hidden = true;
		closeCustomise();
		sendConsentLog(payload, actionName);
	}

	function openCustomise() {
		var current = readStoredConsent();
		if (toggleAnalytics) toggleAnalytics.checked = current ? !!current.analytics : true;
		if (toggleMarketing) toggleMarketing.checked = current ? !!current.marketing : true;
		syncModalLabels();
		if (modal) {
			modal.hidden = false;
			document.documentElement.classList.add('leminai-modal-open');
		}
	}

	function closeCustomise() {
		if (modal) modal.hidden = true;
		document.documentElement.classList.remove('leminai-modal-open');
	}

	function initDom() {
		banner = document.getElementById('leminai-consent-banner');
		modal = document.getElementById('leminai-consent-modal');
		toggleAnalytics = document.getElementById('leminai-toggle-analytics');
		toggleMarketing = document.getElementById('leminai-toggle-marketing');
		statusAnalytics = document.getElementById('leminai-status-analytics');
		statusMarketing = document.getElementById('leminai-status-marketing');

		// Initialise on load
		var stored = readStoredConsent();
		if (stored) {
			if (banner) banner.hidden = true;
			updateGoogleConsentMode(!!stored.analytics, !!stored.marketing);
			activateBlockedScripts(!!stored.analytics, !!stored.marketing);
		} else {
			if (banner) banner.hidden = false;
			updateGoogleConsentMode(false, false);
		}

		if (toggleAnalytics) toggleAnalytics.addEventListener('change', syncModalLabels);
		if (toggleMarketing) toggleMarketing.addEventListener('change', syncModalLabels);

		if (modal) {
			var cmBody = modal.querySelector('.leminai-cm-body');
			modal.addEventListener('wheel', function (ev) {
				ev.stopPropagation();
				if (!cmBody || cmBody.scrollHeight <= cmBody.clientHeight) return;
				var deltaY = ev.deltaY;
				if (ev.deltaMode === 1) deltaY *= 16;
				else if (ev.deltaMode === 2) deltaY *= cmBody.clientHeight;
				var insideBody = cmBody.contains(ev.target);
				if (!insideBody || ev.defaultPrevented) {
					cmBody.scrollTop += deltaY;
					ev.preventDefault();
				}
			}, { passive: false });

			if (cmBody) {
				cmBody.addEventListener('touchmove', function (ev) {
					ev.stopPropagation();
				}, { passive: true });
			}
		}

		// Data Rights form conditional fields + Contact marketing channel sync
		var dprType = document.getElementById('lmn-dpr-type');
		var nomineeWrap = document.getElementById('lmn-dpr-nominee-wrap');
		var nomineeInput = document.getElementById('lmn-dpr-nominee');
		if (dprType && nomineeWrap) {
			dprType.addEventListener('change', function () {
				var isNom = dprType.value === 'Nominate a person';
				nomineeWrap.style.display = isNom ? 'block' : 'none';
				if (nomineeInput) nomineeInput.required = isNom;
			});
		}

		var mktGroups = document.querySelectorAll('.leminai-marketing-group');
		for (var g = 0; g < mktGroups.length; g++) {
			(function (group) {
				var parent = group.querySelector('.leminai-mkt-parent');
				var children = group.querySelectorAll('.leminai-channel-row input[type="checkbox"]');
				if (!parent || !children.length) return;
				for (var c = 0; c < children.length; c++) {
					children[c].addEventListener('change', function () {
						var anyChecked = false;
						for (var k = 0; k < children.length; k++) {
							if (children[k].checked) anyChecked = true;
						}
						if (anyChecked) parent.checked = true;
					});
				}
			})(mktGroups[g]);
		}
	}

	document.addEventListener('click', function (ev) {
		if (modal && !modal.hidden && ev.target === modal) {
			closeCustomise();
			return;
		}

		var actionEl = ev.target.closest('[data-leminai-action]');
		if (actionEl) {
			var act = actionEl.getAttribute('data-leminai-action');
			if (act === 'accept-all') {
				applyConsent(true, true, 'accept_all');
			} else if (act === 'reject-all') {
				applyConsent(false, false, 'reject_all');
			} else if (act === 'open-customise') {
				openCustomise();
			} else if (act === 'close-customise') {
				closeCustomise();
			} else if (act === 'toggle-read-more') {
				ev.preventDefault();
				var moreBox = document.getElementById('leminai-cb-more');
				if (moreBox) {
					var isOpen = !moreBox.hidden;
					moreBox.hidden = isOpen;
					actionEl.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
					actionEl.textContent = isOpen ? 'Read more' : 'Read less';
				}
			} else if (act === 'save-choices') {
				applyConsent(
					toggleAnalytics ? toggleAnalytics.checked : false,
					toggleMarketing ? toggleMarketing.checked : false,
					'custom_save'
				);
			}
			return;
		}

		var settingsTrigger = ev.target.closest('.leminai-open-cookie-settings');
		if (settingsTrigger) {
			ev.preventDefault();
			openCustomise();
		}
	});

	document.addEventListener('keydown', function (ev) {
		if (ev.key === 'Escape' && modal && !modal.hidden) {
			closeCustomise();
		}
	});

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initDom);
	} else {
		initDom();
	}

	window.LeminAiConsent = {
		openSettings: openCustomise,
		acceptAll: function () { applyConsent(true, true, 'accept_all'); },
		rejectAll: function () { applyConsent(false, false, 'reject_all'); },
		getConsent: readStoredConsent
	};
})();
