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

# Proof-of-origin (POT) token server for the Video Clipper.
# YouTube bot-blocks some videos for every player client when the
# request comes from a server address. The bgutil POT provider
# (server + yt-dlp plugin, versions must match: both 2.0.2, server
# commit 26475e9d3665b972c4aeb83b4dbaafcf64b88438) lets yt-dlp
# present a proof-of-origin token for those videos. The worker
# only uses it after the normal client strategies fail, and only
# when the local server answers, so it can never break fetching
# that already works. Node.js 24.22.1 is pinned with checksums
# (Debian's nodejs package is too old; the provider needs >= 22).
RUN apt-get update && apt-get install -y --no-install-recommends curl ca-certificates xz-utils git \
    && arch="$(dpkg --print-architecture)" \
    && case "$arch" in \
         amd64) node_arch=x64; node_sha=6c172a9ab6718f7b801fb5a7bd486af2ee5e32758086a04b84fcce2aa77095e6 ;; \
         arm64) node_arch=arm64; node_sha=dbabf7a1cbf947e6059ffad2c27b80041db97dea1e553b62afdee7f13fca336e ;; \
         *) echo "Unsupported architecture: $arch" && exit 1 ;; \
       esac \
    && curl -fsSL "https://nodejs.org/dist/v24.22.1/node-v24.22.1-linux-${node_arch}.tar.xz" -o /tmp/node.tar.xz \
    && echo "$node_sha  /tmp/node.tar.xz" | sha256sum -c - \
    && tar -xJf /tmp/node.tar.xz -C /usr/local --strip-components=1 \
    && rm /tmp/node.tar.xz \
    && node --version \
    && git clone --single-branch --branch 2.0.2 --depth 1 https://github.com/Brainicism/bgutil-ytdlp-pot-provider.git /opt/bgutil-pot \
    && cd /opt/bgutil-pot/server \
    && npm ci --no-audit --no-fund \
    && npx tsc \
    && npm prune --omit=dev --no-audit --no-fund \
    && mkdir -p /usr/local/share/yt-dlp/plugins \
    && curl -fsSL https://github.com/Brainicism/bgutil-ytdlp-pot-provider/releases/download/2.0.2/bgutil-ytdlp-pot-provider.zip -o /usr/local/share/yt-dlp/plugins/bgutil-ytdlp-pot-provider.zip \
    && echo "a26b980bf6d8e8400d8f21445daa4d8381bf6183d20f0be309391f86b31e27ef  /usr/local/share/yt-dlp/plugins/bgutil-ytdlp-pot-provider.zip" | sha256sum -c - \
    && rm -rf /opt/bgutil-pot/.git /root/.npm /var/lib/apt/lists/*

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
