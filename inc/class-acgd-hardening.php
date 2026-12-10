<?php
/**
 * Hardening (section 8 of docs/spec.md): the random content redirect of WordPress 7.2 and the warning about a
 * live site that is set as a local environment.
 * その他の強化（docs/spec.md 8節）：WordPress 7.2 のランダムな記事への転送と、local の環境として設定された
 * 公開サイトへの警告。
 *
 * The settings tab itself is drawn by ACGD_Settings; this class holds the option, the hooks and the checks.
 * 設定タブの描画は ACGD_Settings が行う。このクラスはオプション・フック・判定を持つ。
 *
 * @package etbs-account-guard
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hooks and helpers of the Hardening tab. / 「その他の強化」タブのフックと補助関数。
 */
class ACGD_Hardening {

	/**
	 * Option that stores the switches of this tab (registered with register_setting()).
	 * このタブのスイッチを保存するオプション（register_setting() で登録）。
	 *
	 * @var string
	 */
	const OPTION = 'acgd_hardening';

	/**
	 * Option that stores the rewrite rules version: what the saved rewrite rules were built for
	 * (see get_rewrite_version()).
	 * 書き換えルール用の版数を保存するオプション。保存済みの書き換えルールが何に合わせて作られたか
	 * （get_rewrite_version() を参照）。
	 *
	 * @var string
	 */
	const REWRITE_VERSION_OPTION = 'acgd_hardening_rewrite_version';

	/**
	 * Registers the hooks. / フックを登録する。
	 *
	 * Called while the plugin is loaded, so the filter is already in place when WordPress builds the
	 * rewrite rules in the same request.
	 * プラグインの読み込み中に呼ぶ。同じリクエストで本体が書き換えルールを作るときに、フィルタが既に効いているようにするため。
	 *
	 * @return void
	 */
	public static function init() {
		// Before WordPress 7.2 there is nothing to stop: no filter, no rebuild. The saved value is kept.
		// 7.2 より前は止める対象が無い。フィルタも作り直しもしない。保存した値は残す。
		if ( ! self::is_random_supported() ) {
			return;
		}

		foreach ( self::get_hooks() as $hook ) {
			add_filter( $hook[0], $hook[1], $hook[2] );
		}

		register_activation_hook( ACGD_PLUGIN_FILE, array( __CLASS__, 'on_activation' ) );
		register_deactivation_hook( ACGD_PLUGIN_FILE, array( __CLASS__, 'on_deactivation' ) );
	}

	/**
	 * Returns the hooks that init() adds on WordPress 7.2 or later (the activation and deactivation hooks are not
	 * included).
	 * 7.2 以降で init() が登録するフックを返す（有効化・停止のフックは含まない）。
	 *
	 * init() adds them and remove_hooks() takes them off from this same list: remove_filter() does nothing
	 * unless the callback and the priority both match the ones used to add it.
	 * init() はこの一覧で登録し、remove_hooks() も同じ一覧で外す。remove_filter() はコールバックと優先度の
	 * 両方が登録時と一致しないと何もしないため。
	 *
	 * @return array[] Each item: array( hook name, callback, priority ). / 各要素は array( フック名, コールバック, 優先度 )。
	 */
	public static function get_hooks() {
		return array(
			// Stops /random/ (see filter_enable_random_content_redirect()).
			// /random/ を止める（filter_enable_random_content_redirect() を参照）。
			array( 'wp_enable_random_content_redirect', array( __CLASS__, 'filter_enable_random_content_redirect' ), 10 ),

			// Rebuild the rewrite rules when the plugin, WordPress or the switch has changed, or when random rules
			// have come back into the saved rules. At the end of wp_loaded, after other plugins have added their
			// rules (see maybe_refresh_rewrite_rules()).
			// プラグイン・本体・スイッチのどれかが変わったとき、または保存済みのルールに random のルールが戻ったときに
			// 書き換えルールを作り直す。他のプラグインがルールを足し終えた、wp_loaded の最後で行う
			// （maybe_refresh_rewrite_rules() を参照）。
			array( 'wp_loaded', array( __CLASS__, 'maybe_refresh_rewrite_rules' ), PHP_INT_MAX ),

			// Saving the tab with a changed value rebuilds them at once (from wp_loaded on; a save before it is
			// left to the hook above). add_option_* covers the first save.
			// タブの保存で値が変わったら、すぐに作り直す（wp_loaded 以降。それより前の保存は上のフックに任せる）。
			// 初回の保存は add_option_* で拾う。
			array( 'add_option_' . self::OPTION, array( __CLASS__, 'maybe_refresh_rewrite_rules' ), 10 ),
			array( 'update_option_' . self::OPTION, array( __CLASS__, 'maybe_refresh_rewrite_rules' ), 10 ),
		);
	}

