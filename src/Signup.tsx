import { useState, type FormEvent } from 'react'
import { registerUsername } from './auth'
import { startGoogleOAuth } from './googleOAuth'
import type { User } from './types'
import mzLogo from './assets/MZ Logo.jpg'
import GoogleButton from './GoogleButton'

type SignupProps = {
  onSignup: (user: User) => void
  onLogin: () => void
}

function Signup({ onSignup, onLogin }: SignupProps) {
  const [username, setUsername] = useState('')
  const [password, setPassword] = useState('')
  const [confirmPassword, setConfirmPassword] = useState('')
  const [error, setError] = useState('')
  const [isLoading, setIsLoading] = useState(false)

  const submitSignup = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    if (!username.trim() || !password) {
      setError('Please complete all fields.')
      return
    }
    if (password.length < 8) {
      setError('Your password must be at least 8 characters.')
      return
    }
    if (password !== confirmPassword) {
      setError('Passwords do not match.')
      return
    }
    setIsLoading(true)
    setError('')
    try {
      const user = await registerUsername(username, password)
      onSignup(user)
    } catch (error) {
      setError(error instanceof Error ? error.message : 'Could not create your account.')
    } finally {
      setIsLoading(false)
    }
  }

  return (
    <main className="login-page">
      <section className="login-card signup-card" aria-labelledby="signup-title">
        <div className="login-brand"><img className="brand-mark" src={mzLogo} alt="MZ Racquet Zone logo" /><div><strong>MZ Racquet Zone</strong></div></div>
        <div className="login-copy"><h1 id="signup-title">Create your account</h1><p>Ready to book a court and sweat all day long!</p></div>
        <GoogleButton onClick={startGoogleOAuth} disabled={isLoading} isLoading={isLoading} />
        <div className="auth-divider"><span>or sign up with username</span></div>
        <form className="signup-form" onSubmit={submitSignup}>
          <label htmlFor="signup-username">USERNAME</label><input id="signup-username" value={username} onChange={(event) => setUsername(event.target.value)} placeholder="Choose a username" autoComplete="username" />
          <label htmlFor="signup-password">PASSWORD</label><input id="signup-password" type="password" value={password} onChange={(event) => setPassword(event.target.value)} placeholder="At least 8 characters" autoComplete="new-password" />
          <label htmlFor="signup-confirm-password">CONFIRM PASSWORD</label><input id="signup-confirm-password" type="password" value={confirmPassword} onChange={(event) => setConfirmPassword(event.target.value)} placeholder="Repeat your password" autoComplete="new-password" />
          <button className="primary-button signup-submit" type="submit">Create account <span>→</span></button>
        </form>
        {error && <p className="login-error" role="alert">{error}</p>}
        <p className="auth-switch">Already have an account? <button type="button" onClick={onLogin}>Log in</button></p>
        <p className="login-note">By continuing, you agree to the MatchPoint member terms.</p>
      </section>
    </main>
  )
}

export default Signup