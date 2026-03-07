import { useState } from 'react'
import type { FormEvent } from 'react'
import { useNavigate, Link } from 'react-router-dom'
import { motion } from 'framer-motion'
import { Lock, Eye, EyeOff, ShieldCheck } from 'lucide-react'
import toast from 'react-hot-toast'

export default function ResetPassword() {
  const navigate = useNavigate()
  const [newPw, setNewPw] = useState('')
  const [confirmPw, setConfirmPw] = useState('')
  const [showNew, setShowNew] = useState(false)
  const [showConfirm, setShowConfirm] = useState(false)
  const [loading, setLoading] = useState(false)

  const strength = newPw.length === 0 ? 0 : newPw.length < 6 ? 1 : newPw.length < 10 ? 2 : 3
  const strengthColors = ['', 'bg-red-500', 'bg-yellow-400', 'bg-green-500']
  const strengthLabels = ['', 'Weak', 'Fair', 'Strong']

  async function handleSubmit(e: FormEvent) {
    e.preventDefault()
    if (newPw.length < 6) { toast.error('Password must be at least 6 characters'); return }
    if (newPw !== confirmPw) { toast.error('Passwords do not match'); return }
    setLoading(true)
    try {
      const form = new URLSearchParams({ action: 'reset_password', new_password: newPw, confirm_password: confirmPw })
      const resp = await fetch('/pages/reset_password.php', {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: form,
      })
      const text = await resp.text()
      if (text.includes('successfully') || resp.ok) {
        toast.success('Password reset! Redirecting to login…')
        setTimeout(() => navigate('/login'), 1500)
      } else {
        toast.error('Reset failed. Try again.')
      }
    } catch {
      // Fallback: POST to PHP page
      try {
        const form = new URLSearchParams({ action: 'reset_password', new_password: newPw, confirm_password: confirmPw })
        const resp = await fetch('/pages/reset_password.php', {
          method: 'POST',
          credentials: 'include',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: form,
        })
        const text = await resp.text()
        if (text.includes('successfully')) {
          toast.success('Password reset!')
          setTimeout(() => navigate('/login'), 1500)
        } else {
          toast.error('Reset failed. Try again.')
        }
      } catch {
        toast.error('Network error')
      }
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="min-h-screen flex items-center justify-center bg-gradient-to-br from-slate-900 via-blue-950 to-slate-900">
      <motion.div
        initial={{ opacity: 0, y: 32 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ duration: 0.45 }}
        className="relative w-full max-w-sm mx-4"
      >
        <div className="bg-white/10 backdrop-blur-xl border border-white/20 rounded-2xl shadow-2xl p-8">
          <div className="flex flex-col items-center mb-8">
            <div className="w-14 h-14 bg-gradient-to-br from-green-500 to-green-700 rounded-xl flex items-center justify-center shadow-lg mb-4">
              <ShieldCheck size={24} className="text-white" />
            </div>
            <h1 className="text-2xl font-bold text-white">Set New Password</h1>
            <p className="text-slate-400 text-sm mt-1">Choose a strong password</p>
          </div>

          <form onSubmit={handleSubmit} className="space-y-5">
            {/* New password */}
            <div>
              <label className="block text-sm font-medium text-slate-300 mb-1.5">New Password</label>
              <div className="relative">
                <Lock size={16} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                <input
                  type={showNew ? 'text' : 'password'}
                  value={newPw}
                  onChange={e => setNewPw(e.target.value)}
                  required
                  minLength={6}
                  placeholder="Minimum 6 characters"
                  className="w-full bg-white/10 border border-white/20 text-white placeholder-slate-400 rounded-xl py-3 pl-10 pr-10 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 transition"
                />
                <button type="button" onClick={() => setShowNew(!showNew)} className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white">
                  {showNew ? <EyeOff size={16} /> : <Eye size={16} />}
                </button>
              </div>
              {/* Strength meter */}
              {newPw.length > 0 && (
                <div className="mt-2">
                  <div className="flex gap-1 h-1.5">
                    {[1, 2, 3].map(i => (
                      <div key={i} className={`flex-1 rounded-full transition-colors ${i <= strength ? strengthColors[strength] : 'bg-white/10'}`} />
                    ))}
                  </div>
                  <p className={`text-xs mt-1 ${strength === 1 ? 'text-red-400' : strength === 2 ? 'text-yellow-400' : 'text-green-400'}`}>
                    {strengthLabels[strength]}
                  </p>
                </div>
              )}
            </div>

            {/* Confirm password */}
            <div>
              <label className="block text-sm font-medium text-slate-300 mb-1.5">Confirm Password</label>
              <div className="relative">
                <Lock size={16} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                <input
                  type={showConfirm ? 'text' : 'password'}
                  value={confirmPw}
                  onChange={e => setConfirmPw(e.target.value)}
                  required
                  placeholder="Repeat new password"
                  className={`w-full bg-white/10 border text-white placeholder-slate-400 rounded-xl py-3 pl-10 pr-10 text-sm focus:outline-none focus:ring-2 transition ${
                    confirmPw && confirmPw !== newPw ? 'border-red-500 focus:ring-red-500' : 'border-white/20 focus:ring-green-500'
                  }`}
                />
                <button type="button" onClick={() => setShowConfirm(!showConfirm)} className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white">
                  {showConfirm ? <EyeOff size={16} /> : <Eye size={16} />}
                </button>
              </div>
              {confirmPw && confirmPw !== newPw && (
                <p className="text-xs text-red-400 mt-1">Passwords do not match</p>
              )}
            </div>

            <motion.button
              type="submit"
              disabled={loading || !newPw || !confirmPw || newPw !== confirmPw}
              whileTap={{ scale: 0.97 }}
              className="w-full bg-gradient-to-r from-green-600 to-green-700 hover:from-green-500 hover:to-green-600 text-white font-semibold py-3 rounded-xl flex items-center justify-center gap-2 shadow-lg disabled:opacity-50 disabled:cursor-not-allowed transition-all"
            >
              {loading ? <svg className="animate-spin w-5 h-5" viewBox="0 0 24 24" fill="none"><circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4"/><path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg> : <ShieldCheck size={18} />}
              {loading ? 'Resetting…' : 'Reset Password'}
            </motion.button>
          </form>

          <div className="mt-5 text-center">
            <Link to="/login" className="text-sm text-slate-400 hover:text-white transition">← Back to Login</Link>
          </div>
        </div>
      </motion.div>
    </div>
  )
}
