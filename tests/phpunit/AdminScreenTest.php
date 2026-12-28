<?php
/**
 * Tests of ACGD_Access_Restriction::is_admin_screen() (docs/spec.md 5.2).
 * ACGD_Access_Restriction::is_admin_screen() のテスト（docs/spec.md 5.2）。
 *
 * @package etbs-account-guard
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/inc/class-acgd-access-restriction.php';

/**
 * Which requests are moved to the login screen after a session is discarded.
 * セッションを破棄した後、どのリクエストをログイン画面へ移すか。
 */
class AdminScreenTest extends TestCase {

	/**
	 * Requests and whether each is an admin screen. / リクエストと、管理画面の画面表示かどうか。
	 *
	 * @return array[]
	 */
	public function requests() {
		return array(
			'dashboard'        => array( true, '/var/www/wp-admin/index.php', true ),
			'plugin page'      => array( true, '/var/www/wp-admin/admin.php', true ),
			'options.php'      => array( true, '/var/www/wp-admin/options.php', true ),
			'async-upload'     => array( true, '/var/www/wp-admin/async-upload.php', true ),
			'no script name'   => array( true, '', true ),
			'admin-ajax'       => array( true, '/var/www/wp-admin/admin-ajax.php', false ),
			'admin-post'       => array( true, '/var/www/wp-admin/admin-post.php', false ),
			'front end'        => array( false, '/var/www/index.php', false ),
		);
	}

	/**
	 * Only admin screens count. / 画面表示だけが対象。
	 *
	 * @dataProvider requests
	 *
	 * @param bool   $is_admin is_admin().
	 * @param string $script   Script path. / スクリプトのパス。
	 * @param bool   $expected Expected result. / 期待する結果。
	 */
	public function test_is_admin_screen( $is_admin, $script, $expected ) {
		$this->assertSame( $expected, ACGD_Access_Restriction::is_admin_screen( $is_admin, $script ) );
	}
}
