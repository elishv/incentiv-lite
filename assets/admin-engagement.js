/* Incentiv: optional review notice. "Leave a review" opens WordPress.org in a
   new tab and records "done" for this admin so the notice does not return. */
(function () {
	document.addEventListener('click', function (e) {
		var link = e.target && e.target.closest ? e.target.closest('a.incv-review-go') : null;
		if (!link || !link.dataset.done) {
			return;
		}
		try {
			if (window.fetch) {
				fetch(link.dataset.done, { credentials: 'same-origin', redirect: 'manual' });
			}
		} catch (err) {}
		var notice = link.closest('#incv-review-notice');
		if (notice) {
			notice.style.display = 'none';
		}
	});

	// The notice's own "x" button also means "don't ask again".
	document.addEventListener('click', function (e) {
		var x = e.target && e.target.closest ? e.target.closest('#incv-review-notice .notice-dismiss') : null;
		if (!x) {
			return;
		}
		var go = document.querySelector('#incv-review-notice a.incv-review-go');
		if (go && go.dataset.done && window.fetch) {
			fetch(go.dataset.done, { credentials: 'same-origin', redirect: 'manual' });
		}
	});
})();
