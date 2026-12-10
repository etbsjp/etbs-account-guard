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
