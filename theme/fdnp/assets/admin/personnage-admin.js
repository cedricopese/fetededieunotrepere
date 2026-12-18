(function ($) {
	'use strict';

	$(function () {
		var $form = $('#fdnp-perso-simple-form');
		if (!$form.length) {
			return;
		}
		var cfg = window.fdnpPersoAdmin || {};
		var $preview = $form.find('[data-photo-preview]');
		var $photoId = $form.find('[data-photo-id]');
		var $warning = $form.find('[data-photo-warning]');
		var $error = $form.find('[data-photo-error]');
		var frame = null;

		function hasPhoto() {
			var id = parseInt(String($photoId.val() || '0'), 10);
			return id > 0 || $preview.find('img').length > 0;
		}

		function refreshPhotoState() {
			var ok = hasPhoto();
			$warning.prop('hidden', ok);
			if (ok) {
				$error.prop('hidden', true);
			}
		}

		$form.on('click', '[data-photo-choose]', function (e) {
			e.preventDefault();
			if (!window.wp || !window.wp.media) {
				return;
			}
			if (!frame) {
				frame = window.wp.media({
					title: cfg.chooseTitle || 'Choisir la photo du personnage',
					button: { text: cfg.chooseButton || 'Utiliser cette photo' },
					library: { type: 'image' },
					multiple: false
				});
				frame.on('select', function () {
					var selection = frame.state().get('selection');
					var att = selection && selection.first ? selection.first().toJSON() : null;
					if (!att) {
						return;
					}
					var url = att.url || '';
					if (att.sizes) {
						if (att.sizes['fdnp-portrait']) {
							url = att.sizes['fdnp-portrait'].url;
						} else if (att.sizes.medium_large) {
							url = att.sizes.medium_large.url;
						} else if (att.sizes.medium) {
							url = att.sizes.medium.url;
						}
					}
					$photoId.val(att.id);
					$preview.empty().append($('<img>').attr('src', url).attr('alt', ''));
					refreshPhotoState();
				});
			}
			frame.open();
		});

		$form.on('submit', function (e) {
			if (!hasPhoto()) {
				e.preventDefault();
				$error.prop('hidden', false);
				$warning.prop('hidden', false);
				var photoCard = $form.find('.fdnp-photo-card').get(0);
				if (photoCard && photoCard.scrollIntoView) {
					photoCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
				}
			}
		});

		// Liste des lettres : compteur et filtre de recherche.
		var $list = $form.find('[data-letters-list]');
		function updateLettersCount() {
			var n = $list.find('input[type="checkbox"]:checked').length;
			$form.find('[data-letters-count]').text(n);
		}
		$list.on('change', 'input[type="checkbox"]', updateLettersCount);
		updateLettersCount();

		$form.on('input', '[data-letters-search]', function () {
			var terms = String($(this).val() || '').toLowerCase().trim().split(/\s+/).filter(Boolean);
			$list.find('.fdnp-letter-item').each(function () {
				var text = $(this).text().toLowerCase();
				var show = !terms.length || terms.every(function (term) {
					return text.indexOf(term) !== -1;
				});
				$(this).toggle(show);
			});
			$list.find('.fdnp-letters-group').each(function () {
				$(this).toggle($(this).find('.fdnp-letter-item:visible').length > 0);
			});
		});

		refreshPhotoState();
	});
})(jQuery);
