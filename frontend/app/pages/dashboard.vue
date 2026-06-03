<template>
  <div class="min-h-screen bg-background text-text-primary">
    <aside class="fixed inset-y-0 left-0 z-20 hidden w-60 border-r border-border bg-surface lg:block">
      <div class="flex h-[60px] items-center border-b border-border px-4">
        <div class="flex items-center gap-2">
          <span class="flex size-8 items-center justify-center rounded-control border border-border bg-elevated shadow-control">
            <CheckSquare class="size-4 text-accent" />
          </span>
          <div>
            <p class="text-sm font-semibold leading-none">Task Management</p>
            <p class="mt-1 text-[11px] text-text-muted">Assessment</p>
          </div>
        </div>
      </div>

      <nav class="space-y-1 p-2">
        <a class="flex items-center gap-2 rounded-control bg-accent-subtle px-3 py-2 text-sm font-medium text-accent">
          <LayoutDashboard class="size-4" />
          Dashboard
        </a>
        <a class="flex items-center gap-2 rounded-control px-3 py-2 text-sm text-text-secondary transition hover:bg-overlay hover:text-text-primary">
          <ListTodo class="size-4" />
          Tasks
        </a>
        <a class="flex items-center gap-2 rounded-control px-3 py-2 text-sm text-text-secondary transition hover:bg-overlay hover:text-text-primary">
          <Paperclip class="size-4" />
          Files
        </a>
        <a class="flex items-center gap-2 rounded-control px-3 py-2 text-sm text-text-secondary transition hover:bg-overlay hover:text-text-primary">
          <Settings class="size-4" />
          Settings
        </a>
      </nav>
    </aside>

    <header class="sticky top-0 z-10 border-b border-border bg-surface/95 backdrop-blur lg:pl-60">
      <div class="flex h-[60px] items-center justify-between gap-3 px-4 lg:px-8">
        <div class="flex min-w-0 items-center gap-3">
          <span class="flex size-8 items-center justify-center rounded-control border border-border bg-elevated shadow-control lg:hidden">
            <CheckSquare class="size-4 text-accent" />
          </span>
          <div class="min-w-0">
            <p class="truncate text-sm font-medium text-text-primary">Tasks</p>
            <p class="truncate text-xs text-text-muted">Dashboard and filters</p>
          </div>
        </div>

        <div class="flex items-center gap-3">
          <div class="hidden items-center gap-2 rounded-control border border-border bg-background px-2.5 py-1.5 sm:flex">
            <span class="flex size-6 items-center justify-center rounded-full bg-accent-subtle text-[11px] font-medium text-accent">
              {{ initials }}
            </span>
            <div class="leading-tight">
              <p class="max-w-32 truncate text-xs font-medium text-text-primary">{{ displayName }}</p>
              <p class="max-w-32 truncate text-[11px] text-text-muted">{{ auth.user?.email || 'Authenticated' }}</p>
            </div>
          </div>

          <button
            class="control flex h-9 items-center gap-2 border border-border bg-transparent px-3 text-sm text-text-secondary hover:border-border-strong hover:bg-overlay hover:text-text-primary disabled:cursor-not-allowed disabled:opacity-60"
            type="button"
            :disabled="signingOut"
            @click="signOut"
          >
            <LoaderCircle v-if="signingOut" class="size-4 animate-spin" />
            <LogOut v-else class="size-4" />
            <span class="hidden sm:inline">Logout</span>
          </button>
        </div>
      </div>
    </header>

    <main class="px-4 py-6 lg:pl-[272px] lg:pr-8 lg:py-8">
      <section class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <h1 class="text-[28px] font-semibold leading-tight">Tasks</h1>
          <p class="mt-2 max-w-2xl text-sm text-text-secondary">
            Browse task records from Laravel with pagination, search, filtering, and sortable columns.
          </p>
        </div>
        <button
          class="control inline-flex h-10 items-center justify-center gap-2 border border-white/10 bg-accent px-4 text-sm font-medium text-white shadow-control hover:bg-accent-hover"
          type="button"
          @click="openCreateModal"
        >
          <Plus class="size-4" />
          New task
        </button>
      </section>

      <section class="grid gap-4 md:grid-cols-3">
        <article
          v-for="metric in metrics"
          :key="metric.label"
          class="panel p-4"
        >
          <div class="mb-4 flex items-center justify-between">
            <p class="label-caps">{{ metric.label }}</p>
            <component :is="metric.icon" class="size-4 text-text-muted" />
          </div>
          <p class="text-2xl font-semibold tabular-nums">{{ metric.value }}</p>
          <p class="mt-1 text-xs text-text-muted">{{ metric.caption }}</p>
        </article>
      </section>

      <section class="mt-4 grid gap-4 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="panel overflow-hidden">
          <div class="border-b border-border p-4">
            <div class="mb-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
              <div>
                <p class="text-sm font-medium">Task list</p>
                <p class="text-xs text-text-muted">
                  Showing {{ pagination.from }}-{{ pagination.to }} of {{ pagination.total }} tasks
                </p>
              </div>
              <button
                class="control inline-flex h-9 items-center justify-center gap-2 border border-border bg-transparent px-3 text-sm text-text-secondary hover:border-border-strong hover:bg-overlay hover:text-text-primary disabled:cursor-not-allowed disabled:opacity-60"
                type="button"
                :disabled="loading"
                @click="fetchTasks"
              >
                <RefreshCw :class="['size-4', loading ? 'animate-spin' : '']" />
                Refresh
              </button>
            </div>

            <div class="grid gap-3 md:grid-cols-[minmax(180px,1fr)_150px_150px_150px_150px_auto]">
              <label class="relative block">
                <Search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-text-muted" />
                <input
                  v-model.trim="filters.search"
                  class="input-base h-10 w-full pl-9 pr-3"
                  placeholder="Search tasks..."
                  type="search"
                >
              </label>

              <select v-model="filters.status" class="input-base h-10 w-full px-3">
                <option value="">All status</option>
                <option value="todo">Todo</option>
                <option value="in_progress">In progress</option>
                <option value="review">Review</option>
                <option value="blocked">Blocked</option>
                <option value="done">Done</option>
              </select>

              <select v-model="filters.priority" class="input-base h-10 w-full px-3">
                <option value="">All priority</option>
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
                <option value="urgent">Urgent</option>
              </select>

              <input
                v-model.trim="filters.assigned_user_id"
                class="input-base h-10 w-full px-3"
                inputmode="numeric"
                placeholder="Assignee ID"
                type="text"
              >

              <select v-model="filters.sort_by" class="input-base h-10 w-full px-3">
                <option value="created_at">Created</option>
                <option value="updated_at">Updated</option>
                <option value="due_date">Due date</option>
                <option value="title">Title</option>
                <option value="status">Status</option>
                <option value="priority">Priority</option>
              </select>

              <button
                class="control inline-flex h-10 items-center justify-center gap-2 border border-border bg-background px-3 text-sm text-text-secondary hover:border-border-strong hover:bg-overlay hover:text-text-primary"
                type="button"
                @click="toggleDirection"
              >
                <ArrowUpDown class="size-4" />
                {{ filters.sort_direction }}
              </button>
            </div>

            <div v-if="hasActiveFilters" class="mt-3 flex justify-end">
              <button
                class="text-xs font-medium text-text-muted transition hover:text-text-primary"
                type="button"
                @click="resetFilters"
              >
                Clear filters
              </button>
            </div>
          </div>

          <div v-if="errorMessage" class="border-b border-red-500/20 bg-red-500/10 px-4 py-3 text-sm text-red-300">
            {{ errorMessage }}
          </div>

          <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] border-collapse">
              <thead>
                <tr>
                  <th class="label-caps border-b border-border px-4 py-3 text-left">
                    <button class="inline-flex items-center gap-1 hover:text-text-primary" type="button" @click="setSort('title')">
                      Task
                      <SortIcon sort-by="title" :active-sort="filters.sort_by" :direction="filters.sort_direction" />
                    </button>
                  </th>
                  <th class="label-caps border-b border-border px-4 py-3 text-left">
                    <button class="inline-flex items-center gap-1 hover:text-text-primary" type="button" @click="setSort('status')">
                      Status
                      <SortIcon sort-by="status" :active-sort="filters.sort_by" :direction="filters.sort_direction" />
                    </button>
                  </th>
                  <th class="label-caps border-b border-border px-4 py-3 text-left">
                    <button class="inline-flex items-center gap-1 hover:text-text-primary" type="button" @click="setSort('priority')">
                      Priority
                      <SortIcon sort-by="priority" :active-sort="filters.sort_by" :direction="filters.sort_direction" />
                    </button>
                  </th>
                  <th class="label-caps border-b border-border px-4 py-3 text-left">Assignee</th>
                  <th class="label-caps border-b border-border px-4 py-3 text-left">
                    <button class="inline-flex items-center gap-1 hover:text-text-primary" type="button" @click="setSort('due_date')">
                      Due
                      <SortIcon sort-by="due_date" :active-sort="filters.sort_by" :direction="filters.sort_direction" />
                    </button>
                  </th>
                  <th class="label-caps border-b border-border px-4 py-3 text-right">Updated</th>
                  <th class="label-caps border-b border-border px-4 py-3 text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="loading">
                  <td colspan="7" class="px-4 py-12 text-center text-sm text-text-secondary">
                    <LoaderCircle class="mx-auto mb-3 size-5 animate-spin text-accent" />
                    Loading tasks...
                  </td>
                </tr>

                <tr v-else-if="tasks.length === 0">
                  <td colspan="7" class="px-4 py-12 text-center">
                    <ListTodo class="mx-auto mb-3 size-10 text-text-muted" />
                    <p class="text-sm font-medium text-text-primary">No tasks found</p>
                    <p class="mt-1 text-sm text-text-muted">Try changing the filters or create a new task.</p>
                  </td>
                </tr>

                <tr
                  v-for="task in tasks"
                  v-else
                  :key="task.id"
                  class="transition hover:bg-overlay"
                >
                  <td class="border-b border-border-subtle px-4 py-3">
                    <div class="max-w-[320px]">
                      <p class="truncate text-sm font-medium text-text-primary">{{ task.title }}</p>
                      <p v-if="task.description" class="mt-1 line-clamp-1 text-xs text-text-muted">{{ task.description }}</p>
                      <p class="mt-1 font-mono text-[11px] text-text-muted">#{{ task.id }}</p>
                    </div>
                  </td>
                  <td class="border-b border-border-subtle px-4 py-3">
                    <span :class="statusBadgeClass(task.status)">
                      {{ formatLabel(task.status) }}
                    </span>
                  </td>
                  <td class="border-b border-border-subtle px-4 py-3">
                    <span :class="priorityBadgeClass(task.priority)">
                      {{ formatLabel(task.priority) }}
                    </span>
                  </td>
                  <td class="border-b border-border-subtle px-4 py-3 text-sm text-text-secondary">
                    {{ task.assignee?.name || task.assigned_user?.name || task.assigned_user_id || 'Unassigned' }}
                  </td>
                  <td class="border-b border-border-subtle px-4 py-3 font-mono text-[13px] text-text-secondary">
                    {{ formatDate(task.due_date) }}
                  </td>
                  <td class="border-b border-border-subtle px-4 py-3 text-right font-mono text-[13px] text-text-muted">
                    {{ formatDate(task.updated_at) }}
                  </td>
                  <td class="border-b border-border-subtle px-4 py-3">
                    <div class="flex items-center justify-end gap-1">
                      <button
                        class="control inline-flex size-8 items-center justify-center border border-border bg-background text-text-secondary hover:border-border-strong hover:bg-overlay hover:text-text-primary"
                        type="button"
                        title="Edit task"
                        @click="openEditModal(task)"
                      >
                        <Pencil class="size-4" />
                      </button>
                      <button
                        class="control inline-flex size-8 items-center justify-center border border-red-500/20 bg-red-500/10 text-red-300 hover:border-red-500/40 hover:bg-red-500/15"
                        type="button"
                        title="Delete task"
                        :disabled="deletingId === task.id"
                        @click="confirmDelete(task)"
                      >
                        <LoaderCircle v-if="deletingId === task.id" class="size-4 animate-spin" />
                        <Trash2 v-else class="size-4" />
                      </button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="flex flex-col gap-3 border-t border-border px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-text-muted">
              Page {{ pagination.currentPage }} of {{ pagination.lastPage }}
            </p>
            <div class="flex items-center gap-2">
              <button
                class="control inline-flex h-9 items-center gap-2 border border-border bg-background px-3 text-sm text-text-secondary hover:border-border-strong hover:bg-overlay hover:text-text-primary disabled:cursor-not-allowed disabled:opacity-50"
                type="button"
                :disabled="loading || pagination.currentPage <= 1"
                @click="setPage(pagination.currentPage - 1)"
              >
                <ChevronLeft class="size-4" />
                Previous
              </button>
              <button
                class="control inline-flex h-9 items-center gap-2 border border-border bg-background px-3 text-sm text-text-secondary hover:border-border-strong hover:bg-overlay hover:text-text-primary disabled:cursor-not-allowed disabled:opacity-50"
                type="button"
                :disabled="loading || pagination.currentPage >= pagination.lastPage"
                @click="setPage(pagination.currentPage + 1)"
              >
                Next
                <ChevronRight class="size-4" />
              </button>
            </div>
          </div>
        </div>

        <aside class="space-y-4">
          <div class="panel p-4">
            <p class="label-caps mb-3">Current user</p>
            <div class="flex items-center gap-3">
              <span class="flex size-10 items-center justify-center rounded-full bg-accent-subtle text-sm font-medium text-accent">
                {{ initials }}
              </span>
              <div class="min-w-0">
                <p class="truncate text-sm font-medium">{{ displayName }}</p>
                <p class="truncate text-xs text-text-muted">{{ auth.user?.email }}</p>
              </div>
            </div>

            <div class="mt-5 space-y-3">
              <div class="rounded-control border border-border-subtle bg-background px-3 py-2">
                <p class="text-xs text-text-muted">Role</p>
                <p class="mt-1 text-sm font-medium capitalize">{{ auth.user?.role || 'admin' }}</p>
              </div>
              <div class="rounded-control border border-border-subtle bg-background px-3 py-2">
                <p class="text-xs text-text-muted">API base</p>
                <p class="mt-1 truncate font-mono text-[13px] text-text-secondary">{{ apiBase }}</p>
              </div>
            </div>
          </div>

          <div class="panel p-4">
            <p class="label-caps mb-3">Active query</p>
            <div class="space-y-2 font-mono text-[13px] text-text-secondary">
              <p>status: {{ filters.status || 'all' }}</p>
              <p>priority: {{ filters.priority || 'all' }}</p>
              <p>assignee: {{ filters.assigned_user_id || 'all' }}</p>
              <p>sort: {{ filters.sort_by }} {{ filters.sort_direction }}</p>
            </div>
          </div>
        </aside>
      </section>
    </main>

    <div
      v-if="modalOpen"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 px-4 py-6"
      role="dialog"
      aria-modal="true"
    >
      <section class="panel max-h-[90vh] w-full max-w-3xl overflow-hidden bg-elevated">
        <div class="flex items-start justify-between gap-4 border-b border-border px-5 py-4">
          <div class="min-w-0">
            <p class="label-caps mb-2">{{ modalEyebrow }}</p>
            <h2 class="truncate text-xl font-semibold">{{ modalTitle }}</h2>
          </div>
          <button>
            class="control inline-flex size-8 shrink-0 items-center justify-center border border-border bg-background text-text-secondary hover:border-border-strong hover:bg-overlay hover:text-text-primary"
            type="button"
            @click="closeModal"
          >
            <X class="size-4" />
          </button>
        </div>

        <form class="grid max-h-[calc(90vh-73px)] gap-0 overflow-y-auto lg:grid-cols-[minmax(0,1fr)_280px]" @submit.prevent="submitTask">
          <div class="space-y-4 p-5">
            <div>
              <label class="mb-2 block text-sm font-medium text-text-primary" for="task-title">Title</label>
              <input
                id="task-title"
                v-model.trim="taskForm.title"
                class="input-base h-10 w-full px-3"
                placeholder="Write a concise task title"
                type="text"
              >
            </div>

            <div>
              <label class="mb-2 block text-sm font-medium text-text-primary" for="task-description">Description</label>
              <textarea
                id="task-description"
                v-model.trim="taskForm.description"
                class="input-base min-h-36 w-full resize-y px-3 py-2"
                placeholder="Add task context, acceptance notes, or implementation details"
              />
            </div>

            <div v-if="selectedTask" class="grid gap-4 xl:grid-cols-2">
              <section class="rounded-panel border border-border bg-surface p-4">
                <div class="mb-3 flex items-center justify-between gap-3">
                  <div>
                    <p class="text-sm font-medium">Attachments</p>
                    <p class="text-xs text-text-muted">Upload, download, or remove task files.</p>
                  </div>
                  <Paperclip class="size-4 text-text-muted" />
                </div>

                <div
                  :class="[
                    'rounded-control border border-dashed p-4 text-center transition',
                    isDraggingFile ? 'border-accent bg-accent-subtle' : 'border-border bg-background'
                  ]"
                  @dragover.prevent="isDraggingFile = true"
                  @dragleave.prevent="isDraggingFile = false"
                  @drop.prevent="handleFileDrop"
                >
                  <Upload class="mx-auto mb-2 size-5 text-text-muted" />
                  <p class="text-sm text-text-secondary">Drop a file here</p>
                  <button
                    class="mt-3 text-xs font-medium text-accent hover:text-accent-hover"
                    type="button"
                    @click="fileInput?.click()"
                  >
                    Choose file
                  </button>
                  <input
                    ref="fileInput"
                    class="hidden"
                    type="file"
                    @change="handleFileSelect"
                  >
                </div>

                <div v-if="uploadProgress > 0 && uploadProgress < 100" class="mt-3">
                  <div class="h-1.5 overflow-hidden rounded-full bg-background">
                    <div class="h-full bg-accent transition-all" :style="{ width: `${uploadProgress}%` }" />
                  </div>
                  <p class="mt-1 text-xs text-text-muted">{{ uploadProgress }}% uploaded</p>
                </div>

                <div class="mt-4 space-y-2">
                  <div
                    v-for="attachment in currentAttachments"
                    :key="attachment.id"
                    class="flex items-center justify-between gap-3 rounded-control border border-border-subtle bg-background px-3 py-2"
                  >
                    <div class="min-w-0">
                      <p class="truncate text-sm text-text-primary">{{ attachment.file_name }}</p>
                      <p class="text-xs text-text-muted">{{ formatFileSize(attachment.file_size) }} · {{ attachment.mime_type }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                      <button
                        class="control inline-flex size-8 items-center justify-center border border-border bg-surface text-text-secondary hover:border-border-strong hover:bg-overlay hover:text-text-primary"
                        type="button"
                        title="Download attachment"
                        @click="downloadAttachment(attachment)"
                      >
                        <Download class="size-4" />
                      </button>
                      <button
                        class="control inline-flex size-8 items-center justify-center border border-red-500/20 bg-red-500/10 text-red-300 hover:border-red-500/40 hover:bg-red-500/15"
                        type="button"
                        title="Delete attachment"
                        :disabled="deletingAttachmentId === attachment.id"
                        @click="removeAttachment(attachment.id)"
                      >
                        <LoaderCircle v-if="deletingAttachmentId === attachment.id" class="size-4 animate-spin" />
                        <Trash2 v-else class="size-4" />
                      </button>
                    </div>
                  </div>
                  <p v-if="currentAttachments.length === 0" class="rounded-control border border-border-subtle bg-background px-3 py-2 text-sm text-text-muted">
                    No attachments yet.
                  </p>
                </div>
              </section>

              <section class="rounded-panel border border-border bg-surface p-4">
                <div class="mb-3 flex items-center justify-between gap-3">
                  <div>
                    <p class="text-sm font-medium">Comments</p>
                    <p class="text-xs text-text-muted">Auto-refreshes while this task is open.</p>
                  </div>
                  <MessageSquare class="size-4 text-text-muted" />
                </div>

                <div class="max-h-64 space-y-2 overflow-y-auto pr-1">
                  <div v-if="loadingComments" class="rounded-control border border-border-subtle bg-background px-3 py-4 text-center text-sm text-text-muted">
                    <LoaderCircle class="mx-auto mb-2 size-4 animate-spin text-accent" />
                    Loading comments...
                  </div>
                  <div
                    v-for="comment in comments"
                    v-else
                    :key="comment.id"
                    class="rounded-control border border-border-subtle bg-background px-3 py-2"
                  >
                    <div class="mb-1 flex items-center justify-between gap-2">
                      <p class="truncate text-xs font-medium text-text-primary">{{ comment.user?.name || `User #${comment.user_id}` }}</p>
                      <p class="font-mono text-[11px] text-text-muted">{{ formatDate(comment.created_at) }}</p>
                    </div>
                    <p class="text-sm text-text-secondary">{{ comment.comment }}</p>
                  </div>
                  <p v-if="!loadingComments && comments.length === 0" class="rounded-control border border-border-subtle bg-background px-3 py-2 text-sm text-text-muted">
                    No comments yet.
                  </p>
                </div>

                <p v-if="commentsError" class="mt-3 text-sm text-red-300">{{ commentsError }}</p>

                <div class="mt-3 flex gap-2">
                  <input
                    v-model.trim="commentDraft"
                    class="input-base h-10 min-w-0 flex-1 px-3"
                    placeholder="Write a comment..."
                    type="text"
                  >
                  <button
                    class="control inline-flex h-10 items-center justify-center border border-white/10 bg-accent px-3 text-sm font-medium text-white shadow-control hover:bg-accent-hover disabled:cursor-not-allowed disabled:opacity-60"
                    type="button"
                    :disabled="sendingComment || !commentDraft"
                    @click="submitComment"
                  >
                    <LoaderCircle v-if="sendingComment" class="size-4 animate-spin" />
                    <Send v-else class="size-4" />
                  </button>
                </div>
              </section>
            </div>

            <p
              v-if="formError"
              class="rounded-control border border-red-500/25 bg-red-500/10 px-3 py-2 text-sm text-red-300"
              role="alert"
            >
              {{ formError }}
            </p>
          </div>

          <aside class="border-t border-border bg-surface p-5 lg:border-l lg:border-t-0">
            <div class="space-y-4">
              <div>
                <label class="mb-2 block text-sm font-medium text-text-primary" for="task-status">Status</label>
                <select
                  id="task-status"
                  v-model="taskForm.status"
                  class="input-base h-10 w-full px-3"
                >
                  <option v-for="option in statusOptions" :key="option.value" :value="option.value">
                    {{ option.label }}
                  </option>
                </select>
              </div>

              <div>
                <label class="mb-2 block text-sm font-medium text-text-primary" for="task-priority">Priority</label>
                <select
                  id="task-priority"
                  v-model="taskForm.priority"
                  class="input-base h-10 w-full px-3"
                >
                  <option v-for="option in priorityOptions" :key="option.value" :value="option.value">
                    {{ option.label }}
                  </option>
                </select>
              </div>

              <div>
                <label class="mb-2 block text-sm font-medium text-text-primary" for="task-assignee">Assignee ID</label>
                <input
                  id="task-assignee"
                  v-model.trim="taskForm.assigned_user_id"
                  class="input-base h-10 w-full px-3"
                  inputmode="numeric"
                  placeholder="Optional"
                  type="text"
                >
              </div>

              <div>
                <label class="mb-2 block text-sm font-medium text-text-primary" for="task-due-date">Due date</label>
                <input
                  id="task-due-date"
                  v-model="taskForm.due_date"
                  class="input-base h-10 w-full px-3"
                  type="date"
                >
              </div>

              <div v-if="selectedTask" class="space-y-3 rounded-control border border-border-subtle bg-background p-3">
                <div>
                  <p class="text-xs text-text-muted">Task ID</p>
                  <p class="mt-1 font-mono text-[13px] text-text-secondary">#{{ selectedTask.id }}</p>
                </div>
                <div>
                  <p class="text-xs text-text-muted">Created</p>
                  <p class="mt-1 font-mono text-[13px] text-text-secondary">{{ formatDate(selectedTask.created_at) }}</p>
                </div>
                <div>
                  <p class="text-xs text-text-muted">Updated</p>
                  <p class="mt-1 font-mono text-[13px] text-text-secondary">{{ formatDate(selectedTask.updated_at) }}</p>
                </div>
              </div>
            </div>

            <div class="mt-6 flex flex-col gap-2">
              <button
                class="control inline-flex h-10 items-center justify-center gap-2 border border-white/10 bg-accent px-4 text-sm font-medium text-white shadow-control hover:bg-accent-hover disabled:cursor-not-allowed disabled:opacity-60"
                type="submit"
                :disabled="savingTask"
              >
                <LoaderCircle v-if="savingTask" class="size-4 animate-spin" />
                <Save v-else class="size-4" />
                {{ savingTask ? 'Saving...' : submitLabel }}
              </button>
              <button
                v-if="selectedTask"
                class="control inline-flex h-10 items-center justify-center gap-2 border border-red-500/20 bg-red-500/10 px-4 text-sm font-medium text-red-300 hover:border-red-500/40 hover:bg-red-500/15"
                type="button"
                @click="confirmDelete(selectedTask)"
              >
                <Trash2 class="size-4" />
                Delete task
              </button>
              <button
                class="control inline-flex h-10 items-center justify-center gap-2 border border-border bg-background px-4 text-sm text-text-secondary hover:border-border-strong hover:bg-overlay hover:text-text-primary"
                type="button"
                @click="closeModal"
              >
                Cancel
              </button>
            </div>
          </aside>
        </form>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
import { defineComponent, h } from 'vue'
import {
  ArrowDown,
  ArrowUp,
  ArrowUpDown,
  CheckCircle2,
  CheckSquare,
  ChevronLeft,
  ChevronRight,
  Clock3,
  Download,
  LayoutDashboard,
  ListTodo,
  LoaderCircle,
  LogOut,
  MessageSquare,
  Paperclip,
  Pencil,
  Plus,
  RefreshCw,
  Save,
  Search,
  Send,
  Settings,
  Trash2,
  Upload,
  UsersRound,
  X,
} from '@lucide/vue'
import { toast } from 'vue-sonner'
import type { Task, TaskPayload } from '~/types/api'

definePageMeta({
  middleware: 'auth'
})

const auth = useAuthStore()
const config = useRuntimeConfig()
const apiBase = config.public.apiBase
const authToken = useCookie<string | null>('auth_token')
const signingOut = ref(false)

const {
  tasks,
  loading,
  errorMessage,
  pagination,
  filters,
  hasActiveFilters,
  fetchTasks,
  createTask,
  updateTask,
  deleteTask,
  setPage,
  setSort,
  resetFilters
} = useTasks()

type ModalMode = 'create' | 'edit'

const modalOpen = ref(false)
const modalMode = ref<ModalMode>('create')
const selectedTask = ref<Task | null>(null)
const savingTask = ref(false)
const deletingId = ref<number | null>(null)
const deletingAttachmentId = ref<number | null>(null)
const uploadProgress = ref(0)
const isDraggingFile = ref(false)
const fileInput = ref<HTMLInputElement | null>(null)
const formError = ref('')
const commentDraft = ref('')
const taskForm = reactive({
  title: '',
  description: '',
  status: 'todo',
  priority: 'medium',
  assigned_user_id: '',
  due_date: ''
})

const statusOptions = [
  { value: 'todo', label: 'Todo' },
  { value: 'in_progress', label: 'In progress' },
  { value: 'review', label: 'Review' },
  { value: 'blocked', label: 'Blocked' },
  { value: 'done', label: 'Done' }
]

const priorityOptions = [
  { value: 'low', label: 'Low' },
  { value: 'medium', label: 'Medium' },
  { value: 'high', label: 'High' },
  { value: 'urgent', label: 'Urgent' }
]

const modalEyebrow = computed(() => {
  if (modalMode.value === 'create') return 'Create task'
  return `Editing #${selectedTask.value?.id}`
})
const modalTitle = computed(() => {
  if (modalMode.value === 'create') return 'New task'
  return selectedTask.value?.title || 'Edit task'
})
const submitLabel = computed(() => modalMode.value === 'edit' ? 'Save changes' : 'Create task')
const currentAttachments = computed(() => selectedTask.value?.attachments || [])

const {
  uploadAttachment,
  deleteAttachment,
  downloadAttachment
} = useAttachments()

const {
  comments,
  loadingComments,
  sendingComment,
  commentsError,
  fetchComments,
  createComment,
  clearComments
} = useComments()

let commentRefreshTimer: ReturnType<typeof window.setInterval> | null = null
let taskStream: EventSource | null = null
let taskStreamRefreshTimer: ReturnType<typeof window.setTimeout> | null = null

const SortIcon = defineComponent({
  props: {
    sortBy: {
      type: String,
      required: true
    },
    activeSort: {
      type: String,
      required: true
    },
    direction: {
      type: String,
      required: true
    }
  },
  setup(props) {
    return () => {
      if (props.activeSort !== props.sortBy) {
        return h(ArrowUpDown, { class: 'size-3 text-text-muted' })
      }

      return props.direction === 'asc'
        ? h(ArrowUp, { class: 'size-3 text-accent' })
        : h(ArrowDown, { class: 'size-3 text-accent' })
    }
  }
})

const displayName = computed(() => auth.user?.name || 'Admin')
const initials = computed(() => {
  return displayName.value
    .split(' ')
    .map((part) => part[0])
    .join('')
    .slice(0, 2)
    .toUpperCase()
})

const metrics = computed(() => {
  const doneCount = tasks.value.filter((task) => task.status === 'done').length
  const progressCount = tasks.value.filter((task) => task.status === 'in_progress').length
  const assignedCount = new Set(tasks.value.map((task) => task.assigned_user_id).filter(Boolean)).size

  return [
    {
      label: 'Total tasks',
      value: pagination.value.total,
      caption: 'Across all pages',
      icon: ListTodo
    },
    {
      label: 'In progress',
      value: progressCount,
      caption: 'Visible on this page',
      icon: Clock3
    },
    {
      label: 'Assigned users',
      value: assignedCount,
      caption: 'Visible on this page',
      icon: UsersRound
    },
    {
      label: 'Completed here',
      value: doneCount,
      caption: 'Visible on this page',
      icon: CheckCircle2
    }
  ].slice(0, 3)
})

onMounted(() => {
  fetchTasks()
  startTaskStream()
})

onUnmounted(() => {
  stopCommentRefresh()
  stopTaskStream()
})

function toggleDirection() {
  filters.sort_direction = filters.sort_direction === 'asc' ? 'desc' : 'asc'
}

function formatLabel(value?: string | null) {
  if (!value) return 'None'
  return value.replaceAll('_', ' ')
}

function formatDate(value?: string | null) {
  if (!value) return '—'
  const date = new Date(value)

  if (Number.isNaN(date.getTime())) return '—'

  return new Intl.DateTimeFormat('en', {
    month: 'short',
    day: '2-digit',
    year: 'numeric'
  }).format(date)
}

function formatFileSize(bytes?: number | null) {
  if (!bytes) return '0 B'

  const units = ['B', 'KB', 'MB', 'GB']
  const index = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1)
  const value = bytes / Math.pow(1024, index)

  return `${value.toFixed(value >= 10 || index === 0 ? 0 : 1)} ${units[index]}`
}

