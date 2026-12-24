<?php
/** Native engine editor for the existing storefront record. */
defined('ABSPATH') || exit;

final class TT_Core_Content {
	const COPY = array(
		'home'=>array('title'=>'Headline', 'lede'=>'Introduction', 'aboutTitle'=>'Story heading', 'aboutText'=>'Story summary'),
		'about'=>array('title'=>'Headline', 'lede'=>'Introduction', 'storyLede'=>'Story introduction', 'story'=>'Story', 'story2'=>'Story continuation'),
		'contact'=>array('title'=>'Headline', 'lede'=>'Introduction'),
	);

	/** Translate only plain editorial strings. Never replace prices, controls or food declarations. */
	public static function localise(array $site): array {
		if (empty(TT_Core_Menu::read()['bilingual'])) return $site;
		// Native customer controls can be translated even if the merchant has
		// not supplied translations for their own editorial content yet.
		$locale = $_GET['tos_lang'] ?? '';
		$languages = array('en'=>'English','es'=>'Español','zh'=>'简体中文');
		$site['coreLanguages'] = $languages;
		if (is_string($locale) && isset($languages[$locale])) $site['coreLanguage'] = $locale;
		foreach (array('es','zh') as $code) {
			foreach (self::COPY as $page=>$fields) {
				foreach ($fields as $key=>$unused) {
					$text = $site[$page]['copy'][$code][$key] ?? '';
					if (!is_string($text) || trim($text) === '' || !is_string($site[$page][$key] ?? null)) continue;
					if ($locale === $code) {
						$site[$page][$key] = $text;
					}
				}
			}
		}
		return $site;
	}

	/** Fixed interface phrases only. Customer-provided editorial/merchant copy falls back to the original. */
	public static function interface_copy(string $value, string $locale): string {
		if (!in_array($locale, array('es','zh'), true)) return $value;
		static $catalogue = null;
		if ($catalogue === null) {
			$file = __DIR__ . '/../../assets/looks/ui-locales.json';
			$catalogue = is_readable($file) ? json_decode((string) file_get_contents($file), true) : array();
			if (!is_array($catalogue)) $catalogue = array();
		}
		$translated = $catalogue[$value][$locale] ?? null;
		return is_string($translated) && $translated !== '' ? $translated : $value;
	}

	const DRAFT = 'tos_core_storefront_draft';
	const HISTORY = 'tos_core_storefront_history';

	public static function init(): void {
		add_action('tos_refresh_social_snapshot', array(__CLASS__, 'refresh_social'));
		add_action('tos_forget_social_snapshot', array(__CLASS__, 'forget_social'));
		add_action('rest_api_init', static function () {
			if (!TT_Routes::native_core()) return;
			register_rest_route('takeaway-os/v1', '/manager/website', array(
				'methods' => 'GET,POST', 'permission_callback' => array(__CLASS__, 'permission'), 'callback' => array(__CLASS__, 'handle'),
			));
		});
		add_action('template_redirect', static function () { if (self::previewing() || (TT_Routes::native_core() && (TT_Store::published()['site']['home.reelSource'] ?? '') === 'connected')) nocache_headers(); }, 1);
	}

	public static function social_enabled(): bool {
		if (!TT_Routes::native_core()) return true;
		if (TT_Routes::public_shell()) return TT_Core_Menu::discovery()['social_enabled'];
		static $visible = null;
		if ($visible === null) $visible = (bool) apply_filters('tos_core_social_enabled', true, TOS_CORE_THEME_BRANCH);
		return $visible;
	}

	public static function review_link($url): bool {
		return is_string($url) && (bool) preg_match('~^https://g\.page/r/[a-zA-Z0-9_-]{1,128}/review/?$~D', $url);
	}

	/** Plain text cues only. A rejected track must never silently lose a line. */
	public static function captions(string $value): ?array {
		if (trim($value) === '') return array();
		if (mb_strlen($value) > 8000) return null;
		$stamp = static function (int $ms): string {
			return sprintf('%02d:%02d:%02d.%03d', intdiv($ms,3600000), intdiv($ms,60000)%60, intdiv($ms,1000)%60, $ms%1000);
		};
		$end = 0;
		$vtt = "WEBVTT\n\n";
		$text = array();
		foreach (preg_split('/\R/u', trim($value)) as $line) {
			if (!preg_match('/^([0-9]{1,5}(?:\.[0-9]{1,3})?)\s*\|\s*([0-9]{1,5}(?:\.[0-9]{1,3})?)\s*\|\s*(.+)$/uD', trim($line), $cue)) return null;
			$start = (int) round(1000*(float)$cue[1]);
			$stop = (int) round(1000*(float)$cue[2]);
			$words = trim($cue[3]);
			if ($start < $end || $stop <= $start || $words === '' || sanitize_text_field($words) !== $words) return null;
			$end = $stop;
			$text[] = $words;
			$vtt .= $stamp($start).' --> '.$stamp($end)."\n".htmlspecialchars($words, ENT_NOQUOTES, 'UTF-8')."\n\n";
		}
		return array('text'=>implode(' ', $text), 'track'=>'data:text/vtt;base64,'.base64_encode($vtt));
	}

