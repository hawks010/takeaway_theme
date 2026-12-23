<?php
/** Composable About sections. Copy, photos and operating details come from the storefront. */

defined('ABSPATH') || exit;

$band = static function (string $key, string $html, string $variant = '') use ($h): string {
	$tone = $h->str('about.tone.' . $key);
	if (!isset(TT_Layouts::ABOUT_TONES[$tone])) {
		$tone = TT_Layouts::ABOUT_DEFAULT_TONES[$key] ?? 'surface';
	}
	return '<section class="about-band about-band--' . $h->a($key) . ($variant !== '' ? ' ' . $h->a($variant) : '')
		. '" data-about-section="' . $h->a($key) . '" data-tone="' . $h->a($tone) . '"><div class="wrap about-band__in">' . $html . '</div></section>';
};

$paragraph = static function (string $path, string $class = '') use ($h): string {
	return $h->str($path) !== '' ? $h->T($path, 'p', $class) : '';
};
$cta = static function (string $path, string $destination) use ($h): string {
	return $h->str($path) !== '' ? '<a class="about-page__cta" href="' . esc_url($h->url($destination)) . '">' . $h->T($path) . ' ' . $h->arrow() . '</a>' : '';
};

$hero_style = $h->str('about.introStyle');
if (!isset(TT_Layouts::ABOUT_HEROES[$hero_style])) {
	$hero_style = 'split';
}
$intro = '<div class="about-page__hero-copy"><h1>' . $h->T('about.title') . '</h1><div>'
	. $paragraph('about.lede', 'about-page__intro-copy') . $cta('about.introCta', 'menu') . '</div></div>';
if ($hero_style !== 'centred') {
	$intro .= $h->PH('about.img', 'about-page__photo', true, $h->str('about.imgAlt'), true);
}
$body = $band('intro', $intro, 'about-band--' . $hero_style);

