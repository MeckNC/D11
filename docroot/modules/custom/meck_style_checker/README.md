# County style checker (meck_style_checker) 1.0.0 1.0.3

Checks AP Style and Mecklenburg County style in CKEditor 5. It runs in the browser and makes no outside calls. Drupal ^10.3 || ^11.

## Install
1. Put this folder at `docroot/modules/custom/meck_style_checker`.
2. Run `drush en meck_style_checker -y && drush cr`.
3. On install, the module adds the "Check style" button to Basic HTML and Full HTML if they use CKEditor 5. To turn other formats on or off, go to Configuration > Content authoring > County style checker (`/admin/config/content/county-style`). You can also drag the button in a format's toolbar settings.
4. Give the "Administer County style rules" permission to the roles that manage the rule list. Anyone who can use a format with the button can check style.
5. If you use config sync, run `drush cex`. This exports `meck_style_checker.settings` and the changed `editor.editor.*` config.

## Use
The editor shows wavy underlines with numbers. AP Style issues are blue and County issues are purple. Select an underline, or put the cursor in one and press Alt+Enter, to see the reason and the fix. You can choose Accept fix, Ignore, or Ignore everywhere on this page. The panel under the editor groups the issues and has Fix all buttons. If issues are still open when you save, a reminder asks you to choose "Save anyway" or "Review issues". Saving is never blocked. The underlines are never saved into the content.

The existing AP dates and times settings control the shared cleanup. The Dates
group spells out weekdays, formats specific dates, removes ordinals and drops
the current year in paragraph copy. Month and year alone keep the year
(`Nov. 2026` becomes `November 2026`). The Times group uses `a.m.`, `p.m.`,
`noon` and `midnight`, and writes time ranges with a hyphen
(`from 1:30 PM to 3:00 PM` becomes `from 1:30-3 p.m.`). Accept the suggestions
individually, or use the existing AP Style **Fix all** button.

## Rules
The settings page has a table of County rules with these columns: Find, Replace with, Why, Whole word, Match case and First reference only. You can turn each AP group (dates, times, percent, numbers, states) on or off.

CSV columns: `find,replace,why,whole_word,match_case,first_reference`. The last three take yes or no. When you import, you can replace or add to the current list. The rules that ship with the module are marked SAMPLE. Replace them with the real County list.

"First reference only" counts the title, the summary and every editor on the page. In Layout Builder, it also counts the other blocks already on the layout.

## Limits
- The AP rules are kept conservative. They can miss cases, and now and then they flag text that is fine. Review each fix.
- The percent rule changes 40% to 40 percent. AP has allowed % since 2019. Turn the group off if you don't want it.
- The date rule drops the year when it is the current year, as AP does.
- In Layout Builder, first reference uses the saved text of the other blocks. Unsaved edits in another block's tray are not counted.
- Checking pauses while Source mode is on.
- "Ignore" choices last for the browser session only.
- On narrow toolbars, the button can move into the "Show more items" menu. The panel under the editor still shows the count.
- The editor config does not list this module as a dependency. When you uninstall, the module removes its button from every format first.
- The AI option is off and can't be turned on. It needs IT approval.
