// The hub's CKEditor 5 plugin (js/src/vendor, built from assetfeed/ai-detector-plugins packages/ckeditor5), wired to the
// module's own route: the text goes to Drupal, which adds the API key. No key is ever in the page.
import { AiDetector as HubAiDetector } from './vendor/ckeditor5-ai-detector.js'

let token = null

async function csrfToken(base) {
  token ??= await fetch(`${base}session/token`, { credentials: 'same-origin' }).then((r) => r.text())

  return token
}

async function request(text) {
  const base = window.drupalSettings?.path?.baseUrl ?? '/'
  let response

  try {
    response = await fetch(`${base}ai-detector/check`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': await csrfToken(base) },
      body: JSON.stringify({ text }),
    })
  } catch (e) {
    throw Object.assign(new Error('Could not reach the server.'), { status: 0 })
  }

  const body = await response.json().catch(() => null)

  if (!response.ok || !body?.success) {
    token = null // a stale token is the likeliest 403; fetch a new one next time
    throw Object.assign(new Error(body?.error?.message || (response.status === 403 ? 'You are not allowed to run this check, or the page is stale. Reload it.' : 'The AI check failed. Try again later.')), { status: response.status === 403 ? 0 : response.status })
  }

  return body.data
}

export class AiDetector extends HubAiDetector {
  constructor(editor) {
    super(editor)
    editor.config.set('aiDetector.request', ({ text }) => request(text))
  }
}

export default { AiDetector }
