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
				'test_condition_name' => 'init での作り直し => 優先度 PHP_INT_MAX（投稿タイプ・タクソノミーの後）',
				'hook'                => 'init',
				'expected'            => PHP_INT_MAX,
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
		);

		foreach ( $test_cases as $case ) {
			$actual = array_key_exists( $case['hook'], $hooks ) ? $hooks[ $case['hook'] ] : null;
			$this->assertSame( $case['expected'], $actual, $case['test_condition_name'] );
		}
		$this->assertCount( 4, $hooks, 'フックは4つ（一覧に無いフックが増えていない）' );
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