function statusBadgeClass(status: string) {
  const base = 'inline-flex rounded-full border px-2 py-0.5 text-[11px] font-medium uppercase tracking-[0.04em]'

  if (status === 'done') return `${base} border-green-500/25 bg-green-500/10 text-green-400`
  if (status === 'in_progress') return `${base} border-amber-500/25 bg-amber-500/10 text-amber-400`
  if (status === 'review') return `${base} border-indigo-500/25 bg-indigo-500/10 text-indigo-300`
  if (status === 'blocked') return `${base} border-red-500/25 bg-red-500/10 text-red-400`

  return `${base} border-white/10 bg-white/5 text-text-secondary`
}

function priorityBadgeClass(priority: string) {
  const base = 'inline-flex rounded-full border px-2 py-0.5 text-[11px] font-medium uppercase tracking-[0.04em]'

  if (priority === 'urgent') return `${base} border-red-500/25 bg-red-500/10 text-red-400`
  if (priority === 'high') return `${base} border-amber-500/25 bg-amber-500/10 text-amber-400`
  if (priority === 'low') return `${base} border-green-500/25 bg-green-500/10 text-green-400`

  return `${base} border-white/10 bg-white/5 text-text-secondary`
}

function openCreateModal() {
  selectedTask.value = null
  modalMode.value = 'create'
  formError.value = ''
  clearPhase4State()
  resetTaskForm()
  modalOpen.value = true
}

