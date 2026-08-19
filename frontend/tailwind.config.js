/** @type {import('tailwindcss').Config} */
// Every value below is a direct translation of 07_UI_DESIGN_SYSTEM.md — nothing here
// is a new design decision. If a token needs to change, it changes in that document
// first, then here to match. See docs/07_UI_DESIGN_SYSTEM.md §3-§8.
export default {
  content: ['./index.html', './src/**/*.{js,jsx}'],
  theme: {
    extend: {
      colors: {
        // Core palette - §3
        primary: {
          DEFAULT: '#0C5C52',
          dark: '#083D37',
        },
        ink: '#20201C',
        stone: '#78766E',
        fog: '#F5F4F0',
        hairline: '#E5E3DC',
        // Semantic status palette - §3, mapped 1:1 to the room/booking/payment
        // enums frozen in 05_DATABASE_DESIGN.md. Never used decoratively.
        success: '#1A7F5A',
        info: '#2563A8',
        warning: '#B7791F',
        danger: '#C1442D',
        transitional: '#7C6FA6',
        'muted-warn': '#9C6B3E',
      },
      fontFamily: {
        // §4 - General Sans for headings only, Inter for everything else.
        // Loaded via index.css (Inter from Google Fonts; General Sans from
        // Fontshare - see 07 §4 and this repo's frontend README).
        display: ['"General Sans"', 'sans-serif'],
        sans: ['Inter', 'sans-serif'],
      },
      spacing: {
        // §5 - named to match the doc's tokens exactly, alongside Tailwind's
        // own numeric scale (which stays available and unchanged).
        xs: '4px',
        sm: '8px',
        md: '12px',
        base: '16px',
        lg: '24px',
        xl: '32px',
        '2xl': '48px',
        '3xl': '64px',
      },
      borderRadius: {
        // §6 - overriding Tailwind's own sm/md/lg defaults deliberately, so
        // there's exactly one meaning for "rounded-md" in this codebase, not
        // two different values depending on whether someone meant Tailwind's
        // default or this project's.
        sm: '6px',
        md: '10px',
        lg: '16px',
      },
      boxShadow: {
        // §7 - restrained on purpose; no shadow token beyond these four exists.
        sm: '0 1px 2px rgba(32,28,20,0.04)',
        md: '0 4px 12px rgba(32,28,20,0.08)',
        lg: '0 12px 32px rgba(32,28,20,0.12)',
        focus: '0 0 0 3px rgba(12,92,82,0.25)',
      },
      maxWidth: {
        // §9 - the content-width cap; 'default' page width comes from
        // PageContainer (08_COMPONENT_LIBRARY.md §6), not a Tailwind default.
        content: '1920px',
      },
    },
  },
  plugins: [],
}
