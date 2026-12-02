# Build "Sala" — a private gym tracker (Laravel + Filament + MySQL + Claude AI)

You are building a small private web app for exactly two people, **Stefan** and **Nicoleta**, to log their gym workouts and get AI coaching from Claude. Work step by step, run migrations and tests as you go, and commit at sensible milestones. Ask me before doing anything destructive outside the project folder.

## 1. Stack & setup

- **Latest stable Laravel** (check with composer, don't assume a version), PHP 8.3+.
- **MySQL** database (configure `.env` for MySQL; DB name `sala`).
- **Latest stable Filament** as the *entire* UI (no separate frontend). One panel, mounted at `/` (root), path `app`, so the app opens directly into Filament after login.
- Livewire (comes with Filament) for custom pages. Tailwind via Filament's theme if a custom theme is needed.
- Queue: `database` driver (for AI jobs). Cache: `database` or `file`.
- Pest for tests.
- App locale **`ro`**, fallback `en`, timezone **`Europe/Chisinau`**. Install Filament's Romanian translations; put all custom UI strings in `lang/ro/*.php` (or `lang/ro.json`). **Every user-visible string must be in Romanian** (labels, navigation, notifications, validation messages, empty states, AI output). Code, DB columns and comments stay in English.
- Units: kilograms. Dates shown as `d.m.Y`.
- Dark mode enabled by default, primary color something energetic (e.g. orange/amber).
- **Mobile-first**: this is used on a phone in the gym. Every page must be comfortable on a 390px wide screen: big tap targets, numeric keyboards (`inputmode="decimal"` / `numeric`) for reps & kg, minimal typing.
- Make it a **PWA** (manifest + icons + minimal service worker) so it can be added to the phone home screen.

## 2. Users & auth

- No public registration. Filament login only.
- Seeder creates 2 users: `Stefan` and `Nicoleta`, emails and passwords taken from `.env` (`STEFAN_EMAIL`, `STEFAN_PASSWORD`, `NICOLETA_EMAIL`, `NICOLETA_PASSWORD`) — add these keys to `.env.example`.
- `users` extra fields: `height_cm` (nullable), `birth_year` (nullable), `goal` (enum: `strength`/`hypertrophy`/`tone`/`general` — labels in Romanian: Forță, Masă musculară, Tonifiere, Formă generală), `experience_notes` (text, nullable — free text like injuries/limitations that Claude should consider).
- A "Profilul meu" page to edit these + password.
- Both users can manage the shared exercise catalog. Workouts belong to a user: each user sees **their own** workouts by default, with a toggle/filter to view the partner's (read-only).

## 3. Data model (migrations, models, factories, relations)

**muscle_groups** — `id, name, slug, color, sort_order, timestamps`
Seed (Romanian): Biceps, Triceps, Piept, Spate, Umeri, Picioare, Fesieri, Gambe, Antebrațe, Abdomen (Presă).

**exercises** — `id, muscle_group_id (FK), name, description (nullable), equipment (enum: barbell/dumbbell/machine/cable/bodyweight/kettlebell/band/other — Romanian labels), measurement (enum: weight_reps / reps_only / time — "Greutate + repetări", "Doar repetări", "Timp"), weight_increment_kg (decimal, default 2.5 — smallest jump available for this exercise), is_unilateral (bool), video_url (nullable), notes (nullable), is_active (bool), timestamps, softDeletes`
Optional secondary muscles: pivot `exercise_muscle_group` (secondary).
Seed ~5 common exercises per muscle group (Romanian names, e.g. "Flexii cu haltera", "Extensii la scripete", "Împins la piept cu haltera", "Tracțiuni la helcometru", "Genuflexiuni", "Crunch-uri", "Plank"...).

**workouts** — `id, user_id, date, started_at, finished_at (nullable), status (enum: in_progress/completed), feeling (tinyint 1–5, nullable, "Cum te-ai simțit"), energy (tinyint 1–5, nullable), body_weight_kg (nullable), notes (nullable), ai_recommendation_id (nullable FK — set if the workout was started from an AI plan), timestamps`

**workout_blocks** — groups exercises inside a workout. `id, workout_id, type (enum: superset / abs / single), label (e.g. "Superset 1", "Presă"), position, planned_rounds (int), rest_seconds (nullable), timestamps`

**workout_exercises** — `id, workout_block_id, exercise_id, position, target_reps (nullable), target_weight_kg (nullable), notes (nullable), timestamps`

**exercise_sets** — one row per performed set/round. `id, workout_exercise_id, set_number, reps (nullable), weight_kg (decimal 6,2 nullable), duration_seconds (nullable), rpe (tinyint 1–10 nullable, "Cât de greu a fost"), is_warmup (bool), completed (bool), timestamps`

**workout_templates** + **workout_template_blocks** + **workout_template_exercises** — same structure as above without set data, so a structure can be saved and reused ("Salvează ca șablon").

**ai_recommendations** — `id, user_id, type (enum: next_workout / post_workout_review / progression / weekly_report / chat), input_snapshot (json — the exact data sent), response_text (longtext, markdown), response_json (json nullable — structured output), model, input_tokens, output_tokens, status (pending/done/failed), error (nullable), applied_at (nullable), timestamps`

**personal_records** — `id, user_id, exercise_id, type (max_weight / max_reps / est_1rm / max_volume), value, exercise_set_id, achieved_on, timestamps` (recomputed by an observer/service after each completed workout).

Add proper indexes (user_id+date, exercise_id, etc.) and cascade rules.

## 4. Our training structure (important — design the logging UX around this)

A typical session:
- **2 supersets**, each with **3 exercises** from different muscle groups, full body. Example: Superset 1 = Biceps + Triceps + Picioare; Superset 2 = Biceps + Piept + Spate. Each superset is done for several rounds (default 3–4, editable).
- Then a **"Presă" (abs) block**: **2 exercises × 4 rounds**.

The default new workout should be pre-shaped as: Superset 1 (3 slots), Superset 2 (3 slots), Presă (2 slots, 4 rounds). Users can add/remove blocks and slots freely.

## 5. Filament resources & pages (all Romanian)

Navigation groups: **Antrenament**, **Progres**, **Antrenor AI**, **Catalog**, **Setări**.

1. **Grupe musculare** (Catalog) — CRUD, reorderable, color.
2. **Exerciții** (Catalog) — CRUD with filters by muscle group/equipment, search, toggle active. On the view page: progress chart (max weight & estimated 1RM over time, per user), last 5 sessions, PRs.
3. **Antrenamente** (Antrenament) — list (date, duration, blocks summary, total volume, feeling), filters by user/date range/muscle group. View page shows the full session nicely, grouped by blocks.
4. **Custom page "Antrenament activ"** (the most important screen — make it great on mobile):
   - Start: "Începe antrenament" → choose: empty default structure / from template / from latest AI plan / repeat last workout.
   - For each block, show its exercises as cards in order; for each exercise pick from a searchable select filtered by muscle group (muscle group first, then exercise).
   - **Under each exercise show "Data trecută: 3×10 @ 12.5 kg (12.11)"** — the previous performance of this user on this exercise, plus the current AI progression hint if any (e.g. "Încearcă 15 kg").
   - Logging per round: reps + kg inputs pre-filled from previous round / last session, a big ✓ button to complete the set. Buttons "+ rundă" and "Copiază runda anterioară".
   - Superset flow: after completing the set for exercise 1 → focus exercise 2 → exercise 3 → then a **rest timer** (configurable per block, default 90s) with vibration (`navigator.vibrate`) and a sound when done.
   - Autosave every change (no data loss if the phone locks); resume an `in_progress` workout automatically when opening the app.
   - "Termină antrenamentul" → asks feeling/energy (1–5 emoji scale), body weight (optional), notes → marks completed, recomputes PRs, shows congratulations for any new PR, and dispatches the AI post-workout review job.
5. **Șabloane** (Antrenament) — CRUD for templates.
6. **Dashboard** widgets (per logged-in user):
   - Stats: workouts this week / this month, current streak (weeks with ≥2 workouts), total volume this week vs last week.
   - Chart: weekly volume per muscle group (last 8 weeks).
   - "Grupe neglijate": muscle groups not trained in the last 7+ days.
   - Calendar heatmap of training days (last 3 months).
   - Latest PRs.
   - Latest AI recommendation card with a button "Începe acest antrenament".
   - A small side-by-side Stefan vs Nicoleta weekly comparison (friendly motivation).
7. **Progres** — a page with per-exercise progress charts (select exercise), body weight chart, PR table.
8. **Antrenor AI** pages — see section 6.
9. **Export** — CSV export of all workouts/sets for the current user.

## 6. Claude AI integration

Use the **Anthropic Messages API directly via Laravel's HTTP client** (no extra SDK needed):
- `POST https://api.anthropic.com/v1/messages`, headers `x-api-key`, `anthropic-version: 2023-06-01`, `content-type: application/json`.
- Config file `config/anthropic.php`: `api_key` (`ANTHROPIC_API_KEY`), `model` (`ANTHROPIC_MODEL`, default `claude-sonnet-5-5`), `max_tokens` (default 2000), `timeout` (60s). Add keys to `.env.example`.
- A `App\Services\Ai\ClaudeClient` (send messages, support tool use for structured JSON output, retry on 429/5xx with backoff, log token usage) and a `App\Services\Ai\GymCoach` that builds context and prompts.
- All calls run in **queued jobs**; UI shows "Antrenorul analizează…" and polls/refreshes when done. Results are stored in `ai_recommendations` and reused — never call the API twice for the same input (hash the input snapshot).
- If `ANTHROPIC_API_KEY` is missing, the AI section shows a friendly Romanian message instead of crashing.

**System prompt (store in a Blade/markdown view, not inline):** Claude acts as an experienced, safety-conscious personal trainer; always answers **in Romanian**; concise, practical, motivating; knows our structure (2 supersets × 3 full-body exercises + 2 abs exercises × 4 rounds); uses progressive overload principles; respects the user's goal and `experience_notes` (injuries); never recommends unsafe jumps in weight; says when data is insufficient.

**Do the math in PHP, let Claude reason and explain.** Before calling Claude, compute in a `TrainingAnalyzer` service and include in the context:
- Last ~10 workouts of the user, compacted (date, blocks, exercise, sets as `reps×kg`, RPE, feeling/energy).
- Per exercise: last 3 sessions, best set, estimated 1RM (Epley), trend (up/flat/down), whether all target reps were hit at the same weight in the last 2 sessions, `weight_increment_kg`.
- Per muscle group: days since last trained, weekly volume last 4 weeks.
- User profile (goal, notes, body weight trend).
- Keep the payload compact (JSON, abbreviated keys) to save tokens.

**Features:**
1. **Recomandare pentru următorul antrenament** (`next_workout`) — Claude returns, via a forced tool call with a JSON schema, a full plan: blocks → exercises (must be `exercise_id`s from the provided catalog only; validate server-side and drop unknown IDs) → target rounds, reps and kg, plus a short Romanian explanation per choice. Rules for Claude: balance muscle groups across the last sessions, prioritise neglected groups, keep the 2 supersets × 3 + Presă 2 × 4 structure, vary exercises sensibly. The plan is shown nicely and has a button **"Începe acest antrenament"** that creates an in-progress workout pre-filled with targets.
2. **Analiză după antrenament** (`post_workout_review`) — automatically after finishing: what went well, PRs, what to adjust next time, 2–3 bullet points max. Shown on the workout view page and as a Filament database notification.
3. **Când să crești greutatea** (`progression`) — per-exercise suggestions: increase / keep / decrease / change exercise, with suggested next kg and reason. Rule-based candidates come from `TrainingAnalyzer` (e.g. all sets at target reps with RPE ≤ 8 for 2 sessions → candidate for +`weight_increment_kg`); Claude confirms/adjusts and explains. Store the latest suggestion per exercise so the "Antrenament activ" page can show the hint under each exercise.
4. **Raport săptămânal** (`weekly_report`) — scheduled every Sunday evening (Laravel scheduler) for each user: summary, consistency, progress, focus for next week. Database notification.
5. **Întreabă antrenorul** (`chat`) — a simple chat page where the user can ask free questions ("De ce nu progresez la împins?"); each request includes the compact training context. Keep the conversation history in the session/DB for the current thread.
6. **Istoric AI** — list of all past recommendations with type, date, token usage and cost estimate.

Render Claude's markdown safely (CommonMark, no raw HTML).

## 7. Extra niceties

- Personal records detection with a small celebration (confetti or a highlighted notification) when a PR is set.
- Estimated 1RM displayed on exercise pages.
- "Repetă ultimul antrenament" one-tap option.
- Body weight log (from workout finish dialog) with a chart.
- Soft delete exercises (keep history intact); hide inactive exercises from selects.
- Seed a realistic **demo history** (optional seeder `DemoWorkoutSeeder`, ~6 weeks for both users, with gradual progression) so charts and AI can be tested — don't run it by default in production.

## 8. Quality

- Policies: a user can only edit their own workouts; partner's workouts are read-only.
- Form validation with Romanian messages (reps 0–200, kg 0–500, etc.).
- Pest tests: models/relations, TrainingAnalyzer (1RM, progression candidates, neglected groups), workout logging flow (create → log sets → finish → PRs), AI jobs with `Http::fake()` (including tool-call JSON parsing and invalid exercise IDs), policies.
- Run `php artisan test` and fix failures before finishing.
- Use Laravel Pint for code style.

## 9. Deliverables

- Working app with migrations, seeders (`php artisan migrate --seed` creates muscle groups, exercises, the 2 users).
- `README.md` (Romanian or English) with: install steps, `.env` keys, queue worker (`php artisan queue:work`), scheduler cron (`* * * * * php artisan schedule:run`), an nginx + PHP-FPM deployment example, and how to change the Claude model.
- At the end, give me a short summary of what was built, the default logins source, and anything that still needs my input.
