<?php

declare(strict_types=1);

header('Content-Type: text/plain; charset=utf-8');

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit("POST required.\n");
}

$root = dirname(__DIR__, 2);
$envFile = $root.'/.env';
$expected = '';
foreach (is_readable($envFile) ? (file($envFile, FILE_IGNORE_NEW_LINES) ?: []) : [] as $line) {
    if (preg_match('/^\s*DEPLOY_MIGRATION_TOKEN\s*=\s*(.*?)\s*$/', $line, $matches)) {
        $expected = trim($matches[1], " \t\n\r\0\x0B\"'");
        break;
    }
}

$authorization = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
$provided = preg_match('/^Bearer\s+(.+)$/i', $authorization, $matches) ? trim($matches[1]) : '';
if (strlen($expected) < 32 || $provided === '' || ! hash_equals($expected, $provided)) {
    http_response_code(403);
    exit("Forbidden. Configure DEPLOY_MIGRATION_TOKEN on the server and in GitHub Actions secrets.\n");
}

if (! is_file($root.'/vendor/autoload.php')) {
    http_response_code(500);
    exit("Laravel vendor/autoload.php is missing. Deploy the application first.\n");
}

try {
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();

    $defaultConnection = (string) config('database.default');
    $connectionConfig = 'database.connections.'.$defaultConnection;
    if (in_array((string) config($connectionConfig.'.driver'), ['mysql', 'mariadb'], true)) {
        config([$connectionConfig.'.engine' => 'InnoDB']);
        Illuminate\Support\Facades\DB::purge($defaultConnection);
        echo "MySQL migration engine: InnoDB\n";
    }

    $existingFrameworkTables = array_values(array_filter(
        ['users', 'password_reset_tokens', 'sessions', 'migrations'],
        static fn (string $table): bool => Illuminate\Support\Facades\Schema::hasTable($table),
    ));
    echo 'Existing framework tables: '.($existingFrameworkTables === [] ? 'none' : implode(', ', $existingFrameworkTables))."\n\n";

    $hasMigrationLedger = in_array('migrations', $existingFrameworkTables, true);
    $missingFrameworkTables = array_values(array_diff(
        ['users', 'password_reset_tokens', 'sessions'],
        $existingFrameworkTables,
    ));
    if ($hasMigrationLedger && $missingFrameworkTables !== []) {
        http_response_code(500);
        echo 'Migration stopped: missing framework tables: '.implode(', ', $missingFrameworkTables)."\n";
        echo "The migrations ledger already exists, so Laravel will skip older migrations recorded as complete. Restore these tables from the matching database backup or reconcile the schema and migration ledger before retrying; do not delete migration history on a live database.\n";
        exit;
    }

    if (! $hasMigrationLedger) {
        echo "No migrations ledger exists yet; allowing Laravel to initialize the database schema.\n\n";
    }

    $migrateCode = $kernel->call('migrate', [
        '--force' => true,
        '--no-ansi' => true,
        '--no-interaction' => true,
    ]);
    $output = trim($kernel->output());
    if ($migrateCode !== 0) {
        http_response_code(500);
        echo "Migration command failed:\n{$output}\n";
        exit;
    }

    $statusCode = $kernel->call('migrate:status', ['--no-ansi' => true, '--no-interaction' => true]);
    $status = trim($kernel->output());
    echo "Migration result:\n{$output}\n\nMigration status after run:\n{$status}\n";
    if ($statusCode !== 0) {
        http_response_code(500);
        echo "Migration status verification failed. Review the output above.\n";
    }
} catch (Illuminate\Database\QueryException $exception) {
    http_response_code(500);
    $migrationOutput = isset($kernel) ? trim($kernel->output()) : '';
    if ($migrationOutput !== '') {
        echo "Migration output before failure:\n{$migrationOutput}\n";
    }
    $sqlState = (string) $exception->getCode();
    $driverMessage = (string) ($exception->errorInfo[2] ?? 'No database driver detail was provided.');
    $driverMessage = substr(preg_replace('/\s+/', ' ', $driverMessage) ?? '', 0, 500);
    echo "Database migration failed (SQLSTATE {$sqlState}): {$driverMessage}\n";
    echo "Review the Laravel production log before retrying migrations.\n";
    error_log('Deployment migration database failure (SQLSTATE '.$sqlState.'): '.$driverMessage);
} catch (ErrorException $exception) {
    http_response_code(500);
    $message = trim(preg_replace('/[\r\n\t]+/', ' ', $exception->getMessage()) ?? 'PHP warning or notice during migration.');
    $message = substr($message, 0, 500);
    $source = basename($exception->getFile()).':'.$exception->getLine();
    echo 'Migration runner failed: '.get_class($exception)." (severity {$exception->getSeverity()}): {$message}\n";
    echo "Source: {$source}\n";
    error_log('Deployment migration runner failed: '.$exception->getMessage().' at '.$exception->getFile().':'.$exception->getLine());
} catch (Throwable $exception) {
    http_response_code(500);
    echo "Migration runner failed: ".get_class($exception)."\n";
    error_log('Deployment migration runner failed: '.$exception->getMessage());
}
