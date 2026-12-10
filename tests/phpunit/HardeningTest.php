<?php
/**
 * Tests of inc/class-acgd-hardening.php (the Hardening tab, docs/spec.md 8).
 * inc/class-acgd-hardening.php（「その他の強化」タブ、docs/spec.md 8）のテスト。
 *
 * @package etbs-account-guard
 */

use PHPUnit\Framework\TestCase;

/**
 * Tests of ACGD_Hardening and of the sanitize callback of its tab. / ACGD_Hardening と、そのタブの sanitize のテスト。
 */
class HardeningTest extends TestCase {

	/**
	 * Gives each test an empty option store. / テストごとにオプションストアを空にする。
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		acgd_test_reset_options();
	}

	/**
	 * Tests ACGD_Hardening::get_settings(): defaults, saved values and broken options.
	 * ACGD_Hardening::get_settings() のテスト（既定値・保存済みの値・壊れたオプション）。
	 *
	 * @return void
	 */
	public function test_get_settings() {
		$test_cases = array(
			array(
				'test_condition_name' => 'オプションが無い（更新しただけのサイト）場合 => 既定値の ON',
				'option'              => null,
				'expected'            => array( 'block_random' => true ),
			),
			array(
				'test_condition_name' => 'OFF を保存した場合 => OFF',
				'option'              => array( 'block_random' => false ),
				'expected'            => array( 'block_random' => false ),
			),
			array(
				'test_condition_name' => 'ON を保存した場合 => ON',
				'option'              => array( 'block_random' => true ),
				'expected'            => array( 'block_random' => true ),
			),
			array(
				'test_condition_name' => 'オプションが文字列に壊れている場合 => 既定値の ON',
				'option'              => 'broken',
				'expected'            => array( 'block_random' => true ),
			),
			array(
				'test_condition_name' => 'オプションが空の配列の場合 => 既定値の ON',
				'option'              => array(),
				'expected'            => array( 'block_random' => true ),
			),
			array(
				'test_condition_name' => '未知のキーだけがある場合 => 未知のキーは捨て、既定値の ON',
				'option'              => array( 'unknown' => false ),
				'expected'            => array( 'block_random' => true ),
			),
			array(
				'test_condition_name' => '値が "0" の文字列の場合 => 真偽値にして OFF',
				'option'              => array( 'block_random' => '0' ),
				'expected'            => array( 'block_random' => false ),
			),
		);

		foreach ( $test_cases as $case ) {
			acgd_test_reset_options();
			if ( null !== $case['option'] ) {
				acgd_test_set_option( ACGD_Hardening::OPTION, $case['option'] );
			}

			$this->assertSame( $case['expected'], ACGD_Hardening::get_settings(), $case['test_condition_name'] );
			$this->assertSame( $case['expected']['block_random'], ACGD_Hardening::is_enabled( 'block_random' ), $case['test_condition_name'] );
		}
	}

	/**
	 * Tests ACGD_Hardening::filter_enable_random_content_redirect(). / フィルタのテスト。
	 *
	 * @return void
	 */
	public function test_filter_enable_random_content_redirect() {
		$test_cases = array(
			array(
				'test_condition_name' => 'スイッチが既定（ON）で本体が true の場合 => false（止める）',
				'option'              => null,
				'enabled'             => true,
				'expected'            => false,
			),
			array(
				'test_condition_name' => 'スイッチが OFF で本体が true の場合 => true（本体どおり）',
				'option'              => array( 'block_random' => false ),
				'enabled'             => true,
				'expected'            => true,
			),
			array(
				'test_condition_name' => 'スイッチが OFF で他のプラグインが false にした場合 => false のまま（上書きしない）',
				'option'              => array( 'block_random' => false ),
				'enabled'             => false,
				'expected'            => false,
			),
		);

		foreach ( $test_cases as $case ) {
			acgd_test_reset_options();
			if ( null !== $case['option'] ) {
				acgd_test_set_option( ACGD_Hardening::OPTION, $case['option'] );
			}

			$this->assertSame( $case['expected'], ACGD_Hardening::filter_enable_random_content_redirect( $case['enabled'] ), $case['test_condition_name'] );
		}
	}

