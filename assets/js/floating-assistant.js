jQuery(document).ready(function($) {
	// Command Palette CMD+K Listener
	$(document).on('keydown', function(e) {
		if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
			e.preventDefault();
			$('#crawlsage-palette-overlay').toggle();
			if ($('#crawlsage-palette-overlay').is(':visible')) {
				$('#crawlsage-palette-input').trigger('focus');
			}
		}
		if (e.key === 'Escape') {
			$('#crawlsage-palette-overlay').hide();
		}
	});

	// Click outside to close palette
	$('#crawlsage-palette-overlay').on('click', function(e) {
		if (e.target === this) {
			$(this).hide();
		}
	});

	// Palette item click redirect
	$(document).on('click', '.crawlsage-palette-item', function() {
		window.location.href = $(this).data('url');
	});
});
