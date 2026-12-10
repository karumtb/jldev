<script setup>
import { ref, reactive, computed, nextTick, onMounted, watch, toRaw } from 'vue';

import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import 'vue-skeletor/dist/vue-skeletor.css';
import Select from 'primevue/select';

import {
  CRow,
  CCol,
  CCard,
  CCardHeader,
  CCardBody,
  CForm,
  CFormLabel,
  CFormFeedback,
  CButton,
  CSpinner,
  CTab,
  CTabContent,
  CTabList,
  CTabPanel,
  CTabs,
} from '@coreui/vue';

import CIcon from '@coreui/icons-vue';
import { cilPlus, cilTrash, cilPencil, cilSave, cilX, cilCloudUpload, cilImage, cilSearch, cilReload, cilDelete } from '@coreui/icons';

import { useRoute, useRouter } from 'vue-router';
import { useToast } from 'vue-toastification';
import { useFormBuilder } from '@/form/useFormBuilder';
import { useFileUpload } from '@/services/useMultiFileUpload';
import api from '@/services/adminAxios';
import { loadingStore } from '@/services/loading';
import { useBreadcrumb } from '@/services/useBreadcrumb';
import Swal from 'sweetalert2';

import Treeselect from 'vue3-treeselect';
import 'vue3-treeselect/dist/vue3-treeselect.css';
import { Ckeditor } from '@ckeditor/ckeditor5-vue';
import { ClassicEditor, Essentials, Paragraph, Heading, Bold, Italic, Link, List } from 'ckeditor5';
import 'ckeditor5/ckeditor5.css';
import { Skeletor } from 'vue-skeletor';

const router = useRouter();
const route = useRoute();
const toast = useToast();
const { breadcrumbs } = useBreadcrumb();

/*
|--------------------------------------------------------------------------
| State
|--------------------------------------------------------------------------
*/
const loading = computed(() => loadingStore.loading);
const products = ref([]);
const product_attributes = ref([]);
const attributeSearch = ref('');
const attributesLoading = ref(false);
const attributeRequestId = ref(0);

const btnLoading = ref(false);
const submitted = ref(false);
const validated = ref(false);
const activeTab = ref('basic');
const formSection = ref(null);
const featured_image_preview = ref(null);
const totalRecords = ref(0);
const treeSelectKey = ref(0);
const deleted_photos = ref([]);

const editMode = computed(() => !!route.params.id);

const editorConfig = {
  licenseKey: 'GPL',
  plugins: [Essentials, Paragraph, Heading, Bold, Italic, Link, List],
  toolbar: ['heading', '|', 'bold', 'italic', 'link', '|', 'bulletedList', 'numberedList', '|', 'undo', 'redo'],
};

const allowedImageTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];

/*
|--------------------------------------------------------------------------
| Product Form
|--------------------------------------------------------------------------
|
| IMPORTANT:
| - featured_image = ONE main product image
| - additional_photo = MULTIPLE PRODUCT-LEVEL additional photos
| - variants = ONLY variant data; no images are stored here
|--------------------------------------------------------------------------
*/
const { form, errors, validate, validateField, isInvalid, reset, patchValue } = useFormBuilder({
  id: { default: null, required: false },

  category_id: {
    default: null,
    required: true,
    message: 'Category is required',
  },

  product_type_id: {
    default: null,
    required: true,
    message: 'Product Type is required',
  },
  brand_id: {
    default: null,
    required: true,
    message: 'Brand is required',
  },

  name: {
    default: null,
    required: true,
    message: 'Product Name is required',
  },

  model_no: { default: '', required: false },

  price: {
    default: 0,
    required: false,
    min: 0,
    messages: { required: 'Price is required', min: 'Price must be at least 1' },
  },

  short_description: {
    default: '',
    required: true,
    message: 'Short Description is required',
  },

  description: {
    default: '',
    required: true,
    message: 'Description is required',
  },

  featured_image: { default: '', required: true },

  featured_image_preview: { default: null, required: false },

  additional_photo: { default: [], required: false },

  is_featured: { default: false, required: false },
  status: { default: true, required: false },
  sort_order: {
    default: 0,
    required: true,
    min: 1,
    messages: { required: 'Sort Order is required', min: 'Sort Order must be at least 1' },
  },
  specifications: { default: [], required: false },
  seo_title: { default: null, required: false },
  meta_description: { default: null, required: false },
  meta_keywords: { default: null, required: false },
  variants: {
    default: [],
    required: false,
    message: 'At least one product variant is required',
  },
});
/*
|--------------------------------------------------------------------------
| Featured Image Upload
|--------------------------------------------------------------------------
| useFileUpload is a multiple-file uploader internally.
| For Featured Image we use only featuredFiles[0].
|--------------------------------------------------------------------------
*/
const { files: featuredFiles, handleMultipleFileChange: handleFeaturedFileChange, removeFile: removeFeaturedFile } = useFileUpload();

const featuredFileInput = ref(null);
const featuredImageDetail = ref(null);
const additional_photos = reactive([]);

const triggerFeaturedUpload = () => {
  featuredFileInput.value?.click();
};
watch(
  () => featuredFiles,
  (newfeaturedFiles) => {
    if (newfeaturedFiles.length > 0) {
      featuredImageDetail.value = toRaw(newfeaturedFiles[0]);

      if (featuredImageDetail.value?.response?.image) {
        form.featured_image = featuredImageDetail.value.response.image;
      }
    } else {
      form.featured_image = null;
      featuredImageDetail.value = null;

      console.log('Featured image removed.');
    }

    // Revalidate after upload or removal
    if (submitted.value) {
      validateField('featured_image');
    }
  },
  {
    deep: true,
  }
);

/*
|--------------------------------------------------------------------------
| Product Additional Photos
|--------------------------------------------------------------------------
| New additional photos are managed ONLY by useFileUpload().
|
| Existing database photos are kept in form.additional_photo.
| They are not copied into additionalFiles because additionalFiles is the
| uploader queue and removeAdditionalFile() owns that queue.
|--------------------------------------------------------------------------
*/
const {
  files: additionalFiles,
  handleMultipleFileChange: handleAdditionalFileChange,
  removeFile: removeAdditionalFile,
  clearFile: clearAdditionalFile,
} = useFileUpload();

const additionalFileInput = ref(null);

const triggerAdditionalUpload = () => {
  additionalFileInput.value?.click();
};
watch(
  () => additionalFiles,
  (newadditionalFiles) => {
    const images = toRaw(newadditionalFiles)
      .filter((item) => item?.response?.status == true)
      .map((item) => item?.response?.image);

    if (images.length > 0) {
      form.additional_photo = [...new Set([...form.additional_photo, ...images])];
    }
  },
  {
    deep: true,
  }
);

