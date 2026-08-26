jQuery(document).ready(function($) {
	$('#crawlsage-refresh-discovery-button').on('click', function(e) {
		e.preventDefault();
		var $btn = $(this);
		var $toast = $('#crawlsage-discovery-toast');
		$btn.prop('disabled', true).text('Refreshing...');
		if ($toast.length) {
			$toast.text('Scanning website content scope...');
		}

		$.ajax({
			url: window.crawlsageDashboard.ajax_url,
			method: 'POST',
			beforeSend: function(xhr) {
				xhr.setRequestHeader('X-WP-Nonce', window.crawlsageDashboard.nonce);
			}
		}).done(function(res) {
			if ($toast.length) {
				$toast.text('Discovery scan complete! Reloading...');
			}
			window.location.reload();
		}).fail(function(err) {
			$btn.prop('disabled', false).text('Refresh Discovery');
			if ($toast.length) {
				$toast.text('Refresh failed. Please try again.');
			}
		});
	});

	// ── Severity filter tabs ──────────────────────────────
	var $tabs        = $('.cs-rec-tab-btn');
	var $cards       = $('.cs-rec-card');
	var $emptyFilter = $('#cs-rec-empty-filter');

	// Activate ALL tab by default
	$tabs.first().css({ background:'var(--cs-brand-600,#2563eb)', color:'#fff', borderColor:'var(--cs-brand-600,#2563eb)' });

	$tabs.on('click', function() {
		$tabs.each(function() {
			$(this).css({ background:'transparent', color:'', borderColor:'' });
		});
		$(this).css({ background:'var(--cs-brand-600,#2563eb)', color:'#fff', borderColor:'var(--cs-brand-600,#2563eb)' });

		var filter = $(this).data('filter');
		var visibleCount = 0;

		$cards.each(function() {
			var sev = $(this).data('severity');
			if (filter === 'all' || sev === filter) {
				$(this).show();
				visibleCount++;
			} else {
				$(this).hide();
			}
		});

		if (visibleCount === 0) {
			$emptyFilter.show();
		} else {
			$emptyFilter.hide();
		}
	});
});
