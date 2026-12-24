# Kalem English daily article

One English article a day on https://kalemuni.com/en/blog/, researched from official sources, written for search engines and AI answers, and published without anyone's computer. This file is the whole procedure. The same text is saved as the skill `kalem-english-daily-article`.

## How publishing works

1. You write one JSON file (plain text, no HTML) and push it to the public GitHub repository `adeltibani4-creator/kalem-articles`.
2. A script on the hosting (`/home/kalemuni/kalem-tools/en/kalem-blog-publish.php`, cron every hour at :23) reads `index.json`, checks the article again with its own rules and builds the page in the English site's frame. It also updates the blog front page, the sitemap and the IndexNow queue.
3. Limits on the server: 1 new article per day, 3 corrections per run. A failed article is refused whole and Adel gets an e-mail with the reasons.

You never need cPanel, Chrome or Adel's computer for a normal day.

## Kalem facts you may use

- Kalem | قلم للدراسة في الخارج. Study abroad consultancy, founded 2014. Head office Istanbul; offices in Dubai, Damascus and Homs. WhatsApp and phone +90 554 563 73 30. More than 1,200 students placed.
- Sold services: Turkey (private universities; registration is free for the student), Northern Cyprus, Germany and Georgia (service fee €750 each), Poland, Canada, USA, UK, Australia (paid; price on request).
- The first consultation is free. Replies in English, Arabic or Turkish, Monday to Saturday, 10:00–18:00 Istanbul time.
- Readers: students in the Middle East and Africa who search in English (Search Console, Oct–Dec 2026: Egypt, Algeria, Morocco, UAE, Saudi Arabia, Tunisia lead; Kalem is not competitive in the UK or US results).

Never write: Ausbildung (planned only), a company registration number, "licensed", "53 partner universities", "up to 75% discount", review scores, any promise of admission, visa or scholarship, or any Kalem number that is not in the list above. Tuition figures for Turkey and Cyprus live on the `/en/` fee pages and update themselves: link to them, do not copy their tables. Those figures are tuition fees, never "scholarships".

## The daily run

Work in this order. Use Istanbul time for today's date.

1. **Open the repository.** Attach `adeltibani4-creator/kalem-articles` with push access (add_repo), clone it, read `queue.json` and `index.json`.
2. **One a day.** If `articles/` already has a file dated today, do not write a second article today: do the check in the next step, report, and stop.
3. **Check yesterday.** Fetch `https://kalemuni.com/en/blog/<yesterday's slug>/`. If it is not live and more than 2 hours have passed since the push, do not push it again: follow "When something goes wrong" below and tell Adel.
4. **News first.** Search for official changes in the last 7 days for each country Kalem sells: student visa rules, fees, caps, deadlines, scholarship calls, exam dates. Good queries: "<country> student visa change", "<country> international students new rule", "Türkiye Bursları", "TR-YÖS", "IRCC study permit", "Graduate route", "F-1 rule", "Sperrkonto". If something changes what an applicant must do or pay, and no published article covers it, write that today and leave the queue line for tomorrow.
5. **Otherwise take the first open line of `queue.json`.** Skip it if a published article or one of the fixed `/en/` pages already answers the same search (compare keywords in `articles/`). Never write a second page for a search that an existing page targets: correct the existing article instead.
6. **Research from the source.** Open the official pages yourself (government, embassy, university, the body that runs the programme) and take every number from them, with the date you read it. News sites and other agencies are leads, not sources. If the official page does not say something yet, write that it has not been announced.
7. **Write the article file** (format below) as `articles/YYYY-MM-DD-slug.json`, dated today.
8. **Check:** `php tools/kb.php check articles/<file>` until it prints OK. Then `php tools/kb.php render /tmp/out`, read the built page once from top to bottom, and go through the review list below.
9. **Publish:** `php tools/kb.php index`, mark the line `"done": "<slug>"` in `queue.json`, commit, push to `main`. The page is live within about an hour.
10. **Report to Adel in three lines:** today's title and address, yesterday's status, anything he must decide.

If `php` is not installed, check the article by hand against the rules below and push; the server checks it again.

## Choosing topics

Three kinds, mixed through the week:

| Kind | What | Why |
|---|---|---|
| Pillar | "Study in <country>" for international students: requirements, costs, steps | Holds the big keyword and receives the links from every smaller article |
| New rule or deadline | One official change, explained on the day it matters | Fresh, low competition, quoted by AI answers |
| Question | One exact question with buying intent: a document, a cost, a requirement, a comparison | Easier to rank; brings students who are ready to act |

One article = one search. Put the country pillar first, then link every later article on that country to it. Prefer questions where Kalem can help the reader act. Do not chase keywords with no link to a service Kalem sells.

Every Sunday: refill `queue.json` to at least 21 open lines. Sources of demand, in this order: Search Console queries for `/en/` (Windsor connector `searchconsole` if connected, otherwise note that it was not available), the questions search results show under "People also ask" for each pillar keyword, official announcements, and questions students send on WhatsApp if Adel passes them on.

## Writing rules

