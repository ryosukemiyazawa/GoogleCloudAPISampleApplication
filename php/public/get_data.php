<?php
/**
 * GA4 Analytics API - データ取得サンプル
 *
 * token.jsonからアクセストークンを読み込み、
 * GA4 Data APIを呼び出してレポートデータを取得します。
 */

require_once __DIR__ . '/../vendor/autoload.php';

// 設定
$tokenPath = __DIR__ . '/../token.json';  // php/token.json

// GA4プロパティIDをGETパラメータから取得
if (!isset($_GET['ga4_property']) || empty($_GET['ga4_property'])) {
    die('GA4プロパティIDを指定してください。<br><a href="index.php">戻る</a>');
}
$propertyId = $_GET['ga4_property'];

header('Content-Type: text/html; charset=UTF-8');

echo '<!DOCTYPE html><html lang="ja"><head><meta charset="UTF-8"><title>GA4データ取得</title>';
echo '<style>body{font-family:sans-serif;max-width:900px;margin:50px auto;padding:20px;}';
echo '.success{background:#d4edda;border:1px solid #28a745;padding:15px;border-radius:4px;}';
echo '.error{background:#f8d7da;border:1px solid #dc3545;padding:15px;border-radius:4px;}';
echo '.warning{background:#fff3cd;border:1px solid #ffc107;padding:15px;border-radius:4px;}';
echo 'pre{background:#f5f5f5;padding:15px;overflow-x:auto;border-radius:4px;}';
echo 'table{border-collapse:collapse;width:100%;margin:20px 0;}';
echo 'th,td{border:1px solid #ddd;padding:10px;text-align:left;}';
echo 'th{background:#f5f5f5;}';
echo 'a{color:#1a73e8;}</style></head><body>';
echo '<h1>GA4 データ取得</h1>';

try {
    // token.jsonの存在確認
    if (!file_exists($tokenPath)) {
        throw new Exception(
            "トークンファイルが見つかりません: token.json\n\n" .
            "先に get_token.php を実行してアクセストークンを取得してください。"
        );
    }

    // トークンの読み込み
    $tokenJson = file_get_contents($tokenPath);
    $token = json_decode($tokenJson, true);

    if (!$token || !isset($token['access_token'])) {
        throw new Exception("token.jsonの形式が不正です。再度トークンを取得してください。");
    }

    // トークンの有効期限チェック
    if (isset($token['created_at']) && isset($token['expires_in'])) {
        $expiresAt = $token['created_at'] + $token['expires_in'];
        if (time() > $expiresAt) {
            throw new Exception(
                "アクセストークンの有効期限が切れています。\n" .
                "get_token.php を実行して新しいトークンを取得してください。"
            );
        }
    }

    echo '<div class="success">';
    echo '<p>トークン読み込み成功（取得日時: ' . ($token['created_at_readable'] ?? '不明') . '）</p>';
    echo '</div>';

    // Google Clientの設定
    $client = new Google\Client();
    $client->setAccessToken($token['access_token']);

    // GA4 Data API クライアントの作成
    $analytics = new Google\Service\AnalyticsData($client);

    // レポートリクエストの作成（過去7日間のページビュー）
    $request = new Google\Service\AnalyticsData\RunReportRequest();
    $request->setDateRanges([
        new Google\Service\AnalyticsData\DateRange([
            'startDate' => '7daysAgo',
            'endDate' => 'today'
        ])
    ]);
    $request->setDimensions([
        new Google\Service\AnalyticsData\Dimension(['name' => 'date']),
        new Google\Service\AnalyticsData\Dimension(['name' => 'pagePath'])
    ]);
    $request->setMetrics([
        new Google\Service\AnalyticsData\Metric(['name' => 'screenPageViews']),
        new Google\Service\AnalyticsData\Metric(['name' => 'activeUsers'])
    ]);
    $request->setLimit(20);

    // APIリクエスト実行
    $response = $analytics->properties->runReport('properties/' . $propertyId, $request);

    echo '<h2>レポート結果（過去7日間）</h2>';

    // 結果の表示
    $rows = $response->getRows();
    if (empty($rows)) {
        echo '<p>データがありません。</p>';
    } else {
        echo '<table>';
        echo '<tr><th>日付</th><th>ページパス</th><th>ページビュー</th><th>アクティブユーザー</th></tr>';
        foreach ($rows as $row) {
            $dimensions = $row->getDimensionValues();
            $metrics = $row->getMetricValues();
            echo '<tr>';
            echo '<td>' . htmlspecialchars($dimensions[0]->getValue()) . '</td>';
            echo '<td>' . htmlspecialchars($dimensions[1]->getValue()) . '</td>';
            echo '<td>' . htmlspecialchars($metrics[0]->getValue()) . '</td>';
            echo '<td>' . htmlspecialchars($metrics[1]->getValue()) . '</td>';
            echo '</tr>';
        }
        echo '</table>';
    }

    // メタ情報
    echo '<h3>メタ情報</h3>';
    echo '<pre>';
    echo 'プロパティID: ' . $propertyId . "\n";
    echo '行数: ' . $response->getRowCount() . "\n";
    echo '</pre>';

} catch (Google\Service\Exception $e) {
    echo '<div class="error">';
    echo '<h2>API エラー</h2>';
    $errors = json_decode($e->getMessage(), true);
    if ($errors && isset($errors['error']['message'])) {
        echo '<pre>' . htmlspecialchars($errors['error']['message']) . '</pre>';
    } else {
        echo '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
    }
    echo '</div>';
} catch (Exception $e) {
    echo '<div class="error">';
    echo '<h2>エラー</h2>';
    echo '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
    echo '</div>';
}

echo '<p><a href="index.php">戻る</a></p>';
echo '</body></html>';
