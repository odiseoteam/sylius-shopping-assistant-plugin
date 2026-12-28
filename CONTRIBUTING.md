# Contributing

Issues and pull requests are welcome at
[odiseoteam/sylius-shopping-assistant-plugin](https://github.com/odiseoteam/sylius-shopping-assistant-plugin).

## The test application

The plugin is developed against a real Sylius application: `tests/TestApplication`, running on top
of `sylius/test-application`. With Docker:

```bash
make init            # Containers, composer install, frontend build
make database-init   # Create the database and run migrations
make load-fixtures   # Sylius fixtures
make up / make down  # Start / stop
make php-shell       # A shell in the PHP container
```

The shop is at <http://localhost/en_US/> and the admin at <http://localhost/admin> (`sylius` /
`sylius`). `make init` copies `compose.override.dist.yml` to `compose.override.yml`, which is yours:
if port 80, 3306 or 8025 is taken, change it there.

The model is never called in tests: the test application scripts its answers
(`tests/TestApplication/src/Provider/ScriptedModelProvider.php`), so without a key the chat in the
browser has nothing to say and answers that it could not reply. `/agent/showcase` renders every card
over the catalog without the model. To chat with a real model, set in
`tests/TestApplication/.env.local` and clear the cache (`vendor/bin/console cache:clear`):

```bash
# The platform of every role; SHOPPING_ASSISTANT_TURN_PLATFORM moves only the turn.
TEST_APP_MODEL_PROVIDER=anthropic
ANTHROPIC_API_KEY=...
# Optional: another turn model; the default is claude-haiku-5-5.
# SHOPPING_ASSISTANT_TURN_MODEL=claude-sonnet-5-5
# Optional: the turn on OpenAI; memory and judge stay on TEST_APP_MODEL_PROVIDER.
# SHOPPING_ASSISTANT_TURN_PLATFORM=openai
# SHOPPING_ASSISTANT_TURN_MODEL=gpt-5.4-mini
# OPENAI_API_KEY=...
```

## Running the checks

```bash
make static          # ECS, PHPStan, Deptrac and the Composer dependency analyser
make phpunit         # Unit, integration and functional suites
make vitest          # The widget's JavaScript
make behat           # Admin and shop scenarios; the @javascript ones in headless Chromium
make ci              # All of the above
```

Without Docker, the same tools run directly:

```bash
vendor/bin/phpunit --testsuite unit      # unit, integration, functional; none runs them all
vendor/bin/phpstan analyse -c phpstan.neon
vendor/bin/ecs check src tests           # --fix to autofix
vendor/bin/deptrac analyse --config-file=deptrac.yaml
etc/behat.sh                             # needs chromium and chromedriver for the @javascript ones
```

## The documentation

`docs/` is a VitePress site, for this plugin and for Pro:

```bash
cd docs
npm install
npm run docs:dev     # preview
npm run docs:build   # fails on a dead link
```

- What's Pro goes with its topic, with the `Pro` badge in the title and in the sidebar.
- `docs/parts/` holds the steps the two installation guides share.
- Give each page a `description`: it's what `llms.txt` shows an AI agent to choose it.

## What CI enforces

Every pull request runs Sylius 2.2 / 2.3 × PHP 8.2-8.4 on MySQL 8.4, plus a PostgreSQL 16
job, with:

- The plugin's mapping valid and in sync with its migrations.
- PHPStan at level max, ECS, Deptrac and the Composer dependency analyser.
- The widget's Vitest suite.

## Conventions

- Comments explain **why**, not what.
- Capabilities only see ports, models and the core; Deptrac enforces it.
- Strings the shopper reads go through the translator. Tool descriptions, prompts and skills are
  read by the model: changing them changes how it behaves.
