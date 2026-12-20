<script setup lang="ts">
import { privacy, register } from '@/routes'
import { index as loginPage } from '@/routes/login'
import { Head, Link, useForm } from '@inertiajs/vue3'

import FormField from '@/components/forms/FormField.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import AuthLayout from '@/layouts/AuthLayout.vue'

// No app shell: this page wraps itself in AuthLayout.
defineOptions({ layout: [] })

const form = useForm({ name: '', email: '', password: '' })

function submit() {
  form.submit(register(), { onFinish: () => form.reset('password') })
}
</script>

<template>
  <Head title="Create an account" />
  <AuthLayout
    title="Create an account"
    description="Join the community and start flying contracts."
  >
    <form class="space-y-5" novalidate @submit.prevent="submit">
      <FormField
        id="name"
        v-slot="field"
        label="Name"
        :error="form.errors.name"
      >
        <Input
          :id="field.id"
          v-model="form.name"
          autocomplete="name"
          required
          autofocus
          :aria-invalid="field.invalid"
          :aria-describedby="field.describedby"
        />
      </FormField>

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
          :aria-invalid="field.invalid"
          :aria-describedby="field.describedby"
        />
      </FormField>

      <FormField
        id="password"
        v-slot="field"
        label="Password"
        :error="form.errors.password"
      >
        <Input
          :id="field.id"
          v-model="form.password"
          type="password"
          autocomplete="new-password"
          required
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
        Create account
      </Button>

      <p class="text-sm text-muted-foreground">
        By creating an account you agree to our
        <Link
          :href="privacy()"
          class="font-medium text-primary-text underline-offset-4 hover:underline"
        >
          privacy policy</Link
        >.
      </p>
    </form>

    <template #footer>
      <p>
        Already flying with us?
        <Link
          :href="loginPage()"
          class="font-semibold text-primary-text underline-offset-4 hover:underline"
        >
          Sign in
        </Link>
      </p>
    </template>
  </AuthLayout>
</template>
