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
