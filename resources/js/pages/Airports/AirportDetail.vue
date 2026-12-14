<script setup lang="ts">
import { Head, router, setLayoutProps, usePage } from '@inertiajs/vue3'
import { CloudSun, Fuel, Layers, SlidersHorizontal } from '@lucide/vue'
import {
  onKeyStroke,
  useIntervalFn,
  useLocalStorage,
  useMediaQuery,
  useNow,
} from '@vueuse/core'
import { type Component, computed, ref, watch } from 'vue'

import type {
  AirportInfo,
  FuelAirport,
  Metar,
} from '@/components/airport/airport'
import AirportCard from '@/components/airport/AirportCard.vue'
import FuelPanel from '@/components/airport/FuelPanel.vue'
import WeatherPanel from '@/components/airport/WeatherPanel.vue'
import ContractCard from '@/components/contracts/ContractCard.vue'
import ContractFiltersPanel from '@/components/contracts/ContractFiltersPanel.vue'
import ContractList from '@/components/contracts/ContractList.vue'
import ContractsMap from '@/components/contracts/ContractsMap.vue'
import MapLayersPanel from '@/components/contracts/MapLayersPanel.vue'
import {
  type Contract,
  type ContractFilters,
  type MapAircraft,
  type MapLayers,
  activeFilterCount,
  applyFilters,
  defaultFilters,
  defaultLayers,
} from '@/components/contracts/contract'
import {
  Popover,
  PopoverContent,
  PopoverTrigger,
} from '@/components/ui/popover'
import { generate, take } from '@/routes/contracts'

const props = defineProps<{
  airport: AirportInfo
  aircraft: MapAircraft[]
  contracts: Contract[]
  needsContracts: boolean
  metar?: Metar | null
  fuel: FuelAirport[]
  userContracts: Contract[]
}>()

// The map fills the page under the top bar.
setLayoutProps({ fullBleed: true })

const page = usePage()
const userId = computed(() => page.props.auth.user?.id ?? 0)
const now = useNow({ scheduler: (cb) => useIntervalFn(cb, 60_000) })

// Filters and layers carry across airports and visits.
const filters = useLocalStorage<ContractFilters>(
  'bd-contract-filters',
  { ...defaultFilters },
  { mergeDefaults: true }
)
const layers = useLocalStorage<MapLayers>(
  'bd-contract-layers',
  { ...defaultLayers },
  { mergeDefaults: true }
)
const shown = computed(() => applyFilters(props.contracts, filters.value))

// --- Selection --------------------------------------------------------------

const selectedId = ref<number | null>(null)
const selected = computed(
  () => shown.value.find((c) => c.id === selectedId.value) ?? null
)
// A contract that's taken or filtered out drops the selection.
watch(selected, (c) => {
  if (!c) selectedId.value = null
})

// After Take, the card stays on that contract (now gone from the list) to
// confirm it, or to say why it didn't work.
interface TakeOutcome {
  contract: Contract
  state: 'taken' | 'failed'
  message?: string
}
const outcome = ref<TakeOutcome | null>(null)
const cardContract = computed(() => outcome.value?.contract ?? selected.value)
const canRetry = computed(
  () =>
    outcome.value !== null &&
    props.contracts.some((c) => c.id === outcome.value!.contract.id)
)

function select(id: number | null) {
  outcome.value = null
  selectedId.value = id === selectedId.value ? null : id
}
function selectDestination(airportId: number) {
  outcome.value = null
  selectedId.value =
    shown.value.find((c) => c.arr_airport_id === airportId)?.id ?? null
}
function closeCard() {
  outcome.value = null
  selectedId.value = null
}
// Escape in a toolbar popover only closes the popover.
onKeyStroke('Escape', (event) => {
  if ((event.target as Element | null)?.closest('[role="dialog"]')) return
  closeCard()
})

// --- Server actions ---------------------------------------------------------

// Opening the page doesn't generate contracts (so it can be prefetched);
// ask for them once if this airport is low.
const generating = ref(false)
watch(
  () => props.airport.identifier,
  (icao) => {
    if (!props.needsContracts) return
    generating.value = true
    router.post(
      generate.url(icao),
      {},
      {
        only: ['contracts', 'needsContracts'],
        preserveScroll: true,
        preserveState: true,
        onFinish: () => (generating.value = false),
      }
    )
  },
  { immediate: true }
)

