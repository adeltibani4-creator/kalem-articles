# Kalem articles

The texts of the English blog at https://kalemuni.com/en/blog/ — one JSON file per article, in plain text.

## How publishing works

1. A file is added to `articles/` and listed in `index.json` (`php tools/kb.php index` does both checks and the listing).
2. Every hour the website reads `index.json`. An article whose date has come is checked again on the server and, if every check passes, built into a page with the site's own frame and published. At most one new article a day.
3. An article that fails a check is refused whole. Nothing is published and the site owner gets an e-mail with the reasons.

The website never runs or copies code from this repository. It reads text, checks it with its own installed rules, and builds the HTML itself. `tools/` is here only so a writer can run the same checks before pushing.

## Files

| Path | What it is |
|---|---|
| `articles/YYYY-MM-DD-slug.json` | One article. The date in the name is its publishing date |
| `index.json` | The list the website reads: file, slug, date, SHA-256 |
| `queue.json` | The plan: one topic per day |
| `PLAYBOOK.md` | How an article is researched, written, checked and published |
| `tools/kb.php` | `check <file>`, `index`, `render <folder>` |
| `tools/kb-lib.php`, `tools/shell/` | Copies of the server's rules and page frame, for local checks and previews |

## Correcting an article

Edit the file, add `"updated": "YYYY-MM-DD"` and a new `"checked"` date, keep `"date"` as it was, run `php tools/kb.php index`, push. The page is rebuilt within the hour.

## Removing an article

Removing it here does not remove it from the website. That is done by hand on the server.
