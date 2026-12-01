# Releasing

## Status

The current package command builds the theme, generates `languages/jmc-theme.pot`, recreates `dist/`, and copies `build/`, `inc/`, `components/`, `templates/`, `languages/`, and required root runtime files. CI runs the command and checks its essential structure.

This is a structural gate, not a complete release test. Packaging remains Unix-specific because it uses `mkdir`, `rm`, and `rsync`; CI does not yet install and activate the package in a clean WordPress environment.

## Versioning and milestones

Use semantic versioning. The active plan is:

| Milestone | Outcome |
| --- | --- |
| `v0.2.0 – Site Foundations` | Header, footer, navigation, templates, patterns, and essential site-building blocks |
| `v0.3.0 – Block Stabilisation` | Consistent block/component contracts and resolved implementation defects |
| `v0.4.0 – Quality & Testing` | Behavioural tests, stricter TypeScript, E2E, and accessibility automation |
| `v0.5.0 – Release Hardening` | Portable deterministic packaging and clean-install verification |
| `v1.0.0 – Production Release` | Complete content, final QA, and supported production release |

See [Roadmap and issue workflow](roadmap.md) for completion criteria.

Each completed sprint ships as a patch release (for example `0.2.0` → `0.2.1`), versioned and tagged when it reaches `main`. Completing a milestone takes the minor or major version it names.

Keep versions aligned in `package.json`, `style.css`, and block metadata where applicable. Before `1.0.0`, a sprint patch release may include features and breaking changes, which the changelog marks. From `1.0.0`, the first stable supported release, patch releases contain only compatible fixes.

## Branches

- `dev` is the active integration branch and deploys to the development environment.
- Feature and fix pull requests target `dev`.
- `staging` holds the release candidate and deploys to the staging environment. Promote by merging `dev` into `staging`.
- `main` represents versioned, releasable work and deploys to production after approval.
- Formal release pull requests merge `staging` into `main`.

