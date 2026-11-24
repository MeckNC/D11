# Meck moderation bar

Adds draft and workflow controls to the Navigation top bar on moderated content
pages: the page itself, its latest version, and its Layout Builder page.

- **Draft available**: shows when the published page has a newer draft. Links to the draft (Latest version). On the draft, **View published** links back.
- **State: <state>**: the latest version's workflow state. Opens Moderation Sidebar in the side panel, where editors move it to the next state (for example Draft > Ready for Review > Published). On Layout Builder, save the layout first. A state change applies to the latest *saved* version.
- **Unsaved layout changes** (Layout Builder only): the layout has edits that are not saved yet. Layout Builder Plus hides core's message for this.

Permissions: the draft link follows the core *View latest version* access. The State button needs *Use moderation sidebar*, and the transitions shown follow each role's workflow transition permissions.

This replaces the classic-toolbar "Tasks" tab of Moderation Sidebar, which the Navigation top bar does not show.
