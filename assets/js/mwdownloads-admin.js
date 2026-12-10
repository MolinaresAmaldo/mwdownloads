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

	function parseFilename(rawName, extractId) {
		var base = String(rawName || '').replace(/\.[^/.]+$/, '').replace(/[_]+/g, ' ').trim();
		var docId = '';
		if (extractId) {
			var match = base.match(/^([0-9]{4,20})(?:[\s\-]+(.*))?$/);
			if (match) {
				docId = match[1];
			}
		}
		return {
			title: base || rawName,
			docId: docId
		};
	}

	function initBulkUpload() {
		var app = document.getElementById('mwd-bulk-app');
		if (!app) {
			return;
		}

		var dropzone = document.getElementById('mwd-bulk-dropzone');
		var fileInput = document.getElementById('mwd-bulk-file-input');
		var mediaBtn = document.getElementById('mwd-bulk-media-btn');
		var tableWrap = document.getElementById('mwd-bulk-table-wrap');
		var tbody = document.getElementById('mwd-bulk-tbody');
		var publishBtn = document.getElementById('mwd-bulk-publish-btn');
		var clearBtn = document.getElementById('mwd-bulk-clear-btn');
		var extractCheck = document.getElementById('mwd-bulk-extract-id');
		var otpCheck = document.getElementById('mwd-bulk-require-otp');
		var vaultCheck = document.getElementById('mwd-bulk-private-vault');
		var categorySelect = document.getElementById('mwd-bulk-category');
		var expiresInput = document.getElementById('mwd-bulk-expires');
		var passcodeInput = document.getElementById('mwd-bulk-passcode');
		var progressWrap = document.getElementById('mwd-bulk-progress-wrap');
		var progressBar = document.getElementById('mwd-bulk-progress-bar');
		var progressLabel = document.getElementById('mwd-bulk-progress-label');

		var queue = [];
		var uidCounter = 1;
		var multiFrame = null;

		function renderQueue() {
			tbody.textContent = '';
			tableWrap.hidden = queue.length === 0;

			queue.forEach(function (item) {
				var tr = document.createElement('tr');

				var tdFile = document.createElement('td');
				tdFile.textContent = item.filename;
				tr.appendChild(tdFile);

				var tdTitle = document.createElement('td');
				var titleInp = document.createElement('input');
				titleInp.type = 'text';
				titleInp.value = item.title;
				titleInp.disabled = item.status === 'done';
				titleInp.addEventListener('input', function () {
					item.title = titleInp.value;
				});
				tdTitle.appendChild(titleInp);
				tr.appendChild(tdTitle);

				var tdDoc = document.createElement('td');
				var docInp = document.createElement('input');
				docInp.type = 'text';
				docInp.value = item.docId;
				docInp.disabled = item.status === 'done';
				docInp.addEventListener('input', function () {
					item.docId = docInp.value;
				});
				tdDoc.appendChild(docInp);
				tr.appendChild(tdDoc);

				var tdEmail = document.createElement('td');
				var emailInp = document.createElement('input');
				emailInp.type = 'email';
				emailInp.placeholder = 'email@example.com';
				emailInp.value = item.email || '';
				emailInp.disabled = item.status === 'done';
				emailInp.addEventListener('input', function () {
					item.email = emailInp.value;
				});
				tdEmail.appendChild(emailInp);
				tr.appendChild(tdEmail);

				var tdStatus = document.createElement('td');
				var badge = document.createElement('span');
				badge.className = 'mwd-bulk-status' + (item.status === 'done' ? ' is-done' : (item.status === 'error' ? ' is-error' : ''));
				badge.textContent = item.statusText || (config.statusPending || 'Ready');
				tdStatus.appendChild(badge);
				if (item.verifyCode) {
					var codeEl = document.createElement('div');
					var codeTag = document.createElement('code');
					codeTag.textContent = item.verifyCode;
					codeEl.appendChild(codeTag);
					tdStatus.appendChild(codeEl);
				}
				tr.appendChild(tdStatus);

				var tdAction = document.createElement('td');
				if (item.editUrl) {
					var editLink = document.createElement('a');
					editLink.href = item.editUrl;
					editLink.className = 'button button-small';
					editLink.textContent = 'Edit';
					tdAction.appendChild(editLink);
				} else {
					var rmBtn = document.createElement('button');
					rmBtn.type = 'button';
					rmBtn.className = 'button-link-delete';
					rmBtn.textContent = config.removeLabel || 'Remove';
					rmBtn.addEventListener('click', function () {
						queue = queue.filter(function (qItem) { return qItem.uid !== item.uid; });
						renderQueue();
					});
					tdAction.appendChild(rmBtn);
				}
				tr.appendChild(tdAction);

				tbody.appendChild(tr);
			});
		}

		function addFiles(files) {
			var extract = !extractCheck || extractCheck.checked;
			Array.prototype.forEach.call(files, function (file) {
				var parsed = parseFilename(file.name, extract);
				queue.push({
					uid: uidCounter++,
					file: file,
					attachmentId: 0,
					filename: file.name,
					title: parsed.title,
					docId: parsed.docId,
					email: '',
					status: 'pending',
					statusText: config.statusPending || 'Ready',
					verifyCode: '',
					editUrl: ''
				});
			});
			renderQueue();
		}

		if (fileInput) {
			fileInput.addEventListener('change', function () {
				if (fileInput.files && fileInput.files.length > 0) {
					addFiles(fileInput.files);
					fileInput.value = '';
				}
			});
		}

		if (dropzone) {
			['dragenter', 'dragover'].forEach(function (evtName) {
				dropzone.addEventListener(evtName, function (e) {
					e.preventDefault();
					dropzone.classList.add('is-dragover');
				});
			});
			['dragleave', 'drop'].forEach(function (evtName) {
				dropzone.addEventListener(evtName, function (e) {
					e.preventDefault();
					dropzone.classList.remove('is-dragover');
				});
			});
			dropzone.addEventListener('drop', function (e) {
				if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
					addFiles(e.dataTransfer.files);
				}
			});
		}

		if (mediaBtn) {
			mediaBtn.addEventListener('click', function (e) {
				e.preventDefault();
				if (!window.wp || !window.wp.media) {
					return;
				}
				if (!multiFrame) {
					multiFrame = window.wp.media({
						title: config.modalMultiTitle || 'Select Files from Media Library',
						button: { text: config.modalMultiBtn || 'Add selected files' },
						multiple: true
					});
					multiFrame.on('select', function () {
						var extract = !extractCheck || extractCheck.checked;
						multiFrame.state().get('selection').each(function (model) {
							var att = model.toJSON();
							var parsed = parseFilename(att.filename || att.title, extract);
							queue.push({
								uid: uidCounter++,
								file: null,
								attachmentId: att.id,
								filename: att.filename || att.title,
								title: parsed.title,
								docId: parsed.docId,
								email: '',
								status: 'pending',
								statusText: config.statusPending || 'Ready',
								verifyCode: '',
								editUrl: ''
							});
						});
						renderQueue();
					});
				}
				multiFrame.open();
			});
		}

		if (clearBtn) {
			clearBtn.addEventListener('click', function () {
				queue = [];
				progressWrap.hidden = true;
				renderQueue();
			});
		}

		function processItem(item) {
			var uploadPromise;
			if (item.attachmentId > 0) {
				uploadPromise = Promise.resolve(item.attachmentId);
			} else {
				item.statusText = config.statusUploading || 'Uploading...';
				renderQueue();
				var fd = new FormData();
				fd.append('action', 'mwdownloads_bulk_upload_file');
				fd.append('nonce', config.bulkNonce || '');
				fd.append('file', item.file);

				uploadPromise = fetch(config.ajaxUrl, { method: 'POST', body: fd })
					.then(function (r) { return r.json(); })
					.then(function (res) {
						if (!res || !res.success || !res.data || !res.data.attachment_id) {
							throw new Error((res && res.data && res.data.message) || 'Upload failed');
						}
						item.attachmentId = res.data.attachment_id;
						return item.attachmentId;
					});
			}

			return uploadPromise.then(function (attId) {
				item.statusText = config.statusCreating || 'Publishing...';
				renderQueue();

				var body = new URLSearchParams();
				body.append('action', 'mwdownloads_bulk_create_item');
				body.append('nonce', config.bulkNonce || '');
				body.append('attachment_id', String(attId));
				body.append('title', item.title);
				body.append('doc_id', item.docId);
				body.append('recipient_email', item.email || '');
				body.append('require_otp', otpCheck && otpCheck.checked ? '1' : '0');
				body.append('store_in_vault', vaultCheck && vaultCheck.checked ? '1' : '0');
				body.append('category', categorySelect ? categorySelect.value : '0');
				body.append('expires_at', expiresInput ? expiresInput.value : '');
				body.append('passcode', passcodeInput ? passcodeInput.value : '');

				return fetch(config.ajaxUrl, { method: 'POST', body: body })
					.then(function (r) { return r.json(); })
					.then(function (res) {
						if (!res || !res.success || !res.data) {
							throw new Error((res && res.data && res.data.message) || 'Creation failed');
						}
						item.status = 'done';
						item.statusText = config.statusDone || 'Published';
						item.verifyCode = res.data.verify_code || '';
						item.editUrl = res.data.edit_url || '';
					});
			}).catch(function (err) {
				item.status = 'error';
				item.statusText = (err && err.message) || (config.statusError || 'Error');
			});
		}

		if (publishBtn) {
			publishBtn.addEventListener('click', function () {
				var pending = queue.filter(function (i) { return i.status !== 'done'; });
				if (pending.length === 0 || !config.ajaxUrl) {
					return;
				}
				publishBtn.disabled = true;
				progressWrap.hidden = false;
				var doneCount = 0;

				var chain = Promise.resolve();
				pending.forEach(function (item) {
					chain = chain.then(function () {
						return processItem(item).then(function () {
							doneCount++;
							var pct = Math.round((doneCount / pending.length) * 100);
							progressBar.style.width = pct + '%';
							progressLabel.textContent = (config.progressLabel || 'Processed %1$d of %2$d')
								.replace('%1$d', String(doneCount))
								.replace('%2$d', String(pending.length));
							renderQueue();
						});
					});
				});

				chain.then(function () {
					publishBtn.disabled = false;
				});
			});
		}
	}

	document.addEventListener('DOMContentLoaded', function () {
		initMetabox();
		initCopyButtons();
		initBulkUpload();
	});
})();
