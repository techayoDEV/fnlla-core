<?php

declare(strict_types=1);

$root = dirname(__DIR__);

if (!defined("APP_ROOT")) {
    define("APP_ROOT", $root);
}

spl_autoload_register(static function (string $class) use ($root): void {
    $prefix = "Fnlla\\Php\\";
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $path = $root . "/src/" . str_replace("\\", "/", substr($class, strlen($prefix))) . ".php";
    if (is_file($path)) {
        require $path;
    }
});

require_once $root . "/src/Support/helpers.php";

use Fnlla\Php\Container\Container;
use Fnlla\Php\Exceptions\ExceptionHandler;
use Fnlla\Php\Console\Application as ConsoleApplication;
use Fnlla\Php\Console\Commands\MakeProjectCommand;
use Fnlla\Php\Database\QueryBuilder;
use Fnlla\Php\Http\Request;
use Fnlla\Php\Http\Response;
use Fnlla\Php\Routing\Router;
use Fnlla\Php\Support\FrameworkIdentity;
use Fnlla\Php\Support\RuntimeIdentity;
use Fnlla\Php\Validation\ValidationException;
use Fnlla\Php\Validation\Validator;

$GLOBALS["fnlla_config"] = [
    "app" => [
        "base_url" => "",
    ],
    "http" => [
        "security_headers" => [],
    ],
];

$classes = [
    Container::class,
    Fnlla\Php\Console\Application::class,
    Request::class,
    Response::class,
    Router::class,
    Validator::class,
    Fnlla\Php\View\View::class,
    FrameworkIdentity::class,
    RuntimeIdentity::class,
];

foreach ($classes as $class) {
    if (!class_exists($class)) {
        fwrite(STDERR, "Missing class: " . $class . PHP_EOL);
        exit(1);
    }
}

$container = new Container();
$GLOBALS["fnlla_container"] = $container;
$GLOBALS["fnlla_php_container"] = $container;
$container->instance(Container::class, $container);
$container->singleton(stdClass::class, static fn (): stdClass => (object) ["ok" => true]);
assert_true($container->make(stdClass::class) === $container->make(stdClass::class), "Container singleton contract failed.");

$validated = Validator::make(
    ["email" => "developer@example.test"],
    ["email" => "required|email"]
)->validate();
assert_same("developer@example.test", $validated["email"] ?? null, "Validator contract failed.");

expect_exception(ValidationException::class, static fn (): array => Validator::make(
    ["email" => "not-an-email"],
    ["email" => "required|email"]
)->validate(), "Validator should reject invalid email.");

$request = Request::capture(
    '{"name":"Core"}',
    [
        "REQUEST_METHOD" => "POST",
        "REQUEST_URI" => "/payload?debug=1",
        "CONTENT_TYPE" => "application/json",
        "CONTENT_LENGTH" => "15",
        "HTTP_X_REQUEST_ID" => "core-request-1",
    ]
);
assert_same("POST", $request->method(), "JSON request method mismatch.");
assert_same("/payload", $request->path(), "JSON request path mismatch.");
assert_same("Core", $request->json("name"), "JSON request body mismatch.");
assert_same("core-request-1", $request->requestId(), "Request ID mismatch.");

$logPath = sys_get_temp_dir() . "/fnlla-core-exception-" . bin2hex(random_bytes(8)) . ".log";
$GLOBALS["fnlla_config"]["app"]["log_path"] = $logPath;
try {
    (new ExceptionHandler())->report(new RuntimeException("core-standalone-report"), $request);
    assert_true(is_file($logPath) && str_contains((string) file_get_contents($logPath), "RuntimeException") && str_contains((string) file_get_contents($logPath), "core-request-1"),
        "Core exception reporting was lost without the optional FNLLA issue tracker.");
} finally {
    unset($GLOBALS["fnlla_config"]["app"]["log_path"]);
    if (is_file($logPath)) { unlink($logPath); }
}
expect_exception(RuntimeException::class, static fn (): array => panel_branding(),
    "Panel branding should report its optional extension requirement in Core-only projects.");

$router = new Router($container);
$router->get("/projects/{slug}", static fn (Request $request, string $slug): Response => Response::json([
    "slug" => $slug,
    "route_param" => $request->input("slug"),
]))->name("projects.show");

$routeResponse = $router->dispatch(Request::capture("", [
    "REQUEST_METHOD" => "GET",
    "REQUEST_URI" => "/projects/core",
]));
assert_true($routeResponse instanceof Response, "Router did not return a response.");
assert_same(200, $routeResponse->status(), "Route response status mismatch.");
$payload = json_decode($routeResponse->body(), true, 512, JSON_THROW_ON_ERROR);
assert_same("core", $payload["slug"] ?? null, "Route parameter mismatch.");
assert_same("core", $payload["route_param"] ?? null, "Route input mismatch.");

