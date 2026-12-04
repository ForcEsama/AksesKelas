<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class NoOutputBeforePhpOpenTagTest extends TestCase
{
    public function test_http_bootstrap_and_api_routes_start_at_the_php_open_tag(): void
    {
        foreach ([dirname(__DIR__, 2).'/bootstrap/app.php', dirname(__DIR__, 2).'/routes/api.php'] as $path) {
            $source = file_get_contents($path);

            $this->assertIsString($source);
            $this->assertStringStartsWith('<?php', $source, basename(dirname($path)).'/'.basename($path));
        }
    }
}
