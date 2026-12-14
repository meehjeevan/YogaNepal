/* Nepal Yoga — Hero Slider */
/* Autoplay slideshow, dots with progress, prev/next, pause on hover/focus */

NY.slider = function () {
  const hero = document.getElementById("home");
  if (!hero) return;

  const s = [...document.querySelectorAll(".slide")];
  const d = document.getElementById("dots");
  if (!d || s.length === 0) return;
  let i = 0;
  let t;
  let paused = false;

  const rm = matchMedia("(prefers-reduced-motion:reduce)").matches;

  const setFocus = (idx) => {
    s.forEach((e, j) => {
      const active = j === idx;
      e.setAttribute("aria-hidden", String(!active));
      e.querySelectorAll("button, a, input").forEach((el) => {
        el.tabIndex = active ? 0 : -1;
      });
      if (active) e.removeAttribute("aria-hidden");
    });
  };

  s.forEach((_, k) => {
    const btn = document.createElement("button");
    btn.setAttribute("aria-label", "Go to slide " + (k + 1));
    btn.onclick = () => {
      go(k);
      user();
    };
    d.append(btn);
  });

  function go(k) {
    i = (k + s.length) % s.length;
    s.forEach((e, j) => {
      e.classList.toggle("active", j === i);
      const image = e.querySelector("img");
      if (image && j === i) image.loading = "eager";
    });
    setFocus(i);
    [...d.children].forEach((b, j) => {
      b.classList.remove("on");
      void b.offsetWidth;
      b.classList.toggle("on", j === i);
    });
    reset();
    const cur = document.getElementById("cur");
    if (cur) cur.textContent = String(i + 1).padStart(2, "0");
  }

  function reset() {
    clearInterval(t);
    if (!rm && !paused)
      t = setInterval(() => go(i + 1), NY.CONFIG.SLIDE_INTERVAL);
  }

  function user() {
    paused = true;
    if (hero) hero.classList.add("paused");
    clearInterval(t);
  }

  const nextBtn = document.getElementById("next");
  const prevBtn = document.getElementById("prev");
  if (nextBtn) nextBtn.onclick = () => { go(i + 1); user(); };
  if (prevBtn) prevBtn.onclick = () => { go(i - 1); user(); };

  if (hero) {
    hero.addEventListener("mouseenter", user);
    hero.addEventListener("focusin", user);
    hero.addEventListener("mouseleave", () => {
      paused = false;
      hero.classList.remove("paused");
      reset();
    });
  }

  go(0);
};