$optionsResponse = $router->dispatch(Request::capture("", [
    "REQUEST_METHOD" => "OPTIONS",
    "REQUEST_URI" => "/projects/core",
]));
assert_true($optionsResponse instanceof Response, "OPTIONS did not return a response.");
assert_same(204, $optionsResponse->status(), "OPTIONS response status mismatch.");
assert_true(str_contains((string) ($optionsResponse->headers()["Allow"] ?? ""), "GET"), "OPTIONS Allow header missing GET.");

expect_exception(RuntimeException::class, static fn (): Response => Response::text("bad")->withHeader("X-Test", "bad\r\nheader"), "Response should reject unsafe header values.");

if (in_array("sqlite", PDO::getAvailableDrivers(), true)) {
    $pdo = new PDO("sqlite::memory:");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT, deleted_at TEXT NULL)");
    $builder = new QueryBuilder($pdo, "users");
    assert_true($builder->insert(["email" => "core@example.test", "deleted_at" => null]), "Query builder insert failed.");
    $row = (new QueryBuilder($pdo, "users"))->where("email", "core@example.test")->whereNull("deleted_at")->first();
    assert_same("core@example.test", $row["email"] ?? null, "Query builder select failed.");
    expect_exception(RuntimeException::class, static fn (): QueryBuilder => new QueryBuilder($pdo, "users; DROP TABLE users"), "Query builder should reject unsafe table names.");
}

assert_same("techayoDEV/fnlla-core", FrameworkIdentity::REPOSITORY, "Core repository identity was not rewritten.");
assert_same("FNLLA Core", FrameworkIdentity::PRODUCT_NAME, "Core product identity was not rewritten.");
assert_same("FNLLA Core", RuntimeIdentity::get("name"), "Core runtime identity default is incorrect.");
RuntimeIdentity::configure(["name" => "Consumer Runtime", "slug" => "consumer-runtime"]);
assert_same("Consumer Runtime", RuntimeIdentity::get("name"), "Consumer runtime identity was not applied.");
RuntimeIdentity::reset();
assert_same("FNLLA Core", RuntimeIdentity::get("name"), "Core runtime identity reset failed.");

$target = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "fnlla-core-make-project-" . bin2hex(random_bytes(4));
$coreVersion = trim((string) file_get_contents($root . "/VERSION"));
$container->singleton(ConsoleApplication::class);
$console = $container->make(ConsoleApplication::class);
$console->register(MakeProjectCommand::class);
$exitCode = $console->run(["fnlla", "make:project", $target, "Core Smoke"]);
assert_same(0, $exitCode, "make:project should export a Core project.");
assert_true(is_file($target . "/composer.json"), "Core project composer.json missing.");

[$gitInitExit, $gitInitOutput] = run_process(["git", "init", "--quiet"], $target);
assert_same(0, $gitInitExit, "Cannot verify exported Git ignore rules: " . $gitInitOutput);
foreach ([".env", "nested/.env.production", "nested/auth.json", "nested/client.key",
    "storage/customer.json", "database/local.sqlite-wal", "public/uploads/customer.txt"] as $privatePath) {
    [$ignoreExit] = run_process(["git", "check-ignore", "--no-index", $privatePath], $target);
    assert_same(0, $ignoreExit, "Exported starter would track private/local data: " . $privatePath);
}
foreach ([".env.example", "nested/.env.example", "config/app.php", "composer.lock"] as $sourcePath) {
    [$ignoreExit] = run_process(["git", "check-ignore", "--no-index", $sourcePath], $target);
    assert_same(1, $ignoreExit, "Exported starter hides maintained source: " . $sourcePath);
}

assert_true(is_file($target . "/public/.htaccess"), "Core project Apache upload boundary missing.");
assert_same(file_get_contents($root . '/resources/project-templates/core/.htaccess'),
    file_get_contents($target . '/.htaccess'), 'Core export must retain its private-tree Apache guard.');
assert_true(str_contains((string) file_get_contents($target . "/public/.htaccess"), "^uploads/"),
    "Core project Apache upload boundary was not exported.");
