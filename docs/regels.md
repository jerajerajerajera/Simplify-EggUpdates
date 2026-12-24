# Regels Simplify

> Eén bron voor alle regels van Simplify (kern en zes add-ons). De kernrepo is de bron; elke add-on-repo heeft een
> identieke kopie die de documentatie-thread gelijk houdt. Wijzigen alleen via een besluit van de eigenaar (WR-9);
> besluiten staan in `besluiten.md`, bugs in `bugs.md`. Deze lijst vervangt de regels R1–R70 uit
> `plannen/werkwijze/werkwijze.md` (tabel "Oud → nieuw" onderaan). De CLAUDE.md in elke repo verwijst hiernaar en bevat
> geen kopie van de regels (V40).

## Principes (in volgorde van voorrang)

1. **Veiligheid**: kan dit misbruikt worden of iets kapotmaken?
2. **Geen dataverlies**: blijven instellingen en gegevens van de gebruiker altijd heel, ook bij een update?
3. **Compatibel**: werkt het op elke Pelican-versie in de CI-matrix, met en zonder kern, naast andere plugins?
4. **1.5.5 is de basis**: wat Simplify 1.5.5 kan, blijft kunnen, op dezelfde manier tenzij de eigenaar anders besluit (V37).
5. **Eenvoud**: snel, overzichtelijk, duidelijk en overal hetzelfde; duidelijk en leesbaar boven zo kort mogelijk (P-35).

Botsen twee principes, dan wint de bovenste.

## Nummers

| Letter | Betekent | Wie geeft het |
|---|---|---|
| V-n | besluit of vraag van de eigenaar | regisseur |
| R-n | request van buiten (GitHub, Discord) | regisseur |
| W-n | wens van de eigenaar (backlog) | regisseur |
| B-n | bug (B1–B17); nieuwe bugs met repo-prefix: K-B, TK-B, SM-B, EX-B, EU-B, HO-B | repo-thread zelf |
| WR-n | werkwijzeregel (dit bestand) | via besluit |
| P-n | productregel (dit bestand) | via besluit |

Threads geven zelf geen nummers; ze melden ongenummerd aan de regisseur.

## Overzicht

| Nr | Regel | Groep |
|---|---|---|
| WR-1 | Alles via de regisseur | Werkwijze |
| WR-2 | Eén opdracht tegelijk, volledig gemeld | Werkwijze |
| WR-3 | Eerst zoeken, dan bouwen | Werkwijze |
| WR-4 | Risico bepaalt de route | Werkwijze |
| WR-5 | Akkoord en mandaat | Werkwijze |
| WR-6 | Releases verzameld, weinig pushes | Werkwijze |
| WR-7 | Overdracht via branch @ commit | Werkwijze |
| WR-8 | Nummers: V/R/W van de regisseur, bugs van de repo-thread | Werkwijze |
| WR-9 | Afwijking eerst melden, regel zelf aanpassen | Werkwijze |
| WR-10 | Zichtbaar: voorbeeld als er iets te kiezen valt | Werkwijze |
| WR-11 | Elke bug wordt een test | Werkwijze |
| WR-12 | Niets geheims in Git of chat | Werkwijze |
| WR-13 | Melden aan de eigenaar | Werkwijze |
| WR-14 | Vaste threads, hulpthreads, controle, opruimen | Werkwijze |
| WR-15 | Screenshots in de repo | Werkwijze |
| WR-16 | Backlog | Werkwijze |
| WR-17 | Koppelingen en Explain bij elke fout | Werkwijze |
| P-1 | Eén product, add-ons binnen Simplify | Product |
| P-2 | Namen en id's | Product |
| P-3 | Add-on-contract | Product |
| P-4 | Admin-menu | Product |
| P-5 | 1.5.5 is de basis | Product |
| P-6 | Simplify neemt alles over | Product |
| P-7 | Pagina scrolt nooit | UI |
| P-8 | Kaart, knoppen in de titelbalk, geen vak-in-vak | UI |
| P-9 | Iconen en knoppen | UI |
| P-10 | Laden met placeholders | UI |
| P-11 | Menu laadt alleen het contentvak | UI |
| P-12 | Servericoon | UI |
| P-13 | Paginatitel | UI |
| P-14 | Scrollbalken | UI |
| P-15 | Boven de console | UI |
| P-16 | EULA bij First start | UI |
| P-17 | Backups & tasks | UI |
| P-18 | Compact overzicht | UI |
| P-19 | Create server als popup | UI |
| P-20 | Uitklapgroepen | UI |
| P-21 | Meldingen in het bel-blad | UI |
| P-22 | Telefoon | UI |
| P-23 | Seizoen is stil | Teksten |
| P-24 | Screenshots en Hub-teksten | Teksten |
| P-25 | Neutraal schrijven | Teksten |
| P-26 | Hub-regels | Code |
| P-27 | Codestijl | Code |
| P-28 | Migraties en instellingen | Code |
| P-29 | 32 talen | Code |
| P-30 | Geen installs in de cloudcontainer | Code |
| P-31 | Definitie van klaar | Testen |
| P-32 | Uitkomst ok of fout | Testen |
| P-33 | Kernrelease | Release |
| P-34 | Versie en zip | Release |
| P-35 | Duidelijk boven kort | Product |
| P-36 | Veiligheid voorop | Product |
| P-37 | Testfase | Release |
| P-38 | Opslaan met Save, nooit vanzelf | UI |

