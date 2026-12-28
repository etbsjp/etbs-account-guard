<?php
/**
 * PHPUnit bootstrap. / PHPUnit のブートストラップ。
 *
 * This repository has no full WordPress test suite (no wp-env: it is a plain PHP plugin without package.json).
 * Instead, only the few WordPress functions the code under test calls are defined here as minimal stubs, and
 * only logic with thin dependencies is unit-tested. Behaviour inside a real WordPress (the rendered settings
 * screen) is checked by hand on the local test site and recorded in the PR.
 * このリポジトリには WordPress のテストスイート一式が無い（package.json を持たない純 PHP のプラグインで、
 * wp-env を使っていない）。代わりに、テスト対象が呼ぶ WordPress の関数だけを最小限のスタブとして
 * ここで定義し、依存の薄いロジックだけをユニットテストする。実際の WordPress の中での動き（設定画面の表示）は
 * ローカルの検証サイトで手で確かめ、PR に記録する。
 *
 * Run: vendor/bin/phpunit / 実行: vendor/bin/phpunit
 *
 * @package etbs-account-guard
 */

// Plugin files start with `if ( ! defined( 'ABSPATH' ) ) { exit; }`; a dummy value lets them load.
// プラグインのファイルは `if ( ! defined( 'ABSPATH' ) ) { exit; }` で始まるため、通過させるダミー値を定義する。
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', sys_get_temp_dir() . '/' );
}

// Same value as WordPress (wp-includes/default-constants.php). / WordPress と同じ値（wp-includes/default-constants.php）。
if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}
if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
	define( 'MINUTE_IN_SECONDS', 60 );
}
if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
}

// Same value as WordPress (wp-includes/wp-db.php / class-wpdb.php). / WordPress と同じ値。
if ( ! defined( 'ARRAY_A' ) ) {
	define( 'ARRAY_A', 'ARRAY_A' );
}

/**
 * Clears the option store of the get_option() stub. Call it from each test's setUp().
 * get_option() スタブのオプションストアを空にする。各テストの setUp() から呼ぶ。
 *
 * @return void
 */
function acgd_test_reset_options() {
	$GLOBALS['acgd_test_options'] = array();
}

/**
 * Sets an option for the get_option() stub. / get_option() スタブにオプションを設定する。
 *
 * @param string $name  Option name. / オプション名。
 * @param mixed  $value Value. / 値。
 * @return void
 */
function acgd_test_set_option( $name, $value ) {
	$GLOBALS['acgd_test_options'][ $name ] = $value;
}

if ( ! function_exists( 'get_option' ) ) {
	/**
	 * Minimal stub of get_option(), backed by $GLOBALS['acgd_test_options'].
	 * $GLOBALS['acgd_test_options'] を使う get_option() の最小スタブ。
	 *
	 * @param string $name          Option name. / オプション名。
	 * @param mixed  $default_value Returned when the option is not set. / 未設定のときに返す値。
	 * @return mixed
	 */
	function get_option( $name, $default_value = false ) {
		return isset( $GLOBALS['acgd_test_options'] ) && array_key_exists( $name, $GLOBALS['acgd_test_options'] )
			? $GLOBALS['acgd_test_options'][ $name ]
			: $default_value;
	}
}

if ( ! function_exists( 'date_i18n' ) ) {
	/**
	 * Minimal stub of date_i18n() that keeps its contract for numeric formats: the argument is a "timestamp with
	 * offset", i.e. the local wall-clock time counted as if it were UTC, so gmdate() prints the wall clock.
	 * Translation of month and day names is not reproduced (the tests use numeric formats only).
	 * 数字だけの書式について date_i18n() の約束を守る最小スタブ。引数は「オフセット込みのタイムスタンプ」
	 * （現地の時計の値を UTC とみなして数えたもの）なので、gmdate() で現地の時計の値が出る。
	 * 月名・曜日名の翻訳は再現しない（テストは数字だけの書式を使う）。
	 *
	 * @param string $format                PHP date format. / PHP の日付書式。
	 * @param int    $timestamp_with_offset Timestamp with offset. / オフセット込みのタイムスタンプ。
	 * @return string
	 */
	function date_i18n( $format, $timestamp_with_offset ) {
		return gmdate( $format, (int) $timestamp_with_offset );
	}
}

