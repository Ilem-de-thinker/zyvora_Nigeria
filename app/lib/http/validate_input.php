<?php
declare(strict_types=1);

/**
 * Purpose: Validate an associative input array against Respect\Validation rules.
 * Inputs: $input (array), $rules (array of field => [Validatable, message]).
 * Outputs: Associative array of field => first error message (empty array when valid).
 * Security notes: Treats missing fields as null so optional/required checks behave predictably.
 * Uses: vendor/autoload.php (respect/validation).
 */

use Respect\Validation\Validatable;

/**
 * Run validation rules over input data and return field-keyed error messages.
 *
 * @param array<string, mixed> $input Raw request input (e.g., $_POST).
 * @param array<string, array{rule: Validatable, message: string}> $rules Validation definitions per field.
 * @return array<string, string> Map of field name to user-facing error message.
 */
function validate_input(array $input, array $rules): array
{
    $errors = [];

    foreach ($rules as $field => $config) {
        $value = $input[$field] ?? null;

        // Trim strings before validation so whitespace-only values cannot pass non-empty checks.
        if (is_string($value)) {
            $value = trim($value);
        }

        if (!$config['rule']->validate($value)) {
            $errors[$field] = $config['message'];
        }
    }

    return $errors;
}
