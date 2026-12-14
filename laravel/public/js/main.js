/* Initialize the public site using the HTML rendered by Laravel. */
document.addEventListener("DOMContentLoaded", () => {
  NY.nav();
  NY.slider();
  NY.booking();
  NY.gallery();
  NY.animations();

  document.querySelectorAll("[data-retreats]").forEach((section) => {
    const filters = section.querySelector(".filters");
    const cards = section.querySelectorAll("[data-retreat-category]");
    filters.hidden = false;
    filters.addEventListener("click", (event) => {
      const button = event.target.closest("[data-filter]");
      if (!button) return;
      filters.querySelectorAll("[data-filter]").forEach((filter) => {
        filter.classList.toggle("on", filter === button);
        filter.setAttribute("aria-pressed", String(filter === button));
      });
      cards.forEach((card) => {
        card.hidden = button.dataset.filter !== "all" && card.dataset.retreatCategory !== button.dataset.filter;
      });
    });
  });

  document.querySelectorAll("[data-testimonials]").forEach((section) => {
    const quotes = [...section.querySelectorAll("blockquote")];
    let index = 0;
    section.addEventListener("click", (event) => {
      const button = event.target.closest("[data-testimonial-step]");
      if (!button) return;
      quotes[index].hidden = true;
      index = (index + Number(button.dataset.testimonialStep) + quotes.length) % quotes.length;
      quotes[index].hidden = false;
    });
  });
});