if ( ! function_exists( 'wp_check_password' ) ) {
	/**
	 * Minimal stub of wp_check_password(): password_verify() against the given hash (bcrypt hashes made with
	 * password_hash() in the tests). The third argument (user ID) is accepted and ignored, like core's own
	 * default implementation for this purpose.
	 * wp_check_password() の最小スタブ。与えたハッシュ（テストでは password_hash() で作った bcrypt）に対して
	 * password_verify() する。第3引数（ユーザー ID）は受け取るだけで使わない。
	 *
	 * @param string     $password Plain password. / 平文のパスワード。
	 * @param string     $hash     Hash. / ハッシュ。
	 * @param string|int $user_id  User ID (unused). / ユーザー ID（未使用）。
	 * @return bool
	 */
	function wp_check_password( $password, $hash, $user_id = '' ) {
		unset( $user_id );
		return password_verify( $password, $hash );
	}
}

/**
 * Clears the user meta store of the user meta stubs. Call it from each test's setUp().
 * ユーザーメタのスタブのストアを空にする。各テストの setUp() から呼ぶ。
 *
 * @return void
 */
function acgd_test_reset_user_meta() {
	$GLOBALS['acgd_test_user_meta'] = array();
}

if ( ! function_exists( 'get_user_meta' ) ) {
	/**
	 * Minimal stub of get_user_meta() with $single = true, backed by $GLOBALS['acgd_test_user_meta'].
	 * $GLOBALS['acgd_test_user_meta'] を使う get_user_meta()（$single = true）の最小スタブ。
	 *
	 * @param int    $user_id User ID. / ユーザー ID。
	 * @param string $key     Meta key. / メタキー。
	 * @param bool   $single  Ignored (always single). / 無視（常に1件）。
	 * @return mixed Value, or '' when missing (as core returns for $single). / 値。無ければ ''（本体の $single と同じ）。
	 */
	function get_user_meta( $user_id, $key = '', $single = false ) {
		unset( $single );
		return isset( $GLOBALS['acgd_test_user_meta'][ (int) $user_id ][ $key ] ) ? $GLOBALS['acgd_test_user_meta'][ (int) $user_id ][ $key ] : '';
	}
}

if ( ! function_exists( 'update_user_meta' ) ) {
	/**
	 * Minimal stub of update_user_meta(). / update_user_meta() の最小スタブ。
	 *
	 * @param int    $user_id User ID. / ユーザー ID。
	 * @param string $key     Meta key. / メタキー。
	 * @param mixed  $value   Value. / 値。
	 * @return bool Always true. / 常に true。
	 */
	function update_user_meta( $user_id, $key, $value ) {
		$GLOBALS['acgd_test_user_meta'][ (int) $user_id ][ $key ] = $value;
		return true;
	}
}

if ( ! function_exists( 'delete_user_meta' ) ) {
	/**
	 * Minimal stub of delete_user_meta(). / delete_user_meta() の最小スタブ。
	 *
	 * @param int    $user_id User ID. / ユーザー ID。
	 * @param string $key     Meta key. / メタキー。
	 * @return bool Whether something was deleted. / 消したか。
	 */
	function delete_user_meta( $user_id, $key ) {
		if ( ! isset( $GLOBALS['acgd_test_user_meta'][ (int) $user_id ][ $key ] ) ) {
			return false;
		}
		unset( $GLOBALS['acgd_test_user_meta'][ (int) $user_id ][ $key ] );
		return true;
	}
}

