import { useDebounceFn } from '@vueuse/core'
import { toast } from 'vue-sonner'
import type { PaginatedResponse, Task, TaskPayload, TaskQuery } from '~/types/api'

interface TaskPagination {
  currentPage: number
  lastPage: number
  perPage: number
  total: number
  from: number
  to: number
}

export function useTasks() {
  const tasks = ref<Task[]>([])
  const loading = ref(false)
  const errorMessage = ref('')
  const pagination = ref<TaskPagination>({
    currentPage: 1,
    lastPage: 1,
    perPage: 15,
    total: 0,
    from: 0,
    to: 0
  })

  const filters = reactive<TaskQuery>({
    page: 1,
    status: '',
    priority: '',
    assigned_user_id: '',
    search: '',
    sort_by: 'created_at',
    sort_direction: 'desc'
  })

  const hasActiveFilters = computed(() => Boolean(
    filters.status ||
    filters.priority ||
    filters.assigned_user_id ||
    filters.search
  ))

  const query = computed(() => {
    return Object.fromEntries(
      Object.entries(filters).filter(([, value]) => value !== '' && value !== null && value !== undefined)
    )
  })

  async function fetchTasks() {
    loading.value = true
    errorMessage.value = ''

    try {
      const response = await useApi<PaginatedResponse<Task>>('/tasks', {
        query: query.value
      })

      tasks.value = response.data || []
      pagination.value = normalizePagination(response)
    } catch (error) {
      errorMessage.value = getTaskErrorMessage(error)
      toast.error(errorMessage.value)
    } finally {
      loading.value = false
    }
  }

  async function createTask(payload: TaskPayload) {
    const task = await useApi<Task>('/tasks', {
      method: 'POST',
      body: payload
    })

    toast.success('Task created')
    await fetchTasks()
    return task
  }

  async function updateTask(id: number, payload: TaskPayload) {
    const task = await useApi<Task>(`/tasks/${id}`, {
      method: 'PUT',
      body: payload
    })

    toast.success('Task updated')
    await fetchTasks()
    return task
  }

  async function deleteTask(id: number) {
    await useApi(`/tasks/${id}`, {
      method: 'DELETE'
    })

    toast.success('Task deleted')

    if (tasks.value.length === 1 && (filters.page || 1) > 1) {
      filters.page = (filters.page || 1) - 1
    }

    await fetchTasks()
  }

  const debouncedFetch = useDebounceFn(() => {
    filters.page = 1
    return fetchTasks()
  }, 350)

  function setPage(page: number) {
    filters.page = Math.min(Math.max(page, 1), pagination.value.lastPage || 1)
    return fetchTasks()
  }

  function setSort(sortBy: string) {
    if (filters.sort_by === sortBy) {
      filters.sort_direction = filters.sort_direction === 'asc' ? 'desc' : 'asc'
    } else {
      filters.sort_by = sortBy
      filters.sort_direction = 'asc'
    }

    filters.page = 1
    return fetchTasks()
  }

  function resetFilters() {
    filters.page = 1
    filters.status = ''
    filters.priority = ''
    filters.assigned_user_id = ''
    filters.search = ''
    filters.sort_by = 'created_at'
    filters.sort_direction = 'desc'
    return fetchTasks()
  }

  watch(
    () => [filters.status, filters.priority, filters.assigned_user_id, filters.sort_by, filters.sort_direction],
    () => {
      filters.page = 1
      fetchTasks()
    }
  )

  watch(
    () => filters.search,
    () => debouncedFetch()
  )

  return {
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
  }
}

function normalizePagination<T>(response: PaginatedResponse<T>): TaskPagination {
  const meta = response.meta
  const currentPage = response.current_page ?? meta?.current_page ?? 1
  const perPage = response.per_page ?? meta?.per_page ?? response.data?.length ?? 15
  const total = response.total ?? meta?.total ?? response.data?.length ?? 0
  const lastPage = response.last_page ?? meta?.last_page ?? Math.max(Math.ceil(total / perPage), 1)
  const from = meta?.from ?? (total === 0 ? 0 : (currentPage - 1) * perPage + 1)
  const to = meta?.to ?? Math.min(currentPage * perPage, total)

  return {
    currentPage,
    lastPage,
    perPage,
    total,
    from,
    to
  }
}

function getTaskErrorMessage(error: unknown) {
  if (error && typeof error === 'object' && 'statusCode' in error && (error as { statusCode?: number }).statusCode === 401) {
    return 'Your session has expired. Please sign in again.'
  }

  if (error && typeof error === 'object' && 'data' in error) {
    const data = (error as { data?: { message?: string; error?: string } }).data
    return data?.message || data?.error || 'Unable to load tasks.'
  }

  if (error instanceof Error) {
    return error.message
  }

  return 'Unable to load tasks.'
}
