import { useState } from 'react'
import { ChevronLeft, ChevronRight } from 'lucide-react'

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']

interface MonthPickerProps {
  value: string          // YYYY-MM format, or ''
  onChange: (value: string) => void
}

export default function MonthPicker({ value, onChange }: MonthPickerProps) {
  const parsed      = value ? value.split('-') : []
  const selYear     = parsed[0] ? parseInt(parsed[0], 10) : -1
  const selMonthIdx = parsed[1] ? parseInt(parsed[1], 10) - 1 : -1

  const [year, setYear] = useState(() => selYear > 0 ? selYear : new Date().getFullYear())

  return (
    <div
      className="absolute z-50 top-full left-0 mt-1.5 bg-zinc-900 border border-zinc-700/70 rounded-2xl shadow-2xl shadow-black/50 p-4 min-w-[220px]"
      onClick={e => e.stopPropagation()}
    >
      {/* Year navigation */}
      <div className="flex items-center justify-between mb-3">
        <button
          type="button"
          onClick={() => setYear(y => y - 1)}
          className="p-1.5 rounded-lg hover:bg-zinc-700 text-zinc-400 hover:text-white transition-colors"
        >
          <ChevronLeft size={15} />
        </button>
        <span className="text-white font-bold text-sm tracking-wide select-none">{year}</span>
        <button
          type="button"
          onClick={() => setYear(y => y + 1)}
          className="p-1.5 rounded-lg hover:bg-zinc-700 text-zinc-400 hover:text-white transition-colors"
        >
          <ChevronRight size={15} />
        </button>
      </div>

      {/* Month grid 3 × 4 */}
      <div className="grid grid-cols-3 gap-1">
        {MONTHS.map((m, i) => {
          const isSelected = i === selMonthIdx && year === selYear
          return (
            <button
              key={m}
              type="button"
              onClick={() => {
                const mm = String(i + 1).padStart(2, '0')
                onChange(`${year}-${mm}`)
              }}
              className={`py-2 px-1 rounded-xl text-xs font-semibold transition-all ${
                isSelected
                  ? 'bg-violet-600 text-white shadow-lg shadow-violet-900/60 scale-105'
                  : 'text-zinc-300 hover:bg-violet-600/25 hover:text-violet-200'
              }`}
            >
              {m}
            </button>
          )
        })}
      </div>
    </div>
  )
}
