<?php

namespace model;

class DataFile
{

    // JSON-файл как массив. Если файла нет или он битый, пишем в лог и возвращаем пустой массив: сайт должен открыться и без этих данных.
    public static function read($path)
    {
        $string = is_file($path) ? @file_get_contents($path) : false;
        if ($string === false) {
            error_log("DataFile: cannot read " . $path);
            return array();
        }
        $data = json_decode($string, true);
        if (!is_array($data)) {
            error_log("DataFile: invalid JSON in " . $path . ": " . json_last_error_msg());
            return array();
        }
        return $data;
    }
}