if ( ! function_exists( 'delete_metadata' ) ) {
	/**
	 * Minimal stub of delete_metadata() for the user meta store; only $delete_all = true with an empty value is
	 * reproduced (every user's key). / ユーザーメタのストア用の delete_metadata() の最小スタブ。再現するのは
	 * $delete_all = true・値が空の形（全ユーザーのキー）だけ。
	 *
	 * @param string $meta_type  Only 'user'. / 'user' だけ。
	 * @param int    $object_id  Ignored when $delete_all. / $delete_all なら無視。
	 * @param string $meta_key   Meta key. / メタキー。
	 * @param mixed  $meta_value Ignored. / 無視。
	 * @param bool   $delete_all Must be true. / true であること。
	 * @return bool Whether something was deleted. / 消したか。
	 */
	function delete_metadata( $meta_type, $object_id, $meta_key, $meta_value = '', $delete_all = false ) {
		unset( $object_id, $meta_value );
		$deleted = false;
		if ( 'user' !== $meta_type || ! $delete_all || empty( $GLOBALS['acgd_test_user_meta'] ) ) {
			return false;
		}
		foreach ( $GLOBALS['acgd_test_user_meta'] as $user_id => $meta ) {
			if ( isset( $meta[ $meta_key ] ) ) {
				unset( $GLOBALS['acgd_test_user_meta'][ $user_id ][ $meta_key ] );
				$deleted = true;
			}
		}
		return $deleted;
	}
}

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	/**
	 * Same as core's wp_strip_all_tags() (without $remove_breaks). / 本体の wp_strip_all_tags() と同じ（$remove_breaks なし）。
	 *
	 * @param string $text Text. / 文字列。
	 * @return string Text without tags. / タグを除いた文字列。
	 */
	function wp_strip_all_tags( $text ) {
		$text = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $text );
		return trim( strip_tags( $text ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- This is the stub of the alternative itself.
	}
}

// Same as the main plugin file. / 本体ファイルと同じ。
if ( ! defined( 'ACGD_PLUGIN_FILE' ) ) {
	define( 'ACGD_PLUGIN_FILE', dirname( __DIR__, 2 ) . '/etbs-account-guard.php' );
}

/**
 * Clears the hook registry and the call log of the hook / option stubs, and the values that the stubs of
 * wp_is_random_content_redirect_enabled() and flush_rewrite_rules() return. Call it from setUp() of tests that use them.
 * フックとオプションのスタブが使う、フックの登録簿と呼び出しの記録を空にし、wp_is_random_content_redirect_enabled()
 * と flush_rewrite_rules() のスタブが返す値も既定に戻す。使うテストの setUp() から呼ぶ。
 *
 * @return void
 */
function acgd_test_reset_hooks() {
	$GLOBALS['acgd_test_filters']     = array();
	$GLOBALS['acgd_test_calls']       = array();
	$GLOBALS['acgd_test_did_actions'] = array();
	unset( $GLOBALS['acgd_test_random_redirect_enabled'], $GLOBALS['acgd_test_rebuilt_rules'] );
}

if ( ! function_exists( 'did_action' ) ) {
	/**
	 * Minimal stub of did_action(): returns the count set in $GLOBALS['acgd_test_did_actions'] (0 when not set).
	 * did_action() の最小スタブ。$GLOBALS['acgd_test_did_actions'] に設定した回数を返す（未設定なら 0）。
	 *
	 * @param string $hook_name Action name. / アクション名。
	 * @return int
	 */
	function did_action( $hook_name ) {
		return isset( $GLOBALS['acgd_test_did_actions'][ $hook_name ] ) ? (int) $GLOBALS['acgd_test_did_actions'][ $hook_name ] : 0;
	}
}

