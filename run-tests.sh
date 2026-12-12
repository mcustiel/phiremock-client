#!/usr/bin/env bash

./vendor/bin/phpunit && \
./vendor/bin/codecept run && \
./vendor/bin/codecept -c codeception.https.yml run --env https $@
