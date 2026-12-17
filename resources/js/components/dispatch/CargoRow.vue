<script setup lang="ts">
import { router, useHttp, usePage } from '@inertiajs/vue3'
import { Ellipsis } from '@lucide/vue'
import { computed, ref } from 'vue'
import { toast } from 'vue-sonner'

import AirportLink from '@/components/airport/AirportLink.vue'
import {
  contractTitle,
  isPassenger,
  loadText,
} from '@/components/contracts/contract'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { Slider } from '@/components/ui/slider'
import { count, money, nm, timeLeft } from '@/lib/format'
import { release, share, split } from '@/routes/contracts'

import {
  type DispatchContract,
  type Fit,
  type Variant,
  splitStart,
} from './dispatch'

/**
 * One contract waiting here: tick it to load it. Its menu splits it (also
 * offered when it's too heavy to carry whole), shares it, or gives it back.
 */
const props = defineProps<{
  contract: DispatchContract
  /** Null until an aircraft is picked. */
  fit: Fit | null
  /** The picked aircraft's variant, so a split can start at what fits. */
  variant: Variant | null
  destination: string
  disabled: boolean
  now: Date
}>()
const checked = defineModel<boolean>('checked', { required: true })

const page = usePage()
const userId = computed(() => page.props.auth.user?.id ?? 0)
const c = computed(() => props.contract)
const id = computed(() => `cargo-${c.value.id}`)

const hoursLeft = computed(
  () => (Date.parse(c.value.expires_at) - props.now.getTime()) / 3_600_000
)
const unloadsEarly = computed(
  () =>
    checked.value &&
    props.destination !== '' &&
    c.value.arr_airport.identifier !== props.destination
)
const tags = computed(() =>
  [
    c.value.is_shared && 'Shared',
    c.value.community_job_contract?.community_job && 'Community',
    c.value.is_custom && 'Custom',
    c.value.is_fuel && 'Fuel',
  ].filter(Boolean)
)
// Only the pilot's own contracts can be shared or given back.
const isMine = computed(
  () => !c.value.is_shared && c.value.user_id === userId.value
)

// --- Server actions ------------------------------------------------------------

// Share and give back answer with a flash message, like Take does.
function post(route: typeof share | typeof release) {
  if (checked.value) checked.value = false
  router.post(
    route(c.value.id),
    {},
    { preserveScroll: true, preserveState: true }
  )
}

// Split answers with JSON, so it goes over useHttp.
const request = useHttp<Record<string, string | number>>({})

async function send(url: string, data: Record<string, string | number>) {
  if (checked.value) checked.value = false
  try {
    request.transform(() => data)
    await request.post(url)
    router.reload({ only: ['cargo'] })
    return true
  } catch (error) {
    toast.error(messageOf(error) ?? 'That didn’t work. Try again.')
    return false
  }
}

/** The server's `{ message }` from a failed request, if it sent one. */
function messageOf(error: unknown): string | undefined {
  const data = (error as { response?: { data?: string } }).response?.data
  try {
    return data ? (JSON.parse(data) as { message?: string }).message : undefined
  } catch {
    return undefined
  }
}

// Split: keep `qty` in this contract and put the rest in a new one.
const step = computed(() => Math.max(1, c.value.min_cargo_split ?? 1))
const total = computed(() => Number(c.value.cargo_qty))
const canSplit = computed(() => total.value >= step.value * 2)
const splitting = ref(false)
const qty = ref([0])
function openSplit() {
  qty.value = [splitStart(c.value, props.variant)]
  splitting.value = true
}
async function doSplit() {
  if (await send(split.url(), { id: c.value.id, qty: qty.value[0] ?? 0 })) {
    splitting.value = false
  }
}
const unit = computed(() => (isPassenger(c.value) ? 'pax' : 'lb'))
</script>

