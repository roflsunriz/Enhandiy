# Enhandiy

## 概要

Enhandiy は、モダン UI・再開可能アップロード・フォルダ管理・強力なセキュリティ・REST API・コメント編集・ファイル差し替え・ダウンロードキー認証フォームを備えた多機能なファイルアップローダーです。

![cover](./image/cover.png)

**PHPセキュリティ更新（2026-12-17）:** v5.0.1ではPHP 8.2.37／8.3.38／8.4.29／8.5.14／8.6.1以降が必要です。DockerのApacheモジュールを含む既存環境ではPHP本体を更新して全Webワーカーを再起動してください。[更新手順](how-to-update.md#phpランタイムのセキュリティ更新)と[修正内容](docs/guide-security.md#php実行環境)を確認してください。

**ポスト量子暗号への移行（2026-12-04）:** v5.0.0では、保存する認証キーの暗号化を ML-KEM-768 + AES-256-GCM へ完全移行しました。初回アクセス時に旧AES-GCM／ECB形式の値が自動で再暗号化されます。更新前に `db/uploader.db` と `backend/config/config.php` をバックアップしてください。移行後のDBはv4.x以前の暗号化方式へ戻せません。64ビットPHPが必要です。詳細と注意は [重要な変更点](docs/guide-important-changes.md#ver500-の重要な変更) と [セキュリティノート](docs/guide-security.md#ポスト量子暗号) を参照してください。

> 注意: `/api/*` を利用するには Web サーバーで `/api/index.php?path=/api/*` へのリライト設定が必要です。詳細は [API.md](docs/API.md) の「付録: ルーティング設定例（Apache / Nginx）」を参照してください。

## ドキュメント

- **ギャラリー(見た目を確認したい方はこちら)**: [gallery.md](docs/gallery.md)
- **概要・主要機能**: [guide-overview.md](docs/guide-overview.md)
- **インストールと要件**: [guide-installation.md](docs/guide-installation.md)
- **設定ガイド**: [guide-configuration.md](docs/guide-configuration.md)
- **Docker GUI**: Windowsでは `scripts/docker-manager.cmd` をダブルクリックすると、Dockerの起動・終了・ブラウザ表示をGUIで操作できます。
- **データベースとマイグレーション**: [guide-database-and-migration.md](docs/guide-database-and-migration.md)
- **重要な変更点（バージョン別）**: [guide-important-changes.md](docs/guide-important-changes.md)
- **Docker クイックスタート**: [guide-docker.md](docs/guide-docker.md)
- **セキュリティノート**: [guide-security.md](docs/guide-security.md)
- **開発・リリース手順**: [guide-development.md](docs/guide-development.md)
- **REST API リファレンス**: [API.md](docs/API.md)

## 関連

- **リリース**: [リリースページ](https://github.com/roflsunriz/Enhandiy/releases)
- **CHANGELOG**: [CHANGELOG.md](CHANGELOG.md)
- **リリースノート**: [GitHub Releases](https://github.com/roflsunriz/Enhandiy/releases) にCHANGELOGの該当版を掲載

## License

### コミュニティフォーク版
Copyright (c) 2026 roflsunriz  
Released under the MIT license  
<https://github.com/roflsunriz/Enhandiy/blob/main/LICENSE>

### オリジナル版
Copyright (c) 2026 shimosyan  
Released under the MIT license  
<https://github.com/shimosyan/phpUploader/blob/master/MIT-LICENSE.txt>

---

## 謝辞

このコミュニティフォーク版は、shimosyan氏によるオリジナルのphpUploaderを拡張したものです。

**フォーク管理者**: @roflsunriz  
**オリジナルプロジェクト**: shimosyan/phpUploader

**Full Changelog**: [CHANGELOG.md](CHANGELOG.md)

Enhandiyをご利用いただき、ありがとうございます。

## 依存更新の自動処理

更新PRの取り込みは、必要なCIチェックにすべて成功したものだけを対象に、毎月28日18:00（Asia/Tokyo）の月末処理で行います。

開発時の依存導入・lint・型検査・ビルド・監査は [開発手順](docs/guide-development.md#品質検査) と [更新手順](how-to-update.md#自動検査と依存関係の更新) を参照してください。CIでは検査の失敗が結果へ反映されます。

Dependabot は対象の依存関係を毎月28日00:00（Asia/Tokyo）に確認します。patch／minor 更新は PR のチェック（CI、🔍 Pre-Release Quality Check）が成功した後に自動で squash merge されます。CI の失敗ジョブは 1 回だけ再実行します。再失敗した PR は残して手動で修正します。major 更新も互換性を確認し、同じ月末処理で取り込みます。
