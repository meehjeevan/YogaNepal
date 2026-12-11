/* Nepal Yoga — Gallery Lightbox */
/* Masonry lightbox with keyboard navigation */

NY.gallery = function () {
  const im = [...document.querySelectorAll("[data-lb] img")];
  const lb = document.getElementById("lb");
  if (!lb || im.length === 0) return;
  const t = document.getElementById("lbimg");
  let i = 0;
  let last;

  const show = function (k) {
    i = (k + im.length) % im.length;
    t.src = im[i].src;
    t.alt = im[i].alt;
  };

  const close = function () {
    lb.hidden = true;
    last && last.focus();
  };

  document.querySelectorAll("[data-lb]").forEach((b, k) => {
    b.onclick = () => {
      last = b;
      show(k);
      lb.hidden = false;
      lb.querySelector("[data-lbc]").focus();
    };
  });

  document.getElementById("lprev").onclick = () => show(i - 1);
  document.getElementById("lnext").onclick = () => show(i + 1);
  lb.querySelector("[data-lbc]").onclick = close;
  lb.onclick = (e) => {
    if (e.target === lb) close();
  };

  addEventListener("keydown", (e) => {
    if (lb.hidden) return;
    if (e.key === "Escape") close();
    if (e.key === "Tab") {
      const controls = [...lb.querySelectorAll("button")];
      const boundary = e.shiftKey ? controls[0] : controls.at(-1);
      if (document.activeElement === boundary) {
        e.preventDefault();
        (e.shiftKey ? controls.at(-1) : controls[0]).focus();
      }
    }
    if (e.key === "ArrowLeft") show(i - 1);
    if (e.key === "ArrowRight") show(i + 1);
  });
};
