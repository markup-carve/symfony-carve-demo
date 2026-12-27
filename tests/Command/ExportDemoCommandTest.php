<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Command\ExportDemoCommand;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;

final class ExportDemoCommandTest extends TestCase
{
    private string $project;

    protected function setUp(): void
    {
        $this->project = sys_get_temp_dir().'/carve-export-'.bin2hex(random_bytes(6));
        $files = new Filesystem();
        $files->dumpFile($this->project.'/config/demo_pages.php', "<?php return ['home' => 'static', 'form' => 'local-only'];");
        $files->dumpFile($this->project.'/public/diagram.svg', '<svg/>');
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->project);
    }

    #[TestWith(['dist'])]
    #[TestWith(['dist/.'])]
    #[TestWith(['./dist//'])]
    public function testAFailedExportDoesNotBlockTheNextRun(string $output): void
    {
        try {
            $this->export(formStatus: 500, output: $output);
            self::fail('The export must fail.');
        } catch (RuntimeException $exception) {
            self::assertSame('/form returned 500', $exception->getMessage());
        }
        self::assertDirectoryDoesNotExist($this->project.'/dist');

        self::assertSame(Command::SUCCESS, $this->export(output: $output));
        self::assertStringEqualsFile($this->project.'/dist/form/index.html', '<a href="/base/x">x</a>');
        self::assertFileExists($this->project.'/dist/index.html');
        self::assertFileExists($this->project.'/dist/diagram.svg');
    }

    public function testAMissingAssetFailsTheExport(): void
    {
        (new Filesystem())->remove($this->project.'/public/diagram.svg');

        $this->expectException(IOException::class);
        $this->export();
    }

    public function testAnExistingDirectoryIsLeftAlone(): void
    {
        (new Filesystem())->dumpFile($this->project.'/dist/keep.txt', 'mine');

        try {
            $this->export();
            self::fail('The export must fail.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('already exists', $exception->getMessage());
        }
        self::assertFileExists($this->project.'/dist/keep.txt');
    }

    public function testTheCheckerRejectsADirectoryWithoutPages(): void
    {
        $script = dirname(__DIR__, 2).'/scripts/check-static-export.php';
        exec(implode(' ', array_map(escapeshellarg(...), [PHP_BINARY, $script, $this->project, '/base'])).' 2>&1', $output, $exit);

        self::assertSame(1, $exit);
        self::assertStringContainsString('no index.html', implode("\n", $output));
    }

    private function export(int $formStatus = 200, string $output = 'dist'): int
    {
        $kernel = $this->createStub(HttpKernelInterface::class);
        $kernel->method('handle')->willReturnCallback(static fn ($request): Response => new Response(
            '<a href="/x">x</a>',
            $request->getPathInfo() === '/form' ? $formStatus : 200,
        ));
        $routes = new RouteCollection();
        $routes->add('home', new Route('/'));
        $routes->add('form', new Route('/form'));
        $router = $this->createStub(RouterInterface::class);
        $router->method('getRouteCollection')->willReturn($routes);

        return (new CommandTester(new ExportDemoCommand($kernel, $router, $this->project, true, '/base')))->execute(['output' => $output]);
    }
}
