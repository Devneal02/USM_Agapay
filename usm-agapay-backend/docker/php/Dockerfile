FROM php:8.4-cli-bookworm

ARG UID=1000
ARG GID=1000
ARG INSTALL_DEV=false

ENV ACCEPT_EULA=Y
ENV COMPOSER_ALLOW_SUPERUSER=1
ENV COMPOSER_NO_INTERACTION=1
ENV PATH="${PATH}:/opt/mssql-tools18/bin"

WORKDIR /var/www/html

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
    apt-transport-https \
    ca-certificates \
    curl \
    git \
    gnupg \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libonig-dev \
    libpng-dev \
    libzip-dev \
    unzip \
    unixodbc-dev \
    zip \
    && curl -fsSL https://packages.microsoft.com/config/debian/12/packages-microsoft-prod.deb -o /tmp/packages-microsoft-prod.deb \
    && dpkg -i /tmp/packages-microsoft-prod.deb \
    && rm /tmp/packages-microsoft-prod.deb \
    && apt-get update \
    && ACCEPT_EULA=Y apt-get install -y --no-install-recommends msodbcsql18 \
    && pecl install sqlsrv pdo_sqlsrv \
    && docker-php-ext-enable sqlsrv pdo_sqlsrv \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install bcmath gd mbstring pcntl zip sockets \
    && groupadd --gid "${GID}" laravel \
    && useradd --uid "${UID}" --gid laravel --create-home --shell /bin/bash laravel \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/php/zz-agapay.ini /usr/local/etc/php/conf.d/zz-agapay.ini

COPY --chown=laravel:laravel . .

COPY --chmod=755 docker/php/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh

USER laravel

RUN echo "CACHE_STORE=array" > .env && echo "DB_CONNECTION=sqlite" >> .env && mkdir -p database && touch database/database.sqlite \
    && if [ "${INSTALL_DEV}" = "true" ]; then \
    composer install --prefer-dist --no-progress --optimize-autoloader; \
    else \
    composer install --no-dev --prefer-dist --no-progress --optimize-autoloader; \
    fi \
    && mkdir -p storage/app/public storage/framework/cache storage/framework/sessions storage/framework/testing storage/framework/views storage/logs bootstrap/cache

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
