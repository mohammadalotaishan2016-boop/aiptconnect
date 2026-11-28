# AIP&T Controlled Automation Roadmap

Automation principle: create internal visibility and escalation first. Client messages and legal-status changes require measured accuracy, delivery evidence, and business-owner approval.

## Automation 1 — Due-soon task reminders

Implementation:

- `tasks:notify-due-soon --hours=24` runs hourly.
- Recipients are assignees, watchers, primary assignee, and creator.
- Cache-based deduplication prevents repeat notifications for the same task, recipient, and due timestamp.
- Failed notification attempts release the deduplication key for retry.

Measures:

- Tasks entering the 24-hour window.
- Unique recipients notified.
- Notification failures.
- Tasks completed before due time.
- Overdue rate before and after rollout.

Owner: Application Support / Developer.  
Success review: after four weeks.

## Automation 2 — Weekly responsibility evaluation reminders

Implementation:

- `taskops:remind-weekly-evals` runs Friday at 15:00.
- Only managers with team members missing required weekly evaluations are notified.

Measures:

- Managers notified.
- Missing evaluations at notification time.
- Completion by end of week.
- Repeat non-compliance by department.

Owner: IT Manager with department managers.  
Success review: after four weekly cycles.

## Automation 3 — Trademark email review control

Implementation:

- Trademark email sync remains available on its five-minute schedule.
- Automatic application of inferred legal status is now disabled by default.
- Production must explicitly set `TM_EMAIL_AUTO_APPLY=true` to permit status changes.
- Review mode is the approved starting state; confidence alone is not authority to change legal status.

Measures:

- Emails processed and matched.
- Proposed status/action by confidence.
- Human accepted, corrected, and rejected proposals.
- False-positive rate by rule and sender.
- Time from receipt to review.
- Deadline records created and exceptions found.

Activation gate for auto-apply:

- At least 200 representative reviewed emails.
- At least 99% precision for each status allowed to auto-apply.
- No unresolved client-isolation, audit-actor, duplicate, or deadline defect.
- Named service account for automated actions.
- Trademark business owner and IT Manager approval.
- Immediate kill switch and rollback procedure tested.

## Next candidates

1. Patent annual-fee internal reminders after correcting date semantics and real recipients.
2. Trademark renewal reminders at 90/60/30/14/7/1 days with a duplicate ledger.
3. Client Portal annual-fee confirmation after cross-client isolation tests.
4. Approval aging/escalation after row locking and idempotency tests.

No candidate sends client email until successful delivery is recorded only after the mail provider accepts the message, with retry and escalation on failure.

