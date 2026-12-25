import { useState } from 'react';

export function useForm(initialValues, onSubmit) {
  const [values, setValues] = useState(initialValues);
  const [error, setError] = useState(null);
  const [sending, setSending] = useState(false);

  const setField = (name, value) => setValues((old) => ({ ...old, [name]: value }));

  const submit = (event) => {
    event.preventDefault();
    setSending(true);
    setError(null);
    Promise.resolve(onSubmit(values)).catch(setError).finally(() => setSending(false));
  };

  return { values, setField, submit, sending, error, fieldErrors: error ? error.fieldErrors || {} : {} };
}
