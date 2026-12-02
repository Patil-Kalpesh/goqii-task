import { Outlet, useLocation } from 'react-router-dom'
import Sidebar from '../components/Sidebar.jsx'

const pages = {
  '/admin': { title: 'Tasks', description: 'Track task status, priorities, and due dates.' },
  '/admin/users': { title: 'Users', description: 'View user accounts, roles, and task assignments.' },
}

function AdminLayout() {
  const { pathname } = useLocation()
  const { title, description } = pages[pathname.replace(/\/$/, '')] ?? pages['/admin']

  return (
    <div className="min-h-screen bg-workspace-sage text-slate-900 lg:flex">
      <Sidebar />
      <div className="min-w-0 flex-1">
        <header className="sticky top-0 z-20 border-b border-workspace-border bg-workspace-sage">
          <div className="mx-auto max-w-7xl px-4 py-3 sm:px-6 lg:px-8">
            <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">{title}</h1>
            <p className="mt-1 text-sm text-slate-600 sm:text-base">{description}</p>
          </div>
        </header>
        <main className="mx-auto max-w-7xl px-4 py-4 sm:px-6 sm:py-6 lg:px-8">
          <Outlet />
        </main>
      </div>
    </div>
  )
}

export default AdminLayout
