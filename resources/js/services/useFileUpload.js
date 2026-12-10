import { ref,computed } from 'vue'

export function useFileUpload() {
  const file = ref(null)
  const previewUrl = ref('')
  const fileError = ref('')
  const fileBasename = computed(() => {
    return file.value ? file.value.name : ''
  })

  const handleFileChange = (event,allowedTypes = []) => {
    const selectedFile = event.target.files[0]
    if (!selectedFile) return

     if (
      allowedTypes.length &&
      !allowedTypes.includes(selectedFile.type)
    ) {
      file.value = null
      fileError.value = `Only ${allowedTypes.join(', ')} files are allowed.`
      return
    }

    fileError.value = ''

    file.value = selectedFile

    if (previewUrl.value) {
      URL.revokeObjectURL(previewUrl.value)
    }

    previewUrl.value = URL.createObjectURL(selectedFile)
  }

  const clearFile = () => {
    file.value = null
    if (previewUrl.value) {
      URL.revokeObjectURL(previewUrl.value)
      previewUrl.value = ''
    }
  }

  return {
    fileBasename,
    file,
    previewUrl,
    fileError,
    handleFileChange,
    clearFile
  }
}