function openEditModal(task: Task) {
  selectedTask.value = task
  modalMode.value = 'edit'
  formError.value = ''
  fillTaskForm(task)
  modalOpen.value = true
  loadTaskComments(task.id)
  startCommentRefresh(task.id)
}

function closeModal(force = false) {
  if (savingTask.value && !force) return

  modalOpen.value = false
  selectedTask.value = null
  formError.value = ''
  clearPhase4State()
  resetTaskForm()
}

function clearPhase4State() {
  uploadProgress.value = 0
  isDraggingFile.value = false
  commentDraft.value = ''
  clearComments()
  stopCommentRefresh()

  if (fileInput.value) {
    fileInput.value.value = ''
  }
}

function resetTaskForm() {
  taskForm.title = ''
  taskForm.description = ''
  taskForm.status = 'todo'
  taskForm.priority = 'medium'
  taskForm.assigned_user_id = ''
  taskForm.due_date = ''
}

function fillTaskForm(task: Task) {
  taskForm.title = task.title || ''
  taskForm.description = task.description || ''
  taskForm.status = task.status || 'todo'
  taskForm.priority = task.priority || 'medium'
  taskForm.assigned_user_id = task.assigned_user_id ? String(task.assigned_user_id) : ''
  taskForm.due_date = toDateInput(task.due_date)
}

