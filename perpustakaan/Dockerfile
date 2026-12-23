# ============================================================
# Container untuk deploy ke Vercel (preset Container).
# Server web + PHP memakai FrankenPHP.
# ============================================================
FROM dunglas/frankenphp:1-php8.4-alpine

WORKDIR /app

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY Caddyfile /etc/caddy/Caddyfile
COPY . /app

# File deploy tidak perlu ikut di dalam image.
RUN rm -f /app/Dockerfile /app/Caddyfile

ENV PORT=80

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
