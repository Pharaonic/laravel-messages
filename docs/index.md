---
name: Messages

action:
  label: View on Packagist
  href: "{package.packagistUrl}"

views: components.packages

breadcrumbs:
  - label: Home
    href: route:home
  - label: Packages
    href: route:packages.index
  - label: "{technology.name} Packages"
    href: "url:/packages/{technology.slug}"
  - label: "{package.name}"

card:
  topic: communication
  icon: mail
  tags: contact-form contact-us messages inbox feedback support attachments eloquent read-state events ai-ready laravel-boost
  description: Store Laravel contact form messages from guests or signed-in users, with an optional attachment, read state and a received event.

seo:
  title: "{package.fullName}: Contact Form Messages & Inbox"
  description:
    - "{package.name} is a Laravel contact form package: store contact-us messages from guests or users, with an attachment, read state and events. {package.downloadsShort}+ downloads."
    - "{package.name} is a Laravel contact form package: store contact-us messages from guests or users, with an attachment, read state and events."
    - "Laravel contact form package: store contact-us messages with an attachment, read state and a received event."
  keywords: laravel contact form, laravel contact us, laravel contact form package, laravel contact form attachment, laravel messages, laravel inbox, store contact messages laravel, laravel feedback form, laravel support messages, contact us package, laravel boost, ai ready
  author: Pharaonic
  images:
    - "{package.cover}"
  openGraph:
    type: website
    siteName: Pharaonic
  twitter:
    card: summary_large_image

docs:
  seo:
    description:
      - "store contact form messages from guests or users, with attachments, read state and events."
      - "contact form messages with attachments, read state and events."
    keywords: "{package.fullName} documentation, laravel contact form, laravel contact us, {package.composer}, contact form attachment, laravel inbox, Pharaonic"

schema:
  "@type": SoftwareSourceCode
  name: "{package.name}"
  description: "{package.name} is a Laravel contact form package that stores contact-us messages from guests or signed-in users, with an optional attachment, read state and a received event."
  keywords: laravel contact form, contact us, messages, inbox, attachments
  image: "{package.cover}"
  codeRepository: "{package.githubUrl}"
  programmingLanguage: PHP
  runtimePlatform: "{technology.name}"
  version: "{package.version}"
  datePublished: "{package.publishedAt}"
  dateModified: "{package.updatedAt}"
  license: "https://opensource.org/licenses/{package.license}"
  isAccessibleForFree: true
  sameAs:
    - "{package.githubUrl}"
    - "{package.packagistUrl}"
  author:
    "@id": url:/#organization
  publisher:
    "@id": url:/#organization
  interactionStatistic:
    "@type": InteractionCounter
    interactionType: https://schema.org/DownloadAction
    userInteractionCount: "{package.downloads}"
---
