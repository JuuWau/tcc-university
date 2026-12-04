<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\ConfigurationUrlParser;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\Process\Process;

require dirname(__DIR__, 2).'/vendor/autoload.php';
require __DIR__.'/ReportStressData.php';

function bootstrap(string $directory): void
{
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    $app->make(ConsoleKernel::class)->bootstrap();

    if (! $app->environment('local', 'testing')) {
        throw new RuntimeException('Execute o teste em um ambiente local ou de testes.');
    }

    config([
        'app.debug' => false,
        'app.key' => config('app.key') ?: 'base64:'.base64_encode(random_bytes(32)),
        'cache.default' => 'array',
        'session.driver' => 'array',
        'logging.default' => 'single',
        'logging.channels.single.path' => $directory.'/laravel.log',
        'excel.temporary_files.local_path' => $directory.'/excel',
        'excel.temporary_files.remote_disk' => null,
    ]);
}

function connectToFixture(string $engine, string $schema, string $directory): void
{
    $connection = config("database.connections.{$engine}");
    if ($engine === 'pgsql') {
        $connection = (new ConfigurationUrlParser)->parseConfiguration($connection);
        unset($connection['schema']);
        $connection['search_path'] = $schema;
    } else {
        unset($connection['url']);
        $connection['database'] = $directory.'/fixture.sqlite';
    }

    config(['database.connections.report_stress' => $connection]);
    DB::setDefaultConnection('report_stress');
}

/** @return array<string, array{path: string, filters: array, result: ?string}> */
function scenarios(array $data, bool $search, bool $export = false): array
{
    $cases = [];
    $period = ['period_id' => $data['period']];
    $clinic = ['clinic_id' => $data['clinic']];
    $filters = [
        'appointments' => $period + $clinic + ['responsible_id' => $data['user'], 'status' => 'completed'],
        'students' => $period + ['invitation_status' => 'accepted'],
        'patients' => ['patient_type' => 'pediatrics', 'status' => 'tratamento'],
        'clinics' => $period + ['status' => 'active'],
        'students-performance' => $period + $clinic,
    ];

    foreach (ReportStressData::REPORTS as $name => [, $result, $exportPath]) {
        $path = "/reports/{$name}/data";
        if ($export) {
            $cases["{$name}/excel"] = ['path' => "/reports/{$name}/{$exportPath}", 'filters' => [], 'result' => null];

            continue;
        }

        $cases["{$name}/geral"] = ['path' => $path, 'filters' => ['page' => 2, 'per_page' => 15], 'result' => $result];
        $cases["{$name}/filtros"] = ['path' => $path, 'filters' => $filters[$name] + ['per_page' => 15], 'result' => $result];
        if ($search) {
            $cases["{$name}/busca"] = ['path' => $path, 'filters' => ['search' => 'Teste', 'per_page' => 15], 'result' => $result];
        }
    }

    return $cases;
}

