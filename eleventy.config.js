// © ok-digital UG (haftungsbeschränkt) – Website ok-digital.net
// Eleventy-Konfiguration

import { readFileSync, writeFileSync } from "node:fs";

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

  // ── Anrede: Du (norddeutsch) oder Sie ──────────────────────────
  // {% du %}…{% enddu %}{% sie %}…{% endsie %}  – Text je nach Fassung
  eleventyConfig.addPairedShortcode("du", function (content) { return this.ctx?.tone === "sie" ? "" : content; });
  eleventyConfig.addPairedShortcode("sie", function (content) { return this.ctx?.tone === "sie" ? content : ""; });
  // {{ produkt | tx("text") }} – nimmt text_sie, falls vorhanden und Sie-Fassung
  eleventyConfig.addFilter("tx", function (obj, key) {
    if (!obj) return "";
    return (this.ctx?.tone === "sie" && obj[key + "_sie"]) || obj[key];
  });

  // Nach dem Bauen: Links in Sie-Seiten auf Sie-Seiten umbiegen und
  // Umschalter entfernen, wo es (noch) keine zweite Fassung gibt.
  eleventyConfig.on("eleventy.after", ({ results }) => {
    const pages = results.filter((r) => r.outputPath && r.outputPath.endsWith(".html"));
    const urls = new Set(pages.map((r) => r.url));
    const twin = (url) => (url.startsWith("/sie/") ? url.slice(4) : "/sie" + url);
    for (const r of pages) {
      let html = readFileSync(r.outputPath, "utf8");
      const before = html;
      const hasTwin = urls.has(twin(r.url));
      if (!hasTwin) {
        html = html.replace(/<meta name="ok-anrede-alt"[^>]*>\s*/g, "")
          .replace(/<div class="tone-switch[^"]*"[\s\S]*?<\/div><!--\/tone-switch-->/g, "");
      }
      if (r.url.startsWith("/sie/")) {
        html = html.replace(/(data-no-tone\s+)?href="(\/(?!sie\/|assets\/|formular\/|apps\/)[^"#?]*)([#?][^"]*)?"/g, (m, keep, path, rest = "") => {
          if (keep) return m;
          const target = "/sie" + path;
          return urls.has(target) ? `href="${target}${rest}"` : m;
        });
      }
      if (html !== before) writeFileSync(r.outputPath, html);
    }
  });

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
