# Committed streams:schema output

Every `*.schema.json` file here is the direct output of Laravel's
`streams:schema` command (`streams/sdk`) run against the fixture app in
[`fixture/`](fixture/). **Never edit these by hand.** They target
**`streams/api` `^1.0`** (installed as `1.0.x-dev` in `fixture/composer.json`).

The four streams are:

- `streams` — core-registered stream definitions
- `applications` — core-registered application definitions
- `todos` — the `todos` stream defined in the fixture
- `users` — the eloquent `users` stream defined in the fixture

## Regenerating

```bash
# Re-run streams:schema against the fixture and rewrite the files here
npm run types:schema

# Then rebuild the entry interfaces in types/entries.generated.d.ts
npm run types:generate
```

`scripts/generate-types.mjs` turns these `{id}.schema.json` files into the
`*Entry` interfaces and the `StreamId` / `StreamEntryMap` types exported by
`src/index.d.ts`. CI ([`.github/workflows/types.yml`](../.github/workflows/types.yml))
regenerates everything on every PR and fails if the committed `types/` drift
from the schema output.

## Checking a change

```bash
npm run types:schema    # regenerate these files from the fixture
npm run schemas:check   # fail if a committed schema is now uncommitted-dirty
npm run types:generate  # rebuild types/entries.generated.d.ts
npm run types:check     # fail if types/ drifts from the schemas
```

`types:check` alone does **not** cover this directory: the TypeScript generator
ignores `default`, `title` and `format`, so a schema change that never reaches
the `.d.ts` — a description, a keyword, a reordering — is invisible to it.
`schemas:check` diffs the committed `schemas/*.schema.json` directly and runs on
every PR, so the wire contract is gated in its own right and not only through
its TypeScript projection.

## Determinism

These files are reproducible: `npm run types:schema` twice in a row leaves the
tree byte-identical, on any machine, which is what makes `schemas:check` green
on a clean tree.

`streams:schema` writes a field's `default` by *running* the field's generator,
and two of the fixture's defaults were generated from sources that cannot
reproduce — `todos.id` drew a fresh random uuid, `todos.created_at` read the
wall clock. Both are pinned now: `todos.id` names a deterministic generator
([`fixture/app/Support/SchemaDefaults.php`](fixture/app/Support/SchemaDefaults.php),
wired through the stream's own `config.generator`), and `todos.created_at`
carries a fixed timestamp instead of `"now"`
([`fixture/streams/todos.json`](fixture/streams/todos.json));
`DatetimeFieldType::default()` parses the configured value directly and never
consults a generator, so only the value itself can be the constant. Seeding or
freezing the app's uuid generator and clock would have worked too, but that
pins global state for every command in the fixture to serve one artifact, and
the emitted value is no more truthful either way — a sample is a sample.

Regeneration also runs `migrate:fresh`, because `users.id`'s
`"default": "increment"` reads the live table (`last id + 1`, else the field's
`min` rule) and is therefore only stable against the empty database a clean CI
checkout gets.

Anything that makes regeneration non-reproducible turns CI red instead of
leaving `schemas/` permanently dirty — that is the point of the gate.

Note: the command also copies the app-definition schema into `schemas/schemas/`.
That output is untracked and is not a published artifact, and `schemas:check`
compares tracked files only, so it is not gated.