## Werkwijze

#### WR-1 Alles via de regisseur
De eigenaar praat alleen met de regisseur (projectchat). Threads stellen de eigenaar geen vragen; ze sturen vragen,
blokkades en keuzes ongenummerd naar de regisseur. Threads mogen onderling overleggen en melden (afhankelijkheid,
fout in andermans repo, gedeelde functie, documentatie, releases), maar opdrachten geeft alleen de regisseur.
Nooit een beslissingskaart of vraag aan de eigenaar in je eigen thread; alleen een bericht aan de regisseur: "Vraag
voor Jeroen: … advies: …". Antwoordt de eigenaar toch in een thread, dan meldt de thread dat in dezelfde beurt aan
de regisseur (V40).
*Vervangt:* R49, R68.

#### WR-2 Eén opdracht tegelijk, volledig gemeld
Een opdracht noemt: waar, wat precies, wie besliste (V-nr), wat buiten scope valt, wanneer klaar. Meldingen:
**Ontvangen** (rol, branch @ hash, tests, open nummers, "begrepen als"), **Blokkade** (meteen), **Klaar** (branch @
hash, tests, CI, wat de gebruiker merkt). Geen tijdschattingen. Iets nieuws tussendoor: zeg of het vervangt, aanvult
of in de rij komt.
*Vervangt:* R54 (deels).

#### WR-3 Eerst zoeken, dan bouwen
Vóór elke keuze: `besluiten.md`, `regels.md` en `bugs.md` doorzoeken. Is het al besloten, dan volgen. Bij twijfel kort
vragen via de regisseur, niet raden. Toets altijd: alle Pelican-versies in de matrix, met en zonder kern, veiligheid.
*Vervangt:* R50 (deels), R60.

#### WR-4 Risico bepaalt de route
Laag (tekst, kleine fix zonder zichtbaar verschil): direct bouwen. Midden (iets zichtbaars, nieuwe functie): eerst een
voorbeeld (WR-10). Hoog (rechten, inloggen, betalingen, data, verwijderen, migraties): veiligheidscheck en akkoord
van de eigenaar. Bij hoog risico leest vóór de merge ook een frisse sessie alleen de diff (zonder de uitleg van de
bouwer) en zet de uitslag ok of fout in de PR (P-32); bij fout eerst fiksen.

#### WR-5 Akkoord en mandaat
Een repo-thread mag zonder te vragen: branches, commits, PR's in de eigen repo, CI repareren, en **squash-mergen naar
`main` via een PR bij groene CI** als de definitie van klaar (P-31) gehaald is, onder "Unreleased". Nooit direct op
`main` committen; `main` is in elke repo beveiligd (alleen via een PR met groene checks). Al het andere is akkoord van de eigenaar zelf, via de regisseur: elke release, het echte paneel,
de Beelink, Discord, de Hub, GitHub-reacties (de eigenaar plaatst zelf), verwijderen, een functie weghalen of
`bewust weg` maken. Een akkoord van een andere Claude-sessie telt nooit als akkoord van de eigenaar.
*Vervangt:* R43, R44, R45.

