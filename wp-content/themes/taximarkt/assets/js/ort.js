/**
 * Ort-Suche: Tippen statt Scrollen.
 * - <select name="loc"> (Anzeige aufgeben/bearbeiten): wird versteckt, ein Suchfeld setzt seinen Wert (Ort-ID bleibt gleich).
 * - <input name="ort"> (Filter der Anzeigenliste): bekommt Vorschläge, freier Text/PLZ bleibt möglich.
 * Ohne JavaScript bleibt alles wie bisher.
 */
(function () {
	'use strict';
	var CFG = window.TMORT || {};
	var MAX = 20; // Liste scrollt; kurze Eingaben wie „burg“ haben viele Treffer

	/** Kleinbuchstaben, Umlaute → ae/oe/ue/ss, Akzente weg. */
	function norm(s) {
		return String(s).toLowerCase()
			.replace(/ä/g, 'ae').replace(/ö/g, 'oe').replace(/ü/g, 'ue').replace(/ß/g, 'ss')
			.normalize('NFD').replace(/[̀-ͯ]/g, '');
	}

	function item(id, name, land) {
		var n = norm(name);
		// Wortanfänge (nach Leerzeichen, Bindestrich, Komma, Klammer, Schrägstrich)
		var starts = [0];
		n.replace(/[\s\-,(\/.]+/g, function (m, i) { starts.push(i + m.length); return m; });
		return { id: String(id), name: name, land: land || '', n: n, starts: starts };
	}

	/** Treffer: Namensanfang, dann Wortanfang, dann irgendwo; jeweils alphabetisch. Bundesländer nach Orten. */
	function search(list, q) {
		q = norm(q.trim());
		if (!q) { return []; }
		var hits = [];
		for (var i = 0; i < list.length; i++) {
			var it = list[i], pos = it.n.indexOf(q);
			if (pos < 0) { continue; }
			var rank = pos === 0 ? 0 : 2;
			if (rank) {
				for (var k = 1; k < it.starts.length; k++) {
					if (it.n.indexOf(q, it.starts[k]) === it.starts[k]) { rank = 1; break; }
				}
			}
			hits.push({ it: it, r: rank * 2 + (it.land ? 0 : 1) });
		}
		hits.sort(function (a, b) { return a.r - b.r || a.it.n.localeCompare(b.it.n); });
		return hits.slice(0, MAX).map(function (h) { return h.it; });
	}

	var dataP = null;
	function loadData() {
		if (!dataP) {
			dataP = CFG.url && window.fetch
				? fetch(CFG.url, { credentials: 'omit' }).then(function (r) { return r.ok ? r.json() : { o: [], p: {} }; }).catch(function () { return { o: [], p: {} }; })
				: Promise.resolve({ o: [], p: {} });
		}
		return dataP;
	}

	var uid = 0;

	/**
	 * Suchfeld mit Vorschlagsliste.
	 * opts: input, getList() → Promise<list>, onPick(item), onType(text)
	 */
	function combo(opts) {
		var inp = opts.input, id = 'tm-ort-' + (++uid), act = -1, cur = [];
		var wrap = document.createElement('span');
		wrap.className = 'ac';
		inp.parentNode.insertBefore(wrap, inp);
		wrap.appendChild(inp);
		var ul = document.createElement('ul');
		ul.className = 'ac-list';
		ul.id = id;
		ul.setAttribute('role', 'listbox');
		ul.hidden = true;
		wrap.appendChild(ul);
		inp.setAttribute('role', 'combobox');
		inp.setAttribute('aria-autocomplete', 'list');
		inp.setAttribute('aria-expanded', 'false');
		inp.setAttribute('aria-controls', id);
		inp.setAttribute('autocomplete', 'off');

		function close() {
			ul.hidden = true; act = -1; cur = [];
			inp.setAttribute('aria-expanded', 'false');
			inp.removeAttribute('aria-activedescendant');
		}
		function mark(i) {
			act = i;
			for (var k = 0; k < ul.children.length; k++) {
				ul.children[k].setAttribute('aria-selected', k === i ? 'true' : 'false');
			}
			if (i >= 0 && ul.children[i]) {
				inp.setAttribute('aria-activedescendant', ul.children[i].id);
				ul.children[i].scrollIntoView({ block: 'nearest' });
			}
		}
		function pick(i) {
			var it = cur[i];
			if (!it) { return; }
			close();
			opts.onPick(it);
		}
		function render(list) {
			cur = list;
			ul.textContent = '';
			if (!list.length) { close(); return; }
			list.forEach(function (it, i) {
				var li = document.createElement('li');
				li.id = id + '-' + i;
				li.setAttribute('role', 'option');
				li.setAttribute('aria-selected', 'false');
				var b = document.createElement('span');
				b.textContent = it.name;
				li.appendChild(b);
				var s = document.createElement('small');
				s.textContent = it.land || 'Bundesland';
				li.appendChild(s);
				// pointerdown: vor dem Verlassen des Feldes auswählen (Finger und Maus)
				li.addEventListener('pointerdown', function (e) { e.preventDefault(); pick(i); });
				ul.appendChild(li);
			});
			ul.hidden = false;
			inp.setAttribute('aria-expanded', 'true');
			act = -1;
		}
		function update() {
			var q = inp.value;
			if (opts.onType) { opts.onType(q); }
			if (!q.trim() || /^\d+$/.test(q.trim())) { close(); return; }
			opts.getList().then(function (list) {
				if (inp.value === q) { render(search(list, q)); }
			});
		}
		inp.addEventListener('input', update);
		inp.addEventListener('focus', function () { opts.getList(); });
		inp.addEventListener('keydown', function (e) {
			if (ul.hidden) {
				if (e.key === 'ArrowDown' && inp.value.trim()) { update(); e.preventDefault(); }
				return;
			}
			if (e.key === 'ArrowDown') { mark(Math.min(act + 1, cur.length - 1)); e.preventDefault(); }
			else if (e.key === 'ArrowUp') { mark(Math.max(act - 1, 0)); e.preventDefault(); }
			else if (e.key === 'Enter') { if (act >= 0 || cur.length === 1) { pick(act >= 0 ? act : 0); e.preventDefault(); } }
			else if (e.key === 'Escape') { close(); e.preventDefault(); }
			else if (e.key === 'Tab' && act >= 0) { pick(act); }
		});
		inp.addEventListener('blur', function () { setTimeout(close, 0); });
		return { close: close };
	}

	/* Anzeige aufgeben/bearbeiten: Dropdown → Suchfeld */
	document.querySelectorAll('select[name="loc"]').forEach(function (sel) {
		var list = [], land = '', byId = {};
		Array.prototype.forEach.call(sel.options, function (o) {
			if (!o.value) { return; }
			var name = o.text.replace(/^(–\s)+/, '');
			if (name === o.text) { land = name; }
			var it = item(o.value, name, name === o.text ? '' : land);
			list.push(it);
			byId[it.id] = it;
		});
		var ready = Promise.resolve(list);

		var inp = document.createElement('input');
		inp.type = 'text';
		inp.className = sel.className;
		inp.placeholder = 'Ort eingeben, z. B. Hamburg';
		inp.setAttribute('aria-label', 'Ort');
		inp.setAttribute('enterkeyhint', 'done');
		var cur = byId[sel.value];
		inp.value = cur ? cur.name : '';
		sel.parentNode.insertBefore(inp, sel);
		sel.hidden = true;
		sel.tabIndex = -1;
		sel.setAttribute('aria-hidden', 'true');

		function check() {
			var bad = inp.value.trim() && !(byId[sel.value] && byId[sel.value].name === inp.value);
			inp.setCustomValidity(bad ? 'Bitte einen Ort aus der Liste wählen.' : '');
		}
		function set(it) {
			sel.value = it ? it.id : '';
			inp.value = it ? it.name : '';
			check();
			sel.dispatchEvent(new Event('change', { bubbles: true }));
		}
		combo({
			input: inp,
			getList: function () { return ready; },
			onPick: set,
			onType: function (q) {
				if (!q.trim()) { set(null); return; }
				if (sel.value && (!byId[sel.value] || byId[sel.value].name !== q)) { sel.value = ''; }
				check();
			}
		});
		// Beim Verlassen: genau ein Treffer → übernehmen, sonst Hinweis.
		inp.addEventListener('change', function () {
			if (inp.value.trim() && !sel.value) {
				var h = search(list, inp.value);
				if (h.length === 1 || (h[0] && norm(h[0].name) === norm(inp.value.trim()))) { set(h[0]); }
			}
			check();
		});

		// PLZ eingegeben und eindeutig (aus bisherigen Anzeigen) → Ort vorschlagen, wenn noch keiner gewählt ist.
		var form = sel.form, zip = form && form.querySelector('[name="zipcode"]');
		if (zip) {
			var hint = document.createElement('small');
			hint.className = 'ac-hint';
			hint.hidden = true;
			inp.parentNode.parentNode.appendChild(hint);
			zip.addEventListener('focus', loadData, { once: true });
			zip.addEventListener('input', function () {
				var z = zip.value.trim();
				if (!/^\d{5}$/.test(z) || sel.value) { return; }
				loadData().then(function (d) {
					var tid = d.p && d.p[z];
					if (tid && byId[String(tid)] && !sel.value) {
						set(byId[String(tid)]);
						hint.textContent = 'Ort aus PLZ übernommen – bei Bedarf ändern.';
						hint.hidden = false;
					}
				});
			});
			inp.addEventListener('input', function () { hint.hidden = true; });
		}
	});

	/* Filter der Anzeigenliste: Vorschläge zum Freitextfeld „PLZ oder Ort“ */
	document.querySelectorAll('input[name="ort"]').forEach(function (inp) {
		if (inp.getAttribute('role') === 'combobox') { return; }
		var listP = null;
		combo({
			input: inp,
			getList: function () {
				if (!listP) {
					listP = loadData().then(function (d) {
						return (d.o || []).map(function (r) { return item(r[0], r[1], r[2]); });
					});
				}
				return listP;
			},
			onPick: function (it) {
				inp.value = it.name;
				inp.dispatchEvent(new Event('change', { bubbles: true }));
			}
		});
	});
})();
