<script setup lang="ts">
import { Check, Copy, Eye, EyeOff } from '@lucide/vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { useClipboard } from '@vueuse/core'
import { ref } from 'vue'

import FormField from '@/components/forms/FormField.vue'
import ProfileHeader from '@/components/profile/ProfileHeader.vue'
import { displayName } from '@/components/profile/profile'
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
  AlertDialogTrigger,
} from '@/components/ui/alert-dialog'
import { Button, buttonVariants } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import { Switch } from '@/components/ui/switch'
import { show } from '@/routes/pilots'
import { reset, update } from '@/routes/profile'

/**
 * The pilot's profile and settings. The header above the form previews the
 * public profile as they type.
 */
const props = defineProps<{
  profile: {
    id: number
    pilotId: string
    name: string
    email: string
    bio: string
    country: string
    /** A SimType value, or '' when not set. */
    simulator: string
    discord_username: string
    msfs_username: string
    volanta_username: string
    profile_public: boolean
    allow_thirdparty_airport: boolean
    allow_thirdparty_hub: boolean
  }
  rank: string | null
  location: string | null
  memberSince: string | null
  apiToken: string
  simulators: { value: string; label: string }[]
}>()

const BIO_MAX = 280

const form = useForm({
  name: props.profile.name,
  email: props.profile.email,
  bio: props.profile.bio,
  country: props.profile.country,
  simulator: props.profile.simulator,
  discord_username: props.profile.discord_username,
  msfs_username: props.profile.msfs_username,
  volanta_username: props.profile.volanta_username,
  profile_public: props.profile.profile_public,
  allow_thirdparty_airport: props.profile.allow_thirdparty_airport,
  allow_thirdparty_hub: props.profile.allow_thirdparty_hub,
  password: '',
})

function submit() {
  form.submit(update(), {
    onFinish: () => form.reset('password'),
  })
}

const showKey = ref(false)
const { copy, copied } = useClipboard({ legacy: true })

const resetting = ref(false)
function resetCareer() {
  router.post(
    reset(),
    {},
    {
      onStart: () => (resetting.value = true),
      onFinish: () => (resetting.value = false),
    }
  )
}

const card = 'rounded-2xl border bg-card p-6 shadow-card'
const sectionTitle =
  'border-b pb-2 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase'
const toggleRow = 'flex items-start justify-between gap-6 py-3'
</script>

