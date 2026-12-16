<?php
/**
 * Unit tests for validation.php — pure functions, no database needed.
 */

require_once __DIR__ . '/../validation.php';

return [

    'signup accepts a fully valid submission' => function () {
        $errors = validate_signup([
            'fullname' => 'Senu Kusihan',
            'registration_number' => '2021/CS/045',
            'email' => 'senu@example.com',
            'username' => 'senu_01',
            'password' => 'correct horse battery',
        ]);
        assert_same([], $errors, 'valid signup produces no errors');
    },

    'signup rejects missing required fields' => function () {
        $errors = validate_signup([]);
        assert_true(count($errors) === 5, 'all five required fields reported');
    },

    'signup rejects malformed email' => function () {
        $errors = validate_signup([
            'fullname' => 'Test User',
            'registration_number' => '2021/CS/045',
            'email' => 'not-an-email',
            'username' => 'tester1',
            'password' => 'longenough',
        ]);
        assert_contains('valid email', implode(' ', $errors), 'invalid email rejected');
    },

    'signup rejects bad usernames' => function () {
        $bad = ['ab', 'has space', 'bad!char', str_repeat('a', 31)];
        foreach ($bad as $username) {
            $errors = validate_signup([
                'fullname' => 'Test User',
                'registration_number' => 'X1',
                'email' => 't@example.com',
                'username' => $username,
                'password' => 'longenough',
            ]);
            assert_true(count($errors) > 0, "username '$username' rejected");
        }
    },

    'signup password must be at least 8 characters' => function () {
        $errors = validate_signup([
            'fullname' => 'Test User',
            'registration_number' => 'X1',
            'email' => 't@example.com',
            'username' => 'tester1',
            'password' => 'short',
        ]);
        assert_contains('8 characters', implode(' ', $errors), 'short password rejected');
    },

    'signup does not trim passwords (spaces are valid in a password)' => function () {
        // 8 characters including a trailing space: must NOT fail the length check
        // just because whitespace exists — and must not be silently trimmed.
        $errors = validate_signup([
            'fullname' => 'Test User',
            'registration_number' => 'X1',
            'email' => 't@example.com',
            'username' => 'tester1',
            'password' => 'abcdefgh ',
        ]);
        assert_same([], $errors, 'password with trailing space accepted as-is');
    },

    'login rejects empty username and password' => function () {
        $errors = validate_login(['username' => '', 'password' => '']);
        assert_same(2, count($errors), 'both empty fields reported');
    },

    'login accepts non-empty credentials' => function () {
        $errors = validate_login(['username' => 'someone', 'password' => 'secret']);
        assert_same([], $errors, 'filled login produces no errors');
    },

    'message body must not be empty' => function () {
        $errors = validate_message(['body' => '   ']);
        assert_same(1, count($errors), 'blank message rejected');
    },

    'message body capped at 2000 characters' => function () {
        $errors = validate_message(['body' => str_repeat('x', 2001)]);
        assert_contains('2000', implode(' ', $errors), 'oversized message rejected');
        $errors = validate_message(['body' => str_repeat('x', 2000)]);
        assert_same([], $errors, 'exactly 2000 characters accepted');
    },

    'class allow-list contains exactly the three offered classes' => function () {
        assert_same(
            ['Engineering Mathematics 3', 'Introduction To Python', 'Electronics 2'],
            allowed_class_names(),
            'allow-list matches the catalogue'
        );
    },

    'class allow-list rejects anything not offered' => function () {
        assert_true(is_valid_class_name('Electronics 2'), 'offered class accepted');
        assert_true(!is_valid_class_name('Hacking 101'), 'unoffered class rejected');
        assert_true(!is_valid_class_name(null), 'non-string rejected');
        assert_true(!is_valid_class_name(['Electronics 2']), 'array rejected');
    },

    'password validator mirrors signup rules' => function () {
        assert_same([], validate_password('longenough'), 'valid password accepted');
        assert_contains('8 characters', implode(' ', validate_password('short')), 'short rejected');
        assert_contains('required', implode(' ', validate_password('')), 'empty rejected');
    },

];
