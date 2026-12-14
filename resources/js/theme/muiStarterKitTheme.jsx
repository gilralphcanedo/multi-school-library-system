import { useEffect, useMemo, useState } from 'react';
import { createTheme, ThemeProvider } from '@mui/material';

const readDarkMode = () => {
  if (typeof document === 'undefined') return false;
  return (
    document.documentElement.classList.contains('dark') ||
    document.documentElement.dataset.theme === 'dark'
  );
};

export const createStarterKitTheme = (isDark) =>
  createTheme({
    palette: {
      mode: isDark ? 'dark' : 'light',
      primary: {
        main: isDark ? '#fafafa' : '#18181b',
        contrastText: isDark ? '#18181b' : '#fafafa',
      },
      secondary: {
        main: isDark ? '#27272a' : '#f4f4f5',
        contrastText: isDark ? '#fafafa' : '#18181b',
      },
      background: {
        default: isDark ? '#09090b' : '#ffffff',
        paper: isDark ? '#09090b' : '#ffffff',
      },
      text: {
        primary: isDark ? '#fafafa' : '#09090b',
        secondary: isDark ? '#a1a1aa' : '#71717a',
      },
      divider: isDark ? '#27272a' : '#e4e4e7',
      action: {
        hover: isDark ? 'rgba(39, 39, 42, 0.5)' : 'rgba(244, 244, 245, 0.7)',
      },
    },
    shape: {
      borderRadius: 8,
    },
    typography: {
      fontFamily:
        'Instrument Sans, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
    },
    components: {
      MuiPaper: {
        styleOverrides: {
          root: {
            backgroundImage: 'none',
          },
        },
      },
      MuiTableCell: {
        styleOverrides: {
          root: ({ theme }) => ({
            borderColor: theme.palette.divider,
          }),
        },
      },
      MuiChip: {
        styleOverrides: {
          root: ({ theme }) => ({
            backgroundColor: theme.palette.mode === 'dark' ? '#27272a' : '#f4f4f5',
            color: theme.palette.mode === 'dark' ? '#fafafa' : '#18181b',
          }),
        },
      },
    },
  });

export const StarterKitMuiThemeProvider = ({ children }) => {
  // Start with false on both SSR and initial client render to avoid hydration mismatch,
  // then sync immediately in useEffect after mount.
  const [darkMode, setDarkMode] = useState(false);

  useEffect(() => {
    const syncMode = () => setDarkMode(readDarkMode());
    syncMode();

    const observer = new MutationObserver(syncMode);
    observer.observe(document.documentElement, {
      attributes: true,
      attributeFilter: ['class', 'data-theme'],
    });

    const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
    mediaQuery.addEventListener('change', syncMode);

    return () => {
      observer.disconnect();
      mediaQuery.removeEventListener('change', syncMode);
    };
  }, []);

  const theme = useMemo(() => createStarterKitTheme(darkMode), [darkMode]);

  return <ThemeProvider theme={theme}>{children}</ThemeProvider>;
};