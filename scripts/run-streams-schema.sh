#!/usr/bin/env bash
#
# Regenerate the committed schemas/ {id}.schema.json files from the Laravel
# fixture app in schemas/fixture using the real streams:schema command
# (streams/sdk). The committed files are this command's output — never hand
# written. Run `npm run types:sync` after this to rebuild entry types, or rely
# on CI (types.yml) to do both on every PR.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
FIXTURE="$ROOT/schemas/fixture"
OUTPUT="$ROOT/schemas"

if [[ ! -f "$FIXTURE/.env" ]]; then
    cp "$FIXTURE/.env.example" "$FIXTURE/.env"
    (cd "$FIXTURE" && php artisan key:generate --force --no-interaction >/dev/null)
fi

if [[ ! -f "$FIXTURE/database/database.sqlite" ]]; then
    touch "$FIXTURE/database/database.sqlite"
fi

# streams:schema resolves --path relative to the fixture's working directory.
REL_OUTPUT="$(node -e 'const p=require("node:path");console.log(p.relative(process.argv[1], process.argv[2]))' "$FIXTURE" "$OUTPUT")"

# The artifact is defined against an *empty* database. The `users` stream's
# `"default": "increment"` is not a constant — IntegerFieldType::default() reads
# the live table (last id + 1, else the field's min rule) — so rows left over
# from an earlier run silently change schemas/users.schema.json. migrate:fresh
# reproduces the empty database a clean CI checkout gets, which is what makes
# the schemas/ drift gate green on a clean tree everywhere, not just on CI.
(cd "$FIXTURE" && php artisan migrate:fresh --force --no-interaction >/dev/null)
(cd "$FIXTURE" && php artisan streams:schema --path="$REL_OUTPUT")
