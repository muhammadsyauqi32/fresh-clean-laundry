FROM php:8.4-cli

# Install ekstensi PostgreSQL (pdo_pgsql)
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql pgsql \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app
COPY . /app

# Jalankan PHP server pada port Railway (default 8080)
CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-8080} -t public"]
