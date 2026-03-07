import { useState } from 'react'
import { motion, AnimatePresence } from 'framer-motion'
import {
  Sparkles,
  TrendingUp,
  TrendingDown,
  Minus,
  Brain,
  RefreshCw,
  CheckCircle2,
  AlertCircle,
  Zap,
} from 'lucide-react'
import { useTheme } from '../context/ThemeContext'

/* ─── Types ─────────────────────────────────────────────── */
type Sentiment = 'Positive' | 'Neutral' | 'Negative'
type Stage =
  | 'New Lead'
  | 'Qualified'
  | 'Hot Lead'
  | 'Pressure Sell'
  | 'Cold Lead'
  | 'Converted'
  | 'Lost'

interface LeadAnalysis {
  id: number
  name: string
  project: string
  phone: string
  stage: Stage
  sentiment: Sentiment
  score: number
  confidence: number
  tags: string[]
  reason: string
}

/* ─── Static mock data ───────────────────────────────────── */
const MOCK_LEADS: LeadAnalysis[] = [
  {
    id: 1,
    name: 'Rajesh Kumar',
    project: '3BHK Villa — Whitefield',
    phone: '+91 98765 43210',
    stage: 'Hot Lead',
    sentiment: 'Positive',
    score: 89,
    confidence: 94,
    tags: ['High Intent', 'Decision Stage', 'Budget Confirmed'],
    reason:
      'Lead has confirmed budget, visited the site twice and explicitly asked for booking procedure.',
  },
  {
    id: 2,
    name: 'Priya Sharma',
    project: '2BHK Apartment — Koramangala',
    phone: '+91 91234 56789',
    stage: 'Qualified',
    sentiment: 'Positive',
    score: 74,
    confidence: 88,
    tags: ['Follow-up Ready', 'Comparing Options', 'Loan Inquiry'],
    reason:
      'Actively comparing two properties. Pre-approved loan in place. Regular communication maintained.',
  },
  {
    id: 3,
    name: 'Anil Mehra',
    project: 'Commercial Plot — Sarjapur',
    phone: '+91 99001 12345',
    stage: 'Pressure Sell',
    sentiment: 'Neutral',
    score: 58,
    confidence: 79,
    tags: ['Price Sensitive', 'Needs Nudge', 'Deadline Aware'],
    reason:
      'Interested but hesitant on pricing. Has mentioned a 2-week decision window. Requires discount conversation.',
  },
  {
    id: 4,
    name: 'Sunita Patel',
    project: '4BHK Duplex — Hebbal',
    phone: '+91 87654 32109',
    stage: 'Converted',
    sentiment: 'Positive',
    score: 97,
    confidence: 99,
    tags: ['Booking Done', 'Referral Potential', 'Very Satisfied'],
    reason: 'Booking amount received. Highly satisfied with the process. Likely to refer family members.',
  },
  {
    id: 5,
    name: 'Deepak Joshi',
    project: '2BHK Apartment — Electronic City',
    phone: '+91 76543 21098',
    stage: 'Cold Lead',
    sentiment: 'Negative',
    score: 22,
    confidence: 83,
    tags: ['Unresponsive', 'Budget Mismatch', 'Long-term Maybe'],
    reason:
      'Has not responded to last 3 follow-ups. Budget expectation is significantly below market rate.',
  },
  {
    id: 6,
    name: 'Kavita Reddy',
    project: '3BHK Row House — Bannerghatta',
    phone: '+91 65432 10987',
    stage: 'New Lead',
    sentiment: 'Neutral',
    score: 45,
    confidence: 72,
    tags: ['Early Stage', 'Information Seeking', 'No Urgency'],
    reason: 'Just entered the funnel. Asked for brochure only. No urgency or timeline mentioned yet.',
  },
  {
    id: 7,
    name: 'Mohammed Farouk',
    project: 'Studio Apartment — Indiranagar',
    phone: '+91 54321 09876',
    stage: 'Hot Lead',
    sentiment: 'Positive',
    score: 82,
    confidence: 91,
    tags: ['High Intent', 'NRI Buyer', 'Pre-launch Interested'],
    reason:
      'NRI buyer with confirmed intent. Ready to proceed on PowerOfAttorney basis. Knows the project well.',
  },
  {
    id: 8,
    name: 'Ritu Gupta',
    project: '2BHK Apartment — Yelahanka',
    phone: '+91 43210 98765',
    stage: 'Lost',
    sentiment: 'Negative',
    score: 8,
    confidence: 96,
    tags: ['Competitor Chosen', 'Deal Closed Elsewhere', 'Post-mortem'],
    reason:
      'Confirmed booked with a competitor offering a 5% lower price. No further follow-up advised.',
  },
]

