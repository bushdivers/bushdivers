<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import { toast } from 'vue-sonner'

import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Switch } from '@/components/ui/switch'
import { cents, dayMonth, money } from '@/lib/format'
import { autoPay } from '@/routes/loans'

import { type Credit, type Loan, type LoanTerms, repaidShare } from './finances'
import LoanDialog from './LoanDialog.vue'

/**
 * The pilot's loan: what's owed, how far it's repaid, the next payment and
 * auto-pay, with Make a payment and Borrow more. Without a loan it offers
 * to borrow.
 */
const props = defineProps<{
  loan: Loan | null
  credit: Credit
  terms: LoanTerms
  balance: number
}>()

const dialogMode = ref<'borrow' | 'repay'>('repay')
const dialogOpen = ref(false)
function openDialog(mode: 'borrow' | 'repay') {
  dialogMode.value = mode
  dialogOpen.value = true
}

const behind = computed(() => (props.loan?.arrears ?? 0) > 0)
const repaid = computed(() => (props.loan ? repaidShare(props.loan) : 0))
const maxRepay = computed(() =>
  props.loan ? Math.max(0, Math.min(props.loan.owed, props.balance)) : 0
)
const apr = computed(() => `${(props.terms.apr * 100).toFixed(1)}% APR`)
const paidOffBy = computed(() =>
  props.loan?.paidOffBy
    ? new Date(props.loan.paidOffBy).toLocaleString('en-GB', {
        month: 'short',
        year: 'numeric',
        timeZone: 'UTC',
      })
    : null
)

// Optimistic: auto-pay flips at once and flips back if the server refuses.
function setAutoPay(on: boolean) {
  router.patch(
    autoPay.url(),
    { autoPay: on },
    {
      preserveScroll: true,
      only: ['loan', 'comingUp'],
      optimistic: (current) => ({
        loan: { ...(current.loan as Loan), autoPay: on },
      }),
      onHttpException: () => {
        toast.error('Couldn’t change auto-pay. Try again.')
      },
      onNetworkError: () => {
        toast.error('Couldn’t reach Bush Divers. Try again.')
      },
    }
  )
}

const row = 'flex items-baseline justify-between gap-4 py-2 text-sm'
</script>

<template>
  <section
    class="rounded-2xl border bg-card p-4 shadow-card"
    aria-labelledby="loan-title"
  >
    <div class="flex items-center justify-between gap-2">
      <h2
        id="loan-title"
        class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
      >
        Business loan
      </h2>
      <Badge
        v-if="loan"
        :class="[
          'border-transparent',
          behind ? 'bg-danger-soft text-danger' : 'bg-good-soft text-good',
        ]"
      >
        {{ behind ? 'Behind' : 'On track' }}
      </Badge>
    </div>

    <template v-if="loan">
      <p class="mt-2 flex items-baseline gap-2">
        <span class="font-mono text-2xl font-semibold">{{
          money(loan.owed)
        }}</span>
        <span class="text-sm text-muted-foreground"
          >left of {{ money(loan.borrowed) }}</span
        >
      </p>
      <div
        class="mt-2 h-1.5 overflow-hidden rounded-full bg-sunken"
        role="img"
        :aria-label="`${Math.round(repaid * 100)}% repaid`"
      >
        <div
          class="h-full rounded-full bg-good"
          :style="{ width: `${repaid * 100}%` }"
        />
      </div>
      <p class="mt-1.5 text-xs text-muted-foreground">
        {{ Math.round(repaid * 100) }}% repaid<template v-if="paidOffBy">
          · paid off by {{ paidOffBy }} at this rate</template
        >
      </p>

      <p
        v-if="behind"
        class="mt-3 rounded-lg bg-danger-soft px-3 py-2 text-sm text-danger"
      >
        {{ cents(loan.arrears) }} in missed payments. Pay it to catch up; you
        can’t borrow more until you do.
      </p>

      <dl class="mt-3 divide-y border-t">
        <div :class="row">
          <dt class="text-muted-foreground">Interest rate</dt>
          <dd class="font-mono">{{ apr }}</dd>
        </div>
        <div :class="row">
          <dt class="text-muted-foreground">Next payment</dt>
          <dd class="font-mono">
            {{ cents(loan.dueAtNextPayment) }} ·
            {{ dayMonth(loan.nextPaymentAt) }}
          </dd>
        </div>
        <div :class="row">
          <dt class="text-muted-foreground">Interest so far</dt>
          <dd class="font-mono">{{ cents(loan.interestSoFar) }}</dd>
        </div>
      </dl>

      <div
        class="mt-2 flex items-center justify-between gap-4 rounded-xl border bg-surface-2 px-3 py-2.5"
      >
        <div>
          <label for="auto-pay" class="text-sm font-semibold">Auto-pay</label>
          <p class="text-xs text-muted-foreground">
            Taken from your balance on the 1st. Without it, a missed payment
            adds a {{ money(terms.lateFee) }} fee.
          </p>
        </div>
        <Switch
          id="auto-pay"
          :model-value="loan.autoPay"
          @update:model-value="setAutoPay"
        />
      </div>

      <div class="mt-4 grid grid-cols-2 gap-2">
        <Button :disabled="maxRepay <= 0" @click="openDialog('repay')"
          >Make a payment</Button
        >
        <Button
          variant="outline"
          :disabled="behind || credit.available < 1"
          @click="openDialog('borrow')"
          >Borrow more</Button
        >
      </div>
    </template>

    <template v-else>
      <p class="mt-2 text-sm text-foreground-2">
        No loan. Borrow up to
        <span class="font-mono font-semibold text-foreground">{{
          money(credit.available)
        }}</span>
        at {{ apr }}, repaid monthly over {{ terms.termMonths }} months.
      </p>
      <Button
        class="mt-4 w-full"
        :disabled="credit.available < 1"
        @click="openDialog('borrow')"
        >Borrow money</Button
      >
    </template>

    <LoanDialog
      v-model:open="dialogOpen"
      :mode="dialogMode"
      :terms="terms"
      :max="dialogMode === 'borrow' ? credit.available : maxRepay"
      :due="loan?.dueAtNextPayment"
    />
  </section>
</template>
