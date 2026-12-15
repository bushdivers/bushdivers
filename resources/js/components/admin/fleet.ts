/** Types for the admin Aircraft page (`ShowFleetListController`). */
import type { CompanyAircraft } from '@/components/hq/hq'

export type FleetTab = 'fleet' | 'types' | 'manufacturers'

export type AdminCompanyAircraft = Pick<
  CompanyAircraft,
  | 'id'
  | 'registration'
  | 'name'
  | 'hub'
  | 'location'
  | 'status'
  | 'maintenanceReason'
  | 'flight'
  | 'airframeMins'
  | 'condition'
> & {
  /** What the company would get for it now. */
  salePrice: number
}

export interface AdminAircraftType {
  id: number
  type: string
  name: string
  manufacturer: string | null
  category: string
  seats: number | null
  payload: number | null
  newPrice: number | null
  companyFleet: boolean
  rental: boolean
  soldNew: boolean
  companyAircraft: number
  variants: number
}

export interface AdminManufacturer {
  id: number
  name: string
  logoUrl: string | null
  types: number
}

/** A variant of an aircraft type (`DescribeFleetForEdit::variant`). */
export interface AdminVariant {
  id: number
  name: string
  isDefault: boolean
  pax: number
  cargo: number
  fuel: number
  range: number
  mtow: number
  zfw: number
  extraPrice: number
  /** Simulator codes, e.g. "fs20", "fs24". */
  sims: string[]
}

export interface AdminLivery {
  id: number
  name: string | null
  author: string | null
  url: string
  /** Bytes, for uploaded files; null for links. */
  size: number | null
  sims: string[]
}

export interface AdminFleetImage {
  url: string | null
  credit: string | null
}

/** An aircraft type as its edit page has it (`DescribeFleetForEdit::fleet`). */
export interface AdminFleet {
  id: number
  type: string
  name: string
  manufacturer: string | null
  manufacturerId: number | null
  aircraftType: number
  hasFloats: boolean
  powerplants: string | null
  engines: number
  fuelType: number
  tboHours: number
  ceiling: number
  cruise: number
  size: string
  companyFleet: boolean
  isRental: boolean
  rentalCost: number
  rentalNeedsLargeAirport: boolean
  hq: string | null
  canPurchaseNew: boolean
  newPrice: number | null
  usedLowPrice: number | null
  usedHighPrice: number | null
  image: AdminFleetImage
  showroomImage: AdminFleetImage
  variants: AdminVariant[]
  liveries: AdminLivery[]
}

export const simLabels: Record<string, string> = {
  fs20: 'MSFS 2020',
  fs24: 'MSFS 2024',
}

/** "2.4 MB" from bytes. */
export function fileSize(bytes: number): string {
  if (bytes < 1024 * 1024) return `${Math.max(1, Math.round(bytes / 1024))} KB`
  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`
}
