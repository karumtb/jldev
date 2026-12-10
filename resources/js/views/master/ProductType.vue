<script setup>
import { ref, reactive, onMounted, computed, nextTick } from 'vue'

import api from '@/services/adminAxios'
import { loadingStore } from '@/services/loading'
import { useBreadcrumb } from '@/services/useBreadcrumb'
import { allowDecimal } from '@/utils/input'
const { breadcrumbs } = useBreadcrumb()

import {
    CRow,
    CCol,
    CCard,
    CCardHeader,
    CCardBody,
    CForm,
    CFormLabel,
    CFormInput,
    CFormFeedback,
    CButton,
    CSpinner,
} from '@coreui/vue'

import CIcon from '@coreui/icons-vue'

import {
    cilPencil,
    cilTrash,
    cilPlus,
    cilSave,
    cilX,
} from '@coreui/icons'

import Swal from 'sweetalert2'
import { useToast } from 'vue-toastification'

const toast = useToast()

/*
|--------------------------------------------------------------------------
| State
|--------------------------------------------------------------------------
*/

const masters = ref([])

const loading = computed(() => loadingStore.loading)

const btnLoading = ref(false)

const submitted = ref(false)


const validated = ref(false)

const editMode = ref(false)

const editingId = ref(null)


/*
|--------------------------------------------------------------------------
| Form
|--------------------------------------------------------------------------
*/

const form = reactive({
    id: null,
    name: null,
    sort_order:null

})


/*
|--------------------------------------------------------------------------
| Get Master Data
|--------------------------------------------------------------------------
*/

const getMasters = async () => {



    try {

        const response = await api.post('/master/list', { type: "product_type" })

        masters.value = response.data.data || []

    } catch (error) {

        console.error(error)

        toast.error(
            error.response?.data?.message ||
            'Unable to load data.'
        )

    } finally {


    }

}


/*
|--------------------------------------------------------------------------
| Reset Form
|--------------------------------------------------------------------------
*/

const resetForm = () => {
     Object.assign(form, {
        id: null,
        name: null,
        sort_order:null

    })

    editingId.value = null

    editMode.value = false

    validated.value = false

}


/*
|--------------------------------------------------------------------------
| Add New
|--------------------------------------------------------------------------
*/

const addNew = () => {

    resetForm()

}


/*
|--------------------------------------------------------------------------
| Edit
|--------------------------------------------------------------------------
*/

const editMaster = (item) => {

    Object.assign(form, item)

    editingId.value = item.id

    editMode.value = true

    validated.value = false

}


/*
|--------------------------------------------------------------------------
| Save
|--------------------------------------------------------------------------
*/

const saveMaster = async (event) => {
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

    validated.value = true

    btnLoading.value = true

    try {

        const response = await api.post(
            '/master/save',
            {
                ...form,
                type: 'product_type'
            }
        )
         submitted.value = false;

        if (response.data.status) {

            toast.success(
                response.data.message ||
                'Saved successfully.'
            )

            resetForm()

            await getMasters()

        } else {

            toast.error(
                response.data.message ||
                'Unable to save data.'
            )

        }

    } catch (error) {

        console.error(error)

        toast.error(
            error.response?.data?.message ||
            'Something went wrong.'
        )

    } finally {

        btnLoading.value = false;

    }

}


/*
|--------------------------------------------------------------------------
| Delete
|--------------------------------------------------------------------------
*/

const deleteMaster = (id) => {

    Swal.fire({

        title: 'Are you sure?',

        text: 'You will not be able to recover this record!',

        icon: 'warning',

        showCancelButton: true,

        confirmButtonText: 'Yes, delete it!',

        cancelButtonText: 'Cancel',

    }).then(async (result) => {

        if (!result.isConfirmed) {
            return
        }

        try {

            const response = await api.post(
                '/master/remove',
                {
                    id: id,
                    type:'product_type'
                }
            )

            if (response.data.status) {

                toast.success(
                    response.data.message ||
                    'Deleted successfully.'
                )

                if (editingId.value === id) {

                    resetForm()

                }

                await getMasters()

            } else {

                toast.error(
                    response.data.message ||
                    'Unable to delete data.'
                )

            }

        } catch (error) {

            console.error(error)

            toast.error(
                error.response?.data?.message ||
                'Unable to delete data.'
            )

        }

    })

}


