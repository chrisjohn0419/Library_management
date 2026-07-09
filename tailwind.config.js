/** @type {import('tailwindcss').Config} */
export default {
  content: ['./index.html', './src/**/*.{js,jsx}'],
  darkMode: 'class',
  theme: {
    extend: {
      colors: {
        primary: { DEFAULT: '#1d4ed8', dark: '#1e40af', light: '#dbeafe', 50: '#eff6ff' },
        secondary: '#0f172a',
        accent: '#0ea5e9',
        surface: { DEFAULT: '#ffffff', dark: '#1e293b' },
        border: { DEFAULT: '#e2e8f0', dark: '#334155' },
      },
      fontFamily: {
        sans: ['Inter', 'system-ui', 'sans-serif'],
      },
    },
  },
  plugins: [],
};
