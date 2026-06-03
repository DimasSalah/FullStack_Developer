<template>
  <main class="grid min-h-screen bg-background text-text-primary lg:grid-cols-[minmax(0,1fr)_440px]">
    <section class="hidden border-r border-border bg-surface lg:flex lg:flex-col">
      <div class="flex h-[60px] items-center border-b border-border px-8">
        <div class="flex items-center gap-2">
          <span class="flex size-8 items-center justify-center rounded-control border border-border bg-elevated shadow-control">
            <CheckSquare class="size-4 text-accent" />
          </span>
          <span class="text-sm font-semibold">Task Management</span>
        </div>
      </div>

      <div class="flex flex-1 items-center px-12">
        <div class="max-w-xl">
          <p class="label-caps mb-4">Full-stack assessment</p>
          <h1 class="text-[28px] font-semibold leading-tight">
            Professional task operations with authentication, files, and live collaboration.
          </h1>
          <p class="mt-4 max-w-lg text-sm text-text-secondary">
            Phase 1 prepares the secure shell. The next phases will connect task workflows, attachments, and comments.
          </p>

          <div class="mt-8 grid max-w-lg grid-cols-2 gap-3">
            <div
              v-for="item in highlights"
              :key="item.label"
              class="panel p-4"
            >
              <component :is="item.icon" class="mb-3 size-4 text-accent" />
              <p class="text-sm font-medium text-text-primary">{{ item.label }}</p>
              <p class="mt-1 text-xs text-text-muted">{{ item.caption }}</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="flex min-h-screen items-center justify-center px-4 py-10">
      <div class="w-full max-w-[380px]">
        <div class="mb-8 lg:hidden">
          <div class="mb-4 flex items-center gap-2">
            <span class="flex size-8 items-center justify-center rounded-control border border-border bg-elevated shadow-control">
              <CheckSquare class="size-4 text-accent" />
            </span>
            <span class="text-sm font-semibold">Task Management</span>
          </div>
        </div>

        <div class="panel p-5">
          <div class="mb-6">
            <p class="label-caps mb-2">Welcome back</p>
            <h2 class="text-xl font-semibold leading-tight">Sign in to dashboard</h2>
            <p class="mt-2 text-sm text-text-secondary">
              Use your Laravel backend credential to access the workspace.
            </p>
          </div>

          <form class="space-y-4" @submit.prevent="submit">
            <div>
              <label class="mb-2 block text-sm font-medium text-text-primary" for="email">Email</label>
              <input
                id="email"
                v-model.trim="form.email"
                class="input-base h-10 w-full px-3"
                name="email"
                placeholder="admin@example.com"
                type="email"
                autocomplete="email"
              >
            </div>

            <div>
              <label class="mb-2 block text-sm font-medium text-text-primary" for="password">Password</label>
              <input
                id="password"
                v-model="form.password"
                class="input-base h-10 w-full px-3"
                name="password"
                placeholder="password"
                type="password"
                autocomplete="current-password"
              >
            </div>

            <p
              v-if="errorMessage"
              class="rounded-control border border-red-500/25 bg-red-500/10 px-3 py-2 text-sm text-red-300"
              role="alert"
            >
              {{ errorMessage }}
            </p>

            <button
              class="control flex h-10 w-full items-center justify-center gap-2 border border-white/10 bg-accent px-3 text-sm font-medium text-white shadow-control hover:bg-accent-hover hover:shadow-[0_2px_4px_rgba(0,0,0,0.5)] disabled:cursor-not-allowed disabled:opacity-60"
              type="submit"
              :disabled="auth.loading"
            >
              <LoaderCircle v-if="auth.loading" class="size-4 animate-spin" />
              <LogIn v-else class="size-4" />
              <span>{{ auth.loading ? 'Signing in...' : 'Sign in' }}</span>
            </button>
          </form>

          <div class="mt-5 rounded-control border border-border-subtle bg-background px-3 py-2 font-mono text-[13px] text-text-secondary">
            {{ apiBase }}
          </div>
        </div>
      </div>
    </section>
  </main>
</template>

<script setup lang="ts">
import { CheckSquare, Database, Layers3, LoaderCircle, LockKeyhole, LogIn } from '@lucide/vue'
import { toast } from 'vue-sonner'

const auth = useAuthStore()
const route = useRoute()
const config = useRuntimeConfig()
const apiBase = config.public.apiBase

const form = reactive({
  email: 'admin@example.com',
  password: 'password'
})
const errorMessage = ref('')

const highlights = [
  {
    label: 'Bearer JWT',
    caption: 'Cookie session for API access',
    icon: LockKeyhole
  },
  {
    label: 'Laravel API',
    caption: 'Connected through runtime config',
    icon: Database
  },
  {
    label: 'Nuxt Shell',
    caption: 'Ready for task modules',
    icon: Layers3
  },
  {
    label: 'Dark System',
    caption: 'Utilitarian refined styling',
    icon: CheckSquare
  }
]

if (auth.isAuthenticated) {
  await navigateTo('/dashboard', { replace: true })
}

async function submit() {
  errorMessage.value = ''

  if (!form.email || !form.password) {
    errorMessage.value = 'Email and password are required.'
    return
  }

  try {
    await auth.login({
      email: form.email,
      password: form.password
    })

    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/dashboard'
    await navigateTo(redirect)
  } catch (error) {
    errorMessage.value = getErrorMessage(error)
    toast.error(errorMessage.value)
  }
}

function getErrorMessage(error: unknown) {
  if (error && typeof error === 'object' && 'data' in error) {
    const data = (error as { data?: { message?: string; error?: string } }).data
    return data?.message || data?.error || 'Unable to sign in. Check your credential and API connection.'
  }

  if (error instanceof Error) {
    return error.message
  }

  return 'Unable to sign in. Check your credential and API connection.'
}
</script>
