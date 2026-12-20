# セキュリティノート

## PHP実行環境

PHP 8.2.37／8.3.38／8.4.29／8.5.14／8.6.1以降（同じマイナー版内では記載版以上）を使用してください。[2026年12月17日の公式セキュリティリリース](https://www.php.net/news/2026-12-17-1/php-8-2-37-php-8-3-38-php-8-4-29-php-8-5-14-and-php-8-6-1-released)には、Apacheモジュールの内部リダイレクトによる解放後使用[CVE-2026-151113](https://github.com/php/php-src/security/advisories/GHSA-6mvj-rw88-vq2q)と、中断されたincludeによるメモリ破壊[CVE-2026-150630](https://github.com/php/php-src/security/advisories/GHSA-q3c8-9r63-7m6r)の修正が含まれます。いずれも `mod_php` に影響し、Dockerの `php:8.5.14-apache` を含むApacheモジュール環境は直接の更新対象です。PHP-FPMとPHP-CGIはこの2件の影響を受けませんが、同じセキュリティリリースへ更新してください。

Enhandiyはセッションとファイルアップロードを利用します。アプリの更新や設定変更だけでPHP本体の脆弱性対応を済ませず、PHPランタイムを更新してください。2026年10月の[CVE-2026-109618](https://github.com/php/php-src/security/advisories/GHSA-w8hw-w9fx-j79w)と[CVE-2026-109619](https://github.com/php/php-src/security/advisories/GHSA-6wmf-4rv5-p3rp)、11月のセッション脆弱性に対応済みのPHPでも、今回の更新が必要です。PHP 8.6.0は今回の影響版なので、8.6系では8.6.1以降を使用してください。

PHP本体の更新後はApacheまたはPHP-FPMの全ワーカーを再起動し、CLIだけでなくWeb SAPIも修正版へ切り替わったことを確認してください。Docker利用時は `docker compose -f infrastructure/docker-compose.yaml build --pull --no-cache web` で再ビルドし、コンテナを作り直します。

## 設定ファイルのセキュリティ

- `backend/config/config.php` は機密情報を含むため、外部アクセスを遮断してください。
- `master` と `key`, `session_salt` には推測困難なランダムな値を設定してください。32文字以上の長さを推奨します。
- 本番環境では `backend/config`, `db`, `storage/logs`, `temp` ディレクトリへの直接アクセスを禁止してください。

### 推奨設定例

```php
// 強力なキーの例（実運用では別の値を使用してください）
'master'       => bin2hex(random_bytes(16)), // 32 文字
'key'          => bin2hex(random_bytes(32)), // 64 文字
'session_salt' => hash('sha256', bin2hex(random_bytes(32))),
```

## ポスト量子暗号

v5.0.0以降、保存する認証キーは **ML-KEM-768 + AES-256-GCM** の封筒暗号で保護しています。ML-KEM-768はNISTが2024年に標準化したFIPS 203の鍵カプセル化機構で、量子計算機による鍵交換の解読リスクに対応します。AES-256-GCMは共有鍵を量子計算機でも現実的に総当たりできない長さで使い、改ざん検出も行います。

- 対象: `uploaded.replace_key`、`tus_uploads.dl_key`、`tus_uploads.del_key`、`tus_uploads.replace_key`
- 鍵導出: 設定の `key` からHKDF-SHA256で64バイトのシードを作り、ML-KEM-768の鍵ペアを決定的に導出します。秘密鍵をDBや追加ファイルへ保存しません。
- 保存形式: `enhandiy:pq:1:` で始まるBase64値に、ML-KEMの暗号文、AES-GCMのnonce、認証タグ、暗号文を格納します。
- 旧形式: 移行前のAES-256-GCMとAES-256-ECBは読み取り専用の互換として残しています。新規保存と自動移行後の値はポスト量子形式です。
- 共有トークン: 暗号化ではなくHMAC-SHA256で導出します。旧形式のトークン検証も移行期間の互換として残しています。
- ダウンロードキー／削除キー: 保存値は従来どおりbcryptのハッシュで、暗号化の対象ではありません。パスワードハッシュは可逆復号を目的としないため、ML-KEMの移行対象外です。

### バックアップと鍵の変更

- 更新前に `db/uploader.db` と `backend/config/config.php` を同じ時点でバックアップしてください。初回アクセス時の自動移行後は、v4.x以前のコードで新しい保存値を復号できません。
- `key` はML-KEM鍵ペアの導出元です。移行後に変更すると既存の認証キーを復号できません。変更が必要な場合は、旧設定とDBを保管したうえで新しい環境として設定し直してください。
- DBだけを復元して設定を新しくした場合も復号できません。DBと設定はセットで管理してください。
- 移行状態は `php infrastructure/scripts/check-pq-encryption.php` または `composer check-pq` で確認できます。`pending` のままなら、DBの書き込み権限、破損の有無、`key` の一致を確認して再実行してください。

### 実装上の注意

- 同梱している `paragonie/pqcrypto_compat` v0.3.4 の純PHP実装は、上流が独立監査を受けていないと明記しています。配布の自己完結性を優先した同梱であり、監査済みの `ext-pqcrypto` を利用できる環境では将来的な切り替えを検討してください。
- 初回のML-KEM鍵導出はCPUを使います。実測ではWindowsのPHP 8.5.13で約0.45秒、その後のカプセル化・復号は数十ミリ秒でした。opcacheとJITを有効にし、必要に応じてPHP-FPMのワーカー数を調整してください。
- 64ビットPHPが必要です。32ビット環境や同梱実装が読めない環境では、暗号化されていない状態へフォールバックせず起動時に停止します。
- `backend/config/config.php`、`db/`、`storage/logs/`、`temp/` を外部公開しないでください。暗号化はDBやバックアップの持ち出しに対する保護であり、サーバー自体の侵害や設定ファイルの漏えいを防ぐものではありません。

## ディレクトリアクセス制御

以下のディレクトリは外部からの直接アクセスを遮断してください。

```text
- backend/config/  (設定ファイル)
- db/              (データベースファイル)
- storage/logs/    (ログファイル)
- temp/            (一時ファイル)
```

### Apache の例（.htaccess）

```apache
# backend/config/.htaccess
<Files "*">
    Deny from all
</Files>

# db/.htaccess
<Files "*">
    Deny from all
</Files>

# storage/logs/.htaccess
<Files "*">
    Deny from all
</Files>

# temp/.htaccess
<Files "*">
    Deny from all
</Files>
```

## `/api/*` のリライト設定について（補足）

`/api/*` を `/api/index.php?path=/api/*` に書き換える設定が必要です。詳細は `docs/API.md` の付録（Apache/Nginx の例）を参照してください。