/*
|--------------------------------------------------------------------------
| Remove Existing Additional Photo
|--------------------------------------------------------------------------
| Existing database photos are removed from form.additional_photo.
| Laravel can then update the database from the submitted array.
|--------------------------------------------------------------------------
*/
const removeAdditionalPhoto = (imageIndex, path) => {
  deleted_photos.value.push(path);
  additional_photos.splice(imageIndex, 1);
};
/*
|--------------------------------------------------------------------------
| Variant Form
|--------------------------------------------------------------------------
|
| NO IMAGE FIELD IS PRESENT HERE.
| Variants contain only variant information.
|--------------------------------------------------------------------------
*/
const {
  form: variantForm,
  errors: variantErrors,
  validate: validateVariant,
  validateField: validateVariantField,
  isInvalid: isVariantInvalid,
  reset: resetVariant,
  patchValue: patchVariantValue,
} = useFormBuilder({
  id: { default: null, required: false },

  sku: {
    default: '',
    required: true,
    message: 'SKU is required',
  },

  barcode: { default: '', required: false },
  price: { default: 0, required: true, min: 0, messages: { required: 'Price is required', min: 'Price must be at least 0' } },
  stock_quantity: {
    default: 0,
    required: true,
    min: 0,
    messages: { required: 'Stock Quantity is required', min: 'Stock Quantity must be at least 1' },
  },
  specifications: { default: {}, required: false },
  status: { default: true, required: false },
  sort_order: { default: 0, required: false, min: 0 },
  product_attributes: {
    default: [],
    required: false,
  },
});

const showVariantForm = ref(false);
const editingVariantIndex = ref(null);

/*
|--------------------------------------------------------------------------
| Dynamic Product Attributes
|--------------------------------------------------------------------------
| Attributes are independent from category and are optional.
| Only attributes with a value are included in the variant payload.
|--------------------------------------------------------------------------
*/
const variantAttributeErrors = reactive({});

const clearVariantAttributeErrors = () => {
  Object.keys(variantAttributeErrors).forEach((key) => {
    delete variantAttributeErrors[key];
  });
};

const getAttributeName = (attribute) => attribute?.name || attribute?.label || 'Attribute';

const getAttributeValue = (attributeId) => {
  const item = (variantForm.product_attributes || []).find((entry) => Number(entry.product_attribute_id) === Number(attributeId));

  return item?.value;
};

const isEmptyAttributeValue = (value) => {
  if (value === null || value === undefined) return true;
  if (typeof value === 'string') return !value.trim();
  if (Array.isArray(value)) return value.length === 0;
  return false;
};

const clearAttributeError = (attributeId) => {
  if (attributeId !== null && attributeId !== undefined) {
    delete variantAttributeErrors[attributeId];
  }
};

// Dynamic attributes are optional, so this function only clears a stale error.
const validateDynamicAttribute = (attribute) => {
  clearAttributeError(attribute?.id);
  return true;
};

const isDynamicAttributeInvalid = (attributeId) => !!variantAttributeErrors[attributeId];

const getDynamicAttributeError = (attributeId) => variantAttributeErrors[attributeId] || '';

const validateDynamicAttributes = () => {
  clearVariantAttributeErrors();
  return true;
};

const attributeCount = computed(() => product_attributes.value.length);

const filteredProductAttributes = computed(() => {
  const search = attributeSearch.value.trim().toLowerCase();

  if (!search) {
    return product_attributes.value;
  }

  return product_attributes.value.filter((attribute) => {
    const name = getAttributeName(attribute).toLowerCase();

    return name.includes(search);
  });
});

const selectedAttributeCount = computed(() => {
  if (!Array.isArray(variantForm.product_attributes)) {
    return 0;
  }

  return variantForm.product_attributes.filter((attribute) => !isEmptyAttributeValue(attribute?.value)).length;
});

const getCleanProductAttributes = () => {
  if (!Array.isArray(variantForm.product_attributes)) {
    return [];
  }

  return variantForm.product_attributes
    .filter((attribute) => !isEmptyAttributeValue(attribute?.value))
    .map((attribute) => ({
      product_attribute_id: attribute.product_attribute_id,
      value: attribute.value,
    }));
};

/*
|--------------------------------------------------------------------------
| Product Specifications / Additional Features
|--------------------------------------------------------------------------
| Product specifications are stored as a SINGLE ARRAY of strings.
| Example:
| specifications: ['Aluminium Oxide', 'Resin Bond', 'Industrial Grade']
|--------------------------------------------------------------------------
*/
/*
|--------------------------------------------------------------------------
| Product Specifications / Additional Features
|--------------------------------------------------------------------------
| Specifications are stored as a single array of strings.
|
| Example:
| specifications: [
|   "Aluminium Oxide",
|   "Resin Bond",
|   "Industrial Grade"
| ]
|--------------------------------------------------------------------------
*/

const createSpecificationRow = () => '';

const specificationErrors = reactive({});

const clearSpecificationErrors = () => {
  Object.keys(specificationErrors).forEach((key) => {
    delete specificationErrors[key];
  });
};

const normalizeSpecifications = (value) => {
  if (!value) {
    return [];
  }

  let specifications = value;

  if (typeof specifications === 'string') {
    try {
      specifications = JSON.parse(specifications);
    } catch (error) {
      return specifications.trim() ? [specifications.trim()] : [];
    }
  }

  if (Array.isArray(specifications)) {
    return specifications
      .map((item) => {
        if (typeof item === 'string') {
          return item.trim();
        }

        // Support old { name, value } records.
        if (item && typeof item === 'object') {
          const name = String(item.name ?? item.key ?? '').trim();
          const itemValue = String(item.value ?? '').trim();

          if (name && itemValue) {
            return `${name}: ${itemValue}`;
          }

          return name || itemValue;
        }

        return '';
      })
      .filter(Boolean);
  }

  // Support old { key: value } format.
  if (typeof specifications === 'object' && specifications !== null) {
    return Object.entries(specifications)
      .map(([name, itemValue]) => {
        const key = String(name).trim();
        const valueText = itemValue === null || itemValue === undefined ? '' : String(itemValue).trim();

        if (key && valueText) {
          return `${key}: ${valueText}`;
        }

        return key || valueText;
      })
      .filter(Boolean);
  }

  return [];
};

const addSpecification = () => {
  form.specifications.push(createSpecificationRow());

  // Remove old indexes because array indexes may have changed.
  clearSpecificationErrors();
};

const removeSpecification = (index) => {
  form.specifications.splice(index, 1);

  clearSpecificationErrors();

  if (submitted.value) {
    validateSpecifications();
  }
};

const validateSpecifications = () => {
  clearSpecificationErrors();

  // Specifications are optional.
  if (!Array.isArray(form.specifications) || form.specifications.length === 0) {
    return true;
  }

  let valid = true;
  const seen = new Set();

  form.specifications.forEach((item, index) => {
    const specification = String(item ?? '').trim();

    // Empty row.
    if (!specification) {
      specificationErrors[index] = 'Specification is required';
      valid = false;
      return;
    }

    // Duplicate row (case-insensitive).
    const key = specification.toLowerCase();

    if (seen.has(key)) {
      specificationErrors[index] = 'Specification must be unique';
      valid = false;
    }

    seen.add(key);
  });

  return valid;
};

const buildSpecificationsPayload = () => {
  return (form.specifications || []).map((item) => String(item ?? '').trim()).filter(Boolean);
};
/*
|--------------------------------------------------------------------------
| Remove Additional Photo
|--------------------------------------------------------------------------
*/
const handleRemoveAdditionalFile = async (index) => {
  const deletedFile = await removeAdditionalFile(index);
  if (deletedFile) {
    // Do whatever you need with the deleted file
    // Example:
    const fileIndex = form.additional_photo.findIndex((item) => item == deletedFile);
    form.additional_photo.splice(fileIndex, 1);
  }
};
/*
|--------------------------------------------------------------------------
| Master Data
|--------------------------------------------------------------------------
*/

const categories = ref([]);
const productTypes = ref([]);
const brands = ref([]);