function measure(int $userId, array $cases, int $iterations, int $offset = 0): array
{
    $guard = Auth::guard('web');
    $guard->setUser(User::findOrFail($userId));
    $kernel = app(HttpKernel::class);
    $queries = 0;
    DB::listen(function () use (&$queries): void {
        $queries++;
    });

    $results = [];
    $names = array_keys($cases);
    for ($round = 0; $round < $iterations; $round++) {
        for ($index = 0; $index < count($names); $index++) {
            $name = $names[($index + $offset + $round) % count($names)];
            $case = $cases[$name];
            $request = Request::create($case['path'], 'GET', $case['filters'], server: ['HTTP_ACCEPT' => 'application/json']);
            $queries = 0;
            memory_reset_peak_usage();
            $start = hrtime(true);
            $response = $kernel->handle($request);
            $kernel->terminate($request, $response);
            $elapsed = (hrtime(true) - $start) / 1e6;
            $peak = memory_get_peak_usage(true) / 1048576;
            $status = $response->getStatusCode();
            $error = null;

            if ($status !== 200) {
                $detail = ($response->exception ?? null)?->getMessage() ?? '';
                $error = trim("HTTP {$status} ".strtok($detail, "\n"));
            } elseif ($case['result'] === null) {
                if ($response instanceof BinaryFileResponse) {
                    $path = $response->getFile()->getPathname();
                    $zip = new ZipArchive;
                    if ($zip->open($path) !== true) {
                        $error = 'XLSX inválido';
                    } else {
                        if ($zip->locateName('xl/worksheets/sheet1.xml') === false) {
                            $error = 'XLSX sem planilha';
                        }
                        $zip->close();
                    }
                    unlink($path);
                } else {
                    $error = 'Resposta sem arquivo XLSX';
                }
            } else {
                $json = json_decode($response->getContent(), true);
                if (empty($json[$case['result']]['data']) || ! isset($json['summary']['total'])) {
                    $error = 'Listagem vazia ou resumo ausente';
                }
            }

            $results[$name][] = ['ms' => $elapsed, 'sql' => $queries, 'peak' => $peak, 'error' => $error];
        }
    }

    return $results;
}

function runWorkers(array $settings, int $workers): array
{
    $processes = [];
    $results = [];

    try {
        for ($index = 0; $index < $workers; $index++) {
            $payload = json_encode($settings + ['offset' => $index], JSON_THROW_ON_ERROR);
            $process = new Process([PHP_BINARY, __FILE__], dirname(__DIR__, 2), ['REPORT_STRESS_WORKER' => $payload]);
            $process->setTimeout($settings['timeout'] ?? max(60, 30 * $settings['iterations']));
            $process->start();
            $processes[] = $process;
        }

        foreach ($processes as $process) {
            if ($process->wait() !== 0) {
                throw new RuntimeException('Falha em um processo de teste: '.trim($process->getErrorOutput() ?: $process->getOutput()));
            }

            foreach (json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR) as $name => $samples) {
                $results[$name] = array_merge($results[$name] ?? [], $samples);
            }
        }
    } finally {
        foreach ($processes as $process) {
            if ($process->isRunning()) {
                $process->stop(1);
            }
        }
    }

    return $results;
}

function printResults(array $results): int
{
    printf("\n%-29s %7s %10s %10s %10s %9s %9s\n", 'Cenário', 'Amostras', 'Média ms', 'p95 ms', 'Máx. ms', 'SQL méd.', 'Pico MiB');
    $errors = 0;
    foreach ($results as $name => $samples) {
        $failures = array_values(array_unique(array_filter(array_column($samples, 'error'))));
        $successes = array_filter($samples, fn (array $sample) => $sample['error'] === null);
        $errors += count($samples) - count($successes);
        $latencies = array_column($successes, 'ms');
        sort($latencies);
        $count = count($successes);

        if ($count > 0) {
            printf("%-29s %7d %10.1f %10.1f %10.1f %9.1f %9.1f\n", $name, $count,
                array_sum($latencies) / $count, $latencies[(int) ceil($count * 0.95) - 1], max($latencies),
                array_sum(array_column($successes, 'sql')) / $count, max(array_column($successes, 'peak')));
        }

        foreach ($failures as $failure) {
            printf("%-29s erro (%d/%d) %s\n", $name, count($samples) - $count, count($samples), $failure);
        }
    }

    return $errors;
}

