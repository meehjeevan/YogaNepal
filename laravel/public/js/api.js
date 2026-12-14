/* Nepal Yoga — Data Service */
/* Async data layer supporting local JSON (default) and remote REST API modes. */
/* Data-fetching logic is separated from UI rendering. */

window.NY = window.NY || {};

NY.api = (function () {
  const cfg = window.NY.CONFIG || {};
  const MODE = cfg.API_MODE || "local";
  const BASE = cfg.API_BASE || "data/";
  const ENDPOINTS = cfg.API_ENDPOINTS || {};
  const cache = {};

  function resolveUrl(key) {
    if (MODE === "remote") {
      return "/api/" + key;
    }
    return BASE + (ENDPOINTS[key] || key + ".json");
  }

  async function fetchJson(url) {
    if (cache[url]) {
      return cache[url];
    }
    try {
      const res = await fetch(url);
      if (!res.ok) {
        throw new Error("HTTP " + res.status + " for " + url);
      }
      const data = await res.json();
      cache[url] = data;
      return data;
    } catch (err) {
      console.warn("NY.api: failed to load " + url, err.message);
      return null;
    }
  }

  async function getCollection(key) {
    const data = await fetchJson(resolveUrl(key));
    return Array.isArray(data) ? data : data || null;
  }

  async function getItemBySlug(collectionKey, slug) {
    const items = await getCollection(collectionKey);
    if (!items || !Array.isArray(items)) {
      return null;
    }
    return items.find(function (i) { return i && i.slug === slug; }) || null;
  }

  async function getSettings() {
    const data = await getCollection("settings");
    return data && typeof data === "object" && !Array.isArray(data) ? data : null;
  }

  async function getServices() {
    const data = await getCollection("services");
    return Array.isArray(data) ? data : [];
  }

  async function getServiceBySlug(slug) {
    return getItemBySlug("services", slug);
  }

  async function getRetreats() {
    const data = await getCollection("retreats");
    return Array.isArray(data) ? data : [];
  }

  async function getRetreatBySlug(slug) {
    return getItemBySlug("retreats", slug);
  }

  async function getFeaturedRetreats() {
    const retreats = await getRetreats();
    return retreats.filter(function (r) { return r && r.featured === true; });
  }

  async function getTrainingPrograms() {
    const data = await getCollection("training");
    return Array.isArray(data) ? data : [];
  }

  async function getTeachers() {
    const data = await getCollection("teachers");
    return Array.isArray(data) ? data : [];
  }

  async function getBlogPosts() {
    const data = await getCollection("blog");
    return Array.isArray(data) ? data : [];
  }

  async function getBlogPostBySlug(slug) {
    return getItemBySlug("blog", slug);
  }

  async function getGallery() {
    const data = await getCollection("gallery");
    return Array.isArray(data) ? data : [];
  }

  async function getFAQs() {
    const data = await getCollection("faqs");
    return Array.isArray(data) ? data : [];
  }

  async function getNavigation() {
    const data = await getCollection("navigation");
    return Array.isArray(data) ? data : [];
  }

  async function getHomepage() {
    const data = await getCollection("homepage");
    return data || null;
  }

  async function getTestimonials() {
    const data = await getCollection("testimonials");
    return Array.isArray(data) ? data : [];
  }

  /* Backward-compatible aliases for existing modules */
  async function retreats() { return getRetreats(); }
  async function programs() { return getTrainingPrograms(); }
  async function teachers() { return getTeachers(); }
  async function testimonials() { return getTestimonials(); }
  async function settings() { return getSettings(); }

  return {
    getSettings: getSettings,
    getServices: getServices,
    getServiceBySlug: getServiceBySlug,
    getRetreats: getRetreats,
    getRetreatBySlug: getRetreatBySlug,
    getFeaturedRetreats: getFeaturedRetreats,
    getTrainingPrograms: getTrainingPrograms,
    getTeachers: getTeachers,
    getBlogPosts: getBlogPosts,
    getBlogPostBySlug: getBlogPostBySlug,
    getGallery: getGallery,
    getFAQs: getFAQs,
    getNavigation: getNavigation,
    getHomepage: getHomepage,
    getTestimonials: getTestimonials,
    retreats: retreats,
    programs: programs,
    teachers: teachers,
    testimonials: testimonials,
    settings: settings
  };
})();
