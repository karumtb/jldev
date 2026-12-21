<script setup>
import { ref, onMounted } from 'vue';
import { CCard, CCardHeader, CCardBody, CForm, CFormLabel, CFormInput, CFormFeedback, CButton, CSpinner, CRow, CCol } from '@coreui/vue';

import CIcon from '@coreui/icons-vue';
import { cilLockLocked, cilSave, cilLowVision, cilX } from '@coreui/icons';
import { useBreadcrumb } from '@/services/useBreadcrumb';

import api from '@/services/adminAxios';
import { useFormBuilder } from '@/form/useFormBuilder';
const { breadcrumbs } = useBreadcrumb();

import { useToast } from 'vue-toastification';

const toast = useToast();

const btnLoading = ref(false);
const submitted = ref(false);

const showCurrentPassword = ref(false);
const showNewPassword = ref(false);
const showConfirmPassword = ref(false);

// Form Builder
const { form, errors, validate, validateField, isInvalid, reset } = useFormBuilder({
  current_password: {
    default: '',
    required: true,
    message: 'Please enter your current password.',
  },
  new_password: {
    default: '',
    required: true,
    minLength: 8,
    message: 'New password must contain at least 8 characters.',
  },
  new_password_confirmation: {
    default: '',
    required: true,
    message: 'Please confirm your new password.',
  },
});

// Confirm password validation
const validateConfirmPassword = () => {
  validateField('new_password_confirmation');

  if (form.new_password_confirmation && form.new_password !== form.new_password_confirmation) {
    errors.new_password_confirmation = {
      message: 'New password and confirm password do not match.',
    };
  }
};

// Reset Form
const resetForm = () => {
  reset();
  submitted.value = false;

  showCurrentPassword.value = false;
  showNewPassword.value = false;
  showConfirmPassword.value = false;
};

// Submit Form
const changePassword = async () => {
  submitted.value = true;

  if (!validate()) {
    return;
  }

  validateConfirmPassword();

  if (errors.new_password_confirmation?.message) {
    return;
  }

  if (form.current_password === form.new_password) {
    errors.new_password = {
      message: 'New password must be different from current password.',
    };
    return;
  }

  btnLoading.value = true;

  try {
    const response = await api.post('/admin/change-password', {
      current_password: form.current_password,
      new_password: form.new_password,
      new_password_confirmation: form.new_password_confirmation,
    });

    if (response.data.status) {
      toast.success(response.data.message || 'Password changed successfully.');

      resetForm();
    } else {
      toast.error(response.data.message || 'Unable to change password.');
    }
  } catch (error) {
    console.error(error);

    const serverErrors = error.response?.data?.errors;

    if (serverErrors) {
      Object.keys(serverErrors).forEach((field) => {
        if (errors[field] !== undefined) {
          errors[field] = {
            message: serverErrors[field][0],
          };
        }
      });
    }

    toast.error(error.response?.data?.message || 'Something went wrong.');
  } finally {
    btnLoading.value = false;
  }
};
/*
|--------------------------------------------------------------------------
| Mounted
|--------------------------------------------------------------------------
*/
onMounted(async () => {
  breadcrumbs.value = ['Change Password'];
});
</script>

<template>
  <CRow>
    <CCol lg="6" md="8" sm="12">
      <CCard class="mb-4">
        <CCardHeader>
          <div class="d-flex align-items-center gap-2">
            <CIcon :icon="cilLockLocked" />
            <strong>Change Password</strong>
          </div>
        </CCardHeader>

        <CCardBody>
          <p class="text-body-secondary mb-4">Update your admin account password. Please enter your current password to continue.</p>

          <CForm class="row g-3" @submit.prevent="changePassword" novalidate>
            <!-- Current Password -->
            <CCol :xs="12">
              <CFormLabel> Current Password </CFormLabel>

              <div class="input-group">
                <CFormInput
                  v-model="form.current_password"
                  :type="showCurrentPassword ? 'text' : 'password'"
                  placeholder="Enter current password"
                  autocomplete="current-password"
                  :class="{
                    'is-invalid': submitted && isInvalid('current_password'),
                  }"
                  @blur="validateField('current_password')" />

                <CButton type="button" color="secondary" variant="outline" @click="showCurrentPassword = !showCurrentPassword">
                  <CIcon :icon="cilLowVision" />
                </CButton>

                <CFormFeedback invalid>
                  {{ errors.current_password?.message }}
                </CFormFeedback>
              </div>
            </CCol>

            <!-- New Password -->
            <CCol :xs="12">
              <CFormLabel> New Password </CFormLabel>

              <div class="input-group">
                <CFormInput
                  v-model="form.new_password"
                  :type="showNewPassword ? 'text' : 'password'"
                  placeholder="Enter new password"
                  autocomplete="new-password"
                  :class="{
                    'is-invalid': submitted && isInvalid('new_password'),
                  }"
                  @blur="validateField('new_password')" />

                <CButton type="button" color="secondary" variant="outline" @click="showNewPassword = !showNewPassword">
                  <CIcon :icon="cilLowVision" />
                </CButton>

                <CFormFeedback invalid>
                  {{ errors.new_password?.message }}
                </CFormFeedback>
              </div>

              <small class="text-body-secondary"> Minimum 8 characters. </small>
            </CCol>

            <!-- Confirm Password -->
            <CCol :xs="12">
              <CFormLabel> Confirm New Password </CFormLabel>

              <div class="input-group">
                <CFormInput
                  v-model="form.new_password_confirmation"
                  :type="showConfirmPassword ? 'text' : 'password'"
                  placeholder="Confirm new password"
                  autocomplete="new-password"
                  :class="{
                    'is-invalid': submitted && isInvalid('new_password_confirmation'),
                  }"
                  @blur="validateConfirmPassword" />

                <CButton type="button" color="secondary" variant="outline" @click="showConfirmPassword = !showConfirmPassword">
                  <CIcon :icon="cilLowVision" />
                </CButton>

                <CFormFeedback invalid>
                  {{ errors.new_password_confirmation?.message }}
                </CFormFeedback>
              </div>
            </CCol>

            <!-- Buttons -->
            <CCol :xs="12">
              <div class="d-flex gap-2 mt-2">
                <CButton type="submit" color="primary" :disabled="btnLoading">
                  <CSpinner v-if="btnLoading" size="sm" class="me-1" />

                  <CIcon v-else :icon="cilSave" class="me-1" />

                  Update Password
                </CButton>

                <CButton type="button" color="secondary" variant="outline" :disabled="btnLoading" @click="resetForm">
                  <CIcon :icon="cilX" class="me-1" />
                  Clear
                </CButton>
              </div>
            </CCol>
          </CForm>
        </CCardBody>
      </CCard>
    </CCol>
  </CRow>
</template>
