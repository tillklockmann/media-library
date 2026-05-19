<!--
SYNC IMPACT REPORT
==================
Version change: (initial) → 1.0.0
Bump rationale: First ratified version of the project constitution. No prior
versioned constitution existed (template placeholders only), so this is a
MAJOR initial release establishing the baseline governance.

Modified principles:
- [PRINCIPLE_1_NAME] → I. Code Quality: Formatting & Linting
- [PRINCIPLE_2_NAME] → II. SOLID Design
- [PRINCIPLE_3_NAME] → III. DRY — Don't Repeat Yourself
- [PRINCIPLE_4_NAME] → IV. KISS — Keep It Simple
- [PRINCIPLE_5_NAME] → V. Core Functionality Test Coverage

Added sections:
- Quality Standards & Tooling
- Development Workflow & Quality Gates
- Governance

Removed sections: none (all template placeholders resolved).

Templates requiring updates:
- ✅ .specify/templates/plan-template.md — generic "Constitution Check" gate
  already references this constitution file; no edit required.
- ✅ .specify/templates/spec-template.md — no constitution-specific references;
  no edit required.
- ✅ .specify/templates/tasks-template.md — no constitution-specific references;
  no edit required.
- ✅ .claude/skills/speckit-*/SKILL.md — no edits required; commands stay
  agent-agnostic.

Follow-up TODOs: none.
-->

# TKM Gallery Constitution

## Core Principles

### I. Code Quality: Formatting & Linting

All committed code MUST pass the project's automated formatter and linter
before merge. Formatting and lint rules are enforced via tooling (not human
review), and the configuration is checked into the repository so every
contributor and CI run produces identical results.

Rules:

- Every language used in the repo MUST have a configured formatter and linter.
- A pre-commit or CI gate MUST run `format --check` and `lint` and fail the
  build on any violation.
- Lint warnings are treated as errors in CI; suppressions MUST be local,
  annotated with a justification, and reviewed.

Rationale: Consistent style removes a class of review noise and makes diffs
review-focused on behavior, not whitespace. Automated linting catches a wide
band of correctness and maintainability defects before they reach review.

### II. SOLID Design

Code MUST be structured according to the SOLID principles:

- **Single Responsibility**: each module/class has one reason to change.
- **Open/Closed**: extend behavior via new code, not by editing stable code.
- **Liskov Substitution**: subtypes MUST honor their base type's contract.
- **Interface Segregation**: prefer many small, role-specific interfaces
  over one large general one.
- **Dependency Inversion**: depend on abstractions, not concretions; inject
  collaborators at boundaries.

Rationale: SOLID is the project's default vocabulary for discussing
structural trade-offs. It gives reviewers a shared, testable set of criteria
when arguing for or against a design.

### III. DRY — Don't Repeat Yourself

Each piece of knowledge (business rule, constant, schema, derivation) MUST
have a single authoritative representation in the codebase. Duplication of
*logic* MUST be refactored once the third occurrence appears.

Rules:

- Duplication of *coincidentally similar* code (looks alike, evolves
  independently) is NOT a DRY violation and MUST NOT be abstracted away
  pre-emptively.
- Constants and configuration values MUST be defined once and imported.
- Cross-cutting rules (validation, formatting, auth checks) belong in a
  shared layer, not copied per call site.

Rationale: Eliminating *true* duplication prevents the class of bugs where
one copy is fixed and the others silently drift. Resisting *false* DRY
prevents premature, leaky abstractions.

### IV. KISS — Keep It Simple

Prefer the simplest design that satisfies the current requirement. Added
complexity (new abstractions, new dependencies, new layers, new
configuration knobs) MUST be justified by a concrete, present need — not a
hypothesised future one.

Rules:

- YAGNI: features, options, and extension points MUST NOT be added until a
  current requirement needs them.
- Prefer standard library / framework primitives over custom frameworks.
- A new dependency MUST be justified in the PR description (what it
  replaces, why a smaller approach is insufficient).
- When two designs meet the requirement, the one with fewer moving parts
  wins by default.

Rationale: Simplicity is the easiest property to lose and the hardest to
get back. Defaulting to simple keeps the codebase legible to new
contributors and cheap to change.

### V. Core Functionality Test Coverage

Core functionality MUST be covered by automated tests that run in CI. The
project does NOT require exhaustive TDD or 100% coverage, but a behavior
that the product visibly depends on MUST have at least one test that would
fail if that behavior broke.

Rules:

- Every public module that implements a core user-visible behavior MUST
  have at least one test exercising its happy path and one for a relevant
  failure / edge case.
- Bug fixes MUST add a regression test that fails before the fix and
  passes after.
- The CI pipeline MUST run the test suite and block merge on failure.
- Tests MUST be deterministic; flaky tests are quarantined or fixed, not
  ignored.

Rationale: Lightweight test discipline catches regressions early without
imposing the overhead of full TDD on exploratory code. Bug-driven
regression tests focus effort where the codebase has already proven
fragile.

## Quality Standards & Tooling

These standards operationalise the principles above and apply to every
contribution:

- **Formatter & linter configs** live in the repo and are the source of
  truth. Editor settings are convenience only; CI is authoritative.
- **CI gates** that MUST pass before merge: `format --check`, `lint`,
  `test`. A red gate blocks merge; gates MUST NOT be bypassed.
- **Dependencies** are pinned (lockfile committed). Adding a new
  dependency requires PR-level justification (see KISS).
- **Public APIs** (anything other modules import) MUST have at least a
  short doc comment describing intent and contract.
- **Secrets and credentials** MUST NOT be committed; the repo MUST include
  a `.gitignore` covering local env files and editor caches.

## Development Workflow & Quality Gates

- **Branching**: feature work happens on feature branches (see Spec Kit
  conventions); `main` is protected and only receives reviewed merges.
- **Pull requests** MUST describe the change, link to the relevant spec
  (when one exists), and pass all CI gates listed above.
- **Code review**: at least one reviewer other than the author MUST
  approve before merge. Reviewers verify principle compliance (SOLID,
  DRY, KISS) and that new behavior is covered by a test.
- **Refactoring**: structural cleanups that don't change behavior MAY be
  merged without new tests, provided existing tests continue to pass.
- **Exceptions**: any deviation from a principle MUST be called out
  explicitly in the PR description with a one-line justification.

## Governance

- This constitution supersedes ad-hoc team conventions. Where another
  document conflicts with the constitution, the constitution wins until
  it is amended.
- **Amendments** are made by PR that edits this file. The PR description
  MUST include: (a) which principle/section changes, (b) rationale, and
  (c) the proposed version bump (per the versioning policy below).
- **Versioning policy** (semantic):
  - **MAJOR**: a principle is removed, redefined, or governance rules
    change in a backward-incompatible way.
  - **MINOR**: a new principle or section is added, or existing guidance
    is materially expanded.
  - **PATCH**: clarifications, wording, typo fixes, non-semantic
    refinements.
- **Compliance review**: PR reviewers MUST verify the change does not
  violate the constitution. Violations either require the PR to be
  reworked or the constitution to be amended in the same PR (with a
  version bump).
- **Tooling alignment**: when a principle changes, the author MUST update
  any referenced templates under `.specify/templates/` in the same PR.

**Version**: 1.0.0 | **Ratified**: 2026-05-19 | **Last Amended**: 2026-05-19
