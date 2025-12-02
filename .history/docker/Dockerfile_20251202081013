FROM php:8.2-fpm

# System dependencies (minimal for Laravel + Composer + GD)
RUN apt-get update && apt-get install -y --no-install-recommends \
    curl \
    git \
    unzip \
    libxml2-dev \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libonig-dev \
    && rm -rf /var/lib/apt/lists/*


# Configure and install PHP extensions required by Laravel and image handling
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
    pdo_mysql \
    mbstring \
    dom \
    xml \
    exif \
    gd \
    pcntl \
    posix


# Redis extension via PECL
RUN pecl install redis \
    && docker-php-ext-enable redis

# Optional but useful for many apps (uncomment if you need it later)
RUN docker-php-ext-install -j"$(nproc)" bcmath

# Composer (global)
RUN curl -sS https://getcomposer.org/installer | php -- \
    --install-dir=/usr/local/bin --filename=composer

# Optional: align www-data UID/GID with host user to avoid permission issues
RUN sed -ri 's/^www-data:x:33:33:/www-data:x:1000:50:/' /etc/passwd
