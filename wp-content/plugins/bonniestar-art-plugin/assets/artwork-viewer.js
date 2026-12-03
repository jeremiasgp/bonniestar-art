/* Native artwork pages retain full-image links without JavaScript. */
(() => {
	'use strict';
	const root = document.querySelector('.artwork-viewer');
	const labels = window.wpGalleryLightbox;
	if (!root || !labels) return;
	const links = [...root.querySelectorAll('.artwork-viewer__thumbnails a')];
	const stage = root.querySelector('.artwork-viewer__stage');
	const picture = stage?.querySelector('img');
	if (!links.length || !picture) return;
	const status = root.querySelector('.artwork-viewer__status');
	const original = root.querySelector('.artwork-viewer__original');
	const counter = root.querySelector('.artwork-viewer__counter');
	const previous = root.querySelector('[data-viewer-previous]');
	const next = root.querySelector('[data-viewer-next]');
	let index = 0, request = 0, touch = null;
	previous.hidden = next.hidden = links.length < 2;
	async function show(position) {
		index = (position + links.length) % links.length;
		const item = links[index], token = ++request;
		const count = labels.position.replace('%1$s', String(index + 1)).replace('%2$s', String(links.length));
		counter.textContent = count;
		for (const [position, link] of links.entries()) {
			if (position === index) link.setAttribute('aria-current', 'true');
			else link.removeAttribute('aria-current');
		}
		item.scrollIntoView({block: 'nearest', inline: 'nearest'});
		stage.setAttribute('aria-busy', 'true');
		status.classList.add('wp-gallery-lightbox__status--loaded');
		status.textContent = labels.loading;
		picture.hidden = true;
		original.hidden = true;
		original.href = item.href;
		const full = new Image();
		try {
			await new Promise((resolve, reject) => { full.onload = resolve; full.onerror = reject; full.src = item.href; });
			await full.decode();
			if (token !== request) return;
			picture.removeAttribute('srcset');
			picture.removeAttribute('sizes');
			picture.width = full.naturalWidth;
			picture.height = full.naturalHeight;
			picture.src = full.src;
			picture.alt = item.dataset.viewerAlt || '';
			picture.hidden = false;
			status.textContent = count;
		} catch {
			if (token !== request) return;
			status.textContent = labels.error;
			status.classList.remove('wp-gallery-lightbox__status--loaded');
			original.hidden = false;
		} finally {
			if (token === request) stage.setAttribute('aria-busy', 'false');
		}
	}
	for (const [position, link] of links.entries()) link.addEventListener('click', event => {
		if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button > 0) return;
		event.preventDefault(); show(position);
	});
	previous.addEventListener('click', () => show(index - 1));
	next.addEventListener('click', () => show(index + 1));
	root.addEventListener('keydown', event => {
		if (event.ctrlKey || event.metaKey || event.altKey || event.target.closest('input, textarea, select, [contenteditable]')) return;
		const actions = {ArrowLeft: () => show(index - 1), ArrowRight: () => show(index + 1), Home: () => show(0), End: () => show(links.length - 1)};
		if (actions[event.key]) {event.preventDefault(); actions[event.key]();}
	});
	stage.addEventListener('pointerdown', event => {touch = event.pointerType === 'touch' && event.isPrimary ? {x:event.clientX,y:event.clientY,id:event.pointerId} : null;});
	stage.addEventListener('pointercancel', () => {touch = null;});
	stage.addEventListener('pointerup', event => {
		if (!touch || event.pointerId !== touch.id) return;
		const dx = event.clientX - touch.x, dy = event.clientY - touch.y; touch = null;
		if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy) * 1.5) show(index + (dx < 0 ? 1 : -1));
	});
})();