// Taking almost always works: confirm at once and drop it from the list.
// If the request fails, Inertia puts it back and the card says so; if
// another pilot got there first, the server's flash error explains.
function takeContract(id: number) {
  const contract = cardContract.value
  if (!contract) return
  outcome.value = { contract, state: 'taken' }
  selectedId.value = null
  const failed = (message: string) => {
    outcome.value = { contract, state: 'failed', message }
  }
  router.post(
    take.url(id),
    {},
    {
      only: ['contracts', 'userContracts', 'flash'],
      preserveScroll: true,
      preserveState: true,
      optimistic: (current) => ({
        contracts: (current.contracts as Contract[]).filter((c) => c.id !== id),
      }),
      onSuccess: (page) => {
        const error = page.props.flash?.error
        if (error) failed(error)
      },
      onHttpException: () => failed("Couldn't take this contract. Try again."),
      onNetworkError: () => failed("Couldn't reach Bush Divers. Try again."),
    }
  )
}

// --- Map toolbar ------------------------------------------------------------

type Tool = 'weather' | 'fuel' | 'filters' | 'layers'
const openTool = ref<Tool | null>(null)
// Labels show from 1440px wide; below that, icons with tooltips.
const tools: { id: Tool; label: string; title: string; icon: Component }[] = [
  { id: 'weather', label: 'Weather', title: 'Weather', icon: CloudSun },
  { id: 'fuel', label: 'Fuel', title: 'Nearby fuel', icon: Fuel },
  {
    id: 'filters',
    label: 'Filters',
    title: 'Filters',
    icon: SlidersHorizontal,
  },
  { id: 'layers', label: 'Layers', title: 'Map layers', icon: Layers },
]
const filterCount = computed(() => activeFilterCount(filters.value))

// --- Layout -----------------------------------------------------------------

// Fit views into the part of the map the panels don't cover.
const wide = useMediaQuery('(min-width: 768px)')
const padding = computed(() =>
  wide.value
    ? { top: 0, right: 352, bottom: 44, left: 376 }
    : { top: 0, right: 0, bottom: window.innerHeight * 0.45, left: 0 }
)

// Swatches: a short line, or a dot for points and aircraft.
const lineSwatch = 'h-0.5 w-4 rounded'
const dotSwatch = 'size-2.5 rounded-full'
const key = computed(() => {
  const l = layers.value
  return [
    {
      label: 'Contract',
      swatch: 'w-4 border-t-2 border-dashed border-chart-ink',
      on: true,
    },
    { label: 'Picked', swatch: `${lineSwatch} bg-primary`, on: true },
    { label: 'Fleet', swatch: `${dotSwatch} bg-info`, on: l.fleet },
    { label: 'Mine', swatch: `${dotSwatch} bg-primary`, on: l.myAircraft },
    { label: 'Rental', swatch: `${dotSwatch} bg-warn`, on: l.myAircraft },
    {
      label: 'My contracts',
      swatch: `${lineSwatch} bg-info`,
      on: l.myContracts,
    },
    {
      label: 'Shared',
      swatch: `${lineSwatch} bg-chart-ink`,
      on: l.sharedContracts,
    },
    {
      label: 'Fuel',
      swatch: `${dotSwatch} border-2 border-good`,
      on: openTool.value === 'fuel',
    },
  ].filter((item) => item.on)
})
</script>

