# Trasys Web Core — universal installer (approved requirement)
## Objective
A versioned, reusable installation package for independent sites, with the same core capabilities as Fotovoltaico Pro. Content, branding, domain, owner and optional modules are per-project configuration. Fotovoltaico Pro is the reference implementation; do not clone live databases, credentials or accounts.
## Architecture
Astro static frontend, PHP 8.4 backend, MySQL 8, compatible shared hosting; reusable core modules for identity/MFA/recovery, roles, CMS/editorial AI review, publication, SEO, analytics, consent, SMTP, audit, media, backup/recovery via external Google Drive. Project-specific configuration and content separated from core. No hardcoded customer/domain/database/path in reusable core. Separate repository/template proposed after extracting and verifying modules.
## Bootstrap and installation
Versioned ZIP with manifest and verified integrity; one-time administrator-controlled activation, no public first-visitor takeover. Preflight PHP/extensions, HTTPS, storage, private paths, DB, permissions, cron, network and hosting limits. Guided form accepts project identity, domains, owner, branding, DB connection and optional integrations. Create private per-instance storage and schema using versioned migrations; generate independent encryption keys, bootstrap admin and verified TOTP; issue hashed one-time recovery codes and master recovery mechanism. Disable setup after activation. No credentials in repo, payload logs or public directories. Optional integrations remain disabled until configured.
## Limits
Database creation, DNS, certificates, staging subdomains, provider privacy and cron may need cPanel authorization or guided manual steps. Do not require broad cPanel API access by default. Do not claim portability before independent clean-install testing. SMTP, Google OAuth, AI service credentials are configured separately for each instance. No secrets copied from reference site.
## Release and recovery
Idempotent preflight and migrations, locking, safe failure and resumability, checkpoint/rollback, signed or verified release manifest, independent staging/prod databases and secrets, deployment validation, backup before upgrades, restore test to isolated environment. A new instance starts with no content/users except the newly enrolled admin. Future project template may provide sample content only by explicit choice.
## Implementation order
1. Complete and test the current staging authentication and recovery.
2. Extract configuration resolver, installer and migrations; replace hardcoded staging paths and domains.
3. Modularize SMTP, CMS, SEO/analytics, AI, consent, backup.
4. Package installer and project template, test fresh installation on second independent staging environment, upgrade and restore.
5. Release only after functional/security verification. Existing Fotovoltaico Pro staging remains the test environment; no production promotion by this documentation change.
