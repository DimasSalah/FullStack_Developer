import { toast } from 'vue-sonner'
import type { TaskAttachment } from '~/types/api'

export function useAttachments() {
  const config = useRuntimeConfig()
  const token = useCookie<string | null>('auth_token')

  function uploadAttachment(taskId: number, file: File, onProgress?: (progress: number) => void) {
    const formData = new FormData()
    formData.append('file', file)

    return new Promise<TaskAttachment>((resolve, reject) => {
      const xhr = new XMLHttpRequest()

      xhr.open('POST', `${config.public.apiBase}/tasks/${taskId}/attachments`)
      xhr.setRequestHeader('Accept', 'application/json')

      if (token.value) {
        xhr.setRequestHeader('Authorization', `Bearer ${token.value}`)
      }

      xhr.upload.onprogress = (event) => {
        if (!event.lengthComputable) return
        onProgress?.(Math.round((event.loaded / event.total) * 100))
      }

      xhr.onload = () => {
        const payload = parseJson(xhr.responseText)

        if (xhr.status >= 200 && xhr.status < 300) {
          const attachment = normalizeAttachment(payload)

          if (!attachment) {
            reject(new Error('Attachment uploaded, but the API did not return attachment metadata.'))
            return
          }

          toast.success('Attachment uploaded')
          resolve(attachment)
          return
        }

        reject(new Error(payload?.message || 'Unable to upload attachment.'))
      }

      xhr.onerror = () => reject(new Error('Unable to upload attachment. Check your API connection.'))
      xhr.send(formData)
    })
  }

  async function deleteAttachment(id: number) {
    await useApi(`/attachments/${id}`, { method: 'DELETE' })
    toast.success('Attachment deleted')
  }

  async function downloadAttachment(attachment: TaskAttachment) {
    const blob = await useApi<Blob>(`/attachments/${attachment.id}/download`, {
      responseType: 'blob'
    })
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')

    link.href = url
    link.download = attachment.file_name
    document.body.appendChild(link)
    link.click()
    link.remove()
    URL.revokeObjectURL(url)
  }

  return {
    uploadAttachment,
    deleteAttachment,
    downloadAttachment
  }
}

function normalizeAttachment(payload: unknown) {
  if (!payload || typeof payload !== 'object') return null

  const response = payload as {
    data?: TaskAttachment
    attachment?: TaskAttachment
    file?: TaskAttachment
    id?: number
  }
  const attachment = response.data || response.attachment || response.file || response

  if (!attachment || typeof attachment !== 'object' || !('id' in attachment)) {
    return null
  }

  return attachment as TaskAttachment
}

function parseJson(value: string) {
  try {
    return JSON.parse(value)
  } catch {
    return null
  }
}
