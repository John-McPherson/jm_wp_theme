# Roadmap and issue workflow

## Release roadmap

The [GitHub milestones](https://github.com/John-McPherson/jm_wp_theme/milestones) are the source of truth for the release plan. Each milestone's description states its scope and completion criteria, and its issue list shows the work assigned to it. This document does not repeat them, so it cannot fall out of step; check the milestones for which release contains a piece of work.

## Issue taxonomy

Each issue should normally have:

- One `type:` label: bug, feature, enhancement, testing, documentation, or maintenance.
- One `priority:` label: critical, high, medium, or low.
- One or more `area:` labels for affected systems.
- One version milestone.
- A `status:` label only for exceptional states such as blocked, needs-design, needs-content, or needs-review.
- One `scope:` label when frontend/editor impact benefits from being explicit.

Milestones represent release assignment; do not duplicate versions as labels.

## Issue content

A ready issue states:

- the problem or outcome;
- why it matters;
- bounded implementation scope;
- acceptance criteria;
- verification steps;
- dependencies and linked parent tracker, when applicable.

Keep implementation issues independently mergeable. Large outcomes remain open as tracker issues with linked task checklists.

## Project usage

Use one GitHub Project for the complete roadmap:

- **Milestones** answer which release contains the work.
- **Project Status** answers where the work is: Backlog, Ready, In progress, In review, Blocked, or Done.
- Labels answer what kind of work it is and which systems it affects.

Recommended views are Current release, Needs input, All backlog, and Release roadmap. Avoid duplicating label data in custom fields unless a field is needed for reliable sorting or automation.

## Pull request linkage

Feature and fix branches target `dev`. Link the relevant issue in the pull request, describe verification and accessibility evidence, and close child implementation issues only when their acceptance criteria are met. Parent trackers close when every required child outcome is complete.
