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

	function emptySearchSvg() {
		return createSvgIcon([
			{ tag: 'circle', attrs: { cx: '11', cy: '11', r: '8' } },
			{ tag: 'line', attrs: { x1: '21', y1: '21', x2: '16.65', y2: '16.65' } }
		], 22);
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

		var link = document.createElement('a');
		link.className = 'mwd-download-btn';
		link.href = item.url;
		link.setAttribute('download', '');
		link.setAttribute('rel', 'noopener noreferrer');
		link.appendChild(downloadIconSvg());

		var btnLabel = document.createElement('span');
		btnLabel.textContent = strings.download || 'Download';
		link.appendChild(btnLabel);

		link.addEventListener('click', function () {
			trackDownload(item.id);
		});

		actions.appendChild(link);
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

	document.addEventListener('DOMContentLoaded', function () {
		var widgets = document.querySelectorAll('.mwd-search-widget');
		widgets.forEach(initWidget);

		var trackLinks = document.querySelectorAll('[data-mwd-track-id]');
		trackLinks.forEach(function (link) {
			link.addEventListener('click', function () {
				var postId = parseInt(link.getAttribute('data-mwd-track-id') || '0', 10);
				trackDownload(postId);
			});
		});
	});
})();
