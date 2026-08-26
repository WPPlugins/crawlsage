jQuery(document).ready(function ($) {
	var config = window.crawlsageSettings;
	var appOrigin = new URL(config.appBaseUrl, window.location.href).origin;
	var authWindow = null;
	var oauthState = '';
	var oauthCompleted = false;

	function completeOAuth(code, state, ackSource, ackOrigin) {
		if (oauthCompleted || !code || !state || state !== oauthState) return;
		oauthCompleted = true;
		$.ajax({
			url: config.restBaseUrl + '/crawlsage/v1/auth/callback',
			method: 'POST',
			beforeSend: function (xhr) { xhr.setRequestHeader('X-WP-Nonce', config.restNonce); },
			contentType: 'application/json',
			data: JSON.stringify({ code: code, state: state })
		}).done(function () {
			try {
				if (ackSource && typeof ackSource.postMessage === 'function' && ackOrigin) {
					ackSource.postMessage({ status: 'received', state: state }, ackOrigin);
				}
			} catch (ackError) {
				console.warn('[CrawlSage OAuth] Could not acknowledge completed callback', ackError);
			}
			window.location.reload();
		}).fail(function (xhr) {
			oauthCompleted = false;
			var response = xhr && xhr.responseJSON ? xhr.responseJSON : {};
			var responseData = response.data || response;
			alert(responseData.message || 'Authorization failed.');
		});
	}

	function handleOAuthMessage(event) {
		if (event.origin !== appOrigin || (authWindow && event.source !== authWindow) || oauthCompleted) return;
		if (!event.data || typeof event.data !== 'object') return;
		if (event.data.status === 'success' && typeof event.data.code === 'string' && event.data.code && event.data.state === oauthState) {
			completeOAuth(event.data.code, event.data.state, event.source, event.origin);
		}
	}

	window.addEventListener('message', handleOAuthMessage);

	$('#crawlsage-settings-popup-auth-btn').on('click', function (e) {
		e.preventDefault();
		oauthCompleted = false;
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
		}).fail(function () {
			if (authWindow) authWindow.close();
			alert('Unable to start authorization.');
		});
	});

	$('#crawlsage-disconnect-form').on('submit', function () {
		return window.confirm('Are you sure you want to disconnect this site?');
	});

	$(document).on('click', '.crawlsage-copy-diagnostics-btn', function () {
		var diagnostics = $(this).attr('data-diagnostics') || '';
		if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
			navigator.clipboard.writeText(diagnostics);
		}
		alert('Diagnostic Bundle copied to OS clipboard!');
	});

	$(document).on('click', '.crawlsage-health-action', function () {
		alert($(this).attr('data-message') || 'Action completed.');
		window.location.reload();
	});
});
