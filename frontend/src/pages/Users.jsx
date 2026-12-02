import { useEffect, useState } from 'react'
import { getUsersApi } from '../api/apiCall.js'

const roleStyles = {
  admin: 'bg-workspace-mint text-workspace-forest',
  user: 'bg-slate-100 text-slate-700',
}

const statusStyles = {
  active: 'bg-green-100 text-green-700',
  inactive: 'bg-red-100 text-red-700',
}

function Users() {
  const [users, setUsers] = useState([])
  const [meta, setMeta] = useState({ page: 1, per_page: 10, total: 0, total_pages: 1 })
  const [page, setPage] = useState(1)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    const fetchUsers = async () => {
      setLoading(true)
      setError('')
      try {
        const res = await getUsersApi({ page, per_page: 10 })
        setUsers(res.data)
        setMeta(res.meta ?? { page: 1, per_page: 10, total: res.data.length, total_pages: 1 })
      } catch (err) {
        setError(err.message)
      } finally {
        setLoading(false)
      }
    }
    fetchUsers()
  }, [page])

  return (
    <div className="space-y-4">
      {error && (
        <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-600">
          {error}
        </div>
      )}

      <div role="region" aria-label="Users table" tabIndex={0} className="overflow-x-auto focus-visible:outline-workspace-forest rounded-2xl border border-workspace-border bg-white shadow-sm" aria-busy={loading}>
        <table className="w-full min-w-[42rem] text-left text-sm">
          <thead className="border-b border-workspace-border bg-workspace-sage text-xs uppercase tracking-wide text-slate-500">
            <tr>
              <th className="px-4 py-3 font-medium">Name</th>
              <th className="px-4 py-3 font-medium">Email</th>
              <th className="px-4 py-3 font-medium">Phone</th>
              <th className="px-4 py-3 font-medium">Role</th>
              <th className="px-4 py-3 font-medium">Status</th>
              <th className="px-4 py-3 font-medium text-right">Tasks</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {loading && (
              <tr>
                <td colSpan={6} className="px-4 py-10 text-center text-slate-400">
                  Loading users…
                </td>
              </tr>
            )}

            {!loading && users.length === 0 && !error && (
              <tr>
                <td colSpan={6} className="px-4 py-10 text-center text-slate-400">
                  No users found.
                </td>
              </tr>
            )}

            {!loading &&
              users.map((user) => (
                <tr key={user.id} className="hover:bg-workspace-sage">
                  <td className="px-4 py-3">
                    <div className="flex items-center gap-3">
                      <div className="flex h-8 w-8 items-center justify-center shrink-0 rounded-full bg-workspace-sage text-sm font-semibold text-workspace-forest">
                        {user.name?.[0]?.toUpperCase()}
                      </div>
                      <span className="font-medium text-slate-900">{user.name}</span>
                    </div>
                  </td>
                  <td className="px-4 py-3 text-slate-600">{user.email}</td>
                  <td className="px-4 py-3 text-slate-600">{user.phone ?? '—'}</td>
                  <td className="px-4 py-3">
                    <span
                      className={`whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium capitalize ${roleStyles[user.user_type]}`}
                    >
                      {user.user_type}
                    </span>
                  </td>
                  <td className="px-4 py-3">
                    <span
                      className={`whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium capitalize ${statusStyles[user.status]}`}
                    >
                      {user.status}
                    </span>
                  </td>
                  <td className="px-4 py-3 text-right text-slate-600">{user.task_count}</td>
                </tr>
              ))}
          </tbody>
        </table>
      </div>

      {meta.total_pages > 1 && (
        <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-workspace-border bg-white px-4 py-3 text-sm text-slate-600">
          <p>
            Page {meta.page} of {meta.total_pages} ({meta.total} users)
          </p>
          <div className="flex gap-2">
            <button
              type="button"
              disabled={page <= 1}
              onClick={() => setPage((p) => p - 1)}
              className="rounded-lg border border-workspace-border px-3 py-1.5 font-medium enabled:hover:border-workspace-forest enabled:hover:text-workspace-forest disabled:opacity-40"
            >
              Previous
            </button>
            <button
              type="button"
              disabled={page >= meta.total_pages}
              onClick={() => setPage((p) => p + 1)}
              className="rounded-lg border border-workspace-border px-3 py-1.5 font-medium enabled:hover:border-workspace-forest enabled:hover:text-workspace-forest disabled:opacity-40"
            >
              Next
            </button>
          </div>
        </div>
      )}
    </div>
  )
}

export default Users
