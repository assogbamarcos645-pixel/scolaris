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
        display: ['"Plus Jakarta Sans"', 'Inter', 'system-ui', 'sans-serif'],
      },
      colors: {
        primary: {
          50: '#edf5f2',
          100: '#d5e8e1',
          200: '#abd1c3',
          300: '#7eb7a3',
          400: '#49997e',
          500: '#1b6b53',
          600: '#0f4c3a', // Emeraude Academique Scolaris
          700: '#0b3b2d',
          800: '#092e23',
          900: '#07241c',
          950: '#041611',
        },
        accent: {
          light: '#fef3c7',
          DEFAULT: '#d97706', // Cuivre / Ambre Scolaris
          dark: '#b45309',
        },
      },
    },
  },
  plugins: [],
}
