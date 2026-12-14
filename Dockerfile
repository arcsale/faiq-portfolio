# Faiq Imran Portfolio — Docker image for Railway (temporary deployment).
# php:8.3-apache with pdo_mysql + gd. Apache serves the site root.
FROM php:8.3-apache

# GD needs libpng / libjpeg / libwebp at build time.
# mariadb-client is needed so the entrypoint can run the first-boot
# database import with the mysql CLI.
# ffmpeg is needed so yt-dlp can merge video + audio formats and
# the Video Clipper can cut clips and burn in subtitles (libass).
# fonts-dejavu-core gives libass a real font to render them with.
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpng-dev \
        libjpeg-dev \
        libwebp-dev \
        mariadb-client \
        ffmpeg \
        fonts-dejavu-core \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql gd \
    && a2enmod rewrite headers expires \
    && rm -rf /var/lib/apt/lists/*

# yt-dlp for the video downloaders (YouTube / Facebook / Instagram).
# Standalone Linux binary, so no Python runtime is needed on the server.
# Pinned to 2026.12.06 (latest stable release); the --version check
# fails the build loudly if the download is broken. Without it, the
# tools keep their honest "not set up yet" message.
RUN apt-get update && apt-get install -y --no-install-recommends curl ca-certificates \
    && curl -fsSL https://github.com/yt-dlp/yt-dlp/releases/download/2026.12.06/yt-dlp_linux -o /usr/local/bin/yt-dlp \
    && chmod +x /usr/local/bin/yt-dlp \
    && yt-dlp --version \
    && rm -rf /var/lib/apt/lists/*

# Apache listens on $PORT (Railway) or 80 (local).
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

WORKDIR /var/www/html
COPY . /var/www/html

# Binary assets (images, CV, favicon) ship as *.b64 text files because
# the GitHub push tool cannot carry binary files. Decode them back to
# their real paths now, so the running site sees normal files.
# (The zip given to Faiq already contains the real files.)
RUN sh /var/www/html/scripts/decode-assets.sh

# Uploads (and the logo, which Settings can replace) must be writable.
RUN chown -R www-data:www-data /var/www/html/uploads /var/www/html/assets/img \
    && chmod -R 775 /var/www/html/uploads /var/www/html/assets/img

EXPOSE 80
ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
