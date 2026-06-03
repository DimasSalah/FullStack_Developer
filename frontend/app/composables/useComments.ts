import { toast } from 'vue-sonner'
import type { PaginatedResponse, TaskComment } from '~/types/api'

export function useComments() {
  const comments = ref<TaskComment[]>([])
  const loadingComments = ref(false)
  const sendingComment = ref(false)
  const commentsError = ref('')

  async function fetchComments(taskId: number) {
    loadingComments.value = true
    commentsError.value = ''

    try {
      const response = await useApi<PaginatedResponse<TaskComment>>(`/tasks/${taskId}/comments`)
      comments.value = response.data || []
    } catch (error) {
      commentsError.value = getCommentErrorMessage(error)
    } finally {
      loadingComments.value = false
    }
  }

  async function createComment(taskId: number, comment: string) {
    sendingComment.value = true

    try {
      await useApi<TaskComment>(`/tasks/${taskId}/comments`, {
        method: 'POST',
        body: { comment }
      })
      toast.success('Comment posted')
      await fetchComments(taskId)
    } finally {
      sendingComment.value = false
    }
  }

  function clearComments() {
    comments.value = []
    commentsError.value = ''
  }

  return {
    comments,
    loadingComments,
    sendingComment,
    commentsError,
    fetchComments,
    createComment,
    clearComments
  }
}

function getCommentErrorMessage(error: unknown) {
  if (error && typeof error === 'object' && 'data' in error) {
    const data = (error as { data?: { message?: string; error?: string } }).data
    return data?.message || data?.error || 'Unable to load comments.'
  }

  if (error instanceof Error) {
    return error.message
  }

  return 'Unable to load comments.'
}
