<?php

// Покрытие строк: pcov или Xdebug (режим coverage). Без драйвера PHP строк не считает.
class Coverage
{

    public static function driver()
    {
        if (extension_loaded("pcov")) {
            return "pcov";
        }
        if (extension_loaded("xdebug") && function_exists("xdebug_start_code_coverage") && in_array("coverage", xdebug_info("mode"), true)) {
            return "xdebug";
        }
        return NULL;
    }

    public static function start($driver)
    {
        if ($driver === "pcov") {
            ini_set("pcov.directory", dirname(__DIR__, 2));
            \pcov\start();
        } else {
            xdebug_start_code_coverage(XDEBUG_CC_UNUSED);
        }
    }

    // array(файл => array(строка => 1 выполнена | -1 не выполнена)) для файлов проекта.
    public static function stop($driver, array $files)
    {
        if ($driver === "pcov") {
            \pcov\stop();
            $raw = \pcov\collect(\pcov\inclusive, $files);
        } else {
            $raw = xdebug_get_code_coverage();
            xdebug_stop_code_coverage();
        }
        $result = array();
        foreach ($raw as $file => $lines) {
            $real = realpath($file);
            if ($real !== false && in_array($real, $files, true)) {
                $result[$real] = array_map(function ($hits) {
                    return $hits > 0 ? 1 : -1;
                }, $lines);
            }
        }
        return $result;
    }

    // Файлы, которые считаются кодом сайта.
    public static function projectFiles($root)
    {
        $files = array();
        $patterns = array("/index.php", "/model/*.php", "/views/*.php", "/views/header/*.php", "/products/*.php");
        foreach ($patterns as $pattern) {
            foreach (glob($root . $pattern) as $file) {
                $files[] = realpath($file);
            }
        }
        sort($files);
        return $files;
    }

    // Приблизительное число исполняемых строк файла, который ни разу не загружался (по токенам, без комментариев и HTML).
    public static function estimateExecutableLines($file)
    {
        $lines = array();
        $skipping = false;
        $ignored = array(T_INLINE_HTML, T_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_OPEN_TAG, T_CLOSE_TAG, T_PUBLIC, T_PRIVATE, T_PROTECTED, T_STATIC, T_CLASS);
        foreach (token_get_all((string) file_get_contents($file)) as $token) {
            if ($skipping) {
                $skipping = $token !== ";";
                continue;
            }
            if (is_array($token) && in_array($token[0], array(T_NAMESPACE, T_USE), true)) {
                $skipping = true;
                continue;
            }
            if (is_array($token) && !in_array($token[0], $ignored, true)) {
                $lines[$token[2]] = -1;
            }
        }
        return $lines;
    }

    // Строки отчёта: array(файл, выполнено, всего, процент).
    public static function summarize(array $collected, array $files, $root)
    {
        $rows = array();
        foreach ($files as $file) {
            $lines = $collected[$file] ?? self::estimateExecutableLines($file);
            $total = count($lines);
            $covered = count(array_filter($lines, function ($mark) {
                return $mark === 1;
            }));
            $rows[] = array(ltrim(substr($file, strlen($root)), "/"), $covered, $total, $total === 0 ? 100.0 : round(100 * $covered / $total, 1));
        }
        return $rows;
    }

    public static function total(array $rows)
    {
        $covered = array_sum(array_column($rows, 1));
        $total = array_sum(array_column($rows, 2));
        return $total === 0 ? 100.0 : round(100 * $covered / $total, 1);
    }

    public static function formatTable(array $rows)
    {
        $out = sprintf("%-44s %8s %8s %8s\n", "File", "Covered", "Lines", "%");
        foreach ($rows as $row) {
            $out .= sprintf("%-44s %8d %8d %7.1f%%\n", $row[0], $row[1], $row[2], $row[3]);
        }
        return $out . sprintf("%-44s %8d %8d %7.1f%%\n", "TOTAL", array_sum(array_column($rows, 1)), array_sum(array_column($rows, 2)), self::total($rows));
    }

    // Формат lcov: подходит для редакторов и CI.
    public static function lcov(array $collected, $root)
    {
        $out = "";
        foreach ($collected as $file => $lines) {
            $out .= "SF:" . $file . "\n";
            ksort($lines);
            foreach ($lines as $line => $mark) {
                $out .= "DA:" . $line . "," . ($mark === 1 ? 1 : 0) . "\n";
            }
            $out .= "LF:" . count($lines) . "\nLH:" . count(array_filter($lines, function ($mark) {
                return $mark === 1;
            })) . "\nend_of_record\n";
        }
        return $out;
    }
}
