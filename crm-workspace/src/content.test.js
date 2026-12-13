import { strict as assert } from 'node:assert'
import { test } from 'node:test'
import { contentMode, externalStatus } from './content.js'

const storefront = { section: 'storefront', external: true, editor_url: 'https://shop.test/?ttos_preview=n&tt_edit=1', draft: null, draft_saved_at: '', fields: [] }

test('sections edited on the storefront show no form', () => {
  assert.equal(contentMode(storefront), 'external')
  assert.equal(contentMode({ ...storefront, external: false }), 'form')
  assert.equal(contentMode(null), 'loading')
})

test('the storefront status says whether a draft is waiting and links to the page editor', () => {
  assert.deepEqual(externalStatus(storefront), { tone: 'ready', label: 'Published', detail: '', canPublish: false, editorUrl: storefront.editor_url })
  const drafted = externalStatus({ ...storefront, draft: { site: {} }, draft_saved_at: '8 Dec, 14:05' })
  assert.equal(drafted.tone, 'preparing')
  assert.equal(drafted.label, 'Draft not published')
  assert.equal(drafted.detail, 'Draft saved 8 Dec, 14:05')
  assert.equal(drafted.canPublish, true)
})

test('a protected draft stays visible without granting Manager publish access', () => {
  const status = externalStatus({ ...storefront, editor_only: true, has_draft: true })
  assert.equal(status.label, 'Draft not published')
  assert.equal(status.canPublish, false)
})