	/**
	 * Tests ACGD_Hardening::get_hooks(): the hook names and priorities that init() adds and remove_hooks() takes off.
	 * ACGD_Hardening::get_hooks() のテスト（init() が登録し remove_hooks() が外すフック名と優先度）。
	 *
	 * @return void
	 */
	public function test_get_hooks() {
		// Hook name => priority. / フック名 => 優先度。
		$hooks = array();
		foreach ( ACGD_Hardening::get_hooks() as $hook ) {
			$hooks[ $hook[0] ] = $hook[2];
		}

		$test_cases = array(
			array(
				'test_condition_name' => '/random/ を止めるフィルタ => 優先度 10',
				'hook'                => 'wp_enable_random_content_redirect',
				'expected'            => 10,
			),
			array(
				'test_condition_name' => 'wp_loaded での作り直し => 優先度 PHP_INT_MAX（他のプラグインがルールを足し終えた後）',
				'hook'                => 'wp_loaded',
				'expected'            => PHP_INT_MAX,
			),
			array(
				'test_condition_name' => 'init => 登録しない（本体が作り直しを wp_loaded へ先送りするだけのため）',
				'hook'                => 'init',
				'expected'            => null,
			),
			array(
				'test_condition_name' => 'タブの初回の保存 => 優先度 10',
				'hook'                => 'add_option_acgd_hardening',
				'expected'            => 10,
			),
			array(
				'test_condition_name' => 'タブの保存 => 優先度 10',
				'hook'                => 'update_option_acgd_hardening',
				'expected'            => 10,
			),
			array(
				'test_condition_name' => '停止フック => 含まない（停止の処理中に自分を外さないため）',
				'hook'                => 'deactivate_etbs-account-guard.php',
				'expected'            => null,
			),
			array(
				'test_condition_name' => '有効化フック => 含まない（停止時に外すフックの一覧ではないため）',
				'hook'                => 'activate_etbs-account-guard.php',
				'expected'            => null,
			),
		);

		foreach ( $test_cases as $case ) {
			$actual = array_key_exists( $case['hook'], $hooks ) ? $hooks[ $case['hook'] ] : null;
			$this->assertSame( $case['expected'], $actual, $case['test_condition_name'] );
		}
		$this->assertCount( 4, $hooks, 'フックは4つ（一覧に無いフックが増えていない）' );
	}

