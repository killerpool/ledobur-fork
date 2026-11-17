<?php
// Запуск тестов: php tests/run.php [unit|integration|all] [--filter=текст] [--coverage] [--min=процент]
// Без Composer и PHPUnit, только PHP. Покрытие требует расширения pcov или Xdebug (см. tests/README.md).

error_reporting(E_ALL);
ini_set("display_errors", "1");
date_default_timezone_set("Europe/Samara");

$root = dirname(__DIR__);
require_once __DIR__ . "/support/TestCase.php";
require_once __DIR__ . "/support/Coverage.php";

$suite = "all";
$filter = NULL;
$wantCoverage = false;
$minCoverage = NULL;
foreach (array_slice($argv, 1) as $arg) {
    if (in_array($arg, array("unit", "integration", "all"), true)) {
        $suite = $arg;
    } elseif (str_starts_with($arg, "--filter=")) {
        $filter = substr($arg, 9);
    } elseif ($arg === "--coverage") {
        $wantCoverage = true;
    } elseif (str_starts_with($arg, "--min=")) {
        $minCoverage = (float) substr($arg, 6);
        $wantCoverage = true;
    } else {
        fwrite(STDERR, "Unknown argument: " . $arg . "\n");
        exit(2);
    }
}

$driver = NULL;
if ($wantCoverage) {
    $driver = Coverage::driver();
    if (is_null($driver)) {
        fwrite(STDERR, "Покрытие недоступно: не загружено ни pcov, ни Xdebug (mode=coverage).\nУстановите pcov: pecl install pcov (подробнее в tests/README.md).\n");
        exit(2);
    }
}

// Сообщения error_log() от кода сайта уходят в файл, а не в консоль.
$logFile = sys_get_temp_dir() . "/ledobur-test-errors.log";
ini_set("error_log", $logFile);
@unlink($logFile);

// Предупреждения и уведомления внутри теста считаются ошибкой теста.
set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

$files = array();
foreach ($suite === "all" ? array("unit", "integration") : array($suite) as $dir) {
    $found = glob(__DIR__ . "/" . $dir . "/*Test.php");
    sort($found);
    $files = array_merge($files, $found);
}

if ($driver !== NULL) {
    Coverage::start($driver);
}

$passed = 0;
$failures = array();
$assertions = 0;
$started = microtime(true);
foreach ($files as $file) {
    $before = get_declared_classes();
    require_once $file;
    foreach (array_diff(get_declared_classes(), $before) as $class) {
        if (!is_subclass_of($class, "TestCase") || (new ReflectionClass($class))->isAbstract()) {
            continue;
        }
        foreach (get_class_methods($class) as $method) {
            if (!str_starts_with($method, "test") || (!is_null($filter) && !str_contains($class . "::" . $method, $filter))) {
                continue;
            }
            $test = new $class();
            try {
                $test->runTest($method);
                $passed++;
                fwrite(STDOUT, ".");
            } catch (AssertionFailed $e) {
                $failures[] = array($class . "::" . $method, "FAIL", $e->getMessage(), $e->getFile() . ":" . $e->getLine());
                fwrite(STDOUT, "F");
            } catch (Throwable $e) {
                $failures[] = array($class . "::" . $method, "ERROR", get_class($e) . ": " . $e->getMessage(), $e->getFile() . ":" . $e->getLine());
                fwrite(STDOUT, "E");
            }
            $assertions += $test->assertions;
            // Тест мог оставить открытую сессию или изменённые суперглобальные.
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            $_GET = $_POST = $_COOKIE = $_SESSION = array();
        }
    }
}

fwrite(STDOUT, "\n\n");
foreach ($failures as $failure) {
    fwrite(STDOUT, $failure[1] . " " . $failure[0] . "\n  " . $failure[2] . "\n  at " . str_replace($root . "/", "", $failure[3]) . "\n\n");
}
fwrite(STDOUT, sprintf("%d passed, %d failed, %d assertions, %.1f s\n", $passed, count($failures), $assertions, microtime(true) - $started));

$exit = count($failures) > 0 ? 1 : 0;
if ($driver !== NULL) {
    $projectFiles = Coverage::projectFiles($root);
    $collected = Coverage::stop($driver, $projectFiles);
    $rows = Coverage::summarize($collected, $projectFiles, $root);
    fwrite(STDOUT, "\n" . Coverage::formatTable($rows));
    @mkdir($root . "/coverage", 0777, true);
    file_put_contents($root . "/coverage/lcov.info", Coverage::lcov($collected, $root));
    fwrite(STDOUT, "lcov: coverage/lcov.info\n");
    if (!is_null($minCoverage) && Coverage::total($rows) < $minCoverage) {
        fwrite(STDOUT, sprintf("Покрытие %.1f%% ниже порога %.1f%%\n", Coverage::total($rows), $minCoverage));
        $exit = 1;
    }
}
exit($exit);
