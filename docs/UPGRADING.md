# Upgrading

## Table of contents

- [Unreleased](#unreleased)
- [To 1.20.0](#to-1200)
- [To 1.19.0](#to-1190)
- [To 1.18.4](#to-1184)
- [To 1.18.3](#to-1183)
- [To 1.18.2](#to-1182)
- [To 1.18.1](#to-1181)
- [To 1.18.0](#to-1180)
- [To 1.17.1](#to-1171)
- [To 1.17.0](#to-1170)
- [To 1.16.0](#to-1160)
- [To 1.15.0](#to-1150)
- [To 1.14.1](#to-1141)
- [To 1.14.0](#to-1140)
  - [Security behaviour changes (REQ-SEC-004)](#security-behaviour-changes-req-sec-004)
  - [Template contract (REQ-UI-003)](#template-contract-req-ui-003)
  - [Configuration (REQ-UI-003 vocabulary)](#configuration-req-ui-003-vocabulary)
- [To 1.13.0](#to-1130)
- [To 1.12.0](#to-1120)
  - [Web UIs require form CSRF protection at compile time](#web-uis-require-form-csrf-protection-at-compile-time)
- [To 1.11.0](#to-1110)
  - [Web UI forms are Symfony Form types (REQ-TWIG-003 / REQ-TWIG-005)](#web-ui-forms-are-symfony-form-types-req-twig-003--req-twig-005)
- [To 1.10.1](#to-1101)
- [To 1.10.0](#to-1100)
- [From 1.8.0 to 1.9.0](#from-180-to-190)
- [From 1.7.0 to 1.8.0](#from-170-to-180)
- [From 1.6.1 to 1.7.0](#from-161-to-170)
- [From 1.6.0 to 1.6.1](#from-160-to-161)
- [From 1.5.x to 1.6.0](#from-15x-to-160)
- [From 1.4.6 to 1.5.0](#from-146-to-150)
- [From 1.4.4 to 1.4.5](#from-144-to-145)
- [From 1.4.3 to 1.4.4](#from-143-to-144)
- [To 1.4.3](#to-143)
- [To 1.4.2](#to-142)
- [To 1.4.1](#to-141)
- [1.x](#1x)
- [To 1.3.0 (from 1.2.3)](#to-130-from-123)
- [To 1.2.3 (from 1.2.2)](#to-123-from-122)
- [To 1.2.2 (from 1.2.1)](#to-122-from-121)
- [To 1.2.1 (from 1.2.0)](#to-121-from-120)
- [To 1.2.0 (from 1.1.3)](#to-120-from-113)
- [To 1.1.3 (from 1.1.2)](#to-113-from-112)
- [To 1.1.2 (from 1.1.1)](#to-112-from-111)
- [To 1.1.1 (from 1.1.0)](#to-111-from-110)
- [To 1.1.0 (from 1.0.x)](#to-110-from-10x)
- [To 1.0.0 (from 0.4.x)](#to-100-from-04x)
- [To 1.0.0 (from 0.3.x or earlier)](#to-100-from-03x-or-earlier)
- [0.x (historical)](#0x-historical)
- [To 0.4.1 (from 0.4.0)](#to-041-from-040)
- [To 0.4.0 (from 0.3.x)](#to-040-from-03x)
- [To 0.3.10 (from 0.3.9)](#to-0310-from-039)
- [To 0.3.9 (from 0.3.8)](#to-039-from-038)
- [To 0.3.8 (from 0.3.7)](#to-038-from-037)
- [To 0.3.7 (from 0.3.6)](#to-037-from-036)
- [To 0.3.6 (from 0.3.5)](#to-036-from-035)
- [To 0.3.5 (from 0.3.4)](#to-035-from-034)
- [To 0.3.4 (from 0.3.3)](#to-034-from-033)
- [To 0.3.3 (from 0.3.2)](#to-033-from-032)
- [To 0.3.2 (from 0.3.1)](#to-032-from-031)
- [To 0.3.1 (from 0.3.0)](#to-031-from-030)
- [To 0.3.0 (from 0.2.x)](#to-030-from-02x)
- [To 0.2.0 (from 0.1.x)](#to-020-from-01x)
- [To 0.1.0 (first tagged release)](#to-010-first-tagged-release)
- [From 1.5.0 to 1.5.1](#from-150-to-151)
- [To 1.5.0](#to-150)
- [To 1.4.6](#to-146)
- [To 1.4.0](#to-140)
  - [Twig Extra Bundle (REQ-TWIG-004)](#twig-extra-bundle-req-twig-004)
  - [Twig-CS-Fixer (maintainers)](#twig-cs-fixer-maintainers)

## Unreleased

## To 1.20.0

From **1.19.0**:

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

Nothing is required: without new configuration the bundle reads the same configuration and environment variables as 1.19 (REQ-RUNTIME-004, [Runtime settings](CONFIGURATION.md#runtime-settings-req-runtime-004)).

Behaviour changes to check:

- **Exceptions from the backends.** Any client failure (transport error or other throwable) or a non-2xx answer from DeepL, Google or LibreTranslate is now a `RuntimeException` whose message has every configured key replaced by `[redacted]`, and it carries no previous exception. Code that caught `Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface` around `MachineTranslatorInterface::translate()` should catch `RuntimeException` instead (Symfony's `TransportException` also extends it). `fill-missing` is not affected.
- **Key validation.** A key must be 1–512 printable characters without spaces (surrounding whitespace is trimmed). A key that does not match is refused before any request, so a stray inner space or newline in `.env` now fails with "API key is invalid" instead of a 403 from the provider.
- **DeepL endpoint validation.** `deepl_endpoint` must be an absolute `http(s)` URL without credentials or fragment. Otherwise DeepL calls fail with "DeepL endpoint is not an absolute http(s) URL".
- **Unset key variables.** `DEEPL_AUTH_KEY` and `GOOGLE_TRANSLATE_API_KEY` are read with `env(default::…)`. An unset variable no longer stops the machine-translation services from being built. It is reported as a missing key when that backend is used.
- **Clamped ranges.** Values beyond these bounds are now clamped. `Configuration` has no upper bound for the first three, so a larger configured value is silently lowered.

  | Setting | Allowed range |
  |---------|---------------|
  | `machine_translation_max_requests_per_run` | at most 1,000,000 |
  | `overrides.cache_ttl` | at most 31,536,000 s (one year) |
  | `overrides.max_length` | 1 to 1,000,000 |
  | `machine_translation_http_timeout` | 1 to 300 |
  | `machine_translation_min_interval_ms` | 0 to 60,000 |
- **LibreTranslate URL and network (REQ-RUNTIME-004 rule 8).** Nothing changes for the configured `libretranslate_base_url`. It is trusted as in 1.19, so a self-hosted `http://libretranslate:5000` with `libretranslate_allow_http: true` keeps working without new switches. The stricter rules apply only when Instance Settings or a host provider serves a *different* URL:
  - it must be an origin plus a plain path;
  - it must use the default port, unless `libretranslate_allow_custom_port` is set;
  - its requests go through `NoPrivateNetworkHttpClient`, unless `libretranslate_allow_private_network` is set.

  Both switches are env-only literal booleans.
- **Redirects.** DeepL, Google and LibreTranslate requests no longer follow redirects (`max_redirects: 0`). A 3xx answer fails like any other non-2xx answer. A base URL or endpoint that redirects (for example `http://` to `https://`, or a missing trailing path) is a misconfiguration: point the setting at the final URL.
- **Profiler.** Since 1.20 the bundle's objects keep keys out of dumps. Symfony's HTTP client profiler panel in dev still records outgoing requests, keys included, so do not use real keys with the profiler enabled.
- **LibreTranslateBaseUrlGuard.** `assertAllowed()` has a new `$strict` flag (default `false`: the 1.19 checks). It checks userinfo first, and its messages no longer quote the URL.
- **DeepL endpoint from a provider.** A host provider (or Instance Settings) can only select an official DeepL URL or exactly the configured `deepl_endpoint`. Anything else is refused before a request is sent.
- **Instance Settings floor.** `composer.json` now declares `conflict: nowo-tech/instance-settings-bundle <1.25`.
- **Constructors.** `DeeplMachineTranslator`, `GoogleTranslateMachineTranslator`, `LibreTranslateMachineTranslator`, `ThrottledMachineTranslator`, `TranslationYamlFillMissingCommand`, `TranslationOverrides` and `TranslationOverrideController` take an optional last argument, `?TranslationYamlToolsConfigProviderInterface $config`. With it, the scalar arguments are ignored. Code that builds these classes by hand keeps working unchanged.

Optional, to serve the settings from the database:

```yaml
# config/packages/nowo_translation_yaml_tools.yaml (nowo-tech/instance-settings-bundle registered)
nowo_translation_yaml_tools:
    runtime_settings:
        source: instance_settings
```

Or alias `Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsConfigProviderInterface` to your own provider.

## To 1.19.0

From **1.18.4**:

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

Concurrency (REQ-RUNTIME-003), see [CONCURRENCY.md](CONCURRENCY.md). No configuration change is required.

```bash
composer update nowo-tech/translation-yaml-tools-bundle --with-dependencies
```

- **New runtime dependencies:** `nowo-tech/transaction-contract` ^1.0 and `nowo-tech/transaction-doctrine` ^1.7. The
  latter requires `doctrine/dbal` (^3.8.2 || ^4.0), so a host that uses only the YAML console tools now installs DBAL
  too. Nothing is registered unless `missing_translation_log` or `overrides` is enabled.
- **Lock conflicts on the Web UI answer 409, not 500.** A deadlock, lock wait timeout or serialization failure on the
  overrides desk or the missing-log pages now answers 409 with `X-Conflict-Code: CONFLICT_001` and `Retry-After`
  (`CONFLICT_002` without `Retry-After` when part of the request was committed), rendered by your error page. Set
  `conflict_response.status: 503` to keep a Service Unavailable answer. Unique violations and lost connections are
  still real errors.
- **Exception type of a lock conflict (BC note).** `TranslationOverrides::set()` / `write()` / `flush()`,
  `TranslationOverrideEditor::save()` / `reset()` / `flush()`, `TranslationOverrideRepository::flush()` and
  `MissingTranslationLogRepository::flush()` / `persistBuffer()` / `clearAll()` / `clearByStatus()` run in a write
  unit. A deadlock, lock wait timeout or serialization failure now reaches you as
  `Nowo\TransactionContract\TransientStorageFailure` with the DBAL exception as previous, instead of the bare DBAL
  exception. Catch `TransientStorageFailure` (or walk `getPrevious()`). Other exceptions are unchanged.
- **Inside your transaction.** Called inside a transaction you opened, a bundle write is a savepoint; after a failure
  the nesting level is rolled back to where you were, and the missing-log buffer is not replayed in place (the failure
  is rethrown to you).
- **New public API (additive):** `TranslationOverrides::write(callable $stage)`,
  `TranslationOverrideRepository::transactional(callable $work)` and `isCleanBundleManager()`, an optional
  `?string $managerName` second constructor argument on both repositories, the `conflict_response` options, the
  `MissingTranslationLogRepository::PERSIST_CHUNK` constant and the `conflict.retry` / `conflict.committed` translation
  keys. `TranslationOverrides::set()` with `flush: true` now stages and writes in one unit (it used to stage, then
  flush).
- **Dedicated entity manager.** With `doctrine.entity_manager` naming a dedicated manager, a failed bundle write now
  resets that manager at once (transaction-doctrine `forEntityManager()`), instead of at its next use.
- **Missing log on PostgreSQL (fix, >= 1.2.1 < 1.19.0).** The missing log never recorded anything on PostgreSQL: the
  upsert failed at parse time ("column reference is ambiguous"), even for a new key, and the buffer was dropped. Nothing
  to migrate; the log fills from this version.
- **First-save race with staged rows.** `TranslationOverrides::write()` (and `save()` / `reset()` / `set()` with
  `flush: true`) runs its unit again after the first-save race only when the bundle's own manager had nothing pending.
  If you staged rows with `flush: false` first, or use the deprecated default-manager modes, the unique violation is
  rethrown (those staged rows were not written); retry the whole form.
- **Missing-log ids.** A buffer is written in (locale, domain, message) order, so new rows get their ids in that order
  rather than in the order the keys were met.
- **DBAL 3.** transaction-doctrine 1.7 returns the driver's result from `Connection::commit()` again on DBAL 3 (1.6.x
  returned `null`); the bundle does not install commit tracking on your connections.
- **Worker mode.** A closed entity manager of yours is not replaced by the bundle; only transaction-doctrine's
  `WorkerConnectionHygiene` (or your own) replaces it between requests.

## To 1.18.4

From **1.18.3**:

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

## To 1.18.3

From **1.18.2**:

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

## To 1.18.2

From **1.18.1**:

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

Patch release, no configuration change, no migration. A unit-of-work boundary now drops the bundle's private entity
manager before it inspects the unflushed work, so a manager whose unit of work throws is never kept (audit NX). The
boundary logs a warning instead of throwing. Nothing to do in host code.

## To 1.18.1

From **1.18.0**:

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

Patch release, no configuration change, no migration. The bundle's boundary subscribers now track every console run,
Messenger message and main request at `PHP_INT_MAX` (audit NM / NL2-v), so a host `console.terminate` /
`console.error` listener that throws or stops the propagation can no longer stop the bundle's entity manager and
override memo from being cleared between requests. Behaviour change for an edge case only: a main request handled
in-process inside another main request no longer clears the bundle manager (it belongs to the outer request). Nothing
to do in host code.

## To 1.18.0

From **1.17.x**:

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

No configuration change, no migration: the tables and the connection do not change.

**What changes (REQ-ARCH-001 rule 6).** With `doctrine.entity_manager` unset (the default), the bundle now reads and
writes its rows (text overrides, missing-log status changes) through its own private entity manager, built on the
connection, mapping, event manager and SQL filters of your default manager. A bundle write no longer flushes the
changes your application left pending on its manager, and a failed bundle write no longer closes your manager.

Check your code for these cases:

- **Form bridge with `flush: false`.** If you stage texts with `TranslationOverrideEditor::save(..., flush: false)` (or
  `TranslationOverrides::set(..., flush: false)`) and let your own `$entityManager->flush()` write them, switch to:

  ```php
  $editor->save('messages', 'site.intro', $texts, flush: false);
  $connection->transactional(function () use ($entityManager, $editor): void {
      $editor->flush();        // the texts first (+ cache invalidation)
      $entityManager->flush(); // then your entities: nothing staged is left for the deprecated bridge
  });
  ```

  Until 2.0 a `postFlush` bridge still writes the staged texts right after your manager's flush (after its commit,
  not in the same transaction) and triggers a deprecation. If that bridge flush fails (for example a duplicate key),
  the error is logged and **not** rethrown: your flush is already committed, and rethrowing from `postFlush` would
  leave your unit of work dirty (its next flush would write your rows twice). The staged texts are then lost.
- **Bundle entities loaded through your own manager.** `TranslationOverride` and `MissingTranslationLog` rows are
  managed by the bundle's manager, not by `EntityManagerInterface`: change them through `TranslationOverrides`,
  `TranslationOverrideEditor` or the bundle repositories (`TranslationOverrideRepository::flush()`,
  `MissingTranslationLogRepository::flush()`), not with your manager's `persist()` / `flush()`.
- **Doctrine listeners.** The private manager shares your event manager, so your `onFlush` / `postFlush` listeners see
  the bundle's flushes as before, with `$args->getObjectManager()` being the private manager. Listeners must use
  `$args->getObjectManager()`, never an injected `EntityManagerInterface`: an audit or blame listener that persists
  rows (or associations to your entities) through an injected manager during a bundle flush makes the bundle save
  fail, or writes into your manager.
- **SQL filters.** The filters enabled on your manager, with their parameters (`setParameter()` /
  `setParameterList()`), are copied to the private manager on every call. State a filter receives in another way (a
  setter, a constructor dependency set after `enable()`) is not copied: the private manager gets a fresh instance of
  the filter class. Pass tenant-like state as filter parameters.
- **Staged work that is undefined.** Bundle changes staged with `flush: false` (or loaded entities edited without a
  flush) across a host transaction that is rolled back, or across a Messenger message received with `NoAutoAckStamp`
  (batch handlers that acknowledge later), are undefined in 1.18: they may be written with stale values or discarded
  at the next boundary (a warning is logged when a boundary discards them). Flush bundle changes in the unit of work
  that makes them.
- **Worker mode.** The bundle's manager is dropped at every outermost boundary (main request start / terminate,
  Messenger message, outermost console command). Your own managers are still yours to clear when you bypass the
  services resetter (see [FRANKENPHP-WORKER-AUDIT.md](FRANKENPHP-WORKER-AUDIT.md)).

**Opt-out (deprecated, removed in 2.0):**

```yaml
nowo_translation_yaml_tools:
    doctrine:
        private_entity_manager: false   # pre-1.18: write through the default manager
```

With `doctrine.entity_manager: <name>` (1.17.0) nothing changes for writes; that manager is now also cleared at the
boundaries, unless it is your default manager.

**`doctrine.entity_manager` naming your default manager** (for example `entity_manager: default`) keeps the 1.17 write
path unchanged: bundle writes go straight to your default manager, so a bundle flush also flushes your pending
changes, and a failed bundle flush resets (`resetManager()`) your default manager. Since 1.18 the container build
triggers a deprecation for it. Remove the option (the bundle then uses its private manager) or name a dedicated
manager.

## To 1.17.1

From **1.17.0**:

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

No configuration change is needed. The override map memo is now dropped at the request, Messenger and console
boundaries by a bundle-registered subscriber, so hosts that run without the services resetter (or consumers with
`--no-reset`) see overrides saved by other workers. Hosts that bypass the resetter must still clear their own entity
managers at those boundaries (see [FRANKENPHP-WORKER-AUDIT.md](FRANKENPHP-WORKER-AUDIT.md#usage-recommendations-in-worker-mode)).

## To 1.17.0

From **1.16.0**: `composer update nowo-tech/translation-yaml-tools-bundle`. No configuration change is needed.

- A closed override manager is now reset by name; the bundle no longer resets the host's default manager.
- Optional: `nowo_translation_yaml_tools.doctrine.entity_manager: <name>` maps the bundle entities on a dedicated
  manager. The host must declare it in its own `doctrine.orm.entity_managers`, with its own connection and schema.
  Otherwise the build fails, also for a mistyped name: the bundle never creates the manager for you.
  - The entities are mapped there only, also when the default manager uses `auto_mapping`.
  - The host's default manager (its `default_entity_manager`, or `default` when unset) stays the default and the
    autowired `EntityManagerInterface`.

  Default `null`: the default manager, as before.

## To 1.16.0

From **1.15.0**:

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

## To 1.15.0

From **1.14.1**:

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

**New required dependency: `nowo-tech/form-kit-bundle` (^2.16).** The Web UI forms are FormKit Types
(REQ-TWIG-005 rule 11) using the profile `nowo_form_kit.profiles.translation_yaml_tools`, prepended by the bundle.
Register `Nowo\FormKitBundle\NowoFormKitBundle` in `config/bundles.php` if Flex did not. Field names, CSRF token
ids, labels and rendered markup are unchanged. To change field classes / row attributes, define the
`translation_yaml_tools` profile in `nowo_form_kit` instead of overriding the templates (see
[CONFIGURATION](CONFIGURATION.md#form-profile-formkit)); themes still come from `twig.form_themes` /
`overrides.web_ui.form_themes`.

## To 1.14.1

From **1.14.0**:

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

The missing-log and overrides Web UI routes are no longer picked up by the Symfony >= 7.3 default `routing.controllers`
import. If a Web UI is enabled and your application never imported its routes, import them explicitly (see
[USAGE](USAGE.md)):

```yaml
# config/routes/nowo_translation_yaml_tools.yaml
nowo_translation_yaml_tools_missing_log_ui:
    resource: '@NowoTranslationYamlToolsBundle/Resources/config/routes/missing_translation_log_ui.yaml'
    prefix: '%nowo_translation_yaml_tools.missing_translation_log.web_ui.path_prefix%'
nowo_translation_yaml_tools_overrides_ui:
    resource: '@NowoTranslationYamlToolsBundle/Resources/config/routes/translation_override_ui.yaml'
    prefix: '%nowo_translation_yaml_tools.overrides.web_ui.path_prefix%'
```

## To 1.14.0

From **1.13.0**:

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

Applies only when `missing_translation_log.web_ui.enabled` or `overrides.web_ui.enabled` is `true` (except the
security notes, which apply to every configuration).

### Security behaviour changes (REQ-SEC-004)

- **Literal booleans (L1).** `missing_translation_log.enabled`, `missing_translation_log.web_ui.enabled`,
  `missing_translation_log.web_ui.security.allow_unauthenticated` (and the deprecated top-level
  `web_ui.allow_unauthenticated`), `overrides.enabled`, `overrides.web_ui.enabled` and
  `overrides.web_ui.security.allow_unauthenticated` no longer accept `%env(bool:…)%` (or any non-boolean): the
  container build fails with "must be a literal boolean". Such a value used to be treated as `true` whatever the env.
  Use per-environment config files (`config/packages/dev/…`) instead.
- **`allow_unauthenticated` is dev-only (L2).** With `web_ui.security.allow_unauthenticated: true` the container now
  refuses to compile unless `kernel.debug` is true. Production configs must set it to `false` (default) and protect the
  UI with `security.access_roles` + `access_control`.
- **Override placeholders (L4).** Saving an override whose placeholders (`%name%`, ICU `{name}`) differ from the
  shipped text is refused: HTTP 422 with a field error in the desk, `InvalidArgumentException` from
  `TranslationOverrideEditor::save()` (host form bridge: call `placeholderErrors()` first). Existing rows are not
  touched. The default sanitizer drops `class` on `<span>`: overrides relying on host CSS classes lose them on the next
  save / map load.
- **Dist archive (L3).** `demo/`, `tests/`, tooling and `docs/images/` are no longer in the Composer dist (zipball).

```bash
composer update nowo-tech/translation-yaml-tools-bundle nowo-tech/ui-kit-bundle
```

### Template contract (REQ-UI-003)

The Web UI pages are UiKit page scaffolds; see [TEMPLATES](TEMPLATES.md) for every page → scaffold, view model and data
block.

1. **UiKit bundle.** Register `Nowo\UiKitBundle\NowoUiKitBundle` in `config/bundles.php` (Flex does it). The container
   now refuses to compile when a Web UI is enabled without it.
2. **Layout.** Pages render in `nowo_ui_kit.layouts.admin` (default `@NowoUiKit/layout/admin.html.twig`). Set it once
   for every Nowo bundle, or set `web_ui.layout_template` for one UI only; the layout renders the UiKit canonical
   blocks (one-file bridge example in [CONFIGURATION](CONFIGURATION.md#web-ui-layout-and-theme-req-ui-003)). The host
   loads its CSS framework: the bundle no longer loads Bootstrap from jsDelivr.
   - A **1.x layout** keeps working through a deprecated bridge (deprecation notice; removed in 2.0): for the missing
     log, a layout rendering `{% block nowo_translation_yaml_tools_missing_log_content %}` (the
     `layout_integrate_dashboard_menu.html.twig` / `layout_integrate_breadcrumb_kit.html.twig` bridges, or your own);
     for the overrides desk, a layout rendering `{% block body %}` (`title`, `stylesheets`, `javascripts`).
   - The former defaults `@NowoTranslationYamlToolsBundle/missing_translation_log/layout.html.twig` and
     `@NowoTranslationYamlToolsBundle/text_override/layout.html.twig` were removed; configured explicitly they mean
     "UiKit layout".
   - DashboardMenu / BreadcrumbKit >= 2.7 no longer ship `dashboard/layout.html.twig`: point
     `nowo_ui_kit.layouts.admin` at their UiKit layout instead of the `layout_integrate_*` bridges (which only work
     with those bundles < 2.7). The DashboardMenu bridge no longer loads Bootstrap Icons from a CDN.
3. **Removed templates.** `missing_translation_log/{layout,base,_status_filters,_table}.html.twig` and
   `text_override/{layout,form_theme}.html.twig` no longer exist; application copies under
   `templates/bundles/NowoTranslationYamlToolsBundle/` are ignored. The blocks `missing_log_breadcrumb`,
   `missing_log_body`, `missing_log_page_header`, `missing_log_status_filters`, `missing_log_table` are gone, and the
   BreadcrumbKit `trail` variable is no longer rendered (use `PageHeader::breadcrumbs` / BreadcrumbKit through UiKit).
4. **Page overrides.** `missing_translation_log/index.html.twig` and `text_override/index.html.twig` fill
   `nowo_ui_list_row`, `text_override/edit.html.twig` fills `nowo_ui_form_body`; the header, tabs, filters, table, row
   actions, pagination, confirm dialogs, empty state and flashes come from the scaffolds. A full copy of a 1.x page
   keeps receiving the 1.x variables but no longer matches the host theme: rebuild it as a
   `web_ui.templates.<page>` template that extends the bundle page and overrides one data block.
5. **No inline handlers.** Clear current status / Clear all rows / Restore shipped text ask for confirmation in the
   UiKit `<dialog>` (UiKit scripts, loaded by `nowo_ui_scripts`) instead of `onsubmit="return confirm()"` or the
   confirmation checkbox. `translation_override_reset[confirm]` is now a hidden field with value `1` (a POST without
   it is still refused). The edit form has no `texts[_tab]` field (UiKit locale tabs; a stale `_tab` is ignored).
6. **CSS.** The `nowo-tyt-tab*` classes and the inline `<style>` are gone; restyle through `nowo_ui_kit.theme`
   (`classes`, `tokens`, `theme.bundles.NowoTranslationYamlToolsBundle`).
7. **Lists are paginated** (`?page=` / `?per_page=`; missing log 50 rows by default instead of the first 500).

### Configuration (REQ-UI-003 vocabulary)

- New: `missing_translation_log.web_ui.templates.index`, `overrides.web_ui.templates.index|edit`,
  `overrides.web_ui.form_themes`.
- Changed default: `web_ui.layout_template` → `null` (both UIs).
- Deprecated: `missing_translation_log.web_ui.css_framework` (set `nowo_ui_kit.css_framework`; until 2.0 it still
  seeds the UiKit value when unset — default `bootstrap5`, as before), `web_ui.required_role` →
  `web_ui.security.access_roles`, top-level `web_ui.allow_unauthenticated` → `web_ui.security.allow_unauthenticated`.
  The Twig globals `nowo_translation_yaml_tools_missing_log_layout_template` / `nowo_translation_yaml_tools_css_framework`
  stay for host templates (not read by the pages).

## To 1.13.0

From **1.12.0**:

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

No configuration change is required.

- `machine_translation_http_timeout` is now also the **total** duration of each machine-translation request (`max_duration`), not only the idle timeout. If you set it low and a backend streams slowly, raise the value.
- The bundle now ships `it`, `fr`, `pt`, `de` and `nl` labels for the text-overrides Web UI. If your app already has `translations/NowoTranslationYamlToolsBundle.<locale>.yaml` for one of these locales, your keys still win.

## To 1.12.0

From **1.11.0**:

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

### Web UIs require form CSRF protection at compile time

With `overrides.web_ui.enabled` or `missing_translation_log.web_ui.enabled` set to `true`, the container no longer compiles without form CSRF protection (`InvalidConfigurationException`: "requires CSRF protection") — including `allow_unauthenticated` demo setups and `framework.form.csrf_protection: false`. Standard Flex hosts (`symfony/security-csrf` installed, `framework.csrf_protection` enabled) need no change. Otherwise `composer require symfony/security-csrf`, enable `framework.csrf_protection: true` (also in the `test` environment of functional suites that enable a Web UI), or disable the Web UI.

## To 1.11.0

From **1.10.1**:

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

### Web UI forms are Symfony Form types (REQ-TWIG-003 / REQ-TWIG-005)

`symfony/form` is now required (Composer installs it; `framework.form` is enabled automatically when the component is present). If you disabled `framework.form`, re-enable it before turning on `overrides.web_ui` or the missing-log Web UI.

The controllers now pass `FormView`s to the templates and bind POSTs with `handleRequest()`. **If you override any of these templates** under `templates/bundles/NowoTranslationYamlToolsBundle/`, re-copy them from the bundle (or apply the same change): replace the raw `<form>` / hidden `<input>` markup by `form_start(<form>)`, the child loop and `form_end(<form>)`.

| Template | New variables | Request fields (before → after) |
|----------|---------------|---------------------------------|
| `missing_translation_log/index.html.twig` | `clear_status_form`, `clear_form` | `_token`, `status` → `missing_log_clear_status[_token]`, `missing_log_clear_status[status]` / `missing_log_clear_all[_token]`, `missing_log_clear_all[status]` |
| `missing_translation_log/_table.html.twig` | `mark_added_forms` (map row id → `FormView`, pending list only) | `_token` → `missing_log_mark_added_<id>[_token]` |
| `text_override/index.html.twig` | `filter_form` (unnamed GET form) | unchanged: `q`, `group` |
| `text_override/edit.html.twig` | `form` (named `texts`), `reset_form` (`null` when nothing is overridden), `active_locale`; `csrf_edit` / `csrf_reset` were removed | `_token`, `texts[<locale>]`, `_tab` → `texts[_token]`, `texts[<locale>]`, `texts[_tab]`; reset `_token`, `confirm` → `translation_override_reset[_token]`, `translation_override_reset[confirm]` |

CSRF token ids are unchanged (`missing_log_mark_added`, `missing_log_clear`, `missing_log_clear_status`, `nowo_tyt_override_{edit,reset}_<key>`). A POST that still uses the old field names is rejected like an invalid token (missing log: 403; overrides desk: error flash + redirect). The overrides desk pages apply `bootstrap_5_layout.html.twig` to their forms (the desk layout is Bootstrap); the edit textareas now have Symfony ids (`texts_<locale>`) while the tab radios keep `nowo-tyt-tab-<n>` and the panels `nowo-tyt-panel-<n>`.

## To 1.10.1

From **1.10.0**:

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

## To 1.10.0

## From 1.8.0 to 1.9.0

From **1.8.0** — new opt-in strict parity checks; no configuration change, no BC break.

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

- `nowo:translation-yaml:audit` without `--strict` behaves exactly as before. Add `--strict` in CI to also fail on extra keys and empty values.
- To replace hand-written translation parity / completeness tests, `use Nowo\TranslationYamlToolsBundle\Testing\TranslationParityAssertions;` in a `TestCase` and keep only your allowlists (see [Usage — Strict parity](USAGE.md#strict-parity-in-ci-and-phpunit)). The trait needs `phpunit/phpunit` (already present in test suites).
- If you call `TranslationYamlAuditor::audit()` directly, rows carry the new `missing_keys`, `extra_keys`, `empty_keys` lists and reports a `strict_ok` flag; existing fields are unchanged.

## From 1.7.0 to 1.8.0

From **1.7.0** — Symfony >=7.4 (lowest tested).

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

- **Requirements:** Symfony **7.4** or **8.x** is now required (`^7.4 || ^8.0`, was `^7.0 || ^8.0`). Apps on Symfony 7.0–7.3 must upgrade to 7.4 LTS first (`composer update "symfony/*" --with-all-dependencies`).

## From 1.6.1 to 1.7.0

From **1.6.1** — fixes - missing-translation log mapping, ICU overrides, flush on console/worker.

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

- With `missing_translation_log: ~` or `true` the `MissingTranslationLog` entity is now mapped: schema diffs/migrations will include its table.
- Overrides of ICU (`+intl-icu`) messages are now formatted with `formatIntl()`.
- The table-prefix metadata listener now applies to every Doctrine connection (no longer only `default`).

## From 1.6.0 to 1.6.1

From **1.6.0** — dependency refresh and repository maintenance.

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

- No breaking changes. No application upgrade steps.

## From 1.5.x to 1.6.0

No breaking changes; nothing to do unless you adopt the new **text overrides** feature (disabled by default).

To adopt it:

1. Install the bundle for **all** environments (not `--dev` only) and register it with `['all' => true]`; install `doctrine/orm` + `doctrine/doctrine-bundle` (and preferably `symfony/html-sanitizer`).
2. Enable `nowo_translation_yaml_tools.overrides` with your `editable` domains / prefixes (see [CONFIGURATION — Text overrides](CONFIGURATION.md#text-overrides-database)).
3. Generate and run a Doctrine migration for `{table_prefix}override` (default `nowo_translation_override`):

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

4. For the Web UI: `overrides.web_ui.enabled: true`, import `@NowoTranslationYamlToolsBundle/Resources/config/routes/translation_override_ui.yaml` with prefix `%nowo_translation_yaml_tools.overrides.web_ui.path_prefix%`, enable `framework.csrf_protection` (+ `symfony/security-csrf`) and SecurityBundle, and protect the prefix in `access_control`.

**Migrating from an app-local implementation** (e.g. a `site_text_override` table): copy rows into the new table (`locale`, `domain`, `message_key`, `value`, `created_at`, `updated_at`; `updated_by` may stay `NULL`), e.g.

```sql
INSERT INTO nowo_translation_override (locale, domain, message_key, value, created_at, updated_at)
SELECT locale, domain, message_key, value, COALESCE(created_at, NOW()), COALESCE(updated_at, NOW()) FROM site_text_override;
```

then clear the cache pool (`php bin/console cache:pool:clear cache.app`).

## From 1.4.6 to 1.5.0

From **1.4.6** — Web UI `access_roles` fail-closed + subscriber wiring; Doctrine `SortDirection`.

```bash
composer update nowo-tech/translation-yaml-tools-bundle
php bin/console cache:clear
```

- Empty `missing_translation_log.web_ui.security.access_roles` denies the Web UI. Set roles / custom checker, or demo-only `allow_unauthenticated`.
- Ensure `doctrine/orm` is `^3.7` (SortDirection).

## From 1.4.4 to 1.4.5

No breaking changes and no configuration changes. **Recommended** for FrankenPHP worker mode when the kernel is **not** reset between requests (`missing_translation_log` enabled).

Behaviour notes:

- A database or transport error while persisting the missing-translation buffer at `kernel.terminate` is now logged (error level, `logger` service) and no longer rethrown (avoids ending the FrankenPHP worker loop).
- The terminate flush listener priority changed from `0` to `-1024` (`DoctrineMissingTranslationRecorder::TERMINATE_PRIORITY`). If you had your own `kernel.terminate` listener relying on running **after** the flush, give it a priority lower than `-1024`.
- `MissingTranslationLogRepository::findByStatus()` / `findOneById()` refresh already managed entities from the database (`Query::HINT_REFRESH`); unflushed in-memory changes to those entities are discarded on the next read. After Web UI clear actions, managed log entities are detached (Doctrine ORM 3 has no per-class `clear()`).

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

See [FRANKENPHP-WORKER-AUDIT](FRANKENPHP-WORKER-AUDIT.md).

## From 1.4.3 to 1.4.4

No breaking changes. **No application upgrade steps.**

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

## To 1.4.3

No application upgrade steps.

```bash
composer update nowo-tech/translation-yaml-tools-bundle
php bin/console cache:clear
```

## To 1.4.2

No application upgrade steps. **Demos only:** Hot Reload Bundle `^1.4` (FrankenPHP Mercure/`hot_reload`, `dev`/`test`).

```bash
composer update nowo-tech/translation-yaml-tools-bundle
php bin/console cache:clear
```

## To 1.4.1

From **1.4.0** — test fixture only (UiKit in missing-log kernel). No host migration.

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

## 1.x

This line is **1.4.x** (stable). Patch and minor releases follow [semver](https://semver.org/) unless noted in **`docs/CHANGELOG.md`**. Always read the changelog before upgrading.

## To 1.3.0 (from 1.2.3)

- **Optional (REQ-UI-001):** set **`missing_translation_log.web_ui.css_framework`** to match the host CSS stack. Default remains **`bootstrap5`** (demo CDN). With a host / DashboardMenu / BreadcrumbKit layout, prefer **`custom`** (or the value that matches that shell) so Bootstrap CDN is not assumed.
- Twig global: **`nowo_translation_yaml_tools_css_framework`**. Page shell stacks assets with **`{{ parent() }}`** — no YAML change required for existing installs that keep defaults.
- Prefer **`layout_template`** / **`css_framework`** over full-file Twig freezes (see [USAGE](USAGE.md#overriding-templates-req-twig-001)).
- Upgrade with **`composer update nowo-tech/translation-yaml-tools-bundle`** (constraint **`^1.2`** already allows **1.3.0**; prefer **`^1.3`** if you want this line explicitly).

## To 1.2.3 (from 1.2.2)

- **REQ-UI-002 Web UI security (recommended migration, BC aliases kept):**
  - Prefer **`missing_translation_log.web_ui.security.access_roles`** (default **`[ROLE_ADMIN]`**) instead of scalar **`required_role`**.
  - Prefer **`security.allow_unauthenticated`** under **`web_ui.security`** (legacy top-level **`web_ui.allow_unauthenticated`** still works).
  - Optional custom checker: **`security.access_checker: App\Security\YourMissingLogUiAccessChecker`** implementing **`MissingLogUiAccessCheckerInterface`**.
  - **`required_role: null`** (or empty) still disables bundle-level role checks (maps to empty **`access_roles`**).
- FrankenPHP banner / Make `demo-smoke` / coverage gate — no consumer action.
- Upgrade with **`composer update nowo-tech/translation-yaml-tools-bundle`** (constraint **`^1.2`** already allows **1.2.3**).

## To 1.2.2 (from 1.2.1)

- **Recommended** if **`missing_translation_log.enabled`** is **`true`** and you see **`SQLSTATE[22001]`** / MySQL **1406** (*Data too long for column 'message_id'*) in error trackers: long free-text translation ids (and oversized **`domain`** / **`locale`**) are truncated to column limits before UPSERT. **No database migration** and no YAML changes.
- Upgrade with **`composer update nowo-tech/translation-yaml-tools-bundle`** (constraint **`^1.2`** already allows **1.2.2**).

## To 1.2.1 (from 1.2.0)

- **Recommended** if **`missing_translation_log.enabled`** is **`true`** and you use observability that reports **caught** SQL errors (e.g. Sentry DBAL middleware on SQLSTATE **`23000`**): **1.2.1** makes **`persistBuffer`** use native UPSERT on MySQL/MariaDB and SQLite/PostgreSQL so duplicate keys no longer raise **`UniqueConstraintViolationException`**. **No database migration** and no YAML changes.
- Upgrade with **`composer update nowo-tech/translation-yaml-tools-bundle`** (constraint **`^1.2`** already allows **1.2.1**).

## To 1.2.0 (from 1.1.3)

- **Breaking for insecure setups:** if **`missing_translation_log.web_ui.enabled: true`** and the app has **no** SecurityBundle (`security.authorization_checker`), the container **will not compile** (enforced by **`MissingLogWebUiSecurityPass`**). Fix by either:
  1. Installing **`symfony/security-bundle`**, enabling it in **`bundles.php`**, granting **`required_role`** (default **`ROLE_ADMIN`**), plus firewall / **`access_control`**; or
  2. Setting **`allow_unauthenticated: true`** under **`web_ui`** — **only** for local tests without Security (the Symfony 8 demo uses option 1).
- **Demos:** **`demo/symfony7`** was removed; use **`demo/symfony8`** (`make -C demo up-symfony8`).
- **YAML parsing:** translation files larger than **2 MiB**, deeper than **64** levels, or with more than **50 000** nodes are rejected. Raise limits only by constructing a custom **`TranslationYamlFileHandler`** if you override the service (defaults are intentional).
- **LibreTranslate:** if you set a custom **`libretranslate_base_url`**, add its hostname to **`libretranslate_allowed_hosts`** (default only **`libretranslate.com`**). Use **`libretranslate_allow_http: true`** only for local HTTP instances.
- **`fill-missing`:** `--target-locale` / domain values with characters outside **`[a-zA-Z0-9_-]`** are rejected.
- **Optional MT limits** (defaults keep previous behaviour): **`machine_translation_min_interval_ms`**, **`machine_translation_max_requests_per_run`**, **`machine_translation_http_timeout`** (30s).
- Upgrade with **`composer update nowo-tech/translation-yaml-tools-bundle`** (constraint **`^1.0`** or **`^1.1`** already allows **1.2.0**; prefer **`^1.2`** if you want this line explicitly).

## To 1.1.3 (from 1.1.2)

- **Optional:** tag **1.1.3** adds Contributor Covenant, REQ-GIT-001 Git hygiene (hooks, CI, docs), expanded tests, and a refreshed **`composer.lock`**. Applications depending on **`nowo-tech/translation-yaml-tools-bundle`** behave the same as **1.1.2**; bump with **`composer update nowo-tech/translation-yaml-tools-bundle`** (constraint **`^1.1`** already allows **1.1.3**).
- **Contributors / maintainers:** run **`make setup-hooks`** once per clone so commit messages cannot gain Cursor co-author trailers.

## To 1.1.2 (from 1.1.1)

- **Optional:** tag **1.1.2** adds demo **`.gitignore`** coverage for **`/.phpunit.result.cache`**, ignores **`.cursor/sandbox.json`** at the repository root, and refreshes maintainer lockfiles. Applications depending on **`nowo-tech/translation-yaml-tools-bundle`** behave the same as **1.1.1**; bump with **`composer update nowo-tech/translation-yaml-tools-bundle`** (constraint **`^1.1`** already allows **1.1.2**).

## To 1.1.1 (from 1.1.0)

- Upgrade with **`composer update nowo-tech/translation-yaml-tools-bundle`** (constraint **`^1.0`** or **`^1.1`** already allows **1.1.1**).
- **Optional:** patch release for Doctrine DBAL **4.x** compatibility in **`MissingTranslationLogRepository`** (deprecated **`quoteIdentifier()`** replaced with **`quoteSingleIdentifier()`**). No configuration, route, or database migration.

## To 1.1.0 (from 1.0.x)

- Upgrade with **`composer update nowo-tech/translation-yaml-tools-bundle`** (constraint **`^1.0`** or **`^1.1`** already allows **1.1.0**).
- **Missing-log Web UI:** when **`missing_translation_log.web_ui.enabled`** is **`true`** and **SecurityBundle** is installed, the bundle now enforces **`missing_translation_log.web_ui.required_role`** (default **`ROLE_ADMIN`**) on **`nowo_translation_yaml_tools_missing_log_*`** routes. Grant that role to integrators who should open the UI, or set **`required_role: null`** under **`web_ui`** to keep bundle-level checks disabled (same as **1.0.x** when SecurityBundle was present but no subscriber existed).
- No database migration. Spec Kit files (**.specify/**, **specs/**) are maintainer documentation only; they do not affect runtime in consuming apps.

## To 1.0.0 (from 0.4.x)

- In Composer, require **`^1.0`** (or pin **`1.0.x`**) to receive this line; **`^0.4`** does not pull **1.0.0**.
- **No configuration, route, or database migration** is required if you are already on **0.4.x** with **PHP 8.2+** and **Symfony 7+** (or **8.x**).
- **1.0.0** is a stability marker plus PHPStan / demo maintenance; runtime behaviour for normal bundle usage matches **0.4.1** unless you relied on calling **`MissingTranslationLogRepository::getEntityManager()`** from custom code — use **`flush()`** / **`clearManaged()`** or your own repository API instead.

## To 1.0.0 (from 0.3.x or earlier)

- Upgrade to **0.4.0** first (**PHP 8.2+**, **Symfony 7+** — see **To 0.4.0** below), then require **`^1.0`** and run **`composer update nowo-tech/translation-yaml-tools-bundle`**.

## 0.x (historical)

The **0.4.x** line ended at **0.4.1**. It required **PHP 8.2+** and **Symfony 7+** from **0.4.0** onward.

## To 0.4.1 (from 0.4.0)

- **Optional:** tag **0.4.1** fixes the **Symfony 8** CI matrix (dev-only packages, **`doctrine/doctrine-bundle` ^3.1** on Symfony **8**) and enables Doctrine **native lazy objects** in missing-log unit tests on **PHP 8.4+**. Applications depending on **`nowo-tech/translation-yaml-tools-bundle`** behave the same as **0.4.0**; bump with **`composer update nowo-tech/translation-yaml-tools-bundle`** (constraint **`^0.4`** already allows **0.4.1**).

## To 0.4.0 (from 0.3.x)

- **Breaking:** requires **PHP 8.2+** and **Symfony 7+** (Symfony **6.x** and PHP **8.1** are no longer supported).
- In Composer, require **`^0.4`** (or pin **`0.4.x`**) to receive this line; **`^0.3`** does not pull **0.4.0**.
- Upgrade your application to **PHP 8.2+** and **Symfony 7+** (or **8.x**) before running **`composer update nowo-tech/translation-yaml-tools-bundle`**.
- No YAML, route, or database migration changes are required beyond the platform bump.

## To 0.3.10 (from 0.3.9)

- **Optional:** tag **0.3.10** refreshes the **CI Symfony matrix**, **`symfony/var-exporter`** dev constraint, and **demo** lockfiles (**Symfony 7.4** / **8.1**). Applications depending on **`nowo-tech/translation-yaml-tools-bundle`** behave the same as **0.3.9**; bump only if you want the tag to match **`main`** after those maintenance commits.

## To 0.3.9 (from 0.3.8)

- Upgrade with **`composer update nowo-tech/translation-yaml-tools-bundle`** (constraint **`^0.3`** already allows **0.3.9**).
- **Recommended** if **`missing_translation_log.enabled`** is **`true`** and you use **LexikTranslationBundle** (or any bundle that calls extra methods on the **`translator`** service, such as **`getFormats()`**): **0.3.9** makes **`RecordingTranslatorDecorator`** transparent for those calls. No YAML or migration changes.

## To 0.3.8 (from 0.3.7)

- **Optional:** tag **0.3.8** only refreshes **demo** lockfiles and **`demo/symfony8/config/reference.php`**. Applications depending on **`nowo-tech/translation-yaml-tools-bundle`** behave the same as **0.3.7**; bump only if you want the tag to match **`main`** after those demo-only commits.

## To 0.3.7 (from 0.3.6)

- Upgrade with **`composer update nowo-tech/translation-yaml-tools-bundle`** (constraint **`^0.3`** already allows **0.3.7**).
- **Deprecation fix only:** constructor parameter order in **`RecordingTranslatorDecorator`** was adjusted to avoid PHP runtime deprecations.
- If you instantiate **`RecordingTranslatorDecorator`** manually with positional arguments in custom code/tests, update calls to:
  - `new RecordingTranslatorDecorator($inner, $recorder, $callSiteBuilder, $recordCallSite, $recordRequestContext)`

## To 0.3.6 (from 0.3.5)

- Upgrade with **`composer update nowo-tech/translation-yaml-tools-bundle`** (constraint **`^0.3`** already allows **0.3.6**).
- **Missing-log API:** if you implement **`MissingTranslationRecorderInterface`** yourself, remove the previously introduced optional Twig-template argument from **`record()`** so your signature matches **0.3.6**.
- **Database:** runtime persistence no longer writes **`twig_template`**. Keeping that nullable column in existing tables is harmless. If you want a fully clean schema, drop it in your migration:
  - MySQL/MariaDB: `ALTER TABLE <prefix>missing_log DROP COLUMN twig_template;`
  - PostgreSQL: `ALTER TABLE <prefix>missing_log DROP COLUMN twig_template;`
  - SQLite: recreate table via migration / Doctrine diff as usual.
- **UI/ops:** missing-log Web UI now includes two reset actions (**clear all**, **clear current status**) so manual SQL cleanup is usually unnecessary for day-to-day usage.

## To 0.3.5 (from 0.3.4)

- Upgrade with **`composer update nowo-tech/translation-yaml-tools-bundle`** (constraint **`^0.3`** already allows **0.3.5**).
- **Database:** when **`missing_translation_log.enabled`** is **`true`**, run a migration or **`doctrine:schema:update`** so table **`{table_prefix}missing_log`** gains **`request_route`**, **`request_method`**, and **`request_path`** (nullable strings). Existing rows keep whatever **`call_site`** already contained; new hits store backtrace only in **`call_site`** and HTTP data in the new columns.
- **PHP:** if you implement **`MissingTranslationRecorderInterface`** yourself, extend **`record()`** with the three new optional parameters (same defaults as the bundle’s **`DoctrineMissingTranslationRecorder`**).
- **`MissingTranslationBufferMessage` / `MissingTranslationBufferEvent`:** buffered rows include **`requestRoute`**, **`requestMethod`**, and **`requestPath`** keys when async persist is used.

## To 0.3.4 (from 0.3.3)

- **No breaking changes for apps that do not customize the missing-log recorder.** Upgrade with **`composer update nowo-tech/translation-yaml-tools-bundle`** (constraint **`^0.3`** already allows **0.3.4**).
- **`sort`**, **`flatten`**, **`tree`:** if you relied on **non-interactive** mode requiring **`--locale`**, **`--domain` alone** now runs the command for **all** locales of that domain. Pass **`--locale`** when you need a **single** file (same as before).
- **`tree`:** optional **`--fix-leaf-prefix`** and config **`yaml_tree_leaf_prefix_suffix`** (default **`index`**) — see **`docs/USAGE.md`** and **`docs/CONFIGURATION.md`**.

## To 0.3.3 (from 0.3.2)

- **No configuration or migration changes** are required. Upgrade with **`composer update nowo-tech/translation-yaml-tools-bundle`** (constraint **`^0.3`** already allows **0.3.3**).
- **0.3.3** is primarily test-suite and internal clean-up (full line coverage on **`src/`**, **`TranslationCallSiteResolver`** / extension refactors, **`persistBuffer`** column-name fix). Runtime behaviour for normal bundle usage matches **0.3.2**.
- **`DotKeyTreeAnalyzer`**, **`YamlArraySorter`**, and **`TranslationDefaultLocaleResolver`** are no longer declared **`final`**. This does not change supported configuration or services; it only matters if custom tooling assumed **`final`** for those classes (subclassing them was never part of the public API).

## To 0.3.2 (from 0.3.1)

- **Recommended** if **`missing_translation_log.enabled`** is **`true`**: **0.3.2** fixes duplicate-key database errors when the same missing translation is recorded concurrently (e.g. parallel HTTP requests or multiple workers flushing the buffer). Persistence is unchanged from an app-configuration perspective: no migration beyond what you already have for **`{table_prefix}missing_log`**, and no YAML changes. Upgrade with **`composer update nowo-tech/translation-yaml-tools-bundle`** (constraint **`^0.3`** already allows **0.3.2**).
- If you subclass or replace **`MissingTranslationLogRepository`**, ensure your **`persistBuffer`** implementation remains consistent with the unique index on **`message_id`**, **`domain`**, and **`locale`** (or call the parent).

## To 0.3.1 (from 0.3.0)

- **Strongly recommended** if **`missing_translation_log.web_ui.enabled`** is **`true`**: **0.3.0** registered the bundle Twig namespace against **`…/translation-yaml-tools-bundle/Resources/views`**, which does not exist in the Composer package (views live under **`src/Resources/views`**). That breaks **`bin/console cache:clear`** when Twig warms the native filesystem loader. **0.3.1** fixes the path and keeps **REQ-TWIG-001**: when **`templates/bundles/NowoTranslationYamlToolsBundle/`** exists, the bundle calls **`prependPath()`** on the Twig loader so overrides win without **`twig.paths`**. Upgrade with **`composer update nowo-tech/translation-yaml-tools-bundle`** (constraint **`^0.3`** already allows **0.3.1**).
- No YAML, route, or PHP API changes are required beyond updating the dependency.
- If you added **`twig.paths`** entries **only** to work around the **0.3.0** path error, you can remove them after upgrading; the compiler pass registers the namespace when the Web UI is enabled.

## To 0.3.0 (from 0.2.x)

- In Composer, require **`^0.3`** (or pin **`0.3.x`**) to receive this line; **`^0.2`** does not pull **0.3.0**.
- Optional **`missing_translation_log`**: requires **`doctrine/orm`** and **`doctrine/doctrine-bundle`** in the app. Table name is **`{table_prefix}missing_log`** (default prefix **`nowo_translation_`**). The bundle prepends Doctrine mapping when **`enabled: true`**. See **`docs/CONFIGURATION.md`** (“Missing translation log”).
- Optional **`missing_translation_log.web_ui`**: requires **`symfony/twig-bundle`**, importing the bundle routes, and **`framework.csrf_protection`** + **`symfony/security-csrf`** for the **Mark added** form. The Flex recipe ships a **dev-only** route import. Use **0.3.1+** for a correct Twig loader path (see **To 0.3.1** above).
- **`missing_translation_log.record_call_site`** (default **true**) fills column **`call_site`** with **`absolutePath:lineNumber`** of the calling code (not the YAML translation file path). Set **`false`** if you want to avoid `debug_backtrace` cost.
- **`missing_translation_log.async_persist`** and **`async_persist_strategy`** (`messenger` \| `event_dispatcher`): optional deferred flush. **`messenger`** needs **`symfony/messenger`** and **`messenger.default_bus`** (route **`MissingTranslationBufferMessage`** to an async transport for workers). **`event_dispatcher`** uses **`MissingTranslationBufferEvent`** on the app **`event_dispatcher`**; call **`stopPropagation()`** in your listener if you enqueue and persist elsewhere so the builtin Doctrine listener is skipped.
- **Symfony 8 apps**: the container may not define **`translator.default_locale`**; the bundle’s **`TranslationDefaultLocaleResolver`** already falls back to **`kernel.default_locale`**. If you read that parameter yourself, use the same pattern (see **`TranslationDefaultLocaleResolver`**).
- The bundle declares a direct Composer dependency on **`symfony/translation`** (already pulled by FrameworkBundle in typical apps).

## To 0.2.0 (from 0.1.x)

- In Composer, require **`^0.2`** (or pin **`0.2.x`**) to receive this line; **`^0.1`** does not pull **0.2.0**.
- New console command **`nowo:translation-yaml:audit`** (read-only; optional in your workflow). See `docs/USAGE.md`.
- **`machine_translator_by_locale`** (optional): route **google** / **deepl** / **libretranslate** per Symfony locale. If you omit it, behaviour matches **0.1.0** (single `machine_translator` default).
- **`machine_translation_locale_map`** (optional): map Symfony locale identifiers to exact API language codes for the active backend. Omit it if default normalization is enough.
- The autowired **`MachineTranslatorInterface`** is implemented by **`RoutingMachineTranslator`**, which delegates to the three built-in backends. All three services remain registered; set env keys for any backend you might route to (e.g. `DEEPL_AUTH_KEY` if any locale uses `deepl`).
- Custom **`MachineTranslatorInterface`** aliases in your app still replace the router entirely.

## To 0.1.0 (first tagged release)

There is no earlier semver tag. If you tracked **`dev-main`** or a commit hash:

- Prefer requiring **`^0.1`** (or an exact **`0.1.x`** tag) in Composer once published on Packagist.
- Default machine translator remains **`google`**; set **`machine_translator: deepl`** or **`libretranslate`** only if you intend to use those backends (see `docs/CONFIGURATION.md`).
- **`libretranslate_base_url`** and **`libretranslate_api_key`** are optional and default to the public LibreTranslate origin and an empty key; no change is required for existing Google-only setups.

## From 1.5.0 to 1.5.1

```bash
composer update nowo-tech/translation-yaml-tools-bundle
```

No breaking changes. No application upgrade steps.

## To 1.5.0

From **1.4.6** — Web UI `access_roles` fail-closed + subscriber wiring; Doctrine `SortDirection`.

```bash
composer update nowo-tech/translation-yaml-tools-bundle
php bin/console cache:clear
```

- Empty `missing_translation_log.web_ui.security.access_roles` denies the Web UI. Set roles / custom checker, or demo-only `allow_unauthenticated`.
- Ensure `doctrine/orm` is `^3.7` (SortDirection).

## To 1.4.6

From **1.4.5** — REQ-CS-008 Igor FrankenPHP worker audit (igor-php require-dev, igor.json, make igor).

```bash
composer update nowo-tech/translation-yaml-tools-bundle
php bin/console cache:clear
```

- No application upgrade steps for require-dev Igor tooling (REQ-CS-008). Consumers do not pull `igor-php/igor-php` transitively.

## To 1.4.0

From **1.3.0** — Adds FormKit and/or UiKit where applicable, Twig Extra (REQ-TWIG-004), and Twig-CS-Fixer. Register TwigExtraBundle, NowoFormKitBundle, and NowoUiKitBundle if Flex did not. See CHANGELOG.

```bash
composer update nowo-tech/translation-yaml-tools-bundle
php bin/console cache:clear
```

### Twig Extra Bundle (REQ-TWIG-004)

Hosts that render this bundle's Twig templates must install:

```bash
composer require twig/extra-bundle twig/string-extra
```

and enable `Twig\Extra\TwigExtraBundle\TwigExtraBundle`. Flex recipes usually register it automatically.

### Twig-CS-Fixer (maintainers)

Package maintainers: `composer twig:lint` / `composer twig:fix` use `.twig-cs-fixer.php` over `src/` (and `templates/` when present).