	/**
	 * Takes off the hooks that init() added (see get_hooks()). / init() が登録したフックを外す（get_hooks() を参照）。
	 *
	 * @return void
	 */
	public static function remove_hooks() {
		foreach ( self::get_hooks() as $hook ) {
			remove_filter( $hook[0], $hook[1], $hook[2] );
		}
	}

	/*-------------------------------------------*/
	/* Settings / 設定
	/*-------------------------------------------*/

	/**
	 * Returns the default switches. / スイッチの既定値を返す。
	 *
	 * The keys are also the list of allowed keys for the sanitize callback of the settings screen.
	 * このキーは、設定画面の sanitize コールバックが許可するキーの一覧も兼ねる。
	 *
	 * @return bool[] Switch name => enabled. / スイッチ名 => 有効かどうか。
	 */
	public static function get_defaults() {
		return array(
			// On: stop /random/. A site that only updated the plugin starts on too.
			// ON＝/random/ を止める。プラグインを更新しただけのサイトも ON で始まる。
			'block_random' => true,
		);
	}

	/**
	 * Returns the saved switches merged over the defaults. / 保存済みのスイッチを既定値に重ねて返す。
	 *
	 * A missing or broken option falls back to the defaults. / オプションが無い・壊れているときは既定値に倒す。
	 *
	 * @return bool[] Switch name => enabled. / スイッチ名 => 有効かどうか。
	 */
	public static function get_settings() {
		$defaults = self::get_defaults();
		$saved    = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$settings = array();
		foreach ( $defaults as $key => $default ) {
			$settings[ $key ] = array_key_exists( $key, $saved ) ? (bool) $saved[ $key ] : $default;
		}

		return $settings;
	}

	/**
	 * Tells whether one switch is turned on. / 1つのスイッチが ON かどうかを返す。
	 *
	 * @param string $key Switch name (a key of get_defaults()). / スイッチ名（get_defaults() のキー）。
	 * @return bool Whether it is on. / ON かどうか。
	 */
	public static function is_enabled( $key ) {
		$settings = self::get_settings();

		return ! empty( $settings[ $key ] );
	}

	/*-------------------------------------------*/
	/* Item 1: /random/ / 項目1：/random/
	/*-------------------------------------------*/

	/**
	 * Tells whether WordPress has the random content redirect (7.2 or later).
	 * 本体にランダムな記事への転送があるか（7.2 以降か）を返す。
	 *
	 * @return bool
	 */
	public static function is_random_supported() {
		return function_exists( 'wp_is_random_content_redirect_enabled' );
	}

	/**
	 * Turns the random content redirect off while the switch is on (filter wp_enable_random_content_redirect).
	 * スイッチが ON の間、ランダムな記事への転送を止める（wp_enable_random_content_redirect フィルタ）。
	 *
	 * The switch is read on every call rather than fixed when the plugin loads: saving the tab rebuilds the
	 * rewrite rules in the same request, and they must follow the value just saved.
	 * While the switch is off, the value from WordPress and other plugins is passed through unchanged.
	 * スイッチは読み込み時に固定せず、呼ばれるたびに読む。タブを保存すると同じリクエストで書き換えルールを
	 * 作り直すので、保存したばかりの値に従う必要がある。
	 * OFF の間は、本体や他のプラグインが決めた値をそのまま返す。
	 *
	 * @param bool $enabled Whether the redirect is enabled. / 転送が有効かどうか。
	 * @return bool
	 */
	public static function filter_enable_random_content_redirect( $enabled ) {
		if ( self::is_enabled( 'block_random' ) ) {
			return false;
		}

		return $enabled;
	}

