<script setup>
import avatar from '@/assets/images/avatars/8.jpg'
import { useRouter } from 'vue-router'
import api from '@/services/axios'
import {
  cilLockLocked
} from '@coreui/icons'
const itemsCount = 42
const router = useRouter()
const logout = async () => {
  try {
    await api.post('/logout')
  } catch (error) {
    console.error('Logout error:', error)
  } finally {
    // Always clear local login data
    localStorage.removeItem('token')
    localStorage.removeItem('user')

    // Redirect to login
    router.push('/admin')
  }
}



</script>

<template>
  <CDropdown placement="bottom-end" variant="nav-item">
    <CDropdownToggle class="py-0 pe-0" :caret="false">
      <CAvatar :src="avatar" size="md" />
    </CDropdownToggle>
    <CDropdownMenu class="pt-0">


      <CDropdownHeader
        component="h6"
        class="bg-body-secondary text-body-secondary fw-semibold my-2"
      >
        Admin
      </CDropdownHeader>

      <CDropdownItem @click="logout" style="cursor: pointer"><CIcon :icon="cilLockLocked" /> Logout </CDropdownItem>
    </CDropdownMenu>
  </CDropdown>
</template>