<template>
  <Head title="Edit profile" />

  <div class="space-y-4">
    <ProfileHeader
      :name="displayName(form.name)"
      :pilot-id="profile.pilotId"
      :rank="rank ? { name: rank } : null"
      :country="form.country"
      :location="location"
      :member-since="memberSince"
      :bio="form.bio"
    />

    <form
      :class="[card, 'max-w-4xl space-y-8']"
      novalidate
      aria-labelledby="edit-title"
      @submit.prevent="submit"
    >
      <div>
        <h2 id="edit-title" class="text-xl font-bold">Edit profile</h2>
        <p class="text-sm text-muted-foreground">
          Changes show in the preview above as you type.
        </p>
      </div>

      <fieldset class="space-y-4">
        <legend :class="[sectionTitle, 'mb-4 w-full']">About you</legend>
        <div class="grid gap-x-6 gap-y-4 md:grid-cols-2">
          <FormField
            id="name"
            v-slot="field"
            label="Name"
            :hint="`Other members see “${displayName(form.name) || '…'}”`"
            :error="form.errors.name"
          >
            <Input
              :id="field.id"
              v-model="form.name"
              autocomplete="name"
              required
              :aria-invalid="field.invalid"
              :aria-describedby="field.describedby"
            />
          </FormField>

          <FormField
            id="callsign"
            v-slot="field"
            label="Callsign"
            hint="Set when you joined. Ask an admin to change it."
          >
            <Input
              :id="field.id"
              :model-value="profile.pilotId"
              class="bg-sunken font-mono"
              readonly
              :aria-describedby="field.describedby"
            />
          </FormField>

          <FormField
            id="email"
            v-slot="field"
            label="Email"
            hint="Only you and admins see this"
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
            id="discord_username"
            v-slot="field"
            label="Discord username"
            hint="So other pilots can find you on the server"
            :error="form.errors.discord_username"
          >
            <Input
              :id="field.id"
              v-model="form.discord_username"
              :aria-invalid="field.invalid"
              :aria-describedby="field.describedby"
            />
          </FormField>

          <FormField
            id="country"
            v-slot="field"
            label="Country"
            :error="form.errors.country"
          >
            <Input
              :id="field.id"
              v-model="form.country"
              autocomplete="country-name"
              maxlength="60"
              :aria-invalid="field.invalid"
              :aria-describedby="field.describedby"
            />
          </FormField>

          <FormField
            id="simulator"
            v-slot="field"
            label="Simulator"
            :error="form.errors.simulator"
          >
            <Select v-model="form.simulator">
              <SelectTrigger
                :id="field.id"
                class="w-full"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedby"
              >
                <SelectValue placeholder="Pick your simulator" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem
                  v-for="s in simulators"
                  :key="s.value"
                  :value="s.value"
                >
                  {{ s.label }}
                </SelectItem>
              </SelectContent>
            </Select>
          </FormField>

          <FormField
            id="msfs_username"
            v-slot="field"
            label="MSFS username"
            :error="form.errors.msfs_username"
          >
            <Input
              :id="field.id"
              v-model="form.msfs_username"
              :aria-invalid="field.invalid"
              :aria-describedby="field.describedby"
            />
          </FormField>

          <FormField
            id="volanta_username"
            v-slot="field"
            label="Volanta username"
            :error="form.errors.volanta_username"
          >
            <Input
              :id="field.id"
              v-model="form.volanta_username"
              :aria-invalid="field.invalid"
              :aria-describedby="field.describedby"
            />
          </FormField>
        </div>

        <FormField
          id="bio"
          v-slot="field"
          label="Bio"
          :hint="`${BIO_MAX - form.bio.length} characters left`"
          :error="form.errors.bio"
        >
          <textarea
            :id="field.id"
            v-model="form.bio"
            rows="3"
            :maxlength="BIO_MAX"
            :aria-invalid="field.invalid"
            :aria-describedby="field.describedby"
            class="w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 aria-invalid:border-destructive md:text-sm dark:bg-input/30"
          />
        </FormField>
      </fieldset>

      <fieldset>
        <legend :class="[sectionTitle, 'w-full']">Privacy</legend>
        <div :class="toggleRow">
          <div>
            <label for="profile_public" class="text-sm font-semibold"
              >Show my profile to other members</label
            >
            <p id="profile_public-hint" class="text-xs text-muted-foreground">
              When it's off, members only see your name and rank. Admins can
              still see your profile.
            </p>
          </div>
          <Switch
            id="profile_public"
            v-model="form.profile_public"
            aria-describedby="profile_public-hint"
          />
        </div>
      </fieldset>

      <fieldset>
        <legend :class="[sectionTitle, 'w-full']">Flying</legend>
        <div :class="[toggleRow, 'border-b']">
          <div>
            <label for="allow_thirdparty_hub" class="text-sm font-semibold"
              >Third-party hubs</label
            >
            <p
              id="allow_thirdparty_hub-hint"
              class="text-xs text-muted-foreground"
            >
              Use Bush Divers hubs at airports that aren't in the base
              simulator. You'll need the scenery installed.
            </p>
          </div>
          <Switch
            id="allow_thirdparty_hub"
            v-model="form.allow_thirdparty_hub"
            aria-describedby="allow_thirdparty_hub-hint"
          />
        </div>
        <div :class="toggleRow">
          <div>
            <label for="allow_thirdparty_airport" class="text-sm font-semibold"
              >Other third-party airports</label
            >
            <p
              id="allow_thirdparty_airport-hint"
              class="text-xs text-muted-foreground"
            >
              Fly to other airports that aren't in the base simulator. You'll
              need the scenery installed. Company fleet aircraft can't be
              dispatched to them.
            </p>
          </div>
          <Switch
            id="allow_thirdparty_airport"
            v-model="form.allow_thirdparty_airport"
            aria-describedby="allow_thirdparty_airport-hint"
          />
        </div>
      </fieldset>

      <fieldset class="space-y-4">
        <legend :class="[sectionTitle, 'mb-4 w-full']">Account</legend>
        <div class="grid gap-x-6 gap-y-4 md:grid-cols-2">
          <FormField
            id="password"
            v-slot="field"
            label="New password"
            hint="Leave blank to keep your current password"
            :error="form.errors.password"
          >
            <Input
              :id="field.id"
              v-model="form.password"
              type="password"
              autocomplete="new-password"
              :aria-invalid="field.invalid"
              :aria-describedby="field.describedby"
            />
          </FormField>

          <FormField
            id="api-key"
            v-slot="field"
            label="Bush Tracker key"
            hint="Paste it into Bush Tracker to sign in. Keep it to yourself."
          >
            <div class="flex gap-2">
              <Input
                :id="field.id"
                :model-value="showKey ? apiToken : '•'.repeat(24)"
                class="font-mono"
                readonly
                :aria-describedby="field.describedby"
              />
              <Button
                type="button"
                variant="outline"
                size="icon"
                :aria-label="showKey ? 'Hide key' : 'Show key'"
                :aria-pressed="showKey"
                @click="showKey = !showKey"
              >
                <EyeOff v-if="showKey" aria-hidden="true" />
                <Eye v-else aria-hidden="true" />
              </Button>
              <Button
                type="button"
                variant="outline"
                size="icon"
                :aria-label="copied ? 'Copied' : 'Copy key'"
                @click="copy(apiToken)"
              >
                <Check v-if="copied" class="text-good" aria-hidden="true" />
                <Copy v-else aria-hidden="true" />
              </Button>
            </div>
          </FormField>
        </div>
      </fieldset>

      <div class="flex justify-end gap-2 border-t pt-5">
        <Button as-child variant="outline">
          <Link :href="show(profile.id)">Cancel</Link>
        </Button>
        <Button type="submit" :disabled="form.processing">Save changes</Button>
      </div>
    </form>

    <section
      :class="[card, 'max-w-4xl border-danger/40']"
      aria-labelledby="reset-title"
    >
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h2 id="reset-title" class="text-sm font-bold">Reset career</h2>
          <p class="text-sm text-muted-foreground">
            Start your finances again. Your flights, rank and awards stay.
          </p>
        </div>
        <AlertDialog>
          <AlertDialogTrigger as-child>
            <Button variant="outline" class="text-danger" :disabled="resetting"
              >Reset career</Button
            >
          </AlertDialogTrigger>
          <AlertDialogContent>
            <AlertDialogHeader>
              <AlertDialogTitle>Reset your career?</AlertDialogTitle>
              <AlertDialogDescription>
                This clears your balance and transactions and any loan, ends
                your rentals and puts the aircraft you own back on the market.
                You get the welcome bonus again. Your flights, rank and awards
                stay. It can't be undone.
              </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
              <AlertDialogCancel>Keep my career</AlertDialogCancel>
              <AlertDialogAction
                :class="buttonVariants({ variant: 'destructive' })"
                @click="resetCareer"
              >
                Reset career
              </AlertDialogAction>
            </AlertDialogFooter>
          </AlertDialogContent>
        </AlertDialog>
      </div>
    </section>
  </div>
</template>