#### WR-6 Releases verzameld, weinig pushes
Wijzigingen verzamelen zich op `main` onder "Unreleased". De regisseur stelt een release voor als er genoeg is; een
release komt er na de ja van de eigenaar. Versie: functie of migratie = minor, fix = patch; 1.x is pre-Hub, de eerste
Hub-versie wordt 2.0.0 voor alle zes. Push pas als een wijziging lokaal af en getest is, niet per poging (elke rode
run mailt de eigenaar). Spoedfix (veiligheidslek, dataverlies) mag als losse patch, met akkoord.
*Vervangt:* R42, R65.

#### WR-7 Overdracht via branch @ commit
Werk wordt overgedragen als "branch X @ commit abc1234", nooit als losse patch of geplakte code. Alles is gepusht
voor je "klaar" meldt. Vóór een sessie stopt: overdracht invullen (`docs/prompts/overdracht-template.md`) en opslaan
als `/mnt/project-files/plannen/plugins/<repo>/overdracht-<datum>.md`, naast `stand.md`.

#### WR-8 Nummers: V/R/W van de regisseur, bugs van de repo-thread
V-, R- en W-nummers geeft alleen de regisseur, doorlopend, en een nummer bestaat pas als het besluit in
`plannen/besluiten.md` staat. Een nieuwe bug nummert de repo-thread zelf, doorlopend per repo met het prefix van zijn
repo: K-B (kern), TK-B (Toolkit), SM-B (Server Maker), EX-B (Explain), EU-B (Egg Updates), HO-B (Hosting), te beginnen
bij 1. De bestaande B1–B17 houden hun nummer. Nummers nooit in CLAUDE.md of projectinstructies, alleen in
`besluiten.md` en `bugs.md`. Overal naar het nummer verwijzen (V40). Elk V-nummer heeft precies één rij in de tabel "Genummerd" van
`besluiten.md`; `tests/decisions.php` (kern) controleert dat voor `regels.md`, `bugs.md` en de startbrieven.
*Vervangt:* R69.

#### WR-9 Afwijking eerst melden, regel zelf aanpassen
Wijkt een verzoek af van een regel: eerst zeggen welke regel en wat het verschil is. Kiest de eigenaar de afwijking,
dan wordt de regel zelf aangepast en overal doorgevoerd (code, CLAUDE.md, docs, startbrieven). Geen stille
uitzonderingen, geen losse regel naast een bestaande. Bij verschil tussen chat en repo geldt de repo. Een nieuw
besluit schrijft de regisseur in `plannen/besluiten.md` in project-files (de enige bron) zodra de eigenaar antwoordt;
de documentatie-thread zet het één keer per dag in `docs/besluiten.md` van alle repo's (V40).

#### WR-10 Zichtbaar: voorbeeld als er iets te kiezen valt
Eerst een voorbeeld (artifact of demo, vóór/na, nepdata, telefoon en desktop, licht en donker) bij een nieuw scherm,
een gewijzigde indeling, een nieuwe knop of nieuw menu-item, of een keuze tussen varianten (dan twee of drie naast
elkaar). De eigenaar beslist op wat hij ziet; pas na akkoord bouwen. Geen voorbeeld bij een fix die iets terugzet naar
een bestaande regel of een eerder goedgekeurd voorbeeld: dan volstaan vóór/na-screenshots van het echte scherm bij
"Klaar". Bij twijfel beslist de regisseur, zonder de eigenaar (V40). Bron van een voorbeeld in project-files, niet in Git.
*Vervangt:* R26, R66.

#### WR-11 Elke bug wordt een test
Eerst een test die faalt (rood op de commit met de fout), dan de fix, dan groen. In dezelfde PR een regel in
`docs/bugs.md` (oorzaak, fix, testnaam). Komt een bug terug: eerst uitzoeken waarom de test hem niet ving. Was de
oorzaak een patroon, dan ook de regel hier aanvullen (WR-9) en zo mogelijk een automatische check. Nooit een test
overslaan, uitzetten of verzwakken om groen te krijgen.
*Vervangt:* R39.

#### WR-12 Niets geheims in Git of chat
Geen sleutels, tokens, wachtwoorden, interne adressen, echte gebruikersdata of klantnamen in code, PR's, issues,
CLAUDE.md, docs of output. Demo's en tests met verzonnen data.
*Vervangt:* R48.