	/**
	 * Tests ACGD_Hardening::maybe_refresh_rewrite_rules(): the rewrite rules version is written only when the
	 * rules were really rebuilt, never before wp_loaded (where core only postpones the rebuild).
	 * ACGD_Hardening::maybe_refresh_rewrite_rules() のテスト。書き換えルール用の版数は、ルールを実際に作り直した
	 * ときにだけ書き、wp_loaded より前（本体が作り直しを先送りするだけの段階）では書かないこと。
	 *
	 * @return void
	 */
	public function test_maybe_refresh_rewrite_rules() {
		$saved_wp_version      = isset( $GLOBALS['wp_version'] ) ? $GLOBALS['wp_version'] : null;
		$GLOBALS['wp_version'] = '7.2';

		// Current versions with the switch on and off. / スイッチ ON・OFF のときの今の版数。
		$header = get_file_data( ACGD_PLUGIN_FILE, array( 'Version' => 'Version' ) );
		$this->assertNotSame( '', $header['Version'], '本体ファイルのヘッダから版数が読める（陽性対照）' );
		$version_on  = ACGD_Hardening::build_rewrite_version( $header['Version'], '7.2', true );
		$version_off = ACGD_Hardening::build_rewrite_version( $header['Version'], '7.2', false );

		$test_cases = array(
			array(
				'test_condition_name' => 'wp_loaded より前・版数なし（有効化・更新の直後） => 作り直しを頼まず、版数も書かない',
				'wp_loaded'           => false,
				'options'             => array( 'rewrite_rules' => 'old' ),
				'expected'            => array(
					'calls'         => array(),
					'version'       => null,
					'rewrite_rules' => 'old',
				),
			),
			array(
				'test_condition_name' => 'wp_loaded より前・スイッチを変えて保存（add_option_* / update_option_*） => 作り直しを頼まず、古い版数のまま',
				'wp_loaded'           => false,
				'options'             => array(
					'rewrite_rules'                  => 'old',
					'acgd_hardening'                 => array( 'block_random' => false ),
					'acgd_hardening_rewrite_version' => $version_on,
				),
				'expected'            => array(
					'calls'         => array(),
					'version'       => $version_on,
					'rewrite_rules' => 'old',
				),
			),
			array(
				'test_condition_name' => 'wp_loaded 以降・版数なし => その場で作り直し（.htaccess は書かない）、版数を書く',
				'wp_loaded'           => true,
				'options'             => array( 'rewrite_rules' => 'old' ),
				'expected'            => array(
					'calls'         => array( array( 'flush_rewrite_rules', false ), array( 'update_option', 'acgd_hardening_rewrite_version' ) ),
					'version'       => $version_on,
					'rewrite_rules' => 'rebuilt',
				),
			),
			array(
				'test_condition_name' => 'wp_loaded 以降・スイッチを OFF に変えた => 作り直し、OFF の版数を書く',
				'wp_loaded'           => true,
				'options'             => array(
					'rewrite_rules'                  => 'old',
					'acgd_hardening'                 => array( 'block_random' => false ),
					'acgd_hardening_rewrite_version' => $version_on,
				),
				'expected'            => array(
					'calls'         => array( array( 'flush_rewrite_rules', false ), array( 'update_option', 'acgd_hardening_rewrite_version' ) ),
					'version'       => $version_off,
					'rewrite_rules' => 'rebuilt',
				),
			),
			array(
				'test_condition_name' => 'wp_loaded 以降・版数が一致 => 何もしない',
				'wp_loaded'           => true,
				'options'             => array(
					'rewrite_rules'                  => 'old',
					'acgd_hardening_rewrite_version' => $version_on,
				),
				'expected'            => array(
					'calls'         => array(),
					'version'       => $version_on,
					'rewrite_rules' => 'old',
				),
			),
			array(
				'test_condition_name' => 'wp_loaded 以降・前の版のプラグインで作った版数 => 作り直し、今の版数を書く',
				'wp_loaded'           => true,
				'options'             => array(
					'rewrite_rules'                  => 'old',
					'acgd_hardening_rewrite_version' => '0.0.1|7.2|1',
				),
				'expected'            => array(
					'calls'         => array( array( 'flush_rewrite_rules', false ), array( 'update_option', 'acgd_hardening_rewrite_version' ) ),
					'version'       => $version_on,
					'rewrite_rules' => 'rebuilt',
				),
			),
		);

		foreach ( $test_cases as $case ) {
			acgd_test_reset_options();
			acgd_test_reset_hooks();
			foreach ( $case['options'] as $name => $value ) {
				acgd_test_set_option( $name, $value );
			}
			if ( $case['wp_loaded'] ) {
				$GLOBALS['acgd_test_did_actions']['wp_loaded'] = 1;
			}

			ACGD_Hardening::maybe_refresh_rewrite_rules();

			$this->assertSame( $case['expected']['calls'], $GLOBALS['acgd_test_calls'], $case['test_condition_name'] . '（呼び出し）' );
			$this->assertSame( $case['expected']['version'], get_option( ACGD_Hardening::REWRITE_VERSION_OPTION, null ), $case['test_condition_name'] . '（版数）' );
			$this->assertSame( $case['expected']['rewrite_rules'], get_option( 'rewrite_rules' ), $case['test_condition_name'] . '（書き換えルール）' );
		}

		// A request that ends before wp_loaded leaves the version stale, so the next request rebuilds the rules.
		// wp_loaded より前に終わったリクエストは版数を古いまま残すので、次のリクエストで作り直される。
		acgd_test_reset_options();
		acgd_test_reset_hooks();
		acgd_test_set_option( 'rewrite_rules', 'old' );
		ACGD_Hardening::maybe_refresh_rewrite_rules(); // Request 1: before wp_loaded, then it ends. / 1回目：wp_loaded より前、そこで終わる。
		$this->assertSame( array(), $GLOBALS['acgd_test_calls'], '1回目のリクエスト（wp_loaded より前）では何もしない' );
		$GLOBALS['acgd_test_did_actions']['wp_loaded'] = 1;
		ACGD_Hardening::maybe_refresh_rewrite_rules(); // Request 2: wp_loaded. / 2回目：wp_loaded。
		$this->assertSame( 'rebuilt', get_option( 'rewrite_rules' ), '2回目のリクエストの wp_loaded で作り直される' );
		$this->assertSame( $version_on, get_option( ACGD_Hardening::REWRITE_VERSION_OPTION ), '2回目のリクエストで版数が書かれる' );

		// Clean up the globals. / グローバルを戻す。
		acgd_test_reset_hooks();
		if ( null === $saved_wp_version ) {
			unset( $GLOBALS['wp_version'] );
		} else {
			$GLOBALS['wp_version'] = $saved_wp_version;
		}
	}