if ( ! function_exists( 'flush_rewrite_rules' ) ) {
	/**
	 * Minimal stub of flush_rewrite_rules() that keeps core's postponing: before wp_loaded it only records
	 * "flush_postponed"; from wp_loaded on it saves the rules at once (the value "rebuilt", or
	 * $GLOBALS['acgd_test_rebuilt_rules'] when set).
	 * 本体の先送りを再現する flush_rewrite_rules() の最小スタブ。wp_loaded より前は "flush_postponed" を記録する
	 * だけで、wp_loaded 以降はその場でルールを保存する（値 "rebuilt"。$GLOBALS['acgd_test_rebuilt_rules'] があればその値）。
	 *
	 * @param bool $hard Whether to write .htaccess too. / .htaccess も書くか。
	 * @return void
	 */
	function flush_rewrite_rules( $hard = true ) {
		if ( ! did_action( 'wp_loaded' ) ) {
			$GLOBALS['acgd_test_calls'][] = array( 'flush_postponed', $hard );
			return;
		}
		$GLOBALS['acgd_test_calls'][]                  = array( 'flush_rewrite_rules', $hard );
		$GLOBALS['acgd_test_options']['rewrite_rules'] = isset( $GLOBALS['acgd_test_rebuilt_rules'] ) ? $GLOBALS['acgd_test_rebuilt_rules'] : 'rebuilt';
	}
}

if ( ! function_exists( 'update_option' ) ) {
	/**
	 * Minimal stub of update_option(), backed by $GLOBALS['acgd_test_options'].
	 * $GLOBALS['acgd_test_options'] を使う update_option() の最小スタブ。
	 *
	 * @param string    $name     Option name. / オプション名。
	 * @param mixed     $value    Value. / 値。
	 * @param bool|null $autoload Autoload (ignored). / autoload（使わない）。
	 * @return true
	 */
	function update_option( $name, $value, $autoload = null ) {
		$GLOBALS['acgd_test_calls'][]            = array( 'update_option', $name );
		$GLOBALS['acgd_test_options'][ $name ] = $value;
		return true;
	}
}

