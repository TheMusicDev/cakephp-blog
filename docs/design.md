# Design

Decided 2026-11-29 and 2026-11-30.

- **Files are the only way to edit.** Two ways of writing would let one overwrite the other. There is no API or MCP server yet; reading files (`ArticleReader`) is kept apart from storing them (`ArticleImporter`) so one could be added
- **Database, not built pages.** Pages that CakePHP serves can have sessions, comments and previews, and a changed layout needs no rebuild
- **A hash of the whole folder** plus the reader's version decides what is imported again, so an edited picture counts
- **Markdown is turned into HTML at import**, not on each request
- **Update in place, with a unique slug**, so ids stay stable for anything that refers to an article later (comments)
- **All or nothing.** A half-imported blog is worse than yesterday's blog
- **No dependency on an SEO plugin.** The app connects the two
- Admin screens (draft preview, article list) belong to the app
