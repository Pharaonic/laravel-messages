---
view: components.packages.package-hero
badges:
  - label: Laravel Package
    color: blue
  - label: "{package.latestVersionLabel}"
    color: green
  - label: "{package.license} License"
    color: purple
  - label: "{package.downloadsShort}+ downloads"
    color: blue
  - label: AI Ready · Laravel Boost
    color: violet
eyebrow: "{package.name}"
title: Your contact inbox
highlight: in one call
buttons:
  - label: View Full Documentation
    href: "{card.docsUrl}"
    style: primary
    icon: arrow-right
  - label: View on GitHub
    href: "{package.githubUrl}"
    style: ghost
    external: true
install: "{card.install}"
labels:
  copy: Copy
  copied: Copied!
---

A Laravel contact form package: validate your form, then store the contact-us message with `Message::send()`, from a guest or from a signed-in user whose name and email fill the gaps, with an optional attachment. Mark messages read or unread, list the unread ones, and notify your team from the `MessageReceived` event. It is AI ready: on Laravel 11.45.3 or newer, `php artisan boost:install` teaches your coding agent the whole package through Laravel Boost.
