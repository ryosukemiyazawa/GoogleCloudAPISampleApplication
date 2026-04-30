GA4 Analytics APIを使うサンプル
====================================


起動方法

```
php -S localhost:8000 -t public
```

アクセス情報をcredentials.jsonとして取得する

(Google Anaytics APIを有効にする)
https://console.cloud.google.com/ へアクセス
APIとサービスを選択 > 追加 >  Google Analytics AP> 管理

(認証情報の取得)
https://console.cloud.google.com/ へアクセス
認証情報タブ > 認証情報を作成 > OAuth クライアント ID の作成 > JSONのダウンロード > credentials.jsonに名前を変更して保存
