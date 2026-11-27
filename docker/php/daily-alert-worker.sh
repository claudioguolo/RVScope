#!/bin/sh
# Executed as the application user. Each tick opens a fresh database connection.
cd /var/www/html || exit 1
while true; do
    timeout 300 php spark rvscope:alert-missing-host-data
    sleep 60
done
