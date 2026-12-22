FROM composer:2 AS dependencies
FROM php:8.6-cli
RUN docker-php-ext-install mysqli
COPY --from=dependencies /usr/bin/composer /usr/local/bin/composer
WORKDIR /app
COPY composer.json composer.lock ./
COPY bin/setup.php bin/
COPY database/password_policy.sql database/session_policy.sql database/policy_settings.sql database/schema.sql database/*_procedures.sql database/
COPY src/ src/
COPY public/index.php public/
COPY templates/page.php templates/
COPY tests/unit/run.php tests/unit/
COPY tests/integration/run.php tests/integration/
