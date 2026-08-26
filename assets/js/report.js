jQuery(document).ready(function ($) {
	$(document).on('click', '.cs-report-row', function (e) {
		if ($(e.target).closest('a, button').length) return;
		var detailUrl = $(this).attr('data-detail-url');
		if (detailUrl) window.location.href = detailUrl;
	});
	$(document).on('click', '.cs-report-delete-link', function (e) {
		e.preventDefault();
		e.stopPropagation();
		crawlsageDeleteReport($(this).attr('data-audit-id'), this);
	});
	$(document).on('mouseenter', '.cs-report-row', function () { $(this).css('background', '#f8fafc'); });
	$(document).on('mouseleave', '.cs-report-row', function () { $(this).css('background', '#fff'); });
	$(document).on('mouseenter', '.cs-report-view-link', function () { $(this).css('background', '#f1f5f9'); });
	$(document).on('mouseleave', '.cs-report-view-link', function () { $(this).css('background', 'transparent'); });
	$(document).on('mouseenter', '.cs-report-delete-link', function () { $(this).css('background', '#fee2e2'); });
	$(document).on('mouseleave', '.cs-report-delete-link', function () { $(this).css('background', 'transparent'); });

	var reportUrlParams = new URLSearchParams(window.location.search);
	var pageSize = parseInt(reportUrlParams.get('per_page') || '10', 10) || 10;
	var currentPage = Math.max(1, parseInt(reportUrlParams.get('p') || '1', 10) || 1);
	var $rows = $('.cs-report-row');
	var allowedPageSizes = [5, 10, 20, 50, 100];
	if (allowedPageSizes.indexOf(pageSize) === -1) pageSize = 10;
	$('#cs-report-page-size').val(String(pageSize));
	$('#cs-report-search-input').val(reportUrlParams.get('q') || '');

	var rawTypeParam = (reportUrlParams.get('audit_type') || reportUrlParams.get('type') || 'all').toLowerCase();
	if (rawTypeParam === 'single') rawTypeParam = 'single-audit';
	if (rawTypeParam === 'full') rawTypeParam = 'full-audit';
	if (rawTypeParam === 'optimization') rawTypeParam = 'single-optimization';
	$('#cs-report-type-select').val(rawTypeParam);

	var rawStatusParam = (reportUrlParams.get('status') || 'all').toLowerCase();
	$('#cs-report-status-select').val(rawStatusParam);

	function updateResetVisibility() {
		var hasActiveFilter = Boolean(
			($('#cs-report-search-input').val() || '').trim() ||
			($('#cs-report-type-select').val() || 'all') !== 'all' ||
			($('#cs-report-status-select').val() || 'all') !== 'all'
		);
		$('#cs-report-reset-filters').toggle(hasActiveFilter);
	}

	function syncReportUrl() {
		var nextUrl = new URL(window.location.href);
		nextUrl.searchParams.set('p', String(currentPage));
		nextUrl.searchParams.set('per_page', String(pageSize));
		var query = ($('#cs-report-search-input').val() || '').trim();
		var type = $('#cs-report-type-select').val() || 'all';
		var status = $('#cs-report-status-select').val() || 'all';
		if (query) nextUrl.searchParams.set('q', query); else nextUrl.searchParams.delete('q');
		if (type !== 'all') nextUrl.searchParams.set('audit_type', type); else nextUrl.searchParams.delete('audit_type');
		if (status !== 'all') nextUrl.searchParams.set('status', status); else nextUrl.searchParams.delete('status');
		nextUrl.searchParams.delete('date_from');
		nextUrl.searchParams.delete('date_to');
		window.history.replaceState({}, '', nextUrl.toString());
	}

	function getPageRange(current, total) {
		var delta = 2, range = [], result = [], last;
		for (var i = 1; i <= total; i++) {
			if (i === 1 || i === total || (i >= current - delta && i <= current + delta)) {
				range.push(i);
			}
		}
		range.forEach(function (i) {
			if (last) {
				if (i - last === 2) result.push(last + 1);
				else if (i - last !== 1) result.push('…');
			}
			result.push(i);
			last = i;
		});
		return result;
	}

	function renderPagination() {
		var searchQuery = ($('#cs-report-search-input').val() || '').toLowerCase().trim();
		var typeFilter = ($('#cs-report-type-select').val() || 'all').toLowerCase();
		var statusFilter = ($('#cs-report-status-select').val() || 'all').toLowerCase();

		var $filteredRows = $rows.filter(function () {
			var $row = $(this);
			var text = $row.text().toLowerCase();
			var matchesSearch = !searchQuery || text.indexOf(searchQuery) !== -1;

			var rowType = ($row.attr('data-audit-type') || '').toLowerCase();
			var matchesType = true;
			if (typeFilter !== 'all' && typeFilter !== '') {
				if (typeFilter === 'single-audit' || typeFilter === 'single') {
					matchesType = (rowType === 'single-audit' || rowType === 'seo' || rowType === 'single_audit');
				} else if (typeFilter === 'full-audit' || typeFilter === 'full') {
					matchesType = (rowType === 'full-audit' || rowType === 'full_audit');
				} else if (typeFilter === 'single-optimization') {
					matchesType = (rowType === 'single-optimization' || rowType === 'single_optimization');
				} else if (typeFilter === 'full-optimization') {
					matchesType = (rowType === 'full-optimization' || rowType === 'full_optimization');
				} else if (typeFilter === 'selected-pages') {
					matchesType = (rowType === 'selected-pages' || rowType === 'selected-page' || rowType === 'selected_pages');
				} else {
					matchesType = (rowType === typeFilter);
				}
			}

			var rowStatus = ($row.attr('data-audit-status') || '').toLowerCase();
			var matchesStatus = true;
			if (statusFilter !== 'all' && statusFilter !== '') {
				if (statusFilter === 'cancelled' || statusFilter === 'canceled') {
					matchesStatus = (rowStatus === 'cancelled' || rowStatus === 'canceled');
				} else {
					matchesStatus = (rowStatus === statusFilter);
				}
			}

			return matchesSearch && matchesType && matchesStatus;
		});

		var filteredCount = $filteredRows.length;
		var totalPages = Math.ceil(filteredCount / pageSize) || 1;
		if (currentPage > totalPages) currentPage = totalPages;
		if (currentPage < 1) currentPage = 1;

		$rows.hide();
		$('#cs-no-filter-match-row').remove();

		var start = 0;
		var end = 0;
		if (filteredCount === 0) {
			var isFiltering = Boolean(
				($('#cs-report-search-input').val() || '').trim() ||
				($('#cs-report-type-select').val() || 'all') !== 'all' ||
				($('#cs-report-status-select').val() || 'all') !== 'all'
			);
			var msg = isFiltering
				? 'No audit reports match your current filters. Try adjusting or resetting your filter criteria.'
				: 'No reports are available yet. Run your first audit to generate a report.';
			var emptyRowHtml = '<tr id="cs-no-filter-match-row">' +
				'<td colspan="8" style="padding:60px 20px; text-align:center; color:#64748b; font-size:13px;">' +
				'<div style="display:flex; flex-direction:column; align-items:center; justify-content:center; gap:8px;">' +
				'<svg style="width:36px; height:36px; color:#94a3b8;" fill="none" stroke="currentColor" viewBox="0 0 24 24">' +
				'<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />' +
				'</svg>' +
				'<span style="font-weight:600; color:#334155; font-size:14px;">' + (isFiltering ? 'No Matching Reports' : 'No Reports Yet') + '</span>' +
				'<span style="font-size:12px; color:#64748b; max-width:400px; line-height:1.5;">' + msg + '</span>' +
				'</div>' +
				'</td>' +
				'</tr>';
			$('#cs-reports-tbody').append(emptyRowHtml);
		} else {
			start = (currentPage - 1) * pageSize;
			end = Math.min(start + pageSize, filteredCount);
			$filteredRows.slice(start, end).show();
		}

		$('#cs-report-total-num').text(filteredCount);
		$('#cs-report-start-num').text(filteredCount > 0 ? (start + 1) : 0);
		$('#cs-report-end-num').text(filteredCount > 0 ? end : 0);

		var $controls = $('#cs-report-pagin-controls').empty();
		var btnBase = 'padding:2px 8px; border:1px solid #cbd5e1; border-radius:5px; font-size:11px; height:22px; display:inline-flex; align-items:center; justify-content:center; min-width:22px; box-sizing:border-box; line-height:1;';

		var $prev = $('<span style="' + btnBase + ' background:#f8fafc; color:#475569; cursor:pointer;">‹</span>');
		if (currentPage <= 1) {
			$prev.css({ 'opacity': '0.4', 'cursor': 'not-allowed', 'pointer-events': 'none' });
		} else {
			$prev.on('click', function () { currentPage--; syncReportUrl(); renderPagination(); });
		}
		$controls.append($prev);

		var pages = getPageRange(currentPage, totalPages);
		pages.forEach(function (p) {
			if (p === '…') {
				$controls.append($('<span style="font-size:11px;color:#94a3b8;padding:0 2px;display:inline-flex;align-items:center;height:22px;">…</span>'));
			} else {
				(function (pageNum) {
					var isCurrent = (pageNum === currentPage);
					var s = isCurrent
						? btnBase + 'background:#4f46e5;color:#fff;font-weight:700;border-color:#4f46e5;cursor:default;'
						: btnBase + 'background:#f8fafc;color:#334155;cursor:pointer;';
					var $pageBtn = $('<span style="' + s + '">' + pageNum + '</span>');
					if (!isCurrent) {
						$pageBtn.on('click', function () { currentPage = pageNum; syncReportUrl(); renderPagination(); });
					}
					$controls.append($pageBtn);
				})(p);
			}
		});

		var $next = $('<span style="' + btnBase + ' background:#f8fafc; color:#475569; cursor:pointer;">›</span>');
		if (currentPage >= totalPages) {
			$next.css({ 'opacity': '0.4', 'cursor': 'not-allowed', 'pointer-events': 'none' });
		} else {
			$next.on('click', function () { currentPage++; syncReportUrl(); renderPagination(); });
		}
		$controls.append($next);
	}

	$('#cs-report-search-input, #cs-report-type-select, #cs-report-status-select').on('input change', function () {
		updateResetVisibility();
	});

	$('#cs-report-apply-filters').on('click', function () {
		currentPage = 1;
		syncReportUrl();
		renderPagination();
	});

	$('#cs-report-search-input').on('keydown', function (e) {
		if (e.key === 'Enter') {
			e.preventDefault();
			$('#cs-report-apply-filters').trigger('click');
		}
	});

	$('#cs-report-page-size').on('change', function () {
		pageSize = parseInt($(this).val(), 10) || 20;
		currentPage = 1;
		syncReportUrl();
		renderPagination();
	});

	syncReportUrl();
	updateResetVisibility();
	renderPagination();
});

