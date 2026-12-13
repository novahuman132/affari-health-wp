# Local replica's wordpress image: the stock one plus wp-cli.
FROM wordpress:php8.2-apache
RUN curl -fsSL -o /usr/local/bin/wp https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar \
 && chmod 755 /usr/local/bin/wp
