# Feature Specification: Runtime settings through a provider port (REQ-RUNTIME-004)

**Feature Branch**: `feat/1.20.0-config-provider`  
**Created**: 2026-11-30  
**Status**: Implemented (Unreleased, planned 1.20.0)  
**Input**: REQ-RUNTIME-004 wave 1 (owner 2026-11-30 / 2026-12-02, host application D-20261130-06): every env-style setting can come from `.env` or the database through one provider port, without editing the bundle or rebuilding the container. The host application preloads the DeepL key for v1.186. The bundle rows come from `.uic-work/runtime-settings/INVENTORY.md`: 7 A-R, 1 B-R, plus the `DEEPL_AUTH_KEY` / `GOOGLE_TRANSLATE_API_KEY` env reads.

**Related docs**: [`docs/CONFIGURATION.md`](../../docs/CONFIGURATION.md#runtime-settings-req-runtime-004), [`docs/USAGE.md`](../../docs/USAGE.md#runtime-settings-keys-from-env-or-database), [`docs/UPGRADING.md`](../../docs/UPGRADING.md#to-1200)

---

## User Scenarios & Testing

### User Story 1: An admin sets the DeepL key in the database (Priority: P1)

As an instance admin, I paste the DeepL key (and pick Pro or Free) in the Instance Settings page. The next translation uses it without a deploy or a worker restart.

**Independent Test**: `tests/Unit/Settings/InstanceSettingsTranslationYamlToolsConfigProviderTest`, `tests/Integration/RuntimeSettingsKernelTest`.

1. **Given** `runtime_settings.source: instance_settings` and a key stored in `translation_yaml_tools.deepl_auth_key`, **When** a DeepL call runs, **Then** it sends the stored key. When the stored key is cleared, it sends the env key again.
2. **Given** a stored DeepL endpoint that is not an official DeepL URL, **Then** it is ignored (the configured endpoint applies).
3. **Given** the store cannot be read, **Then** the configured values apply and a warning is logged with the exception class only.

### User Story 2: A host serves the settings itself (Priority: P1)

1. **Given** a host service aliased to `TranslationYamlToolsConfigProviderInterface`, **Then** every backend, the throttle, `fill-missing`, the override cache and the override form read it on every use. A change is seen by the same service instances across worker iterations.

### User Story 3: Nothing changes for current hosts (Priority: P1)

1. **Given** no new configuration, **Then** the values come from the bundle configuration and `DEEPL_AUTH_KEY` / `GOOGLE_TRANSLATE_API_KEY`, as in 1.19. Having Instance Settings installed is not an opt-in.

### User Story 4: Bad values never reach a provider API (Priority: P1)

1. **Given** a missing or invalid DeepL key (empty, inner space, CR/LF, more than 512 characters), **Then** no request is sent and the error names the setting, never the key.
2. **Given** an out-of-range number, **Then** it is clamped to the documented range.
3. **Given** an HTTP client or API error that quotes a key, **Then** the thrown message shows `[redacted]`.

## Requirements

- **FR-001** (rule 1): one port, `Settings\TranslationYamlToolsConfigProviderInterface::current(): TranslationYamlToolsConfig`, with no framework types.
- **FR-002** (rule 2): the default is `ConfiguredTranslationYamlToolsConfigProvider`. `runtime_settings.source: instance_settings` selects `InstanceSettingsTranslationYamlToolsConfigProvider`, plus the `translation_yaml_tools` section. That source fails at compile time when NowoInstanceSettingsBundle is missing.
- **FR-003** (rule 3): values are read on every use. Env keys use `env(default::…)` and are checked at use, never at compile time. No provider memoizes across requests.
- **FR-004** (rule 4): the port is an alias, and a host alias wins.
- **FR-005** (rule 5): `TranslationYamlToolsSettings::SETTINGS` and the table in CONFIGURATION.md list the same keys, types, secret flags and env-only flags. A test checks that they match.
- **FR-006** (rule 6): compile-time wiring (`runtime_settings.source`, backend choice, feature and route switches, cache pool, entity manager) and security controls (`libretranslate_allowed_hosts`, `libretranslate_allow_http`, `libretranslate_allow_custom_port`, `libretranslate_allow_private_network`, `allow_unauthenticated`) are env-only. A database LibreTranslate URL is checked against the env-only allowlist on every call.
- **FR-007** (rule 7): keys are encrypted Instance Settings secrets. In memory each key is a `SensitiveValue` (PHP `SensitiveParameterValue`), so dumps of the bundle's objects (var_dump / print_r / var_export / Symfony VarDumper) never show it (Symfony's HTTP client profiler panel still records outgoing requests in dev: no real keys with the profiler on); JSON shows `[redacted]`; serialization is refused. Error texts are redacted (raw, URL-encoded, Symfony query form, JSON-escaped).
- **FR-007b** (rule 8, audit ZFK-M1/M2/L1): outbound endpoints are guarded by the bundle whatever the provider. DeepL: official URLs or exactly the configured `deepl_endpoint`. LibreTranslate: the exact configured `libretranslate_base_url` is trusted (1.19 checks, plain client); a different URL from Instance Settings or a host provider needs the env-only host allowlist, https unless `libretranslate_allow_http`, default port unless `libretranslate_allow_custom_port`, origin plus plain path only, canonical ASCII host, and goes through `NoPrivateNetworkHttpClient` unless `libretranslate_allow_private_network` (audit ZFK-v-L2, option b). Google: fixed URL. No redirects followed (`max_redirects: 0`).
- **FR-008** (rule 9): `TranslationYamlToolsConfig` validates and clamps every value. A missing or invalid DeepL or Google key, or an invalid LibreTranslate key, fails closed.

## Success Criteria

- 100 % line coverage, PHPStan, Rector, PHP-CS-Fixer and Igor clean. No real DeepL / Google / LibreTranslate call in the tests (fake HTTP clients only).
