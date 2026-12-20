<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'

import {
  AlertDialog,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
  AlertDialogTrigger,
} from '@/components/ui/alert-dialog'
import { Button } from '@/components/ui/button'
import { Label } from '@/components/ui/label'
import { Switch } from '@/components/ui/switch'
import { count, daysAgo, monthYear } from '@/lib/format'
import { active, privileges } from '@/routes/admin/users'

import AdminSheet from './AdminSheet.vue'
import { roleLabels } from './adminNav'
import type { AdminUser, RoleOption } from './users'

/**
 * A member's details, their roles and admin switch, and marking them
 * inactive (signed out, can't sign in or use the tracker, and off the roster
 * and member counts).
 * Admins can't take away their own admin access or deactivate themselves.
 */
const props = defineProps<{ user: AdminUser; roles: RoleOption[] }>()
const open = defineModel<boolean>('open', { required: true })

const page = usePage()
const isSelf = computed(() => page.props.auth.user?.id === props.user.id)

const form = useForm({
  is_admin: props.user.isAdmin,
  roles: [...props.user.roleIds],
})
watch(
  () => props.user,
  (u) => {
    form.defaults({ is_admin: u.isAdmin, roles: [...u.roleIds] })
    form.reset()
  }
)

function setRole(id: number, on: boolean) {
  form.roles = on ? [...form.roles, id] : form.roles.filter((r) => r !== id)
}

function save() {
  form.post(privileges.url(props.user.id), {
    preserveScroll: true,
    reset: ['users'],
    onSuccess: () => (open.value = false),
  })
}

const activeOpen = ref(false)
const switching = ref(false)
function toggleActive() {
  router.post(
    active.url(props.user.id),
    { active: !props.user.isActive },
    {
      preserveScroll: true,
      reset: ['users'],
      onStart: () => (switching.value = true),
      onFinish: () => {
        switching.value = false
        activeOpen.value = false
      },
    }
  )
}

const row = 'flex items-baseline justify-between gap-3 py-2 text-sm'
const eyebrow = 'eyebrow'
</script>

<template>
  <AdminSheet
    v-model:open="open"
    :title="`${user.name} · ${user.pilotId}`"
    :description="user.email"
  >
    <dl class="divide-y">
      <div :class="row">
        <dt class="text-muted-foreground">Rank</dt>
        <dd class="font-mono">{{ user.rank ?? '—' }}</dd>
      </div>
      <div :class="row">
        <dt class="text-muted-foreground">Joined</dt>
        <dd class="font-mono">{{ monthYear(user.joinedAt) }}</dd>
      </div>
      <div :class="row">
        <dt class="text-muted-foreground">Flights</dt>
        <dd class="font-mono">{{ count(user.flights) }}</dd>
      </div>
      <div :class="row">
        <dt class="text-muted-foreground">Last flight</dt>
        <dd class="font-mono">
          {{ user.lastFlightAt ? daysAgo(user.lastFlightAt) : 'Never' }}
        </dd>
      </div>
    </dl>

    <h3 :class="[eyebrow, 'mt-5 mb-1']">Roles</h3>
    <ul class="divide-y">
      <li
        v-for="r in roles"
        :key="r.id"
        class="flex items-center justify-between gap-3 py-2.5"
      >
        <Label :for="`role-${r.id}`" class="font-normal">{{
          roleLabels[r.role] ?? r.role
        }}</Label>
        <Switch
          :id="`role-${r.id}`"
          :model-value="form.roles.includes(r.id)"
          @update:model-value="(on: boolean) => setRole(r.id, on)"
        />
      </li>
      <li class="flex items-center justify-between gap-3 py-2.5">
        <div>
          <Label for="role-admin" class="font-normal">Admin</Label>
          <p
            v-if="isSelf"
            id="role-admin-hint"
            class="text-xs text-muted-foreground"
          >
            You can't remove your own admin access.
          </p>
        </div>
        <Switch
          id="role-admin"
          v-model="form.is_admin"
          :disabled="isSelf && user.isAdmin"
          :aria-describedby="isSelf ? 'role-admin-hint' : undefined"
        />
      </li>
    </ul>
    <p v-if="form.errors.roles" class="mt-2 text-sm text-danger">
      {{ form.errors.roles }}
    </p>
    <p
      v-if="!user.isActive"
      class="mt-4 rounded-lg bg-danger-soft px-3 py-2 text-[13px] text-danger"
    >
      Inactive: can't sign in or use the tracker, and left off the pilot roster
      and member counts.
    </p>

    <template #footer>
      <Button :disabled="form.processing || !form.isDirty" @click="save">
        Save roles
      </Button>
      <AlertDialog v-if="!isSelf" v-model:open="activeOpen">
        <AlertDialogTrigger as-child>
          <Button variant="outline">
            {{ user.isActive ? 'Mark inactive' : 'Mark active' }}
          </Button>
        </AlertDialogTrigger>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle>
              Mark {{ user.name }} {{ user.isActive ? 'inactive' : 'active' }}?
            </AlertDialogTitle>
            <AlertDialogDescription>
              {{
                user.isActive
                  ? "They'll be signed out and won't be able to sign in or use the tracker. They'll be left off the pilot roster and member counts."
                  : "They'll be able to sign in again, and be back on the pilot roster and in member counts."
              }}
            </AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel>Cancel</AlertDialogCancel>
            <Button :disabled="switching" @click="toggleActive">
              {{ user.isActive ? 'Mark inactive' : 'Mark active' }}
            </Button>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
    </template>
  </AdminSheet>
</template>
