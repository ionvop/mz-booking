import { useState } from 'react'
import { authenticateUsername } from './auth'
import { startGoogleOAuth } from './googleOAuth'
import type { User } from './types'
import mzLogo from './assets/MZ Logo.jpg'
import GoogleButton from './GoogleButton'

type LoginProps = {
  onLogin: (user: User) => void
  onCreateAccount: () => void
}

function Login({ onLogin, onCreateAccount }: LoginProps) {
  const [username, setUsername] = useState('')
  const [password, setPassword] = useState('')
  const [isLoading, setIsLoading] = useState(false)
  const [error, setError] = useState('')

  const submitLogin = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    if (!username.trim() || !password) {
      setError('Enter your username and password.')
      return
    }

    setError('')
    setIsLoading(true)
    try {
      const user = await authenticateUsername(username, password)
      onLogin(user)
    } catch (error) {
      setError(error instanceof Error ? error.message : 'Invalid username or password.')
    } finally {
      setIsLoading(false)
    }
  }

  return (
    <main className="login-page">
      <section className="login-card" aria-labelledby="login-title">
        <div className="login-brand">
          <img className="brand-mark" src={mzLogo} alt="MZ Racquet Zone logo" />
          <div><strong>MZ Racquet Zone</strong><span>SPORTS CLUB</span></div>
        </div>
        <div className="login-copy">
          <p className="eyebrow">MEMBER PORTAL</p>
          <h1 id="login-title">Welcome back</h1>
          <p>Sign in to book a court and manage your reservations.</p>
        </div>
        <GoogleButton onClick={startGoogleOAuth} disabled={isLoading} isLoading={isLoading} />
        <div className="auth-divider"><span>or log in with username</span></div>
        <form className="signup-form" onSubmit={submitLogin}>
          <label htmlFor="login-username">USERNAME</label><input id="login-username" value={username} onChange={(event) => setUsername(event.target.value)} placeholder="Your username" autoComplete="username" />
          <label htmlFor="login-password">PASSWORD</label><input id="login-password" type="password" value={password} onChange={(event) => setPassword(event.target.value)} placeholder="Your password" autoComplete="current-password" />
          <button className="primary-button signup-submit" type="submit" disabled={isLoading}>Log in <span>→</span></button>
        </form>
        {error && <p className="login-error" role="alert">{error}</p>}
        <p className="auth-switch">New to MatchPoint? <button type="button" onClick={onCreateAccount}>Create an account</button></p>
        <p className="login-note">By continuing, you agree to the MatchPoint member terms.</p>
      </section>
    </main>
  )
}

export default Login