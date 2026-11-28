# Security Policy

## Reporting

Do not open a public issue for a suspected vulnerability or include client data, credentials, tokens, or exploit details in chat.

Report privately to the AIP&T IT Manager with:

- Affected URL/module/version.
- Reproduction steps and required account/role.
- Observed and expected behavior.
- Potential impact and any evidence.
- Whether exploitation or data exposure is suspected.

The IT Manager assigns severity, preserves evidence, coordinates containment, and informs management and business/data owners as required.

## Supported versions

Only the current production release is supported. Security fixes are first validated in staging and deployed through the emergency or standard change process according to severity.

## Handling

- Critical authentication, authorization, data exposure, legal deadline, and backup findings are P1.
- Do not test against production beyond the minimum needed to confirm a report.
- Never access another client's data or download more records than needed for evidence.
- Rotate exposed credentials immediately through the incident process; never commit replacements to Git.

