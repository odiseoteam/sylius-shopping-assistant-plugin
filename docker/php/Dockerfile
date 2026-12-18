# The development PHP image with headless Chromium and its driver, for the @javascript Behat
# scenarios (etc/behat.sh). CI runs them on the runner's own Chrome.
FROM ghcr.io/sylius/sylius-php:8.3-fixuid-xdebug-alpine

USER root
RUN apk add --no-cache chromium chromium-chromedriver
USER sylius:sylius