	/**
	 * Tests ACGD_Hardening::maybe_refresh_rewrite_rules() when the version matches but the saved rules have random
	 * rules: rebuilt only while the redirect is really off, only for rules whose query asks for random content, and
	 * only once when another plugin keeps adding such rules.
	 * 版数が一致していても保存済みのルールに random のルールがある場合の maybe_refresh_rewrite_rules() のテスト。
	 * 転送が実際に無効なときだけ、クエリでランダムな記事を求めるルールのときだけ作り直し、他のプラグインがそのような
	 * ルールを足し続けるときは1回だけ作り直すこと。
	 *
	 * @return void
	 */
	public function test_maybe_refresh_rewrite_rules_random_rules_back() {
		$saved_wp_version      = isset( $GLOBALS['wp_version'] ) ? $GLOBALS['wp_version'] : null;
		$GLOBALS['wp_version'] = '7.2';

		$header     = get_file_data( ACGD_PLUGIN_FILE, array( 'Version' => 'Version' ) );
		$version_on = ACGD_Hardening::build_rewrite_version( $header['Version'], '7.2', true );

		// Rules that WordPress 7.2 builds while the redirect is on (copied from a real site).
		// 転送が有効なときに 7.2 の本体が作るルール（実物のサイトから写した）。
		$core_random_rules = array(
			'random/?$'                => 'index.php?random=1',
			'random/author/([^/]+)/?$' => 'index.php?author_name=$matches[1]&random=1',
			'(.?.+?)(?:/([0-9]+))?/?$' => 'index.php?pagename=$matches[1]&page=$matches[2]',
		);

		// Rules that have the word "random" but do not ask for random content.
		// "random" という語を含むが、ランダムな記事を求めないルール。
		$unrelated_random_rules = array(
			'random/?$'                => 'index.php?post_type=demo_item',
			'random/([^/]+)/embed/?$'  => 'index.php?demo_item=$matches[1]&embed=true',
			'^random-news/?$'          => 'index.php?pagename=random-news',
			'^pick/?$'                 => 'index.php?category_name=random',
			'^find-random/?$'          => 'index.php?s=random=1',
			'(.?.+?)(?:/([0-9]+))?/?$' => 'index.php?pagename=$matches[1]&page=$matches[2]',
		);

		$flushed = array( array( 'flush_rewrite_rules', false ), array( 'update_option', 'acgd_hardening_rewrite_version' ) );

		$test_cases = array(
			array(
				'test_condition_name' => '版数が一致・ルールに random・転送が無効（フォルダを改名して戻した） => 作り直し、random 抜きの版数を書く',
				'redirect_enabled'    => false,
				'rules'               => $core_random_rules,
				'expected'            => array(
					'calls'   => $flushed,
					'version' => $version_on,
				),
			),
			array(
				'test_condition_name' => '版数が一致・ルールに random・転送が有効（他のプラグインが有効に戻した） => 何もしない',
				'redirect_enabled'    => true,
				'rules'               => $core_random_rules,
				'expected'            => array(
					'calls'   => array(),
					'version' => $version_on,
				),
			),
			array(
				'test_condition_name' => '版数が一致・"random" という語を含む無関係のルールだけ・転送が無効 => 何もしない',
				'redirect_enabled'    => false,
				'rules'               => $unrelated_random_rules,
				'expected'            => array(
					'calls'   => array(),
					'version' => $version_on,
				),
			),
			array(
				'test_condition_name' => '版数が一致・ルールが無い（基本のパーマリンク）・転送が無効 => 何もしない',
				'redirect_enabled'    => false,
				'rules'               => '',
				'expected'            => array(
					'calls'   => array(),
					'version' => $version_on,
				),
			),
		);

		foreach ( $test_cases as $case ) {
			acgd_test_reset_options();
			acgd_test_reset_hooks();
			acgd_test_set_option( 'rewrite_rules', $case['rules'] );
			acgd_test_set_option( ACGD_Hardening::REWRITE_VERSION_OPTION, $version_on );
			$GLOBALS['acgd_test_did_actions']['wp_loaded'] = 1;
			$GLOBALS['acgd_test_random_redirect_enabled']  = $case['redirect_enabled'];

			ACGD_Hardening::maybe_refresh_rewrite_rules();

			$this->assertSame( $case['expected']['calls'], $GLOBALS['acgd_test_calls'], $case['test_condition_name'] . '（呼び出し）' );
			$this->assertSame( $case['expected']['version'], get_option( ACGD_Hardening::REWRITE_VERSION_OPTION ), $case['test_condition_name'] . '（版数）' );
		}

		// Another plugin keeps adding a random rule: rebuilt once, then the rule is in the version and nothing more.
		// 他のプラグインが random のルールを足し続ける：1回作り直したら、そのルールは版数に入り、以後は何もしない。
		$kept_rules = array( '^lucky/?$' => 'index.php?random=1' );
		acgd_test_reset_options();
		acgd_test_reset_hooks();
		acgd_test_set_option( 'rewrite_rules', $kept_rules );
		acgd_test_set_option( ACGD_Hardening::REWRITE_VERSION_OPTION, $version_on );
		$GLOBALS['acgd_test_did_actions']['wp_loaded'] = 1;
		$GLOBALS['acgd_test_random_redirect_enabled']  = false;
		$GLOBALS['acgd_test_rebuilt_rules']            = $kept_rules;

		ACGD_Hardening::maybe_refresh_rewrite_rules(); // Request 1. / 1回目。
		$this->assertSame( $flushed, $GLOBALS['acgd_test_calls'], '足し続けるルール：1回目のリクエストで作り直す' );
		$this->assertSame(
			ACGD_Hardening::build_rewrite_version( $header['Version'], '7.2', true, ACGD_Hardening::get_random_rules_signature( $kept_rules ) ),
			get_option( ACGD_Hardening::REWRITE_VERSION_OPTION ),
			'足し続けるルール：作り直した後のルールの署名を版数に書く'
		);
		$GLOBALS['acgd_test_calls'] = array();
		ACGD_Hardening::maybe_refresh_rewrite_rules(); // Request 2. / 2回目。
		$this->assertSame( array(), $GLOBALS['acgd_test_calls'], '足し続けるルール：2回目のリクエストでは作り直さない（ループしない）' );

		// Clean up the globals. / グローバルを戻す。
		acgd_test_reset_hooks();
		if ( null === $saved_wp_version ) {
			unset( $GLOBALS['wp_version'] );
		} else {
			$GLOBALS['wp_version'] = $saved_wp_version;
		}
	}

