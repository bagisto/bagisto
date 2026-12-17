# ===========================================================================
# Bagisto Production Image — Apache (Single-Stage)
#
# One container runs Apache 2 with PHP 8.4 as mod_php, the bundled database, a queue worker
# and cron, under Supervisor.
#
# Default mode  : the bundled database, ready to boot, Docker Hub style.
# Override mode : set DB_HOST to an external address to use that instead.
#
# Which database is bundled is chosen with --build-arg DB_ENGINE=mysql|mariadb|postgres.
# Everything database-specific lives in shared/db/<engine>/, so this file is
# the same for all of them.
#
# Bagisto is fully installed at build time, migrations and seeding included,
# so the image boots straight into a working store with no first-run setup.
#
# Build context is `docker/production/`:
#   docker build -f apache/Dockerfile -t bagisto:2.5.0-apache .
# ===========================================================================

FROM ubuntu:24.04@sha256:b70dd3c4c01054b2d52f59986b17a9b070612a0a8eee1bc8a8dde885bd120e18

ARG BAGISTO_VERSION=v2.5.0
ARG DB_ENGINE=mysql
ARG PHP_VERSION=8.4

ENV DEBIAN_FRONTEND=noninteractive
ENV TZ=UTC


# ---------------------------------------------------------------------------
# System Packages + PHP PPA + Apache
# ---------------------------------------------------------------------------
RUN apt-get update && apt-get install -y \
        apt-transport-https \
        ca-certificates \
        curl \
        git \
        gnupg \
        nano \
        software-properties-common \
        unzip \
    && add-apt-repository ppa:ondrej/php -y \
    && apt-get update && apt-get install -y \
        apache2 \
        cron \
        imagemagick \
        supervisor \
    && rm -rf /var/lib/apt/lists/*


# ---------------------------------------------------------------------------
# PHP 8.4 + Extensions
#
# The CLI runs artisan and the build, and Apache's mod_php serves the store.
# ---------------------------------------------------------------------------
RUN apt-get update && apt-get install -y \
        libapache2-mod-php${PHP_VERSION} \
        php${PHP_VERSION}-bcmath \
        php${PHP_VERSION}-calendar \
        php${PHP_VERSION}-cli \
        php${PHP_VERSION}-curl \
        php${PHP_VERSION}-exif \
        php${PHP_VERSION}-gd \
        php${PHP_VERSION}-gmp \
        php${PHP_VERSION}-imagick \
        php${PHP_VERSION}-intl \
        php${PHP_VERSION}-mbstring \
        php${PHP_VERSION}-mysql \
        php${PHP_VERSION}-pgsql \
        php${PHP_VERSION}-pdo \
        php${PHP_VERSION}-soap \
        php${PHP_VERSION}-sockets \
        php${PHP_VERSION}-xml \
        php${PHP_VERSION}-zip \
    && rm -rf /var/lib/apt/lists/*


# ---------------------------------------------------------------------------
# The Bundled Database Server
#
# Only the chosen engine's server is installed. Both PHP drivers are present
# regardless, so an image can still be pointed at an external server of the
# other kind without rebuilding.
# ---------------------------------------------------------------------------
COPY shared/db/${DB_ENGINE}/ /usr/local/share/bagisto/db/
RUN . /usr/local/share/bagisto/db/engine.sh \
    && apt-get update \
    && apt-get install -y $(db_server_packages) \
    && rm -rf /var/lib/apt/lists/*


# ---------------------------------------------------------------------------
# Composer
# ---------------------------------------------------------------------------
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer


# ---------------------------------------------------------------------------
# Clone Bagisto + Composer Install
# ---------------------------------------------------------------------------
WORKDIR /var/www/bagisto

RUN git clone --depth 1 --branch ${BAGISTO_VERSION} \
        https://github.com/bagisto/bagisto.git . \
    && composer install \
        --no-dev \
        --no-interaction \
        --prefer-dist \
        --optimize-autoloader \
        --no-scripts \
    && rm -rf /root/.composer/cache


# ---------------------------------------------------------------------------
# Prepare .env with the Bundled-Database Defaults
#
# DB_CONNECTION and DB_PORT are engine-specific and are set further down,
# next to the install that actually uses them.
# ---------------------------------------------------------------------------
RUN cp .env.example .env \
    && sed -i 's/^APP_DEBUG=.*/APP_DEBUG=false/' .env \
    && sed -i 's/^DB_HOST=.*/DB_HOST=127.0.0.1/' .env \
    && sed -i 's/^DB_DATABASE=.*/DB_DATABASE=bagisto/' .env \
    && sed -i 's/^DB_USERNAME=.*/DB_USERNAME=bagisto/' .env \
    && sed -i 's/^DB_PASSWORD=.*/DB_PASSWORD=bagisto/' .env \
    && sed -i 's|^APP_URL=.*|APP_URL=http://localhost|' .env


