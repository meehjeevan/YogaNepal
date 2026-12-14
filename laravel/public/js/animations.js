/* Nepal Yoga — Animations */
/* Reveal-on-scroll, back-to-top, parallax, FAQ accordions */

NY.animations = function () {
  const els = document.querySelectorAll(".reveal:not(.in)");
  const io = "IntersectionObserver" in window ? new IntersectionObserver(
    (es) =>
      es.forEach((e) => {
        if (e.isIntersecting) {
          e.target.classList.add("in");
          io.unobserve(e.target);
        }
      }),
    { threshold: 0.12 }
  ) : null;

  document
    .querySelectorAll(".grid3, .destgrid, .whylist")
    .forEach((g) =>
      [...g.children].forEach((c, k) =>
        c.style.setProperty("--d", (k % 3) * 0.1 + "s")
      )
    );
  els.forEach((e) => io ? io.observe(e) : e.classList.add("in"));

  const tt = document.getElementById("totop");
  if (tt) tt.onclick = () => scrollTo({ top: 0 });

  /* FAQ accordion */
  document.querySelectorAll(".faq button").forEach((btn) => {
    btn.onclick = () => {
      const expanded = btn.getAttribute("aria-expanded") === "true";
      const faq = btn.closest(".faq");
      btn.setAttribute("aria-expanded", String(!expanded));
      if (faq) faq.classList.toggle("open", !expanded);
    };
  });

  const par = document.querySelector("[data-parallax] img");
  const ok =
    !matchMedia("(prefers-reduced-motion:reduce)").matches &&
    innerWidth > 640;
  let tick = false;

  addEventListener(
    "scroll",
    () => {
      tt?.classList.toggle("show", scrollY > 800);
      if (!par || !ok || tick) return;
      tick = true;
      requestAnimationFrame(() => {
        const r = par.parentElement.getBoundingClientRect();
        if (r.bottom > 0 && r.top < innerHeight)
          par.style.transform = `translateY(${(r.top - innerHeight / 2) * -0.12}px)`;
        tick = false;
      });
    },
    { passive: true }
  );
};
