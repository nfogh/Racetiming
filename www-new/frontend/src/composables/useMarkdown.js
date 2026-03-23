import { marked } from 'marked'
import DOMPurify from 'dompurify'

// Render markdown to sanitised HTML.
// DOMPurify strips any injected scripts/event handlers before the HTML
// reaches the DOM, so v-html is safe to use with this output.
export function renderMarkdown(src) {
  if (!src) return ''
  const html = marked.parse(src, { breaks: true, gfm: true })
  return DOMPurify.sanitize(html)
}