	/**
	 * Builds the rewrite rules version from its parts. / 書き換えルール用の版数を要素から組み立てる。
	 *
	 * @param string $plugin_version         Version of this plugin. / このプラグインの版数。
	 * @param string $wp_version             Version of WordPress. / 本体の版数。
	 * @param bool   $block_random           Whether /random/ is stopped. / /random/ を止めているか。
	 * @param string $random_rules_signature Signature of the random rules in the saved rules ('' when none; see
	 *                                       get_rewrite_version()). Added only when not empty.
	 *                                       保存済みのルールにある random のルールの署名（無ければ ''。
	 *                                       get_rewrite_version() を参照）。空でないときだけ足す。
	 * @return string Such as "1.4.0|7.2|1". / 例 "1.4.0|7.2|1"。
	 */
	public static function build_rewrite_version( $plugin_version, $wp_version, $block_random, $random_rules_signature = '' ) {
		$parts = array( (string) $plugin_version, (string) $wp_version, $block_random ? '1' : '0' );
		if ( '' !== $random_rules_signature ) {
			$parts[] = $random_rules_signature;
		}

		return implode( '|', $parts );
	}

	/**
	 * Returns the rewrite rules version for the current request. / 今のリクエストの書き換えルール用の版数を返す。
	 *
	 * The plugin version is read from the header of the main file, so no third place holds the version
	 * (docs/spec.md 3.7).
	 * While the redirect is really off (the result after all filters, not the switch), the version also carries
	 * the signature of the random rules in the saved rules. The plugin can come back without its activation hook
	 * (its folder renamed and renamed back, a restore from a backup), after the rules were rebuilt with the random
	 * rules while it was away; the signature then differs from the one written after this plugin's own rebuild,
	 * and the rules are rebuilt once. Random rules that stay after that rebuild (added by another plugin) are
	 * written into the version, so they never cause a rebuild on every request.
	 * プラグインの版数は本体ファイルのヘッダから読む。版数の置き場を3つ目に増やさないため（docs/spec.md 3.7）。
	 * 転送が実際に無効な間（スイッチの値ではなく、すべてのフィルタを通った後の結果）は、保存済みのルールにある
	 * random のルールの署名も版数に含める。プラグインは有効化フックを通らずに戻ることがある（フォルダを改名して
	 * 戻す、バックアップから戻す）。外れていた間に random 入りのルールが作られていると、署名がこのプラグインの
	 * 作り直しの後に書いたものと違うので、1回だけ作り直す。作り直しても残る random のルール（他のプラグインが
	 * 足したもの）は版数に書かれるので、毎リクエスト作り直すことにはならない。
	 *
	 * @return string
	 */
	public static function get_rewrite_version() {
		$header = get_file_data( ACGD_PLUGIN_FILE, array( 'Version' => 'Version' ) );
		$wp     = isset( $GLOBALS['wp_version'] ) ? $GLOBALS['wp_version'] : '';

		// While the redirect is on, its rules belong in the saved rules: nothing to check.
		// 転送が有効な間は、そのルールが保存済みのルールにあるのが正しいので、調べない。
		$random_rules_signature = '';
		if ( self::is_random_supported() && ! wp_is_random_content_redirect_enabled() ) {
			$random_rules_signature = self::get_random_rules_signature( get_option( 'rewrite_rules' ) );
		}

		return self::build_rewrite_version( $header['Version'], $wp, self::is_enabled( 'block_random' ), $random_rules_signature );
	}

	/**
	 * Returns a signature of the random rules in the given rewrite rules ('' when there are none).
	 * 渡された書き換えルールにある random のルールの署名を返す（無ければ ''）。
	 *
	 * A random rule is told by its query: WordPress 7.2 builds every one of them as "index.php?random=1" or
	 * "...&random=1", whatever the random base is. The regex (the key) is not used: a page, a term or a post
	 * type with the slug "random" has "random" in its regex but not "random=1" in its query.
	 * random のルールはクエリで見分ける。7.2 の本体は、random のベースが何であっても、どれも
	 * "index.php?random=1" か "...&random=1" で作る。正規表現（キー）は使わない。スラッグが "random" の
	 * 固定ページ・ターム・投稿タイプは、正規表現に "random" を含むが、クエリに "random=1" を含まないため。
	 *
	 * @param mixed $rules Saved rewrite rules: regex => query (not an array when there are none).
	 *                     保存済みの書き換えルール。正規表現 => クエリ（無いときは配列でない）。
	 * @return string MD5 of the random rules, or ''. / random のルールの MD5。無ければ ''。
	 */
	public static function get_random_rules_signature( $rules ) {
		if ( ! is_array( $rules ) ) {
			return '';
		}

		// Collect "regex => query" of the rules whose query asks for random content.
		// クエリでランダムな記事を求めるルールの「正規表現 => クエリ」を集める。
		$random_rules = array();
		foreach ( $rules as $regex => $query ) {
			if ( is_string( $query ) && preg_match( '/[?&]random=1(?:&|$)/', $query ) ) {
				$random_rules[] = $regex . ' => ' . $query;
			}
		}

		return $random_rules ? md5( implode( "\n", $random_rules ) ) : '';
	}

