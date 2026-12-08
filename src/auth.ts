import type { User } from './types'
import type { AuthProfile } from './authApi'
import { getAccountProfile, loginAccount, registerAccount } from './authApi'

export const getLoggedInUser = async (): Promise<User | null> => {
  const profile = await getAccountProfile()
  if (!profile) return null
  return toUsernameUser(profile)
}

export const registerUsername = async (username: string, password: string): Promise<User> => {
  const normalizedUsername = username.trim().toLowerCase()
  await registerAccount(normalizedUsername, password)
  await loginAccount(normalizedUsername, password)
  const profile = await getAccountProfile()
  if (!profile) throw new Error('Your account was created, but we could not start a session. Please log in.')
  return toUsernameUser(profile)
}

export const authenticateUsername = async (username: string, password: string): Promise<User> => {
  const normalizedUsername = username.trim().toLowerCase()
  await loginAccount(normalizedUsername, password)
  const profile = await getAccountProfile()
  if (!profile) throw new Error('We could not load your account. Please try logging in again.')
  return toUsernameUser(profile)
}

export const toUsernameUser = (profile: AuthProfile): User => ({
  name: profile.full_name || profile.username,
  username: profile.username,
  fullName: profile.full_name || '',
  email: profile.email || '',
  picture: profile.avatar_path ? `api/uploads/avatars/${profile.avatar_path}` : undefined,
  createdAt: profile.created_at,
  role: profile.role ?? 'member',
})
