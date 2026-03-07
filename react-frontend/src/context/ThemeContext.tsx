import { createContext, useContext, useEffect, useState } from 'react'

type Theme = 'light' | 'dark'

interface ThemeContextType {
  theme: Theme
  toggle: () => void
  isDark: boolean
}

const ThemeContext = createContext<ThemeContextType>({
  theme: 'light',
  toggle: () => {},
  isDark: false,
})

/** Reads stored/OS preference and applies dark class immediately (used by init script + hook) */
function resolveInitialTheme(): Theme {
  try {
    const stored = localStorage.getItem('crm-theme')
    if (stored === 'dark' || stored === 'light') return stored
    return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
  } catch {
    return 'light'
  }
}

function applyTheme(theme: Theme) {
  const root = document.documentElement
  if (theme === 'dark') {
    root.classList.add('dark')
  } else {
    root.classList.remove('dark')
  }
  try { localStorage.setItem('crm-theme', theme) } catch { /* ignore */ }
}

export function ThemeProvider({ children }: { children: React.ReactNode }) {
  const [theme, setTheme] = useState<Theme>(() => resolveInitialTheme())

  // Sync class on mount (in case index.html script didn't run in dev)
  useEffect(() => { applyTheme(theme) }, []) // eslint-disable-line react-hooks/exhaustive-deps

  const toggle = () => {
    setTheme(current => {
      const next: Theme = current === 'dark' ? 'light' : 'dark'
      // Apply synchronously — before React paints — so Tailwind dark: classes
      // and inline-style both flip in the same frame, no visual desync.
      const root = document.documentElement
      root.classList.add('no-transitions')
      applyTheme(next)
      // Remove transition suppressor after two frames (gives browser one paint cycle)
      requestAnimationFrame(() => requestAnimationFrame(() => root.classList.remove('no-transitions')))
      return next
    })
  }

  return (
    <ThemeContext.Provider value={{ theme, toggle, isDark: theme === 'dark' }}>
      {children}
    </ThemeContext.Provider>
  )
}

export function useTheme() {
  return useContext(ThemeContext)
}
