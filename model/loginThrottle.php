<?php

namespace model;

// Ограничение попыток входа: после нескольких неудач с одного адреса вход закрывается на время блокировки.
class LoginThrottle
{

    private $file;
    private $maxFailures;
    private $lockSeconds;
    private $clock;

    public function __construct($file, $maxFailures = 5, $lockSeconds = 300, $clock = NULL)
    {
        $this->file = $file;
        $this->maxFailures = $maxFailures;
        $this->lockSeconds = $lockSeconds;
        $this->clock = $clock ?? "time";
    }

    private function now()
    {
        return call_user_func($this->clock);
    }

    // Читает и изменяет файл под одной блокировкой.
    private function update($callback)
    {
        $handle = fopen($this->file, "c+");
        if ($handle === false) {
            error_log("LoginThrottle: cannot open " . $this->file);
            return NULL;
        }
        flock($handle, LOCK_EX);
        $data = json_decode((string) stream_get_contents($handle), true);
        $data = is_array($data) ? $data : array();
        $now = $this->now();
        foreach ($data as $key => $entry) {
            if (($entry["until"] ?? 0) <= $now && ($entry["last"] ?? 0) + $this->lockSeconds <= $now) {
                unset($data[$key]);
            }
        }
        $result = call_user_func_array($callback, array(&$data, $now));
        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, json_encode($data));
        flock($handle, LOCK_UN);
        fclose($handle);
        return $result;
    }

    public function isLocked($key)
    {
        return $this->update(function (&$data, $now) use ($key) {
            return ($data[$key]["until"] ?? 0) > $now;
        }) === true;
    }

    public function recordFailure($key)
    {
        $this->update(function (&$data, $now) use ($key) {
            $entry = $data[$key] ?? array("count" => 0, "until" => 0, "last" => $now);
            $entry["count"]++;
            $entry["last"] = $now;
            if ($entry["count"] >= $this->maxFailures) {
                $entry["until"] = $now + $this->lockSeconds;
                $entry["count"] = 0;
            }
            $data[$key] = $entry;
        });
    }

    public function reset($key)
    {
        $this->update(function (&$data, $now) use ($key) {
            unset($data[$key]);
        });
    }
}
