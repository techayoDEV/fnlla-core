# FNLLA Core Changelog

## Unreleased

## 3.1.0 — authorized stable target

- Bind signed native CI package identity to the exact committed stable VERSION
  instead of the historical 3.0.0 label, preserving all source and approval gates.

The owner approved this compatible minor scope on 13 December 2026, conditional
on all final-source release gates. It includes the bounded storage, Apache guard
and static-template changes reviewed below. See [upgrade and acceptance](releases/3.1.0.md).
The stable version label is not a publication or production-readiness receipt.

## 3.1.0-rc.1 — review candidate

Proposed stable version: 3.1.0. Publication approval and final-source acceptance
remain outstanding. See [scope, upgrade and limits](releases/3.1.0.md).

- Bound legacy PHP cache validation to 64 nesting levels and 100,000 visited
  values, rejecting recursive/repeated reference graphs and objects safely.
  File cache reads/writes default to an 8 MiB configurable limit; oversized
  counters fail closed. Queue job reads enforce the existing 2 MiB bound during
  reading; idempotency records are bounded to 64 KiB and cursors to 70 bytes.
  Oversized cursors fail before housekeeping changes receipts or cursor state.

- Allow the emergency response to reuse an application-owned static 503 template
  with explicit message markers, escaped messages and bounded reads. Missing,
  malformed, oversized or symlinked templates retain the built-in response.
  Valid templates through the 1 MiB boundary render independently of regular
  expression backtracking limits.

- Generated applications include an Apache private-tree guard at their root,
  public dotfile denial and directory-listing denial. With Apache 2.4/mod_rewrite
  and enabled overrides, private files stay denied even if the application or its
  parent is accidentally used as the document root. Serve only `public/` and
  preserve both `.htaccess` files. Existing applications must adopt the guards
  explicitly; immutable Core 3.0.0 artifacts and runtime APIs are unchanged.
  Real Apache/PHP tests cover all three document roots and public-route controls.

## 3.0.0 — 2026-10-20

- Harden Core 3 after owner review: selected live fields have
  application-only authority in fresh and cached configuration; removed values
  cannot return from package defaults. Reject malformed caches/null declarations.
  Fence standard queue/outbox reservations and config-cache publication when
  process configuration/environment inputs change. Add named security assertions,
  a disposable Composer/HTTP developer exercise and explicit engineering/release/
  deployment acceptance scopes. The owner authorized exactly Core 3.0.0 stable
  conditional on all final-source CI, artifact and installation gates;
  source metadata does not establish their completion or a production deployment.
- Add an explicitly selected, owner-approved signed local CI release venue
  retaining all 15 native checks. Bind controller signatures/latest sequence,
  approved tool bytes, committed source/policy/workflow/lock/verifiers and original
  per-job logs/artifacts; issue distinct checks from a dedicated GitHub App.
  Final release verification requires actual remote main and that App's latest
  complete successful checks referencing the same receipt. Hosted Actions remains
  separate; no protection, test or publication requirement is waived. Python 3
  and Node.js 22+ are maintainer tools, not application runtime dependencies.
- Preserve config-free minimal bootstrap while watching for a newly added config
  directory. Invalidate configuration source bytecode before evaluation under
  active OPcache; restricted invalidation fails closed. Require real OPcache
  rotation/removal and restricted-API tests in every runtime CI cell.
- Add a neutral trusted-bootstrap required live-field map, unioned and bounded
  with application selections. Integrators preserve mandatory freshness through
  old application files/caches without rewriting them or restoring defaults.

- Require PHP 8.3/8.4/8.5 Linux/Windows and service coverage in the release matrix.
  Verify committed prerelease packages explicitly without granting stable approval;
  build clean candidate packages from Git blobs for cross-platform reproducibility.
  CI/artifact gates remain active under optimized Python and reject duplicated
  required jobs as well as missing, skipped or failed checks.
