# Meck Workflow Email

When a **Department Webmaster** or an **Administrator** changes a page's
workflow state (publishes, archives, sends back, makes a new draft), the
workflow emails for that change are not sent.

- Every workflow email template sends to the site's Department Webmasters,
  so a webmaster was emailing themself and the other webmasters about their
  own work.
- One email is kept: the one to the page's **last editor**, when that is
  someone else. A contributor still hears that their page was published,
  sent back or archived.
- Changes made by anyone else (Content Contributor, Communication
  Specialist, Developer) send every email, as before.
- A scheduled publish or archive (Scheduler, on cron) sends every email, as
  before: no person is making the change at that moment.

Nothing to set up. Each skipped email is noted in Recent log messages (type
`meck_workflow_email`). To send emails for webmasters' changes again,
uninstall the module.

The email templates and who they go to are unchanged (Configuration >
Workflow > Email templates).
