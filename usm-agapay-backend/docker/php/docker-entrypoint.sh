#!/bin/sh
set -e

# Recreate Laravel's public storage link at runtime. Any stale, broken, or
# Windows-specific junction is removed first (only the link itself, never
# recursed), so `storage:link --relative` can always create a clean link
# that is valid on Windows hosts and inside the container.
if [ -L public/storage ] || [ -e public/storage ]; then
    rm -f public/storage 2>/dev/null || true
fi

if [ ! -L public/storage ] && [ ! -e public/storage ]; then
    php artisan storage:link --relative 2>/dev/null || true
fi

exec "$@"
