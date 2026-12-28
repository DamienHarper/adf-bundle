ARG PHP_VERSION
FROM php:${PHP_VERSION}-cli AS adf-bundle

WORKDIR /app

# install PHP extensions
#  - xdebug
ADD --chmod=0755 https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/
RUN install-php-extensions @composer mbstring xdebug

RUN  apt-get update && apt-get install -y --no-install-recommends \
    git \
    && rm -rf /var/lib/apt/lists/*

CMD [ "php" ]
