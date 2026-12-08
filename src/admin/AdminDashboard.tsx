import { useEffect, useMemo, useState, type FormEvent } from 'react'
import { getTodayISO } from '../date'
import { addManualBooking, blockMapToSettings, defaultRatesBySport, getAllBookings, getPosSales, getSettings, saveSettings, settingsToBlockMap, updateBookingStatus as saveBookingStatus, type ApiBooking, type ApiPosSale, type ApiSport } from '../api'

type Sport = ApiSport
type BookingStatus = 'Pending' | 'Confirmed' | 'Blocked'
type Booking = ApiBooking
const courtNamesBySport: Record<Sport, string[]> = {
  Badminton: ['Court 01', 'Court 02', 'Court 03', 'Court 04'],
  Pickleball: ['Court 01', 'Court 02'],
}
const courtOptions = (Object.keys(courtNamesBySport) as Sport[]).flatMap((sport) =>
  courtNamesBySport[sport].map((name) => ({ name, sport, key: `${sport}-${name}` })),
)

function AdminDashboard({ isAdmin, userEmail }: { isAdmin: boolean; userEmail: string }) {
  const [bookings, setBookings] = useState<Booking[]>([])
  const [posSales, setPosSales] = useState<ApiPosSale[]>([])
  const [filter, setFilter] = useState<'All' | BookingStatus>('All')
  const [rates, setRates] = useState<Record<Sport, number>>(defaultRatesBySport)
  const [blockedCourts, setBlockedCourts] = useState<Record<string, boolean>>({})
  const [bookingNotifications, setBookingNotifications] = useState(false)
  const [customer, setCustomer] = useState('')
  const [sport, setSport] = useState<Sport>('Badminton')
  const [court, setCourt] = useState('Court 01')
  const [date, setDate] = useState(getTodayISO)
  const [time, setTime] = useState('08:00 AM')
  const [notice, setNotice] = useState('')
  const [notificationNotice, setNotificationNotice] = useState('')
  const [receipt, setReceipt] = useState<Booking | null>(null)
  const visibleBookings = useMemo(() => filter === 'All' ? bookings : bookings.filter((booking) => booking.status === filter), [bookings, filter])
  const pendingCount = bookings.filter((booking) => booking.status === 'Pending').length
  const posSalesTotal = posSales.reduce((total, sale) => total + sale.amount, 0)

  useEffect(() => {
    void getAllBookings().then(setBookings).catch((error: unknown) => setNotice(error instanceof Error ? error.message : 'Could not load bookings.'))
    if (isAdmin) void getPosSales().then(setPosSales).catch((error: unknown) => setNotice(error instanceof Error ? error.message : 'Could not load POS sales.'))
    void getSettings().then((settings) => {
      setRates(settings.rates)
      setBlockedCourts(settingsToBlockMap(settings.blockedCourts))
      setBookingNotifications(settings.bookingNotifications)
    }).catch((error: unknown) => setNotice(error instanceof Error ? error.message : 'Could not load settings.'))
  }, [isAdmin])

  const saveRates = async (nextRates: Record<Sport, number>) => {
    try {
      const saved = await saveSettings({ rates: nextRates })
      setRates(saved.rates)
    } catch (error) {
      setNotice(error instanceof Error ? error.message : 'Could not save rates.')
    }
  }
  const toggleBlockedCourt = async (courtKey: string) => {
    const previous = blockedCourts
    const next = { ...previous, [courtKey]: !previous[courtKey] }
    setBlockedCourts(next)
    try {
      const saved = await saveSettings({ blockedCourts: blockMapToSettings(next) })
      setBlockedCourts(settingsToBlockMap(saved.blockedCourts))
    } catch (error) {
      setBlockedCourts(previous)
      setNotice(error instanceof Error ? error.message : 'Could not save availability.')
    }
  }

  const updateBookingStatus = async (id: string, status: BookingStatus) => {
    try {
      await saveBookingStatus(id, status)
      setBookings((current) => current.map((booking) => booking.id === id ? { ...booking, status } : booking))
    } catch (error) {
      setNotice(error instanceof Error ? error.message : 'Could not update booking status.')
    }
  }
  const toggleBookingNotifications = async () => {
    const next = !bookingNotifications
    if (next && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(userEmail.trim())) {
      setNotificationNotice('Set a valid email in your profile to receive booking notifications.')
      return
    }
    setBookingNotifications(next)
    try {
      const saved = await saveSettings({ bookingNotifications: next })
      setBookingNotifications(saved.bookingNotifications)
      setNotificationNotice(next ? 'Booking notification emails turned on.' : 'Booking notification emails turned off.')
    } catch (error) {
      setBookingNotifications(!next)
      setNotificationNotice(error instanceof Error ? error.message : 'Could not save notification preference.')
    }
  }
  const addManualBookingToDatabase = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const courtKey = `${sport}-${court}`
    if (!customer.trim() || blockedCourts[courtKey]) {
      setNotice(blockedCourts[courtKey] ? `${sport} ${court} is currently blocked.` : 'Enter a customer name.')
      return
    }
    try {
      const saved = await addManualBooking({ customer: customer.trim(), sport, court, date, time, amount: rates[sport] })
      setBookings((current) => [...current, { id: saved.id, customer: customer.trim(), sport, court, date: new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', year: 'numeric' }).format(new Date(`${date}T00:00:00`)), time, amount: rates[sport], status: 'Confirmed' }])
      setCustomer('')
      setNotice('Manual booking added and confirmed.')
    } catch (error) {
      setNotice(error instanceof Error ? error.message : 'Could not save manual booking.')
    }
  }

  return <section className="admin-dashboard">
    <div className="admin-heading"><div><p className="eyebrow">ADMINISTRATION</p><h1>Booking dashboard</h1><p>Confirm reservations, manage availability, and control court rates.</p></div><span className="admin-badge">ADMIN</span></div>
    <div className={isAdmin ? 'admin-stats' : 'admin-stats admin-stats-compact'}><div><span>TOTAL BOOKINGS</span><strong>{bookings.length}</strong><small>All reservations</small></div><div><span>AWAITING CONFIRMATION</span><strong>{pendingCount}</strong><small>Needs your review</small></div>{isAdmin && <><div><span>CONFIRMED REVENUE</span><strong>₱{bookings.filter((booking) => booking.status === 'Confirmed').reduce((total, booking) => total + booking.amount, 0).toLocaleString()}</strong><small>Current bookings</small></div><div><span>TOTAL POS SALES</span><strong>₱{posSalesTotal.toLocaleString()}</strong><small>{posSales.length} completed sale{posSales.length === 1 ? '' : 's'}</small></div></>}</div>
    <div className="admin-grid">
      <div className="admin-panel admin-bookings"><div className="admin-panel-heading"><div><p className="eyebrow">RESERVATIONS</p><h2>Monitor bookings</h2></div><div className="admin-filters">{(['All', 'Pending', 'Confirmed', 'Blocked'] as const).map((item) => <button key={item} className={filter === item ? 'admin-filter active' : 'admin-filter'} onClick={() => setFilter(item)}>{item}</button>)}</div></div><div className="booking-table"><div className="booking-table-head"><span>Customer</span><span>Reservation</span><span>Status</span><span>Receipt / action</span></div>{visibleBookings.map((booking) => <div className="booking-row" key={booking.id}><div><strong>{booking.customer}</strong><small>{booking.sport} · {booking.court}</small></div><div><strong>{booking.date}</strong><small>{booking.time} · ₱{booking.amount}</small></div><span className={`status-badge ${booking.status.toLowerCase()}`}>{booking.status}</span><div className="booking-actions"><button className={booking.receiptUrl ? 'receipt-button' : 'receipt-button empty'} onClick={() => booking.receiptUrl && setReceipt(booking)} disabled={!booking.receiptUrl}>{booking.receiptUrl ? 'View receipt' : 'No receipt'}</button>{booking.status === 'Pending' ? <><button className="confirm-button" onClick={() => void updateBookingStatus(booking.id, 'Confirmed')}>Confirm</button><button className="reject-button" onClick={() => void updateBookingStatus(booking.id, 'Blocked')}>Block</button></> : <button className="text-button" onClick={() => void updateBookingStatus(booking.id, 'Pending')}>Set pending</button>}</div></div>)}{visibleBookings.length === 0 && <p className="admin-empty">No bookings match this filter.</p>}</div></div>
      <div className="admin-panel"><div className="admin-panel-heading"><div><p className="eyebrow">STAFF ACTION</p><h2>Book a court</h2></div></div><form className="admin-form" onSubmit={(event) => void addManualBookingToDatabase(event)}><label htmlFor="admin-customer">CUSTOMER NAME</label><input id="admin-customer" value={customer} onChange={(event) => setCustomer(event.target.value)} placeholder="Customer name" /><label htmlFor="admin-sport">SPORT</label><select id="admin-sport" value={sport} onChange={(event) => { const nextSport = event.target.value as Sport; setSport(nextSport); setCourt('Court 01') }}><option>Badminton</option><option>Pickleball</option></select><label htmlFor="admin-court">COURT</label><select id="admin-court" value={court} onChange={(event) => setCourt(event.target.value)}>{courtNamesBySport[sport].map((name) => <option key={name}>{name}</option>)}</select><div className="admin-form-split"><div><label htmlFor="admin-date">DATE</label><input id="admin-date" type="date" value={date} onChange={(event) => setDate(event.target.value)} /></div><div><label htmlFor="admin-time">TIME</label><select id="admin-time" value={time} onChange={(event) => setTime(event.target.value)}><option>08:00 AM</option><option>10:00 AM</option><option>02:00 PM</option><option>06:00 PM</option></select></div></div><button className="primary-button" type="submit">Add confirmed booking <span>→</span></button></form>{notice && <div className="success-note">{notice}</div>}</div>
      <div className="admin-panel"><div className="admin-panel-heading"><div><p className="eyebrow">NOTIFICATIONS</p><h2>Email notifications</h2></div></div><div className="notification-row"><div><strong>New booking requests</strong><small>{userEmail.trim() ? `Sends an email to ${userEmail} for every new booking request.` : 'No email configured in your profile.'}</small></div><button className={bookingNotifications ? 'toggle' : 'toggle blocked'} onClick={() => void toggleBookingNotifications()} aria-pressed={bookingNotifications} aria-label="Receive email for new booking requests"><span /></button></div>{notificationNotice && <div className="success-note" role="status">{notificationNotice}</div>}</div>
    </div>
    {isAdmin && <div className="admin-grid admin-controls"><div className="admin-panel"><div className="admin-panel-heading"><div><p className="eyebrow">PRICING</p><h2>Change rates</h2></div></div><div className="rate-list">{(['Badminton', 'Pickleball'] as Sport[]).map((item) => <label key={item}><span>{item}<small>Per hour</small></span><div className="rate-input"><span>₱</span><input type="number" min="0" value={rates[item]} onChange={(event) => setRates((current) => ({ ...current, [item]: Number(event.target.value) }))} onBlur={() => void saveRates(rates)} /></div></label>)}</div></div><div className="admin-panel"><div className="admin-panel-heading"><div><p className="eyebrow">AVAILABILITY</p><h2>Block a court</h2></div></div><div className="block-list">{(['Badminton', 'Pickleball'] as Sport[]).map((sportName) => <div className="sport-block-group" key={sportName}><strong>{sportName}</strong>{courtOptions.filter((item) => item.sport === sportName).map((item) => <div className="block-row" key={item.key}><div><strong>{item.name}</strong><small>{blockedCourts[item.key] ? 'Not accepting bookings' : 'Open for bookings'}</small></div><button className={blockedCourts[item.key] ? 'toggle blocked' : 'toggle'} onClick={() => void toggleBlockedCourt(item.key)} aria-pressed={blockedCourts[item.key] ?? false}><span /></button></div>)}</div>)}</div></div></div>}
    {receipt && <div className="receipt-modal-backdrop" role="presentation" onClick={() => setReceipt(null)}><div className="receipt-modal" role="dialog" aria-modal="true" aria-labelledby="receipt-title" onClick={(event) => event.stopPropagation()}><div className="receipt-modal-heading"><div><p className="eyebrow">PAYMENT RECEIPT</p><h2 id="receipt-title">{receipt.customer}</h2></div><button className="modal-close" onClick={() => setReceipt(null)} aria-label="Close receipt">×</button></div><p>{receipt.receiptName}</p>{receipt.receiptUrl?.startsWith('data:application/pdf') ? <iframe title="Payment receipt PDF" src={receipt.receiptUrl} /> : <img src={receipt.receiptUrl} alt={`${receipt.customer} payment receipt`} />}</div></div>}
  </section>
}

export default AdminDashboard