/* ─── Helpers ────────────────────────────────────────────── */
const STAGE_CONFIG: Record<Stage, { gradient: string; light: string; dot: string }> = {
  'New Lead':      { gradient: 'from-blue-500 to-blue-700',    light: 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',    dot: 'bg-blue-500' },
  'Qualified':     { gradient: 'from-emerald-500 to-emerald-700', light: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300', dot: 'bg-emerald-500' },
  'Hot Lead':      { gradient: 'from-red-500 to-red-700',      light: 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300',        dot: 'bg-red-500' },
  'Pressure Sell': { gradient: 'from-orange-500 to-orange-700', light: 'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300', dot: 'bg-orange-500' },
  'Cold Lead':     { gradient: 'from-slate-500 to-slate-700',  light: 'bg-slate-100 text-slate-600 dark:bg-slate-700/40 dark:text-slate-300', dot: 'bg-slate-500' },
  'Converted':     { gradient: 'from-green-500 to-green-700',  light: 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300', dot: 'bg-green-500' },
  'Lost':          { gradient: 'from-rose-600 to-rose-800',    light: 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300',    dot: 'bg-rose-600' },
}

const SENTIMENT_CONFIG: Record<
  Sentiment,
  { icon: React.ElementType; color: string; bar: string }
> = {
  Positive: { icon: TrendingUp,   color: 'text-emerald-500', bar: 'bg-gradient-to-r from-emerald-400 to-emerald-600' },
  Neutral:  { icon: Minus,        color: 'text-amber-500',   bar: 'bg-gradient-to-r from-amber-400 to-amber-600' },
  Negative: { icon: TrendingDown, color: 'text-rose-500',    bar: 'bg-gradient-to-r from-rose-400 to-rose-600' },
}

const container = {
  hidden: {},
  show: { transition: { staggerChildren: 0.07 } },
}

const cardVariant = {
  hidden: { opacity: 0, y: 24 },
  show:   { opacity: 1, y: 0, transition: { type: 'spring' as const, stiffness: 260, damping: 22 } },
}

/* ─── Skeleton card ──────────────────────────────────────── */
function SkeletonCard() {
  return (
    <div className="rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-5 space-y-4 animate-pulse">
      <div className="flex items-start justify-between">
        <div className="space-y-2">
          <div className="h-4 w-32 bg-slate-200 dark:bg-zinc-700 rounded-full" />
          <div className="h-3 w-48 bg-slate-100 dark:bg-zinc-800 rounded-full" />
        </div>
        <div className="h-6 w-20 bg-slate-200 dark:bg-zinc-700 rounded-full" />
      </div>
      <div className="h-2 w-full bg-slate-100 dark:bg-zinc-800 rounded-full" />
      <div className="flex gap-2">
        {[1, 2].map((i) => (
          <div key={i} className="h-5 w-24 bg-slate-100 dark:bg-zinc-800 rounded-full" />
        ))}
      </div>
    </div>
  )
}

/* ─── Lead card ──────────────────────────────────────────── */
function LeadCard({ lead }: { lead: LeadAnalysis }) {
  const stage = STAGE_CONFIG[lead.stage]
  const sentiment = SENTIMENT_CONFIG[lead.sentiment]
  const SentimentIcon = sentiment.icon

  return (
    <motion.div
      variants={cardVariant}
      className="rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 overflow-hidden hover:shadow-xl hover:shadow-violet-900/10 transition-shadow duration-300 flex flex-col"
    >
      {/* Top gradient strip */}
      <div className={`h-1 w-full bg-gradient-to-r ${stage.gradient}`} />

      <div className="p-5 flex flex-col flex-1 gap-4">
        {/* Header row */}
        <div className="flex items-start justify-between gap-2">
          <div>
            <p className="font-semibold text-slate-800 dark:text-white text-sm">{lead.name}</p>
            <p className="text-xs text-slate-400 dark:text-zinc-500 mt-0.5">{lead.project}</p>
          </div>
          <span className={`shrink-0 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold ${stage.light}`}>
            <span className={`w-1.5 h-1.5 rounded-full ${stage.dot}`} />
            {lead.stage}
          </span>
        </div>

        {/* Sentiment + score bar */}
        <div className="space-y-2">
          <div className="flex items-center justify-between">
            <div className={`flex items-center gap-1.5 text-xs font-medium ${sentiment.color}`}>
              <SentimentIcon size={14} />
              {lead.sentiment}
            </div>
            <span className="text-xs font-bold text-slate-700 dark:text-zinc-200">
              {lead.score}%
            </span>
          </div>
          <div className="h-2 w-full bg-slate-100 dark:bg-zinc-800 rounded-full overflow-hidden">
            <motion.div
              className={`h-full rounded-full ${sentiment.bar}`}
              initial={{ width: 0 }}
              animate={{ width: `${lead.score}%` }}
              transition={{ duration: 0.9, ease: 'easeOut', delay: 0.2 }}
            />
          </div>
        </div>

        {/* Tags */}
        <div className="flex flex-wrap gap-1.5">
          {lead.tags.map((tag) => (
            <span
              key={tag}
              className="inline-block px-2 py-0.5 rounded-full text-[11px] font-medium bg-violet-50 text-violet-700 dark:bg-violet-900/30 dark:text-violet-300 border border-violet-100 dark:border-violet-800/40"
            >
              {tag}
            </span>
          ))}
        </div>

        {/* AI reasoning */}
        <p className="text-[11px] leading-relaxed text-slate-400 dark:text-zinc-500 border-t border-slate-100 dark:border-zinc-800 pt-3 flex-1">
          {lead.reason}
        </p>

        {/* Footer */}
        <div className="flex items-center justify-between pt-1">
          <span className="flex items-center gap-1 text-[11px] text-slate-400 dark:text-zinc-500">
            <Brain size={11} />
            Confidence:&nbsp;
            <span className="font-semibold text-slate-600 dark:text-zinc-300">{lead.confidence}%</span>
          </span>
          <span className="text-[11px] text-violet-400 dark:text-violet-500 flex items-center gap-1">
            <Sparkles size={10} />
            AI&nbsp;Classified
          </span>
        </div>
      </div>
    </motion.div>
  )
}

/* ─── Summary stats bar ──────────────────────────────────── */
function SummaryBar({ leads }: { leads: LeadAnalysis[] }) {
  const pos = leads.filter((l) => l.sentiment === 'Positive').length
  const neu = leads.filter((l) => l.sentiment === 'Neutral').length
  const neg = leads.filter((l) => l.sentiment === 'Negative').length
  const avg = Math.round(leads.reduce((a, l) => a + l.score, 0) / leads.length)

  const stats = [
    { label: 'Positive', value: pos,  icon: TrendingUp,   color: 'text-emerald-500',  bg: 'bg-emerald-50 dark:bg-emerald-900/20 border-emerald-100 dark:border-emerald-800/30' },
    { label: 'Neutral',  value: neu,  icon: Minus,         color: 'text-amber-500',    bg: 'bg-amber-50 dark:bg-amber-900/20 border-amber-100 dark:border-amber-800/30' },
    { label: 'Negative', value: neg,  icon: TrendingDown,  color: 'text-rose-500',     bg: 'bg-rose-50 dark:bg-rose-900/20 border-rose-100 dark:border-rose-800/30' },
    { label: 'Avg Score',value: `${avg}%`, icon: Zap,      color: 'text-violet-500',   bg: 'bg-violet-50 dark:bg-violet-900/20 border-violet-100 dark:border-violet-800/30' },
  ]

  return (
    <motion.div
      initial={{ opacity: 0, y: 16 }}
      animate={{ opacity: 1, y: 0 }}
      transition={{ duration: 0.5 }}
      className="grid grid-cols-2 sm:grid-cols-4 gap-3"
    >
      {stats.map(({ label, value, icon: Icon, color, bg }) => (
        <div key={label} className={`flex items-center gap-3 rounded-2xl border p-4 ${bg}`}>
          <Icon size={20} className={`shrink-0 ${color}`} />
          <div>
            <p className="text-xl font-bold text-slate-800 dark:text-white">{value}</p>
            <p className="text-xs text-slate-400 dark:text-zinc-500">{label}</p>
          </div>
        </div>
      ))}
    </motion.div>
  )
}

/* ─── Main page ──────────────────────────────────────────── */
export default function SentimentAnalysis() {
  const { isDark } = useTheme()
  const [status, setStatus] = useState<'idle' | 'loading' | 'done'>('idle')

  function runAnalysis() {
    setStatus('loading')
    setTimeout(() => setStatus('done'), 2000)
  }

  return (
    <div className={`min-h-screen p-6 md:p-8 ${isDark ? 'bg-[#09090b] text-white' : 'bg-[#f7f7fb] text-slate-800'}`}>
      {/* Page header */}
      <motion.div
        initial={{ opacity: 0, y: -12 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ duration: 0.4 }}
        className="mb-8"
      >
        <div className="flex flex-wrap items-start justify-between gap-4">
          <div className="flex items-center gap-3">
            <div className="flex items-center justify-center w-11 h-11 rounded-2xl bg-gradient-to-br from-violet-600 to-indigo-600 shadow-lg shadow-violet-900/30">
              <Brain size={22} className="text-white" />
            </div>
            <div>
              <div className="flex items-center gap-2">
                <h1 className={`text-2xl font-bold ${isDark ? 'text-white' : 'text-slate-800'}`}>
                  AI Sentiment Analysis
                </h1>
                <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-gradient-to-r from-violet-600 to-indigo-600 text-white shadow-sm">
                  <Sparkles size={10} />
                  AI Powered
                </span>
              </div>
              <p className={`text-sm mt-0.5 ${isDark ? 'text-zinc-400' : 'text-slate-500'}`}>
                Analyze lead conversations and auto-classify them into pipeline stages
              </p>
            </div>
          </div>

          {/* Run analysis button */}
          <button
            onClick={runAnalysis}
            disabled={status === 'loading'}
            className="flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-violet-600 to-indigo-600 text-white text-sm font-semibold shadow-lg shadow-violet-900/30 hover:from-violet-500 hover:to-indigo-500 transition-all duration-200 disabled:opacity-60 disabled:cursor-not-allowed"
          >
            {status === 'loading' ? (
              <>
                <RefreshCw size={15} className="animate-spin" />
                Analyzing…
              </>
            ) : status === 'done' ? (
              <>
                <RefreshCw size={15} />
                Re-Analyze
              </>
            ) : (
              <>
                <Sparkles size={15} />
                Run Analysis
              </>
            )}
          </button>
        </div>

        {/* Idle hint */}
        {status === 'idle' && (
          <motion.div
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            className={`mt-6 flex items-center gap-3 p-4 rounded-2xl border ${
              isDark
                ? 'bg-zinc-900 border-zinc-800 text-zinc-400'
                : 'bg-white border-slate-200 text-slate-500'
            }`}
          >
            <AlertCircle size={17} className="text-violet-400 shrink-0" />
            <p className="text-sm">
              Click <strong className="text-violet-500">Run Analysis</strong> to let the AI scan your leads, evaluate conversation sentiment and suggest optimal pipeline stages.
            </p>
          </motion.div>
        )}
      </motion.div>

      {/* Loading skeletons */}
      {status === 'loading' && (
        <div className="space-y-6">
          <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
            {[1, 2, 3, 4].map((i) => (
              <div key={i} className={`h-20 rounded-2xl animate-pulse ${isDark ? 'bg-zinc-900' : 'bg-white'} border ${isDark ? 'border-zinc-800' : 'border-slate-200'}`} />
            ))}
          </div>
          <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
            {[1, 2, 3, 4, 5, 6].map((i) => (
              <SkeletonCard key={i} />
            ))}
          </div>
        </div>
      )}

      {/* Results */}
      <AnimatePresence>
        {status === 'done' && (
          <motion.div
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            className="space-y-6"
          >
            {/* Success banner */}
            <motion.div
              initial={{ opacity: 0, y: 8 }}
              animate={{ opacity: 1, y: 0 }}
              className="flex items-center gap-2.5 p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-100 dark:border-emerald-800/30 text-emerald-700 dark:text-emerald-400 text-sm font-medium"
            >
              <CheckCircle2 size={16} className="shrink-0" />
              Analysis complete — {MOCK_LEADS.length} leads classified across{' '}
              {[...new Set(MOCK_LEADS.map((l) => l.stage))].length} pipeline stages
            </motion.div>

            {/* Summary stats */}
            <SummaryBar leads={MOCK_LEADS} />

            {/* Stage filter hint */}
            <p className={`text-xs font-medium ${isDark ? 'text-zinc-500' : 'text-slate-400'}`}>
              CLASSIFIED LEADS
            </p>

            {/* Cards grid */}
            <motion.div
              variants={container}
              initial="hidden"
              animate="show"
              className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4"
            >
              {MOCK_LEADS.map((lead) => (
                <LeadCard key={lead.id} lead={lead} />
              ))}
            </motion.div>

            {/* Footer note */}
            <p className={`text-center text-xs pb-4 ${isDark ? 'text-zinc-600' : 'text-slate-300'}`}>
              Results are AI-generated suggestions. Always verify before taking action.
            </p>
          </motion.div>
        )}
      </AnimatePresence>
    </div>
  )
}
