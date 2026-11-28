# AIP&T IT Governance Pack

## Governance cadence

| Meeting | Frequency | Participants | Decisions / evidence |
|---|---|---|---|
| IT daily stand-up | Daily, 15 minutes | IT team | Incidents, blocked work, releases, daily owners |
| Service review | Weekly | IT team | SLA breaches, aged backlog, repeat causes, knowledge actions |
| IT steering committee | Monthly | IT Manager, management, Patent, Trademark, Accounting owners | Priority, risk, budget, automation, exceptions |
| Access review | Quarterly | IT Manager, HR, system/data owners | Joiner/mover/leaver and privileged access sign-off |
| Strategy and vendor review | Quarterly | IT Manager and management | KPIs, contracts, capacity, roadmap, benefits |
| DR and security review | Semiannual | IT, business owners, management | Restore/DR evidence, incident readiness, residual risk |

## RACI

Legend: A accountable, R responsible, C consulted, I informed.

| Activity | IT Manager | Help Desk | System Admin | Developer | Business owner | HR/Management |
|---|---|---|---|---|---|---|
| Ticket intake and communication | A | R | C | C | I | I |
| Incident leadership P1/P2 | A/R | R | R | R | C | I |
| User lifecycle | A | R | R | I | C | R |
| Access approval | A | I | R | I | R | C |
| Backup and restore | A | I | R | C | C | I |
| FortiGate and servers | A | I | R | C | I | I |
| Development priority | A | I | C | R | R | C |
| Code/design review | A/R | I | C | R | C | I |
| UAT and business acceptance | C | I | I | C | A/R | I |
| Production release | A | I | R | R | C | I |
| Risk acceptance | R | I | C | C | C | A |
| Vendor and budget management | A/R | I | C | C | C | C |

## Core policies

### Access control

- Unique accounts; shared administrator accounts are prohibited except controlled break-glass accounts.
- Least privilege, business-owner approval, MFA for privileged and remote access.
- HR initiates joiner/mover/leaver tickets; leavers are disabled by the effective termination time.
- Privileged access is reviewed quarterly and after role changes.
- Service accounts have owner, purpose, non-interactive use, rotated secret, and expiry/review date.

### Change management

- Every production change requires a ticket, risk level, owner, test/UAT evidence, schedule, rollback, and approval.
- Emergency changes are limited to P1 containment/recovery and reviewed next business day.
- Authentication, authorization, legal deadlines, accounting, backup, and client-data changes require IT Manager review.

### Incident response

- Preserve logs and evidence; do not alter suspected compromised systems before capture unless required for containment.
- IT Manager is incident commander for P1/security incidents.
- Notify management and affected business owners based on impact and legal/contractual duties.
- P1/P2 post-incident review is due within two business days.

### Acceptable use and data handling

- Company systems are for authorized business use.
- Client, legal, HR, and accounting data are Confidential; credentials and security keys are Restricted.
- Restricted data is never sent through personal email, unmanaged storage, or public AI services.
- Removable media and exports require business purpose and approved protection.

### Vendor management

- Critical vendors have owner, contract, support path, SLA, renewal, security contact, and exit plan.
- Access is time-bound and monitored; vendor accounts are disabled when work ends.
- FortiGate support, ISP, server warranties, mail, Wasabi, domain/DNS, and key software suppliers are reviewed quarterly.

## Monthly dashboard

| Area | Measures | Target setting |
|---|---|---|
| Service desk | Volume, backlog age, first response, resolution, SLA, FCR, satisfaction | Baseline first 4 weeks |
| Reliability | Uptime, P1/P2, MTTR, storage, scheduler/queue failures | Approved by service criticality |
| Recovery | Backup success, stale copies, restore drill RPO/RTO | 100% planned backups and drills |
| Delivery | Lead time, deployments, change failure, defects, planned/unplanned ratio | Improve quarter over quarter |
| Security | Critical findings, patch age, privileged accounts, access reviews, incidents | No overdue critical treatment |
| Business | Deadline exceptions, cycle time, rework, automated volume, hours saved | Agreed with module owners |
| Financial | Actual vs budget, renewals, avoided cost, realized benefits | Monthly variance explanation |

Every metric has definition, system source, owner, period, target, actual, trend, commentary, and corrective action. Placeholder or manually invented uptime/SLA values are prohibited.

## Business-case template

### Decision

One sentence describing the approval required and deadline.

### Problem and impact

Current condition, affected process/users, incidents or measured hours, legal/client/revenue impact, and cost of doing nothing.

### Options

1. Do nothing: risk and cost.
2. Minimum viable control: cost, timeline, benefit, and residual risk.
3. Preferred option: cost, timeline, benefit, dependencies, and residual risk.

### Financial view

- One-time cost, annual operating cost, internal effort, and contract commitment.
- Annual hours saved × loaded hourly cost.
- Avoided incidents/downtime and protected revenue or collection.
- Payback period and three-year total cost.

### Delivery and measurement

Owner, milestones, procurement/security requirements, KPI baseline, target, measurement date, and stop/rollback criteria.

### Approval

Business owner, IT Manager, finance/management decision, date, conditions, and review date.

## Evidence register

Store links to:

- Monthly access review and joiner/mover/leaver samples.
- CI, UAT, release, migration, and rollback records.
- FortiGate configuration review and encrypted backup evidence.
- Server health, warranty, RAID, UPS, and capacity evidence.
- Backup reports and quarterly restore results.
- Incident reviews, risk acceptances, vendor reviews, and penetration-test remediation.

