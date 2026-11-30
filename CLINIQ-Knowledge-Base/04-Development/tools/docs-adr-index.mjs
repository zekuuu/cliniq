#!/usr/bin/env node
// Regenerates 06-Decisions/ADR-Index.md from the ADR files and Decisions-Summary.md.
//
//   npm run docs:adrs
//
// Number and title come from each ADR's first heading, status and date from its **Status:** and **Date:**
// lines, the one-line effect from the first sentence of its entry in Decisions-Summary.md, and "Changed"
// lists the documents named in its Consequences section.

import { readdirSync, readFileSync, writeFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { fileURLToPath } from 'node:url'
import { manilaNow } from './docs-facts.mjs'

const DIR = join(dirname(fileURLToPath(import.meta.url)), '..', '..', '06-Decisions')
const summary = readFileSync(join(DIR, 'Decisions-Summary.md'), 'utf8').replace(/\r/g, '')

// The first sentence ends at . ! or ? followed by a space or the end, but never inside a quotation
// ("CLINIQ was updated. Reload…", "First M. Last"), which would leave the quote open.
const firstSentence = (s) => {
  let open = false
  for (let i = 0; i < s.length; i++) {
    const c = s[i]
    if (c === '“') open = true
    else if (c === '”') open = false
    else if (c === '"') open = !open
    else if (!open && '.!?'.includes(c) && (i + 1 === s.length || /\s/.test(s[i + 1]))) return s.slice(0, i + 1).trim()
  }
  return s.trim()
}
const effectFor = (n) => {
  const num = String(n)
  const m = summary.match(new RegExp(`^#{2,3} (?:ADR-)?0*${num}(?::|\\s)[^\\n]*\\n\\n([^\\n]+)`, 'm'))
  return m ? firstSentence(m[1]).replace(/\|/g, '\\|') : ''
}
const shortDate = (s) => (s.match(/(January|February|March|April|May|June|July|August|September|October|November|December) \d{1,2}, \d{4}/) || [''])[0]

const rows = readdirSync(DIR)
  .filter((f) => /^ADR-\d{3}-/.test(f))
  .sort()
  .map((file) => {
    const text = readFileSync(join(DIR, file), 'utf8').replace(/\r/g, '')
    const [, num, title] = text.match(/^# ADR-(\d+):?\s*(.+)$/m) || [, file.slice(4, 7), file]
    const statusLine = (text.match(/^\*\*Status:\*\*\s*(.+)$/m) || [, ''])[1]
    // Also stops at a colon or a quotation, so a Status line quoting the request keeps only its verdict (ADR-096).
    const status = (statusLine.match(/^(Accepted|Superseded|Replaced|Amended|Proposed|Rejected|Deprecated)[^.(;:"“]*/i) || [statusLine.split(/[.(;:"“]/)[0]])[0].trim()
    const date = shortDate((text.match(/^\*\*Date:\*\*\s*(.+)$/m) || [, ''])[1]) || shortDate(statusLine)
    // Up to the next heading or the end of the file (`\s*$` alone stopped at the first blank line).
    const consequences = (text.match(/^## Consequences\n([\s\S]*?)(?=^## |(?![\s\S]))/m) || [, ''])[1]
    // A Markdown file named in Consequences, or one of the five canonical documents named in words.
    // Knowledge-base pages are capitalised; lowercase names are session logs, not changed documents.
    const named = [...consequences.matchAll(/([A-Z][\w-]+\.md)\b/g)].map((m) => m[1].replace('.md', ''))
    const canonical = [...consequences.matchAll(/Project Plan|Modules & Features|Frontend Context Brief|Frontend Design Reference|Related Systems Review/g)].map((m) => m[0])
    const docs = [...new Set([...named, ...canonical])].slice(0, 3).join(', ')
    return `| [${+num}](${file}) | ${title.replace(/\|/g, '\\|')} | ${status.slice(0, 40)} | ${date} | ${effectFor(+num)} | ${docs || '—'} |`
  })

writeFileSync(
  join(DIR, 'ADR-Index.md'),
  `# ADR index

Every decision record, one line each. Generated ${manilaNow()} by \`npm run docs:adrs\` from the ADR headers and [Decisions-Summary.md](Decisions-Summary.md); do not edit by hand. A later dated note at the top of an ADR changes what it says, and a later ADR can replace an earlier one: always read the record itself before quoting it. Plain-language summaries: [Decisions-Summary.md](Decisions-Summary.md). What changed since Project Plan revision 2.8: [Changes-Since-Project-Plan-2.8.md](Changes-Since-Project-Plan-2.8.md).

| ADR | Title | Status | Date | Effect in one line | Changed |
|---|---|---|---|---|---|
${rows.join('\n')}
`,
)
console.log(`Wrote ADR-Index.md (${rows.length} ADRs).`)
