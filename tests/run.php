<?php
/**
 * Dependency-free test runner.
 *
 * Usage:  php tests/run.php
 *
 * Each *Test.php file in this directory returns an array of
 * 'test name' => callable pairs. The runner reports pass/fail
 * and exits non-zero when anything fails.
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

$GLOBALS['__pass'] = 0;
$GLOBALS['__fail'] = 0;

function assert_true($condition, string $message): void
{
    if ($condition) {
        $GLOBALS['__pass']++;
        echo "  ok  - $message\n";
    } else {
        $GLOBALS['__fail']++;
        echo "  FAIL- $message\n";
    }
}

function assert_same($expected, $actual, string $message): void
{
    if ($expected === $actual) {
        $GLOBALS['__pass']++;
        echo "  ok  - $message\n";
    } else {
        $GLOBALS['__fail']++;
        echo "  FAIL- $message\n";
        echo '        expected: ' . var_export($expected, true) . "\n";
        echo '        actual:   ' . var_export($actual, true) . "\n";
    }
}

function assert_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        $GLOBALS['__pass']++;
        echo "  ok  - $message\n";
    } else {
        $GLOBALS['__fail']++;
        echo "  FAIL- $message\n";
        echo "        '$needle' not found in output\n";
    }
}

$files = glob(__DIR__ . '/*Test.php');
sort($files);

// First pass: load every test file BEFORE printing anything, so files that
// start a session (auth.php) run before output makes headers "sent".
$suites = [];
foreach ($files as $file) {
    $result = require $file;
    $suites[basename($file)] = $result;
}

// Second pass: report and execute.
foreach ($suites as $file => $tests) {
    echo $file . ":\n";
    if (!is_array($tests)) {
        echo "  FAIL- test file did not return an array of test cases\n";
        $GLOBALS['__fail']++;
        continue;
    }
    foreach ($tests as $name => $callable) {
        if (!is_callable($callable)) {
            echo "  FAIL- $name is not callable\n";
            $GLOBALS['__fail']++;
            continue;
        }
        try {
            $callable();
        } catch (Throwable $t) {
            $GLOBALS['__fail']++;
            echo "  FAIL- $name threw: " . $t->getMessage() . "\n";
        }
    }
}

echo "\n" . $GLOBALS['__pass'] . " passed, " . $GLOBALS['__fail'] . " failed\n";
exit($GLOBALS['__fail'] > 0 ? 1 : 0);