#### WR-13 Melden aan de eigenaar
Eerst een volledige lijst, dan één ja/nee-vraag met aanbeveling. Teksten voor de eigenaar (Discord, Hub, GitHub,
release) als Engels codeblok. Commando's in één codeblok met erboven op welk systeem (Beelink, VPS, Windows). Op het
paneel altijd `sudo -u www-data php artisan …`; plugins bijwerken met het updatescript van het paneel (naam en pad
staan in project-files, niet in de repo). Eerlijk zeggen wat niet getest is. De eigenaar zo min mogelijk zelf laten doen.
*Vervangt:* R50–R55.

#### WR-14 Vaste threads, hulpthreads, controle, opruimen
Elke repo heeft één vaste thread die als enige merget. Vaste threads daarnaast: documentatie, releases, website.
Hulpthreads alleen voor een extra controle; ze leveren per repo een rapport in
`plannen/rapporten/<repo>/<datum>-<onderwerp>.md` en sluiten. Vóór elke release start de release-thread een frisse
**controle**-hulpthread (CI groen, elke B-regel nog gedekt, regels getoetst, schone installatie, update vanaf de
oudste ondersteunde versie, verwijderen, terugdraaiplan aanwezig) met uitslag KLAAR of NIET KLAAR; de controle fikst zelf niets. Klaar =
thread sluiten, oude PR's dicht met reden, titels actueel. Elke nacht controleert een routine of er een nieuwe
Pelican-versie is.
*Vervangt:* R56, R57, R58.

#### WR-15 Screenshots in de repo
Bij testen meteen screenshots van de functies die je raakte in `docs/screenshots/` (vaste naam per scherm, licht en
donker, desktop en telefoon), van een echt paneel. Elke zichtbare merge meldt de thread aan documentatie (wat, welke
screenshots); elke release-kandidaat en compatibiliteitswijziging aan releases.
*Vervangt:* R67, R68 (deels).

#### WR-16 Backlog
Requests (R) en wensen (W) staan in `plannen/backlog.md`. Een thread die een nieuw issue of een PR van iemand anders
ziet, meldt die aan de regisseur en bouwt hem niet zonder ja van de eigenaar. Documentatie houdt de lijst bij.
*Vervangt:* R70.

#### WR-17 Koppelingen en Explain bij elke fout
Wie een koppelpunt tussen plugins toevoegt of wijzigt (tag, event, hook, `Addon`-methode, Customize-keuze, publieke
klasse), zet het in dezelfde PR in `docs/koppelingen.md` (eerst in de kern), met wie mee moet; de PR-tekst krijgt
`Mee moeten: …` en de regisseur meldt het aan die threads. Elke foutmelding kan Explains knop krijgen (behalve
veldvalidatie); een melding die dat niet kan, zegt waarom met `explain: none (reden)`. Ja van de eigenaar 30-11-2026.
*Bewaakt door:* `tests/koppelingen.php` in elke repo.

## Product

#### P-1 Eén product, add-ons binnen Simplify
*Principe:* 5. Simplify is één product; de splitsing in plugins is alleen verpakking. Add-ons werken los, maar met de
kern geïnstalleerd openen ze altijd binnen Simplify (servermenu, Admin-pagina, Simplify-popup, accountmenu), nooit
als losse Pelican-pagina. Altijd het Simplify-design. Testen met én zonder kern.
*Bewaakt door:* panel-smoke per add-on (met en zonder kern); audit `account-page`, `other-plugins`, `admin-page`.
*Vervangt:* R1, R2, R3.

#### P-2 Namen en id's
Plugin-id's `simplify-<naam>` zonder streepje tussen twee woorden. Announcements, Embed en Subdomains zijn
kernfuncties. Nooit noemen dat Toolkit vroeger een andere naam had.
*Vervangt:* R4.

#### P-3 Add-on-contract
`ADDONS.md` (`Addon::API`; koppelingen tussen onze plugins in `docs/koppelingen.md`, WR-17). Een nieuwe `Addon`-methode krijgt altijd een default en een regel in ADDONS.md; een nieuwere
add-on blijft werken op een oudere kern.
*Bewaakt door:* `tests/addons.php` (kern).
*Vervangt:* R5.

