/* GEMR Core: Syria map. Marker cards, ore filter, corner tools. No dependencies. */
(function () {
	'use strict';

	function each(list, fn) {
		Array.prototype.forEach.call(list, fn);
	}

	function el(tag, cls, text) {
		var node = document.createElement(tag);
		if (cls) {
			node.className = cls;
		}
		if (text) {
			node.textContent = text;
		}
		return node;
	}

	/* "Go to" arrow after a link label: points left on right-to-left pages, right otherwise. */
	function arrow(label) {
		return label + ('rtl' === document.documentElement.dir ? ' ←' : ' →');
	}

	function init(root) {
		var chips = root.querySelectorAll('.gemr-geo-chip');
		var pts = root.querySelectorAll('g.gemr-geo-pt');
		var govs = root.querySelectorAll('.gemr-geo-g');
		var info = root.querySelector('[data-gemr-info]');
		var pop = root.querySelector('[data-gemr-pop]');
		var panel = root.querySelector('.gemr-geo-panel');
		var panelBtn = root.querySelector('[data-gemr-panel-toggle]');
		var pinned = null;
		var hideTimer = 0;
		var full = null; /* Full-screen view, built on first use. */

		function isFull() {
			return root.classList.contains('is-full');
		}

		/* ---- Marker card ---- */
		function fill(pt) {
			var rows = [];
			try {
				rows = JSON.parse(pt.getAttribute('data-rows') || '[]');
			} catch (e) {
				rows = [];
			}
			pop.textContent = '';
			var head = el('div', 'gemr-geo-pop-head');
			var img = pt.getAttribute('data-img');
			var sw;
			if (img) {
				sw = el('img');
				sw.src = img;
				sw.alt = '';
			} else {
				sw = el('i');
				sw.style.background = pt.getAttribute('data-color') || '#988561';
			}
			head.appendChild(sw);
			head.appendChild(el('strong', '', pt.getAttribute('data-name')));
			pop.appendChild(head);
			var sub = [pt.getAttribute('data-govname'), pt.getAttribute('data-class')].filter(Boolean).join(' · ');
			if (sub) {
				pop.appendChild(el('p', 'gemr-geo-pop-sub', sub));
			}
			var list = el('dl', 'gemr-geo-pop-list');
			function line(label, value) {
				var row = el('div');
				row.appendChild(el('dt', '', label));
				row.appendChild(el('dd', '', value));
				list.appendChild(row);
			}
			line(pop.getAttribute('data-l-sites'), pt.getAttribute('data-n'));
			each(rows, function (r) {
				line(r.s || pop.getAttribute('data-l-unit'), r.r);
			});
			pop.appendChild(list);
			var url = pt.getAttribute('data-url');
			if (url) {
				var a = el('a', 'gemr-geo-pop-more', arrow(pop.getAttribute('data-l-more')));
				a.href = url;
				pop.appendChild(a);
			}
		}

		function place(pt) {
			var box = (pop.offsetParent || root).getBoundingClientRect();
			var dot = (pt.querySelector('.gemr-geo-dot') || pt).getBoundingClientRect();
			pop.hidden = false;
			var w = pop.offsetWidth;
			var h = pop.offsetHeight;
			var left = dot.left + dot.width / 2 - box.left - w / 2;
			left = Math.max(4, Math.min(left, box.width - w - 4));
			var top = dot.top - box.top - h - 10;
			/* Open below the marker when the card would leave the map area (or the viewport) at the top. */
			if (top < -24 || dot.top - h - 10 < 4) {
				top = dot.bottom - box.top + 10;
			}
			pop.style.left = left + 'px';
			pop.style.top = top + 'px';
		}

		function show(pt) {
			if (!pop || isFull()) {
				return;
			}
			clearTimeout(hideTimer);
			fill(pt);
			place(pt);
			each(pts, function (p) {
				p.classList.toggle('is-open', p === pt);
			});
		}

		function hide(force) {
			if (!pop || (pinned && !force)) {
				return;
			}
			pinned = null;
			pop.hidden = true;
			each(pts, function (p) {
				p.classList.remove('is-open');
			});
		}

		function hideSoon() {
			clearTimeout(hideTimer);
			hideTimer = setTimeout(function () {
				hide(false);
			}, 180);
		}

		if (pop) {
			each(pts, function (pt) {
				pt.addEventListener('mouseenter', function () {
					if (!pinned) {
						show(pt);
					}
				});
				pt.addEventListener('mouseleave', hideSoon);
				pt.addEventListener('focus', function () {
					if (!pinned) {
						show(pt);
					}
				});
				pt.addEventListener('blur', hideSoon);
				pt.addEventListener('click', function (e) {
					e.stopPropagation();
					if (isFull()) {
						full.view({ ore: pt.getAttribute('data-ore'), gov: pt.getAttribute('data-gov') });
						return;
					}
					if (pinned === pt) {
						hide(true);
						return;
					}
					pinned = pt;
					show(pt);
				});
				pt.addEventListener('keydown', function (e) {
					if ('Enter' === e.key || ' ' === e.key) {
						e.preventDefault();
						pt.dispatchEvent(new MouseEvent('click', { bubbles: true }));
					}
				});
			});
			pop.addEventListener('mouseenter', function () {
				clearTimeout(hideTimer);
			});
			pop.addEventListener('mouseleave', hideSoon);
			pop.addEventListener('click', function (e) {
				e.stopPropagation();
			});
		}

		/* ---- Ore filter ---- */
		function apply(key, label, gov) {
			var shown = {};
			var n = 0;
			hide(true);
			each(pts, function (p) {
				var on = (!key || p.getAttribute('data-ore') === key) && (!gov || p.getAttribute('data-gov') === gov);
				p.classList.toggle('is-open', !!key && !!gov && on);
				p.style.display = on ? '' : 'none';
				if (on) {
					n += parseInt(p.getAttribute('data-n'), 10) || 1;
					shown[p.getAttribute('data-gov')] = true;
				}
			});
			each(chips, function (c) {
				var on = c.getAttribute('data-ore') === key;
				c.classList.toggle('is-on', on);
				c.setAttribute('aria-pressed', on ? 'true' : 'false');
			});
			root.classList.toggle('is-filtered', !!key);
			each(govs, function (g) {
				g.classList.toggle('has-sites', !!shown[g.getAttribute('data-gov')]);
				if (full) {
					g.classList.toggle('is-current', !!gov && g.getAttribute('data-gov') === gov);
				}
			});
			if (full) {
				root.classList.toggle('is-gov', !!gov);
			}
			if (panelBtn) {
				panelBtn.classList.toggle('is-on', !!key);
				panelBtn.setAttribute('data-tip', key ? panelBtn.getAttribute('data-tip-base') + ': ' + label : panelBtn.getAttribute('data-tip-base'));
			}
			if (info) {
				info.textContent = '';
				if (key) {
					var text = (root.getAttribute('data-l-result') || '{name} · {n}').replace('{name}', label).replace('{n}', n).replace('{m}', Object.keys(shown).length);
					info.appendChild(document.createTextNode(text));
					var chip = root.querySelector('.gemr-geo-chip[data-ore="' + key + '"]');
					var url = chip ? chip.getAttribute('data-url') : '';
					if (url) {
						var a = document.createElement('a');
						a.href = url;
						a.textContent = arrow(root.getAttribute('data-l-page') || '');
						info.appendChild(document.createTextNode('  '));
						info.appendChild(a);
					}
				}
			}
		}

		/* Name of the ore under the pointer: in the legend panel when there is one, else in the info line. */
		var hint = root.querySelector('[data-gemr-preview]');

		function preview(c) {
			var name = c.getAttribute('data-name');
			var text = name ? name + ' \u00b7 ' + c.getAttribute('data-n') : '';
			if (hint) {
				hint.textContent = text;
			} else if (info && !root.classList.contains('is-filtered')) {
				info.textContent = text;
			}
		}

		/* In the panel the name stays while the pointer moves between tiles (no blinking); it clears on leaving the panel. */
		function unpreview() {
			if (!hint && info && !root.classList.contains('is-filtered')) {
				info.textContent = '';
			}
		}

		each(chips, function (c) {
			c.addEventListener('mouseenter', function () {
				preview(c);
			});
			c.addEventListener('focus', function () {
				preview(c);
			});
			c.addEventListener('mouseleave', unpreview);
			c.addEventListener('blur', unpreview);
			c.addEventListener('click', function () {
				var key = c.getAttribute('data-ore');
				var name = c.getAttribute('data-name') || '';
				if (key && c.classList.contains('is-on')) {
					key = '';
					name = '';
				}
				apply(key, name);
				closePanel(); /* The compact map shows the result instead of the legend. */
			});
		});

		/* ---- Corner tools ---- */
		function closePanel() {
			if (panel && !panel.hidden) {
				panel.hidden = true;
				panelBtn.setAttribute('aria-expanded', 'false');
			}
		}

		if (panel && panelBtn) {
			panelBtn.addEventListener('click', function (e) {
				e.stopPropagation();
				panel.hidden = !panel.hidden;
				panelBtn.setAttribute('aria-expanded', panel.hidden ? 'false' : 'true');
				hide(true);
			});
			panel.addEventListener('click', function (e) {
				e.stopPropagation();
			});
			panel.addEventListener('mouseleave', function () {
				if (hint) {
					hint.textContent = '';
				}
			});
		}
		each(root.querySelectorAll('[data-gemr-tip-toggle]'), function (b) {
			b.addEventListener('click', function (e) {
				e.stopPropagation();
				b.classList.toggle('is-open');
			});
		});

		/* ---- Full screen with a side panel ---- */
		var fullBtn = root.querySelector('[data-gemr-full]');
		var fullData = root.querySelector('[data-gemr-full-data]');

		function buildFull() {
			var data = JSON.parse(fullData.textContent);
			var L = data.l;
			var ores = {};
			var perGov = {};
			each(pts, function (p) {
				var k = p.getAttribute('data-ore');
				var g = p.getAttribute('data-gov');
				var n = parseInt(p.getAttribute('data-n'), 10) || 1;
				var rows = [];
				try {
					rows = JSON.parse(p.getAttribute('data-rows') || '[]');
				} catch (e) {
					rows = [];
				}
				if (!ores[k]) {
					ores[k] = { key: k, name: p.getAttribute('data-name'), cls: p.getAttribute('data-class'), img: p.getAttribute('data-img'), color: p.getAttribute('data-color'), url: p.getAttribute('data-url'), n: 0, govs: [] };
				}
				ores[k].n += n;
				ores[k].govs.push({ gov: g, n: n, rows: rows });
				(perGov[g] = perGov[g] || []).push({ ore: k, n: n });
			});
			var oreList = Object.keys(ores).map(function (k) {
				return ores[k];
			}).sort(function (a, b) {
				return a.name.localeCompare(b.name);
			});

			var dialog = el('dialog', 'gemr-geo-full');
			dialog.setAttribute('aria-label', L.title);
			var bar = el('div', 'gemr-geo-full-bar');
			bar.appendChild(el('strong', '', L.title));
			var close = el('button', 'gemr-geo-full-close', '×');
			close.type = 'button';
			close.setAttribute('aria-label', L.close);
			bar.appendChild(close);
			var body = el('div', 'gemr-geo-full-body');
			var side = el('aside', 'gemr-geo-side');
			var holder = el('div', 'gemr-geo-full-map');
			body.appendChild(side);
			body.appendChild(holder);
			dialog.appendChild(bar);
			dialog.appendChild(body);
			document.body.appendChild(dialog);
			var placeholder = el('div');

			function swatch(o) {
				var sw;
				if (o.img) {
					sw = el('img');
					sw.src = o.img;
					sw.alt = '';
				} else {
					sw = el('i');
					sw.style.background = o.color || '#988561';
				}
				return sw;
			}

			function button(cls, text, fn) {
				var b = el('button', cls, text);
				b.type = 'button';
				b.addEventListener('click', fn);
				return b;
			}

			function pageLink(label, url) {
				var a = el('a', 'gemr-geo-side-go', arrow(label));
				a.href = url;
				return a;
			}

			function oreButton(o, extra) {
				var b = button('gemr-geo-side-item', '', function () {
					view({ ore: o.key });
				});
				b.appendChild(swatch(o));
				b.appendChild(el('span', '', o.name));
				b.appendChild(el('b', '', String(extra)));
				return b;
			}

			function section(title) {
				side.appendChild(el('h3', 'gemr-geo-side-h', title));
			}

			function backButton() {
				side.appendChild(button('gemr-geo-side-back', ('rtl' === document.documentElement.dir ? '→ ' : '← ') + L.back, function () {
					view({});
				}));
			}

			function rowsList(rows) {
				var list = el('dl', 'gemr-geo-pop-list');
				each(rows, function (r) {
					var row = el('div');
					row.appendChild(el('dt', '', r.s || L.qty));
					row.appendChild(el('dd', '', r.r));
					list.appendChild(row);
				});
				return list;
			}

			function view(sel) {
				var o = sel.ore ? ores[sel.ore] : null;
				var g = sel.gov ? data.govs[sel.gov] : null;
				side.textContent = '';
				side.scrollTop = 0;
				apply(o ? o.key : '', o ? o.name : '', g ? sel.gov : '');

				if (!o && !g) { /* Start: both lists. */
					side.appendChild(el('p', 'gemr-geo-side-hint', L.hint));
					section(L.ores);
					var grid = el('div', 'gemr-geo-side-list');
					each(oreList, function (x) {
						grid.appendChild(oreButton(x, x.n));
					});
					side.appendChild(grid);
					if (data.pending) {
						side.appendChild(el('p', 'gemr-geo-side-note', data.pending));
					}
					section(L.govs);
					var tags = el('div', 'gemr-geo-side-tags');
					Object.keys(data.govs).forEach(function (slug) {
						tags.appendChild(button('gemr-geo-side-tag', data.govs[slug].name, function () {
							view({ gov: slug });
						}));
					});
					side.appendChild(tags);
					return;
				}

				backButton();

				if (o) { /* One ore, in every governorate or in the selected one. */
					var head = el('div', 'gemr-geo-side-head');
					head.appendChild(swatch(o));
					head.appendChild(el('h2', '', o.name));
					side.appendChild(head);
					var entries = o.govs.filter(function (x) {
						return !g || x.gov === sel.gov;
					});
					var total = entries.reduce(function (t, x) {
						return t + x.n;
					}, 0);
					var sub = [o.cls, g ? g.name : '', (g ? L.nSites : L.count).replace('{n}', total).replace('{m}', entries.length)].filter(Boolean).join(' · ');
					side.appendChild(el('p', 'gemr-geo-side-sub', sub));
					if (o.url) {
						side.appendChild(pageLink(L.orePage, o.url));
					}
					section(g ? L.reserves : L.where);
					each(entries, function (x) {
						var card = el('div', 'gemr-geo-side-card');
						var name = data.govs[x.gov] ? data.govs[x.gov].name : x.gov;
						var top = button('gemr-geo-side-cardhead', '', function () {
							view({ gov: x.gov });
						});
						top.appendChild(el('span', '', name));
						top.appendChild(el('b', '', L.nSites.replace('{n}', x.n)));
						card.appendChild(top);
						if (x.rows.length) {
							card.appendChild(rowsList(x.rows));
						}
						side.appendChild(card);
					});
					if (g) {
						var more = el('div', 'gemr-geo-side-tags');
						more.appendChild(button('gemr-geo-side-tag', L.allOre.replace('{name}', o.name), function () {
							view({ ore: o.key });
						}));
						more.appendChild(button('gemr-geo-side-tag', L.allGov.replace('{name}', g.name), function () {
							view({ gov: sel.gov });
						}));
						side.appendChild(more);
						if (g.url) {
							side.appendChild(pageLink(L.govPage, g.url));
						}
					}
					return;
				}

				/* One governorate. */
				side.appendChild(el('h2', 'gemr-geo-side-title', g.name));
				if (g.tagline) {
					side.appendChild(el('p', 'gemr-geo-side-sub', g.tagline));
				}
				if (g.headline) {
					var fact = el('p', 'gemr-geo-side-fact');
					fact.appendChild(el('strong', '', g.headline));
					fact.appendChild(el('span', '', g.text));
					side.appendChild(fact);
				}
				if (g.url) {
					side.appendChild(pageLink(L.govPage, g.url));
				}
				section(L.govOres);
				var mine = (perGov[sel.gov] || []).slice().sort(function (a, b) {
					return b.n - a.n;
				});
				if (mine.length) {
					var list = el('div', 'gemr-geo-side-list');
					each(mine, function (x) {
						var b = button('gemr-geo-side-item', '', function () {
							view({ ore: x.ore, gov: sel.gov });
						});
						b.appendChild(swatch(ores[x.ore]));
						b.appendChild(el('span', '', ores[x.ore].name));
						b.appendChild(el('b', '', String(x.n)));
						list.appendChild(b);
					});
					side.appendChild(list);
				} else {
					side.appendChild(el('p', 'gemr-geo-side-note', L.none));
				}
				if (g.rows.length) {
					section(L.reserves);
					var table = el('table', 'gemr-gov-table gemr-geo-side-table');
					var thead = el('thead');
					var hr = el('tr');
					each([L.ore, L.site, L.reserve], function (t) {
						hr.appendChild(el('th', '', t));
					});
					thead.appendChild(hr);
					table.appendChild(thead);
					var tb = el('tbody');
					each(g.rows, function (r) {
						var tr = el('tr');
						each([r.ore, r.site, r.reserve], function (t) {
							tr.appendChild(el('td', '', t));
						});
						tb.appendChild(tr);
					});
					table.appendChild(tb);
					side.appendChild(table);
				}
				if (g.priority) {
					side.appendChild(el('p', 'gemr-gov-priority', g.priority));
				}
			}

			function open() {
				closePanel();
				hide(true);
				placeholder.style.height = root.offsetHeight + 'px';
				root.parentNode.insertBefore(placeholder, root);
				holder.appendChild(root);
				root.classList.add('is-full');
				view({});
				dialog.showModal();
			}

			dialog.addEventListener('close', function () {
				root.classList.remove('is-full');
				placeholder.parentNode.replaceChild(root, placeholder);
				apply('', '', '');
			});
			dialog.addEventListener('click', function (e) {
				e.stopPropagation();
			});
			close.addEventListener('click', function () {
				dialog.close();
			});
			/* In full screen a governorate opens in the side panel instead of leaving the page. */
			each(govs, function (gp) {
				(gp.closest('a') || gp).addEventListener('click', function (e) {
					if (isFull()) {
						e.preventDefault();
						view({ gov: gp.getAttribute('data-gov') });
					}
				});
			});

			return { open: open, view: view };
		}

		if (fullBtn && fullData && window.HTMLDialogElement) {
			fullBtn.addEventListener('click', function (e) {
				e.preventDefault();
				e.stopPropagation();
				if (!full) {
					full = buildFull();
				}
				full.open();
			});
		}

		document.addEventListener('click', function () {
			hide(true);
			closePanel();
			each(root.querySelectorAll('[data-gemr-tip-toggle].is-open'), function (b) {
				b.classList.remove('is-open');
			});
		});
		document.addEventListener('keydown', function (e) {
			if ('Escape' === e.key) {
				hide(true);
				closePanel();
			}
		});
	}

	each(document.querySelectorAll('[data-gemr-geo]'), init);
})();
