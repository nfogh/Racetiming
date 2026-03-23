// Reusable team dot color logic.
// If the team name is a valid CSS color, use it. Otherwise use black.
const _cache = new Map()
const _el = typeof document !== 'undefined' ? document.createElement('div') : null

export function teamColor(name) {
  if (!name) return '#000'
  if (_cache.has(name)) return _cache.get(name)

  let color = '#000'
  if (_el) {
    _el.style.color = ''
    _el.style.color = name
    // Browser accepts the value and normalises it (e.g. "red" → "rgb(255, 0, 0)")
    color = _el.style.color ? name : '#000'
  }

  _cache.set(name, color)
  return color
}

export function teamDotStyle(name) {
  return {
    display: 'inline-block',
    width: '10px',
    height: '10px',
    borderRadius: '50%',
    marginRight: '6px',
    verticalAlign: 'middle',
    background: teamColor(name)
  }
}
