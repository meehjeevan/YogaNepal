/* Nepal Yoga — Config */
/* Centralized API configuration. Supports local JSON (default) and remote REST API modes. */

window.NY = window.NY || {};

window.NY.CONFIG = {
  SITE_NAME: "Nepal Yoga",
  WHATSAPP_NUMBER: "9779841380624",
  SLIDE_INTERVAL: 7000,
  API_BASE: "data/",
  API_MODE: "local", // "local" | "remote"
  API_ENDPOINTS: {
    settings: "settings.json",
    navigation: "navigation.json",
    homepage: "homepage.json",
    services: "services.json",
    retreats: "retreats.json",
    training: "training.json",
    teachers: "teachers.json",
    destinations: "destinations.json",
    testimonials: "testimonials.json",
    gallery: "gallery.json",
    blog: "blog.json",
    faqs: "faqs.json"
  }
};
