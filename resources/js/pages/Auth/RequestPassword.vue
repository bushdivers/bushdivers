<script setup lang="ts">
import { index as loginPage } from '@/routes/login'
import password from '@/routes/password'
import { Head, Link, useForm } from '@inertiajs/vue3'

import FormField from '@/components/forms/FormField.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import AuthLayout from '@/layouts/AuthLayout.vue'

// No app shell: this page wraps itself in AuthLayout.
defineOptions({ layout: [] })

const form = useForm({ email: '' })

function submit() {
  form.submit(password.request())
}
</script>

<template>
  <Head title="Reset your password" />
  <AuthLayout
    title="Reset your password"
    description="We'll email you a link to choose a new one."
  >
    <form class="space-y-5" novalidate @submit.prevent="submit">
      <FormField
        id="email"
        v-slot="field"
        label="Email"
        :error="form.errors.email"
      >
        <Input
          :id="field.id"
          v-model="form.email"
          type="email"
          autocomplete="email"
          required
          autofocus
          :aria-invalid="field.invalid"
          :aria-describedby="field.describedby"
        />
      </FormField>

      <Button
        type="submit"
        size="lg"
        class="w-full"
        :disabled="form.processing"
      >
        Send reset link
      </Button>
    </form>

    <template #footer>
      <p>
        Remembered it?
        <Link
          :href="loginPage()"
          class="font-semibold text-primary-text underline-offset-4 hover:underline"
        >
          Back to sign in
        </Link>
      </p>
    </template>
  </AuthLayout>
</template>