function numberOption(array $options, string $name, int $default, int $min, int $max): int
{
    $value = filter_var($options[$name] ?? $default, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    if ($value === false) {
        throw new InvalidArgumentException("--{$name} deve ser um inteiro de {$min} a {$max}.");
    }

    return $value;
}

function run(array $options): int
{
    $patients = numberOption($options, 'patients', 5000, 500, 50000);
    $workers = numberOption($options, 'workers', 4, 1, 12);
    $iterations = numberOption($options, 'iterations', 5, 1, 100);
    $schema = 'report_stress_'.bin2hex(random_bytes(8));
    $directory = sys_get_temp_dir().'/'.$schema;
    if (! mkdir($directory, 0700)) {
        throw new RuntimeException('Não foi possível criar o diretório temporário do teste.');
    }
    $postgres = null;
    $schemaCreated = false;

    try {
        bootstrap($directory);
        $engine = isset($options['sqlite']) ? 'sqlite' : config('database.default');
        if (! in_array($engine, ['sqlite', 'pgsql'], true)) {
            throw new RuntimeException('Configure uma conexão pgsql ou use --sqlite.');
        }

        if ($engine === 'pgsql') {
            $postgres = DB::connection('pgsql');
            $postgres->statement('CREATE SCHEMA "'.$schema.'"');
            $schemaCreated = true;
        } else {
            touch($directory.'/fixture.sqlite');
        }

        connectToFixture($engine, $schema, $directory);
        if (Artisan::call('migrate', ['--database' => 'report_stress', '--force' => true]) !== 0) {
            throw new RuntimeException(Artisan::output());
        }

        printf("Gerando dados fictícios no %s...\n", $engine === 'pgsql' ? 'PostgreSQL (schema descartável)' : 'SQLite temporário');
        $data = ReportStressData::seed($patients);
        if ($engine === 'pgsql') {
            DB::statement('ANALYZE users, people, students, periods, student_periods, user_invites, patients, patient_students, clinics, schedule_slots, schedule_slots_responsibles, schedule_enrollments, appointments');
        }
        $cases = scenarios($data, $engine === 'pgsql');
        printf("%d pacientes, %d estudantes, %d agendamentos\n", $patients, $data['students'], $data['appointments']);
        printf("%d processos concorrentes × %d repetições × %d cenários (%d requisições)\n",
            $workers, $iterations, count($cases), $workers * $iterations * count($cases));

        $startedAt = hrtime(true);
        $results = runWorkers(compact('engine', 'schema', 'directory', 'data', 'cases', 'iterations'), $workers);
        $duration = (hrtime(true) - $startedAt) / 1e9;
        $errors = printResults($results);
        printf("\nConsultas: %.2f s, %.1f req/s, %d erros.\n", $duration, $workers * $iterations * count($cases) / $duration, $errors);

        if (isset($options['exports'])) {
            echo "\nGerando uma exportação completa por relatório...\n";
            $exports = [];
            foreach (scenarios($data, false, true) as $name => $case) {
                try {
                    $exports += runWorkers(compact('engine', 'schema', 'directory', 'data') + [
                        'cases' => [$name => $case], 'iterations' => 1, 'timeout' => 300,
                    ], 1);
                } catch (RuntimeException|JsonException $exception) {
                    $exports[$name] = [['error' => strtok($exception->getMessage(), "\n")]];
                }
            }
            $errors += printResults($exports);
        }

        return $errors > 0 ? 1 : 0;
    } finally {
        DB::purge('report_stress');
        if ($schemaCreated) {
            $postgres->statement('DROP SCHEMA "'.$schema.'" CASCADE');
        }
        File::deleteDirectory($directory);
    }
}

try {
    if (($payload = getenv('REPORT_STRESS_WORKER')) !== false) {
        $settings = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);
        bootstrap($settings['directory']);
        connectToFixture($settings['engine'], $settings['schema'], $settings['directory']);
        echo json_encode(measure($settings['data']['user'], $settings['cases'], $settings['iterations'], $settings['offset']), JSON_THROW_ON_ERROR);
        exit(0);
    }

    $options = getopt('', ['patients:', 'workers:', 'iterations:', 'exports', 'sqlite', 'help']);
    if (isset($options['help'])) {
        echo "php tests/Performance/report-stress.php [--patients=5000] [--workers=4] [--iterations=5] [--exports] [--sqlite]\n";
        exit(0);
    }

    exit(run($options));
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage().PHP_EOL);
    exit(1);
}
