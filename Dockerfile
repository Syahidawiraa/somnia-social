FROM php:8.2-apache

# Enable Apache modules
RUN a2enmod rewrite

# Install required PHP extensions for MySQL and GD
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    zip \
    unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo pdo_mysql gd

# Copy application files to the Apache document root
COPY . /var/www/html/

# Set correct permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

# Update Apache configuration to use the correct DocumentRoot
# Allow .htaccess to work by setting AllowOverride All
RUN echo "<Directory /var/www/html/>\n\
    Options Indexes FollowSymLinks\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>" > /etc/apache2/conf-available/override.conf \
    && a2enconf override

# Expose port 80 (Render forwards traffic to port 80 or the port specified by PORT env)
EXPOSE 80
