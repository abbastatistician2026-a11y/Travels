/* Builds utt/assets/css/tailwind.css (only needed if you change classes in the page templates).
   From the utt/ folder:  npx tailwindcss@3 -c tools/tailwind.config.js -i tools/tailwind.in.css -o assets/css/tailwind.css --minify */
module.exports = {
  darkMode: 'class',
  content: ['./index.php', './inc/*.php', './assets/js/*.js'],
  theme: {
    extend: {
      colors: {
        brand: { navy: '#061329', royal: '#0c286d', royalLight: '#163b96', cyan: '#00a8ff', cyanSoft: '#e0f4ff', sunset: '#f77f00',
          amber: '#fcbf49', amberLight: '#fff8ea', surfaceDark: '#0a1d3d', cardDark: '#081733', deepDark: '#030a17' },
      },
      fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'], display: ['"Outfit"', 'sans-serif'] },
      boxShadow: {
        'glow-cyan': '0 0 25px -4px rgba(0,168,255,.4)', 'glow-sunset': '0 0 25px -4px rgba(247,127,0,.4)',
        'glow-whatsapp': '0 10px 30px -5px rgba(37,211,102,.5)', 'card-lux': '0 20px 40px -15px rgba(12,40,109,.08)',
        'phone-bevel': '0 30px 60px -15px rgba(3,10,23,.45)',
      },
    },
  },
};
