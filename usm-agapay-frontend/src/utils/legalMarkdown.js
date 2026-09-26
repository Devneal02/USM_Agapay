// Deliberately limited Markdown: no raw HTML, images, embeds, or executable URLs.
const escape = (text) => text.replace(/[&<>"']/g, (char) => ({
  '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
})[char]);

function inline(text) {
  const pattern = /\[([^\]\n]+)\]\(([^\s)]+)\)|\*\*([^*\n]+)\*\*|\*([^*\n]+)\*|`([^`\n]+)`/g;
  let result = '', end = 0;
  for (const match of text.matchAll(pattern)) {
    result += escape(text.slice(end, match.index));
    if (match[1]) {
      const url = match[2];
      const safe = /^(https?:\/\/|mailto:)/i.test(url) || /^\/(?![\/\\])/.test(url);
      result += safe && !/[\u0000-\u0020\u007f\\]/.test(url)
        ? `<a href="${escape(url)}" rel="noopener noreferrer">${escape(match[1])}</a>`
        : escape(match[1]);
    } else if (match[3]) result += `<strong>${escape(match[3])}</strong>`;
    else if (match[4]) result += `<em>${escape(match[4])}</em>`;
    else result += `<code>${escape(match[5])}</code>`;
    end = match.index + match[0].length;
  }
  return result + escape(text.slice(end));
}

export function renderLegalMarkdown(text = '') {
  let html = '', paragraph = [], list = null;
  const flush = () => {
    if (paragraph.length) html += `<p>${paragraph.map(inline).join('<br>')}</p>`;
    paragraph = [];
    if (list) html += `</${list}>`;
    list = null;
  };
  for (const line of text.replace(/\r\n?/g, '\n').split('\n')) {
    const heading = /^(#{1,3})\s+(.+)$/.exec(line);
    const item = /^\s*(?:([-*])|\d+\.)\s+(.+)$/.exec(line);
    if (heading) {
      flush();
      const level = Math.min(heading[1].length + 1, 4);
      html += `<h${level}>${inline(heading[2])}</h${level}>`;
    } else if (item) {
      const kind = item[1] ? 'ul' : 'ol';
      if (list !== kind) { flush(); html += `<${kind}>`; list = kind; }
      html += `<li>${inline(item[2])}</li>`;
    } else if (!line.trim()) flush();
    else { if (list) flush(); paragraph.push(line); }
  }
  flush();
  return html;
}
