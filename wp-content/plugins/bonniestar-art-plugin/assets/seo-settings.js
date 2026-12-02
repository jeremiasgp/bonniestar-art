/* Reuse the native WordPress media picker. */
document.addEventListener('click', event => {
	const button = event.target.closest('[data-seo-image]');
	if (!button || !window.wp?.media) return;
	const row = button.closest('.bonniestar-seo-image');
	const field = row.querySelector('input');
	const preview = row.querySelector('.bonniestar-seo-preview');
	if (button.dataset.seoImage === 'remove') {
		field.value = '0'; preview.replaceChildren(); return;
	}
	const frame = wp.media({library: {type: 'image'}, multiple: false});
	frame.on('select', () => {
		const item = frame.state().get('selection').first().toJSON();
		field.value = String(item.id);
		const image = document.createElement('img');
		image.src = item.sizes?.thumbnail?.url || item.url;
		image.alt = item.alt || '';
		image.width = 150;
		preview.replaceChildren(image);
	});
	frame.open();
});
