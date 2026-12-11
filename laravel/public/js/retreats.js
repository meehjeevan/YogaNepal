/* Nepal Yoga — Content Rendering */
/* Retreats, programs, teachers, testimonials rendered from JSON data */

NY.retreats = async function () {
  const [r, pr, te, ts] = await Promise.all([
    NY.api.retreats().catch(() => []),
    NY.api.programs().catch(() => []),
    NY.api.teachers().catch(() => []),
    NY.api.testimonials().catch(() => [])
  ]);

  if (r && r.length) {
    NY.programs = [
      "General enquiry",
      ...r.map((x) => x.title),
      ...pr.map((x) => x.title)
    ];
  } else {
    NY.programs = ["General enquiry"];
  }

  const g = document.getElementById("retreatGrid");
  if (!g) return;
  const lab = {
    yoga: "Yoga",
    meditation: "Meditation",
    wellness: "Wellness",
    trekking: "Yoga Trekking"
  };

  const pin =
    '<svg class="i" style="width:16px;height:16px;vertical-align:-2px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M12 21s7-6 7-12a7 7 0 0 0-14 0c0 6 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/></svg>';

  const draw = function (f) {
    g.innerHTML = (r || [])
      .filter((x) => f === "all" || x.category === f)
      .map(
        (x, k) =>
          `<article class="rc reveal in" style="--d:${k * 0.06}s"><div class="imgw"><img src="${x.image}" alt="${x.title} (placeholder image)" loading="lazy"><span class="tag">${lab[x.category]}</span></div><div class="rb"><p class="dur">${x.duration}</p><h3>${x.title}</h3><p class="meta">${pin} ${x.location}</p><div class="rf"><span class="price">${x.price ? x.price : "Enquire"}</span><button class="wl" data-book data-program="${x.title}">WhatsApp Enquiry</button><a class="arrow" href="#retreats">View Details</a></div></div></article>`
      )
      .join("");
  };

  const filters = document.getElementById("filters");
  if (filters) {
    filters.onclick = (e) => {
      const btn = e.target.closest("button");
      if (!btn) return;
      document
        .querySelectorAll("#filters button")
        .forEach((x) => x.classList.toggle("on", x === btn));
      draw(btn.dataset.f);
    };
  }
  draw("all");

  function appendText(parent, tag, value, className) {
    if (!value) return;
    const element = document.createElement(tag);
    if (className) element.className = className;
    element.textContent = value;
    parent.append(element);
  }

  const programsEl = document.getElementById("programs");
  if (programsEl && pr && pr.length) {
    const cards = pr.map((program) => {
      const card = document.createElement("article");
      card.className = "prog reveal";
      appendText(card, "p", program.duration, "dur");
      appendText(card, "h3", program.title);
      appendText(card, "p", program.description || program.text);

      const button = document.createElement("button");
      button.type = "button";
      button.className = "btn gold";
      button.dataset.book = "";
      button.dataset.program = program.title || "";
      button.textContent = "Enquire";
      card.append(button);
      return card;
    });
    programsEl.replaceChildren(...cards);
  }

  const teacherGrid = document.getElementById("teacherGrid");
  if (teacherGrid && te && te.length) {
    const cards = te.map((teacher) => {
      const card = document.createElement("article");
      card.className = "teacher reveal";
      if (teacher.image) {
        const image = document.createElement("img");
        image.src = teacher.image;
        image.alt = teacher.imageAlt || "Demonstration instructor portrait (placeholder)";
        image.loading = "lazy";
        card.append(image);
      }
      appendText(card, "p", "DEMONSTRATION PROFILE", "demo");
      appendText(card, "h3", teacher.name || teacher.title);
      if (teacher.focus) {
        const focus = document.createElement("p");
        appendText(focus, "em", teacher.focus);
        card.append(focus);
      }
      appendText(card, "p", teacher.biography || teacher.description || teacher.text);

      const link = document.createElement("a");
      link.className = "arrow";
      link.href = "#teachers";
      link.textContent = "View Profile";
      card.append(link);
      return card;
    });
    teacherGrid.replaceChildren(...cards);
  }

  const tq = document.getElementById("tq");
  const tprev = document.getElementById("tprev");
  const tnext = document.getElementById("tnext");
  if (tq && ts && ts.length && tprev && tnext) {
    let k = 0;
    const sh = function () {
      const t = ts[k];
      tq.textContent = t.quote || t.description || "";
      const attribution = [t.name || t.title, t.country].filter(Boolean).join(", ");
      appendText(tq, "cite", attribution);
    };

    tprev.onclick = () => {
      k = (k + ts.length - 1) % ts.length;
      sh();
    };
    tnext.onclick = () => {
      k = (k + 1) % ts.length;
      sh();
    };
    sh();
  }
};