- Finalize the Core 3.0.0 stable edition following rc.1/rc.2 review and remediation.
  Preserve the original Core 2.8.1 package and historical candidate evidence.
  Replace the implicit `developer_access.users` refresh with an explicit
  `app.live_config_fields` declaration and a fail-closed migration diagnostic.
  Core 3 configuration compilation uses the same package-default/application
  merge as bootstrap and bypasses existing caches. Published package pins,
  interfaces and historical upgrade anchors are preserved.
- Adopt explicit Semantic Versioning without single-digit minor/patch limits.
  Require documented compatibility/migration classification for every release;
  reject malformed version labels before creating package outputs. Published
  artifacts, distribution approval and consumer dependency pins are unchanged.
- Keep the upgrade/recovery/rollback service gate against checksum-pinned
  original Core 2.3.1 and 2.8.1 packages. Reconcile delayed work using the old
  installation's actual list/sorted-set format, preserving already-published
  outbox state. Document staged dependency upgrades and application acceptance
  in `docs/framework/UPGRADING.md`; this does not publish or replace Core 2.8.1.
- Add an optional `app.live_config_fields` allowlist for cached configuration.
  Reload selected top-level keys from trusted application files;
  remove missing keys and reject invalid declarations or linked config files.
  The published 2.8 runtime retains automatic `developer_access.users` refresh;
  Core 3 requires the explicit migration described above. Other
  namespaces remain cached unless selected. No account or authorization API is added.
- Use Workspace names in new optional Framework template references and
  recognize its current managed paths. Keep historical inventory paths in
  upgrade/profile classification so existing applications retain update
  tracking; this does not register old routes, middleware aliases or classes.
- Reject an empty generated-application test selection instead of reporting
  success. Discover nested `*Test.php` files while excluding fixtures, the
  PHPUnit shim, dependencies and symlinks.
- Limit the generated lightweight analysis fallback to application `app/` and
  `src/`; bundled `packages/` retains independent package verification. PHPStan
  and Psalm delegation is unchanged. Fresh-export smoke coverage exercises both
  tools and rejects an application source error and an empty test filter.
- Identify generated configuration and quality tools as application-owned while preserving
  their copyright and MIT attribution. Existing installed applications and
  immutable released packages are not rewritten by these source changes.
- Reject non-string CSRF tokens without PHP conversion warnings, preserve the
  valid session token, and reject malformed Referer navigation on the HTML
  rejection path. Rejected forms return a private, non-storable response.
  Valid forms and ordinary local redirects retain their behavior. No dependency
  or released artifact is replaced; delivery requires a new immutable release.

## 2.8.1 — 2026-10-12

- Keep maintenance history, contribution guidance and the security policy in
  `docs/`; retain the policy in generated bundled Core packages at
  `docs/SECURITY.md`.
- Move repository browser build inputs to `tools/assets/`, PHPStan configuration
  to `tools/quality/` and the Windows convenience launcher to
  `scripts/windows/fnlla.cmd`. Use `npm --prefix tools/assets ci` and
  `npm --prefix tools/assets run build`; `composer analyse` and `php fnlla`
  retain their existing invocation.
- Preserve runtime APIs, dependency pins and generated application tooling.
  Existing applications are not rearranged. These source changes do not alter
  the immutable published Core 2.8.0 release.
- Include the public documentation index, upgrade notes and linked security
  guides in generated bundled packages, and verify their relative links.
- Correct generated application licence guidance to the actual retained
  `packages/fnlla-core/LICENSE.md` notice. Application licence terms are unchanged.

## 2.8.0 — 2026-10-12

Stable minor version following 2.7.2. Install the matching immutable release;
a development checkout does not establish release availability.

- Add optional trusted package configuration defaults through
  `FNLLA_CONFIG_DEFAULTS_ROOT`. Application associative maps override recursively;
  lists and empty arrays replace defaults, including an entire namespace.
- Add public `View::path()` and optional `view.paths` fallback roots. Application
  views retain priority; invalid names, traversal and symlink escapes fail closed.