function crawlsageDeleteReport(auditId, btnEl) {
	if (!confirm('Are you sure you want to delete this audit report?')) return;
	var $tr = jQuery(btnEl).closest('tr');
	$tr.css('opacity', '0.4');

	jQuery.ajax({
		url: window.crawlsageReport.deleteUrl + auditId,
		method: 'DELETE',
		beforeSend: function (xhr) {
			xhr.setRequestHeader('X-WP-Nonce', window.crawlsageReport.nonce);
		},
		success: function (res) {
			$tr.fadeOut(300, function () {
				$tr.remove();

				// Decrement total count and update pagination footer text dynamically
				var $totalEl = jQuery('#cs-report-total-num');
				var currentTotal = parseInt($totalEl.text() || '0', 10);
				var newTotal = Math.max(0, currentTotal - 1);
				$totalEl.text(String(newTotal));

				var remainingRows = jQuery('.cs-report-row:visible').length;
				var $endEl = jQuery('#cs-report-end-num');
				if ($endEl.length) {
					$endEl.text(String(remainingRows));
				}

				if (remainingRows === 0) {
					jQuery('#cs-reports-tbody').html('<tr><td colspan="8" style="padding:40px 16px; text-align:center; color:#64748b; font-size:12px;">No reports are available yet. Run your first audit to generate a report.</td></tr>');
				}
			});
		},
		error: function (err) {
			alert('Failed to delete audit: ' + (err.responseJSON ? err.responseJSON.message : 'Error'));
			$tr.css('opacity', '1');
		}
	});
}