function toDateInput(value?: string | null) {
  if (!value) return ''

  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return ''

  return date.toISOString().slice(0, 10)
}

function buildTaskPayload(): TaskPayload | null {
  formError.value = ''

  if (!taskForm.title) {
    formError.value = 'Task title is required.'
    return null
  }

  const assignedUserId = taskForm.assigned_user_id ? Number(taskForm.assigned_user_id) : null

  if (taskForm.assigned_user_id && (!Number.isInteger(assignedUserId) || assignedUserId < 1)) {
    formError.value = 'Assignee ID must be a positive number.'
    return null
  }

  return {
    title: taskForm.title,
    description: taskForm.description || null,
    status: taskForm.status,
    priority: taskForm.priority,
    assigned_user_id: assignedUserId,
    due_date: taskForm.due_date || null
  }
}

async function submitTask() {
  const payload = buildTaskPayload()
  if (!payload) return

  savingTask.value = true

  try {
    if (modalMode.value === 'edit' && selectedTask.value) {
      await updateTask(selectedTask.value.id, payload)
    } else {
      await createTask(payload)
    }

    closeModal(true)
  } catch (error) {
    formError.value = getMutationErrorMessage(error)
    toast.error(formError.value)
  } finally {
    savingTask.value = false
  }
}

async function handleFileSelect(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]

  if (!file) return
  await uploadSelectedFile(file)
  input.value = ''
}

