import { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { motion } from 'framer-motion'
import { getPipelineCounts } from '../api/client'

interface PipelineStage {
  id: string
  title: string
  description: string
  color: string
  bg: string
}

const STAGES: PipelineStage[] = [
  { id: 'New Lead',      title: 'New Lead',      description: 'Fresh leads needing initial contact',      color: '#4e73df', bg: 'from-blue-500 to-blue-700' },
  { id: 'Qualified',    title: 'Qualified',     description: 'Leads that have shown interest',           color: '#1cc88a', bg: 'from-emerald-500 to-emerald-700' },
  { id: 'Hot Lead',     title: 'Hot Lead',      description: 'High-priority leads ready to convert',      color: '#e74a3b', bg: 'from-red-500 to-red-700' },
  { id: 'Pressure Sell',title: 'Pressure Sell', description: 'Leads being actively pushed to close',     color: '#f97316', bg: 'from-orange-500 to-orange-700' },
  { id: 'Cold Lead',    title: 'Cold Lead',     description: 'Low interest or inactive leads',            color: '#6c757d', bg: 'from-slate-500 to-slate-700' },
  { id: 'Converted',    title: 'Converted',     description: 'Successfully converted customers',          color: '#28a745', bg: 'from-green-500 to-green-700' },
  { id: 'Lost',         title: 'Lost',          description: 'Leads that did not convert',               color: '#dc3545', bg: 'from-rose-600 to-rose-800' },
]

function CircularProgress({ pct, count, total, color }: { pct: number; count: number; total: number; color: string }) {
  const r = 38
  const circ = 2 * Math.PI * r
  const dash = (pct / 100) * circ

  return (
    <div className="relative w-24 h-24 mx-auto">
      <svg viewBox="0 0 88 88" className="w-24 h-24 -rotate-90">
        <circle cx="44" cy="44" r={r} fill="none" stroke="rgba(255,255,255,0.15)" strokeWidth="7" />
        <motion.circle
          cx="44" cy="44" r={r}
          fill="none"
          stroke={color}
          strokeWidth="7"
          strokeLinecap="round"
          style={{ strokeDasharray: circ }}
          initial={{ strokeDashoffset: circ }}
          animate={{ strokeDashoffset: circ - dash }}
          transition={{ duration: 1, delay: 0.3, ease: 'easeOut' }}
        />
      </svg>
      <div className="absolute inset-0 flex flex-col items-center justify-center">
        <span className="text-2xl font-bold text-white">{count}</span>
        <span className="text-xs text-white/60">/{total}</span>
      </div>
    </div>
  )
}

export default function Pipeline() {
  const navigate = useNavigate()
  const [counts, setCounts] = useState<Record<string, number>>({})
  const [total, setTotal] = useState(0)
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    async function load() {
      try {
        const res = await getPipelineCounts()
        if (res.data?.success) {
          const c: Record<string, number> = res.data.counts ?? {}
          setCounts(c)
          setTotal(Object.values(c).reduce((s: number, v) => s + (v as number), 0))
        }
      } catch { /* silent */ }
      finally { setLoading(false) }
    }
    load()
  }, [])

  return (
    <div className="p-6 lg:p-8 min-h-screen bg-[#f7f7fb] dark:bg-[#09090b] transition-colors">
      {/* Header */}
      <motion.div initial={{ opacity: 0, y: -16 }} animate={{ opacity: 1, y: 0 }} className="mb-8">
        <h1 className="text-2xl font-bold text-slate-800 dark:text-zinc-100 tracking-tight">Sales Pipeline</h1>
        <p className="text-slate-500 dark:text-zinc-400 text-sm mt-1">Overview of all lead statuses and their distribution</p>
      </motion.div>

      {loading ? (
        <div className="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-5">
          {STAGES.map(s => (
            <div key={s.id} className="h-60 bg-slate-200 dark:bg-zinc-800 rounded-3xl animate-pulse" />
          ))}
        </div>
      ) : (
        <div className="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-5">
          {STAGES.map((stage, i) => {
            const count = counts[stage.id] ?? 0
            const pct = total > 0 ? (count / total) * 100 : 0
            return (
              <motion.div
                key={stage.id}
                initial={{ opacity: 0, y: 20 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ delay: i * 0.06 }}
                whileHover={{ scale: 1.03, y: -4 }}
                onClick={() => navigate(`/pipeline/${encodeURIComponent(stage.id)}`)}
                className={`cursor-pointer bg-gradient-to-br ${stage.bg} rounded-3xl p-7 shadow-lg hover:shadow-2xl transition-all duration-300`}
              >
                <h3 className="text-lg font-bold text-white mb-4">{stage.title}</h3>
                <CircularProgress pct={pct} count={count} total={total} color="#fff" />
                <p className="text-sm text-white/70 text-center mt-4 leading-relaxed">{stage.description}</p>
                <div className="mt-4 bg-white/20 rounded-full h-2 overflow-hidden">
                  <motion.div
                    className="bg-white h-full rounded-full"
                    initial={{ width: 0 }}
                    animate={{ width: `${pct}%` }}
                    transition={{ duration: 1, delay: 0.3 + i * 0.06 }}
                  />
                </div>
                <p className="text-xs text-white/60 text-right mt-1.5 font-medium">{pct.toFixed(1)}%</p>
              </motion.div>
            )
          })}
        </div>
      )}

      {/* Total */}
      {!loading && (
        <motion.div
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          transition={{ delay: 0.5 }}
          className="mt-8 text-center text-sm text-slate-500 dark:text-zinc-400"
        >
          <span className="font-semibold text-slate-700 dark:text-zinc-200 text-base">{total}</span> total leads across all stages
        </motion.div>
      )}
    </div>
  )
}
