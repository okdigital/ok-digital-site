// © ok-digital UG (haftungsbeschränkt) – Website ok-digital.net
// Eleventy-Konfiguration

export default function (eleventyConfig) {
  // Statische Dateien 1:1 übernehmen
  eleventyConfig.addPassthroughCopy("src/assets");
  eleventyConfig.addPassthroughCopy({ "src/static": "/" }); // z. B. .htaccess
  eleventyConfig.ignores.add("src/static/**"); // nur kopieren, nicht als Vorlage verarbeiten (z. B. /admin/)

  // Aktuelles Jahr, z. B. für den Copyright-Hinweis
  eleventyConfig.addShortcode("year", () => String(new Date().getFullYear()));

  // Prüft, ob ein Menüpunkt zur aktuellen Seite gehört
  eleventyConfig.addFilter("isActive", (href, pageUrl) => {
    if (!href || !pageUrl) return false;
    if (href === "/") return pageUrl === "/";
    return pageUrl.startsWith(href);
  });

  // Nur Termine ab heute (Stand: Zeitpunkt des Builds), nach Datum sortiert
  eleventyConfig.addFilter("upcoming", (events = []) => {
    const today = new Date().toISOString().slice(0, 10);
    return events.filter((e) => e.date >= today).sort((a, b) => a.date.localeCompare(b.date));
  });

  // Datum im deutschen Format, z. B. 13. März 2026
  eleventyConfig.addFilter("dateDE", (iso) =>
    new Date(iso + "T12:00:00").toLocaleDateString("de-DE", { day: "numeric", month: "long", year: "numeric" })
  );

  return {
    dir: {
      input: "src",
      includes: "_includes",
      data: "_data",
      output: "_site",
    },
    htmlTemplateEngine: "njk",
    markdownTemplateEngine: "njk",
    templateFormats: ["njk", "md", "html"],
  };
}
