export type User = {
  name: string
  username: string
  fullName: string
  email: string
  picture?: string
  createdAt?: string
  role?: 'member' | 'staff' | 'admin'
}
