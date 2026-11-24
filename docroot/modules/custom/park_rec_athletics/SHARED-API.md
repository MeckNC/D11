# Park and Rec Athletics: shared API (park_rec_athletics 1.2.0)

`park_rec_athletics` is the shared base module. Since 1.2.0 its two
submodules ship in the same folder: `modules/league_schedule` and
`modules/tournament_bracket`. Both depend on it, and so should any new
athletics module. Declare it in your `.info.yml`:

```yaml
dependencies:
  - drupal:taxonomy
  - park_rec_athletics:park_rec_athletics
```

It requires Drupal ^10.3 || ^11 and depends on taxonomy, options, datetime and user.

## What the base module owns

| Piece | Name |
|---|---|
| Settings page | **Park and Rec Athletics Settings**, `/admin/config/park-rec-athletics`, route `park_rec_athletics.settings` |
| Permission | `administer park and rec athletics` ("Administer Park and Rec athletics"). Lets someone manage terms in the 5 vocabularies and use the settings page. |
| Config | `park_rec_athletics.settings`: `current_season`, a pr_season term ID (0 = none), the default season on new records; `default_game_length` (minutes, 60); `sport_game_lengths` (minutes keyed by sport term ID). |
| Admin menu | **Athletics** (`/admin/athletics`, route `park_rec_athletics.athletics`) and **Schedules & results** (`/admin/athletics/schedules-results`, route `park_rec_athletics.schedules_results`). The submodules add My Leagues and Tournaments under Athletics. |
| Role | `parks_rec_scorekeeper` ("Parks & Rec scorekeeper"), the one shared role. The base module ships it in config/optional with only `view the administration theme`, plus `access toolbar` / `access navigation` when those modules are on. **Each feature module grants its own permissions to the role in `hook_modules_installed()`.** See `tournament_bracket_modules_installed()` for an example. Drupal removes a module's permissions from the role when that module is uninstalled; the role stays. |
| Access table | `parks_rec_scorekeeper_access` (uid, all_access, sports JSON term IDs, age_groups JSON term IDs, changed, changed_by). Rows are deleted when the user is deleted. |

## Services

### `park_rec_athletics.lists` (`Drupal\park_rec_athletics\AthleticsLists`)

Constants: `SPORT = 'pr_sport'`, `AGE_GROUP = 'pr_age_group'`, `SEASON = 'pr_season'`, `FACILITY = 'pr_facility'`, `REGION = 'pr_region'`, `REGION_FIELD = 'field_pr_region'`, `SPORT_FIELD = 'field_pr_sport'`, `VOCABULARIES`, `DEFAULT_GAME_LENGTH` (60), `MIN_GAME_LENGTH` (5), `MAX_GAME_LENGTH` (720).

```php
options(string $vid, array $keep = [], ?int $parent = NULL): array   // [tid => label]. Published terms, plus $keep terms marked "(retired)".
courts(int $facilityTid, array $keep = []): array                    // [tid => label] of the facility's child terms.
term(int $tid): ?TermInterface
label(int $tid): string                                              // Name, including for retired terms ('' if missing).
loadTerms(array $tids): array
address(int $tid): string                                            // Facility address; a court inherits its facility's.
facilityOf(int $tid): int                                            // The facility (top-level term) of a court, or the facility itself.
regionOf(int $tid): int                                              // Region term ID of a facility or court (0 when none).
regionsFor(array $courtTids): array                                  // [region tid => name] for a set of courts or facilities.
sportDefaults(int $tid): array    // standings_style ('games_back'|'points'), ties_allowed (bool), tiebreak, score_label ("Points" if empty), game_length
static validGameLength(int $minutes): bool                           // 5 to 720.
sportGameLengths(): array                                            // [sport tid => minutes], only sports with their own length.
defaultGameLength(): int                                             // Site default, 60 when not set.
gameLength(int $sportTid): int                                       // The sport's length, else the site default, else 60.
seasonDates(int $tid): array      // ['start' => 'Y-m-d'|'', 'end' => 'Y-m-d'|'']
sportsOfAgeGroup(int $tid): array                                    // Sport tids an age group belongs to (empty: every sport).
ageGroupFitsSport(int $ageTid, int $sportTid): bool                  // Age groups with no sport fit every sport.
ageGroupOptions(int $sportTid, array $keep = []): array              // Age group choices for one sport.
ageGroupsBySport(): array                                            // Age groups grouped under their sports (settings overview).
usage(string $vid, array $tids): array   // [tid => count], summed over hook_park_rec_athletics_term_usage()
resetCache(): void
```

**`$keep` is per list.** Any `$keep` term that is not found at the requested
level is still added to the result (so a retired or moved term stays visible
on the record that uses it). Pass only the terms that belong in *that* list:
facility IDs to `options(FACILITY, …)`, and only one facility's courts to
`courts($facilityTid, …)`. Passing every saved court to every call lists courts
as facilities and repeats them under each facility (league_schedule 1.0.1 bug,
fixed in 1.0.2 by grouping saved courts by their parent term first).

### `park_rec_athletics.scorekeeper_access` (`Drupal\park_rec_athletics\ScorekeeperAccess`)

Constants: `TABLE = 'parks_rec_scorekeeper_access'`, `ROLE = 'parks_rec_scorekeeper'`.

