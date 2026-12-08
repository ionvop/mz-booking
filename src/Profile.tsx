import { useState, type FormEvent } from 'react'
import type { ApiBooking } from './api'
import type { User } from './types'
import { toUsernameUser } from './auth'
import { AuthApiError, changeAccountPassword, updateAccountProfile } from './authApi'
import { parseUtcTimestamp } from './date'

type ProfileProps = {
  user: User
  isStaff: boolean
  myBookings: ApiBooking[]
  notice: string
  setNotice: (value: string) => void
  setActivePage: (page: string) => void
  onProfileUpdated: (user: User) => void
}

export default function Profile({ user, isStaff, myBookings, notice, setNotice, setActivePage, onProfileUpdated }: ProfileProps) {
  const [isEditing, setIsEditing] = useState(false)
  const [fullName, setFullName] = useState(user.fullName)
  const [email, setEmail] = useState(user.email)
  const [avatar, setAvatar] = useState<File | null>(null)
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({})
  const [isSaving, setIsSaving] = useState(false)
  const [isChangingPassword, setIsChangingPassword] = useState(false)
  const [newPassword, setNewPassword] = useState('')
  const [confirmPassword, setConfirmPassword] = useState('')
  const [passwordSaving, setPasswordSaving] = useState(false)

  const profileInitials = user.name.trim().split(/\s+/).filter(Boolean).slice(0, 2).map((part) => part[0]).join('').toUpperCase() || '?'
  const confirmedBookings = myBookings.filter((booking) => booking.status === 'Confirmed')
  const profileSpent = confirmedBookings.reduce((total, booking) => total + booking.amount, 0)

  const startEditing = () => {
    setFullName(user.fullName)
    setEmail(user.email)
    setAvatar(null)
    setFieldErrors({})
    setNotice('')
    setIsChangingPassword(false)
    setIsEditing(true)
  }

  const cancelEditing = () => {
    setFullName(user.fullName)
    setEmail(user.email)
    setAvatar(null)
    setFieldErrors({})
    setIsEditing(false)
  }

  const saveProfile = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    setIsSaving(true)
    setFieldErrors({})
    setNotice('')
    try {
      const profile = await updateAccountProfile({ fullName, email, avatar })
      onProfileUpdated(toUsernameUser(profile))
      setAvatar(null)
      setIsEditing(false)
      setNotice('Your profile has been updated.')
    } catch (error) {
      if (error instanceof AuthApiError) {
        setFieldErrors(error.fields)
        setNotice(error.message)
      } else {
        setNotice('Could not update your profile. Please try again.')
      }
    } finally {
      setIsSaving(false)
    }
  }

  const startChangingPassword = () => {
    setNewPassword('')
    setConfirmPassword('')
    setFieldErrors({})
    setNotice('')
    setIsEditing(false)
    setIsChangingPassword(true)
  }

  const cancelChangingPassword = () => {
    setNewPassword('')
    setConfirmPassword('')
    setFieldErrors({})
    setIsChangingPassword(false)
  }

  const savePassword = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const errors: Record<string, string> = {}
    if (!newPassword || !confirmPassword) {
      errors.password = 'Please complete all fields.'
    } else if (newPassword.length < 8) {
      errors.password = 'Your password must be at least 8 characters.'
    } else if (newPassword !== confirmPassword) {
      errors.confirm_password = 'Passwords do not match.'
    }
    if (Object.keys(errors).length > 0) {
      setFieldErrors(errors)
      return
    }

    setPasswordSaving(true)
    setFieldErrors({})
    setNotice('')
    try {
      await changeAccountPassword(newPassword)
      setNewPassword('')
      setConfirmPassword('')
      setIsChangingPassword(false)
      setNotice('Your password has been changed.')
    } catch (error) {
      if (error instanceof AuthApiError) {
        setFieldErrors(error.fields)
        setNotice(error.message)
      } else {
        setNotice('Could not change your password. Please try again.')
      }
    } finally {
      setPasswordSaving(false)
    }
  }

  return (
    <section className="profile-page" aria-labelledby="profile-title">
      <div className="profile-heading">
        <div><p className="eyebrow">MEMBER ACCOUNT</p><h1 id="profile-title">My profile</h1><p>Manage your account details and view your court activity.</p></div>
        {!isEditing && <button className="profile-edit-button" type="button" onClick={startEditing}>Edit profile</button>}
      </div>

      {notice && <div className="profile-notice" role="status">{notice}</div>}

      <div className="profile-layout">
        <aside className="profile-card">
          <div className="profile-cover" />
          {user.picture
            ? <img className="profile-avatar" src={user.picture} alt={user.name} referrerPolicy="no-referrer" />
            : <div className="profile-avatar profile-avatar-initials" aria-label={user.name}>{profileInitials}</div>}
          <div className="profile-person">
            <h2>{user.name}</h2>
            <p>{user.email || 'Not provided'}</p>
            <span className="role-badge">{user.role || 'member'}</span>
          </div>
          <div className="profile-card-divider" />
          <dl className="profile-quick-info">
            <div><dt>Account type</dt><dd>{isStaff ? 'Club staff' : 'Member'}</dd></div>
            <div><dt>Status</dt><dd><span className="active-status"><i /> Active</span></dd></div>
            <div><dt>Member since</dt><dd>{parseUtcTimestamp(user.createdAt)?.getFullYear() ?? '—'}</dd></div>
          </dl>
        </aside>

        <div className="profile-main">
          <div className="profile-stats">
            <article><span>Total bookings</span><strong>{myBookings.length}</strong><small>Reservations made</small></article>
            <article><span>Confirmed</span><strong>{confirmedBookings.length}</strong><small>Approved bookings</small></article>
            <article><span>Total spend</span><strong>₱{profileSpent.toLocaleString()}</strong><small>Across all bookings</small></article>
          </div>

          {isEditing ? (
            <section className="profile-details-card">
              <div className="profile-section-heading"><div><p className="eyebrow">PERSONAL INFORMATION</p><h2>Edit account details</h2></div></div>
              <form className="profile-edit-form" onSubmit={(event) => void saveProfile(event)} noValidate>
                <div className="profile-form-field">
                  <label htmlFor="profile-full-name">Full name</label>
                  <input id="profile-full-name" type="text" value={fullName} maxLength={100} onChange={(event) => setFullName(event.target.value)} />
                  {fieldErrors.full_name && <small className="profile-field-error" role="alert">{fieldErrors.full_name}</small>}
                </div>
                <div className="profile-form-field">
                  <label htmlFor="profile-email">Email address <span>(optional)</span></label>
                  <input id="profile-email" type="email" value={email} maxLength={255} onChange={(event) => setEmail(event.target.value)} />
                  {fieldErrors.email && <small className="profile-field-error" role="alert">{fieldErrors.email}</small>}
                </div>
                <div className="profile-form-field">
                  <label className="profile-avatar-upload" htmlFor="profile-avatar"><span>Profile photo <span>(optional)</span></span><strong>{avatar ? avatar.name : user.picture ? 'Choose a new image to replace your photo' : 'Choose a JPG or PNG image'}</strong><small>Accepted: JPG or PNG · Max 2 MB</small><input id="profile-avatar" type="file" accept="image/jpeg,image/png" onChange={(event) => setAvatar(event.target.files?.[0] ?? null)} /></label>
                  {fieldErrors.avatar && <small className="profile-field-error" role="alert">{fieldErrors.avatar}</small>}
                </div>
                <div className="profile-form-actions">
                  <button className="profile-cancel-button" type="button" onClick={cancelEditing} disabled={isSaving}>Cancel</button>
                  <button className="primary-button" type="submit" disabled={isSaving}>{isSaving ? 'Saving...' : 'Save changes'}</button>
                </div>
              </form>
            </section>
          ) : (
            <section className="profile-details-card">
              <div className="profile-section-heading"><div><p className="eyebrow">PERSONAL INFORMATION</p><h2>Account details</h2></div><button type="button" onClick={startChangingPassword}>Change password</button></div>
              {isChangingPassword && (
                <form className="profile-edit-form" onSubmit={(event) => void savePassword(event)} noValidate>
                  <div className="profile-form-field">
                    <label htmlFor="profile-new-password">New password</label>
                    <input id="profile-new-password" type="password" value={newPassword} autoComplete="new-password" onChange={(event) => setNewPassword(event.target.value)} />
                    {fieldErrors.password && <small className="profile-field-error" role="alert">{fieldErrors.password}</small>}
                  </div>
                  <div className="profile-form-field">
                    <label htmlFor="profile-confirm-password">Confirm password</label>
                    <input id="profile-confirm-password" type="password" value={confirmPassword} autoComplete="new-password" onChange={(event) => setConfirmPassword(event.target.value)} />
                    {fieldErrors.confirm_password && <small className="profile-field-error" role="alert">{fieldErrors.confirm_password}</small>}
                  </div>
                  <div className="profile-form-actions">
                    <button className="profile-cancel-button" type="button" onClick={cancelChangingPassword} disabled={passwordSaving}>Cancel</button>
                    <button className="primary-button" type="submit" disabled={passwordSaving}>{passwordSaving ? 'Saving...' : 'Change password'}</button>
                  </div>
                </form>
              )}
              <div className="profile-details-grid">
                <div><span>Full name</span><strong>{user.fullName || 'Not provided'}</strong></div>
                <div><span>Email address</span><strong>{user.email || 'Not provided'}</strong></div>
                <div><span>Username</span><strong>{user.username}</strong></div>
                <div><span>Account role</span><strong>{(user.role || 'member')[0].toUpperCase() + (user.role || 'member').slice(1)}</strong></div>
              </div>
            </section>
          )}

          <section className="profile-details-card profile-recent">
            <div className="profile-section-heading"><div><p className="eyebrow">ACTIVITY</p><h2>Recent bookings</h2></div><button type="button" onClick={() => setActivePage('My Bookings')}>View all <span>→</span></button></div>
            {myBookings.length ? myBookings.slice(0, 3).map((booking) => (
              <div className="profile-booking-row" key={booking.id}>
                <div className="profile-court-icon">{booking.sport === 'Badminton' ? '🏸' : '◉'}</div>
                <div><strong>{booking.sport} · {booking.court}</strong><small>{booking.date} · {booking.time}</small></div>
                <span className={`status-badge ${booking.status.toLowerCase()}`}>{booking.status}</span>
              </div>
            )) : <p className="profile-empty">No court reservations yet.</p>}
          </section>
        </div>
      </div>
    </section>
  )
}
