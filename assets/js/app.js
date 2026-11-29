/* UniGo — site behaviour (no framework, no build step). */
const CONFIG = {
  // TODO: replace with the real business WhatsApp number (country code, no +).
  whatsapp: "919999999999",
  demoOtp: "1234",
  // Sample per-seat fares (₹). Replace with real pricing before launch.
  fares: {
    "lalpet|chennai": 899, "lalpet|maa": 949,
    "chidambaram|chennai": 849, "chidambaram|maa": 899, "chidambaram|pondy": 349,
    "kattumannarkoil|chennai": 949, "kattumannarkoil|maa": 999, "kattumannarkoil|trz": 799,
    "sethiathope|chennai": 899, "bhuvanagiri|chennai": 879, "srimushnam|chennai": 949
  },
  seatsPerCab: 4
};

/* ---------- Language ---------- */
const LANG_KEY = "unigo.lang";
function t(key, fallback) {
  return getLang() === "ta" && window.TA && TA[key] ? TA[key] : fallback;
}
function getLang() { return localStorage.getItem(LANG_KEY) || "en"; }
function applyLang(lang = getLang()) {
  localStorage.setItem(LANG_KEY, lang);
  document.documentElement.lang = lang;
  document.body.classList.toggle("ta", lang === "ta");
  document.querySelectorAll("[data-i18n]").forEach(el => {
    if (el.dataset.en === undefined) el.dataset.en = el.innerHTML;
    const k = el.dataset.i18n;
    el.innerHTML = lang === "ta" && TA[k] ? TA[k] : el.dataset.en;
  });
  document.querySelectorAll("[data-i18n-ph]").forEach(el => {
    if (el.dataset.enPh === undefined) el.dataset.enPh = el.placeholder;
    const k = el.dataset.i18nPh;
    el.placeholder = lang === "ta" && TA[k] ? TA[k] : el.dataset.enPh;
  });
  document.querySelectorAll(".lang-toggle button").forEach(b =>
    b.classList.toggle("active", b.dataset.lang === lang));
  document.dispatchEvent(new CustomEvent("langchange"));
}

/* ---------- Helpers ---------- */
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
function openWhatsApp(text) {
  window.open(`https://wa.me/${CONFIG.whatsapp}?text=${encodeURIComponent(text)}`, "_blank", "noopener");
}
function placeName(code) {
  const opt = document.querySelector(`option[value="${code}"]`);
  return opt ? opt.dataset.en || opt.textContent : code;
}

/* ---------- Header ---------- */
function initHeader() {
  $$(".lang-toggle button").forEach(b => b.addEventListener("click", () => applyLang(b.dataset.lang)));
  const btn = $(".menu-btn"), nav = $(".nav");
  if (btn && nav) {
    btn.addEventListener("click", () => nav.classList.toggle("open"));
    $$("a", nav).forEach(a => a.addEventListener("click", () => nav.classList.remove("open")));
  }
}

/* ---------- Booking widget ---------- */
function initBooking() {
  const form = $("#bookForm");
  if (!form) return;
  let mode = "shared";
  const from = $("#from"), to = $("#to"), seats = $("#seats"), date = $("#date");
  const fareEl = $("#fare"), fareLabel = $("#fareLabel"), seatField = $("#seatField");

  date.min = new Date().toISOString().slice(0, 10);
  date.value = date.min;

  function update() {
    const base = CONFIG.fares[`${from.value}|${to.value}`] || CONFIG.fares[`${to.value}|${from.value}`];
    const isFull = mode === "full";
    seatField.classList.toggle("hidden", isFull);
    fareLabel.dataset.i18n = isFull ? "bk.percab" : "bk.perseat";
    fareLabel.dataset.en = isFull ? "for full cab" : "per seat";
    fareLabel.innerHTML = t(fareLabel.dataset.i18n, fareLabel.dataset.en);
    if (!base) { fareEl.textContent = "—"; return; }
    const total = isFull ? base * CONFIG.seatsPerCab : base * Number(seats.value);
    fareEl.textContent = "₹" + total.toLocaleString("en-IN");
  }

  $$(".tabs button", form).forEach(b => b.addEventListener("click", () => {
    $$(".tabs button", form).forEach(x => x.classList.remove("active"));
    b.classList.add("active");
    mode = b.dataset.mode;
    if (mode === "airport" && !["maa", "trz"].includes(to.value)) to.value = "maa";
    update();
  }));
  $("#swapBtn").addEventListener("click", () => {
    const f = from.value;
    // only swap when both values exist in the other list
    if ([...to.options].some(o => o.value === f) && [...from.options].some(o => o.value === to.value)) {
      from.value = to.value; to.value = f; update();
    }
  });
  [from, to, seats].forEach(el => el.addEventListener("change", update));
  document.addEventListener("langchange", update);

  form.addEventListener("submit", e => {
    e.preventDefault();
    const label = { shared: "Shared seat", airport: "Airport transfer", full: "Full cab" }[mode];
    const msg = `Hi UniGo! I'd like to book:\n• Type: ${label}\n• From: ${placeName(from.value)}\n• To: ${placeName(to.value)}\n• Date: ${date.value}\n• Time: ${$("#time").selectedOptions[0].dataset.en || $("#time").value}` +
      (mode !== "full" ? `\n• Seats: ${seats.value}` : "") + `\n• Estimated fare: ${fareEl.textContent}`;
    openWhatsApp(msg);
  });
  update();
}

