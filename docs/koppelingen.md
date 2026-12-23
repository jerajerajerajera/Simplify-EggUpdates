# Koppelingen tussen de plugins

> Wie wat aanbiedt en wie mee moet. De kern is de bron; elke add-on heeft een identieke kopie (`tests/docs-sync.sh`).
> `tests/koppelingen.php` (in elke repo hetzelfde) zoekt in de code naar koppelpunten en faalt als er een geen regel
> heeft, of als de repo niet in zijn regel staat. Ja van Jeroen 30-11-2026. Publieke kant voor anderen: `ADDONS.md`.

## Regel

Wie een koppelpunt toevoegt of wijzigt:

1. zet het in dezelfde PR in dit bestand, **eerst in de kern** (add-ons kopiëren het daarna van `main`);
2. vult "Wie moet mee" in: wat de andere plugins moeten doen, of "niemand";
3. zet in de PR-tekst een regel `Mee moeten: …` (of `Mee moeten: niemand`) en meldt het via de regisseur aan die threads.

Een Customize-keuze die een thema kan zetten (zoals `showGame`), een nieuwe `Addon`-methode, event, tag, hook of
publieke klasse: allemaal hier. De check vindt ze in `src/` en `resources/` van elke repo.

**Explain bij elke foutmelding** (zelfde check): een rode melding in de bel heeft een fout-id
(`simplify_problem`), een foutregel in een view (`role="alert"`, of een `<p>`/`<div>` met `is-danger`) heeft de plek
`simplify::problem.actions`, een fout-toast in de scripts van de kern gebruikt `failed(key)` of `toastResult(result)`.
Rode Filament-meldingen (`->danger()->send()`) krijgen de knop van Explain zelf. Kan een melding geen knop krijgen,
dan staat op die regel `explain: none (reden)`. Veldvalidatie onder een invoerveld telt niet als fout.

Kolommen: soort · naam (zoals de check hem vindt) · aanbieder · gebruikt door · wie moet mee bij een wijziging.
Plugins heten naar hun id: `simplify` (kern), `simplify-toolkit`, `simplify-servermaker`, `simplify-eggupdates`,
`simplify-explain`, `simplify-hosting`, `simplify-themes`. De website-plugin (`server-directory`) staat er als tekst bij.

## Tags en events

| Id | Soort | Naam | Aanbieder | Gebruikt door | Wie moet mee |
|---|---|---|---|---|---|
| KP-1 | tag | `simplify.addons` | simplify | simplify-toolkit, simplify-servermaker, simplify-eggupdates, simplify-explain, simplify-hosting, simplify-themes | alle add-ons (ADDONS.md) |
| KP-2 | tag | `simplify.problems` | simplify-explain | simplify, simplify-toolkit, simplify-servermaker, simplify-eggupdates | elke plugin met een eigen foutbron |
| KP-3 | tag | `simplify.server-settings-sections` | simplify-toolkit | simplify-servermaker | Server Maker (`ToolkitSections`) |
| KP-78 | tag | `simplify.toolkit.player-counts` | simplify-toolkit | plugins van anderen met een eigen spelersteller (bijv. Universal Query Port) | niemand van ons; de methodes (`id`, `label`, `supports`, `count`) en het antwoord (`online`, `players`, `max`, `names`, `version`) liggen vast (Toolkit README, "For other plugins: player counters") |
| KP-4 | event | `simplify.push` | simplify | simplify-hosting | Hosting (tickets) |
| KP-5 | event | `simplify.embed.server` | simplify | simplify-toolkit | Toolkit (`EmbedDetails`), website-plugin |
| KP-6 | hook | `simplify::problem.actions` | simplify-explain | simplify, simplify-toolkit, simplify-servermaker, simplify-eggupdates | elke plugin met foutmeldingen |
| KP-7 | browser-event | `simplify:create` | simplify | simplify-servermaker | Server Maker (Create-knoppen in Admin) |
| KP-79 | browser-event | `simplify-unsaved-done` + `window.SimplifyUnsaved.done()` | simplify (`unsaved.js`, `closeCreate()` in de Create-popup) | simplify-servermaker, simplify-toolkit, simplify-hosting | Server Maker (na Create/Delete draft); add-ons met eigen standalone-balk luisteren naar het event |

