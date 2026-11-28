# AIP&T Infrastructure and Annual Maturity Review

## FortiGate review checklist

Evidence must be stored in the restricted IT evidence register; never commit a live configuration.

- Model, serial, FortiOS version, support contract, HA status, and replacement date.
- Supported firmware and security advisories reviewed before change.
- Named administrator accounts, MFA, no default/shared daily-use account, and break-glass control.
- Administrative access restricted to management network/VPN and approved source IPs.
- VPN users, stale accounts, split tunneling, MFA, encryption, and portal exposure.
- WAN/VIP/public policies, unused rules, any/any rules, source/destination/service objects, and owner.
- IPS, antivirus, web/DNS filtering, SSL inspection policy, and licensed update status.
- Logging destination, time synchronization, retention, alert tests, and incident evidence.
- Encrypted configuration backup after approved changes and a documented restore method.
- ISP dependency, failover option, certificate/domain expiry, and quarterly rule recertification.

## Physical server review checklist

Complete for both servers:

- Manufacturer, model, serial, purchase date, warranty/support, location, and business owner.
- CPU, memory, disks, RAID level/controller health, spare strategy, firmware, OS, and patch level.
- Workloads, ports, service accounts, dependencies, backup coverage, and monitoring.
- UPS capacity/battery test, dual power where available, grounding, temperature, fire/water protection, and physical access.
- Average/peak CPU, memory, storage, IOPS, growth, and 12/24-month capacity forecast.
- Failure scenario: what stops, manual workaround, recovery owner, RPO, RTO, and tested procedure.
- Replacement plan before warranty/end-of-support or sustained 70% capacity.

## Security program

- Monthly critical vulnerability and patch review.
- Quarterly privileged-access and firewall-rule review.
- Semiannual incident tabletop and DR exercise.
- Annual independent penetration test covering staff application, Client Portal, external exposure, authentication, authorization, and file access.
- Annual security awareness plus targeted phishing simulations.
- Secrets rotated after personnel/vendor change, suspected exposure, or defined maximum age.
- Dependency audit and supported-version review every month.

## Vendor and budget register

For Fortinet, ISP, servers, Wasabi, mail, domains/DNS, certificates, hosting/support, and licensed software record:

- Service and business criticality.
- Contract owner, technical contact, escalation path, SLA, and support hours.
- Start, renewal, notice, and termination dates.
- Annual cost, currency, payment owner, usage, and forecast.
- Data accessed/stored, security terms, subcontractors, and breach notification.
- Recovery/exit method, data export, deletion confirmation, and alternative supplier.

Budget categories:

- Run: connectivity, support, subscriptions, backup, monitoring, domains, and maintenance.
- Protect: security assessment, MFA, endpoint/network controls, recovery, and warranties.
- Grow: staging/CI, automation, portal, reporting, and platform upgrade.
- Replace: server, UPS, network, and endpoint lifecycle.

Forecast monthly; explain variance greater than 10%; connect major spending to a business case.

## Team capacity plan

Measure for six months:

- Hours by support, infrastructure, development, security, documentation, and project work.
- Interruptions, on-call load, backlog age, escaped defects, and single-person dependencies.
- Help Desk first-contact resolution and escalation rate.
- Developer time lost to support, manual testing, and deployment.

Hiring trigger:

- Add Application Support/QA when the developer spends more than 25% of time on repeat support/manual regression for three consecutive months, or critical workflows lack release coverage.
- Add infrastructure/security capacity when patching, monitoring, access reviews, backup drills, or FortiGate/server controls remain overdue for two consecutive review periods.
- Outsource a specialized annual penetration test; do not treat it as a substitute for internal ownership.

## Twelve-month control calendar

| Frequency | Control |
|---|---|
| Daily | Service queue, P1/P2, health, scheduler/queue, disk, backup alerts |
| Weekly | SLA/aged backlog, release review, critical patches, automation exceptions |
| Monthly | KPI dashboard, risk register, dependency audit, budget/vendor renewals |
| Quarterly | Access review, FortiGate rules, Wasabi restore drill, capacity, roadmap benefits |
| Semiannual | DR exercise, incident tabletop, business continuity contacts |
| Annual | Penetration test, policies, asset lifecycle, vendor due diligence, budget and staffing |

## Completion evidence

The annual-maturity objective is complete only when every scheduled control has an owner, dated evidence, exceptions, corrective actions, and management sign-off. A checklist without execution evidence is not a completed control.

