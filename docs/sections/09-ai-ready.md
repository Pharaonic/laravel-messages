## AI Ready

Messages is AI ready. It ships [Laravel Boost](https://laravel.com/docs/boost) resources, so the coding agent in your application (Claude Code, Cursor, Codex, Copilot, Gemini CLI, Junie…) knows how to build your contact form and inbox with the package.

### Install

With Laravel Boost in your application, run:

```bash title="Terminal" no-line-numbers
php artisan boost:install
```

Boost lists the packages in `vendor/` that ship Boost resources: select `pharaonic/laravel-messages`, and Boost adds its guideline (and skill, where your Boost release supports package skills) for the agents you choose. With `--no-interaction`, Boost installs only the packages already listed in `boost.json` (`"packages"` with Boost 2, `"guidelines"` with Boost 1).

| Your application | Boost release | Installed from this package |
| --- | --- | --- |
| Laravel 12.41.1 or newer | Boost 2 (2.10.4 checked) | Guideline and skill |
| Laravel 12.28.1 to 12.41.0 | Boost 1.3 to 1.8.8 | Guideline only: Boost 1 has no package skills |

Laravel 12 releases before 12.28.1 install only Boost 1.0 to 1.1, which reads no package guidelines, so Boost installs nothing from this package there.

After updating the package, refresh them with:

```bash title="Terminal" no-line-numbers
php artisan boost:update
```

### What the Agent Learns

| Resource | Loaded | Covers |
| --- | --- | --- |
| Guideline (`resources/boost/guidelines/core.blade.php`) | In every session | Storing messages with `send()` after validation, the sender, the attachment handler, the event and throttling |
| Skill `messages-development` | When the agent builds a contact form, an inbox or message notifications | Setup and configuration, `send()` and its sender fallbacks, read state and scopes, attachments, `MessageReceived`, pitfalls and testing |

:::tip Keep Them Current
Add `@php artisan boost:update --ansi` to your Composer `post-update-cmd` scripts so the agent always matches the installed release.
:::