```php
limits(int $uid): array   // all (bool), sports (int[]), age_groups (int[]), changed, changed_by, exists
setLimits(int $uid, bool $all, array $sportTids, array $ageGroupTids, int $changedBy, int $time): void
deleteLimits(int $uid): void
allLimits(): array        // [uid => limits]
static limitsAllow(array $limits, int $sportTid, int $ageGroupTid): bool   // An empty list means "any".
allowsScope(int $uid, int $sportTid, int $ageGroupTid): bool
termUsage(array $tids): array
```

The limits are generic: a scorekeeper allowed "Basketball + Adult Men's B" can score any module's records with that sport and age group.
Each module still checks its own permission, for example `manage tournament scores`, as well as `allowsScope()`.
There are two edit forms for the same limits: the **Scorekeeper access** tab at `/user/{uid}/scorekeeper-access` (route `tournament_bracket.user_access`, needs `administer tournaments`) and **Scorekeeper limits** at `/admin/content/leagues/scorekeepers/{user}` (route `league_schedule.scorekeeper_edit`, needs `administer leagues`).

### Seeding from standings: `tournament_bracket.storage` (`Drupal\tournament_bracket\TournamentStorage`)

```php
public function seedFromStandings(int $id, array $standings, string $source = ''): void
// throws \Drupal\tournament_bracket\SeedingException

\Drupal::service('tournament_bracket.storage')->seedFromStandings($tournamentId, [
  ['name' => 'Hashira', 'record' => '9-1'],     // best first; a plain string name also works
  ['name' => 'Greenlight', 'record' => '8-2'],
], "Fall 2026 Men's B league");
```

- It is admin only: the current user needs `administer tournaments`.
- It accepts 2 to 32 unique teams.
- It is refused once any game has a score or forfeit.
- It keeps the dates, times and courts already set on games.
- Each seed is logged as "Seeded from standings".
- There is no UI for it. A league module adds its own button.
- Alter hook: `hook_tournament_bracket_seed_order_alter(array &$rows, array $context)`. `$context` has `tournament` and `source`.

## Vocabularies (shipped in config/optional; kept on uninstall)

| Vocabulary | Label | Fields | Notes |
|---|---|---|---|
| `pr_sport` | Athletics sports | `field_pr_standings_style` (list: `games_back` Games back / `points` Points), `field_pr_ties_allowed` (boolean), `field_pr_tiebreak` (list: `head_to_head`, `point_differential`, `points_allowed`, `points_scored`, `coin_flip`), `field_pr_score_label` (text, 32) | Starter terms: Basketball, Flag football, Soccer (points, ties, Goals), Softball (Runs), Volleyball (Sets) |
| `pr_age_group` | Athletics age groups | `field_pr_sport` (term reference to pr_sport, more than one allowed; added in 1.1.1) | Starter terms: 8U, 10U, 12U, Adult Men's B, Adult Co-ed. An age group with no sport works with every sport. |
| `pr_season` | Athletics seasons | `field_pr_start_date`, `field_pr_end_date` (date only, optional) | |
| `pr_facility` | Athletics facilities | `field_pr_address` (plain text, 255; used for Google Maps), `field_pr_region` (term reference to pr_region; added in 1.1.0) | Top-level terms are facilities. **Courts and fields are child terms of their facility.** Leagues get their region from their facility. |
| `pr_region` | Athletics regions | – | Added in 1.1.0. Starts empty. |

Rules:
- Store term IDs in your own tables, as int columns (tournament_bracket uses `sport_tid`, `age_group_tid`, `season_tid`, `facility_tid` and `court_tid`).
- **Retire, don't delete.** Unpublished terms drop out of `options()` for new choices. They still show, marked "(retired)", when passed in `$keep`, and `label()` still returns them.
- **Delete protection.** Implement `hook_park_rec_athletics_term_usage(string $vid, array $tids): array` and return `[tid => count]`. Deleting a used term is then forbidden, and so is deleting a facility whose courts are used, or a vocabulary with used terms. The term form shows "In use by N".
- **Public term pages.** Published terms are viewable at `/taxonomy/term/{tid}` by anyone with `access content`, which helps site search. Facility pages add a "Get directions" Google Maps link and a list of their courts. A court page links to its facility. When the Path module is on, the term forms get the URL alias widget.
- **Cache.** Add `taxonomy_term:{tid}` tags to anything that renders a term label or address. Note that tournament_bracket invalidates its `tournament_bracket_list` tag when a pr_* term changes.
- **Removal.** Uninstalling `park_rec_athletics` removes the access table and the state flag. The vocabularies, fields, terms and role are left in place: they have no enforced dependency, so data is never lost. Reinstalling skips config that already exists and does not re-add starter terms to vocabularies that already have terms.

## Hooks

Both are documented in `park_rec_athletics.api.php`.

- `hook_park_rec_athletics_term_usage(string $vid, array $tids): array`: return `[tid => count]` so used terms can't be deleted.
- `hook_park_rec_athletics_day_games(string $date, AccountInterface $account): array`: add the games a person can score on a day to **Schedules & results**. Each item has `sort`, `kind` ('league' or 'tournament'), `title`, `meta`, optional `link` and `link_title`, and `form` (the module's own score form).
