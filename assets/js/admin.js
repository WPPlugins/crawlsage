(function ($) {
	'use strict';

	$(function () {
		$(document).on('change', '#crawlsage-per-page', function () {
			this.form.submit();
		});

		var $connectButton = $('#crawlsage-connect-button');
		var $connectStatus = $('#crawlsage-status-message');
		var $discoverButton = $('#crawlsage-discover-urls-button, #crawlsage-refresh-discovery-button, .crawlsage-refresh-discovery');
		var $discoverStatus = $('#crawlsage-discovery-status-message, #crawlsage-discovery-toast');
		var $rollbackButtons = $('.crawlsage-rollback-button');

		function autoDismiss($target) {
			window.setTimeout(function () {
				$target.fadeOut(180, function () {
					$target.removeClass('success error warning').text('').show();
				});
			}, 4500);
		}

		function showNotice($target, type, message) {
			if (!$target || !$target.length) {
				return;
			}
			$target.removeClass('success error warning').addClass(type).text(message).show();
			autoDismiss($target);
		}

		function setLoading($button, loadingText) {
			if (!$button || !$button.length) {
				return;
			}
			if (!$button.data('default-text')) {
				$button.data('default-text', $.trim($button.text()));
			}
			$button.prop('disabled', true).addClass('is-loading').text(loadingText);
		}

		function clearLoading($button) {
			if (!$button || !$button.length) {
				return;
			}
			var defaultText = $button.data('default-text');
			$button.prop('disabled', false).removeClass('is-loading').text(defaultText || $.trim($button.text()));
		}

		function copyToClipboard(value) {
			if (window.navigator && window.navigator.clipboard && window.navigator.clipboard.writeText) {
				return window.navigator.clipboard.writeText(value).catch(function () {
					return copyToClipboardFallback(value);
				});
			}

			return copyToClipboardFallback(value);
		}

		function copyToClipboardFallback(value) {
			return new Promise(function (resolve, reject) {
				var textarea = document.createElement('textarea');
				textarea.value = value;
				textarea.setAttribute('readonly', 'readonly');
				textarea.style.position = 'fixed';
				textarea.style.top = '-9999px';
				textarea.style.left = '-9999px';
				document.body.appendChild(textarea);
				textarea.select();
				textarea.setSelectionRange(0, textarea.value.length);

				try {
					if (document.execCommand('copy')) {
						resolve();
					} else {
						reject(new Error('Copy command failed.'));
					}
				} catch (error) {
					reject(error);
				} finally {
					document.body.removeChild(textarea);
				}
			});
		}

		$(document).on('click', '.crawlsage-copy-button', function (event) {
			event.preventDefault();

			var $button = $(this);
			var value = String($button.data('copy') || '');
			if (!value) {
				return;
			}

			var defaultLabel = String($button.data('label-copy') || $button.text());
			var copiedLabel = String($button.data('label-copied') || crawlsageConnector.strings.copied || 'Copied');

			copyToClipboard(value)
				.then(function () {
					$button.text(copiedLabel);
					window.setTimeout(function () {
						$button.text(defaultLabel);
					}, 1200);
				})
				.catch(function () {
					var $code = $button.siblings('.crawlsage-code').first();
					if ($code.length) {
						window.prompt('Copy Site ID', $code.attr('title') || value);
					}
				});
		});

		// ─── Connection State Machine Manager ───────────────────────────────────────
		window.crawlsageConnectionState = (window.crawlsageConnector && window.crawlsageConnector.connection_state) || 'NOT_CONNECTED';

		window.crawlsageSetConnectionState = function (state, data) {
			data = data || {};
			window.crawlsageConnectionState = state;

			var $statusBadge = $('#crawlsage-status-badge-connection, .crawlsage-status-badge-connection');
			var $stateText = $('#crawlsage-info-connection-state');
			var $siteIdText = $('#crawlsage-info-site-id');
			var $connectedInfoSection = $('#crawlsage-connected-info-section');
			var $emailText = $('#crawlsage-info-connected-email');
			var $creditsText = $('#crawlsage-info-credits');
			var $connectedAtText = $('#crawlsage-info-connected-at');
			var $dangerZone = $('#crawlsage-danger-zone-card');
			var $idleState = $('#crawlsage-state-idle');
			var $disconnectBtn = $('#crawlsage-disconnect-btn');

			if (state === 'CONNECTED') {
				if ($statusBadge.length) {
					$statusBadge.removeClass('crawlsage-status-disconnected').addClass('crawlsage-status-connected').text('Connected');
				}
				if ($stateText.length) {
					$stateText.text('Active');
				}
				if (data.site_id && $siteIdText.length) {
					var sId = String(data.site_id);
					var shortId = sId.length > 18 ? (sId.substring(0, 10) + '...' + sId.substring(sId.length - 6)) : sId;
					$siteIdText.text(shortId).attr('title', sId);
				}
				if (data.email !== undefined && $emailText.length) {
					$emailText.text(data.email || '—');
				}
				if (data.credits !== undefined && $creditsText.length) {
					var creditsNum = parseInt(data.credits, 10) || 0;
					$creditsText.text(creditsNum.toLocaleString() + ' Credits' + (data.plan ? ' ' + String(data.plan) : ''));
				}
				if (data.connected_at !== undefined && $connectedAtText.length) {
					$connectedAtText.text(data.connected_at || 'Never');
				}
				if ($connectedInfoSection.length) {
					$connectedInfoSection.show();
				}
				if ($dangerZone.length) {
					$dangerZone.show();
				}
				if ($idleState.length) {
					$idleState.show();
				}
				if ($disconnectBtn.length) {
					$disconnectBtn.prop('disabled', false).text('Disconnect Site');
				}
			} else if (state === 'NOT_CONNECTED') {
				if ($statusBadge.length) {
					$statusBadge.removeClass('crawlsage-status-connected').addClass('crawlsage-status-disconnected').text('Disconnected');
				}
				if ($stateText.length) {
					$stateText.text('Offline / Unlinked');
				}
				if ($siteIdText.length) {
					$siteIdText.text('Not Available');
				}
				if ($emailText.length) {
					$emailText.text('Not Connected');
				}
				if ($creditsText.length) {
					$creditsText.css({ color: 'var(--crawlsage-muted)', fontWeight: 'normal' }).text('Not Connected');
				}
				if ($connectedAtText.length) {
					$connectedAtText.text('Never');
				}
				if ($dangerZone.length) {
					$dangerZone.show();
				}
			} else if (state === 'CONNECTING') {
			} else if (state === 'DISCONNECTING') {
				if ($disconnectBtn.length) {
					$disconnectBtn.prop('disabled', true).text((crawlsageConnector.strings && crawlsageConnector.strings.disconnecting) || 'Disconnecting...');
				}
			}
		};

		$(document).on('submit', '#crawlsage-disconnect-form', function (e) {
			e.preventDefault();

			var confirmMsg = (crawlsageConnector.strings && crawlsageConnector.strings.disconnect_confirm) || 'Are you sure you want to disconnect this site? This will clear all connection settings.';
			if (!window.confirm(confirmMsg)) {
				return false;
			}

			var $status = $('#crawlsage-status-message');
			window.crawlsageSetConnectionState('DISCONNECTING');

			$.ajax({
				url: crawlsageConnector.ajax_url,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'crawlsage_disconnect_site',
					nonce: crawlsageConnector.disconnect_nonce || $('#crawlsage_disconnect_nonce').val()
				}
			})
				.done(function (response) {
					if (response && response.success) {
						window.crawlsageSetConnectionState('NOT_CONNECTED');
						if ($status.length) {
							$status.removeClass('error warning').addClass('success').text(response.data.message || 'Website disconnected successfully. All credentials cleared.').show();
						}
					} else {
						window.crawlsageSetConnectionState('CONNECTED');
						var msg = (response && response.data && response.data.message) ? response.data.message : 'Disconnection failed.';
						if ($status.length) {
							$status.removeClass('success warning').addClass('error').text(msg).show();
						}
					}
				})
				.fail(function (xhr) {
					window.crawlsageSetConnectionState('CONNECTED');
					var msg = 'Disconnection failed.';
					if (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
						msg = xhr.responseJSON.data.message;
					}
					if ($status.length) {
						$status.removeClass('success warning').addClass('error').text(msg).show();
					}
				});
		});

		if ($discoverButton.length) {
			$discoverButton.on('click', function (event) {
				event.preventDefault();

				$discoverStatus.removeClass('success error warning').text('');
				setLoading($discoverButton, crawlsageConnector.strings.discovering);

				$.ajax({
					url: crawlsageConnector.ajax_url,
					type: 'POST',
					dataType: 'json',
					data: {
						action: 'crawlsage_discover_urls',
						nonce: crawlsageConnector.discover_nonce
					}
				})
					.done(function (response) {
						if (response && response.success) {
							showNotice($discoverStatus, 'success', response.data.message || 'URL discovery completed.');
							window.setTimeout(function () {
								window.location.reload();
							}, 1200);
							return;
						}

						var message = response && response.data && response.data.message ? response.data.message : 'URL discovery failed.';
						showNotice($discoverStatus, 'error', message);
						clearLoading($discoverButton);
					})
					.fail(function (xhr) {
						var message = 'URL discovery failed.';
						if (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
							message = xhr.responseJSON.data.message;
						}
						showNotice($discoverStatus, 'error', message);
						clearLoading($discoverButton);
					});
			});
		}

		if ($rollbackButtons.length) {
			$rollbackButtons.on('click', function (event) {
				event.preventDefault();
				var $button = $(this);
				var fixId = String($button.data('fix-id') || '');
				if (!fixId) {
					return;
				}

				if (!window.confirm(crawlsageConnector.strings.rollback_confirm || 'Are you sure you want to rollback this change?')) {
					return;
				}

				setLoading($button, crawlsageConnector.strings.rollbacking || 'Rolling back...');

				$.ajax({
					url: crawlsageConnector.ajax_url,
					type: 'POST',
					dataType: 'json',
					data: {
						action: 'crawlsage_rollback_fix',
						nonce: crawlsageConnector.rollback_nonce,
						fix_id: fixId
					}
				})
					.done(function (response) {
						if (response && response.success) {
							window.location.reload();
							return;
						}
						var message = response && response.data && response.data.message ? response.data.message : 'Rollback failed.';
						window.alert(message);
						clearLoading($button);
					})
					.fail(function (xhr) {
						var message = 'Rollback failed.';
						if (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
							message = xhr.responseJSON.data.message;
						}
						window.alert(message);
						clearLoading($button);
					});
			});
		}
	});
})(jQuery);
