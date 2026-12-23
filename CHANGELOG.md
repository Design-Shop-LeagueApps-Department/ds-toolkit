# Changelog

All notable changes to DS Toolkit are documented here.

---

## [1.26.1] - 2026-12-24
PATCH: emoji in program names stay together on phone and tablet cards.

### Fixed
- **Programs: spread-out emoji.** On phones and tablets each program is a card, and a name such as "⭐⭐2nd Grade" showed
  its stars far apart. WordPress turns each emoji into a small image, and the card spaced those images like separate
  values. Each value is now one element. Desktop tables look the same as before.
- `tests/programs-widget-filters-test.php`: 3 more checks (40).

---

## [1.26.0] - 2026-12-24
MINOR: the Programs module has every filter that LeagueApps' own listing widget has.

### Added
- **Age.** One option per age ("All Ages", 4, 5, 6...). Picking an age lists every program whose age limits include it,
  plus programs with no age limit. A main program listed on one row is found under each of its sub-programs' ages. A
  limit open on one side ("18+"), or one as wide as 18-99, adds only its first age to the list.
- **Program Code.**
- **Registration Type.** Full Team (the program has a team fee) or Individual (it has an individual fee).
- **Program State.** Open for Registration, Open for Registration or Opening Soon, Upcoming, In Season. Season Status and
  Registration are still there.
- The widget's **Sub Program** filter was already here as Age Group. The builder now lists it as "Age Group / Sub
  Program"; the label on the page is unchanged.

### Fixed
- **The Program Code column was always blank.** It read a field LeagueApps leaves empty. A page that already has the
  column now shows the codes.

### Not changed
- Pages that do not use the new filters: none of them is in the default filters.
- `tests/programs-widget-filters-test.php`: 37 checks. Each filter was also compared with the widget's rules on two
  clubs' live programs.

---

## [1.25.2] - 2026-12-24
PATCH: the Programs module shows the recurring billing price ("$125 / month") instead of the base fee.

### Fixed
- **Wrong price on programs with recurring billing.** LeagueApps' public API has no recurring price and sends the base
  fee instead, so DHR Sports Center's classes were listed at $104 and $83.20 where families pay $125 and $100 a month.
  The module now reads that price from the program's public LeagueApps page and shows "$125 / month" or "$75 / year". A
  main program listed on one row shows its sub-programs' range, "$100-$125 / month".
- The processing fee and the early bird / late line are left out beside a recurring price: they belong to the base fee.
- If a program page no longer shows its fees in a form we recognise, or a recurring price could not be confirmed for a
  week, no price is shown instead of a wrong one. A page that could not be read at all keeps the API's price until it can.
- **Sorting by price** used every digit in a range, so "$50-$70" sorted as 5070. It now sorts by the lowest price.

### How it asks LeagueApps
- Only for public programs with payment plans, only in the background (never while a visitor waits), at most 20 pages a
  run, one at a time. A recurring price is read again daily, an ordinary one weekly, a changed program within the hour,
  and all of them on "Refresh LeagueApps listings" (at most once in ten minutes).
- A 429, a 5xx, no answer, or three 403s in a row stop the run and pause it for half an hour or as long as LeagueApps asks.
- Each run is in the fetch log on the LeagueApps tab as "recurring prices", and does not count against the feed's budget.
- `tests/programs-recurring-price-test.php`: 55 checks.

---

## [1.25.1] - 2026-12-22
PATCH: phone menu rows and the close X no longer take the site's button text colour, and row hover colours work.

### Fixed
- **Invisible rows in the phone menu's deeper levels (Drill style).** A submenu row that opens another level is a button, so with
  Submenu Item Colour blank, or the same as Menu Item Colour, it took the site's global button text colour: dark on a
  dark drawer on a site with dark button text. Found on bearcreeklax (About > Welcome). Those rows now always carry
  Submenu Item Colour, or Menu Item Colour when it is blank. The first level got the same fix in 1.10.32.
- **Submenu Item Hover Colour reaches every submenu row.** It was skipped on rows that open another level, and on all
  submenu rows when Submenu Item Colour was different from Menu Item Colour.
- **Menu Item Hover Colour works on the first level again.** It had no effect on the labels since 1.10.32.
- **Menu Item Colour cleared to empty.** The rows took the body and button text colours (2.53:1 and 1:1 on a dark
  drawer) and the button at the bottom lost its background. The drawer now uses white or dark text, whichever reads on
  its background. A colour that is set is never replaced, and the older Overlay style's rows are unchanged.
- **Invisible close X.** With the hamburger's Icon / Label Colour blank (the default), the X and the word "Close" on the
  open menu took the global button text colour. They now follow Menu Item Colour, in the Drill, Overlay and off-canvas
  menus. The closed hamburger does not change.
- `tests/ds-menu-drill-root-colour-test.php`: 36 checks (9 before).

---

## [1.25.0] - 2026-12-21
MINOR: the Calendar module can filter by location.

### Added
- **Location dropdown on the Calendar** (Calendar > Location filter > Show a location dropdown, off by default, so
  existing calendars do not change). Partners asked to see one venue's events (Faith via Iris, and Kelsey with the
  Supernova calendar). It lists every location in the schedule, from every month, so the list does not change as
  visitors page through months. The same place spelled differently ("BREWER", "Brewer ") is one option, named by the
  spelling used most. Events with no location add no option. It works together with the Team dropdown, and it only
  shows when there are at least two locations. Label and "All locations" wording are editable.
- **"Only the locations I pick"** (Calendar > What to show > Locations): makes a single venue's calendar, for example
  on a gym's own page, the way "Only the teams I pick" makes one team's.
- **Links that open the calendar on one place or team:** `?location=Brewer` (when the dropdown is on) and
  `?team=14 Sunrise`, in any case.
- **Subscribe follows the picked location**, like it follows the picked team (feed `&loc=`, title "Subscribe to Brewer").
- Empty messages name both filters ("No upcoming events for 14U Emerald at Brewer"), with a "Clear both filters" button.
- `tests/calendar-locations-test.php` (21 checks): one name per venue, blanks dropped, picks, off by default.

---

## [1.24.3] - 2026-12-18
PATCH: the Table module's Table data section shows again in Beaver Builder 2.12.

### Fixed
- **Table data hidden in the settings panel (EMERGENCY, issue #373).** With Beaver Builder 2.12, opening a Table
  module's settings showed no Table data section (no source picker, no grid), so the table looked empty and could not
  be edited. Found on Richmond County Baseball Club's commitments table (261 rows). Beaver Builder 2.12's Design System
  script hides the settings section with the id `data`, which was this module's section. The section is now
  `ds_table_data`. Nothing was lost: fields save under their own names, so every saved table opens with its rows.
- `tests/bb-section-id-collision-test.php`: no module may register a section keyed `data` (fails without the fix).

---

## [1.24.2] - 2026-12-11
PATCH: the processing fee gets its own line under the price.

### Changed
- **The price, the processing fee and the price tier each sit on their own line.** In a narrow Price column
  "$259 +3% Processing Fee" wrapped and pushed the amount off its line, so the cell read "+3% Processing Fee / Late
  pricing" with the price hard to find. Now: "$259", then "+3% Processing Fee", then "Late pricing", in the table, the
  phone cards and the Cards layout. On phone cards the three lines line up on the right edge, as the other values do.

---

## [1.24.1] - 2026-12-11
PATCH: a phone menu link to a section of the page you are on closes the menu.

### Fixed
- **Phone menu links to a section of the same page looked dead.** On absolutevb.com the AVC North links (AVC North
  Programs, Facility, 2026-27 teams, North staff) point at sections of /avc-north/. From another page they worked; on
  /avc-north/ itself the page scrolled behind the menu and the menu stayed open, so a tap looked like it did nothing
  (partner screen recording, 2026-12-10). The menu now closes and the page shows the section, in every phone layout
  (drill-down, accordion, off-canvas). Links to other pages, rows that open a submenu and new-tab clicks behave as
  before. Nothing to resave: pages pick it up once their cache clears.
- `tests/ds-menu-same-page-anchor-test.php` (11 checks, plus 8 URL cases when node is installed).

---

## [1.24.0] - 2026-12-11
MINOR: LeagueApps Programs show early bird, regular and late pricing, the processing fee, and the rest of the hosted
widget's columns.

### Added
- **Early bird / regular / late pricing.** LeagueApps' own widget showed "$219.00 +3% Processing Fee, Regular
  Pricing, 4 days left" for Core 5 Flag Football; the Programs block showed one flat fee. The feed carries every tier
  when a program has them (early, regular and late fee, the date each starts, and the percentage processing fee), so
  the Price cell now shows today's price, the processing fee, which price it is and the days until the next one.
  Core 5 on 2026-12-11: "$219 +3% Processing Fee / Regular pricing, 4 days left", the same as their widget. The price
  moves on by itself on the day it changes, also on a cached page. A program with no tiers looks as before. New
  settings under What to show: Price tiers (today's price only, or with the tier and days left) and Processing fee
  (show or hide). A Price set in Field mapping wins and hides the tier line.
- **The hosted widget's other columns.** Registration End Date (Core 5's widget used it; a close at 00:00 Eastern
  shows the day before, 01/24/2027, as the widget does), Time, Age, Player / Free Agent / Team Spots Left, Max
  Players / Free Agents / Teams, Team Price, Team Player Price, Program Code, and Site (also a filter). A partner moving
  off the hosted widget now finds every column it offered except Logo, which arrives with the Programs List layout.
- `tests/programs-price-tiers-test.php` (31 checks with Core 5's own fees and dates; passes in UTC, New York, Los
  Angeles, Honolulu and Manila).

---

## [1.23.2] - 2026-12-08
PATCH: the Team Detail photo's alt is the alt text saved on the image.

### Fixed
- **Team photos read only the team's name to screen readers.** The LeagueApps Team Detail block printed the team's
  title as the photo's alt and ignored the alt text saved on the image in the Media Library, with no setting to change
  it (issue #368). On bakesbaseball.com the 7U photo read "7U" where its Media Library alt describes the players under
  the Brewed to Win sign; 8U and 14U the same. The photo now uses the image's own alt text, and the team's title only
  when the image has none. Nothing to resave: pages show it once their cache clears.
- `tests/team-detail-photo-alt-test.php` (6 checks on the rendered photo; 3 fail without the fix).

---

## [1.23.1] - 2026-12-05
PATCH: LeagueApps Programs show a club team's per-player fee, not the team entry fee.

### Fixed
- **Club teams showed the team fee as their price.** The Price column takes the first fee LeagueApps has, and the
  team fee came first. On a club team the team fee is what a coach pays to enter the whole team, so Green Warriors
  Soccer's U12 Pre-Nal showed $665 and U12 EDP White $750, where LeagueApps' own widget had shown the free agent fee
  ($750 and $3,300). Club teams now read the free agent fee, then the player fee, then the individual fee, with the
  team fee last (still shown when it is the only fee). Leagues, tournaments, camps, clinics, classes and events keep
  the old order, because there whole teams register. Pages pick this up at their next feed refresh.
- `tests/programs-clubteam-price-test.php` (11 checks, Green Warriors' own fee values).

---

## [1.23.0] - 2026-12-03
MINOR: the LeagueApps Calendar keeps the last three months, so visitors can look back and every team stays in the
team menu.

### Added
- **Past months on the Calendar.** The back arrow now goes up to three months back (Supernova, Dec 2026: "I should be
  able to go back and see previous practices"). The page itself still carries this month onward only: a past month is
  asked for from the calendar-data route (`?month=YYYY-MM`) the first time a visitor steps back to it, so history adds
  nothing to the page's weight (Supernova's November is about 10 KB, loaded on demand). The month shows "Loading..."
  while it arrives. Program dates stay this month onward; past months show real schedules. The number of months is the
  `ds_calendar_history_months` filter (0 to 12, 0 = as before).

### Fixed
- **A team with no practice left this month vanished from the team menu** ("13 Allstars does not appear in the drop
  down"). Items that ended before this month were dropped before the team list was built; the list now comes from the
  whole kept window, so a team between practices stays pickable.
- **"TBD" in the team menu.** A game whose opponent is not set yet put "TBD" in the list of teams; TBD, TBA and BYE are
  no longer teams to pick (the games still show).
- `tests/calendar-history-test.php` (19 checks); `tests/calendar-fresh-data-test.php` follows the new `from`, `hist`
  and `month` fields. Cached calendars rebuild once (shape 3).

---

## [1.22.3] - 2026-12-01
PATCH: the Calendar shows the last day of a multi-day all-day entry.

### Fixed
- **Multi-day all-day entries ended one day early** (issue #359). LeagueApps ends an all-day entry at midnight of its
  last day, not the day after, and the Calendar read that midnight as "up to, not including". Okanagan Hockey
  Colorado's 16U "Sioux Falls Power Games" (Fri 11 to Sun 13 Dec on the LeagueApps schedule) showed on the 11th and
  12th only, and the team's five other multi-day entries (AHS Finals Week, Winter Break, Chicago Mission, State
  Playoffs, Districts) each lost their last day. An entry now covers its start day through its end day. Entries that
  end at 23:59 of the last day, single all-day days and timed entries cover the same days as before. The Subscribe
  feed and Add to calendar use the same days. Calendars pick this up at their next hourly refresh.
- `tests/calendar-allday-span-test.php` (20 checks on OHC's real LeagueApps data, 12 fail on 1.22.0); the Rock N
  Rumble check in `tests/calendar-feed-test.php` now also pins the end day.

---

## [1.22.2] - 2026-12-01
PATCH: a calendar set to one team shows that team's own times.

### Fixed
- **LeagueApps Calendar, "Only the teams I pick"** (#360). A practice several teams share is one entry, and on a
  one-team calendar it kept every team's times: on Okanagan Colorado's 16U page 51 of 97 entries read "Times vary by
  team" and "3 teams", Dec 1 listed Strength and Conditioning (3:50 PM for 16U) above Practice (2:30 PM) because the
  order came from 14U's 2:15 PM, and the Subscribe feed sent those entries as all day. Each entry now keeps only the
  picked teams, with their own time, in their time order, in the month, the list, Coming up, the pop-up and the feed.
  Calendars that show every team, with or without the dropdown, are unchanged.

---

## [1.22.1] - 2026-12-01
PATCH: Programs list hockey's "O" age groups in age order.

### Fixed
- **"O" age groups sorted last** (LeagueApps Programs, "main program then sub-programs"). On okanagancolorado.hockey the
  sub-programs read 14U, 16U, 18U, 13O, 15O: the age sorter read "14U" and "U14" but not "13O", so every O group ranked
  as "no age" and went to the end. They now sort by their number: 13O, 14U, 15O, 16U, 18U. A label the sorter already
  read keeps its place, so tables with only U groups (or grades, or a leading number) list exactly as before. The Age
  Group filter and the Age Group column sort use the same rank. Issue #361.

---

## [1.22.0] - 2026-11-26
MINOR: the LeagueApps Programs module can hide programs that have already ended.

### Added
- **Hide programs that have already ended** (LeagueApps Programs > Scope). LeagueApps keeps an old program LIVE, and
  often OPEN, until someone archives it, so a page moved from the hosted listing widget to this module could list
  seasons from years ago: Lou Fusz Lacrosse (site 18153) still had 17 programs from 2017-2019 live (Zendesk #475146).
  With the setting on, a program is left out once its end date is more than a day past; the day of grace keeps it
  listed through its last day in every time zone. A program with no end date is never hidden. Default is No, so
  existing modules list exactly what they list today.

---

## [1.21.0] - 2026-11-25
MINOR: Design Shop HQ can update plugins and the Beaver Builder theme on the sites that need them.

### Added
- **Plugin and theme fixes from HQ** (`features/class-ds-hq-plugins.php`). Built after Nested Pages 3.3.5 broke the
  Pages screen on 50 fleet sites (24 Nov) and the fix had to go out site by site. HQ (Tripwire > Plugin updates) can now
  send "update this plugin to this version" to the sites that run an older one. Two sources, each checked on the site:
  - **wordpress.org plugins**: the installed copy must match wordpress.org's published checksums (so a custom plugin
    that shares a name is never replaced), and every file of the new version is checked against wordpress.org before
    anything is installed.
  - **Premium plugins and the Beaver Builder theme from HQ's Plugin Store**: installed only when the release key, which
    never lives on HQ, signed that exact package. The signing job compares every file with the blueprint first.
  Installs run from cron through WordPress's own updater, with its backup and crash rollback; a theme gets its own
  backup copy and crash check, and is put back when the site stops loading. HQ can never name a download address of its
  own choosing, a plugin the site does not have, or an older version. Check-ins now list installed plugins and themes.
  Off switch on a site: `define( 'DS_HQ_PLUGINS_DISABLED', true )`.

### Fixed
- **Toolkit updates stuck on "WordPress is running its own automatic updates".** An update lock left behind more than an
  hour ago that the object cache hides made WordPress report busy forever (9 WP Engine sites in the 1.20.2 rollout, locks
  up to 4.6 days old). Such a lock is now cleared before an update; a lock younger than an hour is left alone.

---

## [1.20.3] - 2026-11-23
PATCH: the Calendar's Subscribe feed and Add to calendar use the club's time zone.

### Fixed
- **Subscribed calendars showed events hours off outside the Eastern time zone.** LeagueApps times are the club's own
  local times and the calendar shows them correctly, but the Subscribe feed and the pop-up's Add to calendar turned
  them into real moments as if they were Eastern, so a noon practice in Los Angeles arrived in Google Calendar at
  9 AM. Both now use the site's time zone (Settings > General > Timezone) when it is set to a city, such as
  Los Angeles. Sites that never set one keep Eastern, as before. Supernova (Zendesk #471462).

---

## [1.20.2] - 2026-11-21
PATCH: LeagueApps listings and the Calendar reach visitors through a long page cache.

### Fixed
- **"Refresh LeagueApps listings" now reaches visitors.** The Programs listings and the Calendar are part of the page
  HTML, so the refresh (admin bar, and **Refresh all sites now** on the LeagueApps settings page) only reached logged-in
  editors: visitors kept WP Engine's cached page, 12 hours on sites with the speed kit. The refresh now also clears the
  page cache (page cache only, never the object cache, which holds logins). Still one press a minute, site-wide.
  Zay, 2026-11-21: "does it bypass wpengines cache"; it did not.
- **The Calendar shows a newer schedule than the cached page.** Each page now carries when its schedule was read from
  LeagueApps. When that copy is older than an hour (the calendar's own refresh time), the calendar asks the new
  read-only route `GET /wp-json/ds-toolkit/v1/calendar-data/<post>/<node>` and redraws with the newer schedule, unless
  the visitor has already started using it. The route serves the same cached schedule as the page, so it adds no
  LeagueApps requests, and it is cached for 5 minutes. Before, a schedule change could take up to the whole page cache
  time (12 hours) to show.
- `tests/programs-manual-refresh-purge-test.php` (12 checks) and `tests/calendar-fresh-data-test.php` (27 checks; the
  browser checks run `frontend.js` under node). Both fail on 1.20.1.

---

## [1.20.1] - 2026-11-21
PATCH: the LeagueApps Calendar pop-up showed another day's times for some teams.

### Fixed
- **Calendar pop-up times.** Two days in a row of the same event at the same place (Supernova's "practice" on Sunday
  22 Nov and Monday 23 Nov) were joined into one entry, and each team kept the time of the first day it appeared. So
  Monday's pop-up listed 14 Allstars, 14 Gold, 15 Allstars and 15 Gold at Sunday's 12 PM to 2 PM instead of 7 PM to 9 PM
  and 5 PM to 7 PM, under "All days". Days now join only when every day has the same times (the event's own time and each
  team's), so a weekend tournament still reads "Oct 17-18" and two different practice days stay apart. The same rule
  applies to the "Coming up" rail, the list view and the Subscribe (.ics) feed, which had merged Sunday 29 + Monday
  30 Nov under Sunday's teams. A joined entry opened from its second day now shows the whole date range, and a joined
  entry whose times differ by team says "Times vary by team" instead of "All days".
- `tests/calendar-span-times-test.php` (21 checks, Supernova's real 15/16, 22/23 and 29/30 Nov events plus a weekend
  tournament and a two-day camp that must still join). The pop-up checks run `frontend.js` under node.

---

## [1.20.0] - 2026-11-19
MINOR: the Hero Banner can use **site layouts**, extra Hero Styles that live in the site's theme instead of the plugin.

### Added
- **Site layouts for the Hero Banner.** Drop `<slug>.php` (plus an optional `<slug>.json` of settings, `<slug>.css` and
  `<slug>.js`) into `<child theme>/ds-layouts/ds-hero/` and **Hero Style** offers **Site: <Layout Name>**. Picking it
  shows only the Hero sections the file's `Uses:` line names (default Text, SEO Tags, Buttons, Background, Spacing), hides
  the fields its `Hide:` line names, and adds the layout's own settings from the JSON, so the options below the style
  adapt like the built-in styles do and the partner still edits everything in the block. The layout's CSS and JS load only
  on pages that use it. Templates get the Hero's pieces ready-made (`$module->part( 'background' | 'heading' | 'buttons'
  | ... )`, `$module->photo_urls()`), so a layout writes only its own markup. Until now a site-only hero meant hooks
  hand-written into functions.php (team91national "Numeral Window", 2026-11-11). Alipio 2026-11-19: "update the
  leagueapps hero banner module to have custom template and it will adapt in options below".
- Safety: layout files come from the server only; a missing file or one that throws renders **Style 1: Classic** (an
  administrator sees an HTML comment naming the error), so a theme switch or a typo never blanks a page. Only plain
  content and design field types pass from the JSON (no code fields), and layout values are stored as
  `sl_<slug>__<name>`, so they never collide with the Hero's own settings.
- Guide: `docs/SITE-LAYOUTS.md`; worked example (Split Photo): `docs/site-layouts/ds-hero/`. The registry
  (`includes/class-ds-site-layouts.php`) is block-agnostic, ready for Marquee, Post Loop and CTA.
- `tests/site-layouts-test.php` (27 checks): discovery (child theme before parent, bad file names skipped), header,
  JSON field filter, namespaced names, form extension, fallback on a missing or failing layout. Saved heroes render
  exactly as before: no existing setting, option or default changed.

---

## [1.19.2] - 2026-11-17
PATCH: the Programs block says Men and Women on adult programs instead of Boys and Girls.

### Fixed
- **Adult programs read Men / Women.** LeagueApps' Gender (MALE / FEMALE) was always worded for youth, so an adult
  league site showed Boys and Girls in the Gender column, filter and cards: 35 of 87 rows on districtsoccer.org, where
  every program is adult. A program whose Youth / Adult is Adult (its own, or its main program's when blank) now reads
  Men or Women; youth programs, and programs with no Youth / Adult set, still read Boys and Girls; Coed is unchanged.
  The Programs tab Gender scope still matches on LeagueApps' codes, so saved pages list the same programs. A Gender code
  LeagueApps adds later shows in words rather than blank, as Registration status does since 1.19.1.
  `tests/programs-gender-labels-test.php` (15 checks, 6 fail on 1.19.1).

---

## [1.19.1] - 2026-11-17
PATCH: the Programs block's Registration status column shows every status LeagueApps sends, such as Limited Spots, instead of a blank cell.

### Fixed
- **Registration status no longer blank on Limited Spots and the "accepting ... only" programs.** LeagueApps sends
  `LIMITED` and `ONLY_TEAM_PLAYERS_AND_FA` (new teams full, players and free agents still welcome) in
  `registrationStatus`. The module only knew Open, Opens Soon, Sold Out, Closed, Waitlist and Cancelled, so every other
  status showed an empty cell: 29 of 45 rows on districtsoccer.org/play/leagues/ the day its winter leagues opened
  (2026-11-17). The block now uses the full list LeagueApps' own listing widget labels, in its wording: Limited Spots,
  Accepting Free Agents Only (and the male / female versions), Accepting Team Captains Only, Accepting Team Players
  Only, Accepting Team Players and Free Agents Only; Waitlist now reads Accepting Waitlist, as on LeagueApps.
  `REGISTRATION_CLOSED` counts as Closed, and a status LeagueApps adds later shows in words rather than blank. Register
  buttons are unchanged: only Sold Out and Cancelled turn them off. `tests/programs-registration-status-test.php`
  (25 checks, 12 fail on 1.19.0).

---

## [1.19.0] - 2026-11-17
MINOR: on WP Engine, a failed login CAPTCHA shows its own message again instead of "There has been a critical error on this website".

### Fixed
- **No critical error when a login CAPTCHA fails on WP Engine.** WP Engine's platform plugin refreshes the user on every
  login attempt (`wpe_refresh_user()` on `wp_authenticate_user`) and turns a refused login into `false`. When Defender's
  CAPTCHA (Turnstile or reCAPTCHA) had already refused it, for example an expired check or Log In pressed before the check
  finished, WordPress then crashed in `wp_check_password()` and the partner saw the critical error page
  (thestjamescamps.com, 2026-11-17). Only a real username reached it, so partners hit it and bots did not. New
  compatibility patch (Features tab, on by default, inert off WP Engine): when the login is already refused, WP Engine's
  refresh is skipped for that request and the CAPTCHA message shows. Logins that pass are untouched.
  `tests/wpe-login-error-fix-test.php` (6 checks, the first one proves the bug without the patch).

---

## [1.18.2] - 2026-11-12
PATCH: the Post Loop's Tournament layout can show an excerpt, and entries without an Event Date follow the Query tab's order.

### Changed
- **Tournament cards: Excerpt (Show / Hide, default Hide).** Under the details on Event Card, Classic and List: the
  entry's Excerpt, or the start of its content, trimmed to Excerpt Length (18 words by default), in the body colour
  with its own colour field. Asked for on lovellhockey.com, where the old Rockland grid showed one.
- **Entries with no Event Date follow the Query tab's Order By / Order** (programs, clinics). They used to come out
  newest first whatever the page said. Dated events still sort by Event Date and past ones stay hidden.
- The Tournament Cards help now says Number of Posts blank shows 6 (a programs page with more needs a number).

---

## [1.18.1] - 2026-11-12
PATCH: Save Changes on the Features tab did nothing on sites whose Tripwire alert email lists two addresses.

### Fixed
- **Save Changes works again with an alert list.** The 1.18.0 Alert email box was a single-address box, so a saved list
  such as `design@leagueapps.com,agabriel@leagueapps.com` failed the browser's check and stopped the save. The box sits
  in Tripwire's closed Advanced fold, so the browser could not point at it and the button looked dead
  (lvlelitetravel.com). The box now takes addresses separated by commas, and saving cleans each one on its own,
  drops a bad one and keeps the rest.
- **A refused value is shown, never hidden.** If the browser refuses any box (a number out of range, a broken address)
  and that box is in a closed group, a closed Advanced fold or a card the filter hid, the page now opens the way to it,
  scrolls to it and shows the browser's message.
- **A single-address box no longer saves a mangled list.** `sanitize_email()` turned `a@x.com,b@x.com` into one
  address that still passed `is_email()`; an address is now taken only as typed.

---

## [1.18.0] - 2026-11-12
MINOR: a redesigned settings screen (four tabs, a toolbar, a status panel, LeagueApps site cards) and the 2026-11 architecture audit: one feature schema, server-side validation, a clean deactivate and uninstall, quieter HQ check-ins, Programs that keep showing during a LeagueApps outage, Large breakpoint values that apply, and the big files split. Pages render the same: on four live test sites (WP Engine DSPS 4, 5, 7 and one Flywheel site) 86 pages matched their status, visible text and DS modules before and after.

### Settings screen
- **Four tabs: Features, LeagueApps, Custom Code, MCP.** General is gone (its copyright text is now a field on the `[ds_copyright] Shortcode` card under Developer), Global CSS and Global JS are one Custom Code tab with two sub-tabs, and the Logo Finder lives under Media only. Old bookmarks (`tab=general`, `tab=global-css`, `tab=global-js`, `tab=logos`) land on the new place.
- **Features tab:** a toolbar (search, All / On / Off / Changed chips with counts, jump links per group), a sticky save bar with a live count of unsaved changes, a Discard button and a leave warning, a "Changed, not saved" tag on each edited card, and a right-hand Status panel (Tripwire daily run, hourly scan, remote lists, last alert mail, last update check, Bot Shield cache, HQ link) with what changed and facts about the site. Modules are a grid of tiles with one All modules switch.
- **Every switch is a real checkbox** (role switch, a name, a focus ring) and works from the keyboard. Grey card text is darker (7.6:1).
- **Every card is a name, a scope chip and one sentence**, with detail behind More. The nine settings that had no control now have one (Tripwire and its alert email, Bot Shield stats endpoint and origin, Social Sharing Card, Page Banner Sync, Builder Defaults, Admin Bar Links, Global Heading Font Loader).
- **LeagueApps tab: one card per site** (label, site ID, private key masked with a Show button, Programs feed state and Roster key state), Add site and Remove, and the fetch activity of the last 24 hours as bars.
- Admin notices ("Settings saved.") sit under the DS Toolkit header instead of inside it. The accent follows the WordPress admin colour scheme. No inline styles left in any settings view.
- Saving validates every setting on the server by type and range; a value that cannot be used keeps the saved one.

### Changed (visible to partners or the team)
- **LeagueApps Programs keeps showing during an outage.** An expired list is shown at once and refreshed in the background (WP-Cron); a copy older than an hour is never shown unchecked; a manual refresh or a settings save still fetches at once. With LeagueApps down and no copy at all, the block says "Programs are temporarily unavailable. Please check back shortly." (editable: Message when LeagueApps cannot be reached) instead of "No programs are open right now", and that page is not cached.
- **Large breakpoint values now apply.** Every responsive setting of every module reads the value typed at each breakpoint, Large included. A Large value typed in the past starts to show. Page Banner heights (Large and phone), Table image size (Large and tablet) and Team Detail section gap (Large and tablet) also read the breakpoints they skipped. With no new value typed, the CSS of every module is byte-identical to 1.17.4.
- **Tripwire pre-launch addresses** now include `*.wpengine.com` and `*.flywheelstaging.com`: alerts there are recorded for HQ and not mailed. The updater no longer treats `*.dev` as a developer machine. Hide FL Assistant honours a `DS_TOOLKIT_ADMIN_DOMAIN` override.
- **HQ reporting is its own feature.** A site with Tripwire off but HQ reporting on starts checking in. The daily run is spread over 90 minutes per site, check-ins carry a little jitter, and a failed check-in backs off (5, 10, 20 minutes, up to 6 hours).
- CTA styles 5, 6 and 7 get a Header Colours section. Builder labels say "Colour". The Post Loop empty-state hints point to the right tab.

### Fixed
- The LeagueApps Roster team picker was always empty in the builder.
- MCP: the two bulk post tools were offered with every tool group off.
- On phones the MCP config fields sit under their labels, and the generated Claude config is readable again.
- The Nested Pages toggle shows on blueprint 5 sites. A settings card no longer prints outside its group.

### Faster and safer
- Bot Shield starts first, and checks a search-engine crawler's reverse DNS in small rations before refusing anything.
- Builder pickers only query the database while the builder is open (home page of the demo site: 202 to 163 queries).
- Beaver Builder's cached module CSS is cleared on a toolkit update only when the module code changed.
- Tripwire runs inside a lock and a time budget, saves its scan cursor straight away, and records what each run cost.
- Deactivating stops every scheduled job and removes the Origin Guard file (reactivating restores them); uninstalling removes the toolkit's options, jobs and caches and keeps the Partner role and Theme Setting design values.
- MCP keeps a log of the last 100 write calls (who, tool, target, done or refused; never the values), shown on the MCP tab.

### Removed
- The deprecated LeagueApps Schedule block (deprecated in 1.10.44). Its old refresh job is still cleared.

### Internal
- One feature schema (`includes/class-ds-features.php`) drives loading, defaults, validation and the settings cards; same 51 features, load order and defaults as 1.17.4. A generic module loader replaces 14 empty feature classes.
- New shared pieces: `DS_Env` (one place for HQ, repository and host rules), `DS_Lock`, `DS_Data_Client`, `DS_Status`, `DS_Toolkit_Lifecycle`, `DS_MCP_Tools`, builder field helpers and a responsive CSS emitter in `DS_Module_UI`.
- Large files split into traits with every method proven unchanged: MCP server, Post Loop, Hero, CTA, Theme Setting, Bot Shield, Tripwire.
- `tests/` and `docs/` are no longer shipped in the release zip. `tests/run.sh` runs lint and the whole suite.

---

## [1.17.4] - 2026-11-10
PATCH: unticking "This league will be visible to the public" on a grouped program in LeagueApps now hides its divisions too (#340), and the form submit button follows the Global Styles button colours (#339).

### Fixed
- **LeagueApps Programs: a private main program hides its sub-programs** (District Soccer, 2026-11-09: the partner unticked "visible to the public" on "2027 Winter - 7s", the league disappeared but every division under it kept listing on /play/leagues/). LeagueApps keeps that box per program, so a division stays Public when its league is hidden, and the plain feed simply leaves the private league out. The module now asks for `/programs/current?includePrivate=true`, then drops every program that is not Public and every sub-program of one, before anything is cached: no module and no cache ever holds a private row. A sub-program whose main program is missing for any other reason still lists as itself, as before.
- The same rule reaches the LeagueApps Calendar and the deprecated Schedule block, which read the same feed.
- Still one request per site. If LeagueApps ever answers the parameter with a 400, the plain feed is fetched instead and the module behaves exactly as 1.17.3.
- Checked on six LeagueApps sites (District Soccer and five on designshopdemo/dslaunchpad7): the public programs in the private-aware feed are exactly the plain feed on every one, so nothing listed today disappears except the divisions of hidden leagues (5 on District Soccer: the private "2026 Fall - Federal Triangles SC Programs" and "2026 District Soccer Pickup Cup").
- Changes show within the usual 10-minute feed cache.
- `tests/programs-feed-test.php`: 10 new checks (all three grouping modes, raw(), nothing private cached, the 400 fallback).
- **Form style: the submit button follows the Beaver Builder Global Styles button colours** (#339). The Theme Setting form style printed the Forminator submit text as white whatever the Button colour, so a light Button colour made it unreadable (apexlacrosse, lime `#88ff34`: 1.28:1). Its text and background, and the hover/focus state, now read BB's own `--fl-global-button-color` / `--fl-global-button-background` / `--fl-global-button-hover-*` variables, with the old values as the fallback when BB has none. Same fix as the never-merged #275, rebuilt on current main. No `!important`, so the BB button settings keep control.

---

## [1.17.3] - 2026-11-09
PATCH: LeagueApps Roster photo files are named with opaque UUIDs, so no public file name can be traced back to a LeagueApps user id.

### Security
- **LeagueApps Roster: photo file names no longer encode a user id** (VP Engineering, after InfoSec: never expose sequential, enumerable user ids; use UUIDs). LeagueApps' photo address holds the person's numeric user id (`profile-<id>-s3.jpg`; 8 digits on all 1,094 photos on HQ). 1.10.41-1.17.2 named each saved photo with a plain SHA-256 of that address, so anyone could hash every id in range and match a file in `uploads/ds-la-roster/<site>/` to a LeagueApps user. Files are now named with an HMAC-SHA256 of the address under a random secret made once per install (option `ds_la_roster_photo_key`, not autoloaded), shaped as an RFC 9562 version 8 UUID. Still stable per address, so a photo is never downloaded twice, and the same person gets a different name on each site.
- Existing photos are copied to their new name by the background job with no request to LeagueApps; pages keep showing the old file until then, the old file stays two days for cached pages, then it is deleted. A photo LeagueApps did not have keeps that answer and its date.
- Checked: no other output of the Roster block carries an id. The page HTML has names, positions, grad years, heights and the local photo URL only; registration ids stay in the server-side store; the block has no REST or AJAX endpoint.
- `tests/roster-photos-test.php` now 53 checks (14 new: UUID shape, stable, not reversible, per install, damaged secret, migration without requests, grace period).

---

## [1.17.2] - 2026-11-07
PATCH: on tablets the LeagueApps Programs table now shows as cards side by side instead of a table you have to scroll; dark tables keep their colour as cards.

### Fixed
- **LeagueApps Programs: cards on tablets, not only phones.** A full LeagueApps table needs roughly 1000-1100px, so on every tablet it was wider than its box (1.17.1 made it scroll there instead of being cut off). Up to the site's Beaver Builder tablet breakpoint (992px by default) the table now becomes the same labelled cards phones get: one per row on phones, side by side on tablets (two on a portrait iPad), with the Register buttons lined up along each row and Sort by in the filter bar. Every column the partner chose is kept, as a labelled line. Wider than the breakpoint the table shows as before, and still scrolls inside its box if it does not fit. A fixed breakpoint, so the layout never changes while a visitor filters, sorts or pages, and nothing flashes on load. On designshopdemo: cards 320-992px (two side by side from 800px), table from 993px; nothing on the page wider than the screen at any width from 320 to 1920px or at 22px text.
- **A dark table no longer turns into white or see-through cards with white text.** The cards take the Card background field, else the row or table background the editor set, else the preset's card colour. Even and odd cards now share that colour.
- The card rules scope every selector in a list to the block (one of them reached every Programs table on the page). The Style tab's "Phone cards" section is now "Phone and tablet cards" and says where it applies.
- `tests/programs-table-scroll-test.php` now 45 checks.

---

## [1.17.1] - 2026-11-07
PATCH: the LeagueApps Programs table scrolls sideways inside its box on tablets instead of being cut off, and never widens the page.

### Fixed
- **LeagueApps Programs: on tablets the table was cut off with no way to reach the Register column** (Zay, 2026-11-07, ethosvolleyball /register/: "Table breaks the page when page width is smaller within tablet width"). The Style tab's table corner radius also wrote `overflow:hidden` on the table's scroll box, which cancelled its sideways scroll. Every table with a radius was clipped wherever it was wider than its box: between the phone breakpoint and about 1100px on a full LeagueApps table. The Modern preset (the default for every new block) sets a radius, so every new block had it. Measured: ethosvolleyball 856px table in a 594-818px box at 800-1024px; designshopdemo's Programs Gender demo 770px in 638-738px at 800-900px. The radius no longer touches overflow: the scrolling box clips the rows to the rounded corners on its own.
- **LeagueApps Programs: the whole page scrolled sideways at 800-900px.** The visually hidden "Register" column heading is absolutely positioned, and the scroll box was not, so it escaped the clip and stretched the page to 946px (ethosvolleyball) and 849px (designshopdemo). The scroll box now contains it.
- **LeagueApps Programs: a table that scrolls now shows it.** macOS, iOS and iPadOS hide scrollbars until you scroll, so a wide table just looked cut off. A soft shadow now marks the edge that has more (right at first, both sides mid-way, left at the end), shown only while the table is wider than its box, and a slim scrollbar stays visible in Chrome, Safari and Edge. While it scrolls, the box is a named region a keyboard can focus and scroll with the arrow keys. A trackpad swipe at the end of the table no longer goes Back a page.
- **LeagueApps Programs: phone cards.** "View schedule" and "View standings" sat side by side on one line and ran 13px past the card on a 320px phone (ethosvolleyball); they now wrap. A long unbroken value (an email, a URL) breaks instead of widening the card, in the table's phone cards and in the Cards layout.
- **LeagueApps Programs: large text.** With a big theme font or browser text zoom, the filter dropdowns now widen ("All Age Groups" was cut off at 24px) and the table simply scrolls further. Text up to about 17.5px renders exactly as before: measured field widths on designshopdemo are identical at 834, 1024, 1280 and 1440px.
- **In-season links:** "View schedule" and "View standings" in the table sit 4px apart instead of 2px, so their tap targets meet the WCAG 2.5.8 spacing (centres 22px apart before, 24px now).
- The block can shrink inside a flex row or grid cell (a Box module), so a wide table scrolls there too instead of stretching its column.
- `tests/programs-table-scroll-test.php` (36 checks; 29 fail on 1.17.0): no preset or radius ever clips the scroll box, the box contains its children and shows that it scrolls, phone cards cannot run past the card, the filter fields scale with text, and the frame markup and JS are in place. Checked in a browser on ethosvolleyball and the designshopdemo Gender demo at 320 to 1440px and at 20-24px text, with 1.17.1's CSS, markup and JS applied to the live pages: the page never scrolls sideways, every table scrolls inside its box, and wherever it fits nothing changes.

---

## [1.17.0] - 2026-11-06
MINOR: LeagueApps Programs can list one gender, co-ed programs show as Coed, and "Clear filters" and the pager are readable again.

### Added
- **LeagueApps Programs: Programs > What to show > Gender** (Zay, 2026-11-04: "Use case for the reg widget. Gender needs to be in the 'what to show'"). Tick Boys, Girls and/or Coed and the block lists only those programs, the way a hosted registration widget can be set to one gender. Nothing ticked lists every program, which is what every block already on a page keeps. It reads the Gender the club set on each program in LeagueApps, so a girls page no longer depends on the club typing "Girls" into Experience Level. Coed also lists programs with no gender set (open to everyone); a girls page that should show the coed programs too ticks Girls and Coed. A main program listed on its own, or above its sub-programs, matches when any of its sub-programs does: a tournament stored as "Any" with girls and boys divisions still lists on a girls page, and with sub-programs shown, its boys divisions drop out under it.
- `tests/programs-gender-scope-test.php` (28 checks, mutation-checked: counting a program with no gender as Coed, a main program's divisions, the `CO_ED` spelling, a blank division taking its main program's gender and the filter line in `rows()` each fail it when removed). Also run read-only against Core 5 Flag Football's live feed (42 listed programs): Girls lists 16, Coed 26, Girls and Coed all 42.

### Fixed
- **LeagueApps Programs: co-ed programs showed no Gender.** LeagueApps sends co-ed as `CO_ED` as well as `ANY`, and only `ANY` was mapped, so a `CO_ED` program's Gender cell was blank and the visitor Gender filter offered no Coed choice for it (Core 5 Flag Football: 26 of its 51 programs). Both spellings now read as Coed, so those cells now say Coed and the filter gains the Coed option.
- **A sub-program with no gender of its own now takes its main program's**, like every other field already did. None was found on Salt City's 267 or Lamorinda's 12 programs (every division there carries its own), so no listing on those sites changes.
- **LeagueApps Programs: "Clear filters" was white on the filter bar, and the pager ignored its Style colours.** Beaver Builder's Global Styles button rule (`.fl-page .fl-builder-content button:not(.fl-content-ui-button)`, heavier than the module's resets and its per-node colours) painted every button in the module. On a site whose global button text is white (designshopdemo), "Clear filters" rendered white on the light grey bar, even with the block's Label colour set; every pager button was white on the brand green (3.53:1, under the 4.5:1 minimum) and the current page looked like the rest. The Clear link, the sort headings and the pager buttons now carry `fl-content-ui-button`, Beaver Builder's own opt-out, as the Calendar, Roster and Schedule modules already do. Clear takes the Label colour (or the bar's text colour), and the pager shows its designed look: outlined pages, the current page filled, and Page button colours from the Style tab apply. The sort headings looked right already and are unchanged. Measured on designshopdemo with the class added in the browser: Clear `rgb(255,255,255)` -> `rgb(20,20,20)`, pages white-on-green -> dark outlined, current page white on `#047225`.
- `tests/programs-button-optout-test.php` (5 checks; 4 fail on 1.15.1): every `<button>` the module prints, including the ones the pager builds in JavaScript, carries the opt-out.

---

## [1.16.1] - 2026-11-06
PATCH: CTA Style 7 (Program Pathway) takes up to 6 columns. Saved modules render the same.

### Fixed
- **A 5th program card no longer drops to a new line.** Program Pathway's Columns slider stopped at 4 and the CSS clamped any higher value back to 4, so adding a fifth program always wrapped it under the others and raising Columns did nothing (Rise Volleyball Club, ClickUp 868mpd9uf). Columns now goes to 6 on desktop, tablet and phone, like the other CTA styles.
- **Titles step down above 4 columns.** The title size is now `clamp(1.5rem, 10rem / columns, 2.5rem)`: 2.5rem at 1-4 columns (unchanged), 2rem at 5, about 1.67rem at 6, so a long name does not break mid-word in a narrow card. A Title typography size set on the module still wins.

### Unchanged
- A Style 7 module saved at 4 columns or fewer renders exactly as on 1.16.0 (same column count, same 2.5rem titles). One saved above 4 (it showed 4) now shows its saved count.

## [1.16.0] - 2026-11-06
MINOR: coach and staff photos can show as a small circle. Nothing changes on a page until someone picks it.

### Added
- **Photo Style: Small circle, on the Post Loop (Staff: Cards) and on Team Detail's coaches.** Partners often send coach headshots of about 190x250px. A full card shows them 260-350px wide, so on phones and retina screens they look three to five times blown up and blurry (Core Volleyball: all 25 of its coach photos). Small circle shows the photo as a round avatar (Circle Size, default 96px) above the name instead of filling the top of the card, so the same file stays sharp. Anyone without a photo gets their initials in the circle instead of the Social Card placeholder ("Stephen J. Fenton" -> SF). A faint 1px inner ring keeps a white-background photo round on a light card.
- **Post Loop, Staff: Cards.** New under Show Photo: Photo Style (Full card / Small circle), Circle Size, Circle Layout (Centred, circle above the name / Side by side, circle left of the name), Initials Background (blank = heading colour) and Initials Colour (blank = white). Circle Layout can differ per device: set Side by side on the phone size only to turn a long staff grid into a compact list on phones while desktop stays centred. Show Photo = No still wins (names only). Photo Ratio hides while Small circle is on.
- **Team Detail (team pages), Coach Photo section.** Photo Style and Circle Size. The circle sits inside the card body, so Text Alignment moves it too; Photo Placeholder Background colours the initials circle and Photo Grayscale applies to the circle.
- The circle loads the WordPress "medium" size (or "medium_large" above 110px), not "large".
- `DS_Card::initials()` shared helper.

### Unchanged
- **Every saved grid renders the same, byte for byte.** Both new options default to Full card. Proved on dslaunchpad7 (local copy): all 54 saved Post Loop nodes and both Team Detail nodes (published layouts, drafts, saved templates and Themer layouts, Team Detail rendered against real teams) produce identical HTML on 1.15.1 and 1.16.0; their CSS differs only by the new rules for classes no existing markup uses.
- `tests/staff-avatar-test.php` (46 checks, all pass; on 1.15.1 23 fail and the "unchanged" checks pass).

## [1.15.1] - 2026-11-03
PATCH: the plugin's author is LeagueApps Design Shop. Nothing else changes.

### Changed
- **Author is "LeagueApps Design Shop".** The plugin header (Plugins screen), the "By ..." line at the foot of the DS Toolkit admin pages and the README now name the team instead of a person. Plugin URI, Author URI and the admin GitHub link point to the Design-Shop-LeagueApps-Department organisation, where the repository lives (the old personal address only redirected there). No setting, module or behaviour changes.

## [1.15.0] - 2026-11-03
MINOR: Design Shop HQ can copy premium plugins from a blueprint by itself. Nothing changes on partner sites.

### Added
- **HQ's Plugin Store fetches new premium versions from the blueprint (`/wp-json/ds-toolkit/v1/hq-package`).** HQ keeps vetted zips of the premium plugins (Beaver Builder, Themer, UABB, ACF Pro, Ninja Tables Pro, Defender, WPMU DEV Dashboard, the Beaver Builder theme) for sites whose own licence download fails. Until now a person refreshed them from the Mac over SSH. HQ now asks the blueprint itself, weekly and on its "Fetch now" button, over the same signed HQ link as "Check in now": first the list of what the blueprint runs, then a zip of each newer plugin or theme. The blueprint signs both answers with its own link key, so HQ knows they came from it; HQ then checks the zip (one top folder, no secrets, no licence key, the behaviour scan) before storing it.
- **Answers on a blueprint only.** The route replies only on the WP Engine installs dslaunchpad5, dslaunchpad6 and dslaunchpad7, by install name. A partner site cloned from a blueprint carries the same code under its own install name, so it answers 404, even to HQ. It also answers 404 to any call HQ did not sign, to a signature older than 5 minutes, and to a signature made for another plugin, type or nonce. Slugs are folder names only (no path, no `..`), types are `plugin` or `theme`. The zip leaves out symlinks, `.git`, `node_modules`, logs and `.DS_Store`, is built fresh per call and deleted after it is sent. Off switch: `define( 'DS_HQ_PACKAGE_DISABLED', true );` or the HQ link's own setting.
- `tests/hq-package-test.php` (24 checks, mutation-checked: dropping the blueprint gate, the slug binding in the signature or the symlink rule each fails it).

---

## [1.14.1] - 2026-10-31
PATCH: a newly added CTA or Org Stats no longer shows empty boxes. Pages already built look the same, byte for byte.

### Fixed
- **CTA (Explore Cards and Bordered Tiles) and Org Stats skip a row with nothing in it.** Since 1.14.0 a new module starts with blank rows instead of Lorem, and those rows still rendered: a new CTA showed four empty cards, each an unnamed "#" link with an empty heading (an accessibility checker flags both), and a new Org Stats showed four empty stat boxes. A CTA card now renders when it has an image, an eyebrow, a title, a description, a number, a badge or a real link (Link Text alone does not count: it defaults to "Learn More" and names nothing without a link); a stat renders when it has a number, prefix, suffix, label or card image. With every row blank the editor shows the existing "Add cards / Add stats in the module settings" hint and the page shows nothing. Bento (Style 3) keeps every cell, because a blank cell can be a deliberate colour block in the grid.
- **Existing modules are untouched.** Proved on dslaunchpad7: all 30 saved CTA and Org Stats nodes (published layouts, drafts, saved templates and Themer layouts) render byte-identical on 1.14.0 and 1.14.1.
- `tests/blank-rows-hidden-test.php` (11 checks, mutation-checked: 9 fail on 1.14.0).

---

## [1.14.0] - 2026-10-31
MINOR: new defaults for newly added modules. Pages already built look the same, byte for byte.

### Changed
- **A module dropped onto a page no longer brings Lorem Ipsum with it.** Seven modules defaulted their text to placeholder copy, so every new Hero, CTA, Post Loop, Org Stats, Marquee, Pathway or Carousel rendered Lorem on the page until someone replaced every field, including fields a style does not show. QA kept finding it on built sites (QA rows B1/B10, code LOR): on 2026-10-31 dslaunchpad7 carried it in 12 saved templates and both Themer base layouts, so every partner site cloned from it started with it. Text fields now default to empty, which reads as "fill me in" in the editor and renders nothing: Hero eyebrow, headline, subtext, second button and the three stat pairs (the stats row now starts hidden); CTA heading and right-side label; Post Loop heading; Org Stats eyebrow and heading; Marquee label; and the starter rows of the CTA cards, Org Stats stats, Marquee items, Pathway stages and Carousel slides (same number of rows, no copy). Button and link labels get a real word instead: Hero Button 1 and CTA card Link Text "Learn More", Post Loop header button "View All". Every one of these modules already hid an empty field, so nothing renders as an empty box of text.
- **Existing modules are untouched.** Beaver Builder saves every field of a module, and all of these fields have existed since each module's first release, so saved modules keep their own text. Proved on dslaunchpad7: all 112 saved Hero, CTA, Post Loop, Org Stats, Marquee and Carousel nodes (published layouts, drafts, saved templates and Themer layouts) render byte-identical on 1.13.2 and 1.14.0. The one stored node missing any of these keys (the Team Category Archive template's Post Loop) has its header switched off, so the missing heading and button were never shown.
- `tests/module-defaults-no-lorem-test.php` (12 checks: every string inside every module `default`, repeater rows included, is free of Lorem words, plus the labels above; mutation-checked: 10 fail on 1.13.2, which had 42 Lorem defaults).

---

## [1.13.2] - 2026-10-30
PATCH: two Menu fixes. Pages look the same; sticky headers get their dropdown links back.

### Fixed
- **Menu: dropdown links work again while the header is sticky** on sites that clip the header. Some sites carry `header.fl-builder-content { overflow-x: clip }` (or the same with `[data-type="header"]`) in Additional CSS, a workaround for closed dropdowns widening the page. Once the Beaver Builder Themer header turns sticky (fixed to the top while scrolling), Chrome still draws the dropdowns below it but sends the clicks to the page underneath: on reventsport.com, denverjets, steelkidsfirst and skywalkerslax.com no submenu link could be clicked once the visitor had scrolled (0 of 15, 0 of 19, 0 of 24), while the same links worked at the top of the page. The Menu now releases that clip while the header is sticky (a fixed header cannot widen the page), with a selector that out-ranks both forms of the workaround, because the Menu's stylesheet loads before Additional CSS and a tie would lose. Every site still carrying the workaround is fixed by this update with no site edit. Checked in Chrome with the workaround in place and the Menu CSS in its real load order: skywalkerslax 24 of 24, denverjets 19 of 19, steelkidsfirst 15 of 15 links clickable at the top and while sticky, at 1280, 1440 and 1920, and no sideways scroll.
- **Menu: a closed panel can no longer make the page scroll sideways, even when the edge flip cannot place it.** Since 1.10.44 dropdowns are flipped on load and resize, and mega panels with Keep Panel On Screen are clamped, so the usual case was already fixed. Two cases were left: a mega panel with Keep Panel On Screen off, and a dropdown too wide to fit on either side. Such a panel, while closed, is now taken out of the page layout until it opens (hover, keyboard focus or the hover-intent open state bring it back), so the workaround above is no longer needed anywhere. Checked on denverjets with a dropdown pinned past the right edge: the page measured 1861 px wide in a 1440 window on 1.13.1 and 1440 with this change, the panel still opens and all 19 links stay clickable. Phones and the mobile drawers are unchanged.
- `tests/ds-menu-sticky-overflow-test.php` (13 checks, mutation-checked: 9 fail on 1.13.1, and the sticky check fails on a selector that only ties with the workaround).

---

## [1.13.1] - 2026-10-30
PATCH: one Tripwire notification fix. Nothing on a page changes.

### Fixed
- **Tripwire no longer emails when Design Shop staff add a partner administrator.** A new administrator created by a logged-in administrator with an @leagueapps.com address (the 1.12.0 staff rule) is recorded for Design Shop HQ and not mailed, on a launched site as well as a build. The producer is usually new on the site, so the "established administrator" rule could not cover it, and every such alert HQ has seen was our own partner onboarding. The "Created by" line now names the staff email instead of the login, which is what HQ matches to close the record as Our own files by itself. Still emailed: no logged-in creator (the campaign's signature), any non-staff creator, a non-administrator holding an @leagueapps.com address, lookalike domains, and a staff-created account with a throwaway address. `tests/tripwire-staff-admin-test.php` (14 checks, mutation-checked: 2 fail on 1.13.0).

---

## [1.13.0] - 2026-10-28
MINOR: one new Post Loop option and two fixes. Nothing changes on an existing page until someone picks the new option.

### Added
- **Post Loop, Staff: Cards: Show Photo (Yes / No).** "No (names only)" shows every card as name, title and contact icons with no photo, whether or not the entry has a featured image; Photo Ratio hides while it is off. Default Yes, so every existing staff grid is unchanged. Asked for by Pipeline Soccer Club, who want their coaching staff listed by name with no photos.

### Fixed
- **Pages built with Beaver Builder no longer show a newly added module unstyled when Hummingbird's Critical CSS is on.** Hummingbird serves each page with a saved snapshot of the CSS it used and loads the real stylesheets only after the visitor moves the mouse or scrolls, and it never rebuilds that snapshot when the page changes. A module added later (a 4-column staff grid on Pipeline Soccer Club) showed as one column to logged-out visitors, then four after a mouse move, then one again on reload; logged-in editors never saw it. New compatibility patch (Features tab, on by default, inert without Hummingbird's Critical CSS): publishing a layout deletes that page's snapshot, so Hummingbird serves the full CSS and builds a fresh one; saving a Themer layout or saved template refreshes every page. `tests/hummingbird-critical-fix-test.php` (18 checks, mutation-checked).
- **LeagueApps Calendar: the Event types filter keeps a program's own sessions.** LeagueApps labels the sessions of an event, camp or league Practice, Game or Other, never "Event", so a calendar set to show only Event hid every session of an event (issue #313, Supernova's tryout). A session now also counts as the type of the program whose schedule it belongs to: "Event" keeps an event's sessions, "Camp" a camp's. Club team schedules are unchanged. Cached calendars pick this up at their next hourly refresh.

---

## [1.12.0] - 2026-10-28
Follow-up to the 1.11.0 audit: the items that change what a role, a request or the scanner is allowed to do. Nothing on a page changes. MINOR under the new numbering: new rules, all of them refusing only what should never have been possible.

### Security
- **Administrator accounts are managed by administrators only.** The Partner role keeps creating, editing and removing its own users, but can no longer create an Administrator (Users screen, bulk role change or the REST API), edit an Administrator's email or password, change an Administrator's role or delete one, or set "New User Default Role" to Administrator. Applies to any non-administrator role holding those capabilities (on a standard site only administrators have them). WP-CLI and scripts with no user are unchanged. `tests/partner-admin-guard-test.php` (15 checks, mutation-checked: with the rules off a Partner created an Administrator over the REST API).
- **Design Shop staff = an administrator with an @leagueapps.com address.** The address alone used to count, and anyone who can manage users can type one. One rule now serves the DS Toolkit page and settings, the MCP staff tools, Theme Setting and Home Templates. Checked on six sites before the change: every @leagueapps.com account that can reach those screens is an administrator.
- **Tripwire's remote allow list must be signed.** The list that silences findings (`lists/tripwire-allow.md5`) is used only with a valid signature by the release key (`tripwire-allow.md5.sig`, message labelled "ds-toolkit-list" so it can never pass for a release signature); a missing or bad signature falls back to the bundled list, so the failure is more alerts, never silence. Copies cached unsigned by earlier versions are not read. The deny list only names findings and stays unsigned.
- **Tripwire reads the places it used to skip.** Before, any path containing `/.quarantine`, `/node_modules/`, `/upgrade-temp-backup/` or `/wp-content/upgrade/` was never scanned, so a shell dropped there was invisible. Now skipped: cleanup quarantine folders at the web root only, `node_modules` inside a plugin or theme only, and in the two update folders only copies of DS Toolkit itself. Other plugins' rollback copies are read and cleared by hash like any vendor file. Read-only dry run on our six internal installs: 0 files newly read, 0 findings.
- **DS Toolkit verifies its own folder.** Releases now ship `includes/release-hashes.txt`, so a PHP file added to the plugin folder, or a toolkit file changed after install, is CRITICAL. `sign-release.sh` refuses to sign a release whose list does not match its files, so a stale list can never reach a site. On a temp-URL build (demo, blueprints) the finding is recorded for HQ but not emailed, the same rule as other build-shaped findings.
- **Bot Shield trusts CF-Connecting-IP only from Cloudflare.** The header is used only when the request reached PHP from Cloudflare's published ranges (or a private proxy); elsewhere a visitor could send it to be exempt, dodge the per-IP limit or get someone else rate-limited. A list of addresses uses the first. Measured on WP Engine before the change: the visitor is already in `REMOTE_ADDR` and the header arrives as "ip, ip, ip", so nothing changes there.
- **Bot Shield: no DNS lookups on requests that would pass anyway.** Without a memory cache the crawler check ran two blocking DNS lookups on every request with a crawler user agent; it now runs only when the request would be refused. Same verdicts. `tests/bot-shield-client-ip-test.php` (12 checks, mutation-checked).
- `tests/tripwire-skip-and-list-sig-test.php` (21 checks, mutation-checked).

---

## [1.11.0] - 2026-10-28
A code and security audit release. Nothing on a page changes; the version moves to 1.11.0 because the project now numbers releases MAJOR.MINOR.PATCH (fixes raise the last number, new features the middle one; see CONTRIBUTING.md).

### Security
- **Every install of a toolkit release is checked against its signature.** "Update now", automatic updates, `wp plugin update`, `wp plugin install <release url>`, WP Engine Smart Plugin Manager and Flywheel managed updates now verify the release signature (the same Ed25519 release key the Design Shop HQ path already checks) and both version lines inside the zip before WordPress touches the installed plugin. An unsigned or altered zip is refused with a plain message and the site stays exactly as it was. Sites are offered a release only once it is signed, so the minutes between publishing and signing no longer show an update that would fail. Pre-releases (unsigned) stay available to local and staging sites only. Tested on a throwaway site: the real signed 1.10.49 installs through the normal updater; with a wrong key it is refused on both the update and the install-from-link paths, files unchanged.
- **MCP endpoint permissions** (all tool groups are off on every site by default; this is defence in depth for when one is switched on): each tool now also asks for the capability WordPress asks for on the matching screen (users, menus, maintenance, media), posts follow the post type's own create, publish and edit-others rules, non-administrators can only write public post types, protected fields (Beaver Builder layouts and other underscore keys) need an administrator who may post unfiltered HTML, drafts and private posts are only read by people who may read them, search and replace only touches this site's own tables, and the stored LeagueApps keys, rosters and HQ link identity are not readable over MCP. A missing group switch now counts as off. Administrators keep every tool. `tests/mcp-permissions-test.php` (20 checks, mutation-checked).
- **DS Toolkit settings can only be saved by someone who can open the DS Toolkit page.** A direct form post to `options.php` used to need only `manage_options`.
- **Programs: the Previous / Next labels of the pager are inserted as text**, never as HTML.
- **Module CSS only ever contains CSS.** Border and divider styles (Marquee, Org Stats), Partner Social alignment and Programs column alignment accept only their listed options; Global CSS overrides and every layout's CSS can no longer contain a sequence that ends a `<style>` element; ACF CSS variables skip non-text values and characters that could end a declaration; the Hero pattern image is a quoted `url("…")` (which also fixes pattern URLs with a query string).
- **Staff card social icons drop `javascript:` and other unsafe link schemes**; every normal link prints exactly as typed.
- **HTML from people without the unfiltered HTML permission is filtered like post content** in the Post Loop's Custom layout, Team Detail's roster and schedule fields and Content Router's seeded fields. Administrators and partners (who have that permission) are unchanged.
- **Logo Finder imports only files from its own logo folder.**
- **Test scripts shipped in `tests/` do nothing when requested over the web** (nine lacked the command-line guard the others have).

### Fixed
- **Roster: a full rebuild that reads no registrations keeps the last roster** instead of emptying it, and says why on the key's row.
- **Roster: only a question about the playing position fills the Position tag.** A free-text answer whose label merely contains the word (for example "Medical conditions affecting position") is never published; exact labels ("Position", "Primary Position") work as before.
- **Roster photos are re-encoded with GD first**, so a photo keeps nothing but its pixels on hosts where Imagick would have kept the original metadata; the folder's guard file is an `index.html`, not a PHP file under uploads.
- **"Refresh LeagueApps listings" keeps its one-a-minute limit** and the builder's remembered seasons, levels and sports (the cache clean-up deleted them too).
- **Calendar Subscribe feed: control characters are removed** from event text, so one stray byte from LeagueApps cannot make Google or Outlook reject the whole calendar.
- **School Emblems: logo and library downloads are size-capped and do not follow redirects.**
- **Updater: a failed GitHub check is not repeated on every admin page for 15 minutes** (each waited up to 10 s, and GitHub's hourly limit is shared by every site on a server); the answer is reused within a request.
- **Copyright line: `{year}` follows the site's clock**, like `[current_year]`.
- **Tripwire: file names in alert lines cannot add lines** to the email.
- PHP 8 warnings: Roster settings saved before a field existed (empty medallion and view classes), Programs card title tag, Loop Manager order, Heading tags, CTA columns, the updater's site host and plugin info, Loop Manager on a post type that is no longer registered.

---

## [1.10.49] - 2026-10-26
### Added
- **School Emblems: pick a college and its logo comes with it** (Zay, Ethos alumni page: "how I can get the logos to show of the colleges without needed to download them"). On an athlete, the **School Name** box now searches the Design Shop HQ library of college athletic logos (https://designshophq.wpenginepowered.com/emblems/, NCAA D1-D3 today, NAIA and junior colleges next): the school's name, short name, team name or initials ("UCLA", "TAMU", "UConn", "st marys"), with the logo, division and state in each suggestion. Picking a school shows its logo under the box; on **Update** the logo is copied into the site's Media Library once (other athletes from the same school reuse it) and placed in **School Logo**. A site never needs HQ to show a logo; HQ is only asked when a school is picked.
- **A partner's own logo is never replaced.** School Logo is only filled when it is empty, still holds the logo the toolkit put there, or holds a placeholder: the club's own logo, the blueprint's "LeagueApps Logo" (every LP7 sample athlete carries it) or one image used for athletes at 3+ different schools. Typing a name that is not in the library works as before.
- Works on every Launchpad generation (any ACF `school_name` text field with a `school_logo` image field beside it), on by default, switch in Features > Partner Experience. The library list is fetched by the site (12-hour cache, last good copy kept if HQ is down), the logo only from HQ's fixed https address, and only a real PNG of library size is accepted. Keyboard and screen reader friendly (combobox, arrow keys, Enter, Esc).
- `tests/school-emblems-test.php` (25 checks, mutation-checked): when School Logo may be replaced, which file names may be fetched (no other path or host), when an edited name turns a pick into a typed name.

---

## [1.10.48] - 2026-10-26
### Fixed
- **Post Loop: "Read More Text" now defaults to "Read More" (was "Lorem Ipsum").** Both card-link
  fields (`readmore_text` for the Featured Card, `readmore2_text` for Style 2 cards) shipped the
  placeholder as their default, and the field sits under Style > Cards where builders rarely look, so
  launched partner sites went live with "Lorem Ipsum" under every news card. A partner on a launched
  site wrote in asking where to change it. New modules now get a real label. Modules already saved on
  a page keep the value stored with them, so no existing site changes visually on update.

---

## [1.10.47] - 2026-10-26
### Added
- **Scanner: a dropper that writes a PHP file is now CRITICAL (was HIGH).** On a live partner site a
  trojanised plugin carried one injected line,
  `file_put_contents($_SERVER['DOCUMENT_ROOT'].'/accesson.php', base64_decode('...'))`, and because the
  plugin was active it rewrote a cookie-gated `eval()` shell into the web root on **every page load**.
  The engine scored that line HIGH, so the alert emails only ever named the regenerated **shell** and
  never the cause: the site alerted six times in two days, and removing the shell alone would have
  achieved nothing. A dropper is strictly worse than a shell because it re-creates shells.
  Writing a decoded **non**-PHP file (an image, a PDF, a cache blob) still scores 70, which is what
  keeps legitimate decoders out of CRITICAL: the rule keys on the `.php` target, not on the decode.

### Tests
- `ds-scan-selftest.sh` is now 79 assertions (was 75): two dropper shapes that must be CRITICAL (the
  real file's shape, and one writing a `.inc.php` under ABSPATH) and two benign decoded writes that
  must stay below it. Both malicious assertions score HIGH on the previous engine and CRITICAL on this
  one.

---

## [1.10.46] - 2026-10-24
### Added
- **Scanner: `eval()` of content fetched over the network is now CRITICAL.** A 189-byte file on a
  partner site curled a remote URL and `eval()`d the reply. It scored **zero**: the existing rule
  requires a *decoder* (`base64_decode`/`gzinflate`) inside the `eval`, and this evals the raw
  response. It answered HTTP 200 on its own URL, its mtime was forged to 2010 so every
  modified-since sweep missed it, it appeared in no alert, and it was the reinfection engine behind
  four infections of that site. The rule tracks network taint across statements, because the fetch
  and the `eval` are usually different lines (`$t = curl_exec($ch); eval("?>".$t);`), and it
  resolves a URL held in a variable. `curl_exec`/`fsockopen`/`wp_remote_retrieve_body` always count
  as remote; `file_get_contents` and friends only when an http(s) URL is actually visible, so
  reading a local template and eval'ing it stays below CRITICAL.
- **Scanner: the `compress.zlib` appended-include-loader signature now ships.** It was added to the
  local cleanup copy of the engine on 2026-10-20 (stars-softball) but never ported to the plugin,
  so the whole fleet was blind to it. Both copies of the engine are byte-identical again, which the
  selftest asserts.

### Fixed
- `lists/tripwire-allow.md5`: six verified vendor hashes (LiteSpeed Cache 7.9.2 x2, WP File Manager
  8.0.6 x2, MonsterInsights Pro 11.3.0 x2) that a cleanup plan wanted to quarantine automatically.

### Tests
- `ds-scan-selftest.sh` is now 75 assertions (was 67): three malicious remote-eval shapes (the real
  file, the URL in a variable, the `wp_remote_*` form) and four benign ones that must stay below
  CRITICAL. All three malicious assertions fail on the previous engine and pass on this one.

---

## [1.10.45] - 2026-10-22
### Added
- **Team Detail: accent word in section titles.** Roster / Schedule / Coaches titles take `{a}…{/a}` like the LeagueApps Heading (e.g. `Team {a}Roster{/a}`), painted in the site Accent colour, with an optional **Section Title Accent** colour on the Style tab. Team pages that use the shared template now match team pages built in Beaver Builder (Alipio, 2026-10-22: "the heading accent is not consistent in other page like team 2"). Titles without `{a}` render exactly as before.

---

## [1.10.44] - 2026-10-22
### Added
- **Table and Programs: a "Modern" style, the default for new blocks** (Alipio: *"can we improve the leagueapps table and programs Default style? it looks old and weak design... just the default style so that it doesnt have big impact in fleet update"*). A white card with a hairline frame, 12 px corners and a soft shadow; a pale header row with small uppercase labels; roomy rows with hairline dividers and a light hover; dropdowns and search boxes 44 px tall with 10 px corners, a dropdown arrow and a search icon; and the site's Primary colour (darkened by itself when it is too pale to carry white text) for the current page, the active sort arrow, links and focus. Programs also sets prices in bold with even-width digits, keeps the result count and "Clear filters" on the dropdowns' line, and on phones frames each program as a card. Under 1200 px a full eight-column Programs table now fits its box with the Register column in view (the date range breaks after its dash, headings may wrap, cells are 12/10 px), where before it scrolled sideways at 1024 px; on wide screens program names and places get room so they stop wrapping to four lines.
- **Existing blocks do not change.** Every Table and Programs block already on a page has its preset saved (the field has existed since each module's first release), so it keeps Striped / Bordered / Minimal / Framed / Brand exactly as it was: the CSS each old preset produces is byte-for-byte the same as 1.10.43's (all 7 presets of both modules compared), and the static stylesheets are unchanged. To move a block to the new look, pick **Style > Preset > Modern**. Every Style field still overrides the preset, as before.
- **Shadow > Subtle** joins None / Soft / Medium on both modules (Modern's default).
- `tests/table-preset-modern-test.php` (75 checks, mutation-checked): Modern's rules appear for Modern and never for another preset, the editor's fields still win, "Keep on one line" on the date column and an editor's own cell padding or phone-card line are respected, and white text on the brand colour reads at 4.5:1 even for a pale yellow Primary.

### Deprecated
- **LeagueApps Schedule** (Alipio: *"can we deprecate the leagueapps schedule we dont need that module for now"*). The module no longer loads on any site, whatever its saved switch says, and its switch is gone from Features > LeagueApps Modules, so it is not in the builder either. A Schedule block already on a page renders nothing; it was off by default everywhere and placed only on Design Shop pages (the demo's Single Team Starter, whose Game Schedule now holds a Table block like Example Team 1, and the HQ doc examples). The code stays in `features/class-ds-la-schedule.php` and `modules/ds-la-schedule/` so it can come back by restoring its two registry rows. `tests/la-schedule-deprecated-test.php` (4 checks, mutation-checked) keeps it unloaded.

### Fixed
- **Menu: a closed flyout no longer widens the page.** Dropdowns and nested flyouts that would run past the right edge were flipped to open leftward only when hovered; until then the closed (invisible) flyout still took up room, so every desktop page scrolled sideways. supernovaasvb: the Resources > News flyout made every page 1658 px wide in a 1440 window (1388 in 1024), found on 2026-09-22 and still there. The same check now also runs on load and on resize, for desktop dropdowns only (the mobile overlay, the off-canvas drawer and mega panels are untouched). Checked on that site's real menu: 1440 and 1024 back to the window width, both panels fully on screen when open, phones unchanged.
- **Calendar: the note under a new calendar says "Times are local."**, not "Times are Eastern.". LeagueApps stores every time as the club's own wall-clock time (a program date is midnight Eastern whatever the club's zone, and a Pacific club's "9:00AM to 11:00AM" tryout reads 9 AM), so the calendar already shows each club's local times and the old note was wrong for every club outside the Eastern zone (Supernova, Los Angeles). Calendars already on pages keep their saved note; the help text now says to name the club's zone.

---

## [1.10.43] - 2026-10-22
### Fixed
- **Seasons, Levels and other multi-select lists can be unticked** (ClickUp 868mkp2ky, reported by Iris Gomez: "you can switch to a different option, but there is no way to unselect"). Beaver Builder draws these fields as the browser's own list box, where a plain click picks one option and drops the others, and only Cmd-click (Ctrl-click) unticks, which nobody knows. In DS Toolkit modules (Programs: Sites, Seasons, Levels; Calendar: Sites, Event types, Teams, Program types) a plain click now ticks or unticks the option it lands on, ticked options show in WordPress blue, the list shows up to 8 options instead of a 3-line scroll box, and under it "2 picked · **Clear**" (Clear empties it: nothing picked = all). Shift / Cmd / Ctrl clicks keep the browser's behaviour.
- **Builder only, nothing saved changes.** The field is still Beaver Builder's own multi-select, so blocks already on pages keep exactly their settings and render exactly as before; an empty list saves as `""` as it always did (checked on a live builder: ticked, unticked, cleared, saved). The script (`assets/builder-multiselect.js`) loads only in the builder, only for the Programs and Calendar features, and only touches multi-select lists inside DS Toolkit module forms (`data-type="ds-…"`), never another plugin's.

---

## [1.10.42] - 2026-10-22
### Fixed
- **Schedule: a tournament entered one day at a time is one row.** Many clubs enter a weekend tournament as one LeagueApps item per day (Inspire CLE: "Winter Warm-Up (Saturday-Sunday)" on Saturday 8 AM-10 PM and again on Sunday), which showed as the same tournament twice in a row. The same event at the same place on back-to-back days is now one row with a date range ("Sat–Sun 2–3"), keeping the hours when every day has the same ones. Games and practices on back-to-back days stay separate sessions. Found on the HQ doc's live example; `tests/schedule-data-test.php` gains 8 checks (mutation-checked) and the real Surfside feed is unchanged (77 rows, 68 practices, 9 tournaments).

---

## [1.10.41] - 2026-10-22
### Added
- **New module: LeagueApps Roster.** One LeagueApps team's players and coaches as a designed roster, replacing the hosted LeagueApps roster page (Alipio, 2026-10-21: *"the roster of team of leagueapps present so shitty... design and ux sucks"*). A team header (season, team name, player and coach counts), position filter buttons with counts (All, Setter, Outside, Opposite, Middle, DS/Libero, or whatever the club uses), and a card per player: initials medallion on a brand tint (LeagueApps holds almost no photos: 2 of 333 Surfside rows), the name in the site's heading font, a position tag, "Class of 2027 · 5'10\"", and a C badge for captains (`isCoCaptain`). Coaches in their own row with full names. Settings: team picker (newest season first, with player counts), header on/off and title, player names in full or with last initial ("Lauren B.", for minors on a public site), position / graduation year / height on or off, filter on/off, order by last name or position, cards or list, coaches on/off; Style: main colour (tints and readable text worked out in PHP, contrast-safe for any colour), text, small text, card background and border, medallion style (soft, solid, outline), cards per row per device (4 / 3 / 2) and corner rounding, team name and player name typography. Opt-in under Features > LeagueApps Modules.
- **LeagueApps private API key, per site** (Settings > DS Toolkit > LeagueApps > Private API key (rosters)). Rosters are only in LeagueApps' private API (the public API has teams and schedules, every roster path 404s). An administrator uploads the `.p12` LeagueApps generates (the client ID is read from the file name); it is stored **encrypted** (see Key protection below), never shown again, never autoloaded, removable in one click. The token is cached sealed too.
- **Key protection, tightened for LeagueApps Product Security review.** Encrypted with **XChaCha20-Poly1305** (libsodium AEAD), separate subkeys for the key and the cached token, and **bound** to the LeagueApps site ID, the client ID and this install (database name and table prefix): a database dump, a copied or migrated site, or the sealed value pasted into another site's slot cannot open it, and any tampering is detected. The encryption secret is never in the database: a dedicated **`DS_LA_KEY_SECRET`** (wp-config.php or the environment, 32+ characters) when set, which also survives a security plugin rotating the salts, else the site's wp-config salts; keys saved before it is added move over by themselves. Only RSA keys of 2048 bits or more are accepted; uploads only over HTTPS (except local sites); the uploaded file is read from PHP's temporary upload, never written anywhere, and the key is wiped from memory right after use (`sodium_memzero`). Only the two fixed `https://*.leagueapps.io` endpoints are called, TLS verified, **no redirects followed**, so the signed login and the bearer token cannot be forwarded elsewhere. Replacing or removing a key also drops its cached token. **Key history** (saved, replaced, removed, re-sealed, refused by LeagueApps: when, who, fingerprint; never the key or a token) on the LeagueApps tab.
- **Player photos, only for the team a block shows** ("Player photos" in the Roster block, off by default). LeagueApps keeps one profile photo per person at **150 x 150 at most** (the export's `photo` is the "-s3" size; "-s2" is 75, "-s1" is 40; no larger copy is public). Nothing is fetched for the club as a whole (Austin Junior VB has 1,088 photos across its current rosters): picking the team in the builder and saving the block fetches that team's photos right away (about 12 files, up to 8 s; the rest in the background), publishing the page queues them, and a visitor never waits. Only LeagueApps' own photo address (`https://svite-league-apps-img.s3.amazonaws.com/profile-…-s3.jpg`) is accepted, over verified TLS, no redirects, at most 300 KB, and every photo is re-encoded through WordPress's image editor (proves it is an image, drops metadata) into `uploads/ds-la-roster/<site>/`, never the Media Library. A timeout is retried later; a 404 or a non-image is not. Photos of players who left, and of teams no block has shown for a year, are deleted; removing the key deletes the folder. The photo fills the round badge (ring and captain badge on top); people without one keep their initials. The roster stores the photo **address** for each member so it can be fetched later.
- **Photos are never downloaded twice.** Each is filed under a hash of its LeagueApps address, so the same team on another page, or a player on two teams, costs no request; a file already in the folder is taken back without a request even if the photo list was lost; one fetch runs at a time per site (atomic database lock), so the builder, the publish hook and the background job never fetch the same photo at once; and a team taken off every page keeps its photos for a year, so putting it back later costs nothing. Only the photo of someone no shown team has any more (they left) is deleted.
- **Roster views: Cards, List, Carousel** (Style > View; the same setting key as the old Cards / List switch, so placed blocks keep their view). Carousel: the same cards in one row that scrolls sideways, "Cards per row" = cards in view per device, previous / next arrows that step one view at a time and hide when every card fits (Arrows on/off), swipe and keyboard scrolling, a peek of the next card on phones, the position filter resets it to the start.
- **Teams without an end date** in LeagueApps count as a one-year season from their start. Austin had 392 old teams (2019-2024) without one, which stayed in the team list forever with partial rosters. Checked against Austin's whole history (56 pages): every team kept has exactly the same roster from the two-year window.
- **Stale object cache on WP Engine** (memcached per container): the roster store and the photo list are read from the database, not the cache, whenever they are about to be changed and saved, so a container with an old copy can never write it back over newer data (`DS_Roster_Data::fresh_option()`).
- **Only public fields are ever stored.** Registrations are read in memory and only first name, last name, position, graduation year, height, captain, role and the LeagueApps photo address of **rostered** players and coaches are kept (`DS_Roster_Data::public_row()`). Free agents, waiting list, admins and directors are left out; emails, birthdays, addresses, phones, schools, cities and payments never reach the database. Position, graduation year and height are found by the club's own question names; heights are normalised (5'10", 5 ft 9 in, 70 -> 5'10").
- **Sync without waiting.** The first pull reads the whole club (Surfside: 13,668 registrations, two background runs, about 40 s) page by page, saving progress after every page and fitting each run inside the host's request time limit; then an incremental sync every hour from LeagueApps' last-updated cursor and a full rebuild once a day (or on "Sync rosters now") so removed players drop off. A rebuild that stops half-way keeps showing the last complete roster and carries on next run. Teams whose season ended over 400 days ago are not kept. **Large clubs** (found on Austin Junior VB, history back to 2019): a full pull reads registrations updated in the **last two years** instead of the whole history (in Surfside's real export the oldest registration still on a current roster was 452 days old), so Austin's first pull took about 3 minutes for 594 teams; a page LeagueApps is slow to send (over 15 s) is asked again once in the same run, and a first pull that still hits one carries on by itself two minutes later (up to 5 times in a row, then at the hourly sync) instead of stopping until the next hour with "LeagueApps did not answer". The LeagueApps tab shows a pull in progress ("First sync in progress: 408 teams read so far, registrations up to Nov 13, 2023") and says a timeout will retry, and an unreachable server is reported as such.
- `tests/roster-photos-test.php` (31 checks, mutation-checked: photo address validation, only the shown team fetched, never fetched twice (re-added team, shared players, lost list, concurrent fetch), request rules, re-encoding, retry vs give-up, oversized refused, stale cache never wipes the list, clean-up, removal). `tests/roster-data-test.php` (77 checks, the key-security and large-club ones mutation-checked: key sealing and status, no private field in storage, roster rules, height and name clean-up, team moves and removals, RS256 login verified with the public key, paging and the repeated cursor row, incremental cursor, interrupted rebuilds, refused key, lock, background pick-up, time budget, key removal).
- **New module: LeagueApps Team Schedule** (Alipio, 2026-10-21: *"Can we add example game schedule leagueapps table"*). One club team's (or program's) LeagueApps schedule for a team page. **Table**: month headings, a date badge, the type (Tournament, Game, Practice...), the event, the time (or All day) and the place with a map link; a filter opening on the games and tournaments with Practices and All one tap away (practices are most of a club team's schedule: 68 of 77 for Surfside's 17 Legends); "Show more" after 8 rows; a "Full schedule on LeagueApps" link. **Next up**: a short list of the coming games for a sidebar or a home page. One row per item, so a three-day tournament is one row with its date range; the team's own code and a repeated type are dropped from titles ("17L - Practice - ECC North" reads Practice at El Camino College, North Gym); "TBD" places show as Location TBD with no map. On a phone each row becomes a two-line card. Settings: team (club teams first, from the cached program list), one team of a league by name, layout, practices (own filter, mixed in, hidden), upcoming or the whole season, rows, Show more and month headings on/off, the link (LeagueApps or any URL, e.g. `#schedule`); Style: main colour (tints and readable text worked out in PHP), text, small text, background, lines, corner rounding, event name typography. Opt-in under Features > LeagueApps Modules.
- **Asks LeagueApps about one program, not the club.** The public API has a schedule per program only; this module asks for the one it shows (the Calendar's merge asks for every program). Stored per program: fresh an hour, "Schedule Not Found" remembered six hours, failures retried on an escalating timer (5 minutes doubling to an hour) while the last good copy keeps showing, a 429 honoured; visitors are served the last copy while a background job refreshes it; one fetch at a time through an atomic lock; every request in the Feed activity ledger. "Refresh LeagueApps listings" refreshes it too.
- **`ds-sticky` utility** in Global CSS: give a Box (or module) in a column the class `ds-sticky` (Advanced > Class) and it stays in view while the longer column beside it scrolls past (desktop only; columns stack below 993px). Offset `--dst-sticky-top` (100px); only in windows at least 700px tall, so a short screen never hides the bottom of the sidebar. And **`ds-ratio-landscape` / `ds-ratio-square` / `ds-ratio-portrait`** beside the `height-*` image utilities: the photo keeps 3:2, 1:1 or 4:5 at every width, so a partner's tall phone photo cannot stretch the slot.
- `tests/schedule-data-test.php` (66 checks: requests when cold, warm, expired, failing, rate limited, not found, locked and flushed; the LeagueApps link found with one shared listing request when no module has listed the site yet; one row per item, date ranges, duplicate collapsing, title clean-up, TBD places and map links, team filter, past dates, HTML stripped, picker order, link safety; optional run against a real feed with `DS_SCHED_SAMPLE=<file>`).

### Fixed before release (independent code audit, 2026-10-22)
- **Roster coaches were missing on clubs that name their staff roles** (Austin Junior VB: "HEAD COACH", "ASSISTANT COACH", "TRAINER"; only the exact role "Coach" was read). Any coach role and trainers are now team staff, shown with their own title, head coach first; admins, directors, coordinators and volunteers stay off public pages. Which registrations reach a public roster is an **allowlist** (a reserved or pending spot) instead of a blocklist, and the position comes from the exact "Position" question, then "Primary Position", never "Secondary Position" or a volunteer question.
- **Background photo downloads crashed** (`wp_tempnam()` is not loaded in WP-cron); they use PHP's own temp file now, and they run as their own job a minute after the hourly sync, inside the host's time limit, instead of in the same request.
- **A bad answer from LeagueApps could blank every roster:** a maintenance page, a cut-off body or an error object read as "no more registrations" and swapped a half-built roster in. Only a JSON list counts now, and a cursor that does not move forward stops the sync. The schedule treats a 200 that is not a schedule as a failure too, so the last good copy keeps showing.
- **One sync at a time across servers:** the roster sync lock is an atomic database row (shared by every container), like the photo and schedule locks, not a transient (memcached is per container on WP Engine).
- **Removing or replacing a key during a sync** no longer brings the old roster back: a run whose key changed saves nothing, and a site without a key shows no roster whatever is still stored.
- **Replacing a key for the same LeagueApps client** (a rotation) keeps the rosters and photos showing while a full rebuild runs; a different client starts fresh. "Sync rosters now" asks for a full rebuild through a flag and never rewrites the stored roster.
- **Switching photos off now takes them down:** each team remembers the pages that show it; publishing a page whose block no longer shows photos (or no longer has the block) removes that page, and a team no page shows has its photos deleted at once. A draft save changes nothing. A team no page has shown for 90 days (not a year) is forgotten. Clean-up never runs while a roster is being rebuilt. A photo LeagueApps did not have is asked for again after 30 days. A photo download stops if the key is removed meanwhile.
- **Faster pages:** the builder's team pickers (Roster and Schedule) are built only in the builder, not on every page view (they read every stored roster).
- **Key protection:** a site without real secret keys (missing or sample salts and no `DS_LA_KEY_SECRET`) refuses to store a key instead of encrypting it under a predictable value; the unbound key format of the first test builds is no longer read; on multisite the binding uses the subsite's own table prefix; hosts without the sodium PHP extension no longer crash on the memory wipe.
- Player names default to **Last initial** for new blocks; the coaches heading sits one level under the team name; carousel arrows stay visible (faded) at the ends and hand keyboard focus to the other arrow, and right-to-left pages scroll the right way; the schedule's row limit holds after a filter click with "Show more" off; the image-shape utilities are prefixed `ds-ratio-*` so they cannot collide with a theme's classes.
- Tests: the empty or self-proving checks the audit found are replaced; every fix above has a check that fails when the fix is removed.

### Changed
- **Shorter block names in the builder:** LeagueApps Programs, Calendar, Roster and Team Schedule are now **Programs**, **Calendar**, **Roster** and **Schedule**, under the builder's "LeagueApps" group; the long names were cut off ("LeagueApp…") in the two-column module list. Placed blocks are unchanged (the names are labels only; layouts store the module slug).
- **LeagueApps Roster: "Title level"** (H2 / H3 / H4, default H3) for the team name, so it sits under the page's "Team Roster" section heading instead of competing with it.
- The LeagueApps modules' colour maths (brand tint, readable ink, text on the brand) moved to one shared class, `DS_LA_Colors`, so the Roster and the Team Schedule work out the same colours whichever is switched on.

---

## [1.10.40] - 2026-10-19
### Added
- **LeagueApps Programs: "Only some seasons or levels"** in the Programs tab (Alipio: *"zay or partner should have an option to select what season or level also to show"*). One Yes / No question under What to show; **Yes** reveals two pickers, **Seasons** and **Levels**, filled with the values the club set on its programs in LeagueApps (Season and Experience Level). The list shows only programs in the picked seasons and levels; nothing picked shows all; switching back to No shows everything again without clearing the picks. Matching is exact, against LeagueApps' own values (a field mapping that rewrites the shown Season does not change it), a sub-program uses its parent's value when it has none of its own, and a program with the field left empty is not in a picked season or level. The visitor filter bar keeps working inside the scope, so its Season dropdown only offers the picked seasons. Built for Core 5 Flag Football, whose one LeagueApps site types the location into Season ("Anthem Fall", "N. Peoria Paloma Winter") and the division into Level ("Girls Flag Football"): a location page is now Seasons = Anthem Fall + Anthem Winter, like their hosted "Anthem Friday Nights" widget.
- The pickers learn every season and level LeagueApps has sent on the site, added together across sites and module instances (kept a week, capped at 200), and also from a copy cached before this version, so the lists fill in right after the update.

### Changed
- **Programs tab tidied:** the display options (order, maximum rows, date format, link, messages) moved from What to show into their own **List** section, and **Field mapping (advanced)** starts collapsed. Same setting keys, so placed modules keep their settings.

### Fixed
- Uninstall now removes the Programs module's cached feeds and remembered sports, seasons and levels (`ds_programs_*` transients) instead of leaving them to expire.
- New `tests/programs-season-level-test.php` (18 checks on Core 5's real values: remembered values, raw values beside mapped ones, parent inheritance, the scope on/off, exact matching, empty fields, old-cache fallback; mutation-checked).

---

## [1.10.39] - 2026-10-19
### Added
- **LeagueApps Calendar: "Show team schedules" switch, for a programs-only calendar** (Alipio: *"add option to toggle team off only program types"*). Calendar → What to show → **Show team schedules → No** hides the club teams' games, practices and tournaments and keeps camps, clinics, classes, leagues, tournaments and events. The dropdown then lists programs as a plain list, and its untouched default wording becomes "Program" / "All programs". Subscribe and Add to calendar follow the same setting. On by default, so existing calendars do not change.
- Each schedule entry now records where it came from: a club team, or a program (a league, camp...) with its own LeagueApps schedule. That is what makes the switch exact: picking only program types with Event types could not tell a club team's "Event" from a program's, and still listed every team. A league that has a schedule now also appears under **Programs** in the dropdown (named after its parent league for a division), and picking it shows its games together with its program dates, on the page and in the Subscribe feed.

### Changed
- Calendar copies cached before this version are shown while a background refresh rebuilds them (`DS_Calendar_Data::SHAPE`), so no visitor waits and no copy without the new tags is treated as current. Until that refresh, untagged entries count as team schedules.
- `tests/calendar-feed-test.php` gains 11 checks (team vs program tagging with a league division, the Programs dropdown, the switch, the cache rebuild; mutation-checked), `tests/calendar-ics-test.php` 1 (a league's own schedule in its program feed).

---

## [1.10.38] - 2026-10-17
### Changed
- **LeagueApps Calendar: new default look, from the Design Shop calendar prototype.** The calendar is now one white card that reads on any section colour: a toolbar with the month title and its event count, a Today button, round-cornered arrow buttons, a "Team" box and a Month / List switch filled in the main colour. Events are soft chips with the time on top in the main colour and the name underneath (up to three lines), and weeks with nothing on them are short. A **"Coming up"** column beside the month lists the next events (Style it under Views: on/off, heading, how many); on tablet widths it becomes a scrolling row under the month. On phones the month is a mini calendar with a dot on each busy day and the picked day's events as cards underneath. The list has a date block per row (multi-day events read "Sat-Sun 17-18"), a type badge and a Details button, and turns into cards on phones. The pop-up has the type badge, a large title, the date and place with icons, the teams going, and a button bar with the main action filled. **Layout now follows the calendar's own width** (under 1100px and under 700px), so a calendar placed in a narrow column gets the phone layout on a desktop screen too.
- **One colour by default.** Every event uses the main colour; the tint, its outline and a readable text version are worked out from it in PHP (text checked to 4.6:1 on light grey AND on the tint). New Style setting **Colour events by: One colour / Event type**; calendars that already set a Tournaments, Games or Other colour keep their type colours, and type mode shows a key under the calendar. Corner rounding now defaults to 12px and drives smaller steps for buttons and events. The Accent line under list months is off unless a colour is set.

### Added
- **Add to calendar** in the event pop-up: Google Calendar, Apple Calendar, Outlook.com, Microsoft 365, or an .ics file for any other app. Times are converted from Eastern to the family's own time zone, a weekend tournament is saved as one entry over both days, a camp that runs several days at the same time repeats daily, and the entry carries the teams, registration and program links. With a team picked in the dropdown, it uses that team's own time.
- **Subscribe** under the calendar: families add the whole calendar, or only the team or program picked in the dropdown, to Google Calendar, Apple Calendar, Outlook.com or Microsoft 365, or copy the link. It keeps itself up to date. New public feed `GET /wp-json/ds-toolkit/v1/calendar/<post>/<node>[?team=t:Name|p:Name]` answers `text/calendar` for one placed calendar with that module's own settings; it answers only for a calendar module saved on a published, public, unprotected post (404 otherwise), reads the cached schedule (no extra LeagueApps requests), and is cached 30 minutes. New `includes/class-ds-calendar-ics.php`.
- Settings: Views > Today button, Show "Coming up" (heading, how many); new section **Calendar buttons** (Add to calendar on/off and text, Subscribe on/off and text).
- `tests/calendar-ics-test.php` (39 checks: time text to UTC across daylight saving, cross-day times, merged weekends, team and program filters, escaping, 75-octet folding, unsafe URLs). `tests/calendar-ink-test.php` gains checks for text on the new tints, type colours on light grey, the rounding steps and the colour-mode rule.

### Fixed
- **Module changes now reach pages right after a toolkit update.** Beaver Builder caches each page's module CSS and JS (`uploads/bb-plugin/cache`) and rebuilds them only when its own cache is cleared, never when another plugin updates. A release that changes a module's markup together with its script or styles therefore ran new markup with the old cached script until someone clicked Clear cache. On designshopdemo with this release's test build, the old calendar script threw on the new markup and the calendar stayed empty. The toolkit now clears Beaver Builder's asset cache once per toolkit version, the same way Beaver Builder does after its own updates (asset files deleted, then `fl_builder_cache_cleared`, which also purges the host's page cache). New `tests/builder-cache-clear-test.php`.

---

## [1.10.37] - 2026-10-17
### Fixed
- **LeagueApps Calendar: links and labels in the main colour failed contrast on grey sections.** The main colour used as text ("13 teams", the outlined pop-up button, the unselected Month/List toggle, the arrows) was darkened only until it passed on white. Calendars usually sit in a light grey section (#f4f4f4 on the LP7 blueprint), where LP7's green measured **4.29:1** (designshopdemo, 2026-10-17). It is now darkened until it passes 4.6:1 on light grey (#ececec), which also passes on white. Nothing changes on sites whose colours already passed. New `tests/calendar-ink-test.php` renders the real `frontend.css.php` for four main colours (LP7 green, light lime, orange, navy) and checks white and #f4f4f4; it fails against the previous code.

---

## [1.10.36] - 2026-10-17
### Added
- **LeagueApps Calendar: camps, clinics, classes, leagues, tournaments and events from their program dates** (Mel, 2026-10-17: *"The calendar should be able to show all program types because it helps allow the parent to view it all at a birds eye view... clinics usually run between leagues so when its holiday season and a league ends/pauses, clinics are running"*). Until now the calendar showed only team schedules; most programs have no LeagueApps schedule, so camps and clinics never appeared. They are now placed from the program fields the module already receives (start/end, days, times), so **this adds no requests to LeagueApps**. On by default; a program with its own schedule keeps that schedule, and club teams always come from schedules.
  - **Date rules, each taken from real feeds** (Inspire CLE, Absolute VB, Salt City + Carrier Park, LSW, DS Storm, Lamorinda): one date when start = end; the start date only for "rolling sessions" (children of one parent that all carry the parent's end date but start on different nights, Inspire's tryouts and open gyms; children whose titles name a date win over a bundle like "All Sessions"); every listed weekday for weekly camps and league nights, counted from the current month; every day for a short weekend; **a start and an end marker** for season-long programs (5+ weekdays, no days over more than a week, or more than 40 sessions to list, LSW's travel teams).
  - **One entry per program per day:** age groups, divisions and sessions of one parent merge under the parent's name, each listed with its own time; the same-named program on two LeagueApps sites at one venue merges, at two venues stays apart (Salt City's Hopkins Road vs Carrier Park). Date-only child names ("Oct 16th, 2026") are not repeated as groups.
  - **Register button** in the pop-up, only while registration is open by the Programs module's own rules (not cancelled, closed, sold out, not yet open, not already over); a parent program registers through its own page. **Program details** links the LeagueApps program page when it differs. Private and cancelled programs never show.
  - **Calendar tab → Program dates:** on/off, program types (Camps, Clinics, Classes, Leagues, Tournaments, Events), *Every session / First day only / First and last day*, Register button on/off and its text, Program details text, and **Registration deadlines** (off by default; a midnight close is shown on the last day you can still register). A one-team calendar ("Only the teams I pick") stays that team's schedule.
  - **Visitors:** the team dropdown gains a **Programs** group, so a parent picks "Fall Skills Clinic" the same way as "14 Sunrise" (values are prefixed `t:`/`p:` so a team called "p:..." cannot collide); it lists only programs that still have a date on the calendar. Leagues use the Games colour; camps, clinics, classes and events the "Practices, camps, clinics and everything else" colour.
  - **Editors only:** a note when a program's title date disagrees with its LeagueApps start date (Inspire's "10/13" session starts 10/6 in LeagueApps); the calendar shows LeagueApps' date so the partner fixes the source.
- Reviewed by an independent pass: no security findings; 5 MEDIUM + 6 LOW date/merge findings, all fixed, each pinned by a test that fails without its fix. New `tests/calendar-program-dates-test.php` (42 checks, fixtures copied from the real feeds); `tests/calendar-feed-test.php` unchanged and passing. Dry run over six live feeds (up to 256 programs, 3-7 ms); real WordPress + Beaver Builder render on LP7 (no PHP notices, no JS errors, contrast gate 0 calendar failures desktop + mobile).

---

## [1.10.35] - 2026-10-16
### Added
- **LeagueApps Calendar: a new Beaver Builder module** (category LeagueApps, next to LeagueApps Programs). A club's LeagueApps team schedules (tournaments, games, practices) as a **month calendar** and an **upcoming list**, with a **team filter** grouped by age and an **event pop-up** (date, time, venue, the teams going, an *Event website* button when the event links one, and *Directions* to the venue). Built from Inspire CLE Volleyball's preview (Alipio, 2026-10-16: *"i want to see beaver module + style tab, make it partner friendly"*). Opt-in under Features > LeagueApps Modules; it reads the LeagueApps site ID and key already saved on the LeagueApps tab, so nothing about LeagueApps is typed into a page.
  - **Calendar tab:** sites (all or pick), event types, teams (all or pick, for a single-team calendar on a team page), the view on computers and on phones (phones default to the list; the month view there shows a dot per busy day and lists the tapped day underneath), Month/List switch and its labels, events per day before "+ more", the team dropdown and its wording, the teams list and when it folds, button texts (blank hides a button) and the empty / note messages.
  - **Style tab:** main colour and the text on it, accent line, text, small text, Tournament / Game / Other colours, event style (soft fill, outline, side bar), grid lines, day and weekday backgrounds, day height, corner rounding, and typography for the month title and event names. **Every colour left blank follows Global Styles.**
  - **Readable whatever colour a partner picks.** Event tints and their label colour are worked out in PHP as plain hex with a 4.5:1 loop, the text on the main colour is chosen for contrast (white, or dark when white falls short: LP7's green #069e33 gets dark text, 4.89:1), and the main colour used as text on white is darkened until it passes (#05862b on LP7, 4.72:1). Measured on LP7 and Inspire; contrast gate 0 calendar failures desktop + mobile.
  - **Theme-proof controls:** buttons carry Beaver Builder's own `fl-content-ui-button` opt-out from Global Styles button rules, and every rule is scoped one level above BB's `button:focus` and `.fl-builder-content a:not(...)` link colour, which otherwise repainted the controls orange/uppercase and turned the pop-up's button text into its own background colour (found on LP7 and Inspire).
- **How it treats LeagueApps** (`includes/class-ds-calendar-data.php`). LeagueApps has no site-level schedule endpoint, so a calendar is every program's `/schedule`, merged. The program list comes through `DS_Programs_Data::raw()` (the table's cache, lock and back-off: a page with both modules costs one listing call). Each program's schedule is stored per site with its own clock: fresh an hour, "Schedule Not Found" remembered six hours, a failure retried on an escalating timer (5 minutes doubling to an hour) while it keeps its last good schedule. A refresh asks only programs that are due, in parallel batches of 8, inside a 15-second budget; it stops at the first batch nobody answered and at once on a 429 (the site then holds for Retry-After, 5 minutes to an hour). One refresh at a time per site set through an atomic `INSERT IGNORE` lock with dead-lock takeover. **Visitors never wait once a copy exists**: an expired calendar is served from its last copy while a one-off `ds_calendar_refresh` cron job refreshes it. "Refresh LeagueApps listings" refetches only schedules over 10 minutes old. Measured on LP7 against Inspire's real feed: first load 20 + 1 requests; an hour later 7 requests in 401 ms in the background, the page itself 0.10 s. Every refresh is one line in the LeagueApps tab's Feed activity with its real request count (counted as requests, not as listing fetches, so it cannot trip the Programs budget check).
- **Security:** the API key stays server-side (never in markup, JSON or logs); LeagueApps text is tag-stripped and every value the script interpolates is HTML-escaped; event links are http(s) only (`javascript:` and `data:` dropped); the inline JSON uses the HEX flags so no LeagueApps text can close its `<script>`; colour settings pass `DS_Module_UI::color()` and units are clamped ints. Requests honour `WP_HTTP_BLOCK_EXTERNAL`, proxies and `pre_http_request` filters (one at a time through the WP HTTP API on such sites).
- **Data rules:** LeagueApps epochs are Eastern wall-clock and are read that way; games use `startTime/endTime`, events `startDate/endDate`; midnight-to-midnight and midnight-to-23:59 are all day and span their days; a timed event across midnight shows on each day with day names; the all-day and timed copies LeagueApps keeps for the same team and day merge (timed wins), as do age-specific titles ("Winter Warm-Up (Saturday-Sunday)", "Winter Warm-Up*"); past months are pruned before storage; at most 3,000 events.
- Reviewed by an independent pass before release: 2 HIGH and 5 MEDIUM load findings (no stop on timeouts, whole-set refetch on one failing program, 23:59 all-day, unpruned past events, non-atomic lock, per-combination refetch, flush abuse), all fixed and each pinned by a test that fails without the fix. New `tests/calendar-feed-test.php` (43 checks). Uninstall clears the calendar's stores, locks and queued jobs.

---

## [1.10.34] - 2026-10-16
### Changed
- **A site that is still being BUILT no longer emails for our own build work.** Alipio, 2026-10-16: *"im fed up with this, staging link, we have staging link because we are continuesly creating partner website, it keep notifying us."* Measured first, over 90 days of Design Shop HQ findings: temp-URL hosts produced **99 alerts across 63 sites and not one was ever verdict `real`**, while **all 204** real compromises were on live custom domains. Three good rules simply cannot tell a build from an intrusion — a new site-specific mu-plugin, a build script or `_dsmig_*` dir in the web root, and the partner's own staff being made administrators at handover (goldstarlax raised three of those in 70 seconds on 2026-10-15).
  - **This is a notification policy, never a detection policy.** On a pre-launch site the four build-shaped findings are demoted to `REVIEW`, which is the same mechanism the web-root scan already uses for a repeat entry: they stay in the findings array, so **HQ still receives every one of them** through `ds_tripwire_checked`. They are delivered to the dashboard instead of the inbox.
  - **Nothing malware-shaped is ever suppressed, anywhere.** A web shell found by behaviour, a known-bad hash, a guard `.htaccess`, a doubled-directory nest, an attacker toolbox folder and a fake Search Console token all still mail from a build site, because a build site can absolutely be compromised — it has simply never been compromised through those four rules.
  - **Lifecycle is read from `home_url()`**, which is the signal we already trust: launching *is* moving `home_url()` to the partner's domain (QA-REVIEW F7/H11), so launch re-arms everything automatically with no flag to remember to clear. `*.wpenginepowered.com`, `*.flywheelsites.com`, `.local`, `.test` and `localhost` count as pre-launch; a hostname that merely *contains* one of those strings does not.
  - `DS_Tripwire::alert()` gains a record-only mode so the immediate new-administrator alert can reach HQ without mailing, and every suppression writes `ds_tripwire_prelaunch_quiet` (time, host, how many held) — a scanner that goes quiet has to be able to say why.
  - New: `tests/tripwire-prelaunch-test.php` (26 checks). Beyond the happy path it pins the safety line: **eight real malware strings from this fleet must still mail**, a live domain must never read as pre-launch, suffix spoofs (`wpenginepowered.com.evil.net`, `notwpenginepowered.com`) must not match, and `BUILD_NOISE` must stay at four entries with nothing malware-shaped in it.

---

## [1.10.33] - 2026-10-14
### Fixed
- **Three Tripwire rules that mailed CRITICAL for files that were never malware.** Measured over 30 days of Design Shop HQ findings before changing anything: these three classes produced **25 findings across 10 sites and have never once been a true positive** (every one closed `ours` or `vendor`). The two noisiest classes overall — the character-table rule and web-root strays — were deliberately left alone, because each *has* caught real malware; those stay suppressed by known-good hash, never by softening a rule.
  - **`.maintenance` is WordPress's own updater marker** (#295). Core writes it when an update starts and deletes it when the update ends, so any scan landing in that window sees it legitimately; 3hlhockey.com raised HIGH on a **33-byte** file, exactly core's `<?php $upgrading = <10-digit epoch>; ?>`. `includes/ds-scan-engine.php` already recognised the shape and said nothing — `DS_Tripwire::scan_root()`'s web-root inventory never learned it, so one rule cleared the file while the other alerted. It is matched by **shape**, not added to `ROOT_ALLOW` by name, which would wave through a web shell called `.maintenance`.
    - **Review caught a hole in the first cut:** `wp-includes/load.php` line 444 does `require ABSPATH . '.maintenance'`, so WordPress *executes* this file every request while it exists. The first version read only the first 512 bytes and the pattern's trailing `\s*` accepts padding, so a marker followed by ~490 bytes of whitespace and a payload past byte 512 matched, was skipped, and core would have run it. Now bounded on `filesize()` first (refuse above 256 bytes) and matched against the **whole** file with a `strlen` check that the read completed. The engine copy was checked for the same bug and does not have it.
  - **A whole-site backup archive is not a polyglot** (#291). A backup contains every `.php` file on the site because that is its job, so "`<?php` appears inside it" is guaranteed and carries no information. thepaohio.com mailed one CRITICAL per WP Staging backup (two 2.1 GB archives). **No hash can fix this class** — the archive md5 changes with every backup — so the rule itself had to learn.
    - **Review tightened it:** the first cut keyed on the extension alone, and on a binary the polyglot test is the *only* test the engine runs, so that gave a free content check to any binary an attacker simply names `.wpstg`. The file must now also open with WP Staging's `wpstg` magic bytes. `.wpress` was dropped — no fleet sample and no magic string to verify, so nothing can earn the exemption.
  - **`.disabled` and `.moved-to-functions` are disable conventions too** (#299). We disable a mu-plugin by renaming it; the engine knew only `.off`, so timetosign's `tts-dev-home.php.disabled` mailed **5 CRITICALs in six days** and dspowerfc's `dcp-rdc-tweaks.php.moved-to-functions` did the same. The reasoning already written for `.off` is about the **extension**, not the name: no web server hands any of them to PHP-FPM. `.bak`, `.old` and `.save` are deliberately excluded — attackers use them and some servers serve them.
  - Every carve-out waives **polyglot/position credit only, never behaviour**, so a shell renamed into any of these still convicts on what it does. New: `tests/tripwire-maintenance-test.php` (10), `tests/scan-backup-archive-test.php` (4), `tests/scan-disable-suffix-test.php` (9). Each contains assertions that **fail against the previous code** — 8/2 then 10/0 for the `.maintenance` prefix attack, 3/1 then 4/0 for the `.wpstg` naming attack — because a test that passes against the broken version proves nothing.

---

## [1.10.32] - 2026-10-09
### Fixed
- **ds-menu: the mobile drill drawer's top-level labels were invisible on a dark drawer** (Alipio, 2026-10-09, from a partner-facing screenshot of absolutevb.com the day after launch: *"why we keep having contrast issue in mobile menu after launch"*). Measured **1.14:1** there (`rgb(20,20,20)` on `rgb(33,33,33)`) across all 8 top-level items, and **1.12:1** on dsstormbball on 2026-09-22, where it was patched per-site with scoped CSS and the cause was never fixed upstream.
  - **Cause:** `frontend.css.php` emitted a colour for `.ds-drill-panel:not(.is-root) .ds-drill-row` and for `.is-root .ds-drill-row:hover`, but **never a resting colour for `.is-root`**. The label is a `<span>` inside a `<button>`, so with no rule of its own it inherited Beaver Builder's global button TEXT colour. Any site whose global button text is dark (the normal fix for AA on a light brand button) therefore got a dark menu on a dark drawer. The one item with no children renders as an `<a>`, not a `<button>`, which is why a single label stayed white and the rest went dark.
  - **Fix:** emit the resting colour for root rows from `overlay_text` (`$otext`, which always resolves and defaults to white), naming `.ds-drill-label` explicitly because BB's `button *` paints the span rather than the button. The deeper panels' `overlay_subtext` rule now names the label for the same reason. `.ds-drill-cta` stays excluded, so the CTA pill is never repainted, and the existing `overlay_text_hover` rule is untouched.
  - Fleet-wide: every site using the drill drawer (the default mobile style) with a dark global button text colour was affected. No site-level change is needed after updating; sites carrying the dsstormbball-style scoped CSS workaround can drop it.
  - New: `tests/ds-menu-drill-root-colour-test.php` (9 checks: the root label and row get a colour, it follows `overlay_text` rather than a hardcoded value, the sub-panels still follow `overlay_subtext`, the CTA is never targeted, the hover rule survives, and `mobile_menu_style=overlay` emits no drill rules). **4 of the 9 fail against the previous template.**

## [1.10.31] - 2026-10-08
### Changed
- **LeagueApps Table: settings say "color", and the header's color field is "Header background color"** (Zay, 2026-10-07: "Please update this in the table to say \"color\" and lets say header background color"). Every label and help line in the Table module's Style tab used the British "colour"; all 13 now read "color", and Header row > "Header colour" is now "Header background color" so it is clear it paints the band, not the text. Wording only: no setting key changed, so every saved table looks and behaves exactly as before.

## [1.10.30] - 2026-10-08
### Added
- **Programs: a Locations scope, so one page can list one location out of a region** (Tiny Troops Soccer, ticket 464663, 2026-10-06). One LeagueApps site often covers many locations: Tiny Troops' Eastern site alone holds Fort Bragg, Camp Lejeune, Quantico, Shaw AFB, Fort Belvoir and more, and each base has its own page. The hosted widget scopes those pages with a hidden Location filter. The module could only scope by site, so a base page listed the whole region, which blocked the module from replacing the widget there.
  - **New field, Programs tab > What to show > Locations:** one entry per line. A program is listed when its LeagueApps location **contains** one of the entries, case-insensitively, so "Fort Bragg" keeps every Fort Bragg field and a new field added at that base later is picked up without editing the page. Several lines combine as OR. Pasting the hosted widget's exact location names also works and gives the same rows.
  - Lines are **not** split on commas, because a location name can hold one ("Fort Bragg, NC"). A field renamed in LeagueApps away from the base name (Tiny Troops' "Fort Liberty/... Formerly Ft Bragg") is not caught by the base name and needs its own line; the help text says so.
  - A program with no location is left out while a scope is set. **Blank (the default) lists every location, so every existing module renders exactly as before.**
  - New: `tests/programs-location-scope-test.php` (15 checks on the real Tiny Troops Eastern location names, reading the two helpers out of the shipped module file rather than a copy). The other Programs tests still pass (feed, group-sort 15/15, season-links 17/17).

- **Programs: a "Show filters" switch** (Filters tab > Filter bar, default Yes, so existing modules are unchanged). Turning the filters off used to mean deleting every filter row, and Beaver Builder's Add button works by copying the last row, so with none left it did nothing and the filters could not be added back (found on the Tiny Troops test page, 2026-10-08). The switch keeps the rows and hides them; the bar above the list disappears when filters, search, count and sorting are all off.
- **Tripwire allow list:** two entries for thepaohio.com's WP Staging backup archives (PR #294, merged after 1.10.29 without a version of its own). A stopgap until PR #291; a new backup on that site alerts again.

## [1.10.29] - 2026-10-06
### Fixed
- **Programs: a main program's sub-programs stay grouped under it whatever the sort order** (Absolute VB, reported by the partner 2026-10-06, raised by Iris). Benji created a new six-session registration and saw the main program with **only 3 of its 7 sub-programs**, the other 4 rendering under a different program entirely ("2026 LL/JJ/AA Winter Program, which is not even correct").
  - **Cause:** the row comparator ordered **groups** by **each row's own `startTs`**, which is not a group-consistent order. The boys series starts Oct 16 and runs to Nov 20; the winter program starts Oct 24, so it sorted between that series' Oct 23 and Oct 30 sessions, split the group, and stranded the remaining sub-programs below it where they read as the winter program's own.
  - **"Program name A to Z" was unaffected only by luck:** `program` holds the master's name on every row in a group, so that cross-group key is constant within a group. The date key was not. Switching to A to Z is the workaround those sites are on.
  - **Fix:** a group's place in the list is now the **group's own start**, taken as the earliest start in it, and every row in that group compares on it. `date_desc` is now the exact reverse of `date_asc` rather than a different grouping.
  - **The same defect was in the client-side sort**, which ordered every row flat with no knowledge of `data-parent`, so a column header or the sort select split groups the same way. `sorted()` now orders the main programs and keeps each sub-program directly under its own parent.
  - Verified read-only against the live feed that produced the report: 1 split group before, **0 after across all three orders**, all 8 rows of the boys series together, `date_desc` an exact reverse.
  - New: `tests/programs-group-sort-test.php` (15 checks on that real feed shape: no group split under any order, each group opens with its main program, group ordering by the group's own start, the partner's exact symptom, and an undated group). **4 of the 15 fail against the old comparator**, so the test genuinely guards the regression.

## [1.10.28] - 2026-10-06
### Added
- **CTA: Style 7, Program Pathway** (GH #288, KD). Numbered program cards: a large photo, an oversized outlined number (01, 02, 03) overlapping the photo's lower-left edge above a line in the same colour, a bold title with its category label beside it, and a description, on an optional faint vertical grid. It reads the **same Program Cards list as Style 6** (Image, Sub-heading as the label, Title, Description, Link); Date, Icon and Button Text stay Style 6 fields and are not shown, so a list can switch between the two styles without re-entry.
  - **The whole card is the link:** one `<a>` wraps photo, number and text; a link typed inside the description is removed so nothing nests; a "new window" link gets `target="_blank" rel="noopener noreferrer"`; a card with no link renders as plain content. Hover lifts the card, zooms the photo inside its frame and underlines the title; keyboard focus draws an outline; reduced motion turns the movement off.
  - **Numbering follows the cards shown:** an empty repeater row is skipped, so it neither leaves a gap nor uses up a number.
  - **Style tab (Style 7 only, `pp_*` keys):** Columns (3 / 2 / 1 by default) and Gap per breakpoint, Image Shape (square, 4:5, 3:4, 4:3, 16:9; always cropped, never stretched), Line Under Image, Grid Lines (on/off, colour), Card Hover (lift, zoom, none); Number Size per breakpoint, Fill, Outline colour and width; Title, Label and Description colour and typography. Defaults use the global tokens (headings, accent, body, primary, white), so no club's colours are built in. The number is set in the site's Global Styles heading font.
  - Styles 1 to 6 render byte-identically to 1.10.27 (HTML and node CSS, all six compared). Tested on PA Playmakers staging with three of its own photos: one row of 3 at 1440, 2 per row at 900, 1 at 390, equal card heights, number over the photo edge and clear of the title at every width, no sideways scroll. The contrast gate reads the number's white fill against the background (1.42:1); the glyph is drawn by its outline, measured 7.34:1 against the background, and the number is hidden from screen readers because each card's title names the link.

## [1.10.27] - 2026-10-06
### Changed
- **A repeat Tripwire alert email is skipped when Design Shop HQ has already closed it as a false alarm** (Alipio, 2026-10-06: "please do all your recommendation"). HQ already auto-closes a repeat of a false alarm on the dashboard; until now the site still emailed it every day.
  - Only the content scan can skip, and only when **every** file in the alert is one this site has already emailed about before, is not on the known-malware deny list, and has a path without whitespace or parentheses (so it cannot be misread as another file in the alert line). A new or changed file, an admin alert or a toolkit integrity alert always emails, so a first warning can never be silenced.
  - The site asks HQ **inside the same cron or WP-CLI run** that found it: the alert report goes straight to HQ with a fresh nonce (5 s timeout, state read under the send lock). The email is skipped only when HQ's reply is `mail=skip` **signed by HQ's key over this site's host and that nonce**, within 5 minutes. HQ answers skip only when every file matches one **a person** closed on that site as a vendor false positive or our own files, on path, size and the **full md5 on both sides** (HQ's own auto-closes are never evidence, and any "Malware found" at that path vetoes). Any other answer, no answer, a timeout, an HTTP error, a web request, a pending or retired link, or a busy sender emails at once. Nothing is held for later, so nothing can be lost or sent twice.
  - A skip is recorded in `ds_tripwire_last_skip` (time, tier, line count, HQ's reason). `ds_tripwire_last_notify` keeps meaning "the last email that left".
- **Alert reports to HQ carry each flagged file's full md5**, path and size (`findings[].file`), so HQ matches repeats on the whole hash. The email text still shows the short 8-character form.
- New: `tests/hq-mail-decision-test.php` (30 checks: signed skip; skip signed over another nonce / host / key / purpose (proof, checkin-now) / too old / unsigned; HQ 500, 409, 401, 403, 200 with ok=false, timeout; web context; a line without a file; pending; busy lock; retired; WP-CLI; failed wp_mail) and `tests/tripwire-repeat-test.php` (12 checks on the real content scan: first sighting, same day, next-day repeat with full md5, HQ says send, changed file, repeat plus new file, deny-listed hash, path with spaces/parentheses). All other suites unchanged.

## [1.10.26] - 2026-10-03
### Added
- **Design Shop HQ can roll out toolkit updates to connected sites, which install only signed official releases** (Alipio, 2026-10-03: "ok do an update make sure its double check"). HQ chooses WHEN, never WHAT:
  - HQ's reply to a site's own report may carry an update order, signed with HQ's key for that one install, valid for 15 minutes, for a newer stable version. Anything else is ignored and the reason is reported back.
  - The site then downloads that exact release itself from this repo's release download addresses (no API call), checks `ds-toolkit.zip.sig` (an Ed25519 signature by a release key whose private half is never on HQ) and both version lines in the zip, and installs the verified file with WordPress's own automatic updater: backup, a few seconds of maintenance mode, crash check and automatic rollback.
  - It runs from cron a few minutes after the order, holding WordPress's auto-update lock, and never downgrades: the installed version is checked again at run time and under the lock. GitHub or WordPress being busy is a wait, not a failed try; a version that fails 3 times is left alone. The result goes back to HQ with the next check-in.
  - Never on a multisite subsite, with `DISALLOW_FILE_MODS`, or on WordPress older than 6.6. Off switch: `define( 'DS_HQ_UPDATE_DISABLED', true );` in wp-config.php.
  - New: `features/class-ds-hq-update.php`, `tests/hq-update-test.php` (71 checks). Also proven in a real WordPress 7.1: rc build to release through the real upgrader, a release that fatals on load rolled back by WordPress (site stayed up), and an order skipped when the site had already been updated by hand.

## [1.10.25] - 2026-10-03
### Added
- **LeagueApps Table editor: sort a column, and select several cells to clear, copy or delete them** (Alipio, 2026-10-03: "add order option in a column also multiple select a cell and we could delete it multiple cells (row/columns)").
  - **Sort:** a column's menu has *Sort rows A to Z (low to high)* and *Sort rows Z to A (high to low)*. It re-orders the saved rows once, so it is the order visitors see unless they sort the table themselves. Numbers and prices sort as numbers ($80 before $900 before $1,250), dates as dates, text A to Z with digits in number order (U9 before U10); empty cells go last either way. Link and Button columns sort by their label; Image columns cannot be sorted. One undo puts the old order back.
  - **Select:** drag across cells, or Shift+click a cell, a row number or a column's menu button, to select a block; the corner selects everything. The block, its row numbers and its headings are highlighted.
  - **Act on it:** a bar above the grid shows what is selected and offers *Clear cells*, *Delete rows N to M* and *Delete N columns* (disabled when it would remove every column); Delete or Backspace clears the cells, Ctrl/Cmd+C copies them as tab-separated text that pastes into Excel, Google Sheets or back into the grid, Esc clears the selection. The row and column menus also offer the bulk delete when opened inside a selection. Every action is one undo.
  - Typed (manual) tables only; a table synced to a CSV or Google Sheet is still read-only in the editor. Nothing changes on the page a visitor sees. Tested in a browser harness that loads the shipped editor script and styles: 29 checks, no page errors.

## [1.10.24] - 2026-10-02
### Added
- **Tripwire reports to Design Shop HQ** (`features/class-ds-hq-link.php`). Every Tripwire alert is also sent to the Design Shop HQ dashboard, plus a daily check-in (toolkit version, last scan, content scan on/off, current findings), so the fleet shows on one page and a site that stops reporting shows as Silent. The email alert is unchanged and still goes first. Each site makes its own Ed25519 key pair (WordPress core's sodium_compat, so every PHP the fleet runs): the secret half stays in this site's `ds_hq_link` option and is never shown or sent; HQ stores only the public half, and every request is signed over "<install id>\n<time>\n<sha256 body>". The install id (`wpe:<install>`, `fw:<hash of DB name>`, `site:<hash>`, each with 4 hex of the table prefix) is recomputed on every use, so a blueprint clone, a migrated copy or a WP Staging copy makes a key of its own and tells HQ what it was copied from, while a launch (same install, new domain) keeps its key. HQ checks a new key or a new domain by calling `GET /wp-json/ds-toolkit/v1/hq-proof?n=<nonce>` on the claimed domain, which signs "dshq-proof\n<nonce>\n<host>" (that prefix can never be read as a report). A failed send is queued (newest 10) and retried; a key HQ retired is replaced by a fresh enrollment at most twice a day. Settings > DS Toolkit shows "Connected to Design Shop HQ since ..." with a Reconnect button and an on/off switch (`tripwire_hq_report`, default on). Tripwire gains two hooks, `ds_tripwire_alert` (after the alert email) and `ds_tripwire_checked` (at shutdown after the daily run), so a slow HQ can never delay the email. **Retire on HQ is final**: HQ answers a retired site with `retired` (403), and the site stops reporting and never re-enrolls by itself (otherwise a retired site would re-enroll and, being in the fleet records, come straight back). Only Reconnect on the site asks again, and that waits for an HQ admin. The settings card asks HQ `POST /tripwire/status` (at most every 5 minutes) so it shows Connected / Waiting / Retired as HQ sees it, not the last thing the site heard. **Check-in interval set on HQ**: besides the copy after each scan, the site checks in on its own timer (`ds_hq_link_checkin`, a single event re-armed after every send), at the interval HQ returns as `checkin_every` in every reply (15 min to 24 h, default 24 h until HQ says otherwise); a changed interval re-times the site at once. HQ's **Check in now** POSTs `/wp-json/ds-toolkit/v1/hq-checkin-now`, which sends one check-in immediately (at most once a minute, refused when retired; it can only make the site report to HQ, so it needs no key). A check-in sends the latest scan state and never starts a scan. The settings card shows when the next check-in is due. **Hardened after code review**: reports are never sent inside the request that raised the alert (a new-admin alert from a web request only queues them and schedules `ds_hq_link_flush`; the scans in cron send straight away), at most 5 per flush, each accepted report leaves the queue at once so a killed request never resends it, and one flush runs at a time (atomic `INSERT IGNORE` lock); a 409 replay clash between two senders is kept and retried instead of dropped; `hq-proof` and `hq-checkin-now` answer only calls signed with Design Shop HQ's own key (public half in `DS_HQ_Link::HQ_PUBKEY`) and give everyone else a 404, so they are no CPU amplifier, and the proof no longer returns the install id; the settings card's status call times out after 3 s; multisite subsites get distinct install ids; switching reporting off clears its cron events, and uninstall removes the key, queue, lock and events; `?array` instead of the implicitly nullable parameter PHP 8.4 deprecates. New `tests/hq-link-test.php` 54/54 on PHP 8.2 and 8.5; the three Tripwire suites unchanged and passing.

## [1.10.23] - 2026-10-01
### Added
- **Theme Setting > Buttons > Shape: Slant** (GH #282, KD). A parallelogram: both side edges lean the same way, where Angle slices opposite corners. The lean is a fixed 14px rather than a percentage, so a short REGISTER and a long EXPLORE OUR TEAMS lean at the same angle (KD's reference measures about 13px on a 54px button). It is one more preset in the existing shape system, so the admin preview, the live preview and the front end all read the same `clip` value, and it reaches every surface the other shapes reach, with the site's colours, hover colours and typography untouched; outline buttons stay square, as they do for Angle and Clip. Default, Angle and Clip emit byte-identical CSS to 1.10.22. Checked by injecting it into two live partner home pages (cityjuniorsvbc, absolutevbc; nothing written to either): 34 shaped buttons at 1440 and 390, no label past a slanted edge (smallest clearance 11.6px), hover recolours with the shape kept. The shape picker is now a 2x2 grid so the fourth card does not sit alone on a row.

## [1.10.22] - 2026-10-01
### Fixed
- **CTA: the Card Title and Card Eyebrow typography now preview live on every card style (GH #278).** Both fields are shared by Styles 1, 2, 3 and 5, and each style names its title and eyebrow differently, but the builder preview only targeted Style 1's classes (`.ds-cta-card-title`, `.ds-cta-card-eyebrow`). On a Style 2, 3 or 5 module, changing the font size moved nothing until the page was saved, so the control looked broken. The preview now lists every style's class; the saved CSS was already correct and is unchanged.
### Added
- **CTA Style 3 (Bento): Image Card Title typography** (Style > Bento). Image cards could only follow Card Title, so a design that wanted a larger feature card (Home 3's Register photo card at 64px beside 40px side cards) had to pin it with custom Layout CSS, and that rule then beat the Card Title setting with no way to change it from the module. KD found it on cityjuniorsvbc: Card Title set to 13px reached both text cards while the image card stayed at 64px. The new field is blank by default, and blank emits nothing, so image cards keep following Card Title on every existing module (node CSS byte-identical to 1.10.21 for the saved cityjuniorsvbc and Home 3 nodes). Set, it applies to image cards only, per breakpoint, at three classes so it outranks Card Title where both set a value. Measured against the page's real markup: Home 3's look expressed with this field (64px desktop and tablet, 32px phone) renders the same sizes at 1440, 900 and 390 as the template's custom rule does today.

## [1.10.21] - 2026-10-01
### Added
- **LeagueApps Programs: "View schedule" / "View standings" links for in-season programs.** The hosted LeagueApps listing widget this module replaces showed those two links on every program whose season was under way (`state` LIVE, its `showScheduleStandingLinks` setting) and dropped the register button once registration had closed. The module had neither, so after Salt City swapped its 15 widget pages (2026-09-25) nine in-season leagues showed only a register button leading to a closed sign-up; the partner was reopening registration so families could reach schedules (Salt City, 2026-09-30). A LIVE program now shows **View schedule** and **View standings** as text links under the register button, pointing at the program's own LeagueApps pages (`scheduleUrlHtml` / `standingsUrlHtml`, normalised to https), and keeps the register button (or Sold Out chip) only while registration is open. Only a link LeagueApps published renders; upcoming, cancelled (the Cancelled chip still outranks everything) and LIVE-without-links programs render exactly as before. Text links, not buttons (Alipio, 2026-10-01: "i like the link text"): row text colour underlined by default, because a brand accent can fail contrast on light rows (Salt City's #f57f29 is 2.64:1 on white); the selector is three classes deep so a theme `a` rule cannot repaint them. On phone cards they sit side by side under the button as 44px tap targets. New Style > Button fields: **Schedule & standings links** (show for in-season programs, the default / hide), the two link labels, and a link colour. New `tests/programs-season-links-test.php` 17/17 in plain PHP over the real `table.php`; the same test against 1.10.20 fails the assertions describing the new behaviour. `tests/programs-feed-test.php` unchanged and passing.

## [1.10.20] - 2026-09-29
### Added
- **DS Tripwire now reports a leftover DS Toolkit install folder.** The WP Engine fleet installer stages a release in `wp-content/upgrade/.dstk-new.<PID>` and sets the outgoing copy aside as `.dstk-prev.<PID>`, deleting both at the end of a successful run. A run killed mid-install (leash timeout, dropped SSH, container recycle) never fires its EXIT trap, so the folder stays, and after the two fixes that shipped on 2026-09-29 **nothing reported it**: the content scan skips `/wp-content/upgrade/` because it is WordPress own update scratch dir, and 1.10.19 ignores byte-identical copies of our own engine wherever they sit. Both of those are right on their own, and together they made a leftover invisible (Alipio, 2026-09-29: *"if it leave trace its good the tripwire notify me"*). The periodic check now lists `wp-content/plugins/` and `wp-content/upgrade/` for `.dstk-new.<digits>` / `.dstk-prev.<digits>` DIRECTORIES and reports any older than 1 hour as **HIGH** with a plain instruction: *"Leftover DS Toolkit install folder: wp-content/upgrade/.dstk-new.33 (2 h old). An update was interrupted; delete the folder."* HIGH and not CRITICAL because it is our own garbage rather than a shell, and the fix is a delete rather than an incident. Younger than an hour is silent, since that is an install in progress. Emails once per folder per day, then stays in state as REVIEW. This does not undo 1.10.19: that change stops a copy of our engine being called a *web shell*, this reports the *folder* as a leftover, by name and age, and both can be true at once. The shape matched is deliberately identical to the one the installer deletes, so the rule can never report a folder the installer refuses to remove and leave an alert that cannot be cleared. New `tests/tripwire-stale-staging-test.php` 23/23 in plain PHP over a throwaway web root, weighted toward the negative cases that would page the team during every normal install: `ds-toolkit` itself, an ordinary plugin, a 10-minute-old folder, `.dstk-newer`, `.dstk-new.abc` (no PID) and a `.dstk-new.55` FILE must all stay silent. The same test against 1.10.19 cannot find the method at all, so it is proven to test new behaviour.

## [1.10.19] - 2026-09-29
### Fixed
- **DS Tripwire no longer flags a copy of its own engine as a web shell.** The engine (`includes/ds-scan-engine.php`) and `features/class-ds-tripwire.php` carry every campaign marker they hunt for, so both are exempt from the content scan by their exact path. A byte-identical copy anywhere else was not: during the 1.10.16 WP Engine push the fleet installer staged each release in `wp-content/plugins/.dstk-new.<PID>/`, the hourly scan read that copy mid-install, and 71 sites mailed a false CRITICAL (2026-09-28). The scan now also skips any file whose md5 equals the RUNNING engine or Tripwire class, wherever it sits (a staging folder, a backup plugin's snapshot, a manual copy), and counts them as `content.own_copies` in `ds_tripwire_state`. Deliberately only those two files, never "anything that matches the toolkit": hashing the whole running plugin would also clear a toolkit file an attacker had modified in place. A copy from a different release (different hash), a tampered engine copy and a modified toolkit file all still alert. New `tests/tripwire-own-copy-test.php` runs the real content scan in plain PHP over a throwaway web root: 13/13, and the same scan on 1.10.18 fails the three staging assertions (the bug reproduced). The WP Engine installer itself now stages in `wp-content/upgrade/`, which the scan already skipped (fleet-audit, no release needed).

## [1.10.18] - 2026-09-29
### Changed
- **LeagueApps Programs: "List the main program, then its sub-programs" now nests the sub-programs under the main program.** In 1.10.17 that mode rendered every sub-program as a full row repeating the main program's bold name, so a series with six sessions read as seven unrelated programs. Now the main program's row is the parent line and each sub-program sits under it: its own name in the Program column, indented with a tree tick, regular weight, and its Age Group cell left blank rather than printing the name twice (it still shows there when the table has no Program column). The group behaves as one thing on the front end: sorting any column moves the main program and its sub-programs together (sub-programs carry the main program's sort values), a filter or search that matches the main program shows the whole group, one that matches only a sub-program shows the main program with the sub-programs that match, and the count says programs, not rows. On phone cards and in the Cards layout, where there is nothing to indent under, the main program's name becomes a small eyebrow above the sub-program's own name and the card badge is dropped. Table `.is-child` rows and `data-parent` carry it. The other two modes render byte-identically to 1.10.17 (HTML and CSS). Also: a tie in a descending sort no longer reverses row order. `tests/programs-feed-test.php` 103 -> 106; browser test of grouped sort, filter, search, count and the three layouts.

## [1.10.17] - 2026-09-29
### Added
- **LeagueApps Programs: a main program with sub-programs can now be listed as itself** (Alipio, 2026-09-29: "accommodate Master program not only sub program", found on absolutevbc's /register/). LeagueApps nests a tournament's age groups, and equally a clinic series' sessions or a camp's optional add-ons, under one main program, and it often puts the registration on the main program. The module only ever listed the sub-programs, with the main program's name in the Program column and never a row of its own, so absolutevbc's "Absolute NORTH 3rd-8th Grade: 2026 Fall Pre-Tryouts Clinic" showed as two Oct 4 sessions while four of its six sessions carry no registration link of their own, and "Winter 2027 D3 Elite Academic & D2 Impact College Camps" could only ever appear as five add-on rows. New Content > What to show > **Programs with sub-programs**: *List the sub-programs only* (the default, exactly what every existing module renders), *List the main program only* (its sub-programs fold into it), or *List the main program, then its sub-programs*. A main program's row takes its own dates, status and link, leads its group in the ordering, carries `is-master` on the row, and its price is its own fee when LeagueApps set one, otherwise the spread of its sub-programs' fees ("$30" when they all match, "$100-$700" when they differ). Its gender is its own unless LeagueApps left it unset or ANY and every sub-program agrees (absolutevbc's girls clinic series is ANY on the main program and Girls on every session, so the row says Girls, not Coed). A sub-program whose main program is not in the feed lists as itself in every mode, as before. Harness render of a module without the new setting is byte-identical to 1.10.16; `tests/programs-feed-test.php` 63 -> 96 assertions.

### Changed
- **LeagueApps Programs: age groups named by school grade now sort as ages, and same-age sub-programs by date.** "3rd-6th Grade", "7th & 8th Grade" and "12th Grade" ranked as "no age" and fell to alphabetical order, which put "Oct 4th" before "Sept 25th" within a grade and would have put 12th Grade before 7th. Grades now rank by their first number (U-forms and plain numbers unchanged), and rows of the same age order by date, then name.

## [1.10.16] - 2026-09-29
### Fixed
- **A background image whose address holds a bracket, quote or space no longer wipes the theme's CSS.** Same failure as the synced-colour fix in 1.10.12: the Beaver Builder theme writes each `fl-*-bg-image` into its skin LESS as an unquoted `url(...)`, so `photo (1).png` or `o'brien.png` (plain or `%20`-encoded) failed the whole compile and every page lost the theme CSS (builder pages boxed at 1140px). A space compiled, but into CSS that browsers drop. The theme is now handed the URL with `(`, `)`, `'`, `"` and spaces percent-encoded, which serves the same file (checked on ethosvolleybal: plain and encoded address return the same bytes). The stored value is not changed. Media-library uploads never contain these characters (WordPress strips them), so this covers addresses that arrive another way. `tests/theme-skin-color-test.php` grows to 48 assertions: 48/48 on BB theme 1.7.20, and its new control (a `( )` URL with the filter off) fails the compile.

---

## [1.10.15] - 2026-09-29
### Fixed
- **A cancelled program no longer prints "spots left".** The row said `SPOTS LEFT 15` next to the Cancelled label on dsstormbasketball.com, which is the same false advertisement as the register button was: there are no places to take. Cancelled rows now show the neutral dash, labelled "Not applicable" for screen readers. Sorting is unaffected (it reads the underlying value, not the rendered cell).
### Changed
- **The cancelled chip now has a visible edge.** Measured on the live page, its plate landed within **1.1:1** of the row behind it in both viewports, so the chip disappeared and the action column lost the rhythm the live buttons set. It gets a 1px inset shadow, which draws the edge without adding to the box height, so the chip still lines up with the buttons in the other rows.

---

## [1.10.14] - 2026-09-29
### Fixed
- **The cancelled chip's neutral colours now actually reach the page.** 1.10.13 put them in the module's static stylesheet, where they could never win: the register button's colours are emitted per node with `!important` (from Global Styles, the bb-theme Customizer button/accent mods, or the module's own Custom colours), so on dsstormbasketball.com the cancelled label kept rendering in full brand yellow. Verified against the live cascade, not assumed. The chip is now emitted in the same per-node CSS, immediately after the button rules and before the sold-out block, overriding the `background` shorthand as well as `background-color`. A partner who picked **Own colours** is emitted later still and keeps winning.

---

## [1.10.13] - 2026-09-29
### Changed
- **A cancelled program now looks inert instead of like a live button.** Following 1.10.11, the cancelled label kept the site's button colour at 55% opacity. On dsstormbasketball.com that made the called-off session the loudest element on the phone card, a full-width bright yellow bar that still read as a call to action, and the line through bold uppercase letterforms read as defacement rather than a state. The cancelled label is now a neutral inert chip (`#e9e9ea` / `#3a3a3f`, 9.3:1) with no strikethrough. The struck-through card price went too: a line through a price reads as a discount, so cancelled rows just fade it, matching sold out. Sold-out styling is unchanged, and a partner who picked **Own colours** still overrides both (those rules are emitted `!important`).

---

## [1.10.12] - 2026-09-29
### Fixed
- **Saving a synced colour on Theme Setting no longer wipes the theme's CSS from every page.** Found on ethosvolleybal: every Beaver Builder page (home included) sat in a 1140px box with white gutters instead of running full width, and the "Skip to content" link showed at the top. The Base Page Background was set to the synced global colour, which Theme Setting stores as `var(--fl-global-base-page-background-color)` in the Beaver Builder theme's `fl-body-bg-color`. The theme compiles `uploads/bb-theme/skin-*.css` from that mod with LESS, which only reads `#rgb`/`#rrggbb`: it wrote `#var(...)`, the compile failed, no skin file was written, and BB theme 1.7.20 keeps linking the deleted file. The same happened with `rgb()`, `rgba()`, `#rgba` and `#rrggbbaa` (colours with opacity, GH #80) in `fl-body-bg-color` and `fl-content-bg-color`. The theme is now handed a plain hex through its `fl_theme_mods` filter (a synced colour resolves through the live palette, opacity is dropped, a fully transparent or unknown colour falls back to the theme default), while the stored value, which Theme Setting and its page-band CSS read, keeps what was picked. A site already in this state rebuilds its skin on the next page view after updating. `tests/theme-skin-color-test.php` compiles the real skin in memory for every format: 33/33 pass on BB theme 1.7.20, and its control run (same value, filter off) fails the compile.

---

## [1.10.11] - 2026-09-29
### Fixed
- **A cancelled LeagueApps program no longer shows a live Register button.** Found on dsstormbasketball.com: the partner cancelled "5th/6th grade girls (7pm-8pm)" in LeagueApps and the Programs module kept advertising it with a blue **Register** button into the LeagueApps booking page. LeagueApps returns `registrationStatus: CANCELED` on that row but keeps serving its `programUrl`, and the module read only `SOLD_OUT`, so every other state fell through to the button. Cancelled rows now render a non-clickable, struck-through **Cancelled** label instead (the wording is a new **Text when cancelled** setting), carry `is-canceled` on the row, and sort last in the Register column. They reuse the existing sold-out look settings, so there is no second colour pair to configure, and a new **Hide cancelled programs** filter can drop them entirely (default: show them, marked). The `CANCELLED` spelling is accepted too. Cancelled outranks sold out. `tests/programs-feed-test.php` covers it (7 new assertions, no WordPress needed): all pass here, 4 of the 7 fail against 1.10.10.

---

## [1.10.10] - 2026-09-28
### Added
- **Team pages built in Beaver Builder, with guided drop areas** (Alipio: "able to partner drag and drop module but we need them have a guide that this is part that they will drag and drop it. and coach when they click a query loop module will show ... empty section they showing during beaver builder mode so that they can add module"). A Content Router route can be set to **Each post can be built in Beaver Builder**, with a **Starter Template**:
  - The first time a team is opened in Beaver Builder it starts from the starter (no Themer "Override" prompt), with its current Roster and Schedule copied in as Text Editor modules, so nothing is lost. Partners drag modules into each area; teams nobody has built keep the shared template.
  - **Drop Area (guide)**, a new builder-only module: a dashed "Drag your schedule here" box that visitors never see. On the live page an area holding only its heading and guide (or a loop with no results) is hidden with its heading; in the builder every area stays visible.
  - **Post Loop > Source > Related to this page (ACF relationship)**: loops the posts a relationship field on the page points to, in the order picked. The starter's Coaches area uses it with the staff cards (team_coach).
  - In the dashboard, a built team's Roster and Schedule boxes say "This team is built in Beaver Builder, so this content is edited on the page" with an Open in Beaver Builder button (Update keeps the stored values). Coaches stay a dashboard relationship field.
  - Default for every route stays **Always use this template**, so nothing changes until a route is switched. The post type must be ticked in Settings > Beaver Builder > Post Types.
  - Tested on ds-launchpad-7.local: every public page identical until a team was built; a real builder session seeded the starter (photo, three areas, roster copied, coach card), publishing switched only that team to its own layout, the empty Schedule area and an empty Coaches area hid on the live page and showed again once filled, photo and headings share one edge at 1440/768/390, the dashboard notice showed only on the built team, and the contrast gate matched the untouched template page.
### Fixed (QA pass)
- Seeding a team with both a Roster and a Schedule put the Schedule text in both areas (Beaver Builder hands back one shared defaults object). Each area now gets its own copy; checked with a team holding both.
- Post Loop "Related to this page" in a page column: on tablets (481px up to the phone breakpoint) the cards keep the Tablet column count, so one coach is no longer a page-tall card. Phones keep their own count.
- Post Loop settings: with Show Header = No, Button Text/Link and the divider width, colour and gap no longer show (Beaver Builder does not cascade toggles).
- Post Loop builder hint for an empty related loop names the field to fill ("Nothing is linked to this page yet. Pick entries in its "Team Coaches" field") instead of "No Staff entries published yet".

## [1.10.9] - 2026-09-28
### Fixed
- **"Open in new window" now opens a new tab on every card and link module.** A Beaver Builder link field with the new-window tick saves it in a sibling key (`prog_url_target`, `link_target`, `button_link_target`, ...), never inside the URL, and every `link_parts()` helper only looked inside the URL. So the tick was silently ignored on LeagueApps CTA (cards, grid cells, hero button, program cards), Post Loop (programs, sponsors, "see all" button), Carousel slides, Marquee items, Page Cards and Pathway stages, including where the field help text promises a new tab. Found on inspireclvb: the partner ticked it on the tryout "Register now" cards and they still opened in the same tab. Links saved without the tick are unchanged (`_self`), and the array/object link form still wins when it carries its own target. `tests/link-target-test.php` (8 assertions, no WordPress needed) passes here and fails 3 of 8 against 1.10.8.

---

## [1.10.8] - 2026-09-28
### Changed
- **Line thickness defaults to 2px** (Alipio: "update toolkit to default thickness of line is 2px"). A newly dropped LeagueApps Heading (Divider thickness), LeagueApps Divider (Thickness) and Team Detail (Divider thickness) starts at 2px instead of 3px, matching the Post Loop header divider, Pathway and OrgStats. Existing modules keep their line: every saved module stores its own value (on dslaunchpad7 all 81 do), and a module saved before the field existed is pinned to the old 3px, so nothing already on a site changes.

## [1.10.7] - 2026-09-28
### Security
- **The vendor check now works on WP Engine, where it was silently failing for the newest plugin version.** WP Engine hooks `pre_http_request` and answers WordPress's wordpress.org calls from its own artifact mirror, which trails the real index: on 2026-09-28 `google-site-kit` 1.188.0, published 09-21, was still `NoSuchKey` there while wordpress.org served it. Found in the 20-install pilot, where **every** install ran Site Kit 1.186-1.188 and the one on 1.188.0 did not verify. Smart Plugin Manager keeps WPE sites on the newest release, so the mirror is missing exactly the version installed - it failed precisely where it is needed most. On a 404 only, the manifest is now requested once from the canonical host with those filters lifted and restored in every exit path including a thrown one. Read-only, one small GET, cached a week. `content.vendor.canonical` counts how often the fallback was needed.

---

## [1.10.6] - 2026-09-28
### Security
- **DS Tripwire verifies a plugin's own files against the vendor, so a plugin update no longer mints a false alarm.** wordpress.org publishes per-file md5 for every plugin release (`downloads.wordpress.org/plugin-checksums/<slug>/<version>.json`). When a file scores, the content scan now asks whether the plugin that ships it declares that exact md5 at that exact path in the version installed, and clears it only on an exact hit.

  Why: a vendor false positive is one hash **per version, per file, per plugin**. On 2026-09-27 five CRITICALs stayed unread and four of them were one plugin's own code; clearing them by hand produced four allow-list releases (#245, #246, #247, #250) and still only covered the versions we happened to see. WP Engine auto-updates plugins, so on that half of the fleet a hand-curated list can never keep up.

  **This is not a name or path exemption.** Two shells in our own signature table live *inside* real, active plugins (`bb-plugin`'s mailerlite vendor tree, and `wpforms-lite/assets/images/entry-importer/`). The test is hash equality, exactly as `known_good_md5()` already does it, with the vendor answering instead of a curated list. Every other outcome leaves the finding standing: no manifest (premium plugins, and ds-toolkit itself), path not shipped at that version, path shipped but a different md5 (someone edited a vendor file), transport failure, or the per-run fetch budget spent.

  Costs nothing when nothing scores: the manifest is fetched only when a file actually scores, at most 6 per run with a 4s timeout, and a verified md5 is remembered for 7 days. `content.vendor` in the tripwire state counts each outcome, so the effect is measurable rather than assumed.

  Verified with 15 assertions against the live checksum service (`fleet-audit/bin/ds-vendor-selftest.php`, no WordPress and no site needed): the 5 real vendor files that alerted this week are cleared, and the wpforms-lite shell, the bb-plugin shell, a genuine vendor path carrying attacker content, our own plugin, a file outside any plugin folder, a mu-plugin, an empty hash, an unknown plugin, and a spent budget are all refused. `tests/tripwire-vendor-manifest-test.php` runs the same contract under WP-CLI. The engine selftest stays at 68 passed, 0 failed.

---

## [1.10.5] - 2026-09-28
### Changed
- **Content Router and Team Detail are offered only where they work** (Alipio: "Content router and Team detail still showing even its not needed in simple internal pages"). Both read the current context (the post type being viewed, or the team's own fields), so they belong in a Beaver Themer layout or a saved template (the Single Teams template is a saved template the Content Router inserts). The builder's module list now leaves them out on ordinary pages and posts. Existing instances anywhere keep rendering and still open their settings. Checked on dslaunchpad7: About Us lists 16 LeagueApps modules without the two, the Base Themer layout and the Single Teams template list all 18, and the team and About pages render the same before and after.
### Added
- **Hero Banner: SEO Tags** (Alipio: "the eyebrow sometimes the H1 ... and the headline is the span text or heading tag h2,h3,h4"). Content > SEO Tags, for the Hero and Page Banner styles, sets what the eyebrow (default Span) and the headline (default H1) render as: H1-H6, Paragraph, DIV or Span. It changes the markup only. Global Styles style headings more strongly than the hero's own rules, so each element's look is re-pinned whatever its tag, and a headline that is not an H1 gets the site's H1 typography from Theme Setting re-applied. Existing heroes keep Span / H1. Checked on dslaunchpad7: 96 tag / page / screen-width combinations looked identical to the Span / H1 original (and a control without the fix showed the difference), and all 12 hero modules' CSS was byte-identical. On muddogslacrosse.com and lamorugby.com no hero stores a tag and the new CSS changed none of the 10 hero texts checked.
- **Theme Setting can be opened to other users.** Settings > DS Toolkit > Theme Setting has "Open Theme Setting to other users", off by default. When on, anyone who can change the site's design (Administrators and the Partner role) gets the Theme Setting page and its pattern library; editors do not. The Home page templates inside it stay LeagueApps-only.

## [1.10.4] - 2026-09-28
### Changed
- **Post Loop: a newly dropped module fills its column, like other Beaver modules** (Alipio: "can we make the spacing content width fullwidth like other beaver modules ... deprecate that and other installation just retain the setting if it was build before"). Content Width has a new default, "Fill the column": the loop takes the column's width and its spacing comes from the Advanced tab, so a fresh module no longer needs anything on the Style tab to sit right. Boxed, Full width and Custom stay for modules already saved on them, in a "Width & Spacing (legacy)" block that only appears on those modules; choosing "Fill the column" retires it for that module. Modules saved before the setting existed keep rendering Boxed.
- **Post Loop: header divider defaults** match the design standard: Solid, 2px, "Global - Line Color", 24px space below. The colour arrives connected to the site's Line Color global when the site has one; otherwise it uses var(--fl-global-line-color). Existing modules keep the divider they were saved with.
- **Post Loop: the Style tab reads top to bottom** as the module renders: Header (heading colours, typography, button), the chosen layout's card sections, Card Typography, Card Border, Hover & Animation, Section (Section Background with the section border), then the legacy width block. The Section Background moved out of the header group.
- Proof on dslaunchpad7 (files swapped in, backed up, restored): the CSS of all 42 existing Post Loops was byte-identical before and after, all 290 fields kept their keys, and in the builder a new module showed the new defaults and no legacy block, while a legacy Full-width module kept its padding controls.

## [1.10.3] - 2026-09-28
### Changed
- **LeagueApps Heading: the Style tab is organised by element** (Alipio: "style tab is clunky ... I've already set sub heading hide but there's still [its styling] ... I need to set the divider hide also in style tab ... and I don't have option to change thickness of the divider if I set to hide"). Sections are now Heading, Sub-heading, Description, Style 2 Line & End Mark, Divider, Gradient & Outline Text, Spacing. The Sub-heading and Description sections show only when those elements are on, and the Divider on/off switch moved to Content > Text beside them, so hiding an element also clears its styling from the Style tab.
### Added
- **Style 2's line has its own Line Thickness and Line Colour.** It used to borrow the Divider's thickness and colour, which disappeared from the panel the moment the Divider was hidden. Both are blank by default and fall back to the Divider values, so every existing heading draws exactly the same line: the CSS of all 78 headings on dslaunchpad7 was byte-identical before and after, and the form keeps every existing key, type, default and option.

## [1.10.2] - 2026-09-28
### Changed
- **Post Loop: the Query tab reads top-down** (Alipio: "taxonomy filter should be place above. its more usable"). Posts (Source, Post Type, Include / Exclude Specific, Number of Posts), then Filter by Taxonomy, then Sort (Order By, Custom Field Key, Order), then More Filters (From / To Date, Keyword, Offset, Exclude Current Post; collapsed), then When There Are No Results (collapsed). Date Format moved to Content > Layout and shows only for the layouts that print a date (News Featured, News Grid, Custom). With Source set to "Current archive" the taxonomy, sort and filter sections hide, since an archive ignores them. Order labels read "Descending (Z to A, newest first)" / "Ascending (A to Z, oldest first)" so they make sense for Title and Menu Order too. A pure reorganisation: all 290 fields keep their key, type, default and options (compared on dslaunchpad7 before and after), so every saved Post Loop renders exactly as before.

## [1.10.1] - 2026-09-28
### Fixed
- **Post Loop: Manage entries lists entries in the same order the loop shows them.** When entries tie on the sort field (every staff entry at menu order 0, the usual case until someone drags them), the loop's query left the tie to the database, which returned the oldest first, while the Manage entries panel broke ties newest first. On dslaunchpad7's Staff page a new entry sat at the top of the panel and at the bottom of the page. Both now sort by the loop's field, then by ID ascending, which is what the database already returned, so no live page changes order.

## [1.10.0] - 2026-09-28
First published as 1.9.167 the same day and renumbered to 1.10.0 for its new modules (Table, Device, Home templates, Pattern library, Loop manager) and security changes. The code is identical to 1.9.167 apart from the version number.

### Security
- **Test scripts do nothing over HTTP** (pre-release audit 2026-09-27). `tests/` ships in the release zip, and a direct request to a test file could fatal with a server path in the error or run its own stub WordPress. Every test now exits unless it runs from the command line (`wp eval-file` or `php`).
- **LeagueApps Table hardening from the pre-release audit (2026-09-27).**
  - **Link fetch can no longer reach the server's own network.** `wp_safe_remote_get()` checks a host once and cURL then resolves it again, so a rebinding DNS name, an AAAA record for `::1` or a redirect could have made the server fetch an internal address and show it on a page. Each hop now resolves every A and AAAA address, refuses the request unless all are public (private, loopback, link-local and cloud metadata, CGNAT, NAT64 and reserved ranges refused), pins cURL to the checked address, and follows redirects by hand so each new host is checked. Error messages no longer echo network detail.
  - **Uploads:** a `.csv` that contains PHP is refused on both a new upload and "Upload new version", and a file core blanked as HTML or PHP is no longer re-allowed as text. Reading a CSV from the Media Library needs `upload_files`, and only text-type attachments are read.
  - **CSV export** (editor and server) prefixes an apostrophe on cells that would run as formulas in Excel (`=`, `+`, `-`, `@`), leaving plain numbers alone.
- **Manage entries: a change set only runs when the server signed it** (pre-release audit 2026-09-27). The "held to the rights of whoever made the change" check trusted a user id carried inside the saved settings, and only Beaver Builder 2.11+ re-stamped it on save, so on BB 2.10 sites (and through a copied or aliased module on any version) an Author could plant changes that would run with an admin's rights when the admin published. Saving the module now signs the change set for the saving user with the site's secret (in the module's `update()`, which every BB version runs, as well as the 2.11 save filter), and publish refuses any set whose signature is missing or does not match. Builder and Themer templates are never managed from a loop (trashing a global template would break every page using it), and terms are only set in taxonomies the user may assign. `tests/loop-manager-test.php`: 57 checks.
- **Pattern library: only LeagueApps users can write pattern files** (the same gate as the Theme Setting page it serves; before, any user with `edit_posts` and the nonce could), and the opacity, size and line weight are rounded to the panel's slider steps, so the same look always names the same file instead of piling up near-duplicates in `uploads/ds-patterns/`. Unused HTML-string code removed from the panel script (pre-release audit 2026-09-27). `tests/pattern-library-test.php`: 3 checks.
### Added
- **Theme Setting > Home page: pick the home page layout of a new build.** (Alipio, 2026-09-27: "home page template picker"; "this will only use in staging site or development site and should work only for dsl 7 and above"; "other dev can edit it. we might hide this for non leagueapps email"; "let the current home page template be template option 1").
  - **Templates are ordinary Beaver Builder layout templates** in the template category **Home**, so any LeagueApps dev can open and edit one in the builder, and the blueprint carries them into every build. ds-launchpad-7's current home page is the first one ("Home 1 · LP7 default").
  - **Preview** shows a template on the site's front page in the Theme Setting preview, with this site's colours, logo, fonts and hero content, and nothing saved. **Apply** replaces the front page layout, keeping the hero's heading, text, buttons, stats and photos or video (styling stays the template's), after backing the current layout up; **Revert** restores it exactly. Only the template's layout CSS and JS are taken, never its page settings (title, slug, status), so a template saved from another page cannot rename the home page. Apply refuses while someone else has the home page open in the builder.
  - **Where it shows:** blueprint 7+ only (`min_blueprint => 7`; ds-launchpad-7 is now stamped 7), and the picker only on a development address (`.local`, `*.wpenginepowered.com`, `*.flywheelsites.com`, ...) until the site is marked launched ("This site has launched" in the section, or option `ds_site_launched`). A launched partner site never loads it. The Home templates stay hidden from non-LeagueApps users everywhere (template lists, the builder's Templates panel, opening or editing one by ID), after launch too.
  - **Traps found building it (each has a test):** a layout written with `update_post_meta()` to a key the post does not have yet is unslashed TWICE (the in-place unslash of the objects is followed by `add_metadata()`'s own), so the backup is written with `add_post_meta()`; Beaver Builder's first `get_layout_data()` call of a request returns the unfiltered layout and caches every node's settings from it, so the preview filters `fl_builder_layout_data` as well as the metadata.
  - **A template is the whole site look** (Alipio: "make sure home page 1 is save all option and one click button it will be back to all of it"; "the header template will be affected on this kind of changes"). Besides its layout (the home page), a template holds the site header and footer (their layouts, layout CSS and Themer settings such as sticky and overlay) and the Theme Setting design options (Global Styles colours and typography, backgrounds, banner, corner radius, outlines, custom CSS, button shape). Partner identity (favicon, social card) and custom JavaScript are never part of one. Apply sets all of it; Revert puts all of it back; applying the template a site was saved from returns it byte for byte (proven on ds-launchpad-7 across 21 stored items: home page live and draft copies and settings, header, footer, Global Styles, every theme mod, button style). **Save site here** stores the current site into a template, **Save the current site as a new template** makes a new one, and the template in use can be **Re-applied** after it was edited. Preview shows a template's header, footer and design too.
  - **Home 2 · Floating header** (Colorado Bears reference): a white pill header floating over the hero with the logo badge on its end and the top bar above it (hidden once the page scrolls), a centred hero fading into the dark band with a brand stripe, a centred intro, two photo panels, news, dark bands with white feature cards, commits and alumni, a word tape and a follow row. The floating header also moves every inner-page banner below the pill.
  - Theme Setting gains two extension points for this: the `ds_theme_setting_sections` filter and the `ds_theme_setting_extra_sections` action, plus `window.dsTsApi.load()` for driving the preview.
  - Tests: `tests/home-templates-test.php` (38: the gate, saving the site into a new template, applying header / footer / design and reverting them exactly, a page byte-identical after applying the template saved from it (draft included),, who sees Home templates, hero carried and styling kept, page settings kept, backslashes kept in the backup, exact revert, lock refusal; temporary page and users only). End to end on ds-launchpad-7 (17 checks, applying to the real home page and reverting it byte-identical).
- **LeagueApps Table: a Beaver Builder module for schedules, fees, rosters and standings.** (Alipio, 2026-09-26: "an easy way to create table using beaver UI they can also upload CSV. make sure its ajax and well sync"). Sample: the Tryout Schedule section on ds-launchpad-7's Tryouts page.
  - **Three sources.** Rows typed into a spreadsheet-style editor inside the settings panel, a CSV file in the Media Library that the table stays synced to, or a CSV / Google Sheets link fetched on a timer (every 5 minutes to daily). In the editor, Tab and Enter move between cells, a block pasted from Excel or Google Sheets spreads across cells (adding rows and columns as needed), there are 40 steps of undo, row and column menus (insert, move, delete, align, keep on one line, hide on phones), CSV import (replace or add below) and export, and a full-screen mode for big tables. Every change reaches the builder preview without a reload.
  - **CSV and sync, all over AJAX.** Importing a CSV into the editor reads the file and keeps nothing on the server, so a roster CSV never sits in the Media Library at a public URL with columns the table left out; the file is stored only when "Keep synced to this file" is chosen. "Upload new version" overwrites that file in place (same attachment, same URL), so every table synced to it updates without republishing the page. A Google Sheets share link is turned into its CSV export link. Fetched copies are cached for the chosen interval, the last copy that loaded is kept (no expiry) and served when the sheet cannot be reached, a lock stops two visitors fetching at once, a failure backs off for a minute, and "Refresh now" fetches a link at most once every 20 seconds. Parsing handles a byte-order mark, Windows-1252 exports from Excel, comma, semicolon, tab and pipe delimiters, and quoted commas and line breaks, and caps a file at 5,000 rows, 50 columns, 2 MB and 30,000 cells in all.
  - **On the page.** Sortable columns that sort numbers, prices, dates and times as such (first to last, last to first, then back to the typed order), optional search with a no-match message, a row count, pagination, and on phones either stacked cards (every value labelled with its column, plus a sort dropdown) or a table that scrolls sideways. Web addresses and email addresses in cells become links, and cell text is escaped.
  - **Style.** Five presets (Striped, Bordered, Minimal, Framed, Brand) act as a base layer that any Style field overrides; the header background is From the preset, None or Pick a colour; colour fields take global colours; the header and rows have their own typography. The sort headings and pager are reset against the theme's global Button style, so they never render as filled buttons. The module requests the bold (700) face of the fonts it uses, because Beaver Builder loads only the weights its settings name and the browser otherwise fakes the bold.
  - **Images, links and buttons in cells** (Alipio, 2026-09-27: "how can we add image or url on the cell?"). Each column has a Type in its menu: Text, Image, Link or Button. An Image cell holds a Media Library image (a "Choose" button in the editor, with a thumbnail) or an image address (a Google Drive share link is turned into its public thumbnail); `image | address` makes it clickable. A Link or Button cell holds `Label | address` or `[Label](address)`, and a lone address takes the column heading as its label; Buttons use the site Button style (small by default). Any Text cell also takes inline `[label](address)` links. Addresses are limited to http(s), mailto, tel and site paths (`/register/`), so `javascript:` and `data:` never become links or images. Images lazy-load with fixed dimensions, keep the Media Library alt text or fall back to the row's first cell, and can be sized, rounded or circled, and fitted (logos) or cropped (photos) in Style > Images & buttons. Image columns are not sortable; Link and Button columns sort and search by their label. On phones the image leads each card and a button spans it.
  - **Google Sheets "Publish to web" links sync** (Alipio, 2026-09-27: "the google sync not working"). A sheet link without a tab was rewritten to ask for `gid=0`, which is the tab whose ID is 0, not the first tab; a sheet whose first tab was added later has no such tab and Google answered 400, so a published CSV link that opened fine in a browser never synced. A tab is now requested only when the link names one (`#gid=` or `?gid=`); otherwise a published link fetches its published tab and a share link its first tab.
  - **Security and stability audit (2026-09-27).** Fixed before release:
    - **Pager labels could run script** (stored XSS): the Previous / Next text was put into the page as HTML, and an entity-encoded tag passes Beaver Builder's own filter for users without `unfiltered_html`. The labels are now escaped. Proven in a browser: the old script ran the payload, the new one shows it as text.
    - **Colour fields could inject CSS** (`#fff;}body{display:none`). The shared `DS_Module_UI::color()` now accepts only real colours (hex, rgb/hsl, `var(--x)` with a fallback, keywords) and returns nothing otherwise, which covers every LeagueApps module that uses it. Every colour value stored on ds-launchpad-7 comes out unchanged.
    - **Page weight:** every row is in the HTML (paging and search run in the browser), so a 5,000 x 50 table was a 30 MB page. Tables are now capped at 30,000 cells (3,000 rows of 10 columns); the editor says so when a table goes over, and a CSV import warns. Rows no longer repeat their text in `data-search` and text sort keys (the browser reads the cells), so the worst case is 3.3 MB.
    - **Link sync behind a page cache:** a cached page never runs PHP, so "Check every 5 minutes" did nothing for visitors. Publishing now records a page's synced links; a WP-Cron job fetches each one on its own schedule and clears that page's cache (WP Engine `WpeCommon`, plus a `ds_table_purge_post` hook) once per data change, never on a failed fetch. "Upload new version" clears every page showing that file.
    - **Sync correctness:** each table's own interval is honoured (two tables sharing a sheet no longer share one expiry), the last good copy never expires (a failed first fetch after a week no longer page-caches an empty table), a failed fetch now reports its error in the builder (it was dropped whenever an old copy existed), and cached rows are stored compressed (a 2 MB sheet was 3.6 MB, over a memcached object cache's 1 MB item limit).
    - **Large files:** a Media Library CSV is read only up to the 2 MB limit (any size was read into memory on every render); a cut is made at a line break, so accents are no longer garbled and no half row is imported; a header plus 5,000 rows keeps all 5,000.
    - **Cells:** an email inside a web address (`?ref=coach@club.org`) broke the link's markup; `Label | image` now shows the image with the label as alt text; `/u/0/` Google Sheets links convert.
    - **Endpoints:** the table AJAX actions also require Beaver Builder access, the link fetch is limited to 30 a minute per user, and it reads the link exactly as the module stores it (so "Refresh now" warms the cache visitors read).
  - **Storage.** The table is one hidden setting holding `dst1:` plus base64 JSON, because Beaver Builder turns any setting that looks like JSON into objects on save.
  - **Tests.** `tests/table-data-test.php` (75 assertions: storage, CSV parsing, column types and sort keys, Google links, escaping, link / button / image cells and unsafe addresses, the cell budget, cut-off files, compressed caching, colour injection, and link freshness / last good copy / failure back-off with HTTP faked), `tests/table-sync-test.php` (10: what publishing records, and that the sync job clears a page's cache once per change and never on a failure) and `tests/table-ajax-test.php` (13: import keeps no file, and who may read, store or replace a CSV; the handler before the read-only import fails 4 of them), all run with `wp eval-file`. End to end in the real builder on ds-launchpad-7: 33 builder checks, 20 front-end checks and 30 for image / link / button columns (including picking an image from the Media Library).
- **Manage entries links to where the post type is managed.** A Post Loop showing Posts or Pages, which the in-builder manager does not edit, only said "This post type cannot be managed here" (Alipio, 2026-09-27: "add link to post type post where they manage post ... because you cant control in beaver"). It now says "Posts are edited in the dashboard, not in this box" with **Open the Posts list**, and a loop of a managed type (Staff, Teams, Athletes) shows the same link under its entries. The link opens the Nested Pages screen when Nested Pages manages that type (`admin.php?page=nestedpages-post`, `nestedpages` for pages), otherwise WordPress's own list, in a new tab, and only for users who can edit that type.
- **Post Loop: Manage entries, edit what a loop shows without the dashboard.** (Alipio, 2026-09-27: "click edit staff and more option will show, you can also order the staff in the list, any edits will sync to the staff post type"; "yes only when its publish"; "we can use this also for commitments, alumni"). A new section under Layout in the Post Loop settings lists every entry the loop's query covers (its post type and category filter), shown or hidden, in the loop's order. Each row opens a form built from the post type's ACF fields (text, email, URL, number, textarea, rich text, image, select, true/false, date; anything else links to the dashboard), plus name, photo, a simple rich-text bio (bold, italic, link, list), categories and a Show on the site switch. Entries can be added (a new one starts in the loop's category, so a new athlete on Commitments lands in Commitments), removed (to the Trash, restorable until you publish, never deleted) and reordered by dragging or with Move up / Move down.
  - **Nothing is written until the page is published.** Changes are held in the module (one hidden setting, `dsm1:` + base64 JSON) and written to the posts on Publish (`fl_builder_after_save_layout` with `$publish`), then cleared; Cancel or discarding the draft throws them away. The builder preview shows them straight away by overlaying the pending values on the loop's query and on the title, meta and featured-image reads while the module renders. Only fields that were actually changed are written, so an edit made in the dashboard meanwhile is kept.
  - Every write checks the user's rights for that post (edit, publish, delete, create); rich text keeps only p, br, strong, em, links and lists, with script and style blocks removed; select values must be one of the field's choices; images must be Media Library images. Order is written as `menu_order`, numbered so the loop shows the list top-down in whichever direction it sorts. Loops that share a post type share its order (Staff and Coaches; Commitments and Alumni).
  - **Security and stability audit (2026-09-27).** Fixed before release:
    - **Publishing stripped backslashes from every module on the page.** The change set was cleared with `update_post_meta()`, which unslashes, so CSS like `content:"\201C"` and a `\d+` regex in an HTML module lost their backslashes in the live and draft layout. It now goes through Beaver Builder's own writer, which slashes first. Proven with a control: the old write turns `\201C` into `201C`, the new one keeps it.
    - **The panel could run script from a crafted change set** (stored XSS in the builder). The `dsm1:` base64 envelope passes Beaver Builder's kses check, and a Trash ID or rich-text value went into the panel as HTML. The server now re-cleans the change set when the module is saved (only numeric or `n<k>` keys, integer IDs, known statuses, text through the same cleaners as publishing, image URLs rebuilt from their IDs), the panel re-checks what it loads, looks rows up without building selectors from keys, and puts rich text into the editor through an allowlist. Proven in the builder: a planted payload ran with the old script and does nothing now.
    - **A change set is applied once.** Its hash is recorded before anything is written, so a restored revision, a History undo, a duplicated module, a global module's template or a retry after a timeout cannot replay it (re-trashing restored entries, creating new entries twice). It runs before Beaver Builder takes its revision, the publish's revisions are scrubbed, and a global module's template is cleared too.
    - **Changes are held to the rights of the person who made them** as well as the publisher's: the save stamps the author, so an admin publishing a page no longer carries out edits a lower role saved there.
    - **Rich text keeps its markup.** Saving now allows post markup (tables, headings, images) minus scripts, and text the simple box cannot hold (a Teams schedule table) is shown read-only with a link to the dashboard instead of being flattened. Names keep the inline markup the cards render (`<br>`, `<strong>`).
    - **Dragging only renumbers menu_order when the loop sorts by it**; other loops and Nested Pages of the same type are left alone. Terms beyond the 200 the panel lists are kept. The change set must be for the loop's own post type.
    - **Preview:** it only adds entries of the loop's type that the editor may edit (it could show any post by ID), cleans titles and fields like a publish, uses random preview IDs cached for a minute at most, and handles a loop inside another loop's template. An empty Include list no longer hid entries being shown again (found by the new tests).
    - **Smaller fixes:** Remove then Restore kept the entry in the list; the list follows the loop's Include / Exclude picks; numbers reject infinity; dates must be Ymd; multi-select fields link to the dashboard; the page is purged again after the entries change; the list request primes term and thumbnail caches.
  - Tests: `tests/loop-manager-test.php` (52 assertions: storage, per-type sanitizing, filters, payload cleaning, the author's rights, applied once, a duplicated module, backslashes kept, order only for menu_order loops, unlisted terms kept, preview limits, and that nothing is written without rights, for another post type or on a draft save; the write tests use temporary posts and delete them). End to end in the real builder on ds-launchpad-7 against a snapshot of the sample posts, restored after: 30 checks for Staff (preview before publish, Cancel discards, rename, fields, hide, Move up, drag, add with bio and photo, publish, order, remove / restore / Trash) and 10 for Commitments (category filter, image and select fields, new athlete in the page's category).
- **LeagueApps Device: images and videos inside a phone, tablet or desktop frame.** (Alipio, 2026-09-27: "make the gadget in the hero banner become a new leagueapps module device, where you can select multiple images, videos, single image and it will wrap it to mobile, tablet, or desktop, it can slide or static"). First use: the phone in the Home 3 hero.
  - **Devices.** Phone (Dynamic Island, notch, or full screen; portrait or landscape, with side buttons), Tablet (portrait or landscape), Desktop (a browser window with the site's own address in the bar, light or dark, or a monitor with a stand). The frame is drawn in CSS and sized in container units, so it keeps its proportions from 160 px to 1400 px and its colours can be global colours.
  - **Media.** One image, several images, one video (Media Library or an MP4 link, with a poster), or a mixed list of images and videos, the same item model as the Hero Banner's Mixed Media (a video item moves on when it ends, or loops for the interval). Images use the Media Library alt text and responsive `srcset`; a video with no description is hidden from screen readers as decoration. Fit (fill and crop, or show all of it) and crop focus.
  - **Motion.** Slide or Fade on a timer (2 to 15 s per item), or Static, where only the dots or a swipe change it. Autoplay waits while the pointer or keyboard focus is inside, stops while the device is off screen, and pauses a video as its item leaves.
  - **Accessibility.** Anything that moves gets a pause/play button with a label that follows its state (WCAG 2.2.2). Visitors who ask for reduced motion get no autoplay, no float, and videos show their poster until played. Dots are 24 px targets with `aria-current`; a carousel is a labelled region whose hidden items are `aria-hidden`. Inactive dots are the text colour at 55% (35% measured 2.4:1 on white; controls need 3:1).
  - **Style.** Width, alignment and tilt per breakpoint, an optional gentle float, frame and screen colours, bezel, three shadow depths, dot colours. The pause button and dots are reset against the site's global Button style (which otherwise paints every module `<button>` as a filled brand button).
  - Tests (ds-launchpad-7): 7 variants rendered at desktop and phone width with no overflow; 29 behaviour checks (autoplay, pause and resume, hover hold, fade, dots with mouse and keyboard, swipe, mixed video hand-off, video pause, off-screen pause, reduced motion); 8 builder checks (settings open, toggles, live preview, item list).
- **Page Banner Image button in the Beaver Builder top bar.** Setting a page's banner photo meant leaving the builder for the WordPress editor (Alipio, 2026-09-27: "can we add featured image page banner upload option place in the beaver topbar ... so that no more editing a page to add featured image"). An image icon now sits in the builder's top bar between the cloud and the +. It opens a small panel with the current banner image, **Choose image / Change image** (the media library, opening on the library with the current image selected) and **Remove**. It saves straight away, like the editor's Featured Image box, and repaints the banner in the builder preview at once (the banner lives in the Themer layout, which the builder does not re-render).
- **Focus point for the banner photo** (Alipio, 2026-09-27: "position control x and y ... so partner can adjust the cut off image"). With a photo set, the panel shows the whole photo: click or drag the spot that must stay in view, or use the Horizontal and Vertical sliders (Centre resets). The banner in the builder moves as you go and the point saves a moment after the last change, per page. The Hero Banner module applies it to the photo (or video) on every screen size. Removing the image clears the point.
- On pages it writes the Background Photo (ACF `page_hero_banner_image`) and the Featured Image together, because the Background Photo beats the Featured Image in the banner and the Page Banner sync keeps the two equal. On other post types it writes the Featured Image, and only appears where Theme Setting lets that post type's banner use it (so not on staff by default). Never shown on the home page (a hero, not a banner), on Themer layouts or saved templates, or to anyone who cannot edit the post. A page with a banner video says so, because the video shows instead. On WP Engine the page cache is purged, since a Featured Image write is not a post save.
- Part of the Page Banner feature (`page_banner_sync_enabled`), so no new setting. Verified on ds-launchpad-7: choose, change and remove each repaint the preview and the live page, the two images always match after a pick, the page's builder draft is untouched, no JS errors; button placement and visibility checked on a page, a post, a team, a staff single, the home page, a template and a Themer layout.
- **Pattern Library in Theme Setting.** Background patterns had to be uploaded into the Media Library, so every launchpad clone carried a folder of pattern images and partners had nothing to choose from beyond them (Alipio, 2026-09-27: "in the theme setting pattern browse, could we connect to bigger options of patterns?"). Every background field in Theme Setting (page background, content box, the banner's no-image background) now has **Browse patterns** beside its image button. It opens a gallery of **330 tileable SVG patterns** from pattern.monster (MIT, licence shipped in `assets/patterns/`) with search and categories, previewed in the site's own palette over that section's background colour, with colour (palette swatches plus a custom colour), opacity, size and line weight. Reopening it on a field that already holds a library pattern starts from that pattern and its settings, so a recolour is one click.
- **How it saves, and why it is safe on every launchpad.** The toolkit builds the SVG itself from the bundled data (the browser only sends the pattern name, a validated colour and numbers) and writes it to `uploads/ds-patterns/`, never the Media Library. Its URL goes in the same field an uploaded image uses, with Repeat set to Tile and Size to Auto, so everything that reads these settings is unchanged: an older toolkit, or this feature switched off, renders the chosen pattern exactly the same. It works in both Theme Setting layouts (the current one and the older one on existing 6-generation sites). New switch under DS Toolkit settings, on by default for blueprint 6+.
- Verified on ds-launchpad-7 (blueprint 7) and on oyo.local (blueprint 6, older Theme Setting): with the feature installed and no pattern picked, 15 oyo pages and their builder CSS/JS were byte-identical to plain 1.9.166; picking, saving and painting a pattern worked in both layouts, the live preview received it, and switching the feature off removed the button and its script while leaving the Media Library buttons as they were.
- **Page banners clear an overlay header on their own.** When a Beaver Themer header is set to Overlay, the page banner used to slide under it, so each home template cleared it with its own CSS (Home 2 and Home 3 padded the banner by a fixed 150-205px). That CSS also overrode the banner's settings: on Home 2 the Theme Setting no-image colour and pattern did nothing (Alipio, 2026-09-27: "If i change pattern or background image in theme setting it doesnt change for home 2", and "lets prevent design doing custom code should reflect in beaver module style setting or theme setting or any module setting not code!!"). The toolkit now measures the overlay header right after it is printed, before any content, and the page banner reserves exactly that height as top padding (its background still runs under the header), while any other first row of a Themer layout (the 404) reserves it as a transparent top border so its own padding setting still applies. The measurement follows the header layout's own settings (a top bar, a taller logo, an edit in Beaver Builder), is taken again on resize but never in the smaller scrolled state, and a header that does not overlay gets nothing.
- Verified on ds-launchpad-7 with Home 2 and Home 3 (overlay headers) and Home 1 (not overlaid, unchanged): banner title 40px under the Home 2 header on pages and archives at 1440 and 1024 (49px on phones), the 404 content clears too, no horizontal overflow.
- **Fixed before release: a page published from Child Pages had no slug.** Publish used `wp_publish_post()`, which only changes the status, so the page went live with no slug (its card linked to the parent page, its own URL was a 404) and an empty GMT date. It now publishes through `wp_update_post()` like the editor: a unique slug from the title (`faq-2` for a second FAQ) and today's date. Found by Alipio on ds-launchpad-7 ("1v1 Training"), which was repaired.
- **Page Cards: create child pages from Beaver Builder.** (Alipio, 2026-09-27: "add create page option ... create page under that child page where the module is located"). The section, now called **Child Pages**, has a title box and **Create page**: it adds a page under the page the module lists (the current page, or the chosen parent), placed last, as a **draft** so no visitor meets a card to an empty page. Drafts show with a Draft badge, "No card until it is published" and a **Publish** button; every page has **Edit** (opens it in Beaver Builder in a new tab). Publishing refreshes the preview so the new card appears. The cards themselves still list published pages only, exactly as before.
- **Page Cards: set each card's image from Beaver Builder.** A child page's card image is its featured image, which meant leaving the builder to edit each page (Alipio, 2026-09-27: "option to replace the featured image in this page cards module, and it sync to the page ... goal is we stick in beaver builder"). A new **Page Images** section lists the child pages the module shows, in card order, each with its image and Add / Change / Remove. A change is saved to that page straight away (no Publish needed), to its Page Banner photo as well (the toolkit keeps the two equal), and the card in the builder preview updates at once. It says so when the cards are set to hide images, only offers pages the user can edit, and follows Cards From, the parent page and Sorting as they change.
### Changed
- **Theme Setting page rebuilt (performance, colour picker, UX).** Storage is unchanged: the form posts the same 245 field names to the same handler, which writes the same Beaver Builder Global Styles (`_fl_builder_styles`), theme mods and options (a no-change save leaves every stored value byte-identical, checked against a snapshot).
  - **Performance.** The page shipped every Google font name inside each of the 10 typography groups (20,550 `<option>` tags, 1.27 MB of HTML, 128k DOM nodes) and created 47 colour-picker instances on load. Fonts now come once as data after the page renders, one colour picker is shared by every field and created on first use, and WordPress' code editor (about 1.3 MB of CodeMirror + linters) loads only when Custom Code is opened: 307 KB HTML, 8k DOM nodes, main-thread cost equal to Settings > General.
  - **Colour picker.** The swatch never showed the colour just picked (Pickr only repaints its button on save, which was switched off). Picking a global colour stored a fixed hex instead of the linked `var(--fl-global-*)`, so those fields stopped following the palette. Both fixed; linked fields show the global's name, values can be typed or pasted (hex, rgba, a global's name), and Default clears a field.
  - **Live preview.** A real page of the site beside the controls shows unsaved changes: Beaver Builder generates its global CSS from the form, and the page renders in a preview mode that holds the saved global styles in replaceable blocks (layout CSS rendered inline for that request only, cache files untouched), so clearing a value clears it in the preview too. Desktop / tablet / mobile, any page.
  - **UX.** Customizer-style layout (section rail, controls, preview) instead of nested accordions; compact typography grids with a searchable font picker that limits weights to what the font ships; segmented controls; image options shown only once an image is set; palette rows that show each variable name, carry linked fields along on rename, warn before removing a colour in use, and reorder by drag. Saving no longer reloads the page: sticky Save bar, unsaved-changes markers per section, Ctrl/Cmd+S, Discard, and a warning before leaving with unsaved changes.
  - **Security and stability audit (2026-09-27).** Fixed before release:
    - **The page could not save at all if its script failed to load** (Save rendered disabled, seven of eight sections hidden until the script ran). The page now renders with every section visible and Save enabled, and the script switches to the tabbed view once it has booted. Checked with JavaScript off and with the script blocked: every section shows, and a plain form post saves exactly what was stored.
    - **Custom CSS and JavaScript now need WordPress's `unfiltered_html`** (was: any user who can edit posts with a LeagueApps email, so a Contributor could add site-wide script). Without it the saved code is kept as it is. Also on main before this branch.
    - **Saving no longer drops Beaver Builder templates from "Featured image as banner"** (the form only lists public types, so every save removed `fl-builder-template`). Also on main before this branch.
    - **Uppercase `RGB(…)` wiped the colour** (the page accepted it, the save rejected it; in a palette row it removed that global colour and the fields linked to it). Both sides now accept it and store it lowercase.
    - **A palette name with a double space pointed linked fields at a variable that does not exist.** The page now cleans a name the way the save does before making its variable name, and shows the stored name after saving.
    - **A failed fonts request emptied the font list for the rest of the tab** (the empty result was cached). Only a real catalog is cached now; a failure is retried.
    - **Preview:** messages between the page and the preview check the sender's origin, and the preview no longer posts its address (with its nonce) to any parent; the preview page is marked uncacheable (`DONOTCACHEPAGE` and no-cache headers); a preview that never answers says so after 20 seconds instead of loading forever; no preview CSS is generated while the preview is hidden (it catches up when shown).
    - Test harness: the "clearing a saved Size" check read a hard-coded 16px; it now reads the saved value (the site's text size is 17.5px since 2026-09-27).
- **Home templates carry the page and archive banner layouts.** The page banner lives in the base Themer layouts (the singular layout and the archive layout), which every template shared, so a template could only restyle it with CSS. A template now carries those two layouts like its header and footer: Save site here captures them, Apply writes them, Revert restores them and Preview shows them, so each template keeps its own banner module settings (Alipio, 2026-09-27). Template cards list them as Page banner and Archive banner. A template saved before this has no copy and leaves them as they are.
- **Table defaults ON for Launchpad 7+ only**; older sites opt in on the Features tab, so a release adds nothing to a live site's builder, AJAX or cron. Its 5-minute sync job is cleared when the module is turned off.
- **A visitor's page view never waits on a remote sheet** once a copy exists: it gets that copy and the refresh runs in the background. The CSS pass no longer resolves the source.
- **The LeagueApps Heading settings are reorganised, content first.** Partners opened the module to a wall of options (Alipio, 2026-09-27: "the options seems crazy, can we simplify it, organize it neatly, content first, this options will confuse partners"). The Content tab now opens on the words: **Text** (Heading, Sub-heading Show/Hide with its text and position, Description Show/Hide with its text), then **Layout** (Layout Style, Style 2 End Mark, Alignment), then **SEO Tags** (heading and sub-heading tags, collapsed). The Style tab runs **Colours**, **Typography**, **Style 2 Line & End Mark** (only shown on Style 2), then **Divider**, **Gradient & Outline Text** and **Spacing**, all three collapsed. Hiding the sub-heading or description now also hides their fields, and switching to Style 1 hides the Style 2 controls.
- **Reorganising only: no saved heading changes.** Every field keeps its key, type, default and option values; only section placement, labels, help text and show/hide toggles moved. The three Yes/No selects now read Show/Hide over the same stored `yes`/`no` values. Verified on ds-launchpad-7: the same 55 fields with identical types, defaults and option values, identical module defaults, and all 38 rendered headings on 22 pages byte-identical before and after.
- **The Hero Banner settings are reorganised, content first.** The module carries three styles and 134 settings, and partners opened it to a crowded panel (Alipio, 2026-09-27: "too crowded, just re organizing it so that it wont affect the other builds or setting"). Each style now opens on its words and puts the styling behind it:
  - **Style 1 (Classic):** Content is Text (eyebrow, headline, subtext, then the optional eyebrow image), Buttons (text, link, style), Background, and Stats Row (collapsed). Style is Layout, Overlay, Colours, Typography, Buttons (Match site Button, alignment), then Gradient & Outline Text and Spacing (collapsed).
  - **Style 2 (Page Banner):** Content is Page Banner (eyebrow, heading, subtitle), Background (photo, video, text-on-image), Breadcrumbs. Style is Layout (alignment, title position, both heights, parallax), Overlay, Image Scrim (collapsed), Colours (title, subtitle, breadcrumbs), Typography (now including the breadcrumbs), then No-Image Background, Gradient & Outline Text and Spacing (collapsed).
  - **Style 3 (Slider):** Content is Slides, then Slider Behaviour (collapsed). The 16-field background block is split into Slide Overlay, Slide Image and Slide Pattern (the last two collapsed).
- **Controls that did nothing in a style are hidden in that style:** Eyebrow typography on the Page Banner (its eyebrow is a different element), Container Width and Padding on the Slider (it has no content wrap for them to reach), and Breadcrumbs typography outside the Page Banner. The gradient and outline text colours, which already applied to the Page Banner title but could not be reached there, are now shown for it.
- **Reorganising only: no saved hero changes.** Every field keeps its key, type, default and option values; only section placement, labels, help text and show/hide rules moved, and em dashes left the labels ("Stat 1 Number", "Height with Photo / Video"). Verified on ds-launchpad-7: the same fields with identical types, defaults, option values, responsive and connection settings, identical module defaults, identical merged settings on all 7 layouts holding a hero (all three styles), identical server-rendered HTML, CSS and JS for those 7, and 14 front-end pages byte-identical with the old and new file.
- **Page Banner breadcrumbs: Tab style and On the bottom edge.** Breadcrumbs Style gains Tab (slanted): a solid parallelogram tab with underlined links, background under Colours. Breadcrumbs Position gains On the bottom edge: the trail is drawn just after the banner, so a shaped or clipped edge never cuts it, and lifted back over the edge by Breadcrumbs Lift (per device). Rebuilt Home 3's breadcrumb tab from these settings instead of template CSS (Alipio 2026-09-27), pixel-identical on desktop and archives.
- **Page Banner follows each page's focus point.** The page banner's photo (or video) is positioned on the page's saved focal point (`_ds_banner_focal`, set in the builder's Page Banner Image panel), so the part that matters stays in view however the banner crops it on desktop, tablet or phone. Centre (the default) adds nothing, so existing banners are unchanged.
- **Page Banner: shape, accent line and pill breadcrumbs as module settings.** A template's inner-page banner look had to be written as CSS, which also overrode the banner's own settings (Alipio, 2026-09-27: design must be in the Beaver module or Theme Setting, "not code"). Hero Banner Style 2 gains a **Shape & Accent Line** section (Corner Radius per device, bottom or all corners; Accent Line Colour and Thickness, a line along the lower edge that follows the corners) and **Breadcrumbs Style** (Plain text or a frosted Pill, with its background and border colours under Colours). Existing banners are unchanged: every new setting is blank or off by default.
- **The Hero Banner settings are reorganised, content first.** The module carries three styles and 134 settings, and partners opened it to a crowded panel (Alipio, 2026-09-27: "too crowded, just re organizing it so that it wont affect the other builds or setting"). Each style now opens on its words and puts the styling behind it:
  - **Style 1 (Classic):** Content is Text (eyebrow, headline, subtext, then the optional eyebrow image), Buttons (text, link, style), Background, and Stats Row (collapsed). Style is Layout, Overlay, Colours, Typography, Buttons (Match site Button, alignment), then Gradient & Outline Text and Spacing (collapsed).
  - **Style 2 (Page Banner):** Content is Page Banner (eyebrow, heading, subtitle), Background (photo, video, text-on-image), Breadcrumbs. Style is Layout (alignment, title position, both heights, parallax), Overlay, Image Scrim (collapsed), Colours (title, subtitle, breadcrumbs), Typography (now including the breadcrumbs), then No-Image Background, Gradient & Outline Text and Spacing (collapsed).
  - **Style 3 (Slider):** Content is Slides, then Slider Behaviour (collapsed). The 16-field background block is split into Slide Overlay, Slide Image and Slide Pattern (the last two collapsed).
- **Controls that did nothing in a style are hidden in that style:** Eyebrow typography on the Page Banner (its eyebrow is a different element), Container Width and Padding on the Slider (it has no content wrap for them to reach), and Breadcrumbs typography outside the Page Banner. The gradient and outline text colours, which already applied to the Page Banner title but could not be reached there, are now shown for it.
- **Reorganising only: no saved hero changes.** Every field keeps its key, type, default and option values; only section placement, labels, help text and show/hide rules moved, and em dashes left the labels ("Stat 1 Number", "Height with Photo / Video"). Verified on ds-launchpad-7: the same fields with identical types, defaults, option values, responsive and connection settings, identical module defaults, identical merged settings on all 7 layouts holding a hero (all three styles), identical server-rendered HTML, CSS and JS for those 7, and 14 front-end pages byte-identical with the old and new file.
- **Overlay header clearance runs on Launchpad 7+ only, and only for the first-row banner** (pre-release audit 2026-09-27). It printed on every page of every site with the Hero module on, so an older build whose overlay header was already cleared by its own row padding would have had the gap doubled, and a banner lower on a page gained a header-sized top pad. LP7 measured identical before and after (About, News, 404, home; desktop and phone).
- **Page Cards settings reorganised, content first.** Content: Cards From, Page Images, My Cards, What Each Card Shows, then Sorting (collapsed). Style: a new Card Design section (built-in card or saved template, link style) above Grid, Card Style, Image and Text. Reorganising only: every field keeps its key, type, default and option values, and the only new setting is the display-only Page Images panel. Verified on ds-launchpad-7: field definitions and module defaults identical, both pages using the module render byte-identical HTML, CSS and JS, merged settings equal by value.
### Fixed
- **Home templates: only saved LAYOUT templates in the Home category are hidden** (pre-release audit 2026-09-27). The rule matched the category alone, so a global row or module a developer saved into "Home" was left out of every non-LeagueApps query, including Beaver Builder's global-node lookups, and visitors would have been served a stale copy. Hiding is now by the Home templates' IDs, and the capability check also accepts a post object. The template preview renders its CSS/JS inline and sends no-cache headers itself, so it never writes the front page's shared cache file. Apply, Revert and Save also need `edit_theme_options` (they rewrite the header, footer and site styles) and answer cleanly when Beaver Builder is off. The Features tab has a Home Page Templates switch (blueprint 7+). Theme Setting's Custom Code boxes are read-only, with a note, for accounts that cannot save code, instead of silently dropping the edit. `tests/home-templates-test.php`: 41 checks.
- **Synced tables in Themer layouts and saved rows stay current**: the sync job and "Upload new version" looked only at `post_type = any`, which leaves those out, and a layout's change now purges the whole page cache (its own URL is not where it shows). One sync run stops after 20 seconds; kept copies of links no table uses are pruned daily.
- The cell budget applies even when the 5,000-row cap was also hit; two Content-Type headers no longer raise a PHP warning; `html_entity_decode()` passes its flags (same result on PHP 7.4 and 8.x); only Google fonts get a 700 weight request; the editor's hide rules are scoped to the Table's own settings form; editor messages are translatable.
- `tests/table-security-test.php`: 29 checks (with the existing 100, 129 in all).
- **Bold text in the site's body font was faked by the browser.** Beaver Builder requests only the weight set on the Global Styles text font (on ds-launchpad-7, `family=Barlow:400`), so every bold run in that font was drawn by thickening the regular face: `<strong>` in page copy and the eyebrows, dates, roles, buttons and table headings of the LeagueApps modules, 64 elements on the ds-launchpad-7 home page alone plus the heading eyebrow on every sub page. The Global Heading Font feature, which already requests the Global Styles fonts Beaver Builder leaves out, now also requests the body font's 700 face when the family has one (`family=Barlow:400,700`, one 15.7 KB file). Weights 600 and 800 in the same font now use that real bold face too. After: no faked bold on the ds-launchpad-7 pages checked; of 236 bold elements measured before and after at desktop and phone widths, none wrapped to a new line or clipped. `tests/global-font-bold-test.php` (7 assertions, `wp eval-file`; the previous build fails 3).
- **Pages with a photo strip scrolled sideways on phones.** The UABB Image Carousel pulls itself out by half its photo spacing (`margin: -10px` for the blueprint's 20px) so the slide gutters line up with the column, and in a full-width row that pushes the empty gutter past the edge of the screen: on ds-launchpad-7 the home page and all five program pages (Tryouts, Camps, Private Lessons, Clinics, Tournaments) were 8 to 10px wider than an iPhone. The global CSS now clips that gutter on carousels without arrows (arrows placed outside sit in the same margin, so those are left alone). After: 0px of sideways scroll on all six pages at phone and desktop widths, and the strip itself is pixel-identical before and after (0 changed pixels at both widths, autoplay paused on the first slide).
- **Theme button size no longer overrides a module's own sizing** (pre-release audit 2026-09-27). The base theme button rule was also written by the Hero slider's CTA (after its Button Size, so Small and Large rendered 16px) and the Menu's last-item button (which stopped inheriting the bar typography: 14px/700 nav links could get a 16px/400 button that wraps in a tight header). Both now emit exactly what they did before this change; `global_button_css()` takes a third argument to skip the base. LP7's header Register is back to the nav's 17px, centred with the links.
- **Buttons set to "Match site Button" did not match the site button's size.** When Theme Setting leaves the button font size and weight blank (the default), Beaver Builder's own buttons fall back to the theme's button settings (16px, weight 400, line height 1.2), but the in-house modules fell back to their own hard-coded CSS: the Hero Banner's buttons were 13.1px bold beside 16px regular buttons (Alipio, 2026-09-27: "this button in hero banner doesnt respect the theme setting ... font size is weird"). The shared `DS_Module_UI::global_button_css()` now emits the theme's button size, weight and line height per breakpoint (`button_base_css()`), and the Theme Setting button padding wherever it is set. It is echoed before the deferred typography rules, so the global Button typography and every module's own button typography field still win where they set a value (the Menu CTA's own 17px stayed 17px). Covers every caller: Hero Banner (primary, and the outline button), CTA (Bento and Hero buttons), Menu CTA, Page Cards, Post Loop (see-all, tournament), Programs, Program Cards. Measured on ds-launchpad-7: hero and page-card buttons 13.1px/700 -> 16px/400 (= the site button), no overflow at 1440 or 390. Padding is unchanged unless Theme Setting sets it (the hero keeps its larger 15px 30px).
- **CTA Bento: a card's Text Colour did nothing on the Automatic treatment.** The colour was set on the card, but the title and description carry their own colours and only inherited the card's under a Dark, Light or Accent treatment, so on Automatic (the default) the setting silently had no effect. Found on ds-launchpad-7's Home 3 (2026-09-27): a white Text Colour on a photo card left its description the default grey `#c7ccd2`, 3.3:1 over the photo; with the fix it is white, 5.3:1. A card gets the new `ds-cta-bento-cell--ctext` class only when a Text Colour is set, so cards without one render exactly as before.
- **Post Loop: Card Title, Card Category and Card Date typography did nothing on the "News grid" cards.** The fields show for that layout, but their CSS only targeted the other card style's classes (`.ds-news-card-title` / `-cat` / `-date`), while News grid renders `.ds-news-card2-title`, `.ds-news-card2-pill` and `.ds-news-card2-date`. Found when a 20 px Card Title set in the builder on ds-launchpad-7's home page (2026-09-27) never showed; it now does (18.4 px became 20 px), in the page CSS and in the builder's live preview. Only modules that set these fields change.
- **Post Loop: the News grid card date was unreadable** (`#8b97a4`, 2.7:1 on the card's `#f4f4f4`; small text needs 4.5:1). It is now `#5f6a76`, the same cool grey a shade darker: 5.0:1 on `#f4f4f4`, 5.5:1 on white. A module with its own Date colour set is unaffected.
- **Hero Banner form: Style 3 no longer shows an orphan Max Width control** (its Container Width is hidden there, but a hide rule does not cascade to that select's own toggle target; pre-release audit 2026-09-27).
- **Breadcrumbs on the bottom edge: Pill works there, and Plain and Pill stay readable** (pre-release audit 2026-09-27). The pill styling was scoped inside the banner section, so a Pill set on the edge (drawn after the section) rendered as plain text. Plain and Pill on the edge now sit wholly on the photo, anchored by their bottom (Lift above the edge), and take the banner's light-on-photo colour; before, a two-line pill on a phone hung its second line over the white page. The Tab keeps its straddle; LP7's Home 3 crumbs measured identical. The page's focal point is applied only to the page's own banner photo or video, not to an image or video set on the module.
- **Page Banner Image: the builder's asset cache is cleared with the right call** (`delete_all_asset_cache( $id )`; `delete_asset_cache()` takes a type, so it did nothing). Release note: the focal point this button saves is read by the Hero Banner in `feat/banner-shape-settings`; ship both together (pre-release audit 2026-09-27).
- **Social card: a site moved from another domain keeps its card.** When the stored card URL is on an old host (temp or dev domain, www vs bare), it is now matched by its uploads path and rewritten to the current URL, instead of the correct image id being zeroed and the home page's Yoast share image being cleared on the next Theme Setting save (pre-release audit 2026-09-27). `tests/social-card-reconcile-test.php`: 6 checks.
- **Saving Theme Setting could silently swap the site's share image for the Design Shop placeholder.** The social card is stored twice, as an attachment id and as a URL, and Theme Setting re-submits both on every save; `DS_Social_Card::set_card()` stored them as given and mirrored them into Yoast, which outputs the image by id. On a site where the two disagreed (oyo.local: URL = the club's own card, id = 56525, the blueprint placeholder, from a card set by script on 2026-09-24), any Theme Setting save, even one only touching a background, turned every page's `og:image` into the placeholder. `set_card()` now reconciles them first: the URL is what the partner sees, so its attachment id wins, a stale id is dropped when the URL is not a library file, and a blank URL is filled from a valid id. Verified on oyo: the same save keeps the club card on the home page and inner pages; 7 of 7 reconcile cases (matching, stale id, id only, blank, external URL with and without a stale id, deleted attachment).
- **Page Cards panel hardening** (pre-release audit 2026-09-27). Draft child pages are listed only to users who may edit them (the parent is chosen by the request). Publish accepts only a draft or pending page, so a stale panel can no longer re-date a published page or push a trashed or private one live. Titles show as typed (`Boys & Girls`, not `Boys &#038; Girls`), and a backslash in a new page's title is kept. The builder's asset cache is cleared with the right call. `tests/page-cards-panel-test.php`: 7 checks.
- **Hero Banner Style 3 (Peek Slider) went blank when you navigated faster than one transition.** The loop keeps a single clone at each end and only pulled `active` back onto the matching real slide inside the `transitionend` handler. Any input arriving before that fired (rapid arrow clicks, a held ArrowRight, autoplay landing on top of a drag) incremented `active` again from an already out-of-range value, so the track translated past the clone into empty space and the hero showed white until the visitor stopped touching it. Measured on inspireclvb: 9 blank frames out of 12 clicks at a 200 ms gap against a 525 ms transition, and blank after 15 fast ArrowRight presses. `go()`, `next()` and `prev()` now re-seat first, so `active` never leaves `[-1, n]`. Same run after the fix: 0 blank frames.
- **Style 3 arrows and play button rendered near-black on their own dark scrim.** The glyphs are `stroke`/`fill:currentColor`, and the theme-proofing block reset every other property the global Button imposes but left `color` alone. BB Theme ships `.fl-page .fl-builder-content button:not(.fl-content-ui-button)` at specificity 0-3-1, which outranks the module's 0-2-0 rule, so a site whose Button text colour is dark (inspireclvb: `#111111`) painted the chevrons `rgb(17,17,17)` on a 50% dark disc. That BB selector also carries a `… *` arm that paints the `<svg>` directly, so pinning the button alone leaves the glyph dark: the fix covers the button **and** its descendants.
- **Style 3 arrow scrim raised from 50% to 62% opacity.** White on a 50% scrim over a bright photo computes to about 2.6:1, under the WCAG 1.4.11 non-text minimum of 3:1. At 62% the worst case any photo can produce is 5.26:1. Measured on the three live slides after the change: 10.67:1, 18.70:1, 14.72:1.

---

## [1.9.166] - 2026-09-27
### Fixed
- **The `.htaccess` allow-list finding named innocent WordPress files when run from the CLI on Flywheel.** The rule counts allow-listed filenames that are not present on disk, and Flywheel symlinks core: `wp-config.php` sits at `/www` while `ABSPATH` is `/www/.wordpress`. In-plugin that is covered, because `ABSPATH` is defined, which is why the real scan on shoreshots.org correctly reported 30. From the CLI (`fw-clean-site`, or a manual run) `ABSPATH` is undefined, only `$dir/wp-admin` was tried, nothing resolved, and southorlandobaberuth.com reported *"93 of them are not present on disk (admin-ajax.php, admin-footer.php, admin-functions.php, ...)"* - naming the genuine WordPress files, which is the same misleading-message failure this rule had already been corrected for once. It now also tries `$dir/.wordpress`, and the same file reports **"32 of them are not present on disk (adminfuns.php, chtmlfuns.php, cjfuns.php, ...)"**, which is the attacker's appended set and matches a hand count exactly.
- The candidate is deliberately **not** guarded by `is_dir()`: `/www/.wordpress` is a symlink to `/wordpress` and `is_dir()` on the link itself returns false on these containers, in PHP and in the shell, while paths *through* it resolve normally. Guarding on it meant the candidate was never added, which is why the first attempt at this fix changed nothing. A candidate root that does not exist costs one failed `is_file()`.

## [1.9.165] - 2026-09-27
### Fixed
- **Two false-positive classes found by the 20-site Flywheel pilot of 1.9.164, before any fleet push.** This is what the pilot was for: both would have emailed CRITICAL across a large share of the fleet, and both are now pinned by a regression fixture built from the real vendor file.
- **`admin_implant` fired on legitimate remote-management plugins.** The rule as shipped asked "does this file create an administrator with no capability check in it?", and that is simply how remote management is built: **ManageWP Worker 4.9.38** `src/MMB/User.php` calls `wp_insert_user($args)`, handles the administrator role, and authenticates the *request* elsewhere in the plugin rather than per file. It hit **2 of 20 pilot sites with the same vendor md5 (`eaf03abc`)**, which extrapolates to roughly 60 Flywheel sites emailing. The rule now requires **hardcoded literal credentials** in the creation call, which is what an implant has (`wp_create_user("kralkenan", "p4ss", ...)` on surfsidevolleyball) and what management code passing `$args` does not. Verified on the real file: CRITICAL to none, while the attacker fixture still convicts.
- **`wrapinc` fired on phar stubs.** A phar stub legitimately `require_once`es a `phar://` path, because that *is* the phar bootstrap, and `__HALT_COMPILER()` is its definitive marker (it is meaningless anywhere else). Guzzle's `vendor/guzzle/guzzle/phar-stub.php` inside UpdraftPlus scored CRITICAL on reimaginerec.com. The wrapper rule now stands down for a stub; every other behaviour rule still evaluates the file, so a stub that also holds a shell is still convicted on what it does.
### Added
- Engine selftest 66 to 68 assertions, the two additions being the exact vendor files above.

## [1.9.164] - 2026-09-27
### Added
- **The scanner can now see three classes of file it never opened, and judges four shapes it previously scored nothing for.** Everything here is measured against files taken off compromised fleet sites this week, and every rule ships with both halves of its assertion: the malicious shape it must convict and the healthy shape it must stay silent on. The engine selftest goes from 51 to 66 assertions, and running the new assertions against the previous engine fails 6 of them, which is the proof they are not decoration.
- **What gets read (`CONTENT_EXT`).** A rule cannot fire on a file that is never opened, and three classes were invisible unless they happened to sit at depth 1, in uploads or in mu-plugins. Media extensions are now read, because the 2026-09-26 re-seed on dallaskicsfc put `w.avi` and `qjISgYFUT.m4a`, both opening `<?php`, inside real plugin trees, where the header-based polyglot rule that convicts them never got to see them. `.htaccess` is now read, because every nest in this campaign drops one with an identical fingerprint and because the web root's own `.htaccess` had been rewritten into a backdoor. `.off` is now read so camouflage cannot hide behind our own convention outside mu-plugins. Measured cost on a live install: **+13 files against the 12,608 already read out of 22,097**, and a before/after run of both engines over that whole site produced **zero new findings**. Archives are deliberately excluded: a real `.zip` is binary so its PHP is compressed and unreadable to the polyglot test, while "every plugin zip contains PHP" is an established false positive that has already cost two allow-list hashes.
- **The doubled-directory nest `.htaccess`, as a rule.** Matched structurally (deny every PHP casing, then re-allow exactly `index.php` and `cache.php`) rather than by hash, because two md5 variants of byte-identical content exist in a single incident, differing only in trailing whitespace; the known md5 is kept as a backstop. Sweeping this fingerprint by hand found 11 nests on shoreshots where the alert named 1, 18 on dallaskicsfc where it named none, and 4 more buried in genuine `wordpress-importer` and `defender-security` vendor trees. Verified against the real files: all six nest `.htaccess` copies on dallaskicsfc now score CRITICAL, and the deny-only variant stays silent because it is indistinguishable from real hardening.
- **A web-root `.htaccess` that allow-lists executable filenames.** dallaskicsfc's `/www/.htaccess` denied every casing of `php` and then permitted 108 filenames beside the genuine WordPress entry points; with every shell removed it was still a loaded gun, and the scanner had been reading that file all along with no rule to look at it. The rule keys on **filenames that are not present on disk**, not on list length: a legitimate hardening `.htaccess` in exactly this shape permits files that exist, and the first draft convicted on length alone and printed `admin-ajax.php` as suspicious, which is how a rule earns being ignored. On the real file it reports `108 executable filenames, and 30 of them are not present on disk (adminfuns.php, chtmlfuns.php, cjfuns.php, ...)`, which is precisely the attacker's appended set.
- **Creating an administrator with no capability or credential check**, scored on its own. `wp_create_user` was **never matched at all** (only `wp_insert_user` was watched), so `wp-amdin.php` on surfsidevolleyball, which creates an admin called `kralkenan` in plain unobfuscated PHP, scored nothing. A registration flow or setup wizard carries `current_user_can` or a nonce and stands the rule down.
- **`goto` flattening on a WordPress load path**, scored on its own. The existing rule needs eval or a decoder alongside the `goto`, and the north-shore-stars `wp-content/db.php` (74 bytes, `goto`-flattened, loading `zip://index.zip#index`) had neither, so it scored below CRITICAL on 2 of the 3 sites carrying it. On `db.php`, `object-cache.php`, `advanced-cache.php` or anything in mu-plugins, the obfuscation alone is the finding; a `goto` state machine in ordinary plugin code is untouched.
### Fixed
- **Our own disabled mu-plugins no longer email CRITICAL.** `.php.off` is our documented way to disable a mu-plugin and no web server executes it, so, exactly like the `.html` template case, position alone cannot convict: it now scores the same de-weighted REVIEW, or stands down entirely when a plugin header is present. The behaviour engine still judges the file, so a `.off` that really holds a shell is still convicted. Calibrated against the two real files on marylandjr: the first draft required a plugin header and the file that actually emailed (`ds-cdn-ttl-test.php.off`, 295 b) does not have one, so that draft did not fix the reported case at all. Verified on the real files: CRITICAL becomes REVIEW and NONE respectively.
- **A leftover `.maintenance` is recognised instead of hashed.** Its whole body is the `$upgrading` epoch, so every instance has a different md5 and the allow list can never win; two hashes in the list cover exactly two files. A `.maintenance` carrying anything else still falls through and is judged.
- **`MU_MANAGED` covers the fleet-recurring helper**, and its cap moves from 4096 to 8192 bytes so `speed-kit/ds-cache-purge-globals.php` (4854 b) fits. SPEED.md makes that file the standard slow-site fix, so without this a rollout emails CRITICAL once **per site**. The gate is still name plus size plus a no-obfuscation check and deliberately not the bare `ds-` prefix, because the Sep 2026 attacker overwrote `ds-origin-guard.php` with an 8 KB loader.

## [1.9.163] - 2026-09-27
### Added
- **Tripwire: cleared our own disabled mu-plugins (`*.php.off`), which the polyglot rule flags by design.** Renaming a mu-plugin to `.php.off` is our documented way to disable one, so the finding *"this .off file IS PHP (opens with a PHP tag) - extension is camouflage, stageable via include()"* is describing our own convention rather than an attacker's. Two on marylandjr / mdjrs.org, both read on the container: `ds-cdn-ttl-test.php.off` (295 b, a temporary CDN and browser TTL header test that only fires on `?dscdntest=`, whose single flagged marker is the `isset($_GET[...])` guard, a read and not a sink) and `ds-cache-purge-on-global-edits.php.off` (2915 b, plugin header present, no dangerous sinks), the second added pre-emptively because it is the same class and had not alerted yet. WordPress never loads a `.off` file at all.
- **A note on why this is a stopgap.** A hash per `.off` file is the same treadmill as `.maintenance`: every future disabled mu-plugin costs another line. The durable fix is an engine rule that does not score a `.php.off` file carrying a plugin header and no request-to-sink flow, and that is queued with the other engine-rule work rather than bundled here, because engine changes need a release push to reach sites while `lists/tripwire-allow.md5` does not.

## [1.9.162] - 2026-09-27
### Fixed
- **Tripwire: an allow-list hash with the right prefix and the wrong full value, so the site kept alerting.** The line cleared for `wp-slimstat`'s vendored Symfony `AbstractUnicodeString.php` on 2026-09-25 read `bdd44b6e44fb6b7db6f02a39ba71fb0f`; the file is `bdd44b6e55d9298b579698eb45ebcdfa`. Same first eight characters, different hash, so it never matched and skyy2win.com alerted again on 09-26 for the same file and the same plugin version. The cause is that the alert email prints only an 8-character prefix, so a line rebuilt from the email looks right and silently suppresses nothing. Every one of the 25 independently verifiable entries in the list was then re-checked by downloading that exact plugin version from wordpress.org and md5-ing the same path: **24 matched, this was the only bad one.**
- **The bundled `includes/known-good.md5` was 66 hashes behind the generator.** It was last regenerated for 1.9.141 (#210), and every vendor file cleared since then was added to `fleet-audit/bin/gen-known-good.sh` without regenerating the file the plugin ships, so those suppressions existed only in the remote list. Sites whose remote fetch fails were missing all 66. Regenerated: 16,176 to 16,247 entries.
### Added
- Four hashes from the 2026-09-25 19:05 to 2026-09-26 12:29 UTC alert wave, three of its four sites being false positives: the two WebToffee importers that alerted together on surfsidevolleyball.com (`order-import-export-for-woocommerce` 2.7.8 and `product-import-export-for-woo` 2.6.7 ship the same `admin/modules/import/import.php`, whose `eval` is the plugin's own mapping-expression evaluator, both byte-identical to wordpress.org), our own `ds-banner-featured-wins.php` on mdjrs.org (the site-specific precursor to the 1.9.159 banner fix; hooks only `pre_post_update` and `acf/save_post`, no dangerous markers, no file writes, no network), and `speed-kit/ds-cache-purge-globals.php`, added pre-emptively because SPEED.md makes it the standard slow-site fix so it lands on site after site and trips the mu-plugins rule every time.

## [1.9.161] - 2026-09-26
### Fixed
- **Menu: the mega menu column heading had no padding inside its hover highlight.** With a dropdown hover background set, hovering a column heading (a "U16" above its teams) painted the accent box flush against the text, because the heading and its links sit at the column edge by default (`padding: 4px 0`). The links looked fine only when a Mega sub-item indent was set, and that indent never reached the heading. When a dropdown hover background is set, the heading and its links now get an 8px side inset, and the links keep the sub-item indent on top of it, so they still read as children of the heading. Menus without a hover background, and the mobile overlay (whose own padding rule outranks these), render exactly as before. Reported on ds-launchpad-7 (Alipio, 2026-09-26).

## [1.9.160] - 2026-09-25
### Added
- **Tripwire: four backdoor families the fleet copy of the scan engine could not see.** The engine is maintained in two places, the plugin copy that actually runs on every site and a working copy in the fleet-audit workspace, and the rules written after the north-shore-stars incident (2026-09-21) went into the working copy only. The plugin copy therefore shipped without them for four days: running the 50-assertion selftest against it fails 4 (`DSSCAN_ENGINE=<plugin>/includes/ds-scan-engine.php bash fleet-audit/bin/ds-scan-selftest.sh` reported `46 passed, 4 failed`), and the failures are the ZISI polymorphic backdoor that sat in an inactive fake plugin through three consecutive cleanups of that site, and the 74-byte `wp-content/db.php` drop-in that loads its payload from `zip://index.zip#index`. Ported verbatim, so the plugin copy is now byte-identical to the audited one and the selftest passes 50 of 50 against both. Two new rules: `wrapinc`, an `include`/`require` of an archive or data stream wrapper (`zip://`, `phar://`, `compress.*://`, `data:`) or of a decoder call, which is how a loader keeps its code out of any `.php` file on disk; and `wrapasm`, the same wrapper assembled from split string literals (`$cron = ["zi","p:/","/index.zip#index"]; include implode("", $cron);` scored nothing before). Plus three content markers for the ZISI banner and its decoder-proxy class, whose folder and plugin names change per site. `wrapasm` only fires when the file also includes something, so a vendor file that merely compares a path against `phar://` is not flagged; that false positive was calibrated on north-shore-stars, where an earlier form of the rule was about to quarantine two legitimate vendor files.

## [1.9.159] - 2026-09-25
### Fixed
- **Pages: the Featured Image could not be changed or removed when a Banner Background Photo was set.** The page banner sync always let the Background Photo win, so on Update it copied the banner photo back over whatever Featured Image the partner had just picked, and a removed Featured Image came straight back (Alipio on ds-launchpad-7, 2026-09-25: "it cant be change it just revert to the set features. even removing it and click update it doesnt show"). The sync now follows whichever of the two the partner actually changed, including a removal: a changed Background Photo still updates the Featured Image, and a changed or removed Featured Image now updates or clears the Background Photo. The classic editor saves a featured-image pick over AJAX before the Update click, so the change is recorded when `_thumbnail_id` is written (one post meta flag, `_ds_banner_featured_touched`, cleared on the next save) rather than guessed at save time. A page whose banner photo was set without a Featured Image still gets it filled in on save, as before. `tests/page-banner-sync-test.php` (run with `wp eval-file`) drives the editor save path through 11 cases; the previous build fails 4 of them.

## [1.9.158] - 2026-09-25
### Added
- **LeagueApps Programs: a fetch ledger on the LeagueApps settings tab** (Alipio, 2026-09-25: "so that it wont overload the api call if this will be used on thousands of sites"). The traffic itself was already bounded: one fetch per ten minutes per site with any traffic at all, none without, which is exactly the `Cache-Control: max-age=600` LeagueApps sends with the feed, plus a refetch lock, a failure back-off and no retry into a 429 or 5xx (1.9.154). What did not exist was any way to see the number a given site actually sends, and on a host whose object cache drops the transient between visits that number can be far higher than the cache implies with nothing to show it. The tab now shows the last 24 hours (fetches, HTTP requests including retries, failures) against what the cache allows for the configured sites, flags a site that is over that budget by more than a quarter, and lists the last twelve fetches with when, site, result, requests, duration, program count and reason (first load, cache expired, manual refresh). Stored as one non-autoloaded option (the last 50 fetches plus per-hour counters for a rolling day), not a file: a file in the plugin folder is flagged by the fleet integrity scanner, wiped by a plugin update, and unreadable from wp-admin. A `ds_programs_fetch` action fires with every entry for a site that wants its own log. No change to what is fetched, when, or how it renders; `tests/programs-feed-test.php` grows from 42 to 63 assertions, including that the ledger's request count equals every HTTP call the stubbed transport received.

## [1.9.157] - 2026-09-25
### Fixed
- **LeagueApps Programs: the site's button styling bled into every control in the module.** On a site whose theme paints buttons (a rule like `.fl-page button`, one class plus one element, which out-specifies a single class), each sortable column heading rendered as a solid brand-coloured pill around the label, and the filter dropdowns, the Clear link and the pager buttons took theme chrome as well. Alipio: "theres still weird background color in table header title". Every control reset now carries two classes, enough to beat a theme's class-plus-element rule, with `!important` on the properties no Style field owns so a theme that uses `!important` on buttons loses too. The Style tab still wins everywhere it applies, because its per-node rules are emitted after this file at the same specificity. The header sort control is now the column label with a sort arrow and no box, whatever the theme does.

## [1.9.156] - 2026-09-25
### Fixed
- **LeagueApps Programs: the table header's grey tint could not be removed.** Every preset except None tints the header (`rgba(0,0,0,.06)`, translucent black, so it reads as a grey smear on any page that is not pure white), and clearing the Background colour did nothing: a blank field means "unset" and falls straight back to the preset. Header row now has a **Background** control with From the preset (unchanged, what every existing module renders), **None (transparent)**, and Pick a colour. Nothing else about the header, the presets or any saved module changes.
### Changed
- The table preset formerly called "Card (rounded, shadow)" is now **"Framed (rounded, shadow)"**, and the preset's help names the table, because "Card" collided with the Cards **layout** added in 1.9.152 and made the tint look like a side effect of it. Label only; the stored value and the rendering are untouched.

## [1.9.155] - 2026-09-24
### Added
- **Heading module, Style 2 Double Line: independent colours for the two lines (GH #227).** Separator Line 1 Color and Separator Line 2 Color, Beaver Builder colour pickers with global-colour connections, shown when Double Line is selected. Blank falls back to the divider colour (then the site accent), so every existing Double Line module renders byte-for-byte as before until a colour is chosen; Single Line, thickness, spacing, alignment, end mark and responsive behaviour are untouched.

## [1.9.154] - 2026-09-24
### Changed
- **LeagueApps Programs: the Register button now opens the program's LeagueApps page, not the registration form** (Alipio, 2026-09-24). When LeagueApps supplies a registration link it is `/registration/init?bid=…`, which drops a visitor straight into checkout past the page that explains the program, and it supplies one for most programs (174 of 184 on saltcitysports, tournaments included). The hosted LeagueApps widget every partner had before this module is configured `signUpAction: viaLeagueApps` on all 13 Salt City widgets, and its click handler opens the program page in that mode; the module had been diverging from that since the mu-plugin. The button now goes to the program page for every type, which carries its own Register button, and falls back to the registration link only for a program with no page URL.
- **Review hardening (1.9.154):** a request that finds the refetch lock held serves the stale copy at once instead of sleeping up to 1.5 s on a PHP worker (only a first-ever load with nothing cached waits); the lock is re-armed before each site so a slow multi-site fetch cannot outlive it; the admin-bar Refresh permits one refetch a minute site-wide.

### Fixed
- **LeagueApps Programs: the feed fetch can no longer be turned into a flood of requests against the LeagueApps platform** (Zay, 2026-09-24). The module was already server-side only with a 10-minute cache and the widget key never reaches the browser, but three paths could multiply requests exactly when the platform could least afford them. (1) When the cache expired, every concurrent page view refetched at once; a refetch lock now lets one request fetch while the rest serve the 7-day stale copy. (2) A fetch that failed outright was not cached at all, so every page view during a LeagueApps outage made a fresh round of up to three attempts; a failure is now remembered for two minutes (longer when a 429 sends Retry-After, capped at ten) and the stale copy is served meanwhile. (3) A 429 or 5xx was retried like a dropped connection; any HTTP error now returns at once and only connection-level failures retry. Per-request timeout 12s to 8s. `flush()` no longer empties the site's entire object cache on a Contributor-level button press; it deletes the keys it wrote. `tests/programs-feed-test.php` covers all of it with a stubbed HTTP layer, counting every request LeagueApps would have received.

## [1.9.153] - 2026-09-24
### Added
- **Heading module, Style 2: Separator Style, Single Line or Double Line (GH #224).** Double Line stacks two rules of the authored thickness and colour in the separator's place, with a Space Between Lines control (default 4px), following the existing alignment (left, centre, right with the rule leading in), the end mark, and the responsive gap. Default is Single Line and existing modules render byte-for-byte as before; the double-line CSS is only emitted when chosen.

## [1.9.152] - 2026-09-24
### Added
- **LeagueApps Programs: a Cards layout.** Style > Layout switches the same listing between the table and a responsive card grid (3 / 2 / 1 per row by default, editable per breakpoint). Each card uses the columns the editor chose: the program name is the title, the age group a badge, price and the register button sit in the footer, everything else is a labelled line. Filters, keyword search, sorting (the Sort-by dropdown shows at every width, since cards have no headings) and pagination work identically. Title area as a coloured band, an underline or plain; the band and underline take the table's Header row colour when one was set, otherwise the site accent, never the preset's faint header tint. Card background, border, radius, shadow (including a lift on hover), padding, badge colours, title / label / value / price typography and colours are all in the Style tab. A long age-group badge wraps under the title on narrow cards instead of squeezing it.

## [1.9.151] - 2026-09-23
### Fixed
- **Programs module: ticking two or more program types showed an empty table.** Beaver Builder's multi-select button group saves its value as one comma-joined string (`TOURNAMENT,LEAGUE`), not an array; 1.9.150 read that as a single unknown type and matched nothing. The type list now splits on commas as well as accepting arrays and the old single value. Found by reading the field's JavaScript (`val.join(',')`) before any partner had saved a multi-type module.

## [1.9.150] - 2026-09-23
### Changed
- **LeagueApps Programs: "Program type" is now a set of tick buttons, not a single dropdown** (Zay, 2026-09-23). A partner ticks any combination of Tournaments, Leagues, Camps, Clinics, Classes, Events and Club teams on one module; nothing ticked shows every type. Modules saved before this release keep working unchanged: the old single value is read as a one-item list.

## [1.9.149] - 2026-09-23

### Fixed
- **Origin Guard's cold-login rule locked real people out of wp-login.php.** It refuses a POST
  that arrives without `wordpress_test_cookie`, on the reasoning that the form was never
  rendered so the caller is a bot. People reach that state in ordinary ways: a login tab
  restored from a previous browser session (the form survives, the session cookie does not), a
  password manager posting straight to wp-login.php, an email client's in-app browser opening a
  reset link, or cookies cleared mid-session. They got a bare "Forbidden." with nothing to act
  on, and since the rule keys on a cookie and not an IP, resetting the password changed nothing
  and there was no block anywhere to clear. Found on tetonlax with the site administrator locked
  out about 24 hours; `action=lostpassword`, `action=resetpass` and `action=register` were caught
  too, so a partner following a reset link could burn a one-time key on a dead end. A browser
  navigation is now bounced back to the form with a 303 (query preserved) so it picks up the
  cookie and retries. The request still exits before plugins load, so a flood costs the same
  ~20ms it did as a hard 403, and anything not asking for HTML is still refused outright. The
  bounce target is same-origin by construction. Payload v1.2.0, so sites refresh the mu-plugin
  on their next admin, cron or CLI request.
- **403 bodies name the rule that fired** (`Forbidden. (DS Origin Guard: <reason>)`), so the next
  lockout is diagnosable from the response instead of by reading the mu-plugin off the server.

## [1.9.148] - 2026-09-22

### Fixed
- **The mail probe could send twice.** WordPress cron has a race: two concurrent cron processes can
  both pick up the same event before either unschedules it. Observed on 495lacrosse.com (two sends
  two seconds apart) and 4leaflax.org (two in the same second), same token both times.
  `run_mailcheck()` now claims the token with `add_option()`, which fails if the row already exists
  because `option_name` is UNIQUE, so exactly one process proceeds. A result-existence check cannot
  close this: in a real race neither process has written a result yet.

## [1.9.147] - 2026-09-22

### Added
- **Mail reachability probe (`ds_tripwire_mailcheck`).** Sends one token email and records
  `{token, to, accepted, error, time, context}` in `ds_mailcheck_result`, so a read-only collector
  can pair "what wp_mail() said" against "what actually arrived" and map the fleet for mail
  delivery. Inert until both `ds_mailcheck_to` (must pass `is_email`) and `ds_mailcheck_token` are
  set; sends nothing and writes nothing otherwise.

  It is bound on every request type because **it has to run in the web context**: `wp_mail()` can
  never succeed from WP-CLI on either platform. WP Engine has no `/usr/sbin/sendmail` at all, and
  Flywheel's is a setuid shim (`gogo_sendmail`) whose config is unreadable outside a web request,
  so a CLI test reports a false negative on every site. Trigger with
  `wp cron event schedule ds_tripwire_mailcheck now` then a request to `wp-cron.php`.

- **The real alert now records its own send result** in `ds_tripwire_last_notify`
  (`time`, `tier`, `to`, `accepted`). The `wp_mail()` return was previously discarded, so no site
  knew whether its own alert ever left and "found something but the mail failed" was unobservable.
  `accepted` means PHPMailer took it, never that it was delivered.

- `tests/mailcheck-stub-test.php` — 12 assertions over the real class with WordPress stubbed,
  covering the inert-without-options guard, an invalid recipient, the subject shape, and the
  failure path capturing PHPMailer's reason.

## [1.9.145] - 2026-09-22
### Fixed
- **Programs module: the Register button rendered as plain text on sites whose Beaver Builder Global Styles button fields are empty** (saltcitysports, and every site whose button colour comes from the bb-theme Customizer accent instead). The shared `DS_Module_UI::global_button_css()` helper reports success whenever Global Styles exist, even when it emits nothing, so the module's Customizer fallback never ran. The branch is now chosen on the actual global button background value: empty means the button takes `fl-button-background` / `fl-accent`, its text and hover mods, and the theme button radius, with Global Styles typography still applied. Seen on the Salt City test page after the 1.9.144 swap; the site-scoped mu-plugin had handled this case.

## [1.9.144] - 2026-09-22
### Added
- **LeagueApps Programs: column sorting, keyword search and pagination** (the V1 beta list from Zay, 2026-09-22).
  - **Sort by column.** Every heading except Register is a button: ascending, descending, then back to the default order, with `aria-sort` kept in step. Dates, prices, spots, ages, months and days sort as numbers (so `$1,395` outranks `$995` and `U9` precedes `U10`), text columns alphabetically. On phones, where the headings are hidden in the card view, a "Sort by" dropdown appears in the bar with the same choices. Off switch under Filters > Sorting.
  - **Keyword search.** A search box in the bar matches every word typed against every visible column (program, age group, location, sponsor, level…), combines with the dropdown filters, and "Clear filters" clears it too. Label, placeholder and width are editable; it shares the dropdowns' fill, text and border colours.
  - **Pagination.** Rows per page under Filters > Pagination (blank = everything on one page, so existing tables are unchanged). Previous / Next, a windowed page list (1 2 … 7), a "26–50 / 169" range label, and the page resets to 1 whenever a filter, search or sort changes; the pager hides itself when a filter leaves a single page. Colours and corner radius under Style > Pagination & sort arrows.
  - **Which programs are listed is now written in the builder** (Programs > What to show): everything LeagueApps marks Public and not deleted whose season is upcoming or in progress, one row per age group with the parent tournament never repeated, sold-out and closed-registration programs included unless hidden. Registration status is derived where LeagueApps leaves it blank. If LeagueApps does not answer, the last good copy (up to 7 days old) is served silently to visitors and a note is shown to editors only.
- Rows now carry a lowercase search haystack and a numeric sort key per column; a table with sorting and search switched off carries neither.
### Fixed
- **Phones ignored the filters (and would have ignored paging).** 1.9.143 moved the card layout into node-scoped CSS so the breakpoint could follow Beaver Builder, which made the card `tr { display:flex }` rule out-specify the static `.is-hidden` rule; a filtered-out row stayed visible below the site's small-screen breakpoint. Caught by the phone screenshot in this release's audit (160 cards where 25 were expected). The hide rule is now emitted node-scoped inside the same breakpoint block, and the browser test asserts computed visibility at 390px rather than class names.
- Verified in a real browser against the reference site's 169-tournament feed: 25-per-page paging with correct window and range, price / age / date sorting in both directions with the third click restoring the default, two-word search, search plus filter plus sort together, the phone Sort-by dropdown, and no sideways scroll at 390px.

## [1.9.143] - 2026-09-22
### Added
- **LeagueApps Programs: a Beaver Builder module that lists a partner's live LeagueApps tournaments, leagues, camps and clinics as a filterable table.** Replaces the hosted `la-listing-widget` iframe. Born as a site-scoped mu-plugin on saltcitysports (2026-09-20, Zendesk #456367, ClickUp 868m3dg4z / 868m3q8p3) and generalised here so any partner can use it. Opt-in under Features > LeagueApps Modules; it renders nothing for visitors until a site is configured.
- **Credentials live once per site, on a new Settings > DS Toolkit > LeagueApps tab** (site ID + public widget key, several rows for a partner with more than one LeagueApps site), never inside a module instance and never in a page layout. The feed is fetched server-side with three retries, cached ten minutes, and the last good copy is kept seven days, so one dropped mobile request can no longer blank the table with "Invalid Site Id or Api Key" (the hosted widget's `Promise.all` bug). One site failing no longer takes the others down. Editors get a "Refresh LeagueApps listings" admin-bar link; saving the tab clears the cache.
- **Everything the table can show or filter on comes from one field catalogue**, twenty-two values: program, age group, dates, start, end, month, sport, gender, type, youth/adult, registration status, season status, days, location, city, season, level, format, sponsor, price, spots, register. Columns and filters are drag-ordered repeaters that pick from it; each column has its own header text, alignment, width and wrapping. Month options sort chronologically, age groups numerically (`9u` before `10u`, and soccer's `U9` before `U10`), days in week order, and the Days filter matches a row that contains the day. The API has no server-side filtering (verified: `type=`, `sport=`, `mode=`, `limit=` all return the full 484 KB), so scoping is done here from the cached copy.
- **Dates and months are derived from the program's real start and end**, not from text an admin typed into an unrelated field. On the reference site 24 of 169 tournament date ranges and 10 of 219 months disagreed with the program's own dates (typos like `10/14/26`, "April" on a June program). A partner whose admins do type meaning into Sponsor / Season / Experience Level keeps that through the Field mapping section, which reads any catalogue value from a raw LeagueApps field instead. Registration status is derived where LeagueApps leaves it blank (sold out from spots, closed from the registration end date).
- **A Style tab that covers the whole table**, with four palette-neutral presets (striped, bordered grid, minimal, card) as a base layer that any field overrides: table background, border mode (row lines / full grid / outer frame), width and colour, corner radius, shadow; header background, colour, typography and its own underline; row background, stripe, hover, colour, typography, program-name emphasis and responsive cell padding; the filter bar's label colour and typography plus the dropdown's fill, text, border, radius and width (the hosted-widget port hardcoded a white dropdown, which broke on every dark section), gap and spacing; the register button inheriting the site Button or fully custom including typography and padding, and three sold-out treatments; the empty-state text; and the phone card view (card background, padding, radius, gap, bottom line, field-label colour, size and case, program-name size), which now breaks at the site's own Beaver Builder small-screen breakpoint instead of a hardcoded 767px. Program-name emphasis is emitted with the column class so a row typography weight no longer flattens it.
- Verified on a stub render harness against the reference site's real 226-program feed (38 assertions: row counts computed independently from the payload, no key in the HTML, escaping, `//` register links normalised to https, ordering, mapping, every Style field's CSS) and in a real browser (combined filters, multi-day match, clear, counts, no sideways scroll at 390px, header hidden and name first on phone). Desktop and phone screenshots of four presets reviewed.

## [1.9.142] - 2026-09-20
> Ships as 1.9.142: v1.9.141 was published in parallel (#210, the Duplicator Pro clearance below) while this was in review.
### Fixed
- **Ported from `fleet-audit/bin/ds-scan-engine.php`, where it existed uncommitted: a closure literal passed to a callback sink is not a dynamic call.** New `dsscan_range_is_closure_literal()`. `array_map(function($file){...}, $data)` has its callback fixed at compile time, so no request value can redirect it. The taint set is keyed by variable NAME for the whole file, so a closure PARAMETER reusing a name tainted in an unrelated method (Everest Forms 3.6.0: `$file` from `$_POST` at line 136, reused as a closure param at line 1408) scored stock wordpress.org-verified code **CRIT 125** and emailed the fleet (juventusny.com, twice). Only the START of the range counts, so `array_map($_GET['f'], $x)` still fires; the selftest carries both assertions, **41 -> 43**. This fixes the class at the rule, where the 1.9.140 hash only covered one version. The two engine copies are byte-identical again.
### Added
- **False positives no longer need a release. Tripwire now fetches a fleet-wide allow list and deny list from this repository once per cron cycle.** Every vendor false positive so far (Forminator, GTranslate twice, PixelYourSite twice, Duplicator, Gravity Forms, Everest Forms, wp-console) cost a release and a multi-hour push across ~1,100 sites to silence one file. From this release a verified hash committed to `lists/tripwire-allow.md5` is live on every site within the hour. Same for `lists/tripwire-deny.md5`, which NAMES malware in the alert (`KNOWN MALWARE: <name>`), so a new payload hash is recognised fleet-wide without shipping code. Alipio: *"lets prevent spamming notif the worse bug double check before fleet releasing."*
- **Designed so the worst it can do is nothing.** The remote lists can only ADD to the bundled `includes/known-good.md5`, never remove. A deny entry only labels a finding the engine already scored on behaviour; it never creates one, so a wrong deny hash cannot manufacture an alert on a clean file. Every fetch failure leaves the bundle in charge, which is the exact behaviour of every earlier release: not 200, not `text/*`, over 512 KB, a transport error, anything thrown. **A body with zero valid hashes is a failed fetch, never an empty list**, because an HTML error page, a rate-limit notice and a truncated response all parse to zero. A failure after an earlier good fetch serves the **last good copy** (30-day cache). Failures retry every 15 minutes; successes cache one cycle plus a per-site jitter (`crc32(home_url) % 900`) so the fleet does not hit GitHub in the same second. The fetch runs **before** the scan deadline is stamped, so a cold 4-second fetch never eats scan budget. Neither loader can throw; the call site catches anyway and falls back to "suppress nothing", the loud direction.
- **Public on purpose.** The lists hold md5s and nothing secret. A private repo would put a read token on every one of ~1,100 sites, where the first compromised site leaks it. The security property is WRITE access to `main`. (Branch protection on `main` is currently off and four accounts can push; recommended, and a decision for Alipio.)
- Per-site fetch health is recorded in state (`content.remote`: `fetched` / `cached` / `fail (...)`, with counts), so a scan that suppressed or named more than the bundle can say where that came from, and a dead endpoint is visible rather than silent.
- Reachability verified before building: a Flywheel container and a WP Engine install both fetched `raw.githubusercontent.com` from PHP in ~200 ms.

### Method
- **Beyond the ported closure-literal fix, the engine is unchanged.** The remote lists live entirely in `class-ds-tripwire.php`; `ds-scan-engine.php` differs from 1.9.138 only by that one function and its selftest passes **43/43** against the shipped copy. A pre-tokenise md5 skip (a real speed win) was deliberately left out: it is a bigger engine change, and the ask was no notification spam, not speed.
- The parser is a pure function so the unit test can feed it garbage. `fleet-audit/bin/ds-tripwire-unit.php` goes from 21 to **53 assertions**: HTML error pages, rate-limit notices, empty and non-string bodies, 31- and 33-character near-hashes, truncated last lines, CRLF, uppercase, named entries; and for the fetcher, timeout, 404, 200-with-HTML, wrong content-type, oversized, a good fetch cached with jitter, a cache hit making no HTTP call, and an outage after a good fetch serving the last good copy.
- Seed lists ship with today's eight verified allow hashes and three named deny hashes (the mightykicks `cache.php` payload, the fsafc `.mp4` stager, the northshorestars `db.php` cloaker), so the first fleet fetch is a clean `fetched` rather than a `no valid hashes` failure.
- `lists/README.md` documents how to add a hash and every failure mode.

## [1.9.141] - 2026-09-20
### Fixed
- **Duplicator Pro's `SnapUtil.php` is not a web shell** (#210, released without a changelog entry; recorded here so the history has no hole). `duplicator-pro` 4.5.22.5 `src/Libs/Snap/SnapUtil.php` (`0c9e96ab…`) fired the `cbinput` rule twice, exactly like the free build cleared in 1.9.140. Premium, so hand-read rather than wordpress.org-matched: at lines 217, 235, 823 and 875 the `$func`/`$callback` values are parameters of Duplicator's own `arrayGroupBy` / `arrayMapRecursive` / `arrayFilter` helpers (235 is an array callable to its own class), and the file's only superglobal reads (478-503) are a separate by-name accessor with no data flow into those callbacks. Note the Pro file is NOT the free file with a different header: 269 code lines differ (return types, a new `getCallbackName`), so the free hash never covered it. Site: bigtimehoops.net.

## [1.9.140] - 2026-09-20
> Ships as 1.9.140, not 1.9.139: v1.9.139 was published in parallel for the wp-console Symfony clearance (see below) while this work was in review, so the number was taken.
### Fixed
- **The five vendor files behind every remaining CRITICAL email after the 1.9.138 push are now cleared by hash.** Alipio asked for a per-site exclusion on the sites that kept paging; this does it by **md5 instead**, because all five are stock vendor code: a per-site rule would silence 5 sites and leave the other ~1,100 running the same plugins to keep emailing. Each hash was read off the live container, then the exact plugin version was downloaded from `downloads.wordpress.org` and md5'd locally, and every one matched byte-for-byte. These are free wordpress.org plugins, so this is a provable match rather than a judgement call:
  - `google-language-translator` **6.0.20** `url_addon/gtranslate.php` (`7bc1ae79…`, 11,240 b) - fired "self-rewriting resurrection loader" on the addon's own `debug.txt` logging. **Version drift only**: 7.0.1's `39cae140` was already listed. Sites: fcwestchester.com, legacyvolleyballcenter.com, southlandsoccerleague.com.
  - `duplicator` **1.5.17** `src/Libs/Snap/SnapUtil.php` (`0642862d…`, 34,521 b) - fired the `cbinput` rule twice (`call_user_func` + `array_map`), 60+60 straight past a CRIT threshold of 100. Site: fredericksocialsports.com.
  - `pixelyoursite` **11.4.0** and **11.4.1** `includes/class-pys.php` (`9ac11229…` / `19c83b5f…`) - fired "search-engine cloaking" and "injects a Search Console verification meta AND touches user/admin state". That is precisely what a tracking-pixel plugin does. Sites: mason.m14hoops.com, brsoccer.org.
  - `gtranslate` **5.0.1** `gtranslate.php` (`e5c8b1b1…`, 190,525 b) - a translation proxy that legitimately reads `php://input` and sniffs the user agent. Note this is a **different plugin** from `google-language-translator` above. Site: brsoccer.org.
- **1.9.138 shipped an allowlist that was already 23 hashes out of date.** `includes/known-good.md5` had been regenerated in the working tree but never committed, so the release carried 16,148 hashes while the tree held 16,171. The missing 23 were the 20 files this plugin itself changed in 1.9.138 plus the three `wp-console` bundled `symfony/string` copies. That is why icelinequadrinks.com still emailed **after** getting 1.9.138: the fix was written but not shipped. The list now goes to **16,173** hashes. Regenerating is part of cutting a release, not an afterthought.
- **Our own Search Console verification file no longer reads HIGH.** `KNOWN_GOOD_GSC` in `class-ds-tripwire.php` already clears our token for the web-root scanner, but the **content engine** has its own `google-site-verification` rule (+60) that never consulted that list, so `googleb53305670f66d641.html` scored HIGH on all six sites where we placed it deliberately. Its hash is now listed. This is a stopgap: making the engine consult `KNOWN_GOOD_GSC` is the real fix and is still open.

### Method
No rule was softened and no rule was changed at all in this release; it is purely gate data. The engine selftest still passes 41/41. Deliberate exclusions hold: `wp-file-manager` and `css-hero/image_upload.php` remain out, and no malware hash from this campaign is present (checked explicitly for the kit `.htaccess` `17390d4be…`, the fsafc `.mp4` polyglot `e8342b8a…` and the mightykicks `cache.php` `60a4ef31…`).


## [1.9.139] - 2026-09-20
### Fixed
- **wp-console's vendored Symfony is no longer reported as a web shell.** DS Tripwire emailed **3 CRITICALs every night** on `icelinequadrinks.com` (install `icelinerinks`), one per bundled PHP-version lib: `wp-content/plugins/wp-console/lib/php-{7.4,8.0,8.4}/vendor/symfony/string/AbstractUnicodeString.php`, each scored **120** for "runtime-assembled call to a dangerous function: preg_replace() (name built from string fragments/variable to evade scanners)".
- **The rule fired correctly on stock library code.** `AbstractUnicodeString::replaceMatches()` picks between two PCRE functions, stores the NAME IN A VARIABLE, then calls the variable: `$replace = 'preg_replace_callback';` in one branch, `$replace = 'preg_replace';` in the other, then `$replace($fromRegexp.'u', $to, $this->string)`. That is exactly the shape a shell uses to beat a grep for `preg_replace(`, which is why the rule exists and why it stays unchanged. This is the hash gate's job, not the engine's.
- **Verified against upstream, not by inspection.** Each file was hashed against its exact Symfony tag at `raw.githubusercontent.com/symfony/symfony/<tag>/src/Symfony/Component/String/AbstractUnicodeString.php`, and **md5 AND byte size match on all three**: `05ee97f2…` = v5.4.31 (27,545 b), `077bb92f…` = v6.0.19 (27,130 b), `f6eccd56…` = v7.3.4 (28,516 b). wp-console ships one vendor tree per PHP target, which is why there are three hashes and not one; three different versions at three different sizes, all mtime 2025-12-05, is also the wrong shape for a planted payload, which drops one file.
- **Blast radius is small but the noise was permanent.** wp-console appears on **1 of the ~120 tracked site folders** and is not in the dslaunchpad5 blueprint, so this was 3 emails a night from a single install, indefinitely, for code that provably matches upstream. Note that **deactivating the plugin would not have stopped it**: Tripwire scans files on disk, not the active-plugin list.

### Also
- `includes/known-good.md5` regenerated: **23 hashes added, now 16,167**. Three are the Symfony files above; the other **20 are catch-up** from variant rows accepted into `fleet-audit/manifests/README-variants.md` after the list was last built on 2026-09-18 16:08 - the WPMU DEV per-download watermark files on `wpmudev-updates` 5.0.2, `wp-defender` 6.2.4 and `forminator` 1.57.2, the `bb-theme-child` stock variants, the Flywheel `autoupdater` 6.1.8 build, `ds-origin-guard.php`, and our own 1.9.137/1.9.138 files. Every one was verified before it became a variant row; none is new trust.

### Not changed
The engine. No rule was softened, no score lowered, no path exempted. A dual-use construct in vendor code is cleared by hash or not at all.

## [1.9.138] - 2026-09-20
### Fixed
- **A PHP-generated `.html` template is no longer reported as a web shell, which is what was standing between the fleet and a WP Engine rollout.** The polyglot rule added a flat **120** for any non-PHP-extension file that opens with a PHP tag, against a `DSSCAN_CRIT_SCORE` of **100**, so that one signal convicted on its own with no corroboration. WPMU DEV ships Forminator's CSS partials as `.html` full of PHP and `include()`s them from `assets/js/front/templates/**.html`, so every install carrying Forminator reported them as web shells. Measured on `absolutevbc.wpenginepowered.com` (already on 1.9.137): **242 CRITICAL findings in a single 110 KB email, 242 of 242 from that one plugin, zero real malware.** Forminator 1.57.3 ships 289 such files. Across WP Engine, **420 of the 464 installs still on 1.9.130 carry Forminator**, so switching the content scan on fleet-wide would have produced on the order of **101,000 false CRITICALs and ~46 MB of email** - precisely the "alert nobody reads" failure this layer exists to prevent, and 180x the ~550 emails that 1.9.137 was released to stop.
- **The fix is the rule's own argument, applied consistently.** Three lines above, the mid-file case already reasons: *"nginx never hands .js to PHP-FPM, so it cannot execute - report, do not cry wolf."* That holds identically for `.html`: no web server hands it to PHP-FPM, so such a file cannot execute on its own request and is only reachable through an `include()`. `.html`/`.htm` now score **45** (REVIEW: recorded in state for `fw-check-site-v2.sh`, never emailed) and need a second signal to convict. **Every other extension keeps the full 120**, because an image, a media file or a dotfile is never a legitimate PHP template - which is what still convicts the akismet husk dropper (61 KB of pure PHP named `logo-*.png`) and yesterday's real find, a `goto`/`metaphone` polyglot named `mrLasYweNhUTjSB.m3u8`.
- Verified against the real files, not a fixture: the same 289 `.html` files on that install score **242 CRIT / 47 REVIEW** on the shipped 1.9.137 engine and **0 CRIT / 289 REVIEW** on this one.

### Method
Two assertions added to `fleet-audit/bin/ds-scan-selftest.sh` (now **41**, all passing against both engine copies): a Forminator-shaped `.html` template must **not** be CRIT, and a `.html` holding `system($_GET[...])` plus `eval(base64_decode($_POST[...]))` still **must** be. Both were shown to fail against the pre-fix engine before being accepted, so the tuning cannot be quietly undone. `fleet-audit/bin/ds-scan-engine.php` and `includes/ds-scan-engine.php` are byte-identical again; the CLI copy is what `fw-clean-site.sh` and `fw-check-site-v2.sh` use, and it had the same bug, which is why a cleanup plan on palsports.org proposed quarantining 30 Forminator templates.

### Still open, deliberately not in this release
The kit `.htaccess` md5 `17390d4bee89c5561d4db280997b9699` (byte-identical on three infected sites, 2026-09-19) is not yet a rule, and the `cbinput` stacking false positive on Divi's `__call` dispatch is unchanged. Both are new detection logic; adding them immediately before a 500-install rollout would trade a known false-positive flood for an unmeasured one.

## [1.9.137] - 2026-09-19
### Fixed
- **The known-good list now covers the vendor code the fleet actually runs, which is what stops stock plugins emailing as web shells.** 1.9.136 shipped the hash gate and it worked: on a 20-site pilot it cleared **235 of 288** flagged files by itself. The list was just short. **5 of those 20 sites (25%) still sent 21 CRITICAL emails, every one of them stock vendor code** - Gravity Forms, GTranslate, UpdraftPlus and 14 Forminator template files. Extrapolated across the ~660 Flywheel sites still on an older build, that is roughly 130 sites and ~550 emails, which is precisely the "alert nobody reads" failure the content layer was built to avoid. `includes/known-good.md5` goes from 16,085 to **16,144** hashes: **48** vendor files from the pilot plus the **11** files of our own that 1.9.133-1.9.136 changed.
- **The list had stopped covering our own plugin.** It was generated at 10:41 UTC on 2026-09-18, before the 1.9.136 manifest rows existed, so the 11 files that actually changed across 1.9.133-1.9.136 were absent - including `includes/ds-scan-engine.php` and `features/class-ds-tripwire.php`. Those two survive only on the absolute-path self-exemption, so the hash-gate backstop behind that exemption did not exist. Regenerating from the current manifest restores it. `known-good.md5` can never contain its own hash, and a release always changes files the shipped manifest predates, so the self-exemption stays load-bearing by design.

### Method
Every hash added carries evidence, recorded per line in `fleet-audit/bin/gen-known-good.sh`. The engine was run in **CLI mode** on each pilot site (read-only: no email, no option write, no DB touch), then **each plugin was verified individually** with `wp plugin verify-checksums <plugin>`. 13 plugins returned "Verified 1 of 1", so those files provably match wordpress.org. 6 premium plugins have no wordpress.org checksums, so each flagged file was **read on a live container** instead: Gravity Forms' `create_function()` is stock 2017 code with the upload gated by `check_admin_referer()`; Forminator's `.html` files are PHP-generated CSS partials, since WPMU DEV uses that extension for PHP templates, and its `upload.php` guards correctly with `wp_generate_password` + `sanitize_file_name` + `wp_check_filetype` + `wp_unique_filename`; Beaver Builder calls back into its own registered field config behind `is_callable`; WP Engine's migration plugin writes to `wp_tempnam()`; Smart Slider's controller opens with `validateToken()` and its `range()` builds a random filename suffix, not a function name; wp-defender's is a `#!/usr/bin/env php` vendor CLI tool.

**Two findings were deliberately NOT cleared.** `wp-file-manager` stays out, as before. New: **`css-hero/image_upload.php`** stays out. It builds its destination path straight from `$_FILES['newpicture']['name']` with no `sanitize_file_name()`, and its only gate is `mime_content_type()` against `get_allowed_mime_types()`, which never compares the extension. It returns 500 standalone because `wp_upload_dir()` is undefined without WordPress, so it is not directly exploitable, but the finding is legitimate and must keep firing. A false positive is a file we have read and understood; an unread file is not a false positive.

## [1.9.136] - 2026-09-18
### Added
- **The `lxml.ahkj.lol` remote loader is now named, not just scored.** Found 2026-09-18 byte-identical on plljuniors.com and summitfieldhockey.com as a 567-byte `/www/.gitignore` **polyglot** (md5 `79880f0eb3d9cddb3198626bcbd6c081`): it opens with a PHP tag despite the filename, assembles its variable name with `chr(0x78^0x1d)`, and curls its payload from `http://lxml.ahkj.lol/gitignore.txt` at runtime. The URL is **base64, never plaintext**, so the fingerprint matches what is actually on disk: `aHR0cDovL2x4bWwuYWhrai5s`, the 24-character prefix that encodes `http://lxml.ahkj.l` and stays stable whatever path follows, because base64 encodes in fixed 3-byte groups. A plaintext `ahkj.lol` variant is listed too. The engine already caught this behaviourally as a polyglot; the fingerprint means the alert says which campaign it is.
- **`KNOWN_BAD_MD5`: malware identified by exact hash gets named in the alert.** Hash, not filename - this dropper wears a `.gitignore` name precisely because a filename is worthless as evidence. Findings whose md5 matches lead with `KNOWN MALWARE: <name>`, which matters when someone is triaging twenty alerts at 3am.

## [1.9.135] - 2026-09-18
### Added
- **Tripwire can now clear known-good code, which is what stops it reporting stock plugins as web shells.** The engine's own header has always said "WHAT MAKES IT SAFE TO BE AGGRESSIVE: the CALLER suppresses findings whose md5 is known-good" - and `fw-check-site-v2.sh` does exactly that with the fleet manifest. This plugin had no gate at all, and the difference was stark: on thepaohio.com the scanner reported **3** findings and the in-plugin scan alerted on **100 files**. Same engine, same rules. `includes/known-good.md5` now ships 16,085 hashes (the blueprint stack plus five hand-verified premium files) and a finding whose md5 is on the list is dropped. Suppression is by **hash, never by path or name**: a file cannot be made to collide with a verified hash, and if it matches then it is that file. A missing or unreadable list means no suppression, so the failure mode is "keep scanning", never "go quiet", and the count of suppressed findings is recorded in state as `content.cleared` because a scanner that goes quiet has to be able to say why. Regenerate on each release with `fleet-audit/bin/gen-known-good.sh`; a stale list only ever costs a false positive.
- **Our own Search Console verification files are no longer reported as attacker tokens.** A `google<16hex>.html` in a web root is indistinguishable from an attacker's by shape, so the five legitimate files placed on 2026-09-18 would each have been flagged. New `KNOWN_GOOD_GSC` list, checked before the attacker list.

### Fixed
- **A callback name built from request input joined to a literal is not an arbitrary function call.** The rule's own comment said "only when it is a bare value" but it never tested for bareness, so it fired on any dynamic callback. Beaver Builder core does, in `classes/class-fl-builder-auto-suggest.php`: `if ( str_starts_with( $action, 'fl_as_' ) && function_exists( $action . '_value' ) ) { call_user_func_array( $action . '_value', ... ); }` - guarded three ways, with the callable space limited to the `fl_as_*_value` functions that already exist. That scored **HIGH 60 on every one of ~1,200 fleet sites**. An affixed name (literal of 3+ chars) now scores 25 with honest wording; a bare one still scores 60.
- **`call_user_func($_POST['f'], $x)` scored NOTHING, and now scores HIGH 60.** This is the textbook dynamic-call backdoor and it was invisible: `$_POST['f']` contains a `[`, and the method-dispatch stand-down treated **any** `[` as an array callable. `[` is overloaded in PHP - a callable literal `[$o,'m']` never follows a variable, an index always does. Found by writing a test that asserted the bare case still fires after the change above; it did not. **This was a detection gap, not noise.**
- **`preg_replace()` with the `/e` modifier is scored by whether this PHP can execute it.** PHP 7 removed `/e`: the call warns and returns null, so the replacement never runs. Scoring it as live RCE made stock Headway theme code **CRITICAL 132** on three fleet sites, and the flagged line is the documented WordPress serialization-repair idiom which the file's own comment describes. Full weight (120) stays where it can execute (PHP 5); on PHP 7+ it scores 15 as a legacy code smell. The self-test assertion is now version-aware and still demands CRITICAL on PHP 5, which is what proves the gate is wired the right way round.
- Three more attacker Search Console tokens added to `KNOWN_BAD_GSC`, taking it from 8 to 11: `517c3ca44ca38f1d` (found on **two** unrelated sites, the same many-sites-one-token pattern that identified the previous two), `48d14fbc900051df` and `3222669cc1aaedd0`. All three had scored only REVIEW because they were unknown.

## [1.9.134] - 2026-09-18
### Fixed
- **Tripwire no longer reports itself as a web shell.** Since WordPress 6.3 the plugin updater keeps a rollback copy of the plugin it is replacing at `wp-content/upgrade-temp-backup/plugins/<slug>/`. The content scan walked it, and because the engine's self-exemption is by **absolute path** only the live copy was exempt, so our own files were tokenised and scored on the campaign markers they exist to hunt: 915 on `includes/ds-scan-engine.php` (it carries `WDG-CORE`, `BypassServ` x4 and `flf_pnpur_ybt` as literals) and 140 on `features/class-ds-tripwire.php`. Both are CRITICAL, and CRITICAL emails. Observed on somerssports.org at 17:15 UTC and **five times in one evening** on oklahomabasketballacademy.com, whose gated re-scan then showed no malware whatsoever. Left alone it would have fired on every fleet site after every toolkit update. `wp-content/upgrade-temp-backup/` and `wp-content/upgrade/` are now skipped: WordPress never executes either, so neither is a load path. The self-exemption is deliberately still absolute-path, because content-based self-recognition is spoofable.
- **"Executable" now requires room for code.** A file counted as executable on its extension alone, so skyy2win.com's **47,082 identical 7-byte `<?php` directory-index guards** (md5 `3beefb00777a6bd04265b7d33c23efa9`) each counted as one. That site produced 2,494 HIGH plus 6,326 REVIEW findings and a **7.6 MB alert email that Gmail delivered as an attachment nobody could open**, while **242 real payloads sat in the same tree unread** - a doorway kit, fake `wp-login.php` and `wp-cron.php`, and an `accesson.php` backdoor. Files of 16 bytes or fewer are no longer executable content; the smallest useful shell, `<?php eval($_GET[0]);`, is 21. The **name**-based shell rules are deliberately not gated on this, so somerssports.org's 0-byte `filefuns.php` is still caught by name - which is how it was caught.
- **A method named like a builtin is not the builtin.** `call_user_func_array( array( $this->redis, 'eval' ), $args )` was read as PHP's `eval`, because the callback literal was matched anywhere in the argument range. It is the Redis client's `eval` **method** (Redis runs Lua server-side), and WPMU DEV Hummingbird's Redis object cache calls it on every cache read: stock 3.21.2 scored CRITICAL 110 on 1812sports.com and the cleanup quarantined a vendor file. The enclosing bracket is the only thing that separates the two cases, since `usort($a,'system')` and `array($o,'system')` are the same token shape locally, so the rule now walks back to the bracket enclosing the literal and stands down only for an array callable. A bare string callable in any argument position still scores.
- **A site's own bespoke web-root code can be declared, per site.** New filter `ds_tripwire_root_extra_allow` takes an array of **exact** folder or file names (never a regex, so a site cannot break the scan with a bad pattern) and is applied on top of the built-in allowlist. brsoccer.org keeps a 2019 schedules application in `/www/events/`, `/www/classes/` and `/www/require/` that `bb-theme-child/header.php` requires on every page; quarantining it took that site down for ~25 minutes. Worse, `/events` is also a published page slug, so the page-shadow rule scores it CRITICAL, and CRITICAL deliberately never baselines, so it alerted every single day with nothing anyone could do about it. The names now live in a small mu-plugin on that site rather than in this plugin's hardcoded list, because they are that site's facts, not the fleet's.
- Correction to the 1.9.132 notes: the per-site kill switch is `wp option patch insert ds_toolkit_settings tripwire_content_enabled 0`. `patch update` fails with `No data exists for key` when the setting has never been set, which is the normal case since it defaults to on by absence. Use `patch update` only to change it back to `1`.

## [1.9.133] - 2026-09-18
### Added
- **Gradient headline text `{g}…{/g}` in the Heading and Hero Banner modules (GH #200).** `Train harder. {g}Compete brighter.{/g}` renders the wrapped text with a left-to-right two-colour gradient (CSS `background-clip: text`), and only that text: the rest of the headline keeps its normal colour, and the eyebrow, subtext, stats, buttons and overlay are untouched. Two new colour fields under Style → Colours, **Gradient Start Colour** and **Gradient End Colour**, with the same picker and global-colour connections as the accent fields. A blank value falls back to the module's accent colour (Heading Accent / Accent Word), and when that is blank too, to the global accent. The gradient follows the text across line breaks and responsive wrapping (one continuous sweep, not restarted per line), verified in the browser at desktop and phone widths.
- **Safe by construction.** The marker is swapped after the existing inline sanitiser, so it adds a fixed `<span>` and nothing else; text between the markers has already been cleaned. Only a matched `{g}…{/g}` pair is converted, so a stray `{g}` or `{/g}` stays as literal text instead of leaving an unclosed tag. Markers are not nestable: wrap separate ranges rather than putting `{g}` inside `{a}` or `{outline}`. `{a}` and `{outline}` are unchanged.
- **Byte-identical output for everything that does not use it.** Rendered against the previous release on a stub harness: headings and heroes without `{g}` produce the same HTML and the same dynamic CSS as before, including modules with an accent colour set, because the gradient variables are only emitted when a gradient colour is set or the headline contains the marker. Style 2 (page banner) headlines come from the page title or the ACF lead heading; set the two gradient colours on the module to style a `{g}` placed there.

## [1.9.132] - 2026-09-17
### Added
- **Tripwire scans every file by BEHAVIOUR, hourly.** Until now every check asked "does a name match?". On dallaskicsfc.com, of the five malicious files inside one fake plugin, four were caught only by the `Nx###.php` filename rule and the fifth (`dsa.php`, an `eval(base64_decode(strrev(curl())))` loader) by no rule at all; the fake plugin carried a valid `Plugin Name:` header so the folder check waved it through. Rename the shells and the site read clean. And `w5x9k2m7q4.php` on the same site spelled `"e"."x"."e"."c"` from fragments precisely so that grep finds no `exec(`. The new `includes/ds-scan-engine.php` tokenises each candidate file with PHP's own `token_get_all()` and scores what it does: request input reaching a command sink, `eval` of a decoder, a call name assembled at runtime, a self-rewriting loader, the campaign's markers. Measured 63/63 on the fleet's malware corpus and 0 CRITICAL on 10,893 clean blueprint files.
- **It is built not to hurt the site.** The engine is loaded inside the cron callback only, inside `try/catch`, never at bootstrap; a broken engine costs one cron run, not a page view. Each run scans for at most 15 seconds and resumes from a cursor, with files modified in the last 72 hours always first, so a fresh drop is seen within the hour while the full sweep continues across runs. Nothing above 256 KB is tokenised (measured 346 bytes of memory per source byte on a token-dense file) and the engine refuses to tokenise without memory headroom, degrading to a regex check instead of a memory fatal. A run that dies on a poison file is noticed by the next run, which skips ahead. Symlinked directories are not descended (Flywheel's root-owned core).
- **Only CRITICAL emails, once per file per day.** HIGH findings are recorded in plugin state for `fw-check-site-v2.sh` to show; there is no fleet manifest inside the plugin to clear dual-use vendor code, and an alert that fires on clean sites is an alert nobody reads.
- **The plugin can verify its own folder.** When a release ships `includes/release-hashes.txt` (sha256 of every PHP file), a PHP file inside `plugins/ds-toolkit/` that is not on the list, or one whose hash differs, is CRITICAL. The workflow step that generates the list needs the `workflow` token scope and follows in its own PR; until then the folder check is skipped, never a false alarm. Tripwire and the engine are exempt from the content scan by exact path, never by content, because a string can be copied by an attacker.
- **PHP 7.4 stays supported.** 98 fleet sites still run 7.4. The changed files were syntax-checked on a live 7.4 container before this release; a release-workflow lint job on 7.4, 8.2 and 8.4 (a parse error would leave the release without its zip, which the updater never offers) follows with the workflow PR above.
- Manual run for a support session or a canary: `wp eval 'DS_Tripwire::content_scan_now( 60 );'`, then read `wp option get ds_tripwire_state --format=json` (`content` key).
- Kill switches that need no deploy: `define( 'DS_TRIPWIRE_CONTENT_OFF', true );` in wp-config, or per site `wp option patch update ds_toolkit_settings tripwire_content_enabled 0`, or the `ds_tripwire_content_enabled` filter. The daily IOC check is unaffected by any of them.

## [1.9.130] - 2026-09-16
### Fixed
- **Tripwire now watches the web root, and reads the right one.** The September wave planted a `<hex>wp` web shell at the web root (not wp-content) on rattlers and eysoccer, where it sat through two cleanups and was used 10-14 days later to drop page-shadowing doorway folders (gambling pages to Google, empty 500s to members: 72 failed `/register/` loads in one day). Tripwire ran daily on both sites the whole time and found nothing: no check listed the web root, and the one that tried read `ABSPATH . 'error.php'`, which on Flywheel resolves to the root-owned `/wordpress/` platform directory, not `/www` where the attacker writes. The web root is now `dirname(WP_CONTENT_DIR)` on every host, and it is listed against an **allowlist** of what belongs; anything else is a finding. A `<hex>wp` folder, a folder named after one of the site's own published pages, the Play Store doorway kit (3+ of its 7 files or 3+ bulk sitemaps), and the 8 known attacker Google Search Console tokens are CRITICAL. Attacker names are deliberately not enumerated: the previous web-root rule was `^[0-9a-f]{5,12}$` and missed the entire `<hex>wp` family because `w` and `p` are not hex.
- **"Executable" is judged by extension or header, not extension alone.** Every 600 KB doorway `index.php` was static HTML with no `<?php` tag and PHP ran it anyway; the hidden shells wore `.php5`, `.phtml`, `.php7`, `.png` and `.mov`. A file counts if it has a PHP-family extension or `<?php` in its first 4 KB.
- **Fixed-name shells are hunted where they were found.** `Nx###.php` sat inside every one of 35 fake `starter-*` plugins, `egl.php` and `kir.php` in the fake themes and twice in uploads, plus the self-resurrecting `.sys_cache_log/` nest. A name-only walk (plugins/themes 3 deep, uploads and web root 1-2 deep, 20k entries max) reports them as CRITICAL. Measured 0.3-1 s warm, 2-5 s cold, once a day inside wp-cron.
- **Findings carry a severity, and only CRITICAL and HIGH email.** The subject leads with the tier so the inbox sorts itself. REVIEW findings (an unexpected folder with no executable content, a physical sitemap file, an unknown verification token) are recorded in plugin state only.
- **A legitimate stray folder emails once, not daily.** A site's own bespoke code (`/classes/`) or an old WordPress copy (`/gkb001/`) would otherwise page the team every morning forever. Non-critical web-root findings are remembered in state (`root_seen`) after their first report; CRITICAL never baselines.
- **Design Shop staff adding their own access never emails, from the instant hook too.** Our own cleanup logins on 2026-09-15 arrived via WP-CLI as "unknown actor" and paged the team twice about ourselves. Any `@leagueapps.com` administrator is recorded in the audit log and skipped.
- `DS_Tripwire::scan_root( $dir )` is public and static so the web-root classifier can be pointed at a `.quarantine-*` folder holding the real malware as a test with no fixtures. Verified against 54 quarantined items on two sites before release.

## [1.9.129] - 2026-09-15
### Added
- **Marquee items support `{outline}…{/outline}` (GH #194).** `2026 {outline}TRYOUTS{/outline} NOW OPEN` renders TRYOUTS with the same `.ds-outline-text` stroke the Heading and Hero modules use, following Theme Setting, with the same per-module **Outline Text Colour / Width** overrides added under Style → Colours. Linked items previously escaped all markup and now share the same safe inline path as plain items. Items without the marker render exactly as before.

## [1.9.128] - 2026-09-15
### Fixed
- **A second copy of the plugin can no longer take the site down.** A GitHub "Download ZIP" install lands in `plugins/ds-toolkit-main/`, which sorts before `plugins/ds-toolkit/` in `active_plugins`. With both active, the old copy defined `DS_TOOLKIT_PATH` first and the new copy's includes resolved into the old tree, where `class-ds-module-ui.php` never existed, so every request fataled (leadingedgeelite.com for ten days from 2026-09-05; coquivolleyballclub.com the same). The bootstrap now returns early with an admin notice naming both folders when `DS_TOOLKIT_VERSION` is already defined, so the collision is a notice instead of an outage.

## [1.9.127] - 2026-09-08
### Added
- **Hero Banner Style 1 gets an optional Eyebrow Image (GH #192).** A new photo field at the top of the Text section renders a crest, badge or logo directly above the Eyebrow text. Set nothing and nothing is output, not even a gap. The image keeps its aspect ratio, never stretches to the hero width, follows the hero's alignment at every breakpoint, and shrinks on narrow screens. An **Eyebrow Image Size** control authors the height (width follows), responsive per device; blank is 72px. The library alt text rides along when the attachment has one. Style 2 and Style 3 are untouched, and a hero saved before this release renders byte-for-byte as before.

## [1.9.126] - 2026-09-08
### Added
- **Origin Guard blocks the WDG doorway (payload 1.1.0).** The Sep 2026 botnet re-installs its kit by requesting doorway query strings (`ITMCODE=`, `ARRAY=`, `sale/search/detail`, `juejiang`) and shell paths (`/images/images`, `/fonts/fonts`, hex web-root folders, `cache.php`, `filefuns.php`, `plugins/starter-*`). The generated mu-plugin now answers 403 to those before WordPress loads. Signature-only: no IP rules, because PHP sees the host's edge address. Every site rewrites its Origin Guard file on this update.
### Fixed
- **Tripwire no longer pages the team about the toolkit's own files.** `ds-antibot-off.php` and `ds-doorway-block.php` (incident-response helpers) join `ds-origin-guard.php` as managed names, but a managed name is trusted only when the file is under 4 KB and carries no eval/base64/goto obfuscation; an attacker's loader wearing one of those names still alerts (they overwrote `ds-origin-guard.php` once). 43 false alarms on 2026-09-08.
- **Tripwire's nightly admin roster ignores Design Shop staff** (`@leagueapps.com`), matching the instant check's trust rule since 1.9.125.

## [1.9.125] - 2026-09-05
### Fixed
- **Tripwire stops crying wolf when the team adds an administrator.** Every new admin triggered a "you may be compromised" email regardless of who created it, so routine provisioning paged the whole team (found on accessplus1: a real partner user added by a Design Shop admin). Worse, the same event was reported **twice**, because the instant alert never wrote the account into the baseline the nightly roster check diffs against, so it came back that night as "appeared since yesterday". The instant alert now records the account either way (killing the duplicate) and only emails when the creation is **not** attributable to an established administrator. Unattributable self-registrations, throwaway/placeholder addresses (`example.*`, `*.invalid`, `tripledown.org`), grants made by an admin account less than a day old, and grants by a non-administrator all still email immediately, which is precisely the campaign's own signature. Routine additions are kept in a 20-entry `admin_log` audit trail in plugin state instead.
- The nightly roster check now only fires for administrators that appeared **without** going through WordPress's roles API (a direct database write or a plugin bypassing it), which is a stronger signal than before, so its wording stays blunt.

## [1.9.124] - 2026-09-04
### Fixed
- **Password reset links work again on Flywheel sites running Defender's Mask Login Area.** Flywheel strips the reset cookie on the masked login path, so Defender (Flywheel only) appends a `wd-ml-token` to the emailed link instead. Defender 6.2.x searches for the WordPress 6 link order (`action=rp&key=…&login=…`) and misses the WordPress 7 order (`login=…&key=…&action=rp`), so the token never landed and every link read "Your password reset link appears to be invalid." New compat feature `defender_flywheel_reset_fix_enabled` (default on, Features tab) re-appends the token after Defender runs. Inert on WP Engine and on sites without Defender or without Mask Login. Found on Lower Alabama Volleyball after the 2026-09-03 fleet admin password reset.

## [1.9.123] - 2026-09-03
### Changed
- **Tripwire no longer carries the malware marker strings as literals.** Third-party scanners (Sucuri, Flywheel) matched the tripwire source file itself on the campaign signature; the markers are now assembled at runtime so the plugin file never contains them.

## [1.9.122] - 2026-09-03
### Fixed
- **Post Loop, Tournament Cards: events with slash-date ranges now sort first-to-last and drop when past.** An Event Date like `09/19 - 09/20/2026` (or `Oct 31 - Nov 1, 2026`) failed to parse, so every event shared one "unknown date" key and the cards kept the query's newest-first order; past events also never dropped. The parser now keeps the start of a range and borrows the year from the end when the start has none. ISO `YYYY-MM-DD` values parse too. Reported on sportsatthebeach.com (Zendesk #456359).

## [1.9.121] - 2026-09-03
### Fixed
- **Tripwire: one alert per new administrator, not two.** Creating an admin fires both `set_user_role` and `user_register`, so a single rogue account emailed twice; a per-request guard now dedupes.
- **Tripwire: the daily check really runs at 03:10 site time.** The first-run scheduling used the timezone-shifted clock as if it were UTC, so the cron landed at 03:10 UTC instead of site-local; the offset is now converted back.

## [1.9.120] - 2026-09-03
### Changed
- **Tripwire alerts route to the shared design@leagueapps.com inbox and address "the Design Shop point person for security" instead of a named individual.** Recipients stay overridable per site via `tripwire_alert_email` (comma-separated list) and the `ds_tripwire_alert_email` filter.

## [1.9.119] - 2026-09-03
### Changed
- **Tripwire alerts rewritten in plain language.** Every finding now says what was found and why it matters in words a non-technical reader can act on, and the email walks through what to do (do not delete anything — the malware self-repairs; forward to Ali). The default recipient is agabriel@leagueapps.com for now; it moves to the shared design@ inbox once the team is briefed on the response playbook. Comma-separated recipient lists still supported via `tripwire_alert_email`.

## [1.9.118] - 2026-09-03
### Changed
- **Tripwire alert address: defaults to the shared design@leagueapps.com inbox and accepts a comma-separated list.** `tripwire_alert_email` may now hold several recipients (invalid entries are dropped); if nothing valid remains the shared inbox is the fallback. The `ds_tripwire_alert_email` filter now receives (and should return) an array.

## [1.9.117] - 2026-09-03
### Added
- **DS Tripwire: daily indicator-of-compromise check + instant new-administrator alerts.** Born from the Aug/Sep 2026 "WDG" fleet campaign (98 sites across both hosts; Defender was installed on nearly every victim and never alerted). A daily cron (03:10 site time) checks exactly the places the campaign lives: unexpected PHP files in mu-plugins (baseline drift plus a hard blocklist of the campaign's camouflage names and the `wdg-<8 hex>.php` loader pattern), fake `wdg-*`/`starter-*` plugin folders, the WDG-CORE self-heal marker in the tails of both theme functions.php, webroot index.php and wp-config.php, a rogue webroot error.php, an oversized mu-plugins/index.php, and administrator-roster drift. Independently of the cron, creating or promoting any administrator emails an alert immediately — on the campaign's patient zero the attacker's admin account existed two hours before the first malware file, so this alone collapses the response window from days to minutes. Cheap by design (two directory listings and four file tails once a day, zero frontend cost), clone-safe (first run seeds baselines silently, so a fresh blueprint clone never emails), and dependency-free (wp_mail, one option row of state; findings persist to the option even if mail fails). On fleet-wide by default; alert address defaults to agabriel@leagueapps.com and is overridable per site via `tripwire_alert_email` or the `ds_tripwire_alert_email` filter.

## [1.9.116] - 2026-09-03
### Fixed
- **Info List: rows with no link no longer underline on hover.** The hover rule targeted every `.ds-info-item`, so a plain row (link type "No link", or a text field like a school name) underlined exactly like a real link and read as clickable. Reported on an athlete profile where Position and School looked like links that went nowhere. The underline is now scoped to `a.ds-info-item`, so linked rows keep their hover and plain rows stay static. Markup and settings are unchanged.

### Added
- **Media -> University Logo Finder for partners.** The finder lived only as a tab on the DS Toolkit settings page, which is registered for LeagueApps accounts alone, so a Partner could never reach it no matter which role toggles were set. It now also registers as its own page under Media for any user with `upload_files`, using the same view and import handler. Settings, Plugins and Tools stay hidden for partners as before; the DS Toolkit tab is unchanged for LeagueApps users. The import handler's capability check moved from `manage_options` to `upload_files` to match the page (importing into the library is an upload).

## [1.9.112] - 2026-08-28
### Fixed
- **Origin Guard blocked visitors submitting a page password.** WordPress's password-protected page form posts to `wp-login.php?action=postpass` from the protected page itself and never sets the login test cookie, so the guard's cold-login-POST rule refused it and every visitor who typed the correct password got "Forbidden" (seen on mvvc's "Coach Portal"). The rule now exempts `action=postpass`; credential stuffing targets the login action and stays blocked. Payload bumped to **1.0.1**, which is what makes existing sites rewrite their guard file — the installer only touches the filesystem when the state fingerprint changes, so without the payload bump sites already carrying the broken file would have kept it indefinitely (and any hand-patched site would have been silently reverted on the next payload change).

## [1.9.103] - 2026-08-26
### Added
- **CTA Style 4: a centred sub-heading gets an eyebrow rule on both sides (GH #158).** Matching the Heading module, as asked. Both rules are always in the markup and the trailing one is revealed by CSS only when the active alignment is centred, so the behaviour stays tied to the alignment in force rather than to a decision made at render time. Left alignment keeps the single leading rule it has always had, and no new toggle is introduced. Both sides share one class, so colour, thickness and spacing stay identical without duplicating a setting. The rules are now `flex: 0 1 auto` with `min-width: 0` so they shrink evenly on a narrow screen instead of pushing the text out — measured at 300px with a long sub-heading, they came down to 23px each, still balanced, with no overflow.

## [1.9.102] - 2026-08-26
### Changed
- **Heading: the Text panel is ordered content-first (GH #156).** Style, then the Sub-heading and Heading text, then the End Mark, with the structural controls (Show Sub-heading, Sub-heading Position, the two SEO tag pickers and Alignment) below them. Display order only — every field keeps its name, default, help text and conditional visibility, so saved values are untouched and nothing about the rendered output changes. Verified the form still carries the same 34 fields, that the End Mark still appears only on Style 2, that Show Sub-heading still reveals the sub-heading and its position, and that Alignment is still responsive.

## [1.9.101] - 2026-08-25
### Fixed
- **CTA: Section Background is reachable from every card style (GH #154).** The control was defined inside the **Grid** panel, which Styles 5 and 6 do not show — so switching to Program Cards made it vanish even though the setting still applied. It now lives in its own **Section** panel, shown for Styles 1, 2, 3, 5 and 6. Style 4 keeps its own Hero Background controls and is deliberately left out. Nothing about the value or its output changed: it is the same `section_bg` field with the same default, still emitted by both the CTA stylesheet and the shared Program Cards chrome, so **existing modules of every style render exactly as before** — the control simply became visible where it was already working. Section Background and Card Background remain separate settings.

## [1.9.100] - 2026-08-25
### Changed
- **CTA: Show Header is off for new modules (GH #147).** The Heading field's default is the placeholder `{a}Lorem{/a} Ipsum Dolor`, so with the header on by default every freshly dropped CTA rendered Lorem copy onto the page until someone edited it or unticked the box. Lorem reaching a live page is a worse outcome than a section without a heading, so the header is now opt-in: switch Show Header to Yes and the placeholder heading is waiting to be edited. **Existing modules are untouched** — they carry their own saved value — and the render paths still fall back to showing the header for any module whose settings predate the field.
- This is deliberately the shared default rather than a Style-6-only one. The issue asked for it on Style 6 alone, but Beaver Builder resolves a module's field defaults when the module is *created*, at which point its style is Style 1 — there is no moment at which a "new Style 6 module" exists to give a different default to. A Style-6-only field was rejected for the opposite reason: BB merges defaults into saved settings at render, so it would have evaluated to "no" for Style 6 modules saved *before* the field existed and hidden headers that are live today. The shared flip is the only version of this that helps without breaking anything, and it applies the same benefit to Styles 1, 2, 3 and 5.

## [1.9.99] - 2026-08-25
### Changed
- **CTA + Org Stats: the Header panel now sits last (GH #147, #149, #150).** Cards are configured before the optional header, which is the order people actually work in. In the CTA module the Header panel moved to the end, which gives Style 1 *CTA Style → Cards → Header* and Style 6 *CTA Style → Program Cards → Header* from a single ordering; Org Stats is now *Stats Style → Stats → Header*. Beaver Builder renders panels in array order and the per-style toggles only control visibility, so one order serves every style. Panel order is builder UI only: no field values, saved configurations or frontend output change, and the other CTA styles get the same Header-last treatment as a side effect of there being one array.

### Fixed
- **Program Cards: tablet and mobile column counts were hardcoded (GH #148).** The Columns control only ever changed the desktop row — the grid emitted a fixed 2 columns below 1024px and 1 below 600px regardless. **Columns** is now a responsive field, so tablet and mobile counts can be set from the same control, same unit and same validation. An unset breakpoint keeps the number that was hardcoded before (2 and 1), so **every existing layout renders exactly as it did**; values are clamped to 1–6. The 1024/600 breakpoints this grid has always used are unchanged — no new ones are introduced. Applies anywhere the shared Program Cards grid is used, not just CTA Style 6.

## [1.9.98] - 2026-08-25
### Changed
- **Heading: the Style 2 end mark gets its own sizing section (GH #145).** The control shipped in 1.9.97 lived under Spacing, away from the image it sizes. It now sits in an **End Mark (Style 2)** section on the Style tab, revealed only when Style 2 is selected, and is labelled **Size**. It stays a single responsive field rather than a second parallel control — the issue's own implementation note asks not to introduce new units, breakpoints or image-sizing behaviour, and the responsive icon on this field already sets tablet and mobile from the same input, unit and validation. Blank still tracks the heading size, so existing modules are visually unchanged.

### Fixed
- **Heading: the Style 2 end mark could distort or overflow at large sizes.** Found while verifying the above. Size was applied as a fixed `height`, so a wide mark in a narrow container was squashed — measured, a 3:1 logo rendered at 1.01:1 — or, with the wrapper unable to shrink, pushed the row 720px wide inside a 380px container. Size is now a **max-height** paired with `width:auto` and `max-width:100%`, so the browser scales the mark down against whichever limit binds first and the aspect ratio is preserved either way; the wrapper is `flex: 0 1 auto` so it can actually shrink. A long heading also breaks rather than forcing the row wide. Verified at 3:1 across sizes 40 and 240 in both a 900px and a 380px container: ratio held at 3.00 in every case, the mark stayed inside the container, and the page never scrolled horizontally.

## [1.9.97] - 2026-08-25
### Added
- **Heading: Style 2 — heading, flexible rule, optional end mark (GH #143).** A new **Style** selector on the Content tab. Style 2 puts the heading on the left with a rule running through the remaining width and an optional logo at the far end. With no image no wrapper is rendered at all, so the rule simply runs to the end rather than stopping short of an empty box. The mark keeps its aspect ratio (height authored, width follows, `object-fit: contain`) and is capped by a responsive **End Mark Height** on the Style tab; blank tracks the heading size. The separator takes `flex: 1 1 0` so a wrapping heading can never push it into an overflow. Only the heading LINE changes — sub-heading, description, rules and every existing control behave exactly as in Style 1, and existing modules stay on Style 1 because that is the default.
- **Heading: Sub-heading Tag (SEO).** Same options and allowlist as Heading Tag. It defaults to `span`, which is what the sub-heading has always rendered, so a module saved before the setting existed is untouched and no migration is needed. An unrecognised value falls back to `span`. Styling hangs off the `.ds-heading-sub` class rather than the element, and the static CSS zeroes the margin and pins the font-size a heading tag would otherwise bring, so switching to `h3` changes the markup and nothing visual.
- **Heading: centred eyebrow gets a rule on BOTH sides.** Both rules are always in the markup and the trailing one is revealed by CSS only when the active alignment is centred — which keeps it correct per breakpoint, since Alignment is a responsive field and the dynamic CSS already emits per-breakpoint alignment. Left and right alignment keep the existing single rule. The rules use `flex: 0 1 auto` with `min-width: 0` so they shrink around the text instead of pushing it out of the container.

## [1.9.96] - 2026-08-24
### Changed
- **Nested Pages Order is now OFF by default, not on.** 1.9.95 shipped it defaulting to `1`, and `maybe_set_defaults()` backfills any missing key on every load, so the first page view after updating would have switched it on for every existing partner site and changed the visible order of their live archives. Not every partner wants that, and it is their call to make. The default is now `0`, which also puts the feature back in line with the rule `get_defaults()` states for itself: on a fresh install only the core branding features are on and everything else is opt-in.
- **New builds still get it on, by inheritance rather than by default.** A new site is cloned from the blueprint, the clone copies `wp_options`, and `maybe_set_defaults()` only fills keys that are MISSING. So the blueprint's stored `1` survives the clone while an existing site's absent key resolves to `0`. The blueprint installs need the toggle on once for this to hold.
- **The Post Loop `menu_order` direction fix is gated on the same setting.** It was unconditional in 1.9.95, which meant a plugin update could reverse the visible order of any existing loop set to Menu Order. One switch now governs the whole "follow the Nested Pages order" behaviour: with it off a site renders exactly as it does today, with it on both the archive ordering and the Post Loop direction apply together.

## [1.9.95] - 2026-08-24
### Fixed
- **Front-end listings now follow the WP Nested Pages drag order.** Nested Pages gives editors a drag-to-reorder tree and saves the result to each post's `menu_order`, but it registers no `pre_get_posts` and no `posts_orderby` hook, so it never touches a front-end query. Archives kept WordPress's default `date DESC` and ignored the order an editor had set. Where every entry shares a publish date (bulk-imported rosters, sample content) an archive could even look correct by accident and then reshuffle as soon as one post was edited.
- New **Nested Pages Order on the Front End** feature (`features/class-ds-nested-order.php`, on by default) sets `menu_order title` ASC on front-end archive queries for the post types Nested Pages manages. Blog posts and pages are deliberately excluded: a news archive is reverse-chronological by definition, and child-page listings are already handled by `[getsubmenu]`, `[child_pages]` and the Page Cards module. Search, feeds, singular views, the admin, and any query that already declares its own `orderby` are all left alone, so a Beaver Builder loop or another plugin always wins.
- Taxonomy archives needed care: at `pre_get_posts` the generic `taxonomy` and `term` query vars are still EMPTY when a taxonomy has its own query_var (`team-category`), because WP fills those in later. Reading `taxonomy` finds nothing, so the post type is identified from the other direction, by checking each candidate type's taxonomies for a query var the request actually carries.
- **Post Loop: "Menu Order / Nested Pages position" no longer renders backwards.** The Order field defaults to Descending and its labels are date-flavoured ("Descending (newest first)"), which gave an editor no reason to expect that picking Menu Order would reverse the sequence they had just dragged. Nested Pages numbers from 0 at the top, so `menu_order` is now always ascending, matching `[getsubmenu]`, `[child_pages]` and Page Cards, which all hardcode ASC already.

## [1.9.94] - 2026-08-17
### Fixed
- **Zip-upload installs no longer offer the wrong file to activate.** Every upload install since Origin Guard shipped ended in "The plugin does not have a valid header": the installer class embedded its generated mu-plugin's header verbatim, putting the literal `Plugin Name: DS Origin Guard` inside the first 8KB of `includes/class-ds-origin-guard-installer.php`. WordPress's upload installer scans one subdirectory deep and sorts by plugin name, and "DS Origin Guard" outranks "DS Toolkit" alphabetically — so the success screen's Activate button targeted the class file, which `validate_plugin()` always rejects. The header key is now assembled at runtime (`'Plugin ' . 'Name:'`), so the literal never appears in the source file; the *generated* `ds-origin-guard.php` mu-plugin is byte-identical, so no payload refresh is triggered. This supersedes the 1.9.93 README explanation (#138), which blamed a `get_plugins()` caching race — the failure was deterministic, and activating later from the Plugins page only worked because that list never scans two levels deep.

## [1.9.93] - 2026-08-13
### Fixed
- **Post Loop: an empty query rendered a heading over blank space.** Seen on `/programs/tournaments/` — the section heading and its rule drew, then nothing. Every layout in this module hid its empty message behind `is_builder_active()`, so an editor got an explanation and visitors got a void. All ten of those branches now render a real notice on the front end.

### Added
- **Post Loop: a "When There Are No Results" section on the Query tab.** Optional **Badge** (a pill such as COMING SOON), **Heading**, **Description** and **Alignment**, so partners word it themselves. **Existing builds need no configuration**: with nothing set the notice falls back to a "Coming Soon" heading, which is what a fresh install and every current site will show. Set **Show a Notice → No** where an empty loop should collapse silently, which is the pre-1.9.93 behaviour. The builder-only diagnostics are kept and are now shown *alongside* the notice, so an editor sees both what visitors see and why it is empty — those lines ("Publish events with a future Event Date") stay out of the public page, since they are instructions for whoever is building it.

## [1.9.92] - 2026-08-13
### Fixed
- **Hero: per-module settings were being beaten by the module's own stylesheet on Themer pages (GH #136).** Content Width 1600 with Alignment Center rendered at 760px on the published page while looking correct in the builder. The per-node rules were written `.fl-node-<id> .ds-hero-inner` — two classes, the same specificity as the stylesheet's own `.ds-hero--center .ds-hero-inner{max-width:760px}`. A page that renders a Themer layout **plus** page content loads two Beaver Builder layout stylesheets, and each carries its own copy of the module's static CSS; the second copy lands after the per-node rules, so the tie was decided by source order and the module setting lost. Every node-scoped rule targeting a hero child is now three classes (`.fl-node-<id> .ds-hero .ds-hero-inner`), which settles it whatever the load order. Root-level rules are deliberately left as they were, since nothing static competes with them at that specificity. Reproduced against the real stylesheet under the duplicate-stylesheet condition: 760px before, 1600px after, both collapsing cleanly to the viewport at 700px.
- This is why the setting appeared to work in the builder and not on the published page, and why it looked alignment-specific: `--center` is the only alignment modifier that sets `max-width`, so Left and Right never showed the symptom. It affected more than width — the same tie could beat the banner title and subtitle colours against `.ds-banner--has-bg` / `.ds-banner--no-bg`, and the container width added in 1.9.91 against `.ds-hero--banner .ds-hero-wrap`. All are fixed by the same change.

## [1.9.91] - 2026-08-13
### Fixed
- **Hero Banner: Content Width above 1280px was silently clamped (GH #134).** Asking for 1600px rendered 1280px, with nothing in the UI to explain why. The text column sits inside `.ds-hero-wrap`, which carries its own cap — 1280px from the stylesheet, or whatever **Container Width** is set to — and an inner `max-width` can never exceed its container. When the content now asks for more room than its container allows, the container is widened to match, so the value is always honoured. It is only ever widened and only in that case: a Container Width set deliberately narrower than the content is left alone below the cap, and Full-width containers are untouched. The Content Width slider also went to 1280 only, which made values above it unreachable without typing; it now goes to 1920, and both fields' help text explains how they interact.
- Reported as alignment-specific ("ignored when Alignment is Center"), but it is not — measured against the real stylesheet, Left, Center and Right all clamped identically at 1280. Centre is simply where a too-narrow column is most obvious. All three are fixed.

## [1.9.90] - 2026-08-13
### Added
- **Post Loop: Include / Exclude specific posts (GH #132).** Two searchable multi-select pickers under Query → Posts: **Include Specific &lt;Type&gt;** narrows the loop to exactly the entries chosen, and **Exclude Specific &lt;Type&gt;** returns everything the query would normally show minus those. Both list only the currently selected post type, so picking Staff searches staff by name. Number of Posts, Order and Offset all still apply on top — `orderby` is deliberately not forced to `post__in`, so an included set still sorts however the module is set. The pickers are generated per post type and revealed by the Post Type selector, because a Beaver Builder settings form is registered once at `init` and a single field cannot know which type a given module instance will be set to; switching Post Type therefore reveals that type's own picks rather than silently applying another type's ids. They also hide when Source is "Current archive", which ignores this query entirely. Exclude **merges** with Exclude Current Post rather than replacing it — the two write to the same query arg and one clobbering the other would silently drop a filter the editor had set. Applied in both query paths: the shared builder and the Tournament layout's own `get_posts()`, which is exactly the split that let the Taxonomy Filter be ignored there until 1.9.71.

### Fixed
- **Post Loop: "Undefined property: order_by" on layouts saved before that field existed.** The value was read a second time inside the true branch of its own `in_array()` guard, and since the `??` fallback is itself a valid option, an unset property took precisely that branch — so the query got `orderby => null` instead of `date`, plus a PHP notice on every render. Resolved once now. (Same defect as the one fixed in Page Cards in 1.9.82; this was the other copy.)

## [1.9.89] - 2026-08-11
### Added
- **Origin Guard — pre-plugin flood protection.** A new security layer beneath Bot Shield. The toolkit installs and maintains a small must-use plugin (`mu-plugins/ds-origin-guard.php`) that refuses the exact request shapes of a bot flood *before WordPress loads any plugins*, so each attack request costs ~20ms instead of a full render — a 50-100x capacity gain on the attacked endpoints. Bot Shield runs at `plugins_loaded` (after ACF, Beaver Builder, Defender, etc. have all loaded), which the Aug 2026 fleet flood (WPE ticket #8578620: 21k POSTs to `/wp-login.php`, 7.4k to `/wp-json/wp/v2/users/me`) proved is still too expensive when the shared PHP pool is saturated. Origin Guard is the only in-WordPress layer that runs earlier. Three rules, each refusing only traffic no real visitor produces: anonymous REST user-enumeration, credential-stuffing login POSTs that never rendered the login form, and XML-RPC. Logged-in users, authenticated API calls, and normal visitors pass untouched; the XML-RPC rule is auto-skipped on sites running Jetpack or the WP mobile app (detected at install time). ON fleet-wide by default; turning the toggle off deletes the mu-plugin. The toolkit owns the file — it refreshes it when the payload version changes and removes it on disable. Per-rule toggles for the login and XML-RPC rules live under the Origin Guard card in **Security & Access**.

## [1.9.88] - 2026-08-11
### Added
- **Theme Setting: Image Overlay on Base Page Background, Base Page Content Background and Page Banner.** A colour tint over the background image, for holding text legible over a busy photo. Use a colour with transparency — the picker keeps its alpha channel, and a solid colour simply hides the image. It is stacked as a flat gradient inside the same `background-image` shorthand, so none of the three surfaces needs an extra element or pseudo-element; they are all painted on markup the base Themer template owns, and adding DOM there would ripple through every build. With no image set the overlay is skipped entirely (a tint over a plain colour is just a different colour, which is what Background Color is for), so a site that sets one without an image sees no change.
- **Theme Setting: Position and Attachment on the Page Banner.** The other two surfaces already had both; the banner's position was hardcoded to `center` and it had no attachment control at all. The new Position setting defaults to `center center`, which is the value that was hardcoded, so no existing banner moves.

### Fixed
- **Theme Setting: "Attachment: Fixed" (the parallax effect) is no longer broken on phones.** iOS Safari does not support `background-attachment: fixed` — it falls back to scroll but keeps sizing the image against the viewport, so a `cover` background renders zoomed and cropped. Since most partner traffic is iPhone, choosing Fixed was actively worse than Scroll on the devices that matter most. Whenever Fixed is selected, coarse-pointer devices are now switched back to `scroll`, as is anyone who has asked for reduced motion — a background sliding under the content is exactly the movement that request covers. Applies to all three surfaces, and the setting's help text now says what Fixed does and that it self-disables in those two cases.

## [1.9.87] - 2026-08-11
### Fixed
- **Post Loop: the Tournament card background could not be changed (GH #128).** The cards stayed white whatever was picked. There was no setting for the card at all: `.ds-tourn--event .ds-tourn-card` hardcoded `background: var(--fl-global-white)` in the stylesheet, and the existing **Details Background** control styles `.ds-tourn-body` — the inner panel that overlaps the image on the Overlap layout, which is a different element. A new **Card Background** control under Style → Tournament Cards colours the card itself, with alpha support and a live builder preview. Blank emits nothing, so the built-in white remains the default and no existing build changes. The rule is scoped to `.ds-tourn-card` alone, so the filter/search bar, the grid and the surrounding section are untouched, and it carries three classes because the hardcoded rule it has to beat is itself two — matching on specificity and relying on source order would have been fragile. The **Details Background** control keeps its behaviour and now says in its help text which element it actually paints, since the two were easy to confuse.

## [1.9.86] - 2026-08-11
### Fixed
- **Menu: a CLOSED mega panel was intercepting clicks aimed at other open dropdowns (GH #125).** On any menu with a mega item, hovering an item in a neighbouring dropdown showed the wrong URL in the status bar and clicking navigated to it — on skywalkerslax, "FAQ" under About Us went to a `/teams/` page. The closed panel was hidden with `opacity: 0` and `visibility: hidden`, but `visibility` is inheritable and the `.ds-mega-col .ds-submenu` rule sets it back to `visible` on the panel's own columns, while `opacity: 0` hides a layer without disabling hit testing. The result was an invisible, fully clickable layer at `z-index: 999` sitting over whatever it overlapped. The closed state now sets `pointer-events: none`, which the open states switch back on — that also covers the 0.15s closing transition, which a `visibility` fix would not. Plain (non-mega) dropdowns were never affected, because nothing re-enables visibility inside them while closed.
- **Menu: the same fix does not break the mobile drawer.** In the overlay the mega panel is reused as a height-animated accordion at `opacity: 1`, collapsed by `height: 0`, and none of the three desktop open selectors match there — so the guard alone would have made every mega link in the drawer unclickable. The overlay rule now re-enables `pointer-events` explicitly. Verified both ways in a hit-test harness: without the re-enable a drawer mega link hits nothing at all; with it the link resolves normally.

### Notes
- Sites carrying the interim Additional CSS workaround (`.ds-mega { pointer-events: none }` plus the three open selectors) should have it removed once they are on 1.9.86. That workaround is the two-rule version and has **no overlay override**, so on those sites the mobile drawer's mega links are currently dead. skywalkerslax is one — its rendered CSS has the two rules and no `.ds-menu-open .ds-mega` override.

## [1.9.85] - 2026-08-10
### Fixed
- **CTA Bento Grid: an image cell was silently dropping its Title, Description and Link Text (GH #123).** Only the eyebrow ever reached the page, so anything else typed on an image cell disappeared with no warning. All of it renders now, in a content block over the image. **This is visible on existing sites:** any Bento image cell that already has a Title stored starts showing it on update, which is the point of the fix. The blueprint's own Home page is an example — its three image cells carried titles and buttons that were never drawn. A cell carrying *only* an eyebrow is untouched and still renders the corner pill exactly as before, and text cells keep their original markup down to the DOM nesting, because the existing flex rules lay out their direct children.

### Added
- **CTA Bento Grid: per-card treatments, so one grid can mix card styles (GH #123).** A **Treatment** control per card offers Automatic (the existing look, so nothing changes by default), *Dark background / light text*, *Light background / dark text*, and *Brand accent / light text*. One grid can now hold an image card, a light card and a brand-colour feature card without splitting into separate CTA modules. Per-card **Background Colour** and **Text Colour** override the treatment where a build needs something specific, and an **Image Overlay** control (blank = automatic: none for a bare eyebrow pill, 45% once the card carries a title) keeps text readable over a photo. On an accent card the button and badge invert to white so they do not vanish into the background.
- **CTA Bento Grid: per-card Number and Badge fields**, for an index like `01` and a pill label like `NEW`.
- **CTA Bento Grid: hover on every card.** Previously only an image cell that was *also a link* responded, so solid cards had no hover at all. A module-level **Card Hover** control offers *Lift + shadow (image cards also zoom)*, *Image zoom only*, or *None*, and every card reacts to hovering anywhere on itself. Skipped under `prefers-reduced-motion`.

### Notes
- Column Span and Row Span already existed per card and were verified working (a 2x2 and a 1x1 in the same grid). They live under the **Bento (Style 3)** tab inside each card, which is easy to miss, and every card is forced to 1x1 below the tablet breakpoint so a phone never overflows — which can read as "spans do nothing" when judged on a narrow window. Their help text now says both things.

## [1.9.84] - 2026-08-10
### Added
- **Post Loop: Athletes "Compact Strip" layout.** A fifth Athlete card layout — a short, dense row (college logo left, athlete name and college centre, club mark right) instead of a tall photo card, for pages listing many commitments. The club mark falls back to the site's ACF `partner_logo` option, so the layout is correct on any fleet site with no configuration; the module's own Club Logo field overrides it per instance. (Released as a build-only cut: the layout merged just after v1.9.83 was tagged and so shipped in no zip.)

## [1.9.83] - 2026-08-08
### Added
- **Images/Videos Carousel: the caption pill accepts an image as well as text (GH #109).** Each slide on the Stacked Deck layout gains a **Caption Image** field, so a pill can carry a sponsor logo or club crest beside its label, in place of it, or with no label at all. Set the image and leave the caption blank for an image-only pill; the pill now renders whenever *either* is filled. Size and arrangement are set once on the module rather than per slide, so pills line up however different the source logos are: **Caption Image Height** (default 22px, responsive), **Caption Image Max Width** (default 90px, responsive) and **Caption Image Placement** (left of, right of, or above the text — it only applies to slides that have both). Alt text comes from the attachment's own alt, falling back to the caption text only when the image has none, so a pill with both parts does not announce the same words twice. Text-only pills are byte-identical to before, and a layout saved before this release is unaffected.

### Fixed
- **Carousel: a wide caption image no longer pushes the caption text out of the pill.** Found while testing the above with a real-world upload: partners add whatever image they have, and a wide one resolved to several hundred pixels at the authored height, squeezing the label down to one character per line. The image is now capped and letterboxes past that width instead of claiming the space. The cap needed **two** classes to take effect — Beaver Builder ships `.fl-module img{max-width:100%}` at specificity (0,1,1), which silently outranks a plugin's single class (0,1,0), the same trap that once painted our buttons white-on-white.

## [1.9.82] - 2026-08-08
### Added
- **Page Cards: partners can add their own cards alongside the automatic ones (GH request).** A new **Cards From** control offers *Child pages (automatic)* (unchanged default), *Child pages + my own cards*, or *My own cards only*, with a **My Cards** repeater taking a title, link, image, description and optional link text per card, and a control for whether they sit before or after the generated ones. This covers everything that is not a child page: an external registration link, a sponsor, a "Coming Soon" placeholder. Both kinds go through ONE renderer, so every Card Style / Image / Text / Grid setting applies to both and a hand-added card cannot drift away from the generated ones. Details that matter in practice: a card with no link renders as a `div` rather than an anchor to nowhere (styled identically, since the CSS targets the class) and suppresses its link text, so a "Coming Soon" card is not a dead end; a card with no image falls back to the brand social card exactly like a page with no featured image; blank repeater rows are skipped instead of leaving a hole in the grid; and a description typed on a card always shows and is never trimmed, because unlike a page excerpt it was written for that card — honouring "Show Excerpt" there would make a partner's own text vanish with no explanation. Manual cards always use the built-in card design, noted in the field help, so picking a saved layout template does not silently change them.

### Fixed
- **Page Cards: "Undefined property: order_by" on layouts saved before that field existed.** The value was read a second time in the true branch of its own `in_array()` guard, and since the `??` fallback is itself a valid option that branch is exactly the one an unset property takes. Resolved once now.

## [1.9.81] - 2026-08-08
### Removed
- **`[ds_footer_nav]` removed.** Footer Style 4 is now built the plain Beaver Builder way — three columns holding a Text Editor, a Photo module bound to the ACF `partner_logo` option, and another Text Editor — so there is nothing for the plugin to render. The shortcode existed to keep a single WP menu splittable around a centred logo, but that bought a PHP feature, a scoped-and-forced CSS block and a shortcode API in exchange for a layout an editor can now open and change directly in the builder. Native modules win: partners edit the links in place, the logo already follows Partner Setting through a normal dynamic-field connection, and the colours come from the row's own Link Color field instead of hand-written CSS. `features/class-ds-footer-nav.php` deleted and dropped from the feature registry and defaults.
- Sites that already stored `ds_footer_nav_enabled` keep the key in `ds_toolkit_settings`; it is inert once nothing in the registry reads it, and leaving it costs nothing.

## [1.9.80] - 2026-08-08
### Removed
- **Cloudflare Turnstile parked (feature removed, work preserved).** Turnstile itself is free — unlimited challenges on the free plan — but the free plan caps a widget at **10 hostnames** and an account at **20 widgets**, and a Turnstile widget only works on hostnames explicitly listed on it. Against 372 installs on 372 distinct domains that is 42 widgets needed and a 192-domain shortfall, so covering the fleet needs an Enterprise plan ("Any Hostname" mode) and therefore an approval that has not been sought. Rather than ship a feature that can only ever reach a fraction of partners, it comes out until that decision is made. Nothing on the fleet changes: it shipped OFF and refused to render or verify without both keys, so no site was relying on it. Removed from the feature registry, the defaults, the admin page and the Features tab; `features/class-ds-cloudflare.php` deleted. Stored `cf_turnstile_*` keys are deliberately LEFT in `ds_toolkit_settings` — they are inert with no feature reading them, and leaving them means a restore does not lose per-site configuration. The full implementation, including the 1.9.78 observability work, is kept on the `parked/cloudflare-turnstile` branch and at tag `v1.9.79`.

## [1.9.79] - 2026-08-08
### Added
- **`[ds_footer_nav]` — a one-line footer navigation with the partner logo centred inside it** (links, logo, links). The obvious build is three columns — menu / logo / menu — but a single WordPress menu cannot be split across two Beaver Builder Menu modules without hiding items by `:nth-child`, which breaks the moment a partner adds or removes a page. Rendering it in PHP means the split is recomputed from the live menu on every load, so the footer follows the partner's navigation with no template edits. The logo resolves ACF `partner_logo` → theme Custom Logo → Theme Setting social card, and every colour is a `var(--fl-global-*)` with a literal fallback so it tracks Theme Setting and still renders on installs that never defined those properties. Attributes: `menu` (name / slug / id / theme location, auto-detected when omitted), `logo_height`, `gap`, `uppercase`, `show_logo`. Top level only — a footer bar is not a place for dropdowns. On phones the brand moves to its own line above the links.
- Link colours are scoped to the component **and forced**: Beaver Builder paints every link in a layout with `.fl-builder-content a:not(.fl-builder-submenu-link){color:var(--fl-global-primary)}` at specificity (0,2,1), which beats a plain `.ds-footernav-item a` (0,1,1) regardless of source order — the footer links rendered green instead of white until the rule was scoped and forced.

## [1.9.78] - 2026-08-08
### Fixed
- **Turnstile monitor mode left no evidence, so a site could look protected while nothing was enforced.** Monitor mode verifies the token, records the outcome, then lets the request through — that is correct and deliberate, but its only output was an `error_log()` line, and the fleet ships with `WP_DEBUG_LOG` off and PHP's `log_errors` off, so those lines were discarded. The result was indistinguishable from no protection at all: the widget renders on wp-login, someone who ignores it still signs in, and nothing anywhere says so. Outcomes are now counted in a durable option (`pass`, `would-block`, `blocked`, and `failopen` when Cloudflare could not be reached), broken down per surface, with the last ten checks kept including Cloudflare's own error code — `missing-input-response`, `invalid-input-secret` and friends are the fastest way to see why a rollout is not working. The settings card shows the running totals and that table, and says plainly **"Monitor mode is ON, so nothing is being blocked"** whenever the feature is on with keys stored. Counters are written directly rather than through Bot Shield's cache-tick machinery: every counted event has already paid for an HTTP round trip to Cloudflare, so one option write beside it is noise, and nothing is lost on a site with no persistent object cache. Monitor mode still ships ON — the default is the point, it just is no longer invisible.
- **The Forminator conversion action existed but nothing called it.** `DS_Cloudflare::convert_forminator_fields_to_turnstile()` was documented as "exposed as an explicit action from the settings screen"; there was no button, no CLI command, no handler, so the only way to reach it was `wp eval`. It is now a real nonce'd button, and the card first lists every Forminator form with the captcha provider it actually uses. That list is the point: pushing our keys into Forminator only STORES them, so a form still pointed at reCAPTCHA ignores them entirely and a form with no captcha field is simply open — and neither of those was visible from the Turnstile settings. The card also states that **monitor mode does not apply to forms**: Forminator renders and validates its own field, so a converted form starts blocking immediately. The action refuses to run when Forminator is inactive or the keys are missing, rather than taking a working reCAPTCHA off and putting nothing in its place.

### Changed
- **Settings page: bolding a word inside a card description no longer breaks the line.** `.dst-card-info strong` was styled `display:block` to lay out the card TITLE, but it matched every descendant, so inline emphasis rendered on its own line at title size and title colour and read as a heading mid-sentence. Only the direct-child title is a block now. Affects every card on the Features tab, not just Turnstile.

## [1.9.77] - 2026-08-08
### Changed
- **LeagueApps modules now sit directly under "Basic" in the Beaver Builder module panel.** They were landing dead LAST — below every UABB category — so editors scrolled past ~80 third-party modules to reach ours. Beaver Builder builds its category list as "everything from the `fl_builder_module_categories` filter, then its own defaults", and a category that is never declared through that filter is appended when a module claims it. Declaring `Basic` alongside `LeagueApps` is what lands us second rather than first: re-assigning an existing key does not move it in a PHP array, so BB's later `$categories['Basic']` line is a no-op on position. Categories other plugins register through the same filter are preserved, just after ours.
- **Partner / non-LeagueApps users no longer reach Appearance → Themes, Patterns, Widgets or Fonts.** Appearance itself stays visible — partners own their navigation, and Menus and Customize live under it — but those four are Design Shop surfaces: switching or deleting the frozen child theme, a block-editor screen the fleet does not use, widget areas the blueprint does not use, and fonts that come from Theme Setting / Typekit. **Themes is blocked by capability** (the Partner role drops `switch_themes`, `install_themes`, `update_themes`, `delete_themes` — role version bumped to 2, so existing installs re-sync on update). The other three ride on `edit_theme_options`, which Menus and Customize also need, so they cannot be dropped by capability without breaking those; they are hidden from the menu AND refused by URL with a 403, because hiding a submenu alone leaves the screen reachable from the address bar. `edit_theme_options` and the `customize` meta cap are deliberately kept, and plugin pages parented to Appearance (e.g. Adobe Fonts at `themes.php?page=…`) still load. LeagueApps users are unaffected.

## [1.9.76] - 2026-08-08
### Fixed
- **Partner role had no Beaver Builder access — "Edit with Beaver Builder" was missing everywhere.** Beaver Builder stores editing permission PER ROLE in its own `_fl_builder_user_access` option, and its defaults are `administrator` + `editor` only. **Partner** is a role DS Toolkit invents afterwards, so it was never in that list: a partner account could hold every WordPress capability it needed and still see no builder — no row action on Pages, no admin-bar link, no front-end edit. Granting capabilities on the role was never going to be enough; BB has to be told separately. The User Roles feature now adds Partner to BB's `builder_access` and `unrestricted_editing` on `init` (priority 20, after BB registers its settings). `global_styles` and `builder_admin` are deliberately NOT granted — the palette and typography stay a Design Shop concern, edited from Theme Setting. Reads BB's saved settings first and writes only when a value actually changes, so choices made on BB's own settings screen are preserved and no other role's entry is touched.

## [1.9.75] - 2026-08-08
### Fixed
- **FATAL on every site running 1.9.73 / 1.9.74 — missing feature file.** 1.9.73 added a feature-registry entry for `ds_global_heading_font_enabled` but the class file it points at, `features/class-ds-global-heading-font.php`, was never included in the release. `DS_Toolkit->run()` `require_once`s each enabled feature, so on any blueprint-6 site the plugin threw `Failed opening required .../class-ds-global-heading-font.php` and took the whole site down with a critical error (front end AND wp-admin). The missing file is now shipped. No settings change is needed — the option key was already being backfilled, so affected sites recover as soon as they update.
- The feature itself (unchanged from its intended 1.9.73 behaviour): Beaver Builder renders the Theme Setting → Heading → **All** typography (`h_typography`) into CSS but never enqueues its webfont, because BB's own enqueue list covers only `text`/`h1`-`h6`/`link`/`button`. Headings therefore fell back to sans-serif while the panel showed the right font. This walks every `*_typography` global style and registers its family with `FLBuilderFonts::add_font()` before BB enqueues, so the Google Fonts request goes from `family=Barlow:400` to `family=Barlow:400|Oswald:400`.

## [1.9.74] - 2026-08-07
### Added
- **Bot Shield: origin protection against bot floods (stable).** Ships **enabled in Monitor mode** (counts, blocks nothing) so it can be switched to Block per site once that site's numbers are read; there is no fast fleet-wide off switch, so the rollout is staged deliberately. Verified search engines are exempt from every rule, and the pagination rule only refuses a page that genuinely does not exist, so nothing indexable is ever refused. Built and proven during the sportsatthebeach.com 502 incidents (2026-07-27 / 2026-08-03), where a scraper spoofing an old Chrome across 668 IPs exhausted the pod's PHP workers; page caching and Defender both miss that pattern. Four rules, evaluated at `plugins_loaded` so a rejection costs ~1ms instead of a ~1s render: per-IP rate limit (default 180 frontend GETs/min, then a 10-minute 429 penalty box); a global circuit breaker (default 150 PHP hits/10s) that can switch on a one-second JS browser check — **shipped off**, because WP Engine strips non-allowlisted cookies before PHP so the check cannot complete there; it fails open rather than looping if enabled anyway; an editable user-agent blocklist (403); and a pagination-trap rule that answers 410 for deep `/page/N/` URLs — but only after WordPress confirms the page has no content, so a site with a genuinely deep archive is never harmed. **Search engines are protected by reverse-DNS verification** (Google, Bing, DuckDuckGo, Yandex, Baidu, Apple): a confirmed crawler is exempt from rate limiting, the blocklist, the challenge and the pagination rule, while a spoofed crawler user agent fails verification and is treated as the bot it is. Never touched: logged-in users, wp-admin/AJAX/REST/login/cron/CLI, private and allowlisted IPs, robots.txt/sitemaps/.well-known, and known search and social crawlers. Counters are durable running totals (object cache for speed, folded into an option that survives cache wipes and does not reset at midnight), with per-IP offender logging capped and flood-safe. Dashboard widget, settings card under Security & Access, optional read-only stats endpoint for an ops dashboard, and kill switches via the toggle, the `DS_BOT_SHIELD_DISABLE` constant, or the `ds_bot_shield_enabled` filter.

## [1.9.73] - 2026-08-08
### Added
- **Settings page: collapsible feature groups + filter (GH admin UX).** The Features tab's ~30 cards are now organised into five collapsible groups — **Security & Access, Partner Experience, LeagueApps Modules, Site & Content, Shortcodes & Dev Tools** — each with an on/total count in its header. A filter box at the top searches every card's title and description and reveals matching groups while hiding the rest. Open/closed state persists per group (localStorage). Cards, field names and the save flow are unchanged; collapsed or filtered groups still submit all their fields, verified by a full settings round-trip diff (0 keys lost). Blueprint gating is now per card, so gated cards can live in the right group.
- **Cloudflare Turnstile (fleet-wide, OFF by default).** One place for the Cloudflare keys, protecting the two surfaces that actually get attacked: **wp-login** (sign in / register / lost password, implemented in the toolkit) and **Forminator forms** (keys are pushed into Forminator's native Turnstile options — the toolkit does not inject a second widget). Refuses to enforce until BOTH keys are present; **monitor mode is ON by default** (logs would-be blocks, lets everyone through) so a rollout can be watched before it bites. Fail-safes: a Cloudflare transport failure FAILS OPEN on login, WP-CLI / cron / REST / XML-RPC are never challenged, and `define('DS_TURNSTILE_OFF', true)` in wp-config.php is a hard off-switch. Turnstile only — this does not put Cloudflare's proxy/WAF in front of the site.
- **Team Detail: "Coming Soon" placeholder for empty teams.** A team with no roster, schedule or coaches used to render a blank page (which reads as broken). It now shows a badge + heading + WYSIWYG description ("Roster and Schedule Coming Soon"), centered or left-aligned, all editable under Content → Empty Team Notice, with a toggle to restore the old blank behaviour. Colours use the global palette with literal fallbacks so nothing vanishes on pre-`--fl-global-*` installs. Teams WITH content are untouched.

## [1.9.72] - 2026-08-07
### Fixed
- **Menu: the sidebar's close button no longer overhangs the panel.** With a Hamburger Label set (e.g. "MENU"/"CLOSE"), the open-state close button was positioned by offsetting `left` by a fixed icon width, so the labelled button ran past the panel's right edge and sat on top of the page behind it. Its right edge is now anchored to the panel's right edge, which is correct for any label width, any panel width, and any translation. The full-width phone panel resolves to the same 18px inset through the same rule.

## [1.9.71] - 2026-08-06
### Fixed
- **Post Loop: the Tournament layout now honours its own Taxonomy Filter.** The Tournament Cards layout declares the Taxonomy Filter section in its settings, but `render_tournament()` built its own bare `get_posts()` call (it sorts on the `event_date` ACF field rather than through `WP_Query`, so it never went through the shared query builder). The filter therefore rendered in the builder UI and did nothing: every Tournament loop on a site listed every upcoming event, whatever term was picked. The `tax_query` construction has been lifted out of `run_query()` into a shared `tax_query_args()` helper that both code paths use, so a term selection now scopes the event list. This is what lets two pages off one `event` CPT show two different sets — e.g. a Boys and a Girls tournaments page. No change for loops with no taxonomy filter set, and no change to the event-date ordering or the past-event drop.

## [1.9.70] - 2026-08-06
### Added
- **Menu: Off-canvas Sidebar layout (GH #101).** A new Layout control in the Menu module's General tab offers `Horizontal bar` (unchanged default) or `Off-canvas sidebar`. In sidebar mode the horizontal bar is hidden at every width and the hamburger is always visible; clicking it slides a docked side panel in from the chosen edge over a dimmed page, for partners who want sidebar navigation instead of a top nav. New Sidebar section: Dock Side (left/right), Panel Width (default 340px, capped to the viewport), Panel Width — Mobile (blank = full width), Dim Page Behind, and Dim Color. Every colour, divider, drawer-logo, CTA, and typography control in the existing Mobile Overlay section drives the panel, so a sidebar is fully styleable with the fields partners already know. The panel slides from its docked edge (cross-fade only under `prefers-reduced-motion`), and closes on the hamburger X, the scrim, or Escape.

### Fixed
- **Menu: drawer logo no longer pushed out of view in a narrow drawer.** The right-aligned drawer logo's clearance was measured against the viewport width rather than the drawer's own right edge. Identical for the full-screen drawer, but it padded the logo completely off-panel in the new sidebar layout.

## [1.9.69] - 2026-08-06
### Fixed
- **Post Loop: Commitment filter pills carry literal fallbacks for `--fl-global-*` (follow-up to 1.9.68, found on 495lacrosse.com).** Older Launchpad builds never emit the `--fl-global-accent` / `--fl-global-white` custom properties, and CSS drops a declaration whose `var()` is unresolvable, so the active pill lost both its background and text colour. Every reference now carries a literal fallback: the active state is always a filled dark pill with white text at minimum, and still picks up the site accent where the variables exist.

## [1.9.68] - 2026-08-06
### Added
- **Post Loop: Commitment filter bar + college field auto-detection (GH #100).** The Athletes Photo / Logo Row / Action Cards layouts gain an optional pill filter bar above the grid (facet from `meta:<key>` or `tax:<slug>`, optional explicit pill order, "All" pill, no reload), and the commitment college field is auto-detected across common ACF names.

## [1.9.67] - 2026-08-06
### Changed
- **Pathway: markers are outline by default and fill with the accent colour on hover (GH #98).** Hollow markers now fill smoothly on hover and fade back when the pointer leaves, with a configurable transition (default 250ms). Hovering anywhere on a stage lights its marker by default — keeping the marker tied to its card and giving visitors a real hit target instead of a few pixels — with a Hover Target option for marker-only, plus Fill On Hover (off switch), Hover Fill Colour, and Outline Thickness controls. Keyboard focus inside a stage fills its marker too; touch devices never get a stuck filled state; the fill is skipped for reduced-motion visitors. A stage can still be pinned solid with the per-stage "Always filled" marker option, and markers no longer change size between hollow and filled states.

## [1.9.66] - 2026-08-06
### Added
- **New module: Pathway (GH #96).** Stage cards (auto-numbered eyebrow, title, description, optional link) connected by a progress line with one marker per stage. Markers and line segments are generated per card, so adding, removing, or reordering stages automatically re-fits the line, which ends at the final stage with a gradient fade and never continues past the last card. Per-stage Filled/Outline markers (upcoming stages), diamond or circle shapes, line/marker colours synced to the global accent, optional thin stage dividers, responsive gap and typography controls, and a configurable stack breakpoint below which the pathway becomes a vertical left-rail timeline so markers, spacing, and the line stay aligned on small screens. Pure CSS, no JS. Registered like every LeagueApps module (Features toggle; default on for blueprint 6+).

## [1.9.65] - 2026-08-04
### Added
- **Hero Banner: responsive Buttons Alignment (GH #94).** A new Buttons Alignment control (Content → Buttons) positions the CTA button group Left / Center / Right independently of the module Alignment, with per-device values via the standard responsive control. Blank (the default) keeps following the module Alignment, so existing heroes render unchanged. Text, stats, typography, and button styling are unaffected; on phones the buttons remain full-width by design.

## [1.9.64] - 2026-08-04
### Changed
- **Admin Menu Tidy: Appearance is visible to partner / non-LeagueApps users again.** The menu tidy hid the whole Appearance menu from any user without a LeagueApps email, locking partners out of Menus, Customize, and Widgets. Appearance now stays in the dashboard menu for every user whose role allows it; ACF and Beaver Builder remain LeagueApps-only, and the Partner role still never gets the in-admin file editors.

## [1.9.63] - 2026-08-03
### Fixed
- **Plugin header version sync.** The 1.9.61 and 1.9.62 zips shipped with the plugin-header `Version:` still reading 1.9.60 (only the `DS_TOOLKIT_VERSION` define was bumped), so updated sites kept reporting 1.9.60 and re-offering the update every check. Both version lines are back in lockstep from this release; sites on the mismatched builds converge here and the loop ends. No code changes beyond the version lines.

## [1.9.62] - 2026-08-03
### Added
- **CTA Motion Cards: responsive Columns (GH #88).** The Columns setting now takes independent per-device values (base / Large / Medium / Small) via the standard responsive control, applied at the site's builder breakpoints. Blank smaller sizes keep the previous automatic behaviour (max 2 columns on tablet, 1 on phone), so existing modules render unchanged until an editor sets an override.

### Fixed
- **CTA Motion Cards: blank card rows no longer render as empty space (GH #89).** A stray empty row in the Cards repeater rendered as a full-size invisible card, minting whole phantom grid rows below the real cards (a large blank band under the layout). Entries with no image, logo, title, eyebrow, and link are now skipped.

## [1.9.61] - 2026-07-31
### Fixed
- **Post Loop: Tournament Cards typography settings now reach the front end.** The Tournament Cards section's Title and Date/Location typography fields previewed live in the builder but never emitted CSS on save — they were missing from the module's typography emission map (reported on sportsatthebeach.com; affects every LaunchPad version). Both now emit per-module rules covering the card-grid and list-row variants, and the news-oriented Typography section (whose fields target classes that don't exist in tournament markup) no longer shows on the tournament layout's Style tab.

## [1.9.60] - 2026-07-31
### Fixed
- **Menu: mega panels can no longer widen the page (horizontal scrollbar) and the Keep Panel On Screen clamp now survives hostile site CSS (GH #82 follow-up).** Two related problems from pennathleticsclub.org: hidden mega panels have layout, so a wide panel anchored near the right edge stretched the page sideways before anyone hovered; and site CSS resetting nav margins with `!important` silently defeated the clamp's `--ds-mega-shift` margin rule, so the open panel overflowed the browser edge. The clamp now runs for every mega panel at load and on resize (not just on hover), applies the shift as an inline margin with `!important` (verified empirically, falling back to the opposite margin for right-aligned panels), and clears its inline margins in mobile-overlay mode so the stacked overlay is never distorted.

## [1.9.59] - 2026-07-31
### Fixed
- **Menu: hovering inside an open mega panel can no longer trigger a neighbouring menu (GH #82 follow-up).** On sites with a tall header row the top-level hit boxes extend well below the visible labels, so the invisible strip between the labels and the panel reads as panel whitespace — and dwelling there (e.g. moving across the top of the open Flag Football panel under the Soccer label on pennathleticsclub.org) still swapped panels after v1.9.57's pass-through guard. While a panel is open, only the visible label of another item can now switch away; the enlarged hit boxes still work for opening when nothing is open, and label hover, keyboard, nested flyouts, and the mobile drawer are unchanged.

## [1.9.58] - 2026-07-30
### Changed
- **Program Cards moved from Post Loop to CTA (Style 6).** The `Custom Program Card (manual list)` layout never queried a post type, so it did not belong in a module whose contract is "loop over posts of type X". It is now **CTA -> Style 6 - Program Cards (manual list)**, with the same fields, the same `programs` repeater and the same `pg_*` styling keys. Both modules render through one shared `DS_Program_Cards` class, so legacy Post Loop instances and the new CTA style produce byte-identical markup by construction.
- **`program` is hidden from the Post Loop Card Layout picker for NEW modules only.** A module that already uses it still shows the option, because removing it outright would leave the select with no matching value and Beaver Builder would silently fall back to the first layout — converting a partner's program list into a news grid the moment they opened the panel. The layout still renders forever, so un-migrated sites and revision restores are unaffected.
- `Sponsors: Grid (manual list)` has the same defect but is deliberately left in place until it has a CTA style of its own; retiring it with nowhere to rebuild would block editors from creating sponsor grids.

### Added
- **`wp ds migrate-program-cards`** — moves existing nodes from `ds-post-loop card_layout=program` to `ds-cta cta_style=style6`. **Dry run by default**; `--execute` writes. Refuses posts that have only `_fl_builder_data` or only `_fl_builder_draft` (a half-migrated post reverts the next time an editor opens it) unless `--allow-unpaired` is passed. Clears the Beaver Builder asset cache per post.
- **`wp ds rollback-program-cards`** — undoes the above from a `_ds_premigration` stash kept on each node, so rollback needs no external state.

### Notes
- The migration is a verbatim settings carry: Beaver Builder merges stored settings over module defaults and preserves unknown keys, so no field map is required. Only three keys need handling — `cta_style` (set to style6), `cards` (emptied so the styles 1-5 repeater stays inert) and `header_label` (blanked so CTA's default "Lorem ipsum" label cannot appear).
- Verified on the DS Launchpad 6 blueprint and on a production install (huskyvbc, 10 posts / 20 nodes): rendered HTML byte-identical before and after, and every generated CSS rule targeting a rendered element identical on both paths (212 rules, 0 added, 0 removed).

## [1.9.57] - 2026-07-30
### Fixed
- **Menu: crossing a neighbouring trigger no longer swaps mega panels (GH #82).** Mega panels are far wider than their nav item, so a cursor travelling from a trigger into a far column of its open panel could clip the next top-level item on the way, and pure CSS `:hover` swapped panels instantly (e.g. Soccer opening while browsing the Flag Football panel). Desktop top-level open state is now JS-managed with hover intent: with nothing open, hover still opens instantly; with a panel open, switching to a sibling (or closing over a childless item) requires the pointer to dwell ~120ms on it, and a brief pass-through is ignored. Leaving the whole menu closes after a short grace instead of slamming shut. Keyboard (`:focus-within`), nested flyouts, the mobile overlay/drill drawer, and the no-JS fallback (pure `:hover`) are unchanged.

## [1.9.56] - 2026-07-29
### Fixed
- **Theme Setting: colours with opacity below 100% no longer vanish on save (GH #80).** The colour picker stores a semi-transparent pick as 8-digit hex (`#rrggbbaa`), but the save sanitizer only accepted 3/6-digit hex, `rgb()/rgba()`, or a global-colour `var()` reference, so any alpha-adjusted colour (e.g. the Page Banner Background Color) was wiped to empty and the banner fell back to the default background. 4- and 8-digit alpha hex now survives every Theme Setting colour field; display, swatches, and the front-end CSS already handled it.

## [1.9.55] - 2026-07-29
### Added
- **Hero Banner: "Mixed Media (Images + Videos)" background type (GH #78).** Build the hero slideshow from any mix of image and video slides. Each video slide can come from the WordPress Media Library or a direct MP4 URL, with an optional poster image (shown while the video loads) and a per-slide choice of when the slideshow advances: when the video ends (the progress line fills over the video's length) or after the Slide Interval (the video loops). Videos autoplay muted while their slide is showing, pause when it isn't, and restart from the beginning on return; slideshow navigation (arrows / dots / progress lines), cross-fade, and the overlay all work unchanged. Ken Burns applies to image slides only, and reduced-motion visitors get looping videos with no auto-advance.
- **Hero Banner: the Video background type can use the Media Library (GH #78).** A "Video (Media Library)" picker joins the existing MP4 URL field on the plain Video background (the library pick wins when both are set), so editors no longer need externally hosted links.

## [1.9.54] - 2026-07-28
### Fixed
- **Mega panel (Auto) no longer collapses into letter-wrapped columns.** v1.9.53's Max-Width fix removed the panel's min-width floor when a cap was set, exposing an intrinsic-width collapse of the absolutely-positioned grid (fr tracks contribute ~0 to shrink-to-fit width) -- panels squeezed to a few pixels per column, wrapping headings one letter per line (seen on pennathleticsc). The panel now declares width: max-content (truly "sized to columns"), columns floor at min-content so text wraps at words never letters, and an overflow guard keeps extreme caps readable.

## [1.9.53] - 2026-07-28
### Fixed
- **Menu: mega panel Max Width now works with Auto sizing (GH #75).** The panel's 460px min-width silently beat any smaller cap (min-width wins over max-width in CSS); with a Max Width set, min-width now yields and column content wraps inside the cap.

### Added
- **Menu: mega panel Horizontal Offset (responsive) + Keep Panel On Screen (GH #75).** Nudge the auto-width panel left/right per breakpoint (composes with alignment), and an on-by-default smart clamp shifts the panel back into view whenever it would overflow past the browser edge -- measured fresh on every hover, applied on top of the editor's offset.

## [1.9.52] - 2026-07-28
### Added
- **CTA Motion Cards: configurable default gradient overlay (GH #70).** Style 5 now includes an independent readability gradient with enable, colour, opacity, direction, and coverage controls. It is enabled by default, stays visible before interaction, and remains separate from image filters and hover effects.
- **CTA Motion Cards: Logo Display modes (GH #70).** Editors can keep logos always visible or reveal them only when the card is hovered or keyboard-focused.

### Changed
- **The whole Motion Card now triggers logo motion (GH #70).** Entrance and hover animations start together with the card and background effects, replay after leaving and returning, work from keyboard focus, and respect reduced-motion preferences. Scale Up and Scale Down no longer require hovering directly over the logo.

## [1.9.51] - 2026-07-28
### Changed
- **Menu: more usable and accessible mobile drill drawer.** The open control now says Close, drilled panels show a clear Back cue and current section title, and focus moves with navigation, stays inside the drawer, returns to the parent row on Back, and returns to the menu control on Escape. The drawer now exposes dialog and panel semantics, honors device safe areas and reduced motion, wraps long labels, retains 44px or larger touch targets, and compacts short landscape screens so the CTA remains visible. Rapid close and reopen actions no longer clear the fresh panel.

## [1.9.50] - 2026-07-28
### Fixed
- **Menu: Hide Parent Overview Row also removes duplicate menu items.** Some menus contain an explicit child named "Overview" that points to the same URL as its parent. Hide now omits that duplicate from the mobile drill panel while leaving the real WordPress menu item and desktop navigation unchanged. Overview items that point elsewhere remain visible.

## [1.9.49] - 2026-07-28
### Added
- **Menu: optional parent Overview row in the mobile drill drawer.** A new Responsive setting controls whether drilled panels show the parent link as an "Overview" row before their child links. It defaults to Show so existing menus remain unchanged. Hide lists only the linked child pages, and desktop navigation is unaffected.

## [1.9.48] - 2026-07-25
### Added
- **CTA: "Style 5 -- Motion Cards" (GH #56).** Elevated image cards with a per-card Logo/Badge overlay. Card: ratio, radius, shadow depth, hover lift, transition speed. Background: default effect (blur / darken / grayscale / opacity / colour overlay with 8 blend modes) + hover behaviour (remove effect, brighten, zoom in/out). Logo overlay: position (5 spots), size/backing/padding/radius/shadow, entrance animation (12 variants, plays on scroll into view) with duration/delay/easing, and hover animation (scale, float, bounce, rotate, pulse, fade, glow). All CSS-driven, honours prefers-reduced-motion.

### Fixed
- **Post Loop: Athletes Photo/Action image framing (GH #67).** New **Photo Fit** (Fill with crop / Fit whole photo letterboxed), **Photo Focus** (center / top / bottom / left / right -- Top keeps heads in frame), and **Photo Backdrop** colour controls, so subjects stay visible and cards look uniform regardless of source image dimensions.

## [1.9.47] - 2026-07-22
### Added
- **Post Loop: "Teams: Cards" layout.** A photo grid of teams: featured image (ratio option), team name, and an arrow -- external icon when the card links to the team's External Link (new tab), arrow when it links to the team page. Options: columns, gap, photo ratio, card/name/icon colours, name typography (live preview).

### Changed
- **Blueprint-aware fallback image for entries without a featured photo** (used by Teams/Staff/Sponsor/Tournament layouts): Launchpad 6 uses the Theme Setting Social Card; Launchpad 5 (or any site without the Theme Setting card) uses the stock LA social card shipped in the DSLP5 media library (/wp-content/uploads/2024/11/lasocialcard1.png).

## [1.9.46] - 2026-07-22
### Fixed
- **Drill drawer: full Style-tab parity audit.** Five Mobile Overlay settings the drawer previously ignored now apply with the same semantics as the legacy overlay: **Submenu Colour** (overlay_subtext) colours deeper-panel rows, **Submenu Hover** and **Submenu Background** apply per row, **Menu Item Hover/Active Colour** applies to root rows on hover (it already drove the accent chevrons/back), and the CTA honours **Full Width in Mobile Overlay = No** (compact pill instead of full-width). Already honored and re-verified: overlay background, item colour, item background, dividers, Menu/Submenu typography, CTA colours, drawer logo.

## [1.9.45] - 2026-07-22
### Fixed
- **Drill drawer fully respects the Mobile Overlay typography fields.** v1.9.43 hardened only font family/size, so BB's global button typography still painted weight/case/letter-spacing onto parent (<button>) rows, and the Style tab's Menu/Submenu typography (e.g. uppercase submenu labels on Manakoa) didn't reach the rows. Every typography property on rows, labels, and Overview now hard-inherits from the panel, and the panels carry the module's Menu Label / Submenu typography settings -- so the Style tab wins everywhere and button rows can never diverge from link rows. The back row keeps its compact style explicitly.

## [1.9.44] - 2026-07-22
### Fixed
- **Updater can no longer destroy the plugin during the release window.** Right after a release is published there is a window where the tag exists but the built ds-toolkit.zip asset isn't attached yet; the updater fell back to GitHub's raw zipball, whose owner-repo-hash folder name breaks the plugin path -- and a failed unpack after the upgrader deletes the old folder left the plugin GONE from a live site (manakoavbc, restored). The updater now offers an update ONLY when the real asset exists; otherwise it waits for the next check.

## [1.9.43] - 2026-07-22
### Fixed
- **Drill drawer: parent and leaf rows now share the same font.** Parent rows are <button>s, so BB's global button typography (a display font on some sites, e.g. Manakoa) painted them differently from the anchor leaf rows. Rows and labels now hard-inherit font family/size, with the base size on the panel; the module's Mobile Overlay typography fields hook the panel, so they still restyle the whole drawer.

## [1.9.42] - 2026-07-22
### Added
- **Divider: heading + logo caps (section-header treatment).** The horizontal divider gains an optional "Heading & Logo" section: a heading on the left ({a} accent and {outline} tokens supported, tag/colour/typography controls) and/or a logo on the right (blank image = Partner Logo -> site logo), with the line flex-filling between them and a configurable gap. Both default off, so every existing divider renders unchanged.

## [1.9.41] - 2026-07-22
### Fixed
- **Drawer logo no longer overlaps the close control.** The right-aligned brand bar now measures the pinned X + Hamburger Label at open time and pads past it (the label makes the toggle width variable, so a fixed inset could collide).

## [1.9.40] - 2026-07-22
### Fixed
- **Drawer logo actually renders.** The v1.9.39 brand bar was wiped by the drawer reset on open (openRoot cleared the whole drawer). Panels now live in their own container, so the brand bar persists across opens and drills.

## [1.9.39] - 2026-07-22
### Added
- **Menu: drawer logo (drill style).** The drill-down drawer now shows the site logo in a persistent brand bar -- top right beside the close X by default, top left selectable. Settings under Style -> Mobile Overlay: show/hide, image override (blank = the Partner Logo from Partner Setting, then the site logo), position, and height (live preview).

## [1.9.38] - 2026-07-17
### Fixed
- **Drill drawer colours are now deterministic.** Parent rows are <button>s and leaf rows are <a>s, so BB's global button styles and theme link colours could repaint them per site (verified live). All drawer colours/backgrounds now carry !important at .fl-builder-content scope -- the same hardening as the hamburger toggle -- and the overlay's persistent top-level item background (overlay_item_bg) is mirrored onto root drill rows.

## [1.9.37] - 2026-07-17
### Added
- **Menu: drill-down mobile drawer -- the new default mobile style.** New Style -> Responsive -> **Mobile Menu Style**: "Drill-down drawer" (default) renders the mobile menu Stripe-style -- one level per sliding panel, a back row showing the parent's label, and an "Overview" link row for parents with their own URL. Panels are built live from the rendered WP menu, so content stays fully editable in Appearance -> Menus (any depth; mega panels flatten into drill levels; the CTA item keeps its button styling). All existing Mobile Overlay settings drive the drawer (background, text, hover/accent, dividers, typography, CTA colours). Desktop menus are unchanged; "Overlay with accordions (legacy)" remains selectable per module. NOTE: this default deliberately applies fleet-wide -- existing mobile menus switch to drill-down on update; pick Overlay on any module that should keep the old behaviour.

## [1.9.36] - 2026-07-17
### Changed
- **The plugin registers NO taxonomy for the tournament filter.** v1.9.35's code-registered `event_gender` taxonomy is removed: a code-registered taxonomy is invisible in the site's taxonomy tooling and unmanageable by devs. The filter's Tabs Source is purely a select of what already exists on the site (taxonomies with an admin UI + ACF choice fields), defaulting to **None**. Sites that want a Gender facet create the taxonomy with their own tooling (e.g. ACF -> Taxonomies) -- the DSLP6 blueprint now ships one exactly that way.

## [1.9.35] - 2026-07-17
### Changed
- **Tournament filter tabs now come from real, partner-editable structures -- nothing invented.** A proper **Gender taxonomy** (`event_gender`) registers on the events CPT wherever it exists: partners add/rename genders under **Events -> Gender** and tick them on each event's edit screen -- no PHP, no field-group editing. The Tabs Source picker is now discovered live: every taxonomy with an admin UI (labelled with its post types) plus every ACF choice field (select/checkbox/radio/button group) on the site. Default tab source is the Gender taxonomy.

## [1.9.34] - 2026-07-17
### Changed
- **Tournament filter bar is now fully developer-configurable (nothing hard-coded).** New "Filter Bar (Event Card)" section on the Query tab: **Tabs Source** picks what drives the tab pills -- any public taxonomy, the event_gender field, or none (the same values feed the row eyebrow and card chips); **State Dropdown** (from event_state / the ", XX" address tail) can be shown or hidden; **Search Box** and **Event Count** each get their own show/hide. Defaults keep the previous behaviour, so existing modules render unchanged.

## [1.9.33] - 2026-07-17
### Added
- **Post Loop: Tournament Event Card "List" display.** New Display option (Grid / List) on the Event Card style. List renders each event as a full-width row -- accent date tile (month + day), logo thumbnail, gender eyebrow, uppercase title, location + date meta, outlined division chips, and a "Register ->" button (theme-synced). The filter bar (gender tabs, state dropdown, search, live count) works identically in both displays. Rows collapse gracefully on mobile.

## [1.9.32] - 2026-07-16
### Fixed
- **Tournament cards: date ranges with ordinal suffixes no longer drop future events.** The range normaliser only matched bare digits before the dash, so `March 20th-21st, 2027` slipped through unnormalised and PHP's strtotime mis-parsed it into March 2026 -- a "past" date, silently hiding the event. Suffixed ranges (`18th-20th`) now normalise like bare ones (`18-20`), which also makes range sorting land on the actual start day.

## [1.9.31] - 2026-07-16
### Added
- **Post Loop: Tournament "Event Card" style + filter bar.** The Tournament layout gains a second Card Style (Tournament Cards -> Card Style): a flat event card with a badge pill on the image ("Tournament", editable), the event image centred plain over the featured photo, a left-aligned details list (date, location, gender chips, division chips), and a full-width theme-synced button ("View Event Details"). An optional **Filter Bar** (enable/disable) renders gender tabs (All + genders found), a state dropdown, a search box, and a live "N events" count -- all client-side, no reloads. Genders come from a new `event_gender` field; states from `event_state` or the ", XX" tail of the Location. Existing modules keep the Classic overlapping style untouched.

## [1.9.30] - 2026-07-15
### Changed
- **User Roles: Tools and Settings menus now hidden from non-LeagueApps users.** Alongside the existing Plugins hide — menu labels only, capabilities untouched. The "Allow plugin access" switch still restores Plugins; Tools/Settings stay hidden for partners regardless (they hold host/SEO/security surfaces). Note: on DSLP6 installs Admin Menu Tidy relocates Defender / Yoast / Media Library Organizer under Tools, so those entries disappear for partners too.

## [1.9.29] - 2026-07-15
### Added
- **Carousel: "Open in new window" for slide links (GH #45).** The slide Link field now shows Beaver Builder's native new-tab checkbox; the render already carried the target through (with `rel="noopener noreferrer"`), so ticking it just works in all styles.
- **Post Loop: date-range filter + keyword search (GH #46).** New Query fields on every card layout (custom source): **From Date** / **To Date** (absolute `YYYY-MM-DD` or relative like `-30 days`, inclusive) and **Keyword Search** (title/content, like site search). Newest/oldest sorting already existed (Query → Order).
- **Carousel: "Style 4 — Overlapping Images" (GH #47).** A two-image editorial composition: Primary + Secondary photos, the secondary overlapping at a chosen corner (bottom/top × left/right) with Small/Medium/Large overlap, plus border radius, an optional editorial frame border, shadow depth, and max width. Built on CSS grid with proportional widths — responsive by construction, no absolute positioning, no custom CSS needed.

### Fixed
- **Post Loop: date sorting can no longer be hijacked by the Post Types Order plugin.** Queries now pass `ignore_custom_sort` for every explicit sort except Menu Order, so "Newest first" stays newest-first even where that plugin's auto-sort is active.

## [1.9.28] - 2026-07-14
### Added
- **Design Academy dashboard panel (fleet-wide).** New feature (auto-enabled on every install): a **Design Academy** widget pinned to the top of the WordPress dashboard so partners see it the moment they log in — a "Start here" pinned course (defaults to the beginner's guide to WordPress & Beaver Builder; label/URL editable in DS Toolkit → Features) plus the five newest tutorials from designacademy.leagueapps.com (public REST feed, cached 6 hours, last-good fallback if the academy is unreachable).

### Changed
- **User Roles is now fleet-wide.** The Partner role + Plugins-menu hiding (v1.9.27, GH #42) no longer requires blueprint 6 — it defaults ON for every install, so the whole fleet gets the Partner role and the partner-safe Plugins hiding on this update. The "Allow plugin access" escape hatch is unchanged.

## [1.9.27] - 2026-07-14
### Added
- **Marquee: item images (GH #41).** Every marquee item can now carry an optional image (Item → Image) — alone for a scrolling logo strip, or together with the text. New Style options: **Image Height** (responsive, live preview, default 24px) and **Grayscale Images** (uniform logo strip, colour restored on hover). Images render eagerly with `no-lazyload`/`skip-lazy` (a lazy-loaded image would measure 0 wide and scroll a blank gap), ship `width`/`height` from attachment metadata so the seamless-loop maths is correct before the file loads, and the loop re-measures whenever an image without known dimensions finishes loading.
- **User Roles: Partner role + plugin access control (GH #42).** New blueprint-6 feature (DS Toolkit → Features → User Roles, auto-enabled on DSLP6). Registers a **Partner** role: everything an Administrator has except plugin management (`activate/install/update/delete_plugins`) and the in-admin file editors — assign it from the standard Users screen. Independently hides the Plugins menu from non-LeagueApps users (label hide only, capabilities untouched), covering legacy full-admin partner accounts. An **Allow plugin access** switch in the card restores Partner plugin capabilities and stops the menu hiding when a dev decides a partner should manage plugins on that site.

## [1.9.26] - 2026-07-13
### Fixed
- **Menu: hamburger bars truly follow "Icon / Label Color" (GH #35, final).** v1.9.25 made the label and the bar *spans* inherit, but BB's global button styles paint **every** descendant of a button (`button *`) — including the intermediate `.ds-bars` wrapper — and CSS `inherit` only reads the direct parent, so the spans inherited white from the wrapper instead of the chosen colour from the toggle (measured live). All toggle descendants now inherit the toggle colour with `!important`, so the chain can't be broken.

## [1.9.25] - 2026-07-13
### Fixed
- **Menu: hamburger bars now follow "Icon / Label Color" even against workaround CSS (GH #35 follow-up).** Live testing showed the label adapting but not the bars: BB's global button styles colour spans inside buttons directly (killing inheritance), and the fleet test site carried leftover Layout-CSS workarounds (`.ds-bars span{color:black!important}`) from before the option worked. The label/bars now inherit the toggle colour with `!important` at module-node specificity, which outranks both.

## [1.9.24] - 2026-07-13
### Fixed
- **Menu: Hamburger "Icon / Label Color" now always wins (GH #35).** The option (Style → Hamburger Button → Icon / Label Color) colours the bars and the label, but it was emitted without `!important` while a theme's own `header button` colour rule could outrank it. It now ships with `!important` like the toggle's background/border already did, and the label/bars explicitly inherit it. The open-overlay X keeps following the Overlay text colour.
- **Heading: Sub-heading now follows the Align buttons (GH #36).** The Align control in Style → Sub-heading → Font wrote `text-align`, which cannot move the shrink-wrapped eyebrow span. The chosen alignment is now also emitted as `align-self` on the sub-heading at every breakpoint (desktop / medium / small), so Left / Center / Right actually reposition it.
- **Post Loop: Program card "Icon Size" now previews live in the builder (GH #37).** The published CSS was verified correct end-to-end (the per-node `font-size` reaches the page), but the slider had no live preview, so dragging it looked like it did nothing until the layout was saved. Icon Size, Image Height and Icon Colour now update the canvas instantly.

## [1.9.23] - 2026-07-10
### Fixed
- **CTA (Bento) button label no longer clipped.** In a fixed-height bento text cell (a flex column), flexbox was allowed to compress the button below its content height (measured live: a 26px box holding 44px of content); harmless before, but the Button Shape's `overflow:hidden` (required for the clip-path) then sliced the label. Buttons in flex-column cards now never shrink (`flex-shrink:0`) — applied to the Bento button and, preventively, the Program card button (same pattern).

## [1.9.22] - 2026-07-10
### Fixed
- **Banner title on photo banners now obeys the Theme Setting.** Root cause of "Title on Photo Banners = Show" doing nothing on fleet sites: older blueprints baked the Hero module's per-instance "Hide (image only)" into the base template, and that value always beat the Theme Setting — the site-wide control could never win. Precedence flipped: **Theme Setting → Page Banner → Title on Photo Banners is the site-wide authority**; legacy baked module values follow it; only the module's new explicit per-instance choices ("Always show" / "Always hide — image only") override it. Verified against the live fleet test page markup.

## [1.9.21] - 2026-07-10
### Changed
- **Admin toolbar: content actions moved to the end.** Final order after the site name: **Theme Setting · DS Toolkit · (Yoast) · + New · Edit Page · Beaver Builder** — the editing trio grouped at the last part of the bar.
- **Toolbar customisations hard-locked to Launchpad 6.** All toolbar changes (quick links, declutter, reorder) were already blueprint-6 gated via the feature registry; the class now also refuses to run below blueprint 6 outright, so older installs can never receive them.

## [1.9.20] - 2026-07-10
### Changed
- **Description / body textareas are now WYSIWYG editors** across the LeagueApps modules (like the Program card in 1.9.12): CTA bento-cell Description + Header Description, Post Loop Sponsor Description, Hero Subtext + Banner Subtitle, and the Heading module Description. All render sanitised HTML (`wp_kses_post`, auto-paragraphs). **Heading fields intentionally stay plain textareas** — a visual editor injects `<p>` wrappers, which would corrupt the `<h1>/<h2>` markup; they keep their `{a}` / `{outline}` tokens and line-break support.

## [1.9.19] - 2026-07-10
### Added
- **Outline Text.** Wrap a word in `{outline}…{/outline}` in any LeagueApps module heading (Hero, Heading, CTA, Post Loop, Org Stats) and it renders **transparent with a stroked border** (`-webkit-text-stroke`). The site-wide default (stroke colour + width) lives in **Theme Setting → General → Outline Text** (blank colour = the text's own colour as the stroke); each module's Style tab gains **Outline Text Colour / Width** overrides (blank = theme default, via CSS variables).
- **CTA — Card Shadow.** New Style option (None / Soft / Medium / Strong) that shadows the cards / tiles / cells of whichever CTA style is selected.
- **Theme Setting — Title Colour (no image).** Companion to "Title Colour (on photo)": sets the banner title colour for pages whose banner has **no** photo/video. (Fleet report: the photo colour was working — verified in the served CSS — but the tested page had a no-image banner, which had no control until now.)

## [1.9.18] - 2026-07-09
### Changed
- **Theme Setting — accordion renamed "Page Banner Background (No Image)" → "Page Banner".** The section now covers all banner behaviour (Featured Image Banner per post type, Title on Photo Banners + colour, and the no-image background), so the old name no longer fit. The background controls sit under a "Background (when the banner has no image)" sub-heading; the Hero module's help text referencing the old name was updated too. Settings and stored values are unchanged.

## [1.9.17] - 2026-07-09
### Fixed
- **Menu — nested submenu overlap.** Two flyout bugs on deep dropdowns (e.g. a "More" item near the right edge): the nested flyout anchored to the **top of the whole panel** instead of its own row (submenu items were never positioned), and it always opened **rightward**, clipping off-screen / overlapping near the viewport edge. Flyouts now align to their row, and a lightweight edge check flips any dropdown or flyout to open **leftward** when it would overflow the right edge. Desktop only; the mobile overlay is untouched.

## [1.9.16] - 2026-07-09
### Added
- **Theme Setting — Title on Photo Banners.** In General → Page Banner Background (No Image): choose whether page banners that **have** a photo/video show the auto page title (**Show** / **Hide** for an image-only banner), plus an optional **Title Colour (on photo)** (blank = the default light title). Site-wide defaults; the Hero Banner module can still override both per page.

### Changed
- **Admin toolbar order.** The content actions now sit side by side: **+ New · Edit Page · Beaver Builder**, followed by **Theme Setting · DS Toolkit** (other nodes such as Yoast move after).

## [1.9.15] - 2026-07-09
### Changed
- **Admin toolbar decluttered.** The toolbar quick-links feature now also removes the **Customize** link (the fleet styles through Theme Setting / Beaver Builder, not the Customizer), the **updates counter**, and the **WP Engine Quick Links** menu. Capabilities are untouched — those screens stay reachable by URL; only the toolbar noise goes.

## [1.9.14] - 2026-07-09
### Added
- **Theme Setting — Featured Image Banner control.** New checkbox list inside **General → Page Banner Background (No Image)**: which content types may use their **Featured Image** as the banner photo on their single pages. Unchecked types always show the **text-only banner** over the No-Image background (colour / pattern) configured right below it. **Staff is off by default** — portrait headshots crop badly in a wide banner, so staff singles now show a clean heading banner automatically (no setting change needed). Existing behaviour for pages, posts, teams, etc. is unchanged.

## [1.9.13] - 2026-07-09
### Changed
- **Images/Videos Carousel — Auto Scroll is now a seamless infinite loop.** Instead of stepping card-by-card and visibly rewinding to the start, the Reels Strip now drifts continuously marquee-style: the card set is cloned and the scroll position wraps invisibly, so it loops forever in one direction. The interval setting is now **Speed** (seconds per card; lower = faster). Still pauses on hover / touch / focus and off-screen, arrows still work (drift pauses briefly after a manual step), and it stays off for reduced-motion visitors.

## [1.9.12] - 2026-07-09
### Fixed
- **Program cards — buttons now truly bottom-anchor.** The 1.9.10 `margin-top:auto` was correct but the button sits inside `.ds-program-body`, which only sized to its content, so there was no space to push into. The body now stretches to fill the card (`flex:1 1 auto`), and buttons line up across a Same Height row for real this time. Verified against the live markup on the fleet test site.

### Changed
- **Program card Description is now a WordPress WYSIWYG editor** (like the Beaver Builder Text Editor field) instead of a plain textarea, and it renders as real HTML (`wp_kses_post`, auto-paragraphs). Typed markup in existing descriptions (e.g. `<br>`, `<b>…</b>`) now renders instead of printing literally.

## [1.9.11] - 2026-07-09
### Added
- **Menu — Item Divider.** New Style → Menu Bar option: a small vertical divider between top-level items (Solid / Dashed / Dotted, with colour, height, and width controls; colour defaults to the global line colour). Rendered as a real flex item, so it centres correctly for **every alignment including Justify**. Desktop bar only (hidden in the mobile overlay) and never shown before the CTA button.

## [1.9.10] - 2026-07-09
### Fixed
- **Post Loop — Program card buttons now anchor to the card bottom.** With Same Height on, the Learn More / CTA button sat directly under the text, so buttons across a row didn't line up. The button now pins to the bottom of the card (`margin-top:auto` in the card's flex column), so all buttons align horizontally regardless of text length. No change for cards without Same Height.

## [1.9.9] - 2026-07-08
### Fixed
- **"Match site Button" now truly matches — everywhere, including borders and shadow.** Root cause found on a live fleet test (risevolleyball): with Button Shape = **Default**, the Theme Setting emitted no shape CSS at all, so the blueprint's decorative clip-path baked into module buttons (e.g. the Post Loop "See all" parallelogram) was never cleared — the button ignored the theme radius no matter what the sync emitted. Default now emits an explicit clip-path **reset** across all button surfaces. On top of that, every module's global-button mode previously synced only background / text / hover / radius / typography; a new shared `DS_Module_UI::global_button_css()` also syncs the **full border (style / width / colour), border hover colour, and box-shadow** from Theme Setting → Elements → Button. Rewired: **Hero Banner** primary (ghost keeps radius + typography), **Menu CTA (Last Item)**, **Post Loop** "See all" + **Tournament** + **Program** (theme mode), **Page Cards** button, **CTA** bento + hero buttons.

### Added
- **Images/Videos Carousel — Auto Scroll (Reels Strip).** The strip advances one card at a time on a timer (interval setting, default 4s) and loops back to the start. Pauses on hover / touch / focus, only runs while on screen, and stays off for reduced-motion visitors.

## [1.9.8] - 2026-07-07
### Changed
- **Renamed "Info List" → "Post Details"** and scoped it to its intended context: the module now only appears in the builder panel while editing a **Themer layout** (via the `fl_builder_register_module` filter). Its rows read ACF fields off the rendered post, which is meaningless on a normal page. Instances already placed on pages keep rendering — the gate only controls the panel listing. Slug (`ds-info-list`) and saved settings unchanged.

### Fixed
- **Post Details — editor memory error on normal pages.** A row's Value connected to the "Post Content" dynamic field (or a `[wpbb post:content]` shortcode) on a regular page rendered the page inside itself (infinite recursion → memory exhaustion in the builder). `render()` now has a re-entry guard, so the loop physically can't happen even on existing page instances.

## [1.9.7] - 2026-07-06
### Added
- **Admin toolbar quick links** (`ds_admin_bar_links_enabled`, blueprint 6+, auto-on): **Theme Setting** and, beside it, **DS Toolkit** in the WP admin bar (wp-admin and front end). LeagueApps-email users only, and each link also requires its page's capability (Theme Setting: `edit_posts` + the feature enabled; DS Toolkit: `manage_options`), so partners never see them and there are no dead links.

## [1.9.6] - 2026-07-06
### Added
- **Reels Strip — Media Library videos.** New **Video (Media Library)** field per slide (Beaver's native video picker) for uploading/picking MP4s; takes priority over the Video URL field (kept for externally-hosted files).
- **Reels Strip — Autoplay Videos.** Optional Instagram-style behaviour: videos autoplay muted + looped while on screen and pause off-screen (IntersectionObserver); click pauses/resumes. Reduced-motion visitors get click-to-play instead.
- **Reels Strip — Play Button styles.** Circle (default), **Icon only** (no circle, larger glyph with drop shadow), or **Hidden** (the whole card is the play target). Colour fields show per style; the button auto-hides in autoplay mode.

### Fixed
- **Post Loop — inline HTML now works in titles.** The section heading and every card title (featured / news grid / card grid / tournament / program / staff names + roles / team names / the `{title}` custom-loop token) now go through the shared safe inline-HTML whitelist, so `<span>` styling renders instead of printing literally. Also swept the last stragglers elsewhere: Page Cards titles, Team Detail coaches-section title, and Images/Videos Carousel captions.
- **Post Loop — Tournament button now follows Theme Setting → Elements → Button** (background, text, hover, border-radius, typography). It previously only borrowed the button colour with a hardcoded 6px radius.
- **Page Cards — the "Button (follows theme)" link style now actually follows the theme Button** (bg, text, hover, radius, typography); it previously had no sync behind the label.
- **Reels Strip — clicks on the native video controls** (pause / scrub / fullscreen) no longer re-trigger the card's play handler.

## [1.9.5] - 2026-07-05
### Added
- **Images/Videos Carousel — Style 3: Reels Strip.** A new multi-column style (modeled on an Instagram-reels strip): portrait cards side by side, each an **image or an MP4 video**. The slide form gains a **Video URL (MP4)** field — a video card shows a centred play button over its poster image and plays inline on click (playing one pauses the others); an image card stays a plain (optionally linked) card. Style → Reels Strip controls: responsive **Columns** (default 5 / 3 / 2) + **Gap**, **Card Aspect Ratio** (9:16 default, 3:4, 4:5, 1:1), **Corner Radius** (blank = Theme Setting radius), **Arrows** (steps one card; the strip always swipes/scrolls with snap), and **Play Button** background + icon colours. Honours `prefers-reduced-motion`; play button has a `:focus-visible` ring; JS is idempotent and re-inits on builder partial refresh; imageless slides fall back to the Social Card.

### Changed
- **Renamed "Image Carousel" → "Images/Videos Carousel"** (module name, description, and the Settings-page module list; the `ds-carousel` slug and existing instances are unchanged).

## [1.9.4] - 2026-07-05
### Added
- **Inline HTML in module title fields.** Editor-authored title / eyebrow / label fields across the LeagueApps modules (Hero heading, Heading title + subheading, CTA heading + card/tile/bento titles and eyebrows, Team Detail section titles, Org Stats eyebrow + labels, Marquee items + label, Info List text) now accept safe inline HTML — `span` (class/style), `strong`, `em`, `b`, `i`, `u`, `small`, `mark`, `br`, `sup`, `sub` — via a shared `DS_Module_UI::inline()` kses whitelist, so e.g. `Lorem <span style="color:#069e33">Ipsum</span>` renders instead of printing literally. `style` attributes are sanitised by WP's safecss filter; everything else is still escaped. WP post titles remain fully escaped.
- **Image Carousel — Height option.** New Sizing → **Height** select (Aspect ratio (default) / Small 300px / Medium 420px / Tall 560px / Custom with responsive per-breakpoint values): a fixed deck height that replaces the aspect ratio; slide images keep covering the card. The matching utility classes `height-small` / `height-medium` / `height-tall` (on the module, column, or row) now also work, emitted with enough specificity to beat the per-node aspect rule.
- **CTA (Bento) — Cell Shadow.** New Style → Bento **Cell Shadow** option (None / Soft / Medium / Strong) alongside the 1.9.3 border controls.

## [1.9.3] - 2026-07-04
### Added
- **CTA (Bento) — cell borders.** New **Cell Border Width** + **Cell Border Colour** options (Style → Bento), global-colour connected. Blank/0 = no border, so existing instances are unchanged.
- **CTA (Bento) — eyebrow style controls.** New **Eyebrow Colour** and **Eyebrow Typography** (responsive, live preview) in Style → Bento. Blank colour keeps the defaults (accent on text cells, white pill on image cells).

### Fixed
- **CTA (Bento) — the cell Eyebrow now actually renders.** The card form saved an Eyebrow for every bento cell but Style 3 never output it. Text cells now show it as a small accent label above the title; image cells show it as a rounded dark pill overlaid bottom-left.
- **CTA (Bento) — responsive Columns / Gap / Row Height now work.** The tablet and mobile values of the Columns and Gap fields were ignored (tablet was hardcoded to 2 columns, mobile to 1), and the tablet Row Height was emitted before the hardcoded `grid-auto-rows: auto` so it never applied. All three now honour their tablet/mobile values; blank still falls back to the original 2-up / 1-up defaults.

## [1.9.2] - 2026-07-02
### Added
- **LeagueApps Modules settings: per-module descriptions + an "Enable all" switch.** Each of the 14 module toggles now shows a short description of what the block does, and a top **Enable all modules** switch turns every block on or off at once (it checks/unchecks the individual toggles, which remain the source of truth and still save per-module).

## [1.9.1] - 2026-07-01
### Added
- **LeagueApps modules are now opt-in on any blueprint.** A new **LeagueApps Modules** section on Settings → DS Toolkit lists all 14 in-house Beaver Builder blocks (Hero, Menu, Post Loop, Page Cards, Image Carousel, Org Stats, Marquee, Info List, CTA, Heading, Divider, Team Detail, Content Router, Partner Social) with a per-module toggle, shown **regardless of blueprint**. Existing blueprint-5 sites can now enable individual blocks without a full blueprint bump; the toggles are **off by default** below blueprint 6, so auto-updates change nothing. The blueprint gate is bypassed for these module features only (they are additive builder blocks); the behavioral features (image optimization, disable comments, admin-menu tidy, theme setting) stay gated to blueprint 6. New builds (blueprint 6+) still get every module on by default.

## [1.9.0] - 2026-06-22
### Added
- **Leagueapps Divider** Beaver Builder module (`ds_divider_module_enabled`, blueprint 6+, auto-on) — new in-house module in `modules/ds-divider/`, registered under the "LeagueApps" category. Horizontal or vertical, with five effects: **Solid**, **Gradient Fade** (fades to transparent at the ends), **Running Light** (a loading-style highlight that sweeps along — down for vertical, across for horizontal), **Glow Pulse**, and **Marching Dashes**. Two global-colour-connected colours, thickness, length/height + alignment, rounded ends, spacing, and animation controls (speed, reverse direction, glow size, dash length/gap). Every animation honours `prefers-reduced-motion`.
- **Hero Banner — Multiple Backgrounds overlay.** The Overlay setting gains a **Multiple Backgrounds** option that reuses Beaver Builder's native layered-background control: stack colours, gradients, and images that composite into the hero overlay. Emission is scoped (via the field's preview `enabled` guard) so it only paints in that mode — switching overlay styles never leaves a stray layer.
- **Leagueapps Menu — Mega menu picker + design options.** A new in-builder **Mega Items** picker (search + click "pills") on the module settings chooses which top-level items open as mega panels, each with its own column count — no Appearance → Menus, no CSS classes. Adds **Panel Width** (auto / full menu width / full screen width), **Panel Alignment**, per-item **Columns**, **Mega column-heading** colour / hover / typography / underline, and a **Mega sub-item indent**.
- **Leagueapps Menu — Justify alignment.** A new **Justify (even spacing)** option in the Menu's Alignment control spreads the top-level items evenly across the full width of the menu bar (`justify-content: space-between`).

### Changed
- **Post Loop — manual-list cards moved to the Content tab; Query tab auto-hidden.** For the **Program Card** and **Sponsor Card** (manual lists), the card builder now lives on the **Content** tab (everything content in one place for partners), and the **Query tab is hidden entirely** for those card types since they don't run a query (via the card-layout select's `toggle` → `tabs`). Query-driven cards (News, Staff, Teams, Tournament, etc.) keep the Query tab unchanged.

### Fixed
- **Menu — mega-items selection now persists on reopen.** The mega-items picker stores its value as a plain `id:cols` string instead of JSON, so Beaver's save path (`json_decode_deep`) no longer turns it into an array a text field can't restore. Also removes a stray "Array to string conversion" notice on render.
- **Team Detail — no longer fatals when ACF is inactive.** The Single Team layout's `get_field()` calls are now guarded with `function_exists()` and fall back to `get_post_meta()`, matching every other module. Previously a gen-6 site with ACF deactivated would hit "Call to undefined function get_field()".

## [1.8.0] - 2026-06-21
### Added
- **Leagueapps Menu — bar hover animation, pill item backgrounds, dropdown hover highlight.** Three new options on the in-house `ds-menu` module, all global-colour-connected and off by default (existing instances unchanged):
  - **Hover Animation** (Style → Menu Bar): top-level links can reveal an underline (slide-in, grow-from-centre, or fade-in) or **Raise** / **Grow** the label on hover and for the current page. Underline gets its own colour (blank = the Text Hover colour) and thickness. Desktop-scoped; the mobile overlay is untouched.
  - **Menu Bar Item Background (Pill)** (new Style section): a rounded background behind top-level items on hover and for the current page, with separate hover vs active/current background + text colours, corner radius (999 = full stadium pill), and vertical/horizontal padding. The CTA button item is never given a pill.
  - **Dropdown / Mega Item Hover Background** (Style → Dropdown / Mega): a background highlight (with optional corner radius) behind a dropdown / mega link on hover.
  - **Hover Font Weight** (Style → Menu Bar): top-level links can go heavier (Medium → Black) on hover and for the current page. A hidden bold copy of each label pre-reserves the wider width so the bar never reflows / shifts when the weight changes.
  - The bar hover effects (animation + font weight) **exclude the CTA button** (last item) — a button keeps its own button hover treatment instead of getting an underline / raise / grow / weight change.
  - **Item Horizontal Padding** (Style → Item Size & Spacing): explicit left/right padding *inside* each top-level link, fully independent of the gap between items. **Item Spacing** is now a real flex `column-gap` between items (no longer implemented as link padding), so the two controls no longer fight each other — you can have wide gaps with zero link padding, or vice-versa.
  - **Tidier options UI** — the overloaded "Menu Bar" panel was split into three collapsible sections (**Menu Bar** colours + weight + typography, **Hover Effect** animation, **Item Size & Spacing**) and the pill panel renamed to **Item Background (Pill)**. Nothing removed; the form just reads cleaner.
- **Leagueapps Menu — compact bar items.** Top-level links are now **compact** (their height set by a new **Item Vertical Padding** control, vertically centred in the header) instead of stretching the full header height. The menu *item* still fills the bar so the dropdown keeps dropping cleanly from the bar's bottom edge, but the clickable link and the hover underline now sit tight to the label. Also trimmed the dropdown / submenu panel's own vertical padding (`8px` → `4px`) so the first item no longer has a doubled (panel + item) gap above it.
- **Leagueapps Image Carousel** Beaver Builder module (`ds_carousel_module_enabled`, blueprint 6+, auto-on) — a new in-house module in `modules/ds-carousel/` (no UABB dependency, fully SSH-editable), registered under the "LeagueApps" category. **Style 1 — Stacked Deck**: the active image sits in front and the upcoming images peek behind it (offset + scale + fade) for depth, with an optional offset **frame bracket** around the front card and a per-slide **caption pill** (editorial "LOCKED IN" reference look). Built on the same multi-style scaffold as the other modules (`styles()` registry + per-style `toggle` + `.ds-carousel--<style>` modifier). UX-first, built to the in-house quality bar:
  - **Slides** — a repeater of image + caption + link. A slide with no image falls back to the Theme Setting **Social Card**. The front slide follows its link; clicking a slide behind brings it forward.
  - **Behaviour** — Autoplay (+ interval, pause-on-hover), Loop, Drag/Swipe, and Transition Speed. Autoplay and transitions always respect `prefers-reduced-motion`. Vanilla, idempotent JS that re-inits on `fl-builder.layout-rendered`.
  - **Stack** — Direction (peek right / left / straight behind), Cards Behind (1–4), Horizontal/Vertical Offset, Scale Step, and Rotation Step.
  - **Sizing** — Card Width, Aspect Ratio (portrait / square / landscape presets), Corner Radius.
  - **Frame Bracket** — show/hide + offset, thickness, and (global-colour-aware) colour; the offset flips with a left-peek stack.
  - **Caption** — position (bottom left/center/right), pill background + text colour, radius, and responsive typography.
  - **Navigation** — Arrows + Dots (each toggleable), with an accent colour for the arrow hover and active dot. Nav is layered above the stacked cards so it stays clickable.
  - **Colours / Spacing** — optional section background; 4-side responsive padding + margin (default 0 / flush). All colour pickers are global-colour-connected and default to the site Global Colours.
- **Image Optimization on Upload** (`image_optimization_enabled`, blueprint 6+, auto-on) — a new feature in `features/class-ds-image-optimization.php` that stops oversized, heavy media at the door. Hooks `wp_handle_upload` (which fires for **both** Media Library uploads and sideload / WP-CLI imports), so the moment a JPEG/PNG comes in it's downscaled to a web-friendly **2048px** longest-edge bounding box (aspect preserved, never upscaled) and re-encoded as **WebP** at quality **82** — *before* WordPress generates sub-sizes, so every thumbnail is WebP too. A partner dropping a 12 MB phone photo ends up with a lightweight WebP and the heavy original is removed. Safe by design: only touches `image/jpeg` / `image/png` (and oversized `image/webp`, which it resizes in place) — GIFs (keep animation), SVGs, and every non-image upload pass straight through; it no-ops gracefully if the active image editor can't encode WebP or errors; and an already-small image that *didn't* need resizing is left untouched when the WebP wouldn't be smaller. Tunable via the `ds_image_optimization_max_dim`, `ds_image_optimization_quality`, and `ds_image_optimization_mime_types` filters. Toggleable from **Settings → DS Toolkit → Features**.
- **Leagueapps News — Style 2 (Card Grid).** A uniform grid of news cards (selectable from the News Style dropdown), modeled on the nhbfutbolclub news cards: each card is an image with a category **pill** badge overlaid, then date, title, and a "Read More →" link. Query-driven like Style 1 (reuses the Query tab). Self-contained, fully customizable **Cards** section (Style-2 only): responsive **Columns** + **Gap**, **Image Height**, **Corner Radius**, card background / border colour + width, **pill** background + text, title / date / Read More colours, Read More text, and a hover-lift toggle. Scoped under `.ds-news--style2`; responsive (4-up → 2-up → 1-up).
- **Hero Banner — Ken Burns effect.** New **Ken Burns Effect** toggle on the Background (image + slideshow). When on, the background image(s) slowly zoom; for a slideshow the zoom duration tracks the Slide Interval. Honours `prefers-reduced-motion` (no animation for those visitors). Scoped via a `.ds-hero--kenburns` modifier class.
- **Hero Banner — slideshow navigation.** New **Slide Navigation** control (shows for a 2+ image slideshow): **Progress Lines (cooldown)** — thin bars that fill over the Slide Interval as a countdown to the next slide (the default) — plus **Dots**, **Arrows**, **Lines + Arrows**, and **Dots + Arrows**. All indicators are clickable (jump to slide, restart autoplay); the active indicator and arrow hover use the accent colour. The cooldown fill freezes full for `prefers-reduced-motion` visitors. Driven by `js/frontend.js` (vanilla, re-inits on `fl-builder.layout-rendered`).
- **Org Stats — eyebrow rule options.** The pre-heading ("The Record" line) now has **Eyebrow Rule** (None / Leading line / Both sides) plus **Rule Length** and **Rule Thickness** controls (the rule renders via `::before`/`::after` and tracks the eyebrow colour).
- **Org Stats — Image Cards layout + richer background.** New **Stat Layout** control (Style tab): *Plain figures* (the original bordered grid, default) or **Image Cards** — each stat becomes a photo card with a dark gradient overlay and the figure laid over it (matches the volleyball-cards reference). Adds a per-stat **Card Image** plus card controls (responsive **Card Height**, **Corner Radius**, **Gap**, **Inner Padding**, **Content Position** bottom-left / bottom-center / center, and an **Overlay** colour + top/bottom opacity via `color-mix`). The section **Background** option also gains **Image Size**, **Image Position**, **Image Repeat**, **Image Attachment** (scroll / fixed parallax), and **Image Blur**.
- **News — Social Card image fallback.** A news post with no featured image now falls back to the Theme Setting **Social Card** image instead of a blank tile (applies to the featured card, Style 2 cards, and the `{image}`/`{thumb_url}` custom-card tokens).

### Changed
- **Renamed "Leagueapps News" → "Leagueapps Post Loop"** (module slug `ds-news` → `ds-post-loop`; option `ds_news_module_enabled` → `ds_post_loop_module_enabled`). Existing saved layouts were migrated (node type rewritten in `_fl_builder_data`/`_fl_builder_draft`). Restructured as **Content Type → Layout**: a top-level Content Type selector (News today; Staff / Team / Athletes presets scaffolded via `content_types()`) and a Layout selector beneath it. News layouts: **Featured + Grid**, **Card Grid**, and a universal **Custom Loop Layout** (always available for any content type) that loops the query and renders the editor's own HTML / shortcode once per post (tokens `{title}`/`{permalink}`/`{date}`/`{category}`/`{excerpt}`/`{image}`/`{id}`; shortcodes like `[fl_builder_insert_layout]` resolve against each post), with configurable responsive columns + gap. The Featured + Grid layout's old per-loop-card "Loop Card Layout" (built-in vs custom) option was removed from the Style tab — custom per-post markup now lives in the dedicated Custom Loop Layout. Internal `.ds-news-*` CSS classes and the `style1`/`style2` layout keys are kept for backward-compatibility.
- **All module colour defaults now come from the site Global Colours.** Every in-house module's colour fields default to a `var(--fl-global-*)` reference (dark-background / light-background / white / accent / primary / headings / body / line-color) instead of the reference designs' hardcoded hex, so a freshly dropped module matches the site's brand palette out of the box (still overridable per field, still global-colour-connected). Swept across Hero, CTA, News, Org Stats, and Marquee.
- **All module content defaults are now lorem ipsum / generic placeholders** (headings, eyebrows, buttons, stat labels, marquee items, card text) so new instances don't ship reference-site copy.

### Fixed
- **Image Carousel & Hero — nav arrows jumping on click.** A global theme rule (`button:focus, button:active { position: relative }`) outranked the single-class arrow rule, so clicking an arrow flipped it to `position:relative`, dropping it into flow and shifting the carousel/hero. The `.ds-carousel-nav` / `.ds-hero-nav` rules now re-assert `position:absolute` on `:focus`/`:active`.
- **Menu — full-height nav items (hover/click dead zones + dropdown position).** On desktop, each top-level menu item now fills the full height of the header bar instead of sitting at text height, vertically centred. Previously the strips of the bar above and below the text were dead zones (hover/click did nothing there) and the dropdown anchored to the short item, overlapping up into the bar. Now the entire bar is hoverable/clickable per item and the dropdown drops flush from the bar's bottom edge. Scoped to desktop (above the menu breakpoint) via `flex:1` on the module node, so horizontal alignment, the CTA button height, and the mobile overlay are all untouched.
### Added
- **Leagueapps Org Stats** Beaver Builder module (`ds_orgstats_module_enabled`, blueprint 6+, auto-on) — an in-house "by the numbers" stats band in `modules/ds-orgstats/` (no UABB dependency, fully SSH-editable), registered under the "LeagueApps" module category. Modeled on the nhbfutbolclub "The Record / Proof on the Pitch" section. **Style 1 — Record Band**: a full-bleed dark section over a faded background photo + gradient overlay, a centred eyebrow (with a leading rule) + heading (with an `{a}…{/a}` accent word), then a clean bordered grid of big figures — each an optional **prefix**, a **count-up number**, an optional accent **suffix** (e.g. `+`, `×`, `%`), and an uppercase label. Built on the same multi-style scaffold as ds-hero / ds-cta / ds-news (a `styles()` registry + per-style `toggle` sections in both tabs + a `.ds-orgstats--<style>` modifier class) so more styles can be added later. Options, built to the in-house quality bar:
  - **Stats** — a repeater of figures (prefix / number / suffix / label). A plain whole number (e.g. `75`, thousands separators allowed) **counts up from 0** when scrolled into view; non-numeric text (e.g. "SoCal NPL") renders as-is. The final value is rendered server-side so it's correct with JS off / in full-page screenshots; the count-up resets to 0 and eases up (easeOutCubic) only when motion is allowed.
  - **Header** — show/hide, eyebrow, and a heading (line breaks kept, `{a}` accent word).
  - **Grid** — responsive **Columns** (node-scoped overrides out-specify the static media queries; default 2-up on tablet/mobile), responsive item padding (vertical + horizontal), and a content max width.
  - **Background** — optional background image with an **opacity** control, behind a gradient **Overlay** (colour + top/bottom opacity via `color-mix`, so it works on hex *and* global `var()` colours).
  - **Dividers / Border** — clean grid lines drawn around and between the figures (container draws top/left, items draw right/bottom, so the rule grid stays correct for any column count); style (none/solid/dashed/dotted) + width + colour + opacity.
  - **Motion** — Count-Up toggle + duration (ms, passed to the JS via a CSS custom property); always off for `prefers-reduced-motion` visitors. Vanilla, idempotent JS that re-inits on `fl-builder.layout-rendered`.
  - **Colours** — section background, eyebrow (its leading rule tracks the colour), heading, accent (heading word + prefix/suffix), number, and label — every control a **global-colour-connected** picker; the eyebrow and accent fall back to the global Accent colour when left blank.
  - **Typography** — independent responsive controls for the eyebrow, heading, number, and label.
  - **Spacing** — inner padding (on the content wrap) and outer margin (on the section), both 4-side / responsive, default **0** (flush).

## [1.6.0] - 2026-06-21
### Added
- **Leagueapps News** Beaver Builder module (`ds_news_module_enabled`, blueprint 6+, auto-on) — an in-house news section in `modules/ds-news/` (no UABB dependency, fully SSH-editable), registered under the "LeagueApps" module category. Modeled on the threehl home-dev "OUR NEWS" block. **Style 1 — Featured + Grid**: a header row (a `{a}accent{/a}` heading + a "See all" button) over a CSS grid with one large **featured card** (background image, gradient overlay, badge, title, excerpt, "Read More →") spanning two rows on the left, and a grid of small **news cards** (category eyebrow, uppercase title, date, chevron) on the right. The newest/first post is the featured card; the rest fill the loop. Built on the same multi-style scaffold as ds-hero / ds-cta (a `styles()` registry + per-style `toggle` sections in both tabs + a `.ds-news--<style>` modifier class) so more styles can be added later. Options, built to the in-house quality bar:
  - **Query tab** — fully post-query-driven (no manual entry): **Post Type** (any public type), **Number of Posts**, **Order By** (date / modified / title / menu order / random) + **Order**, **Offset**, a PHP **Date Format**, and an optional **Taxonomy Filter** (taxonomy slug + comma-separated term slugs/IDs). The featured card's image / excerpt / category / date are pulled from the post automatically.
  - **Loop Card Layout** — each looped (non-featured) post renders with the **Built-in card** design OR a **Custom** layout where the editor supplies HTML and/or a shortcode (e.g. a saved BB layout: `[fl_builder_insert_layout id="123"]`). The custom template renders once per post with that post in scope (`setup_postdata`, so post-aware shortcodes resolve) and supports `{title} {permalink} {date} {category} {excerpt} {image} {id}` tokens. The featured card always uses the built-in design.
  - **Header** — show/hide, heading (with `{a}` accent word), and a show/hide **"See all" button** (text + link).
  - **Layout** — responsive **Gap**, **Featured Column Width** (CSS track, e.g. `1.4fr`), responsive **Featured Min Height** and **Card Min Height**, and a **Hover Lift** toggle.
  - **Featured Card** — fallback background, gradient **overlay** colour + top/bottom opacity (via `color-mix` so it works on hex and global `var()` colours alike), badge background/text, title colour, excerpt colour, editable **Read More** text + colour.
  - **Loop Cards** — background, border colour / hover-border colour / width, corner radius, category-eyebrow colour, title colour, date colour, chevron colour (built-in card style).
  - **Header & Section** — section background, heading text + accent colours, and a **Button Style** that **defaults to the global Theme Setting Button** (background/hover/radius/typography), with **Dark** (custom bg/text) and **Heading Accent** fallbacks.
  - **Colours** — every colour control is a **global-colour-connected** picker.
  - **Typography** — independent responsive controls for the heading, featured title, featured excerpt, badge, card title, card category, and card date.
  - **Spacing** — inner padding (on the content wrap) and outer margin (on the section), both 4-side / responsive, default **0** (flush).
  - **Responsive** — node-scoped grid overrides collapse the layout to featured-on-top + 2-up cards at the medium breakpoint, then a single column on mobile (the overrides are emitted node-scoped so they out-specify the desktop base rule).

## [1.5.0] - 2026-06-21
### Added
- **Leagueapps Marquee** Beaver Builder module (`ds_marquee_module_enabled`, blueprint 6+, auto-on) — an in-house scrolling-ticker module in `modules/ds-marquee/` (no UABB dependency, fully SSH-editable), registered under the "LeagueApps" module category. Modeled on the threehl home-dev broadcast ticker. **Style 1 — Scrolling Tape**: a slim full-width bar with a pinned accent **label** (with an optional **pulsing status dot**) on the left and an infinitely scrolling row of **items** separated by a configurable glyph (a diamond by default). Built on the same multi-style scaffold as ds-hero / ds-cta (a `styles()` registry + per-style `toggle` sections + a `.ds-marquee--<style>` modifier class) so more styles can be added. Options, built to the in-house quality bar:
  - **Items** repeater — each item is text with an **optional link** (linked items become hover-coloured anchors; the separator glyph is configurable or can be removed).
  - **Pinned Label** — show/hide, label text, and a show/hide **pulsing dot**; independent label background / text / dot colours and **label typography**.
  - **Motion** — **Scroll Duration** (seconds per loop), **Direction** (right→left or left→right), and **Pause on Hover**. The scroll always stops for visitors who prefer reduced motion (`prefers-reduced-motion`).
  - **Layout** — responsive **Bar Height**, **Item Spacing**, the **Separator** glyph + **Separator Size**, and the label side padding.
  - **Border** — style (none/solid/dashed/dotted), **Border Sides** (bottom / top / top & bottom), width (up to 12px) + colour + opacity (colour falls back to the global Accent when blank).
  - **Colours** — per-context controls (bar background, item text, item hover, separator, label background, label text, status dot), every one a **global-colour-connected** picker; the accent-ish fields (separator, label background, border) fall back to the global **Accent** colour when left blank.
  - **Typography** — independent responsive controls for the items and the label.
  - **Spacing** — outer margin (4-side, responsive), default 0 (flush).
  - **Seamless loop** — PHP renders two identical item groups for a gapless `translateX(-50%)` CSS loop; a small idempotent JS tops the groups up with extra clones when the item set is narrower than the bar (re-running on resize and after a Beaver Builder partial refresh) so no blank gap ever scrolls through.

## [1.4.0] - 2026-06-21
### Added
- **Leagueapps CTA — Style 3 (Bento Grid).** A third CTA style: a bento layout of mixed **image cells** and **text/CTA cells** with per-cell **column & row spans** (CSS grid, `grid-auto-flow:dense`). Cards gain Bento fields (Cell Type image/text, Column Span, Row Span, rich-text Description); text cells render Title + Description + an accent button, image cells render a full-bleed image (clickable, zoom on hover). Header supports a heading (with `{a}` accent) plus a description paragraph. New Style-3-only "Bento" section (row height, text-cell background); columns/gap come from the shared Grid section. Scoped under `.ds-cta--style3`; collapses to 2-up then full-width on smaller screens with **auto-height cells** so text cells are never clipped. Text-cell buttons **default to the global Theme Setting Button** (background/hover/radius/typography), with an Accent fallback. The cell Description uses a textarea (not an `editor`), and the module renders with full preview refresh (`partial_refresh` off) so changing a card's Cell Type re-renders the module correctly in the builder instead of blanking the preview until save.
- **Leagueapps CTA — Style 2 (Bordered Tiles).** A second CTA style (selectable from the CTA Style dropdown), modeled on the nhbfutbolclub "Programs" tiles: rounded cards with a dark border that turns the accent colour on hover, a bottom-to-top gradient, a numbered eyebrow (e.g. "01 / Join the Club"), a big title, and an "Express Interest →" text link (the card gains a **Link Text** field; Style 1 still uses a chevron). Image zooms on hover (toggle). The reference's green line above the eyebrow is intentionally omitted. New per-style "Tile" section (min-height, corner radius, border width + colour + hover colour, image-zoom); Style-1 layout fields (ratio, clip cuts, stagger) moved into a Style-1-only "Card Shape" section, while Grid / Overlay / Colours / Typography / Spacing / Header are shared across both styles. The dynamic CSS branches on the selected style and scopes everything under `.ds-cta--style2`.
- **Hero Banner & CTA spacing controls + compact defaults.** Both modules now expose **Padding** and **Margin** (4-side, responsive) in a Style-tab "Spacing" section, defaulting to **0** so the modules sit flush/compact by default (removed the previously hardcoded section padding). Hero **Content Width** now actually governs the text column (removed the separate hardcoded subtext `max-width` cap that made the control look broken).
- **Button Shape selector** (Theme Setting &rsaquo; Elements &rsaquo; Button, blueprint 6+, LeagueApps only). A radio-card control at the top of the Button section with a **live preview** of each shape rendered in the site's own button colours: **Default** (the theme's rounded button), **Angle** (opposite corners sliced for a slanted look), and **Clip** (all four corners beveled). The choice is stored in the standalone `ds_button_style` option and emitted on the front end via a `wp_head` `<style id="ds-toolkit-button-style">` from `DS_Theme_Setting` itself (not `DS_Global_CSS`, which is an independently-toggled feature). The shape applies to the filled site-button surfaces — standard BB/UABB buttons (`.fl-button`), the nav CTA (`.ds-menu-item.is-button`), the hero primary CTA (`.ds-hero-btn--primary`), the CTA bento button (`.ds-cta-bento-btn`), and the News "See all" button (`.ds-news-seeall`) — via `clip-path`; outline/ghost/text-link buttons are left untouched so their border isn't sliced. Every in-house LeagueApps module's filled button respects the shape by default and can opt OUT with a `ds-no-clip` class (`:not(.ds-no-clip)`). The clip-path definitions are a single source of truth (`DS_Theme_Setting::button_styles()`) shared by the admin preview and the front-end CSS, so what's previewed is exactly what renders. Replaces the old commented-out "ENABLE THIS FOR CLIP Button" block in `global-css.css` with a proper UI toggle. Default is **Default** (no CSS emitted), so existing sites are unchanged until a shape is chosen.

## [1.3.0] - 2026-06-18
### Added
- **Blueprint-generation gating.** Features can now declare a `'min_blueprint'` in the registry. A gated feature only loads, defaults on, and shows a toggle on sites stamped at that generation or higher, read from the new `DS_Toolkit::blueprint_version()` helper (the `ds_blueprint_version` DB option, or a `DS_BLUEPRINT_VERSION` wp-config constant override). The option travels when an install is cloned from the blueprint, so DSLP6 builds inherit it; legacy/unstamped sites (DSLP4/5, ad-hoc) report 0 and never see gated features — no toggle, no auto-enable, the class is never instantiated. The toolkit only ever reads the stamp, never writes it.
- **Disable Comments feature** (`disable_comments_enabled`, blueprint 6+, auto-on). Closes comments and pings site-wide, hides existing comments, strips comment/trackback support from every post type, and cleans the admin (Comments menu, dashboard widget, admin-bar node, discussion-screen redirect). Replaces the standalone Disable Comments plugin on DSLP6 builds; older sites keep their separate plugin and are untouched.
- **General tab + `[ds_copyright]` shortcode** (blueprint 6+). A native General theme-settings tab (shown only on blueprint 6+). First setting is the footer copyright text with a `{year}` token that auto-substitutes the current year, output anywhere via `[ds_copyright]`.
- **Theme Setting page** (blueprint 6+, LeagueApps only). A LeagueApps-only admin surface for **Beaver Builder Global Styles**, registered directly below "Partner Setting" and gated by `DS_Toolkit::is_leagueapps_user()`. It reads and writes the same store BB's own Global Styles panel uses (option `_fl_builder_styles` via `FLBuilderGlobalStyles::get_settings()`/`save_settings()`), so edits here and in BB stay **in sync both ways** with no extra mapping (BB renders the CSS). Mirrors the BB UI: an **Elements** tab (first) and a **Colors** tab. Elements covers **Text / Heading / Link / Button** with the full BB typography control set — Font (family/weight/size+unit/line-height+unit/align), Style & Spacing (letter-spacing/transform/decoration/style/variant) and Text Shadow (color/x/y/blur) — plus **Heading All + H1–H6 sub-tabs** (per-level color + typography) and **Button border** (style/width/color/radius/shadow + border hover color). Colors holds named global colors (Add button) + a variable prefix. All values are written in BB's exact object shapes (`{length,unit}` compounds, `text_shadow{color,horizontal,vertical,blur}`, border `{width,radius,shadow}`) so BB regenerates every `--<prefix>-*` variable. Font dropdowns use BB's full list (system + Google + Typekit via `fl_theme_system_fonts`). Collapsible sections, styled with the toolkit admin design system. No ACF dependency; no theme_mods/color-preset writes.
- **Beaver Builder's own color picker** on every Theme Setting color field (BB's `fl-color-picker.js` widget + `jquery-ui` slider/draggable/sortable + builder CSS bundle). The BB **Global Colors** are surfaced through the picker's named globals path: each shows its **label** (not hex) and selecting one stores a synced **`var(--<prefix>-<slug>)`** reference (change the global color and every field using it updates). Field markup carries the `.fl-field`/`.fl-field-connection` markers BB needs to show globals; the builder-only `FLThemeBuilderFieldConnections._connectField` is stubbed to write the var reference standalone; the global `:root` vars are printed on the page so swatches resolve; `fl-color-picker-alpha-enabled` keeps rgba alpha through reloads; hex is rendered without `#` (BB convention); and `var()` is allowed by the color sanitizer. Falls back to WP's Iris picker if BB isn't active. Active tab is persisted across save→reload (localStorage).
- **General tab** (blueprint 6+): Page Background (color, image, repeat, position, size, attachment), Custom CSS, and Custom JavaScript — written to the BB Theme `theme_mods` (`fl-body-bg-*`, `fl-css-code`, `fl-js-code`) and rendered by the theme, with `FLCustomizer::refresh_css()` on save.
- **Favicon (General tab)** — a Site Icon media picker that writes the core `site_icon` option, so it stays in sync with WordPress **Settings &rsaquo; General &rsaquo; Site Icon** (and the Customizer) and drives the browser-tab favicon. Empty clears it.
- **LeagueApps Menu** Beaver Builder module (`ds_menu_module_enabled`, blueprint 6+, auto-on) — an in-house nav module in `modules/ds-menu/` (no UABB dependency, fully SSH-editable). Renders a chosen WP menu as a horizontal bar with hover dropdowns; top-level items with children can open a **mega panel** whose links flow into a configurable **column count** (module default, overridable per item via a `ds-cols-N` menu CSS class, or `ds-no-mega` for a plain dropdown); collapses to a **full-screen hamburger overlay** with accordion sub-items below a configurable breakpoint. Registered under a "LeagueApps" module category. Options:
  - **Submenu indicator** — none / arrow icon (flips on hover) / custom text, shown next to items that have a submenu.
  - **CTA button** — style the last top-level item as a button so it pops. "Use Global Button Style" = **Yes** (default) makes it fully match the site Button (Theme Setting → Elements → Button: background, hover, border radius, typography). Set it to **No** for custom colors, and even then the **border radius stays in sync with the global Button whenever the radius field is left blank** (so a custom-colored CTA still tracks the site's button rounding); enter a value to override. In the mobile overlay the CTA can be **full width** and has its own background / text / hover colors (default = inverted so it never blends into the overlay).
  - **Hamburger button** — optional label text to the right of the icon (e.g. "Menu"); it **animates into an X** when the overlay opens, **pins to the viewport corner while open** so it never overlaps the items, and exposes background / border color+width / radius / icon-size controls plus full **label typography** (family, weight, size, line-height, letter-spacing, transform). A theme's `<button>` styling is hard-reset (and the open hamburger forced transparent) so it can't leak in — this is the green-pill bug. The mega panel also **flattens to a single column** in the overlay.
  - **Typography** — independent controls for the bar, the desktop submenu/mega labels, and the mobile overlay (separate **menu-label** and **submenu-label** typography). The mobile submenu/mega font size is now controllable; it was previously pinned to the 20px menu-item size because the overlay item rule also matched submenu links.
  - **Smooth mobile accordion** — expanding a submenu / mega in the overlay animates its height (~0.3s) instead of snapping open; closing animates back.
  - **Dividers** — style (solid/dashed/dotted/none) + color + width for both the dropdown/mega submenus and the mobile overlay.
  - **Mobile overlay colors** — separate **menu-item** and **submenu-item** controls: font color, hover/active color, and background (plus the overlay background). Submenu colors fall back to the menu-item color when unset.
  - **Whole-row tap (mobile)** — in the overlay, tapping anywhere on a parent row (not just the +/- icon) opens/closes its submenu; leaf links and the desktop bar still navigate normally.
  - **Desktop dropdown** — configurable **gap** between the menu bar and the dropdown/mega panel (with a transparent hover bridge so it stays open while crossing the gap), **item padding** (vertical + horizontal), and **panel corner radius** (overrides the built-in default).
- **Leagueapps CTA** Beaver Builder module (`ds_cta_module_enabled`, blueprint 6+, auto-on) — an in-house, **multi-style** call-to-action module in `modules/ds-cta/` (same Style-selector pattern as the Hero). **Style 1 — Clip Cards** is the "Explore" angled-corner card grid (modeled on the threehl design): a repeater of cards, each a background image with a dark gradient, an accent eyebrow, a big title, a chevron, an animated top bar, and a hover lift; an optional header row (heading with an `{a}…{/a}` accent word + a right-side label). Registered under the "LeagueApps" module category. Options: **Grid** (responsive columns + gap, card aspect-ratio, optional **stagger** with offset, section background); **Card Clip** (top-left + bottom-right cut sizes, the angled `clip-path`); **Overlay** (colour + top/bottom opacity via `color-mix`, works on hex *and* global colours); **Colours** (accent for eyebrow/chevron/bar, card title, card bg, header text/accent/label — all global-colour aware); **Typography** (header heading, card title, card eyebrow, responsive). Responsive by default (tablet 2-up, mobile 1-up). Adding a new style follows the documented `styles()` + `render_<key>()` + section-toggle + `.ds-cta--<key>` pattern.
- **Leagueapps Hero Banner** Beaver Builder module (`ds_hero_module_enabled`, blueprint 6+, auto-on) — an in-house full-bleed hero in `modules/ds-hero/` (the blueprint "Home Page Style 1" hero, modeled on the nhbfutbolclub design; no UABB dependency, fully SSH-editable). Content: eyebrow, headline (line breaks kept; wrap a word in `{a}…{/a}` to colour it with the accent), subtext, two CTA buttons, and a 3-slot stats/proof row (blank pairs hide). Registered under the "LeagueApps" module category. Options:
  - **Hero Style selector** — a multi-style module by design. A "Hero Style" dropdown (currently **Style 1 — Classic**, default) gates which option sections show, so each future style exposes only its own controls. Adding a style is a clear pattern: add it to `DS_Hero_Module::styles()`, add a `render_<key>()` method (reusing the shared bg/button/stats helpers), add its sections + list them under the selector's `toggle`, and scope any CSS under the auto-printed `.ds-hero--<key>` modifier class.
  - **Background** — Single Image, **Image Slideshow** (cross-fade with a configurable interval; vanilla JS, respects `prefers-reduced-motion`), or **Video** (autoplay/muted/loop MP4 with a poster). Robust to BB returning photo values as id, url, or array.
  - **Overlay** — None / Solid (colour + opacity) / Gradient (two colour stops each with opacity + angle), applied via `color-mix()` so opacity works on hex *and* global `var()` colours. Defaults to the blueprint's dark-green diagonal gradient.
  - **Buttons respect the site Button by default** — "Button Style" defaults to **Match site Button (Theme Setting)**: the primary button inherits the global Button background / hover / typography, and both buttons pick up its corner radius, so a hero CTA matches the rest of the site automatically. Switch to "Accent colour" for the standalone accent style. (Button text colour is forced so the theme's content-link colour can't make it unreadable.)
  - **Layout / Colours / Typography** — responsive min-height, content width, and alignment (left/center per breakpoint); per-element colours (eyebrow, headline, accent word, subtext, stat number/label, all global-colour aware) and responsive typography for the headline, subtext, and eyebrow.
- **Leagueapps Partner Social** Beaver Builder module (`ds_social_module_enabled`, blueprint 6+, auto-on) — an in-house social-icons module in `modules/ds-social/` (no icon-font or UABB dependency; brand marks are inline SVG, fully SSH-editable). URLs come straight from the ACF **Partner Settings** (`partner_fb` / `partner_instagram` / `partner_x` / `partner_youtube` / `partner_linkedin` / `partner_tiktok`): a network with no value is **silently skipped**, and the module renders **nothing on the front end when none are set** (a hint shows only inside the builder). Registered under the "LeagueApps" module category. Options:
  - **General** — open links in new/same tab; **responsive alignment** (left/center/right per breakpoint).
  - **Icons** — icon **size** and **gap** (both responsive), icon **color** + **hover color** (global-color aware via `connections`).
  - **Background tile** — toggle the tile behind each icon on/off; when on, its own **background color**, **hover background**, **padding** (responsive), and **corner radius**. Blank hover fields keep the base color.
  - Fully responsive: size / gap / padding / alignment each get tablet + mobile overrides emitted under BB's global breakpoints.
- **Social Sharing Card** (`ds_social_card_enabled`, blueprint 6+, auto-on). A single default share image, set in **Theme Setting &rsaquo; General &rsaquo; Social Sharing** (media picker storing `ds_social_card_id` / `ds_social_card_url`), that does three things:
  - **Site-wide sharing default.** Synced into Yoast's native default OG image (`wpseo_social.og_default_image[_id]`) so every page without its own image shares the card; Yoast handles og:/twitter: dimensions and fallbacks. Because a **static front page** is treated as a normal page (Yoast auto-derives its image from the first content image, the header logo, ahead of the default), the card is also written as the **front page's own** Yoast OG/Twitter image so "sharing the site" (the home page) shows the card. Without Yoast, the feature outputs the `og:image` / `twitter:image` (+ dimensions + `summary_large_image`) tags itself.
  - **Beaver Builder dynamic field.** Registers a `Site &rsaquo; Social Sharing Card` page-data property (type `photo`, honours a chosen image size) selectable in any module's dynamic/connection picker.
  - **Self-seeding default.** Ships the default image in `assets/img/social-card-default.jpg` and sideloads it into the media library on first run (admin-only, flag-guarded), so a fresh DSLP6 install has the card set with no manual step.
- **Admin Menu Tidy** (`admin_menu_tidy_enabled`, blueprint 6+, auto-on). Declutters wp-admin: relocates Defender, Yoast SEO, and Media Library Organizer under **Tools** (a label move — the page registration is untouched, capabilities preserved, full 4-element submenu entries so no "Undefined array key 3" warning). Hides ACF, Beaver Builder, and Appearance from non-LeagueApps users. Site Kit and WPMU DEV are intentionally left alone because relocating them isn't clean (Site Kit's custom menu vanishes; WPMU DEV's whitelabel-mangled page errors under a new parent).

### Fixed
- **Theme Setting color picker replaced with a clean modern picker (Pickr).** Beaver Builder's pickers don't work on a standalone admin page: the legacy iris picker laid out wrong (the globals list rendered as an absolute overlay covering the spectrum, the popup pinned to the viewport bottom, a stray alpha strip), and BB's polished newer picker is a React control bound to the builder app, not reusable outside it. The page now bundles **Pickr 1.9.1** (`assets/vendor/pickr/`, MIT, self-contained) themed to match: spectrum square + hue + opacity sliders + hex/RGBA input, with the BB **Global Colors** appended as a named list inside the popup. Picking a named global still stores the synced `var(--prefix-slug)` reference (resolved to its hex for display); custom picks store hex/rgba; `sanitize_color()` normalises on save. Verified logged-in with Playwright on both the Elements and Colors tabs (spectrum shows the real colour, 11 named globals selectable, no console errors).
- **Theme Setting no longer reverts global colors to grey.** Global-color *connections* (e.g. the header's "Primary") reference colors by BB `uid`, and `FLBuilderGlobalStyles::save_settings()` assigns a fresh random `uid` to any color missing one. The save rebuilt the colors array without the `uid`, so every save — including a page-background change on the General tab — regenerated all uids and orphaned every connection, which silently fell back to grey. The save now round-trips each color's `uid` (hidden field carried through), only rebuilds the colors array when the repeater was actually submitted, and only overwrites the prefix when posted. This also fixes the related symptom where changing the page background appeared to recolor `.fl-page-content` (its "Base Page Content BG Color" global was being orphaned the same way). Verified end-to-end: changing the page background and saving leaves all 11 global-color uids unchanged and the header's primary green intact.
- **LeagueApps Menu: global / preset colors are now selectable on the module's color fields.** Each color field was missing Beaver Builder's `'connections' => array( 'color' )` declaration — the attribute that wires BB's global-color picker into a module field (UABB sets it on every color field). Without it the picker never exposed the global colors, so they couldn't be selected in the builder. Added it to all 21 color fields, and made the module's dynamic CSS pass a `var(--…)` value through unchanged (the colour helper previously prepended `#`, turning a connected global into an invalid `#var(...)`).
- **Leagueapps Partner Social: module icon now shows in the content panel.** A bare `'icon' => 'social.svg'` is only resolved against Beaver Builder's *own* `img/svg/` bundle (ds-menu's `menu.svg` happens to exist there; `social.svg` does not), so it fell through to an invalid dashicon and rendered blank. Renamed the file to `modules/ds-social/icon.svg` and dropped the `icon` param so BB auto-loads the module's own `icon.svg`.
- **Leagueapps Partner Social: icon color setting now applies.** The dynamic CSS only set `color` on the `<a>` and relied on the icon's `fill: currentColor`. In a dark footer the theme's link-color rules override the `<a>` colour, dragging the icon fill with it, so the Icon Color control appeared to do nothing. It now also writes `fill` directly on the node-scoped `svg` (default + hover), which wins over the theme regardless. Works with both hex and connected global colors.
- **Theme Setting: global / preset colors are now selectable.** Beaver Builder scopes its color-picker swatch sizing — and the reveal of the presets/"Global Colors" area — to the in-builder UI, so on the standalone Theme Setting admin page the swatches rendered at 0×0 inside a collapsed container that was awkward to open: the global colors couldn't be seen or clicked. The page now force-opens that area and re-styles the swatches as a labelled, clickable list. Selecting one writes the synced `var(--<prefix>-<slug>)` reference and updates the field swatch (verified: clicking "Primary" sets `var(--fl-global-primary)` and shows green).

## [1.2.7] - 2026-05-15
### Fixed
- **Auto-updates no longer deactivate the plugin into a long folder name.** The updater (and its `upgrader_source_selection` → `fix_source_dir` filter) was only instantiated under `is_admin()`. WP Engine Smart Plugin Manager, wp-cron auto-updates, and `wp plugin update` all run in CLI/cron context where `is_admin()` is false, so when the updater fell back to GitHub's raw zipball (release JSON cached during the ~10s window before CI attaches `ds-toolkit.zip`) the extracted `owner-repo-hash` folder was never renamed back to `ds-toolkit/`. WordPress then couldn't resolve the `active_plugins` path and silently deactivated the plugin. The updater now also loads under `wp_doing_cron()` and `WP_CLI`, and `fix_source_dir` no longer bails when an upgrader omits `hook_extra['type']`.

### Changed
- **Updater repo pointer updated to `Design-Shop-LeagueApps-Department/ds-toolkit`.** The hardcoded `agabriel1590/ds-toolkit` only worked via GitHub's redirect; the release `zipball_url` already pointed at the new org, lengthening the fallback folder name. Pointing directly at the current org removes that fragility.

## [1.2.6] - 2026-05-15
### Added
- **`[ds_overlay_nav]` and `[ds_overlay_subs]` shortcodes** (contributed by @LouiePacheco, #7). Render a WordPress nav menu as a full-screen overlay: `[ds_overlay_nav menu="..."]` outputs auto-numbered top-level items, and `[ds_overlay_subs]` (same page, after the nav) outputs child-link blocks for items that have a submenu. Off by default; toggle on the Features tab. Markup is intentionally unstyled to pair with theme-side overlay CSS/JS. Maintainer note: the PR added the feature class only, so the registry entry, default key, and Features-tab toggle were wired up on merge.
- **`CONTRIBUTING.md` and a GitHub PR template.** Spell out the full feature-wiring checklist (registry entry + default + toggle) that the #7 PR missed, with an explicit instruction for AI assistants to read it before opening a PR. `main` had no contributor-facing guidance previously.

## [1.2.5] - 2026-05-05
### Fixed
- **UABB post-loop fix re-enabled on affected installs.** 1.2.4 restored the default for `uabb_post_loop_fix_enabled` to `1` and added a Features tab toggle, but `maybe_set_defaults()` only fills missing keys — so any site whose option was rebuilt by the 1.2.2 fatal-recovery path (or that fresh-installed 1.2.2/1.2.3) kept the value at `0` and had to enable the toggle by hand. Added a one-shot migration that flips the value to `1` once for affected installs and records `_dst_migrated_125_uabb_on` so the user can still toggle it off later without it bouncing back.

## [1.2.4] - 2026-05-05
### Added
- **Features tab toggle for the UABB Advanced Posts featured-image loop fix.** The patch was registered as a feature in 1.2.0 but never had a UI row, so it couldn't be inspected or controlled. Now visible alongside the other feature toggles, with a description that explains it works on any post type (Posts, Staff, Events, Teams, etc.) and that the hooks only fire when UABB Advanced Posts is rendering — safe to leave on regardless of whether UABB is installed.

### Changed
- **Default for `uabb_post_loop_fix_enabled` restored to `1`** (was `0` in 1.2.2/1.2.3). Unlike Global CSS / Global JS / MCP toggles, this is a compat patch — it only acts when UABB fires its per-post hooks, so defaulting on doesn't change behavior on sites that don't use UABB. Sites that hit the v1.2.1 fatal and got the option rebuilt from 1.2.2's defaults can now flip it back on from the Features tab without DB editing.

## [1.2.3] - 2026-05-05
### Performance
- **`[child_pages]` shortcode** — capped `posts_per_page` at 50 (was unbounded `-1`) and added a new `limit` shortcode attribute (max 200). Each child renders a Beaver Builder saved layout, so on parent pages with many children the old query could exhaust memory.
- **`[getsubmenu]` shortcode** — capped `posts_per_page` at 100 (was unbounded `-1`); replaced deprecated `get_page_by_title()` (removed-in-WP-6.2 noise) with a `WP_Query` title lookup; switched the children loop to read titles off the post objects instead of re-fetching each via `get_the_title($id)`.
- **Global CSS / Global JS** — static-cache the contents of `includes/defaults/global-css.css` and `global-js.js` per-request so multiple `wp_head`/`wp_footer` calls don't re-read from disk.
- **ACF CSS Vars** — cache the rendered `<style>` block in object cache (group `ds_toolkit`, 1 hour TTL); auto-busts on `acf/save_post` so options-page edits flush immediately.
- **MCP `bb_list_layout_templates`** — capped `posts_per_page` at 200 (was unbounded `-1`); skip post meta/term cache priming since only `ID` and `post_title` are read.
- **MCP `delete_transients`** — also flushes the persistent object cache when one is in use, so transients held in Redis/Memcached actually get cleared (the SQL `DELETE` only ever touched `wp_options`). Response now includes `object_cache_flushed`.
- **University Logo Finder import** — replaced the `meta_query LIKE '%filename%'` lookup with a direct `$wpdb->get_var` query using an anchored trailing match (`%/<filename>`). Avoids the WP_Query → wp_posts JOIN on every "is this logo already imported?" check (one per logo per import batch).
- **Plugin bootstrap** — `DS_MCP_Server` is now loaded lazily on `rest_api_init` instead of being `require_once`'d on every request. Frontend and wp-admin page loads no longer parse the 2.8k-line MCP file. Also deduplicated a redundant `get_option('ds_toolkit_settings')` in `run()`.

### Fixed
- **`[current_year]` shortcode** — uses `wp_date('Y')` instead of `date('Y')` so the year reflects the site's configured timezone instead of the server's.

## [1.2.2] - 2026-05-05
### Fixed
- **Fatal error** "Cannot access offset of type string on string" in `class-ds-toolkit.php` when saving the MCP tab with every checkbox unchecked. The empty POST caused WP to write the option as an empty string; `maybe_set_defaults()` then tried to index into a string and white-screened the site. Now both `maybe_set_defaults()` and `run()` coerce a non-array option back to `array()`, so a corrupted value self-heals on the next request.
- **Toggles wouldn't turn off** on the Features and MCP tabs. Unchecked checkboxes don't POST anything, so the missing key was refilled from defaults on the next load and the toggle silently re-enabled itself. Each toggle now has a hidden `value="0"` input so the off state is explicitly submitted (mirrors the trick already used on Global CSS / Global JS).
- **Saving one tab wiped the others.** `register_setting()` had no sanitize callback, so each form's POST replaced the entire option array. Backported the merge sanitize callback (LA branch `c087a19`) so each tab only updates the keys it owns.

### Changed
- **Fresh-install defaults**: only **LeagueApps Custom Login** and **Hide Beaver Builder Cloud Icon for Non-LeagueApps Users** are on by default. Global CSS, Global JS, ACF CSS Vars, `[getsubmenu]`, `[current_year]`, Forminator `{email_partner}`, `[child_pages]`, the UABB post-loop fix, and every MCP tool group now default to **off**. Existing installs keep their current settings — only newly seeded keys pick up the new defaults.

## [1.2.1] - 2026-05-02
### Fixed
- UABB post loop fix — patch now tracks flag ownership so it only resets `$in_post_grid_loop` if it was the one that set it. Prevents conflict if UABB ships their own fix that sets the flag at the loop level.

## [1.2.0] - 2026-05-02
### Fixed
- UABB Advanced Posts module — all posts showing the same featured image when using a Custom Post Layout with `[fl_builder_insert_layout]`. Beaver Builder's field connection cache was using an identical key for every post in the loop because `FLThemeBuilderFieldConnections::$in_post_grid_loop` was never set. The patch toggles that flag around each post render via the existing `uabb_blog_posts_before_post` / `uabb_blog_posts_after_post` hooks.

## [1.1.0] - 2026-04-08
### Fixed
- `.top-social > div` — added `float: right !important` to right-align the social icon container

## [1.0.1] - 2026-04-04
### Added
- Added header-top zindex for header style 5 permanent fix

## [1.0.0] - 2026-04-04
### Added
- University Logo Finder now shows 40 logos at a time with a **Load More** button — avoids rendering all 365 logos at once
- Acronym / keyword search in Logo Finder — auto-generates initials from every team name (e.g. "AUE" for American University Eagles) and includes a manual map of well-known acronyms (OSU, PSU, MSU, FSU, UNC, KU, etc.); search supports multiple space-separated tokens so "AU American" or "OSU Ohio" both work

## [0.9.15] - 2026-03-28
### Changed
- Disabled `.top-social` flex layout overrides in `global-css.css` — rules commented out to stop interfering with site-specific social icon layouts

## [0.9.14] - 2026-03-28
### Added
- CSS custom properties (`--dst-*`) system in `global-css.css` — all hardcoded values (heights, grid gaps, z-indexes, border radius, sticky logo dimensions, etc.) are now CSS variables, letting site CSS override any value without touching the plugin file
- **CSS Variable Overrides** field on the Global CSS tab — CSS entered here is stored in `wp_options` and injected as a second `<style>` block after the plugin CSS, so overrides survive every plugin update
### Changed
- Global CSS is now fully plugin-managed — the admin textarea is replaced with a utility class reference grouped by category; full CSS source shown read-only at the bottom
- Global JS is now fully plugin-managed — the CodeMirror editor is replaced with a feature documentation page (Sticky Header, Clickable Columns, Equal Heights, Button Normaliser); full JS source shown read-only at the bottom
- Both `class-ds-global-css.php` and `class-ds-global-js.php` now always read their respective plugin files at runtime — changes to plugin files take effect on next page load with no admin action needed

## [0.9.13] - 2026-03-28
### Added
- `bulk_create_posts` and `bulk_update_posts` MCP tools — accept an array of post objects in a single call, reducing context usage for CSV import workflows
- `DS_TOOLKIT_FORCE_BETA` constant — allows beta channel on WP Engine / production environments when explicitly needed
### Changed
- Beta update channel is now fully automatic — no wp-config.php constants needed. Local environments (`.local`, `localhost`, `127.x`, `192.168.x`, or non-production `WP_ENVIRONMENT_TYPE`) receive beta updates automatically; live/WP Engine sites receive stable only
- Global CSS tab replaced with a utility class reference — lists all available classes with descriptions grouped by category; full CSS source shown read-only at the bottom
- Updater reverted to 12-hour cache — clicking "Check for Updates" clears cache and fetches from GitHub immediately
- Available Tools sections on MCP tab are now collapsible accordions, collapsed by default
### Fixed
- `thumbnail_id` support added to `create_post` and `update_post` MCP tools
- PHP warning "Undefined array key tag_name" in updater when old cache format was present

## [0.9.13-beta.5] - 2026-03-28
### Changed
- Beta update channel is now fully automatic — no wp-config.php constants needed. Local environments (`.local`, `localhost`, `127.x`, `192.168.x`, or `WP_ENVIRONMENT_TYPE` set to non-production) receive beta updates automatically; live/WP Engine sites receive stable only

## [0.9.13-beta.4] - 2026-03-28
### Added
- `DS_TOOLKIT_FORCE_BETA` constant — allows beta update channel on WP Engine / production environments. Add both `define( 'DS_TOOLKIT_UPDATE_CHANNEL', 'beta' )` and `define( 'DS_TOOLKIT_FORCE_BETA', true )` to wp-config.php to opt a live site into beta updates (e.g. dslaunchpad4 staging)

## [0.9.13-beta.3] - 2026-03-28
### Changed
- Updater reverted to 12-hour cache — clicking "Check for Updates" clears the cache and fetches from GitHub immediately; no background polling on every page load

## [0.9.13-beta.2] - 2026-03-28
### Changed
- Global CSS tab replaced with a utility class reference — lists all available classes with descriptions grouped by category; full CSS source shown read-only at the bottom; CSS is now managed directly in `includes/defaults/global-css.css`

## [0.9.13-beta.1] - 2026-03-28
### Added
- bump the css class height-avatar under global css to 350

## [0.9.12] - 2026-03-28
### Fixed
- Beta channel now automatically disabled on production environments (`WP_ENVIRONMENT_TYPE=production`) — pushing a local wp-config.php to WP Engine no longer accidentally activates beta updates
- Beta version comparison no longer offers same-base beta as an upgrade over its stable release

## [0.9.11] - 2026-03-28
### Added
- `bulk_create_posts` MCP tool — create multiple posts/pages/CPT entries in one call; ideal for CSV imports
- `bulk_update_posts` MCP tool — update multiple posts in one call
### Changed
- Plugin updater re-checks GitHub every 60 seconds automatically — no manual click required
### Fixed
- Updater "Undefined array key tag_name" warning from stale ETag-format transient

## [0.9.11-beta.3] - 2026-03-28
### Fixed
- Updater no longer throws "Undefined array key tag_name" warning — discards old ETag-format transient left over from previous updater version

## [0.9.11-beta.2] - 2026-03-27
### Changed
- Plugin updater now re-checks GitHub every 60 seconds automatically — new releases appear within one minute with no manual "Check for Updates" click required

## [0.9.11-beta.1] - 2026-03-27
### Added
- `bulk_create_posts` MCP tool — create multiple posts/pages/CPT entries in one call (ideal for CSV imports); returns per-item results with IDs and errors
- `bulk_update_posts` MCP tool — update multiple posts in one call; each item needs an id plus the fields to change

## [0.9.10] - 2026-03-27
### Added
- `list_media`, `get_media` MCP tools — search and inspect Media Library attachments (title, URL, MIME type, dimensions, all registered image sizes)
- `thumbnail_id` support in `create_post` and `update_post` — set or remove the featured image
- `thumbnail_id` returned in `get_post` and `list_posts` responses
- Available Tools accordion redesigned — collapsed by default, styled card-row headers with chevron

## [0.9.10-beta.8] - 2026-03-27
### Changed
- Available Tools accordion redesigned — sections are now styled card-row headers (white background, border, chevron arrow) and collapsed by default; click to expand

## [0.9.10-beta.7] - 2026-03-27
### Added
- `list_media`, `get_media` MCP tools — search and inspect Media Library attachments (title, URL, MIME type, dimensions, all registered image sizes)
- `thumbnail_id` support in `create_post` and `update_post` — pass a Media Library attachment ID to set the featured image, or 0 to remove it
- `thumbnail_id` returned in `get_post` and `list_posts` responses

## [0.9.10-beta.6] - 2026-03-27
### Added
- Available Tools sections are now collapsible — click any section title to expand/collapse, keeping the MCP page compact

## [0.9.10-beta.5] - 2026-03-27
### Fixed
- OS radio buttons in MCP config generator rendered as stretched ovals — excluded radio/checkbox inputs from the `.dst-field-inline` width rule

## [0.9.10-beta.4] - 2026-03-27
### Fixed
- Update badge now detects new releases instantly on every admin page load using GitHub's ETag conditional requests — `304 Not Modified` responses are free (don't count against rate limits) so no polling cost when nothing has changed; a `200` response means a new release is available and the badge appears immediately

## [0.9.10-beta.3] - 2026-03-27
### Added
- OS toggle in config generator (Mac/Linux vs Windows) — Windows generates `npx.cmd` as the command and shows the correct config file path (`%APPDATA%\Claude\claude_desktop_config.json`)
- Setup Instructions step 2 now calls out that Windows users must run `npm install -g mcp-remote` before connecting

## [0.9.10-beta.2] - 2026-03-27
### Fixed
- Plugin update badge and nag now appear automatically on the Plugins page without requiring a manual "Check for Updates" click — hooks `site_transient_update_plugins` (read filter) so WP-Cron is no longer required
### Changed
- Extracted version comparison into `is_newer_version()` private method — eliminates duplication between write and read filter paths

## [0.9.10-beta.1] - 2026-03-27
### Added
- Node.js install requirement added to MCP Setup Instructions (step 1) with link to nodejs.org/en/download
- Generated Claude config now uses site-specific server key `ds-toolkit-{site-slug}` (e.g. `ds-toolkit-my-site`) instead of the generic `ds-toolkit` — prevents conflicts when managing multiple sites

## [0.9.9.2] - 2026-03-26
### Added
- `list_menus`, `get_menu`, `set_menu_items`, `assign_menu_to_location` MCP tools — full menu management
- `flush_rewrite_rules`, `flush_cache`, `delete_transients`, `search_replace` MCP tools — maintenance operations
- `get_option`, `update_option` MCP tools — read/write wp_options (leagueapps-gated)
- `list_users`, `get_user`, `regenerate_thumbnails` MCP tools — user lookup and media
- `create_post`/`update_post` now accept `post_parent`, `slug`, `menu_order`, `page_template`, `post_author`, `comment_status`
- `get_post`/`list_posts` return `slug`, `post_parent`, `menu_order`; `list_posts` accepts `post_parent`, `orderby`, `order` filters
- Four new MCP access-control groups: Menus, Maintenance, Options, Users & Media
### Fixed
- Beta updater now correctly detects beta.N → beta.N+1 upgrades

## [0.9.9.2-beta.4] - 2026-03-26
### Fixed
- Beta updater now correctly detects beta.N → beta.N+1 upgrades (same base version, higher beta number) — PHP's `version_compare` is unreliable for this case

## [0.9.9.2-beta.3] - 2026-03-26
### Added
- `list_menus`, `get_menu`, `set_menu_items`, `assign_menu_to_location` MCP tools — full menu management (list, inspect, rebuild structure, assign to location)
- `flush_rewrite_rules`, `flush_cache`, `delete_transients`, `search_replace` MCP tools — maintenance operations; `search_replace` requires @leagueapps.com + `confirm: true`
- `get_option`, `update_option` MCP tools — read/write wp_options; restricted to @leagueapps.com
- `list_users`, `get_user` MCP tools — user lookup with role/search filters
- `regenerate_thumbnails` MCP tool — regenerate image sizes for Media Library attachments
- Four new MCP access-control groups: **Menus**, **Maintenance**, **Options**, **Users & Media** (all enabled by default)
### Changed
- `create_post`, `update_post` — now accept `post_parent`, `slug`, `menu_order`, `page_template`, `post_author`, `comment_status`
- `get_post` — now returns `slug`, `post_parent`, `menu_order`, `page_template`, `comment_status`, `author_id`
- `list_posts` — now returns `slug`, `post_parent`, `menu_order`; accepts `post_parent`, `orderby`, `order` filters

## [0.9.9.2-beta.2] - 2026-03-26
### Added
- `get_partner_settings` MCP tool — read all ACF Partner Settings (logo, email, phone, address, Facebook, Instagram, X, YouTube, LinkedIn, TikTok, LeagueApps)
- `update_partner_settings` MCP tool — update any partner fields by name; URL fields sanitized, logo accepts Media Library attachment ID

## [0.9.9.2-beta.1] - 2026-03-26
### Changed
- Updated MCP example prompts to showcase current feature set — content editing, taxonomy terms, BB layout switching, global colors, CSS editing, ACF field groups, ACF post types, and settings

## [0.9.9.1] - 2026-03-26
### Fixed
- WordPress "View version details" changelog tab now shows the full CHANGELOG.md history instead of only the latest GitHub release body

## [0.9.9] - 2026-03-26
### Added
- `DS_TOOLKIT_ADMIN_DOMAIN` constant — single place to configure the email domain gate; overridable via `wp-config.php`
- `bb_list_layout_templates` / `bb_apply_layout_template` MCP tools — switch Header Main, Footer Main or the front page to any DS Launchpad layout template
- ACF Field Group MCP tools: `acf_list_field_groups`, `acf_get_field_group`, `acf_create_field_group`, `acf_update_field_group`, `acf_delete_field_group`
- ACF Options Page MCP tools: `acf_list_options_pages`, `acf_create_options_page`, `acf_delete_options_page` (ACF Pro 6.2+)
- ACF Post Type & Taxonomy MCP tools: full CRUD via ACF Pro API
- LeagueApps email gate on all destructive/schema MCP tools

### Fixed
- `$is_beta` undefined variable in updater — beta-vs-stable comparison logic was silently never executing
- Extracted `leagueapps_gate()` helper — eliminates duplicated auth check blocks across toolkit settings, BB colors, and ACF schema tools

## [0.9.9-beta.4] - 2026-03-26
### Added
- `bb_list_layout_templates` MCP tool — list available DS Launchpad header/footer/home templates (Header Style 1–5, Footer Style 1–3, Home Page Layout 1–6)
- `bb_apply_layout_template` MCP tool — replace "Header Main" or "Footer Main" Themer layouts, or the site front page, with a DS Launchpad template; requires `confirm: true` as a destructive-action safeguard

## [0.9.9-beta.3] - 2026-03-26
### Added
- `acf_list_field_groups`, `acf_get_field_group`, `acf_create_field_group`, `acf_update_field_group`, `acf_delete_field_group` MCP tools — full CRUD for ACF Pro field groups (create with fields inline)
- `acf_list_options_pages`, `acf_create_options_page`, `acf_delete_options_page` MCP tools — manage ACF Pro options pages (requires ACF Pro 6.2+)

## [0.9.9-beta.2] - 2026-03-26
### Added
- `acf_list_post_types`, `acf_create_post_type`, `acf_update_post_type`, `acf_delete_post_type` MCP tools — full CRUD for ACF Pro post types
- `acf_list_taxonomies`, `acf_create_taxonomy`, `acf_update_taxonomy`, `acf_delete_taxonomy` MCP tools — full CRUD for ACF Pro taxonomies
- New **ACF Schema** toggle in MCP access controls (marked destructive, @leagueapps.com only)
### Security
- All destructive/schema tools (ACF Schema, BB colors, Toolkit Settings) now require `@leagueapps.com` email in addition to `manage_options`

## [0.9.9-beta.1] - 2026-03-26
### Added
- `get_bb_global_colors` MCP tool — read all Beaver Builder Global Style colors as a label → hex map
- `update_bb_global_colors` MCP tool — update named BB colors by label, flushes BB CSS cache automatically
- New **Beaver Builder** toggle in MCP access controls

## [0.9.8] - 2026-03-26
### Added
- `set_post_terms` MCP tool — assign or replace taxonomy terms on any post without editing content
- `terms` parameter on `create_post` and `update_post` — assign taxonomy terms in the same call as creating/updating a post
- `get_post` now returns current assigned terms grouped by taxonomy

## [0.9.7] - 2026-03-26
### Added
- Beta update channel — set `define( 'DS_TOOLKIT_UPDATE_CHANNEL', 'beta' )` in `wp-config.php` to receive pre-releases
- MCP per-group access controls — enable/disable Claude's access to Posts & Pages, CPTs, Taxonomies, ACF Fields, and Toolkit Settings
- New MCP tools: `list_post_types`, `list_taxonomies`, `list_terms`, `get_term`, `create_term`, `update_term`, `delete_term`, `get_post_fields`, `update_post_fields`
- ACF-aware field tools — uses `get_fields()` / `update_field()` when ACF active, falls back to `get_post_meta()`
### Changed
- All 365 university team logos converted from PNG to WebP (60% smaller)
### Fixed
- MCP config generator outputs correct `mcp-remote` stdio format for Claude Desktop
- MCP tab detects `WP_ENVIRONMENT_TYPE=local` and switches to `http://` URL for LocalWP
- Add `--allow-http` flag automatically when MCP URL is non-HTTPS
- "Check for Updates (beta channel)" button now correctly clears beta release cache and forces immediate update check

## [0.9.7-beta.1] - 2026-03-26
### Fixed
- "Check for Updates (beta channel)" button now correctly clears the beta release cache
- Force synchronous `wp_update_plugins()` before redirect so update appears immediately on plugins.php

## [0.9.6-beta.1] - 2026-03-26
### Changed
- Convert all 365 university team logos from PNG to WebP (60% size reduction, 16.4MB → 6.6MB)

## [0.9.5-beta.1] - 2026-03-25
### Added
- Beta update channel — set `define( 'DS_TOOLKIT_UPDATE_CHANNEL', 'beta' )` in `wp-config.php` to receive pre-releases
- "Check for Updates (beta channel)" label shown in plugin action links when on beta channel
- Separate transient cache per channel (`ds_toolkit_latest_release` vs `ds_toolkit_latest_release_beta`)

## [0.9.4] - 2026-03-24
### Added
- MCP per-group access controls — enable/disable Claude's access to Posts & Pages, CPTs, Taxonomies, ACF Fields, and Toolkit Settings independently from the MCP tab
- New MCP tools: `list_post_types`, `list_taxonomies`, `list_terms`, `get_term`, `create_term`, `update_term`, `delete_term`, `get_post_fields`, `update_post_fields`
- ACF-aware field tools — uses `get_fields()` / `update_field()` when ACF is active, falls back to `get_post_meta()`

## [0.9.3] - 2026-03-23
### Fixed
- Add `--allow-http` flag to mcp-remote args when MCP URL is `http://` (required for LocalWP environments)

## [0.9.2] - 2026-03-23
### Fixed
- MCP tab now detects `WP_ENVIRONMENT_TYPE=local` and switches URL to `http://` to avoid LocalWP SSL certificate issues with Node.js

## [0.9.1] - 2026-03-22
### Fixed
- Claude Desktop config generator now outputs correct `command/args` format using `mcp-remote` stdio proxy instead of unsupported `type: http` format

## [0.9.0] - 2026-03-22
### Added
- DS Toolkit MCP server — exposes WordPress as a self-contained MCP endpoint at `/wp-json/ds-toolkit/v1/mcp`
- MCP tab in admin settings with setup instructions, config generator, and available tools reference
- MCP tools: `list_posts`, `get_post`, `create_post`, `update_post`, `delete_post`
- Authentication via WordPress Application Passwords (WP 5.6+)

## [0.8.2] - 2026-03-15
### Changed
- Restrict DS Toolkit admin menu to `@leagueapps.com` email addresses only

## [0.8.1] - 2026-03-14
### Added
- `[child_pages]` shortcode — renders child pages as cards with configurable columns (desktop/tablet/mobile)

## [0.8.0] - 2026-03-10
### Added
- Global CSS tab — inject custom CSS sitewide with CodeMirror editor
- Global JS tab — inject custom JavaScript sitewide with CodeMirror editor

## [0.7.2] - 2026-03-05
### Changed
- Merged University Team Logo Finder into DS Toolkit as a dedicated tab (removed as standalone plugin)

## [0.7.1] - 2026-03-04
### Added
- All 365 university team logos
### Fixed
- Logo finder UI improvements

## [0.7.0] - 2026-03-03
### Added
- University Team Logo Finder tab — browse and import team logos into WP Media Library

## [0.6.6] - 2026-02-28
### Fixed
- `[getsubmenu]` shortcode — match original implementation behavior

## [0.6.5] - 2026-02-27
### Added
- `[getsubmenu]` shortcode — render submenus by location
- `[current_year]` shortcode
- Forminator Email Partner variable support

## [0.6.2] - 2026-02-20
### Fixed
- Feature defaults for existing installs (options not overwritten on update)

## [0.6.1] - 2026-02-18
### Added
- ACF Theme Options support in CSS Variables feature

## [0.6.0] - 2026-02-15
### Added
- Hide Beaver Builder Assistant feature

## [0.5.9] - 2026-02-10
### Changed
- Refactored to WordPress plugin standards and scalable class structure

## [0.5.8] - 2026-02-08
### Fixed
- Folder rename for fresh installs via Upload Plugin

## [0.5.7] - 2026-02-06
### Fixed
- Login logo only shown when Custom Login Branding is enabled

## [0.5.6] - 2026-02-04
### Fixed
- Updater folder detection and source renaming

## [0.5.5] - 2026-02-02
### Added
- Custom login logo picker via Media Library

## [0.5.4] - 2026-01-30
### Fixed
- Plugin folder naming via GitHub Actions zip

## [0.5.3] - 2026-01-28
### Changed
- Redesigned settings page UI

## [0.5.2] - 2026-01-26
### Added
- "Check for Updates" link on plugins page

## [0.5.1] - 2026-01-24
### Changed
- Moved DS Toolkit menu under Settings

## [0.4.2] - 2026-01-20
### Changed
- Enable login branding by default on activation

## [0.4.1] - 2026-01-18
### Changed
- Replaced PUC library with native WordPress updater (no external dependency)

## [0.4.0] - 2026-01-15
### Changed
- Stable release — removed auto-updater temporarily

## [0.2.1] - 2025-12-10
### Fixed
- Clean up `shop_name` key on uninstall

## [0.2.0] - 2025-12-05
### Added
- Login branding toggle in admin settings
- Custom login logo support
