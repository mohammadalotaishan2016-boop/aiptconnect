# AIP&T IT Risk Register

Scoring: likelihood and impact are 1–5; inherent score is likelihood × impact. Owners update treatment evidence monthly.

| ID | Risk | Inherent | Immediate treatment | Owner | Due |
|---|---|---:|---|---|---|
| R-01 | Public password-change flow permits staff account takeover | 25 | Remove bypass, require authentication/current password, throttle login, add tests | IT Manager / Developer | Immediate |
| R-02 | Raw `X-Forwarded-For` can bypass office IP restrictions | 25 | Trust only configured proxies and use framework-resolved client IP | IT Manager / Developer | Immediate |
| R-03 | Database backup command can produce empty output and exposes credentials | 25 | Use supported backup package, alert, monitor, and restore-test | System Administrator / Developer | Immediate |
| R-04 | A physical server failure may stop several critical services | 20 | Map workloads, verify RAID/UPS/warranty, define recovery and replacement | System Administrator | 30 days |
| R-05 | FortiGate compromise or misconfiguration exposes company systems | 20 | Review firmware, MFA, admins, VPN, exposed policies, IPS, logging, and encrypted config backup | System Administrator | 14 days |
| R-06 | WhatsApp/verbal work is lost, unaudited, or reprioritized informally | 16 | Enforce Secretary as the system of record and publish SLA/escalation | IT Manager / Help Desk | 14 days |
| R-07 | Manual production releases cause partial deployment or long rollback | 20 | Staging, CI checks, approval, release checklist, and rollback evidence | IT Manager / Developer | 90 days |
| R-08 | Legal deadline/reminder automation records “sent” without verified delivery | 25 | Internal-first notifications, delivery evidence, retries, deduplication, and daily exception review | Patent/Trademark owner / Developer | 90 days |
| R-09 | Trademark email automation may change legal status at medium confidence | 25 | Default to review mode until accuracy is measured; use service account and audit trail | Trademark owner / IT Manager | Immediate |
| R-10 | Missing central monitoring hides application, scheduler, queue, and integration failures | 20 | Health checks, external uptime, job heartbeat, backup alerts, and on-call routing | System Administrator | 60 days |
| R-11 | Excessive or inconsistent module permissions expose client/legal data | 20 | Least-privilege roles and quarterly access review | IT Manager / Department owners | 60 days |
| R-12 | Unsupported framework/dependencies increase security and maintenance exposure | 16 | Audit dependencies and execute isolated Laravel upgrade roadmap | IT Manager / Developer | 12 months |
| R-13 | Wasabi credentials on either production server could allow backup destruction | 20 | Separate credentials, least privilege, Object Lock/MFA Delete, key rotation | System Administrator | 30 days |    
| R-14 | Knowledge concentrated in individual staff delays incident recovery | 16 | Runbooks, cross-training, evidence register, and annual leave coverage | IT Manager | 90 days |
| R-15 | Client Portal changes may expose records across clients | 25 | Add cross-client authorization tests before expanding portal automation | IT Manager / Developer | 90 days |

## Required review evidence

Each treatment must link to at least one artifact: test result, configuration export, screenshot, ticket, restore report, access-review sign-off, deployment record, or approved exception. A verbal confirmation does not close a risk.

Risks rated 20–25 are reviewed weekly until residual risk is approved by the IT Manager and the relevant business owner.

