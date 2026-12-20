# 検証手順

## 2026-12-20 v5.0.1 PHP Apacheモジュール脆弱性対応

PHP公式の[2026年12月17日セキュリティリリース](https://www.php.net/news/2026-12-17-1/php-8-2-37-php-8-3-38-php-8-4-29-php-8-5-14-and-php-8-6-1-released)と、Apacheモジュールの[CVE-2026-151113](https://github.com/php/php-src/security/advisories/GHSA-6mvj-rw88-vq2q)／[CVE-2026-150630](https://github.com/php/php-src/security/advisories/GHSA-q3c8-9r63-7m6r)を確認した。影響するPHP 8.2.36、8.3.37、8.4.28、8.5.13、8.6.0を拒否し、PHP 8.2.37／8.3.38／8.4.29／8.5.14／8.6.1以降を許可するよう、Composer条件、共通の実行環境ポリシー、CI、公開前検査、Docker、利用者向け手順を更新した。PHP 8.6.0を将来版として誤って許可しない回帰テストを追加した。

公式Windows版PHP 8.5.14 NTS x64を一時領域へ取得し、公式SHA-256 `4cebe0d74f4945e2713062466d5d7cd32c50868ea38bc5606fe95360d582d8ae` と照合した。SHA-384を照合したComposer installerからComposer 2.11.4を取得し、このPHPで `composer install`、`composer check-platform`、`composer validate --no-check-publish`、`composer lint`、`composer analyse`、`composer test`、Git管理対象のPHP構文検査、`composer audit` を実行して成功した。PHPStanを2.3.7から2.4.0へ互換範囲内で更新し、直接依存の更新残りがないことを確認した。

公式Bun 1.5.0 Windows x64を一時領域へ取得し、GitHub ReleasesのSHA-256 `a0d14cdac6a3b97cb232fa0786fd371f2634241067e3e6b7f0ed73dcb3054511` と照合した。`npm update --package-lock-only --ignore-scripts` で互換範囲の@playwright/test、@types/node、Viteを更新した。クリーン導入後にBun native lint、CRLFを維持するformat check、型検査、Vite build、隔離プロセス4件、REST 50リクエスト、実Chromeの編集・差し替えUIテスト、`npm audit`を実行して成功した。npmの直接依存に更新残り・既知脆弱性はない。

Docker Desktopで `docker build -t enhandiy-test ./infrastructure/docker/` を実行し、`php:8.5.14-apache` からのビルドに成功した。完成イメージでPHP 8.5.14、pdo、pdo_sqlite、sqlite3、mbstring、opensslを確認し、マウントした配布対象で `check-php-compatibility.php` が成功した。共有設定とパンくずにHTML形式の攻撃文字列を渡す実Chrome回帰を追加し、DOM注入・イベント実行が起きないことを確認した。actionlint 1.7.12で変更したCIを含む全workflowを構文検査し、エラーはなかった。既存のpre-release／release workflowにはShellCheckのinfo・warningが出るが、今回のPHP版更新箇所には該当しない。更新したMarkdownはmarkdownlintで成功した。

稼働中の設定、DB、保存ファイル、認証情報は変更していない。mainの `d215475` に対する[CI](https://github.com/roflsunriz/Enhandiy/actions/runs/50593870445)、[公開前検査](https://github.com/roflsunriz/Enhandiy/actions/runs/50593870461)、[CodeQL](https://github.com/roflsunriz/Enhandiy/actions/runs/50593870407)が成功し、CodeQLの未解決アラートは0件になった。同じcommitのタグ `v5.0.1` から[正式Release](https://github.com/roflsunriz/Enhandiy/releases/tag/v5.0.1)を公開した。[公開workflow](https://github.com/roflsunriz/Enhandiy/actions/runs/50594075402)の成功後にZIPとTAR.GZをダウンロードし、公開assetのSHA-256（ZIP: `fb07df39d5da0ee155fc486b6a4b6c343658c08ca263d284798145e32ab0fd1f`、TAR.GZ: `173a16f95b4ec1ed94e8c80adf5ed5b75f67262826817a373ac6f4cc5046359d`）と一致することを確認した。ZIPには新しいPHPポリシー・構文検査スクリプトと設定テンプレートが含まれ、`backend/config/config.php`、`.env`、`node_modules` は含まれない。展開した配布物だけでPHP実行環境ポリシーの回帰テストも成功した。

2026-12-20に5chソフトウェア板のNicoCache27スレ（`software/1769353155`）へ、v5.0.1のPHP Apacheモジュール脆弱性対応、対象PHP版、更新後のWebワーカー再起動、正式Release URLを告知した。投稿後のスレッド取得で `>>108` として本文とRelease URLが反映されたことを確認した。

## 2026-12-20: TypeScript 7.1・Bun 1.5への移行

- frontendでnpmの固定インストール後、Bun 1.5.0とTypeScript 7.1.2によるnative lint／format、型検査、build、4件のプロセス検査、50件のREST検査、実Chrome UI回帰、npm auditを実行して成功した。
- PHP全体のComposer検査、Docker再ビルド、稼働環境の更新・公開は今回実施していない。

## 2026-12-04 v5.0.0 ポスト量子暗号への移行

WindowsのPHP 8.5.13（64ビット、ZTS）、OpenSSL 3.5.9、Composer 2.11.3、Node.js 24.23.0で検証した。Node.jsは公式配布元のSHA-256と照合し、隔離UIテストのブラウザにはChromium系のMicrosoft Edgeを使用した。稼働中のユーザー設定・DB・保存ファイルは使用していない。

- `php infrastructure/scripts/test-pq-encryption.php` が成功した。ML-KEM-768封筒の往復、毎回異なる暗号文、誤鍵の拒否、改ざん検知、旧AES-GCM／ECBの読み取り、共有トークン（新HMAC・旧SHA-256・旧ECB）、`uploaded` 2件と `tus_uploads` 3列の自動移行、移行の冪等性を確認した。
- 一時DBに旧GCM値と旧ECB値を投入して `AppInitializer` を再実行し、5件すべてが `enhandiy:pq:1:` 形式へ変わり、`app_meta.pq_encryption_migration_v1` が `complete` になることを確認した。再実行しても値は変化しなかった。
- 一時設定で `php infrastructure/scripts/check-pq-encryption.php --migrate` と通常実行を行い、対象件数・旧形式件数・復号失敗件数・移行フラグを秘密値なしで表示し、終了コード0になることを確認した。
- `composer validate --no-check-publish`、`composer check-platform`、`composer lint`、`composer analyse`、`composer test`、`composer audit` が成功した。`composer test` は既存のブラウザタイトル、フォルダ件数、バージョン、アップロードフォームと新規ポスト量子暗号テストをすべて通過した。
- `npm ci`、`npm run lint`、`npm run type-check`、`npm run build`、`npm audit`、`npm run test:isolated` が成功した。隔離テストはREST 50リクエストと、実Chromiumでの差し替え／コメント編集、タブ、キャンセル、再表示、入力検証を確認した。ビルド後の配布アセットに内容差分はなかった。
- markdownlintでREADME、CHANGELOG、変更したdocs、`how-to-update.md`、`findings.md`、`verification.md`、`SECURITY.md` を検査し、エラー0件だった。actionlintでも変更した公開workflowを含む全workflowが成功した。
- mainの `a0215bf` に対する[CI](https://github.com/roflsunriz/Enhandiy/actions/runs/47173143929)と[公開前検査](https://github.com/roflsunriz/Enhandiy/actions/runs/47173144067)が成功した。CIのDockerビルドを含む全ジョブが成功している。
- タグ `v5.0.0` の[公開workflow](https://github.com/roflsunriz/Enhandiy/actions/runs/47173712690)が成功し、[正式Release](https://github.com/roflsunriz/Enhandiy/releases/tag/v5.0.0)を公開した。ZIPとTAR.GZのサイズをAPIで確認し、ZIPをダウンロードして同梱の `backend/lib/pqcrypto-compat`、`pq-crypto.php`、移行・テストスクリプトが含まれ、`backend/config/config.php`、`.env`、`node_modules` が含まれないことを確認した。
- 公開ZIPを一時領域へ展開し、Composerを実行せずに `php infrastructure/scripts/test-pq-encryption.php` を実行して成功した。配布物だけでポスト量子暗号と旧形式移行のテストが完結することを確認した。
- Release本文には、初回アクセス時の自動移行、v4.x以前への非互換、DBと設定のセットバックアップ、64ビットPHP、`key` 変更禁止、純PHP実装が未監査である旨の警告が含まれることを確認した。
- 5chソフトウェア板のNicoCache27スレ（`software/1769353155`）へv5.0.0の告知を投稿し、`>>96` として反映されたことをスレッド取得で確認した。

## 2026-11-20 v4.5.4 PHPセキュリティ更新

PHP公式の11月19日リリースと変更履歴、セッション処理のCVE-2026-115560／126714／129481のadvisoryで影響版と修正版を確認した。Composer条件・環境チェック・CI・Docker・現行手順をPHP 8.2.36／8.3.37／8.4.28／8.5.13へ揃え、製品版数を4.5.4へ更新した。

公式Windows版PHP 8.5.13とComposer 2.11.2を一時領域へ取得し、公式SHA-256と照合した。このPHPでComposer lockfileを再生成し、設定検証、必須拡張、PSR-12、PHPStan、既存PHPテスト、Git管理対象の全PHP構文チェックが成功した。既定のPHP 8.4.11が環境チェックで終了コード1となることも確認した。公式 `php:8.5.13-apache` からDockerイメージを実ビルドし、イメージ内のPHP版と必須拡張チェックが成功した。

npmは通常の更新コマンドでlockfileを再生成し、minimatchの脆弱な固定指定を削除した。クリーン導入、lint、TS7型検査、Viteビルド、隔離プロセス4件・REST 50リクエスト・実Chromeの編集／差し替えUIテストが成功した。Composer／npm監査は既知脆弱性0件、直接依存の更新残りも0件。稼働設定・DB・保存ファイルは検証に使用していない。

actionlint 1.7.12でCI・公開前検査・リリースworkflow、markdownlintで変更文書とPRテンプレートを検査し、エラー0件だった。差分の空白検査も成功した。実際の公開サイトのPHP更新とWebワーカー再起動は、このリポジトリのリリース作業とは別に設置先で必要。

mainの `004fce6` に対する[CI](https://github.com/roflsunriz/Enhandiy/actions/runs/44665421843)はPHP4系列・frontend・Docker・文書検査をすべて通過し、公開前検査とCodeQLも成功した。同じcommitのタグ `v4.5.4` から[正式Release](https://github.com/roflsunriz/Enhandiy/releases/tag/v4.5.4)を公開し、ZIPとTAR.GZをダウンロードしてLinux上の同タグ由来アーカイブとSHA-256が完全一致することを確認した。

公開時のNode.js 20／`set-output` 廃止予定警告を受け、今後の公開workflowをGitHub CLIへ移行した。actionlintと、workflowから抽出した実際のBash処理での模擬検証が成功した。正式版／プレリリースのフラグ、既存タグ確認、CHANGELOG本文と両配布物の引渡し、作成や公開URLの取得に失敗したときに後続処理へ進まないことを確認した。公開済みのv4.5.4は変更せず、移行後の実公開は次回タグで確認する。

## 2026-11-10: README本文と配布情報の整備

- 追加した変更履歴の連続空行を解消し、Markdownの空行制約を確認した。

- Git履歴の移動前後と現在のREADMEを比較し、移動案内・競合マーカー・新たなコードフェンス不整合が残っていないことを確認した。復元で追加された相対リンクの参照先とアンカーを確認した。
- 今回は文書と配布メタデータの変更で、アプリ本体のビルド・端末への適用・新規リリースは実施していない。

## 2026-10-22 v4.5.3公開前検証

製品版数を4.5.3へ揃え、公式PHP 8.5.12 ApacheイメージからDockerイメージを実ビルドした。コンテナ内でPHP版・必須拡張チェック、PSR-12、PHPStan、全PHP構文、既存PHPテスト、4.5.3の版数一致がすべて成功した。

互換範囲のnpm依存を更新してクリーン導入し、lint、TS7型検査、Viteビルド、隔離プロセス・API・Chrome UIテストを再実行した。Composer／npm監査とGitHub Dependabot alertは既知脆弱性0件、直接依存の更新残り0件を確認した。actionlint 1.7.12、変更文書のmarkdownlint、差分検査も成功した。

## 2026-10-22 PHP緊急セキュリティ更新

PHP公式のセキュリティ情報で、CVE-2026-109618とCVE-2026-109619の影響版と修正版を確認した。アプリコード開始前に成立する経路があるため、Composer条件、CI、公開前検査、Docker、導入・更新手順を修正版PHPへ揃える。公式Docker registryで `php:8.4.27-apache` の複数architecture向けmanifestと、PHP 8.4.27であることを確認した。

公式Windows版PHP 8.4.27とComposer 2.10.3を一時領域へ取得し、公式SHA-256と一致することを確認した。この環境でlockfileを再生成し、Composer設定、実行環境、PSR-12、PHPStan、既存PHPテスト、全PHPファイルの構文、Composer監査を検査して成功した。既定のPHP 8.4.11では実行環境チェックが終了コード1で拒否することも確認した。

Node側はlint、TS7型検査、ビルド、隔離プロセス・API・Chrome UIテスト、npm監査に成功した。actionlint 1.7.12と変更文書のmarkdownlintもエラー0件だった。Docker Desktopを起動し、公式PHP 8.4.27 Apacheイメージからの実ビルドに成功した。完成イメージ内でもPHP 8.4.27、必須拡張、Composerの実行環境チェックがすべて合格した。

## 2026-10-19: CI高速化

- 変更したGitHub Actionsをactionlint 1.7.12で検査し、エラー0件を確認した。
- GitHub上の未解決Dependabot更新PRと依存脆弱性アラートがともに0件であることを確認した。

## Dependabot PR #24 の依存更新（2026-10-11）

マージ後の `main` CIで、旧 `setup-php` v2.35.2 が Node.js 20 非推奨警告を出した。公式 2.40.0 リリースのコミット SHA と `action.yml` の `node24` 指定を確認し、CIの3箇所と公開前検査の1箇所を同じ固定 SHA に揃えた。最終のmain検査でPHP 8.1／8.2／8.3、フロントエンドの隔離テスト、監査、Dockerビルドを再確認する。

`codelytv/pr-size-labeler` v1.12.0への更新で、PRの自動修復が作成したコミットは GitHub Actions の実行承認待ちになった。承認後のCIは `source-map-js` 1.2.1 の高重大度の監査警告で失敗した。PRブランチで `npm audit fix --package-lock-only --ignore-scripts` を使い、修正版1.2.2を反映した。互換範囲の依存も `npm update --package-lock-only --ignore-scripts` で更新した。

Composerは `show --locked --outdated --direct` で PHPStan 2.2.17 から 2.3.1 への互換範囲更新を確認し、公式Composerで `update phpstan/phpstan` を実行して lockfile を再生成した。PHPCS は lockfile 上ですでに 4.0.4 だった。

Windowsの隔離環境で `npm ci`、`npm run lint`、`npm run type-check`、`npm run build`、`npm run test:isolated`、`npm audit --audit-level=high`、`npm outdated --json` が通過した。隔離テストでは起動判定4件、REST 50リクエスト、実Chrome UIの編集・差し替え経路を確認した。更新したViteで配布アセットを再生成した。PRの最終head SHAに対するGitHub CIとマージ後のmainを別途確認する。

PHP側も `composer validate --no-check-publish`、`composer lint`、`composer analyse`、`composer test`、`composer audit` が通過し、lockfile の直接依存に未更新は残っていない。PHPのテストにはブラウザタイトル、フォルダ件数、版数、アップロードフォーム境界条件を含む。

## コメント編集のID保持と認証（v4.5.2、2026-10-04）

基準は最新main `31abdf8`。修正・再現は一時DBと架空の認証値を使う隔離環境で実施し、ユーザー所有の設定・DB・保存ファイルを読み込んでいない。公開サイトでは公開HTML・JavaScriptのGETだけを確認し、コメント更新や認証の検証は行っていない。

原因は `replaceFile()` が差し替えタブのIDだけを設定し、コメントタブへ同じ対象を渡していなかったこと。最初の差し替え入口ではIDが空になり、別ファイルを編集したあとでは古いIDが残っていた。通常の「編集」入口は元から両IDを設定し、現行公開版での一時回避が可能だった。

修正後はすべての編集入口でID・表示名・コメントを同じ対象へ初期化し、閉じたときにID・認証入力・選択ファイルを消去する。UIは既存と同じRESTのPATCHを使い、URLのIDで更新対象を決定する。

認証はルーターから追跡した。PATCHは公開エンドポイントではなく、API有効性、セッションCSRFまたはAPIキー、write権限の検証を通る。しかし有効なUI-CSRFにはwrite権限が与えられ、コメントハンドラーが本文のファイル認証キーを照合していなかった。UIの更新にはマスターキー／対象ファイルの差し替えキー照合を追加し、write権限付きAPIキーの既存契約は維持した。管理者限定時はUIの正しいマスターキー／APIのadmin権限を要求し、互換フォームにも同じ限定を適用する。フォルダ移動だけの契約と削除認証経路は変更していない。

回帰テストは `frontend` の `npm run test:isolated`。外部サイトや既存のE2E設定を使わず、一時DB・セッション・保存領域と独立したChromeプロファイルを自動作成・削除する。

- `test:comment-api`: 認証なし、不正CSRF、API read/write/admin、UIのキー欠落・不正・正常、GCM／旧ECB、マスターキー、管理者限定、機能無効、JSON／コメント型／ID／文字数、空コメント、変更時だけの履歴、別ファイルと保存情報の保全、フォルダ移動と拒否時の非更新、直接DELETEの既存拒否、互換フォームを検査する。
- `test:edit-dialog`: 実PHPテンプレート・配布JS・Bootstrap・FileManagerを使い、差し替え入口からのコメント更新、通常編集、別ファイルへ移った際のIDと認証消去、タブ往復、キャンセル・再表示、実際の差し替えPOSTとコメント保全、不正IDでHTTPを発行しないことを確認する。一覧再取得のみをスタブにし、保存・認証・差し替えは実処理を通す。

ブラウザ操作はBootstrapの表示完了イベントを待つ。WindowsではPATHのPHPランチャーではなく実バイナリを起動し、終了時に子サーバーが残る問題を避ける。CIのfrontendジョブもPHPと同じ隔離テストを使い、mainへのpushで通常CIを実行する。

修正前の `file-edit.ts` とコメントハンドラーをそれぞれ隔離コピーへ一時的に復元した場合、新しい回帰テストがID欠落とUIのファイル認証欠落を検出して失敗することを確認した。修正版へ戻して配布アセットを再生成した後は合格する。

ローカルではPHP 8.4.11、Node 26.4.0、Google Chromeで、frontendのlint・TS7型検査・ビルド、PSR12、PHPStan、既存PHPテスト、4.5.2の版数一致、隔離API50リクエストと実UI検証が通過した。依存はPHPStan 2.2.17、Node型定義26.6.4、ESLint 10.12.0、globals 17.13.0、Vite 8.3.2へ更新し、npm／Composer監査は既知脆弱性0件、直接依存の更新対象なしを確認した。

PCのDocker daemonが起動していないためローカルDockerビルドは実行不能だった。今回のSHAのGitHub CIにあるDockerジョブとPHP 8.1／8.2／8.3の検査結果を公開前に確認する。

Apache・Firefox・Android実機での今回の検証は未実施。隔離ブラウザでの成功を公開サイトの更新済み状態とは扱わない。公開後は今回のmainのSHA、タグ、正式Releaseと両配布物の一致を確認する。

## v4.5.1公開準備（2026-09-30）

PR #21を含むmain `082d213` を基準に、設定テンプレート・API・画面・frontend package／lockの版数を4.5.1へ更新した。ユーザー所有の設定・DB・保存ファイル・ブラウザや端末の認証は変更していない。

- `composer validate --no-check-publish`、`composer lint`、`composer analyse`、`composer test`、設定テンプレートのPHP構文検査が通過。版数一致は4.5.1、件数回帰は5000階層・1クエリ・循環検出を含む。
- frontendのlint・TS7型検査・ビルドが通過。`npm run build` が生成した配布アセットをそのまま収録する。npm／Composer監査は既知脆弱性0件、直接依存の更新対象なし。
- 再生成したアセットを専用SQLite・合成テスト認証・localhostの隔離環境で確認し、Chromiumの関連E2E全19件が1回の実行で通過した。最初の実行指定ではQA値と対象ファイル指定を誤ったため、修正後に全対象を実行し直した。稼働中の実環境は検証先にしていない。
- 公開workflowのactionlintとリリース関連文書のmarkdownlintが通過。公開workflowから抽出した実際のawk処理が4.5.1のCHANGELOGだけを返し、存在しない版では非ゼロ終了することも確認した。

公開後はタグとmainのcommit、正式Releaseの状態、ZIP／TAR.GZの両配布物を照合する。公開workflowとmainの検査結果はGitHub Actionsで確認する。Apache・Firefox・Android実機での今回の動作確認は未実施。既存XSS指摘は今回の公開準備の修正対象外であり、依存監査0件はそれらの解消を意味しない。

## 自動検査・依存修正（2026-09-30）

Issue #20の修正コミット `3f2c85d` を保った同じ隔離checkoutで、既存検査の失敗を修正した。既存ユーザー設定、元checkout、実データ、ブラウザ・端末の認証は変更していない。

通常コマンドで通過した検査:

- `composer validate --no-check-publish`、`composer lint`、`composer analyse`、`composer test`。PHPStanはbackendと保守スクリプトを検査し、既存の広いignoreErrorsも外している。PHPCSの名前空間・ヘッダー除外も撤去し、PHPクラスと呼び出し元を移行した。
- PHP構文60ファイル。版数一致とフォームのCSRF必須・エスケープ・モーダル表示の境界テストを追加した。版数検査はユーザー設定を作成・上書き・読取せず、管理対象の設定テンプレートとfrontendを照合する。
- 通常の `npm ci`、`npm run lint`、`npm run type-check`、`npm run build`、`npm audit`。peer依存を無視するオプションや警告抑制は使用していない。npmとComposer監査で既知脆弱性0件、互換範囲の直接依存更新も確認した。
- TS7のCLIを維持し、[Microsoftの公式手順](https://devblogs.microsoft.com/typescript/announcing-typescript-7-0/#running-side-by-side-with-typescript-6-0)でTS6 APIを併用する。[typescript-eslintの対応範囲](https://typescript-eslint.io/users/dependency-versions/)を確認し、削除済みbaseUrlの代わりに相対pathsを使用した。
- 更新したCI・Pre-Release workflowをactionlintで検査した。CIには通常のfrontend導入・lint・型検査・ビルド・監査を追加した。PHP・Docker・版数検査の失敗を成功へ置き換える処理は削除した。
- 件数回帰と既存UIのE2Eは10件通過。最初のサンドボックス内実行はBootstrap CDNの `ERR_NETWORK_ACCESS_DENIED` でモーダルが非表示にならず失敗し、通信を許可した隔離ブラウザではテスト変更なしで通過した。
- アップロード・キー付きダウンロード・個別／一括／フォルダ削除・コメント編集・差し替え・共有・フォルダ移動も含む拡張E2Eを確認した。初回は18件通過し、共有1件はlocalhost固定の期待値と検証先127.0.0.1の相違で失敗した。同じ隔離サーバーをlocalhostで指定すると共有・クリップボード・DL回数制限も通過した。製品やテストの期待値は変更していない。
- 最終の配布対象ファイルをlocalhostの隔離環境で検査し、上記の全19件が1回の実行で通過した。フロントエンドの変更は型・lint・ビルド設定に関するもので製品挙動を変えないため、ビルド検証による生成アセット差分は含めていない。

Docker daemonがPCで起動していないため、ローカルDockerビルドは未実施。修正した小文字タグ `enhandiy-test` の実ビルドはGitHub CIで確認する。最終コミットのCI終端結果は [PR #21](https://github.com/roflsunriz/Enhandiy/pull/21) 本文に記録する。

GitHub管理のAIレビューは `dynamic/agents/github-advanced-security` で実行される。初回runではレビュー要求作成時に `CAPIError: 400 The requested model is not supported` で失敗した。リポジトリ内にモデル指定のworkflowや設定はなく、資格情報・権限拡大・スキャン無効化は行っていない。通常CI／CodeQLと分けて最終runも確認し、サービス側の起動失敗が続く場合は未解決として報告する。

## 子孫を含むフォルダのファイル総数（Issue #20、2026-09-30）

以下は件数修正単独時の記録。既存検査の失敗と環境制約のうち、今回解消した項目は上の自動検査・依存修正の結果を参照する。

基準は `main` の `4a7452878485d31c79b008fd8e1b2ba3a0ee4dd9`。元のcheckoutと実データを変更せず、別checkoutの一時設定・SQLite・ローカルPHPサーバーで検証した。環境はWindows、PHP 8.4.11、Node 26.4.0、Chromium。

仕様は自身と全子孫フォルダに所属するファイルの総数。以前の直下のみという仕様は撤回された。フォルダ自体と所属先がNULLのルートファイルは数えない。初期HTML、RESTフォルダ一覧、RESTファイル一覧に含まれるフォルダ、旧フォルダ一覧、旧再読み込みAPIの5経路が同じ整数の `file_count` を返す。

`backend/core/folder-list.php` は直下件数と親IDを1クエリで取得し、葉から祖先へ件数を足す。追加集計はフォルダ数に比例する反復処理で、N+1クエリや深いPHP再帰を行わない。循環した木は不完全な総数を返さずエラーにする。既存の削除前チェックと `moved_files` は、削除操作でルートへ移す直下ファイル数を引き続き表す。

通過した検証:

- `composer validate --no-check-publish` と `composer test`（ブラウザタイトル、子孫を含む件数の2テスト）。
- 管理対象PHP 57ファイルと新規2ファイル、計59ファイルの `php -l`。
- `php vendor/bin/phpcs` に変更したPHP 7ファイルを指定。リポジトリの `phpcs.xml` の規則でエラーなし。
- PHPStan level 1でbackend全体と新規PHPテストを検査。既存設定の存在しない `tests` 除外だけを外したcheckout外の設定でエラーなし。
- `composer audit` で脆弱性の報告なし。
- `npm run build`。フロントエンドの製品コードに変更がないため、再生成アセットは差分から除外した。
- 新規ブラウザテストをTypeScript 7で個別にstrict検査。既存ソースは元checkoutのTypeScript 5.8.3でも型検査を通過した。
- `npm run test:e2e -- folder-file-counts.spec.ts ui-modernization.spec.ts` で10テスト通過。件数回帰1件と既存UI品質9件を含む。
- 旧直下仕様の集計では子フォルダへファイルを追加した際、祖先の期待値2件に対して1件が返り、回帰テストが失敗することを確認した。集計を復元すると10テストすべてが通過した。
- README、CHANGELOG、更新手順と本検証記録のmarkdownlint。

件数回帰ではファイルのない子孫ツリー、3階層への追加、異なる枝と共通祖先内のファイル移動、子孫ツリー自体の移動、深い位置のファイル削除、再読み込み、手動更新、グリッドとリスト、子フォルダ表示、全5取得経路を確認する。APIのページサイズが1でも件数が切り詰められないことを確認する。PHPテストでは5000階層、1クエリでの取得、循環検出、親が欠落したフォルダ、空のDB、ルートファイルの除外、フォルダ削除とファイル移動、既存フィールドの保持も確認する。5000階層は集計ヘルパーの検証であり、既存ツリーAPIのJSON出力やブラウザで5000階層を開いた検証ではない。

既存main側の失敗・環境制約:

- 通常の `npm ci` はTypeScript 7.0.2とtypescript-eslint 8.70.1のpeer依存条件（TypeScript 6.1未満）が一致せず失敗。検証用依存の導入は `npm ci --legacy-peer-deps --no-audit --no-fund` を使用し、lockfileは変更していない。
- 通常の `npm run lint` はTypeScript 7とtypescript-eslintの互換性問題で失敗。通常の `npm run type-check` は既存tsconfigの削除済み `baseUrl` と非相対 `paths` 設定で失敗する。これらの設定・依存関係は本修正で変更していない。
- 通常のPHPStanは存在しない `tests` 除外で停止する。代替検査の通過を通常コマンドの通過とは扱わない。
- CIの生のPSR12指定では、既存3クラスにnamespaceがないため違反が出る。リポジトリのPHPCS設定はこのレガシー違反を除外している。
- 既存 `test-version.php` はcomposer.jsonにversionがないため失敗する。今回はリリース操作を行わず、製品バージョンも変更していない。
- API文書全体とAGENTS.mdのmarkdownlintには既存の表・空行・番号付きリストの違反がある。CI指定のREADMEとCHANGELOGは通過する。
- 当時のPCではDocker daemonを利用できず、Dockerビルドは未実施。PHP 8.1〜8.3の件数回帰は初回GitHub CIで通過した。Apache、Firefox、Android実機での動作は未検証。

新規E2Eは専用テスト環境で実行し、`PLAYWRIGHT_BASE_URL` とその環境用の `PW_MASTER_KEY` を設定する。実環境のデータ・認証は使わない。BootstrapのCDNを利用できるネットワークが必要。テスト用ブラウザ内のfetchで初期HTMLを取得し、User-Agent差によるセッション再生成を避ける。モーダル遷移も待ってから次の操作へ進む。

## Dependabot 自動処理（2026-09-23）

`.github/workflows/dependabot-automation.yml` を actionlint で検査し、PR 用 workflow 名（CI、🔍 Pre-Release Quality Check）と一致することを確認する。Dependabot の patch／minor かつ全 PR チェック成功の場合だけ取り込み、major・古い SHA・再失敗は残す。

実際の Dependabot PR がまだない場合、動作経路は未検証として扱う。実 PR 発生後に自動化ジョブ、CI の再試行、マージ結果を確認する。

大量の Dependabot PR により CI 完了より分類が遅れる場合でも、分類後の `workflow_dispatch` が現在の PR 番号と head SHA を照合して再評価する。別の作成者、古い SHA、未完了の CI はマージしない。

[Dependabot PR #12 のチェック](https://github.com/roflsunriz/Enhandiy/pull/12/checks) では、既存 `label` が `Resource not accessible by integration`、`documentation` が README／CHANGELOG の重複空行で失敗した。ラベル処理を PR コードをチェックアウトしない `pull_request_target` に移して必要な権限を明示し、重複空行を除いた。更新した workflow は actionlint で、文書は markdownlint で検査する。

## 2026-10-05: GitHub受付・READMEの整備（公開前）

- 比較元: `af45429672d1917bd7e3d17d13121f4be946bed1`（`main`）。
- 受付フォーム 2 件のYAML構造、重複キー・ID、入力型、選択肢、予約ファイル名を一括検査し、エラー0件。
- 既存の固有質問・入力例・必須条件を原文と照合。READMEのリンク・画像・コマンド・条件を確認し、裏付けがある誤記だけを訂正した。
- 既存のCI、Dependabot、labeler、ライセンスのファイル内容は比較元から変更していない。
- 製品のビルド・インストール・実機操作、GitHub上のフォーム表示、公開後CIは今回の静的検証に含めない。公開後に実際の受付表示と必要ラベルの適用を確認する。
- 公開前に確認する不足ラベル: `area/config`, `area/docker`。既存ラベルの削除・上書きはしない。

## 2026-10-05: 隔離テストの起動判定・診断・終了待機

- 旧PR #22は初回に `edit-dialog.mjs` のChrome起動assertが失敗したが、旧コードはstderrを捨てており、その実行の直接原因を断定できない。既定ブランチ `c1cf521f8841a849b55d1e1e6880d456ec82e6cb` のCI・公開前品質確認は今回の再取得時点で成功していた。
- コード上の問題として、PHPとChromeの待機を同じtryに入れた6秒の固定ポーリング、HTTPエラーを準備完了扱いする判定、spawn失敗の未処理、終了後にclose待機を登録する後片付けを修正した。正常応答とChrome page targetを個別に最大30秒待ち、1回のHTTP接続は1秒で打ち切る。実行ファイル欠落・早期終了・タイムアウトは診断を添えて失敗する。
- `npm run test:process-readiness` は従来上限を超える6.5秒の遅延、非0終了・stderr、実行ファイル欠落、最後のHTTPエラー保全の4件で成功。既存の認証・入力・対象ID・保存結果などの期待値は変更していない。
- `npm run lint`、`npm run type-check`、`npm run build`、`npm run test:isolated` が成功し、隔離REST50件と実Chromeの編集・差し替え・タブ・キャンセル・再表示・無効ID拒否を確認。`npm audit` は既知の脆弱性0件。
- テスト変更のため製品版・ユーザー設定・配布アセットは変更しない。GitHubの新しいPRとマージSHAに対するCI結果は公開後に別途確認する。
- 同じ修正で実Chrome UIを5回連続実行し全て成功した。存在しないChromeを指定した実テストはENOENTとともに非0終了し、終了済み子プロセスの後片付けも戻ることを確認した。

## 2026-10-16: findings.md への知見分離

- 対象: AGENTS.md、README.md。固有の環境・構成・実行手段・調査知見を [findings.md](findings.md) に分離し、AGENTSには純粋な指示と説明、目的、禁止事項を残した。利用者向けの操作・導入手順、更新・復旧手順、既存の実測証跡は保持した。
- 実測: 移動した5節について、書式上の空白・Markdown表の区切り幅を正規化して移動前本文との一致を確認した。変更文書の相対リンク・参照アンカーはすべて解決し、コードフェンスと見出し構造、文書以外の無関係な差分がないこと、`git diff --check` 成功を確認した。
- GitHub既存のDependabot警告を読み取り、未解決警告0件を確認した。既存Open PRは0件。これはGitHubで既に算出された結果の参照であり、新たなローカル監査の成功を示すものではない。
- ローカル脆弱性監査とレジストリへの最新版照会は、自動承認審査が依存情報のOSV・npm・PyPI等への送信を拒否したため未実行。依存名・版と送信先を承認できる環境で監査・更新確認を再開する。GitHub既存警告の0件だけでは、全依存の現時点の安全性や最新版であることを保証しない。
- アプリコード・依存定義・lockfileを変更しない文書移動のため、製品のビルド・GUI操作・ブラウザ操作・実機書込みは実行していない。製品挙動を新たに検証したとは扱わない。
- この作業コピーに既存ローカルPrettierがないため、Markdownの構造・リンク・差分を読み取り検証した。

## 2026-10-20: Dependabot 月末一括処理

- `.github/dependabot.yml` は毎月28日00:00、`.github/workflows/dependabot-automation.yml` は同日18:00（いずれも `Asia/Tokyo`）に設定した。呼び出し先は検証済み共通 workflow の固定 SHA とし、現在の head SHA、Dependabot の資格状態、全 PR チェック成功を merge 前に再確認する。
- YAML 構文、変更差分、空白エラーをローカルで検査した。実際の月末 schedule と Dependabot PR の merge 経路は、次回の毎月28日実行で確認する。