## Addon-methodes (`Simplify\Core\Addons\Addon`, ADDONS.md)

Een nieuwe methode: default + regel in ADDONS.md + `Addon::API` omhoog + een regel hier.

| Id | Soort | Naam | Aanbieder | Gebruikt door | Wie moet mee |
|---|---|---|---|---|---|
| KP-10 | addon | `id` | simplify | simplify-toolkit, simplify-servermaker, simplify-eggupdates, simplify-explain, simplify-hosting, simplify-themes | alle add-ons |
| KP-11 | addon | `name` | simplify | simplify-toolkit, simplify-servermaker, simplify-eggupdates, simplify-explain, simplify-hosting, simplify-themes | alle add-ons |
| KP-12 | addon | `description` | simplify | simplify-toolkit, simplify-servermaker, simplify-eggupdates, simplify-explain, simplify-hosting, simplify-themes | alle add-ons |
| KP-13 | addon | `icon` | simplify | simplify-toolkit, simplify-servermaker, simplify-eggupdates, simplify-explain, simplify-hosting, simplify-themes | alle add-ons |
| KP-14 | addon | `dashboardActions` | simplify | simplify-servermaker | Server Maker |
| KP-15 | addon | `settingsUrl` | simplify | simplify-toolkit, simplify-servermaker, simplify-eggupdates, simplify-explain, simplify-hosting, simplify-themes | alle add-ons |
| KP-16 | addon | `settingsForm` | simplify | simplify-toolkit, simplify-servermaker, simplify-eggupdates, simplify-explain, simplify-hosting | add-ons met instellingen |
| KP-17 | addon | `hiddenServerPrefixes` | simplify | simplify-eggupdates | Egg Updates (testservers) |
| KP-18 | addon | `tileBadges` | simplify | simplify-toolkit | Toolkit |
| KP-19 | addon | `serverInfo` | simplify | simplify-toolkit | Toolkit |
| KP-20 | addon | `serverLinks` | simplify | simplify-hosting | Hosting |
| KP-21 | addon | `customerLinks` | simplify | simplify-hosting | Hosting |
| KP-22 | addon | `hostModeDefault` | simplify | simplify-hosting | Hosting (geen effect meer, blijft voor oude add-ons) |
| KP-23 | addon | `setupFields` | simplify | simplify-toolkit, simplify-servermaker, simplify-eggupdates, simplify-explain, simplify-hosting | add-ons in de setup |
| KP-24 | addon | `setupState` | simplify | simplify-toolkit, simplify-servermaker, simplify-eggupdates, simplify-explain, simplify-hosting | add-ons in de setup |
| KP-25 | addon | `saveSetup` | simplify | simplify-toolkit, simplify-servermaker, simplify-eggupdates, simplify-explain, simplify-hosting | add-ons in de setup |
| KP-26 | addon | `accountPages` | simplify | simplify-servermaker, simplify-hosting, simplify-themes | add-ons met een accountpagina |
| KP-27 | addon | `connections` | simplify | simplify-toolkit, simplify-servermaker, simplify-explain | add-ons met een buitenaccount of sleutel |
| KP-28 | addon | `startUrl` | simplify | simplify-hosting | Hosting |
| KP-29 | addon | `serverTabs` | simplify | simplify-toolkit | Toolkit (Backups & tasks) |
| KP-30 | addon | `replacedServerPages` | simplify | simplify-toolkit | Toolkit (Settings/Startup) |
| KP-31 | addon | `lockedServer` | simplify | simplify-eggupdates | Egg Updates (Test first) |
| KP-32 | addon | `statusPageHead` | simplify | simplify-themes | Themes |
| KP-33 | addon | `statusPageBody` | simplify | simplify-themes | Themes |
| KP-34 | addon | `overviewDefaults` | simplify | simplify-themes | Themes; elke nieuwe Customize-keuze hieronder |
| KP-35 | addon | `mailAccent` | simplify | simplify-themes | Themes (kleur van de mails, Settings › Emails) |
| KP-80 | addon | `themeHooks` | simplify | simplify-themes (leest), simplify-toolkit (geeft 8 blokken: tk-quick-commands, tk-list, tk-columns, tk-settings, tk-motd, tk-log, tk-counts, tk-connection) | Themes (lijst "Classes and variables" in Developer, stabiele klassen per add-on) |
| KP-83 | addon | `adminPages` | simplify | simplify-toolkit, simplify-servermaker, simplify-eggupdates, simplify-explain, simplify-hosting, simplify-themes | alle add-ons (plek in het beheermenu; gedeelde sleutels `new-servers`, `game-sites`, `start`) |
| KP-84 | addon | `tileLinks` | simplify | simplify-toolkit | Toolkit (Update to … op de kaart) |
| KP-85 | addon | `serverSoftware` | simplify | simplify-toolkit | Toolkit (naam en versie van het modpack) |
| KP-86 | addon | `lookPages` | simplify | simplify-themes | Themes (My theme onder Customize) |

