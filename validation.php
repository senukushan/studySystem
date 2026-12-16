<?php
/**
 * Pure input-validation helpers (no session / DB access).
 * Kept separate from auth.php so they can be unit-tested without a database.
 */

/** Validate signup input. Returns an array of error strings (empty = valid). */
function validate_signup(array $input): array
{
    $errors = [];

    $fullname = trim((string) ($input['fullname'] ?? ''));
    if ($fullname === '') {
        $errors[] = 'Full name is required.';
    } elseif (mb_strlen($fullname) < 2 || mb_strlen($fullname) > 100) {
        $errors[] = 'Full name must be between 2 and 100 characters.';
    }

    $registrationNumber = trim((string) ($input['registration_number'] ?? ''));
    if ($registrationNumber === '') {
        $errors[] = 'Registration number is required.';
    } elseif (mb_strlen($registrationNumber) > 50) {
        $errors[] = 'Registration number must be at most 50 characters.';
    }

    $email = trim((string) ($input['email'] ?? ''));
    if ($email === '') {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
        $errors[] = 'Please enter a valid email address.';
    }

    $username = trim((string) ($input['username'] ?? ''));
    if ($username === '') {
        $errors[] = 'Username is required.';
    } elseif (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
        $errors[] = 'Username must be 3-30 characters: letters, numbers and underscores only.';
    }

    // NOTE: passwords are intentionally NOT trimmed — spaces can be part of a password.
    $password = (string) ($input['password'] ?? '');
    if ($password === '') {
        $errors[] = 'Password is required.';
    } elseif (mb_strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    } elseif (mb_strlen($password) > 255) {
        $errors[] = 'Password must be at most 255 characters long.';
    }

    return $errors;
}

/** Validate login input. Returns an array of error strings (empty = valid). */
function validate_login(array $input): array
{
    $errors = [];
    $username = trim((string) ($input['username'] ?? ''));
    $password = (string) ($input['password'] ?? '');
    if ($username === '') {
        $errors[] = 'Username is required.';
    }
    if ($password === '') {
        $errors[] = 'Password is required.';
    }
    return $errors;
}

/** Validate a chat message body. Returns an array of error strings. */
function validate_message(array $input): array
{
    $errors = [];
    $body = trim((string) ($input['body'] ?? ''));
    if ($body === '') {
        $errors[] = 'Message cannot be empty.';
    } elseif (mb_strlen($body) > 2000) {
        $errors[] = 'Message must be at most 2000 characters.';
    }
    return $errors;
}

/** The allow-list of classes that can be registered for. */
function allowed_class_names(): array
{
    return [
        'Engineering Mathematics 3',
        'Introduction To Python',
        'Electronics 2',
    ];
}

function is_valid_class_name($className): bool
{
    return is_string($className) && in_array($className, allowed_class_names(), true);
}

/** Validate a new password (signup / reset). Returns error strings. */
function validate_password($password): array
{
    $errors = [];
    $password = (string) $password;
    if ($password === '') {
        $errors[] = 'Password is required.';
    } elseif (mb_strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    } elseif (mb_strlen($password) > 255) {
        $errors[] = 'Password must be at most 255 characters long.';
    }
    return $errors;
}
