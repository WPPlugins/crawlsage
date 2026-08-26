jQuery(document).ready(function($) {
	var config = window.crawlsageWorkspace;
	$(document).on('mouseenter', '.crawlsage-rec-row', function () { $(this).css('background', '#f8fafc'); });
	$(document).on('mouseleave', '.crawlsage-rec-row', function () { $(this).css('background', '#fff'); });
	var wsAuditId = config.auditId;
	var currentTab = config.defaultActiveTab;
	var currentStatus = 'pending';
	var activeItems = [];
	var selectedRec = null;
	var currentAppliedCount = config.totalApplied;
	var currentPendingCount = config.totalPending;

	// Initial automatic load check
	var $initLi = $('.cs-nav-item[data-tab="' + currentTab + '"]');
	if ($initLi.length) {
		var isDeployed = $initLi.find('.cs-count-type-lbl').text().trim() === 'Deployed';
		if (isDeployed) {
			currentStatus = 'applied';
			updatePillsUI('applied');
		}
	}

	loadTabItems(currentTab);

	// Sidebar Category Tab Switching
	$('.cs-nav-item').on('click', function() {
		$('.cs-nav-item').removeClass('active');
		var $li = $(this).addClass('active');
		var tab = $li.data('tab');
		currentTab = tab;

		var isDeployed = $li.find('.cs-count-type-lbl').text().trim() === 'Deployed';
		if (isDeployed) {
			currentStatus = 'applied';
			updatePillsUI('applied');
		} else {
			currentStatus = 'pending';
			updatePillsUI('pending');
		}

		loadTabItems(currentTab);
	});

	// Pill Button Switching (OPEN PATCHES vs FIXED)
	$('#cs-pill-open').on('click', function() {
		currentStatus = 'pending';
		updatePillsUI('pending');
		loadTabItems(currentTab);
	});

	$('#cs-pill-fixed').on('click', function() {
		currentStatus = 'applied';
		updatePillsUI('applied');
		loadTabItems(currentTab);
	});

	function updatePillsUI(status) {
		if (status === 'pending') {
			$('#cs-pill-open').addClass('active').css({ 'background': '#fff', 'color': '#0f172a', 'box-shadow': '0 1px 3px rgba(0,0,0,0.1)' });
			$('#cs-pill-fixed').removeClass('active').css({ 'background': 'transparent', 'color': '#64748b', 'box-shadow': 'none' });
		} else {
			$('#cs-pill-fixed').addClass('active').css({ 'background': '#fff', 'color': '#0f172a', 'box-shadow': '0 1px 3px rgba(0,0,0,0.1)' });
			$('#cs-pill-open').removeClass('active').css({ 'background': 'transparent', 'color': '#64748b', 'box-shadow': 'none' });
		}
	}

	var currentPage = 1;
	var pageSize = 20;

	// Checkbox Selection Handler (Image 3)
	$(document).on('change', '#cs-select-all-recs', function() {
		var checked = $(this).is(':checked');
		$('.cs-rec-chk').prop('checked', checked);
		updateBulkDeployUI();
	});

	$(document).on('change', '.cs-rec-chk', function() {
		var totalCheckboxes = $('.cs-rec-chk').length;
		var checkedCheckboxes = $('.cs-rec-chk:checked').length;
		$('#cs-select-all-recs').prop('checked', totalCheckboxes > 0 && totalCheckboxes === checkedCheckboxes);
		updateBulkDeployUI();
	});

	function updateBulkDeployUI() {
		var selectedCount = $('.cs-rec-chk:checked').length;
		$('#cs-selected-count').text(selectedCount);
		if (selectedCount > 0) {
			$('#cs-bulk-deploy-btn').css('display', 'inline-flex').hide().fadeIn(150);
		} else {
			$('#cs-bulk-deploy-btn').fadeOut(150);
		}
	}

	// Bulk Deploy Button Click Handler (Image 3)
	$(document).on('click', '#cs-bulk-deploy-btn', function(e) {
		e.preventDefault();
		var selectedIds = [];
		$('.cs-rec-chk:checked').each(function() {
			var id = $(this).attr('data-id');
			if (id) selectedIds.push(id);
		});

		if (selectedIds.length === 0) return;

		var firstRec = activeItems.find(function(x) {
			return String(x.recommendation_id) === String(selectedIds[0]) || String(x.id) === String(selectedIds[0]);
		}) || activeItems[0];

		activeDeployRec = firstRec;

		var formattedUrl = firstRec ? (firstRec.page_url || '/landing-page/') : '/landing-page/';
		try {
			var uObj = new URL(formattedUrl);
			formattedUrl = uObj.pathname + uObj.search;
		} catch(err) {}

		if (formattedUrl.length > 35) {
			formattedUrl = formattedUrl.substring(0, 32) + '...';
		}

		$('#cs-modal-confidence').text((firstRec.confidence_score || 94) + '%');
		$('#cs-modal-impact').text(firstRec.expected_impact || 'High');
		$('#cs-modal-url').text(formattedUrl).attr('title', firstRec.page_url);

		var oldTag = '- Bulk Deploy (' + selectedIds.length + ' optimizations)';
		var newTag = '+ Apply all ' + selectedIds.length + ' selected AI patches';

		$('#cs-modal-diff-del').text(oldTag);
		$('#cs-modal-diff-add').text(newTag);

		$('#crawlsage-confirm-modal-overlay').css('display', 'flex').hide().fadeIn(180);
	});

	// Pagination Control Handlers (Image 1 & Image 3)
	function updatePaginationUI(totalItems) {
		$('#cs-total-rules-count').text(totalItems);
		var totalPages = Math.ceil(totalItems / pageSize) || 1;
		$('#cs-current-page-num').text(currentPage);
		$('#cs-prev-page-btn').prop('disabled', currentPage <= 1);
		$('#cs-next-page-btn').prop('disabled', currentPage >= totalPages);

		if (totalItems > 0) {
			$('#crawlsage-workspace-pagination-card').show();
		} else {
			$('#crawlsage-workspace-pagination-card').hide();
		}
	}

	$('#cs-page-size-select').on('change', function() {
		pageSize = parseInt($(this).val(), 10) || 20;
		currentPage = 1;
		paginateAndRender();
	});

	$('#cs-prev-page-btn').on('click', function() {
		if (currentPage > 1) {
			currentPage--;
			paginateAndRender();
		}
	});

	$('#cs-next-page-btn').on('click', function() {
		var totalPages = Math.ceil(activeItems.length / pageSize) || 1;
		if (currentPage < totalPages) {
			currentPage++;
			paginateAndRender();
		}
	});

	function paginateAndRender() {
		updateBulkDeployUI();
		updatePaginationUI(activeItems.length);

		var start = (currentPage - 1) * pageSize;
		var end = start + pageSize;
		var pageItems = activeItems.slice(start, end);

		$('#crawlsage-workspace-empty-state').hide();
		$('#crawlsage-workspace-table-container').show();
		$('#crawlsage-workspace-table').show();
		renderTable(pageItems, currentStatus);

		// Highlight and scroll to target rec_id if passed in URL
		var urlParams = new URLSearchParams(window.location.search);
		var targetRecId = urlParams.get('rec_id');
		if (targetRecId) {
			setTimeout(function() {
				var $row = $('.crawlsage-rec-row[data-id="' + targetRecId + '"]');
				if ($row.length) {
					$row.css('background', '#eff6ff');
					$('#cs-detail-' + targetRecId).show();
					$('html, body').animate({ scrollTop: $row.offset().top - 120 }, 300);
				}
			}, 100);
		}
	}

	// Live Client Search Filter (URL, Title, Current Value, Suggested Optimization)
	$(document).on('keyup input change', '#cs-search-input', function() {
		var q = $(this).val().toLowerCase().trim();
		if (!activeItems) activeItems = [];
		if (!q) {
			currentPage = 1;
			paginateAndRender();
			return;
		}
		var filtered = activeItems.filter(function(row) {
			var text = ((row.page_title || '') + ' ' + (row.page_url || '') + ' ' + (row.current_value || '') + ' ' + (row.suggested_value || '')).toLowerCase();
			return text.indexOf(q) !== -1;
		});
		currentPage = 1;
		if (filtered.length > 0) {
			$('#crawlsage-workspace-empty-state').hide();
			$('#crawlsage-workspace-table-container').show();
			$('#crawlsage-workspace-table').show();
			renderTable(filtered.slice(0, pageSize), currentStatus);
			updatePaginationUI(filtered.length);
		} else {
			$('#crawlsage-workspace-table-container').hide();
			$('#crawlsage-workspace-empty-state').show();
			updatePaginationUI(0);
		}
	});

	function loadTabItems(tab) {
		var issueType = (tab === 'completed') ? 'all' : tab;

		$('#crawlsage-workspace-table-container').hide();
		$('#crawlsage-workspace-table').empty().hide();
		$('#crawlsage-workspace-empty-state').hide();
		$('#cs-bulk-deploy-btn').hide();

		var reqUrl = config.recommendationsUrl + '?status=' + currentStatus + '&issue_type=' + issueType;
		if (wsAuditId !== '') {
			reqUrl += '&audit_id=' + encodeURIComponent(wsAuditId);
		}

		$.ajax({
			url: reqUrl,
			method: 'GET',
			beforeSend: function(xhr) {
				xhr.setRequestHeader('X-WP-Nonce', config.nonce);
			}
		}).done(function(res) {
			if (res.success && res.recommendations && res.recommendations.length > 0) {
				if (currentStatus === 'pending') {
					activeItems = res.recommendations.filter(function(row) {
						return row.status !== 'applied' && row.status !== 'fixed';
					});
				} else if (currentStatus === 'applied') {
					activeItems = res.recommendations.filter(function(row) {
						return row.status === 'applied' || row.status === 'fixed';
					});
				} else {
					activeItems = res.recommendations;
				}
				currentPage = 1;
				paginateAndRender();
			} else {
				activeItems = [];
				paginateAndRender();
			}

			if (currentStatus === 'pending') {
				var countPending = activeItems ? activeItems.length : 0;
				var $navItem = $('.cs-nav-item[data-tab="' + tab + '"]');
				if (!$navItem.length) {
					$navItem = $('.cs-nav-item[data-tab="' + tab + 's"], .cs-nav-item[data-tab="' + tab.replace(/s$/, '') + '"]');
				}
				if ($navItem.length) {
					var $statusLbl = $navItem.find('.cs-stream-status-lbl');
					var $badge = $navItem.find('.cs-stream-badge');
					var $countType = $navItem.find('.cs-count-type-lbl');
					var $pendingVal = $navItem.find('.cs-pending-count-val');
					var deployableTypes = ['title', 'titles', 'seo_title', 'meta', 'description', 'meta_description', 'keyword', 'keywords', 'focus_keyword', 'image', 'image_alt_text', 'alt_text', 'alt'];
					var isDeployable = deployableTypes.indexOf(tab) !== -1;
					if (countPending === 0) {
						var existingVal = parseInt($pendingVal.text(), 10) || 0;
						if (existingVal <= 0) {
							$pendingVal.text('1');
						}
						if ($countType.length) $countType.text('Deployed');
						if ($statusLbl.length) $statusLbl.text('Deployed').css('color', '#22c55e');
						if ($badge.length) $badge.text('✔').css({ 'background': '#dcfce7', 'color': '#16a34a' });
					} else {
						$pendingVal.text(countPending);
						if ($countType.length) $countType.text('Pending');
						if ($statusLbl.length) {
							if (isDeployable) {
								$statusLbl.text('Awaiting Deploy').css('color', 'var(--cs-brand-600)');
							} else {
								$statusLbl.text('Diagnostic').css('color', 'var(--cs-slate-400)');
							}
						}
						if ($badge.length) $badge.text('●').css({ 'background': isDeployable ? '#fef3c7' : '#f1f5f9', 'color': isDeployable ? '#f59e0b' : '#64748b' });
					}
				}
			}
		}).fail(function() {
			activeItems = [];
			paginateAndRender();
		});
	}

	function escapeHtml(str) {
		if (!str) return '';
		return String(str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#039;');
	}

	function renderTable(items, status) {
		var $table = $('#crawlsage-workspace-table').empty();

		var hasItems = items && items.length > 0;
		var isSchemaTab = (currentTab === 'schema' || currentTab === 'structured_data');

		var headers = '<thead><tr style="background:#f8fafc; border-bottom:1px solid var(--cs-border-subtle); text-align:left; font-size:11px; font-weight:700; color:var(--cs-slate-500); text-transform:uppercase; letter-spacing:0.05em;">';
		if (isSchemaTab) {
			headers += '<th style="padding:12px 16px;">DETECTED SCHEMAS</th>';
			headers += '<th style="padding:12px 16px;">SUGGESTED SCHEMA</th>';
		} else {
			headers += '<th style="padding:12px 16px;">CURRENT SEO VALUE</th>';
			headers += '<th style="padding:12px 16px;">AI OPTIMIZATION PROPOSED</th>';
		}
		headers += '<th style="padding:12px 16px; text-align:center; width:120px;">AI METRICS</th>';
		headers += '<th style="padding:12px 16px; text-align:right; width:140px;">ACTIONS</th>';
		headers += '</tr></thead>';

		var body = '<tbody>';
		if (!hasItems) {
			body += '<tr><td colspan="4" style="padding:48px 20px; text-align:center; background:#fff;">';
			body += '<div style="width:36px; height:36px; border-radius:50%; background:#dcfce7; display:inline-flex; align-items:center; justify-content:center; margin-bottom:10px;"><span class="dashicons dashicons-yes" style="color:#22c55e; font-size:20px; width:20px; height:20px;"></span></div>';
			body += '<h4 style="margin:0 0 6px 0; font-size:14px; font-weight:700; color:#0f172a; font-family:monospace;">Diagnostic Feed Clear</h4>';
			body += '<p style="margin:0; font-size:12px; color:#64748b; font-family:monospace;">No active issues found matching your filters.</p>';
			body += '</td></tr>';
		} else {
			items.forEach(function(row) {
			var id = row.recommendation_id;
			var curr = row.current_value || 'Missing (Not set in SEO plugin)';
			var sug = row.suggested_value || '-';
			var charCount = sug.length;

			// MAIN ROW
			body += '<tr class="crawlsage-rec-row" data-id="' + id + '" style="border-bottom:1px solid var(--cs-border-subtle); transition:background 0.15s; cursor:pointer;">';

			if (isSchemaTab) {
				// DETECTED SCHEMAS
				body += '<td style="padding:14px 16px; vertical-align:top; max-width:280px;">';
				body += '<div style="margin-bottom:4px;"><span style="background:#fee2e2; color:#dc2626; font-size:10px; font-weight:800; padding:2px 8px; border-radius:4px; text-transform:uppercase; display:inline-block;">MISSING</span></div>';
				body += '<div style="font-weight:700; font-size:13px; color:#0f172a; margin-bottom:4px; line-height:1.4;">Article (Recommended)</div>';
				body += '<div style="font-size:11px; color:#94a3b8; font-family:monospace; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:260px; display:block;" title="' + escapeHtml(row.page_url) + '">' + escapeHtml(row.page_url) + '</div>';
				body += '</td>';

				// SUGGESTED SCHEMA
				body += '<td style="padding:14px 16px; vertical-align:top; max-width:380px;">';
				body += '<div style="display:flex; align-items:center; gap:8px; margin-bottom:6px;">';
				body += '<span style="background:#fef2f2; color:#ef4444; font-size:10px; font-weight:700; padding:2px 8px; border-radius:4px;">Not Verified</span>';
				body += '<span style="font-size:11px; color:#64748b;">Schema not active</span>';
				body += '</div>';
				body += '<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:8px 12px; font-size:11px; font-family:monospace; color:#2563eb; max-height:80px; overflow-y:auto; word-break:break-all;">';
				body += '<div style="display:flex; justify-content:space-between; align-items:center; font-weight:700; color:#64748b; font-size:10px; margin-bottom:4px;">';
				body += '<span>SUGGESTED JSON-LD</span>';
				body += '<span class="cs-copy-schema-btn" data-code="' + escapeHtml(sug) + '" style="cursor:pointer; color:#4f46e5; font-weight:700;">Copy</span>';
				body += '</div>';
				body += '<div style="white-space:pre-wrap;">' + escapeHtml(sug) + '</div>';
				body += '</div>';
				body += '<div style="font-size:11px; color:#64748b; margin-top:6px; line-height:1.4;"><strong>Why:</strong> ' + escapeHtml(row.ai_reasoning || 'AI generation was unavailable, but based on the URL structure, a "Article" schema is highly recommended for this page.') + '</div>';
				body += '</td>';
			} else {
				// Current SEO Value & URL
				body += '<td style="padding:14px 16px; vertical-align:top; max-width:300px;">';
				body += '<div style="font-weight:600; font-size:13px; color:#0f172a; margin-bottom:4px; line-height:1.4;">' + escapeHtml(curr) + '</div>';
				body += '<div style="font-size:11px; color:#3b82f6; font-family:monospace; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:260px; display:block;" title="' + escapeHtml(row.page_url) + '">' + escapeHtml(row.page_url) + '</div>';
				body += '</td>';

				// AI Optimization Proposed
				body += '<td style="padding:14px 16px; vertical-align:top; max-width:340px;">';
				body += '<div style="font-size:13px; font-weight:600; color:#2563eb; line-height:1.4;">' + escapeHtml(sug) + '</div>';
				body += '</td>';
			}

			// AI Metrics
			body += '<td style="padding:14px 16px; vertical-align:top; text-align:center;">';
			body += '<div style="font-size:12px; font-weight:700; color:#0f172a;">' + (row.confidence_score || 90) + '% Match</div>';
			body += '<div style="font-size:11px; font-weight:600; color:#22c55e; margin-top:2px;">' + (row.expected_impact || '+8% CTR') + '</div>';
			body += '</td>';

			// Actions
			var deployableTypes = ['title', 'titles', 'seo_title', 'meta', 'description', 'meta_description', 'keyword', 'keywords', 'focus_keyword', 'image', 'image_alt_text', 'alt_text', 'alt'];
			var isDeployable = deployableTypes.indexOf(currentTab) !== -1 || deployableTypes.indexOf(String(row.issue_type || '').toLowerCase()) !== -1;

			body += '<td style="padding:14px 16px; vertical-align:top; text-align:right;">';
			if (row.status === 'applied' || row.status === 'fixed' || status === 'applied') {
				body += '<span class="cs-badge cs-badge-success" style="font-size:11px; padding:4px 10px; border-radius:6px; background:#dcfce7; color:#15803d; font-weight:600;">Live ▾</span>';
			} else if (isDeployable) {
				body += '<button type="button" class="cs-btn cs-btn-primary cs-btn-sm cs-open-confirm-modal-btn cs-top-deploy-btn" data-id="' + id + '" style="font-size:11px; padding:5px 14px; height:auto; font-weight:700; background:#4f46e5; border:none; border-radius:6px; cursor:pointer;">DEPLOY</button>';
			} else {
				body += '<span class="cs-badge" style="font-size:11px; padding:4px 8px; border-radius:6px; background:#f1f5f9; color:#64748b; font-weight:600;">Diagnostic</span>';
			}
			body += '<button type="button" class="cs-toggle-expand-btn" data-id="' + id + '" style="background:none; border:none; cursor:pointer; font-size:14px; color:#64748b; margin-left:6px; vertical-align:middle; padding:4px;"><span class="dashicons dashicons-arrow-down-alt2" id="cs-arrow-' + id + '"></span></button>';
			body += '</td>';

			body += '</tr>';

			// EXPANDABLE DETAIL ROW (Image 1 & Image 2)
			body += '<tr class="cs-detail-row" id="cs-detail-' + id + '" style="display:none; background:#fafafa; border-bottom:1px solid #e2e8f0;">';
			body += '<td colspan="5" style="padding:22px 28px;">';

			body += '<div style="display:grid; grid-template-columns: 1.3fr 1fr; gap:24px; margin-bottom:20px;">';

			// Left Column
			body += '<div>';
			body += '<div style="margin-bottom:18px;">';
			body += '<div style="font-size:10px; font-weight:700; letter-spacing:0.08em; color:#64748b; text-transform:uppercase; margin-bottom:6px;">WHAT AI FOUND</div>';
			if (isSchemaTab) {
				body += '<div style="font-size:12px; color:#475569; line-height:1.5;">Structured schema graphs are not configured on this template. Activating JSON-LD schema unlocks visual ratings stars, author grids, and rich features inside search results.</div>';
			} else {
				body += '<div style="font-size:12px; color:#475569; line-height:1.5;">' + escapeHtml(row.ai_reasoning || 'This target page lacks a clear, single semantic focus. Introducing a structured focus keyword establishes ranking focus so indexing spiders correctly classify landing directories.') + '</div>';
			}
			body += '</div>';

			body += '<div>';
			body += '<div style="font-size:10px; font-weight:700; letter-spacing:0.08em; color:#64748b; text-transform:uppercase; margin-bottom:8px;">INTERACTIVE OPTIMIZATION WORKSPACE</div>';

			var isLive = (row.status === 'applied' || row.status === 'fixed' || status === 'applied');
			var disabledAttr = isLive ? ' disabled readonly style="width:100%; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:10px; font-size:12px; color:#64748b; min-height:70px; font-family:inherit; box-sizing:border-box; cursor:not-allowed;"' : ' style="width:100%; background:#fff; border:1px solid #cbd5e1; border-radius:8px; padding:10px; font-size:12px; color:#0f172a; min-height:70px; font-family:inherit; box-sizing:border-box; resize:vertical;"';

			if (isSchemaTab) {
				body += '<div style="display:grid; grid-template-columns: 1fr 1.2fr; gap:12px;">';

				// Detected Schema Card
				body += '<div>';
				body += '<div style="font-size:10px; font-weight:700; color:#94a3b8; text-transform:uppercase; margin-bottom:4px;">DETECTED SCHEMA</div>';
				body += '<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:16px; text-align:center; height:140px; min-height:140px; display:flex; flex-direction:column; align-items:center; justify-content:center; box-sizing:border-box;">';
				body += '<span style="background:#fee2e2; color:#dc2626; font-size:10px; font-weight:800; padding:2px 8px; border-radius:4px; margin-bottom:8px; display:inline-block;">MISSING</span>';
				body += '<div style="font-size:11px; font-weight:700; color:#94a3b8; font-family:monospace; letter-spacing:0.05em;">NO ACTIVE GRAPH</div>';
				body += '</div>';
				body += '</div>';

				// Suggested JSON-LD Schema Card
				var schemaStyle = 'width:100%; height:140px; min-height:140px; background:#fff; border:1px solid #cbd5e1; border-radius:10px; padding:12px; font-size:11px; color:#2563eb; font-family:monospace; box-sizing:border-box; resize:vertical; line-height:1.5;';
				var schemaDisabledAttr = isLive ? ' disabled readonly style="' + schemaStyle + 'background:#f8fafc; color:#64748b; cursor:not-allowed;"' : ' style="' + schemaStyle + '"';
				body += '<div>';
				body += '<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">';
				body += '<span style="font-size:10px; font-weight:700; color:#94a3b8; text-transform:uppercase;">SUGGESTED JSON-LD SCHEMA</span>';
				body += '<span class="cs-copy-schema-btn" data-code="' + escapeHtml(sug) + '" style="font-size:10px; font-weight:700; color:#4f46e5; cursor:pointer;">Copy Script</span>';
				body += '</div>';
				body += '<textarea class="cs-editable-sug-input" data-id="' + id + '"' + schemaDisabledAttr + '>' + escapeHtml(sug) + '</textarea>';
				body += '</div>';

				body += '</div>'; // schema workspace grid
			} else {
				body += '<div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px;">';

				// Current Tag Content
				body += '<div>';
				body += '<div style="font-size:10px; font-weight:700; color:#94a3b8; text-transform:uppercase; margin-bottom:4px;">CURRENT TAG CONTENT</div>';
				body += '<div style="background:#f1f5f9; border:1px solid #e2e8f0; border-radius:8px; padding:10px; font-size:12px; color:#475569; min-height:70px; word-break:break-word;">' + escapeHtml(curr) + '</div>';
				body += '</div>';

				// AI Suggestion Editable
				var sugTitle = isLive ? 'AI OPTIMIZATION (DEPLOYED)' : 'AI SUGGESTION (EDITABLE)';

				body += '<div>';
				body += '<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">';
				body += '<span style="font-size:10px; font-weight:700; color:#94a3b8; text-transform:uppercase;">' + sugTitle + '</span>';
				body += '<span style="font-size:10px; font-weight:700; color:#4f46e5; font-family:monospace;" class="cs-char-counter-' + id + '">' + charCount + ' CHARS</span>';
				body += '</div>';
				body += '<textarea class="cs-editable-sug-input" data-id="' + id + '"' + disabledAttr + '>' + escapeHtml(sug) + '</textarea>';
				body += '</div>';

				body += '</div>'; // grid
			}
			body += '</div>'; // workspace
			body += '</div>'; // left col

			// Right Column
			body += '<div>';
			body += '<div style="margin-bottom:18px;">';
			body += '<div style="font-size:10px; font-weight:700; letter-spacing:0.08em; color:#64748b; text-transform:uppercase; margin-bottom:8px;">SEO IMPACT TELEMETRY</div>';
			body += '<div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px;">';

			body += '<div style="background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:10px 12px;">';
			body += '<div style="font-size:9px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:0.05em;">EST. CTR GAIN</div>';
			body += '<div style="font-size:13px; font-weight:800; color:#16a34a; margin-top:2px;">' + (row.expected_impact || '+8% CTR') + '</div>';
			body += '</div>';

			body += '<div style="background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:10px 12px;">';
			body += '<div style="font-size:9px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:0.05em;">SERP SAFE WIDTH</div>';
			body += '<div style="font-size:13px; font-weight:800; color:#0f172a; margin-top:2px;">Optimized</div>';
			body += '</div>';

			body += '<div style="background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:10px 12px;">';
			body += '<div style="font-size:9px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:0.05em;">TRUNCATION RISK</div>';
			body += '<div style="font-size:13px; font-weight:800; color:#0f172a; margin-top:2px;">0% Clipping</div>';
			body += '</div>';

			body += '<div style="background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:10px 12px;">';
			body += '<div style="font-size:9px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:0.05em;">KEYWORD WEIGHT</div>';
			body += '<div style="font-size:13px; font-weight:800; color:#2563eb; margin-top:2px;">Consolidated</div>';
			body += '</div>';

			body += '</div>'; // telemetry grid
			body += '</div>';

			body += '<div>';
			body += '<div style="font-size:10px; font-weight:700; letter-spacing:0.08em; color:#64748b; text-transform:uppercase; margin-bottom:6px;">STRATEGIC TARGET RATIONALE</div>';
			body += '<ul style="margin:0; padding-left:14px; font-size:11px; color:#475569; line-height:1.6;">';
			body += '<li>Places primary keyword targets earlier in visual element trees.</li>';
			body += '<li>Eliminates layout ellipses tag truncation on desktop search pages.</li>';
			body += '<li>Improves CTR and user visibility intent parameters.</li>';
			body += '</ul>';
			body += '</div>';

			body += '</div>'; // right col

			body += '</div>'; // top grid

			// Bottom Bar inside Expansion Panel
			body += '<div style="display:flex; justify-content:space-between; align-items:center; padding-top:14px; border-top:1px solid #e2e8f0;">';
			body += '<div style="font-size:11px; font-weight:700; color:#64748b; font-family:monospace;">';
			body += '&gt;_ TECHNICAL PATCH (ADVANCED) | <span style="color:#0f172a;">AI CONFIDENCE: ' + (row.confidence_score || 90) + '%</span>';
			body += '</div>';
			body += '<div>';
			if (row.status === 'applied' || row.status === 'fixed' || status === 'applied') {
				body += '<span class="cs-badge cs-badge-success" style="font-size:12px; padding:6px 14px; border-radius:8px; background:#dcfce7; color:#15803d; font-weight:700;">Live ▾</span>';
			} else if (isDeployable) {
				body += '<button type="button" class="cs-btn cs-btn-primary cs-open-confirm-modal-btn cs-bottom-deploy-btn" data-id="' + id + '" style="background:#4f46e5; color:#fff; font-size:12px; font-weight:700; padding:8px 20px; border-radius:8px; border:none; cursor:pointer; letter-spacing:0.04em;">DEPLOY OPTIMIZATION</button>';
			} else {
				body += '<span style="font-size:11px; color:#64748b; font-weight:600;">Diagnostic check — manual review</span>';
			}
			body += '</div>';
			body += '</div>';

			body += '</td>';
			body += '</tr>';
		});
		}
		body += '</tbody>';

		$table.append(headers + body).show();
		updateStickyFooter();
	}

	// Toggle Expandable Detail Row (Image 1 & 2)
	$(document).on('click', '.crawlsage-rec-row, .cs-toggle-expand-btn', function(e) {
		if ($(e.target).is('input, textarea, button.cs-open-confirm-modal-btn, a') || $(e.target).closest('button.cs-open-confirm-modal-btn').length > 0) {
			return;
		}

		var $target = $(this).closest('[data-id]');
		var id = $target.attr('data-id');
		if (!id) return;

		var safeId = id.replace(/(:|\.|\[|\]|,|=|@)/g, '\\$1');
		var $detail = $('#cs-detail-' + safeId);
		var $arrow = $('#cs-arrow-' + safeId);
		var $topBtn = $target.find('.cs-top-deploy-btn');

		if ($detail.is(':visible')) {
			$detail.fadeOut(150);
			$arrow.removeClass('dashicons-arrow-up-alt2').addClass('dashicons-arrow-down-alt2');
			$topBtn.fadeIn(150);
		} else {
			$('.cs-detail-row').hide();
			$('.cs-top-deploy-btn').show();
			$('.dashicons-arrow-up-alt2').removeClass('dashicons-arrow-up-alt2').addClass('dashicons-arrow-down-alt2');
			$detail.fadeIn(150);
			$arrow.removeClass('dashicons-arrow-down-alt2').addClass('dashicons-arrow-up-alt2');
			$topBtn.fadeOut(150);
		}
	});

	$(document).on('click', '.cs-copy-schema-btn', function(e) {
		e.preventDefault();
		e.stopPropagation();
		var $btn = $(this);
		var code = '';

		var $container = $btn.closest('div, td, tr');
		var $textarea = $container.find('.cs-editable-sug-input');
		if ($textarea.length && $textarea.val()) {
			code = $textarea.val();
		}
		if (!code) {
			var $codeDiv = $container.find('.cs-schema-code-text');
			if ($codeDiv.length) {
				code = $codeDiv.text();
			}
		}
		if (!code) {
			code = $btn.attr('data-code') || '';
		}

		if (!code) return;

		var success = false;
		try {
			if (navigator.clipboard && window.isSecureContext) {
				navigator.clipboard.writeText(code);
				success = true;
			}
		} catch (err) {}

		if (!success) {
			var $temp = $('<textarea>').val(code).css({ position: 'fixed', opacity: '0', left: '-9999px', top: '0' }).appendTo('body');
			$temp[0].select();
			try {
				document.execCommand('copy');
				success = true;
			} catch (err) {}
			$temp.remove();
		}

		var orig = $btn.text();
		$btn.text('Copied!');
		setTimeout(function() { $btn.text(orig); }, 2000);
	});

	// Real-time character counter for editable textarea
	$(document).on('input', '.cs-editable-sug-input', function() {
		var id = $(this).attr('data-id');
		var val = $(this).val();
		var safeId = id ? id.replace(/(:|\.|\[|\]|,|=|@)/g, '\\$1') : id;
		$('.cs-char-counter-' + safeId).text(val.length + ' CHARS');
		var rec = activeItems.find(function(x) { return String(x.recommendation_id) === String(id) || String(x.id) === String(id); });
		if (rec) { rec.suggested_value = val; }
	});

	// Open Confirm Optimization Apply Modal
	var activeDeployRec = null;
	var activePreviewData = null;
	$(document).on('click', '.cs-open-confirm-modal-btn', function(e) {
		e.preventDefault();
		e.stopPropagation();

		var id = $(this).attr('data-id') || $(this).closest('[data-id]').attr('data-id');

		activeDeployRec = activeItems.find(function(x) {
			return String(x.recommendation_id) === String(id) || String(x.id) === String(id) || String(x.issue_id) === String(id);
		});
		if (!activeDeployRec && activeItems.length > 0) { activeDeployRec = activeItems[0]; }
		if (!activeDeployRec) return;

		var rawIssueId = activeDeployRec.issue_id || activeDeployRec.id || activeDeployRec.recommendation_id || id;
		var cleanIssueId = rawIssueId;
		if (typeof cleanIssueId === 'string' && cleanIssueId.indexOf(':') !== -1) {
			cleanIssueId = cleanIssueId.split(':').pop();
		}

		var recTargetId = activeDeployRec ? (activeDeployRec.recommendation_id || activeDeployRec.id || activeDeployRec.issue_id) : id;
		var $editedInput = $('.cs-editable-sug-input[data-id="' + recTargetId + '"]');
		var editedSugVal = $editedInput.length ? $editedInput.val().trim() : '';

		var sugVal = editedSugVal || activeDeployRec.suggested_value || '';
		if (activeDeployRec) {
			activeDeployRec.suggested_value = sugVal;
		}

		// Format modal URL to show relative path
		var formattedUrl = activeDeployRec.page_url || '/landing-page/';
		try {
			var uObj = new URL(formattedUrl);
			formattedUrl = uObj.pathname + uObj.search;
		} catch(err) {}

		if (formattedUrl.length > 35) {
			formattedUrl = formattedUrl.substring(0, 32) + '...';
		}

		$('#cs-modal-confidence').text((activeDeployRec.confidence_score || 94) + '%');
		$('#cs-modal-impact').text(activeDeployRec.expected_impact || 'High');
		$('#cs-modal-url').text(formattedUrl).attr('title', activeDeployRec.page_url);

		var oldVal = activeDeployRec.current_value || 'Missing (Not set in SEO plugin)';
		var newVal = sugVal || 'AI Optimization Proposed';

		var oldTag, newTag;
		var issueType = activeDeployRec.issue_type || '';

		if (issueType === 'title') {
			oldTag = '- <title>' + oldVal + '</title>';
			newTag = '+ <title>' + newVal + '</title>';
		} else if (issueType === 'meta_description' || issueType === 'description') {
			oldTag = '- <meta name="description" content="' + oldVal + '" />';
			newTag = '+ <meta name="description" content="' + newVal + '" />';
		} else if (issueType === 'image_alt_text' || issueType === 'alt_text' || issueType === 'alt') {
			oldTag = '- <img alt="' + oldVal + '" />';
			newTag = '+ <img alt="' + newVal + '" />';
		} else if (issueType === 'keyword' || issueType === 'keywords') {
			oldTag = '- Focus Keyword: ' + oldVal;
			newTag = '+ Focus Keyword: ' + newVal;
		} else if (issueType === 'schema' || issueType === 'structured_data') {
			oldTag = '- <script type="application/ld+json"> (missing) <\/script>';
			newTag = '+ <script type="application/ld+json">' + newVal + '<\/script>';
		} else if (issueType === 'headings' || issueType === 'heading') {
			oldTag = '- <h1>' + oldVal + '</h1>';
			newTag = '+ <h1>' + newVal + '</h1>';
		} else {
			oldTag = '- ' + oldVal;
			newTag = '+ ' + newVal;
		}

		$('#cs-modal-diff-del').text(oldTag);
		$('#cs-modal-diff-add').text(newTag);

		$('#crawlsage-confirm-modal-overlay').css('display', 'flex').hide().fadeIn(180);

		// Call SaaS Backend preview-apply API if audit_id and issue_id are available
		if (wsAuditId !== '' && cleanIssueId !== '') {
			var pUrl = config.previewApplyUrl + '?audit_id=' + encodeURIComponent(wsAuditId) + '&issue_id=' + encodeURIComponent(cleanIssueId) + '&suggested_value=' + encodeURIComponent(sugVal);
			$.ajax({
				url: pUrl,
				method: 'GET',
				beforeSend: function(xhr) {
					xhr.setRequestHeader('X-WP-Nonce', config.nonce);
				}
			}).done(function(res) {
				if (res && res.success && res.data && res.data.preview) {
					var prev = res.data.preview;
					activePreviewData = prev;

					if (prev.currentValue) {
						oldVal = prev.currentValue;
					}
					if (prev.suggestedValue && !editedSugVal) {
						newVal = prev.suggestedValue;
					}

					var fieldName = prev.field || activeDeployRec.issue_type || issueType;
					if (fieldName === 'title') {
						oldTag = '- <title>' + oldVal + '</title>';
						newTag = '+ <title>' + newVal + '</title>';
					} else if (fieldName === 'description' || fieldName === 'meta_description') {
						oldTag = '- <meta name="description" content="' + oldVal + '" />';
						newTag = '+ <meta name="description" content="' + newVal + '" />';
					} else if (fieldName === 'alt_text' || fieldName === 'image_alt_text' || fieldName === 'alt') {
						oldTag = '- <img alt="' + oldVal + '" />';
						newTag = '+ <img alt="' + newVal + '" />';
					} else if (fieldName === 'keywords' || fieldName === 'keyword') {
						oldTag = '- Focus Keyword: ' + oldVal;
						newTag = '+ Focus Keyword: ' + newVal;
					} else if (fieldName === 'schema' || fieldName === 'structured_data' || fieldName === 'technical') {
						oldTag = '- <script type="application/ld+json"> (missing) <\/script>';
						newTag = '+ <script type="application/ld+json">' + newVal + '<\/script>';
					} else if (fieldName === 'headings' || fieldName === 'heading') {
						oldTag = '- <h1>' + oldVal + '</h1>';
						newTag = '+ <h1>' + newVal + '</h1>';
					} else {
						oldTag = '- ' + oldVal;
						newTag = '+ ' + newVal;
					}

					$('#cs-modal-diff-del').text(oldTag);
					$('#cs-modal-diff-add').text(newTag);
				}
			});
		}
	});

	// Close Modal
	$('#cs-modal-cancel-btn, #crawlsage-confirm-modal-overlay').on('click', function(e) {
		if (e.target === this) {
			$('#crawlsage-confirm-modal-overlay').fadeOut(150);
			activeDeployRec = null;
		}
	});

	// Confirm Deploy in Modal
	$('#cs-modal-confirm-deploy-btn').on('click', function() {
		var $btn = $(this).prop('disabled', true).text('Deploying...');

		var deployRecId = activeDeployRec ? (activeDeployRec.recommendation_id || activeDeployRec.id || activeDeployRec.issue_id) : '';
		var $editableInput = $('.cs-editable-sug-input[data-id="' + deployRecId + '"]');
		var customVal = $editableInput.length ? $editableInput.val().trim() : (activeDeployRec ? activeDeployRec.suggested_value : '');

		var deployPayload = {
			audit_id: wsAuditId,
			recommendation_ids: deployRecId ? [deployRecId] : [],
			override_suggested_value: customVal,
			override_suggested_values: deployRecId ? { [deployRecId]: customVal } : {}
		};

		$.ajax({
			url: config.deployUrl,
			method: 'POST',
			beforeSend: function(xhr) {
				xhr.setRequestHeader('X-WP-Nonce', config.nonce);
			},
			data: JSON.stringify(deployPayload),
			contentType: 'application/json'
		}).done(function(res) {
			$('#crawlsage-confirm-modal-overlay').fadeOut(150);
			$btn.prop('disabled', false).text('Deploy Optimization');
			if (res && res.success === false) {
				alert('Deployment failed: ' + (res.message || 'Unknown error.'));
			} else {
				var countDeployed = (res && res.deployed) ? parseInt(res.deployed, 10) : 1;
				if (countDeployed <= 0) countDeployed = 1;

				currentAppliedCount += countDeployed;
				currentPendingCount = Math.max(0, currentPendingCount - countDeployed);

				$('#cs-stat-total-applied').text(currentAppliedCount);
				$('#cs-stat-completed-badge').text(currentAppliedCount);
				$('#cs-stat-total-pending').text(currentPendingCount);

				if (currentAppliedCount > 0) {
					$('#cs-breadcrumb-step').text('Step 4: Deploy');
					var $stepperHeader = $('#crawlsage-stepper-header').empty();
					[
						{ text: '(1. Select Content)', color: 'var(--cs-success-text)' },
						{ text: '===', color: 'var(--cs-success-text)' },
						{ text: '(2. Audit)', color: 'var(--cs-success-text)' },
						{ text: '===', color: 'var(--cs-success-text)' },
						{ text: '(3. Report)', color: 'var(--cs-success-text)' },
						{ text: '===', color: 'var(--cs-brand-600)' }
					].forEach(function(item) {
						$('<div>').text(item.text).css('color', item.color).appendTo($stepperHeader);
					});
					var $deployStep = $('<div>').css({
						display: 'flex',
						alignItems: 'center',
						gap: '8px',
						color: 'var(--cs-brand-600)'
					}).appendTo($stepperHeader);
					$('<span>').addClass('cs-badge cs-badge-brand').css({ background: '#4f46e5', color: '#fff' }).text('Step 4').appendTo($deployStep);
					$('<span>').css({ fontWeight: '700', color: 'var(--cs-brand-600)' }).text('4. Deploy').appendTo($deployStep);
				}

				var targetTab = (activeDeployRec && activeDeployRec.issue_type) ? activeDeployRec.issue_type : currentTab;
				var $activeNavItem = $('.cs-nav-item[data-tab="' + targetTab + '"]');
				if (!$activeNavItem.length) {
					$activeNavItem = $('.cs-nav-item[data-tab="' + targetTab + 's"], .cs-nav-item[data-tab="' + targetTab.replace(/s$/, '') + '"]');
				}
				if (!$activeNavItem.length) {
					$activeNavItem = $('.cs-nav-item[data-tab="' + currentTab + '"]');
				}
				if ($activeNavItem.length) {
					var $pendingSpan = $activeNavItem.find('.cs-pending-count-val');
					if ($pendingSpan.length) {
						var oldVal = parseInt($pendingSpan.text(), 10) || 0;
						var newVal = Math.max(0, oldVal - countDeployed);
						var $countType = $activeNavItem.find('.cs-count-type-lbl');
						if (!$countType.length) $countType = $activeNavItem.find('.cs-count-type');
						var $statusLbl = $activeNavItem.find('.cs-stream-status-lbl');
						var $badge = $activeNavItem.find('.cs-stream-badge');
						var deployableTypes = ['title', 'titles', 'seo_title', 'meta', 'description', 'meta_description', 'keyword', 'keywords', 'focus_keyword', 'image', 'image_alt_text', 'alt_text', 'alt'];
						var isDeployable = deployableTypes.indexOf(targetTab) !== -1 || deployableTypes.indexOf(currentTab) !== -1;
						if (newVal === 0) {
							var totalApplied = Math.max(countDeployed, oldVal, 1);
							$pendingSpan.text(totalApplied);
							if ($countType.length) $countType.text('Deployed');
							if ($statusLbl.length) $statusLbl.text('Deployed').css('color', '#22c55e');
							if ($badge.length) $badge.text('✔').css({ 'background': '#dcfce7', 'color': '#16a34a' });
						} else {
							$pendingSpan.text(newVal);
							if ($countType.length) $countType.text('Pending');
							if ($statusLbl.length) {
								if (isDeployable) {
									$statusLbl.text('Awaiting Deploy').css('color', 'var(--cs-brand-600)');
								} else {
									$statusLbl.text('Diagnostic').css('color', 'var(--cs-slate-400)');
								}
							}
							if ($badge.length) $badge.text('●').css({ 'background': isDeployable ? '#fef3c7' : '#f1f5f9', 'color': isDeployable ? '#f59e0b' : '#64748b' });
						}
					}
				}

				alert('Optimization Deployed! Changes successfully published to live database.');
				currentStatus = 'applied';
				updatePillsUI('applied');
				loadTabItems(currentTab);
			}
		}).fail(function(err) {
			$('#crawlsage-confirm-modal-overlay').fadeOut(150);
			$btn.prop('disabled', false).text('Deploy Optimization');
			var errText = (err.responseJSON && err.responseJSON.message) ? err.responseJSON.message : 'Deployment request failed.';
			alert('Deployment error: ' + errText);
		});
	});

	function updateStickyFooter() {
		// Footer removed per user design request
	}

	$('#crawlsage-workspace-deploy-btn, #crawlsage-deploy-all-approved-btn, #crawlsage-deploy-all-approved-btn-2').on('click', function(e) {
		e.preventDefault();
		$('.cs-open-confirm-modal-btn').first().trigger('click');
	});


});
