import { ref } from 'vue';
import { useApi } from './useApi';

interface FormOptions<T> {
  initialData: T;
  validationSchema?: any;
  onSubmit?: (data: T) => Promise<any>;
  onSuccess?: (response: any) => void;
  onError?: (error: any) => void;
}

export function useForm<T extends Record<string, any>>(options: FormOptions<T>) {
  const formData = ref<T>({ ...options.initialData });
  const errors = ref<Record<string, string>>({});
  const isSubmitting = ref(false);
  const isSubmitted = ref(false);

  const validate = async (): Promise<boolean> => {
    if (!options.validationSchema) return true;

    try {
      await options.validationSchema.validate(formData.value, { abortEarly: false });
      errors.value = {};
      return true;
    } catch (err: any) {
      const validationErrors: Record<string, string> = {};
      if (err.inner) {
        err.inner.forEach((e: any) => {
          if (e.path) {
            validationErrors[e.path] = e.message;
          }
        });
      }
      errors.value = validationErrors;
      return false;
    }
  };

  const submit = async () => {
    const isValid = await validate();
    if (!isValid) return;

    isSubmitting.value = true;
    isSubmitted.value = true;

    try {
      let result: any = undefined;
      if (options.onSubmit) {
        result = await options.onSubmit(formData.value);
      }
      
      if (options.onSuccess) {
        options.onSuccess(result);
      }
      return result;
    } catch (error: any) {
      // Handle API validation errors
      if (error.response?.data?.errors) {
        errors.value = error.response.data.errors;
      } else {
        errors.value = {
          _form: error.response?.data?.message || 'An error occurred. Please try again.',
        };
      }
      if (options.onError) {
        options.onError(error);
      }
      throw error;
    } finally {
      isSubmitting.value = false;
    }
  };

  const reset = () => {
    formData.value = { ...options.initialData };
    errors.value = {};
    isSubmitted.value = false;
  };

  const setFieldValue = (field: keyof T, value: any) => {
    formData.value[field] = value;
    // Clear error for this field when user types
    if (errors.value[field as string]) {
      delete errors.value[field as string];
    }
  };

  const setErrors = (newErrors: Record<string, string>) => {
    errors.value = newErrors;
  };

  return {
    formData: formData, // Return ref, not reactive
    errors,
    isSubmitting,
    isSubmitted,
    validate,
    submit,
    reset,
    setFieldValue,
    setErrors,
  };
}