/*
|--------------------------------------------------------------------------
| Load Product
|--------------------------------------------------------------------------
*/
const loadProduct = async (id = route.params.id) => {
  if (!id) {
    return;
  }

  try {
    const response = await api.post('/product/view', {
      id,
    });

    const product = response.data.data;
    additional_photos.push(...(product?.additional_photo_preview || []));
    patchValue({
      ...product,
      specifications: normalizeSpecifications(product.specifications),
      variants: (product.variants || []).map((variant, index) => ({
        ...variant,
        product_attributes: variant.product_attributes || [],
      })),
    });

    featured_image_preview.value = product.featured_image_preview;

    form.featured_image = product.featured_image || '';

    // Load attributes for the saved Product Type without clearing saved values.
    await getproductAttributes(product.product_type_id);

    nextTick(() => {
      treeSelectKey.value++;
    });

    formSection.value?.$el?.scrollIntoView({
      behavior: 'smooth',
    });
  } catch (error) {
    console.error(error);
    toast.error(error.response?.data?.message || 'Unable to load product.');
  }
};

/*
|--------------------------------------------------------------------------
| Add Variant
|--------------------------------------------------------------------------
*/
const addVariant = () => {
  resetVariant();
  clearVariantAttributeErrors();
  attributeSearch.value = '';
  editingVariantIndex.value = null;
  showVariantForm.value = true;
};

/*
|--------------------------------------------------------------------------
| Edit Variant
|--------------------------------------------------------------------------
*/
const editVariant = (index) => {
  const variant = form.variants[index];

  if (!variant) {
    return;
  }

  patchVariantValue(JSON.parse(JSON.stringify(variant)));
  clearVariantAttributeErrors();
  attributeSearch.value = '';
  editingVariantIndex.value = index;
  showVariantForm.value = true;
};

/*
|--------------------------------------------------------------------------
| Save Variant To Form
|--------------------------------------------------------------------------
*/
const saveVariant = () => {
  submitted.value = true;

  const baseValid = validateVariant();
  const attributesValid = validateDynamicAttributes();
  console.log(baseValid);
  console.log(attributesValid);
  if (!baseValid || !attributesValid) {
    nextTick(() => {
      const firstError = document.querySelector('.variant-form .is-invalid, .variant-form .dynamic-attribute-error');

      firstError?.scrollIntoView({
        behavior: 'smooth',
        block: 'center',
      });
    });

    return;
  }

  const variant = JSON.parse(JSON.stringify(variantForm));
  variant.product_attributes = getCleanProductAttributes();

  if (editingVariantIndex.value !== null) {
    form.variants[editingVariantIndex.value] = variant;
  } else {
    variant.sort_order = form.variants.length;
    form.variants.push(variant);
  }

  showVariantForm.value = false;
  submitted.value = false;
  clearVariantAttributeErrors();
  resetVariant();
};

/*
|--------------------------------------------------------------------------
| Remove Variant
|--------------------------------------------------------------------------
*/
const removeVariant = (index, id) => {
  Swal.fire({
    title: 'Are you sure?',
    text: 'You will not be able to recover this record!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it!',
    cancelButtonText: 'Cancel',
  }).then(async (result) => {
    if (!result.isConfirmed) {
      return;
    }

    try {
      const response = await api.post('/product/variant/remove', { id });

      if (response.data.status) {
        toast.success(response.data.message || 'Deleted successfully.');
        form.variants.splice(index, 1);
      }
    } catch (error) {
      console.error(error);
      toast.error(error.response?.data?.message || 'Unable to delete data.');
    }
  });
};

/*
|--------------------------------------------------------------------------
| Product Attributes
|--------------------------------------------------------------------------
| Attributes are loaded using the selected product_type_id.
| Existing variant attribute values are retained when loading edit data.
|--------------------------------------------------------------------------
*/
const onCategorySelect = () => {
  // Category selection does not control product attributes.
  clearVariantAttributeErrors();
};

const getproductAttributes = async (productTypeId) => {
  const requestId = ++attributeRequestId.value;

  if (!productTypeId) {
    product_attributes.value = [];
    attributesLoading.value = false;
    return;
  }

  attributesLoading.value = true;

  try {
    const response = await api.post('/product/attribute', {
      product_type_id: productTypeId,
    });

    // Ignore an older response if the user changed Product Type meanwhile.
    if (requestId !== attributeRequestId.value) return;

    if (response.data.status) {
      product_attributes.value = response.data.data?.attributes || [];
    } else {
      product_attributes.value = [];
      toast.error(response.data.message || 'Unable to load product attributes.');
    }
  } catch (error) {
    console.error(error);

    if (requestId === attributeRequestId.value) {
      product_attributes.value = [];
      toast.error(error.response?.data?.message || 'Unable to load product attributes.');
    }
  } finally {
    if (requestId === attributeRequestId.value) {
      attributesLoading.value = false;
    }
  }
};

/**
 * Fetch attributes whenever the Product Type dropdown changes.
 * Old type-specific values are removed from variants to avoid stale payloads.
 */
const handleProductTypeChange = async () => {
  const productTypeId = form.product_type_id;

  product_attributes.value = [];
  attributeSearch.value = '';
  clearVariantAttributeErrors();

  if (Array.isArray(form.variants)) {
    form.variants.forEach((variant) => {
      variant.product_attributes = [];
    });
  }

  variantForm.product_attributes = [];

  await getproductAttributes(productTypeId);
};

const getVariantAttribute = (product_attribute_id) => {
  if (!Array.isArray(variantForm.product_attributes)) {
    variantForm.product_attributes = [];
  }

  let attribute = variantForm.product_attributes.find((item) => Number(item.product_attribute_id) === Number(product_attribute_id));

  if (!attribute) {
    attribute = {
      product_attribute_id,
      value: null,
    };

    variantForm.product_attributes.push(attribute);
  }

  return attribute;
};

/*
|--------------------------------------------------------------------------
| Product Validation
|--------------------------------------------------------------------------
*/
const validateProductForm = (event) => {
  submitted.value = true;

  // Specification validation must run before the generic form validator.
  const specificationsValid = validateSpecifications();

  if (!specificationsValid) {
    console.log('Not A valid Spece');
    activeTab.value = 'basic';

    nextTick(() => {
      const firstSpecificationError = document.querySelector('.specification-error');

      firstSpecificationError?.scrollIntoView({
        behavior: 'smooth',
        block: 'center',
      });
    });

    return false;
  }

  // Validate specifications first so the inline error is displayed.

  if (!validate()) {
    console.log('Valid Failed');
    event?.preventDefault?.();
    event?.stopPropagation?.();

    nextTick(() => {
      const formElement = event?.currentTarget;
      const firstErrorEl = formElement?.querySelector('.is-invalid, :invalid') || document.querySelector('.is-invalid, :invalid');

      firstErrorEl?.scrollIntoView({
        behavior: 'smooth',
        block: 'center',
      });
    });

    return false;
  }

  if (!form.featured_image) {
    activeTab.value = 'basic';
    toast.error('Featured Image is required.');
    return false;
  }

  return true;
};

/*
|--------------------------------------------------------------------------
| Save Product
|--------------------------------------------------------------------------
*/
const saveProduct = async (event) => {
  if (!validateProductForm(event)) {
    return;
  }

  btnLoading.value = true;

  try {
    // Product additional photos are sent at product level.
    // Newly uploaded photos come from useFileUpload().
    // There is deliberately NO variant image payload here.
    const payload = {
      ...toRaw(form),
      deleted_photos: additional_photos,
    };

    const response = await api.post('/product/save', payload);

    if (response.data.status) {
      toast.success(response.data.message || 'Product saved successfully.');

      if (!editMode.value) {
        resetForm();
      }

      getProducts();
    } else {
      toast.error(response.data.message || 'Unable to save product.');
    }
  } catch (error) {
    console.error(error);
    toast.error(error.response?.data?.message || 'Something went wrong.');
  } finally {
    btnLoading.value = false;
    submitted.value = false;
  }
};

