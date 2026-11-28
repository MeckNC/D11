# Meck Facility Cards

Layout Builder block **Meck Facility Cards** (Mecklenburg Components):
facilities as **Wide (list)** cards or **Regular** cards. It works exactly
like **Meck Services Cards** (it extends that block and uses its template
and CSS), with facilities in place of services and the facility's own
details on each card.

## Each card

- Title (linked to the facility's page), image, summary, as services.
- **Address** with a **Directions** link (Google Maps), and the **place**
  ("At Freedom Park") when the facility names one that its title and
  address do not already say.
- **Category tags** (up to three; "County Facility" is too general to show).
- **Services offered here:** every service, on any county site, whose
  Facility field names this facility (the reverse of the services cards'
  "This service is available at:").

## Data

Live from the shared Search API index `content`, the same index the
services cards read: every published Facility on every county site, plus
this site's Meck Facility pages. hl.mecknc.gov's facilities are historic
landmarks and are listed by Meck Historic Property Cards instead.

Prod stores facilities unevenly, so the block cleans them up:

- **One card per building.** The Community Resource Centers are on up to
  five sites (dcr, health, css, cfas, conserve), and the health departments
  on three. Copies are matched by name (ignoring case, punctuation, a
  trailing "(VCW)" and "- new title"), or by the same address and the same
  first two words of the name ("Valerie C. Woodard Center"). The card is the copy most services
  point to, then one with an address, then an image, then dcr, health,
  parkandrec, wipeoutwaste; it gets every copy's services.
- **This site's page first.** Once scripts/meck-facility-pages.php has
  built this site's one Meck Facility page for a building, the card links to
  it (with every copy's services still listed).
- **No hub pages.** A facility with other facilities under its address
  (dcr's "Community Resource Centers") is left out.
- **Clean categories.** "PRK - Nature Centers" and "Nature Centers - Cloned"
  are shown as "Nature Centers".
- **Places, not plans.** Facilities whose only categories are Park Project,
  Greenway Project, Planning Study or Facility Project are left out unless
  **Include projects and studies** is on.
- **County facilities, not partners.** Facilities whose only category is
  Ryan White Part A Subrecipients (partner clinics) are left out unless
  **Include partner sites** is on; list them with the Location directory and
  map block (Property map) instead.

## Settings

The Meck Services Cards settings, with these differences:

- **Group results by:** None (A to Z) or **Category**.
- **Filters:** Category (any of a facility's categories) and **Include
  projects and studies**. Services' term and Facility filters do not apply.
- **Category colors** in place of Department colors.
- **Show the services offered here** (on by default), **Show the address,
  with a Directions link** (on) and **Show categories as tags** (on).
- Not offered: department description and image.

## One page per building

`scripts/meck-facility-pages.php` builds exactly one Meck Facility page on
this site for each building the cards show, from the copy the card picks,
at `/facility/` plus the building's name. Run it with `--list` to see the
buildings and copies, and `--dry-run` before saving. Re-running updates the
same pages.
