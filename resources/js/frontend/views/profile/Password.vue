<script setup>
import { ref } from 'vue';
import { CFormFeedback, CSpinner } from '@coreui/vue';

import { useFormBuilder } from '@/form/useFormBuilder';
import api from '@/services/axios';
import { useToast } from 'vue-toastification';

const toast = useToast();

const submitted = ref(false);
const btnLoading = ref(false);

// --------------------------------------------------
// PASSWORD PATTERN
// --------------------------------------------------

const passwordPattern = /^(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}$/;

// --------------------------------------------------
// FORM BUILDER
// --------------------------------------------------

const { form, errors, validate, validateField, isInvalid, reset } = useFormBuilder({
  current_password: {
    default: '',
    required: true,
    message: 'Current password is required',
  },

  password: {
    default: '',
    required: true,
    minLength: 8,
    pattern: passwordPattern,
    messages: {
      required: 'New password is required',
      minLength: 'Password must contain at least 8 characters',
      pattern: 'Password must include uppercase, lowercase, number and special character',
    },
  },

  password_confirmation: {
    default: '',
    required: true,
    message: 'Confirm password is required',
  },
});

// --------------------------------------------------
// CONFIRM PASSWORD VALIDATION
// --------------------------------------------------

const validateConfirmPassword = () => {
  validateField('password_confirmation');

  if (!form.password_confirmation) {
    return false;
  }

  if (form.password !== form.password_confirmation) {
    errors.password_confirmation = {
      type: 'match',
      message: 'New password and confirm password do not match',
    };

    return false;
  }

  return true;
};

// --------------------------------------------------
// PASSWORD CHANGE
// --------------------------------------------------

const handlePasswordChange = () => {
  validateField('password');

  if (form.password_confirmation) {
    validateConfirmPassword();
  }
};

// --------------------------------------------------
// FORM VALIDATION
// --------------------------------------------------

const validatePasswordForm = () => {
  submitted.value = true;

  const isFormValid = validate();

  const isPasswordMatched = validateConfirmPassword();

  return isFormValid && isPasswordMatched;
};

// --------------------------------------------------
// RESET FORM
// --------------------------------------------------

const resetForm = () => {
  reset();

  submitted.value = false;
};

// --------------------------------------------------
// UPDATE PASSWORD
// --------------------------------------------------

const savePassword = async () => {
  if (!validatePasswordForm()) {
    return;
  }

  btnLoading.value = true;

  try {
    const payload = {
      current_password: form.current_password,
      password: form.password,
      password_confirmation: form.password_confirmation,
    };

    const response = await api.post('/customer/password/update', payload);

    if (response.data.status) {
      resetForm();

      toast.success(response.data.message || 'Password updated successfully.');
    } else {
      toast.error(response.data.message || 'Unable to update password.');
    }
  } catch (error) {
    console.error('Password Update Error:', error);

    if (error.response?.status === 422) {
      const validationErrors = error.response.data.errors || {};

      Object.keys(validationErrors).forEach((field) => {
        if (errors[field] !== undefined) {
          errors[field] = {
            type: 'server',
            message: validationErrors[field][0],
          };
        }
      });

      submitted.value = true;

      toast.error(error.response.data.message || 'Please check your submitted details.');
    } else {
      toast.error(error.response?.data?.message || 'Something went wrong. Please try again.');
    }
  } finally {
    btnLoading.value = false;
  }
};
</script>

<template>
  <!-- PAGE HEADING -->
  <div class="content-heading">
    <div>
      <h3>Change Password</h3>
      <p>Keep your account secure with a strong password.</p>
    </div>
  </div>

  <!-- PASSWORD FORM -->
  <div class="content-card">
    <form @submit.prevent="savePassword" novalidate>
      <div class="form-grid">
        <!-- CURRENT PASSWORD -->
        <div class="form-group full-width mb-0">
          <label>Current Password</label>

          <input
            type="password"
            v-model="form.current_password"
            placeholder="Enter current password"
            autocomplete="current-password"
            class="form-control"
            :class="{
              'is-invalid': submitted && isInvalid('current_password'),
            }"
            @input="validateField('current_password')" />

          <CFormFeedback v-if="submitted && isInvalid('current_password')" invalid>
            {{ errors.current_password?.message || errors.current_password }}
          </CFormFeedback>
        </div>

        <!-- NEW PASSWORD -->
        <div class="form-group full-width mb-0">
          <label>New Password</label>

          <input
            type="password"
            v-model="form.password"
            placeholder="Enter new password"
            autocomplete="new-password"
            class="form-control"
            :class="{
              'is-invalid': submitted && isInvalid('password'),
            }"
            @input="handlePasswordChange" />

          <CFormFeedback v-if="submitted && isInvalid('password')" invalid>
            {{ errors.password?.message || errors.password }}
          </CFormFeedback>

          <small v-else class="text-muted"> Minimum 8 characters, including uppercase, lowercase, number and special character. </small>
        </div>

        <!-- CONFIRM PASSWORD -->
        <div class="form-group full-width mb-0">
          <label>Confirm New Password</label>

          <input
            type="password"
            v-model="form.password_confirmation"
            placeholder="Confirm new password"
            autocomplete="new-password"
            class="form-control"
            :class="{
              'is-invalid': submitted && isInvalid('password_confirmation'),
            }"
            @input="validateConfirmPassword" />

          <CFormFeedback v-if="submitted && isInvalid('password_confirmation')" invalid>
            {{ errors.password_confirmation?.message || errors.password_confirmation }}
          </CFormFeedback>
        </div>
      </div>

      <!-- SUBMIT BUTTON -->
      <button type="submit" class="primary-btn mt-4" :disabled="btnLoading">
        <span v-if="btnLoading">
          Please Wait
          <CSpinner size="sm" class="ms-1" />
        </span>

        <span v-else> UPDATE PASSWORD </span>
      </button>
    </form>
  </div>
</template>