/*
|--------------------------------------------------------------------------
| Reset
|--------------------------------------------------------------------------
*/
const resetForm = async () => {
  reset();
  resetVariant();
  showVariantForm.value = false;
  editingVariantIndex.value = null;
  featured_image_preview.value = null;
  additional_photos.splice(0, additional_photos.length);
  form.specifications = [];
  featuredImageDetail.value = null;
  deleted_photos.value = [];
  submitted.value = false;
  validated.value = false;
  activeTab.value = 'basic';
  nextTick(() => {
    treeSelectKey.value++;
  });
  clearAdditionalFile();
  clearVariantAttributeErrors();
  clearSpecificationErrors();
  attributeSearch.value = '';

  // Invalidate pending requests so they cannot repopulate attributes after reset.
  attributeRequestId.value++;
  attributesLoading.value = false;
  product_attributes.value = [];
};

/*
|--------------------------------------------------------------------------
| Masters
|--------------------------------------------------------------------------
*/
const getMasters = async () => {
  try {
    const response = await api.post('/all-master', {});

    if (response.data.status) {
      const masters = response.data.data || {};

      categories.value = masters.categories || [];
      productTypes.value = masters.product_types || [];
      brands.value = masters.brands || [];
    }
  } catch (error) {
    console.error(error);
    toast.error(error.response?.data?.message || 'Unable to load master data.');
  }
};

/*
|--------------------------------------------------------------------------
| Product Listing
|--------------------------------------------------------------------------
*/
const defaultFilters = {
  keyword: '',
  category_id: null,
  product_type_id: '',
};

const filters = reactive({ ...defaultFilters });

const lazyParams = ref({
  first: 0,
  rows: 10,
  page: 0,
});

const getProducts = async () => {
  try {
    const page = lazyParams.value.page + 1;

    const response = await api.post('/product/index', {
      page,
      per_page: lazyParams.value.rows,
      ...filters,
    });

    const result = response.data.data || {};

    products.value = result.data || [];
    totalRecords.value = result.total || 0;
  } catch (error) {
    console.error('Product Error:', error);
  }
};

const onPage = (event) => {
  lazyParams.value = {
    first: event.first,
    rows: event.rows,
    page: event.page,
  };

  getProducts();
};

const searchFilters = () => {
  lazyParams.value.page = 0;
  lazyParams.value.first = 0;
  getProducts();
};

const resetFilters = () => {
  lazyParams.value.page = 0;
  lazyParams.value.first = 0;
  Object.assign(filters, defaultFilters);
  getProducts();
};

/*
|--------------------------------------------------------------------------
| Add New
|--------------------------------------------------------------------------
*/
const addNew = async () => {
  await resetForm();

  formSection.value?.$el?.scrollIntoView({
    behavior: 'smooth',
  });
};

/*
|--------------------------------------------------------------------------
| Delete Product
|--------------------------------------------------------------------------
*/
const deleteProduct = (id) => {
  Swal.fire({
    title: 'Are you sure?',
    text: 'You will not be able to recover this record!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, delete it!',
    cancelButtonText: 'Cancel',
  }).then(async (result) => {
    if (!result.isConfirmed) {
      return;
    }

    try {
      const response = await api.post('/product/remove', {
        id,
      });

      if (response.data.status) {
        toast.success(response.data.message || 'Deleted successfully.');
        getProducts();
      }
    } catch (error) {
      console.error(error);
      toast.error(error.response?.data?.message || 'Unable to delete data.');
    }
  });
};

/*
|--------------------------------------------------------------------------
| Mounted
|--------------------------------------------------------------------------
*/
onMounted(async () => {
  breadcrumbs.value = ['Product'];

  await getMasters();

  if (editMode.value) {
    await loadProduct();
  }

  await getProducts();
});
</script>

