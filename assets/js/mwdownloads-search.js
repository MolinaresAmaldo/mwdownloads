(function () {
	'use strict';

	var config = window.mwdSearch || {};
	var strings = config.strings || {};
	var SVG_NS = 'http://www.w3.org/2000/svg';

	function createSvgIcon(paths, size) {
		var svg = document.createElementNS(SVG_NS, 'svg');
		svg.setAttribute('width', String(size || 20));
		svg.setAttribute('height', String(size || 20));
		svg.setAttribute('viewBox', '0 0 24 24');
		svg.setAttribute('fill', 'none');
		svg.setAttribute('stroke', 'currentColor');
		svg.setAttribute('stroke-width', '2');
		svg.setAttribute('stroke-linecap', 'round');
		svg.setAttribute('stroke-linejoin', 'round');
		svg.setAttribute('aria-hidden', 'true');

		paths.forEach(function (spec) {
			var el = document.createElementNS(SVG_NS, spec.tag);
			Object.keys(spec.attrs).forEach(function (attr) {
				el.setAttribute(attr, spec.attrs[attr]);
			});
			svg.appendChild(el);
		});

		return svg;
	}

	function fileIconSvg() {
		return createSvgIcon([
			{ tag: 'path', attrs: { d: 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z' } },
			{ tag: 'polyline', attrs: { points: '14 2 14 8 20 8' } }
		], 18);
	}

	function downloadIconSvg() {
		return createSvgIcon([
			{ tag: 'path', attrs: { d: 'M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4' } },
			{ tag: 'polyline', attrs: { points: '7 10 12 15 17 10' } },
			{ tag: 'line', attrs: { x1: '12', y1: '15', x2: '12', y2: '3' } }
		], 16);
	}

	function lockIconSvg() {
		return createSvgIcon([
			{ tag: 'rect', attrs: { x: '3', y: '11', width: '18', height: '11', rx: '2', ry: '2' } },
			{ tag: 'path', attrs: { d: 'M7 11V7a5 5 0 0 1 10 0v4' } }
		], 15);
	}

	function mailIconSvg() {
		return createSvgIcon([
			{ tag: 'path', attrs: { d: 'M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z' } },
			{ tag: 'polyline', attrs: { points: '22,6 12,13 2,6' } }
		], 15);
	}

	function eyeIconSvg() {
		return createSvgIcon([
			{ tag: 'path', attrs: { d: 'M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z' } },
			{ tag: 'circle', attrs: { cx: '12', cy: '12', r: '3' } }
		], 15);
	}

	function emptySearchSvg() {
		return createSvgIcon([
			{ tag: 'circle', attrs: { cx: '11', cy: '11', r: '8' } },
			{ tag: 'line', attrs: { x1: '21', y1: '21', x2: '16.65', y2: '16.65' } }
		], 22);
	}

	function closeIconSvg() {
		return createSvgIcon([
			{ tag: 'line', attrs: { x1: '18', y1: '6', x2: '6', y2: '18' } },
			{ tag: 'line', attrs: { x1: '6', y1: '6', x2: '18', y2: '18' } }
		], 16);
	}

	function formatResultCount(total) {
		var template = total === 1
			? (strings.resultsSingular || '%d result found')
			: (strings.resultsPlural || '%d results found');
		return template.replace('%d', String(total));
	}

	function trackDownload(postId) {
		if (!config.ajaxUrl || !config.trackNonce || !postId) {
			return;
		}
		var body = new URLSearchParams();
		body.append('action', 'mwdownloads_track_download');
		body.append('nonce', config.trackNonce);
		body.append('post_id', String(postId));

		if (navigator.sendBeacon) {
			navigator.sendBeacon(config.ajaxUrl, body);
		} else if (window.fetch) {
			fetch(config.ajaxUrl, {
				method: 'POST',
				body: body,
				keepalive: true
			}).catch(function () {});
		}
	}

	function triggerBrowserDownload(url, filename) {
		var a = document.createElement('a');
		a.href = url;
		a.setAttribute('download', filename || '');
		a.rel = 'noopener noreferrer';
		document.body.appendChild(a);
		a.click();
		document.body.removeChild(a);
	}

	/* Shared Accessible Modal Manager */
	var modalBackdrop = null;
	function closeModal() {
		if (modalBackdrop && modalBackdrop.parentNode) {
			modalBackdrop.parentNode.removeChild(modalBackdrop);
			modalBackdrop = null;
		}
	}

	document.addEventListener('keydown', function (event) {
		if (event.key === 'Escape' && modalBackdrop) {
			closeModal();
		}
	});

	function createModalShell(titleText, isSmall) {
		closeModal();
		var backdrop = document.createElement('div');
		backdrop.className = 'mwd-modal-backdrop';
		backdrop.setAttribute('role', 'dialog');
		backdrop.setAttribute('aria-modal', 'true');

		var modal = document.createElement('div');
		modal.className = 'mwd-modal' + (isSmall ? ' mwd-modal-sm' : '');

		var header = document.createElement('div');
		header.className = 'mwd-modal-header';

		var title = document.createElement('h3');
		title.className = 'mwd-modal-title';
		title.textContent = titleText;

		var closeBtn = document.createElement('button');
		closeBtn.type = 'button';
		closeBtn.className = 'mwd-modal-close';
		closeBtn.setAttribute('aria-label', strings.close || 'Close');
		closeBtn.appendChild(closeIconSvg());
		closeBtn.addEventListener('click', closeModal);

		header.appendChild(title);
		header.appendChild(closeBtn);

		var body = document.createElement('div');
		body.className = 'mwd-modal-body';

		var footer = document.createElement('div');
		footer.className = 'mwd-modal-footer';

		modal.appendChild(header);
		modal.appendChild(body);
		modal.appendChild(footer);
		backdrop.appendChild(modal);

		backdrop.addEventListener('click', function (e) {
			if (e.target === backdrop) {
				closeModal();
			}
		});

		document.body.appendChild(backdrop);
		modalBackdrop = backdrop;

		return { body: body, footer: footer, closeBtn: closeBtn };
	}

	function openPreviewModal(opts) {
		var previewSrc = opts.preview_url || opts.url;
		var shell = createModalShell(opts.title || opts.filename || strings.preview || 'Preview', false);
		var ext = String(opts.extension || '').toLowerCase();

		if (ext === 'pdf') {
			var iframe = document.createElement('iframe');
			iframe.className = 'mwd-modal-iframe';
			iframe.src = previewSrc;
			iframe.title = opts.title || 'PDF Preview';
			shell.body.appendChild(iframe);
		} else {
			var img = document.createElement('img');
			img.className = 'mwd-modal-img';
			img.src = previewSrc;
			img.alt = opts.title || '';
			shell.body.appendChild(img);
		}

		var closeFootBtn = document.createElement('button');
		closeFootBtn.type = 'button';
		closeFootBtn.className = 'mwd-preview-btn';
		closeFootBtn.textContent = strings.close || 'Close';
		closeFootBtn.addEventListener('click', closeModal);
		shell.footer.appendChild(closeFootBtn);

		var dlLink = document.createElement('a');
		dlLink.className = 'mwd-download-btn';
		dlLink.href = opts.url || previewSrc;
		dlLink.setAttribute('download', '');
		dlLink.setAttribute('rel', 'noopener noreferrer');
		dlLink.appendChild(downloadIconSvg());
		var dlSpan = document.createElement('span');
		dlSpan.textContent = strings.download || 'Download';
		dlLink.appendChild(dlSpan);
		if (opts.id && !opts.proxied) {
			dlLink.addEventListener('click', function () {
				trackDownload(opts.id);
			});
		}
		shell.footer.appendChild(dlLink);
	}

	function openUnlockModal(postId, itemTitle) {
		var shell = createModalShell(strings.unlockTitle || 'PIN / Password Required', true);

		var form = document.createElement('form');

		if (itemTitle) {
			var subTitle = document.createElement('p');
			subTitle.className = 'mwd-empty-title';
			subTitle.textContent = itemTitle;
			form.appendChild(subTitle);
		}

		var desc = document.createElement('p');
		desc.className = 'mwd-empty-desc';
		desc.textContent = strings.unlockDesc || 'Enter the access PIN or password to download this file.';
		form.appendChild(desc);

		var pinInput = document.createElement('input');
		pinInput.type = 'password';
		pinInput.className = 'mwd-unlock-input';
		pinInput.placeholder = strings.unlockPlaceholder || 'Enter PIN or password...';
		pinInput.required = true;
		form.appendChild(pinInput);

		var errMsg = document.createElement('p');
		errMsg.className = 'mwd-unlock-error';
		errMsg.hidden = true;
		form.appendChild(errMsg);

		shell.body.appendChild(form);

		var cancelBtn = document.createElement('button');
		cancelBtn.type = 'button';
		cancelBtn.className = 'mwd-preview-btn';
		cancelBtn.textContent = strings.close || 'Close';
		cancelBtn.addEventListener('click', closeModal);

		var submitBtn = document.createElement('button');
		submitBtn.type = 'submit';
		submitBtn.className = 'mwd-download-btn mwd-lock-btn';
		submitBtn.textContent = strings.unlockButton || 'Unlock File';
		submitBtn.addEventListener('click', function () {
			if (form.requestSubmit) {
				form.requestSubmit();
			} else {
				form.dispatchEvent(new Event('submit', { cancelable: true }));
			}
		});

		shell.footer.appendChild(cancelBtn);
		shell.footer.appendChild(submitBtn);

		form.addEventListener('submit', function (event) {
			event.preventDefault();
			var code = pinInput.value.trim();
			if (!code || !config.ajaxUrl || !config.nonce) {
				return;
			}
			errMsg.hidden = true;
			submitBtn.disabled = true;

			var body = new URLSearchParams();
			body.append('action', 'mwdownloads_unlock_download');
			body.append('nonce', config.nonce);
			body.append('post_id', String(postId));
			body.append('passcode', code);

			fetch(config.ajaxUrl, {
				method: 'POST',
				body: body
			})
				.then(function (r) {
					return r.json().then(function (json) {
						return { ok: r.ok, json: json };
					});
				})
				.then(function (res) {
					submitBtn.disabled = false;
					if (!res.ok || !res.json || !res.json.success || !res.json.data || !res.json.data.url) {
						errMsg.textContent = (res.json && res.json.data && res.json.data.message) || strings.unlockWrong || 'Incorrect PIN or password.';
						errMsg.hidden = false;
						pinInput.focus();
						return;
					}
					closeModal();
					if (!res.json.data.proxied) {
						trackDownload(postId);
					}
					triggerBrowserDownload(res.json.data.url, res.json.data.filename);
				})
				.catch(function () {
					submitBtn.disabled = false;
					errMsg.textContent = strings.error || 'Error';
					errMsg.hidden = false;
				});
		});

		setTimeout(function () {
			pinInput.focus();
		}, 30);
	}

	function openOtpModal(postId, itemTitle, maskedEmail) {
		var shell = createModalShell(strings.otpTitle || 'Email Verification Required', true);
		var challengeToken = '';

		var step1 = document.createElement('div');
		step1.className = 'mwd-otp-step';

		if (itemTitle) {
			var subTitle = document.createElement('p');
			subTitle.className = 'mwd-empty-title';
			subTitle.textContent = itemTitle;
			step1.appendChild(subTitle);
		}

		var desc = document.createElement('p');
		desc.className = 'mwd-empty-desc';
		desc.textContent = strings.otpDesc || 'To protect your privacy, we will send a 6-digit verification code to the registered email:';
		step1.appendChild(desc);

		if (maskedEmail) {
			var emailPill = document.createElement('div');
			emailPill.className = 'mwd-otp-email-pill';
			emailPill.textContent = maskedEmail;
			step1.appendChild(emailPill);
		}

		var step2 = document.createElement('form');
		step2.className = 'mwd-otp-step';
		step2.hidden = true;

		var sentHint = document.createElement('p');
		sentHint.className = 'mwd-empty-desc';
		step2.appendChild(sentHint);

		var codeInput = document.createElement('input');
		codeInput.type = 'text';
		codeInput.inputMode = 'numeric';
		codeInput.maxLength = 6;
		codeInput.autocomplete = 'one-time-code';
		codeInput.className = 'mwd-unlock-input mwd-otp-code-input';
		codeInput.placeholder = strings.otpCodePlaceholder || '000000';
		codeInput.required = true;
		step2.appendChild(codeInput);

		var resendBtn = document.createElement('button');
		resendBtn.type = 'button';
		resendBtn.className = 'mwd-otp-resend';
		resendBtn.textContent = strings.otpResendBtn || 'Resend code';
		step2.appendChild(resendBtn);

		var errMsg = document.createElement('p');
		errMsg.className = 'mwd-unlock-error';
		errMsg.hidden = true;

		shell.body.appendChild(step1);
		shell.body.appendChild(step2);
		shell.body.appendChild(errMsg);

		var cancelBtn = document.createElement('button');
		cancelBtn.type = 'button';
		cancelBtn.className = 'mwd-preview-btn';
		cancelBtn.textContent = strings.close || 'Close';
		cancelBtn.addEventListener('click', closeModal);

		var sendBtn = document.createElement('button');
		sendBtn.type = 'button';
		sendBtn.className = 'mwd-download-btn mwd-otp-btn';
		sendBtn.textContent = strings.otpSendBtn || 'Send Code by Email';

		var verifyBtn = document.createElement('button');
		verifyBtn.type = 'button';
		verifyBtn.className = 'mwd-download-btn mwd-otp-btn';
		verifyBtn.textContent = strings.otpVerifyBtn || 'Verify & Download';
		verifyBtn.hidden = true;

		shell.footer.appendChild(cancelBtn);
		shell.footer.appendChild(sendBtn);
		shell.footer.appendChild(verifyBtn);

		function requestOtp() {
			if (!config.ajaxUrl || !config.nonce) {
				return;
			}
			errMsg.hidden = true;
			sendBtn.disabled = true;
			resendBtn.disabled = true;
			sendBtn.textContent = strings.otpSending || 'Sending code...';

			var body = new URLSearchParams();
			body.append('action', 'mwdownloads_request_otp');
			body.append('nonce', config.nonce);
			body.append('post_id', String(postId));

			fetch(config.ajaxUrl, {
				method: 'POST',
				body: body
			})
				.then(function (r) {
					return r.json().then(function (json) {
						return { ok: r.ok, json: json };
					});
				})
				.then(function (res) {
					sendBtn.disabled = false;
					resendBtn.disabled = false;
					sendBtn.textContent = strings.otpSendBtn || 'Send Code by Email';

					if (!res.ok || !res.json || !res.json.success || !res.json.data) {
						errMsg.textContent = (res.json && res.json.data && res.json.data.message) || strings.error || 'Error';
						errMsg.hidden = false;
						return;
					}

					challengeToken = res.json.data.challenge || '';
					var targetEmail = res.json.data.masked_email || maskedEmail || '';
					sentHint.textContent = (strings.otpSentHint || 'Enter the 6-digit code sent to %s:').replace('%s', targetEmail);
					step1.hidden = true;
					step2.hidden = false;
					sendBtn.hidden = true;
					verifyBtn.hidden = false;
					setTimeout(function () { codeInput.focus(); }, 30);
				})
				.catch(function () {
					sendBtn.disabled = false;
					resendBtn.disabled = false;
					sendBtn.textContent = strings.otpSendBtn || 'Send Code by Email';
					errMsg.textContent = strings.error || 'Error';
					errMsg.hidden = false;
				});
		}

		function verifyOtpSubmit(event) {
			if (event) {
				event.preventDefault();
			}
			var code = codeInput.value.replace(/\s+/g, '');
			if (!code || !challengeToken || !config.ajaxUrl || !config.nonce) {
				codeInput.focus();
				return;
			}

			errMsg.hidden = true;
			verifyBtn.disabled = true;

			var body = new URLSearchParams();
			body.append('action', 'mwdownloads_verify_otp');
			body.append('nonce', config.nonce);
			body.append('post_id', String(postId));
			body.append('challenge', challengeToken);
			body.append('otp_code', code);

			fetch(config.ajaxUrl, {
				method: 'POST',
				body: body
			})
				.then(function (r) {
					return r.json().then(function (json) {
						return { ok: r.ok, json: json };
					});
				})
				.then(function (res) {
					verifyBtn.disabled = false;
					if (!res.ok || !res.json || !res.json.success || !res.json.data || !res.json.data.url) {
						errMsg.textContent = (res.json && res.json.data && res.json.data.message) || strings.error || 'Error';
						errMsg.hidden = false;
						codeInput.focus();
						return;
					}
					closeModal();
					triggerBrowserDownload(res.json.data.url, res.json.data.filename);
				})
				.catch(function () {
					verifyBtn.disabled = false;
					errMsg.textContent = strings.error || 'Error';
					errMsg.hidden = false;
				});
		}

		sendBtn.addEventListener('click', requestOtp);
		resendBtn.addEventListener('click', requestOtp);
		step2.addEventListener('submit', verifyOtpSubmit);
		verifyBtn.addEventListener('click', verifyOtpSubmit);
	}

	function renderSkeleton(container) {
		container.textContent = '';
		for (var i = 0; i < 3; i++) {
			var row = document.createElement('div');
			row.className = 'mwd-skeleton';

			var icon = document.createElement('div');
			icon.className = 'mwd-skel-box mwd-skel-icon';

			var lines = document.createElement('div');
			lines.className = 'mwd-skel-lines';

			var lineLg = document.createElement('div');
			lineLg.className = 'mwd-skel-box mwd-skel-line-lg';
			var lineSm = document.createElement('div');
			lineSm.className = 'mwd-skel-box mwd-skel-line-sm';

			lines.appendChild(lineLg);
			lines.appendChild(lineSm);

			var btn = document.createElement('div');
			btn.className = 'mwd-skel-box mwd-skel-btn';

			row.appendChild(icon);
			row.appendChild(lines);
			row.appendChild(btn);
			container.appendChild(row);
		}
	}

	function renderEmptyState(container, titleText, descText) {
		container.textContent = '';
		var box = document.createElement('div');
		box.className = 'mwd-empty';

		var iconWrap = document.createElement('div');
		iconWrap.className = 'mwd-empty-icon';
		iconWrap.appendChild(emptySearchSvg());

		var title = document.createElement('p');
		title.className = 'mwd-empty-title';
		title.textContent = titleText;

		var desc = document.createElement('p');
		desc.className = 'mwd-empty-desc';
		desc.textContent = descText;

		box.appendChild(iconWrap);
		box.appendChild(title);
		box.appendChild(desc);
		container.appendChild(box);
	}

	function buildResultCard(item) {
		var card = document.createElement('article');
		card.className = 'mwd-card';

		var left = document.createElement('div');
		left.className = 'mwd-card-left';

		var ext = (item.extension || 'FILE').toLowerCase().replace(/[^a-z0-9]/g, '');
		var badge = document.createElement('div');
		badge.className = 'mwd-file-badge' + (ext ? ' mwd-ext-' + ext : '');
		badge.appendChild(fileIconSvg());

		var extLabel = document.createElement('span');
		extLabel.className = 'mwd-file-badge-ext';
		extLabel.textContent = (item.extension || 'FILE').slice(0, 5);
		badge.appendChild(extLabel);

		var body = document.createElement('div');
		body.className = 'mwd-card-body';

		var title = document.createElement('h3');
		title.className = 'mwd-card-title';
		title.textContent = item.title || item.file_title || item.filename || '';
		body.appendChild(title);

		var meta = document.createElement('div');
		meta.className = 'mwd-card-meta';

		if (item.filename) {
			var fname = document.createElement('span');
			fname.className = 'mwd-meta-filename';
			fname.textContent = item.filename;
			fname.title = item.filename;
			meta.appendChild(fname);
		}

		if (item.size) {
			var sizePill = document.createElement('span');
			sizePill.className = 'mwd-meta-pill';
			sizePill.textContent = item.size;
			meta.appendChild(sizePill);
		}

		if (item.doc_id) {
			var docPill = document.createElement('span');
			docPill.className = 'mwd-meta-pill';
			docPill.textContent = (strings.docIdLabel || 'ID') + ': ' + item.doc_id;
			meta.appendChild(docPill);
		}

		if (item.expired) {
			var expPill = document.createElement('span');
			expPill.className = 'mwd-meta-pill mwd-meta-expired';
			expPill.textContent = strings.expired || 'Expired';
			meta.appendChild(expPill);
		}

		if (Array.isArray(item.categories)) {
			item.categories.forEach(function (catName) {
				var catPill = document.createElement('span');
				catPill.className = 'mwd-meta-pill mwd-meta-cat';
				catPill.textContent = catName;
				meta.appendChild(catPill);
			});
		}

		if (meta.childNodes.length > 0) {
			body.appendChild(meta);
		}

		left.appendChild(badge);
		left.appendChild(body);

		var actions = document.createElement('div');
		actions.className = 'mwd-card-actions';

		if (item.protection === 'login') {
			var loginLink = document.createElement('a');
			loginLink.className = 'mwd-download-btn mwd-lock-btn';
			loginLink.href = item.login_url || '#';
			loginLink.appendChild(lockIconSvg());
			var loginSpan = document.createElement('span');
			loginSpan.textContent = strings.loginToDownload || 'Log in to Download';
			loginLink.appendChild(loginSpan);
			actions.appendChild(loginLink);
		} else if (item.protection === 'otp') {
			var otpBtn = document.createElement('button');
			otpBtn.type = 'button';
			otpBtn.className = 'mwd-download-btn mwd-otp-btn';
			otpBtn.appendChild(mailIconSvg());
			var otpSpan = document.createElement('span');
			otpSpan.textContent = strings.otpButton || 'Verify Email & Download';
			otpBtn.appendChild(otpSpan);
			otpBtn.addEventListener('click', function () {
				openOtpModal(item.id, item.title, item.masked_email || '');
			});
			actions.appendChild(otpBtn);
		} else if (item.locked || item.protection === 'pin') {
			var lockBtn = document.createElement('button');
			lockBtn.type = 'button';
			lockBtn.className = 'mwd-download-btn mwd-lock-btn';
			lockBtn.appendChild(lockIconSvg());
			var lockSpan = document.createElement('span');
			lockSpan.textContent = strings.unlock || 'Unlock & Download';
			lockBtn.appendChild(lockSpan);
			lockBtn.addEventListener('click', function () {
				openUnlockModal(item.id, item.title);
			});
			actions.appendChild(lockBtn);
		} else {
			if (item.previewable && (item.preview_url || item.url)) {
				var prevBtn = document.createElement('button');
				prevBtn.type = 'button';
				prevBtn.className = 'mwd-preview-btn';
				prevBtn.appendChild(eyeIconSvg());
				var prevSpan = document.createElement('span');
				prevSpan.textContent = strings.preview || 'Preview';
				prevBtn.appendChild(prevSpan);
				prevBtn.addEventListener('click', function () {
					openPreviewModal(item);
				});
				actions.appendChild(prevBtn);
			}

			var link = document.createElement('a');
			link.className = 'mwd-download-btn';
			link.href = item.url;
			link.setAttribute('download', '');
			link.setAttribute('rel', 'noopener noreferrer');
			link.appendChild(downloadIconSvg());

			var btnLabel = document.createElement('span');
			btnLabel.textContent = strings.download || 'Download';
			link.appendChild(btnLabel);

			if (!item.proxied) {
				link.addEventListener('click', function () {
					trackDownload(item.id);
				});
			}

			actions.appendChild(link);
		}

		card.appendChild(left);
		card.appendChild(actions);

		return card;
	}

	function initWidget(widget) {
		var form = widget.querySelector('.mwd-form');
		var input = widget.querySelector('.mwd-input');
		var clearBtn = widget.querySelector('.mwd-clear-btn');
		var select = widget.querySelector('.mwd-select');
		var submitBtn = widget.querySelector('.mwd-submit-btn');
		var statusEl = widget.querySelector('.mwd-status');
		var resultsEl = widget.querySelector('.mwd-results');
		var paginationEl = widget.querySelector('.mwd-pagination');
		var loadMoreBtn = widget.querySelector('.mwd-load-more-btn');

		if (!form || !input || !resultsEl) {
			return;
		}

		var perPage = parseInt(widget.getAttribute('data-per-page') || '10', 10);
		var showInitial = widget.getAttribute('data-show-initial') === '1';
		var fixedCat = parseInt(widget.getAttribute('data-fixed-category') || '0', 10);

		var currentPage = 1;
		var debounceTimer = null;
		var activeController = null;

		function getCategoryValue() {
			if (fixedCat > 0) {
				return fixedCat;
			}
			return select ? parseInt(select.value || '0', 10) : 0;
		}

		function setLoading(isLoading) {
			if (submitBtn) {
				submitBtn.classList.toggle('is-loading', isLoading);
				submitBtn.disabled = isLoading;
			}
			if (loadMoreBtn) {
				loadMoreBtn.disabled = isLoading;
			}
		}

		function toggleClearBtn() {
			if (!clearBtn) {
				return;
			}
			clearBtn.hidden = input.value.trim().length === 0;
		}

		function runSearch(page, append) {
			var q = input.value.trim();
			var cat = getCategoryValue();

			if (!q && !showInitial && cat === 0) {
				if (activeController) {
					activeController.abort();
				}
				statusEl.textContent = '';
				resultsEl.textContent = '';
				if (paginationEl) {
					paginationEl.hidden = true;
				}
				return;
			}

			if (!config.ajaxUrl || !config.nonce) {
				return;
			}

			if (activeController) {
				activeController.abort();
			}
			activeController = new AbortController();

			currentPage = page;
			setLoading(true);

			if (!append) {
				statusEl.textContent = strings.searching || 'Searching...';
				renderSkeleton(resultsEl);
				if (paginationEl) {
					paginationEl.hidden = true;
				}
			}

			var params = new URLSearchParams();
			params.append('action', 'mwdownloads_search');
			params.append('nonce', config.nonce);
			params.append('q', q);
			params.append('category', String(cat));
			params.append('paged', String(page));
			params.append('per_page', String(perPage));
			params.append('show_initial', showInitial ? '1' : '0');

			fetch(config.ajaxUrl + '?' + params.toString(), {
				method: 'GET',
				signal: activeController.signal
			})
				.then(function (response) {
					if (!response.ok) {
						throw new Error('HTTP ' + response.status);
					}
					return response.json();
				})
				.then(function (payload) {
					setLoading(false);
					if (!payload || !payload.success || !payload.data) {
						throw new Error('Invalid response');
					}

					var data = payload.data;
					var items = Array.isArray(data.items) ? data.items : [];
					var total = Number(data.total || 0);
					var pages = Number(data.pages || 0);

					if (!append) {
						resultsEl.textContent = '';
					}

					if (items.length === 0 && !append) {
						statusEl.textContent = '';
						renderEmptyState(
							resultsEl,
							strings.noResults || 'No matching files found',
							strings.noResultsHint || 'Try a different name, ID number, or keyword.'
						);
						if (paginationEl) {
							paginationEl.hidden = true;
						}
						return;
					}

					statusEl.textContent = formatResultCount(total);

					items.forEach(function (item) {
						resultsEl.appendChild(buildResultCard(item));
					});

					if (paginationEl) {
						paginationEl.hidden = page >= pages;
					}
				})
				.catch(function (err) {
					if (err && err.name === 'AbortError') {
						return;
					}
					setLoading(false);
					statusEl.textContent = '';

					if (!append) {
						resultsEl.textContent = '';
						var errBox = document.createElement('div');
						errBox.className = 'mwd-error';

						var msg = document.createElement('p');
						msg.className = 'mwd-empty-title';
						msg.textContent = strings.error || 'Something went wrong while searching.';

						var retryBtn = document.createElement('button');
						retryBtn.type = 'button';
						retryBtn.className = 'mwd-retry-btn';
						retryBtn.textContent = strings.retry || 'Try again';
						retryBtn.addEventListener('click', function () {
							runSearch(page, false);
						});

						errBox.appendChild(msg);
						errBox.appendChild(retryBtn);
						resultsEl.appendChild(errBox);
					}
				});
		}

		form.addEventListener('submit', function (event) {
			event.preventDefault();
			clearTimeout(debounceTimer);
			if (!input.value.trim() && !showInitial && getCategoryValue() === 0) {
				input.focus();
				statusEl.textContent = strings.initialPrompt || 'Enter a name, ID number, or keyword above to find your document.';
				return;
			}
			runSearch(1, false);
		});

		input.addEventListener('input', function () {
			toggleClearBtn();
			clearTimeout(debounceTimer);
			debounceTimer = setTimeout(function () {
				runSearch(1, false);
			}, 350);
		});

		if (clearBtn) {
			clearBtn.addEventListener('click', function () {
				input.value = '';
				toggleClearBtn();
				input.focus();
				runSearch(1, false);
			});
		}

		if (select) {
			select.addEventListener('change', function () {
				runSearch(1, false);
			});
		}

		if (loadMoreBtn) {
			loadMoreBtn.addEventListener('click', function () {
				runSearch(currentPage + 1, true);
			});
		}

		toggleClearBtn();
		if (showInitial || input.value.trim().length > 0 || fixedCat > 0) {
			runSearch(1, false);
		}
	}

	function initVerifyWidget(widget) {
		var form = widget.querySelector('.mwd-verify-form');
		var input = widget.querySelector('.mwd-verify-input');
		var submitBtn = widget.querySelector('.mwd-submit-btn');
		var output = widget.querySelector('.mwd-verify-output');
		var autoVerify = widget.getAttribute('data-auto-verify') === '1';

		if (!form || !input || !output) {
			return;
		}

		function renderVerifyResult(data) {
			output.textContent = '';
			var box = document.createElement('div');

			if (!data || data.status === 'not_found') {
				box.className = 'mwd-verify-result is-invalid';
				var badBadge = document.createElement('span');
				badBadge.className = 'mwd-verify-badge';
				badBadge.textContent = strings.verifyNotFound || 'Verification code not found';
				box.appendChild(badBadge);
				output.appendChild(box);
				return;
			}

			var isExpired = data.status === 'expired';
			box.className = 'mwd-verify-result ' + (isExpired ? 'is-expired' : 'is-valid');

			var badge = document.createElement('span');
			badge.className = 'mwd-verify-badge';
			badge.textContent = isExpired
				? (strings.verifyExpired || 'Expired Certificate')
				: (strings.verifyValid || 'Valid Certificate');
			box.appendChild(badge);

			var title = document.createElement('h3');
			title.className = 'mwd-verify-title';
			title.textContent = data.title || '';
			box.appendChild(title);

			var details = document.createElement('div');
			details.className = 'mwd-verify-details';

			if (data.verify_code) {
				var cSpan = document.createElement('span');
				cSpan.textContent = (strings.verifyCodeLabel || 'Code') + ': ' + data.verify_code;
				details.appendChild(cSpan);
			}
			if (data.doc_id) {
				var dSpan = document.createElement('span');
				dSpan.textContent = (strings.docIdLabel || 'ID') + ': ' + data.doc_id;
				details.appendChild(dSpan);
			}
			if (data.date) {
				var dtSpan = document.createElement('span');
				dtSpan.textContent = (strings.issueDateLabel || 'Issued') + ': ' + data.date;
				details.appendChild(dtSpan);
			}
			if (data.expires_at) {
				var exSpan = document.createElement('span');
				exSpan.textContent = (strings.expiresLabel || 'Expires') + ': ' + data.expires_at;
				details.appendChild(exSpan);
			}
			box.appendChild(details);

			if (!isExpired) {
				if (data.protection === 'login') {
					var loginLink = document.createElement('a');
					loginLink.className = 'mwd-download-btn mwd-lock-btn';
					loginLink.href = data.login_url || '#';
					loginLink.appendChild(lockIconSvg());
					var lSpan = document.createElement('span');
					lSpan.textContent = strings.loginToDownload || 'Log in to Download';
					loginLink.appendChild(lSpan);
					box.appendChild(loginLink);
				} else if (data.protection === 'otp') {
					var otpBtn = document.createElement('button');
					otpBtn.type = 'button';
					otpBtn.className = 'mwd-download-btn mwd-otp-btn';
					otpBtn.appendChild(mailIconSvg());
					var oSpan = document.createElement('span');
					oSpan.textContent = strings.otpButton || 'Verify Email & Download';
					otpBtn.appendChild(oSpan);
					otpBtn.addEventListener('click', function () {
						openOtpModal(data.id, data.title, data.masked_email || '');
					});
					box.appendChild(otpBtn);
				} else if (data.locked) {
					var unlockBtn = document.createElement('button');
					unlockBtn.type = 'button';
					unlockBtn.className = 'mwd-download-btn mwd-lock-btn';
					unlockBtn.appendChild(lockIconSvg());
					var lockSpan = document.createElement('span');
					lockSpan.textContent = strings.unlock || 'Unlock & Download';
					unlockBtn.appendChild(lockSpan);
					unlockBtn.addEventListener('click', function () {
						openUnlockModal(data.id, data.title);
					});
					box.appendChild(unlockBtn);
				} else if (data.url) {
					var dl = document.createElement('a');
					dl.className = 'mwd-download-btn';
					dl.href = data.url;
					dl.setAttribute('download', '');
					dl.setAttribute('rel', 'noopener noreferrer');
					dl.appendChild(downloadIconSvg());
					var dlSpan = document.createElement('span');
					dlSpan.textContent = strings.download || 'Download';
					dl.appendChild(dlSpan);
					if (!data.proxied) {
						dl.addEventListener('click', function () {
							trackDownload(data.id);
						});
					}
					box.appendChild(dl);
				}
			}

			output.appendChild(box);
		}

		function verifyNow() {
			var code = input.value.trim().toUpperCase();
			if (!code || !config.ajaxUrl || !config.nonce) {
				input.focus();
				return;
			}
			if (submitBtn) {
				submitBtn.classList.add('is-loading');
				submitBtn.disabled = true;
			}
			output.textContent = strings.verifyChecking || 'Verifying code...';

			var params = new URLSearchParams();
			params.append('action', 'mwdownloads_verify_code');
			params.append('nonce', config.nonce);
			params.append('code', code);

			fetch(config.ajaxUrl + '?' + params.toString(), { method: 'GET' })
				.then(function (r) { return r.json(); })
				.then(function (payload) {
					if (submitBtn) {
						submitBtn.classList.remove('is-loading');
						submitBtn.disabled = false;
					}
					renderVerifyResult(payload && payload.success ? payload.data : null);
				})
				.catch(function () {
					if (submitBtn) {
						submitBtn.classList.remove('is-loading');
						submitBtn.disabled = false;
					}
					output.textContent = strings.error || 'Error';
				});
		}

		form.addEventListener('submit', function (event) {
			event.preventDefault();
			verifyNow();
		});

		if (autoVerify && input.value.trim()) {
			verifyNow();
		}
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.mwd-search-widget').forEach(initWidget);
		document.querySelectorAll('.mwd-verify-widget').forEach(initVerifyWidget);

		document.querySelectorAll('[data-mwd-track-id]').forEach(function (link) {
			link.addEventListener('click', function () {
				var postId = parseInt(link.getAttribute('data-mwd-track-id') || '0', 10);
				trackDownload(postId);
			});
		});

		document.querySelectorAll('[data-mwd-preview-url]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				openPreviewModal({
					url: btn.getAttribute('data-mwd-preview-url'),
					extension: btn.getAttribute('data-mwd-preview-ext'),
					title: btn.getAttribute('data-mwd-preview-title'),
					proxied: true
				});
			});
		});

		document.querySelectorAll('[data-mwd-unlock-id]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var postId = parseInt(btn.getAttribute('data-mwd-unlock-id') || '0', 10);
				openUnlockModal(postId, btn.getAttribute('data-mwd-unlock-title') || '');
			});
		});

		document.querySelectorAll('[data-mwd-otp-id]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var postId = parseInt(btn.getAttribute('data-mwd-otp-id') || '0', 10);
				openOtpModal(
					postId,
					btn.getAttribute('data-mwd-otp-title') || '',
					btn.getAttribute('data-mwd-otp-email') || ''
				);
			});
		});
	});
})();
