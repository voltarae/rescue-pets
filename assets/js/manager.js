/* Pet Manager: photo previews, status changes that save right away, and a "Saving" note. */
(function () {
	var photo = document.getElementById('pet_photo');
	var img = document.getElementById('rpets-photo-preview');
	if (photo && img) {
		photo.addEventListener('change', function () {
			if (!photo.files || !photo.files[0]) { return; }
			img.src = URL.createObjectURL(photo.files[0]);
			img.hidden = false;
			var t = document.querySelector('.rpets-mgr-drop__text'); if (t) { t.hidden = true; }
			var c = document.querySelector('.rpets-mgr-drop__change'); if (c) { c.hidden = false; }
		});
	}
	var more = document.getElementById('pet_more');
	var count = document.getElementById('rpets-more-count');
	if (more && count) {
		more.addEventListener('change', function () {
			var n = more.files ? more.files.length : 0;
			count.hidden = !n;
			count.textContent = n === 1 ? '1 photo ready. Save to add it.' : n + ' photos ready. Save to add them.';
		});
	}
	document.querySelectorAll('.rpets-mgr-status').forEach(function (form) {
		var sel = form.querySelector('select');
		var btn = form.querySelector('.rpets-mgr-status__go');
		if (btn) { btn.hidden = true; }
		sel.addEventListener('change', function () { form.submit(); });
	});
	var form = document.querySelector('.rpets-mgr-form');
	if (form) {
		form.addEventListener('submit', function () {
			var b = form.querySelector('.rpets-mgr-save');
			if (b) { b.textContent = 'Saving…'; b.disabled = true; }
		});
	}
})();
