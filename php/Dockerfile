FROM php:8.2-apache

# Apache mod_rewrite を有効化
RUN a2enmod rewrite

# 必要な拡張機能のインストール
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    && docker-php-ext-install zip \
    && rm -rf /var/lib/apt/lists/*

# Composer のインストール
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# ドキュメントルートの設定
ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# 作業ディレクトリの設定
WORKDIR /var/www/html

# アプリケーションのコピー
COPY . .

# Composer の依存関係インストール
RUN composer install --no-dev --optimize-autoloader

# ポート公開
EXPOSE 80