	/**
	 * Tells whether the saved rewrite rules version differs from the current one.
	 * 保存済みの書き換えルール用の版数が、今のものと違うかを返す。
	 *
	 * @param mixed  $saved   Saved value (false when there is none). / 保存済みの値（無ければ false）。
	 * @param string $current Current version. / 今の版数。
	 * @return bool
	 */
	public static function is_rewrite_version_stale( $saved, $current ) {
		return ! is_string( $saved ) || $saved !== $current;
	}

	/**
	 * Rebuilds the rewrite rules once when the rewrite rules version has changed (wp_loaded, and saving the tab).
	 * 書き換えルール用の版数が変わっていたら、書き換えルールを1回だけ作り直す（wp_loaded と、タブの保存）。
	 *
	 * The version written after the rebuild is read again from the rebuilt rules (see get_rewrite_version()).
	 * 作り直しの後に書く版数は、作り直したルールから読み直す（get_rewrite_version() を参照）。
	 *
	 * Does nothing before wp_loaded. There, flush_rewrite_rules() only postpones the rebuild to wp_loaded, so
	 * writing the version at once would record a rebuild that has not happened: if the request then ends during
	 * wp_loaded, the old rules (with /random/) stay and are never rebuilt. The version stays stale instead, and
	 * this plugin's wp_loaded hook rebuilds them in this request or a later one.
	 * flush_rewrite_rules( false ) leaves .htaccess alone (CLAUDE.md: never rewrite .htaccess).
	 * wp_loaded より前は何もしない。そこでは flush_rewrite_rules() は作り直しを wp_loaded へ先送りするだけなので、
	 * 版数をすぐに書くと、まだ行っていない作り直しを済んだと記録してしまう。そのままリクエストが wp_loaded の途中で
	 * 終わると、/random/ 入りの古いルールが残り、以後作り直されない。版数を古いままにしておけば、このプラグインの
	 * wp_loaded のフックが、このリクエストか後のリクエストで作り直す。
	 * flush_rewrite_rules( false ) は .htaccess を書かない（CLAUDE.md：.htaccess を自動で書き換えない）。
	 *
	 * @return void
	 */
	public static function maybe_refresh_rewrite_rules() {
		// The version must be written only after a rebuild that really ran (see above).
		// 版数は、実際に作り直したときにだけ書く（上記を参照）。
		if ( ! did_action( 'wp_loaded' ) ) {
			return;
		}

		if ( ! self::is_rewrite_version_stale( get_option( self::REWRITE_VERSION_OPTION ), self::get_rewrite_version() ) ) {
			return;
		}

		flush_rewrite_rules( false );

		// Read after the rebuild: random rules that another plugin keeps adding must be in the version, or the
		// next request would rebuild again, and so on for every request.
		// 作り直しの後に読む。他のプラグインが足し続ける random のルールを版数に含めないと、次のリクエストでまた
		// 作り直し、以後毎リクエスト作り直すことになる。
		update_option( self::REWRITE_VERSION_OPTION, self::get_rewrite_version(), true );
	}

	/**
	 * On activation, drops the rewrite rules version so that the next wp_loaded rebuilds the rules.
	 * 有効化のときに書き換えルール用の版数を消し、次の wp_loaded でルールを作り直させる。
	 *
	 * The plugin can be turned off without its deactivation hook (its folder renamed or removed, or
	 * active_plugins edited). The version written before then is left, and the rules built while the plugin was
	 * off (with /random/) would be kept after activating it again, because the saved version still matches.
	 * プラグインは停止フックを通らずに外れることがある（フォルダの改名・削除、active_plugins の書き換え）。
	 * その前に書いた版数が残り、再び有効にしても保存値が一致するので、外れていた間に作られた（/random/ 入りの）
	 * ルールがそのまま残ってしまう。
	 *
	 * @return void
	 */
	public static function on_activation() {
		delete_option( self::REWRITE_VERSION_OPTION );
	}