async function handleFileDrop(event: DragEvent) {
  isDraggingFile.value = false
  const file = event.dataTransfer?.files?.[0]

  if (!file) return
  await uploadSelectedFile(file)
}

async function uploadSelectedFile(file: File) {
  if (!selectedTask.value) return

  uploadProgress.value = 1

  try {
    await uploadAttachment(selectedTask.value.id, file, (progress) => {
      uploadProgress.value = progress
    })
    await refreshTasksAndSelected()
  } catch (error) {
    toast.error(getMutationErrorMessage(error, 'Unable to upload attachment.'))
  } finally {
    uploadProgress.value = 0
  }
}

async function removeAttachment(id: number) {
  const confirmed = window.confirm('Delete this attachment?')
  if (!confirmed) return

  deletingAttachmentId.value = id

  try {
    await deleteAttachment(id)
    await refreshTasksAndSelected()
  } catch (error) {
    toast.error(getMutationErrorMessage(error, 'Unable to delete attachment.'))
  } finally {
    deletingAttachmentId.value = null
  }
}

async function submitComment() {
  if (!selectedTask.value || !commentDraft.value) return

  try {
    await createComment(selectedTask.value.id, commentDraft.value)
    commentDraft.value = ''
  } catch (error) {
    toast.error(getMutationErrorMessage(error, 'Unable to post comment.'))
  }
}

