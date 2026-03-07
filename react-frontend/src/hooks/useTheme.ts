/**
 * useTheme — convenience re-export from ThemeContext.
 * Provides { isDark, theme, toggleTheme } anywhere without
 * needing to import the context directly.
 */
export { useTheme as default } from '../context/ThemeContext'

// Named export for destructured usage: import { useTheme } from '../hooks/useTheme'
export { useTheme } from '../context/ThemeContext'
