FROM php:8.2-cli
WORKDIR /usr/src/app
COPY bot.php .
CMD ["php", "bot.php"]