<template>
  <li
    :class="[
      'px-4 py-3 transition-colors',
      checked ? 'bg-primary-soft' : '',
      disabled && !checked ? 'opacity-60' : '',
    ]"
  >
    <!-- Phones: fit and pay go under the details, the menu stays top right. -->
    <div
      class="grid grid-cols-[auto_minmax(0,1fr)_auto] items-start gap-x-3 sm:flex"
    >
      <Checkbox
        :id="id"
        v-model="checked"
        :disabled="disabled || (fit === 'tooHeavy' && !checked)"
        class="mt-0.5 size-5"
        :aria-describedby="`${id}-detail`"
      />
      <div class="min-w-0 sm:flex-1">
        <label :for="id" class="block cursor-pointer text-sm font-semibold">
          {{ contractTitle(c) }}
        </label>
        <p
          :id="`${id}-detail`"
          class="mt-0.5 font-mono text-xs text-muted-foreground"
        >
          <span class="whitespace-nowrap"
            >→ <AirportLink :airport="c.arr_airport"
          /></span>
          · <span class="whitespace-nowrap">{{ nm(c.distance) }}</span> ·
          <span class="whitespace-nowrap">{{ loadText(c) }}</span> ·
          <span
            :class="[
              'whitespace-nowrap',
              hoursLeft < 24 ? 'font-semibold text-warn' : '',
            ]"
          >
            {{ timeLeft(c.expires_at, now) }}
          </span>
          <template v-if="unloadsEarly">
            <br /><span class="font-sans text-foreground-2">
              Unloaded at {{ destination }}, to go on later
            </span>
          </template>
        </p>
        <p v-if="tags.length" class="mt-1 flex flex-wrap gap-1">
          <Badge
            v-for="tag in tags"
            :key="String(tag)"
            variant="outline"
            class="h-5 text-[11px] font-medium text-muted-foreground"
          >
            {{ tag }}
          </Badge>
        </p>
      </div>

      <div
        class="col-start-2 row-start-2 mt-2 flex shrink-0 items-center gap-2 sm:mt-0 sm:h-8"
      >
        <Badge
          v-if="fit === 'fits'"
          class="border-transparent bg-good-soft text-good"
        >
          Fits
        </Badge>
        <Badge
          v-else-if="fit === 'noRoom'"
          class="border-transparent bg-warn-soft text-warn"
        >
          No room
        </Badge>
        <button
          v-else-if="fit === 'tooHeavy' && canSplit"
          type="button"
          class="rounded-full bg-danger-soft px-2 py-0.5 text-xs font-medium whitespace-nowrap text-danger hover:underline"
          @click="openSplit"
        >
          Too heavy · Split
        </button>
        <Badge
          v-else-if="fit === 'tooHeavy'"
          class="border-transparent bg-danger-soft text-danger"
        >
          Too heavy
        </Badge>

        <span
          class="font-mono text-base font-semibold text-good sm:w-20 sm:text-right"
        >
          {{ money(c.contract_value) }}
        </span>
      </div>

      <div class="col-start-3 row-start-1 -mt-1.5 sm:mt-0 sm:-ml-1">
        <DropdownMenu>
          <DropdownMenuTrigger as-child>
            <Button
              variant="ghost"
              size="icon-sm"
              :aria-label="`More for ${contractTitle(c)}`"
            >
              <Ellipsis />
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end">
            <DropdownMenuItem :disabled="!canSplit" @select="openSplit">
              Split…
            </DropdownMenuItem>
            <DropdownMenuItem v-if="isMine" @select="post(share)">
              Share with other pilots
            </DropdownMenuItem>
            <DropdownMenuItem v-if="isMine" @select="post(release)">
              Remove from my contracts
            </DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>
      </div>
    </div>

    <!-- Split -->
    <form
      v-if="splitting"
      class="mt-3 ml-8 space-y-3 rounded-xl border bg-surface p-3"
      @submit.prevent="doSplit"
    >
      <p class="text-sm">
        Keep
        <span class="font-mono font-semibold"
          >{{ count(qty[0]) }} {{ unit }}</span
        >
        here, and put
        <span class="font-mono font-semibold"
          >{{ count(total - (qty[0] ?? 0)) }} {{ unit }}</span
        >
        in a new contract. The pay is split the same way.
      </p>
      <Slider
        v-model="qty"
        :min="step"
        :max="total - step"
        :step="step"
        label="Amount to keep"
        :value-text="`${count(qty[0])} ${unit}`"
      />
      <div class="flex justify-end gap-2">
        <Button
          type="button"
          variant="outline"
          size="sm"
          @click="splitting = false"
        >
          Cancel
        </Button>
        <Button
          type="submit"
          variant="secondary"
          size="sm"
          :disabled="request.processing"
        >
          Split contract
        </Button>
      </div>
    </form>
  </li>
</template>
