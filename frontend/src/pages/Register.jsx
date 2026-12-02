import { useRef, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { registerApi } from '../api/apiCall.js'

const emptyForm = { name: '', email: '', phone: '', password: '', confirmPassword: '' }
const inputClass = 'min-h-11 w-full rounded-xl border border-workspace-border bg-white px-3 py-2 text-base text-slate-800 outline-none placeholder:text-slate-500 focus:border-workspace-forest focus:ring-2 focus:ring-workspace-mint'

function Register() {
  const navigate = useNavigate()
  const successDialog = useRef(null)
  const [form, setForm] = useState(emptyForm)
  const [error, setError] = useState('')
  const [fieldErrors, setFieldErrors] = useState({})
  const [loading, setLoading] = useState(false)

  const handleChange = (e) => {
    setForm((prev) => ({ ...prev, [e.target.name]: e.target.value }))
  }

  const handleSubmit = async (e) => {
    e.preventDefault()
    setError('')
    setFieldErrors({})

    if (form.password !== form.confirmPassword) {
      setError('Passwords do not match')
      return
    }

    setLoading(true)
    try {
      await registerApi({
        name: form.name,
        email: form.email,
        phone: form.phone || undefined,
        password: form.password,
      })
      setForm(emptyForm)
      successDialog.current?.showModal()
    } catch (err) {
      setError(err.message)
      setFieldErrors(err.errors ?? {})
    } finally {
      setLoading(false)
    }
  }

  const goToSignIn = () => navigate('/login', { replace: true })

  return (
    <main className="grid min-h-dvh place-items-center bg-workspace-sage px-4 py-6 sm:py-10">
      <section className="w-full max-w-2xl overflow-hidden rounded-3xl border border-workspace-border bg-white shadow-xl shadow-workspace-forest/10">
        <header className="border-b border-workspace-border bg-workspace-mint px-5 py-6 text-slate-800 sm:px-9 sm:py-8">
          <div className="mb-4 flex items-center gap-2.5">
            <span aria-hidden="true" className="grid size-9 place-items-center rounded-lg bg-workspace-forest text-sm font-bold text-white">G</span>
            <span className="text-sm font-semibold">GOQii</span>
          </div>
          <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">Create an account</h1>
          <p className="mt-2 text-sm text-slate-600 sm:text-base">Set up your account to start managing tasks.</p>
        </header>

        <div className="px-5 py-6 sm:px-9 sm:py-8">
          {error && (
            <div role="alert" className="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
              {error}
            </div>
          )}

          <form onSubmit={handleSubmit} aria-busy={loading} className="grid gap-4 sm:grid-cols-2">
            <div>
              <label htmlFor="name" className="mb-1.5 block text-sm font-medium text-slate-700">
                Full name
              </label>
              <input
                id="name"
                name="name"
                type="text"
                autoComplete="name"
                required
                maxLength={150}
                value={form.name}
                onChange={handleChange}
                placeholder="Jane Doe"
                className={inputClass}
              />
              {fieldErrors.name && <p className="mt-1 text-xs text-red-700">{fieldErrors.name[0]}</p>}
            </div>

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
                maxLength={191}
                value={form.email}
                onChange={handleChange}
                placeholder="you@example.com"
                className={inputClass}
              />
              {fieldErrors.email && <p className="mt-1 text-xs text-red-700">{fieldErrors.email[0]}</p>}
            </div>

            <div className="sm:col-span-2">
              <label htmlFor="phone" className="mb-1.5 block text-sm font-medium text-slate-700">
                Phone <span className="font-normal text-slate-500">(optional)</span>
              </label>
              <input
                id="phone"
                name="phone"
                type="tel"
                autoComplete="tel"
                maxLength={20}
                value={form.phone}
                onChange={handleChange}
                placeholder="9876543210"
                className={inputClass}
              />
              {fieldErrors.phone && <p className="mt-1 text-xs text-red-700">{fieldErrors.phone[0]}</p>}
            </div>

            <div>
              <label htmlFor="password" className="mb-1.5 block text-sm font-medium text-slate-700">
                Password
              </label>
              <input
                id="password"
                name="password"
                type="password"
                autoComplete="new-password"
                required
                minLength={6}
                value={form.password}
                onChange={handleChange}
                placeholder="At least 6 characters"
                className={inputClass}
              />
              {fieldErrors.password && <p className="mt-1 text-xs text-red-700">{fieldErrors.password[0]}</p>}
            </div>

            <div>
              <label htmlFor="confirmPassword" className="mb-1.5 block text-sm font-medium text-slate-700">
                Confirm password
              </label>
              <input
                id="confirmPassword"
                name="confirmPassword"
                type="password"
                autoComplete="new-password"
                required
                minLength={6}
                value={form.confirmPassword}
                onChange={handleChange}
                placeholder="Re-enter your password"
                className={inputClass}
              />
            </div>

            <button
              type="submit"
              disabled={loading}
              className="mt-1 min-h-11 w-full rounded-xl bg-workspace-forest text-white px-4 py-2.5 font-semibold transition hover:bg-workspace-forest-deep focus-visible:ring-2 focus-visible:ring-workspace-forest focus-visible:ring-offset-2 focus-visible:ring-offset-white disabled:opacity-60 sm:col-span-2"
            >
              {loading ? 'Creating account…' : 'Create account'}
            </button>
          </form>

          <p className="mt-6 text-center text-sm text-slate-500">
            Already have an account?{' '}
            <Link to="/login" className="font-medium text-workspace-forest hover:text-workspace-forest-deep">
              Sign in
            </Link>
          </p>
        </div>
      </section>

      <dialog
        ref={successDialog}
        aria-labelledby="registration-success-title"
        aria-describedby="registration-success-message"
        onCancel={(event) => {
          event.preventDefault()
          goToSignIn()
        }}
        className="fixed inset-0 m-auto w-[calc(100%_-_2rem)] max-w-sm rounded-2xl bg-white p-6 text-center shadow-2xl backdrop:bg-workspace-forest-deep/35 sm:p-8"
      >
        <span aria-hidden="true" className="mx-auto mb-4 grid size-12 place-items-center rounded-full bg-workspace-mint text-xl font-bold text-workspace-forest">✓</span>
        <h2 id="registration-success-title" className="text-xl font-bold text-slate-800">Account created</h2>
        <p id="registration-success-message" className="mt-2 text-slate-600">Your registration was successful. You can now sign in.</p>
        <button type="button" onClick={goToSignIn} className="mt-5 min-h-11 w-full rounded-xl bg-workspace-forest text-white px-4 py-2.5 font-semibold hover:bg-workspace-forest-deep focus-visible:ring-2 focus-visible:ring-workspace-forest focus-visible:ring-offset-2 focus-visible:ring-offset-white">
          Continue to sign in
        </button>
      </dialog>
    </main>
  )
}

export default Register
