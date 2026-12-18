<script setup>
import { ref, watch } from 'vue';
import { CFormFeedback, CSpinner } from '@coreui/vue';

import { useFormBuilder } from '@/form/useFormBuilder';
import api from '@/services/axios';
import { useToast } from 'vue-toastification';

const props = defineProps({
  user: {
    type: Object,
    default: () => ({}),
  },
});

const emit = defineEmits(['update-user']);

const toast = useToast();

const submitted = ref(false);
const btnLoading = ref(false);

// --------------------------------------------------
// FORM BUILDER
// Same fields as Signup page
// --------------------------------------------------

const { form, errors, validate, validateField, isInvalid, patchValue } = useFormBuilder({
  id: {
    default: null,
    required: false,
  },

  name: {
    default: '',
    required: true,
    message: 'Name is required',
  },

  company_name: {
    default: '',
    required: false,
  },

  phone_number: {
    default: '',
    required: true,
    pattern: /^\d{10}$/,
    messages: {
      required: 'Phone number is required',
      pattern: 'Please enter a valid 10-digit phone number',
    },
  },

  email: {
    default: '',
    required: true,
    email: true,
    messages: {
      required: 'Email address is required',
      email: 'Please enter a valid email address',
    },
  },
});

// --------------------------------------------------
// POPULATE FORM
// --------------------------------------------------

const populateForm = (user) => {
  if (!user) return;

  patchValue({
    id: user.id ?? null,
    name: user.name ?? '',
    company_name: user.company_name ?? '',
    phone_number: user.phone_number ?? '',
    email: user.email ?? '',
  });
};

watch(
  () => props.user,
  (user) => {
    populateForm(user);
  },
  {
    immediate: true,
    deep: true,
  }
);

// --------------------------------------------------
// PHONE NUMBER CHANGE
// --------------------------------------------------

const handlePhoneChange = () => {
  form.phone_number = String(form.phone_number || '')
    .replace(/\D/g, '')
    .slice(0, 10);

  validateField('phone_number');
};

// --------------------------------------------------
// FORM VALIDATION
// --------------------------------------------------

const validateProfileForm = () => {
  submitted.value = true;

  return validate();
};

// --------------------------------------------------
// UPDATE PROFILE
// --------------------------------------------------

const saveProfile = async () => {
  if (!validateProfileForm()) {
    toast.error('Please check your submitted details.');
    return;
  }

  btnLoading.value = true;

  try {
    const payload = {
      id: form.id,
      name: form.name.trim(),
      company_name: form.company_name?.trim() || '',
      phone_number: form.phone_number,
      email: form.email.trim(),
    };

    const response = await api.post('/customer/profile/update', payload);

    if (response.data.status) {
      const updatedUser = response?.data?.data?.user;

      // Replace localStorage with complete API response
      console.log(updatedUser);
      localStorage.setItem('auth_user', JSON.stringify(updatedUser));

      // Update form with latest user information
      populateForm(updatedUser);

      // Update parent component
      emit('update-user', updatedUser);

      submitted.value = false;

      toast.success(response.data.message || 'Profile updated successfully.');
    } else {
      toast.error(response.data.message || 'Unable to update profile.');
    }
  } catch (error) {
    console.error('Profile Update Error:', error);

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
  <!-- PROFILE PAGE HEADING -->
  <div class="content-heading">
    <div>
      <h3>Account Details</h3>
      <p>Update your personal information.</p>
    </div>
  </div>

  <!-- PROFILE FORM -->
  <div class="content-card">
    <form @submit.prevent="saveProfile" novalidate>
      <div class="form-grid">
        <!-- NAME -->
        <div class="form-group mb-0">
          <label>YOUR NAME</label>

          <input
            type="text"
            v-model.trim="form.name"
            class="form-control"
            :class="{
              'is-invalid': submitted && isInvalid('name'),
            }"
            @input="validateField('name')" />

          <CFormFeedback v-if="submitted && isInvalid('name')" invalid>
            {{ errors.name?.message || errors.name }}
          </CFormFeedback>
        </div>

        <!-- COMPANY NAME -->
        <div class="form-group mb-0">
          <label>COMPANY NAME</label>

          <input type="text" v-model.trim="form.company_name" class="form-control" @input="validateField('company_name')" />

          <CFormFeedback v-if="submitted && isInvalid('company_name')" invalid>
            {{ errors.company_name?.message || errors.company_name }}
          </CFormFeedback>
        </div>

        <!-- PHONE NUMBER -->
        <div class="form-group mb-0">
          <label>PHONE NUMBER</label>

          <input
            type="text"
            v-model="form.phone_number"
            maxlength="10"
            inputmode="numeric"
            class="form-control"
            :class="{
              'is-invalid': submitted && isInvalid('phone_number'),
            }"
            @input="handlePhoneChange" />

          <CFormFeedback v-if="submitted && isInvalid('phone_number')" invalid>
            {{ errors.phone_number?.message || errors.phone_number }}
          </CFormFeedback>
        </div>

        <!-- EMAIL ADDRESS -->
        <div class="form-group mb-0">
          <label>EMAIL ADDRESS</label>

          <input
            type="email"
            v-model.trim="form.email"
            class="form-control"
            :class="{
              'is-invalid': submitted && isInvalid('email'),
            }"
            @input="validateField('email')" />

          <CFormFeedback v-if="submitted && isInvalid('email')" invalid>
            {{ errors.email?.message || errors.email }}
          </CFormFeedback>
        </div>
      </div>

      <!-- SAVE BUTTON -->
      <button type="submit" class="primary-btn mt-4" :disabled="btnLoading">
        <span v-if="btnLoading">
          Saving...
          <CSpinner size="sm" class="ms-1" />
        </span>

        <span v-else> SAVE CHANGES </span>
      </button>
    </form>
  </div>
</template>