	/**
	 * Tests ACGD_Hardening::get_random_rules_signature(): random rules are told by their query, not their regex.
	 * ACGD_Hardening::get_random_rules_signature() のテスト。random のルールは正規表現でなくクエリで見分けること。
	 *
	 * @return void
	 */
	public function test_get_random_rules_signature() {
		$test_cases = array(
			array(
				'test_condition_name' => 'ルールが配列でない（基本のパーマリンク・消した直後） => 空',
				'rules'               => '',
				'expected_empty'      => true,
			),
			array(
				'test_condition_name' => '空の配列 => 空',
				'rules'               => array(),
				'expected_empty'      => true,
			),
			array(
				'test_condition_name' => '本体の /random/ のルール（?random=1） => 署名あり',
				'rules'               => array( 'random/?$' => 'index.php?random=1' ),
				'expected_empty'      => false,
			),
			array(
				'test_condition_name' => '本体のアーカイブの random のルール（&random=1） => 署名あり',
				'rules'               => array( 'random/category/(.+?)/?$' => 'index.php?category_name=$matches[1]&random=1' ),
				'expected_empty'      => false,
			),
			array(
				'test_condition_name' => 'random のベースを変えたサイト（キーに random が無い） => 署名あり',
				'rules'               => array( 'surprise/?$' => 'index.php?random=1' ),
				'expected_empty'      => false,
			),
			array(
				'test_condition_name' => 'スラッグが random の投稿タイプ（キーにだけ random） => 空',
				'rules'               => array( 'random/([^/]+)(?:/([0-9]+))?/?$' => 'index.php?demo_item=$matches[1]&page=$matches[2]' ),
				'expected_empty'      => true,
			),
			array(
				'test_condition_name' => 'スラッグが random のカテゴリを指すルール（category_name=random） => 空',
				'rules'               => array( '^pick/?$' => 'index.php?category_name=random' ),
				'expected_empty'      => true,
			),
			array(
				'test_condition_name' => '値の中に "random=1" を含む別のクエリ変数（s=random=1） => 空',
				'rules'               => array( '^find-random/?$' => 'index.php?s=random=1' ),
				'expected_empty'      => true,
			),
			array(
				'test_condition_name' => 'random を照合結果から取るクエリ変数（random=$matches[1]） => 空',
				'rules'               => array( '^r/([^/]+)/?$' => 'index.php?random=$matches[1]' ),
				'expected_empty'      => true,
			),
			array(
				'test_condition_name' => '値が文字列でない（壊れたルール） => 空',
				'rules'               => array( 'random/?$' => array( 'random=1' ) ),
				'expected_empty'      => true,
			),
		);

		foreach ( $test_cases as $case ) {
			$this->assertSame( $case['expected_empty'], '' === ACGD_Hardening::get_random_rules_signature( $case['rules'] ), $case['test_condition_name'] );
		}

		// Different sets of random rules give different signatures; the other rules do not change it.
		// random のルールの組が違えば署名も違う。ほかのルールは署名を変えない。
		$one = array( 'random/?$' => 'index.php?random=1' );
		$two = array(
			'random/?$'                => 'index.php?random=1',
			'random/author/([^/]+)/?$' => 'index.php?author_name=$matches[1]&random=1',
		);
		$this->assertNotSame( ACGD_Hardening::get_random_rules_signature( $one ), ACGD_Hardening::get_random_rules_signature( $two ), 'random のルールの組が違う => 署名が違う' );
		$this->assertSame(
			ACGD_Hardening::get_random_rules_signature( $one ),
			ACGD_Hardening::get_random_rules_signature( $one + array( '(.?.+?)/?$' => 'index.php?pagename=$matches[1]' ) ),
			'ほかのルールが増えただけ => 署名は同じ'
		);
	}

