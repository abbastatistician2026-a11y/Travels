/* Builds utt/assets/css/tailwind.css (only needed if you change classes in the page templates).
   From the utt/ folder:  npx tailwindcss@3 -c tools/tailwind.config.js -i tools/tailwind.in.css -o assets/css/tailwind.css --minify */
module.exports = {
  darkMode: 'class',
  content: ['./index.php', './inc/*.php', './assets/js/*.js'],
  theme: {
    extend: {
      colors: {
        brand: { navy: '#0A1128', royal: '#14213D', royalLight: '#23305a', cyan: '#B8892A', cyanSoft: '#FBF3DE', sunset: '#A8761A',
          amber: '#F6D47A', amberLight: '#FBF8F1', surfaceDark: '#111B33', cardDark: '#0D162C', deepDark: '#070C1C' },
      },
      fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'], display: ['"Outfit"', 'sans-serif'] },
      boxShadow: {
        'glow-cyan': '0 0 25px -4px rgba(212,162,58,.4)', 'glow-sunset': '0 8px 22px -6px rgba(212,162,58,.55)',
        'glow-whatsapp': '0 10px 30px -5px rgba(37,211,102,.5)', 'card-lux': '0 20px 40px -15px rgba(20,33,61,.12)',
        'phone-bevel': '0 30px 60px -15px rgba(3,10,23,.45)',
      },
    },
  },
};