/*
|--------------------------------------------------------------------------
| Mounted
|--------------------------------------------------------------------------
*/

onMounted(() => {
    breadcrumbs.value = ['Product Type']
    getMasters()

})
</script>


<template>

    <CRow>

        <!-- ====================================================== -->
        <!-- FORM -->
        <!-- ====================================================== -->

        <CCol :lg="4" :md="5" :sm="12">

            <CCard class="mb-4">

                <CCardHeader>

                    <div class="d-flex justify-content-between align-items-center">

                        <strong>
                            {{ editMode ? 'Edit Product Type' : 'Add Product Type' }}
                        </strong>

                        <CButton v-if="editMode" color="secondary" variant="outline" size="sm" @click="addNew">

                            <CIcon :icon="cilX" class="me-1" />

                            New

                        </CButton>

                    </div>

                </CCardHeader>


                <CCardBody>

                    <CForm class="row g-3 needs-validation" novalidate :validated="validated"
                        @submit.prevent="saveMaster">

                        <!-- Name -->

                        <CCol :md="12">

                            <CFormLabel>
                                Name
                            </CFormLabel>

                            <input id="formName" v-model.trim="form.name" type="text" required class="form-control"
                                :class="{ 'is-invalid': submitted && !form.name }"/>

                            <CFormFeedback invalid>
                                This field is required.
                            </CFormFeedback>

                            <CFormLabel>
                                Sort Order
                            </CFormLabel>

                            <input v-model.trim="form.sort_order" type="number" required class="form-control"
                                :class="{ 'is-invalid': submitted && !form.sort_order }" />

                            <CFormFeedback invalid>
                                Please provide a Sort Order.
                            </CFormFeedback>

                        </CCol>


                        <!-- Buttons -->

                        <CCol :xs="12">

                            <div class="d-flex gap-2">

                                <CButton type="submit" color="primary" :disabled="btnLoading">

                                    <CSpinner v-if="btnLoading" size="sm" class="me-1" />

                                    <CIcon v-else :icon="cilSave" class="me-1" />

                                    {{ editMode ? 'Update' : 'Save' }}

                                </CButton>


                                <CButton type="button" color="secondary" variant="outline" :disabled="btnLoading"
                                    @click="resetForm">

                                    <CIcon :icon="cilX" class="me-1" />

                                    Clear

                                </CButton>

                            </div>

                        </CCol>

                    </CForm>

                </CCardBody>

            </CCard>

        </CCol>


        <!-- ====================================================== -->
        <!-- LISTING -->
        <!-- ====================================================== -->

        <CCol :lg="8" :md="7" :sm="12">

            <CCard class="mb-4">

                <CCardHeader>

                    <div class="d-flex justify-content-between align-items-center">

                        <strong>
                              Product Type Lists
                        </strong>

                        <CButton color="primary" @click="addNew">

                            <CIcon :icon="cilPlus" class="me-1" />

                            Add New

                        </CButton>

                    </div>

                </CCardHeader>


                <CCardBody>

                    <div class="table-responsive position-relative">

                        <!-- Loader Overlay -->


                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 70px;" class="text-center">#</th>
                                    <th>Name</th>

                                    <th>Sort Order</th>
                                    <th style="width: 150px;" class="text-center">Action</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr v-if="!loading && masters.length === 0">
                                    <td colspan="4" class="text-center py-4">
                                        No records found.
                                    </td>
                                </tr>

                                <tr v-for="(item, index) in masters" :key="item.id" v-show="!loading">
                                    <td class="text-center">
                                        {{ index + 1 }}
                                    </td>

                                    <td>
                                        {{ item.name }}
                                    </td>


                                    <td>
                                        {{ item.sort_order }}
                                    </td>

                                    <td class="text-center">
                                        <CButton color="warning" variant="outline" size="sm" class="me-2"
                                            @click="editMaster(item)">
                                            <CIcon :icon="cilPencil" />
                                        </CButton>

                                        <CButton color="danger" variant="outline" size="sm"
                                            @click="deleteMaster(item.id)">
                                            <CIcon :icon="cilTrash" />
                                        </CButton>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                         <div v-if="loading" class="table-loader">
                            <CSpinner />
                        </div>
                    </div>


                </CCardBody>

            </CCard>

        </CCol>

    </CRow>

</template>
