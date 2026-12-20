<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { computed, watch } from 'vue'

import FormField from '@/components/forms/FormField.vue'
import {
  AlertDialog,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from '@/components/ui/alert-dialog'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { cents, money, percent } from '@/lib/format'
import { apply } from '@/routes/loans'

import type { LoanTerms } from './finances'

/**
 * Borrow money or make a repayment. The server checks the amount (limit,
 * what's owed, the balance) and its error shows under the field; the
 * dialog closes once it's done.
 */
const props = defineProps<{
  mode: 'borrow' | 'repay'
  terms: LoanTerms
  /** Borrow: what can be borrowed. Repay: the most that can be repaid now. */
  max: number
  /** Repay: what is due at the next payment date. */
  due?: number
}>()

const open = defineModel<boolean>('open', { required: true })

const form = useForm({ loanAmount: '', transaction: props.mode })

watch(open, (isOpen) => {
  if (isOpen) {
    form.reset()
    form.clearErrors()
    form.transaction = props.mode
  }
})

const borrowing = computed(() => props.mode === 'borrow')
const hint = computed(() =>
  borrowing.value
    ? `Up to ${cents(props.max)}, at ${percent(props.terms.apr, 1)} APR, repaid over ${props.terms.termMonths} months.`
    : `Up to ${cents(props.max)}, from your balance. No fee for paying early.`
)

function submit() {
  form.post(apply.url(), {
    preserveScroll: true,
    onSuccess: () => {
      open.value = false
    },
  })
}

function fill(amount: number) {
  form.loanAmount = amount.toFixed(2)
  form.clearErrors('loanAmount')
}
</script>

<template>
  <AlertDialog v-model:open="open">
    <AlertDialogContent>
      <form class="grid gap-4" @submit.prevent="submit">
        <AlertDialogHeader>
          <AlertDialogTitle>{{
            borrowing ? 'Borrow money' : 'Make a payment'
          }}</AlertDialogTitle>
          <AlertDialogDescription>
            {{
              borrowing
                ? 'It is paid into your balance now. Your monthly payment is worked out again from what you owe.'
                : 'It is taken from your balance and counts towards this month’s payment.'
            }}
          </AlertDialogDescription>
        </AlertDialogHeader>

        <FormField
          id="loan-amount"
          label="Amount"
          :hint="hint"
          :error="form.errors.loanAmount"
        >
          <template #default="field">
            <div class="relative">
              <span
                class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 font-mono text-muted-foreground"
                aria-hidden="true"
                >$</span
              >
              <Input
                :id="field.id"
                v-model="form.loanAmount"
                inputmode="decimal"
                autocomplete="off"
                class="pl-7 font-mono"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
                @input="form.clearErrors('loanAmount')"
              />
            </div>
          </template>
        </FormField>

        <div v-if="!borrowing" class="flex flex-wrap gap-2">
          <Button
            v-if="due && due > 0 && due <= max"
            type="button"
            variant="outline"
            size="sm"
            @click="fill(due)"
          >
            What’s due · {{ money(due) }}
          </Button>
          <Button type="button" variant="outline" size="sm" @click="fill(max)">
            Most I can · {{ money(max) }}
          </Button>
        </div>

        <AlertDialogFooter>
          <AlertDialogCancel type="button">Cancel</AlertDialogCancel>
          <Button type="submit" :disabled="form.processing">
            {{ borrowing ? 'Borrow' : 'Pay' }}
          </Button>
        </AlertDialogFooter>
      </form>
    </AlertDialogContent>
  </AlertDialog>
</template>
