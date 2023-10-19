FROM wordpress:5.7.2-php7.4-apache

COPY wordpress/wp-content /var/www/html/wp-content
COPY wordpress/wordpress.conf /etc/apache2/sites-available/
RUN a2enmod proxy_http && a2ensite wordpress && a2dissite 000-default

# ADD wp-config.php /var/www/html/
# ADD wp-settings.php /var/www/html/
# ADD https://downloads.wordpress.org/plugin/woocommerce.8.2.0.zip /var/www/html/wp-content/plugins/

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
