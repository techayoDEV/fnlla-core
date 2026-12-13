# FNLLA Core

Stable source target: **3.1.0**, owner-approved on 13 December 2026 for publication
after complete final-source acceptance. Read [scope, defaults, upgrade and remaining gates](docs/releases/3.1.0.md).
The stable installation baseline below remains unchanged.

**Core 3.0.0 stable** is published in the
[official v3.0.0 release](https://github.com/techayoDEV/fnlla-core/releases/tag/v3.0.0).
The owner authorized this exact release, and its final-source gates and official
installation were verified before completion.
Read [the Core 3 migration and limits](docs/releases/3.0.0.md) and
[the changelog](docs/CHANGELOG.md). Source metadata alone is not a publication
receipt or application production acceptance. Install only the matching official
tag or verified release artifact. See the separate
[engineering, release and deployment acceptance scopes](docs/framework/READINESS.md).

Core follows [Semantic Versioning](https://semver.org/) with no single-digit
minor/patch limit. See the [compatibility policy](docs/framework/RUNTIME-CONTRACTS.md#semantic-versioning).

[![FNLLA Core — the open Web Framework foundation](branding/assets/readme/github-cover.svg)](https://fnlla.com/core)

[![Website](https://img.shields.io/badge/website-fnlla.com-2563eb?style=flat-square)](https://fnlla.com)
[![Release](https://img.shields.io/badge/release-3.0.0-18352f?style=flat-square)](https://github.com/techayoDEV/fnlla-core/releases/tag/v3.0.0)
[![License: MIT](https://img.shields.io/badge/license-MIT-111827?style=flat-square)](LICENSE.md)
[![PHP 8.3+](https://img.shields.io/badge/web%20runtime-PHP%208.3%2B-777BB4?style=flat-square)](composer.json)
[![TechAyo](https://img.shields.io/badge/by-TechAyo-0b1220?style=flat-square)](https://techayo.co.uk)

**Built for developers working with AI.**

[Quick start](docs/framework/GETTING-STARTED.md) ·
[First capability](docs/framework/FIRST-CAPABILITY.md) ·
[Architecture](docs/framework/ARCHITECTURE.md) ·
[Documentation](docs/README.md) ·
[Release notes](docs/releases/3.0.0.md)

**Build with AI. Stay in control.** FNLLA Core is a Web application foundation
with explicit contracts that developers and coding agents can inspect. You
direct the work, review changes and maintain the result. No runtime AI required.

FNLLA Core is a focused, MIT-licensed foundation for teams that want a readable
web runtime without inheriting a full product platform. It provides routing,
HTTP, dependency injection, validation, database, sessions, cache, mail, queues
and CLI tooling through explicit contracts that remain approachable to both
developers and coding agents.

| Build | Inspect | Stay in control |
| --- | --- | --- |
| web runtime, application Actions and module contracts | Routes, capabilities and machine-readable application metadata | Explicit permissions, validation, tests and reviewable changes |

[![FNLLA Core architecture: explicit framework primitives beneath an application-owned product layer](branding/assets/readme/core-architecture.svg)](docs/README.md)

Your application owns its identity, data and business rules. Core supplies the
framework primitives and safe defaults; the wider FNLLA product, documentation
and licensed access live at [fnlla.com](https://fnlla.com).

Package: `techayodev/fnlla-core`<br>
Edition: `3.0.0`. Require the matching immutable official tag or verified release
ZIP and commit the resulting Composer lock. The preceding stable package is
`2.8.1`; its bytes remain unchanged. Existing applications must follow the
[Core 3 upgrade and rollback guidance](docs/releases/3.0.0.md#upgrade-from-core-2x)
before changing dependencies. A source checkout is not proof of publication.

### Build with AI. Stay in control.

Give coding agents context, review their changes and maintain the result. The
[developer workflow](docs/framework/DEVELOPER-WORKFLOW.md) documents source-based
inspection, readiness, explicit OpenAPI and repeatable coding tasks available
since Core 2.4.0 and included in 2.5.0.
Core and generated web applications work without runtime AI.

Core 2.5.0 adds [application capabilities](docs/framework/CAPABILITIES.md): one
action registry, executor and permission-filtered schema for downstream
interfaces. Business rules remain in application actions; transports belong to
consumers such as FNLLA Full.

## Web runtime and UI runtime

![Core web runtime, UI runtime and application ownership](docs/assets/runtime-boundaries.svg)

The **web runtime** is the server-side application engine, implemented in PHP.
PHP versions and extensions remain installation requirements. The **UI runtime**
provides browser components, styles and interactions as a separate layer.
These names identify different responsibilities; neither runtime requires AI.

## About FNLLA Core

Core is the open foundation of the FNLLA family:

- **FNLLA Core** provides the public, provider-neutral AI-engineering runtime,
  CLI and extension contracts under the MIT License.
- **FNLLA** adds the complete project workflow, delivery tooling and commercial
  product experience available through [fnlla.com](https://fnlla.com).

[fnlla.com](https://fnlla.com) is the canonical website for product information,
documentation and access across the FNLLA family.

## Origin And Maintainers

The FNLLA name comes from Finella Gardens in Dundee, Scotland, where the idea
for the framework began.

Created & maintained by **TechAyo** ([`techayo.co.uk`](https://techayo.co.uk)).

Lead Developer / Product Manager - **Marcin Kordyaczny**.

The canonical public source for Core is
[`techayoDEV/fnlla-core`](https://github.com/techayoDEV/fnlla-core). Product and
documentation information for the wider FNLLA platform lives at
[fnlla.com](https://fnlla.com).

## Scope

[![FNLLA Core workflow: install, build and verify an application with explicit framework contracts](branding/assets/readme/core-workflow.svg)](docs/README.md)

FNLLA Core is for framework-level code and package consumers who need the base
runtime. The full FNLLA product builds on Core with the broader application
platform, project workflow and public website experience.

Core includes framework CLI commands for controllers, middleware, commands,
factories, seeders, migrations, migration execution, route inspection, route
cache, config cache, queues, database seeding and framework upgrades.

Core also includes a limited `make:project` command. It creates a minimal public
FNLLA Core application from this repository only. The full FNLLA repository owns
the broader platform profile and project tooling.

Core does not bundle an AI provider, search-provider integration or product
growth workflow. The commercial FNLLA layer may add optional AI-assisted and
SEO-assisted developer tooling while keeping Core contracts provider-neutral.

## Install

New application? Follow the [getting-started guide](docs/framework/GETTING-STARTED.md).
For the package boundary, read [architecture](docs/framework/ARCHITECTURE.md).

Install from the public GitHub VCS repository:

```powershell
composer config repositories.fnlla-core vcs https://github.com/techayoDEV/fnlla-core.git
composer require techayodev/fnlla-core:3.0.0
```

The package autoloads `Fnlla\Php\` from `src/` and includes the shared helper
file from `src/Support/helpers.php`.

## Create A Core Project

From a clone of this repository:

```powershell
php fnlla make:project ../my-core-app "My Core App"
```

The generated project includes a small public homepage, routing, config,
tests, lint/static-analysis scripts, the `fnlla` CLI launcher and a local
`packages/fnlla-core` path package. It does not create the full FNLLA platform
application; visit [fnlla.com](https://fnlla.com) when you need that profile.

When migrating a generated Core project to the full FNLLA source,
`fnlla:upgrade` may replace files that still exactly match the installed Core
template. Application-owned paths remain protected, and a modified Core-owned
file is reported as a conflict for explicit review instead of being overwritten.

For the full FNLLA platform, product documentation and access options, visit
[fnlla.com](https://fnlla.com).

## Validate

```powershell
composer install
php scripts/test.php
php scripts/lint.php
php scripts/static-analysis.php
```

Repository browser builds use `npm --prefix tools/assets ci` followed by
`npm --prefix tools/assets run build`. Node is unnecessary for the prebuilt
assets. On Windows, use `php fnlla` or `scripts/windows/fnlla.cmd`.
Generated applications keep the tooling layout described by their own README.

## Queue And Runtime Inspection

Queue jobs use the `fnlla.queue.v1` envelope and must be registered in
`queue.job_types`. File and Redis stores use reservations, expiring leases,
bounded retries and durable idempotency markers. Delivery remains at-least-once:
job handlers must recheck permission and lease validity immediately before an
external effect. FNLLA does not promise exactly-once mail, API or payment effects.

The published `QueueStoreInterface` remains the six-method Core v2.2.4 contract
for basic third-party stores. Core's file and Redis stores additionally implement
`ReliableQueueStoreInterface`, which is required for versioned metadata,
`JobContext`, tenant-aware work, lease ownership/renewal and durable idempotency.
A legacy store is called with the original two-argument `push()` signature and
may run only the basic non-contextual flow. Supplying dispatch context or enabling
tenant-aware work without the reliable capability fails before a job is written
or reserved; metadata is never silently discarded.

Run `php fnlla queue:work [max-jobs] [max-seconds]` for a bounded worker and
`php fnlla runtime:inspect` for versioned, redacted local diagnostics. Use
`DatabaseManager::afterCommit()` or the queue/event/mail `*AfterCommit` methods
inside managed transactions; rollback discards deferred callbacks.

## Product Specification

Core ships the neutral `fnlla.product.v1` JSON contract, related evidence,
drift and derived-graph schemas, and synthetic examples under
`resources/product-specification/`. These declarations do not register routes
or prove runtime behavior. Validate a specification and optional module
declarations with:

```powershell
php fnlla product:validate path/to/product.json --module=path/to/module.json
```

The JSON report uses `fnlla.product-validation-report.v1`; a valid declaration
still reports runtime evidence as `not_evaluated`. See
[the Product Specification contract](docs/framework/PRODUCT-SPECIFICATION.md).

## Product Modules

Applications may configure one Product Specification, its complete
`fnlla.module.v1` manifest set and trusted PHP extension classes in
`config/product_modules.php`. The registry validates the same K-04 contract,
resolves dependencies, detects service/route collisions and uses the existing
Container and Router extension points. JSON never names an executable provider
or command.

```powershell
php fnlla module:validate
php fnlla module:list
php fnlla module:inspect work-orders
php fnlla module:enable work-orders
php fnlla module:disable work-orders
```

Enabling a module enables its dependencies. Disabling an active dependency is
refused. Disable is not uninstall: application data and declared assets are
preserved, module routes are omitted immediately, and removal remains an
owner-reviewed or package-manager operation.

## Authorization, Tenancy And Audit

Core includes deny-by-default role/permission and resource-policy primitives,
server-resolved tenant context, explicit tenant-scoped adapters for repositories,
cache, files, exports and tools, and a versioned allowlist-based audit event.
These controls do not require the FNLLA Workspace.

The default `TENANCY_MODE=none` preserves single-tenant behavior. For
`organization` or `custom`, use the `tenant` middleware on scoped routes and
migrate every application-owned data boundary deliberately. Queue dispatch
copies the active authoritative context, and workers revalidate actor access
before handling. See
[Security primitives](docs/framework/SECURITY-PRIMITIVES.md) before enabling a
multi-tenant mode.

## Actions And Domain Events

`ActionRunner` derives actor, tenant, source and correlation from trusted runtime
context, enforces permission/policy before validation, and records the domain
mutation, idempotency receipt, audit and versioned domain events in one managed
transaction. Audit/event relay begins only after commit; rollback publishes no
success. The application must install the reference InnoDB receipt/outbox schema
through a reviewed migration.

Queued listeners inherit actor, tenant, correlation and event idempotency data.
Delivery remains at-least-once, so external-effect handlers must use the event ID
as a business/provider idempotency key. See
[Actions and domain events](docs/framework/ACTIONS-AND-DOMAIN-EVENTS.md).

## Documentation

- [FNLLA documentation hub](https://fnlla.com/docs)
- [Core package docs](docs/README.md)
- [Getting started](docs/framework/GETTING-STARTED.md)
- [Architecture and ownership](docs/framework/ARCHITECTURE.md)
- [Your first capability](docs/framework/FIRST-CAPABILITY.md)
- [Capability reference](docs/framework/CAPABILITIES.md)
- [Operations and recovery](docs/framework/OPERATIONS.md)
- [Runtime contracts](docs/framework/RUNTIME-CONTRACTS.md)
- [Product Specification](docs/framework/PRODUCT-SPECIFICATION.md)
- [Security primitives](docs/framework/SECURITY-PRIMITIVES.md)
- [Actions and domain events](docs/framework/ACTIONS-AND-DOMAIN-EVENTS.md)
- [Trademark notice](docs/framework/TRADEMARKS.md)
- [Support boundary](docs/framework/SUPPORT.md)
- [Security policy](docs/SECURITY.md)

## Branding

FNLLA Core uses the same outline mark, Blueprint Blue palette and TechAyo
attribution as FNLLA. When this repository is shown on its own, use the name
**FNLLA Core** and the Core-specific lockup in `branding/assets/logo/`.

The pinned brand consumer instructions live in [branding/README.md](branding/README.md) and
[branding/BRAND-GUIDE.md](branding/BRAND-GUIDE.md). Keep package names,
commands and namespaces literal, especially `techayodev/fnlla-core` and
`Fnlla\Php\`.

## Maintenance

### Repository map

| Location | Responsibility |
| --- | --- |
| `src/`, `bootstrap/`, `fnlla` | Provider-neutral web runtime, bootstrap and CLI |
| `resources/project-templates/core/` | Application-owned starter files; edit these templates before exporting |
| `resources/product-specification/`, `resources/security/`, `resources/events/` | Versioned declarative contracts |
| `docs/framework/`, `docs/releases/` | Maintained contract guides and historical release notes |
| `docs/CHANGELOG.md`, `docs/CONTRIBUTING.md`, `docs/SECURITY.md` | Maintenance history, contribution and security policies |
| `tools/assets/`, `tools/quality/`, `scripts/windows/` | Browser build inputs, static-analysis configuration and the Windows CLI launcher |
| `scripts/`, `scripts/lib/`, `tests/` | Build, validation and reusable test tooling |
| `branding/` | Pinned identity consumer, distinct from runtime versions |

`vendor/` and `tools/assets/node_modules/` are installed dependencies. `dist/` contains
regenerable package builds; `storage/` holds local runtime and test state.
Neither is a second source tree. Preserve release evidence outside the product
tree before removing an old build, and inspect runtime state before cleanup.

Commit source, tests, dependency locks, explicit environment templates and
maintained documentation. Actual environment files, credentials, private keys,
customer uploads, database dumps, backups, test output and local editor/agent
state must stay outside Git. Keep audit evidence outside the product tree.
`.gitignore` also protects nested environment files; it does not remove files
already tracked or erase secrets from history. Review staged changes before push.

Changes must remain aligned with the public Core boundary and preserve the
standalone package contract. See [contribution guidelines](docs/CONTRIBUTING.md),
[security policy](docs/SECURITY.md) and the [Code of Conduct](https://github.com/techayoDEV/fnlla-core/blob/main/.github/CODE_OF_CONDUCT.md)
before opening an issue or pull request.
