<?php
/** Native engine editor for the existing storefront record. */
defined('ABSPATH') || exit;

final class TT_Core_Content {
	const DRAFT = 'tos_core_storefront_draft';
	const HISTORY = 'tos_core_storefront_history';

	public static function init(): void {
		add_action('rest_api_init', static function () {
			if (!TT_Routes::native_core()) return;
			register_rest_route('takeaway-os/v1', '/manager/website', array(
				'methods' => 'GET,POST', 'permission_callback' => array(__CLASS__, 'permission'), 'callback' => array(__CLASS__, 'handle'),
			));
		});
		add_action('template_redirect', static function () { if (self::previewing()) nocache_headers(); }, 1);
	}

	public static function social_enabled(): bool {
		if (!TT_Routes::native_core()) return true;
		static $visible = null;
		if ($visible === null) $visible = (bool) apply_filters('tos_core_social_enabled', true, TOS_CORE_THEME_BRANCH);
		return $visible;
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
			if ((!TT_Schema::content_path($path) && !preg_match('/^biz\.social\.(instagram|facebook|tiktok)$/D',$path) && $path!=='home.openingFilm' && $path!=='biz.tripadvisor') || strpos($path, '*') !== false || !in_array($field['type'], array('text','textarea','colour','image','video','choice','url'), true)) continue;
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
		return array('social_enabled'=>self::social_enabled(),'look'=>$look,'looks'=>$looks,'fields'=>array_values($fields),'values'=>$values,'draft'=>$draft!==null,'revision'=>self::revision($published,$draft),'preview'=>add_query_arg('tos_content_preview',wp_create_nonce('tos_content_preview'),home_url('/')),'published_url'=>home_url('/'),'history'=>(get_option(self::HISTORY,array())['look']??null)===$look);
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
