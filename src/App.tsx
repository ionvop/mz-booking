import { Fragment, useEffect, useMemo, useState } from 'react'
import './App.css'
import Login from './Login'
import type { User } from './types'
import Signup from './Signup'
import { getLoggedInUser } from './auth'
import { logoutAccount } from './authApi'
import gcashQrImage from './assets/G-Cash QR Code.jpg'
import AdminDashboard from './admin/AdminDashboard'
import PointOfSale from './admin/PointOfSale'
import Profile from './Profile'
import mzLogo from './assets/MZ Logo.jpg'
import { getTodayISO } from './date'
import { gcashConfig } from './config'
import { defaultRatesBySport, getAvailability, getMyBookings, getSettings, submitBooking, type ApiBooking } from './api'
import { courtNamesBySport, courtTypeLabel, courts, formatCourtLabel, formatTimeLabel, parseSlot, slotKey, times, type CourtType } from './booking'

const gcashNumber = gcashConfig.number
const gcashName = gcashConfig.name

function StepProgress({ step }: { step: 1 | 2 | 3 }) {
  const labels = ['Sport & Date', 'Court & Time', 'Payment']
  return <div className="step-progress" aria-label={`Step ${step} of 3`}>
    {labels.map((label, index) => {
      const number = (index + 1) as 1 | 2 | 3
      return <Fragment key={label}>
        <div className={`step-progress-item${number === step ? ' active' : ''}${number < step ? ' done' : ''}`}>
          <span className="step-progress-dot">{number < step ? '✓' : number}</span>
          <span className="step-progress-label">{label}</span>
        </div>
        {index < labels.length - 1 && <i className="step-progress-line" />}
      </Fragment>
    })}
  </div>
}

