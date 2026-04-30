FROM python:3.11-slim

WORKDIR /app

# 依存パッケージのインストール
COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt

# アプリケーションのコピー
COPY . .

# ポート公開
EXPOSE 5000

# 環境変数
ENV FLASK_APP=app.py
ENV FLASK_ENV=development
ENV OAUTHLIB_INSECURE_TRANSPORT=1

# 起動コマンド
CMD ["flask", "run", "--host=0.0.0.0", "--port=5000"]
