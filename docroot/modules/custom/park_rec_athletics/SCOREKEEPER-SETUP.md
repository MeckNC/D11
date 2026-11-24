# How to set up scorekeepers

Scorekeepers can enter and correct scores, and change game date, time and
court, only in the sports and age groups you allow. They can't edit
leagues, tournaments, teams or seeds, change settings, or use Layout
Builder. One role and one set of limits covers both leagues and
tournaments.

## 1. Give the person the role (one time)

1. Go to **People** (`/admin/people`) and edit the person's account.
2. Under **Roles**, check **Parks & Rec scorekeeper**, then **Save**.

The role includes: Manage league scores, Edit league game date, time and
court, View league change log, Manage tournament scores, Edit tournament
game date, time and court, View tournament change log, and the admin theme
and menu. To let scorekeepers enter scores only, take the two "Edit … game
date, time and court" permissions out of the role.

> Don't give scorekeepers **Administer leagues** or **Administer
> tournaments**. Those permissions are for Park and Rec staff who set up
> leagues and tournaments.

## 2. Set what they can score

You can do this from either of two places. Both save the same limits.

**From leagues:** go to **Athletics → My Leagues** and select
**Scorekeepers (leagues and tournaments)**
(`/admin/content/leagues/scorekeepers`). Select **Edit limits** next to the person.
On **Scorekeeper limits**, check **Can score every sport and age group**,
or check the **Sports** and **Age groups** they can score. Select **Save
limits**.

**From the person's account:** open the account and select the
**Scorekeeper access** tab (`/user/{id}/scorekeeper-access`). Under
"{name} can keep score for", choose one:

- **All tournaments**, for supervisors. It also covers new sports and age
  groups added later.
- **Only these sports and age groups**: check the **Sports** and the **Age
  groups**.

Then select **Save access**.

A person can score a game only when its sport is checked **and** its age
group is checked. For example, Basketball + Adult Men's B allows the Men's B
basketball league and tournament, but not 12U basketball or adult
volleyball.

New people can't score anything until you save their limits.

## 3. Check the overview

- **Scorekeepers (leagues and tournaments)**
  (`/admin/content/leagues/scorekeepers`) shows each person, what they can
  score and an **Edit limits** link. You need **Administer leagues**.
- **People → Parks & Rec scorekeepers** (`/admin/people/tournament-scorekeepers`)
  lists everyone with the tournament score permission, their sports and age
  groups, and the date of the last change. Anyone shown as "No: needs the
  Parks & Rec scorekeeper role" still needs step 1. You need **Administer
  tournaments**.

## What the scorekeeper sees

- After signing in, they open **Athletics → Schedules & results**
  (`/admin/athletics/schedules-results`). It lists the day's league and
  tournament games they're allowed to score. They can switch to another
  day.
- They enter the score and select **Save score**. To fix a score already
  saved, they enter the right one and select **Save corrected score**
  (leagues) or **Save correction** (tournaments).
- In a tournament, if a correction changes who advances, a notice appears
  **before** saving. The save goes through right away, and later games are
  cleared or updated.
- The public schedule, standings and bracket update at once. Every change
  shows in the league's or tournament's **Change log**.

The old My tournaments and Today's games addresses still work.

## Adding a sport, age group, season, facility or court

1. Go to **Athletics → Athletics settings**, also listed as
   **Configuration → Content → Park and Rec Athletics Settings**
   (`/admin/config/park-rec-athletics`).
2. Select **Add** next to the list. For a court or field, use **Add facility
   or court**, then choose its facility under **Relations → Parent terms**.
3. Check new sports and age groups in each person's limits if they need
   them. ("All tournaments" and "Can score every sport and age group" cover
   them automatically.)

To **retire** a sport, age group, season, facility or court, edit it and
uncheck **Published**. It disappears from new choices, but leagues,
tournaments and scorekeeper limits that already use it keep showing it,
marked "(retired)". Items in use can't be deleted.

You need the **Administer Park and Rec athletics** permission for this page.
