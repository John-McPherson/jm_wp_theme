# JMC Custom Theme

Custom Full Site Editing WordPress theme for AMC Electrical, built with PHP, TypeScript, SCSS, Gutenberg blocks, and `theme.json`.

> **Status:** in active development ahead of the first production release. The current version is in `style.css`, and each release is recorded in the [changelog](CHANGELOG.md). The `dev` branch is the integration branch; `main` is reserved for versioned releases. See the [roadmap](docs/roadmap.md).

## Requirements

- WordPress 7.1, as declared in `style.css`
- PHP 8.3 or later
- Node.js 24.18.0 or a later 24.x, as declared in `.nvmrc` and `package.json` `engines` (npm refuses other versions)
- npm
- Composer 2
- `rsync` for asset builds and packaging
- Docker Desktop or another Docker-compatible runtime for the isolated WordPress E2E environment

## Setup

Clone the repository into `wp-content/themes`, then install dependencies:

```bash
nvm use
npm ci
composer install
npm run build
```

Activate **JMC Custom Theme** in WordPress. Start the TypeScript and Sass watchers with:

```bash
npm start
```

## Commands

| Command                   | Purpose                                                                                 |
| ------------------------- | --------------------------------------------------------------------------------------- |
| `npm start`               | Watch block JavaScript and Sass sources                                                 |
| `npm run build`           | Build static assets, compressed CSS, and block JavaScript                               |
| `npm run build:assets`    | Copy `src/assets` to `build/assets`                                                     |
| `npm run build:icons`     | Generate the theme's Lucide icons into `build/assets/icons/lucide`                      |
| `npm run build:styles`    | Compile frontend and editor Sass                                                        |
| `npm run build:js`        | Build Gutenberg block scripts with `wp-scripts`                                         |
| `npm run typecheck`       | Type-check TypeScript without emitting files                                            |
| `npm run lint:php`        | Check PHP syntax                                                                        |
| `npm run lint:js`         | Lint JavaScript and TypeScript                                                          |
| `npm run lint:styles`     | Lint SCSS                                                                               |
| `npm run lint:phpcs`      | Run WordPress Coding Standards                                                          |
| `npm run env:start`       | Start the isolated WordPress environment at `http://localhost:8888`                     |
| `npm run env:stop`        | Stop the isolated WordPress environment                                                 |
| `npm run test:e2e`        | Run Playwright in Chromium, Firefox, and WebKit, and in emulated Android and iOS phones |
| `npm run test:e2e:headed` | Run Playwright with visible browser windows                                             |
| `npm run test:e2e:report` | Open the latest HTML report                                                             |
| `npm run i18n:pot`        | Build the block scripts and generate `languages/jmc-theme.pot`                          |
| `npm run i18n:make-pot`   | Generate `languages/jmc-theme.pot` from the current build                               |
| `npm run package`         | Build, generate the translation template, and assemble the release directory in `dist/` |

## Structure

| Path             | Responsibility                                                                                         |
| ---------------- | ------------------------------------------------------------------------------------------------------ |
| `functions.php`  | Theme bootstrap only                                                                                   |
| `inc/`           | Setup, asset loading, block registration, and helpers                                                  |
| `components/`    | Reusable server-rendered PHP components                                                                |
| `src/`           | Authoring sources: SCSS, TypeScript, blocks, editor plugins, icon lists, and static assets             |
| `scripts/`       | Build and check scripts, such as the Lucide icon generator and the palette contrast report             |
| `build/`         | Generated runtime assets used by WordPress                                                             |
| `templates/`     | FSE templates: front page, page, service, services landing, contact, 404 and the `index.html` fallback |
| `parts/`         | Registered FSE template parts, including the editable site header                                      |
| `tests/e2e/`     | Playwright browser tests, helpers, and committed fixtures                                              |
| `artifacts/e2e/` | Ignored Playwright reports, traces, videos, screenshots, and failure output                            |
| `theme.json`     | WordPress settings, design primitives, and template-part registration                                  |
| `styles/colors/` | Colour palette style variations, switchable in Appearance → Editor → Styles                            |
| `docs/`          | Architecture and operational documentation                                                             |

## Engineering documentation

- [Architecture](docs/architecture.md)
- [Development](docs/development.md)
- [Blocks](docs/blocks.md)
- [Design system](docs/design-system.md)
- [Accessibility](docs/accessibility.md)
- [Manual accessibility QA checklist](docs/accessibility-qa.md)
- [Testing](docs/testing.md)
- [Platform support](docs/support.md)
- [Roadmap and issue workflow](docs/roadmap.md)
- [Releasing](docs/releasing.md)
- [Contributing](CONTRIBUTING.md)
- [Security](SECURITY.md)

## Current scope

The theme provides dynamic, server-rendered blocks in three groups: section blocks that editors insert into pages, composition blocks used inside those sections, and site-chrome blocks for the header and footer. See [Blocks](docs/blocks.md#current-blocks) for the current inventory and each block's contract.

Shipped features include:

- a header template part with the theme logo, accessible primary navigation with one level of submenus, and an optional call-to-action button;
- a footer template part with credential logos, business details, menu columns and a legal row;
- page, front-page, service, services-landing, contact and 404 templates, with patterns for the main page types;
- an enquiry form that checks for spam, stores each enquiry and emails a notification;
- business contact details managed once in Settings → Business and reused by blocks;
- legal pages created as drafts and linked from the footer's legal menu.

GitHub Actions type-checks, lints PHP, TypeScript and SCSS, runs PHPCS, PHPUnit and Vitest, builds the theme, packages `dist/`, and verifies required package paths. Playwright runs cross-browser and emulated-phone tests, including automated axe accessibility scans, on pull requests. See [Testing](docs/testing.md) for what each suite covers.

Planned work is tracked in the [GitHub milestones](https://github.com/John-McPherson/jm_wp_theme/milestones).

## Browser support

The last two major versions of Chrome, Edge, Firefox and Safari (macOS and iOS), plus current Chrome for Android and Samsung Internet, from 320 CSS px wide. See [Platform support](docs/support.md) for the full matrix of WordPress, PHP, Node, browser, device and assistive-technology versions, and how it changes.

## Licence

GNU General Public License v2 or later. See `style.css`.