assert_true(is_file($target . "/fnlla"), "Core project CLI launcher missing.");
assert_true(is_file($target . "/packages/fnlla-core/src/Application.php"), "Bundled Core package missing.");
$bundledCoreRoot = $target . "/packages/fnlla-core";
assert_true(is_file($bundledCoreRoot . "/docs/README.md"), "Bundled Core public documentation index missing.");
assert_true(is_file($bundledCoreRoot . "/docs/releases/" . trim((string) file_get_contents($root . "/VERSION")) . ".md"), "Bundled Core current upgrade notes missing.");
assert_true(!is_file($bundledCoreRoot . "/docs/RELEASING.md"), "Internal release procedure leaked into the generated package.");
$publicDocuments = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($bundledCoreRoot . "/docs", FilesystemIterator::SKIP_DOTS));
$publicDocumentPaths = [$bundledCoreRoot . "/README.md"];
foreach ($publicDocuments as $document) {
    if ($document->isFile() && $document->getExtension() === "md") { $publicDocumentPaths[] = $document->getPathname(); }
}
foreach ($publicDocumentPaths as $documentPath) {
    preg_match_all('~\\[[^\\]\\r\\n]*\\]\\(([^\\s)]+)\\)~', (string) file_get_contents($documentPath), $documentLinks);
    foreach ($documentLinks[1] as $link) {
        if (preg_match('~^(?:[a-z][a-z0-9+.-]*:|/|#)~i', $link) === 1) { continue; }
        $relative = rawurldecode(explode("#", explode("?", $link, 2)[0], 2)[0]);
        assert_true($relative === "" || file_exists(dirname($documentPath) . "/" . $relative),
            "Bundled Core public documentation link is missing: " . $documentPath . " -> " . $link);
    }
}
assert_true(is_file($bundledCoreRoot . "/LICENSE.md"), "Core MIT notice missing from the generated application dependency.");
assert_true(str_contains((string) file_get_contents($target . "/README.md"), "packages/fnlla-core/LICENSE.md"), "Application guidance names an absent root licence.");
$securityPolicyPath = $target . "/packages/fnlla-core/docs/SECURITY.md";
assert_true(is_file($securityPolicyPath), "Bundled Core security policy missing from its canonical documentation path.");
assert_true(!is_file($target . "/packages/fnlla-core/SECURITY.md"), "Bundled Core retained an obsolete duplicate root security policy.");
assert_same(
    hash_file("sha256", $root . "/docs/SECURITY.md"),
    hash_file("sha256", $securityPolicyPath),
    "Bundled Core security policy differs from the canonical policy."
);
preg_match_all('~\[[^\]\r\n]*\]\(([^\s)]+)\)~', (string) file_get_contents($securityPolicyPath), $securityLinks);
foreach ($securityLinks[1] as $link) {
    if (preg_match('~^(?:[a-z][a-z0-9+.-]*:|/|#)~i', $link) === 1) { continue; }
    $relative = rawurldecode(explode("#", explode("?", $link, 2)[0], 2)[0]);
    assert_true($relative === "" || is_file(dirname($securityPolicyPath) . "/" . $relative),
        "Bundled Core security policy has a broken relative link: " . $link);
}
assert_true(is_file($target . "/packages/fnlla-core/resources/product-specification/fnlla.product.v1.schema.json"), "Bundled Product Specification schema missing.");
assert_true(is_file($target . "/packages/fnlla-core/resources/security/fnlla.audit-event.v1.schema.json"), "Bundled audit event schema missing.");
assert_true(is_file($target . "/packages/fnlla-core/resources/events/fnlla.domain-event.v1.schema.json"), "Bundled domain event schema missing.");
assert_true(is_file($target . "/config/product_modules.php"), "Exported Core Product Module configuration missing.");
assert_true(is_file($target . "/config/actions.php"), "Exported Core action/outbox configuration missing.");
assert_true(is_file($target . "/AGENTS.md"), "Exported Core product guidance missing.");
assert_true(str_contains((string) file_get_contents($target . "/AGENTS.md"), "php fnlla route:list"), "Core product guidance does not use the Core CLI.");
assert_true(!str_contains((string) file_get_contents($target . "/AGENTS.md"), "project:claim"), "Core product guidance names a full-Framework command.");
assert_same("@AGENTS.md", strtok((string) file_get_contents($target . "/CLAUDE.md"), "\r\n"), "Claude entrypoint must import the exported application guidance.");
assert_true(str_contains((string) file_get_contents($target . "/.github/copilot-instructions.md"), "[AGENTS.md](../AGENTS.md)"), "Copilot entrypoint must reference the exported application guidance.");
assert_true(!str_contains((string) file_get_contents($target . "/AGENTS.md"), "## Cross-repository delivery"), "Maintainer-only guidance leaked into the application export.");
assert_true(str_contains((string) file_get_contents($target . "/bootstrap/router.php"), '"tenant"'), "Exported Core tenant middleware alias missing.");
assert_true(str_contains((string) file_get_contents($target . "/.env.example"), "TENANCY_MODE=none"), "Exported Core tenancy default missing.");
assert_same(
    hash_file("sha256", $root . "/resources/product-specification/examples/property-maintenance.product.json"),
    hash_file("sha256", $target . "/packages/fnlla-core/resources/product-specification/examples/property-maintenance.product.json"),
    "Bundled Product Specification example changed during export."
);
assert_true(str_contains((string) file_get_contents($target . "/README.md"), "Core Smoke"), "Core project README was not customized.");
assert_true(str_contains((string) file_get_contents($target . "/README.md"), "GitHub or fnlla.com"), "Core project README should document official update sources.");

