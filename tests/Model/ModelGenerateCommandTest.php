<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ModelGenerateCommandTest extends TestCase
{
    private string $database;
    private string $model;

    protected function setUp(): void
    {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            self::markTestSkipped('Requires pdo_sqlite.');
        }
        $path = tempnam(sys_get_temp_dir(), 'model-check-');
        self::assertNotFalse($path);
        $this->database = $path;
        $this->model = $path . '.php';
        $db = new PDO('sqlite:' . $path);
        $db->exec('CREATE TABLE categories (id INTEGER PRIMARY KEY, name TEXT)');
    }

    protected function tearDown(): void
    {
        if (isset($this->model) && is_file($this->model)) {
            unlink($this->model);
        }
        if (isset($this->database)) {
            unlink($this->database);
        }
    }

    public function testCheckReportsSchemaChangesWithoutRewritingTheModel(): void
    {
        [$status, $source, $error] = $this->runGenerator('categories', 'Shop\CategoryBase');
        self::assertSame(0, $status, $error);
        file_put_contents($this->model, $source);
        $args = ['--check', $this->model, 'categories', 'Shop\CategoryBase'];
        self::assertSame([0, '', ''], $this->runGenerator(...$args));

        $db = new PDO('sqlite:' . $this->database);
        $db->exec('ALTER TABLE categories ADD COLUMN display_order INTEGER');
        $result = $this->runGenerator(...$args);
        self::assertSame(1, $result[0], $result[2]);
        self::assertStringContainsString('+ * @property int|null $display_order', $result[1]);
        self::assertStringNotContainsString('- * @method', $result[1]);
        self::assertStringContainsString('findByDisplayOrder', $result[1]);
        self::assertSame($result, $this->runGenerator(...$args));
        self::assertSame($source, file_get_contents($this->model));
    }

    public function testDiffQuotesPathsWithSpacesForPatchTools(): void
    {
        $this->model .= ' with spaces.php';
        file_put_contents($this->model, "<?php\n");
        [$status, $diff] = $this->runGenerator('--check', $this->model, 'categories', 'Shop\CategoryBase');
        self::assertSame(1, $status);
        $label = '"' . addcslashes($this->model, '"\\') . '"';
        self::assertStringStartsWith("--- $label\n+++ $label\n@@ ", $diff);
    }

    public function testMissingFileIsDriftButMissingTableIsAnOperationalError(): void
    {
        [$status, $diff] = $this->runGenerator('--check', $this->model, 'categories', 'Shop\CategoryBase');
        self::assertSame(1, $status);
        self::assertStringContainsString('+abstract class CategoryBase', $diff);
        self::assertFileDoesNotExist($this->model);

        [$status, $diff, $error] = $this->runGenerator('--check', $this->model, 'missing', 'Shop\CategoryBase');
        self::assertSame(2, $status);
        self::assertSame('', $diff);
        self::assertStringContainsString('No columns found', $error);
        self::assertFileDoesNotExist($this->model);
    }

    /**
     * @phpstan-impure
     * @return array{int, string, string}
     */
    private function runGenerator(string ...$args): array
    {
        $command = [PHP_BINARY, __DIR__ . '/../../bin/model-generate', ...array_values($args)];
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, [
            'MODEL_ORM_DSN' => 'sqlite:' . $this->database,
        ]);
        self::assertIsResource($process);
        $out = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $status = proc_close($process);
        self::assertNotFalse($out);
        self::assertNotFalse($error);
        return [$status, $out, $error];
    }
}
