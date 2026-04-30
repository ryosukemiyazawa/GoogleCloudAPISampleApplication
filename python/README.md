(docker)
docker compose up
ブラウザで http://localhost:15000 にアクセス
※ Macは5000が使えないので


(pythondで直接実行する場合)
pip install -r requirements.txt
python app.py

ブラウザで http://localhost:5000 にアクセス

Google Cloud Consoleで設定:
リダイレクトURIに以下を追加:
http://localhost:5000/oauth_callback