- **Answer first.** The lead gives the answer with its numbers in two sentences. Each section opens with its point.
- **Plain English** for readers whose first language is not English: short sentences, common words, British spelling (programme, recognised). No hype, no "ultimate guide", no filler.
- **Dated facts.** Write "On 24 December 2026 the fee was £937", not "the fee is £937". Name the source inside the sentence when a number matters.
- **Rule or advice.** Official requirements are stated as such. Kalem's own guidance is marked ("our advice", "in our experience").
- **For this reader.** Say what changes for a student from Egypt, the Gulf, the Maghreb, Sudan or Nigeria: which certificate, which embassy, which currency.
- **Own words.** Never copy a sentence from a source. Take the facts, write them yourself.
- **Length** 800–1,600 words. A table wherever the reader compares numbers.
- **Title** 40–65 characters, keyword near the start, year when it matters. **Description** 120–160 characters and contains the answer. **H1** says the same in other words.
- **Links:** at least two to existing `/en/` pages (the country pillar, a fee page, contact). External links only to sites that are in the sources list.
- **Sources:** at least three, at least two official. Each says what it supports.
- **FAQ:** three to six questions people really type, each answer complete on its own, plain text.

Review list before publishing: every number matches the source page open in front of you; no promise or guess stated as fact; the title is true to the content; nothing repeats a published article; the text reads naturally aloud.

## The article file

```json
{
  "v": 1,
  "slug": "uk-graduate-visa-18-months-2027",
  "date": "2026-12-25",
  "checked": "2026-12-24",
  "country": "uk",
  "name": "UK Graduate visa 2027",
  "keyword": "uk graduate visa 18 months",
  "title": "UK Graduate Visa Cut to 18 Months From 2027: What Changes",
  "desc": "120–160 characters with the answer.",
  "h1": "UK Graduate visa drops to 18 months from 1 January 2027",
  "lead": "120–420 characters. **Bold** and [links](/en/contact-us/) are allowed here.",
  "facts": [["18 months", "for bachelor's and master's graduates"], ["£937", "application fee"], ["3 years", "for PhD graduates"]],
  "sections": [
    {"id": "what", "nav": "What changes", "h2": "What changes on 1 January 2027", "blocks": [
      {"p": "A paragraph, 40–900 characters."},
      {"ul": ["A point", "Another point"]},
      {"ol": ["Step one", "Step two"]},
      {"table": {"caption": "Optional", "head": ["Item", "Amount"], "num": [1], "rows": [["Fee", "£937"], ["Surcharge", "£1,035"]]}},
      {"note": "A highlighted remark."},
      {"h3": "A sub-heading"}
    ]}
  ],
  "faq": [["A question ending with a question mark?", "A plain answer of 40–520 characters."]],
  "sources": [["Name of the page", "What it supports", "https://www.gov.uk/graduate-visa"]],
  "related": ["private-universities-in-turkey", "blog/another-article-slug"]
}
```

- `country`: turkey, cyprus, germany, georgia, poland, canada, usa, uk, australia or general.
- `name`: 3–40 characters; it appears in the breadcrumb, in "Read next" and in the WhatsApp message the sales team sees.
- `facts`: 3 or 4. `sections`: 4 to 9. `faq`: 3 to 6. `sources`: 3 to 10.
- The only marks are `**bold**` and `[text](link)`. No HTML, no Markdown headings, no Arabic letters.
- Fixed pages you can link to: `/en/`, `/en/study-in-turkey/`, `/en/private-universities-in-turkey/`, `/en/study-cost-in-turkish-universities/`, `/en/study-medicine-in-turkey/`, `/en/sat-test/`, `/en/yos-test/`, `/en/tomer-exams/`, `/en/study-in-cyprus/`, `/en/why-register-with-us/`, `/en/contact-us/`, `/en/blog/`, and any published `/en/blog/<slug>/`.

**Corrections:** edit the file, keep `date`, add `"updated"` and a new `"checked"`, run `index`, push. When a rule changes, correct the old article; do not write a second one.

## Strategy work (first run, and once a month)

1. Search Console, 3 months, queries in Latin letters, by query and by country (in Adel's Chrome: Performance → query filter, custom regex `^[a-zA-Z0-9 \-]+$`). Record the totals.
2. The official changes of the last 60 days in the nine countries.
3. For each pillar keyword, the questions and competing pages on the first results page.
4. Decide the mix for the next 30 days and write the lines into `queue.json`.
5. Save the findings as a project doc `claude/en-blog-strategy-YYYY-MM-DD.md`, with the numbers and the date.
6. After 30 and 60 days compare clicks and WhatsApp leads marked "(Page: EN Blog …)" and tell Adel honestly whether daily English articles earn their place, or whether the effort should move to Arabic, where the site's demand is about a hundred times larger.

## When something goes wrong

- **Yesterday's article is not live.** The server refused it or could not reach GitHub. Adel's e-mail has the reason. Fix the file, run `index`, push. Do not create a second file for the same article.
- **The check fails for a reason that is not about the article** (a new official site is not counted as official, a new page should be linkable): the rules live in `kb-lib.php` on the server and are changed only by Adel's approval through the main website repository. Use other sources today and tell Adel.
- **Push fails.** Tell Adel which repository access is missing. Do not publish any other way.
- **Nothing official to write about and the queue is empty.** Skip the day and say so. A missed day is better than a weak page.

## Never

- Publish a number you did not read on the official page that day.
- Publish more than one new article a day, or thin pages to keep the streak.
- Copy text, tables or images from other sites.
- Promise results, or describe a service Kalem does not sell.
- Change anything on the website or server other than by pushing article files to this repository.
