<?php
/**
 * Tests for the security helpers in auth.php (escaping, CSRF, flash/old input).
 * Runs in CLI: session_start() works, header() is a harmless no-op.
 */

require_once __DIR__ . '/../auth.php';

return [

    'e() escapes HTML metacharacters' => function () {
        assert_same(
            '&lt;script&gt;alert(1)&lt;/script&gt;',
            e('<script>alert(1)</script>'),
            'angle brackets escaped'
        );
        assert_same('a&quot;b&#039;c', e('a"b\'c'), 'quotes escaped');
        assert_same('', e(null), 'null becomes empty string');
    },

    'csrf token is a 64-char hex string' => function () {
        $token = csrf_token();
        assert_true((bool) preg_match('/^[a-f0-9]{64}$/', $token), 'token format is 64 hex chars');
        assert_same($token, csrf_token(), 'token is stable across calls');
    },

    'csrf_field embeds the current token' => function () {
        assert_contains('name="csrf_token"', csrf_field(), 'field carries the token name');
        assert_contains(csrf_token(), csrf_field(), 'field carries the actual token');
    },

    'verify_csrf rejects a missing or wrong token' => function () {
        unset($_POST['csrf_token']);
        assert_true(!verify_csrf(), 'missing token rejected');
        $_POST['csrf_token'] = 'deadbeef';
        assert_true(!verify_csrf(), 'wrong token rejected');
        $_POST['csrf_token'] = '';
        assert_true(!verify_csrf(), 'empty token rejected');
        unset($_POST['csrf_token']);
    },

    'verify_csrf accepts the session token' => function () {
        $_POST['csrf_token'] = csrf_token();
        assert_true(verify_csrf(), 'correct token accepted');
        unset($_POST['csrf_token']);
    },

    'flash messages are written once and read once' => function () {
        flash('error', 'Try again');
        assert_same('Try again', get_flash('error'), 'first read returns the message');
        assert_same(null, get_flash('error'), 'second read returns null (consumed)');
    },

    'old input survives a failed submit and is sticky once' => function () {
        set_old(['username' => 'alice']);
        assert_same('alice', get_old('username'), 'old value available');
        assert_same('', get_old('username'), 'old value consumed after read');
    },

    'login state helpers reflect the session' => function () {
        unset($_SESSION['username'], $_SESSION['user_id']);
        assert_true(!is_logged_in(), 'logged out by default');
        assert_same(null, current_username(), 'no username');
        assert_same(null, current_user_id(), 'no user id');

        $_SESSION['username'] = 'alice';
        $_SESSION['user_id'] = '42';
        assert_true(is_logged_in(), 'logged in once username set');
        assert_same('alice', current_username(), 'username returned');
        assert_same(42, current_user_id(), 'user id cast to int');

        unset($_SESSION['username'], $_SESSION['user_id']);
    },

];
