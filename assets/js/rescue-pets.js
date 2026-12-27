/* Rescue Pets: thumbnails swap the main photo; the main photo opens a full-screen viewer. */
(function () {
	document.querySelectorAll('[data-rpets-gallery]').forEach(function (gallery) {
		var article = gallery.closest('.rpets-single');
		var viewer = article ? article.querySelector('[data-rpets-viewer]') : null;
		var links = Array.prototype.slice.call(gallery.querySelectorAll('.rpets-gallery__thumbs a'));
		var main = gallery.querySelector('.rpets-gallery__open');
		var mainImg = main ? main.querySelector('img') : null;
		var mainFrame = main ? main.querySelector('.rpets-photo') : null;
		var full = links.length ? links.map(function (a) { return a.getAttribute('href'); }) : (main ? [main.getAttribute('href')] : []);
		var current = 0;

		function show(i) {
			if (!links.length || !mainImg) { return; }
			current = (i + links.length) % links.length;
			var a = links[current];
			var thumb = a.querySelector('img');
			mainImg.removeAttribute('srcset');
			mainImg.removeAttribute('sizes');
			mainImg.src = a.getAttribute('data-rpets-full') || a.getAttribute('href');
			if (thumb && mainFrame) { mainFrame.style.setProperty('--rpets-bg', 'url("' + (thumb.currentSrc || thumb.src) + '")'); }
			main.setAttribute('href', a.getAttribute('href'));
			main.setAttribute('data-rpets-open', current);
			links.forEach(function (l, n) { if (n === current) { l.setAttribute('aria-current', 'true'); } else { l.removeAttribute('aria-current'); } });
		}

		links.forEach(function (a, i) {
			a.addEventListener('click', function (e) { e.preventDefault(); show(i); });
		});

		if (!viewer || typeof viewer.showModal !== 'function' || !main) { return; }
		var img = viewer.querySelector('.rpets-viewer__img');
		var count = viewer.querySelector('.rpets-viewer__count');
		var opener = null;
		function paint() {
			img.src = full[current];
			img.alt = mainImg ? (mainImg.getAttribute('alt') || '') : '';
			count.textContent = full.length > 1 ? (current + 1) + ' / ' + full.length : '';
			viewer.querySelector('[data-rpets-prev]').hidden = full.length < 2;
			viewer.querySelector('[data-rpets-next]').hidden = full.length < 2;
		}
		main.addEventListener('click', function (e) {
			e.preventDefault();
			opener = main;
			paint();
			viewer.showModal();
		});
		viewer.querySelector('[data-rpets-close]').addEventListener('click', function () { viewer.close(); });
		viewer.querySelector('[data-rpets-prev]').addEventListener('click', function () { current = (current - 1 + full.length) % full.length; paint(); show(current); });
		viewer.querySelector('[data-rpets-next]').addEventListener('click', function () { current = (current + 1) % full.length; paint(); show(current); });
		viewer.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowLeft') { viewer.querySelector('[data-rpets-prev]').click(); }
			if (e.key === 'ArrowRight') { viewer.querySelector('[data-rpets-next]').click(); }
		});
		viewer.addEventListener('click', function (e) { if (e.target === viewer) { viewer.close(); } });
		viewer.addEventListener('close', function () { if (opener) { opener.focus(); } });
	});
})();