$packageManifest = file($target . "/packages/fnlla-core/FNLLA-MANIFEST.sha256", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
assert_true($packageManifest !== [], "Bundled Core package manifest is empty.");
foreach ($packageManifest as $entry) {
    assert_same(1, preg_match('/^([a-f0-9]{64})  ([A-Za-z0-9_.-]+(?:\/[A-Za-z0-9_.-]+)*)$/D', $entry, $matches), "Invalid bundled Core manifest entry.");
    $manifestFile = $target . "/packages/fnlla-core/" . $matches[2];
    assert_true(is_file($manifestFile), "Bundled Core manifest file is missing: " . $matches[2]);
    assert_same($matches[1], hash_file("sha256", $manifestFile), "Project customization changed bundled Core content: " . $matches[2]);
}
$projectComposer = json_decode((string) file_get_contents($target . "/composer.json"), true, 512, JSON_THROW_ON_ERROR);
$bundledComposer = json_decode((string) file_get_contents($target . "/packages/fnlla-core/composer.json"), true, 512, JSON_THROW_ON_ERROR);
if (str_contains($coreVersion, "-")) {
    assert_same($bundledComposer["version"], $projectComposer["require"]["techayodev/fnlla-core"] ?? null, "Prerelease export is not pinned to the bundled Core version.");
} else {
    $parts = explode(".", $coreVersion);
    assert_same("~" . $parts[0] . "." . $parts[1] . ".0", $projectComposer["require"]["techayodev/fnlla-core"] ?? null, "Stable export does not use the supported minor constraint.");
}
if (str_contains(strtolower($coreVersion), "-rc.")) {
    assert_same("RC", $projectComposer["minimum-stability"] ?? null, "RC export does not declare the required Composer stability.");
    assert_same(true, $projectComposer["prefer-stable"] ?? null, "RC export should prefer stable transitive dependencies.");
}

[$routeExit, $routeOutput] = run_process([PHP_BINARY, "fnlla", "route:list"], $target);
assert_same(0, $routeExit, "Exported Core route:list failed: " . $routeOutput);
assert_true(str_contains($routeOutput, "GET"), "Exported Core route:list did not list routes.");

[$productExit, $productOutput] = run_process([
    PHP_BINARY,
    "fnlla",
    "product:validate",
    "packages/fnlla-core/resources/product-specification/examples/property-maintenance.product.json",
    "--module=packages/fnlla-core/resources/product-specification/examples/modules/tenancy.module.json",
    "--module=packages/fnlla-core/resources/product-specification/examples/modules/properties.module.json",
    "--module=packages/fnlla-core/resources/product-specification/examples/modules/work-orders.module.json",
], $target);
assert_same(0, $productExit, "Exported Core product:validate failed: " . $productOutput);
$productReport = json_decode($productOutput, true, 512, JSON_THROW_ON_ERROR);
assert_same("fnlla.product-validation-report.v1", $productReport["schema"] ?? null, "Exported Product Validator report schema mismatch.");
assert_same(true, $productReport["valid"] ?? null, "Exported Product Validator rejected valid declarations.");

[$moduleExit, $moduleOutput] = run_process([PHP_BINARY, "fnlla", "module:validate"], $target);
assert_same(0, $moduleExit, "Exported Core module:validate failed: " . $moduleOutput);
$moduleReport = json_decode($moduleOutput, true, 512, JSON_THROW_ON_ERROR);
assert_same("product_modules_not_configured", $moduleReport["warnings"][0]["id"] ?? null, "Unconfigured exported module registry is not explicit.");

[$testExit, $testOutput] = run_process([PHP_BINARY, "scripts/test.php"], $target);
assert_same(0, $testExit, "Exported Core tests failed: " . $testOutput);

[$emptyExit, $emptyOutput] = run_process([PHP_BINARY, "scripts/test.php", "--filter=MissingStarterToolingCase"], $target);
assert_same(1, $emptyExit, "A filter matching no application tests must reject verification.");
assert_true(str_contains($emptyOutput, "No tests matched"), "Empty test selection needs an explicit diagnostic.");
assert_true(!str_contains($emptyOutput, "OK ("), "Empty test selection must not print a passing summary.");

mkdir($target . "/tests/Nested", 0777, true);
mkdir($target . "/tests/fixtures", 0777, true);
file_put_contents($target . "/tests/fixtures/ExcludedFixtureTest.php", '<?php throw new RuntimeException("Fixture must not be discovered as a test.");');
file_put_contents($target . "/tests/Nested/StarterToolingTest.php", <<<'PHP'
<?php
declare(strict_types=1);
namespace App\Tests\Nested;
final class StarterToolingTest extends \PHPUnit\Framework\TestCase
{
    public function testNestedApplicationBehavior(): void
    {
        self::assertSame(2, 1 + 1);
    }
}
PHP);
[$nestedExit, $nestedOutput] = run_process([PHP_BINARY, "scripts/test.php", "--filter=StarterToolingTest"], $target);
assert_same(0, $nestedExit, "Nested application tests were not discovered: " . $nestedOutput);
assert_true(str_contains($nestedOutput, "OK (1 tests,"), "Nested selection must execute a nonempty suite.");

[$analysisExit, $analysisOutput] = run_process([PHP_BINARY, "scripts/static-analysis.php"], $target);
assert_same(0, $analysisExit, "Fresh exported application baseline analysis failed: " . $analysisOutput);
foreach (["config/database.php", "scripts/test.php", "scripts/static-analysis.php"] as $applicationTool) {
    assert_true(!str_contains((string) file_get_contents($target . '/' . $applicationTool), 'This repository is the authoritative maintainer workspace'), 'Application export retains upstream ownership instructions: ' . $applicationTool);
}
file_put_contents($target . "/app/StarterAnalysisFailure.php", '<?php function applicationDebug(): void { var_dump("synthetic"); }');
[$invalidAnalysisExit, $invalidAnalysisOutput] = run_process([PHP_BINARY, "scripts/static-analysis.php"], $target);
assert_same(1, $invalidAnalysisExit, "Application-owned source errors must still fail baseline analysis.");
assert_true(str_contains($invalidAnalysisOutput, "StarterAnalysisFailure.php"), "Analysis must identify invalid application source.");

remove_directory($target);

assert_true(\Fnlla\Php\Support\FrameworkLock::isFrameworkManagedPath('views/partials/support-widget.php'), 'Shared support component must be managed.');
assert_true(!\Fnlla\Php\Support\FrameworkLock::isFrameworkManagedPath('config/newsletter.php'), 'Newsletter identity must stay project-owned.');
$uploadFixture = tempnam(sys_get_temp_dir(), 'core-upload-size-');
file_put_contents($uploadFixture, str_repeat('x', 2048));
try {
    $upload = new \Fnlla\Php\Http\UploadedFile($uploadFixture, 'notes.txt', 'text/plain', 1, UPLOAD_ERR_OK);
    expect_exception(RuntimeException::class, static fn () => $upload->validate(1024, ['text/plain']), 'Actual upload bytes must enforce the size limit even when metadata understates it.');
    $upload->validate(4096, ['text/plain']);
} finally { unlink($uploadFixture); }

fwrite(STDOUT, "FNLLA Core package smoke test passed." . PHP_EOL);

function assert_true(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }
}

function assert_same(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, $message . " Expected " . var_export($expected, true) . ", got " . var_export($actual, true) . "." . PHP_EOL);
        exit(1);
    }
}

function expect_exception(string $class, callable $callback, string $message): void
{
    try {
        $callback();
    } catch (Throwable $exception) {
        if ($exception instanceof $class) {
            return;
        }

        fwrite(STDERR, $message . " Unexpected exception: " . get_class($exception) . " " . $exception->getMessage() . PHP_EOL);
        exit(1);
    }

    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

function run_process(array $command, string $cwd): array
{
    $descriptorSpec = [
        1 => ["pipe", "w"],
        2 => ["pipe", "w"],
    ];
    $process = proc_open($command, $descriptorSpec, $pipes, $cwd);

    if (!is_resource($process)) {
        return [1, "Unable to start process."];
    }

    $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    return [$exitCode, $output];
}

function remove_directory(string $directory): void
{
    if (!is_dir($directory)) {
        return;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($iterator as $item) {
        if ($item->isDir()) {
            rmdir($item->getPathname());
        } else {
            unlink($item->getPathname());
        }
    }

    rmdir($directory);
}
