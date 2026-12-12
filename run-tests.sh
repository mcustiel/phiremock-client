#!/usr/bin/env bash

CERT_DIR="tests/acceptance/_data"
if [ ! -f "$CERT_DIR/certificate-cert.pem" ] || [ ! -f "$CERT_DIR/certificate-key.key" ]; then
    openssl req -x509 -newkey rsa:2048 -nodes \
        -keyout "$CERT_DIR/certificate-key.key" \
        -out "$CERT_DIR/certificate-cert.pem" \
        -days 1 -subj "/CN=localhost"
fi

./vendor/bin/phpunit && \
./vendor/bin/codecept run && \
./vendor/bin/codecept -c codeception.https.yml run --env https $@
