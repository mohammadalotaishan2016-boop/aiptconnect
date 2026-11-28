# AIP&T Service Desk Operating Model

System of record: Secretary tickets at `/secretary/tickets`  
Internal fulfillment: TaskOps, linked from the Secretary ticket when multi-step work is required  
Owner: Help Desk; accountable: IT Manager

## Intake policy

- All incidents, requests, access changes, and development requests must have a Secretary ticket.
- During the first two weeks, Help Desk records verbal and WhatsApp reports for the requester and replies with the ticket number.
- After the transition, WhatsApp and verbal channels are for P1 notification only; Help Desk still creates the ticket immediately.
- The developer and System Administrator do not accept unregistered work.
- Client Portal integration may create Secretary tickets later; it must not create a second independent queue.

## Priority and SLA

Targets apply during published business hours. P1 is handled continuously while active.

| Priority | Definition | First response | Update frequency | Resolution target |
|---|---|---:|---:|---:|
| P1 Critical | Widespread outage, active security incident, data loss, or imminent legal deadline failure | 15 min | 30 min | 4 hours / recovery plan |
| P2 High | Critical function unavailable to several users with no workaround | 1 hour | 2 hours | 8 business hours |
| P3 Normal | Limited impact or workaround exists | 4 business hours | Daily | 3 business days |
| P4 Planned | Information, standard service, or enhancement | 1 business day | On milestone | 5 business days or agreed plan |

The requester must supply impact, affected users, deadline, evidence, and contact. Help Desk may change priority based on evidence and records the reason.

`pending` pauses the resolution clock only when waiting for requester/vendor information. Security, legal deadlines, and internal assignment delays never pause it.

## Service catalog

| Service | Default priority | Approval | Fulfillment owner |
|---|---|---|---|
| Account creation/change/deactivation | P3 | Employee manager and data owner | System Administrator |
| Permission/access request | P3 | Manager and module owner; IT validates segregation | System Administrator |
| Password/login issue | P2/P3 | Identity verification | Help Desk |
| Device/peripheral issue | P3 | None; purchase requires IT Manager | Help Desk |
| Network/VPN/Internet | P2/P3 | VPN requires manager and IT Manager | System Administrator |
| Email/mailbox/group | P3 | Manager for shared access | System Administrator |
| AIP&T incident | P1–P3 by impact | None | Developer / System Administrator |
| Report/data correction | P3 | Data owner | Developer |
| Development enhancement | P4 | Business owner and IT Manager | Developer |
| Joiner/mover/leaver | P2/P3 | HR and manager | Help Desk / System Administrator |
| Restore request | P2/P3 | Data owner and IT Manager | System Administrator |
| Security concern | P1/P2 | None to report | IT Manager |

## Ticket lifecycle

1. `open`: Help Desk validates requester, impact, category, evidence, and priority.
2. `in_progress`: owner accepts and records first response and next action.
3. `pending`: waiting reason, owner, and next review date are mandatory.
4. `resolved`: resolution, affected configuration/version, evidence, and requester validation are recorded.
5. `closed`: requester confirms or three business days pass without rejection.
6. A new requester comment on a resolved ticket reopens it.

When fulfillment needs checklist/review/blocked stages, create one linked TaskOps work item. Secretary remains the requester-facing record.

## Escalation

| Trigger | Escalation |
|---|---|
| P1 created | Notify IT Manager, System Administrator, Developer, and affected department owner |
| P1 not acknowledged in 15 minutes | IT Manager calls assigned owner and designates incident lead |
| P2 not acknowledged in 1 hour | Escalate to IT Manager |
| 75% of resolution target consumed | Notify assignee and Help Desk |
| SLA breached | Notify IT Manager and department owner; record breach reason and recovery plan |
| Security/data/legal deadline impact | IT Manager and relevant business owner immediately, regardless of priority |
| Vendor dependency | Owner opens vendor case and records case number and next update |

## Roles and least privilege

- Requester: create, list/view own visible tickets, and comment.
- Help Desk agent: triage, edit, comment, attach, and resolve; no settings or broad reports.
- Support manager: assign, reprioritize, reopen/close, and operational reports.
- Secretary administrator: categories, priorities, permissions, and audit support.
- Attachment deletion and report email/export require explicit permissions.
- Accounting and unrelated roles are not granted all Secretary permissions by default.

## Daily and weekly routine

- 09:00 and 14:00: Help Desk queue triage.
- Daily 15-minute IT stand-up: P1/P2, overdue, blocked, releases, and risks.
- Friday: review aged tickets, recurring causes, SLA breaches, and knowledge candidates.
- Monthly: publish volume, first response, resolution, SLA, first-contact resolution, satisfaction, and top causes.

## Initial knowledge base

Help Desk publishes one-page articles for:

1. Password/login and identity verification.
2. VPN and office-network access.
3. Email setup and mailbox issues.
4. Printer/scanner issues.
5. AIP&T browser/cache/session issues.
6. Creating a complete support ticket.
7. User onboarding and offboarding.
8. Restoring a file.
9. Reporting a suspected phishing/security event.
10. Escalating a legal deadline issue.

Every article includes symptoms, safe user steps, agent diagnosis, escalation criteria, owner, and review date.

