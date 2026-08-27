#!/bin/bash

URL="http://localhost"
LOG_FILE="/var/www/html/cron_jobs"

TIMESTAMP=$(date '+%Y-%m-%d %H:%M:%S')
STATUS=$(curl -s -o /dev/null -w '%{http_code}' --max-time 10 "$URL")

echo "$TIMESTAMP | HTTP $STATUS" >> "$LOG_FILE"
chmod 755 $LOG_FILE