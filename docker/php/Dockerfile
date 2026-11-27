FROM php:8.2.33-apache-bookworm

ARG CODEIGNITER_VERSION=4.7.4

RUN apt-get update \
    && apt-get upgrade -y \
    && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libldap2-dev \
        libpq-dev \
        libicu-dev \
        postgresql-client \
    && docker-php-ext-configure ldap \
    && docker-php-ext-install pdo_pgsql pgsql intl ldap \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/sites-available/000-default.conf \
        /etc/apache2/apache2.conf

COPY --from=composer:2.8.11 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock /tmp/rvscope-dependencies/
RUN composer create-project "codeigniter4/appstarter:${CODEIGNITER_VERSION}" /opt/ci4-app --no-install --no-interaction \
    && cp /tmp/rvscope-dependencies/composer.json /tmp/rvscope-dependencies/composer.lock /opt/ci4-app/ \
    && composer install --working-dir=/opt/ci4-app --no-dev --no-interaction --prefer-dist \
    && rm -rf /opt/ci4-app/.git

COPY docker/php/apache.conf /etc/apache2/conf-available/ci4.conf
COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
COPY docker/php/daily-alert-worker.sh /usr/local/bin/daily-alert-worker.sh
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-custom.ini
RUN chmod 644 /usr/local/etc/php/conf.d/zz-custom.ini
RUN a2enconf ci4


#habilitar modulos e site SSL
RUN a2enmod rewrite ssl
RUN grep -q '^Listen 8443$' /etc/apache2/ports.conf || echo 'Listen 8443' >> /etc/apache2/ports.conf
RUN a2dissite default-ssl || true

#habilityar conf custom's SSL
COPY docker/php/apache-ssl.conf /etc/apache2/conf-available/ci4-ssl.conf
RUN a2enconf ci4-ssl

# Inclui o codigo da aplicacao na imagem para uso autocontido em producao.
# No ambiente de desenvolvimento, o bind mount de ./app em /srv/app
# definido no docker-compose.yaml sobrescreve este conteudo.
COPY app/ /srv/app/
RUN find /srv/app -type f -name '*.php' -print0 \
    | xargs -0 -n1 php -l

WORKDIR /var/www/html

RUN chmod +x /usr/local/bin/entrypoint.sh /usr/local/bin/daily-alert-worker.sh

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
