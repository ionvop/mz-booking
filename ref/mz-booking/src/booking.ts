import badmintonCourtImage from './assets/Badminton Court.jpg'
import pickleballCourtImage from './assets/Pickleball Court.jpg'

export type CourtType = 'Badminton' | 'Pickleball'

export const courts = {
  Badminton: {
    name: 'Court 01',
    accent: 'orange',
    description: 'Premium indoor court',
    icon: '🏸',
    image: badmintonCourtImage,
  },
  Pickleball: {
    name: 'Court 01',
    accent: 'blue',
    description: 'Tournament-ready court',
    icon: '◉',
    image: pickleballCourtImage,
  },
} as const

export const times = ['08:00 AM', '09:00 AM', '10:00 AM', '11:00 AM', '12:00 PM', '01:00 PM', '02:00 PM', '03:00 PM', '04:00 PM', '05:00 PM', '06:00 PM', '07:00 PM', '08:00 PM', '09:00 PM', '10:00 PM', '11:00 PM']

export const courtNamesBySport: Record<CourtType, string[]> = {
  Badminton: ['Court 01', 'Court 02', 'Court 03', 'Court 04'],
  Pickleball: ['Court 01', 'Court 02'],
}

export const courtTypeLabel = 'Indoor'

export const slotKey = (court: string, time: string) => `${court}|${time}`

export const parseSlot = (key: string): { court: string; time: string } => {
  const separator = key.indexOf('|')
  return { court: key.slice(0, separator), time: key.slice(separator + 1) }
}

export const formatCourtLabel = (name: string) => name.replace(/^Court 0?(\d+)$/, 'Court $1')

export const formatTimeLabel = (time: string) => time.replace(/^0/, '')
