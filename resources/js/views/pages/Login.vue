<script setup>
import { reactive, ref, nextTick,onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/adminAxios'
import logo from '@/assets/images/logo.png'
const router = useRouter()
import { cilLockLocked, cilEnvelopeClosed } from '@coreui/icons'

const btnLoading = ref(false)
const submitted = ref(false)

const form = reactive({
    email: '',
    password: '',
})



// ==========================================
// LOGIN
// ==========================================

const login = async (event) => {
    submitted.value = true;
    const formElement = event.currentTarget;
    if (!formElement.checkValidity()) {
        console.log(formElement.checkValidity());
        event.preventDefault()
        event.stopPropagation()
        // Wait for Vue to update the DOM with the '.is-invalid' class
        nextTick(() => {
            const firstErrorEl = formElement.querySelector('.is-invalid, :invalid');
            if (firstErrorEl) {
                firstErrorEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
        return
    }
    btnLoading.value = true

    try {
        const response = await api.post('/login', {
            email: form.email.trim(),
            password: form.password,
        })
        if (response.data.status) {
            // Save JWT token
            if (response.data.data.token) {

                localStorage.setItem(
                    'token',
                    response.data.data.token,
                )
            }

            // Save user
            if (response.data.user) {
                localStorage.setItem(
                    'user',
                    JSON.stringify(response.data.data.user),
                )
            }
            // Redirect dashboard
            router.push('/admin/dashboard')
        }

    } catch (error) {
        console.error(error)


    } finally {
        btnLoading.value = false
    }
}
onMounted(() => {
if(localStorage.getItem('token')){
router.push('/admin/dashboard')
}

})
</script>

<template>
    <div class="wrapper min-vh-100 d-flex flex-row align-items-center">
        <CContainer>
            <CRow class="justify-content-center">
                <CCol :md="8">
                    <CCardGroup>

                        <!-- =====================================
                 LOGIN CARD
            ====================================== -->

                        <CCard class="p-4">
                            <CCardBody>
                                <!-- Logo -->
                                <div class="text-center mb-4">
                                    <img :src="logo" alt="Company Logo" class="login-logo" />
                                </div>
                                <CForm @submit.prevent="login" novalidate>

                                    <h1>Login</h1>

                                    <p class="text-body-secondary">
                                        Sign In to your account
                                    </p>



                                    <!-- =====================================
                       EMAIL
                  ====================================== -->

                                    <CInputGroup class="mb-3">

                                        <CInputGroupText>
                                            <CIcon :icon="cilEnvelopeClosed" />
                                        </CInputGroupText>

                                        <CFormInput v-model.trim.trim="form.email" type="email"
                                            placeholder="Email address" :class="{
                                                'is-invalid':
                                                    submitted &&
                                                    (!form.email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email))
                                            }" required />
                                        <CFormFeedback invalid v-if="submitted && !form.email">
                                            Please enter an email address.
                                        </CFormFeedback>

                                        <CFormFeedback invalid
                                            v-else-if="submitted && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email)">
                                            Please enter a valid email address.
                                        </CFormFeedback>

                                    </CInputGroup>



                                    <!-- =====================================
                       PASSWORD
                  ====================================== -->

                                    <CInputGroup class="mb-3">

                                        <CInputGroupText>
                                            <CIcon :icon="cilLockLocked" />
                                        </CInputGroupText>

                                        <CFormInput v-model.trim="form.password" type="password" placeholder="Password"
                                            autocomplete="current-password"
                                            :class="{ 'is-invalid': submitted && !form.password }" required />
                                        <CFormFeedback invalid v-if="submitted && !form.password">Password is required.
                                        </CFormFeedback>

                                    </CInputGroup>



                                    <!-- =====================================
                       BUTTONS
                  ====================================== -->

                                    <CRow>

                                        <CCol :xs="6">

                                            <CButton type="submit" color="primary" class="px-4" :disabled="btnLoading">

                                                <CSpinner v-if="btnLoading" size="sm" class="me-2" />

                                                {{
                                                    btnLoading
                                                        ? 'Logging in...'
                                                : 'Login'
                                                }}

                                            </CButton>

                                        </CCol>

                                        <CCol :xs="6" class="text-end">

                                            <CButton type="button" color="link" class="px-0">
                                                Forgot password?
                                            </CButton>

                                        </CCol>

                                    </CRow>

                                </CForm>

                            </CCardBody>
                        </CCard>

                        <!-- =====================================
                 REGISTER CARD
            ====================================== -->


                    </CCardGroup>
                </CCol>
            </CRow>
        </CContainer>
    </div>
</template>
<style scoped>
.login-logo {
    width: 180px;
    max-width: 100%;
    height: auto;
}
</style>
