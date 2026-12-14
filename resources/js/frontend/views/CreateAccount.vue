<script setup>
import { ref } from 'vue';
import { CFormFeedback, CSpinner } from '@coreui/vue';

import api from '@/services/axios';
import { useFormBuilder } from '@/form/useFormBuilder';
import { useToast } from 'vue-toastification';
import VerifyOtp from './VerifyOtp.vue';
const toast = useToast();
import { getRedirectUrl, clearRedirectUrl } from '../router/authRedirect.js'; // FORM
import { useRouter } from 'vue-router';

const router = useRouter();

const btnLoading = ref(false);
const submitted = ref(false);
const termsError = ref('');
const otpUser = ref(null);

// Strong password validation
const passwordPattern = /^(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}$/;
const otp_required = ref(false);
// --------------------------------------------------
// FORM
// --------------------------------------------------

const { form, errors, validate, validateField, isInvalid, reset } = useFormBuilder({
  name: {
    default: '',
    required: true,
    message: 'Name is required',
  },

  company_name: {
    default: '',
    required: false,
    message: 'Company name is required',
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

  password: {
    default: '',
    required: true,
    minLength: 8,
    pattern: passwordPattern,
    messages: {
      required: 'Password is required',
      minLength: 'Password must contain at least 8 characters',
      pattern: 'Password must include uppercase, lowercase, number and special character',
    },
  },

  password_confirmation: {
    default: '',
    required: true,
    message: 'Confirm password is required',
  },

  // Terms handled separately
  terms: {
    default: false,
    required: false,
  },
});

// --------------------------------------------------
// TERMS VALIDATION
// --------------------------------------------------

const validateTerms = () => {
  if (!form.terms) {
    termsError.value = 'Please agree to the Terms of Use and Privacy Policy.';

    return false;
  }

  termsError.value = '';

  return true;
};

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
      message: 'Password and confirm password do not match',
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

const validateRegistrationForm = () => {
  submitted.value = true;

  const isFormValid = validate();

  const isPasswordMatched = validateConfirmPassword();

  const isTermsAccepted = validateTerms();

  return isFormValid && isPasswordMatched && isTermsAccepted;
};

// --------------------------------------------------
// RESET FORM
// --------------------------------------------------

const resetForm = () => {
  reset();

  submitted.value = false;
  termsError.value = '';
};

// --------------------------------------------------
// REGISTER ACCOUNT
// --------------------------------------------------

const submitRegistration = async () => {
  if (!validateRegistrationForm()) {
    return;
  }
  btnLoading.value = true;

  try {
    const payload = {
      name: form.name.trim(),
      company_name: form.company_name?.trim() || '',
      phone_number: form.phone_number,
      email: form.email.trim(),
      password: form.password,
      password_confirmation: form.password_confirmation,
      terms: form.terms,
    };

    const response = await api.post('/auth/signup', payload);

    if (response.data.status) {
      otp_required.value = true;
      otpUser.value = {
        user_id: response.data?.data?.user_id,
      };

      toast.success(response.data.message || 'Account created successfully.');
      resetForm();
    } else {
      toast.error(response.data.message || 'Unable to create your account.');
    }
  } catch (error) {
    console.error('Registration Error:', error);

    if (error.response?.status === 422) {
      const validationErrors = error.response.data.errors || {};

      Object.keys(validationErrors).forEach((field) => {
        if (field === 'terms') {
          termsError.value = validationErrors[field][0];
          return;
        }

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
const handleLoginSuccess = (result) => {
  console.log(result);
  const token = result.data?.token;
  const user = result.data?.user;

  if (!token) {
    toast.error('Authentication token was not returned.');
    return;
  }

  // Save authentication details
  localStorage.setItem('auth_token', token);

  if (user) {
    localStorage.setItem('auth_user', JSON.stringify(user));
  }

  const redirectPath = getRedirectUrl();

  clearRedirectUrl();

  if (redirectPath) {
    router.push(redirectPath);
  } else {
    router.push('/');
  }

  toast.success(result.message);

  // Redirect after successful login
};
</script>

<template>
  <div class="frontend-page frontend-createaccount" v-if="!otp_required">
    <section class="create-an-account pb-0">
      <div class="container">
        <div class="row sign-in_middel">
          <div class="col-xxl-6 col-xl-6 col-lg-8 col-md-12 col-sm-12">
            <form class="create-your-account" @submit.prevent="submitRegistration" novalidate>
              <div class="create-an-account-textBox">
                <h6>ACCOUNT SIGN UP</h6>

                <h2>Create Your Account</h2>

                <p>Takes about a minute — no credit card required.</p>

                <div class="row create-gap">
                  <!-- NAME -->
                  <div class="col-xxl-6 col-xl-6 col-lg-6 col-md-12">
                    <div class="account_detailesBox">
                      <label for="your-name">YOUR NAME</label>

                      <input
                        id="your-name"
                        v-model.trim="form.name"
                        type="text"
                        name="name"
                        class="form-control"
                        :class="{
                          'is-invalid': submitted && isInvalid('name'),
                        }"
                        @input="validateField('name')" />

                      <CFormFeedback v-if="submitted && isInvalid('name')" invalid>
                        {{ errors.name.message }}
                      </CFormFeedback>
                    </div>
                  </div>

                  <!-- COMPANY NAME -->
                  <div class="col-xxl-6 col-xl-6 col-lg-6 col-md-12">
                    <div class="account_detailesBox">
                      <label for="company-name">COMPANY NAME</label>

                      <input
                        id="company-name"
                        v-model.trim="form.company_name"
                        type="text"
                        name="company_name"
                        class="form-control"
                        :class="{
                          'is-invalid': submitted && isInvalid('company_name'),
                        }"
                        @input="validateField('company_name')" />

                      <CFormFeedback v-if="submitted && isInvalid('company_name')" invalid>
                        {{ errors.company_name.message }}
                      </CFormFeedback>
                    </div>
                  </div>

                  <!-- PHONE NUMBER -->
                  <div class="col-xxl-6 col-xl-6 col-lg-6 col-md-12">
                    <div class="account_detailesBox">
                      <label for="phone-number">PHONE NUMBER</label>

                      <input
                        id="phone-number"
                        v-model="form.phone_number"
                        type="text"
                        name="phone_number"
                        maxlength="10"
                        inputmode="numeric"
                        class="form-control"
                        :class="{
                          'is-invalid': submitted && isInvalid('phone_number'),
                        }"
                        @input="
                          form.phone_number = form.phone_number.replace(/\D/g, '').slice(0, 10);
                          validateField('phone_number');
                        " />

                      <CFormFeedback v-if="submitted && isInvalid('phone_number')" invalid>
                        {{ errors.phone_number.message }}
                      </CFormFeedback>
                    </div>
                  </div>

                  <!-- EMAIL -->
                  <div class="col-xxl-6 col-xl-6 col-lg-6 col-md-12">
                    <div class="account_detailesBox">
                      <label for="email">EMAIL ADDRESS</label>

                      <input
                        id="email"
                        v-model.trim="form.email"
                        type="email"
                        name="email"
                        class="form-control"
                        :class="{
                          'is-invalid': submitted && isInvalid('email'),
                        }"
                        @input="validateField('email')" />

                      <CFormFeedback v-if="submitted && isInvalid('email')" invalid>
                        {{ errors.email.message }}
                      </CFormFeedback>
                    </div>
                  </div>

                  <!-- PASSWORD -->
                  <div class="col-12">
                    <div class="account_detailesBox">
                      <label for="password-set">PASSWORD</label>

                      <input
                        id="password-set"
                        v-model="form.password"
                        type="password"
                        name="password"
                        autocomplete="new-password"
                        class="form-control"
                        :class="{
                          'is-invalid': submitted && isInvalid('password'),
                        }"
                        @input="handlePasswordChange" />

                      <CFormFeedback v-if="submitted && isInvalid('password')" invalid>
                        {{ errors.password.message }}
                      </CFormFeedback>

                      <small v-else class="text-muted">
                        Minimum 8 characters, including uppercase, lowercase, number and special character.
                      </small>
                    </div>
                  </div>

                  <!-- CONFIRM PASSWORD -->
                  <div class="col-12">
                    <div class="account_detailesBox">
                      <label for="confirm-password"> CONFIRM PASSWORD </label>

                      <input
                        id="confirm-password"
                        v-model="form.password_confirmation"
                        type="password"
                        name="password_confirmation"
                        autocomplete="new-password"
                        class="form-control"
                        :class="{
                          'is-invalid': submitted && isInvalid('password_confirmation'),
                        }"
                        @input="validateConfirmPassword" />

                      <CFormFeedback v-if="submitted && isInvalid('password_confirmation')" invalid>
                        {{ errors.password_confirmation.message }}
                      </CFormFeedback>
                    </div>
                  </div>

                  <!-- TERMS AND CONDITIONS -->
                  <div class="col-12">
                    <div class="terms-wrapper">
                      <div class="form-check">
                        <input
                          id="terms"
                          v-model="form.terms"
                          type="checkbox"
                          name="terms"
                          class="form-check-input"
                          :class="{
                            'is-invalid': submitted && !!termsError,
                          }"
                          @change="validateTerms" />

                        <label for="terms" class="form-check-label"> I agree to the I agree to the Terms of Use and Privacy Policy </label>
                      </div>

                      <CFormFeedback v-if="submitted && termsError" invalid class="d-block">
                        {{ termsError }}
                      </CFormFeedback>
                    </div>
                  </div>

                  <!-- SUBMIT BUTTON -->
                  <div class="col-12">
                    <div>
                      <button type="submit" class="create_bt" :disabled="btnLoading">
                        <span v-if="btnLoading">Please Wait <CSpinner size="sm" class="me-1" /> </span>

                        <span v-else> CREATE ACCOUNT </span>
                      </button>
                    </div>
                  </div>
                </div>

                <!-- SIGN IN -->
                <div class="login-box">
                  <p class="login-text">
                    Already have an account?

                    <router-link class="already-sign" to="/sign-in"> Sign in </router-link>
                  </p>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </section>
  </div>
  <VerifyOtp
    v-else
    :user-id="otpUser.user_id"
    :email="otpUser.email"
    :otp-type="otpUser.otp_type"
    @back="otp_required = true"
    @verified="handleLoginSuccess" />
</template>
