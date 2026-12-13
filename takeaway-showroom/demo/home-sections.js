/* The sales releases render their own pages, including on hash navigation. */
(() => {
	const root = document.getElementById('app');
	if (!root) return;
	const photo = file => new URL('img/' + file, document.currentScript?.src || document.baseURI).href;
	const wings = photo('wings-detail.webp');
	const pasta = photo('pasta-detail.webp');
	const plates = Array.from({length:9}, (_, i) => photo('table-' + (i + 1) + '.webp'));
	// Thumbnails select a preview. The large dish remains the item/options action.
	function chickenSwitcher(home) {
		const hero = home.querySelector('.cluck-poster__dish');
		const row = home.querySelector('.cluck-poster .hb__thumbs');
		if (!hero || !row || row.dataset.switcher) return;
		const label = hero.querySelector('.cluck-poster__dish-link');
		const photo = hero.querySelector('img');
		if (!label || !photo || !label.firstChild) return;
		const choices = [{id:hero.dataset.id, text:label.firstChild.textContent, src:photo.src}];
		for (const thumb of row.querySelectorAll('button')) {
			const card = Array.from(home.querySelectorAll('.taster .tcard')).find(item => item.dataset.id === thumb.dataset.id);
			const price = card?.querySelector('.tcard__meta')?.textContent.split(' · ')[0];
			if (!price || !thumb.querySelector('img')) continue;
			choices.push({id:thumb.dataset.id, text:thumb.getAttribute('aria-label') + ' · ' + price, src:thumb.querySelector('img').src});
		}
		if (choices.length < 2) return;
		row.dataset.switcher = 'true';
		label.setAttribute('aria-live','polite');
		row.replaceChildren();
		choices.forEach(({id, text, src}, ix) => {
			const button = row.appendChild(document.createElement('button'));
			button.type = 'button';
			button.setAttribute('aria-label','Show ' + text);
			button.setAttribute('aria-pressed', String(ix === 0));
			const img = button.appendChild(new Image());
			img.alt = '';
			img.src = src;
			if (src === wings) img.className = 'dish-photo';
			button.addEventListener('click', () => {
				row.querySelectorAll('button').forEach(b => b.setAttribute('aria-pressed', String(b === button)));
				photo.src = src;
				photo.classList.toggle('dish-photo', src === wings);
				photo.parentElement.classList.toggle('cluck-poster__plate--half', ix === 0);
				hero.dataset.id = id;
				label.firstChild.textContent = text;
			});
		});
	}
	function update() {
		const home = root.querySelector('.site');
		if (!home) return;
		const feast = home.querySelector('.pub-editorial__feast');
		if (feast) {
			const stage = document.createElement('div');
			stage.className = 'table-stage';
			stage.setAttribute('aria-hidden', 'true');
			const art = stage.appendChild(document.createElement('div'));
			art.className = 'table-spread';
			plates.forEach((src, i) => {
				const image = art.appendChild(new Image());
				image.dataset.plate = i + 1;
				image.alt = '';
				image.src = src;
			});
			feast.replaceWith(stage);
		}
		const inset = home.querySelector('.story__pol img');
		const backdrop = home.querySelector('.story__img img');
		const chicken = home.classList.contains('site--chicken');
		const italian = home.classList.contains('site--italian');
		if (inset && !inset.dataset.detail && backdrop?.src) {
			inset.dataset.detail = '1';
			inset.src = chicken ? wings : italian ? pasta : backdrop.src;
			inset.classList.toggle('detail-crop', !chicken && !italian);
		}
		if (chicken) {
			for (const img of home.querySelectorAll('.taster [data-id="wings"] img, .hb img[src*="chicken-b."] , .hb img[src*="chicken-b-cut"]')) {
				if (img.src === wings) continue;
				img.src = wings;
				img.classList.add('dish-photo');
			}
			chickenSwitcher(home);
		}
	}
	new MutationObserver(update).observe(root, {childList:true, subtree:true});
	update();
})();
