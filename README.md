# affari-health-wp

WordPress side of **Affari e Salute — Healthspan** (www.affariesalute.com): health,
longevity, pensions and savings, Italian only. Standalone theme `themes/affarisalute/`,
the site plugin `mu-plugins/affarisalute-site.php`, the shared NewsAI contract plugins,
and the scripts to provision, deploy and run it locally.

Start with [docs/handoff-affarisalute.md](docs/handoff-affarisalute.md) (spec, MediaForce
contract and go-live checklist) and [AGENTS.md](AGENTS.md) (workflows and server gotchas).

```bash
./scripts/local-fresh.sh          # local preview with demo content → http://localhost:8085 (admin / local12345)
./scripts/local-down.sh affarisalute
```

| Site | Status |
|---|---|
| affarisalute | not provisioned yet — create the Cloudways app, fill `sites/affarisalute/site.env`, then `provision-affarisalute.sh` |
