FROM php:8.2-apache

# Install required system dependencies for LDAP, MariaDB, and Zip
RUN apt-get update && apt-get install -y \
    libldap2-dev \
    libzip-dev \
    zip \
    unzip \
    && rm -rf /var/lib/apt/lists/*

# Configure and install LDAP, PDO/MySQL, MySQLi, and Zip extensions
RUN docker-php-ext-configure ldap --with-libdir=lib/x86_64-linux-gnu/ \
    && docker-php-ext-install ldap pdo pdo_mysql mysqli zip

# Enable Apache rewrite module
RUN a2enmod rewrite

# Copy project files into Apache web root
COPY . /var/www/html/

EXPOSE 80