async function loadTaskComments(taskId: number) {
  await fetchComments(taskId)
}

function startCommentRefresh(taskId: number) {
  stopCommentRefresh()
  commentRefreshTimer = window.setInterval(() => {
    if (modalOpen.value && selectedTask.value?.id === taskId) {
      fetchComments(taskId)
    }
  }, 8000)
}

function stopCommentRefresh() {
  if (!commentRefreshTimer) return

  window.clearInterval(commentRefreshTimer)
  commentRefreshTimer = null
}

async function refreshTasksAndSelected() {
  const selectedId = selectedTask.value?.id
  await fetchTasks()

  if (selectedId) {
    selectedTask.value = tasks.value.find((task) => task.id === selectedId) || selectedTask.value
  }
}

function startTaskStream() {
  if (!import.meta.client || taskStream || !authToken.value) return

  const streamUrl = new URL(`${apiBase}/tasks/stream`)
  streamUrl.searchParams.set('access_token', authToken.value)

  taskStream = new EventSource(streamUrl.toString())

  taskStream.onmessage = () => {
    scheduleTaskStreamRefresh()
  }

  taskStream.addEventListener('task.updated', () => {
    scheduleTaskStreamRefresh()
  })

  taskStream.onerror = () => {
    taskStream?.close()
    taskStream = null
    scheduleTaskStreamRefresh(2000)
  }
}