<template>
  <Head :title="`Find contracts · ${airport.identifier}`" />

  <div class="absolute inset-0 bg-chart-bg">
    <ContractsMap
      :airport="airport"
      :contracts="shown"
      :selected="cardContract"
      :max-distance="filters.maxDistance"
      :layers="layers"
      :aircraft="aircraft"
      :user-contracts="userContracts"
      :user-id="userId"
      :fuel="openTool === 'fuel' ? fuel : null"
      :padding="padding"
      @select="select"
      @select-destination="selectDestination"
    />
  </div>

  <!-- Map tools: top centre, between the panels. -->
  <div
    class="pointer-events-none absolute inset-x-3 top-4 flex justify-center md:right-[352px] md:left-[376px]"
  >
    <div
      class="pointer-events-auto flex gap-0.5 rounded-xl border bg-card p-1 shadow-card"
      role="toolbar"
      aria-label="Map tools"
    >
      <Popover
        v-for="tool in tools"
        :key="tool.id"
        :open="openTool === tool.id"
        @update:open="(open) => (openTool = open ? tool.id : null)"
      >
        <PopoverTrigger as-child>
          <button
            type="button"
            :aria-label="tool.label"
            :title="tool.title"
            :class="[
              'flex h-8 cursor-pointer items-center gap-1.5 rounded-lg px-2 text-sm font-medium outline-none focus-visible:ring-3 focus-visible:ring-ring/50',
              openTool === tool.id
                ? 'bg-primary-soft text-primary-text'
                : 'text-foreground-2 hover:bg-sunken',
            ]"
          >
            <component :is="tool.icon" class="size-4" aria-hidden="true" />
            <span class="hidden min-[1440px]:inline">{{ tool.label }}</span>
            <span
              v-if="tool.id === 'filters' && filterCount > 0"
              class="grid size-4 place-items-center rounded-full bg-primary font-mono text-[10px] font-bold text-primary-foreground"
              aria-hidden="true"
            >
              {{ filterCount }}
            </span>
          </button>
        </PopoverTrigger>
        <PopoverContent
          side="bottom"
          align="center"
          :side-offset="8"
          class="max-h-[70vh] w-80 overflow-y-auto rounded-2xl shadow-card"
        >
          <WeatherPanel
            v-if="tool.id === 'weather'"
            :metar="metar"
            :icao="airport.identifier"
          />
          <FuelPanel
            v-else-if="tool.id === 'fuel'"
            :airport="airport"
            :fuel="fuel"
          />
          <ContractFiltersPanel
            v-else-if="tool.id === 'filters'"
            v-model="filters"
          />
          <MapLayersPanel v-else v-model="layers" />
        </PopoverContent>
      </Popover>
    </div>
  </div>

  <!-- Contracts: top left on wider screens, a bottom sheet on phones. -->
  <div
    class="absolute inset-x-3 bottom-3 flex max-h-[45%] flex-col overflow-hidden rounded-2xl border bg-card shadow-card md:inset-x-auto md:top-4 md:bottom-auto md:left-4 md:max-h-[calc(100%-2rem)] md:w-[360px]"
  >
    <div v-if="cardContract && !wide" class="overflow-y-auto">
      <ContractCard
        :contract="cardContract"
        :now="now"
        :state="outcome?.state"
        :message="outcome?.message"
        :can-retry="canRetry"
        @close="closeCard"
        @take="takeContract"
      />
    </div>
    <ContractList
      v-else
      v-model:filters="filters"
      :airport="airport"
      :total="contracts.length"
      :contracts="shown"
      :selected-id="selectedId"
      :generating="generating && contracts.length === 0"
      :now="now"
      @select="select"
      @reset-filters="filters = { ...defaultFilters }"
    />
  </div>

  <!-- The airport, or the picked contract: top right, left of the zoom. -->
  <div
    v-if="wide"
    class="absolute top-4 right-14 max-h-[calc(100%-5rem)] w-[300px] overflow-y-auto rounded-2xl border bg-card shadow-card"
  >
    <ContractCard
      v-if="cardContract"
      :key="cardContract.id"
      :contract="cardContract"
      :now="now"
      :state="outcome?.state"
      :message="outcome?.message"
      :can-retry="canRetry"
      @close="closeCard"
      @take="takeContract"
    />
    <AirportCard v-else :airport="airport" :metar="metar" />
  </div>

  <!-- Key -->
  <ul
    class="absolute bottom-4 left-1/2 hidden -translate-x-1/2 items-center gap-4 rounded-full border bg-card px-4 py-1.5 text-xs text-foreground-2 shadow-card lg:flex"
    aria-label="Map key"
  >
    <li v-for="item in key" :key="item.label" class="flex items-center gap-1.5">
      <span :class="['inline-block', item.swatch]" aria-hidden="true" />
      {{ item.label }}
    </li>
  </ul>
</template>
