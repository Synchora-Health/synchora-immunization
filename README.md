# SynchoraHealth Immunization

A Laravel-compatible Composer library for immunization dose timing, next-due selection, and a clinic-scoped child and dose registry. The Laravel example uses SQLite and a fictional two-dose series. Use synthetic records when running the example.

## Run the example

Requires PHP 8.2 or later with PDO SQLite, Laravel's standard PHP extensions, and Composer. Run these commands from the clone:

```sh
composer install
mkdir -p example/bootstrap/cache
touch example/database/demo.sqlite
export APP_ENV=local
export DEMO_NORTH_TOKEN="$(php -r 'echo bin2hex(random_bytes(32));')"
export DEMO_SOUTH_TOKEN="$(php -r 'echo bin2hex(random_bytes(32));')"
php example/artisan migrate
php -S 127.0.0.1:8080 -t example/public example/public/index.php &
```

Use the same shell for the following requests. The first two commands also require `jq`.

```sh
url=http://127.0.0.1:8080
child=$(curl -fsS "$url/children" \
  -H "Authorization: Bearer $DEMO_NORTH_TOKEN" -H 'Content-Type: application/json' \
  -d '{"name":"Example Child","birth_date":"2020-01-01"}' | jq -er .id)

dose=$(curl -fsS "$url/children/$child/doses" \
  -H "Authorization: Bearer $DEMO_NORTH_TOKEN" -H 'Content-Type: application/json' \
  -d '{"code":"DEMO-A1","given_on":"2020-03-01"}' | jq -er .id)

curl -fsS "$url/children/$child/next-due" -H "Authorization: Bearer $DEMO_NORTH_TOKEN"

curl -fsS -X PATCH "$url/children/$child/doses/$dose" \
  -H "Authorization: Bearer $DEMO_NORTH_TOKEN" -H 'Content-Type: application/json' \
  -d '{"revision":1,"given_on":"2020-03-03","reason":"Synthetic date transcription"}'

curl -fsS "$url/children/$child/next-due" -H "Authorization: Bearer $DEMO_NORTH_TOKEN"
curl -sS -o /dev/null -w '%{http_code}\n' "$url/children/$child/next-due" \
  -H "Authorization: Bearer $DEMO_SOUTH_TOKEN"
```

The next dose moves from March 29 to March 31, 2020. The south-clinic request returns HTTP 404. Each correction stores the previous date, reason, staff identity, and time. A stale revision returns HTTP 409. The [OpenAPI contract](openapi.json) documents the example endpoints.

## Use the library in Laravel

Configure the GitHub repository as a Composer VCS repository and require the tagged version:

```sh
composer config repositories.synchora-immunization vcs https://github.com/Synchora-Health/synchora-immunization.git
composer require synchora-health/synchora-immunization:^0.1
```

The library supports Illuminate Database 8.83 and 12 on PHP 8.2 or later. Laravel 12 runs the example. `DoseTiming::effectiveDueDate` calculates the later of the age-based date and the previous dose plus the minimum interval. `NextDue::group` selects eligible doses on the earliest due date. Supply the eligible rows after checking dose history and prerequisites.

For a new registry, review and apply the example migration, then construct `Registry` with a Laravel database connection and an ordered schedule. Authenticate staff in the host application, validate request input, and derive the clinic and staff identifiers from the authenticated identity. The sample bearer tokens are intended for a local synthetic demo. The sample schedule is fictional.

When integrating an existing hospital system, call the shared scheduling functions inside the host schedule service. Keep the existing routes, response mapping, registration and dose adapters, and visit reconciler connected to the host models. The example migration targets its own registry tables and is only needed by the example registry. Existing hospital records require no schema change to use the scheduling functions.

## Contribute

Open an issue or submit a pull request with a reproduction or a test when applicable. Run `composer test` before submitting. Use synthetic records in examples, tests, and issue reports.

MIT licensed. See [LICENSE](LICENSE) and [NOTICE](NOTICE).
