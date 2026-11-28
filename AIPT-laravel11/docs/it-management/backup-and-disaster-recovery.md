# AIP&T Backup and Disaster Recovery

Owner: System Administrator  
Approver: IT Manager  
Storage: local operational copy plus Wasabi off-site copy

## Required controls

- Use dedicated Wasabi credentials limited to the backup bucket and required actions.
- Enable encryption in transit and at rest; set `BACKUP_ARCHIVE_PASSWORD` in the secret store.
- Enable Wasabi Object Lock/immutability for the approved retention period where the bucket design supports it.
- Production servers must not hold credentials capable of shortening retention or deleting immutable versions.
- Monitor age, size, run failure, cleanup failure, and destination availability.
- Keep daily backups for 31 days, weekly for 12 weeks, monthly for 12 months, and yearly for 7 years unless legal/data-retention owners approve another schedule.
- Database dumps use `mysqldump` through Spatie Laravel Backup, single transaction, and skipped table locks.

Production configuration:

```dotenv
BACKUP_DISKS=local,wasabi
DB_DUMP_BINARY_PATH=/usr/bin
BACKUP_NOTIFICATION_EMAIL=it@example.com
BACKUP_ARCHIVE_PASSWORD=<secret>
```

Do not place real values in Git.

## Daily verification

1. Confirm `backup:run --only-db` completed.
2. Confirm the archive exists on every configured disk and has a plausible non-zero size.
3. Confirm `backup:monitor` is healthy and no destination is stale.
4. Review mail/alert delivery.
5. Open an incident if the recovery point exceeds the approved RPO.

## Quarterly restore drill

Never restore over production during a test.

1. Open a change ticket and record selected backup, timestamp, expected RPO/RTO, tester, and approver.
2. Provision an isolated database and application test location with no outbound client email.
3. Download the Wasabi copy, verify object/version, size, checksum where available, and archive decryption.
4. Extract the SQL dump and restore it to the isolated database.
5. Validate database connection and representative row counts for users, clients, patents, trademarks, litigation, accounting, and audit/history tables.
6. Validate representative files/documents from the file backup without exposing them outside the test team.
7. Start the application in a non-production mode and run read-only smoke tests.
8. Record actual recovery point and elapsed recovery time.
9. Securely destroy restored test data after approval.
10. Attach evidence, failures, corrective actions, and sign-off to the change ticket.

## Disaster decision and recovery order

The IT Manager declares a disaster after confirming that normal incident recovery cannot meet the service RTO.

Recovery order:

1. FortiGate, Internet, power, DNS, and secure administrative access.
2. Database and storage integrity.
3. AIP&T core application and authentication.
4. Legal deadline and reminder processing.
5. Email integration and queues.
6. Client Portal.
7. Reporting and non-critical internal modules.

No outbound reminder, client email, or automated legal-status action is enabled until the business owner validates restored dates, queues, and pending actions.

## Evidence record

Each drill records:

- Scenario and services affected.
- Backup object/version and recovery point.
- Recovery start, service validation, and completion timestamps.
- RPO/RTO target and actual.
- Data and file checks performed.
- Security controls applied to restored data.
- Issues, corrective owners, deadlines, and approval.

