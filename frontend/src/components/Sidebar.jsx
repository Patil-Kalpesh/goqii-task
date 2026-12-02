import { NavLink, useNavigate } from 'react-router-dom'
import { logoutApi } from '../api/apiCall.js'
import { clearToken } from '../api/axiosClient.js'

const navItems = [
  { to: '/admin', label: 'Tasks', end: true },
  { to: '/admin/users', label: 'Users', adminOnly: true },
]

function Sidebar() {
  const navigate = useNavigate()
  const user = JSON.parse(localStorage.getItem('auth_user') ?? 'null')
  const isAdmin = user?.user_type === 'admin'

  const handleLogout = async () => {
    try {
      await logoutApi()
    } finally {
      clearToken()
      localStorage.removeItem('auth_user')
      navigate('/login')
    }
  }

  return (
    <aside className="grid grid-cols-[1fr_auto] gap-3 border-b border-workspace-border bg-workspace-mint px-4 py-3 text-workspace-forest-deep lg:border-r lg:border-b-0 lg:sticky lg:top-0 lg:flex lg:h-dvh lg:w-60 lg:shrink-0 lg:flex-col lg:gap-6 lg:p-4">
      <div className="flex items-center gap-3 lg:px-2 lg:py-3">
        <div className="grid size-10 shrink-0 place-items-center rounded-xl bg-workspace-forest font-bold text-white">
          G
        </div>
        <div>
          <p className="font-semibold tracking-tight">GOQii</p>
          <p className="text-xs text-slate-600">{isAdmin ? 'Admin panel' : 'Task workspace'}</p>
        </div>
      </div>

      <nav aria-label="Workspace" className="col-span-2 row-start-2 flex flex-1 gap-2 border-t border-workspace-border pt-3 lg:block lg:space-y-1">
        {navItems
          .filter((item) => !item.adminOnly || isAdmin)
          .map((item) => (
          <NavLink
            key={item.to}
            to={item.to}
            end={item.end}
            className={({ isActive }) =>
              `flex items-center min-h-11 rounded-lg border-l-2 px-3 py-2.5 text-sm font-medium transition ${
                isActive
                  ? 'border-workspace-forest bg-white/80 text-workspace-forest-deep'
                  : 'border-transparent text-slate-700 hover:bg-white/50 hover:text-workspace-forest-deep'
              }`
            }
          >
            {item.label}
          </NavLink>
        ))}
      </nav>

      <div className="col-start-2 row-start-1 self-center lg:w-full lg:border-t lg:border-workspace-border lg:pt-4">
        <div className="hidden items-center gap-3 rounded-lg px-2 pb-3 lg:flex">
          <div className="grid size-9 shrink-0 place-items-center rounded-full bg-white/80 text-sm font-semibold text-workspace-forest">
            {user?.name?.[0]?.toUpperCase() ?? 'A'}
          </div>
          <div className="min-w-0 flex-1">
            <p className="truncate text-sm font-medium">{user?.name ?? 'Account'}</p>
            <p className="truncate text-xs text-slate-600">{user?.email ?? ''}</p>
          </div>
        </div>
        <button
          type="button"
          onClick={handleLogout}
          className="min-h-11 w-full rounded-lg border border-workspace-border bg-white/50 px-3 py-2 text-sm font-medium text-workspace-forest-deep transition hover:border-workspace-forest hover:bg-white"
        >
          Logout
        </button>
      </div>
    </aside>
  )
}

export default Sidebar