	/** A revocation or deletion invalidates any fetch already in flight. */
	public static function forget_social(int $branch): void {
		if (!TT_Routes::native_core() || $branch !== TOS_CORE_THEME_BRANCH) return;
		update_option('tos_social_epoch_'.$branch, wp_generate_uuid4(), false);
		delete_option('tos_social_cache_'.$branch);
		do_action('tos_social_cache_invalidated', $branch);
	}

	/** A trusted connector supplies its authorised snapshot outside the page request. */
	public static function refresh_social(): void {
		if (!TT_Routes::native_core()) return;
		$branch = TOS_CORE_THEME_BRANCH;
		$key = 'tos_social_cache_'.$branch;
		if (!self::social_enabled() || (TT_Store::published()['site']['home.reelSource'] ?? '') !== 'connected') {
			if (get_option($key, false) !== false) self::forget_social($branch);
			return;
		}
		$epoch = wp_generate_uuid4();
		update_option('tos_social_epoch_'.$branch, $epoch, false);
		try {
			$fetch = apply_filters('tos_social_source', null, $branch);
			$feed = $fetch instanceof Closure ? $fetch($branch) : null;
			$cards = self::public_cards($feed);
			if (!$cards) {
				self::forget_social($branch);
				return;
			}
			$posts = array();
			foreach ($cards as $card) {
				$posts[] = array('visibility'=>'public','approved'=>true,'deleted'=>false,'image'=>$card['img'],
					'caption'=>$card['caption'],'handle'=>$card['handle'],'views'=>(int)$card['views']);
			}
			update_option($key, array('epoch'=>$epoch,'checked'=>$feed['checked'],'branch'=>$branch,'permitted'=>true,'posts'=>$posts), false);
			do_action('tos_social_cache_invalidated', $branch);
		} catch (Throwable $error) {
			self::forget_social($branch);
			throw $error;
		}
	}

	/** Validate attachment visibility again at render, even for cached media. */
	public static function reels(array $home): array {
		if (!self::social_enabled()) return array();
		$mode = $home['reelSource'] ?? 'local';
		if ($mode === 'local') return (array) ($home['reels'] ?? array());
		if ($mode !== 'connected' || !TT_Routes::native_core()) return array();
		try {
			$branch = TOS_CORE_THEME_BRANCH;
			$feed = get_option('tos_social_cache_'.$branch, null);
			if (!is_array($feed) || ($feed['epoch'] ?? null) !== get_option('tos_social_epoch_'.$branch, false)
				|| !has_filter('tos_social_source')) $feed = null;
			return self::public_cards(apply_filters('tos_public_social_snapshot', $feed, $branch));
		} catch (Throwable $error) {
			return array();
		}
	}

	private static function public_cards($feed): array {
		try {
			$now = time();
			if (!is_array($feed) || ($feed['branch'] ?? null) !== TOS_CORE_THEME_BRANCH || ($feed['permitted'] ?? null) !== true
				|| !is_int($feed['checked'] ?? null) || $feed['checked'] > $now || $feed['checked'] <= $now-300
				|| !is_array($feed['posts'] ?? null) || count($feed['posts']) > 100) return array();
			$cards = array();
			foreach ($feed['posts'] as $post) {
				if (!is_array($post) || ($post['visibility'] ?? '') !== 'public' || ($post['approved'] ?? null) !== true
					|| ($post['deleted'] ?? null) !== false || !is_int($post['image'] ?? null) || $post['image'] < 1
					|| !is_string($post['handle'] ?? null) || !is_string($post['caption'] ?? null)
					|| !is_int($post['views'] ?? null) || $post['views'] < 0) continue;
				$id = $post['image'];
				$parent = wp_get_post_parent_id($id);
				if ($parent && (get_post_status($parent) !== 'publish' || get_post_field('post_password', $parent) !== '')) continue;
				if (isset($cards[$id]) || !wp_attachment_is_image($id) || get_post_status($id) !== 'publish' || get_post_field('post_password', $id) !== '') continue;
				$cards[$id] = array('img'=>$id, 'handle'=>mb_substr(sanitize_text_field($post['handle']),0,40),
					'caption'=>mb_substr(sanitize_text_field($post['caption']),0,160), 'views'=>(string) $post['views']);
				if (count($cards) >= 5) break;
			}
			return array_values($cards);
		} catch (Throwable $error) {
			return array();
		}
	}

