import { reactive, computed } from 'vue';

export function useFormBuilder(schema) {
  const form = reactive({});
  const errors = reactive({});

  const emptyError = () => ({
    type: null,
    message: '',
  });

  const resolveMessage = (field, type, fallback) => {
    // Priority:
    // field.messages[type] -> field.message -> fallback
    return field.messages?.[type] || field.message || fallback;
  };

  /*
    |--------------------------------------------------------------------------
    | Create Form Controls
    |--------------------------------------------------------------------------
    */
  Object.keys(schema).forEach((key) => {
    form[key] = schema[key].default ?? '';
    errors[key] = emptyError();
  });

  /*
    |--------------------------------------------------------------------------
    | Set Error
    |--------------------------------------------------------------------------
    */
  const setError = (name, type, message) => {
    errors[name] = {
      type,
      message,
    };

    return false;
  };

  /*
    |--------------------------------------------------------------------------
    | Clear Error
    |--------------------------------------------------------------------------
    */
  const clearError = (name) => {
    errors[name] = emptyError();
  };

  /*
    |--------------------------------------------------------------------------
    | Validate Field
    |--------------------------------------------------------------------------
    */
  const validateField = (name) => {
    const field = schema[name];

    if (!field) {
      return true;
    }

    const value = form[name];

    // Clear previous error
    clearError(name);

    /*
        |--------------------------------------------------------------------------
        | Required
        |--------------------------------------------------------------------------
        */
    const isRequired = typeof field.required === 'function' ? field.required() : field.required;

    if (isRequired) {
      const isEmpty =
        value === null ||
        value === undefined ||
        value === '' ||
        (typeof value === 'string' && !value.trim()) ||
        (Array.isArray(value) &&
          (value.length === 0 ||
            value.some((item) => {
              if (typeof item === 'string') {
                return !item.trim();
              }

              if (typeof item === 'object' && item !== null) {
                return !item.value?.trim();
              }

              return false;
            })));

      if (isEmpty) {
        console.log();
        return setError(name, 'required', resolveMessage(field, 'required', `${name} is required`));
      }
    }

    /*
        |--------------------------------------------------------------------------
        | Email
        |--------------------------------------------------------------------------
        */
    if (field.email && value) {
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

      if (!emailRegex.test(value)) {
        return setError(name, 'email', resolveMessage(field, 'email', 'Please enter a valid email address'));
      }
    }

    /*
        |--------------------------------------------------------------------------
        | Min Length
        |--------------------------------------------------------------------------
        */
    if (field.minLength !== undefined && field.minLength !== null && value) {
      if (value.length < field.minLength) {
        return setError(name, 'minLength', resolveMessage(field, 'minLength', `Minimum ${field.minLength} characters required`));
      }
    }

    /*
        |--------------------------------------------------------------------------
        | Max Length
        |--------------------------------------------------------------------------
        */
    if (field.maxLength !== undefined && field.maxLength !== null && value) {
      if (value.length > field.maxLength) {
        return setError(name, 'maxLength', resolveMessage(field, 'maxLength', `Maximum ${field.maxLength} characters allowed`));
      }
    }

    /*
        |--------------------------------------------------------------------------
        | Min Numeric Value
        |--------------------------------------------------------------------------
        |
        | Optional.
        |
        | Example:
        | min: 1
        |
        | If min is not present in the schema, validation is skipped.
        |--------------------------------------------------------------------------
        */
    if (field.min !== undefined && field.min !== null && value !== '' && value !== null && value !== undefined) {
      const numericValue = Number(value);

      if (Number.isNaN(numericValue) || numericValue < Number(field.min)) {
        return setError(name, 'min', resolveMessage(field, 'min', `Value must be at least ${field.min}`));
      }
    }

    /*
        |--------------------------------------------------------------------------
        | Max Numeric Value
        |--------------------------------------------------------------------------
        |
        | Optional.
        |
        | Example:
        | max: 100
        |
        | If max is not present in the schema, validation is skipped.
        |--------------------------------------------------------------------------
        */
    if (field.max !== undefined && field.max !== null && value !== '' && value !== null && value !== undefined) {
      const numericValue = Number(value);

      if (Number.isNaN(numericValue) || numericValue > Number(field.max)) {
        return setError(name, 'max', resolveMessage(field, 'max', `Value cannot exceed ${field.max}`));
      }
    }

    /*
        |--------------------------------------------------------------------------
        | Pattern
        |--------------------------------------------------------------------------
        |
        | Pattern is checked after length and numeric value validation.
        | This ensures the user gets the more useful error first.
        |--------------------------------------------------------------------------
        */
    if (field.pattern && value) {
      if (!field.pattern.test(value)) {
        return setError(name, 'pattern', resolveMessage(field, 'pattern', `${name} is invalid`));
      }
    }

    return true;
  };

  /*
    |--------------------------------------------------------------------------
    | Validate Form
    |--------------------------------------------------------------------------
    */
  const validate = () => {
    console.group('========== FORM VALIDATION START ==========');

    let valid = true;
    const failedFields = [];

    Object.keys(schema).forEach((name) => {
      const result = validateField(name);

      if (!result) {
        valid = false;

        failedFields.push({
          field: name,
          value: form[name],
          errorType: errors[name]?.type,
          message: errors[name]?.message,
        });
      }
    });

    console.log('----------------------------------');
    console.log('FORM VALIDATION RESULT:', valid);
    console.log('TOTAL FIELDS:', Object.keys(schema).length);
    console.log('FAILED FIELDS:', failedFields.length);

    if (failedFields.length > 0) {
      console.error('FIELDS WITH VALIDATION ERRORS:', failedFields);
    } else {
      console.log('All fields passed validation.');
    }

    console.groupEnd();

    return valid;
  };

  /*
    |--------------------------------------------------------------------------
    | Check Field Invalid
    |--------------------------------------------------------------------------
    */
  const isInvalid = (name) => {
    return !!errors[name]?.message;
  };

  /*
    |--------------------------------------------------------------------------
    | Get Error Message
    |--------------------------------------------------------------------------
    */
  const getError = (name) => {
    return errors[name]?.message || '';
  };

  /*
    |--------------------------------------------------------------------------
    | Get Error Type
    |--------------------------------------------------------------------------
    */
  const getErrorType = (name) => {
    return errors[name]?.type || null;
  };

  /*
    |--------------------------------------------------------------------------
    | Check Error Type
    |--------------------------------------------------------------------------
    */
  const hasErrorType = (name, type) => {
    return errors[name]?.type === type;
  };

  /*
    |--------------------------------------------------------------------------
    | Reset Form
    |--------------------------------------------------------------------------
    */
  const reset = () => {
    Object.keys(schema).forEach((key) => {
      form[key] = schema[key].default ?? null;

      errors[key] = emptyError();
    });
  };

  /*
    |--------------------------------------------------------------------------
    | Patch Form Values
    |--------------------------------------------------------------------------
    */
  const patchValue = (data) => {
    Object.keys(data).forEach((key) => {
      if (key in form) {
        form[key] = data[key];
      }
    });
  };

  /*
    |--------------------------------------------------------------------------
    | Set Single Value
    |--------------------------------------------------------------------------
    */
  const setValue = (name, value) => {
    if (name in form) {
      form[name] = value;
    }
  };

  /*
    |--------------------------------------------------------------------------
    | Get Single Value
    |--------------------------------------------------------------------------
    */
  const getValue = (name) => {
    return form[name];
  };

  /*
    |--------------------------------------------------------------------------
    | Computed Form Value
    |--------------------------------------------------------------------------
    */
  const value = computed(() => ({
    ...form,
  }));

  /*
    |--------------------------------------------------------------------------
    | Return
    |--------------------------------------------------------------------------
    */
  return {
    form,
    errors,
    value,

    validate,
    validateField,

    isInvalid,
    getError,
    getErrorType,
    hasErrorType,

    reset,
    patchValue,
    setValue,
    getValue,
  };
}
