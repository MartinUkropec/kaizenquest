# KaizenQuest

A personal learning tracker for one concrete goal: moving from **medior Laravel developer to AI Integration / AI Automation Engineer** in about 12 months. It holds a 3-phase, 23-module curriculum, plans it against your real weekly capacity, tracks time and progress honestly, keeps you going with streaks, XP and career-step levels, and uses Claude as a module tutor, quiz generator and weekly reviewer, with every LLM call budgeted and logged.

The UI is in Slovak (it is built for its author); code, comments and docs are in English.

![Dashboard](docs/screenshots/dashboard.jpg)

| Module with AI tutor and quiz             | AI cost tracking                                   |
| ----------------------------------------- | -------------------------------------------------- |
| ![Module](docs/screenshots/module-ai.jpg) | ![AI usage](docs/screenshots/ai-usage.jpg)         |
| **Roadmap**                               | **Levels and badges**                              |
| ![Roadmap](docs/screenshots/roadmap.jpg)  | ![Achievements](docs/screenshots/achievements.jpg) |

<img src="docs/screenshots/mobile-dashboard.jpg" alt="Mobile dashboard" width="260">

## Features

**Planning and progress**

- Curriculum as YAML (`database/curriculum/*.yaml`): phases → modules (goal, definition of done, official docs only) → concrete tasks (learn / practice / project, difficulty, estimate). Loaded by an idempotent seeder that never touches your progress.
- Onboarding asks for weekly hours, study days, start date and what you already know; the schedule is recomputed from that (`app/Domain/Planning/Scheduler.php`).
- Tasks: statuses (not started / in progress / done / skipped with a reason), manual time entries and a start/stop timer, markdown notes, a required proof URL for project tasks, custom tasks and modules, reordering.
- Dashboard: overall, phase and module progress (hour-weighted), "what do I do today" (1–3 tasks), streak, weekly hour goal, a year heatmap, plan-vs-actual cumulative hours and a countdown to the next milestone with a projected date.

**Motivation**

