<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue';
import { CFormFeedback, CSpinner } from '@coreui/vue';

import { useRouter } from 'vue-router';
import { useToast } from 'vue-toastification';

import api from '@/services/axios';

// --------------------------------------------------
// PROPS
// --------------------------------------------------

const props = defineProps({
  userId: {
    type: [Number, String],
    required: true,
  },
  otpType: {
    type: String,
    default: 'email_verification',
  },
});

const emit = defineEmits(['back', 'verified']);

const router = useRouter();
const toast = useToast();

// --------------------------------------------------
// STATES
// --------------------------------------------------

const otp = ref(['', '', '', '', '', '']);

const otpInputs = ref([]);

const loading = ref(false);
const resendLoading = ref(false);

const submitted = ref(false);
const otpError = ref('');

const remainingSeconds = ref(300);
const timer = ref(null);

// --------------------------------------------------
// COMPUTED
// --------------------------------------------------

const otpValue = computed(() => otp.value.join(''));

const isExpired = computed(() => remainingSeconds.value <= 0);

const formattedTime = computed(() => {
  const minutes = Math.floor(remainingSeconds.value / 60);
  const seconds = remainingSeconds.value % 60;

  return `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
});

const canVerify = computed(() => {
  return otpValue.value.length === 6 && !isExpired.value && !loading.value;
});

// --------------------------------------------------
// TIMER
// --------------------------------------------------

const startTimer = () => {
  clearInterval(timer.value);

  remainingSeconds.value = 300;

  timer.value = setInterval(() => {
    if (remainingSeconds.value > 0) {
      remainingSeconds.value--;
    } else {
      clearInterval(timer.value);
    }
  }, 1000);
};

// --------------------------------------------------
// OTP INPUT HANDLING
// --------------------------------------------------

const handleInput = (index, event) => {
  const value = event.target.value.replace(/\D/g, '');

  otp.value[index] = value.slice(-1);

  otpError.value = '';

  if (otp.value[index] && index < 5) {
    nextTick(() => {
      otpInputs.value[index + 1]?.focus();
    });
  }
};

// --------------------------------------------------
// KEYBOARD NAVIGATION
// --------------------------------------------------

const handleKeydown = (index, event) => {
  if (event.key === 'Backspace') {
    if (!otp.value[index] && index > 0) {
      otpInputs.value[index - 1]?.focus();
    }
  }

  if (event.key === 'ArrowLeft' && index > 0) {
    otpInputs.value[index - 1]?.focus();
  }

  if (event.key === 'ArrowRight' && index < 5) {
    otpInputs.value[index + 1]?.focus();
  }
};

// --------------------------------------------------
// PASTE OTP
// --------------------------------------------------

const handlePaste = (event) => {
  event.preventDefault();

  const pastedValue = event.clipboardData.getData('text').replace(/\D/g, '').slice(0, 6);

  if (!pastedValue) return;

  otp.value = Array.from({ length: 6 }, (_, index) => pastedValue[index] || '');

  otpError.value = '';

  const focusIndex = Math.min(pastedValue.length, 5);

  nextTick(() => {
    otpInputs.value[focusIndex]?.focus();
  });
};

// --------------------------------------------------
// VALIDATION
// --------------------------------------------------

const validateOtp = () => {
  submitted.value = true;

  if (otpValue.value.length !== 6) {
    otpError.value = 'Please enter the complete 6-digit OTP.';
    return false;
  }

  if (isExpired.value) {
    otpError.value = 'OTP has expired. Please resend a new OTP.';
    return false;
  }

  otpError.value = '';

  return true;
};

// --------------------------------------------------
// VERIFY OTP API
// --------------------------------------------------

const verifyOtp = async () => {
  if (loading.value) return;

  if (!validateOtp()) {
    return;
  }

  loading.value = true;

  try {
    const response = await api.post('/auth/verify-otp', {
      user_id: Number(props.userId),
      otp: otpValue.value,
      otp_type: props.otpType,
    });

    if (response.data.status) {
      clearInterval(timer.value);

      toast.success(response.data.message || 'Email verified successfully.');

      emit('verified', response.data);

      router.push('/sign-in');
    } else {
      otpError.value = response.data.message || 'Invalid OTP.';

      toast.error(otpError.value);
    }
  } catch (error) {
    console.error('OTP Verification Error:', error);

    if (error.response?.status === 422) {
      otpError.value = error.response.data.message || 'Invalid or expired OTP.';

      toast.error(otpError.value);
    } else {
      toast.error(error.response?.data?.message || 'OTP verification failed. Please try again.');
    }
  } finally {
    loading.value = false;
  }
};

// --------------------------------------------------
// RESEND OTP API
// --------------------------------------------------

const resendOtp = async () => {
  if (resendLoading.value) return;

  resendLoading.value = true;

  try {
    const response = await api.post('/auth/resend-otp', {
      user_id: Number(props.userId),
      otp_type: props.otpType,
    });

    if (response.data.status) {
      toast.success(response.data.message || 'New OTP sent successfully.');

      otp.value = ['', '', '', '', '', ''];

      otpError.value = '';
      submitted.value = false;

      startTimer();

      nextTick(() => {
        otpInputs.value[0]?.focus();
      });
    } else {
      toast.error(response.data.message || 'Unable to resend OTP.');
    }
  } catch (error) {
    console.error('Resend OTP Error:', error);

    toast.error(error.response?.data?.message || 'Unable to resend OTP. Please try again.');
  } finally {
    resendLoading.value = false;
  }
};

// --------------------------------------------------
// BACK TO SIGNUP
// --------------------------------------------------

const backToSignup = () => {
  clearInterval(timer.value);
  emit('back');
};

// --------------------------------------------------
// INITIALIZATION
// --------------------------------------------------

onMounted(() => {
  startTimer();

  nextTick(() => {
    otpInputs.value[0]?.focus();
  });
});

onUnmounted(() => {
  clearInterval(timer.value);
});
</script>

<template>
  <div class="frontend-page frontend-createaccount otp-page">
    <section class="create-an-account">
      <div class="container">
        <div class="row sign-in_middel justify-content-center">
          <div class="col-xxl-5 col-xl-6 col-lg-7 col-md-10 col-sm-12">
            <form class="create-your-account otp-card" @submit.prevent="verifyOtp" novalidate>
              <div class="create-an-account-textBox">
                <!-- HEADING -->
                <h6>EMAIL VERIFICATION</h6>

                <h2>Verify Your Email</h2>

                <p class="otp-description">We've sent a 6-digit verification code to your email address.</p>

                <p class="otp-email">
                  {{ props.email }}
                </p>

                <!-- OTP INPUT -->
                <div class="otp-input-wrapper">
                  <input
                    v-for="(_, index) in otp"
                    :key="index"
                    :ref="(el) => (otpInputs[index] = el)"
                    v-model="otp[index]"
                    type="text"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    maxlength="1"
                    class="otp-input"
                    :class="{
                      'is-invalid': submitted && !!otpError,
                    }"
                    :disabled="loading || isExpired"
                    :aria-label="`OTP digit ${index + 1}`"
                    @input="handleInput(index, $event)"
                    @keydown="handleKeydown(index, $event)"
                    @paste="handlePaste" />
                </div>

                <!-- OTP ERROR -->
                <div v-if="otpError" class="otp-error">
                  {{ otpError }}
                </div>

                <!-- COUNTDOWN -->
                <div class="otp-timer">
                  <template v-if="!isExpired">
                    OTP expires in:

                    <strong>
                      {{ formattedTime }}
                    </strong>
                  </template>

                  <template v-else>
                    <span class="otp-expired"> Your OTP has expired. </span>
                  </template>
                </div>

                <!-- VERIFY BUTTON -->
                <div class="otp-button-wrapper">
                  <button type="submit" class="create_bt" :disabled="!canVerify">
                    <span v-if="loading"> Please Wait <CSpinner size="sm" class="me-1" /> </span>

                    <span v-else> VERIFY OTP </span>
                  </button>
                </div>

                <!-- RESEND OTP -->
                <div class="otp-resend">
                  <p>Didn't receive the verification code?</p>

                  <button type="button" class="otp-resend-btn" :disabled="resendLoading" @click="resendOtp">
                    <span v-if="resendLoading"> Sending... </span>

                    <span v-else> Resend OTP </span>
                  </button>
                </div>

                <!-- BACK TO SIGNUP -->
                <div class="login-box">
                  <p class="login-text">
                    <button type="button" class="otp-back-btn" @click="backToSignup">Back</button>
                  </p>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped></style>