- Add opt-in `FrameworkUpdateTransaction($root, 'package-publication')` for a
  restricted set of published config, routes, views and assets. Package installs
  still reject legacy in-place framework updates. Recovery journals bind their
  operation and retain compatibility with older file-only journals.
- Persist a hashed standalone transaction component before mutation so a trusted
  recovery entrypoint can recover without application bootstrap or autoloading.
- Refresh cached developer credentials from effective defaults and overrides;
  removing their configuration clears stale cached credentials. Invalid defaults
  roots fail even when a bootstrap cache exists.
- Preserve existing signatures, queue/database formats and generated Core
  applications. No database migration is required. Clear disposable bootstrap
  configuration caches after changing packages or configuration roots. See
  [2.8.0 upgrade notes](releases/2.8.0.md).

## 2.7.2

- Harden generated starter ignore rules for nested environments, credentials,
  private keys, runtime data, local editor state and test/build artifacts.
- Clarify maintained repository ownership and application/source hygiene.
- Retain runtime interfaces and data formats; extend the declared adapter range
  to FNLLA 4 with the same Core contracts. No migration is required from 2.7.1.
- Preserve immutable packages, historical notes and the independent brand edition.

## 2.7.1 — 2026-10-11

This source targets the following patch release contracts. Availability requires
the matching immutable release and exact-commit CI. Existing 2.7.0 packages are
immutable and do not acquire these changes automatically.

- Partial MySQL TLS configuration verifies the server certificate by default;
  explicit `verify_server_cert=false` remains a deliberate opt-out.
- Filtered `QueryBuilder::exists()` uses a parameter-bound `SELECT 1 LIMIT 1`
  probe instead of counting matching rows. Selection, ordering, limit and offset
  remain irrelevant to existence; the builder is reusable after the probe.
- Unknown cache/queue drivers fail configuration instead of silently using files.
- Tenant jobs require an active resolved actor whose ID matches the persisted job.
- Optional typed DI resolves scoped instances. HTTP input uses body, query, then
  route precedence, including explicit null. Malformed JSON produces HTTP 400.
- Nested route prefixes retain outer-to-inner order. JSON clients receive JSON
  routing errors; response header replacement ignores casing and preserves cookies.
- Update recovery validates every entry's checksum and permission metadata before
  restoring any file; payloads cannot replace the transaction journal or lock.
  Permission failures retain recovery evidence. Existing valid journals remain compatible.
  Portable path validation also rejects case aliases of private environment,
  storage, uploads and Git paths, trailing dots and Windows device filenames.
- Cookie directive attributes reject control characters, semicolons and invalid
  SameSite policies. Explicit response headers override defaults irrespective of casing.
- Optional provider failures retain degraded boot and private source diagnostics.
- `queue:work --prune-completed` explicitly expires completed file idempotency
  receipts. It preserves processing/live receipts, uses the queue lock and a
  bounded rotating batch (default 100, maximum 1000). File enumeration remains a
  directory scan; large stores require measurement before claiming bounded I/O.
  Schedule housekeeping locally; it does not create a worker or contact a service.


## 2.7.0 — 2026-10-10

- Core-to-Full upgrade preserves existing application delivery configuration,
  preventing implicit outbox mode changes during profile promotion.

- Run all independent after-commit callbacks and retain aggregate private failure
  evidence. Keep committed Action results separate from durable outbox delivery;
  isolate legacy poison rows and default fresh starters to supervised reliable
  delivery. Existing installations require an explicit migration and worker cutover.
- Add neutral exception reporting, safe uncaught/fatal diagnostics and allowlisted
  queue error codes. Full tracking is now registered upstream. Native PHP error
  text requires restricted opt-in; historical failed-job records remain unchanged.
- Add generator export baselines and text-only EOL comparisons, preserving real
  application edits. Bound file-cache locks to 256 stripes with an explicit legacy
  rollout option and expiry-only cache maintenance. Drain workers before changing
  lock protocols. See docs/framework/RUNTIME-RELIABILITY.md for compatibility.


