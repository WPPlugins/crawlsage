jQuery(document).ready(function($) {
	$(document).on('mouseenter', '.cs-hist-row', function () { $(this).css('background', '#f8fafc'); });
	$(document).on('mouseleave', '.cs-hist-row', function () { $(this).css('background', '#fff'); });

	var historyUrlParams = new URLSearchParams(window.location.search);
	var currentPage = Math.max(1, parseInt(historyUrlParams.get('p') || '1', 10) || 1);
	var pageSize = parseInt(historyUrlParams.get('per_page') || '20', 10) || 20;
	var allowedPageSizes = [10, 20, 50, 100];
	if (allowedPageSizes.indexOf(pageSize) === -1) pageSize = 20;
	$('#cs-hist-page-size').val(String(pageSize));

	function syncHistoryUrl() {
		var nextUrl = new URL(window.location.href);
		nextUrl.searchParams.set('p', String(currentPage));
		nextUrl.searchParams.set('per_page', String(pageSize));
		var currentSearch = ($('#cs-hist-search').val() || '').trim();
		if (currentSearch) nextUrl.searchParams.set('q', currentSearch);
		else nextUrl.searchParams.delete('q');
		var currentStatus = $('#cs-hist-status').val() || 'all';
		var currentType = $('#cs-hist-type').val() || 'all';
		if (currentStatus !== 'all') nextUrl.searchParams.set('status', currentStatus);
		else nextUrl.searchParams.delete('status');
		if (currentType !== 'all') nextUrl.searchParams.set('fix_type', currentType);
		else nextUrl.searchParams.delete('fix_type');
		window.history.replaceState({}, '', nextUrl.toString());
	}

	function getPageRange(current, total) {
		var delta = 2, range = [], result = [], last;
		for (var i = 1; i <= total; i++) {
			if (i === 1 || i === total || (i >= current - delta && i <= current + delta)) {
				range.push(i);
			}
		}
		range.forEach(function(i) {
			if (last) {
				if (i - last === 2) result.push(last + 1);
				else if (i - last !== 1) result.push('…');
			}
			result.push(i);
			last = i;
		});
		return result;
	}

	function renderDynamicPagination() {
		var $allRows = $('.cs-hist-row');
		var $visibleRows = $allRows;

		var totalItems = $visibleRows.length;
		var totalPages = Math.ceil(totalItems / pageSize) || 1;
		if (currentPage > totalPages) currentPage = totalPages;
		if (currentPage < 1) currentPage = 1;

		var startIdx = (currentPage - 1) * pageSize;
		var endIdx = Math.min(startIdx + pageSize, totalItems);

		$('.cs-hist-row').hide();
		$('.cs-hist-detail-row').hide();
		$visibleRows.each(function(i) {
			if (i >= startIdx && i < endIdx) $(this).show();
			else {
				$(this).hide();
				$('#cs-hist-detail-' + $(this).data('id')).hide();
			}
		});

		$('#cs-hist-start-num').text(totalItems > 0 ? startIdx + 1 : 0);
		$('#cs-hist-end-num').text(endIdx);
		$('#cs-hist-total-num').text(totalItems);

		var $controls = $('#cs-hist-pagination-controls').empty();
		var btnBase = 'padding:2px 8px; border:1px solid #cbd5e1; border-radius:5px; font-size:11px; height:22px; display:inline-flex; align-items:center; justify-content:center; min-width:22px; box-sizing:border-box; line-height:1;';

		var $prev = $('<span style="' + btnBase + ' background:#f8fafc; color:#475569; cursor:pointer;">‹</span>');
		if (currentPage <= 1) $prev.css({'opacity':'0.4','cursor':'not-allowed','pointer-events':'none'});
		else $prev.on('click', function() { currentPage--; syncHistoryUrl(); renderDynamicPagination(); });
		$controls.append($prev);

		getPageRange(currentPage, totalPages).forEach(function(p) {
			if (p === '…') {
				$controls.append($('<span style="font-size:11px;color:#94a3b8;padding:0 2px;display:inline-flex;align-items:center;height:22px;">…</span>'));
			} else {
				(function(n) {
					var isCur = (n === currentPage);
					var s = isCur
						? btnBase + 'background:#4f46e5;color:#fff;font-weight:700;border-color:#4f46e5;cursor:default;'
						: btnBase + 'background:#f8fafc;color:#334155;cursor:pointer;';
					var $b = $('<span style="' + s + '">' + n + '</span>');
					if (!isCur) $b.on('click', function() { currentPage = n; syncHistoryUrl(); renderDynamicPagination(); });
					$controls.append($b);
				})(p);
			}
		});

		var $next = $('<span style="' + btnBase + ' background:#f8fafc; color:#475569; cursor:pointer;">›</span>');
		if (currentPage >= totalPages) $next.css({'opacity':'0.4','cursor':'not-allowed','pointer-events':'none'});
		else $next.on('click', function() { currentPage++; syncHistoryUrl(); renderDynamicPagination(); });
		$controls.append($next);
	}

	$('#cs-hist-page-size').on('change', function() {
		pageSize = parseInt($(this).val()) || 20;
		currentPage = 1;
		syncHistoryUrl();
		renderDynamicPagination();
	});

	syncHistoryUrl();
	renderDynamicPagination();

	// Toggle Inline Changes Detail Row
	$(document).on('click', '.cs-toggle-hist-detail', function(e) {
		e.preventDefault();
		var id = $(this).attr('data-id');
		if (!id) return;
		var detailEl = document.getElementById('cs-hist-detail-' + id);
		var arrowEl = document.getElementById('cs-hist-arrow-' + id);
		if (!detailEl) return;
		var $detail = $(detailEl);
		var $arrow = arrowEl ? $(arrowEl) : null;
		if ($detail.is(':visible')) {
			$detail.fadeOut(150);
			if ($arrow) $arrow.text('▸');
		} else {
			$('.cs-hist-detail-row').hide();
			$('.cs-toggle-hist-detail span').text('▸');
			$detail.fadeIn(150);
			if ($arrow) $arrow.text('▾');
		}
	});

	// Rollback action handler
	$(document).on('click', '.cs-hist-rollback-btn', function(e) {
		e.preventDefault();
		var id = $(this).attr('data-id');
		if (!confirm('Are you sure you want to rollback this change?')) return;
		var $btn = $(this).prop('disabled', true).text('Undoing...');
		$.ajax({
			url: window.crawlsageFixLogs.rollbackUrl,
			method: 'POST',
			beforeSend: function(xhr) {
				xhr.setRequestHeader('X-WP-Nonce', window.crawlsageFixLogs.nonce);
			},
			data: JSON.stringify({ recommendation_id: id, fix_id: id }),
			contentType: 'application/json'
		}).done(function(res) {
			if (res && res.success === false) {
				alert('Rollback failed: ' + (res.message || 'Unknown error'));
				$btn.prop('disabled', false).text('Rollback');
			} else {
				alert('Rollback executed successfully! Original content restored.');
				window.location.reload();
			}
		}).fail(function(err) {
			var errText = (err.responseJSON && err.responseJSON.message) ? err.responseJSON.message : 'Rollback request failed.';
			alert('Rollback failed: ' + errText);
			$btn.prop('disabled', false).text('Rollback');
		});
	});
});
