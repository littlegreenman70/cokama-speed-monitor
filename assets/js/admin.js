/**
 * Cokama Speed Monitor admin: runs manual tests one request at a time.
 */
(function () {
	'use strict';

	var cfg = window.cokama_smAdmin;
	if (!cfg) {
		return;
	}

	function __(text, domain) {
		return window.wp && window.wp.i18n ? window.wp.i18n.__(text, domain) : text;
	}

	function format(str, args) {
		var i = 0;
		return String(str).replace(/%(\d+)\$[sd]|%[sd]/g, function (m, n) {
			var idx = n ? parseInt(n, 10) - 1 : i++;
			return typeof args[idx] === 'undefined' ? m : String(args[idx]);
		});
	}

	function plural(singular, pluralForm, count) {
		if (window.wp && wp.i18n && typeof wp.i18n._n === 'function') {
			return wp.i18n.sprintf(wp.i18n._n(singular, pluralForm, count, 'cokama-speed-monitor'), count);
		}
		return format(count === 1 ? singular : pluralForm, [count]);
	}

	function pathOf(url) {
		try {
			var u = new window.URL(url);
			return u.pathname + u.search;
		} catch (e) {
			return url;
		}
	}

	function setProgress(pct, message) {
		if (window.iwtCoreUi && typeof window.iwtCoreUi.setProgress === 'function') {
			window.iwtCoreUi.setProgress('cokama-sm-progress', pct, message);
			return;
		}
		var el = document.getElementById('cokama-sm-progress');
		if (!el) {
			return;
		}
		var msg = el.querySelector('.iwt-progress__message');
		if (msg) {
			msg.textContent = message;
		}
	}

	/*
	 * Live progress while one test is in flight. Google only answers once the
	 * whole test is done (15-60 seconds), so there are no real sub-steps to
	 * report. Instead the bar creeps forward inside the current test's share
	 * (easing towards 90% of it, never reaching it) and an elapsed-seconds
	 * counter ticks, so the screen visibly moves. The aria-live message is only
	 * changed at test boundaries so screen readers are not flooded.
	 */
	var ticker = null;

	function elapsedEl() {
		var root = document.getElementById('cokama-sm-progress');
		if (!root) {
			return null;
		}
		var el = root.querySelector('.cokama-sm-elapsed');
		if (!el) {
			el = document.createElement('p');
			el.className = 'cokama-sm-elapsed';
			el.setAttribute('aria-hidden', 'true');
			root.appendChild(el);
		}
		return el;
	}

	function stopTicker() {
		if (ticker) {
			window.clearInterval(ticker);
			ticker = null;
		}
	}

	function startTicker(index, total, message) {
		stopTicker();
		var started = Date.now();
		var slot = 100 / total;
		var base = index * slot;
		var el = elapsedEl();
		function tick() {
			var secs = (Date.now() - started) / 1000;
			var pct = base + slot * 0.9 * (1 - Math.exp(-secs / 25));
			setProgress(Math.floor(pct), message);
			if (el) {
				var whole = Math.floor(secs);
				var clock = Math.floor(whole / 60) + ':' + ('0' + (whole % 60)).slice(-2);
				el.textContent = format(cfg.strings.elapsed || __('Waiting for Google… %s', 'cokama-speed-monitor'), [clock]);
			}
		}
		tick();
		ticker = window.setInterval(tick, 500);
	}

	function addError(text) {
		var box = document.querySelector('[data-cokama-sm-errors]');
		if (!box) {
			return;
		}
		var div = document.createElement('div');
		div.className = 'notice notice-warning inline';
		var p = document.createElement('p');
		p.textContent = text;
		div.appendChild(p);
		box.appendChild(div);
	}

	function runOne(test) {
		var body = new window.FormData();
		body.append('action', 'cokama_sm_run_test');
		body.append('nonce', cfg.nonce);
		body.append('url', test.url);
		body.append('strategy', test.strategy);
		return window.fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: body
		}).then(function (res) {
			return res.json().catch(function () {
				return { success: false, data: { message: cfg.strings.requestError } };
			});
		}).catch(function () {
			return { success: false, data: { message: cfg.strings.requestError } };
		});
	}

	function runAll(buttons) {
		var tests = cfg.tests || [];
		var total = tests.length;
		var failed = 0;
		var index = 0;

		buttons.forEach(function (b) {
			b.disabled = true;
			b.setAttribute('aria-busy', 'true');
		});
		var progress = document.getElementById('cokama-sm-progress');
		if (progress) {
			progress.classList.remove('is-idle');
			progress.classList.add('is-running');
			progress.hidden = false;
		}
		var box = document.querySelector('[data-cokama-sm-errors]');
		if (box) {
			box.textContent = '';
		}

		function next() {
			if (index >= total) {
				stopTicker();
				if (progress) {
					progress.classList.remove('is-running');
				}
				var el = elapsedEl();
				if (el) {
					el.textContent = '';
				}
				setProgress(
					100,
					failed
						? plural(
							cfg.strings.doneErrorsSingular || __('Finished with %d failed test. Reloading…', 'cokama-speed-monitor'),
							cfg.strings.doneErrorsPlural || __('Finished with %d failed tests. Reloading…', 'cokama-speed-monitor'),
							failed
						)
						: cfg.strings.done
				);
				window.setTimeout(function () {
					window.location.reload();
				}, failed ? 4000 : 800);
				return;
			}
			var test = tests[index];
			var device = test.strategy === 'desktop' ? cfg.strings.desktop : cfg.strings.mobile;
			startTicker(index, total, format(cfg.strings.testing, [index + 1, total, pathOf(test.url), device]));
			runOne(test).then(function (res) {
				if (!res || !res.success) {
					failed++;
					var msg = res && res.data && res.data.message ? res.data.message : cfg.strings.requestError;
					addError(pathOf(test.url) + ' (' + device + '): ' + cfg.strings.failed + ' ' + msg);
				}
				index++;
				next();
			});
		}
		next();
	}

	document.addEventListener('DOMContentLoaded', function () {
		var buttons = Array.prototype.slice.call(document.querySelectorAll('[data-cokama-sm-run]'));
		buttons.forEach(function (btn) {
			btn.addEventListener('click', function () {
				runAll(buttons);
			});
		});

		var progress = document.getElementById('cokama-sm-progress');
		if (progress) {
			progress.hidden = true;
		}

		Array.prototype.slice.call(document.querySelectorAll('form[data-cokama-sm-confirm]')).forEach(function (form) {
			form.addEventListener('submit', function (e) {
				// eslint-disable-next-line no-alert
				if (!window.confirm(cfg.strings.confirmClear)) {
					e.preventDefault();
				}
			});
		});
	});
})();