- Add optional durable application-file snapshots, streamed MySQL whole-database backup/restore and bounded recovery processes for upstream update orchestration. Existing file-only transactions remain compatible. See docs/framework/APPLICATION-SNAPSHOTS.md.

## 2.6.0 — 2026-10-06

- Add opt-in resilience: typed dependency failures, public last-known-good opt-in, isolated optional providers, disposable cache failover, bounded read retries/circuits, safe health and emergency/maintenance artifacts. Preserve immutable installed Core dependencies; see docs/resilience.md for activation and compatibility limits.

- Complete FNLLA Navigation Step 4: keyboard skip/focus, polite route/Region announcements, reduced-motion utilities, menu/search cleanup, script/style nonce preservation and desktop/mobile regression probes. Keep document animations disabled and native SSR/forms authoritative.

- Add FNLLA Navigation Step 3: keyed page/Region lifecycle, read-only Region GET navigation with history and native error fallback, and scoped cleanup. Preserve native POST/CSRF/PRG; Full adds real repository browsing and commit pagination Regions.

- Add FNLLA Navigation Step 2: compatible SSR shell persistence, fresh active/account state, visit-scoped resource cleanup, stable local assets and subtle delayed loading feedback. Keep Regions and form enhancement deferred.

- Add the optional FNLLA Navigation Step 1 layer to starter applications: ordinary HTML links, full-reload opt-out and a small page lifecycle boundary. Preserve complete PHP SSR responses and native form submissions.

- Reorganize the documentation around application setup, architectural ownership,
  a complete capability example and operational recovery. Clarify Core versus
  Full transport responsibilities and immutable-release documentation boundaries.

## 2.5.0 — 2026-10-01

- Harden HTTP mail against redirects and oversized replies; revalidate persisted
  domain-event actor/tenant identities before listener delivery; reject inactive
  sessions and authentication attempts using one shared status policy.
- Reject mail, queue and after-commit effects inside unmanaged PDO transactions;
  restore transaction bookkeeping and invalidate connections after rollback
  failure. Failed nested rollback cannot be swallowed to commit its parent.
- Reject unknown validation rules and invalid parameters, enforce required before
  nullable and measure declared strings by length. Publish effective capability
  array bounds and reject impossible definitions. Replace module state without
  deleting the previous snapshot; synchronize readers and writers.
- Bound and redact log text; omit raw exception messages and trace arguments.
  See `docs/framework/AUDIT-HARDENING.md` for compatibility and operational changes.
- Add optional ActionMetadata, strict bounded input/output shapes, a trusted
  ApplicationContext provider, ActionExecutor and an ApplicationSchema projection
  over the existing ActionRegistry. Capabilities default to internal; discovery
  checks permissions and outputs omit hidden fields. No transport is added.
- Share the legacy transaction/receipt/outbox implementation with capability
  commands; retain legacy receipt keys and add separate versioned capability
  receipt scopes. Output violations roll back; callback failures after commit
  receive an explicit safe error. Queries avoid mutation transactions.
- Add an optional Product Module action registration interface. Shared bootstrap
  now registers enabled module services/actions in CLI and HTTP; disabling a
  module invalidates its registered actions. Reload bootstrap for service changes.
- Include local capability metadata in runtime inspection. Transactional command
  identities remain restricted to the application domain; authenticated custom
  query identities require a trusted context provider. See CAPABILITIES.md for
  the schema subset, security boundary and compatibility limitations.

## 2.4.0 — 2026-10-01

- Recognize pristine installed Core launcher bytes when upgrading to Framework,
  including packages built with different checkout line endings; retain conflicts
  for application edits.
- Require clean committed sources for stable packages, build from Git blobs and
  verify deterministic archives plus fresh Composer consumers on Windows/Linux.
  Add an exact-commit CI gate and a released 2.3.1 upgrade/crash/rollback drill.
