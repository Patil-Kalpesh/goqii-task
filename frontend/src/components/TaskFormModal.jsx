import { useEffect, useRef, useState } from 'react'
import { getUsersApi, parseTaskApi } from '../api/apiCall.js'

const emptyForm = {
  task_title: '',
  task_description: '',
  status: 'todo',
  priority: 'medium',
  due_date: '',
  owner_id: '',
}

function TaskFormModal({ open, task, onClose, onSubmit }) {
  const dialogRef = useRef(null)
  const [form, setForm] = useState(emptyForm)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')

  const [aiText, setAiText] = useState('')
  const [aiLoading, setAiLoading] = useState(false)
  const [aiError, setAiError] = useState('')

  const [assignableUsers, setAssignableUsers] = useState([])
  const currentUser = JSON.parse(localStorage.getItem('auth_user') ?? 'null')
  const isAdmin = currentUser?.user_type === 'admin'

  useEffect(() => {
    if (!open) return
    const dialog = dialogRef.current
    dialog.showModal()
    return () => dialog.close()
  }, [open])

  useEffect(() => {
    if (!open) return
    setError('')
    setAiText('')
    setAiError('')
    setForm(
      task
        ? {
            task_title: task.task_title ?? '',
            task_description: task.task_description ?? '',
            status: task.status ?? 'todo',
            priority: task.priority ?? 'medium',
            due_date: task.due_date ?? '',
            owner_id: task.owner_id ? String(task.owner_id) : '',
          }
        : emptyForm,
    )
  }, [open, task])

  useEffect(() => {
    if (!open || !isAdmin) return
    getUsersApi({ per_page: 100 })
      .then((res) => setAssignableUsers(res.data))
      .catch(() => setAssignableUsers([]))
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [open, isAdmin])

  if (!open) return null

  const handleChange = (e) => {
    setForm((prev) => ({ ...prev, [e.target.name]: e.target.value }))
  }

  const handleGenerate = async () => {
    if (!aiText.trim()) return
    setAiError('')
    setAiLoading(true)
    try {
      const res = await parseTaskApi({ description: aiText })
      const parsed = res.data
      setForm((prev) => ({
        ...prev,
        task_title: parsed.task_title ?? prev.task_title,
        task_description: parsed.task_description ?? prev.task_description,
        status: parsed.status ?? prev.status,
        priority: parsed.priority ?? prev.priority,
        due_date: parsed.due_date ?? prev.due_date ?? '',
      }))
    } catch (err) {
      setAiError(err.message)
    } finally {
      setAiLoading(false)
    }
  }

  const handleSubmit = async (e) => {
    e.preventDefault()
    setError('')
    setSaving(true)
    try {
      const payload = {
        ...form,
        due_date: form.due_date || null,
        owner_id: form.owner_id ? Number(form.owner_id) : undefined,
      }
      await onSubmit(payload)
    } catch (err) {
      setError(err.message)
    } finally {
      setSaving(false)
    }
  }

  return (
    <dialog
      ref={dialogRef}
      aria-labelledby="task-panel-title"
      onCancel={(event) => {
        event.preventDefault()
        onClose()
      }}
      className="fixed inset-y-0 right-0 left-auto m-0 h-dvh max-h-none w-full max-w-none sm:max-w-[min(90vw,36rem)] bg-white shadow-2xl backdrop:bg-workspace-forest-deep/35"
    >
      <div className="flex h-full flex-col">
        <div className="flex shrink-0 items-center justify-between border-b border-workspace-border px-4 py-4 sm:px-6">
          <h2 id="task-panel-title" className="text-xl font-semibold text-slate-900">
            {task ? 'Edit task' : 'New task'}
          </h2>
          <button
            type="button"
            onClick={onClose}
            aria-label="Close task panel"
            className="grid size-11 place-items-center rounded-lg text-xl text-slate-500 hover:bg-slate-100 hover:text-slate-900"
          >
            ✕
          </button>
        </div>

        <div className="min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 py-5 sm:px-6">
          {!task && (
            <div className="mb-5 rounded-xl border border-workspace-border bg-workspace-sage p-3">
              <label htmlFor="task-ai-description" className="mb-1.5 block text-sm font-medium text-workspace-forest-deep">
                Describe the task, let AI fill the form
              </label>
              <div className="flex flex-col gap-2 sm:flex-row">
                <input
                  id="task-ai-description"
                  type="text"
                  value={aiText}
                  onChange={(e) => setAiText(e.target.value)}
                  placeholder="e.g. Finish the client report by next Friday, high priority"
                  className="min-w-0 flex-1 rounded-lg border border-workspace-border bg-white min-h-11 px-3 py-2 text-base text-slate-900 sm:text-sm placeholder:text-slate-400 outline-none focus:border-workspace-forest focus:ring-2 focus:ring-workspace-mint"
                />
                <button
                  type="button"
                  onClick={handleGenerate}
                  disabled={aiLoading || !aiText.trim()}
                  className="shrink-0 rounded-lg bg-workspace-forest px-3 py-2 text-sm font-medium text-white transition hover:bg-workspace-forest-deep disabled:cursor-not-allowed disabled:opacity-60"
                >
                  {aiLoading ? 'Generating…' : 'Generate with AI'}
                </button>
              </div>
              {aiError && <p className="mt-2 text-xs text-red-600">{aiError}</p>}
            </div>
          )}

          {error && (
            <div className="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-600">
              {error}
            </div>
          )}

          <form id="task-panel-form" onSubmit={handleSubmit} className="space-y-4">
            <div>
              <label htmlFor="task_title" className="mb-1.5 block text-sm font-medium text-slate-700">
                Title
              </label>
              <input
                id="task_title"
                name="task_title"
                type="text"
                required
                maxLength={200}
                value={form.task_title}
                onChange={handleChange}
                className="w-full rounded-lg border border-workspace-border min-h-11 px-3 py-2 text-base text-slate-900 sm:text-sm outline-none focus:border-workspace-forest focus:ring-2 focus:ring-workspace-mint"
              />
            </div>

            <div>
              <label htmlFor="task_description" className="mb-1.5 block text-sm font-medium text-slate-700">
                Description
              </label>
              <textarea
                id="task_description"
                name="task_description"
                rows={3}
                maxLength={5000}
                value={form.task_description}
                onChange={handleChange}
                className="w-full resize-none rounded-lg border border-workspace-border min-h-11 px-3 py-2 text-base text-slate-900 sm:text-sm outline-none focus:border-workspace-forest focus:ring-2 focus:ring-workspace-mint"
              />
            </div>

            {isAdmin && (
              <div>
                <label htmlFor="owner_id" className="mb-1.5 block text-sm font-medium text-slate-700">
                  Assign to
                </label>
                <select
                  id="owner_id"
                  name="owner_id"
                  value={form.owner_id}
                  onChange={handleChange}
                  className="w-full rounded-lg border border-workspace-border min-h-11 px-3 py-2 text-base text-slate-900 sm:text-sm outline-none focus:border-workspace-forest focus:ring-2 focus:ring-workspace-mint"
                >
                  <option value="">Myself ({currentUser?.name})</option>
                  {assignableUsers
                    .filter((u) => u.id !== currentUser?.id)
                    .map((u) => (
                      <option key={u.id} value={u.id}>
                        {u.name} ({u.email})
                      </option>
                    ))}
                </select>
              </div>
            )}

            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
              <div>
                <label htmlFor="status" className="mb-1.5 block text-sm font-medium text-slate-700">
                  Status
                </label>
                <select
                  id="status"
                  name="status"
                  value={form.status}
                  onChange={handleChange}
                  className="w-full rounded-lg border border-workspace-border min-h-11 px-3 py-2 text-base text-slate-900 sm:text-sm outline-none focus:border-workspace-forest focus:ring-2 focus:ring-workspace-mint"
                >
                  <option value="todo">To do</option>
                  <option value="in-progress">In progress</option>
                  <option value="done">Done</option>
                </select>
              </div>

              <div>
                <label htmlFor="priority" className="mb-1.5 block text-sm font-medium text-slate-700">
                  Priority
                </label>
                <select
                  id="priority"
                  name="priority"
                  value={form.priority}
                  onChange={handleChange}
                  className="w-full rounded-lg border border-workspace-border min-h-11 px-3 py-2 text-base text-slate-900 sm:text-sm outline-none focus:border-workspace-forest focus:ring-2 focus:ring-workspace-mint"
                >
                  <option value="low">Low</option>
                  <option value="medium">Medium</option>
                  <option value="high">High</option>
                </select>
              </div>

              <div className="col-span-2 sm:col-span-1">
                <label htmlFor="due_date" className="mb-1.5 block text-sm font-medium text-slate-700">
                  Due date
                </label>
                <input
                  id="due_date"
                  name="due_date"
                  type="date"
                  value={form.due_date ?? ''}
                  onChange={handleChange}
                  className="w-full rounded-lg border border-workspace-border min-h-11 px-3 py-2 text-base text-slate-900 sm:text-sm outline-none focus:border-workspace-forest focus:ring-2 focus:ring-workspace-mint"
                />
              </div>
            </div>
          </form>
        </div>

        <div className="flex shrink-0 justify-end gap-2 border-t border-workspace-border bg-workspace-sage px-4 pt-4 pb-[max(1rem,env(safe-area-inset-bottom))] sm:px-6">
          <button
            type="button"
            onClick={onClose}
            className="rounded-lg border border-workspace-border min-h-11 flex-1 px-4 py-2 text-sm font-medium sm:flex-none text-slate-600 hover:bg-workspace-sage"
          >
            Cancel
          </button>
          <button
            type="submit"
            form="task-panel-form"
            disabled={saving}
            className="rounded-lg bg-workspace-forest min-h-11 flex-1 px-4 py-2 text-sm font-medium sm:flex-none text-white transition hover:bg-workspace-forest-deep disabled:cursor-not-allowed disabled:opacity-60"
          >
            {saving ? 'Saving…' : task ? 'Save changes' : 'Create task'}
          </button>
        </div>
      </div>
    </dialog>
  )
}

export default TaskFormModal
