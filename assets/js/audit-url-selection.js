jQuery(document).ready(function ($) {
	var config = window.crawlsageAuditUrlSelection;
	var $bulk = $('#crawlsage-bulk-select');
	var $items = $('.crawlsage-item-checkbox');
	var $selectedCount = $('#crawlsage-selected-count');
	var $estimatedCost = $('#crawlsage-estimated-cost');
	var $startBtn = $('#crawlsage-start-audit-selection');
	var $buyStickyBtn = $('#crawlsage-sticky-buy-credits-btn');
	var $bar = $('#crawlsage-sticky-selection-bar');

	$(document).on('mouseenter', '.crawlsage-item-checkbox', function () { $(this).closest('tr').css('background', '#f8fafc'); });
	$(document).on('mouseleave', '.crawlsage-item-checkbox', function () { $(this).closest('tr').css('background', '#fff'); });
	$('#crawlsage-selection-per-page').on('change', function () {
		window.location.href = config.pageSizeUrl + this.value;
	});
	$('#crawlsage-close-credit-modal').on('click', function () {
		$('#crawlsage-insufficient-credits-modal').css('display', 'none');
	});

	function updateStickyBar() {
		var selected = [];
		var totalCredits = 0;
		$('.crawlsage-item-checkbox:checked').each(function () {
			var idVal = parseInt($(this).attr('data-id') || $(this).data('id'), 10);
			if (idVal) selected.push(idVal);
			var creds = parseFloat($(this).attr('data-credits') || $(this).data('credits')) || 0;
			totalCredits += creds;
		});

		var reqCredits = Math.ceil(totalCredits);
		$selectedCount.text(selected.length);

		if (selected.length === 0) {
			$startBtn.hide();
			$buyStickyBtn.hide();
			$bar.slideUp(180);
			return;
		}

		$estimatedCost.text(reqCredits);
		$buyStickyBtn.hide();
		var label = (selected.length === 1)
			? config.messages.singleStart
			: config.messages.batchStart + ' (' + selected.length + ' ' + config.messages.pagesSelected + ')';
		$startBtn.css('display', 'inline-block').show().prop('disabled', false).css({ 'opacity': '1', 'cursor': 'pointer', 'pointer-events': 'auto' }).text(label);
		$bar.slideDown(180);
	}

	$bulk.on('change', function () {
		$items.prop('checked', $(this).prop('checked'));
		updateStickyBar();
	});

	$items.on('change', updateStickyBar);

	$('#crawlsage-cancel-selection').on('click', function () {
		window.location.href = config.cancelUrl;
	});

	$startBtn.on('click', function (e) {
		e.preventDefault();
		var selectedIds = [];
		var selectedUrls = [];
		var totalCredits = 0;
		$('.crawlsage-item-checkbox:checked').each(function () {
			var idVal = parseInt($(this).attr('data-id') || $(this).data('id'), 10);
			if (idVal) selectedIds.push(idVal);
			var u = $(this).attr('data-url') || $(this).data('url');
			if (u) selectedUrls.push(u);
			var creds = parseFloat($(this).attr('data-credits') || $(this).data('credits')) || 0;
			totalCredits += creds;
		});

		if (selectedIds.length === 0) return;

		var reqCredits = Math.ceil(totalCredits);
		var auditMode = (selectedIds.length === 1) ? 'single-page' : 'selected-pages';
		$startBtn.prop('disabled', true).text(selectedIds.length === 1 ? config.messages.initiatingSingle : config.messages.initiatingSelected);

		$.ajax({
			url: config.startUrl,
			method: 'POST',
			beforeSend: function (xhr) {
				xhr.setRequestHeader('X-WP-Nonce', config.nonce);
			},
			data: JSON.stringify({
				idempotency_key: (window.crypto && window.crypto.randomUUID) ? window.crypto.randomUUID() : ('audit-' + Date.now() + '-' + Math.random().toString(36).slice(2)),
				audit_type: auditMode,
				audit_mode: auditMode,
				target_type: config.targetType,
				target_ids: selectedIds,
				target_urls: selectedUrls
			}),
			contentType: 'application/json'
		}).done(function (res) {
			var auditId = (res && res.audit_id) ? res.audit_id : '';
			if (auditId) {
				window.location.href = config.progressUrl + encodeURIComponent(auditId);
			} else {
				alert(config.messages.startFailed);
				$startBtn.prop('disabled', false).text(config.messages.batchStart);
			}
		}).fail(function (err) {
			var errCode = (err.responseJSON && err.responseJSON.code) ? err.responseJSON.code : '';
			if (errCode === 'INSUFFICIENT_CREDITS' || err.status === 402) {
				$('#crawlsage-credit-error-text').html(config.messages.insufficient);
				$('#crawlsage-insufficient-credits-modal').css('display', 'flex');
			} else {
				var msg = (err.responseJSON && err.responseJSON.message) ? err.responseJSON.message : config.messages.startError;
				alert(msg);
			}
			$startBtn.prop('disabled', false).text(config.messages.batchStart);
		});
	});
});
