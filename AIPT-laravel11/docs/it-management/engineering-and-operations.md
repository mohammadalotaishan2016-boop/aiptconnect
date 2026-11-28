# AIP&T Engineering and Production Operations

## Work management

- Secretary is the requester-facing system of record.
- Approved development requests enter one prioritized backlog.
- Sprint length is two weeks; emergency P1 work may interrupt only with IT Manager approval.
- A request is Ready when it has a business owner, problem statement, impact, acceptance criteria, data/security notes, and UAT owner.
- A change is Done when code review, tests, migration review, documentation, UAT, deployment evidence, and monitoring are complete.

Priority score:

`(legal deadline risk × 5) + (security/data risk × 5) + (revenue/collection impact × 3) + (users affected × 2) + time saved − implementation effort`

The IT Manager may override the score only with a recorded reason.

## Branch and review policy

- Protected production branch; no direct pushes.
- One change per branch and pull request.
- IT Manager review is required for authentication, authorization, legal deadlines, accounting, backups, infrastructure, and client isolation.
- The author cannot be the sole production approver.
- Secrets, production data, generated files, and local logs must not enter Git.
- CI security tests and production asset build must pass before merge.

## Environment model

| Environment | Purpose | Data | Access |
|---|---|---|---|
| Development | Local implementation | Synthetic/anonymized | Developer |
| Staging | Integration, migration rehearsal, UAT | Sanitized copy or fixtures | IT and named UAT owners |
| Production | Live business processing | Live confidential/legal data | Least privilege; audited |

Configuration is supplied through environment variables. Production keys are unique, rotated, and never copied to staging. Wasabi backup credentials use a dedicated least-privilege identity.

## Release checklist

Before:

- Approved ticket and acceptance criteria.
- CI passed; code review complete.
- Security, permission, deadline, and accounting impact assessed.
- Database migration is reversible or has a tested forward recovery.
- Current backup health verified and rollback owner named.
- Staging UAT evidence attached.
- Release window and user communication approved.

During:

- Record release ID, commit, operator, start time, and commands.
- Enable maintenance mode only when required.
- Deploy one immutable revision, install locked dependencies, run migrations, clear/rebuild caches, and restart supervised workers.
- Do not edit production code manually.

After:

- Run login, module navigation, database write/read, file access, scheduler, queue, and critical business smoke tests.
- Check `/health` externally and `/health/deep` as an authenticated administrator.
- Watch errors and performance for at least 30 minutes.
- Record outcome, issues, end time, and business-owner acceptance.

Rollback is initiated for data integrity risk, failed authentication/authorization, critical smoke-test failure, or error-rate increase that cannot be corrected safely within the window.

## Production runtime

- Cron: run `php artisan schedule:run` every minute under the application service account.
- Queue: use a supervised worker before changing `QUEUE_CONNECTION` from `sync` to `database`.
- Logging: production uses the `daily` channel with an approved retention period and critical alert destination.
- Uptime: external monitor calls `/health`; internal monitor calls `/health/deep`.
- Review daily: failed jobs, oldest queued job, scheduler heartbeat, disk space, backup status, certificate expiry, and integration failures.

## Scheduled-job register

| Command | Schedule | Owner | Failure action |
|---|---|---|---|
| Scheduler heartbeat | Every minute | System Administrator | P2 if older than 5 minutes |
| `taskops:run-recurring` | Every minute | Application Support | Review failures and stale series |
| `companytasks:generate-recurring` | Hourly | Application Support | Review generator log and duplicates |
| `trademarks:sync-emails` | Every 5 minutes when enabled | Trademark owner / Developer | Stop auto-apply if accuracy/integrity risk |
| `backup:run --only-db` | Daily 03:00 | System Administrator | P1/P2 by recovery exposure |
| `backup:clean` | Monday 04:00 | System Administrator | Correct retention without deleting newest backup manually |
| `backup:monitor` | Daily 05:00 | System Administrator | Validate local and Wasabi copies |
| `hr:generate-salary-confirmations` | Monthly day 1, 09:00 | HR owner | Re-run after root cause is known |

All jobs require an owner, idempotency assessment, expected duration, last-success evidence, and recovery steps before production activation.

## Test strategy

Mandatory first:

- Authentication, authorization, client isolation, legal deadline calculations, reminders, approvals, accounting postings, migrations, and backup scheduling.
- Every defect receives a regression test.
- Unit tests cover deterministic rules; feature tests cover route, permission, persistence, and workflow behavior.
- Test data must be synthetic; production client data is prohibited.
- Root, Patent, and TradeMarks suites are baselined separately. Existing failures are recorded and repaired before making a suite a merge gate.

## Incident and change evidence

Every P1/P2 incident records timeline, impact, detection, containment, recovery, root cause, actions, owners, and deadlines. A blameless review occurs within two business days.

Every production change records ticket, approvals, CI/UAT evidence, revision, operator, migration, smoke tests, monitoring, and rollback result.