# ---------------------------------------------------------------------------
# Install Bagisto at Build Time
#
# The build-install.sh script starts the bundled database, creates its
# database and user, generates the application key, runs the Bagisto
# installer, seeds the demo products and builds the search indexes, then shuts
# the database down cleanly. The populated data directory is baked into this
# layer.
# ---------------------------------------------------------------------------
COPY shared/build-install.sh /tmp/build-install.sh
RUN mkdir -p /docker-entrypoint-initdb.d \
    && cp /usr/local/share/bagisto/db/init.sql /docker-entrypoint-initdb.d/init.sql \
    && chmod +x /usr/local/share/bagisto/db/*.sh \
    && . /usr/local/share/bagisto/db/engine.sh \
    && sed -i "s/^DB_CONNECTION=.*/DB_CONNECTION=$(db_connection)/" /var/www/bagisto/.env \
    && sed -i "s/^DB_PORT=.*/DB_PORT=$(db_default_port)/" /var/www/bagisto/.env \
    && chmod +x /tmp/build-install.sh \
    && DB_ENGINE=${DB_ENGINE} bash /tmp/build-install.sh \
    && rm /tmp/build-install.sh


# ---------------------------------------------------------------------------
# PHP Configuration
#
# Applied to both the Apache SAPI and the CLI.
# ---------------------------------------------------------------------------
COPY shared/php.ini /etc/php/${PHP_VERSION}/apache2/conf.d/99-production.ini
COPY shared/php.ini /etc/php/${PHP_VERSION}/cli/conf.d/99-production.ini


# ---------------------------------------------------------------------------
# Apache Configuration
# ---------------------------------------------------------------------------
COPY apache/config/vhost.conf /etc/apache2/sites-available/000-default.conf
RUN a2enmod rewrite headers expires proxy proxy_http proxy_wstunnel \
    && a2dissite 000-default >/dev/null 2>&1 || true \
    && a2ensite 000-default \
    && rm -f /var/www/html/index.html


# ---------------------------------------------------------------------------
# Supervisor Configuration
# ---------------------------------------------------------------------------
COPY apache/config/supervisord.conf /etc/supervisor/conf.d/bagisto.conf
COPY shared/db/${DB_ENGINE}/supervisord.conf /etc/supervisor/conf.d/database.conf
COPY shared/workers/supervisord.conf /etc/supervisor/conf.d/workers.conf
COPY shared/workers/job-log.sh /usr/local/bin/bagisto-job-log
RUN chmod +x /usr/local/bin/bagisto-job-log


# ---------------------------------------------------------------------------
# Scheduler
#
# Cron runs Laravel's scheduler every minute from /etc/cron.d/bagisto, which
# it reads only while nobody but root can write to it. The jobs the packages
# drop in are removed: none ran before the image had cron, and logrotate's,
# on the PostgreSQL images, cannot make the web server reopen its logs.
# The pam_loginuid module is made optional because a container cannot change
# a login UID the host has set, and cron would then skip every job without a
# word.
# ---------------------------------------------------------------------------
COPY shared/workers/crontab /etc/cron.d/bagisto
RUN chmod 0644 /etc/cron.d/bagisto \
    && find /etc/cron.d /etc/cron.hourly /etc/cron.daily /etc/cron.weekly /etc/cron.monthly -type f ! -name bagisto ! -name .placeholder -delete \
    && sed -i 's/^session\s\+required\s\+pam_loginuid\.so/session    optional     pam_loginuid.so/' /etc/pam.d/cron


# ---------------------------------------------------------------------------
# Runtime Directories
# ---------------------------------------------------------------------------
RUN mkdir -p /var/log/supervisor /var/log/bagisto


# ---------------------------------------------------------------------------
# Permissions
# ---------------------------------------------------------------------------
RUN chown -R www-data:www-data /var/www/bagisto \
    && chmod -R 775 storage bootstrap/cache \
    && find storage bootstrap/cache -type d -exec chmod g+s {} +


# ---------------------------------------------------------------------------
# Entrypoint
# ---------------------------------------------------------------------------
COPY shared/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh


# ---------------------------------------------------------------------------
# Cleanup
# ---------------------------------------------------------------------------
RUN apt-get autoremove -y \
    && rm -rf /var/lib/apt/lists/* /tmp/* /var/tmp/*


EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["/usr/bin/supervisord", "-n", "-c", "/etc/supervisor/supervisord.conf"]
