(function () {
	'use strict';

	var config = window.mwdAdmin || {};

	function initMetabox() {
		var metabox = document.getElementById('mwd-admin-metabox');
		if (!metabox) {
			return;
		}

		var inputId = document.getElementById('mwdownloads_attachment_id');
		var removeLegacy = document.getElementById('mwdownloads_remove_legacy');
		var cardEl = document.getElementById('mwd-admin-card');
		var emptyEl = document.getElementById('mwd-admin-empty');
		var extEl = document.getElementById('mwd-admin-ext');
		var titleEl = document.getElementById('mwd-admin-title');
		var filenameEl = document.getElementById('mwd-admin-filename');
		var sizeEl = document.getElementById('mwd-admin-size');
		var previewEl = document.getElementById('mwd-preview-file');

		var selectBtn = document.getElementById('mwd-select-file');
		var changeBtn = document.getElementById('mwd-change-file');
		var removeBtn = document.getElementById('mwd-remove-file');

		var mediaFrame = null;

		function showPopulated(attachment) {
			var filename = attachment.filename || '';
			var ext = '';
			if (filename.indexOf('.') !== -1) {
				ext = filename.split('.').pop().toUpperCase();
			} else if (attachment.subtype) {
				ext = String(attachment.subtype).toUpperCase();
			}

			inputId.value = String(attachment.id || 0);
			removeLegacy.value = '0';

			if (extEl) {
				extEl.textContent = ext || 'FILE';
			}
			if (titleEl) {
				titleEl.textContent = attachment.title || filename;
			}
			if (filenameEl) {
				filenameEl.textContent = filename;
			}
			if (sizeEl) {
				if (attachment.filesizeHumanReadable) {
					sizeEl.textContent = attachment.filesizeHumanReadable;
					sizeEl.hidden = false;
				} else {
					sizeEl.textContent = '';
					sizeEl.hidden = true;
				}
			}
			if (previewEl) {
				previewEl.href = attachment.url || '#';
			}

			cardEl.hidden = false;
			emptyEl.hidden = true;
		}

		function showEmpty() {
			inputId.value = '0';
			removeLegacy.value = '1';
			cardEl.hidden = true;
			emptyEl.hidden = false;
		}

		function openMediaModal(event) {
			event.preventDefault();

			if (!window.wp || !window.wp.media) {
				return;
			}

			if (mediaFrame) {
				mediaFrame.open();
				return;
			}

			mediaFrame = window.wp.media({
				title: config.modalTitle || 'Select or Upload File',
				button: {
					text: config.modalButton || 'Use this file'
				},
				multiple: false
			});

			mediaFrame.on('select', function () {
				var selection = mediaFrame.state().get('selection').first();
				if (selection) {
					showPopulated(selection.toJSON());
				}
			});

			mediaFrame.open();
		}

		if (selectBtn) {
			selectBtn.addEventListener('click', openMediaModal);
		}
		if (changeBtn) {
			changeBtn.addEventListener('click', openMediaModal);
		}
		if (removeBtn) {
			removeBtn.addEventListener('click', function (event) {
				event.preventDefault();
				showEmpty();
			});
		}
	}

	function initCopyButtons() {
		var buttons = document.querySelectorAll('.mwd-copy-btn');
		buttons.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var text = btn.getAttribute('data-copy') || '[search_mwdownload]';
				var originalText = btn.textContent;
				var copiedText = btn.getAttribute('data-copied') || config.copiedText || 'Copied!';

				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(text).then(function () {
						btn.textContent = copiedText;
						setTimeout(function () {
							btn.textContent = originalText;
						}, 1600);
					}).catch(function () {});
				}
			});
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		initMetabox();
		initCopyButtons();
	});
})();
