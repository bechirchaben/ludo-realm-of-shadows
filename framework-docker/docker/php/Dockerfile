# Image PHP-FPM du projet : PHP + extension PostgreSQL + Composer + Dart Sass.
# Ordre des instructions : du plus stable au plus changeant (cache de Docker).

FROM php:8.3-fpm

# 1) Paquets système : libpq-dev sert à compiler pdo_pgsql, unzip à Composer.
#    Le cache apt est vidé dans la MÊME instruction, sinon il reste dans la couche.
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip libpq-dev \
    && rm -rf /var/lib/apt/lists/*

# 2) Extension PHP pour PostgreSQL.
RUN docker-php-ext-install pdo_pgsql

# 3) Composer (autoload PSR-4) : seulement le binaire de l'image officielle.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# 4) Dart Sass (compilation des styles), version autonome officielle : Node
#    n'est pas nécessaire. Fonctionne sur PC et sur Mac (puce ARM).
ARG SASS_VERSION=1.107.1
RUN case "$(dpkg --print-architecture)" in \
        amd64) arch=x64 ;; \
        arm64) arch=arm64 ;; \
        *) echo "Architecture non prévue" >&2; exit 1 ;; \
    esac \
    && curl -fsSL "https://github.com/sass/dart-sass/releases/download/${SASS_VERSION}/dart-sass-${SASS_VERSION}-linux-${arch}.tar.gz" \
        | tar -xz -C /opt \
    && ln -s /opt/dart-sass/sass /usr/local/bin/sass \
    && sass --version

# 5) Configuration PHP-FPM : le fichier le plus modifiable, donc en dernier.
COPY conf/php-fpm/www.conf /usr/local/etc/php-fpm.d/www.conf

# Le code du projet est monté ici par compose.yaml.
WORKDIR /var/www/html

EXPOSE 9000

CMD ["php-fpm"]
