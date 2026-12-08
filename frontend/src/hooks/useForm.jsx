import { useState } from 'react'
import { useToast } from '../components/ui/toast-context'

export default function useForm(initial, save, message, onSaved) {
  const toast = useToast()
  const [saved, setSaved] = useState(initial)
  const [form, setForm] = useState(initial)
  const [saving, setSaving] = useState(false)

  function submit(e) {
    e.preventDefault()
    setSaving(true)
    save(form)
      .then((result) => {
        setSaved(form)
        onSaved?.(result)
        toast.success('Saved', message)
      })
      .catch((err) => toast.error('Could not save', err.message))
      .finally(() => setSaving(false))
  }

  return {
    form,
    setForm,
    setField: (name, value) => setForm({ ...form, [name]: value }),
    changed: JSON.stringify(form) !== JSON.stringify(saved),
    saving,
    submit,
    discard: () => setForm(saved),
  }
}
