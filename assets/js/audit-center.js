jQuery(document).ready(function ($) {
	$('#crawlsage-refresh-discovery-button').on('click', function (e) {
		e.preventDefault();
		var $btn = $(this);
		$btn.prop('disabled', true).text('Refreshing...');

		$.ajax({
			url: window.crawlsageAuditCenter.discoveryUrl,
			method: 'POST',
			beforeSend: function (xhr) {
				xhr.setRequestHeader('X-WP-Nonce', window.crawlsageAuditCenter.nonce);
			}
		}).done(function (res) {
			window.location.reload();
		}).fail(function (err) {
			$btn.prop('disabled', false).text('Refresh Discovery');
		});
	});

	$('.crawlsage-audit-homepage-btn').on('click', function (e) {
		e.preventDefault();
		var $btn = $(this);
		$btn.prop('disabled', true).text('Launching...');

		$.ajax({
			url: window.crawlsageAuditCenter.startUrl,
			method: 'POST',
			beforeSend: function (xhr) {
				xhr.setRequestHeader('X-WP-Nonce', window.crawlsageAuditCenter.nonce);
			},
			data: JSON.stringify({
				target_type: 'homepage',
				idempotency_key: (window.crypto && window.crypto.randomUUID) ? window.crypto.randomUUID() : ('audit-' + Date.now() + '-' + Math.random().toString(36).slice(2))
			}),
			contentType: 'application/json'
		}).done(function (res) {
			var auditId = res.audit_id || res.job_id || '';
			if (auditId) {
				window.location.href = window.crawlsageAuditCenter.progressUrl + encodeURIComponent(auditId);
			} else {
				alert(window.crawlsageAuditCenter.messages.launchFailed);
				$btn.prop('disabled', false).text('Run Audit');
			}
		}).fail(function (err) {
			var msg = (err.responseJSON && err.responseJSON.message) ? err.responseJSON.message : window.crawlsageAuditCenter.messages.launchError;
			alert(msg);
			$btn.prop('disabled', false).text('Run Audit');
		});
	});
});