	public static function available(int $branch): bool {
		return TT_Routes::native_core() && $branch === TOS_CORE_THEME_BRANCH && !TT_Site_Guard::is_master();
	}

	private static function authorised(): bool {
		return defined('TOS_CORE_THEME_BRANCH') && self::available(TOS_CORE_THEME_BRANCH)
			&& \Inkfire\TakeawayOS\WordPress\StaffAccess::allows(TOS_CORE_THEME_BRANCH,'manage_takeaway_management') && \Inkfire\TakeawayOS\WordPress\StaffAccess::permits(TOS_CORE_THEME_BRANCH);
	}

	public static function permission(WP_REST_Request $request): bool {
		if (!self::authorised() || !wp_verify_nonce($request->get_header('x-wp-nonce'), 'wp_rest')) return false;
		$branch = $request->get_method() === 'POST' ? ($request->get_json_params()['branch_id'] ?? 0) : $request->get_param('branch_id');
		if ((int) $branch !== TOS_CORE_THEME_BRANCH) return false;
		$origin = $request->get_header('origin');
		return !$origin || untrailingslashit($origin) === untrailingslashit(home_url('/'));
	}

	private static function revision(array $published, ?array $draft): string {
		return hash('sha256', wp_json_encode(array($published, $draft)));
	}

	private static function draft(): ?array {
		$draft = get_option(self::DRAFT, null);
		return is_array($draft) ? $draft : null;
	}

