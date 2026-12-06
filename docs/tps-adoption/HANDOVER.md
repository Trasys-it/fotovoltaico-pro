# TPS Core adoption — Fotovoltaico Pro

Master: edomea/upakk @ d28290ca2167f5b29a77f8f6bc6eb2a1e17de433
FVP baseline: ab09070fb2b0a1695825cb9d9eb01173fb019a82
Branch: feature/fvp-tps-core-adoption

Staging remains on the existing integration branch. This branch is isolated and must not deploy until the adoption checks and authenticated FCC regression pass.

## Inventory
{"missing":41,"different":30,"identical":39}. See core-inventory.json for exact blob identifiers. Optional commerce, shipping and other master modules are included in the inventory, not asserted to be required. Local site.php and content-schemas excluded. The inventory is a baseline, not a certification.

## Required migration gates
- Separate FCC administrative actions from legacy index.php using the official plugin contract; submit reusable FCC plugin to developer master for review before shared release.
- Preserve fvp_ identity tables and encrypted MFA/account data. Audit schemas and backup before any mapping to twc_ tables; do not rename or delete live tables blindly.
- Use master core and common plugins without permanent forks; local site definition, theme, content and FTPS transport remain project configuration.
- Keep production disabled pending independent credentials/database provisioning and release acceptance.
- Preserve existing FCC functions and protected price lists; test against baseline incl. public/private, geographic tools, PDF, SMTP, without real email in CI.
- Editor import is pending: original articles remain Markdown; no database or server writes on this branch.

No migration or deploy performed. Existing successful FCC CI and staging FTPS transfer are previous checkpoints, not acceptance of this branch.
