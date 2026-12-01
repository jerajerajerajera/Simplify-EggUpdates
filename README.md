<img src=".github/logo.svg" alt="" width="64">

# Simplify Egg Updates

A [Pelican](https://pelican.dev) plugin that checks every egg for a new version, tells root admins and updates eggs
safely. The previous version of an egg is always kept, so it can be put back.

## Highlights

- Every egg checked for a new version, with a notice for root admins.
- Update one egg or all of them; the previous version is always kept, so it can be put back.
- Test first: a temporary test server tries the new version before the egg is updated, and is always removed.
- Move servers to the new startup command and image when you are ready.

## All features

### Checking

- Every six hours each egg with an update URL is compared with the version published there, the same way Pelican
  compares them. The result is kept until the egg is updated, so nothing is missed. **Check now** checks at once.
- New versions show up in Pelican's notifications for root admins and in Pelican's own **Eggs** list: a status column
  and the buttons of each egg in its row, with **Check now** and **Update all** in the title bar. One list, one search
  field. Egg Updates has no menu item of its own.

### Updating

- Update one egg or all of them. Running servers keep running and get the new egg at their next start or reinstall.
- Choose what happens with new versions: *Ask first* (default), *Update eggs without servers automatically*, *Test
  first, then update* or *Off*.
- For root admins Egg Updates' **Update** takes the place of Pelican's own Update button in the egg rows, as Pelican's
  updates without keeping the previous version. When a Pelican version does not let Egg Updates add buttons to that
  list, an **Updates** block with the same buttons shows above the list instead.

### Safety

- **Put back** returns the egg to the version it had before the last update. Automatic updates then leave it alone.
- **Test first**: before an egg that servers use is updated, a temporary test server is made with the new version on
  a free port between 45000 and 45999. Only when it installs and starts is the egg updated. The test server, its port
  and the copy of the egg are removed either way, and it never gets a token, password or key of your own servers. Do
  it by hand per egg, or let it happen for every new version.
- **Move servers**: servers keep their own startup command and Docker image when an egg is updated. Move servers gives
  servers that still use a command or image the update changed or removed the new one, from their next start. Commands
  and images set by hand stay.

### With Simplify

- Its settings are in Simplify settings › Add-ons › Egg Updates, and a failed test gets Explain's button with Simplify
  Explain.

It works on its own; without Simplify its settings open with the gear in the title bar of Pelican's **Eggs** page.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/egg-updates-host-desktop-dark.png">
  <img src="docs/screenshots/egg-updates-host-desktop-light.png" alt="Egg Updates on Pelican's Eggs page" width="720">
</picture>

## Set up

1. Install the plugin from the [Pelican Hub](https://hub.pelican.dev). Updates come from the Hub only.
2. Open the settings: with Simplify under **Simplify settings → Add-ons → Egg Updates**, without Simplify with the gear
   in the title bar of Pelican's **Eggs** page. Choose what happens with new versions: *Ask first* (default), *Update
   eggs without servers automatically*, *Test first, then update* or *Off*.

Pelican's scheduler must run (`php artisan schedule:run` every minute), as in Pelican's own installation guide.

Many eggs show **Update available** right after they were imported. The published file is written in an older export
format than the one Pelican makes of it at import, so the two differ; Pelican's own check sees the same. One
**Update** (or **Update all**) brings the egg to the published version, and the row stays quiet until the egg really
changes.

Test first needs a node with room for 2 GB RAM, 8 GB disk and 200% CPU. The test server belongs to the first root
admin and is named "Egg update test: <egg>". It listens on 127.0.0.1 only, so nobody can join it: for eggs with a
EULA (such as Paper) the test server accepts it for the test, and the Test first confirmation says so. With Simplify
installed it stays out of Simplify's lists, and its page is locked: only Force kill and Retry work.

For a setting without a usable default, such as a modpack ID, the test server uses the value the egg's own servers
use. It never gets their tokens, passwords, keys or licences: such a setting keeps its default or gets a made-up
value. A game with an admin password is tested that way. An egg that cannot run without the real value, such as a
Discord bot or a CurseForge modpack, fails its test, and the reason ends with "This egg needs a value only you have (a
token or password), so it cannot be tested first". Update such an egg with **Update**.

## What it sends where

Only the update URL of each egg, as set in the egg itself (for Pelican's eggs that is GitHub, where they are
published). The plugin reads the egg definition there, the same request Pelican makes for its own update check.
Nothing else leaves the panel.

## What it stores

Four tables: `simplify_egg_updates` (what was found per egg and how its last test ended),
`simplify_egg_update_backups` (the last five definitions of each updated egg), `simplify_egg_update_tests` (tests
that wait or run) and `simplify_egg_update_settings`. They are removed with the eggs they belong to.

## Development

- `bash tests/run.sh` runs the checks that need no panel, including `tests/hub-check.py`.
- `pint` formats the code (Laravel preset).
- `tests/panel/smoke.php` runs inside a real panel; CI does this on Pelican beta38 and rc.2.
- `python3 scripts/build-package.py` builds the zip for the Hub.

## License

Source available, see [LICENSE.md](LICENSE.md). Copyright (c) 2026 Jeroen (jerajerajerajera).
