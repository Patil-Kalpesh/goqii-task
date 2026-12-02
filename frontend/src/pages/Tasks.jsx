import { useEffect, useRef, useState } from 'react'
import { createTaskApi, deleteTaskApi, getTasksApi, updateTaskApi } from '../api/apiCall.js'
import TaskFormModal from '../components/TaskFormModal.jsx'

const PAGE_SIZES = [5, 10, 25, 50]

const statusFilters = [
  { value: '', label: 'All' },
  { value: 'todo', label: 'To do' },
  { value: 'in-progress', label: 'In progress' },
  { value: 'done', label: 'Done' },
]

const statusStyles = {
  todo: 'bg-slate-100 text-slate-700',
  'in-progress': 'bg-amber-100 text-amber-700',
  done: 'bg-green-100 text-green-700',
}

const priorityStyles = {
  low: 'bg-slate-100 text-slate-600',
  medium: 'bg-amber-100 text-amber-700',
  high: 'bg-red-100 text-red-700',
}

const statusLabels = { todo: 'To do', 'in-progress': 'In progress', done: 'Done' }

function Tasks() {
  const [tasks, setTasks] = useState([])
  const [meta, setMeta] = useState({ page: 1, total: 0, total_pages: 1 })
  const [status, setStatus] = useState('')
  const [page, setPage] = useState(1)
  const [pageSize, setPageSize] = useState(PAGE_SIZES[0])
  const tableScrollRef = useRef(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  const [modalOpen, setModalOpen] = useState(false)
  const [editingTask, setEditingTask] = useState(null)
  const [deletingId, setDeletingId] = useState(null)
  const [refresh, setRefresh] = useState(0)

  useEffect(() => {
    let active = true
    const fetchTasks = async () => {
      setLoading(true)
      setError('')
      try {
        const res = await getTasksApi({ status: status || undefined, page, per_page: pageSize })
        if (!active) return
        const pagination = res.meta ?? { page: 1, total: res.data.length, total_pages: 1 }
        const lastPage = Math.max(1, pagination.total_pages)
        if (page > lastPage) {
          setPage(lastPage)
          return
        }
        setTasks(res.data)
        setMeta(pagination)
        setLoading(false)
      } catch (err) {
        if (!active) return
        setTasks([])
        setMeta({ page, total: 0, total_pages: 1 })
        setError(err.message)
        setLoading(false)
      }
    }
    fetchTasks()
    return () => {
      active = false
    }
  }, [status, page, pageSize, refresh])

  useEffect(() => {
    tableScrollRef.current.scrollTop = 0
  }, [status, page, pageSize])

  const openCreateModal = () => {
    setEditingTask(null)
    setModalOpen(true)
  }

  const openEditModal = (task) => {
    setEditingTask(task)
    setModalOpen(true)
  }

  const handleSubmit = async (payload) => {
    if (editingTask) {
      await updateTaskApi(editingTask.id, payload)
    } else {
      await createTaskApi(payload)
    }
    setModalOpen(false)
    setRefresh((current) => current + 1)
  }

  const handleDelete = async (task) => {
    if (!window.confirm(`Delete "${task.task_title}"?`)) return
    setDeletingId(task.id)
    try {
      await deleteTaskApi(task.id)
      setRefresh((current) => current + 1)
    } catch (err) {
      setError(err.message)
    } finally {
      setDeletingId(null)
    }
  }

  const showOwnerColumn = tasks.some((task) => task.owner_name)
  const columnCount = showOwnerColumn ? 6 : 5
  const firstTaskIndex = (meta.page - 1) * pageSize
  const taskCount = meta.total === 0
    ? '0 tasks'
    : `Showing ${firstTaskIndex + 1}–${firstTaskIndex + tasks.length} of ${meta.total} tasks`

  return (
    <div className="space-y-4">
      <div className="flex flex-col items-stretch justify-between gap-3 rounded-2xl sm:flex-row sm:flex-wrap sm:items-center border border-workspace-border bg-white p-3 shadow-sm">
        <div role="group" aria-label="Filter by status" className="grid grid-cols-2 gap-1 rounded-lg bg-slate-100 p-1 min-[400px]:grid-cols-4">
          {statusFilters.map((f) => (
            <button
              key={f.value}
              type="button"
              aria-pressed={status === f.value}
              onClick={() => {
                setStatus(f.value)
                setPage(1)
              }}
              className={`min-h-11 rounded-md px-2 py-1.5 text-sm font-medium transition ${
                status === f.value
                  ? 'bg-white text-workspace-forest shadow-sm'
                  : 'text-slate-500 hover:text-slate-700'
              }`}
            >
              {f.label}
            </button>
          ))}
        </div>

        <button
          type="button"
          onClick={openCreateModal}
          className="min-h-11 rounded-lg bg-workspace-forest px-4 py-2 text-sm font-medium text-white transition hover:bg-workspace-forest-deep"
        >
          + New task
        </button>
      </div>

      {error && (
        <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-600">
          {error}
        </div>
      )}

      <div className="overflow-hidden rounded-2xl border border-workspace-border bg-white shadow-sm" aria-busy={loading}>
        <div
          ref={tableScrollRef}
          role="region"
          aria-label="Task table"
          tabIndex={0}
          className="max-h-[clamp(12rem,calc(100dvh_-_18rem),34rem)] overflow-auto focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-workspace-forest"
        >
          <table role="table" className="block w-full md:table md:min-w-[40rem] border-separate border-spacing-0 text-left text-sm">
            <thead className="hidden sticky top-0 z-10 bg-workspace-sage md:table-header-group text-xs uppercase tracking-wide text-slate-500 shadow-[0_1px_0_var(--color-workspace-border)]">
              <tr role="row">
                <th className="px-4 py-3 font-medium">Title</th>
                <th className="px-4 py-3 font-medium">Status</th>
                <th className="px-4 py-3 font-medium">Priority</th>
                <th className="px-4 py-3 font-medium">Due date</th>
                {showOwnerColumn && <th className="px-4 py-3 font-medium">Owner</th>}
                <th className="px-4 py-3 font-medium text-right">Actions</th>
              </tr>
            </thead>
            <tbody role="rowgroup" className="block divide-y divide-workspace-border md:table-row-group md:divide-y-0 md:[&>tr+tr>td]:border-t md:[&>tr+tr>td]:border-slate-100">
              {loading && (
                <tr role="row">
                  <td role="cell" colSpan={columnCount} className="block px-4 py-10 md:table-cell text-center text-slate-400">
                    Loading tasks…
                  </td>
                </tr>
              )}

              {!loading && tasks.length === 0 && !error && (
                <tr role="row">
                  <td role="cell" colSpan={columnCount} className="block px-4 py-10 md:table-cell text-center text-slate-400">
                    No tasks found.
                  </td>
                </tr>
              )}

              {!loading &&
                tasks.map((task) => (
                  <tr role="row" key={task.id} className="grid grid-cols-2 gap-x-3 gap-y-2 px-3 py-3 hover:bg-workspace-sage md:table-row">
                    <td role="cell" className="col-span-2 md:px-4 md:py-3">
                      <p className="font-medium wrap-anywhere text-slate-900">{task.task_title}</p>
                      {task.task_description && (
                        <p className="mt-0.5 line-clamp-1 text-xs text-slate-500">
                          {task.task_description}
                        </p>
                      )}
                    </td>
                    <td role="cell" className="md:px-4 md:py-3">
                      <span
                        className={`whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium ${statusStyles[task.status]}`}
                      >
                        {statusLabels[task.status]}
                      </span>
                    </td>
                    <td role="cell" className="md:px-4 md:py-3">
                      <span
                        className={`whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium capitalize ${priorityStyles[task.priority]}`}
                      >
                        {task.priority}
                      </span>
                    </td>
                    <td role="cell" className="wrap-anywhere text-slate-600 md:px-4 md:py-3"><span className="block text-xs text-slate-500 md:hidden">Due date</span>{task.due_date ?? '—'}</td>
                    {showOwnerColumn && (
                      <td role="cell" className="wrap-anywhere text-slate-600 md:px-4 md:py-3"><span className="block text-xs text-slate-500 md:hidden">Owner</span>{task.owner_name ?? '—'}</td>
                    )}
                    <td role="cell" className="col-span-2 md:px-4 md:py-3">
                      <div className="flex justify-end gap-2">
                        <button
                          type="button"
                          onClick={() => openEditModal(task)}
                          className="min-h-11 rounded-lg px-3 py-1.5 text-sm md:min-h-0 md:px-2.5 md:text-xs font-medium text-workspace-forest hover:bg-workspace-sage"
                        >
                          Edit
                        </button>
                        <button
                          type="button"
                          onClick={() => handleDelete(task)}
                          disabled={deletingId === task.id}
                          className="min-h-11 rounded-lg px-3 py-1.5 text-sm md:min-h-0 md:px-2.5 md:text-xs font-medium text-red-600 hover:bg-red-50 disabled:opacity-50"
                        >
                          {deletingId === task.id ? 'Deleting…' : 'Delete'}
                        </button>
                      </div>
                    </td>
                  </tr>
                ))}
            </tbody>
          </table>
        </div>

        <nav aria-label="Task pagination" className="grid grid-cols-1 items-center gap-3 min-[400px]:grid-cols-2 sm:flex sm:flex-wrap sm:justify-between border-t border-workspace-border bg-workspace-sage px-4 py-3 text-sm text-slate-600">
          <label className="flex items-center gap-2 font-medium">
            Rows per page
            <span className="relative">
              <select
                value={pageSize}
                onChange={(event) => {
                  setPageSize(Number(event.target.value))
                  setPage(1)
                }}
                className="min-h-11 appearance-none rounded-lg sm:min-h-0 border border-workspace-border bg-white py-1.5 pl-3 pr-8 text-slate-900"
              >
                {PAGE_SIZES.map((size) => <option key={size} value={size}>{size}</option>)}
              </select>
              <span aria-hidden="true" className="pointer-events-none absolute right-3 top-1/2 size-1.5 -translate-y-2/3 rotate-45 border-b border-r border-slate-600" />
            </span>
          </label>
          <p aria-live="polite">
            {loading ? 'Loading tasks…' : error && tasks.length === 0 ? 'Task count unavailable' : taskCount}
          </p>
          <div className="flex gap-2 min-[400px]:col-span-2">
            <button
              type="button"
              disabled={loading || page <= 1}
              onClick={() => setPage((p) => p - 1)}
              className="min-h-11 flex-1 rounded-lg border border-workspace-border bg-white px-3 py-1.5 sm:min-h-0 font-medium enabled:hover:border-workspace-forest enabled:hover:text-workspace-forest disabled:opacity-40"
            >
              Previous
            </button>
            <button
              type="button"
              disabled={loading || page >= meta.total_pages}
              onClick={() => setPage((p) => p + 1)}
              className="min-h-11 flex-1 rounded-lg border border-workspace-border bg-white px-3 py-1.5 sm:min-h-0 font-medium enabled:hover:border-workspace-forest enabled:hover:text-workspace-forest disabled:opacity-40"
            >
              Next
            </button>
          </div>
        </nav>
      </div>

      <TaskFormModal
        open={modalOpen}
        task={editingTask}
        onClose={() => setModalOpen(false)}
        onSubmit={handleSubmit}
      />
    </div>
  )
}

export default Tasks
