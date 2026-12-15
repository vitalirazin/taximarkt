/*!
 * Taximarkt – Live-Hinweis im Formular „Anzeige aufgeben“ (nur auf dieser Seite geladen).
 * Erkennt beim Tippen dieselben Risiko-Begriffe wie die Prüfung auf dem Server (moderation.php)
 * und bietet einen Formulierungsvorschlag an. Ohne JavaScript prüft der Server trotzdem.
 */
(function () {
	'use strict';
	var form = document.querySelector('[data-listing-form][data-mod]');
	if (!form) { return; }
	var cfg = {};
	try { cfg = JSON.parse(form.getAttribute('data-mod') || '{}'); } catch (e) { return; }
	var risk = cfg.risk || [];
	var box = form.querySelector('[data-mod-hint]');
	var title = form.querySelector('[name=title]');
	var desc = form.querySelector('[name=desc]');
	var cat = form.querySelector('[name=cat]');
	var imgOk = form.querySelector('[data-mod-imgok]');
	var files = form.querySelector('input[type=file][name="images[]"]');
	var hasOld = !!form.querySelector('input[name=main_img]');
	if (!box || !title || !desc) { return; }

	var LETTERS = /[\p{L}\p{N}]+/gu;
	var norm = function (s) {
		return String(s || '').toLowerCase()
			.replace(/ä/g, 'ae').replace(/ö/g, 'oe').replace(/ü/g, 'ue').replace(/ß/g, 'ss')
			.normalize('NFD').replace(/[̀-ͯ]/g, '');
	};
	var tokens = function (t) {
		var m = String(t || '').match(LETTERS) || [];
		return m.map(function (w) { return [w, norm(w)]; });
	};
	var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
	var span = function (tok, a, b) { return tok.slice(a, b + 1).map(function (t) { return t[0]; }).join(' '); };

	/* gleiche Logik wie tm_mod_find_near() in PHP */
	var findNear = function (term, tok) {
		var words = norm(term).split(/\s+/).filter(Boolean);
		if (!words.length || !tok.length) { return ''; }
		var pos = [], i, k;
		for (i = 0; i < words.length; i++) {
			pos[i] = [];
			for (k = 0; k < tok.length; k++) { if (tok[k][1].indexOf(words[i]) > -1) { pos[i].push(k); } }
			if (!pos[i].length) { pos = null; break; }
		}
		if (pos) {
			var gap = words.length + 1;
			for (var s = 0; s < pos[0].length; s++) {
				var start = pos[0][s], lo = start, hi = start, ok = true;
				for (i = 1; i < words.length; i++) {
					var best = null;
					pos[i].forEach(function (p) {
						if (Math.abs(p - start) <= gap && (best === null || Math.abs(p - start) < Math.abs(best - start))) { best = p; }
					});
					if (best === null) { ok = false; break; }
					lo = Math.min(lo, best); hi = Math.max(hi, best);
				}
				if (ok && hi - lo <= gap) { return span(tok, lo, hi); }
			}
		}
		var glued = words.join('');
		for (var a = 0; a < tok.length; a++) {
			var acc = '';
			for (var b = a; b < Math.min(tok.length, a + 4); b++) {
				acc += tok[b][1];
				if (acc.indexOf(glued) > -1 && (b > a || words.length > 1)) { return span(tok, a, b); }
			}
		}
		return '';
	};

	var check = function () {
		var fields = { Titel: tokens(title.value), Text: tokens(desc.value) };
		var hits = [], seen = {}, jobs = typ() === 'job' || typ() === 'jobgesuch';
		risk.forEach(function (term) {
			if (jobs && norm(term).indexOf('ohne fahrzeug') > -1) { return; }
			if (term.indexOf('+') > -1) {
				var parts = term.split('+').map(function (p) { return p.trim(); }), found = [];
				parts.forEach(function (p) {
					for (var f in fields) {
						var s = '';
						p.split('|').some(function (alt) { alt = alt.trim(); s = alt ? findNear(alt, fields[f]) : ''; return !!s; });
						if (s) { found.push([f, s]); break; }
					}
				});
				if (found.length === parts.length) { hits.push({ feld: found[0][0], stelle: found.map(function (x) { return x[1]; }).join(' … '), parts: found }); }
				return;
			}
			for (var f in fields) {
				var s = findNear(term, fields[f]);
				if (s) { hits.push({ feld: f, stelle: s, parts: [[f, s]] }); }
			}
		});
		return hits.filter(function (h) {
			var key = h.feld + '|' + h.stelle.toLowerCase();
			if (seen[key]) { return false; }
			seen[key] = 1; return true;
		});
	};

	var typ = function () {
		if (!cat) { return ''; }
		try { return (JSON.parse(cat.getAttribute('data-typs') || '{}'))[cat.value] || ''; } catch (e) { return ''; }
	};
	var place = function () {
		var s = form.querySelector('select[name=loc]');
		var t = s && s.value && s.options[s.selectedIndex] ? s.options[s.selectedIndex].text : '';
		if (!t) { var a = form.querySelector('[name=address]'); t = a ? a.value : ''; }
		return t.replace(/,.*$/, '').replace(/\s*\(.*\)\s*$/, '').trim();
	};

	/* Textstelle entfernen (Wörter mit beliebigen Trennzeichen dazwischen) */
	var removeSnippet = function (text, snip) {
		var words = snip.split(' ').map(function (w) { return w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); });
		var re = new RegExp(words.join('[^\\p{L}\\p{N}]+'), 'giu');
		return text.replace(re, '').replace(/[ \t]{2,}/g, ' ').replace(/ +([,.!?;:])/g, '$1').replace(/^[ ,.;:-]+/gm, '');
	};

	var apply = function () {
		var hits = check();
		var g = typ() === 'gesuch' || typ() === 'jobgesuch';
		var p = place();
		var s = cfg.sug || {};
		title.value = (g ? s.titelG : s.titel) + (p ? ' in ' + p : '');
		var d = desc.value;
		hits.forEach(function (h) { h.parts.forEach(function (x) { if (x[0] === 'Text') { d = removeSnippet(d, x[1]); } }); });
		var intro = g ? s.textG : s.text;
		if (d.indexOf(intro) < 0) { d = intro + (d.trim() ? '\n\n' + d.trim() : ''); }
		desc.value = d;
		run();
		desc.focus();
	};

	var run = function () {
		var hits = check();
		if (!hits.length) { box.hidden = true; box.innerHTML = ''; syncImg(); return; }
		box.innerHTML = '<strong>Hinweis: So wird die Anzeige nicht veröffentlicht.</strong> Gefunden: ' +
			'<ul>' + hits.map(function (h) { return '<li><mark>' + esc(h.stelle) + '</mark> (' + esc(h.feld) + ')</li>'; }).join('') + '</ul>' +
			'Eine Taxigenehmigung (Konzession) kann nicht einzeln gekauft oder verkauft werden. Sie geht nur mit dem Unternehmen oder einem wesentlichen Unternehmensteil über und braucht die Zustimmung der Genehmigungsbehörde (§ 2 Abs. 3 PBefG).' +
			(cfg.sug ? '<div class="row mt8"><button type="button" class="btn sm pri" data-mod-apply>Vorschlag übernehmen</button><span class="muted" style="font-size:13px">Titel wird „' + esc((typ() === 'gesuch' ? cfg.sug.titelG : cfg.sug.titel) + (place() ? ' in ' + place() : '')) + '“, der Hinweis zur Behörde kommt an den Textanfang.</span></div>' : '');
		box.hidden = false;
		var b = box.querySelector('[data-mod-apply]');
		if (b) { b.addEventListener('click', apply); }
		syncImg();
	};

	/* Bild-Bestätigung nur zeigen, wenn die Anzeige Konzession/Betrieb betrifft und Bilder hat */
	var syncImg = function () {
		if (!imgOk) { return; }
		var gn = document.querySelector('[data-genehm-note]');
		var cats = [];
		try { cats = JSON.parse((gn && gn.getAttribute('data-cats')) || '[]'); } catch (e) { cats = []; }
		var konz = (cat && cats.indexOf(parseInt(cat.value, 10)) > -1) || /konzession|genehmigung/i.test(title.value + ' ' + desc.value);
		var imgs = hasOld || !!(files && files.files && files.files.length);
		imgOk.hidden = !(konz && imgs);
	};

	var t;
	var later = function () { clearTimeout(t); t = setTimeout(run, 250); };
	title.addEventListener('input', later);
	desc.addEventListener('input', later);
	if (cat) { cat.addEventListener('change', run); }
	if (files) { files.addEventListener('change', syncImg); }
	run();
})();
