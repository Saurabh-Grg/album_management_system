
<?php

/**
 * Application Validation Functions
 *
 * Contains reusable server-side validation
 * functions for albums, artists and tracks.
 */

// Load application configuration and helper functions.
require_once __DIR__ . '/functions.php';


/*
|--------------------------------------------------------------------------
| Required Field Validation
|--------------------------------------------------------------------------
*/

/**
 * Check whether a value has been provided.
 *
 * @param mixed $value
 * @return bool
 */
function isRequired($value): bool
{
    if (!is_string($value) && !is_numeric($value)) {
        return false;
    }

    return trim((string) $value) !== '';
}


/*
|--------------------------------------------------------------------------
| String Length Validation
|--------------------------------------------------------------------------
*/

/**
 * Check whether a string is within the allowed length.
 *
 * @param string $value
 * @param int $maximum
 * @return bool
 */
function isWithinMaxLength(string $value, int $maximum): bool
{
    return mb_strlen(trim($value), 'UTF-8') <= $maximum;
}


/**
 * Check whether a string meets the minimum length.
 *
 * @param string $value
 * @param int $minimum
 * @return bool
 */
function isWithinMinLength(string $value, int $minimum): bool
{
    return mb_strlen(trim($value), 'UTF-8') >= $minimum;
}


/*
|--------------------------------------------------------------------------
| Integer Validation
|--------------------------------------------------------------------------
*/

/**
 * Check whether a value is a positive integer.
 *
 * @param mixed $value
 * @return bool
 */
function isPositiveInteger($value): bool
{
    if (is_int($value)) {
        return $value > 0;
    }

    if (!is_string($value) || $value === '') {
        return false;
    }

    return filter_var(
        $value,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    ) !== false;
}


/*
|--------------------------------------------------------------------------
| Numeric Validation
|--------------------------------------------------------------------------
*/

/**
 * Check whether a value is a non-negative number.
 *
 * @param mixed $value
 * @return bool
 */
function isNonNegativeNumber($value): bool
{
    if (!is_scalar($value) || trim((string) $value) === '') {
        return false;
    }

    return is_numeric($value) && (float) $value >= 0;
}


/*
|--------------------------------------------------------------------------
| Price Validation
|--------------------------------------------------------------------------
*/

/**
 * Validate a price with up to two decimal places.
 *
 * Chinook UnitPrice uses DECIMAL(3,2), so the
 * allowed range is 0.00 to 9.99.
 *
 * @param mixed $value
 * @return bool
 */
function isValidPrice($value): bool
{
    if (!is_scalar($value)) {
        return false;
    }

    $value = trim((string) $value);

    if ($value === '') {
        return false;
    }

    if (!preg_match('/^\d{1,1}(\.\d{1,2})?$/', $value)) {
        return false;
    }

    return (float) $value >= 0 && (float) $value <= 9.99;
}


/*
|--------------------------------------------------------------------------
| Selection Validation
|--------------------------------------------------------------------------
*/

/**
 * Check whether a submitted ID exists in a supplied list.
 *
 * The list should contain IDs retrieved from the database.
 *
 * @param mixed $submittedId
 * @param array $validIds
 * @return bool
 */
function isValidSelection($submittedId, array $validIds): bool
{
    if (!isPositiveInteger($submittedId)) {
        return false;
    }

    $validIds = array_map('strval', $validIds);

    return in_array((string) $submittedId, $validIds, true);
}


/*
|--------------------------------------------------------------------------
| Validation Error Helper
|--------------------------------------------------------------------------
*/

/**
 * Add a validation error to an error collection.
 *
 * @param array $errors
 * @param string $field
 * @param string $message
 * @return void
 */
function addValidationError(
    array &$errors,
    string $field,
    string $message
): void {
    $errors[$field] = $message;
}