- Extend `runtime:inspect` with versioned routes, source provenance, public
  contract signatures, dependency versions and configuration origins. CLI
  inspection no longer connects a queue for counts. Add bounded, redacted
  `runtime:doctor` probes and optional explicit `openapi:export` (OpenAPI 3.1.1).
- Add optional leased MySQL outbox delivery, poison quarantine, bounded retry,
  `outbox:work`, `outbox:status` and explicit `outbox:retry`. Enabling reliable
  delivery requires a side-table migration and coordinated publisher restart.
- Separate Redis ready and delayed work, migrate legacy delayed entries during
  reservation and reject false-empty scans. Stop old workers before upgrading;
  older versions cannot consume the new delayed sorted set.
- Publish cache/reliable-queue adapter conformance checks; add Windows quality
  jobs, real concurrent outbox checks and a synthetic four-task agent evaluator.
  See `docs/framework/DEVELOPER-WORKFLOW.md` and `OUTBOX-OPERATIONS.md` for limits.
- Expand shared maintainer/application agent guidance with ownership, runtime
  boundaries and verification paths. Add Claude Code and Copilot entrypoints to
  the repository and new Core applications; no runtime API changes.
- Renew queue processing idempotency markers with their leases, rejecting lost
  claims; add long-running job regression coverage for file and Redis stores.
- Add optional atomic fixed-window rate-limit admission and use it in HTTP
  throttling. Preserve the existing cache interface and legacy counter methods.
- Lock file-cache reads and mutations consistently, publish complete entries
  atomically, and fail closed on counter corruption or persistence failure.
- Exercise Apache/PHP upload denial including PATH_INFO, require symlink coverage
  in Linux CI, and expose an explicitly unapproved local-review artifact mode.
  See `docs/framework/CONCURRENCY-AND-RATE-LIMITS.md` for upgrade impact.
- Derive public upload names from detected MIME types, validate direct disk
  uploads, and reject nested symlinks; generated projects deny active upload
  paths through Apache and the PHP development router. See
  `docs/HTTP-UPLOAD-VALIDATION.md` for compatibility and deployment impact.
- Quarantine malformed Redis pending jobs and expired leases without blocking
  valid work queued behind them.
- Add development-only PHPStan analysis and an isolated MySQL/Redis CI gate,
  including concurrent process reservation and durable idempotency checks.
- Keep the reliable queue store type explicit inside the worker and exclude
  generated analysis cache files from PHP lint.
- Preserve Core exception logging when the optional full-FNLLA issue tracker is
  absent, and report a clear error if panel branding is requested without its
  optional extension.
- Document 2.4.0 public contracts, compatibility and operational upgrade steps.

## 2.3.1

### Release Summary

- Recognize pristine Core-owned template files during `fnlla:upgrade` so a
  freshly generated Core project can migrate to the full Framework without
  false project-content conflicts.
- Preserve application-owned paths and fail visibly when a Core-owned target
  was modified locally.
- Keep upgrade application inside the existing transactional rollback and
  recovery boundary.

## 2.3.0

### Release Summary

- Promote the exact validated RC.2 runtime and public API to stable without
  behavioral changes.
- Preserve Core package bytes and manifests through direct and Framework
  exports, including clean Composer consumers.
- Retain the compatible legacy queue-store contract while reliable envelopes
  fail closed unless the explicit reliable capability is implemented.
- Keep long-lived HTTP workers unsupported and production RPO/RTO unclaimed.

## 2.3.0-rc.2 — Local candidate

- Preserve package bytes and manifest integrity when the Core exporter
  customizes application-owned templates.
- Generate directly installable prerelease projects with an exact bundled Core
  version and matching Composer stability policy.
- Reject registered or versioned reliable envelopes when a six-method legacy
  queue store reads or retries them, before the handler or any external effect.
- Export Core-specific product guidance containing only commands available in
  the Core profile.
- Keep this candidate local-only with `release_approved=false`; no artifact,
  tag, package or official channel is published by this change.

## 2.3.0-rc.1 — Local candidate

