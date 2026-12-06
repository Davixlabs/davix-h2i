/**
 * Davix — the tone layer, the part that reads meaning.
 *
 * A screen can say what it means (data-tone="good|warn|bad", see davix-tone.css). Where it does not, this script reads the WORDS of a tile or a
 * table and decides, so a beginner can trust the colour of the container before reading anything:
 *
 *   a tile or column called Errors, Failed, Blocked, Lost, Spam...  -> red while something is counted, green when nothing is
 *   a tile or column called Success, Completed, Delivered...        -> green while something is counted, yellow when nothing yet
 *   a tile or column called Pending, Queued, Processing...          -> yellow while something waits, green when nothing waits
 *   a table cell that says Failed / Error / Blocked                 -> red;  Success / Active / Enabled / Completed -> green;
 *                                                                      Pending / Processing / Disabled / Draft / Paused -> yellow
 *
 * What a tile already says by itself (data-tone, or a --good/--warn/--bad class) is never changed. The container follows the meaning of the label;
 * the number inside keeps the colour of its own value when a screen gives one (data-value-tone).
 * The word lists are English; a screen in another language says what it means with data-tone.
 */
(function () {
	'use strict';
	if (window.DavixTone) { return; }

	var BAD = /\b(errors?|failed|failures?|fail(?:ing)?|blocked|rejected|denied|invalid|expired|overdue|broken|critical|spam|lost|unreachable|time(?:d)? ?outs?|crash(?:ed|es)?|refused|violations?|vulnerabilit(?:y|ies)|problems?|issues?|not found)\b/i;
	var WAIT = /\b(pending|queued|waiting|processing|in progress|scheduled|draft|retry(?:ing)?|measuring|paused)\b/i;
	var GOOD = /\b(success(?:ful|fully)?|succeeded|passed|healthy|delivered|approved|completed|published|working)\b/i;

	function meaning(text) {
		text = String(text || '');
		if (BAD.test(text)) { return 'bad'; }
		if (WAIT.test(text)) { return 'wait'; }
		if (GOOD.test(text)) { return 'good'; }
		return '';
	}
	function number(text) {
		var m = /^[^\d\-]*(-?\d[\d.,\s]*)/.exec(String(text || '').trim());
		if (!m) { return NaN; }
		var n = parseFloat(m[1].replace(/[,\s]/g, ''));
		return isNaN(n) ? NaN : n;
	}
	// What the meaning and the figure say together.
	function toneOf(meant, n) {
		if (meant === 'bad') { return n > 0 ? 'bad' : 'good'; }
		if (meant === 'good') { return n > 0 ? 'good' : 'warn'; }
		if (meant === 'wait') { return n > 0 ? 'warn' : 'good'; }
		return '';
	}

	/* tiles and cards: [container, label, figure] */
	var TILES = [
		['.dsp-tile', '.dsp-tile-label', '.dsp-tile-value'],
		['.dvx-kpi', '.dvx-kpi__l', '.dvx-kpi__v'],
		['.dvx-ud-kpi', '.dvx-ud-kpi-label', '.dvx-ud-stat-big'],
		['.davix-seo-stat-card', '[class*="label"]', '[class*="value"], strong'],
		['.dpwa-kpi', '.dpwa-kpi-label', '.dpwa-kpi-value'],
		['.dvs-tone-card', '[data-tone-label]', '[data-tone-value]']
	];
	function tile(box, labelSel, valueSel) {
		var auto = box.getAttribute('data-tone-auto') === '1';
		if (!auto && (box.hasAttribute('data-tone') || /--(good|ok|warn|bad)\b/.test(box.className))) { return; }
		var l = box.querySelector(labelSel), v = box.querySelector(valueSel);
		if (!l || !v) { return; }
		var t = toneOf(meaning(l.textContent), number(v.textContent));
		if (t) { box.setAttribute('data-tone', t); box.setAttribute('data-tone-auto', '1'); }
		else if (auto) { box.removeAttribute('data-tone'); box.removeAttribute('data-tone-auto'); }
	}

	/* table cells */
	var STATUS_BAD = /^(failed|failure|error|errors|blocked|rejected|denied|invalid|expired|spam|broken|critical|unreachable|refused|timed out|not found)$/i;
	var STATUS_GOOD = /^(success|successful|succeeded|passed|ok|active|enabled|completed|complete|published|sent|delivered|approved|healthy|connected|working|on)$/i;
	var STATUS_WAIT = /^(pending|processing|queued|waiting|in progress|scheduled|draft|paused|disabled|inactive|off|retrying|measuring|not set up)$/i;
	function cellTone(td) {
		var t = (td.textContent || '').replace(/\s+/g, ' ').trim();
		if (!t || t.length > 28) { return ''; }
		var w = t.replace(/\s*\(?\d[\d.,]*\)?$/, '');
		if (STATUS_BAD.test(w)) { return 'bad'; }
		if (STATUS_WAIT.test(w)) { return 'warn'; }
		if (STATUS_GOOD.test(w)) { return 'good'; }
		return '';
	}
	function table(tbl) {
		if (tbl.getAttribute('data-tone-skip') !== null) { return; }
		var heads = [], hr = tbl.querySelector('thead tr');
		if (hr) { Array.prototype.forEach.call(hr.children, function (th) { heads.push(meaning(th.textContent)); }); }
		var rows = tbl.querySelectorAll('tbody tr'), n = Math.min(rows.length, 400);
		for (var i = 0; i < n; i++) {
			var cells = rows[i].children;
			for (var c = 0; c < cells.length; c++) {
				var td = cells[c];
				if (td.tagName !== 'TD') { continue; }
				var auto = td.getAttribute('data-tone-auto') === '1';
				if (!auto && td.hasAttribute('data-tone')) { continue; }
				if (td.querySelector('input, select, textarea, button, [class*="badge"], [class*="pill"], [data-tone], [class*="status"]')) { continue; }
				var t = cellTone(td);
				if (!t && heads[c]) {
					var v = number(td.textContent);
					if (!isNaN(v) && v > 0) { t = heads[c] === 'bad' ? 'bad' : (heads[c] === 'good' ? 'good' : (heads[c] === 'wait' ? 'warn' : '')); }
				}
				if (t) { td.setAttribute('data-tone', t); td.setAttribute('data-tone-auto', '1'); }
				else if (auto) { td.removeAttribute('data-tone'); td.removeAttribute('data-tone-auto'); }
			}
		}
	}

	var queued = false;
	function run() {
		queued = false;
		var roots = document.querySelectorAll('.davix-admin');
		Array.prototype.forEach.call(roots, function (root) {
			TILES.forEach(function (t) { Array.prototype.forEach.call(root.querySelectorAll(t[0]), function (b) { tile(b, t[1], t[2]); }); });
			Array.prototype.forEach.call(root.querySelectorAll('table'), table);
		});
	}
	function schedule() { if (!queued) { queued = true; window.setTimeout(run, 160); } }

	window.DavixTone = { run: run, meaning: meaning };
	function start() {
		run();
		if (window.MutationObserver) { new MutationObserver(schedule).observe(document.body, { childList: true, subtree: true, characterData: true }); }
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
}());
