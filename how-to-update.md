# 更新手順

1. CHANGELOG.mdを更新
2. docs/guide-important-changes.mdを更新(必要ならば)
3. README.mdを更新(必要ならば)
4. その他ドキュメントを必要なら更新
5. config.php.exampleのバージョン番号を更新
6. router.phpのapi_versionを更新
7. system-api-handler.phpのversionを更新
8. views/index.phpのversionを更新
9. frontend/package.jsonのversionを更新
10. frontend/package-lock.jsonのversionを更新
11. 日本語でコミットメッセージを作成してコミット＆プッシュ
12. git tag vx.x.xとgit push origin vx.x.xでタグ作成＆リリース作成
13. GitHub Actionsでリリース作成されるので、gh release viewでリリースを確認

タグのpush前にmainの検査を完了し、`git ls-remote origin refs/tags/vX.Y.Z` と `gh release view vX.Y.Z -R roflsunriz/Enhandiy` で同版がないことを確認します。frontendの版数とlockfileは `npm version X.Y.Z --no-git-tag-version --ignore-scripts` で揃え、`npm run build` で配布アセットを再生成します。

公開workflowはCHANGELOGの該当版のみを抽出します。公開後は対象タグのcommitとmainの反映を照合し、正式Releaseと `Enhandiy-vX.Y.Z-source.zip`／`Enhandiy-vX.Y.Z-source.tar.gz` の両方を確認してください。既存タグやReleaseの上書き・削除で復旧しないでください。失敗した場合はログを確認し、必要な修正を追加commitにして検証します。

## 自動検査と依存関係の更新

PHP 8.2.37／8.3.38／8.4.29／8.5.14／8.6.1以降のいずれか、Composer、Node.js 24以上を用意します。フロントエンドの詳しいNode要件は `frontend/package.json` の依存パッケージのenginesも確認してください。

リポジトリ直下で `composer install`、`composer check-platform`、`composer validate --no-check-publish`、`composer check-syntax`、`composer lint`、`composer analyse`、`composer test`、`composer audit` を実行します。PHPの名前空間とヘッダー順序を含むPSR12、静的解析、件数・表示・バージョン・フォームの回帰を検査します。

`frontend` で `npm ci`、`bun run lint`、`bun run format:check`、`bun run type-check`、`bun run build`、`npm audit` を実行します。TypeScript 7.1の型検査とBun 1.5のネイティブlint／formatを使います。パッケージを更新するときは`package-lock.json`を通常のnpmコマンドで再生成してください。

CIは各マイナー版の修正済み最小版（PHP 8.2.37／8.3.38／8.4.29／8.5.14／8.6.1）とNode 24で上記の検査を実行し、Dockerビルドは `docker build -t enhandiy-test ./infrastructure/docker/` で確認します。失敗を警告へ置き換えて成功扱いにしません。動的なGitHub管理のAIレビューがモデルエラーで失敗する場合は、そのrunのログを記録し、通常CIやCodeQLと区別してください。

## ポスト量子暗号への更新（v5.0.0）

v5.0.0は、保存する認証キーの暗号化をML-KEM-768 + AES-256-GCMへ移行します。初回アクセス時に旧AES-GCM／ECB形式の値が自動で再暗号化されるため、更新前に必ずバックアップしてください。

1. `db/uploader.db` と `backend/config/config.php` を同じ時点でバックアップする。DBと設定はセットで復元する。
2. PHPが64ビット版で、PHP 8.2.37／8.3.38／8.4.29／8.5.14／8.6.1以降であることを確認する。`php -r "echo PHP_INT_SIZE;"` が `8` になることを目安にする。
3. PHPファイル一式と `backend/lib/pqcrypto-compat` を同じ版へ揃える。同梱ML-KEM実装があるためComposerの実行は不要。
4. Webアプリへ一度アクセスするか、リポジトリ直下で `php infrastructure/scripts/check-pq-encryption.php --migrate` を実行する。
5. `php infrastructure/scripts/check-pq-encryption.php` または `composer check-pq` で `移行フラグ: complete`、旧形式0件、復号失敗0件を確認する。
6. 移行後はv4.x以前へ戻さない。戻す必要がある場合は、手順1のDBと設定をセットで復元し、旧版のファイル一式と依存lockfileを揃える。
7. 移行後に `key` を変更しない。変更すると既存の認証キーを復号できない。変更が必要な場合は新しい環境として設定し直す。