- Restore the published Core v2.2.4 six-method `QueueStoreInterface` contract
  for third-party stores while retaining metadata, reservation ownership,
  lease renewal and idempotency through the explicit
  `ReliableQueueStoreInterface` capability.
- Add a separate-process v2.2.4 consumer fixture proving the two-argument
  legacy push path and fail-before-mutation behavior for unsupported context.
- Keep this candidate local-only with `release_approved=false`; publication,
  official-channel installation and external exact-commit CI remain separate
  gates.

## 2.3.0-alpha.9 — Unreleased candidate

- Add server-derived `ActionContext`, a permission-first Action registry/runner,
  transactional idempotency receipts and audit/domain-event outbox storage.
- Add `fnlla.domain-event.v1`, synchronous/queued versioned listener registration
  and post-commit relay with explicit at-least-once/idempotency limits.
- Export the action configuration, reference MySQL DDL and public event schema;
  no schema is installed implicitly.

## 2.3.0-alpha.7 — Unreleased candidate

- Add Core-only deny-by-default roles, permissions, resource policies and
  guarded role assignment while preserving existing Gate callbacks through an
  explicit migration map.
- Add server-resolved `none` / `organization` / `custom` tenant context,
  revalidated queue context and explicit repository/cache/file/export/tool
  isolation adapters with reset after every HTTP or job work unit.
- Add the versioned `fnlla.audit-event.v1` contract and a locked,
  retention-bounded JSON adapter with before/after allowlists and sensitive-key
  redaction.

## 2.3.0-alpha.5 — Unreleased candidate

- Add the Core-owned `ProductModuleRegistry` and explicit
  `module:list|inspect|validate|enable|disable` lifecycle commands on the same
  `fnlla.module.v1` contract used by `product:validate`.
- Resolve dependencies, fail on service/route collisions, keep Product Modules
  separate from Developer Panel flags and preserve data/assets across
  disable/re-enable. Module routes are deliberately excluded from the
  application route cache so a disabled privileged endpoint cannot remain live.

## 2.3.0-alpha.4 — Unreleased candidate

- Add the standalone `product:validate` command and Core-owned
  `ProductValidator` with deterministic `fnlla.product-validation-report.v1`
  output.
- Validate `fnlla.product.v1` and declarative `fnlla.module.v1` inputs,
  including types, references, duplicates, dependency cycles, capabilities and
  workflow transitions without implementing module lifecycle behavior.

## 2.3.0-alpha.3 — Unreleased candidate

- Add the neutral `fnlla.product.v1` intent contract, separate implementation-
  facts, drift and derived-graph schemas, explicit historical-blueprint
  migration and a synthetic two-tenant property-maintenance example.

## 2.3.0-alpha.2 — Unreleased candidate

- Add scoped DI lifetimes, versioned queue envelopes, per-job context reset,
  lease renewal, durable idempotency and bounded graceful workers.
- Add post-commit queue/event/mail boundaries and redacted runtime inspection.

## 2.3.0-alpha.1 — Unreleased candidate

This local candidate establishes FNLLA Core as the single editable runtime
source consumed by FNLLA Framework. It adds runtime identity configuration,
SemVer-aware project export and deterministic package metadata, provenance,
manifest and ZIP generation.

The candidate is not release-approved or published. The previously published
local tag baseline remains `v2.2.4` until the Core release owner approves an
exact clean commit and immutable artefact.

### Environment

- PHP `^8.3`;
- required extensions: fileinfo, JSON, mbstring, PDO and session;
- PDO MySQL is required for the maintained MySQL connection;
- Redis is required only for Redis cache, queue or session drivers.

### Distribution

Local artefacts set `release_approved=false`. They include
`FNLLA-PACKAGE.json`, `FNLLA-PROVENANCE.json`, `FNLLA-MANIFEST.sha256`, a
reproducible ZIP and an archive checksum. Publication remains a separate action.

## 2.2.4

Published baseline before the K-02 single-Core candidate.
