/** @type {import('tailwindcss').Config} */
export default {
  darkMode: 'class',
  content: [
    "./index.html",
    "./src/**/*.{js,ts,jsx,tsx}",
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['"Work Sans"', 'system-ui', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'sans-serif'],
        display: ['Sora', '"Work Sans"', 'system-ui', 'sans-serif'],
      },
      colors: {
        primary: {
          50: '#eef2ff',
          100: '#e0e7ff',
          200: '#c7d2fe',
          300: '#9db4fd',
          400: '#6b8bfa',
          500: '#4c70f7',
          600: '#355CF5', // Bleu Royal Scolaris
          700: '#2329A8', // Indigo Cobalt Scolaris
          800: '#1c2187',
          900: '#151966',
          950: '#0c0e3d',
        },
        accent: {
          light: '#fff1e8',
          DEFAULT: '#FF6624', // Orange Corail Scolaris
          gold: '#EE9B29',    // Ambre Dore Scolaris
          dark: '#d94e12',
        },
        sand: {
          50: '#faf6f3',
          100: '#F2E7E1',     // Sable Chaud Scolaris
          200: '#e5d4cb',
        },
      },
    },
  },
  plugins: [],
}
