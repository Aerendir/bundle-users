FROM php:8.6-cli AS bundle-users-86

# PHP extensions installer
# https://github.com/mlocati/docker-php-extension-installer
ADD https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/
RUN chmod +x /usr/local/bin/install-php-extensions

RUN apt-get update && \
    apt-get install -y --no-install-recommends \
        git \
        unzip && \
    rm -rf /var/lib/apt/lists/*

#RUN mv "$PHP_INI_DIR/php.ini" "$PHP_INI_DIR/php.ini-production";
#RUN mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini";

COPY --link .docker/php/8.6/conf.d/lib.dev.ini $PHP_INI_DIR/conf.d/

# Xdebug is built from the commit of its 3.6.0alpha1 tag: 3.5, its latest release, stops at PHP 8.5.
# Install it from PECL, as the other versions do, once it publishes a release that supports PHP 8.6.
# mbstring, which the image of PHP 8.5 ships, is no longer in the one of 8.6: PHPUnit needs it.
RUN set -eux; \
    install-php-extensions \
        ast \
        mbstring \
        xdebug/xdebug@653e0443683790877b99e4e7a8adedf84b8e298b \
        zip \
    ;

RUN rm $PHP_INI_DIR/conf.d/docker-php-ext-xdebug.ini
COPY --link .docker/php/8.6/conf.d/docker-php-ext-xdebug.ini $PHP_INI_DIR/conf.d/

# INstall composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

WORKDIR /project

COPY . .

COPY --link .docker/php/8.6/docker-php-entrypoint.sh /usr/local/bin/docker-php-entrypoint
RUN chmod +x /usr/local/bin/docker-php-entrypoint

ENTRYPOINT ["docker-php-entrypoint"]
# CMD ["/bin/sh"]
