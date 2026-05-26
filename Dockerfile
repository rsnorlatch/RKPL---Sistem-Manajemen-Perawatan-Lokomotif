FROM php:8.3-apache

RUN docker-php-ext-install mysqli
RUN apt-get update

RUN apt-get install git -y
RUN apt-get install unzip -y

RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer   

WORKDIR /var/www/html
COPY . .
COPY ./config/php.ini /usr/local/etc/php/conf.d/custom.ini   

RUN composer install
RUN composer dump-autoload


RUN mkdir -p /var/lib/php/sessions \
    && chown -R www-data:www-data /var/lib/php/sessions \
    && chmod 755 /var/lib/php/sessions 


RUN echo "session.save_path=/var/lib/php/sessions" > /usr/local/etc/php/conf.d/sessions.ini
# RUN echo "session.save_path=\"/tmp\"" >> /opt/bitnami/php/lib/php.ini

EXPOSE 80