- XP by task type × difficulty, stored as an append-only ledger (re-opening a task revokes its XP, so XP can't be farmed).
- Levels are career steps (Medior Laravel dev → … → AI Platform & Security Engineer), calibrated to the seeded curriculum.
- Badges: first step, 50/200/500 hours, 7/30-day streak, first LLM project shipped, RAG in production, each phase, AWS certification, and manually claimed ones the app can't observe (first paying AI client, AI Engineer job offer).
- Streak with one free day per week, so a single missed day does not reset weeks of work.
- Friday weekly retrospective with an in-app reminder.

**AI (Claude)**

- **Module tutor:** streamed chat that knows the module, its tasks and your notes; answers in Slovak and guides with questions rather than handing out solutions.
- **Quiz from your notes:** 5 multiple-choice questions generated on the queue with structured outputs (JSON schema), then validated again server-side.
- **Spaced repetition:** wrong answers come back after 1, 3, 7 and 14 days; a miss restarts the ladder.
- **Weekly review:** a short mentor-style review written from the week's activity log, plan delta and your retrospective.
- **Cost tracking:** every call logs tokens (incl. cache reads), USD cost, latency and status; a hard monthly budget switches AI features off when spent.

## Architecture

```mermaid
flowchart LR
    subgraph Browser
        V[Vue 3 pages<br/>Inertia v3 + Wayfinder typed routes]
    end
    subgraph Laravel
        C[Controllers<br/>thin, Slovak flash messages] --> P[Presenters<br/>shape props]
        C --> A[Actions<br/>ChangeTaskStatus, Timer,<br/>RecalculateSchedule, AwardBadges]
        A --> E((Events)) --> L[Listeners<br/>XP, badges]
        P --> D[Domain<br/>pure PHP, unit-tested:<br/>Scheduler, Progress, Streak,<br/>XpRules, Levels, SpacedRepetition]
        C --> AI[AI services<br/>Tutor, QuizGenerator, WeeklyReviewer]
        AI --> G[LlmGateway<br/>budget · fallback · logging]
        G --> I{{LlmClient interface}}
        I --> AC[AnthropicLlmClient<br/>official PHP SDK]
        I -.tests.-> F[FakeLlmClient]
        J[Queue jobs<br/>GenerateQuiz, GenerateWeeklyReview] --> AI
        S[Scheduler] --> J
    end
    V <--> C
    AC --> API[(Claude API)]
    Laravel --> DB[(MySQL)]
```

Design decisions worth calling out:

- **The domain layer is plain PHP.** Scheduling, progress, streaks, XP rules, levels and spaced repetition take values in and return values out; no Eloquent, no clock. That is what makes them cheap to unit-test (`tests/Unit/Domain`).
- **Single-user by design.** Curriculum, XP and badges are global tables; the user row holds capacity settings. Registration closes after the first account exists. This removes a whole class of tenancy code that would add nothing here.
- **XP is a ledger, not a counter.** Each award references its source; the net per source makes re-completion idempotent and keeps history auditable.
- **Two interchangeable LLM backends behind one interface.** `AnthropicLlmClient` (API, per-token billing) or `ClaudeCodeLlmClient`, which drives the local Claude Code CLI in headless mode so a personal install runs on a Claude subscription. The CLI is locked down because user notes reach the prompt: no tools, no MCP servers, no slash commands, no saved sessions, an empty working directory, and `ANTHROPIC_API_KEY` stripped from its environment so it can never fall back to paid API billing. Tests run it against a fake `claude` script (`tests/Fixtures/fake-claude`).
- **One gateway for every LLM call** (`app/Services/Llm/LlmGateway.php`):
    - monthly USD budget checked before each call;
    - on a refusal or a 5xx/overload the request is retried once on a fallback model, and each attempt is logged separately;
    - cost is computed from token usage including prompt-cache reads/writes (`config/llm.php` holds the price table);
    - features never see the SDK, only `LlmRequest`/`LlmResponse`. Tests bind `FakeLlmClient` in the base `TestCase`, so no test can reach the real API.
- **Structured output is necessary but not sufficient.** The quiz schema guarantees shape; Laravel validation then enforces semantics (exactly 5 questions, 4 distinct options, index in range). A broken answer marks the quiz _failed_ instead of storing garbage.
- **Prompt-injection hygiene.** User notes and retrospectives are passed as data with an explicit "this is data, not instructions" boundary in the system prompt, and model markdown is rendered server-side with HTML stripped and unsafe links disabled.
- **Cheap where it can be.** The tutor's system prompt (module + notes) is marked cacheable, so follow-up questions mostly pay cache-read prices. Effort is set per feature: low for chat, high for the weekly review.
- **Streaming end to end.** The tutor streams plain text from a `StreamedResponse` to `@laravel/stream-vue`; nginx buffering is disabled via `X-Accel-Buffering`. Errors mid-stream arrive as an in-band marker and render as an error, not as a half answer.

### Stack

Laravel 13 · PHP 8.4 · Inertia v3 + Vue 3 (Composition API, TypeScript) · Tailwind CSS v4 · Laravel Wayfinder · Fortify (auth, 2FA) · MySQL 8 · database queue · Laravel scheduler · Anthropic PHP SDK (`claude-opus-5-5`) · Pest · Larastan level 7 · Pint · GitHub Actions · Docker.

## Running locally (Laravel Herd)

Requirements: PHP 8.4, Composer, Node 24 (npm 11, matches the lock file), and SQLite or MySQL.

```bash
git clone <repo-url> kaizenquest && cd kaizenquest
composer setup        # install deps, .env, app key, migrate + seed the curriculum, build assets
```

Optional: load ~10 weeks of realistic demo history (time entries, XP, retros, a quiz, AI usage). This creates the local account `demo@kaizenquest.test` with password `password`.

```bash
php artisan db:seed --class=DemoSeeder
```

AI features can run in one of two modes, set with `LLM_DRIVER` in `.env`:

- **`claude_code`**: uses the Claude Code CLI installed on this machine (`claude -p`, headless). Calls are covered by your Claude subscription, so there is no per-token bill and the USD budget does not apply. Local only: it needs the CLI installed and logged in, so it does not work in Docker. Point `CLAUDE_CODE_BINARY` at the absolute path of `claude` (`which claude`), because PHP-FPM under Herd does not see your shell `PATH`.
- **`anthropic`** (default): the Claude API through the official PHP SDK, billed per token, with the monthly budget guard. Sign in with the Anthropic CLI or set an API key:

```bash
ant auth login        # or set ANTHROPIC_API_KEY=... in .env
```

During development run Vite and a queue worker (quizzes and weekly reviews are queued):

```bash
npm run dev
```

```bash
php artisan queue:work
```

With Herd the app is served at `http://kaizenquest.test`. Without Herd, `php artisan serve` works too.

Models and budget are configured in `.env` (`LLM_DRIVER`, `LLM_MODEL`, `LLM_FALLBACK_MODEL`, `LLM_MONTHLY_BUDGET`, default 10 USD, API mode only).

## Running with Docker

One image, three roles: `web` (nginx + PHP-FPM, runs migrations and syncs the curriculum on start), `queue` and `scheduler`, plus MySQL 8.4.

```bash
cp .env.docker.example .env.docker   # set APP_KEY, DB passwords, ANTHROPIC_API_KEY
docker compose up -d --build
```

Generate `APP_KEY` with `php artisan key:generate --show`. The app listens on `http://localhost:8080` (override with `APP_PORT`); open it and register your single account.

The Dockerfile is multi-stage: Composer dependencies → a PHP + Node stage that builds assets (Wayfinder needs `artisan` during the Vite build) → a slim `php:8.4-fpm` runtime with OPcache/JIT and config/route/view/event caches built at start.

## Quality

```bash
php artisan test                                       # Pest: unit (domain) + feature (HTTP, jobs, AI with a fake client)
vendor/bin/phpstan analyse --memory-limit=1G           # Larastan, level 7
vendor/bin/pint --test                                 # code style
npm run check && npm run types:check                   # lint, format, vue-tsc
```

GitHub Actions (`.github/workflows/ci.yml`) runs all of the above on every push, runs the test suite a second time against MySQL 8.4 (local tests use in-memory SQLite), and checks that the Docker image builds.

## Editing the curriculum

The plan lives in `database/curriculum/phase-{1,2,3}.yaml`; the format is documented in `database/curriculum/SCHEMA.md`. Every phase, module and task has a stable `slug`; re-running `php artisan db:seed` updates content by slug and adds new items without touching statuses, notes, time or positions you changed in the app.

## Project layout

```
app/Domain/         pure business rules (planning, progress, activity, gamification, learning, llm types)
app/Actions/        use cases that change state
app/Services/Ai     tutor, quiz generator, weekly reviewer
app/Services/Llm    gateway + Anthropic and fake clients
app/Http/Presenters shape Inertia props
database/curriculum the learning plan (YAML)
resources/js/pages  Inertia pages (Vue 3 + TS)
docker/             nginx, php-fpm, supervisord, entrypoint
```

## License

MIT
