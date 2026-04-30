"""
GA4 Analytics API サンプル - Python/Flask版
"""

import json
import os
from datetime import datetime
from flask import Flask, redirect, request, render_template, url_for, session

from google.oauth2.credentials import Credentials
from google_auth_oauthlib.flow import Flow
from google.analytics.data_v1beta import BetaAnalyticsDataClient
from google.analytics.data_v1beta.types import (
    RunReportRequest,
    DateRange,
    Dimension,
    Metric,
)

app = Flask(__name__)
app.secret_key = os.urandom(24)

# 設定
APP_DIR = os.path.dirname(os.path.abspath(__file__))
CREDENTIALS_PATH = os.environ.get('CREDENTIALS_PATH', os.path.join(APP_DIR, 'credentials.json'))
TOKEN_PATH = os.environ.get('TOKEN_PATH', os.path.join(APP_DIR, 'token.json'))  # python/token.json
SCOPES = ['https://www.googleapis.com/auth/analytics.readonly']


@app.route('/')
def index():
    """インデックスページ"""
    return render_template('index.html')


@app.route('/get_token')
def get_token():
    """OAuth2認証を開始"""
    if not os.path.exists(CREDENTIALS_PATH):
        return render_template('error.html',
            message='認証情報ファイルが見つかりません: credentials.json')

    # OAuth2フローの作成
    flow = Flow.from_client_secrets_file(
        CREDENTIALS_PATH,
        scopes=SCOPES,
        redirect_uri=url_for('oauth_callback', _external=True)
    )

    authorization_url, state = flow.authorization_url(
        access_type='offline',
        include_granted_scopes='true',
        prompt='consent'
    )

    # PKCE用のcode_verifierをセッションに保存
    session['state'] = state
    session['code_verifier'] = flow.code_verifier
    return redirect(authorization_url)


@app.route('/oauth_callback')
def oauth_callback():
    """OAuth2コールバック"""
    if 'error' in request.args:
        return render_template('error.html',
            message=f"認証エラー: {request.args.get('error')}")

    # セッションからcode_verifierを取得
    code_verifier = session.get('code_verifier')
    if not code_verifier:
        return render_template('error.html',
            message='セッションが切れています。再度認証を開始してください。')

    flow = Flow.from_client_secrets_file(
        CREDENTIALS_PATH,
        scopes=SCOPES,
        redirect_uri=url_for('oauth_callback', _external=True)
    )
    flow.code_verifier = code_verifier

    flow.fetch_token(authorization_response=request.url)
    credentials = flow.credentials

    # トークンを保存
    token_data = {
        'access_token': credentials.token,
        'refresh_token': credentials.refresh_token,
        'token_uri': credentials.token_uri,
        'client_id': credentials.client_id,
        'client_secret': credentials.client_secret,
        'scopes': credentials.scopes,
        'expires_in': 3600,
        'created_at': int(datetime.now().timestamp()),
        'created_at_readable': datetime.now().strftime('%Y-%m-%d %H:%M:%S')
    }

    with open(TOKEN_PATH, 'w') as f:
        json.dump(token_data, f, indent=2, ensure_ascii=False)

    return render_template('token_success.html', token_data=token_data)


@app.route('/get_data')
def get_data():
    """GA4データを取得"""
    property_id = request.args.get('ga4_property')

    if not property_id:
        return render_template('error.html',
            message='GA4プロパティIDを指定してください。')

    # トークンの読み込み
    if not os.path.exists(TOKEN_PATH):
        return render_template('error.html',
            message='トークンファイルが見つかりません。先にget_tokenを実行してください。')

    with open(TOKEN_PATH, 'r') as f:
        token_data = json.load(f)

    # 認証情報の作成
    credentials = Credentials(
        token=token_data['access_token'],
        refresh_token=token_data.get('refresh_token'),
        token_uri=token_data.get('token_uri', 'https://oauth2.googleapis.com/token'),
        client_id=token_data.get('client_id'),
        client_secret=token_data.get('client_secret'),
        scopes=token_data.get('scopes', SCOPES)
    )

    try:
        # GA4 Data APIクライアントの作成
        client = BetaAnalyticsDataClient(credentials=credentials)

        # レポートリクエスト
        report_request = RunReportRequest(
            property=f'properties/{property_id}',
            date_ranges=[DateRange(start_date='7daysAgo', end_date='today')],
            dimensions=[
                Dimension(name='date'),
                Dimension(name='pagePath')
            ],
            metrics=[
                Metric(name='screenPageViews'),
                Metric(name='activeUsers')
            ],
            limit=20
        )

        response = client.run_report(report_request)

        # 結果を整形
        rows = []
        for row in response.rows:
            rows.append({
                'date': row.dimension_values[0].value,
                'page_path': row.dimension_values[1].value,
                'page_views': row.metric_values[0].value,
                'active_users': row.metric_values[1].value
            })

        return render_template('data_result.html',
            property_id=property_id,
            rows=rows,
            row_count=response.row_count,
            token_created=token_data.get('created_at_readable', '不明')
        )

    except Exception as e:
        return render_template('error.html', message=str(e))


if __name__ == '__main__':
    # 開発用にHTTPSを無効化
    os.environ['OAUTHLIB_INSECURE_TRANSPORT'] = '1'
    app.run(debug=True, port=5000)