## Customize-keuzes (overzicht › Customize; `OVERVIEW_DEFAULTS` in `dashboard.js`)

Een thema zet ze met `overviewDefaults()`. **Nieuwe keuze in de kern: Themes beslist of de editor hem krijgt** (zoals
`showGame`, de Game-schakelaar die later in Themes moest). "Gebruikt door" zegt welke Themes nu al zet.

| Id | Soort | Naam | Aanbieder | Gebruikt door | Wie moet mee |
|---|---|---|---|---|---|
| KP-40 | customize | `fullWidth` | simplify | simplify-themes | Themes |
| KP-41 | customize | `columns` | simplify | simplify-themes | Themes |
| KP-42 | customize | `cardWidth` | simplify | simplify-themes | Themes |
| KP-43 | customize | `showGame` | simplify | simplify-themes | Themes |
| KP-44 | customize | `showMotd` | simplify | | Themes: beslissen of een thema hem zet |
| KP-45 | customize | `largeIcon` | simplify | | Themes: beslissen of een thema hem zet |
| KP-46 | customize | `groupByNode` | simplify | | Themes: beslissen of een thema hem zet |
| KP-47 | customize | `showCpu` | simplify | | Themes: beslissen of een thema hem zet |
| KP-48 | customize | `showRam` | simplify | | Themes: beslissen of een thema hem zet |
| KP-49 | customize | `quickActions` | simplify | | Themes: beslissen of een thema hem zet |
| KP-50 | customize | `minecraftAlwaysGreen` | simplify | | Themes: beslissen of een thema hem zet |
| KP-51 | customize | `serverBiggerConsole` | simplify | | Themes: beslissen of een thema hem zet |
| KP-52 | customize | `serverConsoleLog` | simplify | | Themes: beslissen of een thema hem zet |
| KP-53 | customize | `showGroupsButton` | simplify | | Themes: beslissen of een thema hem zet |
| KP-54 | customize | `serverScope` | simplify | | Themes: beslissen of een thema hem zet |
| KP-55 | customize | `halloween` | simplify | | Themes: beslissen of een thema hem zet |
| KP-56 | customize | `healthPlace` | simplify | | Themes: beslissen of een thema hem zet |

## Klassen van de kern (publiek in ADDONS.md)

