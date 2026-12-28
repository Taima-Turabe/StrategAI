const apiBase = (import.meta.env.VITE_API_BASE_URL || 'http://127.0.0.1:8000/api')
  .replace(/\/+$/, '')

export async function requestApi(path, { method = 'GET', body, signal } = {}) {
  const headers = { Accept: 'application/json' }
  if (body !== undefined) headers['Content-Type'] = 'application/json'

  const response = await fetch(apiBase + path, {
    method,
    headers,
    body: body === undefined ? undefined : JSON.stringify(body),
    signal,
  })

  const data = await response.json().catch(() => null)

  if (!response.ok) {
    throw new Error(data?.message || 'The API returned an error.')
  }

  return data
}
