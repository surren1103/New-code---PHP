#!/bin/sh
# CIS HRMS - idempotent persistent storage setup, run on every container
# start before Apache/PHP. Creates the storage/ subdirectories and the
# files/staff_documents and files/staff_idcard symlinks, without ever
# deleting or overwriting existing data. Safe to run on every start (fresh
# container, restart, or recreation) and safe whether or not the cis-files
# volume already has content from a previous run.

set -eu

STORAGE_ROOT="/var/www/html/storage"
FILES_ROOT="/var/www/html/files"

IMG_ROOT="/var/www/html/img"
SEED_GLOBAL_IMAGES="/usr/local/share/cis-seed/global_images"
mkdir -p "$STORAGE_ROOT/employee_photos" "$STORAGE_ROOT/statements" "$STORAGE_ROOT/staff_documents" "$STORAGE_ROOT/sessions" "$STORAGE_ROOT/global_images"

# Seed the shared global_images directory with the committed default images (payroll covers, logos). A file is copied
# only if nothing with that name exists yet, so an existing volume (and any image uploaded since) is never overwritten
# or deleted; replicas starting at the same time are safe because every step is "copy if missing".
if [ -d "$SEED_GLOBAL_IMAGES" ]; then
    for seed_file in "$SEED_GLOBAL_IMAGES"/*; do
        [ -f "$seed_file" ] || continue
        dest_file="$STORAGE_ROOT/global_images/$(basename "$seed_file")"
        if [ ! -e "$dest_file" ] && [ ! -L "$dest_file" ]; then
            cp -p "$seed_file" "$dest_file" && chown www-data:www-data "$dest_file" || true
        fi
    done
fi

# This script runs as root (before Apache/PHP drop to www-data), so a plain
# mkdir -p leaves these root-owned. On a real bind mount that is normally
# masked by host-side permissions, but a fresh container with no mount at
# all (e.g. Jenkins' regression container) gets root:root 0755 directories
# that www-data cannot write to - this is exactly what the regression
# suite's upload test (5-uploads) caught. chown is safe to re-run every
# start: it is a metadata change, never touches file contents, and is a
# no-op if ownership is already correct.
# With several replicas starting together (rolling updates, HPA scale-up) a blind chown -R walks
# and rewrites the whole shared volume on every pod start. Only recurse into a subdirectory whose
# top directory is not yet www-data:www-data (fresh volume, restored data); set CIS_STORAGE_FORCE_CHOWN=1
# to force a full pass.
chown www-data:www-data "$STORAGE_ROOT"
for sub in employee_photos statements staff_documents sessions global_images; do
    if [ "${CIS_STORAGE_FORCE_CHOWN:-0}" = "1" ] || [ "$(stat -c '%U:%G' "$STORAGE_ROOT/$sub")" != "www-data:www-data" ]; then
        chown -R www-data:www-data "$STORAGE_ROOT/$sub"
    fi
done

# PHP sessions (php-production.ini: session.save_path). Session files hold login state, so the
# directory is private to www-data. Re-asserted on every start because a mounted volume may
# have been created with other permissions; chmod on the directory never touches session files.
chmod 0700 "$STORAGE_ROOT/sessions"

# Ensures $1 (an absolute path under files/) is a symlink to $2 (an absolute
# path under storage/), without ever deleting a non-empty real directory or
# silently repointing an unexpected existing symlink. $3 is a short label
# used only in log messages.
#
# Note: this only ever inspects the exact path given in $1. A renamed backup
# directory sitting alongside it (e.g. staff_idcard.pre-migration) has a
# different name and is never matched or touched by this check.
ensure_storage_symlink() {
    target="$1"
    link_dest="$2"
    label="$3"

    if [ -L "$target" ]; then
        current=$(readlink -f "$target" 2>/dev/null || true)
        expected=$(readlink -f "$link_dest" 2>/dev/null || true)
        if [ "$current" = "$expected" ]; then
            echo "[storage-setup] OK: $target already symlinked to $link_dest"
        else
            echo "[storage-setup] ERROR ($label): $target is a symlink but points to '$current', expected '$expected'. Refusing to change it automatically." >&2
            exit 1
        fi
    elif [ -d "$target" ]; then
        if [ -z "$(ls -A "$target" 2>/dev/null)" ]; then
            rmdir "$target"
            ln -s "$link_dest" "$target"
            echo "[storage-setup] Created symlink: $target -> $link_dest (old directory was empty, safely removed)"
        else
            echo "[storage-setup] ERROR ($label): $target exists as a non-empty real directory. Refusing to delete it automatically. Manual migration required." >&2
            exit 1
        fi
    elif [ -e "$target" ]; then
        echo "[storage-setup] ERROR ($label): $target exists and is neither a directory nor a symlink. Refusing to proceed automatically." >&2
        exit 1
    else
        ln -s "$link_dest" "$target"
        echo "[storage-setup] Created symlink: $target -> $link_dest"
    fi
}

# --- files/staff_documents -> storage/staff_documents -----------------------
ensure_storage_symlink "$FILES_ROOT/staff_documents" "$STORAGE_ROOT/staff_documents" "staff_documents"

# --- files/staff_idcard -> storage/employee_photos ---------------------------
# Migrated: the original 8 photos were copied into storage/employee_photos
# (checksum-verified) and the original directory was renamed to
# staff_idcard.pre-migration (kept as a rollback copy, not deleted). This
# check only ever looks at the literal "staff_idcard" path, so the renamed
# backup directory is invisible to it and is never matched or modified here.
ensure_storage_symlink "$FILES_ROOT/staff_idcard" "$STORAGE_ROOT/employee_photos" "staff_idcard"

# --- img/global_images -> storage/global_images -------------------------------
# Uploaded payroll cover images / logos must live on the shared volume so every replica serves them. The URL
# (/img/global_images/<file>) and every page's relative path stay the same. The image has no img/global_images
# directory (Dockerfile moved it to the seed), so this normally just creates the symlink; a non-empty real directory
# is refused, never deleted.
ensure_storage_symlink "$IMG_ROOT/global_images" "$STORAGE_ROOT/global_images" "global_images"

echo "[storage-setup] Done."