#### P-4 Admin-menu
Met de kern bepaalt `AdminTree` de plek van elke pagina (P-20, V72): instellingen van een add-on onder Settings › Plugins,
zijn eigen pagina's onder Plugins (`Addon::adminPages`). Zonder de kern staan de
pagina's in Pelicans menu in de groep "Simplify": Egg Updates 20, Explain 40, Hosting 50, Themes 60, Server Maker 80,
Toolkit 95.
*Vervangt:* R6.

#### P-5 1.5.5 is de basis
*Principe:* 4. Simplify 1.5.5 is de basis waarop verder gebouwd en vergeleken wordt; 0.7.0 is geen referentie meer
(V37). Kleiner is minder code, nooit minder functies: een functie van 1.5.5 weghalen of anders laten werken alleen met
akkoord van de eigenaar. Een aangeraakt scherm vergelijken met 1.5.5, maten niet groter dan 1.5.5 + 10%. De
functielijst `docs/REFERENCE-070.md` (kern) blijft met de status per functie; `aanwezig` alleen met test. Functies
die nog `ontbreekt` zijn, zijn gewone wensen en houden geen release tegen (V38).
*Bewaakt door:* audit `section=compare` (vergelijkt met 1.5.5), `diff-inventory.py`.
*Vervangt:* R7, R8, R9.

