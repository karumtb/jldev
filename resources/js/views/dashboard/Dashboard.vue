<script setup>
import { onMounted } from 'vue'
import { useBreadcrumb } from '@/services/useBreadcrumb'
import { cilClock } from '@coreui/icons'

const { breadcrumbs } = useBreadcrumb()

onMounted(() => {
  breadcrumbs.value = ['Dashboard']
})
</script>

<template>
  <div class="card border-0 shadow-sm">
    <CCard class="border-0">
      <CCardBody>
        <div
          class="d-flex flex-column justify-content-center align-items-center text-center"
          style="min-height: 500px;"
        >
          <!-- Icon -->
          <div class="mb-4">
            <div
              class="d-flex justify-content-center align-items-center rounded-circle bg-light"
              style="width: 100px; height: 100px;"
            >
              <CIcon
                :icon="cilClock"
                size="xxl"
                class="text-primary"
              />
            </div>
          </div>

          <!-- Title -->
          <h1 class="fw-bold mb-3">
            Coming Soon
          </h1>

          <!-- Description -->
          <p
            class="text-body-secondary mb-4"
            style="max-width: 550px;"
          >
            We are currently working on this section.
            This feature will be available soon.
          </p>

          <!-- Optional button -->
          <CButton
            color="primary"
            @click="$router.push({ name: 'Dashboard' })"
          >
            Back to Dashboard
          </CButton>
        </div>
      </CCardBody>
    </CCard>
  </div>
</template>
