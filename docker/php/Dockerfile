FROM php:8.3-cli

# System packages needed by Composer (git, unzip) and the zip extension
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libzip-dev \
    && docker-php-ext-install pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*

# Composer binary from the official image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Non-root user with the same UID as the WSL user, so generated files are editable on the host
ARG UID=1000
RUN useradd -m -u ${UID} dev
USER dev

WORKDIR /var/www/html