function App() {
  const [user, setUser] = useState<User | null>(null)
  const [isAuthLoading, setIsAuthLoading] = useState(true)
  const [logoutError, setLogoutError] = useState('')
  const [authView, setAuthView] = useState<'signup' | 'login'>('signup')
  const [activePage, setActivePage] = useState('Overview')
  const [courtType, setCourtType] = useState<CourtType>('Badminton')
  const [date, setDate] = useState(getTodayISO)
  const [selectedSlots, setSelectedSlots] = useState<string[]>([])
  const [bookingStep, setBookingStep] = useState<1 | 2 | 3>(1)
  const [receipt, setReceipt] = useState<File | null>(null)
  const [paymentNotice, setPaymentNotice] = useState('')
  const [copiedField, setCopiedField] = useState('')
  const [notice, setNotice] = useState('')
  const [isSidebarOpen, setIsSidebarOpen] = useState(false)
  const [myBookings, setMyBookings] = useState<ApiBooking[]>([])
  const [myBookingsNotice, setMyBookingsNotice] = useState('')
  const [blockedSlots, setBlockedSlots] = useState<Set<string>>(new Set())
  const [blockedCourtNames, setBlockedCourtNames] = useState<Set<string>>(new Set())
  const [rates, setRates] = useState<Record<CourtType, number>>(defaultRatesBySport)
  const isStaff = user?.role === 'admin' || user?.role === 'staff'
  const isAdmin = user?.role === 'admin'
  const customerBookings = myBookings

  useEffect(() => {
    let isCurrent = true
    void getLoggedInUser().then((restoredUser) => {
      if (isCurrent) setUser(restoredUser)
    }).catch(() => {
      if (isCurrent) setUser(null)
    }).finally(() => {
      if (isCurrent) setIsAuthLoading(false)
    })
    return () => { isCurrent = false }
  }, [])

  useEffect(() => {
    if (!isSidebarOpen) return
    const previousOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    const handleKeyDown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') setIsSidebarOpen(false)
    }
    window.addEventListener('keydown', handleKeyDown)
    return () => {
      document.body.style.overflow = previousOverflow
      window.removeEventListener('keydown', handleKeyDown)
    }
  }, [isSidebarOpen])

  const court = courts[courtType]
  const bookingTotal = rates[courtType] * selectedSlots.length
  const hasSelectionConflict = selectedSlots.some((key) => {
    const { court: name } = parseSlot(key)
    return blockedCourtNames.has(name) || blockedSlots.has(key)
  })
  const isBookingIncomplete = selectedSlots.length === 0
  const selectedDate = useMemo(
    () => new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', year: 'numeric' }).format(new Date(`${date}T00:00:00`)),
    [date],
  )

  useEffect(() => {
    if (!user) return
    void getMyBookings()
      .then((bookings) => {
        setMyBookings(bookings)
        setMyBookingsNotice('')
      })
      .catch((error: unknown) => setMyBookingsNotice(error instanceof Error ? error.message : 'Could not load your bookings.'))
  }, [user])

  useEffect(() => {
    if (!user || activePage !== 'My Bookings') return
    void getMyBookings()
      .then((bookings) => {
        setMyBookings(bookings)
        setMyBookingsNotice('')
      })
      .catch((error: unknown) => setMyBookingsNotice(error instanceof Error ? error.message : 'Could not load your bookings.'))
  }, [activePage, user])

  useEffect(() => {
    if (!user || isStaff) return
    void getAvailability(date, courtType)
      .then(({ blocked, blockedCourts }) => {
        setBlockedSlots(new Set(blocked))
        setBlockedCourtNames(new Set(blockedCourts))
      })
      .catch(() => {
        setBlockedSlots(new Set())
        setBlockedCourtNames(new Set())
      })
  }, [courtType, date, isStaff, user])

  useEffect(() => {
    if (!user) return
    void getSettings().then((settings) => setRates(settings.rates)).catch(() => setRates(defaultRatesBySport))
  }, [user])

  const handleContinueToSlots = () => {
    if (!date) {
      setNotice('Select a date to continue.')
      return
    }
    setNotice('')
    setBookingStep(2)
  }

  const handleContinueToPayment = () => {
    if (selectedSlots.length === 0) {
      setNotice('Select at least one court and time slot to continue.')
      return
    }
    if (hasSelectionConflict) {
      setNotice('One of your selected slots is already reserved. Please update your selection.')
      return
    }
    setNotice('')
    setBookingStep(3)
  }

  const goToStep = (step: 1 | 2 | 3) => {
    setBookingStep(step)
    setReceipt(null)
    setPaymentNotice('')
    setNotice('')
    setCopiedField('')
  }

  const resetBookingFlow = () => {
    goToStep(1)
    setCourtType('Badminton')
    setDate(getTodayISO())
    setSelectedSlots([])
    setActivePage('My Bookings')
  }

  const toggleSlot = (key: string) => {
    if (selectedSlots.includes(key)) {
      setSelectedSlots((current) => current.filter((selected) => selected !== key))
      return
    }
    const { court: name } = parseSlot(key)
    if (blockedCourtNames.has(name)) {
      setNotice('That court is not accepting bookings.')
      return
    }
    if (blockedSlots.has(key)) {
      setNotice('That slot is already reserved, including pending bookings.')
      return
    }
    setNotice('')
    setSelectedSlots((current) => [...current, key])
  }

  const submitPayment = async () => {
    if (hasSelectionConflict) {
      setPaymentNotice('One of your selected courts or time slots is already reserved. Go back and update your selection.')
      return
    }
    if (!receipt) {
      setPaymentNotice('Please upload your GCash receipt before submitting.')
      return
    }

    setPaymentNotice('Uploading your receipt...')
    try {
      const slots = selectedSlots.map(parseSlot)
      await submitBooking({
        customer: user?.name ?? 'Member',
        customerEmail: user?.email || undefined,
        sport: courtType,
        date,
        courts: slots.map((slot) => slot.court),
        times: slots.map((slot) => slot.time),
        amount: bookingTotal,
        receipt,
      })
      resetBookingFlow()
      try {
        const nextAvailability = await getAvailability(date, courtType)
        setBlockedSlots(new Set(nextAvailability.blocked))
        setBlockedCourtNames(new Set(nextAvailability.blockedCourts))
      } catch {
        setBlockedSlots(new Set())
        setBlockedCourtNames(new Set())
      }
    } catch (error) {
      setPaymentNotice(error instanceof Error ? error.message : 'Could not save your booking.')
    }
  }

  const copyPaymentDetail = async (value: string, label: string) => {
    try {
      await navigator.clipboard.writeText(value)
      setCopiedField(label)
      window.setTimeout(() => setCopiedField(''), 1800)
    } catch {
      setPaymentNotice(`Could not copy the GCash ${label.toLowerCase()}. Please copy it manually.`)
    }
  }

  if (isAuthLoading) return <main className="login-page" aria-busy="true"><section className="login-card"><p role="status">Checking your account...</p></section></main>

  if (!user) return authView === 'signup'
    ? <Signup onSignup={setUser} onLogin={() => setAuthView('login')} />
    : <Login onLogin={setUser} onCreateAccount={() => setAuthView('signup')} />

  const handleLogout = async () => {
    setLogoutError('')
    try {
      await logoutAccount()
    } catch {
      setLogoutError('Could not log out. Check your connection and try again.')
      return
    }
    setUser(null)
    setAuthView('signup')
  }

  return (
    <div className="app-shell">
      {isSidebarOpen && <button className="sidebar-overlay" aria-label="Close menu" onClick={() => setIsSidebarOpen(false)} />}
      <aside id="app-sidebar" className={isSidebarOpen ? 'sidebar open' : 'sidebar'}>
        <div className="brand">
          <img className="brand-mark" src={mzLogo} alt="MZ Racquet Zone logo" />
          <div><strong>MZ Racquet Zone</strong></div>
        </div>
        <nav className="nav-list" aria-label="Main navigation">
          {[
            ['Book a Court', '▣'],
            ['My Bookings', '▤'],
            ...(isStaff ? [['Admin Dashboard', '⚙'], ['Point of Sale', '▤']] : []),
          ].map(([label, icon]) => (
            <button key={label} className={activePage === label ? 'nav-item active' : 'nav-item'} onClick={() => { setActivePage(label); setIsSidebarOpen(false) }}>
              <span className="nav-icon">{icon}</span>{label}
              {label === 'My Bookings' && customerBookings.length > 0 && <span className="nav-count">{customerBookings.length}</span>}
            </button>
          ))}
        </nav>
        <div className="nav-divider" />
        <p className="nav-label">ACCOUNT</p>
        {['Profile'].map((label) => (
          <button key={label} className={activePage === label ? 'nav-item active' : 'nav-item'} onClick={() => { setActivePage(label); setIsSidebarOpen(false) }}>
            <span className="nav-icon">◯</span>{label}
          </button>
        ))}
        <div className="sidebar-bottom">
          {logoutError && <p className="login-error" role="alert">{logoutError}</p>}
          <button className="logout" onClick={() => { void handleLogout(); setIsSidebarOpen(false) }}><span>↪</span> Log out</button>
        </div>
      </aside>

      <main className="main-content">
        <div className="mobile-header">
          <button
            type="button"
            className="mobile-menu"
            aria-label={isSidebarOpen ? 'Close menu' : 'Open menu'}
            aria-expanded={isSidebarOpen}
            aria-controls="app-sidebar"
            onClick={() => setIsSidebarOpen((open) => !open)}
          >
            <span aria-hidden="true">{isSidebarOpen ? '✕' : '☰'}</span>
          </button>
          <strong className="mobile-header-title">{activePage === 'Overview' ? 'Book a Court' : activePage}</strong>
        </div>

        <div className="page-wrap">
          {activePage === 'Admin Dashboard' && isStaff ? <AdminDashboard isAdmin={isAdmin} userEmail={user?.email ?? ''} /> : activePage === 'Point of Sale' && isStaff ? <PointOfSale isAdmin={isAdmin} /> : activePage === 'My Bookings' ? (
            <section className="admin-panel">
              <div className="admin-panel-heading"><div><p className="eyebrow">MEMBER AREA</p><h2>My bookings</h2><p>Track your pending and confirmed court reservations.</p></div></div>
              {myBookingsNotice && <div className="success-note">{myBookingsNotice}</div>}
              <div className="booking-table">{customerBookings.map((booking) => <div className="booking-row" key={booking.id}><div><strong>{booking.sport}</strong><small>{booking.court}</small></div><div><strong>{booking.date}</strong><small>{booking.time} · ₱{booking.amount}</small></div><span className={`status-badge ${booking.status.toLowerCase()}`}>{booking.status}</span><div className="booking-actions">{booking.receiptUrl ? <a className="receipt-button" href={booking.receiptUrl} target="_blank" rel="noreferrer">View receipt</a> : <span className="admin-empty">Receipt pending</span>}</div></div>)}{!customerBookings.length && !myBookingsNotice && <p className="admin-empty">You have no bookings yet.</p>}</div>
            </section>
          ) : activePage === 'Admin Dashboard' || activePage === 'Point of Sale' ? (
            <section className="empty-page"><p className="eyebrow">ACCESS RESTRICTED</p><h2>Staff access required</h2><p>This area is only available to staff and administrators.</p></section>
          ) : activePage === 'Overview' || activePage === 'Book a Court' ? (
            <>
              <StepProgress step={bookingStep} />
              {bookingStep === 1 ? <section className="booking-layout">
                <div className="booking-panel">
                  <div className="panel-heading"><div><p className="eyebrow">STEP 1 OF 3</p><h2>Choose your sport and date</h2></div></div>
                  <div className="field-group"><label>SELECT SPORT</label><div className="court-toggle">
                    {(Object.keys(courts) as CourtType[]).map((type) => <button key={type} className={courtType === type ? `court-option selected ${courts[type].accent}` : 'court-option'} onClick={() => { setCourtType(type); setSelectedSlots([]) }}><span className="court-icon">{courts[type].icon}</span><span><strong>{type}</strong></span>{courtType === type && <b>✓</b>}</button>)}
                  </div></div>
                  <div className="field-group"><label htmlFor="booking-date">DATE</label><div className="input-wrap"><span>▣</span><input id="booking-date" type="date" value={date} min={getTodayISO()} onChange={(event) => { setDate(event.target.value); setSelectedSlots([]) }} /></div></div>
                  {notice && <div className="success-note">✓ {notice}</div>}
                  <div className="panel-footer"><button className="primary-button" disabled={!date} onClick={handleContinueToSlots}>Choose court & time <span>→</span></button></div>
                </div>
                <aside className="summary-card"><div className="summary-top"><div><p className="eyebrow">BOOKING SUMMARY</p><h3>Your reservation</h3></div><span className={`sport-pill ${court.accent}`}>{court.icon} {courtType}</span></div><div className="court-preview"><img className="court-photo" src={court.image} alt={`${courtType} court`} /><div><strong>{courtType}</strong><p>{court.description}</p><span className="status"><i /> Available</span></div></div><div className="summary-details"><div><span>Date</span><strong>{selectedDate}</strong></div><div><span>Rate</span><strong>₱{rates[courtType]}/hr</strong></div><div><span>Slots</span><strong>{selectedSlots.length}</strong></div></div><p className="payment-note">Next, pick your court and time slots from the availability grid.</p></aside>
              </section> : bookingStep === 2 ? <section className="booking-layout">
                <div className="booking-panel">
                  <div className="panel-heading"><div><p className="eyebrow">STEP 2 OF 3</p><h2>Pick a court and time</h2></div><button className="back-button" onClick={() => goToStep(1)}>← Change sport or date</button></div>
                  <p className="payment-intro">Select any available cell. Each court and time pair is booked separately at ₱{rates[courtType]}/hour.</p>
                  <div className="slot-grid-scroll"><div className="slot-grid" style={{ gridTemplateColumns: `minmax(96px, 1.1fr) repeat(${courtNamesBySport[courtType].length}, minmax(112px, 1fr))` }}>
                    <div className="slot-grid-corner"><span>TIME / COURT</span></div>
                    {courtNamesBySport[courtType].map((name) => <div className="slot-grid-col-head" key={name}><strong>{formatCourtLabel(name)}</strong><small>{courtTypeLabel}</small></div>)}
                    {times.map((time) => <Fragment key={time}>
                      <div className="slot-grid-row-head"><strong>{formatTimeLabel(time)}</strong><small>₱{rates[courtType]}</small></div>
                      {courtNamesBySport[courtType].map((name) => {
                        const key = slotKey(name, time)
                        const isSelected = selectedSlots.includes(key)
                        const closed = blockedCourtNames.has(name)
                        const booked = blockedSlots.has(key)
                        const blocked = closed || booked
                        return <button type="button" key={key} disabled={blocked} aria-pressed={isSelected} className={`slot-cell${isSelected ? ' selected' : ''}${blocked ? ' blocked' : ''}`} onClick={() => toggleSlot(key)}>{isSelected ? '✓ Selected' : blocked ? (closed ? 'Closed' : 'Booked') : 'Available'}</button>
                      })}
                    </Fragment>)}
                  </div></div>
                  <div className="slot-legend"><span><i className="legend-available" /> Available</span><span><i className="legend-selected" /> Selected</span><span><i className="legend-blocked" /> Reserved / closed</span></div>
                  {notice && <div className="success-note">✓ {notice}</div>}
                  <div className="panel-footer"><button className="primary-button" disabled={isBookingIncomplete || hasSelectionConflict} onClick={handleContinueToPayment}>Continue to payment <span>→</span></button></div>
                </div>
                <aside className="summary-card"><div className="summary-top"><div><p className="eyebrow">BOOKING SUMMARY</p><h3>Your reservation</h3></div><span className={`sport-pill ${court.accent}`}>{court.icon} {courtType}</span></div><div className="court-preview"><img className="court-photo" src={court.image} alt={`${courtType} court`} /><div><strong>{selectedSlots.length} slot{selectedSlots.length === 1 ? '' : 's'} selected</strong><p>{court.description}</p><span className="status"><i /> Available</span></div></div><div className="summary-details"><div><span>Date</span><strong>{selectedDate}</strong></div><div><span>Rate</span><strong>₱{rates[courtType]}/hr</strong></div><div><span>Total</span><strong>₱{bookingTotal.toLocaleString()}</strong></div></div><p className="payment-note">Select as many cells as you need, then continue to GCash payment.</p></aside>
              </section> : <section className="payment-layout">
                <div className="payment-panel">
                  <div className="panel-heading"><div><p className="eyebrow">STEP 3 OF 3</p><h2>Pay with GCash</h2></div><button className="back-button" onClick={() => goToStep(2)}>← Edit selection</button></div>
                  <p className="payment-intro">Scan the QR code or send the exact amount to the GCash number below, then upload your receipt.</p>
                  <div className="payment-methods"><div className="gcash-qr"><img src={gcashQrImage} alt="GCash payment QR code" /><small>Scan to pay</small></div><div className="gcash-details"><span>GCASH NAME</span><div className="copy-detail"><strong>{gcashName}</strong><button type="button" className="copy-button" onClick={() => void copyPaymentDetail(gcashName, 'Name')}>{copiedField === 'Name' ? 'Copied' : 'Copy'}</button></div><span>GCASH NUMBER</span><div className="copy-detail"><strong>{gcashNumber}</strong><button type="button" className="copy-button" onClick={() => void copyPaymentDetail(gcashNumber, 'Number')}>{copiedField === 'Number' ? 'Copied' : 'Copy'}</button></div><span className="payment-total-label">AMOUNT TO PAY</span><div className="copy-detail"><strong className="payment-total">₱{bookingTotal.toLocaleString()}</strong><button type="button" className="copy-button" onClick={() => void copyPaymentDetail(String(bookingTotal), 'Amount')}>{copiedField === 'Amount' ? 'Copied' : 'Copy'}</button></div></div></div>
                  <label className="receipt-upload" htmlFor="gcash-receipt"><span>UPLOAD GCASH RECEIPT</span><strong>{receipt ? receipt.name : 'Choose an image or PDF'}</strong><small>Accepted: JPG, PNG, or PDF</small><input id="gcash-receipt" type="file" accept="image/jpeg,image/png,application/pdf" onChange={(event) => setReceipt(event.target.files?.[0] ?? null)} /></label>
                  {paymentNotice && <div className="success-note">{paymentNotice}</div>}
                  <div className="panel-footer"><span>Payment will be verified by the club.</span><button className="primary-button" onClick={submitPayment}>Submit payment <span>→</span></button></div>
                </div>
                <aside className="summary-card"><div className="summary-top"><div><p className="eyebrow">BOOKING SUMMARY</p><h3>Ready to pay</h3></div><span className={`sport-pill ${court.accent}`}>{court.icon} {courtType}</span></div><div className="summary-details"><div><span>Date</span><strong>{selectedDate}</strong></div><div><span>Slots</span><strong>{selectedSlots.map((key) => { const slot = parseSlot(key); return `${formatCourtLabel(slot.court)} · ${formatTimeLabel(slot.time)}` }).join(', ')}</strong></div><div><span>Total</span><strong>₱{bookingTotal.toLocaleString()}</strong></div></div></aside>
              </section>}
            </>
          ) : activePage === 'Profile' ? (
            <Profile user={user} isStaff={isStaff} myBookings={myBookings} notice={notice} setNotice={setNotice} setActivePage={setActivePage} onProfileUpdated={setUser} />
          ) : <section className="empty-page"><p className="eyebrow">MEMBER PORTAL</p><h1>{activePage}</h1><p>This section is ready for your booking history and account details.</p><button className="primary-button" onClick={() => setActivePage('Book a Court')}>Book a court <span>→</span></button></section>}
        </div>
        <footer><span>© 2026 MZ Racquet Zone</span></footer>
      </main>
    </div>
  )
}

export default App
