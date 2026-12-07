<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\TestCase;

final class ExampleApiTest extends TestCase
{
    private const NORTH = 'synthetic-test-north-token-placeholder';
    private const SOUTH = 'synthetic-test-south-token-placeholder';

    private Kernel $kernel;

    protected function setUp(): void
    {
        putenv('APP_ENV=testing');
        putenv('DB_DATABASE=:memory:');
        putenv('DEMO_NORTH_TOKEN=' . self::NORTH);
        putenv('DEMO_SOUTH_TOKEN=' . self::SOUTH);
        $app = require __DIR__ . '/../example/bootstrap.php';
        $this->kernel = $app->make(Kernel::class);
        $this->kernel->bootstrap();
        self::assertSame(0, Artisan::call('migrate', ['--force' => true]));
    }

    protected function tearDown(): void
    {
        restore_error_handler();
        restore_exception_handler();
        foreach (['APP_ENV', 'DB_DATABASE', 'DEMO_NORTH_TOKEN', 'DEMO_SOUTH_TOKEN'] as $variable) {
            putenv($variable);
        }
    }

    public function test_workflow_and_clinic_isolation(): void
    {
        $child = ['name' => 'Example Child', 'birth_date' => '2020-01-01'];
        $this->request('POST', '/children', $child, null)->assertUnauthorized();
        $this->request('POST', '/children', $child)->assertCreated()->assertExactJson(['id' => 1]);
        $this->request('GET', '/children/1/next-due')
            ->assertOk()->assertJsonPath('next_due.code', 'DEMO-A1');
        $this->request('GET', '/children/1/next-due', [], self::SOUTH)->assertNotFound();

        $first = ['code' => 'DEMO-A1', 'given_on' => '2020-03-01'];
        $this->request('POST', '/children/1/doses', $first, self::SOUTH)->assertNotFound();
        $this->request('POST', '/children/1/doses', $first)->assertCreated()->assertExactJson(['id' => 1, 'revision' => 1]);
        $this->request('POST', '/children/1/doses', $first)->assertConflict();
        $this->request('GET', '/children/1/next-due')
            ->assertOk()->assertExactJson(['next_due' => ['code' => 'DEMO-A2', 'due_on' => '2020-03-29']]);

        $correction = ['revision' => 1, 'given_on' => '2020-03-03', 'reason' => 'Synthetic date transcription'];
        $this->request('PATCH', '/children/1/doses/1', $correction, self::SOUTH)->assertNotFound();
        $this->request('PATCH', '/children/1/doses/1', $correction)->assertOk()->assertJsonPath('revision', 2);
        $this->request('PATCH', '/children/1/doses/1', $correction)->assertConflict();
        $this->request('GET', '/children/1/next-due')->assertOk()->assertJsonPath('next_due.due_on', '2020-03-31');

        $audit = DB::table('registry_dose_revisions')->sole();
        self::assertSame('2020-03-01', $audit->previous_given_on);
        self::assertSame('north-staff', $audit->corrected_by);
        $this->request('POST', '/children/1/doses', ['code' => 'DEMO-A2', 'given_on' => '2019-12-31'])
            ->assertUnprocessable();
        $this->request('POST', '/children/1/doses', ['code' => 'DEMO-A2', 'given_on' => '2020-03-31'])
            ->assertCreated();
        $this->request('GET', '/children/1/next-due')->assertOk()->assertExactJson(['next_due' => null]);
    }

    private function request(string $method, string $uri, array $input = [], ?string $token = self::NORTH): TestResponse
    {
        $headers = ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json'];
        if ($token !== null) {
            $headers['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
        }

        $request = Request::create($uri, $method, [], [], [], $headers, json_encode($input));

        return TestResponse::fromBaseResponse($this->kernel->handle($request));
    }
}