| Id | Soort | Naam | Aanbieder | Gebruikt door | Wie moet mee |
|---|---|---|---|---|---|
| KP-60 | kernklasse | `Simplify\Core\Addons\Addon` | simplify | simplify-toolkit, simplify-servermaker, simplify-eggupdates, simplify-explain, simplify-hosting, simplify-themes | alle add-ons |
| KP-61 | kernklasse | `Simplify\Core\Addons\Button` | simplify | simplify-toolkit, simplify-servermaker, simplify-hosting, simplify-themes | gebruikers |
| KP-62 | kernklasse | `Simplify\Core\Filament\Admin\Pages\Settings` | simplify | simplify-toolkit, simplify-servermaker, simplify-eggupdates, simplify-explain, simplify-hosting | `addonUrl()` |
| KP-63 | kernklasse | `Simplify\Core\Support\PanelSettings` | simplify | simplify-servermaker, simplify-explain, simplify-hosting | `friendsMode()`, `supportUrl()` |
| KP-64 | kernklasse | `Simplify\Core\Server\Looks` | simplify | simplify-servermaker | Server Maker |
| KP-65 | kernklasse | `Simplify\Core\Subdomains\Subdomains` | simplify | simplify-servermaker | Server Maker, website-plugin |
| KP-66 | kernklasse | `Simplify\Core\Embed\Services\EmbedServers` | simplify | | website-plugin |
| KP-67 | kernklasse | `Simplify\Core\Health\HostHealth` | simplify | | (geen add-on nu) |
| KP-81 | kernklasse | `Simplify\Core\Themes\ThemeHooks` | simplify | simplify-themes | Themes (Developer: namen per pagina; Easy: --ps-text-scale) |
| KP-87 | kernklasse | `Simplify\Core\Support\MenuPath` | simplify | simplify-toolkit, simplify-servermaker | Toolkit en Server Maker (teksten die naar een regel van het beheermenu wijzen) |
| KP-68 | tokens | `--ps-*` | simplify | simplify-toolkit, simplify-servermaker, simplify-hosting, simplify-themes, simplify-explain | Themes (tokens per onderdeel); andere add-ons met fallback |

## Klassen van add-ons die andere plugins gebruiken

| Id | Soort | Naam | Aanbieder | Gebruikt door | Wie moet mee |
|---|---|---|---|---|---|
| KP-70 | add-on-klasse | `Simplify\Explain\Problems\Problems` | simplify-explain | simplify, simplify-toolkit, simplify-servermaker | iedereen die `notificationAction()`/`remember()` gebruikt |
| KP-71 | add-on-klasse | `Simplify\Toolkit\Filament\Components\MotdEditor` | simplify-toolkit | simplify-servermaker | Server Maker (signatuur nooit stil veranderen) |
| KP-72 | add-on-klasse | `Simplify\Toolkit\Services\AutomaticBackups` | simplify-toolkit | simplify-servermaker | Server Maker (`save()`, `panel()`) |
| KP-73 | add-on-klasse | `Simplify\Toolkit\Services\Keys` | simplify-toolkit | simplify-servermaker | Server Maker (`curseForge()`) |
| KP-74 | add-on-klasse | `Simplify\Toolkit\Services\SettingsSections` | simplify-toolkit | simplify-servermaker | Server Maker |
| KP-75 | add-on-klasse | `Simplify\Hosting\Providers\HostingServiceProvider` | simplify-hosting | simplify-explain | Explain ("Open a ticket" alleen met Hosting) |
| KP-76 | add-on-klasse | `Simplify\Hosting\Services\Tickets` | simplify-hosting | simplify-explain | Explain (`Tickets::draft`) |
| KP-77 | add-on-klasse | `Simplify\Hosting\Notifications\TicketMail` | simplify-hosting | simplify | kern (`MailLook::KINDS`: eigen regel boven de ticketmails); hernoemen = kern mee |
| KP-82 | add-on-klasse | `Simplify\Toolkit\Services\ServerSoftware` | simplify-toolkit | simplify-servermaker | Server Maker (bestaat de klasse, dan laat Server Maker zijn eigen Server software weg; hernoemen = Server Maker mee) |
