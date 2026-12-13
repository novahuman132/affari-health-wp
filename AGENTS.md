# Agent instructions — affari-health-wp

This repo is the WordPress side of **Affari e Salute — Healthspan** (affariesalute.com) on
the NewsAI / MediaForce publishing stack. Despite the name it is **not** an Affari network
site: it has its own theme, its own desk structure and its own publisher, like Telekabul and
Art Frame Journal. It is separate from the Affari network repo (`newsai-wordpress`) and from
`telekabul-wordpress`; do not copy code between them without reading both diffs. Read
`docs/handoff-affarisalute.md` first — it is the full spec (desks, formats, fields, options,
go-live checklist).

## What is here (and isn't)

- `themes/affarisalute/` — the standalone theme (prefix `ast_`, declares `newsai-own-chrome`,
  fonts self-hosted). All format blocks (Studio in 3 minuti questions, study sheet, A–D grade,
  Scheda paese, reviewer byline) are rendered by this theme, not by the plugins.
- `mu-plugins/affarisalute-site.php` — site rules (formats, post meta over REST, wp-admin box,
  taxonomies `as_area_clinica` / `as_paese`, newsletter `as_lettera` / `as_iscritto`, "most
  read" counter, JSON-LD publisher + reviewer). Inert elsewhere: gated on host
  `affariesalute` or option `newsai_site_key=affarisalute`.
- `mu-plugins/` also holds the shared NewsAI contract plugins. They are copies of
  **Telekabul's** Italian-only versions (no i18n, no translations), with two site edits:
  publication name in `google-news-sitemap.php` and the `newsai_seo_article_json_ld` filter
  in `newsai-seo-meta.php`. A fix to a shared plugin usually belongs in all repos.
- WordPress core, stock plugins and paid items are NOT here and must never be committed.
- `sites/affarisalute/site.env` holds server coordinates and is gitignored (copy
  `site.env.example`). The SSH key lives OUTSIDE the repo. Never commit or print secrets.

## Workflows (use the scripts — never ad-hoc SSH edits)

```bash
./scripts/local-fresh.sh [port]                 # fresh local WP + demo content (default :8085)
./scripts/local-down.sh affarisalute [--purge]
./scripts/deploy.sh affarisalute                # after editing mu-plugins/ — lints, pushes, purges cache
./scripts/provision-affarisalute.sh             # once, on a fresh app (BRAND_DIR optional)
./scripts/bundle.sh affarisalute                # needs server SSH; output is gitignored
./scripts/local-up.sh affarisalute <bundle> [port]   # replica from a live bundle
```

The theme is not deployed by `deploy.sh` (it only pushes mu-plugins). To ship a theme change,
copy `themes/affarisalute/` to the app the way `provision-affarisalute.sh` step 2 does, then
purge the cache. Test theme and plugin changes locally first.

## NewsAI contract

Category **slugs** are the contract. Post to the rubrica (child), never to the parents
`medicina` / `affari`. `editoriali` is real signatures only and is never AI-routed. Formats are
derived from the rubrica and the tags `regola-in-3-minuti` / `scheda-paese`; `as_formato`
overrides. Fields and taxonomies are listed in the handoff.

## Decisions (13 Dec 2026)

- **Publishing mode: automatic.** MediaForce auto-publishes every desk. Never fake a reviewer:
  without `as_revisore` / `as_revisore_nome` the byline simply has no "Revisione" line (14 Dec 2026).
- **Publisher entity: Global Affairs Network LLC** (`as_publisher_legal_name`), not Ealixir Inc.
  as on the Affari sites, Telekabul and Art Frame. Intended.
- **Theme: `affarisalute`, Leonardo's layout** (his static preview is a render of this exact
  theme). Do not swap in or imitate `affari-custom`; layout changes follow Leonardo's design.
- **Server:** Hamza picks it. Still open: domain (one.com, Leonardo sends access) and the
  newsletter email provider.
- **Editors work only in MediaForce** (14 Dec 2026): nobody but the owner has wp-admin, so any
  field editors need must be settable from MediaForce, not from the wp-admin box.
- **Newsletter hidden** until a sending provider exists: option `as_newsletter_enabled` (off when
  unset). Turn it back on with `wp option update as_newsletter_enabled 1`.

## Server gotchas (Cloudways — learned the hard way)

- **Caching:** Varnish TTL is 30 days and its default purge is stubbed. The Breeze plugin
  purges on publish — NEVER deactivate it. Manual purge:
  `wp eval "do_action('breeze_clear_all_cache');"`. Fetch pages with `?nc=<timestamp>`
  before judging a change.
- **wp-cli must run from the WP docroot** (`cd $WP_APP_PATH && wp …`).
- **scp cannot follow the `applications` symlink** — stage via `~` then `cp`.
- **`deploy.sh` installs every `~/*.php` as an mu-plugin.** Never leave a `.php` file in the
  server's home; send PHP inline (base64 + `wp eval`), as the provisioning script does.
- **A real system cron is required** (`wp cron event run --due-now` every minute) with
  `DISABLE_WP_CRON` true; the provisioning script sets both.
- **SSH `/tmp` is per-session** — never stage files there.
- Shared servers: other apps may live on the same server. Never touch another app's files.

## Change discipline

- Never deploy, or write to a live server, without the owner's explicit go.
- Never commit or push unless asked. One concern per commit.
- Before destructive server operations, take a backup (`wp db export`).
- `blog_public=1` since 2026-12-14 (search engines allowed, site launched).
