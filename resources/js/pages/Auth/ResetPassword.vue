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

const props = defineProps<{ token: string | null; email: string | null }>()

const form = useForm({
  token: props.token ?? '',
  email: props.email ?? '',
  password: '',
})

function submit() {
  form.submit(password.reset(), { onFinish: () => form.reset('password') })
}
</script>

<template>
  <Head title="Choose a new password" />
  <AuthLayout
    title="Choose a new password"
    :description="email ? `For ${email}.` : undefined"
  >
    <form class="space-y-5" novalidate @submit.prevent="submit">
      <FormField
        id="password"
        v-slot="field"
        label="New password"
        :error="form.errors.password"
      >
        <Input
          :id="field.id"
          v-model="form.password"
          type="password"
          autocomplete="new-password"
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
        Save password
      </Button>
    </form>

    <template #footer>
      <p>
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
