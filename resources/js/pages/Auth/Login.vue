<script setup lang="ts">
import { login } from '@/routes'
import { index as passwordRequestPage } from '@/routes/password/request'
import { index as registerPage } from '@/routes/register'
import { Head, Link, useForm } from '@inertiajs/vue3'

import FormField from '@/components/forms/FormField.vue'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import AuthLayout from '@/layouts/AuthLayout.vue'

// No app shell: this page wraps itself in AuthLayout.
defineOptions({ layout: [] })

const form = useForm({ email: '', password: '', remember: false })

function submit() {
  form.submit(login(), { onFinish: () => form.reset('password') })
}
</script>

<template>
  <Head title="Sign in" />
  <AuthLayout title="Sign in" description="Welcome back, Captain.">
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
          autocomplete="current-password"
          required
          :aria-invalid="field.invalid"
          :aria-describedby="field.describedby"
        />
      </FormField>

      <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-2">
          <Checkbox id="remember" v-model="form.remember" />
          <Label for="remember" class="font-normal">Remember me</Label>
        </div>
        <Link
          :href="passwordRequestPage()"
          class="text-sm font-medium text-primary-text underline-offset-4 hover:underline"
        >
          Forgot password?
        </Link>
      </div>

      <Button
        type="submit"
        size="lg"
        class="w-full"
        :disabled="form.processing"
      >
        Sign in
      </Button>
    </form>

    <template #footer>
      <p>
        New to Bush Divers?
        <Link
          :href="registerPage()"
          class="font-semibold text-primary-text underline-offset-4 hover:underline"
        >
          Create an account
        </Link>
      </p>
    </template>
  </AuthLayout>
</template>