$layout = $h->str('about.layout');
foreach (TT_Store::order('about', TT_Layouts::about_order($layout)) as $key) {
	if (!$h->on('show.about.' . $key)) {
		continue;
	}
	switch ($key) {
		case 'story':
			$split_story = $h->str('about.storyStyle') === 'split' && ($h->edit || $h->get('about.storyImg'));
			$heading = '<h2>' . $h->U('aboutStoryTitle') . '</h2>' . $paragraph('about.storyLede', 'about-page__intro-copy');
			$copy = $paragraph('about.story') . $paragraph('about.story2');
			if (!$h->edit && $copy === '' && !$split_story && $h->str('about.storyLede') === '') break;
			$content = $split_story
				? '<div>' . $heading . '<div class="about-page__prose">' . $copy . '</div></div>'
					. $h->PH('about.storyImg', 'about-page__photo', false, $h->str('about.storyImgAlt'), true)
				: $heading . '<div class="about-page__story-copy">' . $copy . '</div>';
			$body .= $band($key, $content, $split_story ? 'about-band--split' : '');
			break;

		case 'history':
			$title = $h->str('history.title') !== '' ? $h->T('history.title') : $h->U('aboutTimelineTitle');
			$content = '<h2>' . $title . '</h2>' . $h->T('history.lede', 'p', 'about-page__intro-copy');
			$items = '';
			foreach ((array) $h->get('history.steps') as $i => $step) {
				if (is_array($step) && !empty($step[0])) {
					$items .= '<li>' . $h->T('history.steps.' . $i . '.0', 'h3') . $h->T('history.steps.' . $i . '.1', 'p') . '</li>';
				}
			}
			if ($items !== '') {
				$content .= '<ol class="about-page__timeline" role="list">' . $items . '</ol>';
			}
			$archive = '';
			foreach (array('then', 'now') as $period) {
				$path = 'history.' . $period;
				if (!$h->get($path . '.img') && !$h->get($path . '.caption')) {
					continue;
				}
				$archive .= '<div>' . $h->PH($path . '.img', 'about-page__photo', false, '', true)
					. $h->T($path . '.caption', 'p', 'about-page__caption') . '</div>';
			}
			if (!$h->edit && $items === '' && $archive === '' && $h->str('history.lede') === '') break;
			$body .= $band($key, $content . ($archive !== '' ? '<div class="about-page__archive">' . $archive . '</div>' : ''));
			break;

		case 'values':
			$items = '';
			foreach ((array) $h->get('about.values') as $i => $value) {
				if (is_array($value) && !empty($value[0])) {
					$items .= '<li>' . $h->T('about.values.' . $i . '.0', 'h3') . $h->T('about.values.' . $i . '.1', 'p') . '</li>';
				}
			}
			if ($items !== '' || $h->edit) {
				$body .= $band($key, '<h2>' . $h->U('valuesTitle') . '</h2>' . $paragraph('about.valuesLede', 'about-page__intro-copy') . ($items !== '' ? '<ul class="about-page__values" role="list">' . $items . '</ul>' : ''));
			}
			break;

		case 'quote':
			if ($h->str('about.quote') !== '' || $h->edit) {
				$body .= $band($key, '<figure class="about-page__quote"><blockquote>' . $h->T('about.quote', 'p')
					. '</blockquote>' . $h->T('about.quoteBy', 'figcaption') . '</figure>');
			}
			break;

		case 'people':
			$people = $paragraph('about.peopleText', 'about-page__intro-copy') . $paragraph('about.peopleBody') . $cta('about.peopleCta', 'contact');
			$portrait = $h->PH('about.peopleImg', 'about-page__photo', false, $h->str('about.peopleImgAlt'));
			if ($h->edit || $people !== '' || $portrait !== '') {
				$body .= $band($key, '<div><h2>' . $h->U('aboutPeopleTitle') . '</h2>' . $people . '</div>' . $portrait, $portrait !== '' ? 'about-band--split' : '');
			}
			break;

		case 'gallery':
			$images = '';
			foreach (array(1, 2, 3) as $i) {
				$images .= $h->PH('about.galleryImg' . $i, 'about-page__photo', false, $h->str('about.galleryAlt' . $i));
			}
			if (!$h->edit && $images === '' && $h->str('about.galleryLede') === '') break;
			$body .= $band($key, '<h2>' . $h->U('aboutGalleryTitle') . '</h2>' . $paragraph('about.galleryLede', 'about-page__intro-copy') . '<div class="about-page__gallery">' . $images . '</div>');
			break;

		case 'visit':
			$address = $h->str('biz.street') !== '' ? '<p>' . $h->T('biz.street') . '<br>' . $h->T('biz.town') . ' ' . $h->T('biz.postcode') . '</p>' : '';
			$details = ($h->str('biz.phone') !== '' ? '<a href="' . esc_url($h->tel_href()) . '">' . $h->T('biz.phone') . '</a>' : '')
				. ($h->str('biz.email') !== '' ? '<a href="' . esc_url('mailto:' . $h->str('biz.email')) . '">' . $h->T('biz.email') . '</a>' : '');
			$directions = $address !== '' ? '<a href="' . esc_url($h->directions()) . '">' . $h->U('footerDirections') . '</a>' : '';
			$hours = '';
			foreach ($h->hours() as $row) {
				if (!empty($row[0])) {
					$hours .= '<div><dt>' . $h->e($row[0]) . '</dt><dd>' . $h->e($h->hours_text($row)) . '</dd></div>';
				}
			}
			$body .= $band($key, '<div><h2>' . $h->U('aboutVisitTitle') . '</h2>' . $paragraph('about.visitLede', 'about-page__intro-copy') . $address . '<div class="about-page__contact">' . $details . $directions
				. '<a href="' . esc_url($h->url('contact')) . '">' . $h->U('navContact') . '</a></div></div>'
				. ($hours !== '' ? '<div><h3>' . $h->U('openingHours') . '</h3><dl class="about-page__hours">' . $hours . '</dl></div>' : ''), $hours !== '' ? 'about-band--split' : '');
			break;
	}
}

return $h->wrap($body, 'about-page');
