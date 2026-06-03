export type UserRole = 'admin' | 'manager' | 'user' | string

export interface User {
  id: number
  name: string
  email: string
  role: UserRole
  created_at?: string
  updated_at?: string
}

export interface LoginPayload {
  email: string
  password: string
}

export interface LoginResponse {
  token?: string
  access_token?: string
  token_type?: string
  expires_in?: number
  user?: User
  data?: {
    token?: string
    access_token?: string
    user?: User
  }
}

export type TaskStatus = 'todo' | 'in_progress' | 'done' | string
export type TaskPriority = 'low' | 'medium' | 'high' | 'urgent' | string

export interface Task {
  id: number
  title: string
  description?: string | null
  status: TaskStatus
  priority: TaskPriority
  assigned_user_id?: number | null
  created_by?: number
  due_date?: string | null
  created_at?: string
  updated_at?: string
  assignee?: User | null
  assigned_user?: User | null
  creator?: User | null
  attachments?: TaskAttachment[]
  comments_count?: number
}

export interface TaskPayload {
  title: string
  description?: string | null
  status: string
  priority: string
  assigned_user_id?: number | null
  due_date?: string | null
}

export interface TaskAttachment {
  id: number
  task_id: number
  file_name: string
  file_path?: string
  file_size: number
  mime_type: string
  uploaded_at: string
}

export interface TaskComment {
  id: number
  task_id: number
  user_id: number
  comment: string
  created_at: string
  user?: User
}

export interface PaginatedResponse<T> {
  data: T[]
  current_page?: number
  last_page?: number
  per_page?: number
  total?: number
  links?: unknown
  meta?: {
    current_page?: number
    last_page?: number
    per_page?: number
    total?: number
    from?: number | null
    to?: number | null
  }
}

export interface TaskQuery {
  page?: number
  status?: string
  priority?: string
  assigned_user_id?: number | string
  search?: string
  sort_by?: string
  sort_direction?: 'asc' | 'desc'
}
