import { useState } from 'react'
import { Link, Navigate, useNavigate } from 'react-router-dom'
import { loginApi } from '../api/apiCall.js'
import { getToken, setToken } from '../api/axiosClient.js'

const inputClass = 'min-h-11 w-full rounded-xl border border-workspace-border bg-white px-3 py-2 text-base text-slate-800 outline-none placeholder:text-slate-500 focus:border-workspace-forest focus:ring-2 focus:ring-workspace-mint'

function Login() {
  const navigate = useNavigate()
  const [form, setForm] = useState({ email: '', password: '' })
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(false)

  if (getToken()) return <Navigate to="/admin" replace />

  const handleChange = (e) => {
    setForm((prev) => ({ ...prev, [e.target.name]: e.target.value }))
  }

  const handleSubmit = async (e) => {
    e.preventDefault()
    setError('')
    setLoading(true)
    try {
      const res = await loginApi(form)
      setToken(res.data.token)
      localStorage.setItem('auth_user', JSON.stringify(res.data.user))
      navigate('/admin', { replace: true })
    } catch (err) {
      setError(err.message)
    } finally {
      setLoading(false)
    }
  }

  return (
    <main className="grid min-h-dvh place-items-center bg-workspace-sage px-4 py-6 sm:py-10">
      <section className="w-full max-w-md overflow-hidden rounded-3xl border border-workspace-border bg-white shadow-xl shadow-workspace-forest/10">
        <header className="border-b border-workspace-border bg-workspace-mint px-5 py-6 text-slate-800 sm:px-9 sm:py-8">
          <div className="mb-4 flex items-center gap-2.5">
            <span aria-hidden="true" className="grid size-9 place-items-center rounded-lg bg-workspace-forest text-sm font-bold text-white">G</span>
            <span className="text-sm font-semibold">GOQii</span>
          </div>
          <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">Sign in</h1>
          <p className="mt-2 text-sm text-slate-600 sm:text-base">Access your task workspace.</p>
        </header>

        <div className="px-5 py-6 sm:px-9 sm:py-8">
          {error && (
            <div role="alert" className="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
              {error}
            </div>
          )}

          <form onSubmit={handleSubmit} aria-busy={loading} className="space-y-4">
            <div>
              <label htmlFor="email" className="mb-1.5 block text-sm font-medium text-slate-700">
                Email
              </label>
              <input
                id="email"
                name="email"
                type="email"
                autoComplete="email"
                required
                value={form.email}
                onChange={handleChange}
                placeholder="you@example.com"
                className={inputClass}
              />
            </div>

            <div>
              <div className="mb-1.5 flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                <label htmlFor="password" className="block text-sm font-medium text-slate-700">
                  Password
                </label>
                <Link to="/forgot-password" className="text-sm font-medium text-workspace-forest hover:underline">
                  Forgot password?
                </Link>
              </div>
              <input
                id="password"
                name="password"
                type="password"
                autoComplete="current-password"
                required
                value={form.password}
                onChange={handleChange}
                className={inputClass}
              />
            </div>

            <label className="flex items-center gap-2 text-sm text-slate-600">
              <input type="checkbox" className="h-4 w-4 accent-workspace-forest focus-visible:outline-workspace-forest" />
              Remember me
            </label>

            <button
              type="submit"
              disabled={loading}
              className="min-h-11 w-full rounded-xl bg-workspace-forest text-white px-4 py-2.5 font-semibold transition hover:bg-workspace-forest-deep focus-visible:ring-2 focus-visible:ring-workspace-forest focus-visible:ring-offset-2 focus-visible:ring-offset-white disabled:opacity-60"
            >
              {loading ? 'Signing in…' : 'Sign in'}
            </button>
          </form>

          <p className="mt-6 border-t border-workspace-border pt-5 text-center text-sm text-slate-600">
            Don't have an account?{' '}
            <Link to="/register" className="font-semibold text-workspace-forest hover:underline">
              Create an account
            </Link>
          </p>
        </div>
      </section>
    </main>
  )
}

export default Login
