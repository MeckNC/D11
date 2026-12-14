# Meck moderation bar

Adds draft and workflow controls to the Navigation top bar on moderated content
pages: the page itself, its latest version, and its Layout Builder page.

- **Draft available**: shows when the published page has a newer draft. Links to the draft (Latest version). On the draft, **View published** links back.
- **State: <state>**: the latest version's workflow state. Opens Moderation Sidebar in the side panel, where editors move it to the next state (for example Draft > Ready for Review > Published). On Layout Builder, save the layout first. A state change applies to the latest *saved* version.
- **Unsaved layout changes** (Layout Builder only): the layout has edits that are not saved yet. Layout Builder Plus hides core's message for this.

Permissions: the draft link follows the core *View latest version* access. The State button needs *Use moderation sidebar*, and the transitions shown follow each role's workflow transition permissions.

This replaces the classic-toolbar "Tasks" tab of Moderation Sidebar, which the Navigation top bar does not show.

## 1.1.0 (Dec. 13, 2026)

When the published page has a newer draft, the top bar shows the green status badge
("Published") and, right beside it, a red **Draft available** badge that opens the draft.
It replaces core's single "Published (Draft available)" badge (core's Page Context item is
swapped for `MeckPageContext` in `hook_top_bar_item_alter()`), and the "Draft available"
button that was next to State. Editors who can't see drafts don't get the badge.

## 1.1.1 (Dec. 13, 2026)

"Unsaved layout changes" shows only when the layout being edited differs from the saved one.
Opening Layout Builder always keeps a copy of the layout (core's PrepareLayout), so the badge
used to show even right after Save.
