<?php
declare(strict_types=1);

/**
 * Purpose: Strict PHP schema validator mirroring zod checks for structured Groq JSON responses.
 * Inputs: $data (mixed), $schema (array JSON-schema-like definition).
 * Outputs: Array ['ok' => bool, 'error' => string|null].
 * Security notes: Rejects malformed types, missing required keys, and unexpected enum values before app logic uses AI output.
 * Uses: call_groq_json().
 */

/**
 * Validate decoded JSON data against a lightweight recursive schema definition.
 *
 * @param mixed $data Decoded JSON value.
 * @param array<string, mixed> $schema Schema with type, required, properties, items, enum.
 * @param string $path Dot path for error diagnostics.
 * @return array{ok: bool, error: string|null}
 */
function validate_ai_schema(mixed $data, array $schema, string $path = 'root'): array
{
    $type = (string) ($schema['type'] ?? '');
    if (isset($schema['enum']) && is_array($schema['enum']) && !in_array($data, $schema['enum'], true)) {
        return ['ok' => false, 'error' => "Invalid enum value at {$path}."];
    }

    if ($type === 'object') {
        if (!is_array($data)) {
            return ['ok' => false, 'error' => "Expected object at {$path}."];
        }
        foreach ($schema['required'] ?? [] as $reqKey) {
            if (!array_key_exists((string) $reqKey, $data)) {
                return ['ok' => false, 'error' => "Missing required key {$path}.{$reqKey}."];
            }
        }
        foreach ($schema['properties'] ?? [] as $prop => $subSchema) {
            if (!array_key_exists((string) $prop, $data) || !is_array($subSchema)) {
                continue;
            }
            $res = validate_ai_schema($data[$prop], $subSchema, "{$path}.{$prop}");
            if (!$res['ok']) {
                return $res;
            }
        }
        return ['ok' => true, 'error' => null];
    }

    if ($type === 'array') {
        if (!is_array($data) || !array_is_list($data)) {
            return ['ok' => false, 'error' => "Expected array at {$path}."];
        }
        if (isset($schema['items']) && is_array($schema['items'])) {
            foreach ($data as $idx => $item) {
                $res = validate_ai_schema($item, $schema['items'], "{$path}[{$idx}]");
                if (!$res['ok']) {
                    return $res;
                }
            }
        }
        return ['ok' => true, 'error' => null];
    }

    if ($type === 'string') {
        return is_string($data) ? ['ok' => true, 'error' => null] : ['ok' => false, 'error' => "Expected string at {$path}."];
    }
    if ($type === 'integer') {
        return is_int($data) ? ['ok' => true, 'error' => null] : ['ok' => false, 'error' => "Expected integer at {$path}."];
    }
    if ($type === 'number') {
        return (is_int($data) || is_float($data)) ? ['ok' => true, 'error' => null] : ['ok' => false, 'error' => "Expected number at {$path}."];
    }
    if ($type === 'boolean') {
        return is_bool($data) ? ['ok' => true, 'error' => null] : ['ok' => false, 'error' => "Expected boolean at {$path}."];
    }

    return ['ok' => true, 'error' => null];
}
