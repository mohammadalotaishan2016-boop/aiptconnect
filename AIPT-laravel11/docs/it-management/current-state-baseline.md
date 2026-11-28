# AIP&T IT Current-State Baseline

Owner: IT Manager  
Review cycle: Monthly  
First formal review: Within 30 days

## Confirmed environment

| Area | Current state | Owner | Evidence / next validation |
|---|---|---|---|
| Business system | Laravel 12 modular monolith for patents, trademarks, litigation, accounting, HR, tasks, and client services | IT Manager / Developer | Repository module register |
| Network security | FortiGate in production | System Administrator | Export sanitized topology, firmware, support, VPN, and policy inventory |
| Compute | Two on-premises physical servers | System Administrator | Record model, serial, warranty, OS, RAID, UPS, services, capacity, and dependencies |
| Off-site backup | Wasabi covers database and files; restore was successfully tested | System Administrator | Attach latest restore evidence and repeat quarterly |
| Support intake | WhatsApp and verbal requests; Secretary ticket system exists but is not operationally enforced | Help Desk | Activate `/secretary/tickets/create` and measure adoption |
| Development | One mid-level developer under IT Manager technical review | IT Manager | Establish backlog, review, staging, CI, and release evidence |
| Deployment | Manual deployment process | IT Manager / Developer | Replace with gated staging and repeatable pipeline |
| Monitoring | Application-local logs; central availability and job monitoring not evidenced | System Administrator | Implement health, uptime, scheduler, queue, and backup alerts |

## Asset register fields

The System Administrator maintains one row per asset in the controlled asset register:

- Asset ID, type, manufacturer/model, serial number, physical location, and custodian.
- Business owner, technical owner, criticality, data classification, and dependent services.
- OS/firmware and version, IP/VLAN, warranty/support expiry, purchase and replacement date.
- Backup coverage, monitoring status, patch status, administrative accounts, and last review.
- For software: license count, renewal date, vendor, contract owner, annual cost, and exit plan.

No asset is considered inventoried until its owner, criticality, lifecycle, and recovery method are recorded.

## Service map

| Service | Business impact | Dependencies | Target owner |
|---|---|---|---|
| AIP&T core application | Legal file processing stops | Web server, database, storage, network, scheduler | IT Manager |
| Database | Loss of access or data integrity across all modules | Primary server, storage, backup | System Administrator |
| Legal documents/files | Case evidence and client delivery disrupted | File storage, permissions, Wasabi | System Administrator |
| Email and email sync | Client/office communication and automated trademark processing delayed | Mail provider, Graph/IMAP, scheduler | System Administrator |
| Client Portal | Clients lose self-service visibility | Application, database, public network, TLS | IT Manager |
| FortiGate/network/Internet | Office and externally published services disrupted | ISP, power, firewall | System Administrator |
| Wasabi backup | Recovery point at risk | Internet, credentials, retention policy | System Administrator |
| Scheduler and queues | Reminders, recurring tasks, and notifications delayed | Application server, cron, workers | Developer |

## Baseline measures

Capture for four consecutive weeks before setting final targets:

| KPI | Definition | Source | Owner |
|---|---|---|---|
| Ticket volume | Tickets created by category and department | Secretary | Help Desk |
| First response time | Created to first agent response | Secretary | Help Desk |
| Resolution time | Created to resolved, excluding approved pending time | Secretary | Help Desk |
| SLA attainment | Tickets meeting response and resolution targets | Secretary | IT Manager |
| First-contact resolution | Tickets solved without escalation / all resolved tickets | Secretary | Help Desk |
| P1/P2 incidents | Count and business minutes affected | Incident register | IT Manager |
| Availability | Successful uptime checks / total checks | Monitoring platform | System Administrator |
| Backup success | Successful scheduled runs / planned runs | Backup monitor | System Administrator |
| Restore success | Successful quarterly restore tests / planned tests | Evidence register | System Administrator |
| Delivery lead time | Approved request to production | Backlog and releases | Developer |
| Change failure rate | Releases requiring rollback/hotfix / releases | Change register | IT Manager |
| Deadline exceptions | Missed or manually recovered legal deadlines | Business exception register | Department owner |

## 30-day acceptance criteria

- 100% of known infrastructure, administrative accounts, software subscriptions, and vendors are assigned an owner.
- All IT requests are registered as tickets; urgent verbal/WhatsApp reports are entered by Help Desk.
- Top ten risks have owner, treatment, due date, and residual rating.
- FortiGate, both servers, and Wasabi have completed review evidence.
- A restore test records recovery point, recovery time, checks performed, and approver.
- Weekly operational report and first monthly management dashboard are issued.