#### P-6 Simplify neemt alles over
Niemand hoeft terug naar Pelicans eigen admin of profiel, tenzij er echt iets breekt. Een taak waarvoor je nog naar
Pelican moet, is een ontbrekende functie (ook add-on-pagina's in het Simplify-accountmenu).
*Vervangt:* R61.

#### P-7 Pagina scrolt nooit
De pagina scrolt nooit; alleen het contentvak scrolt, binnen zijn ronding. Geldt ook voor instellingspagina's van
add-ons (`s-fit`).
*Bewaakt door:* audit `scroll-*`, `schedule-edit`, `hub-list`.
*Komt uit:* terugkerende scrollfouten (zie `bugs.md`, patroon "pagina scrolt").
*Vervangt:* R10.

#### P-8 Kaart, knoppen in de titelbalk, geen vak-in-vak
Het contentvak is één kaart; knoppen en Save staan in de titelbalk. Geen vak in een vak: een groep heeft een kop met een
dunne lijn. Uitleg zonder instelling staat in een eigen vakje bovenaan (`ps-about`). Elke pagina heeft dezelfde stijl, ook
die van Pelican en andere plugins (V73, `page.css`); een formulier houdt de indeling van zijn maker.
*Vervangt:* R11, R12.

#### P-9 Iconen en knoppen
Alleen Tabler-iconen. Geen grote rode knoppen; gevaarlijke acties in het ⋯-menu. Knoppen in de titelbalk tonen hun naam;
één is de hoofdknop, wat niet past staat achter ⋯ (telefoon: alleen de hoofdknop en ⋯) (V73).
*Vervangt:* R13, R14.

#### P-10 Laden met placeholders
Nooit een leeg of springend scherm.
*Vervangt:* R15.

#### P-11 Menu laadt alleen het contentvak
Menu-items en tabbladen laden alleen het contentvak (`wire:navigate`); console en websocket blijven staan. Een
volledige paginalading na een menuklik is een fout.
*Bewaakt door:* audit `nav-*` (merkteken op `window`).
*Vervangt:* R16.

#### P-12 Servericoon
Eigen server-icon.png > Pelican-servericoon > egg-icoon > grasblok (Minecraft) > icoon per soort egg (Python,
Node.js, Steam, …) > kubus. Laadt een icoon niet, dan het volgende.
*Bewaakt door:* audit `egg-kind-icon`, `egg-kind-steam`.
*Besluit:* V12.
*Vervangt:* R17.

#### P-13 Paginatitel
`[servernaam] - Simplify`.
*Vervangt:* R18.

#### P-14 Scrollbalken
Dun (11px, duim 4px), binnen de ronding (14px boven/onder, 4px rand), in de kleur van de achtergrond (wit 16%
donker, zwart 16% licht; console altijd licht).
*Vervangt:* R19.

#### P-15 Boven de console
Menu's, pop-ups en dropdowns liggen boven alles: z-index ≥ 20 (xterm gebruikt tot 10). Testen met een klik: onder
het midden van de knop ligt de knop zelf.
*Bewaakt door:* audit `layers-*`.
*Vervangt:* R20.

#### P-16 EULA bij First start
EULA optioneel bij aanmaken. Het verplichte vinkje komt bij de eerste start, in de titelkaart, met de knop
"First start" (play-icoon). Geen Restart zolang de server nooit gestart is.
*Bewaakt door:* audit `first-eula-*`, `server-eula-accept`.
*Vervangt:* R21.

#### P-17 Backups & tasks
Backups en Schedules zijn één item "Backups & tasks"; "Automatic backups" (Toolkit) is daar een tab.
*Vervangt:* R22.

#### P-18 Compact overzicht
Het serveroverzicht is minstens zo compact als 1.5.5; serverbanners en groepen blijven.
*Vervangt:* R23.

#### P-19 Create server als popup
Elke ingang (overzicht, servermenu, admin › Servers) opent de Server Maker als Simplify-popup, nooit het
Pelican-formulier. Zonder Server Maker opent Pelicans formulier in die popup.
*Bewaakt door:* audit `maker-*`.
*Vervangt:* R24.

#### P-20 Uitklapgroepen
Het admin-menu heeft drie delen, in deze vaste volgorde (V72). Bovenaan waar je mee werkt: Health, Servers, Nodes, People,
Logs. Dan **Settings**, alles wat je instelt: System, Appearance, Website en Plugins (één regel per add-on, met zijn eigen
naam, op alfabet). Dan **Plugins**: plugins met een eigen pagina die je opent (Themes, Tickets), eerst die van Simplify,
dan die van anderen. Namen zijn één of twee woorden. Wat Simplify maakte heeft rechts een klein grijs logo. Een instelling
van een add-on staat altijd onder de naam van die add-on. Groepen klappen uit en blijven per browser open of dicht; een
groep met één pagina draagt de naam van die pagina.
*Bewaakt door:* audit `other-plugins`, `other-plugins-toggle`, `admin-menu-order`; `tests/admin-tree.php`.
*Besluit:* V72 (vervangt voor het beheermenu V71, en daarmee V51 en de keuze van 13-12).
*Vervangt:* R25.

#### P-21 Meldingen in het bel-blad
Alle meldingsopties (dit apparaat, berichten, updates, Pelican, scheduler, apparaten) staan in het venster van de bel.
*Bewaakt door:* audit `bell-customize`.
*Besluit:* V12.

#### P-22 Telefoon
Eén frame: bovenin naam, bel en account; onderin één balk. Menu's openen als blad van onderaf. Opslaan zoals overal
(P-38). Trekken om te verversen alleen op het overzicht; een blad dichttrekken ververst nooit.
*Bewaakt door:* audit `phone-*`, `pull-*`.

#### P-38 Opslaan met Save, nooit vanzelf
Nergens autosave, in de kern en in elke add-on, ook op de telefoon. Zodra iets gewijzigd is, verschijnt de melding
"Changes made" met een Save-knop. Wie de pagina verlaat (menu, tab, terug, blad sluiten, tabblad sluiten) terwijl er
niet-opgeslagen wijzigingen zijn, kiest eerst Save of Discard; niets gaat stil verloren en niets wordt stil
opgeslagen. Eén gedeeld mechanisme in de kern (`resources/js/unsaved.js`, attribuut `data-simplify-unsaved`, zie
ADDONS.md); add-ons gebruiken hetzelfde.
*Bewaakt door:* `tests/unsaved.cjs`, audit `phone-unsaved`.
*Besluit:* V57 (vervangt V54 en de autosave in V51).

## Teksten

#### P-23 Seizoen is stil
Seizoensversiering nooit in CHANGELOG, releasenotes, README of Hub-teksten, en verborgen op screenshots.
*Vervangt:* R27.

#### P-24 Screenshots en Hub-teksten
Nooit Pelicans gewone beheerschermen (legacy) in screenshots, bundel of Hub; add-ons op de Admin-pagina. Elke
add-on-banner "Works best with Simplify". Eerste Hub-changelog "First version on the Hub". README en Hub-teksten
beschrijven alleen wat in een uitgebrachte versie zit.
*Vervangt:* R28, R29.

#### P-25 Neutraal schrijven
README, CHANGELOG, commits en PR's in het Engels, neutraal; nooit over "AI" of hoe de code ontstond.
*Vervangt:* R31.

## Code

#### P-26 Hub-regels
Geen verboden functienamen, geen eigen updater of pluginbeheer, updates alleen via de Hub. De knop-klasse heet
`Button`, niet `Link`. Hub-upload doet de eigenaar.
*Bewaakt door:* `tests/hub-check.py` in elke repo.
*Vervangt:* R30.

#### P-27 Codestijl
Per functie een eigen bestand; PSR-12 en `pint`; schrijf zoals de code eromheen. Laravel-job: nooit een methode
`queue()`. Na een merge in CSS: accolades tellen. Eigen prefix voor klassen, CSS en routes (`simplify`, `s-`, `ps-`).
Daarnaast (V64): **DRY**: één functie of component per taak; een herhaalde UI-actie (Save, verwijderen, bevestigen) is
één geparametriseerde Action of component en de knop geeft alleen de naam mee; twee functies die voor meer dan de
helft gelijk zijn worden één. **YAGNI**: geen code voor later, geen API-methode zonder implementatie. **KISS**: boven
twintig takken of tachtig regels splitsen in benoemde stappen; een private functie met één aanroep die een bestaande
functie ook kan, gaat weg. **Uitzondering = regel**: een waarde of gedrag dat zonder opgeschreven reden afwijkt, volgt
de regel. **Design tokens**: maat, kleur, schaduw, ronding, overgang, laag en blur alleen via `tokens.css` van de kern
(`--ps-*`); add-ons lezen die tokens met een fallback; `!important` alleen om Filament te overschrijven en het aantal
mag alleen omlaag. **Gedrag gelijk**: een opschoning verandert niets aan wat de gebruiker kan of ziet en noemt in de
PR de test die dat bewijst ("gedrag gelijk: <test>"); verandert het gedrag, dan is het een vraag aan de eigenaar.
Naslag: `plannen/werkwijze/codekwaliteit-en-testen.md`.
*Bewaakt door:* `pint --test`, PHPStan (`phpstan.neon`, level 5) en ESLint (`eslint.config.mjs`) in CI.
*Vervangt:* R32, R34, R37.

#### P-28 Migraties en instellingen
*Principe:* 2. Migraties idempotent (`hasTable`/`hasColumn`), naam bevat `simplify`, nooit plugin-klassen (zoals
`PanelSettings`), alleen `DB`/`Schema`. Instellingen nooit stil overschrijven bij een update. Getest op het echte
updatepad met ingevulde instellingen, vanaf de oudste ondersteunde versie. De volledige test vanaf
PelicanSimplify 0.7.0-bestanden draait niet meer standaard, alleen nog één keer vóór de 2.0-release naar de Hub (V37).
*Bewaakt door:* upgradetest in `checks.yml` (kern: 1.3.11 + PelicanSimplify-bestanden → 1.4.4 → nieuw, en "Install
Simplify over its own tables").
*Komt uit:* 1.5.1 "Undefined array key logo_text".
*Vervangt:* R33.

#### P-29 32 talen
Nieuwe of gewijzigde tekst: alle 32 talen in dezelfde PR; Arabisch alleen logische CSS. Geen tekst buiten de
vertaalfunctie.
*Bewaakt door:* `tests/lang.php` in elke repo.
*Vervangt:* R35.

#### P-30 Geen installs in de cloudcontainer
Geen `composer install` of `yarn install` in de cloudcontainer; het echte paneel draait op GitHub Actions.
*Vervangt:* R36.

## Testen en release

#### P-31 Definitie van klaar
Lokale checks (`bash tests/run.sh`, `pint --test`, `python3 tests/hub-check.py`), CI groen met panel-smoke op elke
Pelican-versie in de matrix, updatepad getest bij migratie of instelling, echt doorgeklikt in een paneel dat op het
echte lijkt (klikken, niet kijken; vóór een release de klikronde, `docs/klikronde.md`), stijlaudit groen bij UI (d1440, laag1366, phone390, licht en donker), screenshot
van het echte scherm. Add-ons met én zonder kern (de echte kern uit de CI-matrix, niet alleen een stub). Kan een
stap niet: precies zeggen welke. Verder (V64): PHPStan en ESLint groen; de browser-smoke (`tests/panel/browser.cjs`:
Playwright, axe, Lighthouse) groen bij een wijziging in `resources/`, met Lighthouse en axe niet lager dan de vorige
run; geen nieuwe losse CSS-waarde zonder token of reden.
*Vervangt:* R38, R40.

#### P-32 Uitkomst ok of fout
Een check heeft altijd de uitkomst ok of fout tegen een regel, nooit alleen informatie.
*Vervangt:* R41.

#### P-33 Kernrelease
Vóór een kernrelease: functielijst bijgewerkt, CI groen, upgradetest groen, stijlaudit groen (ook `compare` en
`extras`), screenshots van elk gewijzigd scherm, terugdraaiplan (vorige zip, Withdraw op de Hub, het updatecommando naar de
vorige versie, en de nieuwe migraties breken de vorige versie niet), controle KLAAR (WR-14), ja van de eigenaar. Dan versie in
`plugin.json` + CHANGELOG; `release.yml` maakt de release met de Hub-zip.
*Vervangt:* R46.

#### P-34 Versie en zip
Versienummer in `plugin.json` en CHANGELOG gelijk. Zip:
`github.com/jerajerajerajera/<Repo>/releases/download/v<v>/<id>-v<v>.zip`.
Elke versie in `CHANGELOG.md` (Engels) heeft deze vorm; de GitHub-releasenotes en de Hub-changelog volgen mee:

```markdown
## 2.0.0-beta.6

One sentence that says what this version brings.

- The changes, one line each, as now.

**Please test:**
- 3 to 5 lines: what testers should click, only for a beta.

**Known issues:**
- What is known and not fixed yet; leave the heading out when there is nothing.
```

De eerste zin is de samenvatting en ook de tekst bij de versie op de Hub. Een versie zonder wijzigingen (alleen
gelijkgetrokken) heeft alleen die zin. "Please test" alleen bij een beta; "Known issues" alleen als er iets is.
*Vervangt:* R47.

#### P-35 Duidelijk boven kort
Geen dubbele of onnodige functies, niet meer code dan nodig; maar duidelijkheid en leesbaarheid gaan boven zo kort
mogelijk (eigenaar 4-11): wie zich aan de principes van P-27 houdt (DRY, YAGNI, KISS, uitzondering = regel, tokens,
gedrag gelijk; V64) schrijft liever een regel meer dan een slimme regel die niemand leest. Na een aantal wijzigingen een
opschoonronde als eigen PR op basis van die principes.
*Vervangt:* R62.

#### P-36 Veiligheid voorop
*Principe:* 1. Rechten altijd server-side, invoer valideren, uitvoer escapen, CSRF bij elke actie, geen open routes
zonder controle (open routes staan in de README onder "What it sends where"). Bij twijfel niet bouwen maar vragen.
*Vervangt:* R63.

#### P-37 Testfase
De eerste Hub-versie (2.0.0) moet echt goed zijn; liever langer testen dan veel updates afdwingen.
*Vervangt:* R64.

## Oud → nieuw

| Oud | Nieuw | | Oud | Nieuw |
|---|---|---|---|---|
| R1–R3 | P-1 | | R38, R40 | P-31 |
| R4 | P-2 | | R39 | WR-11 |
| R5 | P-3 | | R41 | P-32 |
| R6 | P-4 | | R42 | WR-6 |
| R7–R9 | P-5 | | R43–R45 | WR-5 |
| R10 | P-7 | | R46 | P-33 |
| R11, R12 | P-8 | | R47 | P-34 |
| R13, R14 | P-9 | | R48 | WR-12 |
| R15 | P-10 | | R49, R68 | WR-1 (+ WR-15) |
| R16 | P-11 | | R50–R55 | WR-13 (+ WR-2, WR-3) |
| R17 | P-12 | | R56–R58 | WR-14 |
| R18 | P-13 | | R59 | Principes |
| R19 | P-14 | | R60 | WR-3, P-5 |
| R20 | P-15 | | R61 | P-6 |
| R21 | P-16 | | R62 | P-35 |
| R22 | P-17 | | R63 | P-36 |
| R23 | P-18 | | R64 | P-37 |
| R24 | P-19 | | R65 | WR-6 |
| R25 | P-20 | | R66, R26 | WR-10 |
| R27 | P-23 | | R67 | WR-15 |
| R28, R29 | P-24 | | R69 | WR-8 |
| R30 | P-26 | | R70 | WR-16 |
| R31 | P-25 | | | |
| R32, R34, R37 | P-27 | | | |
| R33 | P-28 | | | |
| R35 | P-29 | | | |
| R36 | P-30 | | | |
