<script setup>

import { reactive, ref, computed,nextTick,watch} from 'vue'
import { CDatePicker } from '@coreui/vue-pro'
import '@coreui/coreui-pro/dist/css/coreui.css'
import api from '@/services/axios'
import { useToast } from 'vue-toastification'
import { cilArrowCircleLeft } from '@coreui/icons'
const toast = useToast();
import { useRouter } from 'vue-router'
import moment from 'moment';
const router = useRouter()

const btnLoading = ref(false)

const invoiceFile = ref(null)
const vDate = ref(new Date());
import { useFileUpload } from '@/services/useFileUpload'

const options = {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
    weekday: 'long',
}
const allowedTypes = [
    'application/pdf',

]
const selectProduct = JSON.parse(localStorage.getItem('selectProduct'));

const form = reactive({
    // User Details
    registration_type:'site-visit',
    name: '',
    mobile_number: '',
    email: '',
    property_type: '',
    site_postal_address: '',

})

const submitted = ref(false)

const resetForm = () => {
    Object.assign(form, {
        registration_type:'site-visit',
        name: '',
        mobile_number: '',
        email: '',
        property_type: '',
        site_postal_address: '',
        })

    invoiceFile.value = null
}

const submitForm = async (event) => {
    submitted.value = true;
    const formElement = event.currentTarget

    if (!formElement.checkValidity()) {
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
    const formData = new FormData()
    Object.entries(form).forEach(([key, value]) => {
    let formattedValue = value



    formData.append(key, formattedValue ?? '')
    })


    try {
        const response = await api.post('/billing/store', formData);

        if (response.data.status == true) {
            toast.success(response.data.message);
            resetForm();
            router.push('/pages/warranty')
        }


    } catch (error) {

        if (error.response) {
            toast.error(error.response.data.message || 'Something went wrong.')
        } else {
            toast.error('Network Error')
        }

    }
    finally {
        btnLoading.value = false
    }
}
const goBack = () => {
    router.back()
}

const triggerUpload = () => {
    invoiceFile.value.click()
}
const isValidIndianMobile = computed(() => {
    return /^[6-9]\d{9}$/.test(form.mobile_number)
})

</script>
<template>
    <div class="warranty-page">

        <div class="container warranty-container">

            <!-- Header -->
            <div class="page-title text-center">
                <h2>Warranty Registration</h2>

                <p>
                    Please fill in the details below to register your product warranty.
                </p>
            </div>

            <form novalidate :validated="validated" @submit.prevent="submitForm">

                <!-- ================= User Details ================= -->

                <div class="form-section">

                    <h3 class="section-title">
                        User Details
                    </h3>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label>
                                Project Name
                                <span class="required">*</span>
                            </label>

                            <input v-model.trim="form.name" type="text" class="form-control" placeholder="Enter full name"
                                required :class="{ 'is-invalid': submitted && !form.name }" />
                            <CFormFeedback invalid v-if="submitted && !form.name">Name is required. </CFormFeedback>
                        </div>

                        <div class="col-md-6 mb-3">

                            <label>
                                Mobile Number
                                <span class="required">*</span>
                            </label>

                            <input v-model.trim="form.mobile_number" type="text" class="form-control" maxlength="10" required
                                @input="form.mobile_number = form.mobile_number.replace(/\D/g, '')"
                                :class="{ 'is-invalid': submitted && !isValidIndianMobile }"  />

                            <CFormFeedback invalid v-if="submitted && !isValidIndianMobile">
                                Please enter a valid 10-digit Indian mobile number.
                            </CFormFeedback>

                        </div>

                        <div class="col-md-6 mb-3">

                            <label>
                                Email Address
                                <span class="required">*</span>
                            </label>

                            <input v-model.trim="form.email" type="email" class="form-control"
                                placeholder="Enter email address" :class="{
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

                        </div>

                        <div class="col-md-6 mb-3">

                            <label>
                                Property Type
                                <span class="required">*</span>
                            </label>

                            <select v-model.trim="form.property_type" class="form-control"
                                :class="{ 'is-invalid': submitted && !form.property_type }" required>

                                <option value="">
                                    Select Property Type
                                </option>

                                <option value="Residential">
                                    Residential
                                </option>

                                <option value="Commercial">
                                    Commercial
                                </option>

                            </select>
                            <CFormFeedback invalid v-if="submitted && !form.property_type">Property Type is required.
                            </CFormFeedback>

                        </div>


                        <div class="col-md-6 mb-3">

                            <label>
                                Site Postal Address
                                <span class="required">*</span>
                            </label>

                            <textarea v-model.trim="form.site_postal_address" class="form-control" rows="4"
                                placeholder="Enter site postal address"
                                :class="{ 'is-invalid': submitted && !form.site_postal_address }" required></textarea>
                            <CFormFeedback invalid v-if="submitted && !form.site_postal_address"> Site Postal Address is
                                required. </CFormFeedback>

                        </div>

                    </div>

                </div>



                <!-- Buttons -->

                <div class="text-end mt-4">
                    <button type="button" class="btn btn-warning me-2 warranty-btn" @click="goBack">
                        <CIcon :icon="cilArrowCircleLeft" />
                        Back

                    </button>
                    <button type="reset" class="btn btn-secondary me-2 warranty-btn">
                        Reset
                    </button>

                    <button type="submit" class="btn btn-danger warranty-btn"  :disabled="btnLoading">
                       <CSpinner
                          v-if="btnLoading"
                          size="sm"
                          class="me-2"
                        />

                        {{
                          btnLoading
                            ? 'Submiting ...'
                            : ' Submit Registration'
                        }}
                    </button>

                </div>

            </form>

        </div>

    </div>
</template>
<style scoped src="@/assets/warranty-form.css"></style>