function scheduleTaskStreamRefresh(delay = 250) {
  if (taskStreamRefreshTimer) return

  taskStreamRefreshTimer = window.setTimeout(async () => {
    taskStreamRefreshTimer = null
    await refreshTasksAndSelected()
  }, delay)
}

function stopTaskStream() {
  taskStream?.close()
  taskStream = null

  if (taskStreamRefreshTimer) {
    window.clearTimeout(taskStreamRefreshTimer)
    taskStreamRefreshTimer = null
  }
}

async function confirmDelete(task: Task) {
  const confirmed = window.confirm(`Delete task "${task.title}"? This action cannot be undone.`)
  if (!confirmed) return

  deletingId.value = task.id

  try {
    await deleteTask(task.id)

    if (selectedTask.value?.id === task.id) {
      closeModal()
    }
  } catch (error) {
    toast.error(getMutationErrorMessage(error))
  } finally {
    deletingId.value = null
  }
}

function getMutationErrorMessage(error: unknown, fallback = 'Unable to save task.') {
  if (error && typeof error === 'object' && 'data' in error) {
    const data = (error as { data?: { message?: string; error?: string; errors?: Record<string, string[]> } }).data
    const firstValidationMessage = data?.errors ? Object.values(data.errors)[0]?.[0] : null
    return firstValidationMessage || data?.message || data?.error || fallback
  }

  if (error instanceof Error) {
    return error.message
  }

  return fallback
}

async function signOut() {
  signingOut.value = true

  try {
    await auth.logout()
    await navigateTo('/login')
  } finally {
    signingOut.value = false
  }
}
</script>