	public static function previewing(): bool {
		return isset($_GET['tos_content_preview']) && is_string($_GET['tos_content_preview']) && self::authorised()
			&& wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['tos_content_preview'])), 'tos_content_preview') && self::draft() !== null;
	}

	public static function preview_record(array $published): array {
		if (!self::previewing()) return $published;
		$draft = self::draft();
		if (!$draft || ($draft['look'] ?? '') !== $published['look'] || ($draft['base'] ?? '') !== self::revision($published,null)) return $published;
		unset($draft['base']);return $draft;
	}

	private static function fields(string $look): array {
		$fields = array();
		foreach (TT_Schema::fields($look) as $path => $field) {
			$native = in_array($path, array('home.filmCues','home.filmLanguage','home.reelSource','biz.googleReviewUrl'), true);
			if (preg_match('/^(home|about|contact)\.copy\.(es|zh)\.([a-zA-Z]+)$/D', $path, $parts) && isset(self::COPY[$parts[1]][$parts[3]])) {
				if (empty(TT_Core_Menu::read()['bilingual'])) continue;
				$native = true;
			}
			if ((!$native && !TT_Schema::content_path($path) && !preg_match('/^biz\.social\.(instagram|facebook|tiktok)$/D',$path) && $path!=='home.openingFilm' && $path!=='biz.tripadvisor') || strpos($path, '*') !== false || !in_array($field['type'], array('text','textarea','colour','image','video','choice','url'), true)) continue;
			$fields[$path] = array('path'=>$path,'label'=>$field['label'],'type'=>$field['type'],'options'=>$field['options'] ?? array(),'default'=>$field['default'] ?? '');
		}
		return $fields;
	}

	private static function part(string $path): array {
		foreach (array('brand','ui') as $part) if (strpos($path, $part . '.') === 0) return array($part, substr($path, strlen($part)+1));
		return array('site',$path);
	}

	private static function state(): array {
		$published=TT_Store::published();$draft=self::draft();$look=$published['look'];$fields=self::fields($look);$values=array();$saved=$draft ?? $published;
		foreach ($fields as $path=>$field) {
			list($part,$key)=self::part($path);
			$values[$path]=$saved[$part][$key] ?? $published[$part][$key] ?? $field['default'];
			unset($fields[$path]['default']);
		}
		$looks=array();if(current_user_can('manage_options'))foreach(TT_Looks::all() as $key=>$item)$looks[]=array('key'=>$key,'label'=>$item['label']);
		return array('sample_fields'=>array_keys(TT_Core_Menu::unconfigured_claims(TT_Store::site(), TT_Looks::get($look) ?? array())), 'social_enabled'=>self::social_enabled(),'look'=>$look,'looks'=>$looks,'fields'=>array_values($fields),'values'=>$values,'draft'=>$draft!==null,'revision'=>self::revision($published,$draft),'preview'=>add_query_arg('tos_content_preview',wp_create_nonce('tos_content_preview'),home_url('/')),'published_url'=>home_url('/'),'history'=>(get_option(self::HISTORY,array())['look']??null)===$look);
	}

	public static function handle(WP_REST_Request $request) {
		if ($request->get_method() === 'GET') return rest_ensure_response(self::state());
		global $wpdb;
		$body=$request->get_json_params();$action=$body['action']??'';
		$lock='tos_content_'.substr(hash('sha256',$wpdb->prefix),0,24);
		if ((int)$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s,2)',$lock))!==1) return new WP_Error('CONTENT_BUSY','Website is being saved. Try again.',array('status'=>409));
		try {
			$published=TT_Store::published();$draft=self::draft();
			if (!is_string($body['revision']??null) || !hash_equals(self::revision($published,$draft),$body['revision'])) return new WP_Error('CONTENT_CHANGED','Website changed. Refresh before saving.',array('status'=>409));
			if ($action==='preset') {
				if(!current_user_can('manage_options') || $draft || !is_string($body['look']??null) || !TT_Looks::get($body['look'])) return new WP_Error('CONTENT_PRESET','Only Inkfire can choose a preset after publishing or discarding drafts.',array('status'=>403));
				if(!TT_Store::apply_look($body['look']))return new WP_Error('CONTENT_PRESET','This site cannot apply that preset.',array('status'=>409));
			} elseif ($action==='save') {
				$changes=$body['changes']??null;$fields=self::fields($published['look']);
				if(!is_array($changes)||count($changes)>count($fields)||!$fields)return new WP_Error('CONTENT_INVALID','Select a valid published look and website fields.',array('status'=>400));
				$next=$draft??$published;
				if(($next['look']??null)!==$published['look']||($draft&&($draft['base']??null)!==self::revision($published,null)))return new WP_Error('CONTENT_CHANGED','The preset changed. Discard this draft and reload.',array('status'=>409));
				if (isset($changes['home.openingFilm']) && !isset($changes['home.filmCues'])
					&& $changes['home.openingFilm'] !== ($next['site']['home.openingFilm'] ?? null)) {
					$next['site']['home.filmCues'] = '';
				}
				foreach ($changes as $path=>$value) {
					if(!isset($fields[$path])||(!is_string($value)&&!is_int($value))||(is_string($value)&&mb_strlen($value)>8000))return new WP_Error('CONTENT_INVALID','Invalid website field.',array('status'=>400));
					list($part,$key)=self::part($path);$next[$part][$key]=$value;
				}
				$clean=TT_Store::sanitize_parts($next);if(is_wp_error($clean))return new WP_Error('CONTENT_INVALID',$clean->get_error_message(),array('status'=>400));
				$record=array('look'=>$published['look'],'base'=>self::revision($published,null))+$clean;
				update_option(self::DRAFT,$record,false);
				if(self::draft()!==$record)return new WP_Error('CONTENT_WRITE_FAILED','Website draft could not be saved.',array('status'=>503));
			} elseif ($action==='publish') {
				if(!$draft||$draft['look']!==$published['look']||($draft['base']??null)!==self::revision($published,null))return new WP_Error('CONTENT_CHANGED','There is no draft for the selected preset.',array('status'=>409));
				$clean=TT_Store::sanitize_parts($draft);if(is_wp_error($clean))return new WP_Error('CONTENT_INVALID',$clean->get_error_message(),array('status'=>400));
				update_option(self::HISTORY,$published,false);TT_Store::publish_parts($clean);
				if(TT_Store::published()!==array('look'=>$published['look'])+$clean)return new WP_Error('CONTENT_WRITE_FAILED','Website could not be published.',array('status'=>503));
				delete_option(self::DRAFT);
			} elseif ($action==='discard') {
				delete_option(self::DRAFT);
			} elseif ($action==='restore') {
				$history=get_option(self::HISTORY,null);
				if($draft||!is_array($history)||($history['look']??null)!==$published['look'])return new WP_Error('CONTENT_CHANGED','Discard the draft or restore the original preset before restoring.',array('status'=>409));
				$clean=TT_Store::sanitize_parts($history);if(is_wp_error($clean))return new WP_Error('CONTENT_INVALID',$clean->get_error_message(),array('status'=>400));
				TT_Store::publish_parts($clean);if(TT_Store::published()!==array('look'=>$published['look'])+$clean)return new WP_Error('CONTENT_WRITE_FAILED','Website could not be restored.',array('status'=>503));update_option(self::HISTORY,$published,false);
			} else return new WP_Error('CONTENT_INVALID','Choose a valid website action.',array('status'=>400));
			return rest_ensure_response(self::state());
		} finally {$wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)',$lock));}
	}
}