<template>
  <CRow>
    <!-- ====================================================== -->
    <!-- LISTING -->
    <!-- ====================================================== -->
    <CCol :lg="12" :md="12" :sm="12">
      <CCard class="mb-4">
        <CCardHeader>
          <div class="d-flex justify-content-between align-items-center">
            <strong>Product Lists</strong>

            <CButton color="primary" @click="addNew">
              <CIcon :icon="cilPlus" class="me-1" />
              Add New
            </CButton>
          </div>
        </CCardHeader>

        <CCardBody>
          <CCard class="filter-card mb-4">
            <CCardBody class="py-4">
              <div class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-6">
                  <input v-model.trim="filters.keyword" type="text" class="form-control" placeholder="Filter By Name,Model No" />
                </div>

                <div class="col-lg-2 col-md-6">
                  <treeselect
                    v-model="filters.category_id"
                    :options="categories"
                    :disable-branch-nodes="true"
                    :loading="loading"
                    placeholder="Filter By Category..." />
                </div>

                <div class="col-lg-2 col-md-6">
                  <select v-model="filters.product_type_id" class="form-select">
                    <option :value="''">Product Type</option>
                    <option v-for="type in productTypes" :key="type.id" :value="type.id">
                      {{ type.name }}
                    </option>
                  </select>
                </div>

                <div class="col-lg-2 col-md-6">
                  <CButton color="primary" class="w-100 py-2" @click="searchFilters">
                    <CIcon :icon="cilSearch" class="me-2" />
                    Search
                  </CButton>
                </div>

                <div class="col-lg-2 col-md-6">
                  <CButton color="light" class="w-100 py-2 border" @click="resetFilters">
                    <CIcon :icon="cilReload" class="me-2" />
                    Reset
                  </CButton>
                </div>
              </div>
            </CCardBody>
          </CCard>

          <div class="card">
            <DataTable
              :value="products"
              dataKey="id"
              lazy
              paginator
              :first="lazyParams.first"
              :rows="lazyParams.rows"
              :totalRecords="totalRecords"
              :loading="loading"
              :rowsPerPageOptions="[10, 25, 50, 100]"
              paginatorTemplate="FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink RowsPerPageDropdown CurrentPageReport"
              currentPageReportTemplate="Showing {first} to {last} of {totalRecords} records"
              responsiveLayout="scroll"
              @page="onPage">
              <template #empty>
                <div class="text-center py-4">No records found.</div>
              </template>

              <template #loading>
                <CSpinner />
              </template>

              <Column header="#">
                <template #body="{ index }">
                  {{ lazyParams.first + index + 1 }}
                </template>
              </Column>

              <Column header="Photo">
                <template #body="{ data }">
                  <img :src="data.featured_image_preview" class="product-img" />
                </template>
              </Column>

              <Column header="Name" field="name" />

              <Column header="Category">
                <template #body="{ data }">
                  {{ data?.category?.name }}
                </template>
              </Column>

              <Column header="Product Type">
                <template #body="{ data }">
                  {{ data?.product_type?.name }}
                </template>
              </Column>

              <Column header="Status">
                <template #body="{ data }">
                  <Tag :severity="data.status ? 'success' : 'danger'" :value="data.status ? 'Active' : 'Pending'" />
                </template>
              </Column>

              <Column header="Action">
                <template #body="{ data }">
                  <CButton color="warning" variant="outline" size="sm" class="me-2" @click="loadProduct(data.id)">
                    <CIcon :icon="cilPencil" />
                  </CButton>

                  <CButton color="danger" variant="outline" size="sm" @click="deleteProduct(data.id)">
                    <CIcon :icon="cilTrash" />
                  </CButton>
                </template>
              </Column>
            </DataTable>
          </div>
        </CCardBody>
      </CCard>
    </CCol>

    <!-- ====================================================== -->
    <!-- FORM -->
    <!-- ====================================================== -->
    <CCol :lg="12" :md="12" :sm="12" ref="formSection">
      <CCard class="mb-4">
        <CCardHeader class="d-flex justify-content-between align-items-center">
          <div>
            <h5 class="mb-1">Product</h5>

            <small class="text-muted">
              {{ editMode ? 'Update product information, variants and photos' : 'Create product with variants and photos' }}
            </small>
          </div>
        </CCardHeader>

        <CCardBody>
          <CForm class="needs-validation" novalidate :validated="validated" @submit.prevent="saveProduct">
            <CTabs :active-item-key="activeTab" @update:active-item-key="activeTab = $event">
              <CTabList variant="tabs">
                <CTab item-key="basic">
                  <CIcon :icon="cilPencil" class="me-1" />
                  Basic Information
                </CTab>

                <CTab item-key="variants">
                  <CIcon :icon="cilPlus" class="me-1" />
                  Variants

                  <span v-if="form.variants.length" class="badge bg-primary ms-2">
                    {{ form.variants.length }}
                  </span>
                </CTab>
              </CTabList>

              <CTabContent>
                <!-- ==================================================
                     TAB 1 - BASIC INFORMATION
                =================================================== -->
                <CTabPanel item-key="basic" class="pt-4">
                  <CRow>
                    <!-- Category -->
                    <CCol md="6" class="mb-3">
                      <CFormLabel>
                        Category
                        <span class="text-danger">*</span>
                      </CFormLabel>

                      <treeselect
                        v-model="form.category_id"
                        :options="categories"
                        :disable-branch-nodes="true"
                        :loading="loading"
                        placeholder="Select a final item..."
                        :key="treeSelectKey"
                        :class="{
                          'is-invalid': submitted && isInvalid('category_id'),
                        }"
                        @select="
                          validateField('category_id');
                          onCategorySelect($event);
                        " />

                      <CFormFeedback invalid>
                        {{ errors?.category_id?.message }}
                      </CFormFeedback>
                    </CCol>

                    <!-- Product Type -->
                    <CCol md="6" class="mb-3">
                      <CFormLabel>
                        Product Type
                        <span class="text-danger">*</span>
                      </CFormLabel>

                      <Select
                        v-model="form.product_type_id"
                        :options="productTypes"
                        optionLabel="name"
                        optionValue="id"
                        placeholder="Select Product Type"
                        class="w-100"
                        filter
                        :class="{
                          'p-invalid': submitted && isInvalid('product_type_id'),
                        }"
                        @change="
                          validateField('product_type_id');
                          handleProductTypeChange();
                        " />

                      <CFormFeedback v-if="submitted && isInvalid('product_type_id')" invalid>
                        {{ errors?.product_type_id?.message || 'Please select Product Type.' }}
                      </CFormFeedback>
                    </CCol>
                    <!-- Brand -->
                    <CCol md="6" class="mb-3">
                      <CFormLabel>
                        Brand
                        <span class="text-danger">*</span>
                      </CFormLabel>

                      <select
                        v-model="form.brand_id"
                        class="form-select"
                        :class="{
                          'is-invalid': submitted && isInvalid('brand_id'),
                        }"
                        @change="validateField('brand_id')">
                        <option :value="null">Select Brand</option>

                        <option v-for="brand in brands" :key="brand.id" :value="brand.id">
                          {{ brand.name }}
                        </option>
                      </select>

                      <CFormFeedback invalid>
                        {{ errors?.brand_id?.message }}
                      </CFormFeedback>
                    </CCol>
                    <!-- Product Name -->
                    <CCol md="6" class="mb-3">
                      <CFormLabel>
                        Product Name
                        <span class="text-danger">*</span>
                      </CFormLabel>

                      <input
                        v-model.trim="form.name"
                        type="text"
                        class="form-control"
                        @input="validateField('name')"
                        :class="{
                          'is-invalid': submitted && isInvalid('name'),
                        }" />

                      <CFormFeedback invalid>
                        {{ errors?.name?.message }}
                      </CFormFeedback>
                    </CCol>

                    <!-- Model -->
                    <CCol md="6" class="mb-3">
                      <CFormLabel>Model No</CFormLabel>

                      <input
                        v-model.trim="form.model_no"
                        type="text"
                        class="form-control"
                        @input="validateField('model_no')"
                        :class="{
                          'is-invalid': submitted && isInvalid('model_no'),
                        }" />

                      <CFormFeedback invalid>
                        {{ errors?.model_no?.message }}
                      </CFormFeedback>
                    </CCol>

                    <!-- Price -->
                    <!-- <CCol md="6" class="mb-3">
                      <CFormLabel>Price <span class="text-danger">*</span></CFormLabel>

                      <input
                        v-model.trim="form.price"
                        type="number"
                        class="form-control"
                        @input="validateField('price')"
                        min="0"
                        :class="{
                          'is-invalid': submitted && isInvalid('price'),
                        }"
                      />

                      <CFormFeedback invalid>
                        {{ errors?.price?.message }}
                      </CFormFeedback>
                    </CCol> -->

                    <!-- Sort Order -->
                    <CCol md="6" class="mb-3">
                      <CFormLabel>
                        Sort Order
                        <span class="text-danger">*</span>
                      </CFormLabel>

                      <input
                        v-model.number="form.sort_order"
                        type="number"
                        min="0"
                        class="form-control"
                        @input="validateField('sort_order')"
                        :class="{
                          'is-invalid': submitted && isInvalid('sort_order'),
                        }" />

                      <CFormFeedback invalid>
                        {{ errors?.sort_order?.message }}
                      </CFormFeedback>
                    </CCol>

                    <!-- Short Description -->
                    <CCol md="6" class="mb-3">
                      <CFormLabel>
                        Short Description
                        <span class="text-danger">*</span>
                      </CFormLabel>

                      <textarea
                        v-model.trim="form.short_description"
                        class="form-control"
                        @input="validateField('short_description')"
                        :class="{
                          'is-invalid': submitted && isInvalid('short_description'),
                        }"></textarea>

                      <CFormFeedback invalid>
                        {{ errors?.short_description?.message }}
                      </CFormFeedback>
                    </CCol>
                    <!-- SEO Title -->
                    <CCol md="6" class="mb-3">
                      <CFormLabel> SEO Title </CFormLabel>

                      <input
                        v-model.number="form.seo_title"
                        type="text"
                        class="form-control"
                        @input="validateField('seo_title')"
                        :class="{
                          'is-invalid': submitted && isInvalid('seo_title'),
                        }" />

                      <CFormFeedback invalid>
                        {{ errors?.seo_title?.message }}
                      </CFormFeedback>
                    </CCol>
                    <!-- Meta Keywords -->
                    <CCol md="6" class="mb-3">
                      <CFormLabel> Meta Keyword </CFormLabel>

                      <input
                        v-model.number="form.meta_keywords"
                        type="text"
                        class="form-control"
                        @input="validateField('meta_keywords')"
                        :class="{
                          'is-invalid': submitted && isInvalid('meta_keywords'),
                        }" />

                      <CFormFeedback invalid>
                        {{ errors?.meta_keywords?.message }}
                      </CFormFeedback>
                    </CCol>
                    <!-- Meta Description -->
                    <CCol md="6" class="mb-3">
                      <CFormLabel> Meta Description </CFormLabel>

                      <textarea
                        v-model.trim="form.meta_description"
                        class="form-control"
                        @input="validateField('meta_description')"
                        :class="{
                          'is-invalid': submitted && isInvalid('meta_description'),
                        }"></textarea>

                      <CFormFeedback invalid>
                        {{ errors?.meta_description?.message }}
                      </CFormFeedback>
                    </CCol>
                    <!-- Status -->
                    <CCol md="3" class="mb-3 d-flex align-items-end">
                      <div class="form-check form-switch mb-2">
                        <input v-model="form.status" class="form-check-input" type="checkbox" />

                        <label class="form-check-label"> Active </label>
                      </div>
                    </CCol>

                    <!-- Description -->
                    <CCol md="12" class="mb-3">
                      <CFormLabel>Description</CFormLabel>

                      <ckeditor
                        :editor="ClassicEditor"
                        :config="editorConfig"
                        v-model="form.description"
                        @input="validateField('description')" />

                      <CFormFeedback invalid>
                        {{ errors?.description?.message }}
                      </CFormFeedback>
                    </CCol>

                    <!-- Featured -->
                    <CCol md="12" class="mb-4">
                      <div class="form-check">
                        <input v-model="form.is_featured" type="checkbox" class="form-check-input" />

                        <label class="form-check-label"> Featured Product </label>
                      </div>
                    </CCol>
                  </CRow>

                  <!-- ==================================================
                       PRODUCT SPECIFICATIONS / ADDITIONAL FEATURES
                   =================================================== -->
                  <div class="product-specifications-section mt-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                      <div>
                        <h6 class="mb-1">Product Specifications</h6>
                        <small class="text-muted">
                          Add additional product features. Each specification is stored as one item in the specifications array.
                        </small>
                      </div>

                      <CButton type="button" color="primary" variant="outline" size="sm" @click="addSpecification">
                        <CIcon :icon="cilPlus" class="me-1" />
                        Add Specification
                      </CButton>
                    </div>

                    <div v-if="!form.specifications.length" class="specification-empty-state border rounded p-4 text-center">
                      <CIcon :icon="cilPlus" size="xl" />
                      <div class="mt-2 fw-semibold">No specifications added</div>
                      <small class="text-muted d-block mt-1"> Click “Add Specification” to add product features. </small>
                    </div>

                    <div
                      v-for="(specification, index) in form.specifications"
                      :key="`specification-${index}`"
                      class="specification-row border rounded p-3 mb-3">
                      <CRow class="align-items-end">
                        <CCol md="11" class="mb-2 mb-md-0">
                          <CFormLabel class="mb-1">
                            Specification {{ index + 1 }}
                            <span class="text-danger">*</span>
                          </CFormLabel>

                          <input
                            v-model="form.specifications[index]"
                            type="text"
                            class="form-control"
                            placeholder="e.g. Aluminium Oxide"
                            :class="{
                              'is-invalid': submitted && !!specificationErrors[index],
                            }"
                            @input="validateSpecifications"
                            @blur="validateSpecifications" />

                          <div v-if="submitted && specificationErrors[index]" class="specification-error invalid-feedback d-block">
                            {{ specificationErrors[index] }}
                          </div>
                        </CCol>

                        <CCol md="1" class="d-flex align-items-end justify-content-end">
                          <CButton
                            type="button"
                            color="danger"
                            variant="outline"
                            title="Remove Specification"
                            @click="removeSpecification(index)">
                            <CIcon :icon="cilTrash" />
                          </CButton>
                        </CCol>
                      </CRow>
                    </div>
                  </div>

                  <!-- ==================================================
                       FEATURED IMAGE - SINGLE PRODUCT IMAGE
                  =================================================== -->
                  <!-- FEATURED IMAGE -->
                  <div class="product-image-section featured-image-section">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                      <div>
                        <h6 class="mb-1">
                          Featured Image
                          <span class="text-danger">*</span>
                        </h6>

                        <small class="text-muted"> Upload the main image for this product </small>
                      </div>

                      <div>
                        <input
                          ref="featuredFileInput"
                          type="file"
                          hidden
                          accept="image/jpeg,image/png,image/jpg,image/webp"
                          @change="(e) => handleFeaturedFileChange(e, '/image/upload', allowedImageTypes)" />

                        <CButton type="button" color="primary" variant="outline" @click="triggerFeaturedUpload">
                          <CIcon :icon="cilCloudUpload" class="me-1" />

                          {{ form.featured_image ? 'Replace Image' : 'Upload Image' }}
                        </CButton>
                      </div>
                    </div>

                    <!-- Image Preview -->
                    <div v-if="featuredImageDetail || featured_image_preview" class="featured-image-container">
                      <!-- Newly Uploaded Image -->
                      <template v-if="featuredImageDetail">
                        <div class="featured-image-card">
                          <div class="featured-image-preview">
                            <img
                              v-if="featuredImageDetail.response?.previewUrl"
                              :src="featuredImageDetail.response.previewUrl"
                              alt="Featured Image" />

                            <div v-else class="text-center p-4">
                              <CSpinner />
                            </div>

                            <div v-if="featuredImageDetail.uploading" class="featured-upload-overlay">
                              <div class="text-center text-white">
                                <CSpinner class="mb-2" />
                                <div>Uploading {{ featuredImageDetail.progress }}%</div>
                              </div>
                            </div>
                          </div>

                          <div class="featured-image-footer">
                            <div>
                              <strong>Featured Image</strong>

                              <small v-if="featuredImageDetail.uploaded" class="d-block text-success"> Uploaded successfully </small>

                              <small v-if="featuredImageDetail.error" class="d-block text-danger">
                                {{ featuredImageDetail.error }}
                              </small>
                            </div>

                            <button
                              type="button"
                              class="btn btn-outline-danger btn-sm"
                              :disabled="featuredImageDetail.uploading"
                              @click="removeFeaturedFile(0)">
                              <CIcon :icon="cilTrash" class="me-1" />
                              Remove
                            </button>
                          </div>
                        </div>
                      </template>

                      <!-- Existing Database Image -->
                      <template v-else-if="featured_image_preview">
                        <div class="featured-image-card">
                          <div class="featured-image-preview">
                            <img :src="featured_image_preview" alt="Featured Image" />
                          </div>

                          <div class="featured-image-footer">
                            <div>
                              <strong>Featured Image</strong>
                              <small class="d-block text-muted"> Current product image </small>
                            </div>

                            <CButton type="button" color="primary" size="sm" variant="outline" @click="triggerFeaturedUpload">
                              Replace
                            </CButton>
                          </div>
                        </div>
                      </template>
                    </div>

                    <!-- Empty Image -->
                    <div v-else class="featured-empty-state" @click="triggerFeaturedUpload">
                      <CIcon :icon="cilCloudUpload" size="xl" />

                      <h6 class="mt-3 mb-1">Upload Featured Image</h6>

                      <small class="text-muted"> JPG, PNG or WebP </small>
                    </div>

                    <!-- ALWAYS SHOW VALIDATION ERROR OUTSIDE IMAGE CONDITIONS -->
                    <div v-if="submitted && !form.featured_image" class="text-danger mt-2 small fw-semibold">
                      <CIcon :icon="cilImage" class="me-1" />
                      {{ errors.featured_image?.message || 'Featured Image is required.' }}
                    </div>
                  </div>

                  <!-- ==================================================
                       ADDITIONAL PHOTOS - PRODUCT LEVEL
                  =================================================== -->
                  <div class="product-image-section additional-image-section mt-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                      <div>
                        <h6 class="mb-1">Additional Photos</h6>

                        <small class="text-muted">
                          Upload additional photos for this product. These photos are not linked to any variant.
                        </small>
                      </div>

                      <div>
                        <input
                          ref="additionalFileInput"
                          type="file"
                          hidden
                          multiple
                          accept="image/jpeg,image/png,image/jpg,image/webp"
                          @change="(e) => handleAdditionalFileChange(e, '/image/upload', allowedImageTypes)" />

                        <CButton type="button" color="primary" variant="outline" @click="triggerAdditionalUpload">
                          <CIcon :icon="cilCloudUpload" class="me-1" />
                          Upload Photos
                        </CButton>
                      </div>
                    </div>

                    <!-- Existing / uploaded product-level photos -->

                    <!-- =========================================================
                        ADDITIONAL PHOTOS
                        NEW + EXISTING IN SAME ROW
                    ========================================================= -->

                    <CRow v-if="additional_photos?.length || additionalFiles.length" class="additional-photos-row">
                      <!-- =====================================================
                        NEW UPLOADED PHOTOS
                    ====================================================== -->

                      <CCol v-for="(item, index) in additionalFiles" :key="'new-' + item.id" md="3" sm="6" xs="12" class="mb-3">
                        <div class="additional-photo-card">
                          <!-- Image -->
                          <div class="additional-photo-image-wrapper">
                            <img
                              v-if="item.response?.status"
                              :src="item.response?.previewUrl"
                              class="additional-photo-image"
                              alt="Additional Photo" />
                            <div class="additional-photo-skeletons" v-else>
                              <Skeletor class="additional-photo-skeleton" />
                            </div>

                            <!-- Upload progress -->
                            <div v-if="item.uploading" class="additional-progress">
                              <div
                                class="additional-progress-bar"
                                :style="{
                                  width: item.progress + '%',
                                }"></div>
                            </div>

                            <!-- Delete -->
                            <button type="button" class="additional-delete-button" @click="handleRemoveAdditionalFile(index)">
                              <CIcon :icon="cilTrash" />
                            </button>
                          </div>

                          <!-- Footer -->
                          <div class="additional-photo-footer">
                            <span v-if="item.uploaded" class="badge bg-success"> Uploaded </span>

                            <span v-if="item.error" class="badge bg-danger">
                              {{ item.error }}
                            </span>
                          </div>
                        </div>
                      </CCol>

                      <!-- =====================================================
                        EXISTING PRODUCT PHOTOS
                    ====================================================== -->

                      <CCol
                        v-for="(image, imageIndex) in additional_photos"
                        :key="'existing-' + imageIndex"
                        md="3"
                        sm="6"
                        xs="12"
                        class="mb-3">
                        <div class="additional-photo-card">
                          <!-- Image -->
                          <div class="additional-photo-image-wrapper">
                            <img :src="image" class="additional-photo-image" alt="Additional Product Photo" />

                            <!-- Delete -->
                            <button
                              type="button"
                              class="additional-delete-button"
                              @click="removeAdditionalPhoto(imageIndex, form.additional_photo[imageIndex])">
                              <CIcon :icon="cilTrash" />
                            </button>
                          </div>

                          <!-- Empty footer - keeps exact same height -->
                          <div class="additional-photo-footer"></div>
                        </div>
                      </CCol>
                    </CRow>

                    <div v-else-if="!additionalFiles.length && !form.additional_photo?.length" class="variant-photo-empty">
                      <CIcon :icon="cilImage" size="xl" />

                      <span class="d-block mt-2"> No additional photos uploaded </span>
                    </div>
                  </div>
                </CTabPanel>

                <!-- ==================================================
                     TAB 2 - VARIANTS
                =================================================== -->
                <CTabPanel item-key="variants" class="pt-4">
                  <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                      <h5 class="mb-1">Product Variants</h5>

                      <small class="text-muted"> Add different sizes, grits, materials and SKUs. </small>
                    </div>

                    <CButton color="primary" type="button" @click="addVariant">
                      <CIcon :icon="cilPlus" class="me-1" />
                      Add Variant
                    </CButton>
                  </div>

                  <!-- Variant Form -->
                  <CCard v-if="showVariantForm" class="mb-4 border-primary">
                    <CCardHeader class="d-flex justify-content-between align-items-center">
                      <strong>
                        {{ editingVariantIndex !== null ? 'Edit Variant' : 'Add Variant' }}
                      </strong>

                      <CButton size="sm" color="secondary" variant="ghost" type="button" @click="showVariantForm = false"> × </CButton>
                    </CCardHeader>

                    <CCardBody>
                      <CRow>
                        <!-- Brand -->

                        <!-- SKU -->
                        <CCol md="4" class="mb-3">
                          <CFormLabel>
                            SKU
                            <span class="text-danger">*</span>
                          </CFormLabel>

                          <input
                            v-model.trim="variantForm.sku"
                            type="text"
                            class="form-control"
                            @input="validateVariantField('sku')"
                            :class="{
                              'is-invalid': submitted && isVariantInvalid('sku'),
                            }" />

                          <CFormFeedback invalid>
                            {{ variantErrors?.sku?.message }}
                          </CFormFeedback>
                        </CCol>

                        <!-- ==================================================
                             OPTIONAL PRODUCT ATTRIBUTES
                        =================================================== -->
                        <CCol :xs="12" class="mb-4">
                          <div class="optional-attributes-section">
                            <div class="optional-attributes-header">
                              <div class="optional-attributes-heading">
                                <div class="d-flex align-items-center gap-2">
                                  <h6 class="optional-attributes-title mb-0">Product Attributes</h6>
                                  <span class="optional-badge"> Optional </span>
                                </div>

                                <small class="optional-attributes-help">
                                  Add specifications that apply to this variant. Leave any attribute blank if it does not apply.
                                </small>
                              </div>

                              <div v-if="attributeCount" class="attribute-count">
                                {{ selectedAttributeCount }} / {{ attributeCount }} selected
                              </div>
                            </div>

                            <div v-if="attributesLoading" class="text-center py-3">
                              <CSpinner size="sm" class="me-2" />
                              <span class="text-muted">Loading product attributes...</span>
                            </div>

                            <div v-else-if="attributeCount" class="attribute-search-wrapper">
                              <CIcon :icon="cilSearch" class="attribute-search-icon" />

                              <input
                                v-model="attributeSearch"
                                type="text"
                                class="form-control attribute-search"
                                placeholder="Search attributes..." />

                              <button
                                v-if="attributeSearch"
                                type="button"
                                class="attribute-search-clear"
                                aria-label="Clear search"
                                @click="attributeSearch = ''">
                                ×
                              </button>
                            </div>

                            <div v-if="!attributesLoading && filteredProductAttributes.length" class="optional-attributes-grid">
                              <div
                                v-for="attribute in filteredProductAttributes"
                                :key="attribute.id"
                                class="optional-attribute-item"
                                :class="{
                                  'has-value': !isEmptyAttributeValue(getAttributeValue(attribute.id)),
                                }">
                                <div class="optional-attribute-label">
                                  <label :for="`variant-attribute-${attribute.id}`">
                                    {{ getAttributeName(attribute) }}
                                  </label>
                                  <span>Optional</span>
                                </div>

                                <select
                                  v-if="attribute.attribute_type === 'options'"
                                  :id="`variant-attribute-${attribute.id}`"
                                  v-model="getVariantAttribute(attribute.id).value"
                                  class="form-select"
                                  @change="clearAttributeError(attribute.id)">
                                  <option :value="null">Select {{ getAttributeName(attribute) }}</option>

                                  <option v-for="option in attribute.attribute_values || []" :key="option" :value="option">
                                    {{ option }}
                                  </option>
                                </select>

                                <input
                                  v-else
                                  :id="`variant-attribute-${attribute.id}`"
                                  v-model.trim="getVariantAttribute(attribute.id).value"
                                  type="text"
                                  class="form-control"
                                  :placeholder="`Enter ${getAttributeName(attribute)}`"
                                  @input="clearAttributeError(attribute.id)" />
                              </div>
                            </div>

                            <div v-else-if="!attributesLoading && attributeSearch && attributeCount" class="attribute-empty-state">
                              <CIcon :icon="cilSearch" size="lg" />
                              <div class="attribute-empty-title">No attributes found</div>
                              <small>Try a different search term.</small>
                            </div>

                            <div v-else-if="!attributesLoading && !attributeCount" class="attribute-empty-state">
                              <CIcon :icon="cilSearch" size="lg" />
                              <div class="attribute-empty-title">No product attributes available</div>
                              <small>
                                {{
                                  form.product_type_id
                                    ? 'No attributes are configured for this Product Type.'
                                    : 'Select a Product Type to load its attributes.'
                                }}
                              </small>
                            </div>

                            <div v-if="selectedAttributeCount > 0" class="attribute-selection-summary">
                              <span class="attribute-summary-icon">✓</span>
                              <span>
                                {{ selectedAttributeCount }}
                                {{ selectedAttributeCount === 1 ? 'attribute' : 'attributes' }}
                                added to this variant
                              </span>
                            </div>
                          </div>
                        </CCol>

                        <!-- Barcode -->
                        <CCol md="4" class="mb-3">
                          <CFormLabel>Barcode</CFormLabel>

                          <input v-model.trim="variantForm.barcode" type="text" class="form-control" />
                        </CCol>

                        <!-- Price -->
                        <!-- <CCol md="4" class="mb-3">
                          <CFormLabel>Price  <span class="text-danger">*</span></CFormLabel>

                          <input
                            v-model.number="variantForm.price"
                            type="number"
                            min="1"
                            step="0.01"
                            class="form-control"
                            :class="{
                              'is-invalid':
                                submitted && isVariantInvalid('price'),
                            }"
                             @input="validateVariantField('price')"
                          />
                          <CFormFeedback invalid>{{ variantErrors?.price?.message }}</CFormFeedback>
                        </CCol> -->

                        <!-- Stock -->
                        <!-- <CCol md="4" class="mb-3">
                          <CFormLabel>Stock Quantity <span class="text-danger">*</span></CFormLabel>

                          <input
                            v-model="variantForm.stock_quantity"
                            type="number"
                            min="1"
                            class="form-control"
                             :class="{
                              'is-invalid':
                                submitted && isVariantInvalid('stock_quantity'),
                            }"
                             @input="validateVariantField('stock_quantity')"
                          />
                          <CFormFeedback

                            invalid

                          >
                            {{ variantErrors?.stock_quantity?.message }}
                          </CFormFeedback>
                        </CCol> -->

                        <!-- Weight -->
                        <!-- <CCol md="4" class="mb-3">
                          <CFormLabel>Weight</CFormLabel>

                          <div class="input-group">
                            <input
                              v-model.number="variantForm.weight"
                              type="number"
                              step="0.001"
                              class="form-control"
                            />

                            <select
                              v-model="variantForm.weight_unit"
                              class="form-select"
                            >
                              <option value="kg">kg</option>
                              <option value="g">g</option>
                            </select>
                          </div>
                        </CCol> -->
                      </CRow>

                      <div class="d-flex justify-content-end gap-2">
                        <CButton type="button" color="secondary" variant="outline" @click="showVariantForm = false"> Cancel </CButton>

                        <CButton type="button" color="primary" @click="saveVariant">
                          <CIcon :icon="cilSave" class="me-1" />
                          Save Variant
                        </CButton>
                      </div>
                    </CCardBody>
                  </CCard>

                  <!-- Variant List -->
                  <div v-if="!form.variants.length" class="empty-variant-box">
                    <CIcon :icon="cilPlus" size="xl" />

                    <h6 class="mt-2">No variants added</h6>

                    <p class="text-muted mb-3">Add at least one variant for this product.</p>

                    <CButton color="primary" type="button" @click="addVariant">
                      <CIcon :icon="cilPlus" class="me-1" />
                      Add First Variant
                    </CButton>
                  </div>

                  <div v-for="(variant, index) in form.variants" :key="variant.id || `variant-${index}`" class="variant-card">
                    <div class="variant-card-header">
                      <div>
                        <span class="variant-number">
                          {{ index + 1 }}
                        </span>

                        <strong class="ms-2">
                          {{ variant.sku || 'New Variant' }}
                        </strong>
                      </div>

                      <div class="d-flex gap-2">
                        <CButton size="sm" color="primary" variant="outline" type="button" @click="editVariant(index)">
                          <CIcon :icon="cilPencil" class="me-1" />
                          Edit
                        </CButton>

                        <CButton size="sm" color="danger" variant="outline" type="button" @click="removeVariant(index, variant.id)">
                          <CIcon :icon="cilTrash" class="me-1" />
                          Delete
                        </CButton>
                      </div>
                    </div>

                    <div class="variant-card-body">
                      <CRow>
                        <CCol md="3">
                          <small>SKU</small>
                          <strong>
                            {{ variant.sku }}
                          </strong>
                        </CCol>
                        <CCol md="3">
                          <small>Barcode</small>
                          <strong>
                            {{ variant.barcode }}
                          </strong>
                        </CCol>

                        <!-- <CCol md="3">
                          <small>Price</small>
                          <strong>
                            ${{
                              Number(variant.price || 0).toFixed(2)
                            }}
                          </strong>
                        </CCol>

                        <CCol md="3">
                          <small>Stock</small>
                          <strong>
                            {{ variant.stock_quantity }}
                          </strong>
                        </CCol> -->
                      </CRow>
                    </div>
                  </div>
                </CTabPanel>
              </CTabContent>
            </CTabs>

            <!-- ==================================================
                 FOOTER
            =================================================== -->
            <div class="product-form-footer mt-4 pt-3 border-top">
              <CButton type="button" color="secondary" variant="outline" :disabled="btnLoading" @click="router.push('/products')">
                <CIcon :icon="cilX" class="me-1" />
                Cancel
              </CButton>

              <CButton type="submit" color="primary" :disabled="btnLoading">
                <CSpinner v-if="btnLoading" size="sm" class="me-1" />

                <CIcon v-else :icon="cilSave" class="me-1" />

                {{ editMode ? 'Update Product' : 'Save Product' }}
              </CButton>
            </div>
          </CForm>
        </CCardBody>
      </CCard>
    </CCol>
  </CRow>
</template>
