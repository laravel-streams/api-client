<?php

namespace App\Support;

use Streams\Core\Field\Field;

/**
 * Deterministic stand-in for the fixture's generated field defaults.
 *
 * `streams:schema` renders a field's JSON-Schema `default` by *running* the
 * field's generator, so a `uuid` field with `"default": true` emitted a fresh
 * random uuid on every run. That left `schemas/todos.schema.json` permanently
 * dirty after regeneration, which is why no drift gate could cover `schemas/`:
 * a gate that is red on a clean tree is worse than no gate.
 *
 * A stream definition may name its own generator through `config.generator`,
 * which `Streams\Core\Field\Field::generate()` invokes through the container.
 * Declaring it here — rather than seeding or freezing something global —
 * keeps the committed artifact a pure function of the tracked stream
 * definitions: no randomness, no clock, no database reads, no global state,
 * and it reproduces under a bare `php artisan streams:schema` too.
 *
 * The sibling volatile default (`created_at`, `"default": "now"`) is handled in
 * `streams/todos.json` instead: `DatetimeFieldType::default()` parses the
 * configured value directly and never reaches `generate()`, so `generator` is
 * inert there and the value itself has to be the constant.
 */
class SchemaDefaults
{
    /**
     * Namespace prefix for derived sample uuids. Changing it changes every
     * derived value, so `npm run types:schema` must be re-run afterwards.
     */
    public const UUID_NAMESPACE = 'laravel-streams-api-client-fixture:';

    /**
     * Deterministic RFC 4122 version-5 sample for a generated uuid default.
     *
     * Derived from stream + handle rather than a call counter, so adding,
     * removing or reordering a field can never shift the value another field
     * emits. The fixture never persists entries, so uniqueness between sample
     * values is not a concern here; reproducibility of the artifact is.
     */
    public static function uuid(Field $field): string
    {
        $digest = sha1(self::UUID_NAMESPACE . ($field->stream?->id ?? 'fixture') . '.' . $field->handle);

        return sprintf(
            '%08s-%04s-%04x-%04x-%12s',
            substr($digest, 0, 8),
            substr($digest, 4, 4),
            (hexdec(substr($digest, 8, 4)) & 0x0fff) | 0x5000,
            (hexdec(substr($digest, 12, 4)) & 0x3fff) | 0x8000,
            substr($digest, 16, 12),
        );
    }
}
