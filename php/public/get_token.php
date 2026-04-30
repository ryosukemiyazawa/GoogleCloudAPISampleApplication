<?php
/**
 * GA4 Analytics API - アクセストークン取得サンプル
 *
 * OAuth2認証を使用してアクセストークンを取得し、
 * token.jsonに保存します。
 */

require_once __DIR__ . '/../vendor/autoload.php';

// 設定
$credentialsPath = __DIR__ . '/../credentials.json';  // <root>/credentials.json
$tokenPath = __DIR__ . '/../token.json';  // php/token.json
$redirectUri = 'http://' . $_SERVER['HTTP_HOST'] . '/get_token.php';

session_start();

header('Content-Type: text/html; charset=UTF-8');

function renderPage($title, $content) {
    echo '<!DOCTYPE html><html lang="ja"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>' . $title . '</title>';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" />';
    echo '</head><body class="bg-light"><div class="container py-5">';
    echo '<h1 class="mb-4">アクセストークン取得</h1>';
    echo $content;
    echo '<p class="mt-4"><a href="index.php" class="btn btn-secondary">戻る</a></p>';
    echo '</div></body></html>';
}

try {
    // 認証情報ファイルの存在確認
    if (!file_exists($credentialsPath)) {
        throw new Exception(
            "認証情報ファイルが見つかりません: credentials.json\n\n" .
            "Google Cloud Consoleでクライアントを作成し、\n" .
            "JSONファイルをプロジェクトルートに credentials.json として配置してください。"
        );
    }

    // Google Clientの設定
    $client = new Google\Client();
    $client->setAuthConfig($credentialsPath);
    $client->setRedirectUri($redirectUri);
    $client->addScope('https://www.googleapis.com/auth/analytics.readonly');
    $client->setAccessType('offline');
    $client->setPrompt('consent');

    // 認証コードが返ってきた場合
    if (isset($_GET['code'])) {
        $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);

        if (isset($token['error'])) {
            throw new Exception("トークン取得エラー: " . ($token['error_description'] ?? $token['error']));
        }

        // トークン情報に取得時刻を追加
        $token['created_at'] = time();
        $token['created_at_readable'] = date('Y-m-d H:i:s');

        // token.jsonに保存
        $jsonContent = json_encode($token, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if (file_put_contents($tokenPath, $jsonContent) === false) {
            throw new Exception("token.jsonへの書き込みに失敗しました");
        }

        $content = '<div class="alert alert-success">';
        $content .= '<h2>トークン取得成功</h2>';
        $content .= '<p>アクセストークンを <code>token.json</code> に保存しました。</p>';
        $content .= '</div>';
        $content .= '<h3>トークン情報</h3>';
        $content .= '<pre class="bg-white p-3 border rounded">' . htmlspecialchars($jsonContent) . '</pre>';

        if (isset($token['expires_in'])) {
            $expiresAt = date('Y-m-d H:i:s', time() + $token['expires_in']);
            $content .= '<p><strong>有効期限:</strong> ' . $expiresAt . ' (約' . floor($token['expires_in'] / 60) . '分後)</p>';
        }

        renderPage('トークン取得成功', $content);
        exit;
    }

    // エラーが返ってきた場合
    if (isset($_GET['error'])) {
        throw new Exception("認証エラー: " . $_GET['error']);
    }

    // 認証URLを生成してリダイレクト
    $authUrl = $client->createAuthUrl();

    $content = '<div class="alert alert-info">';
    $content .= '<h2>Google認証が必要です</h2>';
    $content .= '<p>GA4データにアクセスするために、Googleアカウントでの認証が必要です。</p>';
    $content .= '<a href="' . htmlspecialchars($authUrl) . '" class="btn btn-primary btn-lg">Googleで認証する</a>';
    $content .= '</div>';

    renderPage('認証', $content);

} catch (Exception $e) {
    $content = '<div class="alert alert-danger">';
    $content .= '<h2>エラー</h2>';
    $content .= '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
    $content .= '</div>';
    renderPage('エラー', $content);
}
