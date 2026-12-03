# Vendored pqcrypto_compat (ML-KEM-768)

Enhandiy はファイル認証キーの保存に使う封筒暗号を ML-KEM-768 へ移行するため、
[paragonie/pqcrypto_compat](https://github.com/paragonie/pqcrypto_compat) の
ML-KEM-768 実装だけを同梱しています。

## 取得元

- 配布元: <https://github.com/paragonie/pqcrypto_compat>
- 版: v0.3.4
- commit: `d15b17cc6f2e922c780e928d27f4677aba0b8e05`
- 確認日: 2026-12-04
- ライセンス: ISC（同ディレクトリの `LICENSE`）

## 同梱範囲

`src/MLKem768.php` と、その実行に必要な次のクラスだけを含みます。

- `src/Attributes/Internal.php`
- `src/DecapsKeyInterface.php`
- `src/EncapsKeyInterface.php`
- `src/Exception/MLKemInternalException.php`
- `src/Exception/PQCryptoCompatException.php`
- `src/Internal/Keccak.php`
- `src/Internal/Object256.php`
- `src/Internal/MLKem/` の各クラス
- `src/MLKem768/` の各クラス
- `src/Traits/MLKemTrait.php`
- `src/Traits/SensitiveDebugInfoTrait.php`
- `src/Util.php`

ML-DSA、SLH-DSA、X-Wing、ML-KEM-512／1024 は使用しないため含めていません。
X-Wing を使わないので `paragonie/sodium_compat` も不要です。

## 更新方法

1. 上流の新しい release と commit を確認する。
2. 上記のファイルを同じ構成で差し替える。
3. `composer test` と `infrastructure/scripts/test-pq-encryption.php` を実行する。
4. このファイルの版・commit・確認日を更新する。

## 注意

上流の README は「独立した監査を受けていない」と明記しています。Enhandiy は
配布の自己完結性と、Composer を実行できない共有ホスティングでも更新できることを
優先して同梱しています。監査済みの `ext-pqcrypto` を導入できる環境では、将来
その利用へ切り替えるかどうかを別途検討してください。
