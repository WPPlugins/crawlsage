jQuery(document).ready(function($) {
	var auditId = window.crawlsageAuditProgress.auditId;
	var isRunning = true;

	function log(msg) {
		var $log = $('#crawlsage-log-area');
		$log.val($log.val() + msg + '\n');
		$log.scrollTop($log[0].scrollHeight);
	}

	function processNext() {
		if (!isRunning) return;

		$.ajax({
			url: window.crawlsageAuditProgress.statusUrl + encodeURIComponent(auditId),
			method: 'GET',
			beforeSend: function(xhr) {
				xhr.setRequestHeader('X-WP-Nonce', window.crawlsageAuditProgress.nonce);
			}
		}).done(function(res) {
			if (!res || !res.success) {
				isRunning = false;
				var errText = (res && res.message) ? res.message : window.crawlsageAuditProgress.messages.statusFailed;
				$('#crawlsage-status-badge').text('Error').removeClass('cs-badge-brand').addClass('cs-badge-danger');
				log('[ERROR] ' + errText);
				return;
			}

			$('#crawlsage-progress-bar-fill').css('width', res.percent + '%');
			$('#crawlsage-progress-percent-text').text(res.percent + '%');
			$('#crawlsage-progress-fraction').text(res.processed + ' / ' + res.total);
			$('#crawlsage-current-step').text(res.current_step || window.crawlsageAuditProgress.messages.processing);
			if (res.current_url) {
				$('#crawlsage-current-url').text(res.current_url);
			}

			fetchLogs();

			var isFinished = (res.status === 'completed') || (res.status === 'done') || (res.status === 'finished') || (res.percent >= 100);

			if (isFinished) {
				isRunning = false;
				$('#crawlsage-progress-bar-fill').css('width', '100%');
				$('#crawlsage-progress-percent-text').text('100%');
				$('#crawlsage-status-badge').text('Completed').removeClass('cs-badge-brand').addClass('cs-badge-success');
				$('#crawlsage-cancel-job').hide();
				$('#crawlsage-finish-btn').show();
				log('\n*** AI SEO Audit Completed Successfully! ***');
			} else if (res.status === 'cancelled' || res.status === 'canceled') {
				isRunning = false;
				$('#crawlsage-status-badge').text('Cancelled').removeClass('cs-badge-brand').addClass('cs-badge-danger');
				$('#crawlsage-cancel-job').hide();
				log('\n*** Audit Job Cancelled ***');
			} else if (res.status === 'failed') {
				isRunning = false;
				$('#crawlsage-status-badge').text('Failed').removeClass('cs-badge-brand').addClass('cs-badge-danger');
				$('#crawlsage-cancel-job').hide();
				log('\n*** AI SEO Audit Failed ***');
			} else {
				setTimeout(processNext, 1200);
			}
		}).fail(function(err) {
			isRunning = false;
			var msg = (err.responseJSON && err.responseJSON.message) ? err.responseJSON.message : 'Server error encountered during scan.';
			log('[ERROR] ' + msg);
			$('#crawlsage-status-badge').text('Failed').removeClass('cs-badge-brand').addClass('cs-badge-danger');
			$('#crawlsage-cancel-job').hide();
		});
	}

	function fetchLogs() {
		$.ajax({
			url: window.crawlsageAuditProgress.progressUrl + encodeURIComponent(auditId),
			method: 'GET',
			beforeSend: function(xhr) {
				xhr.setRequestHeader('X-WP-Nonce', window.crawlsageAuditProgress.nonce);
			}
		}).done(function(res) {
			if (res.success && res.logs) {
				var logLines = res.logs;
				if (logLines.indexOf('[\n') === 0 || logLines.indexOf('[') === 0) {
					var firstNL = logLines.indexOf('\n');
					if (firstNL !== -1) logLines = logLines.substring(firstNL + 1);
				}
				$('#crawlsage-log-area').val(logLines);
				var textarea = $('#crawlsage-log-area')[0];
				textarea.scrollTop = textarea.scrollHeight;
			}
		});
	}

	$('#crawlsage-cancel-job').on('click', function(e) {
		e.preventDefault();
		if (!confirm('Are you sure you want to cancel this audit job?')) return;
		isRunning = false;
		var $btn = $(this);
		$btn.prop('disabled', true).text('Cancelling...');

		$.ajax({
			url: window.crawlsageAuditProgress.cancelUrl,
			method: 'POST',
			beforeSend: function(xhr) {
				xhr.setRequestHeader('X-WP-Nonce', window.crawlsageAuditProgress.nonce);
			},
			data: JSON.stringify({ audit_id: auditId, job_id: auditId }),
			contentType: 'application/json'
		}).done(function() {
			isRunning = false;
			$btn.hide();
			$('#crawlsage-status-badge').text('Cancelled').removeClass('cs-badge-brand').addClass('cs-badge-danger');
			log('\n*** Audit Run Cancelled by User ***');
		}).fail(function() {
			isRunning = false;
			$btn.hide();
			$('#crawlsage-status-badge').text('Cancelled').removeClass('cs-badge-brand').addClass('cs-badge-danger');
			log('\n*** Audit Run Cancelled ***');
		});
	});

	fetchLogs();
	setTimeout(processNext, 400);
});
