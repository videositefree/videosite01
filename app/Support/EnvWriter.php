<?php

namespace App\Support;

class EnvWriter
{
    /** Podmienia wpisy po nazwie klucza, a nie po numerze linii. */
    public static function set(array $values): void
    {
        $path = base_path('.env');
        $content = file_get_contents($path);

        foreach ($values as $key => $value) {
            if (preg_match('/[\r\n"]/', (string) $value)) {
                throw new \InvalidArgumentException("Niedozwolony znak w $key");
            }
            $line = $key . '="' . addcslashes((string) $value, '\\$') . '"';
            $pattern = '/^' . preg_quote($key, '/') . '=[^\r\n]*/m';

            $content = preg_match($pattern, $content)
                ? preg_replace_callback($pattern, function () use ($line) { return $line; }, $content)
                : $content . PHP_EOL . $line;
        }

        file_put_contents($path, $content, LOCK_EX);
    }
}
