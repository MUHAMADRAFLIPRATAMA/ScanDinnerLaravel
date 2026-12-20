FROM php:8.4-cli
RUN apt-get update && apt-get install -y git unzip libsqlite3-dev nodejs npm && docker-php-ext-install pdo_sqlite && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
RUN npm install && npm run build
RUN cp .env.example .env && php artisan key:generate --force && php artisan jwt:secret --force && mkdir -p database storage/framework/{cache,sessions,views} bootstrap/cache && chmod -R 775 storage bootstrap/cache database
RUN cp .env.example .env && php artisan key:generate --force && php artisan jwt:secret --force && mkdir -p database storage/framework/{cache,sessions,views} bootstrap/cache && chmod -R 775 storage bootstrap/cache database
EXPOSE 8000
CMD ["sh","-c","mkdir -p database/migrations; cp -rn /opt/app-migrations/. database/migrations/; php artisan migrate --force; php artisan serve --host=0.0.0.0 --port=8000"]
