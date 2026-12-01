/* Tenerife Rentals front-end: availability calendar + booking form. */
(function () {
	'use strict';

	var CFG = window.TR || {};
	var state = {};

	function el(tag, cls, text) {
		var n = document.createElement(tag);
		if (cls) n.className = cls;
		if (text !== undefined) n.textContent = text;
		return n;
	}

	function fmtYMD(d) {
		return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
	}

	/* ---------------- Calendar ---------------- */

	function renderCalendar(root) {
		var cal = root.getAttribute('data-calendar') || '';
		var title = root.querySelector('.tr-cal__title');
		var grid = root.querySelector('.tr-cal__grid');
		var today = fmtYMD(new Date());

		function monthStart(offset) {
			var d = new Date();
			d.setDate(1);
			d.setMonth(d.getMonth() + offset);
			return d;
		}

		var cursor = state[cal] ? state[cal].cursor : 0;
		var busy = state[cal] ? state[cal].busy : {};

		function draw() {
			var busy = (state[cal] && state[cal].busy) ? state[cal].busy : {};
			var base = monthStart(cursor);
			var y = base.getFullYear();
			var m = base.getMonth();
			title.textContent = base.toLocaleDateString('en-GB', { month: 'long', year: 'numeric' });
			grid.innerHTML = '';

			['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'].forEach(function (wd) {
				grid.appendChild(el('div', 'tr-cal__wd', wd));
			});
			var firstDow = (new Date(y, m, 1).getDay() + 6) % 7; // Monday=0
			for (var i = 0; i < firstDow; i++) grid.appendChild(el('div', 'tr-cal__pad'));
			var days = new Date(y, m + 1, 0).getDate();
			for (var d = 1; d <= days; d++) {
				var ds = fmtYMD(new Date(y, m, d));
				var cls = 'tr-cal__day';
				if (ds < today) cls += ' tr-cal__day--past';
				else if (busy[ds]) cls += ' tr-cal__day--busy';
				if (sel.in && sel.in === ds) cls += ' tr-cal__day--in';
				if (sel.out && sel.out === ds) cls += ' tr-cal__day--out';
				if (sel.in && sel.out && ds > sel.in && ds < sel.out) cls += ' tr-cal__day--between';
				var btn = el('button', cls, String(d));
				btn.type = 'button';
				btn.setAttribute('data-date', ds);
				btn.setAttribute('aria-label', ds);
				if (ds < today) btn.disabled = true;
				grid.appendChild(btn);
			}
		}

		root.querySelector('.tr-cal__nav--prev').addEventListener('click', function () {
			var base = monthStart(cursor);
			if (base <= monthStart(0)) return; // no navigating into the past
			cursor--;
			draw();
		});
		root.querySelector('.tr-cal__nav--next').addEventListener('click', function () {
			cursor = Math.min(cursor + 1, 12);
			draw();
		});

		grid.addEventListener('click', function (e) {
			var btn = e.target.closest('.tr-cal__day');
			if (!btn || btn.disabled) return;
			var ds = btn.getAttribute('data-date');
			if (busy[ds]) return;
			if (!sel.in || (sel.in && sel.out) || ds < sel.in) {
				sel.in = ds;
				sel.out = null;
			} else {
				sel.out = ds;
				document.dispatchEvent(new CustomEvent('tr:dates', { detail: { calendar: cal, checkin: sel.in, checkout: sel.out, root: root } }));
			}
			draw();
		});

		// selection is shared across calendars on one page
		var sel = state.sel || (state.sel = { in: null, out: null });
		state[cal] = { cursor: cursor, busy: busy };
		root._sel = sel;

		fetch(CFG.ajax + '?action=tr_availability&calendar=' + encodeURIComponent(cal), { credentials: 'omit' })
			.then(function (r) { return r.json(); })
			.then(function (j) {
				if (j && j.success && j.data && j.data.days) {
					state[cal].busy = j.data.days;
					draw();
				}
			})
			.catch(function () { /* offline: calendar still renders with all days available */ });

		draw();
	}

	/* ---------------- Booking form ---------------- */

	function wireForm(form) {
		var status = form.querySelector('.tr-form__status');
		var inEl = form.querySelector('[name=tr_checkin]');
		var outEl = form.querySelector('[name=tr_checkout]');

		// calendar selection prefills the form
		document.addEventListener('tr:dates', function (e) {
			if (e.detail.checkin) inEl.value = e.detail.checkin;
			if (e.detail.checkout) outEl.value = e.detail.checkout;
		});

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			status.textContent = 'Sending...';
			status.className = 'tr-form__status';

			var fd = new FormData(form);
			fd.append('action', 'tr_booking');
			fd.append('tr_nonce', CFG.nonce);

			fetch(CFG.ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (j) {
					if (j && j.success) {
						status.textContent = j.data.message;
						status.className = 'tr-form__status tr-form__status--ok';
						form.reset();
					} else {
						status.textContent = (j && j.data && j.data.message) ? j.data.message : 'Something went wrong. Please try again.';
						status.className = 'tr-form__status tr-form__status--err';
					}
				})
				.catch(function () {
					status.textContent = 'Network error. Please try again.';
					status.className = 'tr-form__status tr-form__status--err';
				});
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.tr-cal').forEach(renderCalendar);
		document.querySelectorAll('.tr-form').forEach(wireForm);
	});
})();
