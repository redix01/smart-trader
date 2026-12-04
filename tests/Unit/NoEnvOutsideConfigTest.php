<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * env() returns null once `php artisan config:cache` has run (as it does in
 * production), so app code and views must read settings through config().
 * A blank env('APP_NAME') left page titles reading "- Sign In".
 */
class NoEnvOutsideConfigTest extends TestCase
{
    public function test_app_and_views_do_not_call_env(): void
    {
        $root = dirname(__DIR__, 2);
        $offenders = [];

        foreach (['app', 'resources/views'] as $dir) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$dir"));
            foreach ($files as $file) {
                if (! str_ends_with($file->getFilename(), '.php')) {
                    continue;
                }
                foreach (file($file->getPathname()) as $n => $line) {
                    if (preg_match('/(?<![\w>:$])env\(/', $line)) {
                        $offenders[] = substr($file->getPathname(), strlen($root) + 1).':'.($n + 1);
                    }
                }
            }
        }

        $this->assertSame([], $offenders, 'Use config() instead of env() outside config/: '.implode(', ', $offenders));
    }
}
