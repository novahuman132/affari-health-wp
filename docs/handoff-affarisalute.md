# Affari e Salute — Healthspan — WordPress handoff

_December 2026. Theme built from the publisher's home draft and the editorial project v5.1, then aligned to statnews.com (layout, type scale, article page) at Leonardo's request._

Affari e Salute — Healthspan (www.affariesalute.com) is the network's title on health, longevity,
pensions and savings. Scientific and editorial director: Dott.ssa Angela Maurizi. Responsible
director: Marco Bernardini. Publisher: Global Affairs Network LLC. Italian only.

Like Telekabul and Art Frame Journal it has **its own theme** and reads the **same publishing
contract**, so MediaForce needs no special code path: a site profile with the desk names below,
plus optional extra meta for the structured formats.

## What's in this repo

_Imported into `affari-health-wp` from Leonardo's handoff of 13 Dec 2026 (originally written against the single `newsai-wordpress` repo)._

| Path | What |
|---|---|
| `themes/affarisalute/` | Own theme (prefix `ast_`, declares `newsai-own-chrome`). Layout and type follow statnews.com (the publisher's reference). Fonts self-hosted, OFL via @fontsource, no Google requests: **Figtree** (free stand-in for STAT's Circular) and **Heuristica** (free Utopia, STAT's serif). STAT's own fonts (Circular by Lineto, Adobe Utopia) are commercial: if the publisher licenses them, drop the webfonts in `assets/fonts/` and change only `--f-sans` / `--f-serif` in `style.css`. Logos from the publisher's package in `assets/img/`. |
| `mu-plugins/affarisalute-site.php` | Site rules, inert elsewhere (gate: host contains `affariesalute` or option `newsai_site_key=affarisalute`): formats + post meta over REST, wp-admin box, taxonomies `as_area_clinica` / `as_paese`, newsletter (issues archive + sign-ups), "most read" counter, EN/IT switcher off, format tags indexable, JSON-LD publisher + reviewer. |
| `mu-plugins/newsai-seo-meta.php` + other shared plugins | Telekabul's Italian-only copies of the NewsAI contract plugins, plus the `newsai_seo_article_json_ld` filter just before the article JSON-LD is printed. |
| `scripts/provision-affarisalute.sh` | One-time, idempotent setup (theme, options, pages, terms, menus, cron). |
| `scripts/create-pages-affarisalute.php` | Chi siamo, Comitato scientifico, Metodo e fonti, Correzioni, Rubriche, Newsletter, Healthspan Lab + 3 tool pages (published); Contatti, Privacy, Cookie (drafts). |
| `scripts/setup-terms-affarisalute.php` | Areas, rubriche, Editoriali, format/topic tags, 4 clinical areas, menus. |
| `sites/affarisalute/site.env.example` | Fill in once the Cloudways app exists. |
| `docs/affarisalute-feeds.csv` | The publisher's verified RSS feeds (Excel of 11 Dec), mapped to desk slugs: 50 primary + reserves. |

## NewsAI / MediaForce contract

### Desks (categories — names AND slugs; match on slug if you can)

Two parent categories (areas) with the rubriche under them. **Post to the rubrica (child)**; the
theme derives the area. Do not post to the parents.

| Area | Rubrica (name) | slug |
|---|---|---|
| Medicina (`medicina`) | Studio in 3 minuti | `studio-in-3-minuti` |
| | La pubblicazione del mese | `la-pubblicazione-del-mese` |
| | La prova del tempo | `la-prova-del-tempo` |
| | Quanto vale la novità? | `quanto-vale-la-novita` |
| Affari (`affari`) | Assicurazioni vita e salute | `assicurazioni-vita-e-salute` |
| | Pensioni e previdenza | `pensioni-e-previdenza` |
| | Pensione all'estero (straight apostrophe) | `pensione-all-estero` |
| | Non autosufficienza e famiglia | `non-autosufficienza-e-famiglia` |
| | Welfare e sanità integrativa | `welfare-e-sanita-integrativa` |
| | Investimenti nella longevità | `investimenti-nella-longevita` |
| — | **Editoriali** — utility desk, real signatures only (Maurizi, Bernardini), **never AI-routed** | `editoriali` |

Feeds → desks: `docs/affarisalute-feeds.csv` (five sources per rubrica, mostly English → MediaForce
writes the Italian article; no local translator needed on this site).

### Content types (formats)

The format is **derived** — MediaForce only has to pick the right desk/tag:

| Format | How it's recognised |
|---|---|
| Studio in 3 minuti | category `studio-in-3-minuti` |
| La pubblicazione del mese | category `la-pubblicazione-del-mese` |
| La prova del tempo | category `la-prova-del-tempo` |
| Quanto vale la novità? (grade A–D) | category `quanto-vale-la-novita` |
| Articolo Affari | any rubrica under Affari |
| Regola in 3 minuti | tag `regola-in-3-minuti` (inside an Affari rubrica) |
| Scheda paese (six fixed entries) | tag `scheda-paese` (normally in `pensione-all-estero`) |

Meta `as_formato` (`studio|pubblicazione|prova|novita|affari|regola|paese|editoriale|notizia`)
overrides the derivation; editors set it from the wp-admin box.

### Fields (all optional, `meta` on `POST /wp/v2/posts`, empty = block hidden)

**Every article — the publisher wants these on every piece:**

| Key | Content |
|---|---|
| `post_author` | the author (persona or real person). Every author has a page (`/author/<slug>/`). |
| `as_revisore` | reviewer = WP user ID (linked to their page) — or `as_revisore_nome` (free text). Without either the byline says **"Revisione: non ancora revisionato"**. |
| `as_ultima_verifica` | last verification date `YYYY-MM-DD` |
| `newsai_sources` | sources with links, one per line: `Label \| https://url` |
| `as_nota_aggiornamento` | update note (shown at the bottom when present) |
| `post_excerpt` | standfirst |
| `newsai_kicker` | optional override of the label on cards (default = rubrica) |

**Studio in 3 minuti:** `as_in_una_frase`, `as_q_studiato`, `as_q_emerso`, `as_q_a_chi`, `as_q_incerto`
(the four fixed questions — the page shows them numbered; the body follows), `as_commento_direttrice`,
`as_verifica_prevista` (`YYYY-MM`, "La prova del tempo" box).
**Study sheet** (Studio, Pubblicazione, Prova, Novità): `as_studio_rivista`, `as_studio_tipo`,
`as_studio_partecipanti`, `as_studio_durata`, `as_studio_finanziamento`, `as_studio_url` (DOI/link).
**La pubblicazione del mese:** `as_video_url` (YouTube/Vimeo/mp4 — replaces the cover), `as_specialista`,
`as_commento_specialista`, `as_commento_direttrice`; the chart goes in the body as an image.
**La prova del tempo:** `as_studio_originale` (post ID of the original article, or URL), `as_esito`
(`confermato|parziale|smentito|incerto`), `as_prova_dopo` ("12 mesi"). The original article then shows
"Abbiamo verificato questo studio: …" automatically.
**Quanto vale la novità?:** `as_giudizio` (`A`–`D`, also shown on cards), `as_novita_benefici`,
`as_novita_prove`, `as_novita_accesso`, `as_novita_costi`.
**Regola in 3 minuti:** `as_regola_cosa`, `as_regola_chi`, `as_regola_quando`, `as_regola_dubbi`,
`as_regola_riferimento` (`Label | https://url`).
**Scheda paese (six fixed entries):** `as_paese_sanita`, `as_paese_fisco`, `as_paese_previdenza`,
`as_paese_costo_vita`, `as_paese_residenza`, `as_paese_collegamenti`; country in taxonomy `as_paese`.

Values are sanitised server-side (grade upper-cased, invalid enums/dates dropped). Verified with a
REST round-trip.

**Recommendation for the MediaForce profile:** for the Studio desk, ask the writer to return the four
answers + "in una frase" as separate fields (same pattern as Telekabul's `newsai_q_*`). If only the
body is sent, the page is simply a normal article.

### Taxonomies (REST, `show_in_rest`)

| Taxonomy | REST base | Terms |
|---|---|---|
| `as_area_clinica` | `aree-cliniche` | `cuore-e-metabolismo`, `muscolo-e-osso`, `sonno-e-salute-cognitiva`, `salute-ormonale-e-urosessuale` |
| `as_paese` | `paesi` | free (Portogallo, Spagna…) |

Send term IDs (`"aree-cliniche": [id]`) — optional, but the home "Aree cliniche" tab, chips and
breadcrumbs use them. Topic tags `longevita`, `prevenzione` feed the pills in the top bar.

### Authors

AI personas (to agree with Enea — e.g. one for Medicina, one for Affari): `newsai_verified_person=0`
→ "AI" chip + "Come è nato questo articolo" note. **Angela Maurizi and Marco Bernardini:
`newsai_verified_person=1`**, `newsai_job_title`, bio, `newsai_avatar` (photo). Maurizi should be a WP
user so she can be set as `as_revisore` (her page then lists "Articoli rivisti").

### Publishing mode — OPEN, decide before connecting

Enea's mail of 12 Dec: MediaForce publishes everything automatically, translated into Italian.
The publisher's package (LEGGIMI + HTML drafts) says the opposite: nothing auto-published, everything
approved by the responsible director. **Confirm with Leonardo before enabling Full Autopilot.** The
theme supports both (unreviewed pieces say "non ancora revisionato" — do not fake a reviewer).

## Other site features

- **Home**: lead + 4 cards use `aa_hero_tiles()` (priority) when available, else latest; "Ultime" is
  strictly chronological (`suppress_filters`), so the priority ORDER BY never touches it.
- **Più letti**: `site.js` sends one anonymous POST per article view to `/wp-json/as/v1/letto/<id>`
  (no cookie, no IP, no personal data); daily counters in options `as_letti_YYYYMMDD` (not autoloaded,
  8 days kept); top list cached 10 min. Falls back to latest while the counter is empty.
  It is a beacon, so Varnish caching doesn't affect it.
- **Newsletter "La lettera della direttrice"**: issues = post type `as_lettera` (REST `lettere`,
  archive `/newsletter/archivio/`, meta `as_numero`). Sign-up form on home, articles, archives and
  `/newsletter/` posts to `admin-post.php?action=as_iscrizione` → private post type `as_iscritto`
  (email, consent time + text, source, status "da confermare"), wp-admin list under Newsletter →
  Iscritti, **CSV export** button. No nonce on purpose (30-day page cache); honeypot + 5/hour/IP limit.
  **Sending is not built**: pick an email provider (Brevo/Mailchimp…), then either set option
  `as_newsletter_action` (provider form URL, + `as_newsletter_email_field`, default `EMAIL`) so the
  form posts straight there, or import the CSV. Double opt-in should be done by the provider.
- **Healthspan Lab**: `/healthspan-lab/` + 3 placeholder pages with the commitments for v1 (no account,
  no data kept, nothing passed to advertising tools).
- No login/subscribe buttons (free access). Mobile: centre column first, hamburger with sub-menus.

## Go-live checklist

1. Cloudways app (proposal: server "Golfo - Telekabul - Space" or the Premium one — check RAM first);
   fill `sites/affarisalute/site.env`.
2. `BRAND_DIR=… ./scripts/provision-affarisalute.sh` (BRAND_DIR optional).
3. `mediaforce-news-desk` user + application password — **not Administrator** (Editor/Author).
4. Persona authors + Maurizi/Bernardini as verified people (bios, photos).
5. Register the site in NewsAI with the desks above; load `docs/affarisalute-feeds.csv`
   (note the warnings in the CSV: Longevity.Technology feed is 4.4 MB, J Clin Epidemiol items have no
   date, Annals is fortnightly).
6. Domain on one.com: A records `@` and `www` → server IP (keep MX/SPF), primary `www.affariesalute.com`,
   Let's Encrypt, `wp search-replace` staging URL → final, update `news_wp_config`.
7. SMTP (one.com mailbox, e.g. noreply@affariesalute.com, send.one.com:587 TLS) + WP 2FA.
8. Privacy/cookie pages with the publisher's data (drafts exist), Contatti; then publish.
9. Search Console + GA4 under Ealixir ownership.
10. When ready: `wp option update blog_public 1`.

### Options

| Option | Default / use |
|---|---|
| `newsai_site_key` | `affarisalute` (set by provisioning — the gate for the mu-plugin) |
| `as_publisher_legal_name`, `as_publisher_address` | JSON-LD publisher (default Global Affairs Network LLC) |
| `as_registrazione` | footer line "Registrazione Tribunale di …, n. …" when available |
| `as_gerenza` | full override of the footer masthead (one line per row) |
| `as_ai_note`, `as_ai_footer_note` | override the AI disclosure texts |
| `as_newsletter_action`, `as_newsletter_email_field` | send sign-ups to an email provider |

## Testing notes

WordPress 6.6 + SQLite + PHP 8.3, every mu-plugin in the repo loaded, 17 demo posts covering every
format, 2 newsletter issues: home, all formats, area/rubrica/clinical-area/country/tag archives,
author, Rubriche, Newsletter (+ archive + sign-up OK/duplicate/error), Lab, search, 404, REST write
with meta + taxonomy, wp-admin box, JSON-LD reviewer. Desktop 1400 px and phone 390 px: no horizontal
scroll, no PHP warnings. As on the other themes, SQLite can't run the MySQL-only `TIMESTAMPDIFF` in
`article-priority-origin.php` (hero falls back to latest) — check priority ordering on staging.
