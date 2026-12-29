# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this repo is

A Claude Code plugin marketplace hosting one plugin, `dev-conventions`, which packages shared coding-convention skills for PHP8/Yii2, Go, Flutter, TypeScript, and Angular projects.

There is no build, no runtime, and no test suite. Every file is either a manifest or Markdown/example code that Claude loads in *another* repository's session. The deliverable is prose that changes a future Claude session's behavior, so the review question is always "does this read unambiguously to a model mid-task?", not "does it compile?".

See [README.md](README.md) for the consumer-side story: install commands, automatic vs. explicit skill invocation, and the vendor-and-`@import` trick for force-loading `general-convention` every session.

## Commands

| Task | Command |
| --- | --- |
| Validate the marketplace manifest | `claude plugin validate .` |
| Validate the plugin manifest | `claude plugin validate plugins/dev-conventions` |
| Component inventory and projected token cost | `claude plugin details dev-conventions` |
| Preview a release tag | `claude plugin tag plugins/dev-conventions --dry-run` |
| Refresh an installed copy after a push | `claude plugin marketplace update ai-all-ai-conventions` |

Run both `validate` commands after touching either manifest.

## Structure: marketplace → plugin → skills

- `.claude-plugin/marketplace.json` — the marketplace, named **`ai-all-ai-conventions`** (not `ai-all-ai`, the repo name). Consumers install with `dev-conventions@ai-all-ai-conventions`; renaming it invalidates every documented install line.
- `plugins/dev-conventions/.claude-plugin/plugin.json` — the plugin manifest. Its `description` is duplicated verbatim in the marketplace entry, and `claude plugin tag` refuses to tag when the two manifests disagree, so edit them together.
- `plugins/dev-conventions/skills/<name>/SKILL.md` plus a sibling `examples/` directory — one skill per convention.

The marketplace is installed on this machine **from the git remote, not from this working copy**. Edits here have no effect on any consuming session until they are pushed and that session runs `claude plugin marketplace update`.

## Editing a skill

Two version numbers move together, in the same commit — this is what every prior change in the history does:

1. `version:` in that skill's `SKILL.md` frontmatter.
2. `version:` in `plugins/dev-conventions/.claude-plugin/plugin.json`.

Frontmatter `description` is the **only** text Claude sees when deciding whether to load a skill, so it carries the trigger surface: quoted user phrasings ("create a use case", "add a shared component") plus the concrete directory paths that imply the skill (`internal/usecase`, `src/app/features`, `backend/modules/**/models`). Keep the convention itself in the body; keep the triggers in the description.

Code templates belong in `examples/`, referenced from SKILL.md by relative path ("following `examples/controller.php`") rather than inlined, and listed in that skill's closing "Additional Resources" section. A new example file needs both the reference at its point of use and the Additional Resources entry.

## Skills and their scope

- `general-convention` — class/struct member visibility and ordering; the one skill that spans all four stacks, and the only one consumers are told to vendor and force-load via their own CLAUDE.md.
- `go-clean-convention` — Go services on evrone/go-clean-template: layer layout, inward-only dependency direction, contracts/constructors/traced decorators, multi-binary repos, Makefile workflow.
- `yii2-convention` — Yii2 advanced template: applications, modules, services, use cases (business logic models), controllers, and controller-owned HTTP errors.
- `angular-convention` — Angular standalone apps: core/features/shared layout, feature groups as routed lazy-loaded boundaries, import direction, and the Angular Material requirement (no `SharedModule`/`MaterialModule` barrels).

Recurring themes across the skills, worth preserving when editing: dependency/import direction is stated as the rule the convention exists to protect; the boundary layer (controller) owns transport concerns like HTTP status; barrel modules are rejected for tree-shaking reasons.

## Raw notes vs. shipped skills

`convetion.md` (the filename typo is in git history), `php/yii2/convention.md`, and `doc/client-specific-api.md` are the author's original handwritten notes — the input the skills were written from. No plugin loads them. `doc/client-specific-api.md` has no corresponding skill yet.

Where a note and a `SKILL.md` disagree, the `SKILL.md` is what ships: edit the skill. Only edit a note when the user is explicitly working on their notes.
