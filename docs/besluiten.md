# Besluiten

> Wat de eigenaar besliste, met nummer als de regisseur er een gaf. De bron is `plannen/besluiten.md` in
> project-files: daar schrijft de regisseur een besluit zodra de eigenaar antwoordt. Dit bestand is een kopie die de
> documentatie-thread één keer per dag bijwerkt, gelijk in alle zes repo's (WR-9, V40). Zoek hier eerst voor je zelf
> iets kiest (WR-3). Ontbrekende nummers zijn niet teruggevonden in de projectnotities en zijn niet verzonnen.

## Genummerd

| Nr | Datum | Besluit | Raakt |
|---|---|---|---|
| V1–V5 | 30-10 | niet teruggevonden (V2–V4: navigatiemenu serverpagina in 0.7.0-volgorde, eigen items, "Other plugins"-uitklapgroep, eerst voorbeeld, in kern) | kern, P-20 |
| V6 | 31-10 | Ja: telefoonweergave Egg Updates (< 640px) aanpakken; uit in Egg Updates 1.1.2 | Egg Updates |
| V7–V10 | | niet teruggevonden | |
| V11 | | Ja: alleen de tijdelijke Test first-server accepteert de EULA | Egg Updates |
| V12 | | Servericoon: … > egg-icoon > icoon per soort egg > kubus; alle meldingsopties in het bel-blad | kern, P-12, P-21 |
| V13 | 1-11 | Ja: release Egg Updates 1.1.4 | Egg Updates |
| V14–V15 | | niet teruggevonden | |
| V16 | 2-11 | Kern 1.5.4 uitbrengen (uit) | kern |
| V17 | | niet teruggevonden | |
| V18–V23 | 2-11 | Ja (inhoud niet afzonderlijk teruggevonden) | |
| V24 | 2-11 | Ja: Egg Updates B4 (Move servers vult een nieuw verplicht veld in) en B6 ("Can't check" bij een kapotte update-link) bouwen; in 1.1.5 | Egg Updates |
| V25–V26 | 2-11 | Ja (inhoud niet afzonderlijk teruggevonden) | |
| V27 | 2-11 | Nee: geen live demopaneel op de Beelink; demo = "dood" paneel, statische doorklikbare shell op Cloudflare Pages | W2, demo |
| V28 | 2-11 | Ja | kern #114 (Browse Hub) |
| V29 | 2-11 | Ja: eigen Steam Web API-sleutel en GSLT-token via het Simplify-accountmenu | Server Maker, kern API 4 |
| V30 | 2-11 | Ja: extra poorten per server (R3) | Server Maker |
| V31 | 2-11 | Ja: Egg Updates 1.1.5 met tijdelijke "Copy log"; eruit in 1.1.6 (B7) | Egg Updates |
| V32 | 2-11 | Ja: volledige dode paneel naar Cloudflare Pages | demo |
| V33 | 2-11 | Ja: kern 1.5.5 (na audit en upgradetest), daarna Hosting-release | kern, Hosting |
| V34 | 2-11 | Nee: eerst de oude auditpunten fixen vóór kern 1.5.5 | kern |
| V35 | 2-11 | Ja: nieuwe werkwijze (regisseur + rollen, regels.md, besluiten.md, bugs.md, startbrieven, overdracht); projectinstructies vervangen | alle repo's, WR-1..WR-16 |
| V36 | | niet teruggevonden | |
| V37 | 2-11 | 0.7.0 is niet langer de referentie: 1.5.5 is de basis waarop verder gebouwd en vergeleken wordt (audit `compare`, maten 1.5.5 + 10%). De upgradetest vanaf 0.7.0-bestanden draait niet meer standaard, alleen nog één keer als volledige test vóór de 2.0-release naar de Hub | alle repo's, P-5, P-18, P-28 |
| V38 | 2-11 | Ja: de 22 functies uit 0.7.0 die in `docs/REFERENCE-070.md` nog op `ontbreekt` staan, blijven op de bouwlijst als gewone wensen; ze houden geen release tegen | kern, P-5 |
| V39 | 2-11 | CI-onderzoek door de CI-thread (uitwerking volgt) | CI |
| V40 | 2-11 | Ja: alle zeven voorstellen uit het werkwijze-advies: (1) vragen in twee beslisrondes per dag; (2) `plannen/besluiten.md` is de enige bron, bugs krijgen een repo-prefix; (3) `plannen/stand-regisseur.md`; (4) threads stellen de eigenaar geen vragen in hun eigen thread; (5) licht mergen, zwaar releasen, releasetrein; (6) voorbeeld alleen als er iets te kiezen valt; (7) korte CLAUDE.md's en een CI-check op de kopieën in `docs/` | alle repo's, WR-1, WR-8, WR-9, WR-10 |
| V41 | 2-11 | Ja: de CI-thread pusht de V39-branch als kern-PR #127 met twee bewijsruns (de kern merget); de checks-gate voor de add-ons via de add-on-threads, niet voor Hosting (pauze) | CI, kern, add-ons |
| V42 | 2-11 | Ja: opschoonronde zonder zichtbare wijziging (V-a t/m V-h uit het rapport interface en codestructuur): verborgen widgets weglaten, lazy laden, bundelen, één Games\Egg, de MOTD-editor één keer, add-on-kennis uit de kern via de API | kern, add-ons, P-35 |
| V43 | 2-11 | Ja: knoppen opruimen, één plek per actie; eerst een artifact-voorbeeld | kern, WR-10 |
| V44 | 2-11 | Niet aangenomen; vervangen door V49 | kern |
| V45 | 2-11 | Niet aangenomen; vervangen door V49 | kern |
| V46 | 2-11 | Ja: People & roles van Simplify eruit; Pelicans Users en Roles in de Simplify-schil | kern, P-6, P-24 |
| V47 | 2-11 | Ja: seizoensversiering alleen laden op de dag zelf | kern, P-23 |
| V48 | 2-11, herzien 21-11 | Browse Hub-code weggehaald (Jeroen ja 21-11; eerder: bleef tot Pelican het zelf had) | kern |
| V49 | 2-11 | Open: hostmodus verhuist naar Hosting en wordt daarbij zonder iframes herbouwd, zodra Hosting weer verdergaat | kern, Hosting |
| V50 | 2-11 | A: terwijl een server start of stopt, wordt de hoofdknop een rode Force stop | kern |
| V51 | 2-11 | Ja: één Settings-pagina met tabs, Pelican als één link; opslaan volgens V57 (de autosave uit dit besluit vervalt). Vervangen door V71 | kern |
| V52 | 2-11 | Voorzichtig ja: Admin wordt een vaste pagina met een menu links, zonder iframe; eerst een proefscherm, en één ontwerp met de hostmodus van V49 | kern, Hosting |
| V53 | 2-11 | Ja: Appearance alleen nog thema, kleur, logo en menu (aangepast door V68: wat de setup vraagt, blijft ook daarna te wijzigen) | kern |
| V54 | 2-11 | Vervallen, vervangen door V57 (was: autosave blijft, met "Saved · tijd" of "Saving…" in de titelbalk) | kern, alle add-ons |
| V55 | 2-11 | Ja: één bottom nav op de telefoon met Servers · New · Admin · Sections; Customize naar de chiprij, Delete alleen in ⋯ | kern, P-22 |
| V56 | 2-11 | Ja: de serversecties worden één tab met een blad | kern, P-22 |
| V57 | 2-11 | Nergens autosave. Na een wijziging verschijnt "Changes made" met een Save-knop; wie de pagina verlaat met niet-opgeslagen wijzigingen kiest Save of Discard. Vervangt V54 en de autosave in V51; "Toolkit MC-instellingen zonder Discard" (30-10) vervalt | kern, alle add-ons, P-38 |
| V58 | 2-11 | Ja: het gecombineerde V52-proefscherm wordt gebouwd: Admin-pagina, Settings met Changes made/Save/Discard (V57), één bottom nav (V55), de Filter-dropdown; de host-mode-schakelaar vervalt | kern, Hosting, P-38 |
| V63 | 3-11 | Ja: V62 vervalt. De Hub-betasync loopt via GitHub-secret `HUB_API_KEY` in `release.yml` (alleen channel beta, nooit Submit); kern #154 (browser in de betafooter) gaat mee in 2.0.0-beta.3 | alle zes |
| V64 | 4-11 | Ja: codekwaliteit (DRY, YAGNI, KISS, uitzondering = regel, design tokens, gedrag gelijk) in P-27 en P-35; PHPStan level 5, ESLint en de browser-smoke (Playwright, axe, Lighthouse) in P-31; hub-check verbiedt eval/assert/create_function | alle zes, P-27, P-31, P-35 |
| V65 | 22-11 | Announcements wordt één open model, nog in de beta (stable 2.0.0 wacht hierop en op Khions hertest). Ja op: (1) vóór stable; (2) formulier met vier vragen What / When / Where / Who, voorbeelden ("Start from an example") en een zin in gewone taal; alles open, enkele keuze als schakelaar, meervoudige keuze als pill met vinkje; Repeat hoort bij When; zeldzame filters achter More options; de balk is een eigen keuze met zijn duur; (3) Who krijgt "People with access to the server", standaard bij een servermoment (startmeldingen gingen naar iedereen op het paneel); (4) meer dan één tijd per dag; (5) momenten "server stops" en "server crashes" (crash = stop waar niemand om vroeg); (6) de Schedules-stap "Announcement" blijft bestaan | kern |
| V66 | 22-11 | 7e add-on Themes (simplify-themes); gebruikers kiezen uit admin-themes (standaard uit); repo + bouwen na stable 2.0.0 incl. kleine kern-API; werkt ook zonder kern. Had eerst ook het nummer V64; hernummerd 28-11 | Themes |
| V67 | 29-11 | Lijsten in het Simplify-frame hebben één set kolommen: op de computer (rij op één regel, vanaf 1101 px) staan de kolommen van alle rijen onder elkaar, met één rustige rij kolomtitels erboven; een te lange tekst eindigt op … met de hele tekst als tooltip. Telefoon en smalle vensters blijven zoals ze zijn. Vervangt G1 (4-11, "geen kolomtitels") op dit punt. Bij hetzelfde ja ("ik volg alle adviezen"): een klik in het Admin-menu antwoordt meteen (item gemarkeerd, laad-icoon), en alleen pagina's die buiten het paneel iets vragen laden hun inhoud na de pagina (Servers, Nodes, Plugins, Website-statusadres, versielijst Server Maker) | Kern, Server Maker |
| V68 | 11-12 | Alles wat de setup vraagt, is daarna ook op een gewone pagina te wijzigen, zonder de setup opnieuw te doorlopen: de stijl van de paneelnaam op Appearance (K-B141), de startpagina op General, de systeemcontrole op Health en de nog niet geïnstalleerde add-ons onder Add-ons › Available. Past V53 aan | kern |
| V69 | 19-12 | Publieke API vast binnen een major: na stable 2.0.0 verandert tot 3.0 niets op een manier die andere plugins breekt (onze add-ons, Themes, plugins van anderen, thema's en eigen CSS, websites met de serverlijst). Wat ADDONS.md en `resources/theme-hooks.json` noemen, en de website-kant van Embed, verandert binnen 2.x alleen door toevoegen; weghalen of wijzigen eerst als Deprecated, weg pas in 3.0. De kern-CI draait de uitgebrachte add-ons mee | alle repo's, P-3, P-39 |
| V70 | 23-12 | Ja: Themes-editor duidelijker, volgens het voorbeeld "Clearer Themes editor": elk niveau (Easy, Advanced, Developer) zegt wat erin zit, één paginakeuze bepaalt wat je ziet en aanpast, "Use…" en "Edit" op elk thema, de wizard vervalt; bestaande thema's blijven er hetzelfde uitzien | Themes |
| V71 | 23-12 | Ja: menu's op onderwerp, volgens het voorbeeld "Menus by subject". Hoofdregel: een menuregel heet naar wat iemand zoekt, nooit naar de plugin die hem levert. Beheermenu: Health, Servers, Nodes, People, Look, Website, Connections, Settings, System; instellingen van add-ons staan bij hun onderwerp en een gedeeld onderwerp is één regel (bijv. CurseForge & Steam). Servermenu: Modpack als eigen regel (Toolkit, met een teken bij een update), Users heet Sharing, het adres en de website staan onder Advanced. Plus de tien kleine verbeteringen uit het rapport van 23-12. Vervangt V51 (één Settings-pagina) en keuze A van 13-12 (elke add-on een eigen regel) | kern, alle add-ons, P-4, P-20, P-22 |
| V72 | 24-12 | Ja: beheermenu in drie delen, volgens het klikbare paneel van 24-12. Bovenaan waar je mee werkt (Health, Servers, Nodes, People, Logs), dan Settings met alles wat je instelt (System, Appearance, Website, Plugins), dan Plugins met de plugins die een eigen pagina hebben (Themes, Tickets, plugins van anderen; Simplify eerst). Onder Settings › Plugins heeft elke add-on één regel met zijn eigen naam, ook een add-on van een ander (ADDONS.md legt uit hoe). Kleine grijze Simplify-logo's rechts. Namen van één of twee woorden. Vervangt het beheermenu uit V71; het servermenu uit V71 blijft | kern, alle add-ons, P-20 |
| V73 | 24-12 | Ja: één rustige paginastijl voor Pelican- en Simplify-pagina's, volgens het voorbeeld "Eén paginastijl" (versie 5). Menu en inhoud zijn overal twee kaarten; groepen krijgen een kop met een dunne lijn en geen eigen vak; knoppen in de titelbalk hebben een naam, één is blauw, de rest zit achter ⋯; formulieren houden de indeling van hun maker; een raster van namen past zich aan inhoud en ruimte aan en wordt anders één lijst met rechte regels; uitleg over de pagina staat bovenaan in een eigen vakje; het kruimelpad blijft; op serverpagina's geen paginatitel (wel op de telefoon). Vervangt: beheermenu en inhoud los op de achtergrond (3-11), icoonknoppen in de titelbalk, de grijze titelrij van V67 (de kolommen en titels van V67 blijven) en de regel "Changes apply to everyone" | kern, alle add-ons, §4 |

## Zonder nummer (uit projectnotities, 27-10 t/m 2-11)

| Datum | Besluit | Raakt |
|---|---|---|
| 29-10 | Laatste PelicanSimplify 0.7.1 in de oude repo met alleen de balk "Simplify replaces PelicanSimplify. Install it from the Pelican Hub", pas als Simplify op de Hub staat en getest is | release-thread |
| 30-10 | 1.x is pre-Hub testen; de eerste Hub-versie wordt 2.0.0 voor alle zes | WR-6, P-37 |
| 30-10 | Eén vaste thread per repo; hulpthreads alleen voor extra controles | WR-14 |
| 30-10 | Simplify is één product; add-ons openen met kern altijd binnen Simplify; altijd Simplify-design | P-1 |
| 30-10 | Designfilosofie: snel, overzichtelijk, duidelijk, overal hetzelfde; werking van 0.7.0 leidend (sinds V37: 1.5.5); Simplify neemt alles over; zo klein mogelijk; veiligheid voorop; testfase | Principes, P-5, P-6, P-35–P-37 |
| 30-10 | Weinig pushes; zichtbare wijziging eerst als voorbeeld; regisseur doet alle communicatie | WR-1, WR-6, WR-10 |
| 30-10 | Screenshots bij testen in `docs/screenshots/` | WR-15 |
| 30-10 | Alleen de regisseur nummert (V, R, W) | WR-8 |
| 30-10 | Backlog: R = requests (GitHub, Discord), W = wensen eigenaar | WR-16 |
| 30-10 | Vervallen door V57 (was: Toolkit: Minecraft-instellingen direct wegschrijven, zonder Discard) | Toolkit |
| 30-10 | Explain: "Open a ticket" alleen met Hosting geladen en een supportlink | Explain |
| 30-10 | Explain: Ollama ja (R1) | Explain |
| 30-10 | Server Maker: MOTD-maker van Toolkit bij aanmaken; Steam-banner en -icoon ja | Server Maker |
| 30-10 | Hostmodus-standaard blijft in Hosting | Hosting |
| 30-10 | Client area-icoon in het Simplify-accountmenu | kern, Hosting |
| 30-10 | Website-schakelaar in Simplify is leidend; website-gegevens blijven in de website-plugin (alleen voor deckzwabbers.nl) | kern, website |
| 30-10 | Documentatie mag alle teksten bijwerken | documentatie |
| 30-10 | Toolkit: default branch `main`; Update-knop, zoeken per site, herstartmelding na bestandswijziging | Toolkit |
| 30-10 | Modpack als één regel in de lijst | Toolkit |
| 31-10 | Kern 1.5.2 en Egg Updates gewoon doorwerken, niet stilvallen | alle |
| 31-10 | GitHub-reacties: threads maken de tekst (Engels codeblok), de eigenaar plaatst zelf | WR-5, WR-13 |
| 31-10 | Release-ja: een plugin mag releasen zodra CI groen is en de fixes klaar zijn (via de regisseur gemeld) | WR-5, WR-6 |
| vast | Nooit noemen dat Toolkit vroeger een andere naam had | P-2 |
| vast | Seizoensversiering stil | P-23 |
| vast | Nooit legacy-schermen in screenshots of bundel | P-24 |
| 2-11 | Telefoon: trekken om te verversen alleen op het overzicht; een blad dichttrekken ververst nooit | P-22 |
| 2-11 | Add-on-pagina's in het Simplify-accountmenu, niet in Pelicans profiel | P-6, kern API 4 |
| 2-11 | Serverbanners en groepen op het overzicht houden | P-18 |
| 2-11 | Hosting staat op pauze: eerst de kern en de add-ons goed | Hosting |
