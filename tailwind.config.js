// tailwind.config.js
/** @type {import('tailwindcss').Config} */
module.exports = {
  darkMode: 'class',
  content: [
    // Garanta que o Tailwind escaneie todos os seus arquivos Twig
    './templates/**/*.html.twig',
    './src/**/*.{js,ts,jsx,tsx,php,html,twig}',
    './assets/**/*.{js,ts,jsx,tsx,html}',
  ],
  theme: {
    extend: {},
  },
  plugins: [
    require('@tailwindcss/forms'),
    require('@tailwindcss/line-clamp'),
  ],
};
