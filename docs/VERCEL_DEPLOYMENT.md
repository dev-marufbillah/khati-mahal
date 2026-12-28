# KHATI MAHAL on Vercel — Experimental Deployment

> **Status: EXPERIMENTAL.** This setup exists to test how far Laravel 13 runs on
> Vercel's Container runtime. It is **not** a production architecture. For a real
> shop, use a VPS (see [INSTALLATION.md](INSTALLATION.md)).

## Why a container?

Vercel has no native PHP runtime. Its officially supported path for Laravel is a
**Docker container** (Vercel Functions on Fluid compute). The community
`vercel-php` runtime was archived on 2026-10-29 and is not recommended for new
projects. This repo therefore ships a `Dockerfile` based on **FrankenPHP**
(single process serving PHP + static files on port 8080, the port Vercel
containers listen on).

## What is configured for the experiment

| Area | Setting | Why |
|---|---|---|
| Runtime | FrankenPHP (PHP 8.4) in Docker | Vercel's supported Laravel path |
| Database | SQLite at `/tmp/khati_mahal.sqlite` | No MariaDB on Vercel; **ephemeral** |
| Sessions | `cookie` driver | No shared DB session store |
| Cache | `array` driver | No persistent cache store |
| Queue | `sync` | No queue workers on Vercel |
| Files | `public` disk (container FS) | **Ephemeral** — uploads vanish on restart |
| App mode | `demo` | No real payments/couriers; clearly marked demo |
| Scheduler | **Not running** | No cron inside a Vercel container |

## Known limitations (will not work as on a VPS)

- **Data does not persist.** The container filesystem is ephemeral; SQLite data
  and uploaded images disappear when the container restarts or scales to zero.
- **Background jobs do not run.** SMS, emails, courier sync and tracking events
  queued for later will not be processed (queue is `sync`, so they run inside the
  web request instead — slow and may time out).
- **Scheduled tasks do not run.** Payment reconciliation, shipment sync,
  follow-ups and updates need an external trigger (e.g. Vercel Cron calling a
  protected route) — not wired up in this experiment.
- **No MariaDB.** Some queries/features tuned for MariaDB may behave differently
  on SQLite.
- **Cold starts.** First request after idle can be slow while the container boots
  and migrations run.
- **Hobby limits.** Functions are capped (300s max duration on Hobby).

## Production recommendation

Run KHATI MAHAL on a VPS (Hetzner / DigitalOcean, Singapore) with MariaDB,
Nginx + PHP-FPM, Supervisor queue workers and cron — see
[INSTALLATION.md](INSTALLATION.md). Use Vercel only for genuinely serverless
frontends (Next.js, Vite, etc.).

## Files in this setup

- `Dockerfile` — container build (PHP 8.4, Composer, Node 22, Vite build)
- `docker/Caddyfile` — FrankenPHP config (port 8080)
- `docker/entrypoint.sh` — creates dirs, touches SQLite file, runs migrations
- `.dockerignore` — keeps the build context small
