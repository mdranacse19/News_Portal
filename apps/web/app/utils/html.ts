const CONTAINERS = new Set(['blockquote', 'ul', 'ol', 'table', 'figure', 'div', 'aside', 'section', 'details']);

/**
 * Split article HTML after its `count`-th top-level paragraph, for an
 * in-article ad. Paragraphs inside quotes, lists, tables and figures do not
 * count. When there is nothing after that paragraph, `after` is empty.
 */
export function splitAfterParagraph(html: string, count: number): { before: string; after: string } {
    const tag = /<(\/?)([a-z][a-z0-9-]*)\b[^>]*>/gi;
    let depth = 0;
    let seen = 0;

    for (let match = tag.exec(html); match; match = tag.exec(html)) {
        const closing = match[1] === '/';
        const name = match[2]!.toLowerCase();

        if (CONTAINERS.has(name)) {
            depth = Math.max(0, depth + (closing ? -1 : 1));
            continue;
        }

        if (closing && name === 'p' && depth === 0 && ++seen === count) {
            const end = match.index + match[0].length;
            const after = html.slice(end);

            return after.trim() === '' ? { before: html, after: '' } : { before: html.slice(0, end), after };
        }
    }

    return { before: html, after: '' };
}
