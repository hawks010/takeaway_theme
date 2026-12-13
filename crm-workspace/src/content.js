// Website content helpers for the Manager. Sections a theme edits on the page itself
// (the storefront on look sites) come back with external: true and no fields.

export function contentMode(data) {
  if (!data) return 'loading'
  return data.external ? 'external' : 'form'
}

export function externalStatus(data) {
  const drafted = data.has_draft ?? !!data.draft
  return {
    tone: drafted ? 'preparing' : 'ready',
    label: drafted ? 'Draft not published' : 'Published',
    detail: drafted && data.draft_saved_at ? 'Draft saved ' + data.draft_saved_at : '',
    canPublish: drafted && !data.editor_only,
    editorUrl: data.editor_url || '',
  }
}
