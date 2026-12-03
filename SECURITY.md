# セキュリティ

## 暗号化と鍵の管理

v5.0.0以降、保存するダウンロード／削除／差し替え認証キーはML-KEM-768 + AES-256-GCMで暗号化します。設定の `key` はML-KEM鍵ペアの導出元であり、変更すると既存の保存値を復号できません。更新前に `db/uploader.db` と `backend/config/config.php` をセットでバックアップし、移行後はv4.x以前へ戻さないでください。詳細は[セキュリティノート](docs/guide-security.md#ポスト量子暗号)を参照してください。

## 脆弱性の報告

脆弱性の詳細は公開IssueやPull Requestに書かず、[非公開の脆弱性報告](https://github.com/roflsunriz/Enhandiy/security/advisories/new)を使用してください。

影響を受ける版またはコミット、対象機能、発生条件、再現手順、想定される影響を記載してください。Cookie、トークン、パスワード、個人情報、秘密鍵は送らず、再現に必要な入力は匿名化・無効化した値を使用します。

ログや画像は問題箇所に絞り、秘密情報を取り除いてから共有してください。報告窓口を利用できない場合は、[Issue](https://github.com/roflsunriz/Enhandiy/issues)で非公開の連絡方法だけを問い合わせ、脆弱性の詳細を公開しないでください。
