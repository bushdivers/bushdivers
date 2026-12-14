import { router } from '@inertiajs/react'
import React, { useEffect, useState } from 'react'

import AirportMap from '../../components/airport/AirportMap'
import AppLayout from '../../components/layout/AppLayout'

const AirportDetail = ({
  airport,
  aircraft,
  contracts,
  metar,
  fuel,
  userContracts,
  needsContracts,
}) => {
  const [currentMapStyle] = useState('')

  // Opening the page doesn't generate contracts; ask for them here.
  useEffect(() => {
    if (needsContracts) {
      router.post(
        `/airports/${airport.identifier}/contracts`,
        {},
        { preserveScroll: true, preserveState: true, only: ['contracts', 'needsContracts'] }
      )
    }
  }, [airport.identifier])

  return (
    <div className="relative">
      <AirportMap
        airport={airport}
        metar={metar}
        aircraft={aircraft}
        contracts={contracts}
        size="full"
        updatedMapStyle={currentMapStyle}
        fuel={fuel}
        userContracts={userContracts}
      />
    </div>
  )
}

AirportDetail.layout = (page) => (
  <AppLayout
    children={page}
    title="Airport Details"
    heading="Airport Details"
    isFullSize
  />
)

export default AirportDetail
