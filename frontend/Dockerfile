FROM php:8.2-apache

COPY . /var/www/html/

RUN a2enmod rewrite

RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf

EXPOSE 80
