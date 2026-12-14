/* Sticky header, disclosure navigation, and home section highlighting. */
NY.nav = function () {
  const header = document.getElementById("hdr");
  const nav = document.getElementById("nav");
  const burger = document.getElementById("burger");
  if (!header || !nav || !burger) return;

  const isHome = document.body.classList.contains("home-page");
  const mobile = matchMedia("(max-width: 960px)");
  const disclosures = [...nav.querySelectorAll(".dd-btn")];
  const setExpanded = (button, expanded) => {
    button.setAttribute("aria-expanded", String(expanded));
    document.getElementById(button.getAttribute("aria-controls")).hidden = !expanded;
    button.parentElement.classList.toggle("open", expanded);
  };
  const closeBranch = (button) => {
    button.parentElement.querySelectorAll(".dd-btn").forEach((child) => setExpanded(child, false));
  };
  const closeMenus = () => disclosures.forEach((button) => setExpanded(button, false));
  const setMobileMenu = (open) => {
    nav.classList.toggle("open", open);
    burger.setAttribute("aria-expanded", String(open));
  };

  const updateHeader = () => header.classList.toggle("solid", !isHome || scrollY > 40);
  updateHeader();
  addEventListener("scroll", updateHeader, { passive: true });

  burger.addEventListener("click", () => {
    setMobileMenu(burger.getAttribute("aria-expanded") === "false");
    closeMenus();
  });

  disclosures.forEach((button) => {
    setExpanded(button, false);
    const open = () => {
      const parent = button.closest("li");
      [...parent.parentElement.children].filter((item) => item !== parent).forEach((item) => {
        const sibling = item.querySelector(":scope > .dd-btn");
        if (sibling) closeBranch(sibling);
      });
      setExpanded(button, true);
    };

    button.addEventListener("click", (event) => {
      if (button.getAttribute("aria-expanded") === "false" || (!mobile.matches && event.detail > 0)) {
        open();
      } else {
        closeBranch(button);
      }
    });

    button.parentElement.addEventListener("pointerenter", (event) => {
      if (!mobile.matches && event.pointerType === "mouse") open();
    });
    button.parentElement.addEventListener("pointerleave", (event) => {
      if (!mobile.matches && event.pointerType === "mouse" && !button.parentElement.contains(document.activeElement)) {
        closeBranch(button);
      }
    });
  });

  header.addEventListener("keydown", (event) => {
    if (event.key !== "Escape") return;
    const expanded = event.target.closest(".has-dd.open")?.querySelector(":scope > .dd-btn");
    if (expanded) {
      closeBranch(expanded);
      expanded.focus();
    } else if (nav.classList.contains("open")) {
      setMobileMenu(false);
      burger.focus();
    } else {
      closeMenus();
    }
  });

  document.addEventListener("click", (event) => {
    if (!header.contains(event.target) || event.target.closest("#nav a")) {
      closeMenus();
      setMobileMenu(false);
    }
  });

  mobile.addEventListener("change", () => {
    closeMenus();
    setMobileMenu(false);
  });

  if (!isHome || !("IntersectionObserver" in window)) return;
  const links = new Map();
  const sectionForHash = (hash) => {
    if (!hash?.startsWith("#")) return null;
    const target = document.getElementById(hash.slice(1));
    if (!target) return null;
    const sectionId = target.closest("section")?.id;
    return (sectionId && document.getElementById(sectionId)) || target;
  };
  nav.querySelectorAll(":scope > ul > li").forEach((item) => {
    const button = item.querySelector(":scope > .dd-btn, :scope > a");
    let section = sectionForHash(item.dataset.section || button?.getAttribute("href"));
    if (!section && button?.classList.contains("dd-btn")) {
      section = sectionForHash(item.querySelector('.dd a[href^="#"]')?.getAttribute("href"));
    }
    if (section && button) links.set(section, button);
  });
  const observer = new IntersectionObserver((entries) => {
    const active = entries.find((entry) => entry.isIntersecting);
    if (!active) return;
    links.forEach((link, section) => link.classList.toggle("active", section === active.target));
  }, { rootMargin: "-45% 0px -50% 0px" });
  links.forEach((_, section) => observer.observe(section));
};