/* Package / misc WhatsApp buttons */
function initWaButtons() {
  $$("[data-wa]").forEach(b => b.addEventListener("click", e => {
    e.preventDefault();
    openWhatsApp(b.dataset.wa);
  }));
}

/* ---------- Login (customer / pilot) ---------- */
function initAuth() {
  const box = $("#authBox");
  if (!box) return;
  let role = new URLSearchParams(location.search).get("role") === "pilot" ? "pilot" : "customer";
  const phone = $("#phone"), stepPhone = $("#stepPhone"), stepOtp = $("#stepOtp");
  const err = $("#authErr"), otpInputs = $$(".otp input");

  function setRole(r) {
    role = r;
    $$(".role-switch button").forEach(b => b.classList.toggle("active", b.dataset.role === r));
    $$("[data-for]").forEach(el => el.classList.toggle("hidden", el.dataset.for !== r));
  }
  $$(".role-switch button").forEach(b => b.addEventListener("click", () => setRole(b.dataset.role)));
  setRole(role);

  function showErr(key, en) { err.textContent = t(key, en); err.classList.remove("hidden"); }

  $("#sendOtp").addEventListener("click", () => {
    err.classList.add("hidden");
    const n = phone.value.replace(/\D/g, "");
    if (!/^[6-9]\d{9}$/.test(n)) return showErr("au.badPhone", "Enter a valid 10-digit mobile number");
    // TODO: call your OTP API here (e.g. Firebase Auth / MSG91).
    $("#otpPhone").textContent = "+91 " + n.replace(/(\d{5})(\d{5})/, "$1 $2");
    stepPhone.classList.add("hidden");
    stepOtp.classList.remove("hidden");
    otpInputs[0].focus();
  });

  otpInputs.forEach((inp, i) => {
    inp.addEventListener("input", () => {
      inp.value = inp.value.replace(/\D/g, "").slice(0, 1);
      if (inp.value && otpInputs[i + 1]) otpInputs[i + 1].focus();
    });
    inp.addEventListener("keydown", e => {
      if (e.key === "Backspace" && !inp.value && otpInputs[i - 1]) otpInputs[i - 1].focus();
    });
  });

  $("#changeNum").addEventListener("click", () => {
    stepOtp.classList.add("hidden"); stepPhone.classList.remove("hidden");
    otpInputs.forEach(i => (i.value = ""));
  });

  $("#resendOtp").addEventListener("click", () => {
    // TODO: re-trigger your OTP API here.
    otpInputs.forEach(i => (i.value = ""));
    otpInputs[0].focus();
  });

  $("#verifyOtp").addEventListener("click", () => {
    err.classList.add("hidden");
    const code = otpInputs.map(i => i.value).join("");
    // TODO: verify with your backend instead of the demo code.
    if (code !== CONFIG.demoOtp) return showErr("au.badOtp", "Incorrect OTP. Please try again.");
    localStorage.setItem("unigo.session", JSON.stringify({ role, phone: phone.value.replace(/\D/g, "") }));
    location.href = "dashboard.html";
  });
}

/* ---------- Pilot registration ---------- */
function initPilotRegister() {
  const form = $("#pilotForm");
  if (!form) return;
  form.addEventListener("submit", e => {
    e.preventDefault();
    const d = Object.fromEntries(new FormData(form));
    // TODO: POST to your backend. For now the application is sent on WhatsApp.
    const msg = `New Pilot application\n• Name: ${d.name}\n• Mobile: ${d.phone}\n• Town: ${d.town}\n• Vehicle: ${d.vehicle}\n• Vehicle no: ${d.vno}\n• Licence no: ${d.dl}\n• Experience: ${d.exp} yrs`;
    form.classList.add("hidden");
    $("#pilotThanks").classList.remove("hidden");
    openWhatsApp(msg);
  });
}

/* ---------- Dashboard ---------- */
function initDashboard() {
  const root = $("#dash");
  if (!root) return;
  const s = JSON.parse(localStorage.getItem("unigo.session") || "null");
  if (!s) { location.href = "login.html"; return; }
  const pilot = s.role === "pilot";
  root.classList.add(pilot ? "is-pilot" : "is-customer");
  $$("[data-role]").forEach(el => el.classList.toggle("hidden", el.dataset.role !== s.role));
  $("#dashPhone").textContent = "+91 " + s.phone;

  const sw = $("#onlineSwitch");
  if (sw) {
    const label = $("#onlineLabel");
    const render = () => {
      const on = localStorage.getItem("unigo.online") === "1";
      sw.classList.toggle("on", on);
      label.dataset.i18n = on ? "db.online" : "db.offline";
      label.dataset.en = on ? "You are online" : "You are offline";
      label.innerHTML = t(label.dataset.i18n, label.dataset.en);
    };
    sw.addEventListener("click", () => {
      localStorage.setItem("unigo.online", localStorage.getItem("unigo.online") === "1" ? "0" : "1");
      render();
    });
    document.addEventListener("langchange", render);
    render();
  }
  $("#logout").addEventListener("click", () => {
    localStorage.removeItem("unigo.session");
    location.href = "index.html";
  });
}

/* ---------- Boot ---------- */
document.addEventListener("DOMContentLoaded", () => {
  initHeader();
  initBooking();
  initWaButtons();
  initAuth();
  initPilotRegister();
  initDashboard();
  applyLang();
  const y = $("#year"); if (y) y.textContent = new Date().getFullYear();
});
