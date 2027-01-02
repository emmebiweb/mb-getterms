/* mB GetTerms Consent - admin */
(function () {
	'use strict';

	var cfg = window.mbGtAdmin || {};

	function post(action, data) {
		var body = new URLSearchParams();
		body.append('action', action);
		body.append('nonce', cfg.nonce);
		Object.keys(data || {}).forEach(function (k) { body.append(k, data[k]); });
		return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (r) { return r.json(); });
	}

	function showMsg(el, text, type) {
		el.hidden = false;
		el.className = 'mb-gt-msg is-' + (type || 'info');
		el.textContent = text;
	}

	/* ---------- Sincronizzazione token ---------- */
	var syncBtn = document.getElementById('mb-gt-sync');
	var tokenEl = document.getElementById('mb-gt-token');
	var msgEl = document.getElementById('mb-gt-sync-msg');

	function serverSync(token) {
		return post('mb_gt_sync_server', { token: token }).then(function (res) {
			if (res && res.success) {
				showMsg(msgEl, res.data + ' Ricarico…', 'ok');
				window.location.reload();
			} else {
				showMsg(msgEl, (res && res.data) || 'Sincronizzazione non riuscita.', 'error');
				syncBtn.disabled = false;
			}
		});
	}

	if (syncBtn && tokenEl) {
		syncBtn.addEventListener('click', function () {
			var token = (tokenEl.value || '').trim();
			if (!token) {
				showMsg(msgEl, 'Inserisci il token GetTerms.', 'error');
				return;
			}
			syncBtn.disabled = true;
			showMsg(msgEl, 'Collegamento a GetTerms…', 'info');

			// Stessa chiamata del plugin ufficiale, fatta dal browser.
			var host = cfg.host || window.location.hostname;
			var url = 'https://app.getterms.io/api/wp-plugin/v1/' + encodeURIComponent(token) +
				'?dm=' + encodeURIComponent(window.btoa('https://' + host));

			fetch(url, { headers: { 'X-Site-Domain': host } })
				.then(function (r) {
					if (!r.ok) { throw new Error('HTTP ' + r.status); }
					return r.text();
				})
				.then(function (text) {
					return post('mb_gt_save_sync', { payload: text });
				})
				.then(function (res) {
					if (res && res.success) {
						showMsg(msgEl, res.data + ' Ricarico…', 'ok');
						window.location.reload();
					} else {
						throw new Error((res && res.data) || 'risposta non valida');
					}
				})
				.catch(function () {
					// Fallback: chiamata lato server.
					showMsg(msgEl, 'Tentativo lato server…', 'info');
					serverSync(token).catch(function () {
						showMsg(msgEl, 'Sincronizzazione non riuscita. Usa l\'embed code.', 'error');
						syncBtn.disabled = false;
					});
				});
		});
	}

	/* ---------- Verifica homepage ---------- */
	var checkBtn = document.getElementById('mb-gt-check');
	var out = document.getElementById('mb-gt-check-result');

	if (checkBtn && out) {
		checkBtn.addEventListener('click', function () {
			checkBtn.disabled = true;
			out.innerHTML = '<p>Verifica in corso…</p>';
			post('mb_gt_check', {})
				.then(function (res) {
					out.innerHTML = '';
					if (!res || !res.success) {
						out.innerHTML = '';
						var p = document.createElement('p');
						p.className = 'mb-gt-msg is-error';
						p.textContent = (res && res.data) || 'Verifica non riuscita.';
						out.appendChild(p);
						return;
					}
					var ul = document.createElement('ul');
					ul.className = 'mb-gt-checks';
					res.data.forEach(function (c) {
						var li = document.createElement('li');
						li.className = 'is-' + c.status;
						li.textContent = c.text;
						ul.appendChild(li);
					});
					out.appendChild(ul);
				})
				.catch(function () {
					out.innerHTML = '<p class="mb-gt-msg is-error">Errore durante la verifica.</p>';
				})
				.then(function () { checkBtn.disabled = false; });
		});
	}

	/* ---------- Schede ---------- */
	var tabs = document.querySelectorAll('.mb-gt-tabs [data-tab]');
	var panels = document.querySelectorAll('.mb-gt-panel');
	var saveBar = document.querySelector('.mb-gt-savebar');
	function showTab(name) {
		var found = false;
		tabs.forEach(function (t) { var on = t.getAttribute('data-tab') === name; t.classList.toggle('is-active', on); t.setAttribute('aria-selected', on ? 'true' : 'false'); if (on) { found = true; } });
		if (!found) { name = 'generale'; return showTab(name); }
		panels.forEach(function (p) { p.hidden = p.getAttribute('data-panel') !== name; });
		if (saveBar) { saveBar.hidden = name === 'verifica'; }
		try { localStorage.setItem('mbGtTab', name); } catch (e) {}
	}
	tabs.forEach(function (t) { t.addEventListener('click', function () { showTab(t.getAttribute('data-tab')); }); });
	if (tabs.length) {
		var start = 'generale';
		try { start = localStorage.getItem('mbGtTab') || 'generale'; } catch (e) {}
		showTab(start);
	}

	/* ---------- Campi dipendenti ---------- */
	var form = document.querySelector('.mb-gt-form');
	function val(field) {
		var el = form && form.querySelector('[name$="[' + field + ']"]:checked');
		return el ? el.value : '';
	}
	function checked(field) {
		var el = form && form.querySelector('input[type=checkbox][name$="[' + field + ']"]');
		return !!(el && el.checked);
	}
	function deps() {
		if (!form) { return; }
		var custom = val('btn_style') === 'custom';
		document.querySelectorAll('.mb-gt-dep-custom').forEach(function (el) { el.hidden = !custom; });
		var gtm = checked('gtm_enabled');
		document.querySelectorAll('.mb-gt-dep-gtm').forEach(function (el) { el.classList.toggle('is-dim', !gtm); });
		document.querySelectorAll('[data-show-if]').forEach(function (el) {
			var p = el.getAttribute('data-show-if').split('=');
			el.hidden = val(p[0]) !== p[1];
		});
		document.querySelectorAll('.mb-gt-dep-alt').forEach(function (el) { el.hidden = !checked('alt_banner'); });
		preview();
		bannerPreview();
	}

	/* ---------- Posizione del banner: dispositivi e anteprima ---------- */
	var shown = { set: 'banner', device: '' };
	var SCREENS = { '': [1280, 800, 'Desktop'], _t: [820, 1100, 'Tablet'], _m: [390, 780, 'Telefono'] };
	function raw(key) {
		var el = form.querySelector('[data-key="' + key + '"]');
		return el ? el.value : '';
	}
	function resolve(key) {
		var chain = [], d = shown.device, out = '';
		if (shown.set === 'alt_banner') { chain.push('alt_banner_' + key + d, 'alt_banner_' + key); }
		chain.push('banner_' + key + d, 'banner_' + key);
		chain.some(function (k) { out = raw(k); return out !== ''; });
		return out;
	}
	function bannerPreview() {
		var screen = document.querySelector('.mb-gt-preview__screen');
		if (!screen) { return; }
		if (shown.set === 'alt_banner' && !checked('alt_banner')) { shown.set = 'banner'; }
		var size = SCREENS[shown.device], phone = shown.device === '_m';
		var scale = Math.min(232 / size[0], 260 / size[1]);
		var box = screen.firstElementChild, auto = phone ? 15 : 30;
		var px = function (v) { return Math.round(v * scale * 10) / 10 + 'px'; };
		var dist = function (key) { var n = parseInt(resolve(key), 10); return isNaN(n) ? auto : n; };
		var x = dist('x'), y = dist('y'), h = resolve('h') || 'left', top = resolve('v') === 'top';
		var width = phone ? size[0] - 2 * x : Math.min(parseInt(raw('banner_max_width'), 10) || 400, size[0] - 2 * x);
		screen.style.width = px(size[0]);
		screen.style.height = px(size[1]);
		box.style.width = px(Math.max(60, width));
		box.style.top = top ? px(y) : 'auto';
		box.style.bottom = top ? 'auto' : px(y);
		box.style.left = h === 'left' ? px(x) : (h === 'center' ? '50%' : 'auto');
		box.style.right = h === 'right' ? px(x) : 'auto';
		box.style.transform = h === 'center' ? 'translateX(-50%)' : 'none';
		document.getElementById('mb-gt-banner-caption').textContent = size[2] + (shown.set === 'alt_banner' ? ', pagine scelte' : '');
	}
	document.querySelectorAll('.mb-gt-pos').forEach(function (pos) {
		var set = pos.getAttribute('data-pos');
		pos.querySelectorAll('[data-device]').forEach(function (b) {
			b.addEventListener('click', function () {
				var d = b.getAttribute('data-device');
				pos.querySelectorAll('[data-device]').forEach(function (o) { o.setAttribute('aria-pressed', o === b ? 'true' : 'false'); });
				pos.querySelectorAll('[data-device-panel]').forEach(function (p) { p.hidden = p.getAttribute('data-device-panel') !== d; });
				shown = { set: set, device: d };
				bannerPreview();
			});
		});
		pos.addEventListener('focusin', function () {
			var on = pos.querySelector('[data-device][aria-pressed="true"]');
			shown = { set: set, device: on ? on.getAttribute('data-device') : '' };
			bannerPreview();
		});
	});

	/* ---------- Anteprima pulsante ---------- */
	function num(key, def) {
		var el = form && form.querySelector('[data-key="' + key + '"]');
		var n = el ? parseInt(el.value, 10) : NaN;
		return isNaN(n) ? def : n;
	}
	function color(key) {
		var el = form && form.querySelector('.mb-gt-colorhex[data-key="' + key + '"]');
		return el && /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(el.value) ? el.value : '';
	}
	function setLabel(key, text) {
		var el = document.querySelector('[data-label="' + key + '"]');
		if (el) { el.textContent = text; }
	}
	var hovering = false;
	function preview() {
		var btn = document.querySelector('.mb-gt-preview__btn');
		if (!btn) { return; }
		var w = Math.max(20, Math.min(120, num('btn_width', 40)));
		var h = Math.max(20, Math.min(120, num('btn_height', 40)));
		var round = val('btn_shape') === 'round';
		if (round) { w = h = Math.max(w, h); }
		var stage = btn.parentNode;
		var right = val('btn_side') === 'right';
		btn.style.width = w + 'px';
		btn.style.height = h + 'px';
		btn.style.borderRadius = round ? '50%' : '0';
		btn.style.background = hovering ? (color('btn_bg_hover') || color('btn_bg')) : color('btn_bg');
		btn.style.setProperty('--mb-icon', color('btn_icon') || '#fff');
		btn.style.setProperty('--mb-icon-size', Math.round(Math.min(w, h) * 0.56) + 'px');
		btn.style.left = right ? 'auto' : Math.min(num('btn_offset_x', 0), 40) + 'px';
		btn.style.right = right ? Math.min(num('btn_offset_x', 0), 40) + 'px' : 'auto';
		var top = val('btn_vside') === 'top';
		var y = Math.min(num('btn_offset_y', 20), 90) + 'px';
		btn.style.top = top ? y : 'auto';
		btn.style.bottom = top ? 'auto' : y;
		stage.querySelectorAll('.mb-gt-corner').forEach(function (c) {
			c.setAttribute('aria-pressed', c.getAttribute('data-corner') === (top ? 'top' : 'bottom') + '-' + (right ? 'right' : 'left') ? 'true' : 'false');
		});
		setLabel('btn_offset_y', top ? 'Dall\'alto' : 'Dal basso');
		setLabel('btn_offset_x', right ? 'Da destra' : 'Da sinistra');
	}
	var pbtn = document.querySelector('.mb-gt-preview__btn');
	if (pbtn) {
		pbtn.addEventListener('mouseenter', function () { hovering = true; preview(); });
		pbtn.addEventListener('mouseleave', function () { hovering = false; preview(); });
	}

	/* ---------- Angoli cliccabili dell'anteprima ---------- */
	document.querySelectorAll('.mb-gt-corner').forEach(function (c) {
		c.addEventListener('click', function () {
			var pos = c.getAttribute('data-corner').split('-');
			form.querySelector('[name$="[btn_vside]"][value="' + pos[0] + '"]').checked = true;
			form.querySelector('[name$="[btn_side]"][value="' + pos[1] + '"]').checked = true;
			form.dispatchEvent(new Event('change'));
		});
	});

	/* ---------- Colori: campione e codice restano allineati ---------- */
	document.querySelectorAll('.mb-gt-color').forEach(function (box) {
		var swatch = box.querySelector('input[type=color]');
		var hex = box.querySelector('.mb-gt-colorhex');
		swatch.addEventListener('input', function () { hex.value = swatch.value; });
		hex.addEventListener('input', function () {
			var v = hex.value.trim();
			if (v && v.charAt(0) !== '#') { v = '#' + v; }
			if (/^#[0-9a-f]{3}$/i.test(v)) { v = v.replace(/([0-9a-f])/gi, '$1$1'); }
			if (/^#[0-9a-f]{6}$/i.test(v)) { swatch.value = v.toLowerCase(); }
		});
		// Uscendo dal campo il codice torna sempre valido.
		hex.addEventListener('blur', function () { if (hex.value !== swatch.value) { hex.value = swatch.value; form.dispatchEvent(new Event('change')); } });
	});

	/* ---------- Modifiche non salvate ---------- */
	var stateEl = document.querySelector('.mb-gt-savebar__state');
	function snapshot() { return new URLSearchParams(new FormData(form)).toString(); }
	var saved = form ? snapshot() : '';
	function dirty() {
		var on = snapshot() !== saved;
		saveBar.classList.toggle('is-dirty', on);
		if (stateEl.textContent !== (on ? 'Modifiche non salvate' : '')) { stateEl.textContent = on ? 'Modifiche non salvate' : ''; }
	}

	if (form) {
		form.addEventListener('change', deps);
		form.addEventListener('input', deps);
		form.addEventListener('change', dirty);
		form.addEventListener('input', dirty);
		deps();
	}

	/* ---------- Copia shortcode ---------- */
	document.querySelectorAll('.mb-gt-copy').forEach(function (code) {
		code.setAttribute('title', 'Clic per copiare');
		code.addEventListener('click', function () {
			var text = code.textContent;
			var done = function () { code.classList.add('is-copied'); setTimeout(function () { code.classList.remove('is-copied'); }, 1200); };
			if (navigator.clipboard) { navigator.clipboard.writeText(text).then(done); } else {
				var r = document.createRange(); r.selectNodeContents(code); var sel = getSelection(); sel.removeAllRanges(); sel.addRange(r); document.execCommand('copy'); done();
			}
		});
	});
})();
