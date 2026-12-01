// /update-docs change markers in the Project Plan and SRS section files:
//   ~~$\textcolor{red}{\text{old}}$~~   removed words: dropped
//   **$\textcolor{green}{\text{new}}$** added words: kept as plain text
// A marked HTML cell is padded onto its own line (GitHub renders math only there); it goes back to one line.
export function stripMarkers(text) {
  return text
    // Split "selection" avoids GitHub's inline-math false negative; join it in the clean copy.
    .replaceAll('\\text{sel}\\text{ection', '\\text{selection')
    .replace(/~~\$\\textcolor\{red\}\{\\text\{[^}]*\}\}\$~~ ?/g, '')
    // A list item whose whole text was removed leaves an empty bullet: drop that line.
    .replace(/^[ \t]*[-*][ \t]*\n/gm, '')
    .replace(/\*\*\$\\textcolor\{green\}\{\\text\{([^}]*)\}\}\$\*\*/g, (_, content) => content.replaceAll('&#58;', ':'))
    .replace(/<td([^>]*)>\n\n([^\n]+)\n\n<\/td>/g, (_, attrs, c) => `<td${attrs}>${c.trim()}</td>`)
}
