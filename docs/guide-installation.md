# インストールと要件

## Requirement

- PHP 8.2.37／8.3.38／8.4.29／8.5.14／8.6.1以降（同じマイナー版内では記載版以上）の **64ビット版**
- SQLite（通常 `sqlite3` 拡張がバンドル。未有効なら有効化が必要）
- PHP 拡張: `pdo_sqlite`, `openssl`, `json`, `mbstring`, `hash`
- Web サーバー: Apache もしくは Nginx + PHP-FPM

v5.0.0以降は保存暗号化にML-KEM-768を使うため、64ビットPHPが必須です。ML-KEM実装は配布物に同梱しているため、Composerの実行や追加のPHP拡張は不要です。

## Requirement のインストール方法（抜粋）

### Windows（手動）
1. 公式サイトから「Thread Safe」版の zip を入手し展開（例: `C:\php`）
2. `php.ini-development` を `php.ini` にコピーして調整
3. `PATH` に追加し、`php -v` で上記の修正版以上であることを確認

### Ubuntu（例）
```bash
sudo apt update
sudo apt install -y software-properties-common
sudo add-apt-repository ppa:ondrej/php
sudo apt update
sudo apt install -y php8.4 php8.4-cli php8.4-fpm php8.4-sqlite3 php8.4-mbstring php8.4-openssl
php -v
```

使用中のマイナー版が上記の最小修正版に満たない場合は起動せず、利用している配布元からセキュリティ更新を適用してください。PHP 8.1以前はサポート対象外です。

### 2026年11月のPHPセキュリティ更新

11月19日にサポート中の全系列へセキュリティ更新が公開されました。10月の緊急更新を適用済みでも、上記の修正版へ更新してください。セッション処理のリモートコード実行を含む複数の修正があるため、詳細は[セキュリティノート](guide-security.md#php実行環境)を参照してください。PHP本体を更新した後、ApacheまたはPHP-FPMの全ワーカーを再起動し、`php -v` と実際のWeb SAPIの版が一致することを確認してください。

### 2026年12月のPHPセキュリティ更新

12月17日にPHP 8.2.37／8.3.38／8.4.29／8.5.14／8.6.1が公開されました。Apacheモジュールを使う環境では、内部リダイレクトまたは中断されたincludeでメモリ破壊につながる重大な脆弱性が修正されています。DockerのApacheイメージを含め、上記の修正版へ更新して全Webワーカーを再起動してください。PHP-FPM／CGIを使う場合も同じセキュリティリリースへ更新してください。

### SQLite CLI（任意）
```bash
sudo apt install -y sqlite3
sqlite3 --version
```

### 必要拡張の確認
```bash
php -m | grep -E 'openssl|json|mbstring|hash|sqlite3'
php infrastructure/scripts/check-php-compatibility.php
```

## 新規インストール手順

1. リリースを取得
   - コミュニティフォーク（推奨）: `https://github.com/roflsunriz/Enhandiy/releases`
   - オリジナル: `https://github.com/shimosyan/phpUploader/releases`
2. 設定ファイルテンプレートをコピー
   ```bash
   cp backend/config/config.php.example backend/config/config.php
   ```
3. `backend/config/config.php` を編集（必須項目）
   - `master` – 管理者キー
   - `key` – 暗号化キー
   - `session_salt` – セッションソルト
   - 主要機能の有効化や API 設定を環境に合わせて調整
4. Web サーバーの実行ユーザーに必要権限を付与
   - 書き込み必須: `db/`, `data/`, `storage/logs/`, `temp/`
5. 初回アクセスで DB と必要ディレクトリが自動作成
6. 既存環境から更新する場合は、初回アクセス前に `db/uploader.db` と `backend/config/config.php` をバックアップする。初回アクセス時に旧暗号化値がML-KEM-768へ自動移行される。移行後のDBはv4.x以前へ戻せない。

### ポスト量子暗号の確認

初回アクセス後、リポジトリ直下で次を実行すると、移行状態と復号可否を秘密値を表示せず確認できます。

```bash
php infrastructure/scripts/check-pq-encryption.php
```

`移行フラグ: complete` と表示されれば移行済みです。`pending` の場合は [更新手順](../how-to-update.md#ポスト量子暗号への更新v500) を確認してください。

### セキュリティ（配置とアクセス制御の基本）

- ドキュメントルート配下の以下は直接アクセスを禁止
  - `backend/config/`, `db/`, `storage/logs/`, `temp/`
- 代表例（Apache の .htaccess）
```apache
<Files "*">
    Deny from all
</Files>
```

### アップロードに関する PHP/サーバー設定の目安

php.ini（例）:
- `file_uploads = On`
- `upload_max_filesize = 100M`
- `post_max_size = 100M`
- `max_file_uploads = 20`

Apache（例）:
- `LimitRequestBody 104857600`

nginx（例）:
- `client_max_body_size 100M;`

### `/api/*` へのルーティング設定（要点）

- `/api/*` を `/api/index.php?path=/api/*` にリライトする必要があります。
- 詳細は `docs/API.md` の付録を参照してください。

### ドキュメントルートの設定について

- **重要**: ルートに `index.php` がないため、サーバのドキュメントルートは必ず `backend/public` を指すように設定してください。これにより、公開可能なエントリポイントと静的アセットが正しく配信されます。
- Webサーバー公開時は `/backend/public` をルートにリライトして公開してください。`https://www.example.com` でアクセスできるようにしてください。
