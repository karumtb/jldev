<script setup>
import { ref } from 'vue';
import { CFormFeedback, CSpinner } from '@coreui/vue';

import api from '@/services/axios';
import { useFormBuilder } from '@/form/useFormBuilder';
import { useToast } from 'vue-toastification';
import VerifyOtp from './VerifyOtp.vue';
import { useRouter } from 'vue-router';

const toast = useToast();
const router = useRouter();

const btnLoading = ref(false);
const submitted = ref(false);
const otp_required = ref(false);
const otpUser = ref(null);
import { getRedirectUrl, clearRedirectUrl } from '../router/authRedirect.js'; // FORM
// --------------------------------------------------

const { form, errors, validate, validateField, isInvalid } = useFormBuilder({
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
    message: 'Password is required',
  },
});

// --------------------------------------------------
// FORM VALIDATION
// --------------------------------------------------

const validateLoginForm = () => {
  submitted.value = true;

  return validate();
};

// --------------------------------------------------
// LOGIN
// --------------------------------------------------

const submitLogin = async () => {
  if (btnLoading.value) return;

  if (!validateLoginForm()) {
    return;
  }

  btnLoading.value = true;

  try {
    const payload = {
      email: form.email.trim(),
      password: form.password,
    };

    const response = await api.post('/auth/login', payload);

    if (response.data.status) {
      handleLoginSuccess(response.data);
    }
  } catch (error) {
    console.error('Login Error:', error);

    const response = error.response;
    const result = response?.data || {};

    // ----------------------------------------------
    // OTP REQUIRED
    // ----------------------------------------------

    if (result.otp_required === true) {
      const userId = result.user_id || result.data?.user_id || result.data?.user?.id;

      if (!userId) {
        toast.error('User ID missing from OTP response.');
        return;
      }

      otpUser.value = {
        user_id: userId,
        email: result.email || form.email,
        otp_type: result.otp_type || 'email_verification',
      };

      otp_required.value = true;

      toast.info(result.message || 'Please verify your email address.');

      return;
    }

    // ----------------------------------------------
    // VALIDATION ERRORS
    // ----------------------------------------------

    if (response?.status === 422) {
      const validationErrors = result.errors || {};

      Object.keys(validationErrors).forEach((field) => {
        if (errors[field] !== undefined) {
          errors[field] = {
            type: 'server',
            message: validationErrors[field][0],
          };
        }
      });

      submitted.value = true;

      toast.error(result.message || 'Please check your login details.');
    } else {
      toast.error(result.message || 'Invalid email or password.');
    }
  } finally {
    btnLoading.value = false;
  }
};

// --------------------------------------------------
// LOGIN SUCCESS
// --------------------------------------------------

const handleLoginSuccess = (result) => {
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
  console.log(redirectPath);

  clearRedirectUrl();

  if (redirectPath) {
    router.push(redirectPath);
  } else {
    router.push('/');
  }

  toast.success(result.message || 'Login successful.');

  // Redirect after successful login
};

// --------------------------------------------------
// OTP VERIFIED
// --------------------------------------------------

const handleOtpVerified = async () => {
  otp_required.value = false;

  // Retry login after OTP verification
  await submitLogin();
};
</script>

<template>
  <div class="frontend-page frontend-sign-in" v-if="!otp_required">
    <section class="sign-in_section pb-0">
      <div class="container">
        <div class="row sign-in_middel">
          <div class="col-xxl-6 col-xl-6 col-lg-8 col-md-12 col-sm-12">
            <form class="sign-in" @submit.prevent="submitLogin" novalidate>
              <div class="from_list">
                <h6>ACCOUNT SIGN IN</h6>

                <h2>Welcome Back</h2>

                <p>Sign in for account pricing, RFQ history, and order tracking.</p>

                <!-- EMAIL -->
                <div>
                  <label for="email-address">EMAIL ADDRESS</label>

                  <input
                    id="email-address"
                    v-model.trim="form.email"
                    type="email"
                    name="email"
                    autocomplete="email"
                    class="form-control"
                    :class="{
                      'is-invalid': submitted && isInvalid('email'),
                    }"
                    @input="validateField('email')" />

                  <CFormFeedback v-if="submitted && isInvalid('email')" invalid>
                    {{ errors.email.message }}
                  </CFormFeedback>
                </div>

                <!-- PASSWORD -->
                <div>
                  <label for="password">PASSWORD</label>

                  <input
                    id="password"
                    v-model="form.password"
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    class="form-control"
                    :class="{
                      'is-invalid': submitted && isInvalid('password'),
                    }"
                    @input="validateField('password')" />

                  <CFormFeedback v-if="submitted && isInvalid('password')" invalid>
                    {{ errors.password.message }}
                  </CFormFeedback>
                </div>

                <!-- FORGOT PASSWORD -->
                <div class="forgot-password">
                  <router-link class="Forgot" to="/forgot-password"> Forgot password? </router-link>
                </div>

                <!-- SUBMIT BUTTON -->
                <div>
                  <button type="submit" class="sign_bt" :disabled="btnLoading">
                    <span v-if="btnLoading">
                      Please Wait
                      <CSpinner size="sm" class="me-1" />
                    </span>

                    <span v-else> SIGN IN </span>
                  </button>
                </div>

                <!-- SIGN UP -->
                <h4>NEW HERE?</h4>

                <router-link class="create" to="/create-account"> CREATE AN ACCOUNT </router-link>
              </div>
            </form>
          </div>
        </div>
      </div>
    </section>
  </div>

  <!-- OTP VERIFICATION -->
  <VerifyOtp
    v-else
    :user-id="otpUser.user_id"
    :email="otpUser.email"
    :otp-type="otpUser.otp_type"
    @verified="handleLoginSuccess"
    @back="otp_required = false" />
</template>
