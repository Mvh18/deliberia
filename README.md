# Deliberia

> *Deliberate practice for software engineers.*

Deliberia is a self-hosted learning and interview-preparation workspace. It connects what you
study (videos, articles, courses) with the problems you practice on LeetCode, and tracks progress
by **concept mastery**, which you assess yourself, instead of hours watched.

> **Language:** the interface, the architecture decisions and the workflow guide are in Spanish.

Passive consumption creates an illusion of learning. Deliberia closes the loop:

1. **Consume** — organize videos, articles and courses into learning paths.
2. **Process** — take notes, including notes pinned to a video timestamp.
3. **Practice** — log attempts on LeetCode problems with a solution journal.
4. **Assess** — rate your level in each concept and compare it with your target.

## Features

- **Learning library** — register YouTube videos, articles and courses by URL. Video metadata
  (title, duration, thumbnail) is fetched in the background and can be edited; articles and
  courses are filled in by hand.
- **Concepts and patterns** — model topics such as "two pointers" or "composite indexes", define
  prerequisites between them (cycle-free) and link resources and problems to them.
- **Mastery levels** — rate each concept on a four-step scale (know, understand, apply, defend)
  and set a target level. A concept is complete when you reach its target.
- **Learning paths** — ordered paths mixing resources, problems and concepts, with drag-and-drop
  reordering and a completion percentage.
- **Problem tracking** — register LeetCode problems by URL with duplicate detection across URL
  variants, difficulty and metadata, and paid-subscription flags.
- **Attempts and solution journal** — record result, time spent, self-assessment, hints used,
  language, approach, complexity, recognized pattern and mistakes for every attempt.
- **Notes** — write notes on resources, problems and concepts. On videos, pin a note to a moment
  and jump straight back to it in the embedded player.
- **Dashboard** — resources in progress, problems solved by difficulty and recent attempts.
- **Bulk import** — load a curated list of videos and problems from a JSON file.

## Design principles

- **Concepts over content.** Progress is about concepts and patterns, not videos watched.
- **Complement, don't replicate.** External platforms are linked and tracked, never copied.
  YouTube is used only through the official embedded player and API; nothing is downloaded.
- **Private by design.** Single-tenant, public registration disabled, every record scoped to its
  owner and covered by cross-user authorization tests.
- **Simple first.** The simplest solution that solves the current problem.

## Tech stack

Laravel 13 · Inertia 3 + React 19 + TypeScript · Tailwind CSS 4 + shadcn/ui · PostgreSQL 17 ·
Redis 7 · Docker Compose. Rationale and rejected alternatives are documented as ADRs in
[docs/adr/](docs/adr/).

Quality is enforced in CI on every push and pull request: secret scanning (gitleaks), Pint,
Larastan (level 8), PHPUnit against a real PostgreSQL instance, and type-checked, linted frontend
builds.

## Getting started

The Docker setup is a **development environment** meant to run on your own machine. There is no
production image, so do not expose it to the internet.

### Requirements

- [Docker](https://docs.docker.com/get-docker/) with Compose v2
- Git
- [pre-commit](https://pre-commit.com) (only to contribute; installs the security hooks)

PHP, Composer and Node are **not** needed on your machine: everything runs in containers.

### Run it

```bash
git clone https://github.com/Mvh18/deliberia.git
cd deliberia
docker compose up -d --build --wait   # or, with make: make up
```

The first start takes a couple of minutes: it installs dependencies, creates `.env` from
`.env.example`, generates the application key and runs migrations. Later starts are fast and
never touch your data or your `.env`. When it finishes, open <http://localhost:8100>.

### Create your user

Public registration is **disabled**. Create a user from the terminal:

```bash
docker compose exec app php artisan deliberia:user:create   # or: make user
```

You will be prompted for a name, email and password (hidden). For scripting, use `--name`,
`--email` and `--password-env=VARIABLE_NAME`; the password is never passed as an argument.

### Optional configuration

| Variable | Purpose |
|---|---|
| `YOUTUBE_API_KEY` | YouTube Data API v3 key (free). Without it, videos are registered through oEmbed and have no duration. |
| `LEETCODE_METADATA_ENABLED` | Set to `false` to disable the unofficial LeetCode GraphQL lookup. Titles then come from the URL slug and can be edited by hand. |

Restart the worker after changing them: `docker compose restart worker`.

### Import a learning path

A curated list can be loaded from a JSON file, with videos and problems grouped by concept or
pattern:

```bash
docker compose exec app php artisan deliberia:path:import path.json --user=you@example.com
```

The format is described in [docs/examples/path-import.example.json](docs/examples/path-import.example.json).
Each group has a `concept` (with `kind`: `concept` or `pattern`) and a list of `items`, each with
a YouTube (video) or LeetCode (problem) `url`. The command:

- is **idempotent**: running it twice does not duplicate paths, concepts, videos or problems;
- adds items to the path in file order and links each one to its group's concept;
- fetches metadata in the background (the `worker` service must be running);
- **rejects invalid URLs** (unsupported domain, not a video or problem) and continues with the
  rest, ending with a summary of created, reused and rejected items.

The repository only includes a short example: you prepare the full list yourself.

### Ports

All ports are published on `127.0.0.1` only and can be changed in `.env`.

| Service | Variable | Default |
|---|---|---|
| Application | `APP_PORT` | 8100 |
| Vite (HMR) | `VITE_PORT` | 5180 |
| PostgreSQL | `DB_FORWARD_PORT` | 5440 |
| Redis | `REDIS_FORWARD_PORT` | 6390 |

### Commands

| Command | What it does |
|---|---|
| `make up` / `make down` | Start / stop the environment (data is preserved) |
| `make test` | Pint, Larastan and the PHP tests |
| `make lint` | Pint and Larastan, plus `vp check` and `tsc` for the frontend |
| `make fix` | Auto-fix formatting |
| `make shell` | Open a shell in the app container |
| `make logs` | Follow logs from all services |
| `make fresh` | Wipe data and re-run migrations |
| `make hooks` | Install pre-commit hooks |

`make` is optional (it is not installed on Windows by default): each target wraps a
`docker compose ...` command, shown in the [Makefile](Makefile).

## Security

Deliberia is designed to run locally and to be developed in the open:

- Registration is disabled and every page with user data requires an authenticated session.
- Ports bind to localhost only; secrets live in `.env`, which is git-ignored.
- Gitleaks runs as a pre-commit hook and in CI over the full history; GitHub secret scanning
  and push protection are enabled.

To report a vulnerability, see [SECURITY.md](SECURITY.md).

## Contributing

Contributions are welcome. Read [CONTRIBUTING.md](CONTRIBUTING.md) first, then install the hooks
(they scan for secrets and validate commit messages):

```bash
pre-commit install --hook-type pre-commit --hook-type commit-msg   # or: make hooks
```

- Workflow, resuming work and the publishing checklist: [docs/WORKFLOW.md](docs/WORKFLOW.md)
- Architecture decisions: [docs/adr/](docs/adr/)

## License

[MIT](LICENSE)
