<?php
/**
 * Uninstall routine. / アンインストール処理。
 *
 * Follows policy A (task-queue #108): delete temporary state and cron events this plugin scheduled;
 * keep content the user created and values the user set. The reason is the asymmetry of harm:
 * keeping leaves a few rows in the database, deleting cannot be undone.
 * 方針は案A（task-queue #108）。一時状態と自分が仕掛けた cron は消し、利用者が作ったコンテンツと
 * 利用者が設定した値は消さない。理由は害の非対称性で、残す害は DB に少量の行が残るだけだが、
 * 消す害は取り返しがつかない。
 *
 * Kept / 残すもの（利用者が作ったコンテンツ・設定した値）:
 * - `acgd_login_name_protection` … the switches of Login Name Protection, set by the user on the settings
 *   screen. Registered with register_setting() and saved by core's options.php, so it never shows up in an
 *   update_option() search. If the plugin is installed again, the user's choices (for example, author pages
 *   turned to 404, or an item turned off because it conflicted with the theme) come back as they were.
 *   「ログイン名の保護」のスイッチ。利用者が設定画面で設定した値。register_setting() で登録し、保存は本体の
 *   options.php が行うため、update_option() を検索しても現れない。入れ直したときに、利用者の選択
 *   （投稿者ページを 404 にした、テーマと衝突した項目を OFF にした、など）がそのまま戻る。
 * - `acgd_access_restriction` (1.1.0) … the per-role modes and the site-wide IP list of Access Restriction,
 *   set by the user on the Access Restriction settings tab. Same reasoning as above: values the user chose.
 *   （1.1.0）「アクセス制限」の権限ごとのモードとサイトの IP 一覧。利用者が「アクセス制限」タブで
 *   設定した値。上と同じ理由（利用者が選んだ値）で残す。
 * - `acgd_access_mode` and `acgd_user_ips` user meta (1.1.0) … one user's own mode and the IP addresses added
 *   for them, set by the user on that user's edit screen. Values the user set, per user; kept for the same
 *   reason.
 *   （1.1.0）ユーザーメタ `acgd_access_mode`・`acgd_user_ips`。ユーザー自身のモードと、そのユーザーに
 *   追加した IP アドレス。利用者がそのユーザーの編集画面で設定した、ユーザーごとの値。同じ理由で残す。
 * - `acgd_basic_id` and `acgd_basic_password_hash` user meta (1.1.0, BASIC authentication, issue #4) … one
 *   user's own BASIC authentication ID and password_hash(), set the same way and for the same reason as the
 *   two above: values the user set, per user.
 *   （1.1.0・BASIC 認証・issue #4）ユーザーメタ `acgd_basic_id`・`acgd_basic_password_hash`。
 *   ユーザー自身の BASIC 認証の ID と password_hash()。上の2つと同じ場所・同じ理由で設定される、
 *   利用者が設定した値。
 * - `acgd_two_step` (1.3.0, Two-Step Verification, option) … the per-role methods and the number of days a
 *   device is trusted, set by the user on the Two-Step Verification tab (docs/spec.md 7.14). Values the user
 *   chose; kept for the same reason as the settings above. Registered with register_setting(), so it never
 *   shows up in an update_option() search.
 *   （1.3.0・2段階認証・オプション）権限ごとの方式と、端末を信頼する日数。利用者が「2段階認証」タブで
 *   設定した値（docs/spec.md 7.14）。上の設定と同じ理由で残す。register_setting() で登録しているため、
 *   update_option() を検索しても現れない。
 * - `acgd_two_step_method` user meta (1.3.0) … one user's own method ('follow', 'none' or 'email'), set on
 *   that user's edit screen. A value the user set, per user; kept for the same reason.
 *   （1.3.0）ユーザーメタ `acgd_two_step_method`。ユーザー自身の方式（'follow'・'none'・'email'）。
 *   そのユーザーの編集画面で設定した、ユーザーごとの値。同じ理由で残す。
 *
 * Not touched / 触らないもの:
 * - The Two-Step Verification mark inside core's `session_tokens` user meta (1.3.0, docs/spec.md 7.6, 7.14)
 *   … a key this plugin adds to the information of a session that went through the second step. The meta
 *   itself belongs to WordPress core, which removes each session (and the mark with it) when the session
 *   expires or the user logs out; rewriting core's own meta here would risk damaging sessions for a key that
 *   does nothing once this plugin is gone.
 *   （1.3.0・docs/spec.md 7.6・7.14）本体のユーザーメタ `session_tokens` の中に付けた2段階認証の印。
 *   2段階目を通したセッションの情報に、このプラグインが足すキー。メタ自体は WordPress 本体のもので、
 *   セッションの期限切れやログアウトで本体がセッションごと（印ごと）消す。このプラグインが無くなれば
 *   何もしないキーのために本体のメタを書き換えると、セッションを壊すおそれがあるため触らない。
 *
 * Deleted / 消すもの（一時状態。例外として `acgd_hardening` の設定値も）:
 * - `external_updates-etbs-account-guard` (site option) … update check state left behind by
 *   plugin-update-checker, a library that a previous self-distributed build of this plugin bundled (the
 *   wordpress.org build does not; self-updaters are not allowed there). On a site upgraded from that build,
 *   this row can still be present even though nothing writes it anymore, so it is rebuilt by nothing and is
 *   pure leftover state. The name is the library's default for a plugin ('external_updates-' . slug in its
 *   UpdateChecker.php), and the library saved it with update_site_option(), so it is removed with
 *   delete_site_option().
 *   以前の自社配布版が同梱していたライブラリ plugin-update-checker が残した更新確認の状態
 *   （wordpress.org 版は同梱しない。独自の更新機構が認められていないため）。その版から入れ替えた
 *   サイトでは、もう何も書き込まない状態でこの行だけが残りうる。何によっても作り直されない、
 *   純粋な残骸。名前はライブラリがプラグインに付ける既定の名前（UpdateChecker.php の
 *   'external_updates-' . スラッグ）で、ライブラリは update_site_option() で保存していたため、
 *   delete_site_option() で消す。
 * - `puc_manual_check_errors-etbs-account-guard` (site transient) … the same previous self-distributed
 *   build's manual update check errors, kept for 60 seconds by the library (Plugin/Ui.php) and possibly still
 *   present right after the switch. Removed so that nothing of the library is left behind.
 *   同じく以前の自社配布版が同梱していたライブラリが残した、手動の更新確認のエラー。ライブラリの仕様で
 *   60秒だけ保持される（Plugin/Ui.php）ため、切り替え直後にはまだ残っている可能性がある。ライブラリの
 *   ものを何も残さないために消す。
 * - `puc_cron_check_updates-etbs-account-guard` (site-wide cron event, one occurrence, no arguments) … the
 *   same previous self-distributed build's plugin-update-checker scheduled this itself
 *   (Puc/v5p5/Scheduler.php: `$this->cronHook = $this->updateChecker->getUniqueName('cron_check_updates')`,
 *   which becomes `'puc_' . $baseTag . '-' . $slug`; the slug `'etbs-account-guard'` was passed explicitly
 *   in the old `inc/update-checker.php`). The library only ever cleared this cron itself on deactivation
 *   (`register_deactivation_hook()` in Puc/v5p5/Plugin/UpdateChecker.php calling `Scheduler::
 *   removeUpdaterCron()`); that code is gone from this wordpress.org build, and a site that moved straight
 *   from the self-distributed build to this one without an intervening deactivate/activate cycle (for
 *   example, a plain file swap while the plugin stayed active) never ran that hook, so the event would
 *   otherwise keep firing forever with no code left anywhere that recognizes it. The primary cleanup for a
 *   site that keeps using this build is acgd_clear_legacy_puc_cron(), hooked to admin_init in inc/func.php:
 *   it fires the first time such a site's administrator opens wp-admin, well before that site is ever
 *   uninstalled. Removed here too, with `wp_clear_scheduled_hook()`, as a backstop for the case that function
 *   cannot reach — a site uninstalled without an admin ever opening wp-admin on this build (for example, one
 *   deleted right after the file swap) — and, incidentally, the same one-shot cleanup as the two leftovers
 *   above for a site that is uninstalled normally.
 *   `puc_cron_check_updates-etbs-account-guard`（サイト全体の cron イベント・1件・引数なし）。同じく
 *   以前の自社配布版の plugin-update-checker 自身が仕掛けたもの（Puc/v5p5/Scheduler.php の
 *   `$this->cronHook = $this->updateChecker->getUniqueName('cron_check_updates')` で、これは
 *   `'puc_' . $baseTag . '-' . $slug` になる。スラッグ `'etbs-account-guard'` は旧 inc/update-checker.php
 *   で明示的に渡していた）。ライブラリがこの cron を消していたのは無効化のときだけ
 *   （Puc/v5p5/Plugin/UpdateChecker.php の `register_deactivation_hook()` が `Scheduler::
 *   removeUpdaterCron()` を呼ぶ形）で、そのコードはこの wordpress.org 版には無い。自社配布版から
 *   この版へ、無効化・有効化を挟まずに移行したサイト（例：有効なままファイルだけ入れ替えた場合）では
 *   このフックが一度も走らないため、放っておくとこのイベント名を知るコードがどこにも無いまま、
 *   永久に空振りし続ける。この版を使い続けるサイトに対する本来の掃除は、inc/func.php の admin_init に
 *   掛けた acgd_clear_legacy_puc_cron() で、そのサイトの管理者が最初に wp-admin を開いた時点で、
 *   アンインストールされるよりずっと前に走る。ここでも `wp_clear_scheduled_hook()` で消しているのは、
 *   その関数が届かない場合（この版で一度も wp-admin を開かないままアンインストールされたサイト。
 *   例えばファイル入れ替え直後に削除された場合）の保険であり、通常どおりアンインストールされる
 *   サイトにとっては、上の2つの残骸と同じ一度きりの掃除でもある。
 * - `acgd_access_denial_log` (1.1.0, option) … the denial log (docs/spec.md 5.4), rebuilt from scratch as
 *   denials happen again after reinstalling; nothing here can be reproduced from a past state, but it also
 *   documents nothing the user configured, only what this plugin itself recorded.
 *   （1.1.0・オプション）拒否の記録（docs/spec.md 5.4）。入れ直した後、拒否が起きるたびにまた作られる。
 *   利用者が設定したものではなく、このプラグイン自身が記録した一時的な履歴のため消す。
 * - `acgd_access_restriction_fault` (1.1.0, option) … a recorded fault of Access Restriction (docs/spec.md
 *   5.5), cleared automatically once the settings are saved successfully; nothing to keep across a reinstall.
 *   （1.1.0・オプション）アクセス制限の故障の記録（docs/spec.md 5.5）。設定の保存に成功すると自動で消える
 *   一時状態で、入れ直す間に残す意味が無い。
 * - `acgd_basic_diagnosis` (1.1.0, BASIC authentication, issue #4, option) … the saved result of the receive
 *   diagnosis (docs/spec.md 5.3): whether the server passes the BASIC authentication header through to PHP.
 *   Rebuilt the next time the diagnosis is run, and documents nothing the user configured, only what this
 *   plugin itself measured; nothing to keep across a reinstall.
 *   （1.1.0・BASIC 認証・issue #4・オプション）保存済みの受信診断（docs/spec.md 5.3）の結果。
 *   サーバーが BASIC 認証のヘッダーを PHP まで通すかどうか。次に診断を実行すれば作り直され、
 *   利用者が設定したものではなくこのプラグイン自身が測った結果のため、入れ直す間に残す意味が無い。
 * - `acgd_basic_id_count` (1.1.0, BASIC authentication, issue #4, option) … a cached count of how many users
 *   currently have a non-empty BASIC authentication ID (ACGD_Access_Restriction::BASIC_ID_COUNT_OPTION;
 *   security review, 2026-09-11), kept only so the per-request BASIC authentication check can skip a
 *   get_users() query on sites where nobody uses it. Rebuilt from the real per-user meta the next time anyone
 *   is saved into or out of BASIC mode; documents nothing the user configured, only a derived tally.
 *   （1.1.0・BASIC 認証・issue #4・オプション）BASIC 認証の ID を現在いくつのユーザーが持っているかの
 *   キャッシュ（ACGD_Access_Restriction::BASIC_ID_COUNT_OPTION。セキュリティレビュー、2026-09-11）。
 *   リクエストごとの BASIC 認証判定が、誰も使っていないサイトで get_users() クエリを省けるようにする
 *   ためだけに持つ。誰かが BASIC モードに/から保存されるたびに、実際のユーザーメタから作り直される
 *   派生的な集計であり、利用者が設定したものではない。
 * - `acgd_basic_confirmed_count` (1.1.0, BASIC authentication, issue #9, option) … a cached count of how many
 *   admins currently hold a live "Verify" confirmation (ACGD_Basic_Auth::CONFIRMED_COUNT_OPTION; code review,
 *   Low), kept only so the per-request check for one can skip a get_transient() query on sites where nobody
 *   has confirmed anything. Rebuilt from real confirmations the next time anyone confirms or saves; documents
 *   nothing the user configured, only a derived tally — same shape as acgd_basic_id_count above.
 *   （1.1.0・BASIC 認証・issue #9・オプション）現在「確認」を生きたまま持つ管理者の人数のキャッシュ
 *   （ACGD_Basic_Auth::CONFIRMED_COUNT_OPTION。コードレビュー・Low）。リクエストごとの確認済みチェックが、
 *   誰も確認していないサイトで get_transient() クエリを省けるようにするためだけに持つ。誰かが確認する・
 *   保存するたびに実際の確認の有無から作り直される派生的な集計であり、利用者が設定したものではない
 *   （上の acgd_basic_id_count と同じ性質）。
 * - Rows whose name starts with `acgd_2s_` (1.3.0, Two-Step Verification, options) … login attempts, their
 *   wrong-code counters, the per-user send records and the receive check marks (docs/spec.md 7.2). Each lives
 *   for minutes to an hour, is judged by the times inside it, and is rebuilt by the next sign-in; nothing a
 *   user configured. The names contain hashes and user IDs, so they are removed with one LIKE whose `_` is
 *   escaped with $wpdb->esc_like() (otherwise `_` matches any character).
 *   （1.3.0・2段階認証・オプション）名前が `acgd_2s_` で始まる行。ログインの試行・その誤りの回数・
 *   ユーザーごとの送信の記録・受信確認の印（docs/spec.md 7.2）。どれも数分〜1時間の寿命で、中身の時刻で
 *   判定し、次のログインで作り直される。利用者が設定したものではない。名前にハッシュやユーザー ID を
 *   含むので、`_` を $wpdb->esc_like() で逃がした LIKE の1回で消す（逃がさないと `_` は任意の1文字になる）。
 * - `acgd_hardening` (1.4.0, Hardening, option) … the switch that stops the random post address of WordPress
 *   7.2 (`/random/`), set by the user on the Hardening tab. **An exception to policy A**: it is a value the user
 *   set, yet it is deleted, by the decision of issue #41 (docs/spec.md 3.6 and 8). Installing the plugin again
 *   starts from the default (stopped), which is the protected side, so losing it does no harm beyond one more
 *   click for a site that had turned it off. Registered with register_setting(), so it never shows up in an
 *   update_option() search.
 *   （1.4.0・その他の強化・オプション）WordPress 7.2 のランダムな記事のアドレス（`/random/`）を止める
 *   スイッチ。利用者が「その他の強化」タブで設定した値。**案Aの例外**で、利用者が設定した値だが、issue #41 の
 *   決定により消す（docs/spec.md 3.6・8）。入れ直すと既定（止める）＝塞がる側から始まるので、消す害は
 *   OFF にしていたサイトがもう一度切り替える手間だけ。register_setting() で登録しているため、
 *   update_option() を検索しても現れない。
 * - `acgd_hardening_rewrite_version` (1.4.0, Hardening, option) … what the saved rewrite rules were built for
 *   (this plugin's version, the WordPress version and the switch above). An internal record, rebuilt on the
 *   first request after installing again; nothing a user configured.
 *   （1.4.0・その他の強化・オプション）保存済みの書き換えルールが何に合わせて作られたか（このプラグインの
 *   版数・本体の版数・上のスイッチ）。内部の記録で、入れ直した後の最初のリクエストで作り直される。
 *   利用者が設定したものではない。
 * - `acgd_trusted_devices` user meta (1.3.0, docs/spec.md 7.8) … trusted devices: a temporary state with its
 *   own expiry; deleting it only means entering a code once more.
 *   （1.3.0・docs/spec.md 7.8）ユーザーメタ `acgd_trusted_devices`。信頼した端末。期限付きの一時状態で、
 *   消しても害はコードをもう一度入力するだけ。
 * - `acgd_two_step_fault` (1.3.0, option) … the fault record of Two-Step Verification (docs/spec.md 7.11),
 *   cleared by a successful save of its tab; nothing to keep across a reinstall.
 *   （1.3.0・オプション）2段階認証の故障の記録（docs/spec.md 7.11）。タブの保存に成功すると消える
 *   一時状態で、入れ直す間に残す意味が無い。
 * - The "resubmit" transients of Two-Step Verification (1.3.0, `acgd_two_step_resubmit_` and
 *   `acgd_two_step_user_resubmit_`) are, like those of 1.1.0 below, not deleted here: they have no fixed key,
 *   are deleted when read, and expire after one minute on their own.
 *   （1.3.0）2段階認証の「再表示用」の transient（`acgd_two_step_resubmit_`・`acgd_two_step_user_resubmit_`）は、
 *   下の 1.1.0 のものと同じく、ここでは消さない。固定のキーが無く、読んだ時点で消え、1分で自然に消える。
 * - Several transients exist in 1.1.0 that are not deleted here, on purpose: the "resubmit" transients
 *   (ACGD_Settings::RESUBMIT_TRANSIENT_PREFIX 'acgd_access_resubmit_' and
 *   ACGD_User_Access::RESUBMIT_TRANSIENT_PREFIX 'acgd_user_resubmit_'), which briefly hold a rejected
 *   Access Restriction tab or user-edit-screen submission so the form can be redisplayed with what was
 *   typed (see the classes for why); and, for BASIC authentication (issue #4), the "Verify" round trip's own
 *   transients (ACGD_Basic_Auth::PENDING_TRANSIENT_PREFIX 'acgd_basic_pending_' and
 *   ::VERIFIED_TRANSIENT_PREFIX 'acgd_basic_verified_', both keyed by the confirming admin's user ID) and
 *   the receive diagnosis's one-time probe token (ACGD_Basic_Auth::DIAG_TOKEN_PREFIX 'acgd_basic_diag_token_',
 *   keyed by a random value generated for that one loopback request). None of these has a single fixed key a
 *   delete_transient() call here could remove; each is already deleted the moment it is used (at most once),
 *   with a short TTL as a backstop (RESUBMIT_TTL / ACGD_Basic_Auth::VERIFY_TTL: 5 minutes; the diagnosis
 *   token: 60 seconds), so any left over from an interrupted request are gone on their own regardless of
 *   uninstalling. This is exactly the temporary state that policy A already covers (3.6); it needs no
 *   explicit action here. Neither 1.0.0 nor any later version of this plugin's own code has ever scheduled a
 *   table or a cron event of its own; the only cron event removed above
 *   (`puc_cron_check_updates-etbs-account-guard`) is not this plugin's, but a leftover of a previous
 *   self-distributed build's bundled library, as described above.
 *   1.1.0 には、ここでは意図的に消していない transient が複数ある。「再表示用」の transient
 *   （ACGD_Settings::RESUBMIT_TRANSIENT_PREFIX 'acgd_access_resubmit_' と
 *   ACGD_User_Access::RESUBMIT_TRANSIENT_PREFIX 'acgd_user_resubmit_'）で、「アクセス制限」タブや
 *   ユーザー編集画面の送信が拒否されたとき、入力した内容でフォームを出し直すために一時的に持つ
 *   （理由は各クラスを参照）。加えて、BASIC 認証（issue #4）の「確認」の往復自身が持つ transient
 *   （ACGD_Basic_Auth::PENDING_TRANSIENT_PREFIX 'acgd_basic_pending_' と
 *   ::VERIFIED_TRANSIENT_PREFIX 'acgd_basic_verified_'。どちらも確認した管理者のユーザー ID で分ける）と、
 *   受信の診断の使い捨てトークン（ACGD_Basic_Auth::DIAG_TOKEN_PREFIX 'acgd_basic_diag_token_'。
 *   その1回のループバックリクエストのために生成した乱数で分ける）。どれも固定のキーが無いため、
 *   ここで delete_transient() を1回呼んで消せる形ではない。また、それぞれ使われた時点（最大でも1回）で
 *   既に消えており、保険として短い TTL（RESUBMIT_TTL・ACGD_Basic_Auth::VERIFY_TTL は5分、診断トークンは
 *   60秒）を持つため、途中で終わったリクエストの残りがあっても、アンインストールの有無にかかわらず
 *   自然に消える。これはまさに案A（3.6）がすでに扱う一時状態であり、ここでの明示的な対応は不要。
 *   1.0.0 以降、このプラグイン自身のコードが独自のテーブルや cron を仕掛けたことは一度も無い。上で
 *   消している唯一の cron イベント（`puc_cron_check_updates-etbs-account-guard`）は、このプラグイン
 *   自身のものではなく、上述のとおり以前の自社配布版が同梱していたライブラリの残骸。
 *
 * @package etbs-account-guard
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Temporary state left behind by a previous self-distributed build's bundled plugin-update-checker;
// see the docblock above. The cron event is also cleared earlier by acgd_clear_legacy_puc_cron()
// (inc/func.php, admin_init) on any site that keeps using this build; the call here is a backstop.
// 以前の自社配布版が同梱していた plugin-update-checker が残した一時状態（上の docblock を参照）。
// cron イベントは、この版を使い続けるサイトでは acgd_clear_legacy_puc_cron()（inc/func.php・
// admin_init）がもっと早くに消している。ここでの呼び出しは保険。
delete_site_option( 'external_updates-etbs-account-guard' );
delete_site_transient( 'puc_manual_check_errors-etbs-account-guard' );
wp_clear_scheduled_hook( 'puc_cron_check_updates-etbs-account-guard' );

// Access Restriction's own temporary state (1.1.0); see the docblock above.
// アクセス制限自身の一時状態（1.1.0。上の docblock を参照）。
delete_option( 'acgd_access_denial_log' );
delete_option( 'acgd_access_restriction_fault' );

// BASIC authentication's own temporary state (1.1.0, issue #4); see the docblock above.
// BASIC 認証自身の一時状態（1.1.0・issue #4。上の docblock を参照）。
delete_option( 'acgd_basic_diagnosis' );
delete_option( 'acgd_basic_id_count' );
delete_option( 'acgd_basic_confirmed_count' );

// Two-Step Verification's own temporary state (1.3.0, docs/spec.md 7.14); see the docblock above.
// esc_like() escapes the `_` of the prefix, which LIKE would otherwise treat as "any one character".
// 2段階認証自身の一時状態（1.3.0・docs/spec.md 7.14。上の docblock を参照）。esc_like() で接頭辞の `_` を
// 逃がす。逃がさないと LIKE はそれを「任意の1文字」として扱う。
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- These rows are only ever written with $wpdb (never through the Options API), so no option cache holds them.
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'acgd_2s_' ) . '%' ) );
delete_metadata( 'user', 0, 'acgd_trusted_devices', '', true );
delete_option( 'acgd_two_step_fault' );

// Hardening (1.4.0, docs/spec.md 8): the switch (an exception to policy A, by issue #41) and the rewrite rules
// version; see the docblock above.
// その他の強化（1.4.0・docs/spec.md 8）：スイッチ（issue #41 の決定による案Aの例外）と書き換えルール用の版数。
// 上の docblock を参照。
delete_option( 'acgd_hardening' );
delete_option( 'acgd_hardening_rewrite_version' );
