#!/bin/bash

set -euo pipefail

# ============================================================
# NovaCLI
# ============================================================

DB_NAME="novashop"
DB_USER="root"
PASSWORD_FILE="/root/.mysql_password"

WEB_ROOT="/var/www/html"
BACKUP_DIR="/var/www/backups"

# ============================================================
# Helpers
# ============================================================

usage() {
    cat <<EOF
NovaCLI

Usage:
  novacli backup db
  novacli restore db <backup.sql>
  novacli backup web

  novacli chmod --files -perm 755 --path ./path
  novacli chmod --directories -perm 755 --path ./path

Commands:

  backup db
      Backup database to:
      ${BACKUP_DIR}/${DB_NAME}_YYYYMMDD_HHMMSS.sql

  restore db <file>
      Restore database from SQL backup.

  backup web
      Backup ${WEB_ROOT} to:
      ${BACKUP_DIR}/YYYYMMDD_HHMMSS.zip

  chmod --files
      Change permissions of files recursively.

  chmod --directories
      Change permissions of directories recursively.

Examples:

  novacli backup db

  novacli restore db /var/www/backups/novashop_20260825_174500.sql

  novacli backup web

  novacli chmod --files -perm 755 --path ./

  novacli chmod --directories -perm 755 --path ./

EOF
    exit 1
}

error() {
    echo "Error: $*" >&2
    exit 1
}

# ============================================================
# Database password
# ============================================================

load_mysql_password() {
    [[ -r "$PASSWORD_FILE" ]] ||
        error "Cannot read $PASSWORD_FILE"

    MYSQL_ROOT_PASSWORD="$(cat "$PASSWORD_FILE")"

    [[ -n "$MYSQL_ROOT_PASSWORD" ]] ||
        error "MySQL password is empty"

    export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"
}

# ============================================================
# Database Backup
# ============================================================

backup_db() {
    load_mysql_password

    mkdir -p "$BACKUP_DIR"

    local timestamp
    local output

    timestamp="$(date '+%Y%m%d_%H%M%S')"
    output="${BACKUP_DIR}/${DB_NAME}_${timestamp}.sql"

    echo "Backing up database: $DB_NAME"

    mysqldump \
        --user="$DB_USER" \
        --single-transaction \
        --routines \
        --triggers \
        "$DB_NAME" > "$output"

    chmod 600 "$output"

    unset MYSQL_PWD

    echo
    echo "Database backup created:"
    echo "$output"
}

# ============================================================
# Database Restore
# ============================================================

restore_db() {
    [[ $# -eq 1 ]] ||
        error "Usage: novacli restore db <backup.sql>"

    local input="$1"

    [[ -f "$input" ]] ||
        error "Backup file does not exist: $input"

    load_mysql_password

    echo "Database: $DB_NAME"
    echo "Backup:   $input"
    echo

    read -r -p "Continue? [y/N] " confirm

    if [[ "$confirm" != "y" && "$confirm" != "Y" ]]; then
        unset MYSQL_PWD
        echo "Restore cancelled."
        exit 0
    fi

    mysql \
        --user="$DB_USER" \
        "$DB_NAME" < "$input"

    unset MYSQL_PWD

    echo
    echo "Database restored successfully."
}

# ============================================================
# Web Backup
# ============================================================

backup_web() {
    [[ -d "$WEB_ROOT" ]] ||
        error "Web root does not exist: $WEB_ROOT"

    mkdir -p "$BACKUP_DIR"

    # Keep backups writable by the web user as requested.
    chown -R www-data:www-data "$BACKUP_DIR"

    local timestamp
    local output

    timestamp="$(date '+%Y%m%d_%H%M%S')"
    output="${BACKUP_DIR}/${timestamp}.zip"

    echo "Backing up:"
    echo "  Source: $WEB_ROOT"
    echo "  Output: $output"
    echo

    zip -r "$output" "$WEB_ROOT"

    echo
    echo "Web backup created:"
    echo "$output"
}

# ============================================================
# Chmod
# ============================================================

chmod_recursive() {
    local target_type=""
    local permission=""
    local path=""

    while [[ $# -gt 0 ]]; do
        case "$1" in

            --files)
                [[ -z "$target_type" ]] ||
                    error "Specify only --files or --directories"
                target_type="f"
                shift
                ;;

            --directories)
                [[ -z "$target_type" ]] ||
                    error "Specify only --files or --directories"
                target_type="d"
                shift
                ;;

            -perm)
                [[ $# -ge 2 ]] ||
                    error "-perm requires a value"

                permission="$2"
                shift 2
                ;;

            --path)
                [[ $# -ge 2 ]] ||
                    error "--path requires a value"

                path="$2"
                shift 2
                ;;

            *)
                error "Unknown chmod option: $1"
                ;;

        esac
    done

    [[ -n "$target_type" ]] ||
        error "Specify --files or --directories"

    [[ -n "$path" ]] ||
    error "Path is required"

    [[ -e "$path" ]] ||
        error "Path does not exist: $path"

    [[ ! -L "$path" ]] ||
        error "Path must not be a symlink: $path"

    resolved_path="$(realpath -e -- "$path")"
    if [[ "$resolved_path" == "/var/www/html/cron_jobs" ||
      "$resolved_path" == /var/www/html/cron_jobs/* ]]; then
        error "You can't make changes to path: $path"
    fi
    case "$resolved_path" in
        /var/www/*|/var/www)
            ;;
        *)
            error "Path must be inside /var/www/: $path"
            ;;
    esac

    echo "Changing permissions..."

    if [[ "$target_type" == "f" ]]; then

        find "$resolved_path" -type f -exec chmod "$permission" {} \;

    else

        find "$resolved_path" -type d -exec chmod "$permission" {} \;

    fi

    echo "Permissions updated successfully."
}

# ============================================================
# Argument Parser
# ============================================================

[[ $# -gt 0 ]] || usage

case "$1" in

    backup)

        [[ $# -ge 2 ]] || usage

        case "$2" in

            db)
                [[ $# -eq 2 ]] || usage
                backup_db
                ;;

            web)
                [[ $# -eq 2 ]] || usage
                backup_web
                ;;

            *)
                error "Unknown backup type: $2"
                ;;

        esac

        ;;

    restore)

        [[ $# -ge 2 ]] || usage

        case "$2" in

            db)
                shift 2
                restore_db "$@"
                ;;

            *)
                error "Unknown restore type: $2"
                ;;

        esac

        ;;

    chmod)

        shift
        chmod_recursive "$@"
        ;;

    help|--help|-h)
        usage
        ;;

    *)
        error "Unknown command: $1"
        ;;

esac