if ( ! function_exists( 'get_file_data' ) ) {
	/**
	 * Minimal stub of get_file_data(): reads "Name: value" header lines from the file, like core.
	 * get_file_data() の最小スタブ。本体と同じく、ファイルから「名前: 値」のヘッダ行を読む。
	 *
	 * @param string   $file            File path. / ファイルのパス。
	 * @param string[] $default_headers Key => header name. / キー => ヘッダ名。
	 * @return string[] Key => value ('' when missing). / キー => 値（無ければ ''）。
	 */
	function get_file_data( $file, $default_headers ) {
		$contents = (string) file_get_contents( $file, false, null, 0, 8192 );
		$result   = array();
		foreach ( $default_headers as $key => $header ) {
			$result[ $key ] = preg_match( '/^[ \t\/*#@]*' . preg_quote( $header, '/' ) . ':(.*)$/mi', $contents, $match ) ? trim( $match[1] ) : '';
		}
		return $result;
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	/**
	 * Minimal stub of add_filter(): records the callback under the hook name and the priority.
	 * add_filter() の最小スタブ。コールバックをフック名と優先度の下に記録する。
	 *
	 * @param string   $hook_name     Hook name. / フック名。
	 * @param callable $callback      Callback. / コールバック。
	 * @param int      $priority      Priority. / 優先度。
	 * @param int      $accepted_args Accepted arguments (ignored). / 受け取る引数の数（使わない）。
	 * @return true
	 */
	function add_filter( $hook_name, $callback, $priority = 10, $accepted_args = 1 ) {
		$GLOBALS['acgd_test_filters'][ $hook_name ][ $priority ][] = $callback;
		$GLOBALS['acgd_test_calls'][]                               = array( 'add_filter', $hook_name );
		return true;
	}
}

if ( ! function_exists( 'remove_filter' ) ) {
	/**
	 * Minimal stub of remove_filter(). Like core, it removes the callback only when the priority matches too.
	 * remove_filter() の最小スタブ。本体と同じく、優先度も一致したときだけコールバックを外す。
	 *
	 * @param string   $hook_name Hook name. / フック名。
	 * @param callable $callback  Callback. / コールバック。
	 * @param int      $priority  Priority. / 優先度。
	 * @return bool Whether it was removed. / 外したかどうか。
	 */
	function remove_filter( $hook_name, $callback, $priority = 10 ) {
		$GLOBALS['acgd_test_calls'][] = array( 'remove_filter', $hook_name );
		if ( empty( $GLOBALS['acgd_test_filters'][ $hook_name ][ $priority ] ) ) {
			return false;
		}
		$index = array_search( $callback, $GLOBALS['acgd_test_filters'][ $hook_name ][ $priority ], true );
		if ( false === $index ) {
			return false;
		}
		unset( $GLOBALS['acgd_test_filters'][ $hook_name ][ $priority ][ $index ] );
		return true;
	}
}

if ( ! function_exists( 'has_filter' ) ) {
	/**
	 * Minimal stub of has_filter(). With a callback: its priority, or false when it is not registered. Without
	 * one: whether anything is registered, like core.
	 * has_filter() の最小スタブ。コールバックを渡したときは、登録されていれば優先度、無ければ false を返す。
	 * 渡さなければ、本体と同じく、何か登録されているかを返す。
	 *
	 * @param string         $hook_name Hook name. / フック名。
	 * @param callable|false $callback  Callback. / コールバック。
	 * @return int|bool
	 */
	function has_filter( $hook_name, $callback = false ) {
		if ( empty( $GLOBALS['acgd_test_filters'][ $hook_name ] ) ) {
			return false;
		}
		if ( false === $callback ) {
			return array() !== array_filter( $GLOBALS['acgd_test_filters'][ $hook_name ] );
		}
		foreach ( $GLOBALS['acgd_test_filters'][ $hook_name ] as $priority => $callbacks ) {
			if ( in_array( $callback, $callbacks, true ) ) {
				return $priority;
			}
		}
		return false;
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	/**
	 * Minimal stub of apply_filters(): runs the callbacks recorded by the add_filter() stub in priority order.
	 * apply_filters() の最小スタブ。add_filter() のスタブが記録したコールバックを優先度の順に実行する。
	 *
	 * @param string $hook_name Hook name. / フック名。
	 * @param mixed  $value     Value to filter. / 絞り込む値。
	 * @param mixed  ...$args   Additional arguments. / 追加の引数。
	 * @return mixed
	 */
	function apply_filters( $hook_name, $value, ...$args ) {
		$priorities = isset( $GLOBALS['acgd_test_filters'][ $hook_name ] ) ? $GLOBALS['acgd_test_filters'][ $hook_name ] : array();
		ksort( $priorities );
		foreach ( $priorities as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$value = call_user_func( $callback, $value, ...$args );
			}
		}
		return $value;
	}
}

if ( ! function_exists( 'add_option' ) ) {
	/**
	 * Minimal stub of add_option(): like core, does nothing when the option exists.
	 * add_option() の最小スタブ。本体と同じく、オプションが既にあれば何もしない。
	 *
	 * @param string    $name       Option name. / オプション名。
	 * @param mixed     $value      Value. / 値。
	 * @param string    $deprecated Ignored. / 使わない。
	 * @param bool|null $autoload   Ignored. / 使わない。
	 * @return bool Whether it was added. / 追加したか。
	 */
	function add_option( $name, $value = '', $deprecated = '', $autoload = null ) {
		if ( isset( $GLOBALS['acgd_test_options'] ) && array_key_exists( $name, $GLOBALS['acgd_test_options'] ) ) {
			return false;
		}
		$GLOBALS['acgd_test_options'][ $name ] = $value;
		return true;
	}
}

if ( ! function_exists( 'esc_html_e' ) ) {
	/**
	 * Minimal stub of esc_html_e(): prints the escaped source text (no translation).
	 * esc_html_e() の最小スタブ。原文をエスケープして出す（翻訳しない）。
	 *
	 * @param string $text   Text. / 文。
	 * @param string $domain Text domain (ignored). / テキストドメイン（使わない）。
	 * @return void
	 */
	function esc_html_e( $text, $domain = 'default' ) {
		echo htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! class_exists( 'WP_User' ) ) {
	/**
	 * Minimal stub of WP_User: the ID, the login name and the roles. / WP_User の最小スタブ。ID・ログイン名・権限だけを持つ。
	 */
	class WP_User {

		/**
		 * User ID. / ユーザー ID。
		 *
		 * @var int
		 */
		public $ID = 0;

		/**
		 * Login name. / ログイン名。
		 *
		 * @var string
		 */
		public $user_login = '';

		/**
		 * Roles. / 権限。
		 *
		 * @var string[]
		 */
		public $roles = array();

		/**
		 * Constructor. / コンストラクター。
		 *
		 * @param int      $id    User ID. / ユーザー ID。
		 * @param string   $login Login name. / ログイン名。
		 * @param string[] $roles Roles. / 権限。
		 */
		public function __construct( $id = 0, $login = '', $roles = array() ) {
			$this->ID         = (int) $id;
			$this->user_login = $login;
			$this->roles      = $roles;
		}

		/**
		 * Tells whether the user exists. / ユーザーが存在するかを返す。
		 *
		 * @return bool
		 */
		public function exists() {
			return $this->ID > 0;
		}
	}
}

/**
 * Clears the users, sessions and the LOGGED_IN cookie of the stubs below. Call it from setUp() of tests that use them.
 * 下のスタブが使うユーザー・セッション・LOGGED_IN Cookie を空にする。使うテストの setUp() から呼ぶ。
 *
 * @return void
 */
function acgd_test_reset_users() {
	$GLOBALS['acgd_test_users']            = array();
	$GLOBALS['acgd_test_sessions']         = array();
	$GLOBALS['acgd_test_logged_in_cookie'] = false;
}

if ( ! function_exists( 'get_userdata' ) ) {
	/**
	 * Minimal stub of get_userdata(), backed by $GLOBALS['acgd_test_users'].
	 * $GLOBALS['acgd_test_users'] を使う get_userdata() の最小スタブ。
	 *
	 * @param int $user_id User ID. / ユーザー ID。
	 * @return WP_User|false
	 */
	function get_userdata( $user_id ) {
		return isset( $GLOBALS['acgd_test_users'][ (int) $user_id ] ) ? $GLOBALS['acgd_test_users'][ (int) $user_id ] : false;
	}
}

if ( ! function_exists( 'get_user_by' ) ) {
	/**
	 * Minimal stub of get_user_by( 'login', ... ), backed by $GLOBALS['acgd_test_users'].
	 * $GLOBALS['acgd_test_users'] を使う get_user_by( 'login', ... ) の最小スタブ。
	 *
	 * @param string $field Only 'login'. / 'login' だけ。
	 * @param string $value Login name. / ログイン名。
	 * @return WP_User|false
	 */
	function get_user_by( $field, $value ) {
		foreach ( $GLOBALS['acgd_test_users'] as $user ) {
			if ( 'login' === $field && $value === $user->user_login ) {
				return $user;
			}
		}
		return false;
	}
}

if ( ! function_exists( 'wp_parse_auth_cookie' ) ) {
	/**
	 * Minimal stub of wp_parse_auth_cookie(): returns $GLOBALS['acgd_test_logged_in_cookie'] (false for no cookie).
	 * wp_parse_auth_cookie() の最小スタブ。$GLOBALS['acgd_test_logged_in_cookie'] を返す（Cookie 無しは false）。
	 *
	 * @param string $cookie Ignored. / 使わない。
	 * @param string $scheme Ignored. / 使わない。
	 * @return string[]|false
	 */
	function wp_parse_auth_cookie( $cookie = '', $scheme = '' ) {
		return $GLOBALS['acgd_test_logged_in_cookie'];
	}
}

if ( ! class_exists( 'WP_Session_Tokens' ) ) {
	/**
	 * Minimal stub of WP_Session_Tokens: reads $GLOBALS['acgd_test_sessions'][ user ID ][ token ].
	 * WP_Session_Tokens の最小スタブ。$GLOBALS['acgd_test_sessions'][ ユーザー ID ][ トークン ] を読む。
	 */
	class WP_Session_Tokens {

		/**
		 * User ID. / ユーザー ID。
		 *
		 * @var int
		 */
		private $user_id;

		/**
		 * Returns the manager of a user. / ユーザーのマネージャーを返す。
		 *
		 * @param int $user_id User ID. / ユーザー ID。
		 * @return WP_Session_Tokens
		 */
		public static function get_instance( $user_id ) {
			$manager          = new self();
			$manager->user_id = (int) $user_id;
			return $manager;
		}

		/**
		 * Returns a session. / セッションを返す。
		 *
		 * @param string $token Token. / トークン。
		 * @return array|null
		 */
		public function get( $token ) {
			return isset( $GLOBALS['acgd_test_sessions'][ $this->user_id ][ $token ] ) ? $GLOBALS['acgd_test_sessions'][ $this->user_id ][ $token ] : null;
		}
	}
}

if ( ! function_exists( 'register_deactivation_hook' ) ) {
	/**
	 * Minimal stub of register_deactivation_hook(): adds the callback to "deactivate_<file name>" like core.
	 * register_deactivation_hook() の最小スタブ。本体と同じく "deactivate_<ファイル名>" にコールバックを登録する。
	 *
	 * @param string   $file     Plugin file. / プラグインのファイル。
	 * @param callable $callback Callback. / コールバック。
	 * @return void
	 */
	function register_deactivation_hook( $file, $callback ) {
		add_filter( 'deactivate_' . basename( $file ), $callback );
	}
}

if ( ! function_exists( 'register_activation_hook' ) ) {
	/**
	 * Minimal stub of register_activation_hook(): adds the callback to "activate_<file name>" like core.
	 * register_activation_hook() の最小スタブ。本体と同じく "activate_<ファイル名>" にコールバックを登録する。
	 *
	 * @param string   $file     Plugin file. / プラグインのファイル。
	 * @param callable $callback Callback. / コールバック。
	 * @return void
	 */
	function register_activation_hook( $file, $callback ) {
		add_filter( 'activate_' . basename( $file ), $callback );
	}
}

if ( ! function_exists( 'delete_option' ) ) {
	/**
	 * Minimal stub of delete_option(), backed by $GLOBALS['acgd_test_options'].
	 * $GLOBALS['acgd_test_options'] を使う delete_option() の最小スタブ。
	 *
	 * @param string $name Option name. / オプション名。
	 * @return bool Whether it existed. / あったかどうか。
	 */
	function delete_option( $name ) {
		$GLOBALS['acgd_test_calls'][] = array( 'delete_option', $name );
		if ( ! isset( $GLOBALS['acgd_test_options'] ) || ! array_key_exists( $name, $GLOBALS['acgd_test_options'] ) ) {
			return false;
		}
		unset( $GLOBALS['acgd_test_options'][ $name ] );
		return true;
	}
}

if ( ! function_exists( 'wp_is_random_content_redirect_enabled' ) ) {
	/**
	 * Stands for WordPress 7.2 or later: ACGD_Hardening::is_random_supported() checks that this function exists.
	 * Returns $GLOBALS['acgd_test_random_redirect_enabled'] (true when not set), standing for the result after
	 * all filters.
	 * WordPress 7.2 以降の代わり。ACGD_Hardening::is_random_supported() はこの関数があるかで判定する。
	 * すべてのフィルタを通った後の結果の代わりに $GLOBALS['acgd_test_random_redirect_enabled']（未設定なら true）を返す。
	 *
	 * @return bool
	 */
	function wp_is_random_content_redirect_enabled() {
		return isset( $GLOBALS['acgd_test_random_redirect_enabled'] ) ? (bool) $GLOBALS['acgd_test_random_redirect_enabled'] : true;
	}
}

require_once dirname( __DIR__, 2 ) . '/inc/class-acgd-time.php';
require_once dirname( __DIR__, 2 ) . '/inc/class-acgd-two-step.php';
require_once dirname( __DIR__, 2 ) . '/inc/class-acgd-hardening.php';
// Only defines the class; the tests call its sanitize callbacks alone. / クラスを定義するだけ。テストは sanitize コールバックだけを呼ぶ。
require_once dirname( __DIR__, 2 ) . '/inc/class-acgd-settings.php';