See [Deployment](#deployment).

## Required package contents

The installable theme must include:

- `build/`
- `components/`
- `inc/`
- `templates/`
- `parts/`
- `patterns/`
- `styles/` (colour palette style variations)
- `languages/` (the generated `jmc-theme.pot` translation template)
- `functions.php`
- `style.css`
- `theme.json`
- required licence and runtime documentation

Exclude `node_modules/`, `vendor/` unless runtime dependencies require it, `src/`, `.git/`, local configuration, and test output.

## Release checklist

1. Close or explicitly defer all milestone blockers.
2. Update versions and `CHANGELOG.md` once it exists.
3. Install dependencies from lockfiles with `npm ci` and `composer install`.
4. Run the complete local quality gate in [Testing](testing.md).
5. Run `npm run package` and inspect `dist/`.
6. Install and activate the package in a clean supported WordPress environment.
7. Complete block, template, navigation, and compatibility smoke tests.
8. Update `Tested up to` only when supported by evidence, and review the [Platform support](support.md) matrix, recording the review date.
9. Merge `dev` into `staging`, then verify the staging deploy.
10. Run the [manual accessibility QA checklist](accessibility-qa.md) on staging and record the results as `docs/accessibility-qa/v<version>.md`, linked from the release's `CHANGELOG.md` entry. Bring the results file to `staging` through `dev` like any other change. Critical and high-priority failures block the release.
11. Open and review a `staging` to `main` release PR, linking the accessibility results.
12. Tag the exact release commit and retain the tested package.
13. Merge the release PR, approve the production deploy in GitHub Actions, and verify production health, including a test enquiry with [email test mode](#after-a-release).

## Rollback

Retain the previous known-good theme package and any required database backup before deployment. If activation, rendering, PHP logs, or primary journeys fail, restore the prior package and investigate outside production.

Exact backup, health-check, and rollback commands are still to be added before `v1.0.0` (#51).

## Deployment

The site is hosted on WP Engine. [`.github/workflows/deploy.yml`](../.github/workflows/deploy.yml) builds the theme with `npm run package` and deploys `dist/` on every push to a deployment branch, including merged pull requests:

| Branch | GitHub environment | WP Engine environment | Approval |
| --- | --- | --- | --- |
| `dev` | `development` | Development (`amcesdev`) | None |
| `staging` | `staging` | Staging | None |
| `main` | `production` | Production | Required reviewer |

Each run:

1. Gets the package:
   - `dev` and `staging` install locked npm and Composer dependencies and run `npm run package`.
   - `main` does not build. It downloads the package staging deployed for the same git tree (`git rev-parse HEAD^{tree}`), so production receives exactly the files tested on staging. Merging `staging` into `main` keeps the tree. If staging has not deployed that tree, the production deploy fails.
2. Checks the essential files are in `dist/`.
3. Syncs `dist/` to `wp-content/themes/amc_electrical/` over the WP Engine SSH Gateway with `--delete` (limited to the theme directory), lints PHP, and clears the cache.
4. After a successful deploy, uploads `dist/` as the artifact `theme-<branch>-<tree>` (kept 30 days for `dev`, 90 for `staging` and `main`).

A release must reach `main` through `staging`, and within 90 days of the staging deploy. If the staging package has expired, re-run that staging deploy first.

Deploys for a branch run one at a time and are never cancelled part-way through. The deploy does not activate the theme; activate it once in WP Admin after the first deploy to a new environment.

To redeploy without a new commit, run **Deploy** from the Actions tab on the branch.

### GitHub environment setup

Each GitHub environment (Settings → Environments) needs:

- **Deployment branches:** only its own branch (`dev`, `staging` or `main`).
- **Secret `WPE_SSHG_KEY_PRIVATE`:** the private deploy key.
- **Variable `WPE_ENV`:** the WP Engine install name.
- **Variable `WPE_SITE_URL`:** the environment's URL, shown on the deploy run.
- **Required reviewers (`production` only):** each production deploy waits for approval.

### Deploy key

The deploy key is a passphrase-free ed25519 key used only by GitHub Actions:

```bash
ssh-keygen -t ed25519 -C "github-actions-deploy" -f ~/.ssh/wpengine_deploy_dev
```

Add the public key (`.pub`) in the WP Engine User Portal under your profile's **SSH keys**. WP Engine keys belong to a user, so the key reaches every install that user can access; use a user with only the access the deploys need. Store the private key only as the `WPE_SSHG_KEY_PRIVATE` environment secret and never commit it.

Test the key:

```bash
ssh -i ~/.ssh/wpengine_deploy_dev -o IdentitiesOnly=yes <install>@<install>.ssh.wpengine.net "ls wp-content/themes"
```

To revoke or rotate it, delete the key in the WP Engine User Portal, add the new public key, and update the secret in every GitHub environment.

### Before launch

Development, staging, and production stay on their `.wpenginepowered.com` addresses with **Settings → Reading → Discourage search engines** enabled. Staging must not send enquiry email to customers or the client; see [Where email goes](#where-email-goes).

## Email delivery

The theme sends all site email through authenticated SMTP without a plugin. That covers enquiries, test emails and WordPress's own mail. The code is in `inc/mail.php` and `inc/mail-settings.php`. The provider is set only in each environment's `wp-config.php` and in DNS, so switching provider needs no code change.

### Choosing a provider

- **AMC's current email provider**, if it allows SMTP sending from a web server on a port WP Engine allows, with sending limits that cover enquiry volume. Send from a dedicated mailbox, or from an address the SMTP account may send as. Use an app password or SMTP token, not a person's login.
- **A transactional provider** otherwise, or if the current provider is phasing out SMTP login (for example Microsoft 365 basic authentication). Open the account in AMC's name and add the developer as a team member. Postmark is the default recommendation.

WP Engine recommends port **2525**, and port 587 may be unreliable from its servers, so check the provider supports 2525. Amazon SES uses 2587 instead. Proton Mail only sends from custom-domain addresses and only offers ports 587 and 465.

| Decision | Value |
| --- | --- |
| Provider | To be decided (#241) |
| Account owner | AMC |
| Credential owner | To be decided (#241) |
| Sending address | To be decided (#241) |

### Configuration

Define these constants in each environment's `wp-config.php`, above the "That's all, stop editing!" line. On WP Engine, edit the file over SSH or SFTP. Never store credentials in the database or the repository.

| Constant | Required | Value |
| --- | --- | --- |
| `JMC_SMTP_HOST` | Yes | SMTP server, e.g. `smtp.postmarkapp.com` |
| `JMC_SMTP_PORT` | No | Defaults to `2525` |
| `JMC_SMTP_ENCRYPTION` | No | `tls` (STARTTLS, the default) or `ssl` (usually port 465) |
| `JMC_SMTP_USERNAME` | Yes | SMTP username or server token |
| `JMC_SMTP_PASSWORD` | Yes | App password or SMTP token |
| `JMC_MAIL_FROM` | Yes | Sending address on the AMC domain |
| `JMC_MAIL_FROM_NAME` | No | e.g. `AMC Electrical` |
| `JMC_MAIL_TEST_TO` | No | Test inbox; overrides the Business settings value |

```php
define( 'JMC_SMTP_HOST', 'smtp.example.com' );
define( 'JMC_SMTP_USERNAME', '…' );
define( 'JMC_SMTP_PASSWORD', '…' );
define( 'JMC_MAIL_FROM', 'website@example.com' );
define( 'JMC_MAIL_FROM_NAME', 'AMC Electrical' );
```

If the host, username, password or a valid From address is missing, mail goes through the host's default mailer. An admin notice then warns administrators on the dashboard, Enquiries and **Settings → Business**.

### Where email goes

| Environment | Email goes to |
| --- | --- |
| Production | The real recipients |
| Production, test mode on | The test inbox, for up to an hour (see [After a release](#after-a-release)) |
| Any other, test inbox set | The test inbox. The subject starts with `[Test]`, Cc and Bcc copies are dropped, and Reply-To is kept. |
| Any other, no test inbox | Nowhere: the email is blocked and logged, and an enquiry is flagged **Failed** so it can be resent |

The environment is `wp_get_environment_type()`. WordPress treats a site without `WP_ENVIRONMENT_TYPE` as **production**, so every non-production site **must** report its type, or its email goes to the real recipients. Confirm that WP Engine development and staging report `development` and `staging`, and define `WP_ENVIRONMENT_TYPE` in `wp-config.php` wherever they don't. This includes any new copy of the site: a database and files cloned to a new server are production until the constant is set.

The test inbox is `JMC_MAIL_TEST_TO` if it's defined. Otherwise it's **Settings → Business → Email → Test inbox**, a field that's only shown when the constant isn't defined. A test inbox that matches the live inbox (the business email address, or the admin email address when no business email is set) is ignored, so a non-production site can't be pointed at the client's live inbox.

The **Recent email** log on **Settings → Business** is for diagnosing delivery, not an audit trail. Two messages sent at the same moment can overwrite each other's entry, and blocked messages are logged without their recipients. Use **Enquiries** for the record of every enquiry and its delivery status.

### DNS records

Add the records the provider supplies to the AMC domain:

- **SPF:** add the provider's `include:` to the domain's existing SPF record. The domain must have only one SPF record.
- **DKIM:** add the provider's record.
- **Return-Path (bounce domain):** add the provider's CNAME, if it offers one, so SPF aligns with the From domain.
- **DMARC:** start with `v=DMARC1; p=none; rua=mailto:<reporting address>`. Move to `p=quarantine` once reports show only aligned, passing mail.

To check them, open a received enquiry's original message and look for `spf=pass`, `dkim=pass` and `dmarc=pass` in `Authentication-Results`.

### Checking delivery

**Settings → Business → Email delivery** is for administrators (`manage_options`):

- **Status:** the SMTP host, port and encryption, the From address, the environment and where email goes. It never shows the username or password.
- **Send test email:** sends to the business email address, or to wherever email goes on that site, and shows whether the provider accepted it or the SMTP error.
- **Recent email:** the last 50 delivery attempts, newest first, with the time, masked recipients (`a***@example.com`), subject, outcome and error. Entries expire with the enquiry retention period. Enquiries are logged as `New enquiry #ID`. Message bodies, enquirer details and credentials are never stored.

"Accepted" means the provider took the message, not that it reached the inbox. Check the inbox itself, and its spam folder, after a change.

### After a release

To check the live enquiry form without emailing the client:

1. Set a test inbox, if `JMC_MAIL_TEST_TO` isn't defined.
2. On **Settings → Business**, choose **Send all email to the test inbox for 1 hour**. A warning shows on every admin screen while it's on.
3. Submit the enquiry form on the live site, and check the message arrives in the test inbox and appears in **Recent email**.
4. Choose **Stop test mode now**. Test mode also switches off by itself after an hour.

Enquiries received while test mode is on are still saved under **Enquiries** and flagged **Failed**, because the business didn't get them. Once test mode is off, resend any real ones and delete your own test enquiry.

### Switching providers or rotating credentials

1. Create the sending address and SMTP credentials with the new provider.
2. Add the new provider's DNS records. Keep the old SPF include and DKIM record until the switch is done.
3. Update the constants in each environment's `wp-config.php`, starting with staging.
4. Use **Send test email** on staging and check the message headers, then do the same on production.
5. Remove the old provider's SPF include and DKIM record, and revoke the old credentials.

To rotate credentials, create a new token, update `JMC_SMTP_PASSWORD` in each environment, check with **Send test email**, then revoke the old token. Keep the credentials in the password manager shared with AMC and in each environment's `wp-config.php`, nowhere else.

## Launch: connecting the custom domain

Connecting the business domain (#180) is part of the `v1.0.0` launch and happens only after the launch checklist is approved. No theme or workflow change is needed: deploys use the WP Engine install name, not the domain.

1. Take an on-demand WP Engine backup of production.
2. In WP Engine, add the domain to the production environment, set it as primary, and issue the SSL certificate.
3. Have the domain owner add the DNS records WP Engine provides. The domain stays registered to the business, independent of the hosting account.
4. Confirm **Settings → General** shows the domain for both the WordPress Address and Site Address.
5. Replace stored URLs over SSH on production:

   ```bash
   wp search-replace 'https://<install>.wpenginepowered.com' 'https://<domain>' --skip-columns=guid
   ```

6. Untick **Discourage search engines** on production only.
7. Check the email provider's [DNS records](#dns-records) are in place and passing.
8. Update `WPE_SITE_URL` in the GitHub `production` environment.
9. Check HTTPS, redirects from the old address, navigation, and a test enquiry on the live domain, using [email test mode](#after-a-release).
