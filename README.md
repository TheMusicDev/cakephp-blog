# TheMusicDev/Blog

Articles are Markdown files in the app's repository. `bin/cake blog import` puts them in the database; the app serves them from there. There is no editing screen and no API, so the files are the only way to change an article.

Why it works this way: [docs/design.md](docs/design.md).

## Setup

1. Require it (while it lives in the app, through a composer `path` repository) and load it: `$this->addPlugin('TheMusicDev/Blog')` or an entry in `config/plugins.php`
2. `bin/cake migrations migrate -p TheMusicDev/Blog` (tables `articles`, `tags`, `articles_tags`)
3. `bin/cake blog import` on every deploy
4. Ignore the pictures folder in git (default `webroot/media/`)

## Pages

Loading the plugin adds:

| Route name | Address |
|---|---|
| `blog.index` | `/blog` (paginated, `?page=N`) |
| `blog.view` | `/blog/{slug}` |
| `blog.category`, `blog.tag` | `/blog/category/{name}`, `/blog/tag/{name}` |
| `blog.feed` | `/blog/feed.xml` (RSS) |

Drafts are never shown. The pages set no cookie. To restyle, copy `templates/Blog/*.php` to the app's `templates/plugin/TheMusicDev/Blog/Blog/`. Page titles, structured data and sitemaps are the app's job.

## Writing an article

One folder per article. The folder name is the address, in lowercase-with-dashes (not `category`, `tag` or `page`). Pictures go beside `index.md` and are linked by file name.

```markdown
---
title: How to check a used hard drive's health
description: Used for search results and previews.
date: 2026-11-28 14:30:00  # time required; UTC unless an offset is given
updated: 2026-12-01 09:00:00  # optional; set after a real edit
status: draft            # draft or published
category: buying-guides  # lowercase-with-dashes
tags: [smart, hdd]       # optional
author: jane             # optional
image: photo.jpg         # optional
image_alt: What it shows  # required with image
image_credit: 'Photo: [Name](url)'
---

Text in Markdown.
```

## Importing

```bash
bin/cake blog import           # changed articles only
bin/cake blog import --force   # all of them
```

- The import links each picture to its own file (class `zoom`) and gives each `##` heading an id. A lightbox or table of contents is the app's job
- Drafts are imported too, marked `draft`. Showing or hiding them is the app's job. Their pictures are public to anyone who guesses the address
- An article is imported when any file in its folder changed
- A deleted folder removes its row and pictures
- One broken article (draft or not) stops the import and changes nothing
- Rows are updated in place, so ids stay. Renaming a folder is a new article

## Settings

Under the `Blog` key in the app's `config/app.php`; defaults in `config/app_default.php`.

| Key | Default |
|---|---|
| `source` | `content/blog` |
| `mediaDir`, `mediaUrl` | `webroot/media/blog`, `/media/blog` |
| `defaultAuthor` | `''` |
| `authorsKey` | `null`; a Configure key whose array keys are the known authors |
| `routeMiddleware` | `[]`; route middleware for the public pages, registered in the app's `config/routes.php` |
| `perPage` | `20` |
| `feed` | `title` and `description` of the RSS feed |