	/**
	 * Tests ACGD_Hardening::on_activation(): the rewrite rules version is dropped (so the next wp_loaded rebuilds
	 * the rules) and nothing else is touched.
	 * ACGD_Hardening::on_activation() のテスト。書き換えルール用の版数を消し（次の wp_loaded で作り直させる）、
	 * ほかには触らないこと。
	 *
	 * @return void
	 */
	public function test_on_activation() {
		$settings = array( 'block_random' => false );
		$rules    = array( 'random/?$' => 'index.php?random=1' );

		$test_cases = array(
			array(
				'test_condition_name' => '停止フックを通らずに外れた後の再有効化（版数が残っている）場合 => 版数だけ消す',
				'options'             => array(
					'rewrite_rules'                  => $rules,
					'acgd_hardening_rewrite_version' => '1.4.0|7.2|1',
					'acgd_hardening'                 => $settings,
				),
				'expected'            => array(
					'rewrite_rules'  => $rules,
					'acgd_hardening' => $settings,
				),
			),
			array(
				'test_condition_name' => '版数が無い（初めての有効化）場合 => 何も変わらない',
				'options'             => array( 'rewrite_rules' => $rules ),
				'expected'            => array( 'rewrite_rules' => $rules ),
			),
		);

		foreach ( $test_cases as $case ) {
			acgd_test_reset_options();
			acgd_test_reset_hooks();
			ACGD_Hardening::init();
			foreach ( $case['options'] as $name => $value ) {
				acgd_test_set_option( $name, $value );
			}

			// Positive control: init() registers the activation hook. / 陽性対照：init() が有効化フックを登録する。
			$this->assertSame( 10, has_filter( 'activate_etbs-account-guard.php', array( 'ACGD_Hardening', 'on_activation' ) ), $case['test_condition_name'] . '（有効化フックが登録されている）' );

			ACGD_Hardening::on_activation();

			$this->assertSame( $case['expected'], $GLOBALS['acgd_test_options'], $case['test_condition_name'] . '（残るオプション）' );
		}
	}

	/**
	 * Tests ACGD_Hardening::on_deactivation(): the hooks added by init() are taken off before the options are
	 * deleted, so a later flush_rewrite_rules() in the same request cannot save the rules without /random/.
	 * ACGD_Hardening::on_deactivation() のテスト。init() が登録したフックをオプションを消す前に外し、
	 * 同じリクエストで後から flush_rewrite_rules() が呼ばれても /random/ 抜きのルールが保存されないこと。
	 *
	 * @return void
	 */
	public function test_on_deactivation() {
		$other_callback = 'acgd_test_other_plugin_callback';
		$settings       = array( 'block_random' => true );

		$test_cases = array(
			array(
				'test_condition_name' => 'ルールと版数が保存済みの場合 => フックを外し、ルールと版数を消す（設定は残す）',
				'options'             => array(
					'rewrite_rules'                  => array( 'random/?$' => 'index.php?random=1' ),
					'acgd_hardening_rewrite_version' => '1.4.0|7.2|1',
					'acgd_hardening'                 => $settings,
				),
				'other_callback'      => false,
				'expected'            => array(
					'options'        => array( 'acgd_hardening' => $settings ),
					'other_callback' => false,
				),
			),
			array(
				'test_condition_name' => '版数だけ保存済み（ルールは未生成）の場合 => フックを外し、版数を消す',
				'options'             => array(
					'acgd_hardening_rewrite_version' => '1.4.0|7.2|1',
				),
				'other_callback'      => false,
				'expected'            => array(
					'options'        => array(),
					'other_callback' => false,
				),
			),
			array(
				'test_condition_name' => '他のプラグインが同じフィルタに登録している場合 => そちらは外さない',
				'options'             => array(
					'rewrite_rules' => array( 'random/?$' => 'index.php?random=1' ),
				),
				'other_callback'      => true,
				'expected'            => array(
					'options'        => array(),
					'other_callback' => 10,
				),
			),
		);

		foreach ( $test_cases as $case ) {
			// Activate: init() registers the hooks. / 有効な状態：init() がフックを登録する。
			acgd_test_reset_options();
			acgd_test_reset_hooks();
			ACGD_Hardening::init();
			if ( $case['other_callback'] ) {
				add_filter( 'wp_enable_random_content_redirect', $other_callback );
			}
			foreach ( $case['options'] as $name => $value ) {
				acgd_test_set_option( $name, $value );
			}

			// Positive control: every hook is registered before deactivation. / 陽性対照：停止の前は全フックが登録されている。
			foreach ( ACGD_Hardening::get_hooks() as $hook ) {
				$this->assertSame( $hook[2], has_filter( $hook[0], $hook[1] ), $case['test_condition_name'] . '（停止前に ' . $hook[0] . ' が登録されている）' );
			}
			$this->assertSame( 10, has_filter( 'deactivate_etbs-account-guard.php', array( 'ACGD_Hardening', 'on_deactivation' ) ), $case['test_condition_name'] . '（停止フックが登録されている）' );

			// Deactivate. / 停止する。
			$GLOBALS['acgd_test_calls'] = array();
			ACGD_Hardening::on_deactivation();

			// No hook of this plugin is left, so a later flush cannot apply the filter or write the version back.
			// このプラグインのフックは残らない＝後からの flush でフィルタが効かず、版数も書き戻されない。
			foreach ( ACGD_Hardening::get_hooks() as $hook ) {
				$this->assertFalse( has_filter( $hook[0], $hook[1] ), $case['test_condition_name'] . '（' . $hook[0] . ' が外れている）' );
			}
			$this->assertSame( $case['expected']['other_callback'], has_filter( 'wp_enable_random_content_redirect', $other_callback ), $case['test_condition_name'] . '（他のプラグインのコールバック）' );
			$this->assertSame( $case['expected']['options'], $GLOBALS['acgd_test_options'], $case['test_condition_name'] . '（残るオプション）' );

			// The hooks are taken off before any option is deleted. / オプションを消すより前にフックを外す。
			$kinds = array_column( $GLOBALS['acgd_test_calls'], 0 );
			$this->assertLessThan(
				array_search( 'delete_option', $kinds, true ),
				max( array_keys( $kinds, 'remove_filter', true ) ),
				$case['test_condition_name'] . '（フックを外してからオプションを消す）'
			);
		}
	}

