/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./index.html",
    "./src/**/*.{js,ts,jsx,tsx}",
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['Inter', 'system-ui', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'sans-serif'],
      },
      colors: {
        primary: {
          50: '#eef2f6',
          100: '#dce5ef',
          200: '#b9cbe0',
          300: '#a3b5c9',
          400: '#5c7da3',
          500: '#1e4470',
          600: '#1b3a5c', // Bleu marine institutionnel
          700: '#173351',
          800: '#143050',
          900: '#12283f',
          950: '#0c1b2b',
        },
        accent: {
          light: '#fdf6e3',
          DEFAULT: '#c4a265', // Or institutionnel doux
          dark: '#7f6232',
        },
      },
    },
  },
  plugins: [],
}