初回の暗号処理は純PHPのML-KEM鍵導出により約0.45秒かかる環境があります。opcache／JITを有効にし、必要ならPHP-FPMのワーカー数を調整してください。純PHP実装は上流が独立監査を受けていないと明記しているため、[セキュリティノート](docs/guide-security.md#ポスト量子暗号)の注意も確認してください。

## PHPランタイムのセキュリティ更新

2026年12月17日の修正内容は[セキュリティノート](docs/guide-security.md#php実行環境)を参照してください。Enhandiyの配布ファイルだけを更新しても、ホストやコンテナのPHP本体は更新されません。PHP 8.6.0も影響するため、8.6系は8.6.1以降を使用してください。

手動導入では、利用しているPHP配布元の修正版へ更新し、ApacheまたはPHP-FPMの全ワーカーを再起動します。`php -v` と `composer check-platform` を確認し、実際のWeb SAPIも同じ修正版になったことを管理画面などで確認してください。確認用の `phpinfo()` ページを公開状態で残さないでください。

Dockerはリポジトリ直下で次を実行します。Apacheモジュールを使う既存コンテナでは、ビルドだけでなく再作成まで完了してください。

```bash
docker compose -f infrastructure/docker-compose.yaml build --pull --no-cache web
docker compose -f infrastructure/docker-compose.yaml up -d --force-recreate web
docker compose -f infrastructure/docker-compose.yaml exec web php infrastructure/scripts/check-php-compatibility.php
```

利用中の `php-cli` コンテナも同様に再ビルド・再作成してください。問題がある場合も脆弱なPHPへ戻さず、修正版の別マイナー版へ切り替えて復旧します。

PHPクラス・呼び出し元は同じコミットのファイル一式で更新します。稼働中の `backend/config/config.php`、DB、保存ファイルやブラウザ認証を置き換えないでください。既存のグローバル `config` クラスはそのまま利用できます。問題があれば追加修正コミットをrevertし、旧版のPHP一式と依存lockfileに揃えて再導入・再検査します。

## コメント編集・差し替えの更新と回帰検証

サポート対象の修正版PHP（pdo_sqlite・mbstring・openssl）、Node.js 24以上、Bun 1.5.0、Google Chromeを用意し、`frontend` で `npm ci`、`bun run build`、`bun run test:isolated` を実行します。ChromeやPHPの実バイナリが標準パスにない場合は、`CHROME_BINARY`／`PHP_BINARY` に実行ファイルのパスを設定します。

テストは専用の一時DB・保存領域・架空の認証値・独立したブラウザを自動作成して終了時に削除します。稼働設定や実データを読み込まず、公開サイトを検証先にしません。APIだけを確認する場合は `bun run test:comment-api`、UIだけなら `bun run test:edit-dialog` を使えます。

更新時はPHP一式とビルド済み `backend/public/assets` を同じ版に揃え、ブラウザを再読み込みします。IDの修正にはフロントエンド、コメント認証の修正にはPHPの更新が必要です。ユーザー所有の `backend/config/config.php`、DB、保存ファイルを置き換えず、DBの移行も行いません。問題があれば同じファイル一式を直前の版へ戻して再検査します。

## フォルダ件数の回帰検証

フォルダ一覧の `file_count` は、自身とすべての子孫フォルダのファイル総数です。フォルダ自体は数えません。初期表示とREST／旧APIの一覧取得を共通集計へ接続しています。

1. `composer test` で空のツリー、複数階層の総数、ルートファイルの除外、追加・移動・削除による祖先の更新、5000階層、1クエリでの取得、循環検出を確認します。
2. テスト専用のデータベース・保存領域・設定を使う環境で `PLAYWRIGHT_BASE_URL` と `PW_MASTER_KEY` を設定します。ユーザーの稼働中環境をテスト先にしないでください。
3. `frontend` で `bun run test:e2e -- folder-file-counts.spec.ts` を実行します。全一覧API、初期HTML、グリッド／リスト、追加・移動・削除、フォルダ遷移、再読み込みを確認します。
4. 更新後に旧版のPHPが混在しないよう、共通集計ファイルを各呼び出し元と一緒に配置します。問題がある場合は同じファイル一式を直前の版へ戻します。データベースの変更はありません。

## Dependabot PR の更新

Dependabot version update は毎月28日00:00、検証済み PR の自動マージは同日18:00（いずれも `Asia/Tokyo`）にまとめます。28日より前に自動マージせず、現在の head SHA と全 PR チェックを月末処理で再確認します。

前提は `.github/dependabot.yml` と PR 用 CI（CI、🔍 Pre-Release Quality Check）です。更新 PR の head SHA と `gh pr checks <PR番号>` の結果を確認してください。patch／minor は全チェック成功後に自動取り込みされます。初回 CI 失敗は failed jobs のみを 1 回再実行し、再失敗した PR は残して手動で修正します。

設定を変えたときは `actionlint .github/workflows/dependabot-automation.yml` と実際の PR の Actions 結果を確認します。問題があれば呼び出し先の共通 workflow SHA を直前の検証済み値へ戻すコミットを push します。取り込まれた依存更新に問題があれば通常の revert コミットで復旧します。

CI 完了より Dependabot の分類が遅れる場合は、`callback_workflow_file` が指す呼び出し側 workflow を `workflow_dispatch` し、同じ PR 番号・head SHA・全チェックを再確認する。呼び出し側のファイル名を変える際はこの入力も一緒に更新する。

自動修復が作ったコミットの CI が `action_required` で止まった場合は、対象コミットと workflow の差分を確認してから GitHub の実行承認を行う。`gh run list -R roflsunriz/Enhandiy --branch <PRブランチ>` で新しい head SHA の結果を確認する。`npm audit` が失敗した場合は、PR の checkout で `npm audit fix --package-lock-only --ignore-scripts` を実行し、lockfile の差分、`npm ci`、監査、lint、型検査、ビルド、隔離テストを確認してから修正コミットを PR ブランチへ反映する。配布アセットを再生成した場合は生成ファイルも同じコミットに含める。