	/**
	 * Tests ACGD_Hardening::build_rewrite_version() and ::is_rewrite_version_stale().
	 * 書き換えルール用の版数の組み立てと比較のテスト。
	 *
	 * @return void
	 */
	public function test_rewrite_version() {
		$current = ACGD_Hardening::build_rewrite_version( '1.4.0', '7.2', true );
		$this->assertSame( '1.4.0|7.2|1', $current, '組み立て：EAG の版数・本体の版数・スイッチの順' );
		$this->assertSame( '1.4.0|7.2|0', ACGD_Hardening::build_rewrite_version( '1.4.0', '7.2', false ), '組み立て：スイッチ OFF は 0' );
		$this->assertSame( '1.4.0|7.2|1', ACGD_Hardening::build_rewrite_version( '1.4.0', '7.2', true, '' ), '組み立て：random のルールの署名が空なら足さない' );
		$this->assertSame( '1.4.0|7.2|1|abc', ACGD_Hardening::build_rewrite_version( '1.4.0', '7.2', true, 'abc' ), '組み立て：random のルールの署名があれば4つ目に足す' );

		$test_cases = array(
			array(
				'test_condition_name' => '保存値が無い（false）場合 => 作り直す',
				'saved'               => false,
				'expected'            => true,
			),
			array(
				'test_condition_name' => '保存値が同じ場合 => 作り直さない',
				'saved'               => '1.4.0|7.2|1',
				'expected'            => false,
			),
			array(
				'test_condition_name' => 'EAG を更新した場合 => 作り直す',
				'saved'               => '1.3.1|7.2|1',
				'expected'            => true,
			),
			array(
				'test_condition_name' => '本体を 7.2 へ更新した場合 => 作り直す',
				'saved'               => '1.4.0|7.1.5|1',
				'expected'            => true,
			),
			array(
				'test_condition_name' => 'スイッチを切り替えた場合 => 作り直す',
				'saved'               => '1.4.0|7.2|0',
				'expected'            => true,
			),
			array(
				'test_condition_name' => '保存値が配列に壊れている場合 => 作り直す',
				'saved'               => array( '1.4.0|7.2|1' ),
				'expected'            => true,
			),
			array(
				'test_condition_name' => '保存値が空文字の場合 => 作り直す',
				'saved'               => '',
				'expected'            => true,
			),
		);

		foreach ( $test_cases as $case ) {
			$this->assertSame( $case['expected'], ACGD_Hardening::is_rewrite_version_stale( $case['saved'], $current ), $case['test_condition_name'] );
		}
	}

