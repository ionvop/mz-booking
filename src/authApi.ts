export type AuthProfile = {
  id: number
  username: string
  full_name?: string
  email?: string
  avatar_path?: string
  created_at: string
  role?: 'member' | 'staff' | 'admin'
}

type AuthEnvelope = {
  status?: string
  data?: unknown
  message?: string
}

export class AuthApiError extends Error {
  public readonly status: number
  public readonly fields: Record<string, string>

  constructor(
    message: string,
    status: number,
    fields: Record<string, string> = {},
  ) {
    super(message)
    this.name = 'AuthApiError'
    this.status = status
    this.fields = fields
  }
}

const apiBase = `${import.meta.env.BASE_URL}api`

const parseEnvelope = async (response: Response): Promise<AuthEnvelope | null> => {
  const rawBody = await response.text()
  if (!rawBody.trim()) return null
  try {
    return JSON.parse(rawBody) as AuthEnvelope
  } catch {
    throw new AuthApiError(`The account service returned an invalid response (${response.status}).`, response.status)
  }
}

const assertSuccess = (response: Response, envelope: AuthEnvelope | null): void => {
  if (response.ok && envelope?.status === 'success') return

  const errorData = typeof envelope?.data === 'object' && envelope.data !== null && !Array.isArray(envelope.data)
    ? envelope.data
    : {}
  const fields = Object.fromEntries(
    Object.entries(errorData).filter((entry): entry is [string, string] => typeof entry[1] === 'string'),
  )
  const message = envelope?.message || Object.values(fields)[0] || `The account request failed (${response.status}).`
  throw new AuthApiError(message, response.status, fields)
}

const request = async <T>(endpoint: string, method: 'GET' | 'POST', body?: unknown): Promise<T | null> => {
  let response: Response
  try {
    response = await fetch(`${apiBase}/${endpoint}`, {
      method,
      credentials: 'include',
      headers: body === undefined ? undefined : { 'Content-Type': 'application/json' },
      body: body === undefined ? undefined : JSON.stringify(body),
    })
  } catch {
    throw new AuthApiError('Cannot reach the account service.', 0)
  }

  const envelope = await parseEnvelope(response)
  assertSuccess(response, envelope)

  return (envelope?.data ?? null) as T | null
}

export const registerAccount = (username: string, password: string) =>
  request<null>('register/', 'POST', { username, password })

export const loginAccount = (username: string, password: string) =>
  request<null>('login/', 'POST', { username, password })

export const changeAccountPassword = (password: string) =>
  request<null>('password/', 'POST', { password })

export const getAccountProfile = async (): Promise<AuthProfile | null> => {
  try {
    const data = await request<{ user: AuthProfile }>('profile/', 'GET')
    return data?.user ?? null
  } catch (error) {
    if (error instanceof AuthApiError && error.status === 401) return null
    throw error
  }
}

type ProfileUpdate = {
  fullName: string
  email: string
  avatar?: File | null
}

export const updateAccountProfile = async ({ fullName, email, avatar }: ProfileUpdate): Promise<AuthProfile> => {
  const formData = new FormData()
  formData.append('_method', 'PUT')
  formData.append('full_name', fullName)
  formData.append('email', email)
  if (avatar) formData.append('avatar', avatar)

  let response: Response
  try {
    response = await fetch(`${apiBase}/profile/`, {
      method: 'POST',
      credentials: 'include',
      body: formData,
    })
  } catch {
    throw new AuthApiError('Cannot reach the account service.', 0)
  }

  const envelope = await parseEnvelope(response)
  assertSuccess(response, envelope)

  const user = (envelope?.data as { user?: AuthProfile } | undefined)?.user
  if (!user) throw new AuthApiError('Could not load your updated profile.', response.status)
  return user
}

export const logoutAccount = () => request<null>('logout/', 'POST')
