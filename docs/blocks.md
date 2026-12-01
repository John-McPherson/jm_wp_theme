# Block system

## Registration

On `init`, the theme recursively scans `build/js/blocks`. Each directory containing `block.json` is registered with `register_block_type()`. Adding source code without producing compiled metadata will not register a block.

Custom blocks use the `jmc/` namespace. Which blocks each editor can insert is set by the [allowed blocks](#allowed-blocks) policy.

## Contract rules

- `block.json` is the canonical name, attributes, context, script, style, and render contract.
- Attribute defaults must be valid values accepted by both editor and PHP rendering.
- Enumerated attributes such as palette and variant must use identical allowlists everywhere.
- PHP must validate attributes even when the editor constrains the controls.
- Editor markup should approximate frontend layout and presentation.
- Dynamic blocks return server-rendered markup; save functions should not duplicate it.
- A block that has no meaningful content should avoid emitting empty wrapper markup.

## Current blocks

This inventory is pinned to the current `dev` branch. All current blocks are dynamic PHP blocks.

| Block                 | Purpose                                                                            | Rendering                 | Notes                                                                                                                  |
| --------------------- | ---------------------------------------------------------------------------------- | ------------------------- | ---------------------------------------------------------------------------------------------------------------------- |
| `jmc/button`          | Linked call-to-action                                                              | Dynamic PHP               | Primary or secondary; Button, Phone Button, Email Button and WhatsApp Button variations (`linkType`); optional pre-filled email or WhatsApp message; insertable only inside `jmc/text-with-image`, `jmc/hero` and `jmc/buttons` (`ancestor`); see [Buttons](#buttons) |
| `jmc/buttons`         | Group of one or more `jmc/button` blocks                                           | Dynamic PHP               | Allows only `jmc/button`; unlocked inside locked sections; adds buttons from its own **+** menu; renders nothing when every button is omitted; insertable only inside `jmc/cta-banner` (`ancestor`) |
| `jmc/column`          | Groups related inner content within a section                                      | Dynamic PHP               | Structural composition block; direct inserter disabled; inherits its section's lock, except inside `jmc/cta-banner`, where its content is unlocked and limited to the CTA's content blocks |
| `jmc/contact-details` | Business phone, WhatsApp, email, opening hours, and service area                   | Dynamic PHP               | Restricted to `jmc/column`; values come from the [business contact settings](#business-contact-settings), the block only chooses which to show; renders nothing when nothing is set; see [Contact details](#contact-details) |
| `jmc/credential`      | One accreditation, guarantee or review logo with an optional link                  | Dynamic PHP               | Restricted to `jmc/credential-list`; informative logo whose alt text names the credential; renders nothing without an image; see [Credentials](#credentials) |
| `jmc/credential-list` | Centred, wrapping list of `jmc/credential` logos                                   | Dynamic PHP               | Restricted to `jmc/trust-credentials`; direct inserter disabled; starts with one credential; credentials can be added, removed and reordered; renders nothing when empty |
| `jmc/footer`          | Site footer container with a selectable palette                                    | Dynamic PHP               | Site chrome; direct inserter disabled; single instance; allows only footer blocks and `jmc/trust-credentials`, each rendered as a column, with the credential logos spanning the top and the legal row the bottom; inverse and locked in the footer part |
| `jmc/footer-business` | The shared business name, address, phone, WhatsApp, email, and service area         | Dynamic PHP               | Restricted to `jmc/footer`; direct inserter disabled; single instance; locked against removal in the footer part      |
| `jmc/footer-navigation` | A column of links from a selected `wp_navigation` menu                          | Dynamic PHP               | Restricted to `jmc/footer`; insertable there, multiple allowed (one column each); no toggle or view script            |
| `jmc/footer-legal`    | Site credit, copyright notice with the current year, and links from the `legal` menu | Dynamic PHP              | Restricted to `jmc/footer`; direct inserter disabled; single instance; locked against removal in the footer part      |
| `jmc/header-cta`      | Optional header button, primary or secondary, linking to a page, URL, phone number or email address, or to the business phone, email or WhatsApp; see [Header call-to-action](#header-call-to-action) | Dynamic PHP               | Restricted to `jmc/navigation`; direct inserter disabled; single instance; locked against removal in the header part   |
| `jmc/navigation`      | Primary navigation rendered from a selected `wp_navigation` menu, with one level of submenus | Dynamic PHP + view script | Site chrome; direct inserter disabled; allows only `jmc/header-cta`, rendered as the last menu item                     |
| `jmc/heading`         | Semantic heading with configurable level                                           | Dynamic PHP               | Uses `jmc/variant` context; level defaults to `2` and is set from the **Heading level** sidebar control, which offers H2–H6 (H1 is left to the page title and hero; an existing unlocked H1 keeps the option so it can be moved down); `lockLevel` (default `false`) hides that control so templates and patterns can fix a heading's level (the hero H1s use it). It is editor-only: the saved `level` is rendered as is, never forced to `1`; insertable only inside `jmc/text-with-image`, `jmc/hero`, `jmc/cta-banner`, `jmc/service-grid` and `jmc/prose` (`ancestor`) |
| `jmc/list`            | Styled list of short points with icon, bullet or number markers                    | Dynamic PHP               | `listStyle` `icon` (default), `bullet` or `number`; `icon` from a fixed Lucide set; provides `jmc/listStyle` and `jmc/listIcon`; allows only `jmc/list-item`; insertable only inside `jmc/text-with-image`, `jmc/cta-banner` and `jmc/prose` (`ancestor`); renders nothing when empty; see [Lists](#lists) |
| `jmc/list-item`       | One point in a `jmc/list`                                                          | Dynamic PHP               | Restricted to `jmc/list`; bold, italic and links only; Enter starts the next item; renders nothing without visible text |
| `jmc/paragraph`       | Paragraph or small label text                                                      | Dynamic PHP               | `default` and `label` variations; uses `jmc/variant`; Enter starts a new paragraph where the section allows one; insertable only inside `jmc/text-with-image`, `jmc/hero`, `jmc/cta-banner`, `jmc/service-grid` and `jmc/prose` (`ancestor`) |
| `jmc/service-list`    | Linked cards for the published child pages of a parent page, or for chosen pages | Dynamic PHP               | Restricted to `jmc/service-grid`; direct inserter disabled; parent page, **Choose pages** toggle and ordered page picker; card heading level `2`–`6`, default `3`; editable link cue text, default “Learn more”; previewed in the editor with `ServerSideRender`; see [Services grid](#services-grid) |
| `jmc/site-logo`       | The theme's inline SVG logo, linked to the homepage                                | Dynamic PHP               | Site chrome; direct inserter disabled; locked against removal in the header part; colour variants are block styles (Follow palette, Brand, Mono dark, Mono light); see [Site logo](#site-logo) |
| `jmc/cta-banner`      | Call-to-action section with a heading, supporting copy, and one or more buttons     | Dynamic PHP               | Columns, Stacked and Contact Details variations (`layout`); palettes; left/right order (not stacked); defaults to inverse/right/columns; its two columns are fixed but their content is editable; see [Call-to-action banner](#call-to-action-banner) |
| `jmc/enquiry-form`    | Enquiry form section                                                               | Dynamic PHP + view script | Palettes; single instance; submits without reloading the page and works without JavaScript; stores and emails each enquiry; see [Enquiry form](#enquiry-form) |
| `jmc/hero`            | Page introduction with composable content and optional decorative background image | Dynamic PHP               | Single-instance support; provides `jmc/variant`; supports default, secondary, and inverse palettes; invalid values fall back to default; on child pages shows breadcrumbs in place of its label (`showBreadcrumbs`); see [Hero breadcrumbs](#hero-breadcrumbs) |
| `jmc/prose`           | Long-form text, such as a policy or statement, in a readable line length          | Dynamic PHP               | Palettes; defaults to default; unlocked: allows `jmc/heading`, `jmc/paragraph` and `jmc/list`, starting with an H2 and a paragraph; renders nothing when empty; new legal pages start with one; see [Prose](#prose) |
| `jmc/service-grid`    | Introductory content and service cards in one responsive grid              | Dynamic PHP               | Two locked Column children: the intro and `jmc/service-list`; palettes; defaults to default |
| `jmc/trust-credentials` | Strip of credential logos at the top of the site footer                        | Dynamic PHP               | Direct inserter disabled; allows only `jmc/credential-list`; placed and locked in the footer part; palettes, defaulting to the surrounding palette; renders nothing without logos |
| `jmc/text-with-image` | Composable text content paired with an image                                       | Dynamic PHP + view script | Palettes and left/right order; defaults to default/right; unlocked: allows `jmc/heading`, `jmc/paragraph`, `jmc/list` and `jmc/button` |

This table should be updated whenever a block is added, renamed, deprecated, or removed.

### Composition model

- Section blocks are assigned to `jmc-section` and are intended for direct insertion.
- Content blocks are used inside sections. Those authors add themselves (`jmc/heading`, `jmc/paragraph`, `jmc/button`, `jmc/buttons`, `jmc/list`) are in the inserter but declare an `ancestor` list, so they appear only inside the sections that use them and never at the top level of a page. Purely structural blocks such as `jmc/column` keep `supports.inserter: false`.
- `allowedBlocks`, `ancestor`, and block locking should keep editor composition valid without relying only on author training.
- A section's editor template must itself satisfy those rules: every block it seeds, at any depth, must be allowed there by its `parent` and `ancestor` lists. Templates bypass the check when they insert blocks, so nothing in the editor catches a mismatch. Each layout block keeps its templates in `template.ts` beside `edit.tsx`, and `src/blocks/layouts/templates.test.ts` checks them against every `block.json`.
- Section blocks use the registered `jmc-section` category. See [Metadata contracts](#metadata-contracts) for the category each group uses.

## Allowed blocks

`allowed_block_types_all` in `inc/blocks.php` limits what each editor context can insert. The lists come from `jmc_allowed_blocks_for_context()` in `inc/helpers/blocks.php`:

| Editor context                                         | Allowed blocks                                                                                                                                                                                          |
| ------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `core/edit-post` (posts and pages)                     | `jmc/*` only                                                                                                                                                                                            |
| `core/edit-site` (templates, template parts and menus) | `jmc/*`, the template blocks `core/template-part`, `core/group`, `core/post-content`, `core/post-title` and `core/site-title`, and the menu blocks `core/navigation-link` and `core/navigation-submenu` |
| Any other or unknown context (widgets, Customizer, …)  | `jmc/*` only, the same as the post editor                                                                                                                                                               |

- `jmc/*` covers every registered theme block; `supports.inserter`, `parent` and `ancestor` still decide where each one appears.
- The core template blocks are the ones the theme's templates and parts use. The menu blocks are what `jmc/navigation`, `jmc/footer-navigation` and `jmc/footer-legal` read from `wp_navigation` menus, which are edited in the Site Editor.
- `core/breadcrumbs` is rendered by `jmc/hero` on the server and is never inserted, so it is not listed.
- Synced patterns (`core/block`, `core/pattern`), other core blocks and plugin blocks are not allowed in any context.
- Allowing a block only affects inserting it: blocks already saved in content still render.
- If an earlier filter returned a list, only blocks on that list are considered; if it returned `false`, no blocks are allowed.

### Allowing more blocks

Plugin blocks are opt-in. Add them with the `jmc_allowed_blocks` filter, which receives the list and the context name:

```php
add_filter(
	'jmc_allowed_blocks',
	static function ( array $blocks, string $context ): array {
		if ( 'core/edit-post' === $context ) {
			$blocks[] = 'yoast/faq-block';
		}

		return $blocks;
	},
	10,
	2
);
```

When a template, part or pattern starts using a new core block, add it to `JMC_TEMPLATE_CORE_BLOCKS` (Site Editor) in `inc/helpers/blocks.php`. `tests/phpunit/Unit/BlockAllowlistTest.php` fails if a block used in `templates/` or `parts/` is not allowed in the Site Editor, or one used in `patterns/` is not allowed in the post editor. `tests/e2e/block-allowlist.spec.ts` checks the lists the real editors receive.

## Metadata contracts

### Conventions

Every `block.json` follows these rules. Each rule names the code it must agree with. The few names that differ on purpose are listed under [Deliberate exceptions](#deliberate-exceptions).

- **Schema.** `$schema` is `https://schemas.wp.org/trunk/block.json` and the file validates against it (`src/blocks/schema.test.ts`; see [testing](testing.md#block-metadata)). `apiVersion` is `3`, `textdomain` is `jmc-theme`, and `version` is the theme version the contract last changed in.
- **Name.** `jmc/<folder-name>`: the block's folder under `src/blocks/<group>/` matches the part after `jmc/`.
- **Category.** One registered category per group, registered in `inc/blocks.php`:

  | Group                    | Category      | Inserter title |
  | ------------------------ | ------------- | -------------- |
  | `src/blocks/layouts/`    | `jmc-section` | Sections       |
  | `src/blocks/content/`    | `jmc-content` | Content        |
  | `src/blocks/site/`       | `jmc-site`    | Site           |

  `src/blocks/registration.test.ts` checks that each block uses its folder's category and that `inc/blocks.php` registers it.
- **Placement.** A block authors add from the inserter either sits at the top level (sections) or declares `parent` (a direct child) or `ancestor` (anywhere inside). A block that only templates or patterns insert sets `supports.inserter: false`.
- **Attributes.** Every attribute declares a `type` and a `default`. The default is a valid value that both the editor and `render.php` accept. An attribute with a fixed set of values declares an `enum`, and the same values appear in the editor options, the PHP allowlist (`jmc_html_allowed_value()`) and the SCSS selectors. An attribute that neither `edit.tsx` nor `render.php` reads is removed, unless it is kept on purpose for a migration, which its `render.php` docblock says. (`jmc/footer-business` keeps five such attributes for the business settings upgrade.) `src/blocks/registration.test.ts` checks that every attribute declares a type and a default, and that the default is one of its `enum` values.
- **Text defaults.** Editable text defaults to `""`; the editor shows a placeholder instead. Visible defaults, such as a submit label, are real copy, never test values.
- **Examples.** Every block that can appear in the inserter has an `example`, with attributes and `innerBlocks` that render without notices, so the inserter preview shows realistic content. `src/blocks/registration.test.ts` checks that every block without `supports.inserter: false` has one. Blocks whose content comes from settings or the Media Library (`jmc/contact-details`, `jmc/credential`) use an empty example, which previews the live settings or the image picker.
- **Supports.** Declare only supports that differ from WordPress's defaults or that the render code implements. `anchor: true` means `render.php` outputs the anchor as the root `id`. `className` and `customClassName` default to `true`: a block that does not print `$attributes['className']` on its root sets `customClassName: false`. `html: false` on every block.
- **Root class.** The rendered root carries `jmc-<folder-name>`, the same class the editor's `useBlockProps()` adds; sections also carry `jmc-section`. Element and modifier classes are BEM: `jmc-<block>__<element>`, `jmc-<block>--<modifier>`. Palettes use the shared `jmc-palette--<palette>` classes. See [Deliberate exceptions](#deliberate-exceptions) for the blocks whose root is an element of something else.

### Inventory

Kept up to date with each block's `block.json`. All blocks are `apiVersion` 3, version `0.2.2`, text domain `jmc-theme`, dynamic, with `html: false`. Defaults are shown after `=`; `""` is an empty string. **Ex.** is whether the block has an `example`. Supports lists what is declared beyond `html: false`. Root class is the class the frontend root carries, with the editor's where it differs.

#### Sections (`src/blocks/layouts/`)

| Block | Category | Placement | Attributes | Ex. | Supports | Root class |
| --- | --- | --- | --- | --- | --- | --- |
| `jmc/cta-banner` | `jmc-section` | Top level | `palette` [default\|secondary\|inverse] = `inverse`; `order` [left\|right] = `right`; `layout` [columns\|stacked\|contact] = `columns` | Yes | anchor | `jmc-section jmc-cta-banner` |
| `jmc/enquiry-form` | `jmc-section` | Top level | `palette` [default\|secondary\|inverse] = `default`; `submitText` string = `Send enquiry` | Yes | anchor, multiple: false | `jmc-section jmc-enquiry-form` |
| `jmc/hero` | `jmc-section` | Top level | `imageId` number = `0`; `imageUrl` string = `""`; `variant` [hero] = `hero`; `palette` [default\|secondary\|inverse] = `default`; `showBreadcrumbs` boolean = `true` | Yes | anchor, multiple: false | `jmc-section jmc-hero` |
| `jmc/prose` | `jmc-section` | Top level | `palette` [default\|secondary\|inverse] = `default` | Yes | anchor | `jmc-section jmc-prose` |
| `jmc/service-grid` | `jmc-section` | Top level | `palette` [default\|secondary\|inverse] = `default` | Yes | anchor | `jmc-section jmc-service-grid` |
| `jmc/text-with-image` | `jmc-section` | Top level | `palette` [default\|secondary\|inverse] = `default`; `order` [left\|right] = `right`; `imageId` number = `0`; `imageUrl` string = `""` | Yes | anchor | `jmc-section jmc-text-with-image` |
| `jmc/trust-credentials` | `jmc-section` | Footer part only (inserter: false) | `palette` [default\|secondary\|inverse] = `default` | Yes | anchor, inserter: false | `jmc-section jmc-trust-credentials` |

#### Content (`src/blocks/content/`)

| Block | Category | Placement | Attributes | Ex. | Supports | Root class |
| --- | --- | --- | --- | --- | --- | --- |
| `jmc/button` | `jmc-content` | ancestor: text-with-image, hero, buttons | `text` string = `""`; `buttonType` [primary\|secondary] = `primary`; `link` object = `{url: "", opensInNewTab: false}`; `linkType` [link\|phone\|email\|whatsapp] = `link`; `emailSubject`, `emailBody`, `whatsappMessage` string = `""` | Yes | anchor | `jmc-button` |
| `jmc/buttons` | `jmc-content` | ancestor: cta-banner | none | Yes | customClassName: false | `jmc-buttons` |
| `jmc/column` | `jmc-content` | Templates only (inserter: false) | none | No | customClassName: false, inserter: false | `jmc-section__column` |
| `jmc/contact-details` | `jmc-content` | parent: column | `showPhone`, `showWhatsApp`, `showEmail`, `showHours`, `showServiceArea` boolean = `true` | Yes | — | `jmc-contact-details` |
| `jmc/credential` | `jmc-content` | parent: credential-list | `imageId` number = `0`; `link` object = `{url: "", opensInNewTab: false}` | Yes | anchor, reusable: false | `jmc-credential` |
| `jmc/credential-list` | `jmc-content` | parent: trust-credentials (inserter: false) | none | No | anchor, reusable: false | `jmc-credential-list` |
| `jmc/heading` | `jmc-content` | ancestor: text-with-image, hero, cta-banner, service-grid, prose | `text` string = `""`; `level` [1–6] = `2`; `lockLevel` boolean = `false` | Yes | anchor | `jmc-heading` |
| `jmc/list` | `jmc-content` | ancestor: text-with-image, cta-banner, prose | `listStyle` [icon\|bullet\|number] = `icon`; `icon` [check\|circle-check\|shield-check\|plus\|zap\|arrow-right] = `check` | Yes | anchor, reusable: false | `jmc-list jmc-list--<listStyle>` |
| `jmc/list-item` | `jmc-content` | parent: list | `text` string = `""` | Yes | anchor, reusable: false, splitting | `jmc-list__item` |
| `jmc/paragraph` | `jmc-content` | ancestor: text-with-image, hero, cta-banner, service-grid, prose | `text` string = `""`; `variant` [default\|label] = `default` | Yes | anchor, splitting | `jmc-paragraph` |
| `jmc/service-list` | `jmc-content` | ancestor: service-grid (inserter: false) | `headingLevel` [2–6] = `3`; `source` [children\|chosen] = `children`; `parentId` number = `0`; `moreText` string = `""`; `pageIds` array = `[]` | No | anchor, inserter: false, reusable: false | `jmc-service-list` |

#### Site chrome (`src/blocks/site/`)

| Block | Category | Placement | Attributes | Ex. | Supports | Root class |
| --- | --- | --- | --- | --- | --- | --- |
| `jmc/footer` | `jmc-site` | Footer part only (inserter: false) | `palette` [default\|secondary\|inverse] = `default` | Yes | inserter: false, multiple: false | `jmc-footer__inner` |
| `jmc/footer-business` | `jmc-site` | parent: footer (inserter: false) | `companyName`, `address`, `phone`, `email`, `serviceArea` string = `""` (legacy, migration only) | Yes | inserter: false, multiple: false | `jmc-footer-business` |
| `jmc/footer-legal` | `jmc-site` | parent: footer (inserter: false) | `copyrightHolder` string = `""` | Yes | inserter: false, multiple: false | `jmc-footer-legal` |
| `jmc/footer-navigation` | `jmc-site` | parent: footer | `navigationId` number = `0` | Yes | — | `jmc-footer-navigation` |
| `jmc/header-cta` | `jmc-site` | parent: navigation (inserter: false) | Same as `jmc/button` | Yes | inserter: false, multiple: false | `jmc-header-cta` |
| `jmc/navigation` | `jmc-site` | Header part only (inserter: false) | `navigationId` number = `0` | Yes | customClassName: false, inserter: false | `jmc-navigation` |
| `jmc/site-logo` | `jmc-site` | Header part only (inserter: false) | none; colour via block styles default, brand, mono-dark, mono-light | Yes | inserter: false | `jmc-site-logo` |

### Deliberate exceptions

These differ from the [root class convention](#conventions) on purpose:

- `jmc/column` (`jmc-section__column`) and `jmc/list-item` (`jmc-list__item`) are elements of their parent block.
- `jmc/footer` (`jmc-footer__inner`, with `jmc-footer__container` inside) is an element of the `<footer class="jmc-footer">` template part that holds it, so the page has one `jmc-footer` root.

## Patterns

Theme patterns are unsynced starting points built from the blocks above, one PHP file per pattern under `patterns/`. WordPress registers them from their file headers; `inc/patterns.php` registers the categories they use. Naming, categories, locking, placeholder and accessibility rules are in the [pattern taxonomy and registration decision](architecture/pattern-taxonomy-and-registration.md).

| Pattern                     | Category | Built from                                                                                   |
| --------------------------- | -------- | -------------------------------------------------------------------------------------------- |
| `jmc/hero`                  | Heroes   | `jmc/hero`: label, the page's H1, a paragraph and a Phone Button                              |
| `jmc/service-introduction`  | Services | `jmc/text-with-image`: label, H2, two paragraphs and a Phone Button beside an image           |
| `jmc/why-choose-us`         | Trust    | `jmc/text-with-image` (secondary, image left): label, H2, paragraph, a ticked `jmc/list` and a Phone Button |
| `jmc/call-to-action`        | Calls to action | `jmc/cta-banner`: H2 beside a paragraph, a Phone Button and a secondary button linking to `/services/` |
| `jmc/contact-details`       | Contact, Calls to action | `jmc/cta-banner` (Contact Details): H2 and paragraph beside `jmc/contact-details` |
| `jmc/services-landing`      | Services | Starter content for the Services page: hero, `jmc/service-grid`, why choose us and contact details, each locked; see [Services templates](#services-templates) |
| `jmc/service-page`          | Services | Starter content for a service page: hero, service introduction, why choose us and call to action, each locked; see [Services templates](#services-templates) |
| `jmc/home-page`             | Heroes, Services | Starter content for the homepage: hero, service introduction, `jmc/service-grid`, why choose us and contact details, each locked; see [Page templates](#page-templates) |
| `jmc/contact-page`          | Contact  | Starter content for the Contact page: hero, enquiry form, contact details and call to action, each locked; see [Contact and 404 templates](#contact-and-404-templates) |

- Copy is lorem ipsum until client copy replaces it ([#135](https://github.com/John-McPherson/jm_wp_theme/issues/135)).
- Buttons use the Phone Button variation, so numbers come from [Settings → Business](#business-contact-settings) and a button renders nothing until a phone number is set. Contact details follow the same settings and the block's [empty state](#contact-details); the only fixed link is the canonical `/services/` page.
- Patterns ship without images; editors choose one after inserting.
- There is no services listing pattern: insert `jmc/service-grid`, whose layout is locked and whose cards come from the service pages (see [Services grid](#services-grid)). The `jmc/services-landing` starter pattern includes the grid as-is, with no card content.
- WordPress caches the list of pattern files. Set `WP_DEVELOPMENT_MODE` to `theme` locally so new or renamed patterns appear without bumping the theme version (see [development](development.md#debugging)).
- `tests/phpunit/Unit/PatternsTest.php` checks every pattern's header, categories and markup against each block's `block.json`; see [testing](testing.md#php-regression-tests).

## Page templates

`templates/front-page.html` and `templates/page.html` render pages. WordPress uses the front-page template for the page set as the homepage in **Settings → Reading** (choose **A static page**; the theme has no blog listing, so a "latest posts" homepage is not supported), and the page template for every other page. Anything else still falls back to `templates/index.html` until its own template exists.

Both templates have the same structure:

```text
header template part   <header class="jmc-header">
<main class="site-main">
  page title           <h1 class="jmc-page-title">  (core Post Title, level 1)
  page content         core Post Content: the page's sections
</main>
footer template part   <footer class="jmc-footer">
```

They are separate files so the homepage can be changed in the Site Editor (its front-page template, under **Appearance → Editor → Templates**) without changing every other page. Neither template holds copy: the page's own title and content fill them.

- **One main landmark.** `<main>` is the only main landmark, so WordPress's automatic skip link targets it.
- **One H1.** The page title is the H1, and sections in the content start at H2. A `jmc/hero` section seeds its heading as H1 with `lockLevel`, which hides the level control so authors can't change it, so on a page whose content contains a hero, `inc/templates.php` omits the template's title and the hero's heading names the page instead (`jmc_filter_page_title()` on `render_block_core/post-title`; only level-one titles are affected). Start a homepage, or any page that needs a visual introduction, with the **Hero** pattern.
- **Content widths.** Sections in the content are full width and centre their own containers, so the content wrapper adds no width constraint. The title uses the same width as section content: the page margin on narrow screens, and the section container width (`--jmc-container-l`) centred on wide ones. Long titles wrap rather than overflow.
- **Missing content.** A page without a title or content renders the parts that exist. When a page has no sections (empty or plain content), the main landmark keeps space above the footer. A page with no title and no hero has no H1, so always give pages a title.

To build the homepage, create the page you will set as the homepage and choose the **Home page** starter pattern (`jmc/home-page`) when WordPress offers patterns for the new page (`Block Types: core/post-content`, `Post Types: page`). It seeds the standard sections in order: **Hero** (the page's H1), a service introduction, the **Service Grid**, **Why choose us** and **Contact details**. Each section is locked against moving and removal; all copy is editable. Replace the lorem ipsum placeholder copy before publishing. The pattern is copied into the page, so the homepage's content stays in the page record rather than the template. For an existing homepage, insert the sections from the pattern inserter instead.

Once a template has been saved in the Site Editor, the saved copy overrides the theme file. Reset the template to pick up later changes to the theme file.

`tests/phpunit/Unit/PageTemplatesTest.php` and `PageTitleTest.php` cover these contracts; see [testing](testing.md#php-regression-tests).

## Contact and 404 templates

Each template is the `header` part, one `<main class="jmc-main">` group, and the `footer` part. Everything visible between the header and footer sits inside `<main>`, which WordPress also uses as the skip link's target. Edit them in **Appearance → Editor → Templates**; once saved there, the saved copy overrides the theme file, so reset the template to pick up later theme changes.

| Template            | Used for                                                                 | Sections                                                                                                                                                       |
| ------------------- | ------------------------------------------------------------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `page-contact.html` | The page with the `contact` slug, and any page given the **Contact** template (`customTemplates` in `theme.json`) | The page's own content (`core/post-content`, locked), seeded by the `jmc/contact-page` starter pattern: `jmc/hero` (label, H1, intro), `jmc/enquiry-form`, contact details (H2 beside the business contact details) and a call to action |
| `404.html`          | Pages that don't exist, and every front-end search (see [Site search](#site-search)) | `jmc/hero` (label, H1, explanation, a **Go to the homepage** button) and a `jmc/cta-banner` with its own copy (H2 "Can’t find what you need?", a **Call us** phone button and a **View our services** link); it does not use the call-to-action pattern, whose copy is placeholder |

- **Contact sections.** The ticket asked for "the agreed contact sections"; with no other record of what was agreed, the starter pattern uses the enquiry form, the business contact details and a closing call to action. The business name and address are in the footer on every page. All contact details come from [Settings → Business](#business-contact-settings), so neither the template nor the pattern holds any.
- **Page content.** The contact template is layout only: the header, one `<main>` holding the page's own content, and the footer. The Contact page owns its copy. When a new page is created, the `jmc/contact-page` starter pattern (`Block Types: core/post-content`, `Post Types: page`) is offered; it seeds the sections, each locked against moving and removal, with all copy editable in the page editor. Pick it for the Contact page, which gets the template through its `contact` slug or the **Contact** template.
- **Placeholder copy.** The starter pattern's hero is real copy, but its contact-details and call-to-action sections use the same lorem ipsum as their patterns. It becomes page content when the pattern is chosen, so replace it in the page editor before publishing ([#135](https://github.com/John-McPherson/jm_wp_theme/issues/135)). The 404 text is real interface copy.
- **Fixed links.** Links are site-relative (`/` in the 404 hero, `/services/` in the 404's call to action), which assumes WordPress is installed at the domain root and the Services page keeps its slug.
- `tests/phpunit/Unit/ContactNotFoundTemplatesTest.php` checks the landmarks, heading flow (patterns expanded), that no template offers search, block contracts and each template's sections; see [testing](testing.md#php-regression-tests).

## Site search

Site search is turned off: the site is small enough that its navigation, the Services page and the 404 page's links cover what search would, and a good search would need its own results design, relevance tuning and testing. `inc/search.php` answers every front-end search request (`?s=`) as not found, with a 404 status, no caching and the theme's 404 template, so no results page is shown or indexed. No template offers a search form, and the theme has no search template. Searches in the admin and the REST API, including the editor's link search, still work.

To bring search back, remove `inc/search.php` (and its `require_once` in `functions.php`), then add a `search.html` template and search forms with visible labels and text buttons.

## Adding a block

1. Create the source directory and `block.json`.
2. Use the `jmc/<name>` namespace and the category for its folder (see [Conventions](#conventions)).
3. Define attributes with valid defaults and explicit types.
4. Implement and type the editor component.
5. Implement server rendering and validate every incoming attribute.
6. Use existing PHP components for reusable markup.
7. Add block styles and ensure the editor imports them where required. Wrap rules in a theme layer (usually `@layer blocks`) and do not `@use` `scss/layers`; the layer order is printed globally by `inc/enqueue.php`. Style only the block's own classes: if a block relies on another block's styles, list that block's style handle in `block.json` (for example `"style": ["jmc-button-style", "file:./style-index.css"]`) instead of copying its rules.
8. Run `npm run build` and confirm compiled metadata exists under `build/js/blocks`.
9. Test empty, default, populated, and deliberately invalid attributes.
10. Test responsive layouts, all supported palettes, keyboard operation, and editor/frontend parity.
11. Add the block to this document.

## Palette and variant policy

Palettes are semantic presentation contracts, not arbitrary colour choices. A block must expose only palettes it can render accessibly. The default stored in `block.json`, options shown in the editor, PHP allowlist, and SCSS selector must agree exactly.

### Hero palette contract

The Hero block uses the same palette vocabulary in `block.json`, editor controls, PHP validation, and frontend classes:

| Attribute value | Frontend class |
| --- | --- |
| `default` | No additional palette class |
| `secondary` | `jmc-palette--secondary` |
| `inverse` | `jmc-palette--inverse` |

The omitted and declared default value is `default`. PHP treats unexpected palette input as `default`, so malformed or legacy content renders without an undefined-key notice and without an additional palette class. When changing this contract, verify the omitted value, every supported value, and malformed input under WordPress debug mode in both the editor and frontend.

### Hero breadcrumbs

On a page with a parent, the Hero shows the core Breadcrumbs trail at the top of `.jmc-hero__text`, in place of its label. It is the page's only breadcrumb trail: templates add none of their own.

| | |
| --- | --- |
| Setting | **Breadcrumbs → Show breadcrumbs** in the block sidebar (`showBreadcrumbs`, boolean, default `true`). Only `false` turns it off; malformed values count as on. |
| Where it shows | Pages with a parent (`wp_get_post_parent_id()`), read from the `postId` and `postType` block context. Top-level pages, the front page, templates and patterns show no trail. When core renders no trail, the hero renders unchanged. |
| Trail | Core Breadcrumbs with `showHomeItem: false` and the `jmc-hero__breadcrumbs` class, built from the native page ancestry with `aria-current="page"` on the current item. `inc/breadcrumbs.php` (`jmc_breadcrumbs_home_icon()` on `render_block_core/breadcrumbs`) adds the home link back as the first item: the `jmc/house` icon, hidden from assistive technology, in a link named "Home". The filter only changes trails with that class. |
| Label | The first `jmc/paragraph` with the `label` variant is not rendered while the trail shows. It stays saved, so it returns when breadcrumbs are off. |
| Presentation | Set like the label (H5, uppercase). Ancestors use `--jmc-text-color` and underline on hover; the current page uses `--jmc-text-highlight` and is not a link. Both follow the hero palette and reach 4.5:1 on default, secondary and inverse. Links are at least 24px tall (the home link a 24px square) and show a 2px highlight outline on focus. |
| Editor | The sidebar toggle, and a server-rendered preview of the same trail (including the home icon) for the page being edited, inert so its links stay in the editor. The label is hidden while the preview shows. The preview follows the saved parent, so a changed parent shows after saving. |

Variants change structural presentation. If descendants require the value, provide it through block context with a namespaced key such as `jmc/variant` rather than copying attributes through unrelated blocks.

## Primary navigation

`jmc/navigation` renders the header menu from the `wp_navigation` menu chosen in its sidebar. The theme writes all of the public markup, ARIA, CSS and JavaScript; none of `core/navigation`'s front-end markup, styles or overlay is used.

### Editing the menu

Edit the menu in **Appearance → Editor → Navigation**. Primary items are **Custom Link** or **Page Link** items; to give one a submenu, use **Add submenu** on it, or add a **Submenu** item, and add links inside it. Two levels are supported:

- A primary item needs a label. It needs a URL too, unless it has a submenu: a submenu parent without a URL is a heading for its links rather than a page.
- Submenu links need a label and a URL. Items without them are skipped.
- A submenu with no usable links renders as a plain link, or is dropped when it has no URL either.
- Submenus nested deeper than one level are not supported. Their links are moved up into the parent submenu, in menu order, so they stay reachable, and the `jmc_navigation_unsupported_depth` action fires with the block that nested too deeply, so the problem can be logged.
- Other block types in the menu are skipped.

`jmc_get_navigation_tree()` (`inc/helpers/navigation.php`) normalises the menu into primary items, each with a `children` list. The footer menus keep using `get_navigation_links()`, which flattens submenus.

### Markup

Each primary item is an `<li class="jmc-navigation__item">`. A submenu parent also gets `jmc-navigation__item--has-submenu`, and contains:

- the parent link (`<a class="jmc-navigation__link">`), which stays a normal link; or, for a parent without a URL, its label as `<span class="jmc-navigation__label">`;
- a separate disclosure `<button type="button" class="jmc-navigation__submenu-toggle">` with `aria-expanded` and an `aria-controls` pointing at the submenu. A toggle beside a link is named "{label} submenu" with visually hidden text; a toggle for a parent without a URL shows the label itself (and gets `jmc-navigation__submenu-toggle--label`). The chevron is decorative;
- the submenu, a nested `<ul class="jmc-navigation__submenu">` whose ID comes from `wp_unique_id()`, so it never collides with the primary list's ID or another submenu's.

The current page's link gets `aria-current="page"` at either level; custom links never do. The parent of the current page gets `jmc-navigation__item--current-ancestor` and is shown bold. Labels and URLs are escaped.

### Behaviour

`view.ts` runs the primary menu toggle and hands submenus to `NavigationSubmenus` (`submenus.ts`). The desktop layout starts at the `$tablet` breakpoint (768px).

- **Desktop:** each submenu is a dropdown below the header, its top on the header's bottom edge and its links in line with the parent label. Hovering the parent item with a mouse opens it, and it closes 300ms after the mouse leaves, so the pointer can cross into the panel. The toggle opens and closes it by click, Enter or Space, so hover is never the only way in; a submenu opened with the toggle stays open when the mouse leaves. Touch and pen pointers never trigger hover, so a tap only toggles once. Only one submenu is open at a time. Escape closes it, and returns focus to its toggle when focus was inside it; Escape again closes the mobile menu as before. Moving focus out of the item, or clicking outside it, also closes it. A submenu on the last item opens towards the start so it stays on the page.
- **Mobile:** submenus are always expanded inside the open primary menu, indented under their parent, and the toggles are hidden. Labels for parents without a URL show as plain text. The open menu scrolls when it is taller than the screen.
- **Crossing the breakpoint** resets submenus: closed on desktop, expanded on mobile.
- **Without JavaScript:** submenus are not hidden in the server markup, so every link stays visible and reachable. The toggles are hidden and the labels shown; on mobile the primary list sits open in the header, and on desktop the submenus sit under their parents.
- **No-JavaScript styles** sit under `@media (scripting: none)`, not a class the view script removes, so a visitor with JavaScript gets the enhanced layout (menu toggle on mobile, submenus closed behind their toggles on desktop) from the first paint and the header never collapses after load. Every supported browser has the `scripting` media feature; an older browser without it and with JavaScript off shows the enhanced layout, without a working toggle.
- Closed submenus are `hidden`, so focus never moves into them.
- **Hover and focus:** primary links, submenu links (in the dropdown and the mobile menu) and submenu toggles share the footer's link hover and keyboard-focus treatment (the `link-hover` mixin): `--jmc-text-highlight` and an underline, with no transition under reduced motion. The toggle's chevron is drawn in `currentcolor`, so it changes with the label. The current page stays bold and ignores the pointer, so it never looks hovered. The highlight meets 4.5:1 on every palette background the header and dropdown use (lowest 4.73:1).

### Editor preview

The editor renders the same markup as `render.php`, in the state `view.ts` leaves it in, so the header template part looks the same in the Site Editor as on the site at every breakpoint. The block's own element is the `<nav class="jmc-navigation">`, inside `.jmc-header-inner` as on the frontend, and there is no editor-only stylesheet: `style.scss` lays out both.

- `edit.tsx` reads the chosen `wp_navigation` record (saved content, in the edit context), parses it with `parse()` from `@wordpress/block-serialization-default-parser` (the same block shape as PHP's `parse_blocks()`), and normalises it with `navigationTree()` (`src/utils/navigationTree.ts`), which mirrors `jmc_get_navigation_tree()`. Keep the two in step; their unit tests share the same cases. Choosing another menu updates the preview straight away, without a server request.
- The header call to action is the inner-blocks container, rendered as the last `<li class="jmc-navigation__item jmc-navigation__item--cta">` of the list, so it stays selectable and editable. On the frontend that item is left out when the button renders nothing; the editor always shows it.
- Submenus are closed (`hidden`), behind their toggles, on desktop; below the tablet breakpoint the menu toggle shows and the list is clipped closed, as on the site. The preview has no open state, so at mobile widths select the call to action from the List View.
- Menu items and the menu toggle are `inert`, so clicking a link selects the block instead of leaving the editor. The current-page states (`aria-current`, `--current-ancestor`) need a front-end request, so the editor never shows them.
- While the menu loads, the list shows a spinner; when no menu is chosen or it has no usable links, the editor shows only the call to action, where the frontend renders nothing.

## Header call-to-action

`jmc/header-cta` is placed in `parts/header.html` as the only inner block of `jmc/navigation`, which renders it as the last `<li>` of the menu list. It therefore appears at the end of the desktop menu and inside the mobile dropdown, and it shares the dropdown's open, close, and Escape behaviour.

It is a small [button](#buttons) with the same attributes and behaviour as `jmc/button`:

| Attribute | Values |
| --- | --- |
| `text` | The label |
| `buttonType` | `primary` (default) or `secondary` (`jmc-button--secondary`) |
| `linkType` | `link` (default), `phone`, `email` or `whatsapp`, chosen with the block variations below; see [Link types](#link-types) |
| `link` | The button's own `{ url, opensInNewTab }`, used by `link` buttons and validated as in [Link validation](#link-validation), so `mailto:` links are accepted |
| `emailSubject`, `emailBody`, `whatsappMessage` | Optional [pre-filled messages](#pre-filled-messages) |

Both blocks resolve these with `jmc_button_link_args()` (`inc/helpers/button.php`) and edit them with `ButtonEditor` (`src/components/ButtonEditor.tsx`). Like `jmc/button`, the link type is chosen with block variations, switched from the block's variation control: **Header Call to Action** (`link`, the default), **Header Phone Button**, **Header Email Button** and **Header WhatsApp Button**. The block is never inserted, so the variations are scoped to `transform` only. Header CTAs saved before these attributes existed (only `text` and `link`) render as primary `link` buttons, unchanged.

The button is rendered by the `button-link` component with the classes `jmc-button--small jmc-header-cta`, then the style class, then any custom class. `jmc-button--small` changes only sizing, so the secondary style keeps the header layout at every breakpoint, in the desktop menu and the mobile dropdown alike (see [Button sizes](#button-sizes)).

The block renders nothing when the label is empty, when a `link` button's destination is missing, malformed or rejected, or when a phone, email or WhatsApp button's business detail is missing or invalid. New-tab handling follows [Button links](#button-links): telephone and email links never open in a new tab.

The block is not insertable, so a site whose header template part has been customised in the Site Editor does not pick it up from `parts/header.html`. Either reset the header template part, or add `<!-- wp:jmc/header-cta {"lock":{"remove":true}} /-->` inside the `jmc/navigation` block of the saved part.

## Site logo

`jmc/site-logo` prints the theme's logo artwork inline, so its colours come from theme tokens and follow the surrounding palette. It replaces the core Site Logo block in `parts/header.html`; no logo is uploaded and SVG uploads stay disabled.

**Artwork.** The source is `src/assets/svgs/logo.svg`, copied to `build/assets/svgs/logo.svg` by `npm run build:assets`. It holds three groups of paths, each with a class and no colour: `jmc-site-logo__primary` (the A, M and C letters), `jmc-site-logo__accent` (the A's crossbar and the two rules beside the wordmark) and `jmc-site-logo__secondary` (the ELECTRICAL SOLUTIONS wordmark). Its `viewBox` is cropped to the artwork, and its `width` and `height` give the browser the aspect ratio before the CSS loads, so the header does not shift. When replacing the artwork, keep the three classes, keep the root's `class`, `aria-hidden` and `focusable` attributes, and remove any `<style>`, `fill`, `style` or hex colours.

**Escaping.** `render.php` reads the file through `jmc_get_inline_svg()` (`inc/helpers/svg.php`), which filters it with `wp_kses()` and `jmc_svg_allowed_html()`: only `<svg>`, `<g>` and `<path>`, with only sizing, class, path-data and ARIA attributes. Scripts, styles, event handlers, links, `<use>` and presentation colours are removed.

**Accessibility.** The link is named by the Site Title in a visually hidden span (or "Home" when the title is empty); the SVG is `aria-hidden="true"` and `focusable="false"` with no `<title>`, so the name is announced once. The link has `rel="home"` and a 2px `--jmc-text-highlight` focus outline.

**Missing artwork.** The header always shows the logo and has no Site Title text. If the artwork is missing from the build, the block renders nothing rather than an empty link.

**Colours.** Each group fills from a token: `--jmc-logo-primary`, `--jmc-logo-accent` and `--jmc-logo-secondary`. They default in the semantic tokens and are reassigned in each palette, so a logo inside `jmc-palette--secondary` or `jmc-palette--inverse` changes with no extra markup. Every value aliases a `--jmc-color-*` token, which aliases the `theme.json` palette, so palette edits and global style variations reach the logo. Choose a variant in the Site Editor under the block's **Styles**:

| Style | Primary (letters) | Accent | Secondary (wordmark) | Use on |
| --- | --- | --- | --- | --- |
| Follow palette (default), `default` palette | `brand-900` | `accent-500` | `base-600` | Any palette |
| Follow palette, `secondary` palette | `brand-900` | `accent-600` | `base-600` | |
| Follow palette, `inverse` palette | `base-50` | `accent-300` | `base-300` | |
| Brand (`is-style-brand`) | `brand-900` | `accent-500` | `base-600` | Light palettes (`default`, `secondary`) |
| Mono dark (`is-style-mono-dark`) | `brand-900` | `brand-900` | `brand-900` | Light palettes |
| Mono light (`is-style-mono-light`) | `base-50` | `base-50` | `base-50` | Dark palettes (`inverse`) |

Non-text contrast (WCAG 1.4.11, minimum 3:1) of each part against the palette background, from the `theme.json` colours (`base-100` default, `accent-100` secondary, `brand-900` inverse):

| Style | Background | Primary | Accent | Secondary |
| --- | --- | --- | --- | --- |
| Follow palette | default | 14.67 | 3.65 | 6.24 |
| Follow palette | secondary | 13.43 | 4.92 | 5.71 |
| Follow palette | inverse | 15.47 | 8.35 | 10.69 |
| Brand | default | 14.67 | 3.65 | 6.24 |
| Brand | secondary | 13.43 | 3.35 | 5.71 |
| Mono dark | default | 14.67 | 14.67 | 14.67 |
| Mono dark | secondary | 13.43 | 13.43 | 13.43 |
| Mono light | inverse | 15.47 | 15.47 | 15.47 |

Brand and Mono dark fail on `inverse` (the letters are 1.00:1), and Mono light fails on light palettes (1.05:1 on `default`), so use them only where the table says. The artwork's original gold (`accent-400`) is 2.65:1 on `base-100`, which is why the light palettes use `accent-500` and `accent-600`. The ratios above are for palette 1; `npm run test:contrast` checks the Follow palette mapping in every colour palette.

**Sizing.** The header sets the logo's width to a fixed `9.5rem`; elsewhere it is `13rem`, capped at its container. The logo always keeps `--jmc-padding-xs` of clear space above and below.

**Editor.** The editor previews the server render (see [Editor previews](#editor-previews)), so the Site Editor shows the same artwork and colours. A header part customised in the Site Editor before this block existed keeps the core Site Logo block; reset the part, or replace `<!-- wp:site-logo /-->` with `<!-- wp:jmc/site-logo {"lock":{"remove":true}} /-->`.

## Call-to-action banner

`jmc/cta-banner` is an insertable section for a closing call to action: a heading, supporting copy, and one or more contact actions. It starts from a template of two `jmc/column` blocks:

```text
jmc/cta-banner
├── jmc/column
│   └── jmc/heading (level 2)
└── jmc/column
    ├── jmc/paragraph
    └── jmc/buttons
        └── jmc/button (one or more)
```

The section is locked with `templateLock: 'insert'`, so the two columns cannot be added or removed (they can be reordered, though the `order` setting is the usual way to swap sides). Each column unlocks its own content: `jmc/column` looks up its parent and, inside `jmc/cta-banner`, sets `templateLock: false` and allows `jmc/heading`, `jmc/paragraph`, `jmc/list`, `jmc/buttons` and `jmc/contact-details`. Authors can therefore add, remove and reorder content in either column; the template is only the starting content. `jmc/buttons` is unlocked too, so buttons can be added, removed, and reordered inside it.

The section does not use a full lock because a fully locked block re-syncs its inner blocks to the template, recursively, which would discard anything an author adds to a column. Columns in other sections, such as `jmc/service-grid`, are unaffected and keep their section's lock.

The **CTA Banner (Contact Details)** variation uses a different template, with no buttons:

```text
jmc/cta-banner (layout: contact)
├── jmc/column
│   ├── jmc/heading (level 2)
│   └── jmc/paragraph
└── jmc/column
    └── jmc/contact-details
```

### Attributes

| Attribute | Values | Default | Output |
| --- | --- | --- | --- |
| `layout` | `columns`, `stacked`, `contact` | `columns` | `stacked` adds `jmc-cta-banner--stacked`; `contact` adds `jmc-cta-banner--contact` |
| `palette` | `default`, `secondary`, `inverse` | `inverse` | No class, `jmc-palette--secondary`, or `jmc-palette--inverse` |
| `order` | `left`, `right` | `right` | `jmc-cta-banner--order-left` or `jmc-cta-banner--order-right` on the section; not used by the stacked layout |

Unknown or malformed values fall back to the default. The `layout` attribute is exposed as three block variations, **CTA Banner** (columns, the default), **CTA Banner (Stacked)** and **CTA Banner (Contact Details)**, which can be chosen in the inserter or switched from the block's variation control.

- **Columns** stacks the two columns on narrow screens and places them side by side from the `$tablet` width. `order` decides which side the copy and buttons sit on; the editor labels it **Buttons Left** / **Buttons Right**.
- **Contact Details** stacks on narrow screens. From `$tablet` it gives the heading and copy two-thirds of the width and the contact details one-third, and bottom-aligns the details with the copy. `order` places the details column; the editor labels it **Contact Details Left** / **Contact Details Right**, and the default puts the details on the right. Fractions are used rather than content sizing, because section columns are `inline-size` containers and report no content width to the grid. Switching an existing banner to or from this variation rebuilds its columns from the new template (the editor does this explicitly, since the section no longer re-syncs), discarding their content; undo restores it.
- **Stacked** keeps one centred column at every width, limited to `--jmc-container-sm`, with the heading above the copy and centred buttons. `order` has no effect and its control is hidden.

### Empty content

Headings, paragraphs, buttons, and the buttons group each render nothing when empty. The banner then removes any column left with no content, so it does not hold an empty grid cell, and a remaining single column spans the full width. When nothing is left, the banner renders nothing at all. The editor still shows the template's placeholders.

### Migrating existing banners

Banners saved before `jmc/buttons` was introduced hold `jmc/button` directly in the second column. They keep rendering on the frontend, and, now that the section no longer re-syncs to its template, they keep that button in the editor too. A bare button is not one of the blocks a CTA column allows, so it can be edited but not duplicated or moved; to add more buttons, insert a **Buttons** group, recreate the button inside it, and remove the old one.

## Buttons

`jmc/button` renders a single `.jmc-button` link through the `button-link` component. It is in the inserter only inside `jmc/text-with-image`, `jmc/hero` and `jmc/buttons` (its `ancestor` list). Inside `jmc/buttons`, new buttons are usually added from the group's **+** menu (**Button**, **Phone button**, **Email button**, or **WhatsApp button**), which presets the link type. Its `buttonType` attribute selects `primary` (default) or `secondary` (`jmc-button--secondary`).

The render resolves the button's style, destination and icon with `jmc_button_link_args()` (`inc/helpers/button.php`), and the editor is `ButtonEditor` (`src/components/ButtonEditor.tsx`). [`jmc/header-cta`](#header-call-to-action) shares both.

### Link types

`linkType` decides where the button links. It is exposed as four block variations that can be switched from the block's variation control:

| `linkType` | Variation | Destination |
| --- | --- | --- |
| `link` (default) | Button | The button's own `link` (`{ url, opensInNewTab }`), edited from the toolbar |
| `phone` | Phone Button | The site-wide business phone number |
| `email` | Email Button | The site-wide business email address |
| `whatsapp` | WhatsApp Button | A WhatsApp chat (`https://wa.me/<digits>`) with the site-wide WhatsApp number |

Unknown values fall back to `link`. Phone, email and WhatsApp buttons have no link toolbar; their sidebar shows the shared detail instead (see [Business contact settings](#business-contact-settings)). New phone, email and WhatsApp buttons start with the labels "Call us", "Email us" and "Message us on WhatsApp".

WhatsApp buttons show the WhatsApp logo (`jmc/whatsapp`) before their label, through the `button-link` component's optional `icon` argument. It is decorative and takes the button's text colour; see [Brand icons](#brand-icons). In the editor the variation and the **+** menu use the same logo (`src/components/WhatsAppIcon.tsx`), because `block.json` icons can only name a Dashicon.

### Pre-filled messages

Email and WhatsApp buttons can carry their own optional message, set in the button's **Pre-filled Message** panel. The visitor can change it before sending.

| Attribute | Used by | Added to the link as |
| --- | --- | --- |
| `emailSubject` | Email buttons | `subject=` (single line) |
| `emailBody` | Email buttons | `body=`, line breaks as `%0D%0A` (RFC 6068) |
| `whatsappMessage` | WhatsApp buttons | `text=`, line breaks as `%0A` |

`jmc_contact_url_with_message()` builds the query: it keeps line breaks (at most one blank line in a row), collapses other whitespace, encodes with `rawurlencode()` (spaces as `%20`, since `+` is literal in `mailto:`), and leaves out empty parts. Phone buttons and plain link buttons ignore these attributes.

### Link escaping

`jmc_the_attributes()` escapes every `href` with `jmc_esc_href()`. It is `esc_url()`, except that encoded line breaks survive inside the `body` of a `mailto:` link and the `text` of a `https://wa.me/` link. `esc_url()` strips them everywhere to prevent header injection; inside a message they are harmless and needed. Line breaks in any other part, including mail header fields such as `subject` or `bcc`, are stripped as usual, field names are matched case-insensitively, and a link that already contains the internal placeholder falls back to plain `esc_url()`. Every other link is escaped exactly as before.

### Link validation

A `link` button's destination is validated by `jmc_safe_link_url()` with `allow_mailto: true`:

| Destination | Result |
| --- | --- |
| `http://` or `https://` URL with a host, or a site-relative path | Rendered unchanged |
| `tel:` link | Normalised to `tel:` plus an optional `+` and 3–15 digits |
| `mailto:` link | One valid address, optionally followed by a query such as `?subject=Quote%20request`; the scheme is lower-cased |
| Anything else, including `#`, `javascript:`, `//host`, several recipients, and values containing whitespace | Rejected |

In the editor, a bare phone number or email address typed into the link field is saved as a `tel:` or `mailto:` link (`src/utils/contactLink.ts`). Without this, the link control would save it as `https://01234 567890` or `https://hello@example.com`.

The button renders nothing when its label is empty or its destination is missing or rejected. Whether it opens in a new tab follows [Button links](#button-links).

### Buttons group

`jmc/buttons` wraps its buttons in `<div class="jmc-buttons">`: full-width and stacked on narrow screens, then a wrapping row from the `$compact` width. It renders nothing when all of its buttons are omitted. It can be used in any section, though only `jmc/cta-banner` places it today.

## Lists

`jmc/list` is a styled list of short points, such as benefits or included services. It holds `jmc/list-item` blocks and can be inserted inside `jmc/text-with-image` (after the paragraph, for example), inside either column of `jmc/cta-banner`, and anywhere in a [prose section](#prose). It is not part of any default template.

### Attributes

| Attribute | Values | Default | Output |
| --- | --- | --- | --- |
| `listStyle` | `icon`, `bullet`, `number` | `icon` | `<ul class="jmc-list jmc-list--icon" role="list">`, `<ul class="jmc-list jmc-list--bullet">`, or `<ol class="jmc-list jmc-list--number">` |
| `icon` | `check`, `circle-check`, `shield-check`, `plus`, `zap`, `arrow-right` | `check` | The Lucide icon `jmc/<icon>` before each item; used only by the `icon` style |

The list passes both values to its items as the `jmc/listStyle` and `jmc/listIcon` context. Unknown or malformed values fall back to the defaults, in PHP (`render.php` in both blocks) and in the editor (`src/blocks/content/list/options.ts`, which also holds the editor's option lists). The values must match the `enum`s in `block.json`, the PHP allowlists, and `src/icons/lucide.json`; `options.test.ts` checks the editor side.

### Markup and accessibility

```html
<ul class="jmc-list jmc-list--icon" role="list">
	<li class="jmc-list__item">
		<svg class="jmc-list__icon lucide" aria-hidden="true" focusable="false">…</svg>
		<span class="jmc-list__text">Fully <strong>insured</strong></span>
	</li>
</ul>
```

- Icon lists remove the browser's markers with `list-style: none`, so they carry `role="list"`; Safari otherwise stops announcing them as lists. Bulleted and numbered lists keep their native markers and need no role.
- Icons are decorative: `wp_get_icon()` marks them `aria-hidden="true"`, so screen readers announce only the text.
- Item text allows bold, italic and links (`core/bold`, `core/italic`, `core/link` in the editor) and is filtered with `wp_kses()` to `<strong>`, `<em>` and `<a href target rel>` on output.

### Empty content

An item with no visible text renders nothing; the check runs on the text before filtering, so markup such as a lone `<script>` cannot leave stray text behind. A list whose items all render nothing renders nothing.

### Presentation

The icon or marker sits in a gutter (`--jmc-list-gutter`: the icon size plus `--jmc-padding-2xs`) and is aligned to the first line of text, so long items wrap beneath their text rather than under the icon. The list is indented from the surrounding content by `--jmc-list-indent` (`--jmc-padding-xs`), limited to the paragraph measure (`50ch`), and spaced like a paragraph from the next block. Icons and markers use `--jmc-text-highlight` and the text inherits the section's text colour, so lists follow the `default`, `secondary` and `inverse` palettes.

In the editor the list spans the column (less the indent) so its **+** appender sits in the bottom corner; items keep the frontend measure, so text wraps the same way. Enter at the end of an item starts a new item (`supports.splitting`), and Backspace at the start of an item joins it to the previous one.

## Prose

`jmc/prose` is a full-width section for long-form text: legal pages, policies, statements and other pages that are mostly words. It is composed from the theme's own content blocks, so the post and page editor needs no core blocks.

### Content

The section holds `jmc/heading`, `jmc/paragraph` and `jmc/list` (with its `jmc/list-item`s) in any order and number; they can be added, moved and removed (`templateLock: false`). A new section starts with an H2 heading and a paragraph. Pressing Enter in a paragraph starts a new paragraph, and Backspace at the start of a paragraph joins it to the one before. The page title is the page's H1, so start at H2 and step down one level at a time (H3, then H4) for sub-sections; the heading's **Heading level** control still offers H2–H6, as it does in other sections. Tables, images and embeds are not supported.

Paragraphs and headings are plain text. Links, bold and italic are available in list items only (see [Lists](#lists)).

### Attributes

| Attribute | Values | Default | Output |
| --- | --- | --- | --- |
| `palette` | `default`, `secondary`, `inverse` | `default` | `jmc-palette--secondary` or `jmc-palette--inverse` on the section; nothing for `default` |

Unknown or malformed palettes fall back to `default` in `render.php` and add no class in the editor. The values match the `enum` in `block.json`, the editor's palette options and the shared `jmc-palette--*` classes, so headings, text, list markers, links and the focus ring use each palette's tested colours.

### Markup

```html
<section class="jmc-section jmc-prose" id="optional-anchor">
	<div class="jmc-section__container">
		<div class="jmc-section__column jmc-prose__content">
			<h2 class="jmc-heading">…</h2>
			<p class="jmc-paragraph">…</p>
			<ul class="jmc-list jmc-list--bullet">…</ul>
		</div>
	</div>
</section>
```

The anchor is printed as a `sanitize_title()` slug and custom classes are sanitised, as in the other sections. A section whose blocks all render nothing (for example, only empty paragraphs) renders nothing.

### Presentation

The text column is left-aligned with the page title, at most `65ch` wide (`--jmc-prose-measure`), wider than the `50ch` measure section copy uses elsewhere but within a comfortable reading length. Inside it the paragraph and list measures are lifted so everything wraps at the same width. Spacing comes from the column rather than each block: `--jmc-prose-flow` (`--jmc-padding-xs`) between blocks, with `--jmc-prose-heading-space` (`--jmc-padding-m`) more above every heading after the first, so a heading sits closer to the text it introduces. The paragraph, heading and list spacing used in other sections is unchanged. Links keep the theme's underline, and long words and addresses wrap instead of overflowing narrow screens.

Editor and frontend share `style.scss`. The list's editor styles hold items to `50ch`; the prose `editor.scss` lifts that inside prose so text wraps the same way in both.

## Business contact settings

The business details are site-wide options, registered in `inc/contact.php` with helpers in `inc/helpers/contact.php`. They are the single source of truth for Phone, Email and WhatsApp buttons, the Contact Details block and the footer's business details.

All of them are edited on one admin page, **Settings → Business** (`options-general.php?page=jmc-business-settings`), which only users with `manage_options` can open. The page is a standard Settings API screen: the options are registered in the `jmc-business-settings` group (`JMC_BUSINESS_SETTINGS_PAGE`), so `options.php` also requires `manage_options` to save them, and every field has a `<label>` (the opening hours are a fieldset with a legend and a labelled time input per day). They are not on Settings → General. The fields are printed by `jmc_business_setting_field()` and `jmc_business_hours_field()`.

| Option | Edited in | Stored value |
| --- | --- | --- |
| `jmc_business_name` | **Settings → Business → Business name**, or the Footer Business Details sidebar | One line of plain text: tags removed, entities decoded, whitespace (including line breaks) collapsed |
| `jmc_business_address` | **Settings → Business → Business address** (one address line per line), or the Footer Business Details sidebar | Plain-text lines joined by `\n`: tags removed (`<br>` becomes a new line), entities decoded, whitespace within each line collapsed, blank lines dropped |
| `jmc_business_phone` | **Settings → Business → Business phone number**, a Phone button's sidebar, or the Contact Details or Footer Business Details sidebar | The number as written, with whitespace collapsed, only when it is a valid `tel:` number; otherwise empty |
| `jmc_business_whatsapp` | **Settings → Business → WhatsApp number**, a WhatsApp button's sidebar, or the Contact Details or Footer Business Details sidebar | The number as written, only when it is in international format (optional `+`, 8–15 digits, no leading `0`); otherwise empty |
| `jmc_business_email` | **Settings → Business → Business email address**, an Email button's sidebar, or the Contact Details or Footer Business Details sidebar | One valid address; otherwise empty |
| `jmc_business_hours` | **Settings → Business → Opening hours**, or the Contact Details or Footer Business Details sidebar | `{ monday: { opens: "08:00", closes: "17:30" }, … }` in week order; a day is kept only with two valid 24-hour `HH:MM` times and a closing time after the opening time, otherwise it counts as closed |
| `jmc_business_service_area` | **Settings → Business → Service area** (one place per line), or the Contact Details or Footer Business Details sidebar | A list of place names: trimmed, whitespace collapsed, de-duplicated case-insensitively, and without blank entries, entries containing `<` or `>`, or entries over 100 characters |

All are registered with `show_in_rest` and a REST schema, so the block editor edits them through the site entity (`src/components/SiteSetting.tsx`; the shared **Business details** sidebar panel is `src/components/ContactSettings.tsx`) and they are saved with the site settings when the post is saved: changing one updates every block that uses it. Users who cannot manage options cannot read them, so the sidebars show a notice instead of the fields. The editor removes a cleared time rather than storing an empty one, which the schema would reject, and warns when a day will be saved as closed.

Enquiries from the [enquiry form](#enquiry-form) are sent to `jmc_business_email`, falling back to the site admin email.

`jmc_business_contact_url( 'phone' | 'email' | 'whatsapp' )` re-validates the stored value and returns a `tel:`, `mailto:` or `https://wa.me/` URL, or an empty string. `jmc_business_contact_details()` returns every detail re-validated for display: a phone, email or WhatsApp value only with a working link, and opening hours for all seven days (`null` when closed) once any day is open.

## Contact details

`jmc/contact-details` shows the [business contact settings](#business-contact-settings) as a description list. It has no values of its own, so the details are the same everywhere; five `show*` toggles (`showPhone`, `showWhatsApp`, `showEmail`, `showHours`, `showServiceArea`, all on by default, malformed values counting as on) choose which fields to show. Its sidebar also edits the settings themselves (`ContactSettings`).

It is restricted to `jmc/column` (`parent`) and is placed by the [CTA Banner (Contact Details)](#call-to-action-banner) variation. The block has no heading; the banner's heading introduces it.

```html
<address class="jmc-contact-details">
  <dl class="jmc-contact-details__list">
    <div class="jmc-contact-details__item jmc-contact-details__item--phone">
      <dt class="jmc-contact-details__label">[icon]<span class="jmc-contact-details__label-text">Phone</span></dt>
      <dd class="jmc-contact-details__value"><a href="tel:01234567890">01234 567890</a></dd>
    </div>
    …
  </dl>
</address>
```

- Each item pairs a `<dt>` label with a `<dd>` value. The label text is visually hidden (`sr-only`), except for the service area, so each value sits beside its icon as in the footer, but screen readers still announce it, and it reads as "Phone: 01234 567890" without styles.
- Phone, WhatsApp and email values link with the value as written as the link text.
- Opening hours list every day in week order with `<time datetime="08:00">8:00 am</time> to <time …>` in the site's time format, or "Closed", in a list with `role="list"` because its bullets are removed. The service area is the one visible label: a bold, translatable "Areas covered:" on the same line as the places, as in the footer. The places read as one phrase, worded like the footer by `jmc_service_area_phrase()`: "Pudsey", "Pudsey and Leeds", "Pudsey, Leeds and Bradford" (the "and" is translatable).
- Phone, WhatsApp and email links share the footer's hover and keyboard-focus treatment (the `link-hover` mixin): the highlight colour, which matches the icons, and an underline.
- Icons are decorative and in the footer's style: `jmc/phone`, `jmc/whatsapp`, `jmc/mail`, `jmc/clock`, and `jmc/house`.
- A missing, invalid or hidden field is left out entirely, and the block renders nothing when no field is left.

In the editor the block previews `render.php` with `ServerSideRender`, re-rendering once the settings are saved; see [Editor previews](#editor-previews).

### Structured data

The block outputs no schema.org data, and the theme adds none centrally. Yoast is planned to own structured data, so a theme `LocalBusiness` object would duplicate or conflict with it. The settings are stored in structured form (per-day hours, a list of places) so an integration can use them later.

## Editor previews

Blocks that preview their server render (`jmc/contact-details`, `jmc/service-list`, `jmc/footer-navigation`, and `jmc/site-logo`) wrap `ServerSideRender` in `Disabled`. `jmc/navigation` renders its preview in the editor instead (see [Editor preview](#editor-preview)) and marks its menu items and menu toggle `inert`. The preview is inert, so clicking a link, phone number or email address selects the block instead of leaving the editor or opening another app. Other blocks edit their text directly and render no live links in the editor.

## Enquiry form

`jmc/enquiry-form` is a section with a single, centred form column and no inner blocks. One is allowed per page. Its attributes are `palette` (`default`, `secondary`, `inverse`; default `default`) and `submitText` (the button label; default "Send enquiry"). Its anchor, or `enquiry-form`, names the section and prefixes every field ID.

### Fields

| Field | Required | Rules |
| --- | --- | --- |
| Name | Yes | Up to 100 characters |
| Email address | Yes | A valid address; replies go to it |
| Phone number | No | Digits, spaces, brackets, dashes and a leading `+` (3–15 digits) |
| Postcode | No | A full UK postcode, stored as `LS1 4AP` |
| Service | No | One of the [Services pages](#services-grid); the select is left out when there are none |
| Message | Yes | Up to 5,000 characters; line breaks kept |
| Consent | Yes | Agreeing to the business using the details to reply; links to the privacy policy page when one is set |

`jmc_validate_enquiry()` (in `inc/helpers/enquiry.php`) is the single source of these rules. `jmc_enquiry_error_messages()` supplies the messages to both the server and the view script, so a visitor sees the same text either way.

### Submitting

With JavaScript, `view.ts` validates the form, posts it to `POST /wp-json/jmc/v1/enquiries` and updates the page in place:

- **Sent** — the form is hidden and a confirmation is focused. A `jmc:enquiry-sent` event is dispatched on `document`, with no personal data, for analytics (#83).
- **Invalid** — each field shows its error and `aria-invalid`, and a focused summary links to each field.
- **Expired** — fresh tokens are fetched and the visitor is asked to send again.
- **Rate limited, error or no connection** — a message offers the business phone number and email.

While sending, the button is `aria-disabled` and further submissions are ignored. When the page loads, the script fetches a fresh nonce and timing token from `GET /wp-json/jmc/v1/enquiries/token`, so forms on cached pages still work.

Without JavaScript, the form posts to `admin-post.php` (action `jmc_enquiry`) and native validation applies. The same handler runs, then redirects back with `?jmc_enquiry_result=<status>#<notice id>`, which the block shows as a notice.

### Checks and outcomes

`jmc_submit_enquiry()` checks the nonce, then `jmc_handle_enquiry()` applies the remaining checks in this order:

1. **Rate limit** — 10 submissions an hour per visitor, counted in a transient keyed by a hash of the IP address.
2. **Bot spam** — the hidden honeypot is filled, the signed timing token is missing or altered, or the form was submitted within 3 seconds or more than 2 days after it was rendered. Only bots trigger these (the script waits 3.5 seconds after fetching a token before it submits), so the submission is discarded.
3. **Validation.**
4. **Duplicates** — the same email address and message within 24 hours.
5. **Possible spam** — the message has more than 2 links. A genuine customer might paste several photo links, so a valid submission is stored with the **Held as spam** status and its reason, but not emailed. Review it under **Enquiries → Spam** (see [Storage and delivery](#storage-and-delivery)). `jmc_enquiry_kept_spam_reasons()` lists the reasons kept this way.

Spam and duplicates are reported to the visitor as sent. Bot spam and duplicates are neither stored nor emailed. Every submission fires `jmc_enquiry_outcome` with one of `sent`, `delivery_failed`, `duplicate`, `spam` (bot spam, discarded), `spam_stored` (possible spam, held for review), `rate_limited`, `invalid`, `store_failed` or `expired`. The hook carries no personal data, for monitoring (#81). Behind a proxy or CDN, filter `jmc_enquiry_client_ip` with the visitor's real address, or every visitor shares one rate limit. The production setup is tracked in #125.

### Storage and delivery

Each accepted enquiry is saved as a private `jmc_enquiry` post before it is emailed (`inc/enquiries.php`), so a failed email is never lost:

- **Delivery** — `jmc_send_enquiry()` emails the business, with `Reply-To` set to the enquirer, and records the status (`sent` or `failed`), the number of attempts and the last mail error. Enquiries held as spam (status `spam`) are not sent and are left out of the failed-delivery count and notice. `sent` means the mail provider accepted the message. In production, an enquiry sent while email test mode is on goes only to the test inbox, so it is recorded as `failed` and stays flagged until it is resent to the business. The theme sends it over authenticated SMTP and keeps non-production email out of the live inbox; see [Email delivery](releasing.md#email-delivery). The message carries an `X-JMC-Log-Subject: New enquiry #ID` header so the delivery log never stores the enquirer's name. A failure also writes a log line containing only the enquiry ID, and fires `jmc_enquiry_delivery`.
- **Admin** — **Enquiries** lists name, email, postcode, service, delivery status and date, with **Failed to send** and **Spam** filters, each shown while it has enquiries. Each enquiry opens as a read-only view with **Reply by email**, **Resend** (**Send** for an enquiry held as spam) and **Move to bin**. An enquiry held as spam also shows why it was flagged. Editors and administrators can see enquiries; nobody can create them by hand.
- **Recovering a failed delivery** — a notice on the dashboard and the Enquiries screens counts failed enquiries. Fix the business email address (**Settings → Business**) or the site's mail settings, then use **Resend**.
- **Recovering a genuine enquiry held as spam** — open **Enquiries → Spam**, check the enquiry and use **Send**. It goes through the normal delivery: it becomes **Sent**, or **Failed** (and is counted in the failed-delivery notice) if the email can't be sent. The spam reason is kept on the enquiry. Delete enquiries that really are spam with **Move to bin**.
- **Retention** — a daily cron job (`jmc_purge_enquiries`) deletes enquiries older than 365 days, including those held as spam; filter `jmc_enquiry_retention_days` to change this. Switching theme unschedules it.
- **Privacy** — suggested privacy-policy text is added under **Settings → Privacy**. Enquiries, including those held as spam, are included in **Tools → Export Personal Data** and **Erase Personal Data**, matched by email address.

## Services grid

`jmc/service-grid` lists services without anyone maintaining a list. By default it lists the published child pages of the page it is on, so the Services page lists its categories and each category lists its services; a grid can also list the children of another page, or pages chosen in the block. Every card is built from the page records; see the [services content model](architecture/services-content-model.md) for the decision behind this.

The block holds two locked `jmc/column` blocks: an editable intro (a label `jmc/paragraph` and an H2 `jmc/heading`, which list `jmc/service-grid` in their `ancestor`) and a column containing `jmc/service-list`. `jmc/service-list` renders the cards on the server from page data, so there is no card content to edit inside the block. It replaces the hand-authored `jmc/service-card` block, which has been removed (see [Migrating from `jmc/service-card`](#migrating-from-jmcservice-card)).

### Choosing what the grid lists

The Service List block's **Pages** panel sets where its cards come from:

- **Parent page** (`parentId`): list the children of this page. Leave it empty to use the page the grid is on.
- **Choose pages** (`source`): when on, list the pages in the ordered picker below it (`pageIds`) instead of the children. Pages are added from a searchable list and can be moved up, moved down and removed.

`jmc_get_service_list_parent()` (`inc/helpers/services.php`) resolves the parent, mirrored in the editor by `listParentId()` (`src/blocks/content/service-list/utils.ts`):

| Situation | Status | Parent |
| --- | --- | --- |
| A published page is chosen as **Parent page** | `parent` | That page |
| The chosen parent is deleted, unpublished or not a page | `invalid-parent` | None. The grid does **not** fall back, so the misconfiguration stays visible |
| No parent is chosen, and the grid is on a page | `current` | The page the grid is on, from the block's `postId` and `postType` context |
| No parent is chosen, and there is no page (for example a grid in a template) | as below | The Services page |

Then:

- With **Choose pages** off, the grid lists the parent's children. If it has none, the chosen pages are listed instead.
- With **Choose pages** on, the grid lists the chosen pages, in the chosen order, skipping any that are unpublished, password-protected or deleted (`jmc_get_chosen_services()`). Their cards are built from the pages, exactly like children.
- When the parent has no published children, the toggle is switched on and disabled, and the block saves `source: "chosen"`. That keeps the chosen pages listed if children are published later; switch the toggle off to list the children instead.

The editor preview passes the edited page as `post_id`, so the preview lists the same pages as the site. The REST block renderer casts `number` attributes to floats, so `jmc_service_page_ids()` accepts whole-number floats as well as integers.

#### The Services page

`jmc_get_services_page()` resolves the Services page, used when a grid has no page context and by the services templates:

| Situation | Status | Result |
| --- | --- | --- |
| A published page is chosen under **Settings → Reading → Services page** | `configured` | That page's children are listed |
| Nothing is chosen, and a published page has the slug `services` | `resolved` | That page's children are listed |
| The chosen page is deleted, unpublished, trashed, or not a page | `invalid` | Nothing is listed. The slug is deliberately **not** used as a fallback, so the misconfiguration stays visible |
| Nothing is chosen, and there is no published `services` page | `missing` | Nothing is listed |

The choice is stored by page ID in the `jmc_services_page_id` option (also exposed through the REST settings endpoint), so renaming the Services page does not break the grid. Leaving the setting on its default (use the page with the `services` slug) is fine for a site whose Services page keeps that slug.

### Which pages appear

`jmc_services_query_args()` asks for pages that are direct children of the parent, published, and not password-protected, ordered by `menu_order` then title, with no item limit. Drafts, private, scheduled, and password-protected pages, deeper descendants, and unrelated pages never appear. An unresolved parent runs no query at all, so top-level pages can never leak into the grid. Because cards are read from the pages on every render, changes to a service's title, excerpt, icon, slug, status, or order show up without editing the grid.

### Cards

Each card (`components/service-card.php`) is a list item containing:

- the service icon, rendered through the core Icon block and marked decorative;
- the page title as a heading, holding the card's only link, to the page's permalink. The level comes from the Service List block's **Card Settings** (`2`–`6`, default `3`; H1 is reserved for the page title);
- the page excerpt (`post_excerpt`) as the summary;
- a decorative cue in the bottom-right corner: text beside an arrow. The text is the Service List block's **Link cue text** (`moreText`), or “Learn more” when that is empty. The cue is hidden from assistive technology, because the card's link already names the page.

The link is stretched over the whole card, so each card is one click or tap target with a single link and a single tab stop. Keyboard focus outlines the whole card, hover adds a shadow, and the arrow slides right on hover and focus (not with reduced motion). Titles and excerpts are escaped. A page with no title or URL produces no card; a missing excerpt or icon only omits that part, so older pages still render, but the publishing requirements below still apply.

### Layout

The intro and the cards share one grid on the section container: one column below `$tablet` (768px), two from `$tablet`, and three from `$laptop` (1024px), so the intro takes the first cell and the cards flow after it. To achieve this, every wrapper between the container and the cards (the column, the list, and the editor's block wrappers) uses `display: contents`. The list keeps `role="list"`, so its semantics survive. One side effect: in the editor the Service List block cannot be selected by clicking the canvas; select it in List View.

In two columns the intro shares the first row with a card, so an even number of cards would leave the last one alone on its row. When the number of cards is even, the intro spans the whole first row from `$tablet` instead, so the cards pair up; from `$laptop` it rejoins the grid.

While the grid is one column, the intro gets extra vertical padding so it does not feel cramped above the cards. Cards use the `--jmc-card-background` surface token, with `--jmc-padding-m` inside below `$tablet` and `--jmc-padding-l` above.

### Empty states

When nothing can be listed, visitors see the intro and no list. Editors previewing the block (a REST request by a user who can edit posts) see a notice explaining why instead:

| Cause | Notice |
| --- | --- |
| Nothing to list | Publish pages beneath the parent page, with an excerpt and icon, or choose pages in the block settings |
| The chosen parent page is missing or unpublished | Choose a published page, or clear it to list the page's children |
| No Services page found | Choose one under **Settings → Reading**, or publish a page with the `services` slug |
| The chosen Services page is missing or unpublished | Choose a published page |

### Service icons

When a page's parent is the Services page, the page sidebar shows a **Service icon** panel. It offers the theme's `jmc` icons (see [Icons](#icons)) as a searchable grid, and shows the current choice with a **Remove** link. Interface icons that are not service icons, `jmc/arrow-right` and `jmc/phone`, are hidden from the picker by `INTERFACE_ICONS` in `src/editor/service-icon/utils.ts`.

The choice is stored in the `jmc_service_icon` page meta, which only users who can edit the page may change. `jmc_sanitize_service_icon()` saves the value only when it is a registered icon name, and the card checks it again when rendering, so an icon that is later unregistered simply disappears from the card. Saving accepts any registered icon, including core ones; only the picker is limited to theme icons.

The panel's script is `src/editor/service-icon/`, built to `build/js/editor/service-icon.js` by an extra entry in `webpack.config.js` and enqueued by `inc/services.php` on page editor screens only. Page excerpts are enabled by the same file.

### Services templates

The Services page and its direct children are laid out by two block templates, registered as `customTemplates` in `theme.json`:

| Template | File | Applies to |
| --- | --- | --- |
| Services landing page | `templates/services-landing.html` | The resolved Services page (see [Choosing the Services page](#choosing-the-services-page)) |
| Service page | `templates/service.html` | Every direct child of the Services page, whatever its status, so drafts preview with the template they will publish with |

Both hold only layout: the header, one `<main>` landmark containing the page content (locked against moving and removal), then the footer. They add no breadcrumbs: the hero shows the trail (see [Hero breadcrumbs](#hero-breadcrumbs)). The templates contain no titles, excerpts, images, links or copy; everything a visitor reads comes from the page record or a dynamic block.

Routing is automatic, so editors never pick these templates. `inc/services.php` filters `page_template_hierarchy` with `jmc_service_template_hierarchy()` (`inc/helpers/services.php`), which puts the template for the page's role first, ahead of any template assigned in the editor, and removes both services templates from every other page. A page's role comes from `jmc_service_page_role()`: `landing` for the Services page, `service` for its direct children, and `none` for everything else, including deeper descendants, which stay ordinary pages laid out by the normal page template. When the Services page is unresolved (`invalid` or `missing`), no page has a role. The `theme_page_templates` filter likewise offers each services template only on the page it governs, so the template picker cannot assign one elsewhere. To change a layout, edit the template in **Appearance → Editor → Templates**.

Page content is the page's own. Two starter patterns, offered when a new page is created (`Block Types: core/post-content`), give it the governed structure, with every section locked against moving and removal and all copy editable:

| Pattern | Sections |
| --- | --- |
| `jmc/services-landing` | Hero (the page's H1 and proposition), the Service Grid, Why choose us (trust), and a Contact Details call to action |
| `jmc/service-page` | Hero (the page's H1 and proposition), a service introduction beside an image, Why choose us (trust), and a call to action |

Only the landing page lists services, always through `jmc/service-grid`, so its cards follow [the empty states above](#empty-states): with no published services, visitors see the grid's intro without cards. Trust credentials also appear on every page in the footer. Related content is not part of the service template: no relationship between services is defined beyond their shared parent.

Breadcrumbs and canonical URLs come from the native page hierarchy: the hero's core Breadcrumbs trail renders Home (as an icon) → Services → Service from the page's ancestors on service pages, and the canonical URL is the page permalink, built from its slug and parent. Front-end site search is turned off (see [Site search](#site-search)), so service pages are found through navigation and the Services page. The theme outputs no structured data (JSON-LD): schema is deferred to Yoast SEO, which builds it from the same page record and site settings; see [Structured data](architecture/services-content-model.md#structured-data).

### Publishing a service

1. Create a page and set its **Parent** to the Services page (**Page → Parent**). Choose the **Service page** starter pattern; the Service page template applies automatically.
2. Give it a unique, specific title. It becomes the card heading and link text.
3. Write an **Excerpt** in the page sidebar: one or two plain sentences for the card.
4. Choose a **Service icon**.
5. Set **Order** (**Page → Order**): lower numbers come first; equal numbers sort by title.
6. Publish. The service appears in every Service Grid immediately.

To retire a service, unpublish the page or move it from beneath the Services page, then review redirects and any menus that link to it.

### Migrating from `jmc/service-card`

Earlier versions stored service cards as `jmc/service-card` blocks inside the grid. That block no longer exists, so any saved content still containing it shows an unsupported-block warning in the editor. Recreate each service as a page (above), then remove the old block. To find affected content:

```bash
wp eval 'global $wpdb; print_r( $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_content LIKE \"%wp:jmc/service-card%\" AND post_type <> \"revision\"" ) );'
```

## Footer

`parts/footer.html` is the `footer` template part, registered in `theme.json` and placed at the end of every template as a `<footer class="jmc-footer">` landmark. The `jmc/footer` block inside it renders as `jmc-footer__inner` (palette and padding) around `jmc-footer__container` (the column layout). It contains:

```html
<!-- wp:jmc/footer {"palette":"inverse","lock":{"remove":true}} -->
  <!-- wp:jmc/trust-credentials {"lock":{"remove":true}} -->
    <!-- wp:jmc/credential-list -->
      <!-- wp:jmc/credential /-->
    <!-- /wp:jmc/credential-list -->
  <!-- /wp:jmc/trust-credentials -->
  <!-- wp:jmc/footer-business {"lock":{"remove":true}} /-->
  <!-- wp:jmc/footer-navigation /-->
  <!-- wp:jmc/footer-legal {"lock":{"remove":true}} /-->
<!-- /wp:jmc/footer -->
```

### Footer container

`jmc/footer` paints its palette across the full width and centres its content in a `--jmc-container-xl` container. Each child block is one column: stacked on narrow screens, then side by side from the `$mobile` container width, at least `12rem` wide, sharing the width equally (so fewer columns spread further apart) and wrapping as space runs out. The credential logos (`jmc/trust-credentials`) and the legal row are the exceptions: the logos always take a full-width row along the top, and the legal row a full-width row along the bottom. The layout is a wrapping flexbox rather than an `auto-fit` grid, because a full-width item stops `auto-fit` from collapsing empty tracks and squeezes the columns to the left. The footer sets the smaller `p4` type style, and every footer link shares one hover and keyboard-focus treatment (highlight colour and underline). That treatment is the `link-hover` mixin (`src/scss/abstracts/_mixins.scss`), shared with the header navigation and Contact Details; its transitions are off under reduced motion. It renders nothing when its inner blocks produce no markup.

Its palette follows the Hero contract: `default` (no class), `secondary` (`jmc-palette--secondary`), and `inverse` (`jmc-palette--inverse`). The attribute default is `default`; the footer part sets `inverse`. Unknown or malformed values fall back to `default`.

### Credentials

The footer opens with a strip of accreditation, guarantee and review logos: `jmc/trust-credentials` holds one `jmc/credential-list`, which holds the `jmc/credential` logos. Credentials are logos only; text claims with a label and detail are out of scope (see #8). Edit them in the Site Editor on the **Site footer** template part. The section block is not in the inserter, so it exists only where the footer part places it; it is locked against removal there.

Each credential stores two attributes:

| Attribute | Purpose | Validation |
| --- | --- | --- |
| `imageId` | Media Library image shown as the logo, at the `medium` size | Must be a positive integer for an existing image attachment; otherwise the credential renders nothing |
| `link` | Optional `{ url, opensInNewTab }` destination, set from the block toolbar | `jmc_safe_link_url()` (web URLs, site paths and `tel:`; no `mailto:`); an unsafe or malformed link leaves the logo unlinked |

**Alternative text.** A logo is the credential itself, so it is informative, never decorative: its alt text comes from the Media Library and should name the credential (for example "NICEIC Approved Contractor"). When the image has no alt text, the image title is used so the logo, and any link around it, is never unnamed; the editor sidebar warns about the missing alt text. The [image component](#images) takes the alt as an argument.

**Links.** A linked logo is wrapped in one `<a>` whose clickable area covers the whole tile. With **Open in new tab**, the link gets `target="_blank"` and `rel="noopener noreferrer"`, and screen readers hear "(opens in a new tab)" after the logo's name. Telephone links never open a new tab. Keyboard focus outlines the tile with a 2px `--jmc-text-highlight` outline.

**Layout.** Logos sit in a centred, wrapping row of equal-width `3 / 2` tiles with no border or background, each image scaled to fit (`object-fit: contain`). Tiles are sized for 2 per row on narrow screens, then 3, 4 and 5 from the `$mobile`, `$tablet` and `$laptop` widths; a shorter row stays centred. In the footer the section drops its own padding and spans a full row.

**Empty states.** A credential without a usable image renders nothing, a list with no rendered credentials renders nothing, and the section renders nothing when its list is empty, so the footer shows no empty band until a logo is added. In the editor, an empty credential is a dashed **Add logo** tile that opens the Media Library, and the list's standard **+** appender adds another credential. A new list starts with one empty credential.

The section's `palette` attribute (`default`, `secondary`, `inverse`) follows the Hero contract; `default` adds no class, so in the footer the logos sit on the footer's own palette.

### Business details

`jmc/footer-business` shows the business name, address, phone, WhatsApp, email and service area from the [business contact settings](#business-contact-settings), so the footer always matches the contact buttons and Contact Details blocks. The block has no content of its own: edit the details on **Settings → Business**, or select the block in the Site Editor (**Appearance → Editor → Patterns → Template parts → Site footer**) and use its **Business details** sidebar panel, which also shows the name and address fields (`ContactSettings` with `showNameAndAddress`). Every line is optional:

| Line | Source | Output | Icon | Validation |
| --- | --- | --- | --- | --- |
| Name | `jmc_business_name` | Bold name linking to `home_url( '/' )` | None | Omitted when empty |
| Address | `jmc_business_address` | Inside `<address>`; each line separated by `<br>` | `jmc/map-pin` | Omitted when empty |
| Phone | `jmc_business_phone` | Inside `<address>`; a `tel:` link | `jmc/phone` | Omitted when missing or not diallable |
| WhatsApp | `jmc_business_whatsapp` | Inside `<address>`; a `wa.me` link, with a visually hidden "WhatsApp:" label so screen readers don't hear a second phone number | `jmc/whatsapp` | Omitted when missing or not international |
| Email | `jmc_business_email` | Inside `<address>`; a `mailto:` link | `jmc/mail` | Omitted when missing or invalid |
| Service area | `jmc_business_service_area` | After `<address>`: a bold, translatable "Areas covered:" label and the places as one phrase, "Pudsey, Leeds and Bradford" (the "and" is translatable), built by `jmc_service_area_phrase()`, which Contact Details shares | `jmc/house` | Omitted when the list is empty |

The phone, WhatsApp, email and service area are read through `jmc_business_contact_details()`, so a value is only shown with a working link. Opening hours are not shown in the footer; use the Contact Details block for them. The name and address are re-sanitised on render with `jmc_sanitize_business_name()` and `jmc_sanitize_business_address()`, and output is escaped afterwards. Empty lines are omitted, `<address>` is omitted when there is no address, phone, WhatsApp or email, and the block renders nothing when every line is empty.

In the editor every line is read-only and shows the **saved** settings, which the REST API has already sanitised, so they match the frontend; sidebar edits appear once the template part is saved. Their links don't navigate in the editor. When no detail is set, the canvas shows an editor-only hint pointing to the sidebar.

**Legacy attributes.** Before #115 the block stored its own `phone`, `email` and `serviceArea` string attributes. They are still declared in `block.json`, so saving the footer keeps them, but they are not rendered or editable. On the first request after upgrading, `jmc_migrate_footer_contact_details()` (`inc/contact.php`, on `init`) reads the active theme's customised `footer` template part and copies each value into its setting when that setting is empty or invalid, sanitised as if submitted. The free-text service area is split into places on new lines, commas, semicolons, `&` and the word "and". Settings that already hold a value are never overwritten, and a value the settings reject (such as an undiallable phone number) is not copied but stays in the block attributes. The run is recorded in the autoloaded `jmc_footer_contact_migrated` option; delete that option to run it again.

Before #121 the block also stored the business name and address as `companyName` and `address` attributes (edited inline). They are kept in `block.json` the same way, and `jmc_migrate_footer_business_identity()` copies them once into `jmc_business_name` and `jmc_business_address` on the same terms: only into empty settings, sanitised as if submitted, leaving the attributes in place. It is recorded separately, in `jmc_footer_identity_migrated`, so sites that already ran the #115 migration still get it.

### Footer icons

Footer icons come from the core icon registry through `wp_get_icon()`; see [Icons](#icons). They are decorative (`aria-hidden`), because each line's text already says what it is. They are Lucide outlines (`jmc/map-pin`, `jmc/phone`, `jmc/mail`, `jmc/house`) plus the filled WhatsApp logo (`jmc/whatsapp`), and use `--jmc-text-highlight`; the Contact Details block uses the same set.

### Footer navigation

Each `jmc/footer-navigation` block renders the published `wp_navigation` menu chosen in its sidebar. Unlike `jmc/navigation`, it does not pick a menu automatically, has no mobile toggle, and loads no script. The `<nav>` is labelled with the menu title, or "Footer" when the menu has none, so give each menu a meaningful title. The current page's link gets `aria-current="page"`; custom links never do. The block renders nothing when no menu is selected, the post is not a menu, or the menu has no links.

The menu is read with `jmc_get_navigation_tree()`, like the header. A top-level submenu becomes a **group**: its parent is an `<h2>` heading and its links a list under it, with `aria-labelledby` pointing at the heading's unique ID so screen readers announce the group. A parent with a URL is a linked heading (and can be the current page); a parent without one is plain heading text. Groups are always expanded. Top-level plain links render as before, in menu order around the groups; consecutive links share one list.

```html
<nav class="jmc-footer-navigation" aria-label="Services">
  <div class="jmc-footer-navigation__group">
    <h2 id="jmc-footer-navigation__heading-1" class="jmc-footer-navigation__heading">
      <a href="/domestic/" class="jmc-footer-navigation__heading-link">Domestic Services</a>
    </h2>
    <ul class="jmc-footer-navigation__list" aria-labelledby="jmc-footer-navigation__heading-1">
      <li class="jmc-footer-navigation__item"><a href="/rewires/" class="jmc-footer-navigation__link">Rewires</a></li>
    </ul>
  </div>
  <ul class="jmc-footer-navigation__list">…plain links…</ul>
</nav>
```

The footer has no other headings, so groups use `h2`, the first level below the page's `h1`. Group headings use the `h6` type style in `--jmc-heading-color`, which is `base-50` on the footer's inverse palette. Heading links share the footer's link hover and focus treatment. Unsupported content follows the header's rules: links nested deeper than one level move up into their group, items without a label or URL are skipped, and a submenu with no usable links renders as a plain link (or is skipped when it has no URL either). To build a group, add a submenu to the footer menu in **Appearance → Editor → Navigation** and put its links inside it.

Add a column by inserting another Footer Navigation block inside the footer; remove one with the block toolbar. Create menus in **Appearance → Editor → Navigation**, or with WP-CLI:

```bash
wp post create --post_type=wp_navigation --post_status=publish --post_title="Services"
```

### Legal row

`jmc/footer-legal` closes the footer with a full-width row above a thin rule, its text a step (`0.875em`) smaller than the footer's `p4`. In reading order it contains:

1. **Site credit** — "Site created by John McPherson", linking to `mailto:mcpherso@pm.me`. The name and email are set in `render.php` (and mirrored in `edit.tsx`), not stored as attributes, because the credit is not site content.
2. **Copyright notice** — `© {year} {holder}`. The year comes from `wp_date( 'Y' )` on every render, in the site's timezone, so it never needs updating. The holder is the `copyrightHolder` attribute, edited inline on the block; when it is empty the site title (**Settings → General**) is used, and when both are empty the notice shows the year alone. The holder is normalised with `jmc_plain_text()` and escaped.
3. **Legal links** — the links from the theme-registered `legal` menu (see [Navigation menus](#navigation-menus)), in a `<nav>` labelled with the menu title, or "Legal" when it has none. Links follow the footer navigation contract: submenus are flattened, and the current page's link gets `aria-current="page"`. Links to pages and posts are only shown while the page is published, at its current permalink, so a draft, private, trashed or deleted legal page is never linked (`jmc_get_published_navigation_blocks()`, `inc/helpers/navigation.php`); custom links are shown as entered. The `<nav>` is omitted when the menu is missing, unpublished, or has no links to show; the credit and copyright always render.

The credit sits directly above the copyright. On narrow screens the links stack beneath them; from the `$mobile` container width the links sit to the right, aligned with the copyright line.

To change the legal links, edit the **Legal** menu in **Appearance → Editor → Navigation**. The block has no menu setting: it always uses the `legal` slug, so the same template part works in every environment. The theme creates the legal pages and their links; see [Legal pages](#legal-pages).

### Customised footer parts

Once the footer part has been saved in the Site Editor, the saved copy overrides `parts/footer.html`, so later changes to the theme file do not appear. Reset the **Site footer** template part to pick them up, or add the missing blocks to the saved part by hand.

## Navigation menus

Block themes have no menu locations: menus are `wp_navigation` posts. `inc/navigation.php` registers the theme's menus by slug instead:

| Slug | Title | Used by |
| --- | --- | --- |
| `main` | Main | Not yet; see #103 |
| `footer` | Footer | Not yet; see #103 |
| `legal` | Legal | `jmc/footer-legal` |

`jmc_ensure_navigation_menus()` creates any registered menu that is missing as a published `wp_navigation` post with that slug and title. It runs on `after_switch_theme` and on `init`, but only does work when the registered slugs change: it records the slug list in the `jmc_navigation_menus` option and returns early while that matches. It never changes or duplicates an existing menu, whatever its status (including drafts and trashed menus), and a menu an editor deletes is not recreated until the registered slugs change. Editors manage each menu's links, and may rename it, in **Appearance → Editor → Navigation**.

Look a menu up with `jmc_get_navigation_by_slug( slug: 'legal' )` (`inc/helpers/navigation.php`), which returns the published menu or `null`; pass `post_status` to include other statuses. Reference menus by slug rather than post ID in blocks and template parts, because IDs differ between environments.

To add a menu, add its slug and title to `jmc_navigation_menus()`; the changed slug list makes the next request create it.

## Legal pages

`inc/legal-pages.php` creates the site's legal pages and links them from the `legal` menu, so every environment starts with the same legal footer. The pages, in menu order, are defined in `jmc_legal_pages()`:

| Slug | Title |
| --- | --- |
| `privacy-policy` | Privacy Policy |
| `cookie-policy` | Cookie Policy |
| `terms-and-conditions` | Terms and Conditions |
| `accessibility-statement` | Accessibility Statement |

`jmc_ensure_legal_pages()` handles each page once:

- **Privacy Policy** is the page set in **Settings → Privacy** (`wp_page_for_privacy_policy`) whenever that setting points at a page, whatever its slug or status, so WordPress's own privacy page is reused rather than duplicated. Otherwise an existing `privacy-policy` page is used, and only when there is neither is a new page created and set as the privacy policy page.
- **Other pages** are found by slug, in any status, including trashed pages (whose slug WordPress suffixes with `__trashed`). A page is created only when none exists. Existing pages are never changed.
- **New pages** are drafts titled as in the table, starting with one [prose section](#prose) that holds a paragraph of placeholder text saying it must be replaced and reviewed. The theme supplies no legal text. Only pages the theme creates start this way: a page that already exists, including one created before the prose section was added, is never changed.
- **Menu links** are appended to the published `legal` menu as page links (`core/navigation-link` with `type` `page`, `kind` `post-type` and the page `id`), in the table's order, after any links already there. A page the menu already links to, at any depth, is not linked again; trashed pages are not linked; existing links are left as they are. When the menu is missing or unpublished, the pages are still created but no links are added.

The footer links a page only once it is published (see [Legal row](#legal-row)), so the new drafts stay off the site until someone publishes them. Links follow the page by ID: the URL is the page's current permalink, so slug changes are picked up; the link label is the page title when the link is added, and is changed in the menu like any other link label.

Setup runs on `after_switch_theme` (after the menus are created) and on `init`, but only does work when the registered slugs change. The slugs already handled are recorded in the `jmc_legal_pages` option, and only slugs missing from it are handled, so a page or link an editor deletes, trashes or moves is never restored. Pages unticked in **Settings → Legal pages** are skipped. To add a legal page, add its slug and title to `jmc_legal_pages()`: the next request creates and links that page only, and it is ticked by default.

### Choosing the legal pages

**Settings → Legal pages** (`inc/legal-pages-settings.php`, administrators only: `manage_options`) lists every page from `jmc_legal_pages()` with a checkbox, its status (Published, Draft, Pending review, Private, Scheduled, Trashed or Not created) and a link to edit it, or to the Trash for a trashed page. Every page is ticked by default, so theme activation sets up the full list.

Saving posts to `admin-post.php`, is nonce-protected and capability-checked, and applies the whole choice with `jmc_save_legal_pages()`. An administrator's save is the source of truth, so it can restore a link an editor removed:

- **Ticked:** if no page with the slug exists in any status, it is created as a placeholder draft, as above (a new privacy policy also becomes the privacy policy page). The page is then linked from the `legal` menu unless the menu already links to it. A trashed page is never duplicated or linked; restore it from the Trash and save again to link it.
- **Unticked:** only the page's `core/navigation-link` blocks are removed from the `legal` menu, at any depth, matched by page ID. Submenus, custom links, other pages' links and the rest of the menu are kept as they are. The page itself is never changed, unpublished, trashed or deleted, and a missing page is not created.

Re-ticking a page reuses the existing page and links it again. Saving the same choice twice changes nothing. Unticked slugs are stored in the `jmc_legal_pages_disabled` option, and saving records every slug as handled, so the automatic setup leaves the choice alone.

### Writing and publishing the legal pages

1. Open each page in **Pages** (they are drafts named as above) or, for the privacy policy, from **Settings → Privacy**, which also offers WordPress's policy guide.
2. Write the text in the page's prose section: replace the placeholder paragraph, then add headings, paragraphs and lists with the block inserter (the **+** inside the section, or between blocks). Start sections with H2 headings and use H3 for sub-sections. Paragraphs and headings are plain text; put links (for example to the ICO) in list items. A page created before the prose section existed starts with a core paragraph instead: insert a **Prose** section, write the text there and delete the old paragraph.
3. Have the text written or reviewed by someone qualified, and approved by the client, before publishing. The pages are legal documents: do not publish placeholder or unreviewed text.
4. Publish the page. Its link then appears in the footer's legal row, in menu order.

To leave a page out, untick it in **Settings → Legal pages**, or keep it as a draft: either way its link is never shown. Removing the link from the **Legal** menu by hand also works; the automatic setup will not add it back, though ticking the page and saving will.

## Icons

Theme icons are registered with the core Icons API in the `jmc` collection (`inc/icons.php`), so they render through `wp_get_icon( 'jmc/<name>' )` or the core Icon block exactly like core icons, and appear in the Icon block's picker.

| Source | Icons | Used by |
| --- | --- | --- |
| [Lucide](https://lucide.dev) | Listed in `src/icons/lucide.json` | Service icons, the service card arrow, footer and contact details icons, list markers |
| [Simple Icons](https://simpleicons.org) | Listed in `src/icons/simple-icons.json` | Brand logos: `jmc/whatsapp` on WhatsApp buttons and contact details |

Icons are decorative (`aria-hidden`) unless they carry meaning that the surrounding text does not.

### Lucide icons

Lucide is free to use under the ISC licence (some icons, derived from Feather, under MIT). It is a development dependency, `lucide-static`, and only the icons listed in `src/icons/lucide.json` ship with the theme. `npm run build:icons`, which runs as part of `npm run build`, executes `scripts/icons/build.js`. For each listed icon it:

1. reads the icon's shapes from `lucide-static/icon-nodes.json`;
2. converts `rect`, `circle`, `ellipse`, `line`, `polyline`, and `polygon` to equivalent paths (`scripts/icons/shapes.js`), because the registry's sanitiser keeps only `svg`, `path`, and `polygon` and drops stroke attributes;
3. writes `build/assets/icons/lucide/<name>.svg`.

It also writes `manifest.json` and copies Lucide's `LICENSE` into that directory, so the licence ships with the packaged theme. `inc/icons.php` registers each manifest entry as `jmc/<name>`. The build fails if a listed name does not exist in Lucide or uses a shape the converter does not support.

To add an icon, find its name on lucide.dev, add `"<name>": "<Label>"` to `src/icons/lucide.json`, and run `npm run build`. It then appears in the Service icon picker. If it is an interface icon rather than a service icon, also add it to `INTERFACE_ICONS` in `src/editor/service-icon/utils.ts`. To update Lucide, bump `lucide-static`, rebuild, and check the icons in use.

### Brand icons

Brand logos come from Simple Icons, a development dependency (`simple-icons`), the same way as Lucide. For each slug in `src/icons/simple-icons.json`, `scripts/icons/build.js` reads `simple-icons/icons/<slug>.svg`, keeps its single path (the registry would strip the `<title>`), and writes `build/assets/icons/simple-icons/<slug>.svg` with the class `simple-icon`, plus `manifest.json` and Simple Icons' `LICENSE.md`. `inc/icons.php` registers both sets in the `jmc` collection. The build fails if a slug does not exist or is not a single path. Brand icons are interface icons, so add them to `INTERFACE_ICONS` too.

Simple Icons is CC0, but each logo remains its owner's trademark and is subject to that brand's guidelines, linked from the icon's entry in `simple-icons/data/simple-icons.json`. The WhatsApp logo is used to link to WhatsApp chats and is shown in the theme's colours (the surrounding text or button colour) rather than WhatsApp green: a deliberate decision, because green would clash with the brand palette.

### Styling icons

Lucide icons are outlines: `svg.lucide` in `src/scss/components/_icons.scss` sets `fill: none` and a `currentcolor` stroke (width 2, round caps and joins), so they follow `color`. Brand icons are filled: `svg.simple-icon` sets `fill: currentcolor`. Core icons lose their `fill` attribute in the registry, so their styles must set `fill: currentcolor`.

Two WordPress styles sit outside the theme's cascade layers and therefore beat any layered rule, whatever its specificity:

- The core Icon block sets `.wp-block-icon svg { fill: currentColor }`. An unlayered `.wp-block-icon svg.lucide { fill: none }` keeps Lucide icons as outlines.
- Global styles set `:root :where(.wp-block-icon svg) { width: 24px }`. To size an icon rendered through the Icon block, target its SVG with an unlayered rule that is more specific, as `.jmc-service-card__icon svg` does.

## Button links

Blocks that render a button link store a `link` attribute in the shape saved by `LinkToolBar` (`src/components/LinkToolBar.tsx`) and `bindFields().link()`:

```json
{ "url": "", "opensInNewTab": false }
```

`block.json` defaults and examples use this shape. The editor replaces the whole object when the link changes, so other keys are never written.

Blocks validate `url` themselves (see [Link validation](#link-validation)) and pass the stored link to the `button-link` component with the validated URL. The component decides whether the link opens in a new tab:

| Stored link | Output |
| --- | --- |
| `opensInNewTab: true` | `target="_blank"`, `rel="noopener noreferrer"`, and a visually hidden "(opens in a new tab)" |
| `opensInNewTab` missing, `false`, or not a boolean | Same tab: no `target`, `rel`, or hint |
| Legacy `target: "_blank"` (content saved before `opensInNewTab`) | New tab, as above |
| Any other `target` value | Ignored |
| `tel:` or `mailto:` URL | Always the same tab, because the dialler or mail app handles it |

No deprecation is needed: `jmc/button` and `jmc/header-cta` are dynamic, so existing content keeps its saved attributes and renders through the component.

## Button sizes

`.jmc-button` is the default size. Add `.jmc-button--small` for dense UI such as the header; it changes only padding, type size, and border width, never colours, so it combines with `.jmc-button--secondary` and every palette.

Keyboard focus (`:focus-visible`) uses the hover colours plus a 2px `--jmc-text-highlight` outline offset by 2px. Every button colour pair meets WCAG AA in the default, secondary, and inverse palettes (lowest text pair 8.15:1), and the focus outline is at least 3:1 against each palette background (lowest 4.92:1, secondary palette).

## Images

Background images are decorative: they must not contain information needed to understand the page. A meaningful image must render as an `<img>` or image block with appropriate alternative-text handling.

`components/image.php` renders a Media Library image with `wp_get_attachment_image()`. Its arguments are `image_id` (required; nothing renders without it), `classes`, `size` (a registered image size or `full`; default and fallback `large`), `sizes` (default `(max-width: 768px) 100vw, 50vw`), `loading` and `alt`. Without `alt`, the Media Library alternative text is used; a string `alt` replaces it, trimmed, and an empty string marks the image as decorative. `loading` is `lazy` (default and fallback for unsupported values), `eager` for images above the fold, or `false` to omit the attribute and let WordPress choose.

## Deprecation

Gutenberg evaluates deprecations for relevant block instances when content is opened in the editor. A successful migration is persisted only when that entity is saved; it does not automatically rewrite every post on the site.

Before changing saved attributes, saved `InnerBlocks` markup, or block names:

1. Determine whether existing post content will still parse and render.
2. Add a Gutenberg deprecation/migration when saved content requires it.
3. Keep server-side fallbacks for safely recoverable legacy values.
4. Document the migration and test existing content before release.

Changes confined to a dynamic block's PHP frontend markup normally do not need a Gutenberg deprecation. Site-wide rewrites require a separate, idempotent bulk migration—preferably a dry-run-capable WP-CLI command that recursively transforms parsed blocks, including posts, synced patterns, templates, and template parts.
