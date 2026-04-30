<?php
/**
 * GA4 Analytics API サンプル - インデックスページ
 */
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GA4 Analytics API サンプル</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
    <div class="container py-5">
        <h1 class="mb-4">GA4 Analytics API サンプル</h1>

        <div class="alert alert-warning">
            <strong>準備:</strong> 使用する前に、Google Cloud Consoleでサービスアカウントを作成し、
            認証情報JSONファイルをプロジェクトルートに <code>credentials.json</code> として配置してください。
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h2 class="card-title h5">1. アクセストークン取得</h2>
                <p class="card-text">サービスアカウントを使用してアクセストークンを取得し、<code>token.json</code>に保存します。</p>
                <a href="get_token.php" class="btn btn-primary">get_token.php を実行</a>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h2 class="card-title h5">2. GA4 データ取得</h2>
                <p class="card-text">保存されたトークンを使用してGA4 Data APIを呼び出し、レポートデータを取得します。</p>
                <form action="get_data.php" method="GET" class="row g-2 align-items-end">
                    <div class="col-auto">
                        <label for="ga4_property" class="form-label">GA4 プロパティID</label>
                        <input type="text" class="form-control" id="ga4_property" name="ga4_property" placeholder="" required>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary">get_data.php を実行</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h2 class="card-title h5">参考リンク</h2>
                <div class="d-flex flex-wrap gap-2">
                    <a href="https://developers.google.com/analytics/devguides/reporting/data/v1?hl=ja" target="_blank" class="btn btn-success">
                        GA4 Data API ドキュメント
                    </a>
                    <a href="https://console.cloud.google.com/apis/credentials" target="_blank" class="btn btn-primary">
                        Google Cloud Console (認証情報)
                    </a>
                    <a href="https://console.cloud.google.com/apis/library/analyticsdata.googleapis.com" target="_blank" class="btn btn-info">
                        GA4 Data API 有効化
                    </a>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-jdSIJTK9l6XwXj3RixpVDXtMcA2bFd9O81RlLAwhpr2oXRqvQP88rr16IeFXTgFE" crossorigin="anonymous"></script>
</body>
</html>
