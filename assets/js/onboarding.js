jQuery(document).ready(function ($) {
	const config = window.crawlsageOnboarding;
	const appOrigin = new URL(config.appBaseUrl, window.location.href).origin;
	let authWindow = null;
	let oauthState = '';
	let oauthCompleted = false;

	function completeOAuth(code, state, ackSource, ackOrigin) {
		if (oauthCompleted || !code || !state || state !== oauthState) return;
		console.info('[CrawlSage OAuth] Valid success credentials received; calling WordPress callback');
		oauthCompleted = true;
		window.removeEventListener('message', handleOAuthMessage);
		$('#crawlsage-onboarding-panel-start').hide();
		$('#crawlsage-onboarding-panel-progress').show();

		updateProgressStep('Connecting...', 'node-connect', '35%', 'Registering website URL in cloud registry...');
		// Start the exchange immediately. Delaying it behind two UI timers
		// allowed the popup fallback to win the race and left fresh sites on
		// the onboarding screen even though the app had issued a valid code.
		updateProgressStep('Verifying Domain...', 'node-verify', '60%', 'Conducting domain ownership verification tests...');
		$.ajax({
			url: config.restBaseUrl + '/crawlsage/v1/auth/callback',
			method: 'POST',
			beforeSend: function (xhr) { xhr.setRequestHeader('X-WP-Nonce', config.restNonce); },
			data: JSON.stringify({ code: code, state: state }),
			contentType: 'application/json'
		}).done(function (res) {
			console.info('[CrawlSage OAuth] WordPress callback succeeded', { redirectUrl: Boolean(res && res.redirect_url) });
			try {
				if (ackSource && typeof ackSource.postMessage === 'function' && ackOrigin) {
					ackSource.postMessage({ status: 'received', state: state }, ackOrigin);
				}
			} catch (ackError) {
				console.warn('[CrawlSage OAuth] Could not acknowledge completed callback', ackError);
			}
			updateProgressStep('Sync Complete!', 'node-ready', '100%', 'Onboarding successful. Unlocking dashboard...');
			setTimeout(function () { window.location.href = res.redirect_url; }, 800);
		}).fail(function (xhr) {
			console.error('[CrawlSage OAuth] WordPress callback failed', { status: xhr && xhr.status, response: xhr && xhr.responseJSON });
			var resData = (xhr && xhr.responseJSON && xhr.responseJSON.data) ? xhr.responseJSON.data : (xhr && xhr.responseJSON ? xhr.responseJSON : {});
			oauthCompleted = false;
			alert(resData.message || 'Onboarding authorization failed.');
			window.location.reload();
		});
	}

	$('#crawlsage-popup-auth-btn').on('click', function (e) {
		e.preventDefault();
		console.info('[CrawlSage OAuth] Starting authorization');
		const width = 650, height = 800;
		const left = (window.screen.width / 2) - (width / 2);
		const top = (window.screen.height / 2) - (height / 2);
		const popupFeatures = 'width=' + width + ',height=' + height + ',top=' + top + ',left=' + left + ',resizable=no,toolbar=no,status=no,scrollbars=yes';
		authWindow = window.open('', 'CrawlSageAuth', popupFeatures);
		if (!authWindow) {
			alert('Please allow popups for this site and try again.');
			return;
		}
		$.ajax({
			url: config.restBaseUrl + '/crawlsage/v1/auth/start',
			method: 'POST',
			beforeSend: function (xhr) { xhr.setRequestHeader('X-WP-Nonce', config.restNonce); },
			contentType: 'application/json',
			data: '{}'
		}).done(function (start) {
			if (!start || !start.state) {
				authWindow.close();
				alert('Unable to start authorization.');
				return;
			}
			oauthState = String(start.state);
			console.info('[CrawlSage OAuth] Authorization started', { hasState: true, appOrigin: appOrigin });
			oauthCompleted = false;
			const queryParams = $.param({
				domain: window.location.hostname,
				site_url: start.site_url,
				rest_url: config.restUrl,
				wp_version: config.wpVersion,
				php_version: config.phpVersion,
				plugin_version: config.pluginVersion,
				timezone: config.timezone,
				state: oauthState,
				site_id: start.site_id || ''
			});
			authWindow.location.href = config.appBaseUrl + '/auth/wordpress?' + queryParams;
			console.info('[CrawlSage OAuth] Auth window opened', { opened: Boolean(authWindow) });
		}).fail(function (xhr) {
			console.error('[CrawlSage OAuth] Authorization start failed', {
				status: xhr && xhr.status,
				response: xhr && xhr.responseJSON
			});
			if (authWindow) authWindow.close();
			alert('Unable to start authorization.');
		});
	});

	function handleOAuthMessage(event) {
		console.info('[CrawlSage OAuth] Message received', {
			originMatches: event.origin === appOrigin,
			sourceMatches: !authWindow || event.source === authWindow,
			status: event.data && typeof event.data === 'object' ? event.data.status : null,
			hasCode: Boolean(event.data && event.data.code),
			stateMatches: Boolean(event.data && event.data.state === oauthState),
		});
		if (event.origin !== appOrigin || (authWindow && event.source !== authWindow) || oauthCompleted) return;
		if (!event.data || typeof event.data !== 'object') return;

		if (event.data && (event.data.status === 'connection_exists' || event.data.canReplace || event.data.connection_exists)) {
			return;
		}

		if (event.data.status === 'success' && typeof event.data.code === 'string' && event.data.code && event.data.state === oauthState) {
			completeOAuth(event.data.code, event.data.state, event.source, event.origin);
		}
	}
	window.addEventListener('message', handleOAuthMessage);

	// Fallback for browsers/policies that sever window.opener across origins.
	// The authorization code is one-time and the state is still validated by the
	// authenticated WordPress REST callback before any credential is stored.
	(function consumeOAuthFragment() {
		const hash = window.location.hash.replace(/^#/, '');
		if (!hash) return;
		const params = new URLSearchParams(hash);
		const code = params.get('crawlsage_code');
		const state = params.get('crawlsage_state');
		if (code && state) {
			console.info('[CrawlSage OAuth] Fragment credentials detected');
			// A fragment fallback loads a fresh admin document, so restore the
			// state that was generated before the popup was opened. The REST
			// callback still performs the authoritative server-side validation.
			oauthState = state;
			window.history.replaceState(null, document.title, window.location.pathname + window.location.search);
			completeOAuth(code, state);
		}
	})();

	function updateProgressStep(title, nodeId, pct, desc) {
		$('#crawlsage-onboarding-status-title').text(title);
		$('#crawlsage-onboarding-progress-fill').css('width', pct);
		$('#crawlsage-onboarding-status-desc').text(desc);
	}
});
