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
			'dashboard'        => array( true, '/var/www/wp-admin/index.php', false, true ),
			'plugin page'      => array( true, '/var/www/wp-admin/admin.php', false, true ),
			'options.php'      => array( true, '/var/www/wp-admin/options.php', false, true ),
			'async-upload'     => array( true, '/var/www/wp-admin/async-upload.php', false, true ),
			'no script name'   => array( true, '', false, true ),
			'admin-ajax'       => array( true, '/var/www/wp-admin/admin-ajax.php', false, false ),
			'admin-post'       => array( true, '/var/www/wp-admin/admin-post.php', false, false ),
			'WP-CLI'           => array( true, '/usr/local/bin/wp', true, false ),
			'front end'        => array( false, '/var/www/index.php', false, false ),
		);
	}

	/**
	 * Only admin screens count. / 画面表示だけが対象。
	 *
	 * @dataProvider requests
	 *
	 * @param bool   $is_admin is_admin().
	 * @param string $script   Script path. / スクリプトのパス。
	 * @param bool   $is_cli   Whether WP-CLI is running. / WP-CLI の実行か。
	 * @param bool   $expected Expected result. / 期待する結果。
	 */
	public function test_is_admin_screen( $is_admin, $script, $is_cli, $expected ) {
		$this->assertSame( $expected, ACGD_Access_Restriction::is_admin_screen( $is_admin, $script, $is_cli ) );
	}

	/**
	 * Only the comment submission file is matched. / コメント投稿のファイルだけが当たる。
	 */
	public function test_is_comment_post_script() {
		$this->assertTrue( ACGD_Access_Restriction::is_comment_post_script( '/var/www/wp-comments-post.php' ) );
		$this->assertTrue( ACGD_Access_Restriction::is_comment_post_script( '/var/www/WP-COMMENTS-POST.PHP' ) );
		$this->assertFalse( ACGD_Access_Restriction::is_comment_post_script( '/var/www/index.php' ) );
		$this->assertFalse( ACGD_Access_Restriction::is_comment_post_script( '' ) );
	}
}
