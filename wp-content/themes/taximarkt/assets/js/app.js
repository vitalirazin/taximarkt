/*!
 * Taximarkt – Frontend (ohne jQuery, per defer geladen).
 * Alles funktioniert auch ohne JavaScript; dieses Skript verbessert nur.
 */
(function () {
	'use strict';

	var TMC = window.TM || { rest: '/wp-json/tm/v1/', nonce: '', loggedIn: false, login: '/mein-konto/', view: 0 };
	var $ = function (s, c) { return (c || document).querySelector(s); };
	var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
	var num = function (v) {
		v = String(v == null ? '' : v).trim().replace(/\s/g, '');
		if (v.indexOf(',') > -1) { v = v.replace(/\./g, '').replace(',', '.'); }
		var n = parseFloat(v);
		return isFinite(n) ? n : 0;
	};
	var eur = function (n) { return n.toLocaleString('de-DE', { style: 'currency', currency: 'EUR' }); };
	var fmt = function (n, d) { return n.toLocaleString('de-DE', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }); };
	var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
	var store = {
		get: function (k, d) { try { var v = localStorage.getItem(k); return v === null ? d : JSON.parse(v); } catch (e) { return d; } },
		set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* privat-Modus */ } }
	};
	var api = function (path, method) {
		var h = { 'Accept': 'application/json' };
		if (TMC.nonce) { h['X-WP-Nonce'] = TMC.nonce; }
		return fetch(TMC.rest + path, { method: method || 'GET', headers: h, credentials: 'same-origin' }).then(function (r) {
			if (!r.ok) { throw new Error(r.status); }
			return r.json();
		});
	};
	var table = function (rows) {
		return '<dl class="ptbl mt16">' + rows.map(function (r) {
			return '<div><dt><b>' + esc(r[0]) + '</b>' + (r[2] ? '<span>' + esc(r[2]) + '</span>' : '') + '</dt><dd class="nums">' + esc(r[1]) + '</dd></div>';
		}).join('') + '</dl>';
	};
	var note = function (cls, text) { return '<p class="note ' + cls + ' mt16">' + esc(text) + '</p>'; };

	/* ---------- Spam-Schutz: Zeitstempel für Gäste-Formulare ---------- */
	$$('[data-tm-time]').forEach(function (i) { i.value = Math.floor(Date.now() / 1000); });
	var tmLoad = Date.now();
	document.addEventListener('submit', function (e) {
		var f = e.target;
		if (!f.querySelector || !f.querySelector('[data-tm-time]')) { return; }
		var d = f.querySelector('input[name="tm_d"]');
		if (!d) { d = document.createElement('input'); d.type = 'hidden'; d.name = 'tm_d'; f.appendChild(d); }
		d.value = Math.floor((Date.now() - tmLoad) / 1000); // Ausfüllzeit, unabhängig von der Uhr des Geräts
	}, true);

	/* ---------- Mega-Menüs: nur eines offen, schließen bei Klick außerhalb / Esc ---------- */
	var megas = $$('details[data-mega]');
	megas.forEach(function (d) {
		d.addEventListener('toggle', function () {
			if (d.open) { megas.forEach(function (o) { if (o !== d) { o.open = false; } }); }
		});
	});
	document.addEventListener('click', function (e) {
		megas.forEach(function (d) { if (d.open && !d.contains(e.target)) { d.open = false; } });
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') {
			megas.forEach(function (d) { if (d.open) { d.open = false; var s = $('summary', d); if (s) { s.focus(); } } });
		}
	});

	/* ---------- Mobiles Menü ---------- */
	$$('[data-menu]').forEach(function (b) {
		var t = document.getElementById(b.getAttribute('aria-controls') || 'drawer');
		if (!t) { return; }
		b.addEventListener('click', function () {
			var open = !t.classList.contains('open');
			t.classList.toggle('open', open);
			b.setAttribute('aria-expanded', open ? 'true' : 'false');
			b.setAttribute('aria-label', open ? 'Menü schließen' : 'Menü öffnen');
		});
	});

	/* ---------- Filter auf Mobilgeräten ---------- */
	$$('[data-filter-toggle]').forEach(function (b) {
		var t = document.getElementById(b.getAttribute('aria-controls') || 'filter');
		if (!t) { return; }
		b.addEventListener('click', function () {
			var open = !t.classList.contains('open');
			t.classList.toggle('open', open);
			b.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (open) { t.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
		});
	});

	/* ---------- Sortierung u. Ä. sofort absenden ---------- */
	$$('form[data-autosubmit]').forEach(function (f) {
		f.addEventListener('change', function () { f.submit(); });
		var btn = $('button[type=submit]', f);
		if (btn) { btn.hidden = true; }
	});

	/* ---------- Startseite: Platzhalter je Bereich ---------- */
	var homeQ = $('[data-home-q]');
	if (homeQ) {
		$$('input[data-ph]').forEach(function (r) {
			r.addEventListener('change', function () { if (r.checked) { homeQ.placeholder = r.getAttribute('data-ph'); } });
		});
	}

	/* ---------- Ein-/Ausblenden über Checkbox (data-toggle="#id") ---------- */
	$$('input[data-toggle]').forEach(function (c) {
		var t = $(c.getAttribute('data-toggle'));
		if (!t) { return; }
		var sync = function () { t.hidden = !c.checked; };
		c.addEventListener('change', sync);
		sync();
	});

	/* ---------- Sicherheitsabfrage vor Löschen ---------- */
	$$('form[data-confirm]').forEach(function (f) {
		f.addEventListener('submit', function (e) {
			if (!window.confirm(f.getAttribute('data-confirm'))) { e.preventDefault(); }
		});
	});

	/* ---------- Postfach: ans Ende scrollen ---------- */
	$$('[data-scroll-end]').forEach(function (l) { l.scrollTop = l.scrollHeight; });

	/* ---------- Galerie ---------- */
	$$('[data-gal]').forEach(function (g) {
		var track = $('.gal-track', g);
		if (!track) { return; }
		var slides = $$('.gal-slide', track);
		var cnt = $('[data-gal-cnt]', g);
		var thumbs = $$('[data-gal-go]', g);
		var cur = 0;
		var go = function (i) {
			i = (i + slides.length) % slides.length;
			track.scrollTo({ left: slides[i].offsetLeft - track.offsetLeft, behavior: 'smooth' });
			mark(i);
		};
		var mark = function (i) {
			cur = i;
			if (cnt) { cnt.textContent = 'Bild ' + (i + 1) + ' von ' + slides.length; }
			thumbs.forEach(function (t, j) { t.setAttribute('aria-pressed', j === i ? 'true' : 'false'); });
		};
		$$('[data-gal-step]', g).forEach(function (b) {
			b.addEventListener('click', function () { go(cur + parseInt(b.getAttribute('data-gal-step'), 10)); });
		});
		thumbs.forEach(function (b) {
			b.addEventListener('click', function () { go(parseInt(b.getAttribute('data-gal-go'), 10)); });
		});
		track.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowRight') { e.preventDefault(); go(cur + 1); }
			if (e.key === 'ArrowLeft') { e.preventDefault(); go(cur - 1); }
		});
		var tmr;
		track.addEventListener('scroll', function () {
			clearTimeout(tmr);
			tmr = setTimeout(function () {
				var i = Math.round(track.scrollLeft / Math.max(1, track.clientWidth));
				if (i !== cur && slides[i]) { mark(i); }
			}, 80);
		}, { passive: true });
	});

	/* ---------- Telefonnummer auf Klick ---------- */
	$$('[data-phone]').forEach(function (b) {
		b.addEventListener('click', function () {
			if (b.getAttribute('data-loaded')) { return; }
			b.disabled = true;
			api('phone/' + b.getAttribute('data-phone')).then(function (d) {
				var a = document.createElement('a');
				a.className = b.className;
				if (d.phone) {
					a.href = 'tel:' + d.phone.replace(/[^\d+]/g, '');
					a.textContent = d.phone;
				} else {
					a.href = '#kontakt';
					a.textContent = 'Keine Nummer – bitte Nachricht schreiben';
				}
				b.replaceWith(a);
			}).catch(function () {
				b.disabled = false;
				var s = $('span', b);
				if (s) { s.textContent = 'Bitte später erneut versuchen'; }
			});
		});
	});

	/* ---------- Merkliste ohne Neuladen ---------- */
	document.addEventListener('submit', function (e) {
		var btn = e.target.querySelector && e.target.querySelector('[data-fav]');
		if (!btn || !TMC.loggedIn || !window.fetch) { return; }
		e.preventDefault();
		btn.disabled = true;
		api('fav/' + btn.getAttribute('data-fav'), 'POST').then(function (d) {
			$$('[data-fav="' + btn.getAttribute('data-fav') + '"]').forEach(function (b) {
				b.setAttribute('aria-pressed', d.fav ? 'true' : 'false');
				b.setAttribute('aria-label', d.fav ? 'Von der Merkliste entfernen' : 'Auf die Merkliste');
				var s = $('span', b);
				if (s) { s.textContent = d.fav ? 'Gemerkt' : 'Merken'; }
			});
			$$('[data-fav-count]').forEach(function (c) { c.textContent = d.count; c.hidden = !d.count; });
		}).catch(function () { e.target.submit(); }).then(function () { btn.disabled = false; });
	});

	/* ---------- Aufrufe zählen (1× je Anzeige und Tag) ---------- */
	TMC.view = parseInt(TMC.view, 10) || 0; // wp_localize_script liefert Text ("0" wäre sonst wahr)
	if (TMC.view && window.fetch) {
		var day = new Date().toISOString().slice(0, 10);
		var seen = store.get('tm_seen', {});
		if (seen.d !== day) { seen = { d: day, ids: [] }; }
		if (seen.ids.indexOf(TMC.view) < 0) {
			api('view/' + TMC.view, 'POST').then(function (d) {
				$$('[data-views]').forEach(function (v) { v.textContent = fmt(d.views); });
				seen.ids.push(TMC.view);
				store.set('tm_seen', seen);
			}).catch(function () {});
		}
	}

	/* ---------- Teilen und Drucken ---------- */
	$$('[data-share]').forEach(function (b) {
		b.addEventListener('click', function () {
			var data = { title: b.getAttribute('data-title') || document.title, url: location.href.split('?')[0] };
			if (navigator.share) { navigator.share(data).catch(function () {}); return; }
			var done = function () { var o = b.innerHTML; b.textContent = 'Link kopiert'; setTimeout(function () { b.innerHTML = o; }, 2000); };
			if (navigator.clipboard) { navigator.clipboard.writeText(data.url).then(done); } else { window.prompt('Link kopieren:', data.url); }
		});
	});
	$$('[data-print]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });

	/* ---------- Anzeige aufgeben: Zusatzfelder je Kategorie-Typ ---------- */
	var typSel = $('[data-typ-select]');
	if (typSel) {
		var typs = {};
		try { typs = JSON.parse(typSel.getAttribute('data-typs') || '{}'); } catch (e) { typs = {}; }
		var syncTyp = function () {
			var typ = typs[typSel.value] || '';
			$$('[data-typ-fields]').forEach(function (box) {
				var on = box.getAttribute('data-typ-fields').split(' ').indexOf(typ) > -1;
				box.classList.toggle('on', on);
				$$('input,select,textarea', box).forEach(function (i) { i.disabled = !on; });
			});
			var gn = $('[data-genehm-note]');
			if (gn) {
				var gc = [];
				try { gc = JSON.parse(gn.getAttribute('data-cats') || '[]'); } catch (e) { gc = []; }
				gn.hidden = gc.indexOf(parseInt(typSel.value, 10)) < 0;
			}
		};
		typSel.addEventListener('change', syncTyp);
		syncTyp();
	}

	/* ---------- Bild-Vorschau beim Hochladen ---------- */
	$$('input[data-img-preview]').forEach(function (inp) {
		var out = $(inp.getAttribute('data-img-preview'));
		if (!out || !window.URL) { return; }
		inp.addEventListener('change', function () {
			out.innerHTML = '';
			var files = Array.prototype.slice.call(inp.files || []);
			var max = 8;
			files.slice(0, max).forEach(function (f) {
				if (!/^image\//.test(f.type)) { return; }
				var li = document.createElement('li');
				var img = document.createElement('img');
				img.alt = '';
				img.src = URL.createObjectURL(f);
				img.onload = function () { URL.revokeObjectURL(img.src); };
				li.appendChild(img);
				if (f.size > 8 * 1024 * 1024) {
					var w = document.createElement('span');
					w.className = 'ctl';
					w.innerHTML = '<label>zu groß (über 8 MB)</label>';
					li.appendChild(w);
				}
				out.appendChild(li);
			});
			if (files.length > max) {
				var li2 = document.createElement('li');
				li2.innerHTML = '<span class="ctl"><label>nur ' + max + ' Bilder werden übernommen</label></span>';
				out.appendChild(li2);
			}
		});
	});

	/* =====================================================================
	 * Rechner (Werte ohne Gewähr, Stand der Regeln: Dezember 2026)
	 * ===================================================================== */
	var ML = function (dateStr) { return (dateStr || new Date().toISOString().slice(0, 10)) >= '2027-01-01' ? 14.60 : 13.90; };
	var MINIJOB = function (dateStr) { return (dateStr || new Date().toISOString().slice(0, 10)) >= '2027-01-01' ? 633 : 603; };

	var tools = {
		schicht: function (f) {
			var umsatz = num(f.umsatz.value), unbar = num(f.unbar.value), aus = num(f.auslagen.value);
			var std = num(f.std.value), wert = num(f.wert.value);
			var netto = umsatz / 1.07;
			var lohn = f.modell.value === 'stunde' ? std * wert : netto * wert / 100;
			var bar = umsatz - unbar - aus;
			var proStd = std > 0 ? lohn / std : 0;
			var ml = ML(f.datum.value);
			var h = table([
				['Umsatz netto', eur(netto), '7 % USt herausgerechnet (Nahverkehr)'],
				['Umsatzsteuer', eur(umsatz - netto)],
				['Lohn Fahrer/in (brutto)', eur(lohn), f.modell.value === 'stunde' ? fmt(std, 1) + ' Std. × ' + eur(wert) : fmt(wert, 1) + ' % vom Nettoumsatz'],
				['Bargeld abzugeben', eur(bar), 'Umsatz − unbar − Auslagen'],
				['Lohn je Stunde', eur(proStd)]
			]);
			if (std > 0) {
				h += proStd + 0.0001 < ml
					? note('bad', 'Unter dem Mindestlohn von ' + eur(ml) + ' je Stunde. Es fehlen ' + eur((ml - proStd) * std) + ' für diese Schicht.')
					: note('ok', 'Mindestlohn (' + eur(ml) + ' je Stunde) ist eingehalten.');
			}
			f._last = { datum: f.datum.value, fahrer: f.fahrer.value.trim(), std: std, umsatz: umsatz, unbar: unbar, bar: bar, lohn: Math.round(lohn * 100) / 100 };
			return h;
		},
		ust: function (f) {
			var brutto = num(f.brutto.value), km = num(f.km.value);
			var rate, why;
			if (f.kurier.checked) {
				rate = 19; why = 'Keine Personenbeförderung: Regelsteuersatz.';
			} else if (f.gemeinde.checked || km <= 50) {
				rate = 7; why = f.gemeinde.checked ? 'Fahrt innerhalb einer Gemeinde: ermäßigter Satz.' : 'Beförderungsstrecke bis 50 km: ermäßigter Satz.';
			} else {
				rate = 19; why = 'Mehr als 50 km und nicht innerhalb einer Gemeinde: Regelsteuersatz.';
			}
			var netto = brutto / (1 + rate / 100);
			return table([
				['Steuersatz', rate + ' %', why],
				['Netto', eur(netto)],
				['Umsatzsteuer', eur(brutto - netto)]
			]) + '<p class="muted mt8" style="font-size:13px">§ 12 Abs. 2 Nr. 10 UStG. Maßgeblich ist die gesamte Strecke der einzelnen Fahrt.</p>';
		},
		mindestlohn: function (f) {
			var lohn = num(f.lohn.value), std = num(f.std.value), d = f.jahr.value;
			var ml = ML(d), grenze = MINIJOB(d);
			var proStd = std > 0 ? lohn / std : 0;
			var h = table([
				['Lohn je Stunde', eur(proStd)],
				['Mindestlohn', eur(ml), d >= '2027-01-01' ? 'ab 1. Januar 2027' : 'bis 31. Dezember 2026'],
				['Minijob-Grenze', eur(grenze) + ' / Monat'],
				['Max. Stunden im Minijob', fmt(Math.floor(grenze / ml * 10) / 10, 1) + ' Std.']
			]);
			h += std > 0 && proStd + 0.0001 < ml
				? note('bad', 'Unter dem Mindestlohn. Nötig wären mindestens ' + eur(ml * std) + ' im Monat.')
				: note('ok', 'Mindestlohn eingehalten.');
			h += lohn > grenze
				? note('', 'Über der Minijob-Grenze: Das Arbeitsverhältnis ist kein Minijob mehr (Midijob oder regulär).')
				: note('', 'Im Rahmen der Minijob-Grenze.');
			return h;
		},
		erechnung: function (f) {
			var u = num(f.umsatz.value);
			var rows = [['Empfangen', 'seit 1.1.2025', 'Alle Unternehmen müssen E-Rechnungen annehmen können.']];
			var msg;
			if (!f.b2b.checked) {
				rows.push(['Ausstellen', 'keine Pflicht', 'Rechnungen nur an Privatkunden']);
				msg = note('ok', 'Für Rechnungen an Privatkunden gibt es keine E-Rechnungspflicht.');
			} else if (f.klein.checked) {
				rows.push(['Ausstellen', 'ausgenommen', 'Kleinunternehmer (§ 19 UStG)']);
				msg = note('ok', 'Als Kleinunternehmer müssen Sie keine E-Rechnungen ausstellen, können es aber.');
			} else if (u > 800000) {
				rows.push(['Ausstellen', 'ab 1.1.2027', 'Vorjahresumsatz über 800.000 €']);
				msg = note('bad', 'Sie müssen ab 2027 an Unternehmen E-Rechnungen (XRechnung/ZUGFeRD) stellen.');
			} else {
				rows.push(['Ausstellen', 'ab 1.1.2028', 'Vorjahresumsatz bis 800.000 €']);
				msg = note('', 'Bis Ende 2027 sind Papier- und PDF-Rechnungen noch erlaubt. Ab 2028 nur noch E-Rechnungen an Unternehmen. Taxiquittungen bis 250 € sind Kleinbetragsrechnungen und ausgenommen.');
			}
			return table(rows) + msg;
		},
		beratung: function (f) {
			var proz = $$('input[name="proz[]"]:checked', f).length;
			var art = f.art.value, km = num(f.km.value);
			var rows = [['Erstgespräch', 'kostenlos']];
			var sum = 0;
			if (art !== 'online') { rows.push(['Prozess-Analyse vor Ort', eur(490)]); sum += 490; }
			if (proz) { rows.push(['Einrichtung, ' + proz + ' Prozess' + (proz > 1 ? 'e' : ''), 'ab ' + eur(390 * proz)]); sum += 390 * proz; }
			if (art !== 'online' && km > 25) {
				var fahrt = km * 2 * 0.6 + Math.ceil(km * 2 / 60 * 2) * 22.5;
				rows.push(['Anfahrt', eur(fahrt), fmt(km * 2) + ' km Hin- und Rückweg + Fahrzeit']);
				sum += fahrt;
			}
			rows.push(['Schätzung gesamt', 'ab ' + eur(sum), 'netto zzgl. 19 % USt, unverbindlich']);
			return '<h3 style="font-size:16px">Ihre Schätzung</h3>' + table(rows);
		}
	};

	$$('form[data-tool]').forEach(function (f) {
		var t = tools[f.getAttribute('data-tool')];
		var out = $('.tool-out', f);
		if (!t || !out) { return; }
		var run = function () { out.innerHTML = t(f); };
		f.addEventListener('input', run);
		f.addEventListener('change', run);
		if (f.getAttribute('data-tool') !== 'beratung') {
			f.addEventListener('submit', function (e) { e.preventDefault(); run(); });
		}
		run();
	});

	/* ---------- Schichten speichern (nur im Browser) ---------- */
	$$('form[data-tool="schicht"]').forEach(function (f) {
		var list = $('[data-shift-list]', f);
		var KEY = 'tm_shifts';
		var draw = function () {
			var s = store.get(KEY, []);
			if (!list) { return; }
			if (!s.length) { list.innerHTML = ''; return; }
			var tot = s.reduce(function (a, x) { a.u += x.umsatz; a.l += x.lohn; a.b += x.bar; return a; }, { u: 0, l: 0, b: 0 });
			list.innerHTML = '<h3 style="font-size:16px" class="mt16">Gespeicherte Schichten (' + s.length + ')</h3><ul class="rows mt8">' + s.map(function (x, i) {
				return '<li><span style="flex:1 1 200px">' + esc(x.datum) + (x.fahrer ? ' · ' + esc(x.fahrer) : '') + '<br><span class="muted" style="font-size:13px">Umsatz ' + eur(x.umsatz) + ' · Lohn ' + eur(x.lohn) + ' · Bar ' + eur(x.bar) + '</span></span><span class="actions"><button type="button" class="btn sm" data-del="' + i + '">Entfernen</button></span></li>';
			}).join('') + '</ul><p class="sec mt8" style="font-size:14px">Summe: Umsatz ' + eur(tot.u) + ' · Lohn ' + eur(tot.l) + ' · Bar ' + eur(tot.b) + '</p>';
		};
		var save = $('[data-shift-save]', f), csv = $('[data-shift-csv]', f);
		if (save) {
			save.addEventListener('click', function () {
				if (!f._last) { return; }
				var s = store.get(KEY, []);
				s.unshift(f._last);
				store.set(KEY, s.slice(0, 200));
				draw();
			});
		}
		if (csv) {
			csv.addEventListener('click', function () {
				var s = store.get(KEY, []);
				var rows = [['Datum', 'Fahrer', 'Stunden', 'Umsatz', 'Unbar', 'Bar', 'Lohn']].concat(s.map(function (x) {
					return [x.datum, x.fahrer, fmt(x.std, 2), fmt(x.umsatz, 2), fmt(x.unbar, 2), fmt(x.bar, 2), fmt(x.lohn, 2)];
				}));
				var txt = rows.map(function (r) { return r.join('\t'); }).join('\n');
				var o = csv.textContent;
				var ok = function () { csv.textContent = 'Kopiert – in Excel einfügen'; setTimeout(function () { csv.textContent = o; }, 2500); };
				if (navigator.clipboard) { navigator.clipboard.writeText(txt).then(ok); } else { window.prompt('Tabelle kopieren:', txt); }
			});
		}
		if (list) {
			list.addEventListener('click', function (e) {
				var b = e.target.closest('[data-del]');
				if (!b) { return; }
				var s = store.get(KEY, []);
				s.splice(parseInt(b.getAttribute('data-del'), 10), 1);
				store.set(KEY, s);
				draw();
			});
		}
		draw();
	});

	/* ---------- Automatisierungs-Check ---------- */
	$$('[data-check]').forEach(function (c) {
		var KEY = 'tm_check';
		var items = $$('[data-check-item]', c);
		var n = $('[data-check-n]', c), bar = $('[data-check-bar]', c), txt = $('[data-check-text]', c);
		var state = store.get(KEY, {});
		items.forEach(function (i) { i.checked = !!state[i.getAttribute('data-check-item')]; });
		var draw = function () {
			var k = 0;
			items.forEach(function (i) { state[i.getAttribute('data-check-item')] = i.checked; if (i.checked) { k++; } });
			store.set(KEY, state);
			var p = items.length ? k / items.length : 0;
			if (n) { n.textContent = k; }
			if (bar) { bar.style.width = Math.round(p * 100) + '%'; }
			if (txt) {
				txt.textContent = p >= 0.8 ? 'Sehr gut. Ihr Betrieb ist weitgehend automatisiert.'
					: p >= 0.45 ? 'Ein guter Anfang. Bei den offenen Punkten steckt noch viel Zeitersparnis.'
					: 'Hier lässt sich viel Zeit sparen. Fangen Sie mit der Schichtabrechnung und den Belegen an.';
			}
		};
		c.addEventListener('change', draw);
		draw();
	});

	/* ---------- Sprachwahl: Übersetzung (GTranslate/Google) erst nach Auswahl laden ---------- */
	var langDlg = $('[data-lang-dlg]');
	if (langDlg) {
		var DEF = 'de';
		var langItems = $$('[data-lang]', langDlg);
		var langs = langItems.map(function (b) { return b.getAttribute('data-lang'); });
		var getCk = function (n) { var m = document.cookie.match(new RegExp('(?:^|; )' + n + '=([^;]*)')); return m ? decodeURIComponent(m[1]) : ''; };
		var setCk = function (n, v) { document.cookie = n + '=' + encodeURIComponent(v) + '; max-age=31536000; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : ''); };
		var loadGt = function (cb) {
			if (window.__GT && window.__GT.translator) { if (cb) { cb(); } return; }
			if (!window.tmGtScript) {
				window.gtranslateSettings = { default_language: DEF, languages: langs, url_structure: 'none', wrapper_selector: '.tm-lang' };
				window.tmGtScript = document.createElement('script');
				window.tmGtScript.src = 'https://cdn.gtranslate.net/widgets/latest/lib.min.js';
				document.body.appendChild(window.tmGtScript);
			}
			if (cb) { window.tmGtScript.addEventListener('load', cb, { once: true }); }
		};
		var cur = DEF;
		try { var st = JSON.parse(localStorage.getItem('__GT_TRANSLATE_LANGS')); if (st && typeof st.tgtLang === 'string') { cur = st.tgtLang; } } catch (e) { /* leer */ }
		if (langs.indexOf(cur) < 0) { cur = DEF; }
		var markLang = function (l) {
			langItems.forEach(function (b) { b.setAttribute('aria-current', b.getAttribute('data-lang') === l ? 'true' : 'false'); });
			// Knopf: Flagge der gewählten Sprache (24 × 16) und blass als Hintergrund
			var it = langItems.filter(function (b) { return b.getAttribute('data-lang') === l; })[0];
			var fl = it && it.querySelector('.fl');
			if (fl) {
				var svg = fl.querySelector('svg');
				$$('[data-lang-flag]').forEach(function (e) { e.innerHTML = fl.outerHTML; });
				$$('[data-lang-bg]').forEach(function (e) {
					e.innerHTML = fl.classList.contains('ph') || !svg ? '' : svg.outerHTML.replace('<svg ', '<svg preserveAspectRatio="xMidYMid slice" ');
				});
			}
		};
		var closeDlg = function () { if (langDlg.close) { langDlg.close(); } else { langDlg.removeAttribute('open'); } };
		var chooseLang = function (l) {
			cur = l;
			markLang(l);
			setCk('tm_lang_ask', '1');
			closeDlg();
			if (l === DEF && !window.tmGtScript) { return; }
			loadGt(function () { window.__GT.translator.translate(DEF, l); });
		};
		markLang(cur);
		$$('[data-lang-open]').forEach(function (b) {
			b.addEventListener('click', function () {
				if (langDlg.showModal) { if (!langDlg.open) { langDlg.showModal(); } } else { langDlg.setAttribute('open', ''); }
				var on = $('[aria-current="true"]', langDlg); if (on) { on.focus(); }
			});
		});
		$$('[data-lang-close]', langDlg).forEach(function (b) { b.addEventListener('click', closeDlg); });
		langDlg.addEventListener('click', function (e) { if (e.target === langDlg) { closeDlg(); } });
		langItems.forEach(function (b) { b.addEventListener('click', function () { chooseLang(b.getAttribute('data-lang')); }); });
		// Früher gewählte Sprache: Übersetzung beim Weiterklicken fortsetzen.
		if (cur !== DEF) { loadGt(); }

		// Einmaliger Hinweis, wenn die Browsersprache nicht Deutsch ist. Kein Auto-Wechsel, Entscheidung wird per Cookie gemerkt.
		var ask = $('[data-lang-ask]');
		if (ask && cur === DEF && !getCk('tm_lang_ask')) {
			var nl = String((navigator.languages && navigator.languages[0]) || navigator.language || DEF).toLowerCase();
			var base = nl.split('-')[0];
			var want = base === 'fa' ? 'fa-AF' : base;
			var texts = {};
			try { texts = JSON.parse(ask.getAttribute('data-texts') || '{}'); } catch (e2) { /* leer */ }
			if (want !== DEF && langs.indexOf(want) >= 0 && texts[want]) {
				$('[data-ask-q]', ask).textContent = texts[want][0];
				$('[data-ask-yes]', ask).textContent = texts[want][1];
				$('[data-ask-no]', ask).textContent = texts[want][2];
				ask.setAttribute('lang', want);
				ask.setAttribute('dir', (want === 'ar' || want === 'fa-AF') ? 'rtl' : 'ltr');
				ask.hidden = false;
				$('[data-ask-yes]', ask).addEventListener('click', function () { ask.hidden = true; chooseLang(want); });
				$('[data-ask-no]', ask).addEventListener('click', function () { ask.hidden = true; setCk('tm_lang_ask', '1'); });
			}
		}
	}
	/* ---------- Werbeanfrage: Firmenname + Unternehmer-Bestätigung nur für B2B-Formate ---------- */
	$$('[data-werben-form]').forEach(function (f) {
		var sel = $('[data-werbeform]', f), firma = $('input[name="firma"]', f), req = $('[data-req]', f), unt = $('[data-unternehmer]', f);
		if (!sel) { return; }
		var sync = function () {
			var o = sel.options[sel.selectedIndex];
			var b2b = !o || o.getAttribute('data-b2b') !== '0';
			if (firma) { firma.required = b2b; }
			if (req) { req.hidden = !b2b; }
			if (unt) { unt.hidden = !b2b; $('input', unt).required = b2b; }
		};
		sel.addEventListener('change', sync);
		sync();
	});
})();
