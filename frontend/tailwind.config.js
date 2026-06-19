/** @type {import('tailwindcss').Config} */
export default {
  content: ['./index.html', './src/**/*.{vue,ts}'],
  theme: {
    extend: {
      colors: {
        engaged: '#22c55e',
        distracted: '#eab308',
        absent: '#94a3b8',
      },
    },
  },
  plugins: [],
}
