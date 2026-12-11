/** Convert stored rich text to displayable text without executing markup. */
export function toPlainText(value: string | null | undefined): string {
  const entities: Record<string, string> = { amp: '&', lt: '<', gt: '>', quot: '"', apos: "'", nbsp: ' ', bull: '•', middot: '·', ndash: '–', mdash: '—', lsquo: '‘', rsquo: '’', ldquo: '“', rdquo: '”' };
  let text = String(value ?? '');
  const isHtml = /<\/?[a-z][^>]*>|<!--/i.test(text);
  if (isHtml) {
    // HTML (e.g. pasted from Microsoft Word): raw line breaks are only spaces; lines come from the tags below.
    text = text
      // Word's own list marker (·, o, §, 1.) sits between supportLists markers: replace it with one bullet.
      .replace(/<!(?:--)?\[if !supportLists\](?:--)?>[\s\S]*?<!(?:--)?\[endif\](?:--)?>/gi, '• ')
      .replace(/<!--[\s\S]*?-->/g, '')
      .replace(/<!\[[^\]]*\]>/g, '')
      .replace(/<xml\b[^>]*>[\s\S]*?<\/xml\s*>/gi, '')
      .replace(/\s+/g, ' ')
      // A table row with 2+ cells becomes one line, cells separated by " | ". Single-cell rows (Word page layout)
      // keep their paragraphs and list items on separate lines.
      .replace(/<tr\b[^>]*>[\s\S]*?<\/tr\s*>/gi, row => (row.match(/<\/(td|th)\s*>/gi) || []).length < 2 ? row : row
        .replace(/<\/(td|th)\s*>/gi, '\u0001')
        .replace(/<br\s*\/?\s*>|<\/?(p|div|h[1-6]|ul|ol|li|span|b|i|u|font|strong|em)\b[^>]*>/gi, ' ')
        .replace(/\s*\u0001\s*(?=[\s\S]*\u0001)/g, ' | ')
        .replace(/\u0001/g, ''));
  }
  text = text
    .replace(/<(script|style|iframe|object)\b[^>]*>[\s\S]*?<\/\1\s*>/gi, '')
    .replace(/<br\s*\/?\s*>/gi, '\n')
    .replace(/<li\b[^>]*>/gi, '\n• ')
    .replace(/<\/(p|div|li|h[1-6]|tr|ul|ol)\s*>/gi, '\n')
    .replace(/<\/?[a-z][^>]*>/gi, '')
    .replace(/&(#x[0-9a-f]+|#\d+|[a-z]+);/gi, (match, entity: string) => {
      if (entity[0] !== '#') return entities[entity.toLowerCase()] ?? match;
      const code = entity[1].toLowerCase() === 'x' ? parseInt(entity.slice(2), 16) : Number(entity.slice(1));
      return Number.isInteger(code) && code > 0 && code <= 0x10ffff && !(code >= 0xd800 && code <= 0xdfff) ? String.fromCodePoint(code) : '';
    });
  if (isHtml) {
    text = text
      .replace(/[ \t ]{2,}/g, ' ')
      .replace(/(?:[ \t]*\|)+[ \t]*$/gm, '') // empty cells at the end of a table row
      .replace(/^[ \t]*[·§][ \t]+/gm, '• '); // Word bullet glyphs left outside list markers
  }
  return text.replace(/\r/g, '').replace(/[ \t]+\n/g, '\n').replace(/\n[ \t]+/g, '\n').replace(/\n{3,}/g, '\n\n').trim();
}
