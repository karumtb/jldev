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
    registration_type:'registration',
    product_id:selectProduct?.id,
    name: '',
    mobile_number: '',
    email: '',
    property_type: '',
    postal_address: '',
    site_postal_address: '',

    // Application Details
    e_approval_number: '',
    no_of_coats: '',
    application_method: '',

    // Product Details
    product_name: selectProduct?.product_name,
    authorized_dealer_name: '',
    authorized_dealer_phone: '',
    authorized_dealer_address: '',

    bill_date: '',
    bill_number: '',
    quantity: '',

    shade_name: '',
    shade_code: '',
    batch_number: '',
    manufacturing_date: '',
})

const submitted = ref(false)
const { file, previewUrl, handleFileChange, clearFile,fileBasename } = useFileUpload()

const resetForm = () => {
    Object.assign(form, {
        name: '',
        mobile_number: '',
        email: '',
        property_type: '',
        postal_address: '',
        site_postal_address: '',

        e_approval_number: '',
        no_of_coats: '',
        application_method: '',

        product_name:selectProduct?.product_name,
        authorized_dealer_name: '',
        authorized_dealer_phone: '',
        authorized_dealer_address: '',

        bill_date: '',
        bill_number: '',
        quantity: '',

        shade_name: '',
        shade_code: '',
        batch_number: '',
        manufacturing_date: '',
        invoice_file:'',
        product_id:selectProduct?.id,
        registration_type:'registration',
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

    // Format only date fields
    if (
        (key === 'bill_date' || key === 'manufacturing_date') &&
        value
    ) {
        const momentDate = moment(value)

        if (momentDate.isValid()) {
        formattedValue = momentDate.format('YYYY-MM-DD')
        }
    }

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
const isValidDealerMobile = computed(() => {
    return /^[6-9]\d{9}$/.test(form.authorized_dealer_phone)
})
watch(file, (newFile) => {
  if (newFile) {
    form.invoice_file=newFile;
    // console.log('File Name:', newFile.name)
    // console.log('File Size (bytes):', newFile.size)
    // console.log('File Type:', newFile.type)
  } else {
    console.log('File was removed.')
  }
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
                                Name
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
                                :class="{ 'is-invalid': submitted && !isValidIndianMobile }" />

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
                                }"
                                required

                                />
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
                                Postal Address
                                <span class="required">*</span>
                            </label>

                            <textarea v-model.trim="form.postal_address" class="form-control" rows="4"
                                placeholder="Enter postal address"
                                :class="{ 'is-invalid': submitted && !form.postal_address }" required></textarea>
                            <CFormFeedback invalid v-if="submitted && !form.postal_address"> Postal Address is required.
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

                <!-- ================= Application Details ================= -->

                <div class="form-section">

                    <h3 class="section-title">
                        Application Details
                        <span class="required">*</span>
                    </h3>

                    <div class="row">

                        <div class="col-md-4 mb-3">

                            <label>
                                E-Approval Number
                                <span class="required">*</span>
                            </label>

                            <input v-model.trim="form.e_approval_number" class="form-control"
                                placeholder="Enter approval number"
                                :class="{ 'is-invalid': submitted && !form.e_approval_number }" required />

                            <CFormFeedback invalid v-if="submitted && !form.site_postal_address"> Application Details is
                                required. </CFormFeedback>


                        </div>

                        <div class="col-md-4 mb-3">

                            <label>
                                Number of Coats
                                <span class="required">*</span>
                            </label>

                            <input v-model.trim="form.no_of_coats" type="number" class="form-control"
                                :class="{ 'is-invalid': submitted && !form.no_of_coats }" required />
                            <CFormFeedback invalid v-if="submitted && !form.site_postal_address"> Coats Number is
                                required. </CFormFeedback>

                        </div>

                        <div class="col-md-4 mb-3">

                            <label>
                                Application Method
                                <span class="required">*</span>
                            </label>

                            <select v-model.trim="form.application_method" class="form-control"
                                :class="{ 'is-invalid': submitted && !form.application_method }" required>

                                <option value="">
                                    Select Method
                                </option>

                                <option value="Brush">
                                    Brush
                                </option>

                                <option value="Roller">
                                    Roller
                                </option>

                                <option value="Spray">
                                    Spray
                                </option>

                            </select>
                            <CFormFeedback invalid v-if="submitted && !form.site_postal_address"> Application Method is
                                required. </CFormFeedback>

                        </div>

                    </div>

                </div>

                <!-- ================= Product Details ================= -->

                <div class="form-section">

                    <h3 class="section-title">
                        Product Details
                        <span class="required">*</span>
                    </h3>

                    <div class="row">

                        <div class="col-md-6 mb-3">

                            <label>
                                Product Name
                                <span class="required">*</span>
                            </label>

                            <input v-model.trim="form.product_name" class="form-control"
                                :class="{ 'is-invalid': submitted && !form.product_name }" required/>
                            <CFormFeedback invalid v-if="submitted && !form.site_postal_address"> Product Name is
                                required. </CFormFeedback>

                        </div>

                        <div class="col-md-6 mb-3">

                            <label>
                                Authorized Dealer Name
                                <span class="required">*</span>
                            </label>

                            <input v-model.trim="form.authorized_dealer_name" class="form-control"
                                :class="{ 'is-invalid': submitted && !form.authorized_dealer_name }" required />
                            <CFormFeedback invalid v-if="submitted && !form.site_postal_address"> Authorized Dealer Name
                                is required. </CFormFeedback>

                        </div>

                        <div class="col-md-6 mb-3">

                            <label>
                                Dealer Phone
                                <span class="required">*</span>
                            </label>

                            <input v-model.trim="form.authorized_dealer_phone" class="form-control"
                                  @input="form.authorized_dealer_phone = form.authorized_dealer_phone.replace(/\D/g, '')"
                                :class="{ 'is-invalid':submitted && !isValidDealerMobile }" minlength="10" maxlength="10" required/>
                            <CFormFeedback invalid v-if="submitted && !isValidDealerMobile">Please enter a valid 10-digit
                                mobile number.</CFormFeedback>

                        </div>

                        <div class="col-md-6 mb-3">

                            <label>
                                Dealer Address
                                <span class="required">*</span>
                            </label>

                            <textarea v-model.trim="form.authorized_dealer_address" rows="4" class="form-control"
                                :class="{ 'is-invalid': submitted && !form.authorized_dealer_address }" required></textarea>
                            <CFormFeedback invalid v-if="submitted && !form.authorized_dealer_address"> Dealer Address
                                is required. </CFormFeedback>

                        </div>

                        <div class="col-md-4 mb-3">

                            <label>
                                Bill Date
                                <span class="required">*</span>
                            </label>

                            <CDatePicker v-model:date="form.bill_date" locale="en-US"
                                :class="['form-control', { 'is-invalid': submitted && !form.bill_date }]" required />
                            <CFormFeedback invalid v-if="submitted && !form.bill_date"> Bill Date is required.
                            </CFormFeedback>


                        </div>

                        <div class="col-md-4 mb-3">

                            <label>
                                Bill Number
                                <span class="required">*</span>
                            </label>

                            <input v-model.trim="form.bill_number" class="form-control"
                                :class="{ 'is-invalid': submitted && !form.bill_number }" required />
                            <CFormFeedback invalid v-if="submitted && !form.bill_number"> Bill Number is required.
                            </CFormFeedback>

                        </div>

                        <div class="col-md-4 mb-3">

                            <label>
                                Quantity
                                <span class="required">*</span>
                            </label>

                            <input v-model.trim="form.quantity" type="number" class="form-control"
                                :class="{ 'is-invalid': submitted && !form.quantity }" required/>
                            <CFormFeedback invalid v-if="submitted && !form.quantity"> Quantity is required.
                            </CFormFeedback>

                        </div>

                        <div class="col-md-6 mb-3">

                            <label>
                                Shade Name
                                <span class="required">*</span>
                            </label>

                            <input v-model.trim="form.shade_name" class="form-control"
                                :class="{ 'is-invalid': submitted && !form.shade_name }" required />
                            <CFormFeedback invalid v-if="submitted && !form.shade_name"> Shade Name is required.
                            </CFormFeedback>

                        </div>

                        <div class="col-md-6 mb-3">

                            <label>
                                Shade Code
                                <span class="required">*</span>
                            </label>

                            <input v-model.trim="form.shade_code" class="form-control"
                                :class="{ 'is-invalid': submitted && !form.shade_code }" required />
                            <CFormFeedback invalid v-if="submitted && !form.shade_code"> Shade Code is required.
                            </CFormFeedback>

                        </div>

                        <div class="col-md-6 mb-3">

                            <label>
                                Batch Number
                                <span class="required">*</span>
                            </label>

                            <input v-model.trim="form.batch_number" class="form-control"
                                :class="{ 'is-invalid': submitted && !form.batch_number }" required />
                            <CFormFeedback invalid v-if="submitted && !form.batch_number"> Batch Number is required.
                            </CFormFeedback>

                        </div>

                        <div class="col-md-6 mb-3">

                            <label>
                                Manufacturing Date
                                <span class="required">*</span>
                            </label>


                            <CDatePicker v-model:date="form.manufacturing_date" locale="en-US"
                                :class="['form-control', { 'is-invalid': submitted && !form.manufacturing_date }]" required/>
                            <CFormFeedback invalid v-if="submitted && !form.manufacturing_date"> Manufacturing Date is
                                required. </CFormFeedback>



                        </div>

                        <div class="col-md-12 mb-3">

                            <label>
                                Invoice File
                                <span class="required">*</span>
                            </label>

                            <div class="custom-upload-container">
                                <!-- Hidden Native Input -->
                                <input type="file" @change="(e) => handleFileChange(e, allowedTypes)"
                                    accept=".pdf" ref="invoiceFile" style="display: none" required/>

                                <!-- Your Fully Customized Button -->
                                <button type="button" class="my-custom-btn" @click="triggerUpload">
                                    📤 Upload
                                </button>
                                <!-- File Name -->
                                <span v-if="fileBasename" class="ms-2">
                                {{ fileBasename }}
                                </span>

                            </div>

                            <small class="text-muted">
                                Allowed file types: PDF
                            </small>

                            <CFormFeedback invalid v-if="submitted && !previewUrl"> Invoice File is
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