	/**
	 * Tests ACGD_Hardening::is_local_host() and ::should_warn_environment().
	 * ローカルのホストの判定と、環境の警告を出すかの判定のテスト。
	 *
	 * @return void
	 */
	public function test_should_warn_environment() {
		$test_cases = array(
			array(
				'test_condition_name' => 'local で公開のホストの場合 => 警告する',
				'environment_type'    => 'local',
				'host'                => 'www.example.com',
				'expected'            => true,
			),
			array(
				'test_condition_name' => 'local で localhost の場合 => 警告しない',
				'environment_type'    => 'local',
				'host'                => 'localhost',
				'expected'            => false,
			),
			array(
				'test_condition_name' => 'local で 127.0.0.1 の場合 => 警告しない',
				'environment_type'    => 'local',
				'host'                => '127.0.0.1',
				'expected'            => false,
			),
			array(
				'test_condition_name' => 'local で [::1]（wp_parse_url() の形）の場合 => 警告しない',
				'environment_type'    => 'local',
				'host'                => '[::1]',
				'expected'            => false,
			),
			array(
				'test_condition_name' => 'local で *.local の場合 => 警告しない',
				'environment_type'    => 'local',
				'host'                => 'mysite.local',
				'expected'            => false,
			),
			array(
				'test_condition_name' => 'local で *.test（大文字）の場合 => 警告しない',
				'environment_type'    => 'local',
				'host'                => 'MySite.TEST',
				'expected'            => false,
			),
			array(
				'test_condition_name' => 'local で .local が途中にあるだけの場合 => 警告する',
				'environment_type'    => 'local',
				'host'                => 'www.local.example.com',
				'expected'            => true,
			),
			array(
				'test_condition_name' => 'local で "local"（ドットなし）だけの場合 => 警告する',
				'environment_type'    => 'local',
				'host'                => 'local',
				'expected'            => true,
			),
			array(
				'test_condition_name' => 'local で 127.0.0.2 の場合 => 警告する（一覧にない）',
				'environment_type'    => 'local',
				'host'                => '127.0.0.2',
				'expected'            => true,
			),
			array(
				'test_condition_name' => 'local でホストが読めない（null）場合 => 警告する',
				'environment_type'    => 'local',
				'host'                => null,
				'expected'            => true,
			),
			array(
				'test_condition_name' => 'production で公開のホストの場合 => 警告しない',
				'environment_type'    => 'production',
				'host'                => 'www.example.com',
				'expected'            => false,
			),
			array(
				'test_condition_name' => 'development で公開のホストの場合 => 警告しない',
				'environment_type'    => 'development',
				'host'                => 'www.example.com',
				'expected'            => false,
			),
			array(
				'test_condition_name' => 'staging で公開のホストの場合 => 警告しない',
				'environment_type'    => 'staging',
				'host'                => 'www.example.com',
				'expected'            => false,
			),
		);

		foreach ( $test_cases as $case ) {
			$this->assertSame( $case['expected'], ACGD_Hardening::should_warn_environment( $case['environment_type'], $case['host'] ), $case['test_condition_name'] );
		}
	}

	/**
	 * Tests ACGD_Settings::sanitize_hardening_settings(). / 「その他の強化」タブの sanitize のテスト。
	 *
	 * @return void
	 */
	public function test_sanitize_hardening_settings() {
		$test_cases = array(
			array(
				'test_condition_name' => 'チェックありで送られた場合 => ON',
				'input'               => array( 'block_random' => '1' ),
				'expected'            => array( 'block_random' => true ),
			),
			array(
				'test_condition_name' => 'チェックなし（キーが送られない）場合 => OFF',
				'input'               => array(),
				'expected'            => array( 'block_random' => false ),
			),
			array(
				'test_condition_name' => '配列でない値の場合 => OFF',
				'input'               => 'broken',
				'expected'            => array( 'block_random' => false ),
			),
			array(
				'test_condition_name' => '未知のキーが混ざった場合 => 未知のキーは捨てる',
				'input'               => array(
					'block_random' => '1',
					'unknown'      => '1',
				),
				'expected'            => array( 'block_random' => true ),
			),
			array(
				'test_condition_name' => '結果をもう一度通した場合（初回保存で add_option() がそうする）=> 変わらない',
				'input'               => array( 'block_random' => false ),
				'expected'            => array( 'block_random' => false ),
			),
		);

		foreach ( $test_cases as $case ) {
			$this->assertSame( $case['expected'], ACGD_Settings::sanitize_hardening_settings( $case['input'] ), $case['test_condition_name'] );
		}
	}
}