	/**
	 * On deactivation, takes off this plugin's hooks, then drops the saved rewrite rules and the rewrite
	 * rules version.
	 * 停止時に、このプラグインのフックを外してから、保存済みの書き換えルールと書き換えルール用の版数を消す。
	 *
	 * The hooks are taken off first. In a bulk deactivation, a plugin deactivated later in the same request may
	 * call flush_rewrite_rules() from its own deactivation hook; with this plugin's filter still on, the rules
	 * would be saved again without /random/ and stay so after this plugin is off. The other hooks are taken off
	 * so that nothing in the rest of the request rebuilds the rules and writes the version back.
	 * The rules are not rebuilt here: plugins deactivated in the same request still have their rules
	 * registered. Deleting them lets the next request build them from the plugins that are really active.
	 * The version is deleted too; otherwise, after activating the plugin again, the saved version would still
	 * match and the rules built while the plugin was off (with /random/) would be kept.
	 * フックは最初に外す。一括停止では、同じリクエストで後から停止される別のプラグインが自分の停止フックで
	 * flush_rewrite_rules() を呼ぶことがある。このプラグインのフィルタが効いたままだと /random/ 抜きのルールが
	 * 保存し直され、このプラグインを止めた後も /random/ が戻らない。ほかのフックも外し、リクエストの残りで
	 * ルールが作り直されて版数が書き戻されないようにする。
	 * ここでは作り直さない。同じリクエストで停止されるプラグインのルールがまだ登録されているため。
	 * 消しておけば、次のリクエストで実際に有効なプラグインだけからルールが作られる。
	 * 版数も消す。残すと再び有効にしたときに保存済みの版数が一致し、停止中に作られた（/random/ 入りの）ルールが残る。
	 *
	 * @return void
	 */
	public static function on_deactivation() {
		// Must run before the options are deleted (see above). / オプションを消す前に行う（上記を参照）。
		self::remove_hooks();

		delete_option( self::REWRITE_VERSION_OPTION );
		if ( self::is_random_supported() ) {
			delete_option( 'rewrite_rules' );
		}
	}

	/*-------------------------------------------*/
	/* Item 2: WP_ENVIRONMENT_TYPE / 項目2：WP_ENVIRONMENT_TYPE
	/*-------------------------------------------*/

	/**
	 * Tells whether a host name is a local one: localhost, 127.0.0.1, ::1, *.local or *.test.
	 * ホスト名がローカルのものか（localhost・127.0.0.1・::1・*.local・*.test）を返す。
	 *
	 * @param mixed $host Host name, as wp_parse_url() returns it (an IPv6 address may be in brackets).
	 *                    ホスト名。wp_parse_url() が返す形（IPv6 のアドレスは角括弧付きのことがある）。
	 * @return bool False for an empty or non-string value. / 空・文字列でない値は false。
	 */
	public static function is_local_host( $host ) {
		if ( ! is_string( $host ) ) {
			return false;
		}

		$host = strtolower( trim( $host, '[]' ) );
		if ( '' === $host ) {
			return false;
		}
		if ( in_array( $host, array( 'localhost', '127.0.0.1', '::1' ), true ) ) {
			return true;
		}

		foreach ( array( '.local', '.test' ) as $suffix ) {
			if ( strlen( $host ) > strlen( $suffix ) && substr( $host, -strlen( $suffix ) ) === $suffix ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Tells whether to warn: the environment type is local, but the host is not a local one.
	 * 警告するかを返す。環境の種類が local なのに、ホストがローカルのものではないとき。
	 *
	 * @param string $environment_type Result of wp_get_environment_type(). / wp_get_environment_type() の結果。
	 * @param mixed  $host             Host of home_url(). / home_url() のホスト。
	 * @return bool
	 */
	public static function should_warn_environment( $environment_type, $host ) {
		return 'local' === $environment_type && ! self::is_local_host( $host );
	}

	/**
	 * Returns the environment type of this site. / このサイトの環境の種類を返す。
	 *
	 * @return string 'production' where wp_get_environment_type() does not exist (before WordPress 5.5).
	 *                wp_get_environment_type() が無い本体（5.5 より前）では 'production'。
	 */
	public static function get_environment_type() {
		return function_exists( 'wp_get_environment_type' ) ? wp_get_environment_type() : 'production';
	}

	/**
	 * Tells whether this site should show the environment warning. / このサイトで環境の警告を出すかを返す。
	 *
	 * @return bool
	 */
	public static function needs_environment_warning() {
		return self::should_warn_environment( self::get_environment_type(), wp_parse_url( home_url(), PHP_URL_HOST ) );
	}
}
