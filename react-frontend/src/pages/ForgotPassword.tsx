import { useState } from 'react'
import type { FormEvent } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { motion, AnimatePresence } from 'framer-motion'
import { Mail, Key, ArrowLeft, ShieldCheck } from 'lucide-react'
import toast from 'react-hot-toast'

type Step = 'send' | 'verify'

export default function ForgotPassword() {
  const navigate = useNavigate()
  const [step, setStep] = useState<Step>('send')
  const [otp, setOtp] = useState('')
  const [loading, setLoading] = useState(false)

  async function handleSendOtp(e: FormEvent) {
    e.preventDefault()
    setLoading(true)
    try {
      const form = new URLSearchParams({ action: 'send_otp' })
      const resp = await fetch('/pages/forgot_password.php', {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: form,
      })
      const text = await resp.text()
      if (text.includes('OTP has been sent') || text.includes('sent') || resp.ok) {
        toast.success('OTP sent to registered email!')
        setStep('verify')
      } else {
        toast.error('Failed to send OTP. Check SMTP settings.')
      }
    } catch {
      toast.error('Network error')
    } finally {
      setLoading(false)
    }
  }

  async function handleVerifyOtp(e: FormEvent) {
    e.preventDefault()
    if (otp.length !== 6) { toast.error('Enter a 6-digit OTP'); return }
    setLoading(true)
    try {
      const form = new URLSearchParams({ action: 'verify_otp', otp })
      const resp = await fetch('/pages/forgot_password.php', {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: form,
      })
      // PHP page redirects on success — if we get a 200 pointing to reset_password, it worked
      if (resp.redirected || resp.url.includes('reset_password') || resp.ok) {
        toast.success('OTP verified!')
        navigate('/reset-password')
      } else {
        toast.error('Invalid OTP. Try again.')
      }
    } catch {
      toast.error('Verification failed')
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="min-h-screen flex items-center justify-center bg-gradient-to-br from-slate-900 via-blue-950 to-slate-900">
      <div className="absolute inset-0 overflow-hidden pointer-events-none">
        <div className="absolute -top-40 -right-40 w-96 h-96 bg-orange-500/10 rounded-full blur-3xl" />
        <div className="absolute -bottom-40 -left-40 w-96 h-96 bg-blue-500/10 rounded-full blur-3xl" />
      </div>

      <motion.div
        initial={{ opacity: 0, y: 32 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ duration: 0.45 }}
        className="relative w-full max-w-sm mx-4"
      >
        <div className="bg-white/10 backdrop-blur-xl border border-white/20 rounded-2xl shadow-2xl p-8">
          {/* Back link */}
          <Link to="/login" className="inline-flex items-center gap-1.5 text-sm text-slate-400 hover:text-white mb-6 transition">
            <ArrowLeft size={14} /> Back to Login
          </Link>

          {/* Icon + title */}
          <div className="flex flex-col items-center mb-8">
            <div className="w-14 h-14 bg-gradient-to-br from-orange-500 to-orange-700 rounded-xl flex items-center justify-center shadow-lg mb-4">
              <Key size={24} className="text-white" />
            </div>
            <h1 className="text-2xl font-bold text-white">Forgot Password</h1>
            <p className="text-slate-400 text-sm mt-1 text-center">
              {step === 'send' ? 'Send a one-time code to your email' : 'Enter the 6-digit code you received'}
            </p>
          </div>

          {/* Step indicator */}
          <div className="flex justify-center gap-2 mb-6">
            {['Send OTP', 'Verify OTP'].map((label, i) => (
              <div key={i} className="flex items-center gap-1.5">
                <div className={`w-6 h-6 rounded-full text-xs font-bold flex items-center justify-center transition-colors ${
                  (step === 'send' && i === 0) || (step === 'verify' && i === 1)
                    ? 'bg-orange-500 text-white'
                    : i === 0 && step === 'verify'
                    ? 'bg-green-500 text-white'
                    : 'bg-white/20 text-slate-400'
                }`}>
                  {i === 0 && step === 'verify' ? '✓' : i + 1}
                </div>
                <span className="text-xs text-slate-400">{label}</span>
                {i === 0 && <div className="w-8 h-px bg-white/20 ml-1" />}
              </div>
            ))}
          </div>

          <AnimatePresence mode="wait">
            {step === 'send' ? (
              <motion.form
                key="send"
                initial={{ opacity: 0, x: -20 }}
                animate={{ opacity: 1, x: 0 }}
                exit={{ opacity: 0, x: -20 }}
                onSubmit={handleSendOtp}
                className="space-y-5"
              >
                <div className="p-4 bg-white/5 border border-white/10 rounded-xl text-sm text-slate-300">
                  <Mail size={16} className="inline mr-2 text-orange-400" />
                  An OTP will be sent to <strong className="text-white">info@handwriterspublication.com</strong>
                </div>
                <motion.button
                  type="submit"
                  disabled={loading}
                  whileTap={{ scale: 0.97 }}
                  className="w-full bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-400 hover:to-orange-500 text-white font-semibold py-3 rounded-xl flex items-center justify-center gap-2 shadow-lg disabled:opacity-60 transition-all"
                >
                  {loading ? <svg className="animate-spin w-5 h-5" viewBox="0 0 24 24" fill="none"><circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4"/><path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg> : <Mail size={18} />}
                  {loading ? 'Sending…' : 'Send OTP'}
                </motion.button>
              </motion.form>
            ) : (
              <motion.form
                key="verify"
                initial={{ opacity: 0, x: 20 }}
                animate={{ opacity: 1, x: 0 }}
                exit={{ opacity: 0, x: 20 }}
                onSubmit={handleVerifyOtp}
                className="space-y-5"
              >
                <div>
                  <label className="block text-sm font-medium text-slate-300 mb-1.5">6-Digit OTP</label>
                  <input
                    type="text"
                    maxLength={6}
                    value={otp}
                    onChange={e => setOtp(e.target.value.replace(/\D/g, ''))}
                    placeholder="000000"
                    className="w-full bg-white/10 border border-white/20 text-white placeholder-slate-500 rounded-xl py-3 px-4 text-xl tracking-[0.5em] text-center font-mono focus:outline-none focus:ring-2 focus:ring-orange-500 transition"
                  />
                  <p className="text-xs text-slate-400 mt-1 text-center">Valid for 10 minutes</p>
                </div>
                <motion.button
                  type="submit"
                  disabled={loading || otp.length !== 6}
                  whileTap={{ scale: 0.97 }}
                  className="w-full bg-gradient-to-r from-green-600 to-green-700 hover:from-green-500 hover:to-green-600 text-white font-semibold py-3 rounded-xl flex items-center justify-center gap-2 shadow-lg disabled:opacity-60 transition-all"
                >
                  {loading ? <svg className="animate-spin w-5 h-5" viewBox="0 0 24 24" fill="none"><circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4"/><path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg> : <ShieldCheck size={18} />}
                  {loading ? 'Verifying…' : 'Verify OTP'}
                </motion.button>
                <button
                  type="button"
                  onClick={() => setStep('send')}
                  className="w-full text-sm text-slate-400 hover:text-white transition"
                >
                  ← Resend OTP
                </button>
              </motion.form>
            )}
          </AnimatePresence>
        </div>
      </motion.div>
    </div>
  )
}
