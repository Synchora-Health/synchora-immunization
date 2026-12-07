# SynchoraHealth Immunization

A Laravel-compatible Composer library for immunization dose timing, next-due selection, and a clinic-scoped child and dose registry. The Laravel example uses SQLite and a fictional two-dose series. Use synthetic records when running the example.

## Quick start

You'll need Git, PHP 8.2 or later with PDO SQLite and Laravel's standard extensions, Composer, `curl`, and `jq`. Run the following blocks in the same terminal.

```sh
git clone https://github.com/Synchora-Health/synchora-immunization.git
cd synchora-immunization
composer install
mkdir -p example/bootstrap/cache
touch example/database/demo.sqlite
export APP_ENV=local
php example/artisan migrate
```

Generate two temporary bearer tokens, one for each demo clinic. The server reads these environment variables when it starts.
Set `DEMO_PORT` before running this block if port 8080 is already in use.

```sh
export DEMO_NORTH_TOKEN="$(php -r 'echo bin2hex(random_bytes(32));')"
export DEMO_SOUTH_TOKEN="$(php -r 'echo bin2hex(random_bytes(32));')"
demo_port=${DEMO_PORT:-8080}
php -S "127.0.0.1:$demo_port" -t example/public example/public/index.php &
demo_pid=$!
```

### Try the API

Once the server reports that it has started, register a synthetic child and record the first dose as North clinic staff.

```sh
url="http://127.0.0.1:$demo_port"
child=$(curl -fsS "$url/children" \
  -H "Authorization: Bearer $DEMO_NORTH_TOKEN" -H 'Content-Type: application/json' \
  -d '{"name":"Example Child","birth_date":"2020-01-01"}' | jq -er .id)

dose=$(curl -fsS "$url/children/$child/doses" \
  -H "Authorization: Bearer $DEMO_NORTH_TOKEN" -H 'Content-Type: application/json' \
  -d '{"code":"DEMO-A1","given_on":"2020-03-01"}' | jq -er .id)
```

Check the next due date, correct the recorded administration date, and check again.

```sh
curl -fsS "$url/children/$child/next-due" -H "Authorization: Bearer $DEMO_NORTH_TOKEN"

curl -fsS -X PATCH "$url/children/$child/doses/$dose" \
  -H "Authorization: Bearer $DEMO_NORTH_TOKEN" -H 'Content-Type: application/json' \
  -d '{"revision":1,"given_on":"2020-03-03","reason":"Synthetic date transcription"}'

curl -fsS "$url/children/$child/next-due" -H "Authorization: Bearer $DEMO_NORTH_TOKEN"
```

The correction moves the next due date from `2020-03-29` to `2020-03-31`. Each correction stores the previous date, reason, staff identity, and time. Submitting a correction with a stale revision returns HTTP 409.

Verify that South clinic staff receive HTTP 404 for the same child, then stop the demo server.

```sh
curl -sS -o /dev/null -w '%{http_code}\n' "$url/children/$child/next-due" \
  -H "Authorization: Bearer $DEMO_SOUTH_TOKEN"
kill "$demo_pid"
```

See the [OpenAPI contract](openapi.json) for request fields and response schemas.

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
